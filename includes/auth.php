<?php
declare(strict_types=1);

/**
 * Session-based Authentication & Role-Based Access Control (RBAC) helpers.
 * Roles: admin, sales, noc, finance, pelanggan
 */

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('VIRUZS_CRM_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function getRoleMeta(string $role): array
{
    return match ($role) {
        'admin' => ['label' => 'Admin / Manager', 'badge' => 'role-admin', 'color' => '#491d74'],
        'sales' => ['label' => 'Sales', 'badge' => 'role-sales', 'color' => '#2563eb'],
        'noc' => ['label' => 'Tim NOC / Teknis', 'badge' => 'role-noc', 'color' => '#d97706'],
        'finance' => ['label' => 'Finance & Billing', 'badge' => 'role-finance', 'color' => '#059669'],
        'pelanggan' => ['label' => 'Portal Pelanggan', 'badge' => 'role-pelanggan', 'color' => '#0f766e'],
        default => ['label' => 'User', 'badge' => 'role-sales', 'color' => '#64748b'],
    };
}

function formatPublicUser(array $row): array
{
    $role = (string)($row['role'] ?? 'sales');
    $meta = getRoleMeta($role);
    return [
        'id' => (int)$row['id'],
        'username' => (string)$row['username'],
        'full_name' => (string)$row['full_name'],
        'role' => $role,
        'role_label' => $meta['label'],
        'customer_id' => !empty($row['customer_id']) ? (int)$row['customer_id'] : null,
        'is_active' => (int)($row['is_active'] ?? 1),
    ];
}

function getCurrentUser(PDO $pdo): ?array
{
    startAppSession();
    $uid = (int)($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT id, username, full_name, role, customer_id, is_active FROM users WHERE id = ? AND is_active = 1");
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }
    return formatPublicUser($row);
}

function requireAuth(PDO $pdo): array
{
    $user = getCurrentUser($pdo);
    if (!$user) {
        jsonResponse(['error' => 'Sesi berakhir atau belum login. Silakan login terlebih dahulu.', 'auth_required' => true], 401);
    }
    return $user;
}

function requireRole(array $user, array $allowedRoles, string $message = 'Anda tidak memiliki hak akses untuk fitur ini.'): void
{
    if (!in_array($user['role'], $allowedRoles, true)) {
        jsonResponse(['error' => $message], 403);
    }
}

function canAccessCustomer(array $user, array $customerRow): bool
{
    $role = $user['role'];
    if ($role === 'admin') {
        return true;
    }
    if ($role === 'sales') {
        return (int)($customerRow['assigned_user_id'] ?? 0) === (int)$user['id'];
    }
    if ($role === 'noc') {
        return in_array((string)($customerRow['stage'] ?? ''), ['survei', 'penawaran', 'closing', 'aktivasi', 'aktif'], true);
    }
    if ($role === 'finance') {
        return in_array((string)($customerRow['stage'] ?? ''), ['penawaran', 'closing', 'aktivasi', 'aktif'], true);
    }
    if ($role === 'pelanggan') {
        return (int)($customerRow['id'] ?? 0) > 0 && (int)($customerRow['id'] ?? 0) === (int)($user['customer_id'] ?? 0);
    }
    return false;
}

function assertCustomerAccess(PDO $pdo, array $user, int $customerId): array
{
    if ($customerId <= 0) {
        jsonResponse(['error' => 'ID pelanggan tidak valid'], 422);
    }
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$customerId]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonResponse(['error' => 'Pelanggan tidak ditemukan'], 404);
    }
    if (!canAccessCustomer($user, $row)) {
        jsonResponse(['error' => 'Akses ditolak: Anda tidak berhak membuka data pelanggan ini.'], 403);
    }
    return $row;
}

function canIssueLetterType(string $role, string $letterType): bool
{
    return match ($role) {
        'admin' => true,
        'sales' => in_array($letterType, ['intro', 'pricelist', 'survey_request', 'quotation', 'pks', 'service_change'], true),
        'noc' => in_array($letterType, ['survey_request', 'survey_result', 'spk_activation', 'bast', 'service_change'], true),
        'finance' => in_array($letterType, ['invoice', 'pricelist', 'pks', 'service_change'], true),
        default => false,
    };
}

function recordAuditLog(PDO $pdo, ?array $user, string $action, string $targetType = '', ?int $targetId = null, string $detail = ''): void
{
    try {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $pdo->prepare("
            INSERT INTO audit_logs (user_id, username, user_role, action, target_type, target_id, detail, ip_address, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $user ? (int)$user['id'] : null,
            $user ? (string)$user['username'] : 'system',
            $user ? (string)$user['role'] : '',
            $action,
            $targetType,
            $targetId,
            $detail,
            $ip,
            date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        // Non-fatal: logging must not block operational workflow
    }
}
