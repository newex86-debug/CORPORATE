<?php
declare(strict_types=1);

/**
 * Database connection & automatic schema initialization + seeding (MySQL primary via PDO, with safe SQLite fallback).
 */
function loadDbConfig(): array
{
    $cfgPath = __DIR__ . '/db_config.php';
    $cfg = file_exists($cfgPath) ? require $cfgPath : [];
    return is_array($cfg) ? $cfg : [];
}

function &dbRuntimeState(): array
{
    static $info = [
        'configured_driver' => 'mysql',
        'active_driver' => 'sqlite',
        'host' => '127.0.0.1',
        'port' => 3306,
        'dbname' => 'viruzs_corporate',
        'sqlite_path' => '',
        'fallback_used' => false,
        'fallback_reason' => '',
    ];
    return $info;
}

function getDbInfo(): array
{
    return dbRuntimeState();
}

function isMySqlDriver(PDO $pdo): bool
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
}

function isDuplicateKeyException(PDOException $e): bool
{
    $msg = $e->getMessage();
    $code = (string)$e->getCode();
    return $code === '23000'
        || str_contains($msg, 'UNIQUE')
        || str_contains($msg, 'Duplicate entry')
        || str_contains($msg, '1062');
}

function openMySqlPdo(array $mysqlCfg): PDO
{
    $host = (string)($mysqlCfg['host'] ?? '127.0.0.1');
    $port = (int)($mysqlCfg['port'] ?? 3306);
    $dbname = preg_replace('/[^A-Za-z0-9_]/', '', (string)($mysqlCfg['dbname'] ?? 'viruzs_corporate')) ?: 'viruzs_corporate';
    $user = (string)($mysqlCfg['username'] ?? 'root');
    $pass = (string)($mysqlCfg['password'] ?? '');
    $charset = (string)($mysqlCfg['charset'] ?? 'utf8mb4');

    $serverDsn = "mysql:host={$host};port={$port};charset={$charset}";
    $pdo = new PDO($serverDsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbname}`");
    $pdo->exec("SET NAMES utf8mb4");
    return $pdo;
}

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = loadDbConfig();
    $configuredDriver = strtolower((string)($cfg['driver'] ?? 'mysql'));
    $allowFallback = !array_key_exists('auto_fallback_sqlite', $cfg) || !empty($cfg['auto_fallback_sqlite']);

    $storageDir = __DIR__ . '/../storage';
    if (!is_dir($storageDir)) {
        mkdir($storageDir, 0775, true);
    }
    $sqlitePath = (string)($cfg['sqlite']['path'] ?? ($storageDir . '/corporate_isp.sqlite'));

    $info = &dbRuntimeState();
    $info['configured_driver'] = $configuredDriver;
    $info['host'] = (string)($cfg['mysql']['host'] ?? '127.0.0.1');
    $info['port'] = (int)($cfg['mysql']['port'] ?? 3306);
    $info['dbname'] = (string)($cfg['mysql']['dbname'] ?? 'viruzs_corporate');
    $info['sqlite_path'] = $sqlitePath;

    $activeDriver = $configuredDriver;
    $isNew = false;

    if ($configuredDriver === 'mysql') {
        try {
            $pdo = openMySqlPdo($cfg['mysql'] ?? []);
            $info['active_driver'] = 'mysql';
            $info['fallback_used'] = false;
            $info['fallback_reason'] = '';
        } catch (Throwable $e) {
            if (!$allowFallback) {
                throw $e;
            }
            $activeDriver = 'sqlite';
            $info['active_driver'] = 'sqlite';
            $info['fallback_used'] = true;
            $info['fallback_reason'] = $e->getMessage();
        }
    }

    if ($activeDriver === 'sqlite') {
        $isNew = !file_exists($sqlitePath);
        $pdo = new PDO('sqlite:' . $sqlitePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $info['active_driver'] = 'sqlite';
    }

    initializeSchema($pdo);
    if (isDatabaseEmpty($pdo)) {
        if (isMySqlDriver($pdo) && file_exists($sqlitePath) && filesize($sqlitePath) > 0) {
            $migrated = copySqliteDataToMySql($pdo, $sqlitePath);
            if (!$migrated) {
                seedInitialData($pdo);
            }
        } else {
            seedInitialData($pdo);
        }
        migrateSidebarBrandingSupport($pdo);
        migrateRbacSupport($pdo);
        migrateAuditLogSupport($pdo);
        migrateBillingSupport($pdo);
        migrateCustomerPortalSupport($pdo);
    } else {
        migrateBrandToViruzs($pdo);
        migrateCoordinatesSupport($pdo);
        migrateViruzsStationeryAssets($pdo);
        migrateExtendedSegments($pdo);
        migrateInstallPricingSupport($pdo);
        migrateLetterPresetsSupport($pdo);
        migrateSimplePackageColumns($pdo);
        migrateSidebarBrandingSupport($pdo);
        migrateRbacSupport($pdo);
        migrateAuditLogSupport($pdo);
        migrateBillingSupport($pdo);
        migrateCustomerPortalSupport($pdo);
    }

    return $pdo;
}

function copySqliteDataToMySql(PDO $mysqlPdo, string $sqlitePath): bool
{
    if (!file_exists($sqlitePath)) {
        return false;
    }
    $sq = new PDO('sqlite:' . $sqlitePath);
    $sq->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sq->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $hasSettings = (int)$sq->query("SELECT COUNT(*) FROM company_settings")->fetchColumn();
    if ($hasSettings === 0) {
        return false;
    }

    $tablesOrder = [
        'company_settings',
        'coverage_areas',
        'service_packages',
        'customers',
        'users',
        'activities',
        'letters',
        'prospect_directory',
        'audit_logs',
        'billing_invoices',
        'billing_payments',
        'customer_tickets',
        'portal_payment_confirmations',
    ];

    $mysqlPdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    try {
        foreach (array_reverse($tablesOrder) as $tbl) {
            $mysqlPdo->exec("DELETE FROM `{$tbl}`");
        }
        foreach ($tablesOrder as $tbl) {
            $sqCheck = $sq->query("SELECT name FROM sqlite_master WHERE type='table' AND name=" . $sq->quote($tbl))->fetchColumn();
            if (!$sqCheck) {
                continue;
            }
            $rows = $sq->query("SELECT * FROM `{$tbl}`")->fetchAll();
            if (!$rows) {
                continue;
            }
            $mysqlCols = array_column($mysqlPdo->query("SHOW COLUMNS FROM `{$tbl}`")->fetchAll(), 'Field');
            $validCols = array_values(array_intersect(array_keys($rows[0]), $mysqlCols));
            if (!$validCols) {
                continue;
            }
            $colSql = implode(', ', array_map(fn($c) => "`{$c}`", $validCols));
            $phSql = implode(', ', array_fill(0, count($validCols), '?'));
            $ins = $mysqlPdo->prepare("INSERT INTO `{$tbl}` ({$colSql}) VALUES ({$phSql})");
            foreach ($rows as $row) {
                $vals = [];
                foreach ($validCols as $col) {
                    $v = $row[$col] ?? null;
                    if (in_array($col, ['coverage_area_id', 'package_id', 'assigned_user_id', 'customer_id', 'owner_user_id', 'target_id', 'user_id', 'invoice_id'], true) && ($v === '' || $v === 0 || $v === '0')) {
                        $v = null;
                    }
                    $vals[] = $v;
                }
                $ins->execute($vals);
            }
        }
    } finally {
        $mysqlPdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
    return true;
}

function syncSqliteToMySqlNow(): array
{
    $cfg = loadDbConfig();
    $sqlitePath = (string)($cfg['sqlite']['path'] ?? (__DIR__ . '/../storage/corporate_isp.sqlite'));
    $mysqlPdo = openMySqlPdo($cfg['mysql'] ?? []);
    initializeSchema($mysqlPdo);
    if (!file_exists($sqlitePath) || filesize($sqlitePath) === 0) {
        if (isDatabaseEmpty($mysqlPdo)) {
            seedInitialData($mysqlPdo);
        }
        migrateRbacSupport($mysqlPdo);
        migrateAuditLogSupport($mysqlPdo);
        migrateBillingSupport($mysqlPdo);
        migrateCustomerPortalSupport($mysqlPdo);
        return ['ok' => true, 'migrated_from_sqlite' => false, 'message' => 'MySQL aktif & skema siap.'];
    }
    $copied = copySqliteDataToMySql($mysqlPdo, $sqlitePath);
    if (!$copied && isDatabaseEmpty($mysqlPdo)) {
        seedInitialData($mysqlPdo);
    }
    migrateRbacSupport($mysqlPdo);
    migrateAuditLogSupport($mysqlPdo);
    migrateBillingSupport($mysqlPdo);
    migrateCustomerPortalSupport($mysqlPdo);
    return [
        'ok' => true,
        'migrated_from_sqlite' => $copied,
        'message' => $copied ? 'Seluruh data SQLite berhasil dimigrasikan ke MySQL!' : 'Database MySQL siap digunakan.',
    ];
}

function migrateSimplePackageColumns(PDO $pdo): void
{
    if (!tableHasColumn($pdo, 'service_packages', 'cost_price')) {
        $pdo->exec("ALTER TABLE service_packages ADD COLUMN cost_price REAL NOT NULL DEFAULT 0");
        $pdo->exec("UPDATE service_packages SET cost_price = ROUND(mrc_price * 0.65, -4) WHERE cost_price = 0");
    }
    if (!tableHasColumn($pdo, 'service_packages', 'upload_mbps')) {
        $pdo->exec("ALTER TABLE service_packages ADD COLUMN upload_mbps INTEGER NOT NULL DEFAULT 100");
        $pdo->exec("UPDATE service_packages SET upload_mbps = bandwidth_mbps WHERE bandwidth_mbps > 0");
    }
    if (!tableHasColumn($pdo, 'service_packages', 'download_mbps')) {
        $pdo->exec("ALTER TABLE service_packages ADD COLUMN download_mbps INTEGER NOT NULL DEFAULT 100");
        $pdo->exec("UPDATE service_packages SET download_mbps = bandwidth_mbps WHERE bandwidth_mbps > 0");
    }
}

function migrateLetterPresetsSupport(PDO $pdo): void
{
    if (!tableHasColumn($pdo, 'company_settings', 'custom_letter_presets')) {
        $colDef = isMySqlDriver($pdo) ? "LONGTEXT NULL" : "TEXT NOT NULL DEFAULT '{}'";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN custom_letter_presets {$colDef}");
    }
}

function migrateSidebarBrandingSupport(PDO $pdo): void
{
    if (!tableHasColumn($pdo, 'company_settings', 'sidebar_logo_data')) {
        $colDef = isMySqlDriver($pdo) ? "LONGTEXT NULL" : "TEXT NOT NULL DEFAULT ''";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN sidebar_logo_data {$colDef}");
    }
    if (!tableHasColumn($pdo, 'company_settings', 'sidebar_show_text')) {
        $colDef = isMySqlDriver($pdo) ? "TINYINT(1) NOT NULL DEFAULT 1" : "INTEGER NOT NULL DEFAULT 1";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN sidebar_show_text {$colDef}");
    }
    if (!tableHasColumn($pdo, 'company_settings', 'sidebar_logo_height')) {
        $colDef = isMySqlDriver($pdo) ? "INT NOT NULL DEFAULT 38" : "INTEGER NOT NULL DEFAULT 38";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN sidebar_logo_height {$colDef}");
    }
    if (!tableHasColumn($pdo, 'company_settings', 'sidebar_logo_align')) {
        $colDef = isMySqlDriver($pdo) ? "VARCHAR(16) NOT NULL DEFAULT 'left'" : "TEXT NOT NULL DEFAULT 'left'";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN sidebar_logo_align {$colDef}");
    }
    if (!tableHasColumn($pdo, 'company_settings', 'sidebar_logo_offset_x')) {
        $colDef = isMySqlDriver($pdo) ? "INT NOT NULL DEFAULT 0" : "INTEGER NOT NULL DEFAULT 0";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN sidebar_logo_offset_x {$colDef}");
    }
    if (!tableHasColumn($pdo, 'company_settings', 'sidebar_logo_offset_y')) {
        $colDef = isMySqlDriver($pdo) ? "INT NOT NULL DEFAULT 0" : "INTEGER NOT NULL DEFAULT 0";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN sidebar_logo_offset_y {$colDef}");
    }
}

function migrateAuditLogSupport(PDO $pdo): void
{
    if (isMySqlDriver($pdo)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `audit_logs` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT UNSIGNED NULL DEFAULT NULL,
                `username` VARCHAR(64) NOT NULL DEFAULT '',
                `user_role` VARCHAR(32) NOT NULL DEFAULT '',
                `action` VARCHAR(80) NOT NULL,
                `target_type` VARCHAR(64) NOT NULL DEFAULT '',
                `target_id` INT NULL DEFAULT NULL,
                `detail` TEXT NULL,
                `ip_address` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_audit_created` (`created_at`),
                INDEX `idx_audit_action` (`action`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS audit_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL,
                username TEXT NOT NULL DEFAULT '',
                user_role TEXT NOT NULL DEFAULT '',
                action TEXT NOT NULL,
                target_type TEXT NOT NULL DEFAULT '',
                target_id INTEGER NULL,
                detail TEXT NOT NULL DEFAULT '',
                ip_address TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
        ");
    }
}

