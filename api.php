<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/letter_templates.php';
require_once __DIR__ . '/includes/auth.php';

try {
    $pdo = getDb();
    startAppSession();
    $action = $_GET['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    switch ($action) {
        case 'login':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            handleLogin($pdo, readJsonInput());
            break;

        case 'logout':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            handleLogout();
            break;

        case 'me':
            handleMe($pdo);
            break;

        case 'list_users':
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat mengelola akun pengguna.');
            handleListUsers($pdo);
            break;

        case 'save_user':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat menyimpan akun pengguna.');
            handleSaveUser($pdo, readJsonInput());
            break;

        case 'delete_user':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat menghapus akun pengguna.');
            handleDeleteUser($pdo, $u, readJsonInput());
            break;

        case 'audit_logs':
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat melihat Audit Trail sistem.');
            handleAuditLogs($pdo);
            break;

        case 'sync_sqlite_to_mysql':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat menjalankan sinkronisasi database.');
            handleSyncSqliteToMySql($pdo, $u);
            break;

        case 'bootstrap':
            $u = requireAuth($pdo);
            handleBootstrap($pdo, $u);
            break;

        case 'save_customer':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales yang dapat menambah/mengubah profil prospek.');
            handleSaveCustomer($pdo, $u, readJsonInput());
            break;

        case 'delete_customer':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Anda tidak memiliki hak menghapus data pelanggan.');
            handleDeleteCustomer($pdo, $u, readJsonInput());
            break;

        case 'delete_customers_bulk':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang diizinkan menghapus pelanggan secara massal.');
            handleDeleteCustomersBulk($pdo, readJsonInput());
            break;

        case 'move_stage':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc'], 'Anda tidak memiliki izin mengubah tahap prospek.');
            handleMoveStage($pdo, $u, readJsonInput());
            break;

        case 'move_stages_bulk':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Anda tidak memiliki izin memindahkan tahap secara massal.');
            handleMoveStagesBulk($pdo, $u, readJsonInput());
            break;

        case 'pipeline_auto_sweep':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales yang dapat menjalankan Auto-Sweep.');
            handlePipelineAutoSweep($pdo, $u);
            break;

        case 'auto_issue_letter':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Anda tidak memiliki hak menerbitkan surat resmi.');
            handleAutoIssueLetter($pdo, $u, readJsonInput());
            break;

        case 'customize_letter':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Anda tidak memiliki hak mengubah isi surat.');
            handleCustomizeLetter($pdo, $u, readJsonInput());
            break;

        case 'issue_pricelist':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'finance'], 'Hanya Admin, Sales, atau Finance yang dapat menerbitkan List Harga.');
            handleIssuePricelist($pdo, $u, readJsonInput());
            break;

        case 'reset_letter_preset':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin yang dapat mereset template segmen default.');
            handleResetLetterPreset($pdo, readJsonInput());
            break;

        case 'save_brand_logo':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat mengubah logo & identitas aplikasi.');
            handleSaveBrandLogo($pdo, readJsonInput());
            break;

        case 'save_survey':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc'], 'Hanya Admin, NOC, atau Sales pemilik prospek yang dapat memperbarui hasil survei.');
            handleSaveSurvey($pdo, $u, readJsonInput());
            break;

        case 'save_activation':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'noc'], 'Hanya Tim NOC atau Admin yang dapat mengisi parameter aktivasi & mengaktifkan layanan.');
            handleSaveActivation($pdo, $u, readJsonInput());
            break;

        case 'add_activity':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Akun pelanggan bersifat baca-saja.');
            handleAddActivity($pdo, $u, readJsonInput());
            break;

        case 'import_prospect':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales yang dapat mengimpor prospek.');
            handleImportProspect($pdo, $u, readJsonInput());
            break;

        case 'import_prospects_bulk':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales yang dapat mengimpor prospek massal.');
            handleImportProspectsBulk($pdo, $u, readJsonInput());
            break;

        case 'save_directory_prospect':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales yang dapat mengelola target direktori.');
            handleSaveDirectoryProspect($pdo, $u, readJsonInput());
            break;

        case 'delete_directory_prospect':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales pemilik target yang dapat menghapus target.');
            handleDeleteDirectoryProspect($pdo, $u, readJsonInput());
            break;

        case 'import_csv_leads':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales yang dapat mengimpor CSV.');
            handleImportCsvLeads($pdo, $u, readJsonInput());
            break;

        case 'preview_letter':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Anda tidak memiliki hak membuat pratinjau surat.');
            handlePreviewLetter($pdo, $u, readJsonInput());
            break;

        case 'save_letter':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Anda tidak memiliki hak menerbitkan surat.');
            handleSaveLetter($pdo, $u, readJsonInput());
            break;

        case 'update_letter':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Anda tidak memiliki hak mengubah surat.');
            handleUpdateLetter($pdo, $u, readJsonInput());
            break;

        case 'delete_letter':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales pemilik prospek yang dapat menghapus arsip surat.');
            handleDeleteLetter($pdo, $u, readJsonInput());
            break;

        case 'save_package':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat mengubah paket & harga modal/jual.');
            handleSavePackage($pdo, readJsonInput());
            break;

        case 'delete_package':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat menghapus paket internet.');
            handleDeletePackage($pdo, readJsonInput());
            break;

        case 'save_coverage':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'noc'], 'Hanya Admin atau Tim NOC yang dapat mengelola area coverage POP.');
            handleSaveCoverage($pdo, readJsonInput());
            break;

        case 'delete_coverage':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'noc'], 'Hanya Admin atau Tim NOC yang dapat menghapus area coverage POP.');
            handleDeleteCoverage($pdo, readJsonInput());
            break;

        case 'save_settings':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin'], 'Hanya Admin / Manager yang dapat mengubah pengaturan perusahaan.');
            handleSaveSettings($pdo, readJsonInput());
            break;

        case 'save_billing_invoice':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat mengelola invoice penagihan.');
            handleSaveBillingInvoice($pdo, $u, readJsonInput());
            break;

        case 'generate_monthly_invoices':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat menerbitkan tagihan bulanan massal.');
            handleGenerateMonthlyInvoices($pdo, $u, readJsonInput());
            break;

        case 'record_billing_payment':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat mencatat pembayaran invoice.');
            handleRecordBillingPayment($pdo, $u, readJsonInput());
            break;

        case 'update_billing_invoice_status':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat mengubah status invoice.');
            handleUpdateBillingInvoiceStatus($pdo, $u, readJsonInput());
            break;

        case 'delete_billing_invoice':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat menghapus invoice.');
            handleDeleteBillingInvoice($pdo, $u, readJsonInput());
            break;

        case 'delete_billing_payment':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat membatalkan catatan pembayaran.');
            handleDeleteBillingPayment($pdo, $u, readJsonInput());
            break;

        case 'render_billing_invoice_html':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance', 'pelanggan'], 'Anda tidak memiliki hak melihat dokumen invoice.');
            handleRenderBillingInvoiceHtml($pdo, $u, readJsonInput());
            break;

        case 'render_financial_report_html':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat mencetak laporan keuangan.');
            handleRenderFinancialReportHtml($pdo, readJsonInput());
            break;

        case 'provision_portal_account':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales'], 'Hanya Admin atau Sales pemilik pelanggan yang dapat mengatur akun Portal Pelanggan.');
            handleProvisionPortalAccount($pdo, $u, readJsonInput());
            break;

        case 'portal_submit_payment_confirmation':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['pelanggan'], 'Endpoint ini khusus untuk akun Portal Pelanggan.');
            handlePortalSubmitPaymentConfirmation($pdo, $u, readJsonInput());
            break;

        case 'review_payment_confirmation':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'finance'], 'Hanya Admin atau Finance yang dapat memverifikasi pembayaran pelanggan.');
            handleReviewPaymentConfirmation($pdo, $u, readJsonInput());
            break;

        case 'portal_create_ticket':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['pelanggan'], 'Endpoint ini khusus untuk pengajuan tiket dari Portal Pelanggan.');
            handlePortalCreateTicket($pdo, $u, readJsonInput());
            break;

        case 'reply_customer_ticket':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Hanya tim internal yang dapat membalas tiket pelanggan.');
            handleReplyCustomerTicket($pdo, $u, readJsonInput());
            break;

        case 'portal_submit_po':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['pelanggan'], 'Endpoint ini khusus untuk konfirmasi PO dari Portal Pelanggan.');
            handlePortalSubmitPo($pdo, $u, readJsonInput());
            break;

        case 'issue_service_change_letter':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            requireRole($u, ['admin', 'sales', 'noc', 'finance'], 'Role Anda tidak berhak menerbitkan surat perubahan paket.');
            handleIssueServiceChangeLetter($pdo, $u, readJsonInput());
            break;

        case 'change_own_password':
            if ($method !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);
            $u = requireAuth($pdo);
            handleChangeOwnPassword($pdo, $u, readJsonInput());
            break;

        default:
            jsonResponse(['error' => 'Unknown action'], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}

function handleLogin(PDO $pdo, array $in): void
{
    $username = strtolower(trim((string)($in['username'] ?? '')));
    $password = (string)($in['password'] ?? '');
    if ($username === '' || $password === '') {
        jsonResponse(['error' => 'Username dan password wajib diisi.'], 422);
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(username) = ?");
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, (string)$row['password_hash'])) {
        jsonResponse(['error' => 'Username atau password tidak valid.'], 401);
    }
    if ((int)$row['is_active'] !== 1) {
        jsonResponse(['error' => 'Akun Anda sedang dinonaktifkan oleh Admin.'], 403);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$row['id'];
    $pubUser = formatPublicUser($row);
    recordAuditLog($pdo, $pubUser, 'login', 'user', (int)$row['id'], "Login berhasil sebagai {$pubUser['role_label']}");
    jsonResponse(['ok' => true, 'user' => $pubUser]);
}

function handleLogout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
    jsonResponse(['ok' => true]);
}

function handleMe(PDO $pdo): void
{
    $user = getCurrentUser($pdo);
    $s = $pdo->query("SELECT company_name, legal_name, brand_code, sidebar_logo_data, sidebar_show_text, sidebar_logo_height, sidebar_logo_align, sidebar_logo_offset_x, sidebar_logo_offset_y, primary_color FROM company_settings WHERE id = 1")->fetch() ?: [];
    jsonResponse([
        'ok' => true,
        'authenticated' => (bool)$user,
        'user' => $user,
        'brand' => $s,
        'db_info' => ($user && $user['role'] === 'admin') ? getDbInfo() : null,
    ]);
}

