#!/usr/bin/env bash
set -euo pipefail

# Deploy Otomatis Aplikasi CRM VIRUZS ke VPS Ubuntu (Nginx + PHP-FPM + MariaDB/MySQL)
# Repo: https://github.com/newex86-debug/CORPORATE.git
# Domain: crp.viruzs.net | IP: 139.190.109.74

DOMAIN="${DOMAIN:-crp.viruzs.net}"
APP_DIR="/var/www/corporate"
REPO_URL="https://github.com/newex86-debug/CORPORATE.git"
DB_NAME="viruzs_corporate"
DB_USER="viruzs_app"
DB_PASS="${DB_PASS:-$(openssl rand -base64 18 | tr -dc 'A-Za-z0-9' | head -c 20)}"

echo "=== [1/7] Update paket & instal Nginx, PHP-FPM, MariaDB, Git, Certbot ==="
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y nginx mariadb-server git curl openssl ufw certbot python3-certbot-nginx \
  php-fpm php-mysql php-sqlite3 php-mbstring php-json php-xml php-curl

systemctl enable --now mariadb
systemctl enable --now nginx

echo "=== [2/7] Clone / Update Source Code dari GitHub ==="
if [ -d "${APP_DIR}/.git" ]; then
  git -C "${APP_DIR}" fetch origin
  git -C "${APP_DIR}" reset --hard origin/main
else
  rm -rf "${APP_DIR}"
  git clone --branch main "${REPO_URL}" "${APP_DIR}"
fi

echo "=== [3/7] Buat Database & User MySQL Khusus ==="
if [ -f "${APP_DIR}/config/db_config.local.php" ]; then
  EXISTING_PASS=$(php -r "\$c = require '${APP_DIR}/config/db_config.local.php'; echo \$c['mysql']['password'] ?? '';" 2>/dev/null || true)
  if [ -n "${EXISTING_PASS}" ]; then
    DB_PASS="${EXISTING_PASS}"
  fi
fi

mysql -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';"
mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';" >/dev/null 2>&1 || true
mysql -e "ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';" >/dev/null 2>&1 || true
mysql -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';"
mysql -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';"
mysql -e "FLUSH PRIVILEGES;"

echo "=== [4/7] Tulis Konfigurasi Produksi (config/db_config.local.php) & Inisialisasi Skema ==="
cat > "${APP_DIR}/config/db_config.local.php" <<EOF
<?php
return [
    'app_env' => 'production',
    'hide_demo_login' => true,
    'driver' => 'mysql',
    'auto_fallback_sqlite' => false,
    'mysql' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'dbname' => '${DB_NAME}',
        'username' => '${DB_USER}',
        'password' => '${DB_PASS}',
        'charset' => 'utf8mb4',
    ],
];
EOF

chown -R www-data:www-data "${APP_DIR}"
chmod -R 755 "${APP_DIR}"
chmod -R 775 "${APP_DIR}/storage"
chmod 640 "${APP_DIR}/config/db_config.local.php"

php -r "require '${APP_DIR}/config/database.php'; getDb(); echo 'DB_READY\n';"

echo "=== [5/7] Konfigurasi Nginx untuk ${DOMAIN} ==="
PHP_SOCK=$(ls /run/php/php*-fpm.sock 2>/dev/null | head -n 1 || true)
cp "${APP_DIR}/deploy/nginx_corporate.conf" /etc/nginx/sites-available/corporate.conf
if [ -n "${PHP_SOCK}" ]; then
  sed -i "s|/run/php/php-fpm.sock|${PHP_SOCK}|g" /etc/nginx/sites-available/corporate.conf
fi
rm -f /etc/nginx/sites-enabled/default
ln -sf /etc/nginx/sites-available/corporate.conf /etc/nginx/sites-enabled/corporate.conf
nginx -t
systemctl reload nginx

echo "=== [6/7] Firewall UFW & Cron Backup MySQL Harian ==="
ufw allow 22/tcp >/dev/null 2>&1 || true
ufw allow 80/tcp >/dev/null 2>&1 || true
ufw allow 443/tcp >/dev/null 2>&1 || true

mkdir -p /var/backups/viruzs
cat > /etc/cron.d/viruzs-db-backup <<EOF
0 2 * * * root mysqldump -u ${DB_USER} -p'${DB_PASS}' ${DB_NAME} | gzip > /var/backups/viruzs/${DB_NAME}_\$(date +\%F).sql.gz
EOF
chmod 644 /etc/cron.d/viruzs-db-backup

echo "=== [7/7] Cek DNS & Aktifkan SSL HTTPS (${DOMAIN}) ==="
RESOLVED_IP=$(getent ahostsv4 "${DOMAIN}" 2>/dev/null | awk '{print $1; exit}' || true)
SERVER_IP=$(curl -4 -fsS --max-time 4 https://api.ipify.org 2>/dev/null || hostname -I | awk '{print $1}')
echo "DNS ${DOMAIN} -> ${RESOLVED_IP:-BELUM_TERRESOLVE} (Server IP: ${SERVER_IP})"
if [ -n "${RESOLVED_IP}" ] && [ "${RESOLVED_IP}" = "${SERVER_IP}" ]; then
  certbot --nginx -d "${DOMAIN}" --non-interactive --agree-tos -m info@viruzs.co.id --redirect || echo "WARN_CERTBOT_SKIPPED"
else
  echo "INFO: DNS ${DOMAIN} belum mengarah ke ${SERVER_IP}; HTTP aktif terlebih dahulu."
fi

echo ""
echo "============================================================"
echo " DEPLOY SELESAI!"
echo " URL Domain     : http://${DOMAIN}/ (atau https://${DOMAIN}/ jika SSL aktif)"
echo " URL IP         : http://139.190.109.74/"
echo " Database MySQL : ${DB_NAME}"
echo " User MySQL     : ${DB_USER}"
echo " Password MySQL : ${DB_PASS}"
echo "============================================================"