function migrateBillingSupport(PDO $pdo): void
{
    if (isMySqlDriver($pdo)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS billing_invoices (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                customer_id INT UNSIGNED NOT NULL,
                invoice_number VARCHAR(120) NOT NULL UNIQUE,
                invoice_type VARCHAR(32) NOT NULL DEFAULT 'monthly',
                billing_period VARCHAR(32) NOT NULL DEFAULT '',
                issue_date VARCHAR(32) NOT NULL,
                due_date VARCHAR(32) NOT NULL,
                package_name VARCHAR(191) NOT NULL DEFAULT '',
                items_json LONGTEXT NULL,
                subtotal DOUBLE NOT NULL DEFAULT 0,
                discount_amount DOUBLE NOT NULL DEFAULT 0,
                tax_rate DOUBLE NOT NULL DEFAULT 11,
                tax_amount DOUBLE NOT NULL DEFAULT 0,
                total_amount DOUBLE NOT NULL DEFAULT 0,
                cost_amount DOUBLE NOT NULL DEFAULT 0,
                paid_amount DOUBLE NOT NULL DEFAULT 0,
                status VARCHAR(24) NOT NULL DEFAULT 'unpaid',
                payment_method VARCHAR(64) NOT NULL DEFAULT '',
                payment_ref VARCHAR(120) NOT NULL DEFAULT '',
                paid_at VARCHAR(32) NOT NULL DEFAULT '',
                notes TEXT NULL,
                created_by VARCHAR(191) NOT NULL DEFAULT 'Finance',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_inv_customer (customer_id),
                INDEX idx_inv_period (billing_period),
                INDEX idx_inv_status (status),
                CONSTRAINT fk_inv_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS billing_payments (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                invoice_id INT UNSIGNED NOT NULL,
                customer_id INT UNSIGNED NOT NULL,
                payment_number VARCHAR(120) NOT NULL UNIQUE,
                payment_date VARCHAR(32) NOT NULL,
                amount DOUBLE NOT NULL DEFAULT 0,
                method VARCHAR(64) NOT NULL DEFAULT 'Transfer Bank',
                reference_no VARCHAR(120) NOT NULL DEFAULT '',
                notes VARCHAR(255) NOT NULL DEFAULT '',
                recorded_by VARCHAR(191) NOT NULL DEFAULT 'Finance',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pay_invoice (invoice_id),
                INDEX idx_pay_customer (customer_id),
                INDEX idx_pay_date (payment_date),
                CONSTRAINT fk_pay_invoice FOREIGN KEY (invoice_id) REFERENCES billing_invoices(id) ON DELETE CASCADE,
                CONSTRAINT fk_pay_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS billing_invoices (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER NOT NULL,
                invoice_number TEXT NOT NULL UNIQUE,
                invoice_type TEXT NOT NULL DEFAULT 'monthly',
                billing_period TEXT NOT NULL DEFAULT '',
                issue_date TEXT NOT NULL,
                due_date TEXT NOT NULL,
                package_name TEXT NOT NULL DEFAULT '',
                items_json TEXT NULL,
                subtotal REAL NOT NULL DEFAULT 0,
                discount_amount REAL NOT NULL DEFAULT 0,
                tax_rate REAL NOT NULL DEFAULT 11,
                tax_amount REAL NOT NULL DEFAULT 0,
                total_amount REAL NOT NULL DEFAULT 0,
                cost_amount REAL NOT NULL DEFAULT 0,
                paid_amount REAL NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'unpaid',
                payment_method TEXT NOT NULL DEFAULT '',
                payment_ref TEXT NOT NULL DEFAULT '',
                paid_at TEXT NOT NULL DEFAULT '',
                notes TEXT NOT NULL DEFAULT '',
                created_by TEXT NOT NULL DEFAULT 'Finance',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS billing_payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                invoice_id INTEGER NOT NULL,
                customer_id INTEGER NOT NULL,
                payment_number TEXT NOT NULL UNIQUE,
                payment_date TEXT NOT NULL,
                amount REAL NOT NULL DEFAULT 0,
                method TEXT NOT NULL DEFAULT 'Transfer Bank',
                reference_no TEXT NOT NULL DEFAULT '',
                notes TEXT NOT NULL DEFAULT '',
                recorded_by TEXT NOT NULL DEFAULT 'Finance',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (invoice_id) REFERENCES billing_invoices(id) ON DELETE CASCADE,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            );
        ");
    }
}

function migrateCustomerPortalSupport(PDO $pdo): void
{
    if (isMySqlDriver($pdo)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS customer_tickets (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                customer_id INT UNSIGNED NOT NULL,
                ticket_number VARCHAR(64) NOT NULL UNIQUE,
                category VARCHAR(80) NOT NULL DEFAULT 'Gangguan Jaringan / NOC',
                priority VARCHAR(32) NOT NULL DEFAULT 'normal',
                subject VARCHAR(255) NOT NULL,
                description TEXT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'open',
                assigned_team VARCHAR(64) NOT NULL DEFAULT 'NOC',
                staff_reply TEXT NULL,
                replied_by VARCHAR(191) NOT NULL DEFAULT '',
                created_by VARCHAR(191) NOT NULL DEFAULT 'Portal Pelanggan',
                resolved_at VARCHAR(32) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_tkt_customer (customer_id),
                INDEX idx_tkt_status (status),
                CONSTRAINT fk_tkt_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS portal_payment_confirmations (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                invoice_id INT UNSIGNED NOT NULL,
                customer_id INT UNSIGNED NOT NULL,
                confirmation_no VARCHAR(64) NOT NULL UNIQUE,
                transfer_date VARCHAR(32) NOT NULL,
                amount DOUBLE NOT NULL DEFAULT 0,
                bank_from VARCHAR(120) NOT NULL DEFAULT '',
                method VARCHAR(64) NOT NULL DEFAULT 'Transfer Bank',
                reference_no VARCHAR(120) NOT NULL DEFAULT '',
                proof_data LONGTEXT NULL,
                notes VARCHAR(255) NOT NULL DEFAULT '',
                status VARCHAR(24) NOT NULL DEFAULT 'pending',
                review_notes VARCHAR(255) NOT NULL DEFAULT '',
                reviewed_by VARCHAR(191) NOT NULL DEFAULT '',
                reviewed_at VARCHAR(32) NOT NULL DEFAULT '',
                submitted_by VARCHAR(191) NOT NULL DEFAULT 'Portal Pelanggan',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_pconf_invoice (invoice_id),
                INDEX idx_pconf_customer (customer_id),
                INDEX idx_pconf_status (status),
                CONSTRAINT fk_pconf_invoice FOREIGN KEY (invoice_id) REFERENCES billing_invoices(id) ON DELETE CASCADE,
                CONSTRAINT fk_pconf_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS customer_tickets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER NOT NULL,
                ticket_number TEXT NOT NULL UNIQUE,
                category TEXT NOT NULL DEFAULT 'Gangguan Jaringan / NOC',
                priority TEXT NOT NULL DEFAULT 'normal',
                subject TEXT NOT NULL,
                description TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'open',
                assigned_team TEXT NOT NULL DEFAULT 'NOC',
                staff_reply TEXT NOT NULL DEFAULT '',
                replied_by TEXT NOT NULL DEFAULT '',
                created_by TEXT NOT NULL DEFAULT 'Portal Pelanggan',
                resolved_at TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS portal_payment_confirmations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                invoice_id INTEGER NOT NULL,
                customer_id INTEGER NOT NULL,
                confirmation_no TEXT NOT NULL UNIQUE,
                transfer_date TEXT NOT NULL,
                amount REAL NOT NULL DEFAULT 0,
                bank_from TEXT NOT NULL DEFAULT '',
                method TEXT NOT NULL DEFAULT 'Transfer Bank',
                reference_no TEXT NOT NULL DEFAULT '',
                proof_data TEXT NULL,
                notes TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'pending',
                review_notes TEXT NOT NULL DEFAULT '',
                reviewed_by TEXT NOT NULL DEFAULT '',
                reviewed_at TEXT NOT NULL DEFAULT '',
                submitted_by TEXT NOT NULL DEFAULT 'Portal Pelanggan',
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (invoice_id) REFERENCES billing_invoices(id) ON DELETE CASCADE,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
            );
        ");
    }
}

function migrateRbacSupport(PDO $pdo): void
{
    if (!isMySqlDriver($pdo)) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                full_name TEXT NOT NULL,
                role TEXT NOT NULL,
                customer_id INTEGER NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
            );
        ");
    }

    if (!tableHasColumn($pdo, 'customers', 'assigned_user_id')) {
        $pdo->exec("ALTER TABLE customers ADD COLUMN assigned_user_id INTEGER NULL");
    }
    if (!tableHasColumn($pdo, 'prospect_directory', 'owner_user_id')) {
        $pdo->exec("ALTER TABLE prospect_directory ADD COLUMN owner_user_id INTEGER NULL");
    }
    if (!tableHasColumn($pdo, 'prospect_directory', 'pic_hint')) {
        $pdo->exec("ALTER TABLE prospect_directory ADD COLUMN pic_hint TEXT DEFAULT ''");
    }

    $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($userCount === 0) {
        $firstCustId = $pdo->query("SELECT id FROM customers ORDER BY id ASC LIMIT 1")->fetchColumn();
        $firstCustId = $firstCustId ? (int)$firstCustId : null;
        $now = date('Y-m-d H:i:s');
        $ins = $pdo->prepare("
            INSERT INTO users (username, password_hash, full_name, role, customer_id, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, 1, ?, ?)
        ");
        $defaults = [
            ['admin', 'admin123', 'Administrator / Manager', 'admin', null],
            ['sales1', 'sales123', 'Andi Kusuma (Sales 1)', 'sales', null],
            ['sales2', 'sales123', 'Budi Santoso (Sales 2)', 'sales', null],
            ['noc', 'noc123', 'Tim NOC & Lapangan', 'noc', null],
            ['finance', 'finance123', 'Divisi Finance & Billing', 'finance', null],
            ['pelanggan', 'klien123', 'Portal Pelanggan Resmi', 'pelanggan', $firstCustId],
        ];
        foreach ($defaults as [$uname, $rawPw, $fullName, $role, $custId]) {
            $ins->execute([$uname, password_hash($rawPw, PASSWORD_DEFAULT), $fullName, $role, $custId, $now, $now]);
        }
    }

    // Backfill unassigned existing customers to the first active sales user so per-sales isolation works out of the box
    $sales1 = $pdo->query("SELECT id, full_name FROM users WHERE role = 'sales' ORDER BY id ASC LIMIT 1")->fetch();
    if ($sales1) {
        $pdo->prepare("
            UPDATE customers SET
                assigned_user_id = ?,
                assigned_sales = CASE
                    WHEN COALESCE(TRIM(assigned_sales), '') = '' OR assigned_sales = 'Tim Sales Corporate' THEN ?
                    ELSE assigned_sales
                END
            WHERE assigned_user_id IS NULL
        ")->execute([(int)$sales1['id'], (string)$sales1['full_name']]);
    }
}

function migrateInstallPricingSupport(PDO $pdo): void
{
    $pkgCols = [
        'otc_mode' => "TEXT NOT NULL DEFAULT 'flat'",
        'otc_per_meter' => "REAL NOT NULL DEFAULT 0",
        'otc_free_meters' => "INTEGER NOT NULL DEFAULT 0",
        'otc_default_meters' => "INTEGER NOT NULL DEFAULT 150",
    ];
    foreach ($pkgCols as $col => $def) {
        if (!tableHasColumn($pdo, 'service_packages', $col)) {
            $pdo->exec("ALTER TABLE service_packages ADD COLUMN {$col} {$def}");
        }
    }

    $custCols = [
        'install_otc_mode' => "TEXT NOT NULL DEFAULT 'flat'",
        'install_cable_m' => "INTEGER NOT NULL DEFAULT 0",
        'install_rate_per_m' => "REAL NOT NULL DEFAULT 0",
        'install_free_m' => "INTEGER NOT NULL DEFAULT 0",
        'install_base_otc' => "REAL NOT NULL DEFAULT 0",
    ];
    foreach ($custCols as $col => $def) {
        if (!tableHasColumn($pdo, 'customers', $col)) {
            $pdo->exec("ALTER TABLE customers ADD COLUMN {$col} {$def}");
        }
    }
}

function tableHasColumn(PDO $pdo, string $table, string $column): bool
{
    $safeTable = preg_replace('/[^A-Za-z0-9_]/', '', $table);
    if (isMySqlDriver($pdo)) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
        ");
        $stmt->execute([$safeTable, $column]);
        return (int)$stmt->fetchColumn() > 0;
    }
    $cols = $pdo->query("PRAGMA table_info({$safeTable})")->fetchAll();
    foreach ($cols as $c) {
        if (($c['name'] ?? '') === $column) return true;
    }
    return false;
}

function migrateCoordinatesSupport(PDO $pdo): void
{
    $changed = false;
    foreach (['coverage_areas', 'customers', 'prospect_directory'] as $tbl) {
        if (!tableHasColumn($pdo, $tbl, 'latitude')) {
            $pdo->exec("ALTER TABLE {$tbl} ADD COLUMN latitude REAL DEFAULT NULL");
            $changed = true;
        }
        if (!tableHasColumn($pdo, $tbl, 'longitude')) {
            $pdo->exec("ALTER TABLE {$tbl} ADD COLUMN longitude REAL DEFAULT NULL");
            $changed = true;
        }
    }
    if (!$changed) return;

    $covCoords = [
        'ODP-JKT-01' => [-6.224100, 106.832700],
        'ODP-JKT-02' => [-6.261500, 106.813000],
        'ODP-BDG-01' => [-6.885200, 107.613800],
        'ODP-SBY-01' => [-7.330800, 112.756800],
        'ODP-BKS-01' => [-6.286900, 107.152600],
        'ODP-DPS-01' => [-8.686500, 115.163300],
    ];
    $stCov = $pdo->prepare("UPDATE coverage_areas SET latitude = ?, longitude = ? WHERE area_code = ? AND latitude IS NULL");
    foreach ($covCoords as $code => [$lat, $lng]) {
        $stCov->execute([$lat, $lng, $code]);
    }

    $custCoords = [
        'LEAD-2026-001' => [-6.262180, 106.813450],
        'LEAD-2026-002' => [-6.884920, 107.613650],
        'LEAD-2026-003' => [-6.287750, 107.153350],
        'LEAD-2026-004' => [-8.687550, 115.162400],
        'LEAD-2026-005' => [-6.223650, 106.831950],
        'LEAD-2026-006' => [-7.331650, 112.757450],
        'LEAD-2026-007' => [-7.330350, 112.756400],
    ];
    $stCust = $pdo->prepare("UPDATE customers SET latitude = ?, longitude = ? WHERE lead_code = ? AND latitude IS NULL");
    foreach ($custCoords as $code => [$lat, $lng]) {
        $stCust->execute([$lat, $lng, $code]);
    }

    $dirCoords = [
        'SMA Islam Al-Azhar 19' => [-6.259800, 106.811200],
        'Universitas Pembangunan Nusantara' => [-6.225400, 106.831200],
        'Pesantren Modern Darussalam' => [-6.288900, 107.154100],
        'The Pavilion Boutique Hotel Dago' => [-6.883500, 107.615200],
        'Legian Paradise Resort & Spa' => [-8.688100, 115.161900],
        'Astonia Business Hotel Surabaya' => [-7.331900, 112.758100],
        'PT Astra Komponen Presisi' => [-6.286200, 107.151800],
        'PT Sentosa Digital Kapital' => [-6.224800, 106.833400],
        'PT Surya Kemas Industri' => [-7.329600, 112.755900],
    ];
    $stDir = $pdo->prepare("UPDATE prospect_directory SET latitude = ?, longitude = ? WHERE name = ? AND latitude IS NULL");
    foreach ($dirCoords as $name => [$lat, $lng]) {
        $stDir->execute([$lat, $lng, $name]);
    }
}

function migrateBrandToViruzs(PDO $pdo): void
{
    $cur = $pdo->query("SELECT company_name FROM company_settings WHERE id = 1")->fetchColumn();
    if ($cur !== 'Nusantara FiberNet') {
        return;
    }

    $pdo->prepare("
        UPDATE company_settings SET
            company_name = ?, legal_name = ?, tagline = ?, brand_code = ?, address = ?, city = ?,
            phone = ?, whatsapp = ?, email = ?, website = ?, bank_account_name = ?, primary_color = ?, updated_at = ?
        WHERE id = 1
    ")->execute([
        'VIRUZS',
        'PT VIRUZS GLOBAL CONNECTION',
        'Growing Connections, Shaping The Future',
        'VGC',
        'Jl. Cilandak, RT 002 RW 002, Desa Sirnajaya, Kec. Warungkiara, Kab. Sukabumi, Jawa Barat 43362',
        'Sukabumi',
        '+62 889 7639 7034',
        '+62 889 7639 7034',
        'info@viruzs.co.id , info@viruzs.net',
        'www.viruzs.co.id',
        'PT VIRUZS GLOBAL CONNECTION',
        '#491d74',
        date('Y-m-d H:i:s'),
    ]);

    // Refresh existing seeded archived letters to use the new Viruzs letterhead
    require_once __DIR__ . '/../includes/letter_templates.php';
    $company = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch();
    $letters = $pdo->query("SELECT * FROM letters")->fetchAll();
    $upd = $pdo->prepare("UPDATE letters SET letter_number = ?, subject = ?, content_html = ?, updated_at = ? WHERE id = ?");
    foreach ($letters as $l) {
        $cust = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $cust->execute([$l['customer_id']]);
        $custRow = $cust->fetch();
        if (!$custRow) continue;
        $pkgRow = null;
        if (!empty($custRow['package_id'])) {
            $ps = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
            $ps->execute([$custRow['package_id']]);
            $pkgRow = $ps->fetch() ?: null;
        }
        $covRow = null;
        if (!empty($custRow['coverage_area_id'])) {
            $cs = $pdo->prepare("SELECT * FROM coverage_areas WHERE id = ?");
            $cs->execute([$custRow['coverage_area_id']]);
            $covRow = $cs->fetch() ?: null;
        }
        $newNo = str_replace('-NFN/', '-VGC/', $l['letter_number']);
        $built = buildProfessionalLetter($l['letter_type'], $company, $custRow, $pkgRow, $covRow, $newNo, $l['letter_date'], $l['valid_until'] ?: '');
        $upd->execute([$newNo, $built['subject'], $built['html'], date('Y-m-d H:i:s'), $l['id']]);
    }
}

function migrateViruzsStationeryAssets(PDO $pdo): void
{
    $legacyRows = $pdo->query("SELECT id, content_html FROM letters WHERE content_html LIKE '%doc-viruzs-logo-svg%'")->fetchAll();
    if (!$legacyRows) {
        return;
    }

    require_once __DIR__ . '/../includes/helpers.php';
    require_once __DIR__ . '/../includes/letter_templates.php';
    $company = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch();
    if (!$company || stripos((string)($company['company_name'] ?? ''), 'VIRUZS') === false) {
        return;
    }

    $primary = e($company['primary_color'] ?: '#491d74');
    $initials = e(strtoupper(substr(trim((string)($company['brand_code'] ?? 'VGC')), 0, 3)) ?: 'VGC');
    $kopSurat = renderKopSurat($company, $primary, $initials);
    $watermarkHtml = renderViruzsWatermark($primary);
    $footerHtml = renderViruzsFooter($company, $primary);

    $upd = $pdo->prepare("UPDATE letters SET content_html = ?, updated_at = ? WHERE id = ?");
    $now = date('Y-m-d H:i:s');
    foreach ($legacyRows as $row) {
        $html = (string)$row['content_html'];
        if (preg_match('#(<div class="doc-main-content">[\s\S]*?</div>)\s*</div>\s*<div class="doc-viruzs-footer"#', $html, $m)) {
            $newHtml = "<div class=\"doc-sheet doc-sheet-viruzs\" style=\"--doc-primary: {$primary}; --doc-accent: #f27c1e;\">{$watermarkHtml}<div class=\"doc-sheet-top\">{$kopSurat}{$m[1]}</div>{$footerHtml}</div>";
            $upd->execute([$newHtml, $now, $row['id']]);
        }
    }
}

function migrateExtendedSegments(PDO $pdo): void
{
    $pdo->exec("UPDATE customers SET customer_cid = REPLACE(customer_cid, 'NFN-', 'VGC-') WHERE customer_cid LIKE 'NFN-%'");

    if (!tableHasColumn($pdo, 'company_settings', 'extended_segments_migrated')) {
        $colDef = isMySqlDriver($pdo) ? "TINYINT(1) NOT NULL DEFAULT 0" : "INTEGER NOT NULL DEFAULT 0";
        $pdo->exec("ALTER TABLE company_settings ADD COLUMN extended_segments_migrated {$colDef}");
    }

    $done = (int)$pdo->query("SELECT extended_segments_migrated FROM company_settings WHERE id = 1")->fetchColumn();
    if ($done === 1) {
        return;
    }

    $hasReseller = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE segment = 'Mitra Reseller'")->fetchColumn();
    $hasPop = (int)$pdo->query("SELECT COUNT(*) FROM service_packages WHERE segment = 'POP'")->fetchColumn();
    if ($hasReseller === 0 || $hasPop === 0) {
        $ignoreSql = isMySqlDriver($pdo) ? 'INSERT IGNORE INTO' : 'INSERT OR IGNORE INTO';
        $hasSimpleCols = tableHasColumn($pdo, 'service_packages', 'upload_mbps') && tableHasColumn($pdo, 'service_packages', 'cost_price');
        if ($hasSimpleCols) {
            $ins = $pdo->prepare("
                {$ignoreSql} service_packages
                    (code, name, segment, service_type, bandwidth_mbps, upload_mbps, download_mbps, ratio, sla_percent, cost_price, mrc_price, otc_price, ip_public_count, contract_months, features)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            if ($hasReseller === 0) {
                $ins->execute(['RSL-500', 'Mitra Reseller Wholesale 500 Mbps', 'Mitra Reseller', 'Wholesale Dedicated 1:1', 500, 500, 500, '1:1', 99.85, 5530000, 8500000, 3500000, 4, 12, 'Bandwidth Wholesale 1:1 Simetris, VLAN / QinQ Siap, Subnet IP Public /29, Support NOC 24/7']);
                $ins->execute(['RSL-1G', 'Mitra Reseller Metro-E 1 Gbps', 'Mitra Reseller', 'Wholesale Metro-E 1:1', 1000, 1000, 1000, '1:1', 99.9, 9430000, 14500000, 5000000, 8, 24, 'Kapasitas 1 Gbps Full Duplex, BGP Peering / ASN, IP Public /28, Prioritas NOC & Dual Backbone']);
            }
            if ($hasPop === 0) {
                $ins->execute(['POP-2G', 'POP Interconnect & OLT Uplink 2 Gbps', 'POP', 'Backbone Metro-E 1:1', 2000, 2000, 2000, '1:1', 99.95, 15600000, 24000000, 7500000, 16, 24, 'Trunk SFP+ 10G Port, BGP Full Table / IX+IIX Mix, Dual-Ring Protection, SLA 99.95%']);
                $ins->execute(['POP-10G', 'POP Core Capacity 10 Gbps', 'POP', 'Core Backbone 10G', 10000, 10000, 10000, '1:1', 99.98, 42250000, 65000000, 15000000, 32, 36, 'Port 10GBASE-LR Redundan, Peering OpenIXP & IIX, IP Public /27, Monitoring MRTG & NOC Dedicated']);
            }
        } else {
            $ins = $pdo->prepare("
                {$ignoreSql} service_packages
                    (code, name, segment, service_type, bandwidth_mbps, ratio, sla_percent, mrc_price, otc_price, ip_public_count, contract_months, features)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            if ($hasReseller === 0) {
                $ins->execute(['RSL-500', 'Mitra Reseller Wholesale 500 Mbps', 'Mitra Reseller', 'Wholesale Dedicated 1:1', 500, '1:1', 99.85, 8500000, 3500000, 4, 12, 'Bandwidth Wholesale 1:1 Simetris, VLAN / QinQ Siap, Subnet IP Public /29, Support NOC 24/7']);
                $ins->execute(['RSL-1G', 'Mitra Reseller Metro-E 1 Gbps', 'Mitra Reseller', 'Wholesale Metro-E 1:1', 1000, '1:1', 99.9, 14500000, 5000000, 8, 24, 'Kapasitas 1 Gbps Full Duplex, BGP Peering / ASN, IP Public /28, Prioritas NOC & Dual Backbone']);
            }
            if ($hasPop === 0) {
                $ins->execute(['POP-2G', 'POP Interconnect & OLT Uplink 2 Gbps', 'POP', 'Backbone Metro-E 1:1', 2000, '1:1', 99.95, 24000000, 7500000, 16, 24, 'Trunk SFP+ 10G Port, BGP Full Table / IX+IIX Mix, Dual-Ring Protection, SLA 99.95%']);
                $ins->execute(['POP-10G', 'POP Core Capacity 10 Gbps', 'POP', 'Core Backbone 10G', 10000, '1:1', 99.98, 65000000, 15000000, 32, 36, 'Port 10GBASE-LR Redundan, Peering OpenIXP & IIX, IP Public /27, Monitoring MRTG & NOC Dedicated']);
            }
        }
    }

    $pdo->exec("UPDATE company_settings SET extended_segments_migrated = 1 WHERE id = 1");
}

function isDatabaseEmpty(PDO $pdo): bool
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM company_settings')->fetchColumn();
    return $count === 0;
}

function initializeSchema(PDO $pdo): void
{
    if (isMySqlDriver($pdo)) {
        $sqlFile = __DIR__ . '/../database/viruzs_mysql.sql';
        $raw = file_exists($sqlFile) ? (string)file_get_contents($sqlFile) : '';
        $statements = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $raw)));
        foreach ($statements as $stmtSql) {
            if ($stmtSql === '' || str_starts_with($stmtSql, '--')) continue;
            if (preg_match('/^(CREATE DATABASE|USE)\b/i', $stmtSql)) continue;
            $pdo->exec($stmtSql);
        }
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS company_settings (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            company_name TEXT NOT NULL,
            legal_name TEXT NOT NULL,
            tagline TEXT NOT NULL,
            brand_code TEXT NOT NULL DEFAULT 'ISP',
            address TEXT NOT NULL,
            city TEXT NOT NULL,
            phone TEXT NOT NULL,
            whatsapp TEXT NOT NULL,
            email TEXT NOT NULL,
            website TEXT NOT NULL,
            npwp TEXT NOT NULL,
            nib TEXT NOT NULL DEFAULT '',
            director_name TEXT NOT NULL,
            director_title TEXT NOT NULL,
            sales_manager_name TEXT NOT NULL,
            sales_manager_title TEXT NOT NULL,
            bank_name TEXT NOT NULL,
            bank_account_no TEXT NOT NULL,
            bank_account_name TEXT NOT NULL,
            primary_color TEXT NOT NULL DEFAULT '#1e3a8a',
            custom_letter_presets TEXT NOT NULL DEFAULT '{}',
            sidebar_logo_data TEXT NOT NULL DEFAULT '',
            sidebar_show_text INTEGER NOT NULL DEFAULT 1,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS coverage_areas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            area_code TEXT NOT NULL UNIQUE,
            area_name TEXT NOT NULL,
            city TEXT NOT NULL,
            district TEXT NOT NULL,
            pop_name TEXT NOT NULL,
            odp_available INTEGER NOT NULL DEFAULT 1,
            max_capacity_gbps INTEGER NOT NULL DEFAULT 10,
            media_types TEXT NOT NULL DEFAULT 'Fiber Optic, Metro-E',
            latitude REAL DEFAULT NULL,
            longitude REAL DEFAULT NULL,
            notes TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS service_packages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            segment TEXT NOT NULL, -- Sekolah, Hotel, Perusahaan Swasta, Semua Segmen
            service_type TEXT NOT NULL, -- Dedicated 1:1, Broadband Business, Managed Wi-Fi
            bandwidth_mbps INTEGER NOT NULL,
            upload_mbps INTEGER NOT NULL DEFAULT 100,
            download_mbps INTEGER NOT NULL DEFAULT 100,
            ratio TEXT NOT NULL DEFAULT '1:1',
            sla_percent REAL NOT NULL DEFAULT 99.5,
            cost_price REAL NOT NULL DEFAULT 0,
            mrc_price REAL NOT NULL,
            otc_price REAL NOT NULL,
            otc_mode TEXT NOT NULL DEFAULT 'flat',
            otc_per_meter REAL NOT NULL DEFAULT 0,
            otc_free_meters INTEGER NOT NULL DEFAULT 0,
            otc_default_meters INTEGER NOT NULL DEFAULT 150,
            ip_public_count INTEGER NOT NULL DEFAULT 1,
            contract_months INTEGER NOT NULL DEFAULT 12,
            features TEXT NOT NULL DEFAULT '',
            is_active INTEGER NOT NULL DEFAULT 1
        );

        CREATE TABLE IF NOT EXISTS customers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lead_code TEXT NOT NULL UNIQUE,
            company_name TEXT NOT NULL,
            segment TEXT NOT NULL, -- Sekolah, Hotel, Perusahaan Swasta
            sub_segment TEXT DEFAULT '',
            pic_name TEXT NOT NULL,
            pic_title TEXT DEFAULT '',
            pic_phone TEXT NOT NULL,
            pic_email TEXT DEFAULT '',
            address TEXT NOT NULL,
            city TEXT NOT NULL,
            district TEXT DEFAULT '',
            postal_code TEXT DEFAULT '',
            latitude REAL DEFAULT NULL,
            longitude REAL DEFAULT NULL,
            scale_metric_label TEXT DEFAULT '', -- e.g. Jumlah Siswa / Kamar / Karyawan
            scale_metric_value INTEGER DEFAULT 0,
            current_isp TEXT DEFAULT '',
            lead_source TEXT DEFAULT 'Cold Hunting',
            assigned_sales TEXT DEFAULT 'Tim Sales Corporate',
            stage TEXT NOT NULL DEFAULT 'prospek', -- prospek, kualifikasi, survei, penawaran, closing, aktivasi, aktif, batal
            coverage_area_id INTEGER NULL,
            package_id INTEGER NULL,
            bandwidth_need_mbps INTEGER DEFAULT 100,
            estimated_mrc REAL DEFAULT 0,
            estimated_otc REAL DEFAULT 0,
            install_otc_mode TEXT NOT NULL DEFAULT 'flat',
            install_cable_m INTEGER NOT NULL DEFAULT 0,
            install_rate_per_m REAL NOT NULL DEFAULT 0,
            install_free_m INTEGER NOT NULL DEFAULT 0,
            install_base_otc REAL NOT NULL DEFAULT 0,
            discount_percent REAL DEFAULT 0,
            contract_months INTEGER DEFAULT 12,
            ppn_included INTEGER DEFAULT 0,
            priority TEXT DEFAULT 'sedang', -- rendah, sedang, tinggi
            next_followup_date TEXT DEFAULT '',
            survey_date TEXT DEFAULT '',
            survey_status TEXT DEFAULT 'belum', -- belum, terjadwal, layak, perlu_tarikan, tidak_layak
            survey_odp_distance_m INTEGER DEFAULT 0,
            survey_notes TEXT DEFAULT '',
            closing_date TEXT DEFAULT '',
            po_number TEXT DEFAULT '',
            activation_date TEXT DEFAULT '',
            customer_cid TEXT DEFAULT '',
            ip_address TEXT DEFAULT '',
            vlan_id TEXT DEFAULT '',
            router_sn TEXT DEFAULT '',
            speedtest_down_mbps REAL DEFAULT 0,
            speedtest_up_mbps REAL DEFAULT 0,
            latency_ms REAL DEFAULT 0,
            activation_checklist TEXT DEFAULT '{}',
            notes TEXT DEFAULT '',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (coverage_area_id) REFERENCES coverage_areas(id) ON DELETE SET NULL,
            FOREIGN KEY (package_id) REFERENCES service_packages(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS activities (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NOT NULL,
            activity_type TEXT NOT NULL, -- Telepon, WhatsApp, Email, Kunjungan, Survei, Penawaran, Closing, Aktivasi, Catatan
            title TEXT NOT NULL,
            description TEXT DEFAULT '',
            outcome TEXT DEFAULT '',
            created_by TEXT DEFAULT 'Sales Corporate',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS letters (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NOT NULL,
            letter_type TEXT NOT NULL, -- intro, quotation, survey_request, survey_result, pks, spk_activation, bast, invoice
            letter_number TEXT NOT NULL UNIQUE,
            subject TEXT NOT NULL,
            recipient_name TEXT NOT NULL,
            recipient_title TEXT DEFAULT '',
            recipient_company TEXT NOT NULL,
            letter_date TEXT NOT NULL,
            valid_until TEXT DEFAULT '',
            status TEXT NOT NULL DEFAULT 'final', -- draft, final, terkirim, disetujui
            content_html TEXT NOT NULL,
            metadata_json TEXT DEFAULT '{}',
            created_by TEXT DEFAULT 'Sales Corporate',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS prospect_directory (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            segment TEXT NOT NULL,
            sub_segment TEXT DEFAULT '',
            city TEXT NOT NULL,
            district TEXT NOT NULL,
            address TEXT NOT NULL,
            est_scale_label TEXT NOT NULL,
            est_scale_value INTEGER NOT NULL,
            est_bandwidth_mbps INTEGER NOT NULL,
            phone_hint TEXT DEFAULT '',
            coverage_area_id INTEGER NULL,
            latitude REAL DEFAULT NULL,
            longitude REAL DEFAULT NULL,
            is_imported INTEGER NOT NULL DEFAULT 0,
            owner_user_id INTEGER NULL,
            pic_hint TEXT DEFAULT ''
        );

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            full_name TEXT NOT NULL,
            role TEXT NOT NULL,
            customer_id INTEGER NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
        );
    ");
}

function seedInitialData(PDO $pdo): void
{
    // 1. Company Settings
    $pdo->prepare("
        INSERT INTO company_settings (
            id, company_name, legal_name, tagline, brand_code, address, city, phone, whatsapp, email, website,
            npwp, nib, director_name, director_title, sales_manager_name, sales_manager_title,
            bank_name, bank_account_no, bank_account_name, primary_color
        ) VALUES (
            1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ")->execute([
        'VIRUZS',
        'PT VIRUZS GLOBAL CONNECTION',
        'Growing Connections, Shaping The Future',
        'VGC',
        'Jl. Cilandak, RT 002 RW 002, Desa Sirnajaya, Kec. Warungkiara, Kab. Sukabumi, Jawa Barat 43362',
        'Sukabumi',
        '+62 889 7639 7034',
        '+62 889 7639 7034',
        'info@viruzs.co.id , info@viruzs.net',
        'www.viruzs.co.id',
        '01.234.567.8-011.000',
        '1298000345612',
        'Ir. Hendra Wijaya, M.T.',
        'Direktur Utama',
        'Rizky Pratama, S.Kom.',
        'Enterprise Sales Manager',
        'Bank Mandiri',
        '124-00-0987654-3',
        'PT VIRUZS GLOBAL CONNECTION',
        '#491d74',
    ]);

    // 2. Coverage Areas
    $areas = [
        ['ODP-JKT-01', 'Kawasan Bisnis Sudirman - Rasuna Said', 'Jakarta Selatan', 'Setiabudi', 'POP Cyber 1', 1, 100, 'Fiber Optic Dedicated, Metro-E', -6.224100, 106.832700, 'Ring backbone ganda 100G, SLA 99.9%'],
        ['ODP-JKT-02', 'Area Pendidikan Kemang - Kebayoran', 'Jakarta Selatan', 'Kebayoran Baru', 'POP Kemang', 1, 40, 'Fiber Optic Dedicated, Business Fiber', -6.261500, 106.813000, 'Cocok untuk sekolah & kampus'],
        ['ODP-BDG-01', 'Kawasan Wisata & Hotel Dago - Riau', 'Bandung', 'Coblong', 'POP Dago Core', 1, 40, 'Fiber Optic, Managed Hospitality Wi-Fi', -6.885200, 107.613800, 'Coverage penuh area hotel bintang 3-5'],
        ['ODP-SBY-01', 'Kawasan Industri Rungkut - SIER', 'Surabaya', 'Rungkut', 'POP SIER', 1, 80, 'Fiber Optic Dedicated, Metro-E', -7.330800, 112.756800, 'Support VLAN L2P & Redundant Link'],
        ['ODP-BKS-01', 'Kawasan Industri Cikarang - Jababeka', 'Bekasi', 'Cikarang Utara', 'POP Jababeka', 1, 80, 'Fiber Optic Dedicated, Wireless Backup', -6.286900, 107.152600, 'Jalur FO underground & aerial'],
        ['ODP-DPS-01', 'Kawasan Hotel Seminyak - Kuta', 'Badung', 'Kuta Utara', 'POP Denpasar Barat', 1, 40, 'Fiber Optic, Hospitality Managed Wi-Fi', -8.686500, 115.163300, 'Siap integrasi captive portal hotel'],
    ];
    $stmtArea = $pdo->prepare("INSERT INTO coverage_areas (area_code, area_name, city, district, pop_name, odp_available, max_capacity_gbps, media_types, latitude, longitude, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($areas as $a) {
        $stmtArea->execute($a);
    }

    // 3. Service Packages
    $packages = [
        ['EDU-100', 'EduNet Fiber 100 Mbps', 'Sekolah', 'Business Fiber + Content Filter', 100, '1:2', 99.5, 2250000, 1500000, 1, 12, 'Gratis DNS Safe-School (Filter Konten Negatif), 1 IP Public Static, Router MikroTik Dipinjamkan, Support Ujian CBT/ANBK Prioritas'],
        ['EDU-300', 'EduNet Campus Dedicated 300 Mbps', 'Sekolah', 'Dedicated 1:1 + Managed Campus', 300, '1:1', 99.8, 5500000, 2500000, 4, 12, 'Dedicated 1:1 Simetris, 4 IP Public (/29), Bandwidth Management Ruang Lab & Guru, NOC Monitoring 24/7, SLA 99.8%'],
        ['HTL-200', 'Hospitality Fiber 200 Mbps', 'Hotel', 'Dedicated + Captive Portal Ready', 200, '1:1', 99.8, 4800000, 2500000, 2, 12, 'Dedicated 1:1 Simetris, Integrasi PMS/Captive Portal Tamu Hotel, VLAN Tamu & Back-Office Terpisah, Support 24/7'],
        ['HTL-500', 'Hospitality Enterprise 500 Mbps + Managed Wi-Fi', 'Hotel', 'Dedicated 1:1 + Managed Service', 500, '1:1', 99.9, 9500000, 4000000, 4, 24, 'Dedicated 1:1 Dual-Path, Free Pinjam Pakai Core Router, Bandwidth Khusus Ballroom & Meeting Room, SLA 99.9%'],
        ['CRP-100', 'Corporate Dedicated 100 Mbps', 'Perusahaan Swasta', 'Dedicated Fiber 1:1', 100, '1:1', 99.9, 3500000, 2000000, 2, 12, 'Simetris Upload/Download 1:1, 2 IP Public Static, MRTG Live Graph, Priority NOC Handling < 15 Menit'],
        ['CRP-300', 'Corporate Dedicated 300 Mbps', 'Perusahaan Swasta', 'Dedicated Fiber 1:1', 300, '1:1', 99.9, 7800000, 3000000, 4, 24, 'Simetris 1:1, Routing BGP/Static, Subnet /29, Redundant Backbone, Dedicated Account Manager'],
        ['CRP-1G', 'Enterprise Metro-E 1 Gbps', 'Perusahaan Swasta', 'Dedicated Metro-E 1:1', 1000, '1:1', 99.95, 18500000, 5000000, 8, 36, 'Kapasitas 1 Gbps Full Duplex, SLA 99.95%, Dual Last-Mile Protection, IP Public /28'],
    ];
    $stmtPkg = $pdo->prepare("INSERT INTO service_packages (code, name, segment, service_type, bandwidth_mbps, ratio, sla_percent, mrc_price, otc_price, ip_public_count, contract_months, features) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($packages as $p) {
        $stmtPkg->execute($p);
    }

    // 4. Customers across all pipeline stages
    $customers = [
        [
            'LEAD-2026-001', 'SMA Negeri Harapan Bangsa', 'Sekolah', 'SMA / SMK',
            'Drs. Bambang Sutrisno, M.Pd.', 'Wakasek Sarana & Prasarana', '0812-8877-1122', 'sarpras@smanharapan.sch.id',
            'Jl. Kemang Timur No. 45', 'Jakarta Selatan', 'Pasar Minggu', '12510',
            'Jumlah Siswa & Guru', 1250, 'ISP Lama (Sering RTO saat CBT)', 'Pencarian Area', 'Andi Kusuma',
            'penawaran', 2, 2, 300, 5500000, 2500000, 10, 12, 1, 'tinggi',
            '2026-12-21', '2026-12-16', 'layak', 85, 'ODP-JKT-02 berjarak 85m dari ruang server sekolah. Jalur tiang eksisting tersedia.',
            '', '', '', '', '', '', '', 0, 0, 0,
            json_encode(['fo_pull' => false, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]),
            'Persiapan jaringan untuk ujian berbasis komputer (ANBK & UAS) semester genap.'
        ],
        [
            'LEAD-2026-002', 'Grand Dago Heritage Hotel', 'Hotel', 'Hotel Bintang 4',
            'Ibu Citra Maharani', 'IT & Engineering Manager', '0811-2233-4455', 'it.manager@granddago.co.id',
            'Jl. Ir. H. Juanda No. 188', 'Bandung', 'Coblong', '40135',
            'Jumlah Kamar', 165, 'Provider A 150 Mbps', 'Referensi Klien', 'Andi Kusuma',
            'closing', 3, 4, 500, 9500000, 4000000, 5, 24, 1, 'tinggi',
            '2026-12-20', '2026-12-12', 'layak', 40, 'Akses FO langsung ke ruang MDF Basement B1, tersedia rack 42U.',
            '2026-12-18', 'PO/GDH/XII/2026/089', '', '', '', '', '', 0, 0, 0,
            json_encode(['fo_pull' => true, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]),
            'Sudah tanda tangan PKS, jadwal penarikan kabel ke ruang MDF minggu ini.'
        ],
        [
            'LEAD-2026-003', 'PT Maju Logistik Nusantara', 'Perusahaan Swasta', 'Logistik & Manufaktur',
            'Bpk. Dimas Prasetyo', 'Head of IT Infrastructure', '0813-9900-1122', 'dimas.p@majulogistik.co.id',
            'Kawasan Industri Jababeka Blok C-12', 'Bekasi', 'Cikarang Utara', '17530',
            'Jumlah Karyawan & Terminal', 320, 'Dual Link (Butuh Backup Dedicated)', 'Inbound Website', 'Sinta Dewi',
            'aktif', 5, 6, 300, 7800000, 3000000, 0, 24, 1, 'tinggi',
            '', '2026-12-02', 'layak', 120, 'Penarikan kabel FO aerial 120m melalui tiang kawasan.',
            '2026-12-08', 'SPK/MLN/2026/412', '2026-12-14', 'NFN-CRP-261203', '103.188.44.18/29', 'VLAN-1402', 'MK-CCR2004-9981A', 304.8, 301.2, 4.2,
            json_encode(['fo_pull' => true, 'splicing' => true, 'router_config' => true, 'speedtest' => true, 'bast_signed' => true]),
            'Aktivasi selesai & BAST telah ditandatangani. Monitoring NOC aktif.'
        ],
        [
            'LEAD-2026-004', 'Hotel Samudra Sunset Seminyak', 'Hotel', 'Boutique Resort',
            'Bpk. Made Suardana', 'General Manager', '0818-0998-7766', 'gm@samudrasunset.com',
            'Jl. Kayu Aya No. 77, Seminyak', 'Badung', 'Kuta Utara', '80361',
            'Jumlah Kamar & Villa', 84, 'Broadband Ritel (Sering Penuh)', 'Cold Hunting', 'Sinta Dewi',
            'survei', 6, 3, 200, 4800000, 2500000, 0, 12, 1, 'sedang',
            '2026-12-22', '2026-12-21', 'terjadwal', 150, 'Menunggu izin akses atap/shaft oleh pihak engineering hotel.',
            '', '', '', '', '', '', '', 0, 0, 0,
            json_encode(['fo_pull' => false, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]),
            'Mengeluhkan Wi-Fi lambat di jam malam saat okupansi di atas 80%.'
        ],
        [
            'LEAD-2026-005', 'PT Finansial Cipta Sejahtera', 'Perusahaan Swasta', 'Jasa Keuangan & Kantor',
            'Ibu Nadia Kusuma', 'Procurement Manager', '0812-3344-5566', 'procurement@ciptasejahtera.id',
            'Menara Standard Lt. 18, Jl. Jend. Sudirman Kav. 31', 'Jakarta Selatan', 'Setiabudi', '12920',
            'Jumlah Karyawan', 180, 'Existing Fiber 100 Mbps', 'LinkedIn Outreach', 'Andi Kusuma',
            'kualifikasi', 1, 5, 100, 3500000, 2000000, 0, 12, 1, 'sedang',
            '2026-12-20', '', 'belum', 0, '',
            '', '', '', '', '', '', '', 0, 0, 0,
            json_encode(['fo_pull' => false, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]),
            'Membutuhkan link sekunder untuk VPN antar cabang Jakarta-Surabaya.'
        ],
        [
            'LEAD-2026-006', 'SMK Teknologi Mandiri Surabaya', 'Sekolah', 'SMK Kejuruan IT',
            'Bpk. Ahmad Fauzi, S.T.', 'Kepala Lab TKJ', '0856-4411-2233', 'lab.tkj@smkteknologimandiri.sch.id',
            'Jl. Rungkut Madya No. 102', 'Surabaya', 'Rungkut', '60293',
            'Jumlah Siswa', 940, 'Indihome 2 Line', 'Pencarian Area', 'Sinta Dewi',
            'prospek', 4, 1, 100, 2250000, 1500000, 0, 12, 1, 'sedang',
            '2026-12-23', '', 'belum', 0, '',
            '', '', '', '', '', '', '', 0, 0, 0,
            json_encode(['fo_pull' => false, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]),
            'Kandidat kuat untuk paket EduNet 100 Mbps dengan IP Public untuk server e-learning.'
        ],
        [
            'LEAD-2026-007', 'PT Graha Medika Utama', 'Perusahaan Swasta', 'Klinik & Laboratorium',
            'Dr. Ratna Sari', 'Direktur Operasional', '0812-7766-5544', 'ops@grahamedika.co.id',
            'Jl. Raya Rungkut Industri No. 25', 'Surabaya', 'Rungkut', '60292',
            'Jumlah Pegawai & Alat Medis', 95, 'ISP Lokal', 'Cold Hunting', 'Andi Kusuma',
            'aktivasi', 4, 5, 100, 3500000, 2000000, 5, 12, 1, 'tinggi',
            '2026-12-19', '2026-12-10', 'layak', 65, 'Tarik kabel 65m dari ODP-SBY-01 langsung ke ruang server klinik.',
            '2026-12-15', 'PO/GMU/2026/114', '', 'NFN-CRP-261207', '103.188.45.10/30', 'VLAN-1108', 'MK-RB5009-3312B', 102.4, 101.8, 5.1,
            json_encode(['fo_pull' => true, 'splicing' => true, 'router_config' => true, 'speedtest' => true, 'bast_signed' => false]),
            'Kabel & router sudah terpasang dan lolos uji. Tinggal penandatanganan BAST hari ini.'
        ],
    ];

    $stmtCust = $pdo->prepare("
        INSERT INTO customers (
            lead_code, company_name, segment, sub_segment, pic_name, pic_title, pic_phone, pic_email,
            address, city, district, postal_code, scale_metric_label, scale_metric_value, current_isp,
            lead_source, assigned_sales, stage, coverage_area_id, package_id, bandwidth_need_mbps,
            estimated_mrc, estimated_otc, discount_percent, contract_months, ppn_included, priority,
            next_followup_date, survey_date, survey_status, survey_odp_distance_m, survey_notes,
            closing_date, po_number, activation_date, customer_cid, ip_address, vlan_id, router_sn,
            speedtest_down_mbps, speedtest_up_mbps, latency_ms, activation_checklist, notes
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    foreach ($customers as $c) {
        $stmtCust->execute($c);
    }
    $custCoords = [
        'LEAD-2026-001' => [-6.262180, 106.813450],
        'LEAD-2026-002' => [-6.884920, 107.613650],
        'LEAD-2026-003' => [-6.287750, 107.153350],
        'LEAD-2026-004' => [-8.687550, 115.162400],
        'LEAD-2026-005' => [-6.223650, 106.831950],
        'LEAD-2026-006' => [-7.331650, 112.757450],
        'LEAD-2026-007' => [-7.330350, 112.756400],
    ];
    $stCustCoord = $pdo->prepare("UPDATE customers SET latitude = ?, longitude = ? WHERE lead_code = ?");
    foreach ($custCoords as $code => [$lat, $lng]) {
        $stCustCoord->execute([$lat, $lng, $code]);
    }

    // 5. Activities
    $activities = [
        [1, 'Kunjungan', 'Presentasi ke Wakasek Sarpras SMA Negeri Harapan Bangsa', 'Menjelaskan paket EduNet 300 Mbps dengan proteksi konten aman & prioritas CBT.', 'Tertarik, minta surat penawaran resmi', 'Andi Kusuma'],
        [1, 'Survei', 'Survei Teknis Lokasi Sekolah', 'Jarak ke ODP-JKT-02 hanya 85 meter, jalur tiang aman.', 'Layak instalasi', 'Tim Teknis'],
        [2, 'Penawaran', 'Pengiriman Penawaran Hospitality 500 Mbps', 'Menyertakan simulasi VLAN tamu & meeting room.', 'Disetujui GM & IT Manager', 'Andi Kusuma'],
        [2, 'Closing', 'Penerimaan PO & Penandatanganan PKS', 'PO No. PO/GDH/XII/2026/089 diterima untuk kontrak 24 bulan.', 'Deal Won', 'Andi Kusuma'],
        [3, 'Aktivasi', 'Aktivasi & Pengujian Bandwidth Selesai', 'Speedtest 304.8 Mbps Down / 301.2 Mbps Up, latency 4.2 ms. BAST ditandatangani.', 'Aktif & Billing Berjalan', 'Tim NOC'],
        [7, 'Aktivasi', 'Splicing FO & Konfigurasi Router MikroTik RB5009', 'IP Public 103.188.45.10/30 sudah aktif dan termonitor di NOC.', 'Menunggu TTD BAST', 'Tim NOC'],
    ];
    $stmtAct = $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)");
    foreach ($activities as $act) {
        $stmtAct->execute($act);
    }

    // 6. Prospect Directory (Smart Target Finder database for Sekolah, Hotel, Perusahaan Swasta)
    $directory = [
        ['SMA Islam Al-Azhar 19', 'Sekolah', 'SMA Swasta', 'Jakarta Selatan', 'Kebayoran Baru', 'Jl. Wijaya IX No. 22', 'Siswa & Guru', 1100, 200, '021-720xxxx', 2, -6.259800, 106.811200],
        ['Universitas Pembangunan Nusantara', 'Sekolah', 'Perguruan Tinggi', 'Jakarta Selatan', 'Setiabudi', 'Jl. RS Fatmawati Raya', 'Mahasiswa & Dosen', 4500, 1000, '021-765xxxx', 1, -6.225400, 106.831200],
        ['Pesantren Modern Darussalam', 'Sekolah', 'Pondok Pesantren', 'Bekasi', 'Cikarang Utara', 'Jl. Raya Industri No. 9', 'Santri & Pengajar', 1600, 300, '021-890xxxx', 5, -6.288900, 107.154100],
        ['The Pavilion Boutique Hotel Dago', 'Hotel', 'Hotel Bintang 4', 'Bandung', 'Coblong', 'Jl. Bukit Pakar Timur No. 14', 'Kamar Hotel', 120, 300, '022-250xxxx', 3, -6.883500, 107.615200],
        ['Legian Paradise Resort & Spa', 'Hotel', 'Resort Bintang 5', 'Badung', 'Kuta Utara', 'Jl. Pantai Berawa No. 88', 'Kamar & Villa', 210, 500, '0361-47xxxx', 6, -8.688100, 115.161900],
        ['Astonia Business Hotel Surabaya', 'Hotel', 'Hotel Bisnis', 'Surabaya', 'Rungkut', 'Jl. Raya Kalirungkut No. 55', 'Kamar & Ballroom', 145, 300, '031-843xxxx', 4, -7.331900, 112.758100],
        ['PT Astra Komponen Presisi', 'Perusahaan Swasta', 'Manufaktur Otomotif', 'Bekasi', 'Cikarang Utara', 'Kawasan Jababeka II Blok K-5', 'Karyawan & Mesin IoT', 650, 500, '021-898xxxx', 5, -6.286200, 107.151800],
        ['PT Sentosa Digital Kapital', 'Perusahaan Swasta', 'Fintech & IT Office', 'Jakarta Selatan', 'Setiabudi', 'Menara Karya Lt. 12, Jl. HR Rasuna Said', 'Karyawan IT', 240, 300, '021-579xxxx', 1, -6.224800, 106.833400],
        ['PT Surya Kemas Industri', 'Perusahaan Swasta', 'Pabrik Packaging', 'Surabaya', 'Rungkut', 'Jl. Berbek Industri IV No. 18', 'Karyawan & Gudang', 280, 200, '031-841xxxx', 4, -7.329600, 112.755900],
    ];
    $stmtDir = $pdo->prepare("INSERT INTO prospect_directory (name, segment, sub_segment, city, district, address, est_scale_label, est_scale_value, est_bandwidth_mbps, phone_hint, coverage_area_id, latitude, longitude) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    foreach ($directory as $d) {
        $stmtDir->execute($d);
    }

    // 7. Sample Archived Official Letters (Quotation & BAST)
    require_once __DIR__ . '/../includes/letter_templates.php';
    $companyRow = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch();
    if ($companyRow) {
        $samples = [
            ['id' => 1, 'pkg' => 2, 'cov' => 2, 'type' => 'quotation', 'date' => '2026-12-17', 'valid' => '2026-12-31', 'status' => 'terkirim', 'by' => 'Andi Kusuma'],
            ['id' => 3, 'pkg' => 6, 'cov' => 5, 'type' => 'bast', 'date' => '2026-12-14', 'valid' => '', 'status' => 'disetujui', 'by' => 'Tim NOC'],
        ];
        $stmtInsLetter = $pdo->prepare("INSERT INTO letters (customer_id, letter_type, letter_number, subject, recipient_name, recipient_title, recipient_company, letter_date, valid_until, status, content_html, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($samples as $sm) {
            $custRow = $pdo->query("SELECT * FROM customers WHERE id = " . (int)$sm['id'])->fetch();
            $pkgRow = $pdo->query("SELECT * FROM service_packages WHERE id = " . (int)$sm['pkg'])->fetch() ?: null;
            $covRow = $pdo->query("SELECT * FROM coverage_areas WHERE id = " . (int)$sm['cov'])->fetch() ?: null;
            if ($custRow) {
                $no = generateLetterNumber($pdo, $sm['type'], $companyRow['brand_code'], $sm['date']);
                $built = buildProfessionalLetter($sm['type'], $companyRow, $custRow, $pkgRow, $covRow, $no, $sm['date'], $sm['valid']);
                $stmtInsLetter->execute([
                    $custRow['id'], $sm['type'], $no, $built['subject'],
                    $custRow['pic_name'], $custRow['pic_title'], $custRow['company_name'],
                    $sm['date'], $sm['valid'], $sm['status'], $built['html'], $sm['by']
                ]);
            }
        }
    }
}