function handleListUsers(PDO $pdo): void
{
    $users = $pdo->query("
        SELECT u.id, u.username, u.full_name, u.role, u.customer_id, u.is_active, u.created_at,
               c.company_name AS customer_name,
               (SELECT COUNT(*) FROM customers cx WHERE cx.assigned_user_id = u.id) AS assigned_count
        FROM users u
        LEFT JOIN customers c ON c.id = u.customer_id
        ORDER BY CASE u.role
            WHEN 'admin' THEN 1
            WHEN 'sales' THEN 2
            WHEN 'noc' THEN 3
            WHEN 'finance' THEN 4
            WHEN 'pelanggan' THEN 5
            ELSE 6 END, u.id ASC
    ")->fetchAll();
    $customers = $pdo->query("SELECT id, lead_code, company_name, city FROM customers ORDER BY company_name ASC")->fetchAll();
    $logs = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 100")->fetchAll();
    jsonResponse([
        'ok' => true,
        'users' => $users,
        'customers' => $customers,
        'audit_logs' => $logs,
        'db_info' => getDbInfo(),
    ]);
}

function handleAuditLogs(PDO $pdo): void
{
    $logs = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 150")->fetchAll();
    jsonResponse(['ok' => true, 'logs' => $logs, 'db_info' => getDbInfo()]);
}

function handleSyncSqliteToMySql(PDO $pdo, array $user): void
{
    $res = syncSqliteToMySqlNow();
    recordAuditLog($pdo, $user, 'sync_mysql', 'database', null, $res['message'] ?? 'Migrasi SQLite ke MySQL');
    jsonResponse($res);
}

function handleSaveUser(PDO $pdo, array $in): void
{
    $id = !empty($in['id']) ? (int)$in['id'] : null;
    $username = strtolower(trim((string)($in['username'] ?? '')));
    $fullName = trim((string)($in['full_name'] ?? ''));
    $role = trim((string)($in['role'] ?? 'sales'));
    $password = (string)($in['password'] ?? '');
    $customerId = ($role === 'pelanggan' && !empty($in['customer_id'])) ? (int)$in['customer_id'] : null;
    $isActive = array_key_exists('is_active', $in) ? (!empty($in['is_active']) ? 1 : 0) : 1;

    if ($username === '' || $fullName === '') {
        jsonResponse(['error' => 'Username dan Nama Lengkap wajib diisi.'], 422);
    }
    if (!preg_match('/^[a-z0-9._-]{3,32}$/', $username)) {
        jsonResponse(['error' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau strip (3–32 karakter).'], 422);
    }
    if (!in_array($role, ['admin', 'sales', 'noc', 'finance', 'pelanggan'], true)) {
        jsonResponse(['error' => 'Role pengguna tidak valid.'], 422);
    }
    if ($role === 'pelanggan' && !$customerId) {
        jsonResponse(['error' => 'Akun Portal Pelanggan wajib ditautkan ke salah satu Pelanggan.'], 422);
    }
    if ($role === 'pelanggan' && $customerId) {
        $chkCust = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE id = ?");
        $chkCust->execute([$customerId]);
        if ((int)$chkCust->fetchColumn() === 0) {
            jsonResponse(['error' => 'Perusahaan pelanggan yang dipilih tidak ditemukan.'], 422);
        }
    }

    $now = date('Y-m-d H:i:s');
    try {
        if ($id) {
            $oldStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $oldStmt->execute([$id]);
            $old = $oldStmt->fetch();
            if (!$old) jsonResponse(['error' => 'User tidak ditemukan.'], 404);

            // Prevent locking out the last active admin
            if ($old['role'] === 'admin' && ($role !== 'admin' || $isActive === 0)) {
                $otherAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id != " . (int)$id)->fetchColumn();
                if ($otherAdmins === 0) {
                    jsonResponse(['error' => 'Harus menyisakan minimal 1 akun Admin aktif.'], 422);
                }
            }

            if (trim($password) !== '') {
                $pdo->prepare("
                    UPDATE users SET username = ?, password_hash = ?, full_name = ?, role = ?, customer_id = ?, is_active = ?, updated_at = ?
                    WHERE id = ?
                ")->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role, $customerId, $isActive, $now, $id]);
            } else {
                $pdo->prepare("
                    UPDATE users SET username = ?, full_name = ?, role = ?, customer_id = ?, is_active = ?, updated_at = ?
                    WHERE id = ?
                ")->execute([$username, $fullName, $role, $customerId, $isActive, $now, $id]);
            }

            if ($role === 'sales') {
                $pdo->prepare("UPDATE customers SET assigned_sales = ? WHERE assigned_user_id = ?")->execute([$fullName, $id]);
            }
        } else {
            if (strlen(trim($password)) < 4) {
                jsonResponse(['error' => 'Password minimal 4 karakter untuk akun baru.'], 422);
            }
            $pdo->prepare("
                INSERT INTO users (username, password_hash, full_name, role, customer_id, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role, $customerId, $isActive, $now, $now]);
        }
    } catch (PDOException $e) {
        if (isDuplicateKeyException($e)) {
            jsonResponse(['error' => "Username '{$username}' sudah digunakan."], 422);
        }
        throw $e;
    }
    recordAuditLog($pdo, getCurrentUser($pdo), 'save_user', 'user', $id, ($id ? 'Update' : 'Tambah') . " user {$username} ({$role})");
    jsonResponse(['ok' => true]);
}

function handleDeleteUser(PDO $pdo, array $currentUser, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID user tidak valid.'], 422);
    if ($id === (int)$currentUser['id']) {
        jsonResponse(['error' => 'Tidak dapat menghapus akun yang sedang Anda gunakan.'], 422);
    }
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $targetRole = $stmt->fetchColumn();
    if (!$targetRole) jsonResponse(['error' => 'User tidak ditemukan.'], 404);
    if ($targetRole === 'admin') {
        $otherAdmins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id != {$id}")->fetchColumn();
        if ($otherAdmins === 0) {
            jsonResponse(['error' => 'Tidak dapat menghapus satu-satunya akun Admin aktif.'], 422);
        }
    }
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    recordAuditLog($pdo, $currentUser, 'delete_user', 'user', $id, "Hapus user ID {$id} ({$targetRole})");
    jsonResponse(['ok' => true]);
}

function buildCustomerScopeSql(array $user, string $alias = 'c'): array
{
    $role = $user['role'];
    if ($role === 'admin') {
        return ['1=1', []];
    }
    if ($role === 'sales') {
        return ["{$alias}.assigned_user_id = ?", [(int)$user['id']]];
    }
    if ($role === 'noc') {
        return ["{$alias}.stage IN ('survei', 'penawaran', 'closing', 'aktivasi', 'aktif')", []];
    }
    if ($role === 'finance') {
        return ["{$alias}.stage IN ('penawaran', 'closing', 'aktivasi', 'aktif')", []];
    }
    if ($role === 'pelanggan') {
        $cid = (int)($user['customer_id'] ?? 0);
        return $cid > 0 ? ["{$alias}.id = ?", [$cid]] : ['1=0', []];
    }
    return ['1=0', []];
}

function handleBootstrap(PDO $pdo, array $user): void
{
    $role = $user['role'];
    $settings = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];

    // Packages: hide Harga Modal (cost_price) from non-admin/non-finance roles
    if ($role === 'pelanggan') {
        $packages = [];
    } else {
        $packages = $pdo->query("SELECT * FROM service_packages ORDER BY segment, bandwidth_mbps ASC")->fetchAll();
        if (!in_array($role, ['admin', 'finance'], true)) {
            foreach ($packages as &$pkg) {
                $pkg['cost_price'] = null;
            }
            unset($pkg);
        }
    }

    $coverages = $role === 'pelanggan'
        ? []
        : $pdo->query("SELECT * FROM coverage_areas ORDER BY city, area_code ASC")->fetchAll();

    [$custWhere, $custParams] = buildCustomerScopeSql($user, 'c');

    $stmtCust = $pdo->prepare("
        SELECT c.*,
               p.name AS package_name, p.code AS package_code, p.sla_percent AS package_sla, p.service_type AS package_service_type,
               p.otc_mode AS package_otc_mode, p.otc_per_meter AS package_otc_per_meter, p.otc_free_meters AS package_otc_free_meters, p.otc_price AS package_otc_base,
               ca.area_code AS coverage_code, ca.area_name AS coverage_name, ca.pop_name AS coverage_pop,
               ca.latitude AS coverage_lat, ca.longitude AS coverage_lng,
               (SELECT COUNT(*) FROM letters l WHERE l.customer_id = c.id) AS letter_count,
               (SELECT COUNT(*) FROM activities a WHERE a.customer_id = c.id) AS activity_count
        FROM customers c
        LEFT JOIN service_packages p ON p.id = c.package_id
        LEFT JOIN coverage_areas ca ON ca.id = c.coverage_area_id
        WHERE {$custWhere}
        ORDER BY c.updated_at DESC, c.id DESC
    ");
    $stmtCust->execute($custParams);
    $customers = $stmtCust->fetchAll();

    if ($role === 'noc') {
        foreach ($customers as &$cRow) {
            $cRow['estimated_mrc'] = 0;
            $cRow['estimated_otc'] = 0;
            $cRow['discount_percent'] = 0;
        }
        unset($cRow);
    }
    if ($role === 'pelanggan') {
        // Strip internal sales/hunting fields from client portal payload
        unset($settings['custom_letter_presets']);
        foreach ($customers as &$cRow) {
            $cRow['notes'] = '';
            $cRow['lead_source'] = '';
            $cRow['discount_percent'] = 0;
        }
        unset($cRow);
    }

    $actExtraWhere = $role === 'pelanggan'
        ? " AND a.activity_type IN ('Penawaran', 'Survei', 'Closing', 'Aktivasi', 'billing', 'payment', 'portal', 'ticket')"
        : "";
    $stmtAct = $pdo->prepare("
        SELECT a.*, c.company_name, c.segment
        FROM activities a
        JOIN customers c ON c.id = a.customer_id
        WHERE {$custWhere}{$actExtraWhere}
        ORDER BY a.id DESC
        LIMIT 500
    ");
    $stmtAct->execute($custParams);
    $activities = $stmtAct->fetchAll();

    $letterExtraWhere = $role === 'pelanggan'
        ? " AND l.letter_type IN ('intro', 'pricelist', 'quotation', 'survey_result', 'pks', 'bast', 'invoice', 'service_change')"
        : "";
    $stmtLet = $pdo->prepare("
        SELECT l.*, c.segment, c.pic_phone, c.pic_email, c.lead_code
        FROM letters l
        JOIN customers c ON c.id = l.customer_id
        WHERE {$custWhere}{$letterExtraWhere}
        ORDER BY l.id DESC
    ");
    $stmtLet->execute($custParams);
    $letters = $stmtLet->fetchAll();

    if ($role === 'admin') {
        $directory = $pdo->query("
            SELECT pd.*, ca.area_code, ca.pop_name, ca.latitude AS coverage_lat, ca.longitude AS coverage_lng
            FROM prospect_directory pd
            LEFT JOIN coverage_areas ca ON ca.id = pd.coverage_area_id
            ORDER BY pd.id ASC
        ")->fetchAll();
    } elseif ($role === 'sales') {
        $stmtDir = $pdo->prepare("
            SELECT pd.*, ca.area_code, ca.pop_name, ca.latitude AS coverage_lat, ca.longitude AS coverage_lng
            FROM prospect_directory pd
            LEFT JOIN coverage_areas ca ON ca.id = pd.coverage_area_id
            WHERE pd.owner_user_id IS NULL OR pd.owner_user_id = ?
            ORDER BY pd.id ASC
        ");
        $stmtDir->execute([(int)$user['id']]);
        $directory = $stmtDir->fetchAll();
    } else {
        $directory = [];
    }

    $salesUsers = [];
    if ($role === 'admin') {
        $salesUsers = $pdo->query("SELECT id, username, full_name, role FROM users WHERE role IN ('sales', 'admin') AND is_active = 1 ORDER BY role DESC, full_name ASC")->fetchAll();
    }

    $billingInvoices = [];
    $billingPayments = [];
    $billingCustomers = [];
    if (in_array($role, ['admin', 'finance', 'pelanggan'], true)) {
        // Auto-flag overdue invoices on read
        $today = date('Y-m-d');
        $pdo->prepare("UPDATE billing_invoices SET status = 'overdue', updated_at = ? WHERE status IN ('unpaid', 'partial') AND due_date < ? AND due_date != ''")->execute([date('Y-m-d H:i:s'), $today]);

        if ($role === 'pelanggan') {
            $cid = (int)($user['customer_id'] ?? 0);
            if ($cid > 0) {
                $stInv = $pdo->prepare("
                    SELECT bi.*, c.company_name, c.segment, c.customer_cid, c.pic_name, c.pic_phone, c.pic_email, c.po_number
                    FROM billing_invoices bi
                    JOIN customers c ON c.id = bi.customer_id
                    WHERE bi.customer_id = ?
                    ORDER BY bi.issue_date DESC, bi.id DESC
                ");
                $stInv->execute([$cid]);
                $billingInvoices = $stInv->fetchAll();
                foreach ($billingInvoices as &$invRow) {
                    $invRow['cost_amount'] = 0;
                }
                unset($invRow);

                $stPay = $pdo->prepare("
                    SELECT bp.*, bi.invoice_number, bi.billing_period, c.company_name
                    FROM billing_payments bp
                    JOIN billing_invoices bi ON bi.id = bp.invoice_id
                    JOIN customers c ON c.id = bp.customer_id
                    WHERE bp.customer_id = ?
                    ORDER BY bp.payment_date DESC, bp.id DESC
                ");
                $stPay->execute([$cid]);
                $billingPayments = $stPay->fetchAll();
            }
        } else {
            $billingInvoices = $pdo->query("
                SELECT bi.*, c.company_name, c.segment, c.customer_cid, c.pic_name, c.pic_phone, c.pic_email, c.po_number
                FROM billing_invoices bi
                JOIN customers c ON c.id = bi.customer_id
                ORDER BY bi.issue_date DESC, bi.id DESC
            ")->fetchAll();
            $billingPayments = $pdo->query("
                SELECT bp.*, bi.invoice_number, bi.billing_period, c.company_name, c.segment
                FROM billing_payments bp
                JOIN billing_invoices bi ON bi.id = bp.invoice_id
                JOIN customers c ON c.id = bp.customer_id
                ORDER BY bp.payment_date DESC, bp.id DESC
                LIMIT 500
            ")->fetchAll();
            $billingCustomers = $pdo->query("
                SELECT c.id, c.company_name, c.segment, c.stage, c.customer_cid,
                       c.bandwidth_need_mbps, c.estimated_mrc, c.estimated_otc, c.discount_percent,
                       c.package_id, p.name AS package_name, p.otc_price AS package_otc_base, p.cost_price AS package_cost_price
                FROM customers c
                LEFT JOIN service_packages p ON p.id = c.package_id
                WHERE c.stage != 'batal'
                ORDER BY c.company_name ASC, c.id DESC
            ")->fetchAll();
        }
    }

    $portalAccounts = [];
    if (in_array($role, ['admin', 'sales'], true)) {
        $stmtPA = $pdo->prepare("
            SELECT u.id, u.username, u.full_name, u.customer_id, u.is_active, u.updated_at
            FROM users u
            JOIN customers c ON c.id = u.customer_id
            WHERE u.role = 'pelanggan' AND {$custWhere}
            ORDER BY u.id ASC
        ");
        $stmtPA->execute($custParams);
        $portalAccounts = $stmtPA->fetchAll();
    }

    $customerTickets = [];
    $stmtTkt = $pdo->prepare("
        SELECT ct.*, c.company_name, c.segment, c.customer_cid, c.pic_name, c.pic_phone, c.assigned_sales
        FROM customer_tickets ct
        JOIN customers c ON c.id = ct.customer_id
        WHERE {$custWhere}
        ORDER BY CASE ct.status WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'resolved' THEN 3 ELSE 4 END, ct.id DESC
        LIMIT 300
    ");
    $stmtTkt->execute($custParams);
    $customerTickets = $stmtTkt->fetchAll();

    $paymentConfirmations = [];
    if (in_array($role, ['admin', 'finance', 'pelanggan'], true)) {
        if ($role === 'pelanggan') {
            $cid = (int)($user['customer_id'] ?? 0);
            if ($cid > 0) {
                $stPc = $pdo->prepare("
                    SELECT pc.*, bi.invoice_number, bi.total_amount, bi.paid_amount, bi.status AS invoice_status,
                           c.company_name, c.segment, c.customer_cid
                    FROM portal_payment_confirmations pc
                    JOIN billing_invoices bi ON bi.id = pc.invoice_id
                    JOIN customers c ON c.id = pc.customer_id
                    WHERE pc.customer_id = ?
                    ORDER BY pc.id DESC
                    LIMIT 200
                ");
                $stPc->execute([$cid]);
                $paymentConfirmations = $stPc->fetchAll();
            }
        } else {
            $paymentConfirmations = $pdo->query("
                SELECT pc.*, bi.invoice_number, bi.total_amount, bi.paid_amount, bi.status AS invoice_status,
                       c.company_name, c.segment, c.customer_cid
                FROM portal_payment_confirmations pc
                JOIN billing_invoices bi ON bi.id = pc.invoice_id
                JOIN customers c ON c.id = pc.customer_id
                ORDER BY CASE pc.status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END, pc.id DESC
                LIMIT 300
            ")->fetchAll();
        }
    }

    $defaultSegmentPitches = [];
    if ($role !== 'pelanggan') {
        foreach (['Sekolah', 'Hotel', 'Perusahaan Swasta', 'Mitra Reseller', 'POP'] as $segName) {
            $defaultSegmentPitches[$segName] = getSegmentPitchLines($segName);
        }
    }

    jsonResponse([
        'ok' => true,
        'user' => $user,
        'db_info' => $role === 'admin' ? getDbInfo() : null,
        'sales_users' => $salesUsers,
        'settings' => $settings,
        'packages' => $packages,
        'coverages' => $coverages,
        'customers' => $customers,
        'activities' => $activities,
        'letters' => $letters,
        'directory' => $directory,
        'billing_invoices' => $billingInvoices,
        'billing_payments' => $billingPayments,
        'billing_customers' => $billingCustomers,
        'portal_accounts' => $portalAccounts,
        'customer_tickets' => $customerTickets,
        'payment_confirmations' => $paymentConfirmations,
        'default_segment_pitches' => $defaultSegmentPitches,
    ]);
}

function handleSaveCustomer(PDO $pdo, array $user, array $in): void
{
    $id = isset($in['id']) && $in['id'] !== '' ? (int)$in['id'] : null;
    $existing = null;
    if ($id) {
        $existing = assertCustomerAccess($pdo, $user, $id);
    }
    $companyName = trim((string)($in['company_name'] ?? ''));
    $picName = trim((string)($in['pic_name'] ?? ''));
    $picPhone = trim((string)($in['pic_phone'] ?? ''));
    $address = trim((string)($in['address'] ?? ''));
    $city = trim((string)($in['city'] ?? ''));

    if ($companyName === '' || $picName === '' || $picPhone === '') {
        jsonResponse(['error' => 'Nama Instansi/Perusahaan, Nama PIC, dan No. Telepon wajib diisi.'], 422);
    }

    $segment = (string)($in['segment'] ?? 'Perusahaan Swasta');
    $coverageId = !empty($in['coverage_area_id']) ? (int)$in['coverage_area_id'] : null;
    $packageId = !empty($in['package_id']) ? (int)$in['package_id'] : null;
    $bw = (int)($in['bandwidth_need_mbps'] ?? 100);
    $mrc = (float)($in['estimated_mrc'] ?? 0);
    $otc = (float)($in['estimated_otc'] ?? 0);
    $installModeRaw = (string)($in['install_otc_mode'] ?? 'flat');
    $installMode = in_array($installModeRaw, ['flat', 'per_meter'], true) ? $installModeRaw : 'flat';
    $installCableM = max(0, (int)($in['install_cable_m'] ?? 0));
    $installRatePerM = max(0, (float)($in['install_rate_per_m'] ?? 0));
    $installFreeM = max(0, (int)($in['install_free_m'] ?? 0));
    $installBaseOtc = max(0, (float)($in['install_base_otc'] ?? 0));

    // Auto-fill MRC/OTC from package if zero
    if ($packageId && ($mrc <= 0 || $otc <= 0)) {
        $stmtP = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stmtP->execute([$packageId]);
        if ($pkg = $stmtP->fetch()) {
            if ($mrc <= 0) $mrc = (float)$pkg['mrc_price'];
            if ($bw <= 0) $bw = (int)$pkg['bandwidth_mbps'];
            if ($otc <= 0) {
                $pkgMode = (string)($pkg['otc_mode'] ?? 'flat');
                if ($pkgMode === 'per_meter') {
                    $installMode = 'per_meter';
                    $installBaseOtc = (float)($pkg['otc_price'] ?? 0);
                    $installRatePerM = (float)($pkg['otc_per_meter'] ?? 0);
                    $installFreeM = (int)($pkg['otc_free_meters'] ?? 0);
                    $cable = $installCableM > 0 ? $installCableM : (int)($pkg['otc_default_meters'] ?? 150);
                    $installCableM = $cable;
                    $otc = $installBaseOtc + max(0, $cable - $installFreeM) * $installRatePerM;
                } else {
                    $otc = (float)$pkg['otc_price'];
                }
            }
        }
    } elseif ($installMode === 'per_meter') {
        $otc = max(0, $installBaseOtc + max(0, $installCableM - $installFreeM) * $installRatePerM);
    }

    $now = date('Y-m-d H:i:s');
    $stage = (string)($in['stage'] ?? 'prospek');
    $scaleLabel = trim((string)($in['scale_metric_label'] ?? ''));
    if ($scaleLabel === '') {
        $scaleLabel = match ($segment) {
            'Sekolah' => 'Jumlah Siswa & Guru',
            'Hotel' => 'Jumlah Kamar',
            'Mitra Reseller' => 'Jumlah Pelanggan Aktif',
            'POP' => 'Kapasitas Link / OLT POP',
            default => 'Jumlah Karyawan',
        };
    }

    $settings = $pdo->query("SELECT brand_code FROM company_settings WHERE id = 1")->fetch();
    $brandCode = $settings['brand_code'] ?? 'ISP';
    $today = date('Y-m-d');

    // Enforce sales ownership: Sales can only create/own records under their own user ID; Admin can assign to any Sales/Admin user.
    if ($user['role'] === 'admin') {
        $assignedUserId = !empty($in['assigned_user_id']) ? (int)$in['assigned_user_id'] : ($existing ? (int)($existing['assigned_user_id'] ?? $user['id']) : (int)$user['id']);
        $uStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $uStmt->execute([$assignedUserId]);
        $uFullName = (string)($uStmt->fetchColumn() ?: '');
        $assignedSalesName = trim((string)($in['assigned_sales'] ?? '')) ?: ($uFullName ?: $user['full_name']);
        if ($uFullName !== '' && !empty($in['assigned_user_id'])) {
            $assignedSalesName = $uFullName;
        }
    } else {
        $assignedUserId = (int)$user['id'];
        $assignedSalesName = (string)$user['full_name'];
    }

    if ($id) {
        $closingDate = $existing['closing_date'] ?? '';
        $activationDate = $existing['activation_date'] ?? '';
        $cid = $existing['customer_cid'] ?? '';

        if (in_array($stage, ['closing', 'aktivasi', 'aktif'], true) && $closingDate === '') {
            $closingDate = $today;
        }
        if (in_array($stage, ['aktivasi', 'aktif'], true) && $cid === '') {
            $cid = generateCustomerCid($pdo, $brandCode, $segment);
        }
        if ($stage === 'aktif' && $activationDate === '') {
            $activationDate = $today;
        }

        $stmt = $pdo->prepare("
            UPDATE customers SET
                company_name = ?, segment = ?, sub_segment = ?, pic_name = ?, pic_title = ?, pic_phone = ?, pic_email = ?,
                address = ?, city = ?, district = ?, postal_code = ?, latitude = ?, longitude = ?,
                scale_metric_label = ?, scale_metric_value = ?,
                current_isp = ?, lead_source = ?, assigned_sales = ?, assigned_user_id = ?, stage = ?, coverage_area_id = ?, package_id = ?,
                bandwidth_need_mbps = ?, estimated_mrc = ?, estimated_otc = ?,
                install_otc_mode = ?, install_cable_m = ?, install_rate_per_m = ?, install_free_m = ?, install_base_otc = ?,
                discount_percent = ?, contract_months = ?,
                priority = ?, next_followup_date = ?, po_number = ?, closing_date = ?, activation_date = ?, customer_cid = ?,
                notes = ?, updated_at = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $companyName, $segment, trim((string)($in['sub_segment'] ?? '')),
            $picName, trim((string)($in['pic_title'] ?? '')), $picPhone, trim((string)($in['pic_email'] ?? '')),
            $address ?: '-', $city ?: '-', trim((string)($in['district'] ?? '')), trim((string)($in['postal_code'] ?? '')),
            parseNullableCoord($in['latitude'] ?? null), parseNullableCoord($in['longitude'] ?? null),
            $scaleLabel, (int)($in['scale_metric_value'] ?? 0),
            trim((string)($in['current_isp'] ?? '')), trim((string)($in['lead_source'] ?? 'Cold Hunting')),
            $assignedSalesName, $assignedUserId,
            $stage, $coverageId, $packageId,
            $bw, $mrc, $otc,
            $installMode, $installCableM, $installRatePerM, $installFreeM, $installBaseOtc,
            (float)($in['discount_percent'] ?? 0), (int)($in['contract_months'] ?? 12),
            (string)($in['priority'] ?? 'sedang'), trim((string)($in['next_followup_date'] ?? '')),
            trim((string)($in['po_number'] ?? '')), $closingDate, $activationDate, $cid,
            trim((string)($in['notes'] ?? '')), $now, $id
        ]);
        // Keep matching prospect_directory row synced if it came from Target Direktori
        $oldName = trim((string)($existing['company_name'] ?? ''));
        if ($oldName !== '') {
            $pdo->prepare("
                UPDATE prospect_directory SET
                    name = ?, segment = ?, sub_segment = ?, city = ?, district = ?, address = ?,
                    est_scale_value = ?, est_bandwidth_mbps = ?, phone_hint = ?, pic_hint = ?,
                    latitude = ?, longitude = ?, is_imported = 1, owner_user_id = COALESCE(owner_user_id, ?)
                WHERE LOWER(name) = LOWER(?)
            ")->execute([
                $companyName, $segment, trim((string)($in['sub_segment'] ?? '')),
                $city ?: '-', trim((string)($in['district'] ?? '')), $address ?: '-',
                (int)($in['scale_metric_value'] ?? 0), $bw, $picPhone, $picName,
                parseNullableCoord($in['latitude'] ?? null), parseNullableCoord($in['longitude'] ?? null),
                $assignedUserId, $oldName,
            ]);
        }
        recordAuditLog($pdo, $user, 'save_customer', 'customer', $id, "Update profil {$companyName} ({$stage})");
        jsonResponse(['ok' => true, 'id' => $id, 'message' => 'Data pelanggan berhasil diperbarui.']);
    } else {
        $leadCode = generateLeadCode($pdo);
        $defaultChecklist = json_encode(['fo_pull' => false, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]);
        $closingDate = in_array($stage, ['closing', 'aktivasi', 'aktif'], true) ? $today : '';
        $cid = in_array($stage, ['aktivasi', 'aktif'], true) ? generateCustomerCid($pdo, $brandCode, $segment) : '';
        $activationDate = $stage === 'aktif' ? $today : '';

        $stmt = $pdo->prepare("
            INSERT INTO customers (
                lead_code, company_name, segment, sub_segment, pic_name, pic_title, pic_phone, pic_email,
                address, city, district, postal_code, latitude, longitude, scale_metric_label, scale_metric_value,
                current_isp, lead_source, assigned_sales, assigned_user_id, stage, coverage_area_id, package_id,
                bandwidth_need_mbps, estimated_mrc, estimated_otc,
                install_otc_mode, install_cable_m, install_rate_per_m, install_free_m, install_base_otc,
                discount_percent, contract_months,
                priority, next_followup_date, po_number, closing_date, activation_date, customer_cid,
                activation_checklist, notes, created_at, updated_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $leadCode, $companyName, $segment, trim((string)($in['sub_segment'] ?? '')),
            $picName, trim((string)($in['pic_title'] ?? '')), $picPhone, trim((string)($in['pic_email'] ?? '')),
            $address ?: '-', $city ?: '-', trim((string)($in['district'] ?? '')), trim((string)($in['postal_code'] ?? '')),
            parseNullableCoord($in['latitude'] ?? null), parseNullableCoord($in['longitude'] ?? null),
            $scaleLabel, (int)($in['scale_metric_value'] ?? 0),
            trim((string)($in['current_isp'] ?? '')), trim((string)($in['lead_source'] ?? 'Cold Hunting')),
            $assignedSalesName, $assignedUserId,
            $stage, $coverageId, $packageId,
            $bw, $mrc, $otc,
            $installMode, $installCableM, $installRatePerM, $installFreeM, $installBaseOtc,
            (float)($in['discount_percent'] ?? 0), (int)($in['contract_months'] ?? 12),
            (string)($in['priority'] ?? 'sedang'), trim((string)($in['next_followup_date'] ?? '')),
            trim((string)($in['po_number'] ?? '')), $closingDate, $activationDate, $cid,
            $defaultChecklist, trim((string)($in['notes'] ?? '')),
            $now, $now
        ]);
        $newId = (int)$pdo->lastInsertId();
        $pdo->prepare("UPDATE prospect_directory SET is_imported = 1, owner_user_id = COALESCE(owner_user_id, ?) WHERE LOWER(name) = LOWER(?) AND is_imported = 0")
            ->execute([$assignedUserId, $companyName]);
        $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$newId, 'Catatan', 'Prospek Baru Terdaftar (' . $leadCode . ')', 'Prospek segmen ' . $segment . ' ditambahkan ke pipeline.', 'Tahap ' . $stage, $assignedSalesName]);
        recordAuditLog($pdo, $user, 'save_customer', 'customer', $newId, "Tambah prospek baru {$companyName} ({$leadCode})");
        jsonResponse(['ok' => true, 'id' => $newId, 'lead_code' => $leadCode, 'message' => 'Prospek baru berhasil ditambahkan.']);
    }
}

function handleDeleteCustomer(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    $row = assertCustomerAccess($pdo, $user, $id);
    $name = $row['company_name'] ?? '';
    $pdo->prepare("DELETE FROM customers WHERE id = ?")->execute([$id]);
    if ($name) {
        $pdo->prepare("UPDATE prospect_directory SET is_imported = 0 WHERE name = ?")->execute([$name]);
    }
    recordAuditLog($pdo, $user, 'delete_customer', 'customer', $id, "Hapus pelanggan {$name}");
    jsonResponse(['ok' => true]);
}

function handleDeleteCustomersBulk(PDO $pdo, array $in): void
{
    $ids = $in['ids'] ?? [];
    $cleanIds = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0))) : [];
    if (count($cleanIds) === 0) jsonResponse(['error' => 'Pilih minimal satu pelanggan'], 422);

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $namesStmt = $pdo->prepare("SELECT company_name FROM customers WHERE id IN ({$placeholders})");
    $namesStmt->execute($cleanIds);
    $names = $namesStmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->prepare("DELETE FROM customers WHERE id IN ({$placeholders})")->execute($cleanIds);
    if ($names) {
        $dirPh = implode(',', array_fill(0, count($names), '?'));
        $pdo->prepare("UPDATE prospect_directory SET is_imported = 0 WHERE name IN ({$dirPh})")->execute($names);
    }
    jsonResponse(['ok' => true, 'deleted' => count($cleanIds)]);
}

function applyCustomerStageMove(PDO $pdo, array $row, string $stage, string $brandCode, string $note = ''): string
{
    $closingDate = $row['closing_date'];
    $activationDate = $row['activation_date'];
    $cid = $row['customer_cid'];
    $today = date('Y-m-d');
    $followup = (string)($row['next_followup_date'] ?? '');
    $surveyStatus = (string)($row['survey_status'] ?? 'belum');
    $surveyDate = (string)($row['survey_date'] ?? '');

    if (in_array($stage, ['closing', 'aktivasi', 'aktif'], true) && empty($closingDate)) {
        $closingDate = $today;
    }
    if (in_array($stage, ['aktivasi', 'aktif'], true) && empty($cid)) {
        $cid = generateCustomerCid($pdo, $brandCode, $row['segment']);
    }
    if ($stage === 'aktif' && empty($activationDate)) {
        $activationDate = $today;
    }

    // Auto-schedule smart follow-up & survey readiness
    if (in_array($stage, ['aktif', 'batal'], true)) {
        $followup = '';
    } elseif ($followup === '' || $followup < $today) {
        $daysAhead = in_array($stage, ['survei', 'closing', 'aktivasi'], true) ? 1 : 2;
        $followup = date('Y-m-d', strtotime("+{$daysAhead} days"));
    }
    if ($stage === 'survei' && $surveyStatus === 'belum') {
        $surveyStatus = 'terjadwal';
        if ($surveyDate === '') $surveyDate = $today;
    }

    $pdo->prepare("UPDATE customers SET stage = ?, closing_date = ?, activation_date = ?, customer_cid = ?, next_followup_date = ?, survey_status = ?, survey_date = ?, updated_at = ? WHERE id = ?")
        ->execute([$stage, $closingDate, $activationDate, $cid, $followup, $surveyStatus, $surveyDate, date('Y-m-d H:i:s'), $row['id']]);

    $stageNames = [
        'prospek' => 'Prospek / Pencarian',
        'kualifikasi' => 'Kualifikasi & Follow-up',
        'survei' => 'Survei Lokasi',
        'penawaran' => 'Penawaran Resmi',
        'closing' => 'Closing / Kontrak',
        'aktivasi' => 'Proses Aktivasi',
        'aktif' => 'Aktif & BAST Selesai',
        'batal' => 'Batal / Lost',
    ];
    $actType = match ($stage) {
        'survei' => 'Survei',
        'penawaran' => 'Penawaran',
        'closing' => 'Closing',
        'aktivasi', 'aktif' => 'Aktivasi',
        default => 'Catatan',
    };
    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
        ->execute([$row['id'], $actType, 'Perpindahan Tahap -> ' . ($stageNames[$stage] ?? $stage), $note ?: 'Status pipeline & jadwal follow-up otomatis diperbarui.', $stageNames[$stage] ?? $stage, $row['assigned_sales'] ?: 'Sales Corporate']);

    return (string)$cid;
}

function resolveLetterCreatorSigner(array $user, array $company, array $customer = []): array
{
    $userName = trim((string)($user['full_name'] ?? ''));
    $role = (string)($user['role'] ?? 'sales');
    $custSales = trim((string)($customer['assigned_sales'] ?? ''));

    if ($userName !== '' && strcasecmp($userName, 'Administrator / Manager') !== 0) {
        $title = match ($role) {
            'sales' => 'Corporate Account Executive',
            'noc' => 'NOC & Field Engineer',
            'finance' => 'Finance & Billing',
            'admin' => ($userName === trim((string)($company['director_name'] ?? ''))
                ? trim((string)($company['director_title'] ?? 'Direktur Utama'))
                : trim((string)($company['sales_manager_title'] ?? 'Enterprise Sales Manager'))),
            default => 'Corporate Account Executive',
        };
        return ['name' => $userName, 'title' => $title];
    }

    if ($custSales !== '' && !in_array($custSales, ['Tim Sales Corporate', 'Sales Corporate'], true)) {
        return ['name' => $custSales, 'title' => 'Corporate Account Executive'];
    }

    return [
        'name' => trim((string)($company['sales_manager_name'] ?? 'Tim Corporate Sales')),
        'title' => trim((string)($company['sales_manager_title'] ?? 'Enterprise Sales Manager')),
    ];
}

function issueAutoLetterForCustomer(PDO $pdo, array $user, int $customerId, ?string $letterType = null): array
{
    $stmtC = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmtC->execute([$customerId]);
    $customer = $stmtC->fetch();
    if (!$customer) jsonResponse(['error' => 'Pelanggan tidak ditemukan'], 404);

    if (!$letterType) {
        $stage = (string)($customer['stage'] ?? 'prospek');
        $letterType = match ($stage) {
            'survei' => ($customer['survey_status'] ?? '') === 'layak' ? 'survey_result' : 'survey_request',
            'penawaran' => 'quotation',
            'closing' => 'pks',
            'aktivasi' => 'spk_activation',
            'aktif' => 'bast',
            default => 'intro',
        };
    }

    $package = null;
    if (!empty($customer['package_id'])) {
        $stmtP = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stmtP->execute([(int)$customer['package_id']]);
        $package = $stmtP->fetch() ?: null;
    }

    $company = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];
    $signer = resolveLetterCreatorSigner($user, $company, $customer);
    $createdByName = trim((string)($user['full_name'] ?? '')) ?: $signer['name'];
    $letterDate = date('Y-m-d');
    $validUntil = date('Y-m-d', strtotime('+14 days'));
    $letterNumber = generateLetterNumber($pdo, $letterType, $company['brand_code'] ?? 'VGC', $letterDate);
    $built = buildProfessionalLetter($letterType, $company, $customer, $package, null, $letterNumber, $letterDate, $validUntil, '', [
        'creator_name' => $signer['name'],
        'creator_title' => $signer['title'],
    ]);

    $now = date('Y-m-d H:i:s');
    $pdo->prepare("
        INSERT INTO letters (
            customer_id, letter_type, letter_number, subject, recipient_name, recipient_title,
            recipient_company, letter_date, valid_until, status, content_html, metadata_json,
            created_by, created_at, updated_at
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ")->execute([
        $customerId, $letterType, $letterNumber, $built['subject'],
        $customer['pic_name'], $customer['pic_title'] ?? '', $customer['company_name'],
        $letterDate, $validUntil, 'final', $built['html'], json_encode(['auto_issued' => true, 'creator_name' => $signer['name']]),
        $createdByName, $now, $now,
    ]);
    $letterId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
        ->execute([$customerId, 'Penawaran', "Terbit Surat Otomatis ({$letterNumber})", $built['subject'], 'Tersimpan di Arsip', $createdByName]);

    return [
        'letter_id' => $letterId,
        'letter_number' => $letterNumber,
        'letter_type' => $letterType,
        'subject' => $built['subject'],
    ];
}

function extractLetterOverrides(array $in): array
{
    $bulletsRaw = $in['bullets'] ?? null;
    $bullets = [];
    if (is_array($bulletsRaw)) {
        $bullets = array_values(array_filter(array_map('trim', $bulletsRaw), fn($v) => $v !== ''));
    } elseif (is_string($bulletsRaw) && trim($bulletsRaw) !== '') {
        $bullets = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $bulletsRaw)), fn($v) => $v !== ''));
    }
    $out = [
        'subject' => trim((string)($in['subject'] ?? '')),
        'highlight_title' => trim((string)($in['highlight_title'] ?? '')),
        'intro_paragraph' => trim((string)($in['intro_paragraph'] ?? '')),
        'bullets' => $bullets,
        'custom_notes' => trim((string)($in['custom_notes'] ?? '')),
    ];
    $scKeys = [
        'change_mode', 'old_package_name', 'old_bandwidth_mbps', 'old_mrc_base',
        'old_discount_percent', 'old_sla', 'old_ratio', 'old_contract_months',
        'new_package_id', 'new_package_name', 'new_bandwidth_mbps', 'new_mrc_base',
        'new_discount_percent', 'new_sla', 'new_ratio', 'new_contract_months',
        'effective_date', 'next_cycle_date', 'prorate_enabled', 'prorate_days',
        'migration_fee', 'change_reason', 'penalty_waived',
    ];
    foreach ($scKeys as $k) {
        if (array_key_exists($k, $in)) {
            $out[$k] = $in[$k];
        }
    }
    return $out;
}

function saveSegmentLetterPreset(PDO $pdo, string $segment, array $overrides, string $customerName): void
{
    $curRaw = (string)($pdo->query("SELECT custom_letter_presets FROM company_settings WHERE id = 1")->fetchColumn() ?: '{}');
    $presets = json_decode($curRaw, true);
    if (!is_array($presets)) $presets = [];

    $subjTpl = '';
    if ($overrides['subject'] !== '') {
        $subjTpl = $customerName !== ''
            ? str_ireplace($customerName, '{pelanggan}', $overrides['subject'])
            : $overrides['subject'];
    }
    $hlTpl = '';
    if ($overrides['highlight_title'] !== '') {
        $hlTpl = $customerName !== ''
            ? str_ireplace($customerName, '{pelanggan}', $overrides['highlight_title'])
            : $overrides['highlight_title'];
    }

    $presets[$segment] = [
        'subject_template' => $subjTpl,
        'highlight_title' => $hlTpl,
        'intro_paragraph' => $overrides['intro_paragraph'],
        'bullets' => $overrides['bullets'],
    ];

    $pdo->prepare("UPDATE company_settings SET custom_letter_presets = ?, updated_at = ? WHERE id = 1")
        ->execute([json_encode($presets, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), date('Y-m-d H:i:s')]);
}

function handleCustomizeLetter(PDO $pdo, array $user, array $in): void
{
    $letterId = !empty($in['letter_id']) ? (int)$in['letter_id'] : 0;
    $customerId = !empty($in['customer_id']) ? (int)$in['customer_id'] : 0;
    $existingLetter = null;

    if ($letterId > 0) {
        $stmtL = $pdo->prepare("SELECT * FROM letters WHERE id = ?");
        $stmtL->execute([$letterId]);
        $existingLetter = $stmtL->fetch();
        if (!$existingLetter) jsonResponse(['error' => 'Arsip surat tidak ditemukan'], 404);
        $customerId = (int)$existingLetter['customer_id'];
    }

    $customer = assertCustomerAccess($pdo, $user, $customerId);
    $letterType = trim((string)($in['letter_type'] ?? ($existingLetter['letter_type'] ?? 'intro')));
    if (!canIssueLetterType($user['role'], $letterType)) {
        jsonResponse(['error' => 'Role Anda tidak berhak menerbitkan/mengatur jenis surat ini.'], 403);
    }

    $overrides = extractLetterOverrides($in);
    if ($existingLetter && !empty($existingLetter['metadata_json'])) {
        $prevMeta = json_decode((string)$existingLetter['metadata_json'], true);
        if (is_array($prevMeta['overrides'] ?? null)) {
            foreach ($prevMeta['overrides'] as $k => $v) {
                if (!array_key_exists($k, $overrides) || $overrides[$k] === '' || $overrides[$k] === null) {
                    $overrides[$k] = $v;
                }
            }
        }
    }
    if (!empty($overrides['new_package_id'])) {
        $stNp = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stNp->execute([(int)$overrides['new_package_id']]);
        if ($np = $stNp->fetch()) {
            $overrides['new_package'] = $np;
        }
    }
    if (!empty($in['save_segment_default'])) {
        requireRole($user, ['admin'], 'Hanya Admin yang dapat mengubah default template segmen.');
        $targetSeg = trim((string)($in['segment'] ?? ($customer['segment'] ?? 'Perusahaan Swasta')));
        saveSegmentLetterPreset($pdo, $targetSeg, $overrides, (string)$customer['company_name']);
    }

    $package = null;
    if (!empty($customer['package_id'])) {
        $stmtP = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stmtP->execute([(int)$customer['package_id']]);
        $package = $stmtP->fetch() ?: null;
    }

    $company = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];
    $signer = resolveLetterCreatorSigner($user, $company, $customer);
    if ($existingLetter && strcasecmp((string)($user['full_name'] ?? ''), 'Administrator / Manager') === 0) {
        $prevCreator = trim((string)($existingLetter['created_by'] ?? ''));
        if ($prevCreator !== '' && !in_array($prevCreator, ['Administrator / Manager', 'Sales Corporate', 'Tim Sales Corporate'], true)) {
            $signer['name'] = $prevCreator;
        }
    }
    $overrides['creator_name'] = $signer['name'];
    $overrides['creator_title'] = $signer['title'];
    $createdByName = trim((string)($user['full_name'] ?? '')) ?: $signer['name'];
    $letterDate = trim((string)($in['letter_date'] ?? ($existingLetter['letter_date'] ?? date('Y-m-d'))));
    $validUntil = trim((string)($in['valid_until'] ?? ($existingLetter['valid_until'] ?? date('Y-m-d', strtotime($letterDate . ' +14 days')))));
    $letterNumber = $existingLetter['letter_number'] ?? generateLetterNumber($pdo, $letterType, $company['brand_code'] ?? 'VGC', $letterDate);

    $built = buildProfessionalLetter($letterType, $company, $customer, $package, null, $letterNumber, $letterDate, $validUntil, $overrides['custom_notes'], $overrides);
    $metaJson = json_encode(['auto_issued' => true, 'overrides' => $overrides], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $now = date('Y-m-d H:i:s');

    if ($existingLetter) {
        $pdo->prepare("
            UPDATE letters SET
                letter_type = ?, subject = ?, letter_date = ?, valid_until = ?,
                content_html = ?, metadata_json = ?, updated_at = ?
            WHERE id = ?
        ")->execute([$letterType, $built['subject'], $letterDate, $validUntil, $built['html'], $metaJson, $now, $letterId]);
        $finalId = $letterId;
    } else {
        $pdo->prepare("
            INSERT INTO letters (
                customer_id, letter_type, letter_number, subject, recipient_name, recipient_title,
                recipient_company, letter_date, valid_until, status, content_html, metadata_json,
                created_by, created_at, updated_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ")->execute([
            $customerId, $letterType, $letterNumber, $built['subject'],
            $customer['pic_name'], $customer['pic_title'] ?? '', $customer['company_name'],
            $letterDate, $validUntil, 'final', $built['html'], $metaJson,
            $createdByName, $now, $now,
        ]);
        $finalId = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$customerId, 'Penawaran', "Terbit Surat Custom ({$letterNumber})", $built['subject'], 'Tersimpan di Arsip', $createdByName]);
    }

    jsonResponse([
        'ok' => true,
        'letter_id' => $finalId,
        'letter_number' => $letterNumber,
        'subject' => $built['subject'],
        'html' => $built['html'],
    ]);
}

function handleResetLetterPreset(PDO $pdo, array $in): void
{
    $segment = trim((string)($in['segment'] ?? ''));
    $curRaw = (string)($pdo->query("SELECT custom_letter_presets FROM company_settings WHERE id = 1")->fetchColumn() ?: '{}');
    $presets = json_decode($curRaw, true);
    if (!is_array($presets)) $presets = [];
    if ($segment !== '' && isset($presets[$segment])) {
        unset($presets[$segment]);
    } elseif ($segment === '__all__') {
        $presets = [];
    }
    $pdo->prepare("UPDATE company_settings SET custom_letter_presets = ?, updated_at = ? WHERE id = 1")
        ->execute([json_encode($presets, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), date('Y-m-d H:i:s')]);
    jsonResponse(['ok' => true]);
}

function handleSaveBrandLogo(PDO $pdo, array $in): void
{
    $logoData = trim((string)($in['sidebar_logo_data'] ?? ''));
    if ($logoData !== '' && !str_starts_with($logoData, 'data:image/') && !preg_match('#^(assets/|https?://)#i', $logoData)) {
        jsonResponse(['error' => 'Format gambar logo tidak valid'], 422);
    }
    if (strlen($logoData) > 2 * 1024 * 1024) {
        jsonResponse(['error' => 'Ukuran gambar logo maksimal 2 MB'], 422);
    }
    $showText = !empty($in['sidebar_show_text']) ? 1 : 0;
    $companyName = trim((string)($in['company_name'] ?? 'VIRUZS'));
    $brandCode = strtoupper(substr(trim((string)($in['brand_code'] ?? 'VGC')), 0, 6)) ?: 'ISP';
    $logoHeight = max(20, min(84, (int)($in['sidebar_logo_height'] ?? 38)));
    $logoAlign = (string)($in['sidebar_logo_align'] ?? 'left');
    if (!in_array($logoAlign, ['left', 'center', 'right'], true)) {
        $logoAlign = 'left';
    }
    $offsetX = max(-50, min(50, (int)($in['sidebar_logo_offset_x'] ?? 0)));
    $offsetY = max(-24, min(24, (int)($in['sidebar_logo_offset_y'] ?? 0)));

    $pdo->prepare("
        UPDATE company_settings SET
            sidebar_logo_data = ?, sidebar_show_text = ?,
            sidebar_logo_height = ?, sidebar_logo_align = ?,
            sidebar_logo_offset_x = ?, sidebar_logo_offset_y = ?,
            company_name = ?, brand_code = ?, updated_at = ?
        WHERE id = 1
    ")->execute([$logoData, $showText, $logoHeight, $logoAlign, $offsetX, $offsetY, $companyName, $brandCode, date('Y-m-d H:i:s')]);

    jsonResponse(['ok' => true]);
}

function handleAutoIssueLetter(PDO $pdo, array $user, array $in): void
{
    $customerId = (int)($in['customer_id'] ?? 0);
    $custRow = assertCustomerAccess($pdo, $user, $customerId);
    $type = !empty($in['letter_type']) ? (string)$in['letter_type'] : null;
    if ($type !== null && !canIssueLetterType($user['role'], $type)) {
        jsonResponse(['error' => 'Role Anda tidak berhak menerbitkan jenis surat ini.'], 403);
    }
    $res = issueAutoLetterForCustomer($pdo, $user, $customerId, $type);
    jsonResponse(['ok' => true] + $res);
}

function handleIssuePricelist(PDO $pdo, array $user, array $in): void
{
    $customerId = !empty($in['customer_id']) ? (int)$in['customer_id'] : 0;
    $packageIds = is_array($in['package_ids'] ?? null)
        ? array_values(array_filter(array_map('intval', $in['package_ids']), fn($v) => $v > 0))
        : [];

    if ($packageIds) {
        $placeholders = implode(',', array_fill(0, count($packageIds), '?'));
        $stmtP = $pdo->prepare("SELECT * FROM service_packages WHERE id IN ($placeholders) ORDER BY bandwidth_mbps ASC, mrc_price ASC");
        $stmtP->execute($packageIds);
        $packages = $stmtP->fetchAll();
    } else {
        $packages = $pdo->query("SELECT * FROM service_packages WHERE is_active = 1 ORDER BY bandwidth_mbps ASC, mrc_price ASC")->fetchAll();
    }
    if (!$packages) {
        jsonResponse(['error' => 'Pilih minimal 1 paket internet untuk list harga'], 422);
    }

    $customer = null;
    if ($customerId > 0) {
        $customer = assertCustomerAccess($pdo, $user, $customerId);
    } else {
        $recCompany = trim((string)($in['recipient_company'] ?? '')) ?: 'Calon Pelanggan Korporat';
        $recName = trim((string)($in['recipient_name'] ?? '')) ?: 'Pimpinan / Bagian Pengadaan';
        $customer = [
            'id' => 0,
            'company_name' => $recCompany,
            'pic_name' => $recName,
            'pic_title' => 'Pengambil Keputusan / IT Procurement',
            'address' => trim((string)($in['recipient_address'] ?? '')) ?: 'Di Tempat',
            'city' => trim((string)($in['recipient_city'] ?? '')) ?: 'Indonesia',
            'segment' => 'Perusahaan Swasta',
            'bandwidth_need_mbps' => 0,
            'contract_months' => 12,
            'discount_percent' => 0,
            'assigned_sales' => 'Sales Corporate',
        ];
    }

    $company = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];
    $signer = resolveLetterCreatorSigner($user, $company, $customer);
    $createdByName = trim((string)($user['full_name'] ?? '')) ?: $signer['name'];
    $letterDate = trim((string)($in['letter_date'] ?? date('Y-m-d')));
    $validUntil = trim((string)($in['valid_until'] ?? date('Y-m-d', strtotime($letterDate . ' +14 days'))));
    $includePpn = !array_key_exists('include_ppn', $in) || !empty($in['include_ppn']);
    $discountPct = max(0.0, min(50.0, (float)($in['discount_pct'] ?? 0)));
    $customNotes = trim((string)($in['custom_notes'] ?? ''));

    $otcMode = trim((string)($in['otc_mode'] ?? 'package'));
    if (!in_array($otcMode, ['package', 'flat', 'per_meter'], true)) {
        $otcMode = 'package';
    }
    $rawCustomOtc = is_array($in['custom_otc_map'] ?? null) ? $in['custom_otc_map'] : [];
    $customOtcMap = [];
    foreach ($rawCustomOtc as $k => $v) {
        $pkgKey = (int)$k;
        if ($pkgKey > 0 && is_numeric($v)) {
            $customOtcMap[(string)$pkgKey] = max(0.0, (float)$v);
        }
    }
    $overrides = [
        'subject' => trim((string)($in['subject'] ?? '')),
        'pricelist_packages' => $packages,
        'include_ppn' => $includePpn,
        'discount_pct' => $discountPct,
        'otc_mode' => $otcMode,
        'otc_flat' => max(0.0, (float)($in['otc_flat'] ?? 0)),
        'otc_rate_per_m' => max(0.0, (float)($in['otc_rate_per_m'] ?? 15000)),
        'otc_free_m' => max(0, (int)($in['otc_free_m'] ?? 0)),
        'otc_est_m' => max(0, (int)($in['otc_est_m'] ?? 150)),
        'show_otc_ppn' => !array_key_exists('show_otc_ppn', $in) || !empty($in['show_otc_ppn']),
        'custom_otc_map' => $customOtcMap,
        'creator_name' => $signer['name'],
        'creator_title' => $signer['title'],
    ];

    $previewOnly = !empty($in['preview_only']);
    $letterNumber = $previewOnly
        ? ('PREVIEW/' . getLetterTypeMeta('pricelist')['code'] . '-' . strtoupper($company['brand_code'] ?? 'VGC'))
        : generateLetterNumber($pdo, 'pricelist', $company['brand_code'] ?? 'VGC', $letterDate);
    $built = buildProfessionalLetter('pricelist', $company, $customer, $packages[0] ?? null, null, $letterNumber, $letterDate, $validUntil, $customNotes, $overrides);

    if ($customerId > 0 && !$previewOnly) {
        $now = date('Y-m-d H:i:s');
        $metaJson = json_encode(['auto_issued' => true, 'package_ids' => $packageIds, 'include_ppn' => $includePpn, 'discount_pct' => $discountPct]);
        $pdo->prepare("
            INSERT INTO letters (
                customer_id, letter_type, letter_number, subject, recipient_name, recipient_title,
                recipient_company, letter_date, valid_until, status, content_html, metadata_json,
                created_by, created_at, updated_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ")->execute([
            $customerId, 'pricelist', $letterNumber, $built['subject'],
            $customer['pic_name'], $customer['pic_title'] ?? '', $customer['company_name'],
            $letterDate, $validUntil, 'final', $built['html'], $metaJson,
            $createdByName, $now, $now,
        ]);
        $letterId = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$customerId, 'Penawaran', "Terbit List Harga ({$letterNumber})", $built['subject'] . ' (' . count($packages) . ' paket)', 'Tersimpan di Arsip', $createdByName]);

        jsonResponse([
            'ok' => true,
            'saved' => true,
            'letter_id' => $letterId,
            'letter_number' => $letterNumber,
            'subject' => $built['subject'],
            'html' => $built['html'],
        ]);
    }

    jsonResponse([
        'ok' => true,
        'saved' => false,
        'letter_number' => $letterNumber,
        'subject' => $built['subject'],
        'recipient_name' => $customer['pic_name'],
        'recipient_company' => $customer['company_name'],
        'html' => $built['html'],
    ]);
}

function handlePipelineAutoSweep(PDO $pdo, array $user): void
{
    $packages = $pdo->query("SELECT * FROM service_packages ORDER BY bandwidth_mbps ASC")->fetchAll();
    if ($user['role'] === 'sales') {
        $stCust = $pdo->prepare("SELECT * FROM customers WHERE stage NOT IN ('aktif','batal') AND assigned_user_id = ?");
        $stCust->execute([(int)$user['id']]);
        $customers = $stCust->fetchAll();
    } else {
        $customers = $pdo->query("SELECT * FROM customers WHERE stage NOT IN ('aktif','batal')")->fetchAll();
    }
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');
    $pkgMatched = 0;
    $fuUpdated = 0;
    $prioUpdated = 0;

    foreach ($customers as $c) {
        $updates = [];
        $params = [];
        $mrc = (float)($c['estimated_mrc'] ?? 0);
        $bw = (int)($c['bandwidth_need_mbps'] ?? 100);

        if (empty($c['package_id']) && count($packages) > 0) {
            $segPool = array_values(array_filter($packages, fn($p) => $p['segment'] === $c['segment']));
            $pool = count($segPool) ? $segPool : $packages;
            $chosen = null;
            foreach ($pool as $p) {
                if ((int)$p['bandwidth_mbps'] >= $bw) {
                    $chosen = $p;
                    break;
                }
            }
            if (!$chosen) $chosen = end($pool);
            if ($chosen) {
                $updates[] = "package_id = ?";
                $params[] = (int)$chosen['id'];
                if ($mrc <= 0) {
                    $mrc = (float)$chosen['mrc_price'];
                    $updates[] = "estimated_mrc = ?";
                    $params[] = $mrc;
                }
                if ((float)($c['estimated_otc'] ?? 0) <= 0) {
                    $otc = ($chosen['otc_mode'] ?? 'flat') === 'per_meter'
                        ? ((float)$chosen['otc_price'] + max(0, ((int)($chosen['otc_default_meters'] ?? 150)) - ((int)($chosen['otc_free_meters'] ?? 0))) * (float)$chosen['otc_per_meter'])
                        : (float)$chosen['otc_price'];
                    $updates[] = "estimated_otc = ?";
                    $params[] = $otc;
                }
                $pkgMatched++;
            }
        }

        if (empty($c['next_followup_date']) || $c['next_followup_date'] < $today) {
            $nextFu = date('Y-m-d', strtotime('+1 day'));
            $updates[] = "next_followup_date = ?";
            $params[] = $nextFu;
            $fuUpdated++;
        }

        $targetPrio = ($mrc >= 10000000 || $bw >= 500) ? 'tinggi' : (($mrc >= 4000000 || $bw >= 150) ? 'sedang' : 'rendah');
        if (($c['priority'] ?? '') !== $targetPrio) {
            $updates[] = "priority = ?";
            $params[] = $targetPrio;
            $prioUpdated++;
        }

        if (count($updates) > 0) {
            $updates[] = "updated_at = ?";
            $params[] = $now;
            $params[] = (int)$c['id'];
            $pdo->prepare("UPDATE customers SET " . implode(', ', $updates) . " WHERE id = ?")->execute($params);
        }
    }

    jsonResponse([
        'ok' => true,
        'scanned' => count($customers),
        'pkg_matched' => $pkgMatched,
        'followup_updated' => $fuUpdated,
        'priority_updated' => $prioUpdated,
    ]);
}

function handleMoveStage(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    $stage = (string)($in['stage'] ?? '');
    $validStages = ['prospek', 'kualifikasi', 'survei', 'penawaran', 'closing', 'aktivasi', 'aktif', 'batal'];
    if ($id <= 0 || !in_array($stage, $validStages, true)) {
        jsonResponse(['error' => 'Data stage tidak valid'], 422);
    }

    $row = assertCustomerAccess($pdo, $user, $id);
    if ($user['role'] === 'noc' && !in_array($stage, ['survei', 'aktivasi', 'aktif'], true)) {
        jsonResponse(['error' => 'Tim NOC hanya dapat memindahkan tahap ke Survei, Aktivasi, atau Aktif.'], 403);
    }

    $settings = $pdo->query("SELECT brand_code FROM company_settings WHERE id = 1")->fetch();
    $brandCode = $settings['brand_code'] ?? 'ISP';
    $cid = applyCustomerStageMove($pdo, $row, $stage, $brandCode, trim((string)($in['note'] ?? '')));

    $letterInfo = null;
    if (!empty($in['auto_letter']) && $stage !== 'batal') {
        $letterInfo = issueAutoLetterForCustomer($pdo, $user, $id);
    }

    recordAuditLog($pdo, $user, 'move_stage', 'customer', $id, ($row['company_name'] ?? '') . " -> {$stage}");
    jsonResponse(['ok' => true, 'customer_cid' => $cid, 'letter' => $letterInfo]);
}

function handleMoveStagesBulk(PDO $pdo, array $user, array $in): void
{
    $ids = $in['ids'] ?? [];
    $stage = (string)($in['stage'] ?? '');
    $validStages = ['prospek', 'kualifikasi', 'survei', 'penawaran', 'closing', 'aktivasi', 'aktif', 'batal'];
    $cleanIds = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0))) : [];
    if (count($cleanIds) === 0 || !in_array($stage, $validStages, true)) {
        jsonResponse(['error' => 'Pilih pelanggan dan tahap tujuan yang valid'], 422);
    }

    $settings = $pdo->query("SELECT brand_code FROM company_settings WHERE id = 1")->fetch();
    $brandCode = $settings['brand_code'] ?? 'ISP';

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id IN ({$placeholders})");
    $stmt->execute($cleanIds);
    $rows = $stmt->fetchAll();

    $updated = 0;
    foreach ($rows as $row) {
        if (!canAccessCustomer($user, $row)) {
            continue;
        }
        applyCustomerStageMove($pdo, $row, $stage, $brandCode, trim((string)($in['note'] ?? 'Pembaruan tahap massal.')));
        $updated++;
    }
    if ($updated === 0) {
        jsonResponse(['error' => 'Tidak ada pelanggan yang Anda miliki pada pilihan tersebut.'], 403);
    }
    jsonResponse(['ok' => true, 'updated' => $updated]);
}

