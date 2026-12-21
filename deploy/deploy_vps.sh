#!/usr/bin/env bash
set -euo pipefail

# Deploy Aman (Multi-Vhost Safe) Aplikasi CRM VIRUZS ke VPS Ubuntu
# Repo: https://github.com/newex86-debug/CORPORATE.git
# Domain: crp.viruzs.net | IP: 139.190.109.74

DOMAIN="${DOMAIN:-crp.viruzs.net}"
APP_DIR="/var/www/crp.viruzs.net"
REPO_URL="https://github.com/newex86-debug/CORPORATE.git"
DB_NAME="viruzs_corporate"
DB_USER="viruzs_app"
DB_PASS="${DB_PASS:-$(openssl rand -base64 18 | tr -dc 'A-Za-z0-9' | head -c 20)}"

echo "=== [1/6] Pastikan layanan Nginx, MariaDB/MySQL, PHP-FPM berjalan ==="
systemctl is-active --quiet mariadb || systemctl is-active --quiet mysql || systemctl start mariadb
systemctl is-active --quiet nginx || systemctl start nginx

echo "=== [2/6] Clone / Update Source Code dari GitHub ke ${APP_DIR} ==="
if [ -d "${APP_DIR}/.git" ]; then
  git config --global --add safe.directory "${APP_DIR}" >/dev/null 2>&1 || true
  git -c safe.directory="${APP_DIR}" -C "${APP_DIR}" fetch origin
  git -c safe.directory="${APP_DIR}" -C "${APP_DIR}" reset --hard origin/main
else
  rm -rf "${APP_DIR}"
  git clone --branch main "${REPO_URL}" "${APP_DIR}"
fi

echo "=== [3/6] Buat Database & User MySQL Khusus ==="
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

echo "=== [4/6] Tulis Konfigurasi Produksi (config/db_config.local.php) & Inisialisasi Skema ==="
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

echo "=== [5/6] Konfigurasi Nginx Vhost ${DOMAIN} (Tanpa Mengubah Situs Lain) ==="
PHP_SOCK=$(ls /run/php/php*-fpm.sock 2>/dev/null | head -n 1 || true)
cp "${APP_DIR}/deploy/nginx_corporate.conf" "/etc/nginx/sites-available/${DOMAIN}"
if [ -n "${PHP_SOCK}" ]; then
  sed -i "s|/run/php/php8.3-fpm.sock|${PHP_SOCK}|g" "/etc/nginx/sites-available/${DOMAIN}"
fi
ln -sf "/etc/nginx/sites-available/${DOMAIN}" "/etc/nginx/sites-enabled/${DOMAIN}"
nginx -t
systemctl reload nginx

echo "=== [6/6] Backup MySQL Harian & Terbitkan SSL HTTPS (${DOMAIN}) ==="
mkdir -p /var/backups/viruzs
cat > /etc/cron.d/viruzs-db-backup <<EOF
0 2 * * * root mysqldump -u ${DB_USER} -p'${DB_PASS}' ${DB_NAME} | gzip > /var/backups/viruzs/${DB_NAME}_\$(date +\%F).sql.gz
EOF
chmod 644 /etc/cron.d/viruzs-db-backup

if command -v certbot >/dev/null 2>&1; then
  certbot --nginx -d "${DOMAIN}" --non-interactive --agree-tos -m info@viruzs.co.id --redirect || echo "WARN_CERTBOT_SKIPPED"
fi

echo ""
echo "============================================================"
echo " DEPLOY SELESAI!"
echo " URL Aplikasi   : https://${DOMAIN}/"
echo " Direktori      : ${APP_DIR}"
echo " Database MySQL : ${DB_NAME}"
echo " User MySQL     : ${DB_USER}"
echo " Password MySQL : ${DB_PASS}"
echo "============================================================"
