<?php
declare(strict_types=1);

/**
 * CLI Helper: Migrasi seluruh data dari SQLite ke MySQL.
 * Jalankan setelah service MySQL (XAMPP) aktif:
 *   php scripts/migrate_sqlite_to_mysql.php
 */
require_once __DIR__ . '/../config/database.php';

try {
    $res = syncSqliteToMySqlNow();
    echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal konek/migrasi MySQL: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