function handleSaveSurvey(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    $custRow = assertCustomerAccess($pdo, $user, $id);

    $surveyStatus = (string)($in['survey_status'] ?? 'terjadwal');
    $surveyDate = trim((string)($in['survey_date'] ?? date('Y-m-d')));
    $distance = (int)($in['survey_odp_distance_m'] ?? 0);
    $notes = trim((string)($in['survey_notes'] ?? ''));
    $covId = !empty($in['coverage_area_id']) ? (int)$in['coverage_area_id'] : null;
    $lat = array_key_exists('latitude', $in) ? parseNullableCoord($in['latitude']) : null;
    $lng = array_key_exists('longitude', $in) ? parseNullableCoord($in['longitude']) : null;

    $otcUpdateSql = "";
    $extraOtcParams = [];
    if ($custRow && ($custRow['install_otc_mode'] ?? 'flat') === 'per_meter' && $distance > 0) {
        $baseOtc = (float)($custRow['install_base_otc'] ?? 0);
        $ratePerM = (float)($custRow['install_rate_per_m'] ?? 0);
        $freeM = (int)($custRow['install_free_m'] ?? 0);
        $recalcOtc = max(0, $baseOtc + max(0, $distance - $freeM) * $ratePerM);
        $otcUpdateSql = ", install_cable_m = ?, estimated_otc = ?";
        $extraOtcParams = [$distance, $recalcOtc];
    }

    $pdo->prepare("
        UPDATE customers SET
            survey_status = ?, survey_date = ?, survey_odp_distance_m = ?, survey_notes = ?,
            coverage_area_id = COALESCE(?, coverage_area_id),
            latitude = COALESCE(?, latitude),
            longitude = COALESCE(?, longitude),
            stage = CASE WHEN stage IN ('prospek','kualifikasi') THEN 'survei' ELSE stage END{$otcUpdateSql},
            updated_at = ?
        WHERE id = ?
    ")->execute(array_merge(
        [$surveyStatus, $surveyDate, $distance, $notes, $covId, $lat, $lng],
        $extraOtcParams,
        [date('Y-m-d H:i:s'), $id]
    ));

    $coordStr = ($lat !== null && $lng !== null) ? " Koordinat: {$lat}, {$lng}." : "";
    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
        ->execute([$id, 'Survei', 'Update Survei Teknis (' . strtoupper($surveyStatus) . ')', "Tarikan Kabel FO: {$distance}m.{$coordStr} " . $notes, $surveyStatus, $user['full_name']]);

    jsonResponse(['ok' => true]);
}

