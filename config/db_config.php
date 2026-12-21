<?php
declare(strict_types=1);

/**
 * Konfigurasi Database Aplikasi CRM VIRUZS.
 * Default menggunakan MySQL (XAMPP MariaDB/MySQL) dengan auto-fallback ke SQLite
 * bila service MySQL sedang dimatikan, sehingga aplikasi tetap berjalan tanpa downtime.
 */
return [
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
