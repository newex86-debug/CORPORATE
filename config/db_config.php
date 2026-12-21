<?php
declare(strict_types=1);

/**
 * Konfigurasi Database & Environment Aplikasi CRM VIRUZS.
 * Untuk server VPS/produksi, letakkan override rahasia di config/db_config.local.php
 * (file tersebut diabaikan oleh Git agar kredensial VPS tidak masuk repositori).
 */
$baseConfig = [
    'app_env' => getenv('CRM_APP_ENV') ?: 'local', // 'local' atau 'production'
    'hide_demo_login' => getenv('CRM_HIDE_DEMO_LOGIN') === '1',
    'driver' => getenv('CRM_DB_DRIVER') ?: 'mysql', // 'mysql' atau 'sqlite'
    'auto_fallback_sqlite' => true,
    'mysql' => [
        'host' => getenv('CRM_MYSQL_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('CRM_MYSQL_PORT') ?: 3306),
        'dbname' => getenv('CRM_MYSQL_DB') ?: 'viruzs_corporate',
        'username' => getenv('CRM_MYSQL_USER') ?: 'root',
        'password' => getenv('CRM_MYSQL_PASS') !== false ? (string)getenv('CRM_MYSQL_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'sqlite' => [
        'path' => __DIR__ . '/../storage/corporate_isp.sqlite',
    ],
];

$localOverride = __DIR__ . '/db_config.local.php';
if (file_exists($localOverride)) {
    $custom = require $localOverride;
    if (is_array($custom)) {
        $baseConfig = array_replace_recursive($baseConfig, $custom);
    }
}

return $baseConfig;