function handleSaveActivation(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    $row = assertCustomerAccess($pdo, $user, $id);

    $settings = $pdo->query("SELECT brand_code FROM company_settings WHERE id = 1")->fetch();
    $cid = trim((string)($in['customer_cid'] ?? ''));
    if ($cid === '') {
        $cid = $row['customer_cid'] ?: generateCustomerCid($pdo, $settings['brand_code'] ?? 'ISP', $row['segment']);
    }

    $markActive = !empty($in['mark_active']);
    $newStage = $markActive ? 'aktif' : ($row['stage'] === 'closing' ? 'aktivasi' : $row['stage']);
    $actDate = trim((string)($in['activation_date'] ?? ''));
    if ($markActive && $actDate === '') {
        $actDate = date('Y-m-d');
    }

    $checklist = is_array($in['activation_checklist'] ?? null)
        ? json_encode($in['activation_checklist'])
        : ($row['activation_checklist'] ?: '{}');

    $pdo->prepare("
        UPDATE customers SET
            customer_cid = ?, po_number = ?, ip_address = ?, vlan_id = ?, router_sn = ?,
            speedtest_down_mbps = ?, speedtest_up_mbps = ?, latency_ms = ?,
            activation_date = ?, activation_checklist = ?, stage = ?, updated_at = ?
        WHERE id = ?
    ")->execute([
        $cid,
        trim((string)($in['po_number'] ?? $row['po_number'])),
        trim((string)($in['ip_address'] ?? '')),
        trim((string)($in['vlan_id'] ?? '')),
        trim((string)($in['router_sn'] ?? '')),
        (float)($in['speedtest_down_mbps'] ?? 0),
        (float)($in['speedtest_up_mbps'] ?? 0),
        (float)($in['latency_ms'] ?? 0),
        $actDate,
        $checklist,
        $newStage,
        date('Y-m-d H:i:s'),
        $id
    ]);

    $title = $markActive ? "Closing Aktivasi Selesai (CID: {$cid})" : "Update Progress Aktivasi NOC";
    $desc = "IP: " . ($in['ip_address'] ?? '-') . " | VLAN: " . ($in['vlan_id'] ?? '-') . " | Speedtest: " . ($in['speedtest_down_mbps'] ?? 0) . "/" . ($in['speedtest_up_mbps'] ?? 0) . " Mbps";
    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
        ->execute([$id, 'Aktivasi', $title, $desc, $markActive ? 'Aktif & RFS' : 'Provisioning', 'Tim NOC']);

    recordAuditLog($pdo, $user, 'save_activation', 'customer', $id, $title . " ({$row['company_name']})");
    jsonResponse(['ok' => true, 'customer_cid' => $cid, 'stage' => $newStage]);
}

function handleAddActivity(PDO $pdo, array $user, array $in): void
{
    $customerId = (int)($in['customer_id'] ?? 0);
    $title = trim((string)($in['title'] ?? ''));
    if ($customerId <= 0 || $title === '') {
        jsonResponse(['error' => 'Pelanggan dan judul aktivitas wajib diisi'], 422);
    }
    assertCustomerAccess($pdo, $user, $customerId);

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
        ->execute([
            $customerId,
            trim((string)($in['activity_type'] ?? 'Telepon')),
            $title,
            trim((string)($in['description'] ?? '')),
            trim((string)($in['outcome'] ?? '')),
            $user['full_name'],
        ]);

    if (!empty($in['next_followup_date']) && in_array($user['role'], ['admin', 'sales'], true)) {
        $pdo->prepare("UPDATE customers SET next_followup_date = ?, updated_at = ? WHERE id = ?")
            ->execute([trim((string)$in['next_followup_date']), date('Y-m-d H:i:s'), $customerId]);
    }
    jsonResponse(['ok' => true]);
}

function insertCustomerFromDirectoryRow(PDO $pdo, array $dir, ?array $user = null): array
{
    $pkgStmt = $pdo->prepare("
        SELECT * FROM service_packages
        WHERE (segment = ? OR segment = 'Semua Segmen') AND is_active = 1
        ORDER BY (CASE WHEN segment = ? THEN 0 ELSE 1 END), (CASE WHEN bandwidth_mbps >= ? THEN 0 ELSE 1 END), ABS(bandwidth_mbps - ?) ASC
        LIMIT 1
    ");
    $pkgStmt->execute([$dir['segment'], $dir['segment'], $dir['est_bandwidth_mbps'], $dir['est_bandwidth_mbps']]);
    $pkg = $pkgStmt->fetch();
    if (!$pkg) {
        $pkgFallback = $pdo->prepare("
            SELECT * FROM service_packages
            WHERE is_active = 1
            ORDER BY (CASE WHEN bandwidth_mbps >= ? THEN 0 ELSE 1 END), ABS(bandwidth_mbps - ?) ASC
            LIMIT 1
        ");
        $pkgFallback->execute([$dir['est_bandwidth_mbps'], $dir['est_bandwidth_mbps']]);
        $pkg = $pkgFallback->fetch();
    }

    $leadCode = generateLeadCode($pdo);
    $now = date('Y-m-d H:i:s');
    $defaultChecklist = json_encode(['fo_pull' => false, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]);

    $picTitleDefault = match ($dir['segment']) {
        'Sekolah' => 'Kepala Sekolah / Wakasek Sarpras',
        'Hotel' => 'General Manager / IT Manager',
        'Mitra Reseller' => 'Owner / Direktur Mitra Reseller',
        'POP' => 'NOC Engineer / Penanggung Jawab POP',
        default => 'IT Manager / Procurement',
    };
    $picName = trim((string)($dir['pic_hint'] ?? '')) ?: $picTitleDefault;

    $assignedUid = $user ? (int)$user['id'] : null;
    $assignedName = $user ? (string)$user['full_name'] : 'Tim Sales Corporate';

    $installMode = ($pkg && ($pkg['otc_mode'] ?? 'flat') === 'per_meter') ? 'per_meter' : 'flat';
    $installCableM = $installMode === 'per_meter' ? (int)($pkg['otc_default_meters'] ?? 150) : 0;
    $installRatePerM = $installMode === 'per_meter' ? (float)($pkg['otc_per_meter'] ?? 0) : 0;
    $installFreeM = $installMode === 'per_meter' ? (int)($pkg['otc_free_meters'] ?? 0) : 0;
    $installBaseOtc = $installMode === 'per_meter' ? (float)($pkg['otc_price'] ?? 0) : 0;
    $estOtc = $pkg
        ? ($installMode === 'per_meter'
            ? max(0, $installBaseOtc + max(0, $installCableM - $installFreeM) * $installRatePerM)
            : (float)$pkg['otc_price'])
        : 2000000;

    $pdo->prepare("
        INSERT INTO customers (
            lead_code, company_name, segment, sub_segment, pic_name, pic_title, pic_phone,
            address, city, district, latitude, longitude, scale_metric_label, scale_metric_value,
            lead_source, assigned_sales, assigned_user_id, stage, coverage_area_id, package_id, bandwidth_need_mbps,
            estimated_mrc, estimated_otc, install_otc_mode, install_cable_m, install_rate_per_m, install_free_m, install_base_otc,
            contract_months, priority, next_followup_date,
            activation_checklist, notes, created_at, updated_at
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ")->execute([
        $leadCode, $dir['name'], $dir['segment'], $dir['sub_segment'],
        $picName, $picTitleDefault, $dir['phone_hint'] ?: '0812-0000-0000',
        $dir['address'], $dir['city'], $dir['district'], $dir['latitude'], $dir['longitude'],
        $dir['est_scale_label'], $dir['est_scale_value'],
        'Smart Lead Finder', $assignedName, $assignedUid, 'prospek', $dir['coverage_area_id'],
        $pkg ? $pkg['id'] : null, $dir['est_bandwidth_mbps'],
        $pkg ? $pkg['mrc_price'] : 3500000, $estOtc, $installMode, $installCableM, $installRatePerM, $installFreeM, $installBaseOtc,
        $pkg ? $pkg['contract_months'] : 12, 'sedang', date('Y-m-d', strtotime('+2 days')),
        $defaultChecklist, 'Diimpor dari Pencarian Target Pelanggan (' . $dir['est_scale_value'] . ' ' . $dir['est_scale_label'] . ').',
        $now, $now
    ]);
    $newId = (int)$pdo->lastInsertId();

    $pdo->prepare("UPDATE prospect_directory SET is_imported = 1, owner_user_id = COALESCE(owner_user_id, ?) WHERE id = ?")
        ->execute([$assignedUid, $dir['id']]);
    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
        ->execute([$newId, 'Catatan', 'Prospek Diimpor dari Lead Finder', 'Rekomendasi paket: ' . ($pkg['name'] ?? 'Custom'), 'Siap dihubungi', $assignedName]);

    return ['customer_id' => $newId, 'lead_code' => $leadCode];
}

function handleImportProspect(PDO $pdo, array $user, array $in): void
{
    $dirId = (int)($in['directory_id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM prospect_directory WHERE id = ?");
    $stmt->execute([$dirId]);
    $dir = $stmt->fetch();
    if (!$dir) jsonResponse(['error' => 'Data target direktori tidak ditemukan'], 404);
    if ((int)($dir['is_imported'] ?? 0) === 1) {
        jsonResponse(['error' => 'Target ini sudah masuk ke Prospek.'], 422);
    }
    if ($user['role'] === 'sales' && !empty($dir['owner_user_id']) && (int)$dir['owner_user_id'] !== (int)$user['id']) {
        jsonResponse(['error' => 'Target direktori ini milik sales lain.'], 403);
    }

    $res = insertCustomerFromDirectoryRow($pdo, $dir, $user);
    jsonResponse(['ok' => true, 'customer_id' => $res['customer_id'], 'lead_code' => $res['lead_code']]);
}

function handleImportProspectsBulk(PDO $pdo, array $user, array $in): void
{
    $ids = $in['directory_ids'] ?? [];
    if (!is_array($ids) || count($ids) === 0) {
        jsonResponse(['error' => 'Pilih minimal satu target untuk dimasukkan ke Pipeline'], 422);
    }
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
    if (count($cleanIds) === 0) {
        jsonResponse(['error' => 'ID target tidak valid'], 422);
    }

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM prospect_directory WHERE id IN ({$placeholders}) AND is_imported = 0");
    $stmt->execute($cleanIds);
    $rows = $stmt->fetchAll();

    $imported = 0;
    $leadCodes = [];
    foreach ($rows as $dir) {
        if ($user['role'] === 'sales' && !empty($dir['owner_user_id']) && (int)$dir['owner_user_id'] !== (int)$user['id']) {
            continue;
        }
        $res = insertCustomerFromDirectoryRow($pdo, $dir, $user);
        $imported++;
        $leadCodes[] = $res['lead_code'];
    }
    jsonResponse(['ok' => true, 'imported' => $imported, 'lead_codes' => $leadCodes]);
}

function handleImportCsvLeads(PDO $pdo, array $user, array $in): void
{
    $rows = $in['rows'] ?? [];
    if (!is_array($rows) || count($rows) === 0) {
        jsonResponse(['error' => 'Tidak ada baris data untuk diimpor'], 422);
    }
    $imported = 0;
    $now = date('Y-m-d H:i:s');
    $defaultChecklist = json_encode(['fo_pull' => false, 'splicing' => false, 'router_config' => false, 'speedtest' => false, 'bast_signed' => false]);

    $stmt = $pdo->prepare("
        INSERT INTO customers (
            lead_code, company_name, segment, pic_name, pic_phone, pic_email,
            address, city, latitude, longitude, bandwidth_need_mbps, estimated_mrc, estimated_otc,
            lead_source, assigned_sales, assigned_user_id, stage, activation_checklist, created_at, updated_at
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    foreach ($rows as $idx => $r) {
        $name = trim((string)($r['company_name'] ?? ''));
        if ($name === '') continue;
        // Skip header row if included
        if ($idx === 0 && in_array(strtolower($name), ['nama instansi', 'company_name', 'nama', 'instansi', 'perusahaan'], true)) {
            continue;
        }
        $seg = trim((string)($r['segment'] ?? 'Perusahaan Swasta'));
        if (stripos($seg, 'sekolah') !== false || stripos($seg, 'kampus') !== false) {
            $seg = 'Sekolah';
        } elseif (stripos($seg, 'hotel') !== false || stripos($seg, 'resort') !== false) {
            $seg = 'Hotel';
        } elseif (stripos($seg, 'reseller') !== false || stripos($seg, 'mitra') !== false) {
            $seg = 'Mitra Reseller';
        } elseif (strcasecmp($seg, 'pop') === 0 || stripos($seg, 'point of presence') !== false) {
            $seg = 'POP';
        } elseif (!in_array($seg, ['Sekolah', 'Hotel', 'Perusahaan Swasta', 'Mitra Reseller', 'POP'], true)) {
            $seg = 'Perusahaan Swasta';
        }
        $stmt->execute([
            generateLeadCode($pdo),
            $name,
            $seg,
            trim((string)($r['pic_name'] ?? 'PIC Utama')),
            trim((string)($r['pic_phone'] ?? '-')),
            trim((string)($r['pic_email'] ?? '')),
            trim((string)($r['address'] ?? '-')),
            trim((string)($r['city'] ?? 'Jakarta')),
            parseNullableCoord($r['latitude'] ?? null),
            parseNullableCoord($r['longitude'] ?? null),
            (int)($r['bandwidth_need_mbps'] ?? 100),
            (float)($r['estimated_mrc'] ?? 3500000),
            (float)($r['estimated_otc'] ?? 2000000),
            'Import CSV',
            $user['full_name'],
            (int)$user['id'],
            'prospek',
            $defaultChecklist,
            $now,
            $now
        ]);
        $imported++;
    }
    jsonResponse(['ok' => true, 'imported' => $imported]);
}

function handlePreviewLetter(PDO $pdo, array $user, array $in): void
{
    $customerId = (int)($in['customer_id'] ?? 0);
    $letterType = (string)($in['letter_type'] ?? 'quotation');
    $letterDate = trim((string)($in['letter_date'] ?? date('Y-m-d')));
    $validUntil = trim((string)($in['valid_until'] ?? date('Y-m-d', strtotime($letterDate . ' +14 days'))));
    $customNotes = trim((string)($in['custom_notes'] ?? ''));

    $customer = assertCustomerAccess($pdo, $user, $customerId);
    if (!canIssueLetterType($user['role'], $letterType)) {
        jsonResponse(['error' => 'Role Anda tidak berhak membuat pratinjau jenis surat ini.'], 403);
    }

    // Allow override bandwidth / mrc / otc / discount / package in preview
    if (isset($in['bandwidth_need_mbps'])) $customer['bandwidth_need_mbps'] = (int)$in['bandwidth_need_mbps'];
    if (isset($in['estimated_mrc'])) $customer['estimated_mrc'] = (float)$in['estimated_mrc'];
    if (isset($in['estimated_otc'])) $customer['estimated_otc'] = (float)$in['estimated_otc'];
    if (isset($in['discount_percent'])) $customer['discount_percent'] = (float)$in['discount_percent'];
    if (isset($in['contract_months'])) $customer['contract_months'] = (int)$in['contract_months'];

    $package = null;
    $pkgId = !empty($in['package_id']) ? (int)$in['package_id'] : ($customer['package_id'] ? (int)$customer['package_id'] : null);
    if ($pkgId) {
        $stmtP = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stmtP->execute([$pkgId]);
        $package = $stmtP->fetch() ?: null;
    }

    $coverage = null;
    if (!empty($customer['coverage_area_id'])) {
        $stmtCov = $pdo->prepare("SELECT * FROM coverage_areas WHERE id = ?");
        $stmtCov->execute([$customer['coverage_area_id']]);
        $coverage = $stmtCov->fetch() ?: null;
    }

    $company = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch();
    $letterNumber = trim((string)($in['letter_number'] ?? ''));
    if ($letterNumber === '') {
        $letterNumber = generateLetterNumber($pdo, $letterType, $company['brand_code'] ?? 'ISP', $letterDate);
    }

    $signer = resolveLetterCreatorSigner($user, $company, $customer);
    $overrides = extractLetterOverrides($in);
    $overrides['creator_name'] = $signer['name'];
    $overrides['creator_title'] = $signer['title'];
    if (!empty($overrides['new_package_id'])) {
        $stNp = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stNp->execute([(int)$overrides['new_package_id']]);
        if ($np = $stNp->fetch()) {
            $overrides['new_package'] = $np;
        }
    }
    $built = buildProfessionalLetter($letterType, $company, $customer, $package, $coverage, $letterNumber, $letterDate, $validUntil, $customNotes, $overrides);

    jsonResponse([
        'ok' => true,
        'letter_number' => $letterNumber,
        'subject' => $built['subject'],
        'html' => $built['html'],
        'recipient_name' => $customer['pic_name'],
        'recipient_title' => $customer['pic_title'],
        'recipient_company' => $customer['company_name'],
    ]);
}

function handleSaveLetter(PDO $pdo, array $user, array $in): void
{
    $customerId = (int)($in['customer_id'] ?? 0);
    $letterType = (string)($in['letter_type'] ?? 'quotation');
    $letterNumber = trim((string)($in['letter_number'] ?? ''));
    $subject = trim((string)($in['subject'] ?? ''));
    $contentHtml = (string)($in['content_html'] ?? '');
    $letterDate = trim((string)($in['letter_date'] ?? date('Y-m-d')));

    if ($customerId <= 0 || $subject === '' || $contentHtml === '') {
        jsonResponse(['error' => 'Data surat tidak lengkap'], 422);
    }

    $customer = assertCustomerAccess($pdo, $user, $customerId);
    if (!canIssueLetterType($user['role'], $letterType)) {
        jsonResponse(['error' => 'Role Anda tidak berhak menerbitkan jenis surat ini.'], 403);
    }

    $company = $pdo->query("SELECT brand_code FROM company_settings WHERE id = 1")->fetch();
    if ($letterNumber === '') {
        $letterNumber = generateLetterNumber($pdo, $letterType, $company['brand_code'] ?? 'ISP', $letterDate);
    }

    // Ensure unique letter number
    $check = $pdo->prepare("SELECT id FROM letters WHERE letter_number = ?");
    $check->execute([$letterNumber]);
    if ($check->fetch()) {
        $letterNumber = generateLetterNumber($pdo, $letterType, $company['brand_code'] ?? 'ISP', $letterDate);
    }

    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("
        INSERT INTO letters (
            customer_id, letter_type, letter_number, subject, recipient_name, recipient_title,
            recipient_company, letter_date, valid_until, status, content_html, metadata_json,
            created_by, created_at, updated_at
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    $createdByName = trim((string)($user['full_name'] ?? '')) ?: ($customer['assigned_sales'] ?: 'Sales Corporate');
    $stmt->execute([
        $customerId,
        $letterType,
        $letterNumber,
        $subject,
        trim((string)($in['recipient_name'] ?? $customer['pic_name'])),
        trim((string)($in['recipient_title'] ?? $customer['pic_title'])),
        trim((string)($in['recipient_company'] ?? $customer['company_name'])),
        $letterDate,
        trim((string)($in['valid_until'] ?? '')),
        trim((string)($in['status'] ?? 'final')),
        $contentHtml,
        json_encode($in['metadata'] ?? []),
        $createdByName,
        $now,
        $now
    ]);
    $letterId = (int)$pdo->lastInsertId();

    $meta = getLetterTypeMeta($letterType);
    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
        ->execute([$customerId, 'Penawaran', "Terbit {$meta['label']} ({$letterNumber})", $subject, 'Tersimpan di Arsip Surat', $createdByName]);

    jsonResponse(['ok' => true, 'id' => $letterId, 'letter_number' => $letterNumber]);
}

function handleUpdateLetter(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID surat tidak valid'], 422);

    $stmtL = $pdo->prepare("SELECT * FROM letters WHERE id = ?");
    $stmtL->execute([$id]);
    $letterRow = $stmtL->fetch();
    if (!$letterRow) jsonResponse(['error' => 'Surat tidak ditemukan'], 404);
    assertCustomerAccess($pdo, $user, (int)$letterRow['customer_id']);
    if (!canIssueLetterType($user['role'], (string)$letterRow['letter_type'])) {
        jsonResponse(['error' => 'Role Anda tidak berhak mengubah isi/status surat ini.'], 403);
    }

    $fields = [];
    $params = [];
    if (isset($in['status'])) {
        $fields[] = 'status = ?';
        $params[] = (string)$in['status'];
    }
    if (isset($in['content_html'])) {
        $fields[] = 'content_html = ?';
        $params[] = (string)$in['content_html'];
    }
    if (isset($in['subject'])) {
        $fields[] = 'subject = ?';
        $params[] = (string)$in['subject'];
    }
    if (empty($fields)) jsonResponse(['ok' => true]);

    $fields[] = 'updated_at = ?';
    $params[] = date('Y-m-d H:i:s');
    $params[] = $id;

    $pdo->prepare("UPDATE letters SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
    jsonResponse(['ok' => true]);
}

function handleDeleteLetter(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID surat tidak valid'], 422);
    $stmtL = $pdo->prepare("SELECT customer_id FROM letters WHERE id = ?");
    $stmtL->execute([$id]);
    $cid = (int)($stmtL->fetchColumn() ?: 0);
    if ($cid <= 0) jsonResponse(['error' => 'Surat tidak ditemukan'], 404);
    assertCustomerAccess($pdo, $user, $cid);
    $pdo->prepare("DELETE FROM letters WHERE id = ?")->execute([$id]);
    jsonResponse(['ok' => true]);
}

function handleSavePackage(PDO $pdo, array $in): void
{
    $id = !empty($in['id']) ? (int)$in['id'] : null;
    $name = trim((string)($in['name'] ?? ''));
    if ($name === '') {
        jsonResponse(['error' => 'Nama paket wajib diisi'], 422);
    }

    $uploadMbps = max(1, (int)($in['upload_mbps'] ?? ($in['bandwidth_mbps'] ?? 100)));
    $downloadMbps = max(1, (int)($in['download_mbps'] ?? ($in['bandwidth_mbps'] ?? 100)));
    $bwMbps = max($downloadMbps, $uploadMbps);
    $costPrice = max(0, (float)($in['cost_price'] ?? 0));
    $mrcPrice = max(0, (float)($in['mrc_price'] ?? 0));
    $ratio = $uploadMbps === $downloadMbps ? '1:1' : "{$uploadMbps}:{$downloadMbps}";

    $code = strtoupper(trim((string)($in['code'] ?? '')));
    if ($code === '' && $id) {
        $stmtC = $pdo->prepare("SELECT code FROM service_packages WHERE id = ?");
        $stmtC->execute([$id]);
        $code = (string)($stmtC->fetchColumn() ?: '');
    }
    if ($code === '') {
        $slug = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name));
        $prefix = substr($slug !== '' ? $slug : 'PKG', 0, 5);
        $code = $prefix . '-' . random_int(100, 999);
    }

    try {
        if ($id) {
            $pdo->prepare("
                UPDATE service_packages SET
                    code = ?, name = ?, bandwidth_mbps = ?, upload_mbps = ?, download_mbps = ?,
                    ratio = ?, cost_price = ?, mrc_price = ?
                WHERE id = ?
            ")->execute([
                $code, $name, $bwMbps, $uploadMbps, $downloadMbps,
                $ratio, $costPrice, $mrcPrice, $id
            ]);
        } else {
            $pdo->prepare("
                INSERT INTO service_packages (code, name, segment, service_type, bandwidth_mbps, upload_mbps, download_mbps, ratio, sla_percent, cost_price, mrc_price, otc_price, otc_mode, ip_public_count, contract_months, features)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ")->execute([
                $code, $name, (string)($in['segment'] ?? 'Semua Segmen'), 'Internet Fiber',
                $bwMbps, $uploadMbps, $downloadMbps, $ratio, 99.5,
                $costPrice, $mrcPrice, 0, 'flat', 1, 12, ''
            ]);
        }
    } catch (PDOException $e) {
        if (isDuplicateKeyException($e)) {
            $code .= '-' . random_int(10, 99);
            if (!$id) {
                $pdo->prepare("
                    INSERT INTO service_packages (code, name, segment, service_type, bandwidth_mbps, upload_mbps, download_mbps, ratio, sla_percent, cost_price, mrc_price, otc_price, otc_mode, ip_public_count, contract_months, features)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ")->execute([
                    $code, $name, (string)($in['segment'] ?? 'Semua Segmen'), 'Internet Fiber',
                    $bwMbps, $uploadMbps, $downloadMbps, $ratio, 99.5,
                    $costPrice, $mrcPrice, 0, 'flat', 1, 12, ''
                ]);
            } else {
                jsonResponse(['error' => 'Gagal memperbarui paket: duplikat kode paket.'], 422);
            }
        } else {
            throw $e;
        }
    }
    recordAuditLog($pdo, getCurrentUser($pdo), 'save_package', 'package', $id, ($id ? 'Update' : 'Tambah') . " paket {$name}");
    jsonResponse(['ok' => true]);
}

function handleDeletePackage(PDO $pdo, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID paket tidak valid'], 422);
    $st = $pdo->prepare("SELECT name FROM service_packages WHERE id = ?");
    $st->execute([$id]);
    $pkgName = (string)($st->fetchColumn() ?: '');
    if ($pkgName === '') {
        jsonResponse(['error' => 'Paket internet tidak ditemukan.'], 404);
    }
    $pdo->prepare("UPDATE customers SET package_id = NULL WHERE package_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM service_packages WHERE id = ?")->execute([$id]);
    recordAuditLog($pdo, getCurrentUser($pdo), 'delete_package', 'package', $id, "Hapus paket {$pkgName}");
    jsonResponse(['ok' => true]);
}

function handleSaveCoverage(PDO $pdo, array $in): void
{
    $id = !empty($in['id']) ? (int)$in['id'] : null;
    $code = strtoupper(trim((string)($in['area_code'] ?? '')));
    $name = trim((string)($in['area_name'] ?? ''));
    if ($code === '' || $name === '') {
        jsonResponse(['error' => 'Kode area dan nama kawasan wajib diisi'], 422);
    }

    try {
        $lat = parseNullableCoord($in['latitude'] ?? null);
        $lng = parseNullableCoord($in['longitude'] ?? null);
        if ($id) {
            $pdo->prepare("
                UPDATE coverage_areas SET
                    area_code = ?, area_name = ?, city = ?, district = ?, pop_name = ?,
                    odp_available = ?, max_capacity_gbps = ?, media_types = ?, latitude = ?, longitude = ?, notes = ?
                WHERE id = ?
            ")->execute([
                $code, $name, trim((string)($in['city'] ?? '')), trim((string)($in['district'] ?? '')),
                trim((string)($in['pop_name'] ?? '')), (int)($in['odp_available'] ?? 1),
                (int)($in['max_capacity_gbps'] ?? 40), trim((string)($in['media_types'] ?? 'Fiber Optic')),
                $lat, $lng, trim((string)($in['notes'] ?? '')), $id
            ]);
        } else {
            $pdo->prepare("
                INSERT INTO coverage_areas (area_code, area_name, city, district, pop_name, odp_available, max_capacity_gbps, media_types, latitude, longitude, notes)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)
            ")->execute([
                $code, $name, trim((string)($in['city'] ?? '')), trim((string)($in['district'] ?? '')),
                trim((string)($in['pop_name'] ?? '')), (int)($in['odp_available'] ?? 1),
                (int)($in['max_capacity_gbps'] ?? 40), trim((string)($in['media_types'] ?? 'Fiber Optic')),
                $lat, $lng, trim((string)($in['notes'] ?? ''))
            ]);
        }
    } catch (PDOException $e) {
        if (isDuplicateKeyException($e)) {
            jsonResponse(['error' => "Kode ODP/Area '$code' sudah terdaftar."], 422);
        }
        throw $e;
    }
    jsonResponse(['ok' => true]);
}

function handleSaveDirectoryProspect(PDO $pdo, array $user, array $in): void
{
    $id = !empty($in['id']) ? (int)$in['id'] : null;
    $existingDir = null;
    if ($id) {
        $chk = $pdo->prepare("SELECT * FROM prospect_directory WHERE id = ?");
        $chk->execute([$id]);
        $existingDir = $chk->fetch();
        if (!$existingDir) jsonResponse(['error' => 'Target direktori tidak ditemukan'], 404);
        if ($user['role'] === 'sales' && !empty($existingDir['owner_user_id']) && (int)$existingDir['owner_user_id'] !== (int)$user['id']) {
            jsonResponse(['error' => 'Akses ditolak: Anda hanya dapat mengubah target milik Anda sendiri.'], 403);
        }
    }
    $name = trim((string)($in['name'] ?? ''));
    $city = trim((string)($in['city'] ?? ''));
    $address = trim((string)($in['address'] ?? ''));
    if ($name === '' || $city === '') {
        jsonResponse(['error' => 'Nama target dan kota wajib diisi'], 422);
    }
    $seg = (string)($in['segment'] ?? 'Perusahaan Swasta');
    $scaleLabel = match ($seg) {
        'Sekolah' => 'Siswa & Guru',
        'Hotel' => 'Kamar Hotel',
        'Mitra Reseller' => 'Pelanggan Mitra',
        'POP' => 'Unit OLT / Link POP',
        default => 'Karyawan',
    };
    $subSeg = trim((string)($in['sub_segment'] ?? ''));
    $district = trim((string)($in['district'] ?? ''));
    $addrClean = $address ?: '-';
    $scaleVal = (int)($in['est_scale_value'] ?? 100);
    $bwVal = (int)($in['est_bandwidth_mbps'] ?? 100);
    $phoneHint = trim((string)($in['phone_hint'] ?? ''));
    $picHint = trim((string)($in['pic_hint'] ?? ''));
    $covId = !empty($in['coverage_area_id']) ? (int)$in['coverage_area_id'] : null;
    $lat = parseNullableCoord($in['latitude'] ?? null);
    $lng = parseNullableCoord($in['longitude'] ?? null);

    $params = [
        $name, $seg, $subSeg, $city, $district, $addrClean,
        $scaleLabel, $scaleVal, $bwVal, $phoneHint, $picHint,
        $covId, $lat, $lng,
    ];
    if ($id) {
        $params[] = $id;
        $pdo->prepare("
            UPDATE prospect_directory SET
                name = ?, segment = ?, sub_segment = ?, city = ?, district = ?, address = ?,
                est_scale_label = ?, est_scale_value = ?, est_bandwidth_mbps = ?, phone_hint = ?, pic_hint = ?,
                coverage_area_id = ?, latitude = ?, longitude = ?
            WHERE id = ?
        ")->execute($params);
        $savedId = $id;

        // If this target is already in customers, sync core profile fields on the customer record too
        $oldName = (string)($existingDir['name'] ?? '');
        if ($oldName !== '' && !empty($existingDir['is_imported'])) {
            $custStmt = $pdo->prepare("SELECT * FROM customers WHERE LOWER(company_name) = LOWER(?) LIMIT 1");
            $custStmt->execute([$oldName]);
            if ($custRow = $custStmt->fetch()) {
                if (canAccessCustomer($user, $custRow)) {
                    $pdo->prepare("
                        UPDATE customers SET
                            company_name = ?, segment = ?, sub_segment = ?, city = ?, district = ?, address = ?,
                            pic_phone = CASE WHEN ? != '' THEN ? ELSE pic_phone END,
                            pic_name = CASE WHEN ? != '' THEN ? ELSE pic_name END,
                            latitude = COALESCE(?, latitude), longitude = COALESCE(?, longitude),
                            scale_metric_value = ?, bandwidth_need_mbps = ?, updated_at = ?
                        WHERE id = ?
                    ")->execute([
                        $name, $seg, $subSeg, $city, $district, $addrClean,
                        $phoneHint, $phoneHint, $picHint, $picHint,
                        $lat, $lng, $scaleVal, $bwVal, date('Y-m-d H:i:s'), (int)$custRow['id'],
                    ]);
                }
            }
        }
    } else {
        $ownerUid = $user['role'] === 'sales' ? (int)$user['id'] : null;
        $params[] = $ownerUid;
        $pdo->prepare("
            INSERT INTO prospect_directory (name, segment, sub_segment, city, district, address, est_scale_label, est_scale_value, est_bandwidth_mbps, phone_hint, pic_hint, coverage_area_id, latitude, longitude, owner_user_id)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ")->execute($params);
        $savedId = (int)$pdo->lastInsertId();
    }

    $promoted = null;
    if (!empty($in['also_import'])) {
        $stDir = $pdo->prepare("SELECT * FROM prospect_directory WHERE id = ?");
        $stDir->execute([$savedId]);
        $dirRow = $stDir->fetch();
        if ($dirRow && (int)($dirRow['is_imported'] ?? 0) === 0) {
            $promoted = insertCustomerFromDirectoryRow($pdo, $dirRow, $user);
        }
    }
    jsonResponse(['ok' => true, 'id' => $savedId, 'promoted' => $promoted]);
}

function handleDeleteDirectoryProspect(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID direktori tidak valid'], 422);
    if ($user['role'] === 'sales') {
        $chk = $pdo->prepare("SELECT owner_user_id FROM prospect_directory WHERE id = ?");
        $chk->execute([$id]);
        $owner = $chk->fetchColumn();
        if (!empty($owner) && (int)$owner !== (int)$user['id']) {
            jsonResponse(['error' => 'Akses ditolak: Target ini bukan milik Anda.'], 403);
        }
    }
    $pdo->prepare("DELETE FROM prospect_directory WHERE id = ?")->execute([$id]);
    jsonResponse(['ok' => true]);
}

function handleDeleteCoverage(PDO $pdo, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID coverage tidak valid'], 422);
    $pdo->prepare("DELETE FROM coverage_areas WHERE id = ?")->execute([$id]);
    jsonResponse(['ok' => true]);
}

function handleSaveSettings(PDO $pdo, array $in): void
{
    $pdo->prepare("
        UPDATE company_settings SET
            company_name = ?, legal_name = ?, tagline = ?, brand_code = ?, address = ?, city = ?,
            phone = ?, whatsapp = ?, email = ?, website = ?, npwp = ?, nib = ?,
            director_name = ?, director_title = ?, sales_manager_name = ?, sales_manager_title = ?,
            bank_name = ?, bank_account_no = ?, bank_account_name = ?, primary_color = ?, updated_at = ?
        WHERE id = 1
    ")->execute([
        trim((string)($in['company_name'] ?? 'Nusantara FiberNet')),
        trim((string)($in['legal_name'] ?? 'PT Nusantara Telekomunikasi Korporat')),
        trim((string)($in['tagline'] ?? '')),
        strtoupper(trim((string)($in['brand_code'] ?? 'NFN'))),
        trim((string)($in['address'] ?? '')),
        trim((string)($in['city'] ?? '')),
        trim((string)($in['phone'] ?? '')),
        trim((string)($in['whatsapp'] ?? '')),
        trim((string)($in['email'] ?? '')),
        trim((string)($in['website'] ?? '')),
        trim((string)($in['npwp'] ?? '')),
        trim((string)($in['nib'] ?? '')),
        trim((string)($in['director_name'] ?? '')),
        trim((string)($in['director_title'] ?? '')),
        trim((string)($in['sales_manager_name'] ?? '')),
        trim((string)($in['sales_manager_title'] ?? '')),
        trim((string)($in['bank_name'] ?? '')),
        trim((string)($in['bank_account_no'] ?? '')),
        trim((string)($in['bank_account_name'] ?? '')),
        trim((string)($in['primary_color'] ?? '#1e3a8a')),
        date('Y-m-d H:i:s'),
    ]);
    jsonResponse(['ok' => true]);
}

function generateNextBillingInvoiceNumber(PDO $pdo, string $issueDate): string
{
    $settings = $pdo->query("SELECT brand_code FROM company_settings WHERE id = 1")->fetch() ?: [];
    $brand = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($settings['brand_code'] ?? 'VGC')) ?: 'VGC');
    $ts = strtotime($issueDate ?: date('Y-m-d')) ?: time();
    $month = (int)date('n', $ts);
    $year = date('Y', $ts);
    $roman = romanMonth($month);
    $count = (int)$pdo->query("SELECT COUNT(*) FROM billing_invoices")->fetchColumn();
    $seq = $count + 1;
    do {
        $num = sprintf('%03d/INV-FIN-%s/%s/%s', $seq, $brand, $roman, $year);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM billing_invoices WHERE invoice_number = ?");
        $chk->execute([$num]);
        if ((int)$chk->fetchColumn() === 0) {
            return $num;
        }
        $seq++;
    } while (true);
}

function recalculateInvoicePaymentState(PDO $pdo, int $invoiceId): void
{
    $inv = $pdo->prepare("SELECT * FROM billing_invoices WHERE id = ?");
    $inv->execute([$invoiceId]);
    $row = $inv->fetch();
    if (!$row) return;

    $sumStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM billing_payments WHERE invoice_id = ?");
    $sumStmt->execute([$invoiceId]);
    $paid = (float)$sumStmt->fetchColumn();

    $lastStmt = $pdo->prepare("SELECT payment_date, method, reference_no FROM billing_payments WHERE invoice_id = ? ORDER BY payment_date DESC, id DESC LIMIT 1");
    $lastStmt->execute([$invoiceId]);
    $lastPay = $lastStmt->fetch() ?: null;

    $total = (float)($row['total_amount'] ?? 0);
    $status = (string)($row['status'] ?? 'unpaid');
    $today = date('Y-m-d');
    if ($status !== 'void') {
        if ($paid >= ($total - 0.5) && $total > 0) {
            $status = 'paid';
        } elseif ($paid > 0) {
            $status = 'partial';
        } else {
            $due = (string)($row['due_date'] ?? '');
            $status = ($due !== '' && $due < $today) ? 'overdue' : 'unpaid';
        }
    }

    $pdo->prepare("
        UPDATE billing_invoices SET
            paid_amount = ?, status = ?, payment_method = ?, payment_ref = ?, paid_at = ?, updated_at = ?
        WHERE id = ?
    ")->execute([
        round($paid, 2),
        $status,
        $lastPay ? (string)$lastPay['method'] : '',
        $lastPay ? (string)$lastPay['reference_no'] : '',
        $lastPay ? (string)$lastPay['payment_date'] : '',
        date('Y-m-d H:i:s'),
        $invoiceId,
    ]);
}

function handleSaveBillingInvoice(PDO $pdo, array $user, array $in): void
{
    $id = isset($in['id']) && $in['id'] !== '' ? (int)$in['id'] : null;
    $customerId = (int)($in['customer_id'] ?? 0);
    if ($customerId <= 0) {
        jsonResponse(['error' => 'Pelanggan wajib dipilih untuk menerbitkan invoice.'], 422);
    }

    $stCust = $pdo->prepare("
        SELECT c.*, p.name AS pkg_name, p.cost_price AS pkg_cost_price
        FROM customers c
        LEFT JOIN service_packages p ON p.id = c.package_id
        WHERE c.id = ?
    ");
    $stCust->execute([$customerId]);
    $cust = $stCust->fetch();
    if (!$cust) {
        jsonResponse(['error' => 'Data pelanggan tidak ditemukan.'], 404);
    }

    $invType = trim((string)($in['invoice_type'] ?? 'monthly'));
    if (!in_array($invType, ['monthly', 'activation', 'custom'], true)) {
        $invType = 'monthly';
    }
    $issueDate = trim((string)($in['issue_date'] ?? date('Y-m-d')));
    $dueDate = trim((string)($in['due_date'] ?? date('Y-m-d', strtotime($issueDate . ' +14 days'))));
    $billingPeriod = trim((string)($in['billing_period'] ?? date('Y-m', strtotime($issueDate))));
    $packageName = trim((string)($in['package_name'] ?? ($cust['pkg_name'] ?: ('Internet ' . ($cust['bandwidth_need_mbps'] ?? 100) . ' Mbps'))));

    $rawItems = is_array($in['items'] ?? null) ? $in['items'] : [];
    $cleanItems = [];
    $subtotal = 0.0;
    foreach ($rawItems as $it) {
        $desc = trim((string)($it['description'] ?? ''));
        if ($desc === '') continue;
        $qtyRaw = trim((string)($it['qty'] ?? '1'));
        $qtyNum = max(0.0, (float)preg_replace('/[^0-9.]/', '', $qtyRaw));
        if ($qtyNum <= 0) $qtyNum = 1.0;
        $unitPrice = max(0.0, (float)($it['unit_price'] ?? 0));
        $amount = isset($it['amount']) && (float)$it['amount'] > 0
            ? (float)$it['amount']
            : round($qtyNum * $unitPrice, 2);
        $cleanItems[] = [
            'description' => $desc,
            'qty' => $qtyRaw !== '' ? $qtyRaw : '1',
            'unit_price' => $unitPrice,
            'amount' => $amount,
        ];
        $subtotal += $amount;
    }

    if (count($cleanItems) === 0) {
        jsonResponse(['error' => 'Minimal harus ada 1 rincian item tagihan dengan deskripsi.'], 422);
    }

    $discount = max(0.0, (float)($in['discount_amount'] ?? 0));
    $dpp = max(0.0, $subtotal - $discount);
    $taxRate = max(0.0, min(30.0, (float)($in['tax_rate'] ?? 11)));
    $taxAmount = round($dpp * ($taxRate / 100.0));
    $totalAmount = round($dpp + $taxAmount);

    $costAmountInput = isset($in['cost_amount']) && $in['cost_amount'] !== '' ? (float)$in['cost_amount'] : null;
    if ($costAmountInput !== null && $costAmountInput >= 0) {
        $costAmount = $costAmountInput;
    } else {
        $pkgCost = (float)($cust['pkg_cost_price'] ?? 0);
        $costAmount = $invType === 'monthly'
            ? ($pkgCost > 0 ? $pkgCost : round($dpp * 0.65))
            : round($dpp * 0.65);
    }

    $notes = trim((string)($in['notes'] ?? ''));
    $now = date('Y-m-d H:i:s');

    if ($id) {
        $chk = $pdo->prepare("SELECT * FROM billing_invoices WHERE id = ?");
        $chk->execute([$id]);
        $existing = $chk->fetch();
        if (!$existing) jsonResponse(['error' => 'Invoice tidak ditemukan.'], 404);

        $invNo = trim((string)($in['invoice_number'] ?? '')) ?: (string)$existing['invoice_number'];
        $dup = $pdo->prepare("SELECT COUNT(*) FROM billing_invoices WHERE invoice_number = ? AND id != ?");
        $dup->execute([$invNo, $id]);
        if ((int)$dup->fetchColumn() > 0) {
            jsonResponse(['error' => "Nomor invoice {$invNo} sudah digunakan."], 422);
        }

        $pdo->prepare("
            UPDATE billing_invoices SET
                customer_id = ?, invoice_number = ?, invoice_type = ?, billing_period = ?,
                issue_date = ?, due_date = ?, package_name = ?, items_json = ?,
                subtotal = ?, discount_amount = ?, tax_rate = ?, tax_amount = ?, total_amount = ?,
                cost_amount = ?, notes = ?, updated_at = ?
            WHERE id = ?
        ")->execute([
            $customerId, $invNo, $invType, $billingPeriod,
            $issueDate, $dueDate, $packageName, json_encode($cleanItems, JSON_UNESCAPED_UNICODE),
            $subtotal, $discount, $taxRate, $taxAmount, $totalAmount,
            $costAmount, $notes, $now, $id,
        ]);
        recalculateInvoicePaymentState($pdo, $id);
        recordAuditLog($pdo, $user, 'update_invoice', 'billing_invoice', $id, "Update invoice {$invNo} ({$cust['company_name']}) total Rp " . number_format($totalAmount, 0, ',', '.'));
        jsonResponse(['ok' => true, 'id' => $id, 'invoice_number' => $invNo]);
    }

    $invNo = trim((string)($in['invoice_number'] ?? ''));
    if ($invNo === '') {
        $invNo = generateNextBillingInvoiceNumber($pdo, $issueDate);
    } else {
        $dup = $pdo->prepare("SELECT COUNT(*) FROM billing_invoices WHERE invoice_number = ?");
        $dup->execute([$invNo]);
        if ((int)$dup->fetchColumn() > 0) {
            jsonResponse(['error' => "Nomor invoice {$invNo} sudah digunakan."], 422);
        }
    }

    $status = ($dueDate !== '' && $dueDate < date('Y-m-d')) ? 'overdue' : 'unpaid';
    $pdo->prepare("
        INSERT INTO billing_invoices (
            customer_id, invoice_number, invoice_type, billing_period, issue_date, due_date,
            package_name, items_json, subtotal, discount_amount, tax_rate, tax_amount, total_amount,
            cost_amount, paid_amount, status, notes, created_by, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)
    ")->execute([
        $customerId, $invNo, $invType, $billingPeriod, $issueDate, $dueDate,
        $packageName, json_encode($cleanItems, JSON_UNESCAPED_UNICODE),
        $subtotal, $discount, $taxRate, $taxAmount, $totalAmount,
        $costAmount, $status, $notes, $user['full_name'], $now, $now,
    ]);
    $newId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by, created_at) VALUES (?, 'billing', ?, ?, ?, ?, ?)")
        ->execute([$customerId, "Terbit Invoice {$invNo}", "Tagihan {$billingPeriod} sebesar " . formatRupiah($totalAmount) . " (Jatuh tempo {$dueDate}).", 'Belum Lunas', $user['full_name'], $now]);
    recordAuditLog($pdo, $user, 'create_invoice', 'billing_invoice', $newId, "Terbit invoice {$invNo} untuk {$cust['company_name']} Rp " . number_format($totalAmount, 0, ',', '.'));

    jsonResponse(['ok' => true, 'id' => $newId, 'invoice_number' => $invNo]);
}

function handleGenerateMonthlyInvoices(PDO $pdo, array $user, array $in): void
{
    $period = trim((string)($in['billing_period'] ?? date('Y-m')));
    if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
        jsonResponse(['error' => 'Format periode tagihan harus YYYY-MM (contoh: 2026-12).'], 422);
    }
    $issueDate = trim((string)($in['issue_date'] ?? ($period . '-01')));
    $dueDate = trim((string)($in['due_date'] ?? date('Y-m-d', strtotime($issueDate . ' +14 days'))));
    $taxRate = max(0.0, min(30.0, (float)($in['tax_rate'] ?? 11)));

    $custs = $pdo->query("
        SELECT c.*, p.name AS pkg_name, p.cost_price AS pkg_cost_price, p.otc_price AS pkg_otc_price
        FROM customers c
        LEFT JOIN service_packages p ON p.id = c.package_id
        WHERE c.stage IN ('closing', 'aktivasi', 'aktif') AND c.estimated_mrc > 0
        ORDER BY c.id ASC
    ")->fetchAll();

    $chkExist = $pdo->prepare("SELECT COUNT(*) FROM billing_invoices WHERE customer_id = ? AND billing_period = ? AND invoice_type = 'monthly' AND status != 'void'");
    $insInv = $pdo->prepare("
        INSERT INTO billing_invoices (
            customer_id, invoice_number, invoice_type, billing_period, issue_date, due_date,
            package_name, items_json, subtotal, discount_amount, tax_rate, tax_amount, total_amount,
            cost_amount, paid_amount, status, notes, created_by, created_at, updated_at
        ) VALUES (?, ?, 'monthly', ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)
    ");
    $insAct = $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by, created_at) VALUES (?, 'billing', ?, ?, ?, ?, ?)");

    $created = 0;
    $skipped = 0;
    $now = date('Y-m-d H:i:s');
    $today = date('Y-m-d');

    foreach ($custs as $c) {
        $cid = (int)$c['id'];
        $chkExist->execute([$cid, $period]);
        if ((int)$chkExist->fetchColumn() > 0) {
            $skipped++;
            continue;
        }

        $grossMrc = (float)$c['estimated_mrc'];
        $discPct = max(0.0, min(90.0, (float)($c['discount_percent'] ?? 0)));
        $netMrc = round($grossMrc * (1 - $discPct / 100.0));
        if ($netMrc <= 0) {
            $skipped++;
            continue;
        }

        $pkgName = (string)($c['pkg_name'] ?: ('Layanan Internet Korporat ' . ($c['bandwidth_need_mbps'] ?? 100) . ' Mbps'));
        $items = [[
            'description' => "Langganan Layanan {$pkgName} ({$c['bandwidth_need_mbps']} Mbps) — Periode {$period}" . ($discPct > 0 ? " (Nett Diskon {$discPct}%)" : ''),
            'qty' => '1 Bln',
            'unit_price' => $netMrc,
            'amount' => $netMrc,
        ]];

        $taxAmount = round($netMrc * ($taxRate / 100.0));
        $totalAmount = $netMrc + $taxAmount;
        $pkgCost = (float)($c['pkg_cost_price'] ?? 0);
        $costAmount = $pkgCost > 0 ? $pkgCost : round($netMrc * 0.65);
        $invNo = generateNextBillingInvoiceNumber($pdo, $issueDate);
        $status = ($dueDate !== '' && $dueDate < $today) ? 'overdue' : 'unpaid';

        $insInv->execute([
            $cid, $invNo, $period, $issueDate, $dueDate,
            $pkgName, json_encode($items, JSON_UNESCAPED_UNICODE),
            $netMrc, $taxRate, $taxAmount, $totalAmount, $costAmount,
            $status, "Generate otomatis tagihan bulanan periode {$period}.",
            $user['full_name'], $now, $now,
        ]);
        $insAct->execute([$cid, "Auto Invoice {$invNo}", "Terbit tagihan periode {$period}: " . formatRupiah($totalAmount), 'Belum Lunas', $user['full_name'], $now]);
        $created++;
    }

    recordAuditLog($pdo, $user, 'generate_monthly_invoices', 'billing_invoice', null, "Generate massal periode {$period}: {$created} terbit, {$skipped} dilewati");
    jsonResponse(['ok' => true, 'created_count' => $created, 'skipped_count' => $skipped]);
}

function handleRecordBillingPayment(PDO $pdo, array $user, array $in): void
{
    $invoiceId = (int)($in['invoice_id'] ?? 0);
    $amount = round(max(0.0, (float)($in['amount'] ?? 0)), 2);
    $payDate = trim((string)($in['payment_date'] ?? date('Y-m-d')));
    $method = trim((string)($in['method'] ?? 'Transfer Bank'));
    $refNo = trim((string)($in['reference_no'] ?? ''));
    $notes = trim((string)($in['notes'] ?? ''));

    if ($invoiceId <= 0 || $amount <= 0) {
        jsonResponse(['error' => 'Invoice dan nominal pembayaran (> 0) wajib diisi.'], 422);
    }

    $stInv = $pdo->prepare("SELECT bi.*, c.company_name FROM billing_invoices bi JOIN customers c ON c.id = bi.customer_id WHERE bi.id = ?");
    $stInv->execute([$invoiceId]);
    $inv = $stInv->fetch();
    if (!$inv) jsonResponse(['error' => 'Invoice tidak ditemukan.'], 404);
    if (($inv['status'] ?? '') === 'void') {
        jsonResponse(['error' => 'Invoice berstatus VOID/Dibatalkan tidak dapat menerima pembayaran.'], 422);
    }

    $ym = date('Ym', strtotime($payDate ?: date('Y-m-d')) ?: time());
    $seq = (int)$pdo->query("SELECT COUNT(*) FROM billing_payments")->fetchColumn() + 1;
    do {
        $payNo = sprintf('PAY-%s-%03d', $ym, $seq);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM billing_payments WHERE payment_number = ?");
        $chk->execute([$payNo]);
        if ((int)$chk->fetchColumn() === 0) break;
        $seq++;
    } while (true);

    $now = date('Y-m-d H:i:s');
    $pdo->prepare("
        INSERT INTO billing_payments (invoice_id, customer_id, payment_number, payment_date, amount, method, reference_no, notes, recorded_by, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ")->execute([$invoiceId, (int)$inv['customer_id'], $payNo, $payDate, $amount, $method, $refNo, $notes, $user['full_name'], $now]);

    recalculateInvoicePaymentState($pdo, $invoiceId);

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by, created_at) VALUES (?, 'payment', ?, ?, ?, ?, ?)")
        ->execute([(int)$inv['customer_id'], "Pembayaran {$inv['invoice_number']} ({$payNo})", "Diterima pembayaran " . formatRupiah($amount) . " via {$method}" . ($refNo ? " (Ref: {$refNo})" : ''), 'Terbayar', $user['full_name'], $now]);
    recordAuditLog($pdo, $user, 'record_payment', 'billing_payment', (int)$pdo->lastInsertId(), "Catat bayar {$payNo} u/ {$inv['invoice_number']} ({$inv['company_name']}) Rp " . number_format($amount, 0, ',', '.'));

    jsonResponse(['ok' => true, 'payment_number' => $payNo]);
}

function handleUpdateBillingInvoiceStatus(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    $newStatus = trim((string)($in['status'] ?? ''));
    if ($id <= 0 || !in_array($newStatus, ['void', 'unpaid'], true)) {
        jsonResponse(['error' => 'Parameter status invoice tidak valid.'], 422);
    }
    $st = $pdo->prepare("SELECT * FROM billing_invoices WHERE id = ?");
    $st->execute([$id]);
    $inv = $st->fetch();
    if (!$inv) jsonResponse(['error' => 'Invoice tidak ditemukan.'], 404);

    if ($newStatus === 'void') {
        $pdo->prepare("UPDATE billing_invoices SET status = 'void', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
        recordAuditLog($pdo, $user, 'void_invoice', 'billing_invoice', $id, "Batalkan (VOID) invoice {$inv['invoice_number']}");
    } else {
        $pdo->prepare("UPDATE billing_invoices SET status = 'unpaid', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
        recalculateInvoicePaymentState($pdo, $id);
        recordAuditLog($pdo, $user, 'reopen_invoice', 'billing_invoice', $id, "Aktifkan kembali invoice {$inv['invoice_number']}");
    }
    jsonResponse(['ok' => true]);
}

function handleDeleteBillingInvoice(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID invoice tidak valid.'], 422);
    $st = $pdo->prepare("SELECT invoice_number FROM billing_invoices WHERE id = ?");
    $st->execute([$id]);
    $invNo = $st->fetchColumn();
    if (!$invNo) jsonResponse(['error' => 'Invoice tidak ditemukan.'], 404);

    $pdo->prepare("DELETE FROM billing_invoices WHERE id = ?")->execute([$id]);
    recordAuditLog($pdo, $user, 'delete_invoice', 'billing_invoice', $id, "Hapus permanen invoice {$invNo}");
    jsonResponse(['ok' => true]);
}

function handleDeleteBillingPayment(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID pembayaran tidak valid.'], 422);
    $st = $pdo->prepare("SELECT * FROM billing_payments WHERE id = ?");
    $st->execute([$id]);
    $pay = $st->fetch();
    if (!$pay) jsonResponse(['error' => 'Data pembayaran tidak ditemukan.'], 404);

    $pdo->prepare("DELETE FROM billing_payments WHERE id = ?")->execute([$id]);
    recalculateInvoicePaymentState($pdo, (int)$pay['invoice_id']);
    recordAuditLog($pdo, $user, 'delete_payment', 'billing_payment', $id, "Hapus pembayaran {$pay['payment_number']} senilai Rp " . number_format((float)$pay['amount'], 0, ',', '.'));
    jsonResponse(['ok' => true]);
}

function handleRenderBillingInvoiceHtml(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) jsonResponse(['error' => 'ID invoice tidak valid.'], 422);

    $stInv = $pdo->prepare("SELECT * FROM billing_invoices WHERE id = ?");
    $stInv->execute([$id]);
    $inv = $stInv->fetch();
    if (!$inv) jsonResponse(['error' => 'Invoice tidak ditemukan.'], 404);

    if ($user['role'] === 'pelanggan' && (int)$inv['customer_id'] !== (int)($user['customer_id'] ?? 0)) {
        jsonResponse(['error' => 'Anda tidak diizinkan mengakses invoice pelanggan lain.'], 403);
    }

    $stCust = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stCust->execute([(int)$inv['customer_id']]);
    $cust = $stCust->fetch() ?: [];

    $stPay = $pdo->prepare("SELECT * FROM billing_payments WHERE invoice_id = ? ORDER BY payment_date ASC, id ASC");
    $stPay->execute([$id]);
    $payments = $stPay->fetchAll();

    $settings = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];
    $built = buildBillingInvoiceHtml($settings, $cust, $inv, $payments);

    jsonResponse([
        'ok' => true,
        'letter_number' => (string)$inv['invoice_number'],
        'subject' => $built['subject'],
        'recipient_company' => (string)($cust['company_name'] ?? ''),
        'html' => $built['html'],
    ]);
}

function handleRenderFinancialReportHtml(PDO $pdo, array $in): void
{
    $periodFilter = trim((string)($in['period'] ?? 'all'));
    $rows = $pdo->query("
        SELECT bi.*, c.company_name, c.segment
        FROM billing_invoices bi
        JOIN customers c ON c.id = bi.customer_id
        WHERE bi.status != 'void'
        ORDER BY bi.issue_date DESC, bi.id DESC
    ")->fetchAll();

    $filtered = [];
    foreach ($rows as $r) {
        $p = (string)($r['billing_period'] ?: substr((string)$r['issue_date'], 0, 7));
        if ($periodFilter !== '' && $periodFilter !== 'all') {
            if (strlen($periodFilter) === 4 && substr($p, 0, 4) !== $periodFilter) continue;
            if (strlen($periodFilter) > 4 && $p !== $periodFilter) continue;
        }
        $filtered[] = $r;
    }

    $summary = [
        'invoice_count' => count($filtered),
        'total_billed' => 0.0,
        'total_dpp' => 0.0,
        'total_tax' => 0.0,
        'total_cost' => 0.0,
        'gross_profit' => 0.0,
        'margin_pct' => 0.0,
        'total_paid' => 0.0,
        'total_receivable' => 0.0,
        'total_overdue' => 0.0,
        'collection_pct' => 0.0,
    ];
    $monthlyMap = [];
    $segMap = [];
    $today = date('Y-m-d');

    foreach ($filtered as $inv) {
        $dpp = max(0.0, (float)$inv['subtotal'] - (float)$inv['discount_amount']);
        $tax = (float)$inv['tax_amount'];
        $total = (float)$inv['total_amount'];
        $cost = (float)$inv['cost_amount'];
        $paid = (float)$inv['paid_amount'];
        $rem = max(0.0, $total - $paid);
        $isOverdue = ($inv['status'] === 'overdue') || (in_array($inv['status'], ['unpaid', 'partial'], true) && $inv['due_date'] !== '' && $inv['due_date'] < $today);

        $summary['total_billed'] += $total;
        $summary['total_dpp'] += $dpp;
        $summary['total_tax'] += $tax;
        $summary['total_cost'] += $cost;
        $summary['total_paid'] += $paid;
        $summary['total_receivable'] += $rem;
        if ($isOverdue) $summary['total_overdue'] += $rem;

        $pKey = (string)($inv['billing_period'] ?: substr((string)$inv['issue_date'], 0, 7));
        if (!isset($monthlyMap[$pKey])) {
            $monthlyMap[$pKey] = ['period' => $pKey, 'count' => 0, 'dpp' => 0.0, 'ppn' => 0.0, 'cost' => 0.0, 'profit' => 0.0, 'cash_in' => 0.0, 'receivable' => 0.0];
        }
        $monthlyMap[$pKey]['count']++;
        $monthlyMap[$pKey]['dpp'] += $dpp;
        $monthlyMap[$pKey]['ppn'] += $tax;
        $monthlyMap[$pKey]['cost'] += $cost;
        $monthlyMap[$pKey]['profit'] += ($dpp - $cost);
        $monthlyMap[$pKey]['cash_in'] += $paid;
        $monthlyMap[$pKey]['receivable'] += $rem;

        $seg = (string)($inv['segment'] ?: 'Lainnya');
        if (!isset($segMap[$seg])) {
            $segMap[$seg] = ['segment' => $seg, 'count' => 0, 'total_billed' => 0.0, 'cash_in' => 0.0, 'receivable' => 0.0];
        }
        $segMap[$seg]['count']++;
        $segMap[$seg]['total_billed'] += $total;
        $segMap[$seg]['cash_in'] += $paid;
        $segMap[$seg]['receivable'] += $rem;
    }

    $summary['gross_profit'] = $summary['total_dpp'] - $summary['total_cost'];
    $summary['margin_pct'] = $summary['total_dpp'] > 0 ? ($summary['gross_profit'] / $summary['total_dpp']) * 100.0 : 0.0;
    $summary['collection_pct'] = $summary['total_billed'] > 0 ? ($summary['total_paid'] / $summary['total_billed']) * 100.0 : 0.0;

    krsort($monthlyMap);
    $monthlyRows = array_values($monthlyMap);
    $segmentRows = array_values($segMap);
    $periodLabel = ($periodFilter === '' || $periodFilter === 'all') ? 'Semua Periode' : $periodFilter;

    $settings = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];
    $built = buildFinancialReportHtml($settings, $periodLabel, $summary, $monthlyRows, $segmentRows, $filtered);

    jsonResponse([
        'ok' => true,
        'letter_number' => 'FIN-RPT/' . date('Y-m-d'),
        'subject' => $built['subject'],
        'recipient_company' => (string)($settings['company_name'] ?? 'VIRUZS'),
        'html' => $built['html'],
    ]);
}

function handleProvisionPortalAccount(PDO $pdo, array $user, array $in): void
{
    $customerId = (int)($in['customer_id'] ?? 0);
    $customer = assertCustomerAccess($pdo, $user, $customerId);

    $username = strtolower(trim((string)($in['username'] ?? '')));
    $fullName = trim((string)($in['full_name'] ?? '')) ?: ('Portal ' . $customer['company_name']);
    $password = (string)($in['password'] ?? '');
    $isActive = array_key_exists('is_active', $in) ? (!empty($in['is_active']) ? 1 : 0) : 1;

    if (!preg_match('/^[a-z0-9._-]{3,32}$/', $username)) {
        jsonResponse(['error' => 'Username portal hanya boleh berisi huruf kecil, angka, titik, underscore, atau strip (3–32 karakter).'], 422);
    }

    $stEx = $pdo->prepare("SELECT * FROM users WHERE customer_id = ? AND role = 'pelanggan' ORDER BY id ASC LIMIT 1");
    $stEx->execute([$customerId]);
    $existing = $stEx->fetch();
    $now = date('Y-m-d H:i:s');

    try {
        if ($existing) {
            $uid = (int)$existing['id'];
            if (trim($password) !== '') {
                if (strlen(trim($password)) < 4) {
                    jsonResponse(['error' => 'Password baru minimal 4 karakter.'], 422);
                }
                $pdo->prepare("
                    UPDATE users SET username = ?, full_name = ?, password_hash = ?, is_active = ?, updated_at = ?
                    WHERE id = ? AND role = 'pelanggan' AND customer_id = ?
                ")->execute([$username, $fullName, password_hash($password, PASSWORD_DEFAULT), $isActive, $now, $uid, $customerId]);
            } else {
                $pdo->prepare("
                    UPDATE users SET username = ?, full_name = ?, is_active = ?, updated_at = ?
                    WHERE id = ? AND role = 'pelanggan' AND customer_id = ?
                ")->execute([$username, $fullName, $isActive, $now, $uid, $customerId]);
            }
            recordAuditLog($pdo, $user, 'provision_portal_account', 'user', $uid, "Update akun portal {$username} untuk {$customer['company_name']} (aktif={$isActive})");
            jsonResponse([
                'ok' => true,
                'user_id' => $uid,
                'username' => $username,
                'full_name' => $fullName,
                'is_active' => $isActive,
                'message' => 'Akun Portal Pelanggan berhasil diperbarui.',
            ]);
        }

        if (strlen(trim($password)) < 4) {
            jsonResponse(['error' => 'Password awal wajib diisi (minimal 4 karakter).'], 422);
        }
        $pdo->prepare("
            INSERT INTO users (username, password_hash, full_name, role, customer_id, is_active, created_at, updated_at)
            VALUES (?, ?, ?, 'pelanggan', ?, ?, ?, ?)
        ")->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $customerId, $isActive, $now, $now]);
        $newUid = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$customerId, 'portal', "Aktivasi Akun Portal ({$username})", "Akun Portal Pelanggan resmi dibuat untuk {$customer['company_name']}.", 'Aktif', $user['full_name']]);
        recordAuditLog($pdo, $user, 'provision_portal_account', 'user', $newUid, "Buat akun portal {$username} untuk {$customer['company_name']}");

        jsonResponse([
            'ok' => true,
            'user_id' => $newUid,
            'username' => $username,
            'full_name' => $fullName,
            'is_active' => $isActive,
            'message' => 'Akun Portal Pelanggan berhasil dibuat & aktif.',
        ]);
    } catch (PDOException $e) {
        if (isDuplicateKeyException($e)) {
            jsonResponse(['error' => "Username '{$username}' sudah digunakan akun lain. Gunakan username yang berbeda."], 422);
        }
        throw $e;
    }
}

function handlePortalSubmitPaymentConfirmation(PDO $pdo, array $user, array $in): void
{
    $cid = (int)($user['customer_id'] ?? 0);
    if ($cid <= 0) {
        jsonResponse(['error' => 'Akun Anda belum tertaut ke perusahaan pelanggan.'], 403);
    }
    $invoiceId = (int)($in['invoice_id'] ?? 0);
    $amount = round(max(0.0, (float)($in['amount'] ?? 0)), 2);
    $transferDate = trim((string)($in['transfer_date'] ?? date('Y-m-d')));
    $bankFrom = trim((string)($in['bank_from'] ?? ''));
    $method = trim((string)($in['method'] ?? 'Transfer Bank'));
    $refNo = trim((string)($in['reference_no'] ?? ''));
    $notes = trim((string)($in['notes'] ?? ''));
    $proofData = trim((string)($in['proof_data'] ?? ''));

    if ($invoiceId <= 0 || $amount <= 0 || $bankFrom === '') {
        jsonResponse(['error' => 'Invoice, Bank Pengirim, dan Nominal Pembayaran (> 0) wajib diisi.'], 422);
    }
    if ($proofData !== '') {
        if (!preg_match('#^data:(image/(png|jpeg|jpg|webp)|application/pdf);base64,#i', $proofData)) {
            jsonResponse(['error' => 'Format bukti transfer harus gambar (PNG/JPG/WEBP) atau PDF.'], 422);
        }
        if (strlen($proofData) > 2 * 1024 * 1024) {
            jsonResponse(['error' => 'Ukuran file bukti transfer maksimal 1.5 MB.'], 422);
        }
    }

    $stInv = $pdo->prepare("SELECT * FROM billing_invoices WHERE id = ?");
    $stInv->execute([$invoiceId]);
    $inv = $stInv->fetch();
    if (!$inv || (int)$inv['customer_id'] !== $cid) {
        jsonResponse(['error' => 'Invoice tidak ditemukan untuk akun perusahaan Anda.'], 403);
    }
    if (in_array((string)$inv['status'], ['paid', 'void'], true)) {
        jsonResponse(['error' => 'Invoice ini sudah lunas atau dibatalkan sehingga tidak memerlukan konfirmasi pembayaran.'], 422);
    }

    $stDup = $pdo->prepare("SELECT COUNT(*) FROM portal_payment_confirmations WHERE invoice_id = ? AND status = 'pending'");
    $stDup->execute([$invoiceId]);
    if ((int)$stDup->fetchColumn() > 0) {
        jsonResponse(['error' => 'Sudah ada konfirmasi pembayaran untuk invoice ini yang sedang menunggu verifikasi Finance.'], 422);
    }

    $ym = date('Ym');
    $seq = (int)$pdo->query("SELECT COUNT(*) FROM portal_payment_confirmations")->fetchColumn() + 1;
    do {
        $confNo = sprintf('CNF-%s-%03d', $ym, $seq);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM portal_payment_confirmations WHERE confirmation_no = ?");
        $chk->execute([$confNo]);
        if ((int)$chk->fetchColumn() === 0) break;
        $seq++;
    } while (true);

    $now = date('Y-m-d H:i:s');
    $pdo->prepare("
        INSERT INTO portal_payment_confirmations (
            invoice_id, customer_id, confirmation_no, transfer_date, amount,
            bank_from, method, reference_no, proof_data, notes, status, submitted_by, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)
    ")->execute([$invoiceId, $cid, $confNo, $transferDate, $amount, $bankFrom, $method, $refNo, $proofData, $notes, $user['full_name'], $now]);
    $newId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?, 'payment', ?, ?, 'Menunggu Verifikasi', ?)")
        ->execute([$cid, "Konfirmasi Bayar {$inv['invoice_number']} ({$confNo})", "Pelanggan mengirim konfirmasi {$method} dari {$bankFrom} sebesar " . formatRupiah($amount), $user['full_name']]);
    recordAuditLog($pdo, $user, 'portal_payment_confirm', 'portal_payment_confirmation', $newId, "Pelanggan kirim konfirmasi {$confNo} u/ {$inv['invoice_number']} Rp " . number_format($amount, 0, ',', '.'));

    jsonResponse(['ok' => true, 'id' => $newId, 'confirmation_no' => $confNo]);
}

function handleReviewPaymentConfirmation(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    $decision = trim((string)($in['decision'] ?? ''));
    $reviewNotes = trim((string)($in['review_notes'] ?? ''));
    if ($id <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
        jsonResponse(['error' => 'Keputusan verifikasi tidak valid.'], 422);
    }

    $st = $pdo->prepare("
        SELECT pc.*, bi.invoice_number, bi.status AS invoice_status, c.company_name
        FROM portal_payment_confirmations pc
        JOIN billing_invoices bi ON bi.id = pc.invoice_id
        JOIN customers c ON c.id = pc.customer_id
        WHERE pc.id = ?
    ");
    $st->execute([$id]);
    $conf = $st->fetch();
    if (!$conf) jsonResponse(['error' => 'Data konfirmasi tidak ditemukan.'], 404);
    if (($conf['status'] ?? '') !== 'pending') {
        jsonResponse(['error' => 'Konfirmasi pembayaran ini sudah diproses sebelumnya.'], 422);
    }

    $now = date('Y-m-d H:i:s');
    if ($decision === 'reject') {
        if ($reviewNotes === '') {
            jsonResponse(['error' => 'Alasan penolakan wajib diisi agar pelanggan mengetahui tindak lanjutnya.'], 422);
        }
        $pdo->prepare("
            UPDATE portal_payment_confirmations SET
                status = 'rejected', review_notes = ?, reviewed_by = ?, reviewed_at = ?
            WHERE id = ?
        ")->execute([$reviewNotes, $user['full_name'], $now, $id]);

        $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?, 'payment', ?, ?, 'Ditolak Finance', ?)")
            ->execute([(int)$conf['customer_id'], "Konfirmasi {$conf['confirmation_no']} Ditolak", "Alasan: {$reviewNotes}", $user['full_name']]);
        recordAuditLog($pdo, $user, 'reject_payment_confirm', 'portal_payment_confirmation', $id, "Tolak konfirmasi {$conf['confirmation_no']}: {$reviewNotes}");
        jsonResponse(['ok' => true, 'status' => 'rejected']);
    }

    if (($conf['invoice_status'] ?? '') === 'void') {
        jsonResponse(['error' => 'Invoice berstatus VOID tidak dapat disetujui.'], 422);
    }

    $ym = date('Ym', strtotime((string)$conf['transfer_date'] ?: date('Y-m-d')) ?: time());
    $seq = (int)$pdo->query("SELECT COUNT(*) FROM billing_payments")->fetchColumn() + 1;
    do {
        $payNo = sprintf('PAY-%s-%03d', $ym, $seq);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM billing_payments WHERE payment_number = ?");
        $chk->execute([$payNo]);
        if ((int)$chk->fetchColumn() === 0) break;
        $seq++;
    } while (true);

    $noteFinal = trim(($conf['bank_from'] ? "Dari {$conf['bank_from']}. " : '') . ($reviewNotes ?: $conf['notes']));
    $pdo->prepare("
        INSERT INTO billing_payments (invoice_id, customer_id, payment_number, payment_date, amount, method, reference_no, notes, recorded_by, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        (int)$conf['invoice_id'],
        (int)$conf['customer_id'],
        $payNo,
        (string)$conf['transfer_date'],
        (float)$conf['amount'],
        (string)$conf['method'],
        (string)$conf['reference_no'],
        $noteFinal,
        $user['full_name'],
        $now,
    ]);

    recalculateInvoicePaymentState($pdo, (int)$conf['invoice_id']);

    $pdo->prepare("
        UPDATE portal_payment_confirmations SET
            status = 'approved', review_notes = ?, reviewed_by = ?, reviewed_at = ?
        WHERE id = ?
    ")->execute([$reviewNotes ?: "Terverifikasi & tercatat ({$payNo})", $user['full_name'], $now, $id]);

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?, 'payment', ?, ?, 'Lunas / Terverifikasi', ?)")
        ->execute([(int)$conf['customer_id'], "Pembayaran Disetujui ({$payNo})", "Konfirmasi {$conf['confirmation_no']} untuk {$conf['invoice_number']} sebesar " . formatRupiah((float)$conf['amount']) . " telah diverifikasi.", $user['full_name']]);
    recordAuditLog($pdo, $user, 'approve_payment_confirm', 'portal_payment_confirmation', $id, "Setujui konfirmasi {$conf['confirmation_no']} -> {$payNo}");

    jsonResponse(['ok' => true, 'status' => 'approved', 'payment_number' => $payNo]);
}

function handlePortalCreateTicket(PDO $pdo, array $user, array $in): void
{
    $cid = (int)($user['customer_id'] ?? 0);
    if ($cid <= 0) {
        jsonResponse(['error' => 'Akun Anda belum tertaut ke perusahaan pelanggan.'], 403);
    }
    $category = trim((string)($in['category'] ?? 'Gangguan Jaringan / NOC'));
    $priority = trim((string)($in['priority'] ?? 'normal'));
    $subject = trim((string)($in['subject'] ?? ''));
    $description = trim((string)($in['description'] ?? ''));

    if ($subject === '' || $description === '') {
        jsonResponse(['error' => 'Subjek dan deskripsi laporan/permintaan wajib diisi.'], 422);
    }
    if (!in_array($priority, ['normal', 'tinggi', 'kritis'], true)) {
        $priority = 'normal';
    }
    $assignedTeam = match ($category) {
        'Tagihan & Faktur' => 'Finance',
        'Upgrade Bandwidth', 'Administrasi & Kontrak' => 'Sales',
        default => 'NOC',
    };

    $ym = date('Ym');
    $seq = (int)$pdo->query("SELECT COUNT(*) FROM customer_tickets")->fetchColumn() + 1;
    do {
        $tktNo = sprintf('TKT-%s-%03d', $ym, $seq);
        $chk = $pdo->prepare("SELECT COUNT(*) FROM customer_tickets WHERE ticket_number = ?");
        $chk->execute([$tktNo]);
        if ((int)$chk->fetchColumn() === 0) break;
        $seq++;
    } while (true);

    $now = date('Y-m-d H:i:s');
    $pdo->prepare("
        INSERT INTO customer_tickets (
            customer_id, ticket_number, category, priority, subject, description,
            status, assigned_team, created_by, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, 'open', ?, ?, ?, ?)
    ")->execute([$cid, $tktNo, $category, $priority, $subject, $description, $assignedTeam, $user['full_name'], $now, $now]);
    $newId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?, 'ticket', ?, ?, 'Tiket Terbuka', ?)")
        ->execute([$cid, "Tiket {$tktNo} ({$category})", $subject, $user['full_name']]);
    recordAuditLog($pdo, $user, 'portal_create_ticket', 'customer_ticket', $newId, "Pelanggan buat tiket {$tktNo} [{$category}]: {$subject}");

    jsonResponse(['ok' => true, 'id' => $newId, 'ticket_number' => $tktNo]);
}

function handleReplyCustomerTicket(PDO $pdo, array $user, array $in): void
{
    $id = (int)($in['id'] ?? 0);
    $status = trim((string)($in['status'] ?? 'in_progress'));
    $reply = trim((string)($in['staff_reply'] ?? ''));
    if ($id <= 0 || !in_array($status, ['open', 'in_progress', 'resolved', 'closed'], true)) {
        jsonResponse(['error' => 'Parameter status tiket tidak valid.'], 422);
    }

    $st = $pdo->prepare("SELECT * FROM customer_tickets WHERE id = ?");
    $st->execute([$id]);
    $tkt = $st->fetch();
    if (!$tkt) jsonResponse(['error' => 'Tiket tidak ditemukan.'], 404);
    assertCustomerAccess($pdo, $user, (int)$tkt['customer_id']);

    $now = date('Y-m-d H:i:s');
    $resolvedAt = in_array($status, ['resolved', 'closed'], true) ? ($tkt['resolved_at'] ?: $now) : '';
    $pdo->prepare("
        UPDATE customer_tickets SET
            status = ?, staff_reply = ?, replied_by = ?, resolved_at = ?, updated_at = ?
        WHERE id = ?
    ")->execute([$status, $reply !== '' ? $reply : $tkt['staff_reply'], $user['full_name'], $resolvedAt, $now, $id]);

    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?, 'ticket', ?, ?, ?, ?)")
        ->execute([(int)$tkt['customer_id'], "Update Tiket {$tkt['ticket_number']}", $reply ?: "Status diperbarui ke {$status}", strtoupper($status), $user['full_name']]);
    recordAuditLog($pdo, $user, 'reply_customer_ticket', 'customer_ticket', $id, "Balas/Update tiket {$tkt['ticket_number']} -> {$status}");

    jsonResponse(['ok' => true]);
}

function handlePortalSubmitPo(PDO $pdo, array $user, array $in): void
{
    $cid = (int)($user['customer_id'] ?? 0);
    if ($cid <= 0) {
        jsonResponse(['error' => 'Akun Anda belum tertaut ke perusahaan pelanggan.'], 403);
    }
    $poNo = trim((string)($in['po_number'] ?? ''));
    $notes = trim((string)($in['notes'] ?? ''));
    if ($poNo === '') {
        jsonResponse(['error' => 'Nomor PO / Surat Persetujuan wajib diisi.'], 422);
    }
    $st = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $st->execute([$cid]);
    $cust = $st->fetch();
    if (!$cust) jsonResponse(['error' => 'Data perusahaan tidak ditemukan.'], 404);
    if (($cust['stage'] ?? '') === 'batal') {
        jsonResponse(['error' => 'Layanan berstatus dibatalkan; hubungi Account Manager kami.'], 422);
    }

    $now = date('Y-m-d H:i:s');
    $today = date('Y-m-d');
    $curStage = (string)($cust['stage'] ?? 'prospek');
    $newStage = in_array($curStage, ['prospek', 'kualifikasi', 'survei', 'penawaran'], true) ? 'closing' : $curStage;
    $closingDate = $cust['closing_date'] ?: $today;

    $pdo->prepare("UPDATE customers SET po_number = ?, stage = ?, closing_date = ?, updated_at = ? WHERE id = ?")
        ->execute([$poNo, $newStage, $closingDate, $now, $cid]);

    $desc = "Pelanggan menginput PO/Persetujuan resmi: {$poNo}" . ($notes !== '' ? " — {$notes}" : '');
    $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?, 'Closing', ?, ?, 'PO Diterima', ?)")
        ->execute([$cid, "Konfirmasi PO Klien ({$poNo})", $desc, $user['full_name']]);
    recordAuditLog($pdo, $user, 'portal_submit_po', 'customer', $cid, "Pelanggan input PO {$poNo} ({$cust['company_name']})");

    jsonResponse(['ok' => true, 'po_number' => $poNo, 'stage' => $newStage]);
}

function handleChangeOwnPassword(PDO $pdo, array $user, array $in): void
{
    $oldPw = (string)($in['old_password'] ?? '');
    $newPw = (string)($in['new_password'] ?? '');
    if ($oldPw === '' || strlen(trim($newPw)) < 6) {
        jsonResponse(['error' => 'Password lama wajib diisi dan password baru minimal 6 karakter.'], 422);
    }

    $st = $pdo->prepare("SELECT id, password_hash FROM users WHERE id = ?");
    $st->execute([(int)$user['id']]);
    $row = $st->fetch();
    if (!$row || !password_verify($oldPw, (string)$row['password_hash'])) {
        jsonResponse(['error' => 'Password lama tidak cocok.'], 422);
    }

    $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?")
        ->execute([password_hash($newPw, PASSWORD_DEFAULT), date('Y-m-d H:i:s'), (int)$user['id']]);
    recordAuditLog($pdo, $user, 'change_own_password', 'user', (int)$user['id'], 'Mengubah kata sandi akun sendiri');
    jsonResponse(['ok' => true, 'message' => 'Password berhasil diperbarui!']);
}

function handleIssueServiceChangeLetter(PDO $pdo, array $user, array $in): void
{
    $customerId = (int)($in['customer_id'] ?? 0);
    $customer = assertCustomerAccess($pdo, $user, $customerId);
    if (!canIssueLetterType($user['role'], 'service_change')) {
        jsonResponse(['error' => 'Role Anda tidak berhak menerbitkan surat perubahan paket.'], 403);
    }

    $applyToCustomer = !empty($in['apply_to_customer']);
    if ($applyToCustomer && !in_array($user['role'], ['admin', 'sales', 'noc'], true)) {
        jsonResponse(['error' => 'Hanya Admin, Sales, atau NOC yang dapat mengubah profil paket pelanggan secara langsung.'], 403);
    }

    $oldPkg = null;
    if (!empty($customer['package_id'])) {
        $stOp = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stOp->execute([(int)$customer['package_id']]);
        $oldPkg = $stOp->fetch() ?: null;
    }

    $newPkgId = !empty($in['new_package_id']) ? (int)$in['new_package_id'] : null;
    $newPkg = null;
    if ($newPkgId) {
        $stNp = $pdo->prepare("SELECT * FROM service_packages WHERE id = ?");
        $stNp->execute([$newPkgId]);
        $newPkg = $stNp->fetch() ?: null;
        if (!$newPkg) {
            jsonResponse(['error' => 'Paket layanan baru tidak ditemukan.'], 422);
        }
    }

    $overrides = extractLetterOverrides($in);
    if ($newPkg) {
        $overrides['new_package'] = $newPkg;
    }
    $letterDate = trim((string)($in['letter_date'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $letterDate)) {
        $letterDate = date('Y-m-d');
    }
    $validUntil = trim((string)($in['valid_until'] ?? date('Y-m-d', strtotime($letterDate . ' +14 days'))));

    $sc = buildServiceChangeBreakdown($customer, $oldPkg, $newPkg, $overrides, $letterDate);
    if ($sc['new_bandwidth_mbps'] <= 0) {
        jsonResponse(['error' => 'Bandwidth paket baru wajib lebih dari 0 Mbps.'], 422);
    }

    $company = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];
    $signer = resolveLetterCreatorSigner($user, $company, $customer);
    $overrides['creator_name'] = $signer['name'];
    $overrides['creator_title'] = $signer['title'];
    $createdByName = trim((string)($user['full_name'] ?? '')) ?: $signer['name'];
    $letterNumber = generateLetterNumber($pdo, 'service_change', $company['brand_code'] ?? 'VGC', $letterDate);

    $built = buildProfessionalLetter('service_change', $company, $customer, $oldPkg, null, $letterNumber, $letterDate, $validUntil, $overrides['custom_notes'], $overrides);
    $metaPayload = $overrides;
    unset($metaPayload['new_package']);
    $metaJson = json_encode(['service_change' => $sc, 'overrides' => $metaPayload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $now = date('Y-m-d H:i:s');

    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            INSERT INTO letters (
                customer_id, letter_type, letter_number, subject, recipient_name, recipient_title,
                recipient_company, letter_date, valid_until, status, content_html, metadata_json,
                created_by, created_at, updated_at
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ")->execute([
            $customerId, 'service_change', $letterNumber, $built['subject'],
            $customer['pic_name'], $customer['pic_title'] ?? '', $customer['company_name'],
            $letterDate, $validUntil, 'final', $built['html'], $metaJson,
            $createdByName, $now, $now,
        ]);
        $letterId = (int)$pdo->lastInsertId();

        $modeLabel = $sc['mode'] === 'upgrade' ? 'Upgrade' : ($sc['mode'] === 'downgrade' ? 'Downgrade' : 'Perubahan');
        $desc = "{$modeLabel}: {$sc['old_package_name']} ({$sc['old_bandwidth_mbps']} Mbps) -> {$sc['new_package_name']} ({$sc['new_bandwidth_mbps']} Mbps), efektif " . formatTanggalIndo($sc['effective_date']);
        $pdo->prepare("INSERT INTO activities (customer_id, activity_type, title, description, outcome, created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$customerId, 'Penawaran', "Terbit Surat {$modeLabel} ({$letterNumber})", $desc, $applyToCustomer ? 'Profil Paket Diperbarui' : 'Menunggu Persetujuan Klien', $createdByName]);

        if ($applyToCustomer) {
            $pdo->prepare("
                UPDATE customers SET
                    package_id = ?, bandwidth_need_mbps = ?, estimated_mrc = ?,
                    discount_percent = ?, contract_months = ?, updated_at = ?
                WHERE id = ?
            ")->execute([
                $newPkgId ?: $customer['package_id'],
                $sc['new_bandwidth_mbps'],
                $sc['new_mrc_base'],
                $sc['new_discount_percent'],
                $sc['new_contract_months'],
                $now,
                $customerId,
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    recordAuditLog($pdo, $user, 'issue_service_change', 'letter', $letterId, "Surat {$modeLabel} {$letterNumber} u/ {$customer['company_name']} ({$sc['old_bandwidth_mbps']}->{$sc['new_bandwidth_mbps']} Mbps)");
    jsonResponse([
        'ok' => true,
        'letter_id' => $letterId,
        'letter_number' => $letterNumber,
        'subject' => $built['subject'],
        'applied' => $applyToCustomer,
        'breakdown' => $sc,
        'message' => "Surat {$modeLabel} Paket berhasil diterbitkan ({$letterNumber}).",
    ]);
}
