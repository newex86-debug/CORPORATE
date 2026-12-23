<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
$pdo = getDb();
$dbConfig = function_exists('loadDbConfig') ? loadDbConfig() : [];
$hideDemoLogin = (($dbConfig['app_env'] ?? 'local') === 'production') || !empty($dbConfig['hide_demo_login']);
$currentUser = getCurrentUser($pdo);
$isLoggedIn = (bool)$currentUser;
$settings = $pdo->query("SELECT * FROM company_settings WHERE id = 1")->fetch() ?: [];
$brandName = htmlspecialchars($settings['company_name'] ?? 'VIRUZS', ENT_QUOTES, 'UTF-8');
$brandCode = htmlspecialchars($settings['brand_code'] ?? 'VGC', ENT_QUOTES, 'UTF-8');
$sidebarLogoData = htmlspecialchars((string)($settings['sidebar_logo_data'] ?? ''), ENT_QUOTES, 'UTF-8');
$sidebarShowText = !isset($settings['sidebar_show_text']) || (int)$settings['sidebar_show_text'] === 1;
$sidebarLogoHeight = max(20, min(84, (int)($settings['sidebar_logo_height'] ?? ($sidebarShowText ? 38 : 44))));
$sidebarLogoAlignRaw = (string)($settings['sidebar_logo_align'] ?? 'left');
$sidebarLogoAlign = in_array($sidebarLogoAlignRaw, ['left', 'center', 'right'], true) ? $sidebarLogoAlignRaw : 'left';
$sidebarLogoOffsetX = max(-50, min(50, (int)($settings['sidebar_logo_offset_x'] ?? 0)));
$sidebarLogoOffsetY = max(-24, min(24, (int)($settings['sidebar_logo_offset_y'] ?? 0)));
$sidebarJustify = $sidebarLogoAlign === 'center' ? 'center' : ($sidebarLogoAlign === 'right' ? 'flex-end' : 'flex-start');
$cssVer = @filemtime(__DIR__ . '/assets/css/app.css') ?: time();
$jsVer = @filemtime(__DIR__ . '/assets/js/app.js') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $brandName ?> — CRM Pencarian Pelanggan, Aktivasi &amp; Surat Menyurat B2B</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=<?= $cssVer ?>">
</head>
<body>
<!-- Login Gate (Visible only when unauthenticated) -->
<div class="login-screen no-print" id="loginScreen" style="display:<?= $isLoggedIn ? 'none' : 'flex' ?>;">
  <div class="login-shell">
    <aside class="login-showcase">
      <div class="login-showcase-top">
        <div class="login-brand-wrap">
          <?php if ($sidebarLogoData !== ''): ?>
            <img src="<?= $sidebarLogoData ?>" alt="<?= $brandName ?>" class="brand-logo-img login-brand-img" style="height:<?= min(54, $sidebarLogoHeight) ?>px;">
          <?php else: ?>
            <div class="brand-badge"><?= $brandCode ?></div>
            <div>
              <div class="brand-title"><?= $brandName ?></div>
              <div class="brand-sub">Enterprise Connectivity</div>
            </div>
          <?php endif; ?>
        </div>
        <span class="login-badge-pill">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          Akses Terenkripsi
        </span>
      </div>

      <div class="login-showcase-mid">
        <div class="login-eyebrow"><?= htmlspecialchars((string)($settings['legal_name'] ?? 'PT VIRUZS GLOBAL CONNECTION'), ENT_QUOTES, 'UTF-8') ?></div>
        <h1 class="login-hero-title">Portal Layanan &amp; Operasional Konektivitas Fiber Optik</h1>
        <p class="login-hero-sub">Satu pintu resmi bagi pelanggan korporat dan tim internal untuk memantau layanan, dokumen kerja sama, serta administrasi penagihan.</p>

        <div class="login-feature-list">
          <div class="login-feature-item">
            <span class="login-feature-ico" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
            </span>
            <div>
              <strong>Aktivasi &amp; Kesiapan Jaringan</strong>
              <span>Pemantauan progres survei lokasi, instalasi fiber optik, hingga status aktivasi layanan.</span>
            </div>
          </div>
          <div class="login-feature-item">
            <span class="login-feature-ico" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="14" y2="17"/></svg>
            </span>
            <div>
              <strong>Dokumen &amp; Kontrak Resmi</strong>
              <span>Akses terpusat untuk surat pengantar, daftar harga, penawaran, PKS, dan BAST terverifikasi.</span>
            </div>
          </div>
          <div class="login-feature-item">
            <span class="login-feature-ico" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
            </span>
            <div>
              <strong>Administrasi Tagihan &amp; Dukungan 24/7</strong>
              <span>Pengelolaan invoice resmi, riwayat pembayaran, serta dukungan teknis NOC sepanjang waktu.</span>
            </div>
          </div>
        </div>
      </div>

      <div class="login-showcase-foot">
        <span>Enterprise Fiber &amp; Dedicated Internet</span>
        <span>NOC 24/7 &bull; SSL Secured</span>
      </div>
    </aside>

    <form id="loginForm" class="login-form-panel" onsubmit="submitLoginForm(event)">
      <div class="login-form-head">
        <span class="login-portal-tag">Portal Karyawan &amp; Pelanggan</span>
        <h2>Masuk ke Akun Anda</h2>
      </div>

      <div id="loginError" class="login-error" style="display:none;"></div>

      <div class="login-field">
        <label for="login_username">Username</label>
        <div class="login-input-wrap">
          <span class="login-input-ico" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
          <input type="text" id="login_username" class="form-control login-input" autocomplete="username" required placeholder="Masukkan username akun Anda">
        </div>
      </div>

      <div class="login-field">
        <label for="login_password">Password</label>
        <div class="login-input-wrap">
          <span class="login-input-ico" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input type="password" id="login_password" class="form-control login-input login-input-pw" autocomplete="current-password" required placeholder="Masukkan kata sandi Anda">
          <button type="button" class="login-pw-toggle" id="btnToggleLoginPw" onclick="toggleLoginPasswordVisibility()" title="Tampilkan / Sembunyikan Password" aria-label="Tampilkan atau sembunyikan password">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary login-submit-btn" id="btnLoginSubmit">
        <span>Masuk ke Portal</span>
        <span aria-hidden="true">→</span>
      </button>

      <div class="login-help-note">
        Butuh bantuan akses atau aktivasi akun portal? Hubungi <strong>Account Manager</strong> atau <strong>NOC Helpdesk</strong> kami.
      </div>

      <?php if (!$hideDemoLogin): ?>
      <div class="login-demo-box">
        <div class="login-demo-title">Akun Demo Cepat per Peran (klik untuk isi):</div>
        <div class="login-demo-grid">
          <button type="button" class="login-demo-chip" onclick="fillDemoLogin('admin','admin123')">👑 Admin <span>admin / admin123</span></button>
          <button type="button" class="login-demo-chip" onclick="fillDemoLogin('sales1','sales123')">💼 Sales 1 <span>sales1 / sales123</span></button>
          <button type="button" class="login-demo-chip" onclick="fillDemoLogin('sales2','sales123')">💼 Sales 2 <span>sales2 / sales123</span></button>
          <button type="button" class="login-demo-chip" onclick="fillDemoLogin('noc','noc123')">🛠️ Tim NOC <span>noc / noc123</span></button>
          <button type="button" class="login-demo-chip" onclick="fillDemoLogin('finance','finance123')">💰 Finance <span>finance / finance123</span></button>
          <button type="button" class="login-demo-chip" onclick="fillDemoLogin('pelanggan','klien123')">🏢 Pelanggan <span>pelanggan / klien123</span></button>
        </div>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="app-shell no-print" id="appShell" style="display:<?= $isLoggedIn ? 'flex' : 'none' ?>;">
  <!-- Sidebar -->
  <aside class="sidebar no-print">
    <div class="sidebar-brand <?= $sidebarShowText ? '' : 'logo-only' ?>" onclick="openBrandLogoModal()" title="Klik untuk ubah logo, ukuran, atau posisi">
      <div class="sidebar-brand-main" id="sidebarBrandMain" style="justify-content:<?= $sidebarJustify ?>;">
        <img id="sidebarLogoImg" class="brand-logo-img" src="<?= $sidebarLogoData ?>" alt="Logo" style="display:<?= $sidebarLogoData !== '' ? 'block' : 'none' ?>;height:<?= $sidebarLogoHeight ?>px;transform:translate(<?= $sidebarLogoOffsetX ?>px, <?= $sidebarLogoOffsetY ?>px);">
        <div class="brand-badge" id="sidebarBrandCode" style="display:<?= $sidebarLogoData !== '' ? 'none' : 'flex' ?>;"><?= $brandCode ?></div>
        <div id="sidebarBrandTextWrap" style="display:<?= $sidebarShowText ? 'block' : 'none' ?>;">
          <div class="brand-title" id="sidebarBrandName"><?= $brandName ?></div>
          <div class="brand-sub">B2B ISP Sales &amp; Activation</div>
        </div>
      </div>
      <span class="brand-edit-hint" aria-hidden="true">✎</span>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section" id="navMainSectionLabel">Menu Utama</div>
      <button class="nav-item active" data-view="dashboard" id="navDashboardBtn">
        <span class="nav-item-left">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
          Dashboard
        </span>
      </button>
      <div id="portalNavGroup" style="display:none;">
        <button type="button" class="nav-item active" data-portal-tab="overview" onclick="selectPortalTab('overview')">
          <span class="nav-item-left">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            Ringkasan Layanan
          </span>
        </button>
        <button type="button" class="nav-item" data-portal-tab="tech" onclick="selectPortalTab('tech')">
          <span class="nav-item-left">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
            Teknis &amp; Jaringan
          </span>
        </button>
        <button type="button" class="nav-item" data-portal-tab="billing" onclick="selectPortalTab('billing')">
          <span class="nav-item-left">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
            Tagihan &amp; Bayar
          </span>
          <span class="nav-pill" id="navPortalUnpaidCount">0</span>
        </button>
        <button type="button" class="nav-item" data-portal-tab="docs" onclick="selectPortalTab('docs')">
          <span class="nav-item-left">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Dokumen &amp; PO
          </span>
          <span class="nav-pill" id="navPortalDocsCount">0</span>
        </button>
        <button type="button" class="nav-item" data-portal-tab="tickets" onclick="selectPortalTab('tickets')">
          <span class="nav-item-left">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            Tiket &amp; Bantuan
          </span>
          <span class="nav-pill" id="navPortalTicketsCount">0</span>
        </button>
        <button type="button" class="nav-item" data-portal-tab="security" onclick="selectPortalTab('security')">
          <span class="nav-item-left">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Keamanan Akun
          </span>
        </button>
      </div>
      <div class="nav-group">
        <button class="nav-item" data-view="finder" id="navFinderBtn">
          <span class="nav-item-left">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            Pencarian Pelanggan
          </span>
          <span class="nav-item-right">
            <span class="nav-pill" id="navDirectoryCount">0</span>
            <span class="nav-caret" id="finderSubCaret" title="Buka/Tutup Sub Menu" onclick="toggleFinderSubmenu(event)">▾</span>
          </span>
        </button>
        <div class="nav-submenu open" id="finderSubmenu">
          <button type="button" class="nav-subitem" data-finder-sub="directory" onclick="selectFinderSubmenu('directory')">
            <span class="nav-sub-left"><span class="nav-dot" style="background:#94a3b8;"></span>Target Direktori</span>
            <span class="nav-subpill" id="subFinderDirCount">0</span>
          </button>
          <button type="button" class="nav-subitem" data-finder-sub="prospek" onclick="selectFinderSubmenu('prospek')">
            <span class="nav-sub-left"><span class="nav-dot" style="background:#38bdf8;"></span>1. Pengantar &amp; Prospek</span>
            <span class="nav-subpill" id="subFinderProspekCount">0</span>
          </button>
          <button type="button" class="nav-subitem" data-finder-sub="survei" onclick="selectFinderSubmenu('survei')">
            <span class="nav-sub-left"><span class="nav-dot" style="background:#fbbf24;"></span>2. Survei Lokasi</span>
            <span class="nav-subpill" id="subFinderSurveiCount">0</span>
          </button>
          <button type="button" class="nav-subitem" data-finder-sub="penawaran" onclick="selectFinderSubmenu('penawaran')">
            <span class="nav-sub-left"><span class="nav-dot" style="background:#a78bfa;"></span>3. Penawaran &amp; Closing</span>
            <span class="nav-subpill" id="subFinderPenawaranCount">0</span>
          </button>
          <button type="button" class="nav-subitem" data-finder-sub="aktif" onclick="selectFinderSubmenu('aktif')">
            <span class="nav-sub-left"><span class="nav-dot" style="background:#34d399;"></span>4. Aktivasi &amp; Aktif</span>
            <span class="nav-subpill" id="subFinderAktifCount">0</span>
          </button>
        </div>
      </div>
      <button class="nav-item" data-view="packages">
        <span class="nav-item-left">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
          Paket Internet
        </span>
        <span class="nav-pill" id="navPackageCount">0</span>
      </button>
      <button class="nav-item" data-view="pricelist" id="navPricelistBtn">
        <span class="nav-item-left">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
          List Harga
        </span>
        <span class="nav-pill" id="navPricelistCount">0</span>
      </button>
      <button class="nav-item" data-view="billing" id="navBillingBtn" style="display:none;">
        <span class="nav-item-left">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><line x1="6" y1="15" x2="10" y2="15"/><line x1="14" y1="15" x2="18" y2="15"/></svg>
          Invoice &amp; Keuangan
        </span>
        <span class="nav-pill" id="navBillingUnpaidCount">0</span>
      </button>
      <button class="nav-item" data-view="tickets" id="navTicketsBtn" style="display:none;">
        <span class="nav-item-left">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          Tiket Pelanggan
        </span>
        <span class="nav-pill" id="navTicketsOpenCount">0</span>
      </button>
      <button class="nav-item" data-view="users" id="navUsersBtn" style="display:none;">
        <span class="nav-item-left">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          Manajemen User
        </span>
        <span class="nav-pill" id="navUsersCount">0</span>
      </button>
    </nav>

    <div class="sidebar-user-card" id="sidebarUserCard">
      <div class="sidebar-user-row">
        <div class="sidebar-user-avatar" id="sidebarUserAvatar">AD</div>
        <div style="min-width:0;flex:1;">
          <div class="sidebar-user-name" id="sidebarUserName">Memuat...</div>
          <span class="sidebar-role-badge" id="sidebarUserRole">-</span>
        </div>
      </div>
      <button type="button" class="btn-sidebar-logout" onclick="logoutUser()" title="Keluar dari akun ini">🚪 Keluar / Ganti Akun</button>
    </div>

    <div class="sidebar-footer" id="sidebarFooterNote">
      <div>Segmen Target:</div>
      <div style="color:#fff;font-weight:600;margin-top:2px;">Sekolah • Hotel • Perusahaan • Mitra Reseller • POP</div>
    </div>
  </aside>

  <!-- Main Workspace -->
  <div class="main-area">
    <header class="topbar no-print">
      <div class="topbar-left">
        <button class="btn btn-outline btn-sm" id="btnToggleSidebar" title="Buka/Tutup Menu Samping" style="padding:5px 8px;">☰</button>
        <h1 class="page-heading" id="pageTitle">Dashboard</h1>
        <div class="search-box">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="text" id="globalSearch" placeholder="Cari nama, PIC, CID...">
        </div>
      </div>

      <div class="topbar-actions">
        <div class="pill-group" id="globalSegmentFilter">
          <button class="pill-btn active" data-seg="Semua">Semua</button>
          <button class="pill-btn" data-seg="Sekolah">Sekolah</button>
          <button class="pill-btn" data-seg="Hotel">Hotel</button>
          <button class="pill-btn" data-seg="Perusahaan Swasta">Perusahaan</button>
          <button class="pill-btn" data-seg="Mitra Reseller">Mitra Reseller</button>
          <button class="pill-btn" data-seg="POP">POP</button>
        </div>
        <button class="btn btn-outline" id="btnOpenCsvModal">Import CSV</button>
        <button class="btn btn-primary" id="btnNewCustomer">+ Prospek Baru</button>
      </div>
    </header>

    <main class="content-wrap" id="viewContainer">
      <!-- Dynamic view rendered by app.js -->
    </main>
  </div>
</div>

<!-- Modal: Add / Edit Customer -->
<div class="modal-backdrop no-print" id="customerFormModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <div>
        <h3 class="card-title" id="customerFormTitle">Tambah Prospek Pelanggan Baru</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="customerFormSubtitle">Lengkapi profil (Sekolah, Hotel, Perusahaan, Mitra Reseller, POP), titik koordinat GPS, dan estimasi paket layanan.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('customerFormModal')">✕</button>
    </div>
    <form id="customerForm">
      <div class="modal-body" id="cfModalBody">
        <input type="hidden" name="id" id="cf_id">
        <input type="hidden" name="scale_metric_label" id="cf_scale_label_input">

        <div class="form-section-title">1. Profil Instansi &amp; Kontak PIC</div>
        <div class="form-grid">
          <div class="form-group">
            <label>Nama Instansi / Mitra / POP *</label>
            <input class="form-control" name="company_name" id="cf_company_name" required placeholder="cth: SMA Negeri 1 / Hotel Permata / PT Mitra Net">
          </div>
          <div class="form-group">
            <label>Segmen Pelanggan *</label>
            <select class="form-control" name="segment" id="cf_segment" required>
              <option value="Sekolah">Sekolah / Lembaga Pendidikan</option>
              <option value="Hotel">Hotel / Hospitality</option>
              <option value="Perusahaan Swasta">Perusahaan Swasta / Korporat</option>
              <option value="Mitra Reseller">Mitra Reseller / RT-RW Net / ISP Lokal</option>
              <option value="POP">POP (Point of Presence / Backbone Node)</option>
            </select>
          </div>
          <div class="form-group">
            <label>Sub-Segmen / Kategori</label>
            <input class="form-control" name="sub_segment" id="cf_sub_segment" placeholder="cth: SMA Swasta / Hotel Bintang 4 / Manufaktur">
          </div>
          <div class="form-group">
            <label id="cf_scale_label">Jumlah Siswa &amp; Guru</label>
            <input class="form-control" type="number" min="1" name="scale_metric_value" id="cf_scale_val" value="100">
          </div>
          <div class="form-group">
            <label>Nama PIC (Penanggung Jawab) *</label>
            <input class="form-control" name="pic_name" id="cf_pic_name" required placeholder="cth: Bpk. Budi Santoso">
          </div>
          <div class="form-group">
            <label>Jabatan PIC</label>
            <input class="form-control" name="pic_title" id="cf_pic_title" placeholder="cth: Wakasek Sarpras / Kepala Lab">
          </div>
          <div class="form-group">
            <label>No. Telepon / WhatsApp *</label>
            <input class="form-control" name="pic_phone" id="cf_pic_phone" required placeholder="0812-xxxx-xxxx">
          </div>
          <div class="form-group">
            <label>Email PIC</label>
            <input class="form-control" type="email" name="pic_email" id="cf_pic_email" placeholder="pic@instansi.co.id">
          </div>
        </div>

        <div class="form-section-title">
          <span>2. Lokasi Instalasi &amp; Titik Koordinat GPS</span>
          <div style="display:flex;gap:5px;text-transform:none;letter-spacing:0;">
            <button type="button" class="btn btn-outline btn-sm" style="padding:2px 7px;font-size:11px;" onclick="fillCurrentGps('cf_lat','cf_lng',updateCustomerCoordReadout)">📍 GPS Saya</button>
          </div>
        </div>
        <div class="form-grid">
          <div class="form-group full">
            <label>Alamat Lengkap Lokasi Instalasi *</label>
            <input class="form-control" name="address" id="cf_address" required placeholder="Jl. Jenderal Sudirman No. 10">
          </div>
          <div class="form-group">
            <label>Latitude (atau tempel &quot;lat, lng&quot; Google Maps)</label>
            <input class="form-control" type="text" name="latitude" id="cf_lat" placeholder="-6.224100">
          </div>
          <div class="form-group">
            <label>Longitude</label>
            <input class="form-control" type="text" name="longitude" id="cf_lng" placeholder="106.832700">
          </div>
          <div class="form-group full" id="cf_coord_readout" style="display:none;"></div>
          <div class="form-group">
            <label>Kota / Kabupaten *</label>
            <input class="form-control" name="city" id="cf_city" required placeholder="Jakarta Selatan">
          </div>
          <div class="form-group">
            <label>Kecamatan / Kawasan</label>
            <input class="form-control" name="district" id="cf_district" placeholder="Setiabudi">
          </div>
          <div class="form-group full">
            <label>ISP Saat Ini</label>
            <input class="form-control" name="current_isp" id="cf_current_isp" placeholder="cth: ISP Lama / Belum ada">
          </div>
        </div>

        <div class="form-section-title">3. Paket Layanan &amp; Estimasi Nilai Penawaran</div>
        <div class="form-grid-3">
          <div class="form-group" style="grid-column:span 2;">
            <label>Paket Layanan Pilihan</label>
            <select class="form-control" name="package_id" id="cf_package_id"></select>
          </div>
          <div class="form-group">
            <label>Bandwidth (Mbps)</label>
            <input class="form-control" type="number" min="10" name="bandwidth_need_mbps" id="cf_bandwidth" value="100">
          </div>
          <div class="form-group">
            <label>Biaya Bulanan / MRC (Rp)</label>
            <input class="form-control" type="number" min="0" name="estimated_mrc" id="cf_mrc" value="3500000">
          </div>
          <div class="form-group">
            <label>Skema Biaya Instalasi (OTC)</label>
            <select class="form-control" name="install_otc_mode" id="cf_otc_mode" onchange="onCustomerOtcModeChange()">
              <option value="flat">Sekali Nominal (Tetap)</option>
              <option value="per_meter">Per Meter Tarik Kabel</option>
            </select>
          </div>
          <div class="form-group">
            <label id="cf_otc_label">Biaya Instalasi / OTC (Rp)</label>
            <input class="form-control" type="number" min="0" name="estimated_otc" id="cf_otc" value="2000000">
          </div>
        </div>

        <div id="cf_per_meter_box" class="otc-mode-panel" style="display:none;margin-bottom:10px;">
          <div class="form-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;">
            <div class="form-group" style="margin:0;">
              <label>Panjang Kabel (m)</label>
              <input class="form-control" type="number" min="0" name="install_cable_m" id="cf_cable_m" value="150" oninput="recalcCustomerPerMeterOtc()">
            </div>
            <div class="form-group" style="margin:0;">
              <label>Tarif / Meter (Rp)</label>
              <input class="form-control" type="number" min="0" name="install_rate_per_m" id="cf_rate_per_m" value="15000" oninput="recalcCustomerPerMeterOtc()">
            </div>
            <div class="form-group" style="margin:0;">
              <label>Gratis Awal (m)</label>
              <input class="form-control" type="number" min="0" name="install_free_m" id="cf_free_m" value="0" oninput="recalcCustomerPerMeterOtc()">
            </div>
            <div class="form-group" style="margin:0;">
              <label>Base Material (Rp)</label>
              <input class="form-control" type="number" min="0" name="install_base_otc" id="cf_base_otc" value="0" oninput="recalcCustomerPerMeterOtc()">
            </div>
          </div>
          <div id="cf_otc_formula_note" style="font-size:11.5px;color:#1e3a8a;margin-top:6px;"></div>
        </div>

        <div class="form-grid-3">
          <div class="form-group">
            <label>Diskon (%) &amp; Kontrak</label>
            <div style="display:flex;gap:6px;">
              <input class="form-control" type="number" min="0" max="50" name="discount_percent" id="cf_discount" value="0" title="Diskon %" style="width:74px;">
              <select class="form-control" name="contract_months" id="cf_contract_months">
                <option value="6">6 Bln</option>
                <option value="12">12 Bln</option>
                <option value="18">18 Bln</option>
                <option value="24">24 Bln</option>
                <option value="36">36 Bln</option>
              </select>
            </div>
          </div>
        </div>
        <div class="cf-summary-box" id="cf_price_summary"></div>

        <div class="form-section-title">4. Status Layanan, Follow-Up &amp; Catatan</div>
        <div class="form-grid-3">
          <div class="form-group">
            <label>Tahap Layanan</label>
            <select class="form-control" name="stage" id="cf_stage">
              <option value="prospek">1. Pengantar &amp; Prospek</option>
              <option value="survei">2. Survei Lokasi &amp; GPS</option>
              <option value="penawaran">3. Penawaran &amp; Closing</option>
              <option value="aktif">4. Aktivasi NOC &amp; Aktif</option>
              <option value="batal">Batal / Lost</option>
            </select>
          </div>
          <div class="form-group">
            <label>Prioritas &amp; Sales PIC</label>
            <div style="display:flex;gap:6px;">
              <select class="form-control" name="priority" id="cf_priority" style="width:95px;">
                <option value="tinggi">Tinggi</option>
                <option value="sedang" selected>Sedang</option>
                <option value="rendah">Rendah</option>
              </select>
              <select class="form-control" name="assigned_user_id" id="cf_assigned_user_id" style="display:none;flex:1;" onchange="syncAssignedSalesTextFromSelect()"></select>
              <input class="form-control" name="assigned_sales" id="cf_sales" value="Andi Kusuma" placeholder="Nama Sales">
            </div>
          </div>
          <div class="form-group">
            <label>Jadwal Follow-up</label>
            <input class="form-control" type="date" name="next_followup_date" id="cf_followup">
          </div>
          <div class="form-group">
            <label>Sumber Prospek</label>
            <select class="form-control" name="lead_source" id="cf_lead_source">
              <option value="Cold Hunting">Cold Hunting / Kanvasing</option>
              <option value="Pencarian Wilayah">Pencarian Wilayah / Target</option>
              <option value="Smart Lead Finder">Smart Lead Finder</option>
              <option value="Inbound Website">Inbound Website / WA</option>
              <option value="Referensi Klien">Referensi Klien</option>
              <option value="LinkedIn Outreach">LinkedIn / Email Outreach</option>
            </select>
          </div>
          <div class="form-group" style="grid-column:span 2;">
            <label>Nomor PO / SPK Pelanggan (Jika Sudah Closing)</label>
            <input class="form-control" name="po_number" id="cf_po_number" placeholder="Opsional — diisi saat closing PO/PKS">
          </div>
          <div class="form-group full">
            <label>Catatan Kebutuhan &amp; Kondisi Lapangan</label>
            <textarea class="form-control" rows="2" name="notes" id="cf_notes" placeholder="cth: Butuh internet stabil untuk ANBK / captive portal hotel / VPN antar cabang"></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('customerFormModal')">Batal</button>
        <button type="submit" class="btn btn-primary" data-after="close">Simpan Data Pelanggan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Customer 360° Workspace -->
<div class="modal-backdrop no-print" id="customerDetailModal">
  <div class="modal-dialog wide">
    <div class="modal-header">
      <div>
        <div style="display:flex;align-items:center;gap:8px;" id="cdHeaderBadges"></div>
        <h3 class="card-title" style="font-size:18px;margin-top:4px;" id="cdTitle">Detail Pelanggan</h3>
      </div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
        <button class="btn btn-danger btn-sm" id="cdBtnDelete">Hapus</button>
        <button class="btn btn-outline btn-sm" id="cdBtnEdit">Edit Profil</button>
        <button class="btn btn-ghost btn-sm" onclick="closeModal('customerDetailModal')">✕</button>
      </div>
    </div>
    <div class="modal-body" id="cdBody">
      <!-- Populated dynamically -->
    </div>
  </div>
</div>

<!-- Modal: Import CSV -->
<div class="modal-backdrop no-print" id="csvModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3 class="card-title">Import Massal Prospek Pelanggan (CSV)</h3>
      <button class="btn btn-ghost btn-sm" onclick="closeModal('csvModal')">✕</button>
    </div>
    <div class="modal-body">
      <p style="margin-top:0;color:var(--text-muted);">Tempel daftar prospek (format: <code>Nama Instansi, Segmen, Nama PIC, Telepon, Email, Alamat, Kota, Bandwidth Mbps, Latitude, Longitude</code> — Segmen: <code>Sekolah</code>, <code>Hotel</code>, <code>Perusahaan Swasta</code>, <code>Mitra Reseller</code>, atau <code>POP</code>; 2 kolom koordinat opsional) atau pilih file <code>.csv</code>.</p>
      <div class="form-group" style="margin-bottom:10px;">
        <label>Pilih File CSV</label>
        <input type="file" id="csvFileInput" accept=".csv,.txt" class="form-control">
      </div>
      <div class="form-group">
        <label>Atau Tempel Data CSV (1 baris per prospek)</label>
        <textarea id="csvRawText" rows="7" class="form-control" placeholder="SMA Karya Mandiri,Sekolah,Ibu Rina,08123456789,rina@smakarya.sch.id,Jl. Merdeka 12,Bandung,200&#10;Hotel Bintang Timur,Hotel,Bpk. Hendra,081399887766,gm@hotelbintang.co.id,Jl. Sudirman 88,Surabaya,300"></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('csvModal')">Batal</button>
      <button class="btn btn-primary" id="btnProcessCsv">Import ke Daftar Prospek</button>
    </div>
  </div>
</div>

<!-- Modal: Archive Letter Preview -->
<div class="modal-backdrop no-print" id="letterPreviewModal">
  <div class="modal-dialog wide">
    <div class="modal-header" style="gap:12px;">
      <div style="min-width:0;flex:1;">
        <h3 class="card-title" id="lpTitle">Pratinjau Surat Resmi</h3>
        <div style="font-size:12px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" id="lpMeta"></div>
      </div>
      <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;justify-content:flex-end;flex-shrink:0;">
        <select id="lpStatusSelect" class="form-control" style="width:auto;min-width:105px;height:27px;padding:2px 8px;font-size:12px;line-height:1.2;">
          <option value="draft">Draft</option>
          <option value="final">Final</option>
          <option value="terkirim">Terkirim</option>
          <option value="disetujui">Disetujui</option>
        </select>
        <button class="btn btn-outline btn-sm" id="lpBtnCustomize" type="button" onclick="openLetterCustomizerModal(null, state.activeArchiveLetterId)" title="Atur Perihal, Paragraf Pengantar & Poin Keunggulan Manual">⚙️ Atur Surat</button>
        <button class="btn btn-outline btn-sm" id="lpBtnEditToggle">Edit Teks</button>
        <button class="btn btn-success btn-sm" id="lpBtnSaveEdit" style="display:none;">Simpan</button>
        <button class="btn btn-outline btn-sm" id="lpBtnWa">WA</button>
        <button class="btn btn-outline btn-sm" id="lpBtnEmail">Email</button>
        <button class="btn btn-outline btn-sm" id="lpBtnWord">Word</button>
        <button class="btn btn-primary btn-sm" id="lpBtnPrint">Cetak / PDF</button>
        <button class="btn btn-danger btn-sm" id="lpBtnDelete" type="button" title="Hapus surat ini dari arsip">🗑 Hapus</button>
        <button class="btn btn-ghost btn-sm" onclick="closeModal('letterPreviewModal')">✕</button>
      </div>
    </div>
    <div class="modal-body" style="background:#cbd5e1;padding:20px;">
      <div id="lpContent" style="display:flex;justify-content:safe center;overflow-x:auto;"></div>
    </div>
  </div>
</div>

<!-- Modal: Bandwidth Calculator (Smart Sizing) -->
<div class="modal-backdrop no-print" id="calcModal">
  <div class="modal-dialog wide">
    <div class="modal-header modal-header-accent">
      <div>
        <div style="display:flex;align-items:center;gap:8px;">
          <h3 class="card-title">Kalkulator Kebutuhan Internet &amp; Estimasi Penawaran</h3>
          <span class="badge stage-penawaran">Smart Sizing</span>
        </div>
        <div style="font-size:11.5px;color:var(--text-muted);">Hitung kebutuhan bandwidth ideal, paket terbaik, diskon kemitraan, &amp; estimasi PPN 11%.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('calcModal')">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-grid" style="gap:10px;">
        <div class="form-group">
          <label>Segmen Calon Pelanggan</label>
          <select id="calcSegment" class="form-control" onchange="onCalcSegmentChange()">
            <option value="Sekolah">Sekolah / Kampus / Pesantren</option>
            <option value="Hotel">Hotel / Resort / Hospitality</option>
            <option value="Perusahaan Swasta">Perusahaan Swasta / Pabrik</option>
            <option value="Mitra Reseller">Mitra Reseller / RT-RW Net / ISP Lokal</option>
            <option value="POP">POP (Point of Presence / Backbone Node)</option>
          </select>
        </div>
        <div class="form-group">
          <label id="calcScaleLabel">Jumlah Siswa &amp; Guru</label>
          <input type="number" id="calcScale" class="form-control" value="500" min="10" oninput="updateBandwidthCalc()">
        </div>
        <div class="form-group">
          <label>Intensitas &amp; Beban Trafik</label>
          <select id="calcProfile" class="form-control" onchange="updateBandwidthCalc()">
            <option value="standard">Standar Operasional (Browsing &amp; Office)</option>
            <option value="heavy">Tinggi (ANBK/CBT, Cloud ERP, Meeting)</option>
            <option value="enterprise">Enterprise Critical (Simetris + Redundant)</option>
          </select>
        </div>
        <div class="form-group">
          <label>Diskon (%) &amp; Durasi Kontrak</label>
          <div style="display:flex;gap:6px;">
            <input type="number" id="calcDiscount" class="form-control" min="0" max="50" value="0" style="width:74px;" title="Diskon %" oninput="updateBandwidthCalc()">
            <select id="calcContract" class="form-control" onchange="updateBandwidthCalc()">
              <option value="12">12 Bulan</option>
              <option value="24">24 Bulan</option>
              <option value="36">36 Bulan</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Nama Instansi Target (Opsional)</label>
          <input type="text" id="calcName" class="form-control" placeholder="cth: Hotel Permata / SMA Negeri 8" oninput="updateBandwidthCalc()">
        </div>
        <div class="form-group">
          <label>Kota / Wilayah (Opsional)</label>
          <input type="text" id="calcCity" class="form-control" placeholder="cth: Bandung / Jakarta Selatan" oninput="updateBandwidthCalc()">
        </div>
        <div class="form-group">
          <label>Koordinat Target (tempel &quot;lat, lng&quot; Google Maps)</label>
          <input type="text" id="calcLat" class="form-control" placeholder="-6.224100" oninput="onCalcCoordInput()">
        </div>
        <div class="form-group">
          <label>Longitude &amp; GPS</label>
          <div style="display:flex;gap:5px;">
            <input type="text" id="calcLng" class="form-control" placeholder="106.832700" oninput="onCalcCoordInput(this)">
            <button type="button" class="btn btn-outline btn-sm" title="Ambil GPS Perangkat" onclick="fillCurrentGps('calcLat','calcLng',updateBandwidthCalc)">📍 GPS</button>
          </div>
        </div>
        <div class="form-group full">
          <div style="display:flex;flex-wrap:wrap;gap:14px;padding:8px 12px;background:var(--surface-alt);border:1px solid var(--border);border-radius:8px;font-size:12px;">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="calcNeedIp" checked onchange="updateBandwidthCalc()"> IP Public Static / VPN</label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="calcNeedWifi" onchange="updateBandwidthCalc()"> Managed Wi-Fi / Captive Portal</label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;"><input type="checkbox" id="calcNeedBackup" onchange="updateBandwidthCalc()"> Jalur Backup / Dual-Path</label>
          </div>
        </div>
        <div class="form-group">
          <label>Skema Instalasi (OTC)</label>
          <select id="calcOtcMode" class="form-control" onchange="updateBandwidthCalc()">
            <option value="auto">Otomatis Ikut Paket</option>
            <option value="flat">Sekali Nominal (Flat)</option>
            <option value="per_meter">Per Meter Kabel Fiber</option>
          </select>
        </div>
        <div class="form-group" id="calcCableGroup">
          <label>Panjang Kabel (m) &amp; Tarif/m</label>
          <div style="display:flex;gap:6px;">
            <input type="number" id="calcCableMeters" class="form-control" min="0" value="150" placeholder="Meter" oninput="updateBandwidthCalc()">
            <input type="number" id="calcOtcRate" class="form-control" min="0" step="1000" value="15000" placeholder="Rp/m" oninput="updateBandwidthCalc()">
          </div>
        </div>
      </div>
      <div id="calcResultBox" style="margin-top:10px;padding:12px 14px;border-radius:10px;background:var(--primary-soft);border:1px solid #bfdbfe;"></div>
    </div>
    <div class="modal-footer" style="justify-content:space-between;flex-wrap:wrap;gap:8px;">
      <button type="button" class="btn btn-outline" onclick="closeModal('calcModal')">Tutup</button>
      <div id="calcFooterActions" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;"></div>
    </div>
  </div>
</div>

<!-- Modal: Add / Edit Target Direktori Pencarian -->
<div class="modal-backdrop no-print" id="dirFormModal">
  <div class="modal-dialog">
    <div class="modal-header">
      <div>
        <h3 class="card-title" id="dirFormHeading">Tambah Target Baru ke Direktori Pencarian</h3>
          <div style="font-size:11.5px;color:var(--text-muted);">Simpan target Sekolah, Hotel, Perusahaan, Mitra Reseller, atau POP beserta koordinat &amp; estimasi kebutuhan.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('dirFormModal')">✕</button>
    </div>
    <form id="dirForm" onsubmit="submitDirectoryProspect(event)">
      <div class="modal-body">
        <input type="hidden" id="dir_id">
        <div class="form-grid">
          <div class="form-group full"><label>Nama Instansi / Mitra / POP *</label><input id="dir_name" class="form-control" required placeholder="cth: Hotel Santika / SMA Negeri 3 / PT Mitra Net"></div>
          <div class="form-group"><label>Segmen *</label>
            <select id="dir_seg" class="form-control" onchange="syncDirFormSegmentUI()">
              <option value="Sekolah">Sekolah</option>
              <option value="Hotel">Hotel</option>
              <option value="Perusahaan Swasta">Perusahaan Swasta</option>
              <option value="Mitra Reseller">Mitra Reseller</option>
              <option value="POP">POP</option>
            </select>
          </div>
          <div class="form-group"><label>Sub-Segmen / Kategori</label><input id="dir_sub" class="form-control" placeholder="cth: SMA Swasta / Hotel Bintang 4"></div>
          <div class="form-group"><label>Kota / Kabupaten *</label><input id="dir_city" class="form-control" required placeholder="Jakarta Selatan"></div>
          <div class="form-group"><label>Kecamatan / Kawasan</label><input id="dir_district" class="form-control" placeholder="Setiabudi"></div>
          <div class="form-group"><label>Nama PIC / Kontak (Opsional)</label><input id="dir_pic" class="form-control" placeholder="cth: Bpk. Ahmad / IT Manager"></div>
          <div class="form-group"><label>Telepon Info / Kantor</label><input id="dir_phone" class="form-control" placeholder="021-555xxxx"></div>
          <div class="form-group full"><label id="dir_scale_bw_label">Est. Siswa &amp; Bandwidth (Mbps)</label>
            <div style="display:flex;gap:6px;">
              <input id="dir_scale" type="number" class="form-control" value="150" placeholder="Skala">
              <input id="dir_bw" type="number" class="form-control" value="200" placeholder="Mbps">
            </div>
          </div>
          <div class="form-group full"><label>Alamat Lengkap</label><input id="dir_addr" class="form-control" placeholder="Jl. Sudirman No. 5"></div>
          <div class="form-group"><label>Latitude (atau tempel &quot;lat, lng&quot;)</label>
            <input id="dir_lat" class="form-control" placeholder="-6.259800" oninput="handleCoordPairInput(this, document.getElementById('dir_lng'))">
          </div>
          <div class="form-group"><label>Longitude &amp; GPS</label>
            <div style="display:flex;gap:6px;">
              <input id="dir_lng" class="form-control" placeholder="106.811200" oninput="handleCoordPairInput(document.getElementById('dir_lat'), this, null, this)">
              <button type="button" class="btn btn-outline btn-sm" title="Ambil GPS perangkat" onclick="fillCurrentGps('dir_lat','dir_lng')">📍 GPS</button>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('dirFormModal')">Batal</button>
        <button type="submit" class="btn btn-outline" data-after="save">Simpan Target</button>
        <button type="submit" class="btn btn-primary" data-after="import" id="btnDirSaveImport">Simpan &amp; Jadikan Prospek →</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Add / Edit Package -->
<div class="modal-backdrop no-print" id="packageFormModal">
  <div class="modal-dialog">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title" id="pkgFormTitle">Tambah Paket Layanan Internet</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Atur Nama Paket, kecepatan Upload / Download, Harga Modal, Harga Jual, dan Margin otomatis.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('packageFormModal')">✕</button>
    </div>
    <form id="packageForm" onsubmit="submitPackageForm(event)">
      <div class="modal-body">
        <input type="hidden" id="pkg_id">
        <div class="form-grid" style="gap:12px;">
          <div class="form-group full">
            <label>Nama Paket *</label>
            <input id="pkg_name" class="form-control" required placeholder="cth: Paket Internet 100 Mbps">
          </div>

          <div class="form-group">
            <label>Upload (Mbps) *</label>
            <input id="pkg_upload" type="number" min="1" class="form-control" required value="100" oninput="onPkgSpeedInput()">
          </div>
          <div class="form-group">
            <label>Download (Mbps) *</label>
            <input id="pkg_download" type="number" min="1" class="form-control" required value="100" oninput="onPkgSpeedInput()">
          </div>

          <div class="form-group full" style="margin-top:-4px;">
            <div class="otc-presets" style="margin-top:0;">
              <span style="font-size:11px;color:var(--text-muted);">Preset Speed:</span>
              <button type="button" class="otc-preset-chip" onclick="applyPkgSpeedPreset(50, 50)">50 / 50 Mbps</button>
              <button type="button" class="otc-preset-chip" onclick="applyPkgSpeedPreset(50, 100)">50 / 100 Mbps</button>
              <button type="button" class="otc-preset-chip" onclick="applyPkgSpeedPreset(100, 100)">100 / 100 Mbps</button>
              <button type="button" class="otc-preset-chip" onclick="applyPkgSpeedPreset(200, 200)">200 / 200 Mbps</button>
              <button type="button" class="otc-preset-chip" onclick="applyPkgSpeedPreset(500, 500)">500 / 500 Mbps</button>
              <button type="button" class="otc-preset-chip" onclick="applyPkgSpeedPreset(1000, 1000)">1G / 1G</button>
            </div>
          </div>

          <div class="form-group">
            <label>Harga Modal (Rp) *</label>
            <input id="pkg_cost" type="number" min="0" class="form-control" required value="2000000" oninput="recalcPkgMarginFromPrices()">
          </div>
          <div class="form-group">
            <label>Harga Jual (Rp) *</label>
            <input id="pkg_mrc" type="number" min="0" class="form-control" required value="3500000" oninput="recalcPkgMarginFromPrices()">
          </div>

          <div class="form-group full">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px;">
              <label style="margin:0;">Margin Keuntungan (Rp)</label>
              <span id="pkgMarginPctBadge" class="pkg-value-badge">42.9% Margin</span>
            </div>
            <input id="pkg_margin" type="number" class="form-control" value="1500000" oninput="recalcPkgSellFromMargin()">
            <div id="pkgMarginPreviewBox" class="otc-preview-strip" style="margin-top:8px;"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('packageFormModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Paket</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Flexible Letter Customizer (Perihal & Keunggulan Manual) -->
<div class="modal-backdrop no-print" id="letterCustomizeModal">
  <div class="modal-dialog wide">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title" id="lcModalTitle">⚙️ Pengaturan Isi &amp; Keunggulan Surat</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="lcModalSubtitle">Sesuaikan Perihal, Judul Box Keunggulan, dan daftar poin keunggulan secara manual atau pakai preset.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('letterCustomizeModal')">✕</button>
    </div>
    <form id="letterCustomizeForm" onsubmit="submitLetterCustomizerForm(event)">
      <div class="modal-body">
        <input type="hidden" id="lc_letter_id">
        <input type="hidden" id="lc_customer_id">
        <input type="hidden" id="lc_segment">
        <input type="hidden" id="lc_company_name">

        <div class="form-grid" style="gap:10px;">
          <div class="form-group">
            <label>Jenis Dokumen Surat</label>
            <select id="lc_type" class="form-control" onchange="onLcTypeChange()">
              <option value="intro">1. SPK-PNW — Surat Pengantar &amp; Profil Perusahaan</option>
              <option value="pricelist">2. LST-HRG — Penawaran List Harga Resmi</option>
              <option value="survey_request">3. ST-SRV — Permohonan / Tugas Survei</option>
              <option value="survey_result">4. BHS — Berita Hasil Survei Teknis</option>
              <option value="quotation">5. SPH — Surat Penawaran Harga Final</option>
              <option value="pks">6. PKS — Perjanjian Kerja Sama (Kontrak)</option>
              <option value="spk_activation">7. SPK-AKT — SPK Instalasi &amp; Aktivasi NOC</option>
              <option value="bast">8. BAST — Berita Acara Serah Terima</option>
              <option value="invoice">9. INV — Proforma Invoice Awal</option>
              <option value="service_change">10. ADD-UBH — Surat Perubahan Paket (Upgrade / Downgrade)</option>
            </select>
          </div>
          <div class="form-group">
            <label>Tanggal Surat</label>
            <input type="date" id="lc_date" class="form-control">
          </div>

          <div class="form-group full">
            <label>Judul / Perihal Surat (Ketik Bebas) *</label>
            <input type="text" id="lc_subject" class="form-control" required placeholder="Ketik bebas judul / perihal surat, cth: Surat Pengantar & Profil Perusahaan untuk Indomart">
            <div class="otc-presets">
              <span style="font-size:11px;color:var(--text-muted);">Preset Cepat:</span>
              <button type="button" class="otc-preset-chip" onclick="applyLcSubjectPreset('Surat Pengantar & Profil Perusahaan Layanan Fiber Optik untuk')">Pengantar &amp; Profil</button>
              <button type="button" class="otc-preset-chip" onclick="applyLcSubjectPreset('Penawaran Kemitraan Layanan Internet Fiber Optik untuk')">Kemitraan Fiber Optik</button>
              <button type="button" class="otc-preset-chip" onclick="applyLcSubjectPreset('Permohonan Audiensi & Penawaran Internet Dedicated untuk')">Audiensi &amp; Dedicated</button>
              <button type="button" class="otc-preset-chip" onclick="applyLcSubjectPreset('Proposal Solusi Konektivitas Retail & Cabang untuk')">Retail &amp; Cabang</button>
            </div>
          </div>
        </div>

        <div id="lcIntroSection" class="otc-mode-panel" style="margin-top:10px;">
          <div class="form-group" style="margin-bottom:8px;">
            <label>Judul Box Keunggulan</label>
            <input type="text" id="lc_highlight_title" class="form-control" placeholder="cth: Keunggulan Layanan VIRUZS untuk Indomart:">
          </div>
          <div class="form-group" style="margin-bottom:8px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;margin-bottom:4px;">
              <label style="margin:0;">Poin Keunggulan Layanan (Isi Manual — 1 baris = 1 poin)</label>
              <div style="display:flex;gap:5px;flex-wrap:wrap;">
                <button type="button" class="otc-preset-chip" onclick="loadLcDefaultBullets()">🔄 Default Segmen</button>
                <button type="button" class="otc-preset-chip" onclick="loadLcRetailPreset()">🏪 Preset Retail / Minimarket</button>
                <button type="button" class="otc-preset-chip" onclick="clearLcBullets()">🗑️ Kosongkan</button>
              </div>
            </div>
            <textarea id="lc_bullets" rows="5" class="form-control" placeholder="Tulis 1 poin per baris. Gunakan tanda titik dua (:) agar judul poin otomatis dicetak tebal, cth:&#10;Koneksi Kasir POS &amp; EDC Stabil 24 Jam: Jalur fiber optik khusus anti-putus untuk transaksi gerai."></textarea>
          </div>
          <div class="form-group" style="margin:0;">
            <label>Paragraf Pengantar Khusus (Opsional)</label>
            <textarea id="lc_intro" rows="2" class="form-control" placeholder="Kosongkan untuk mengikuti pengantar standar segmen..."></textarea>
          </div>
        </div>

        <div class="form-group" style="margin-top:10px;margin-bottom:8px;">
          <label>Catatan Tambahan / Klausul Khusus (Opsional)</label>
          <textarea id="lc_notes" rows="2" class="form-control" placeholder="cth: Gratis survei lokasi &amp; uji coba jalur 3 hari untuk gerai prioritas."></textarea>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:8px 11px;background:#f8fafc;border:1px solid var(--border);border-radius:8px;">
          <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:600;cursor:pointer;margin:0;">
            <input type="checkbox" id="lc_save_default">
            <span id="lc_save_default_label">Simpan susunan Perihal &amp; Keunggulan ini sebagai Default Segmen</span>
          </label>
          <button type="button" class="btn btn-ghost btn-sm" id="lcBtnResetPreset" onclick="resetSegmentLetterPreset()" title="Kembalikan pengaturan default segmen ini ke bawaan pabrik">Reset Default Segmen</button>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('letterCustomizeModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Terapkan &amp; Pratinjau Surat →</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Reusable Entity Detail View -->
<div class="modal-backdrop no-print" id="detailViewModal">
  <div class="modal-dialog">
    <div class="modal-header modal-header-accent">
      <div>
        <div id="dvBadges" style="display:flex;align-items:center;gap:6px;margin-bottom:4px;"></div>
        <h3 class="card-title" id="dvTitle">Detail Data</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="dvSubtitle"></div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('detailViewModal')">✕</button>
    </div>
    <div class="modal-body" id="dvBody"></div>
    <div class="modal-footer" id="dvFooter">
      <button type="button" class="btn btn-outline" onclick="closeModal('detailViewModal')">Tutup</button>
    </div>
  </div>
</div>

<!-- Modal: Penawaran List Harga Resmi (Multi-Paket / Rate Card) -->
<div class="modal-backdrop no-print" id="rateCardModal">
  <div class="modal-dialog wide">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title">📋 Buat Penawaran List Harga Resmi (Rate Card)</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Pilih paket internet yang ingin ditawarkan dalam 1 dokumen resmi berkop VIRUZS.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('rateCardModal')">✕</button>
    </div>
    <form id="rateCardForm" onsubmit="submitRateCardForm(event)">
      <div class="modal-body">
        <div class="form-grid" style="gap:10px;">
          <div class="form-group">
            <label>Ditujukan Kepada (Pelanggan)</label>
            <select id="rc_customer_id" class="form-control" onchange="onRateCardCustomerChange()"></select>
          </div>
          <div class="form-group">
            <label>Tanggal Surat &amp; Berlaku s/d</label>
            <div style="display:flex;gap:6px;">
              <input type="date" id="rc_date" class="form-control">
              <input type="date" id="rc_valid_until" class="form-control">
            </div>
          </div>

          <div id="rc_manual_recipient_row" class="form-group full" style="display:none;">
            <div class="form-grid" style="gap:8px;">
              <div class="form-group" style="margin:0;">
                <label>Nama Perusahaan / Instansi Tujuan</label>
                <input type="text" id="rc_manual_company" class="form-control" placeholder="cth: Calon Pelanggan Korporat / Hotel ABC" oninput="syncRateCardSubject()">
              </div>
              <div class="form-group" style="margin:0;">
                <label>Nama PIC / Jabatan Tujuan</label>
                <input type="text" id="rc_manual_pic" class="form-control" placeholder="cth: Pimpinan / IT Procurement">
              </div>
            </div>
          </div>

          <div class="form-group full">
            <label>Perihal Surat List Harga *</label>
            <input type="text" id="rc_subject" class="form-control" required placeholder="cth: Penawaran Daftar Harga Layanan Internet Fiber Optik">
          </div>

          <div class="form-group">
            <label>Diskon Khusus Penawaran (%)</label>
            <input type="number" id="rc_discount" class="form-control" min="0" max="50" step="1" value="0">
          </div>
          <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:6px;">
            <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;cursor:pointer;margin:0;">
              <input type="checkbox" id="rc_include_ppn" checked>
              Tampilkan kolom harga + PPN 11% / bulan
            </label>
          </div>

          <div class="form-group full otc-mode-panel" style="margin:0;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:6px;">
              <strong style="font-size:12px;">Lampiran Biaya Instalasi (OTC)</strong>
              <label style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;cursor:pointer;margin:0;">
                <input type="checkbox" id="rc_show_otc_ppn" checked>
                Sertakan +PPN 11% pada OTC
              </label>
            </div>
            <div class="form-grid" style="gap:8px;">
              <div class="form-group" style="margin:0;">
                <label>Skema Biaya OTC</label>
                <select id="rc_otc_mode" class="form-control" onchange="onRateCardOtcModeChange()">
                  <option value="package">Sesuai Biaya OTC Masing-Masing Paket</option>
                  <option value="flat">Nominal Flat Seragam (Rp)</option>
                  <option value="per_meter">Skema Per Meter Tarikan Kabel FO</option>
                </select>
              </div>
              <div class="form-group" id="rc_otc_flat_wrap" style="margin:0;display:none;">
                <label id="rc_otc_flat_lbl">Biaya OTC Flat (Rp)</label>
                <input type="number" id="rc_otc_flat" class="form-control" min="0" step="50000" value="2500000">
              </div>
              <div class="form-group full" id="rc_otc_pm_wrap" style="margin:0;display:none;">
                <div class="form-grid-3" style="gap:8px;">
                  <div class="form-group" style="margin:0;">
                    <label>Tarif / Meter (Rp)</label>
                    <input type="number" id="rc_otc_rate_m" class="form-control" min="0" step="1000" value="15000">
                  </div>
                  <div class="form-group" style="margin:0;">
                    <label>Gratis Awal (m)</label>
                    <input type="number" id="rc_otc_free_m" class="form-control" min="0" step="10" value="50">
                  </div>
                  <div class="form-group" style="margin:0;">
                    <label>Estimasi Tarikan (m)</label>
                    <input type="number" id="rc_otc_est_m" class="form-control" min="0" step="10" value="150">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div style="margin-top:12px;">
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;margin-bottom:6px;">
            <strong style="font-size:12.5px;">Pilih Paket Internet untuk Dicantumkan (<span id="rc_selected_count">0</span> dipilih)</strong>
            <div style="display:flex;gap:5px;flex-wrap:wrap;">
              <button type="button" class="otc-preset-chip" onclick="selectRateCardPreset('all')">✓ Semua Paket</button>
              <button type="button" class="otc-preset-chip" onclick="selectRateCardPreset('tier_mid')">⚡ 100–500 Mbps</button>
              <button type="button" class="otc-preset-chip" onclick="selectRateCardPreset('tier_high')">🚀 1–10 Gbps</button>
              <button type="button" class="otc-preset-chip" onclick="selectRateCardPreset('none')">✕ Kosongkan</button>
            </div>
          </div>
          <div id="rc_package_list" class="rc-pkg-grid"></div>
        </div>

        <div class="form-group" style="margin-top:10px;margin-bottom:0;">
          <label>Catatan Tambahan (Opsional)</label>
          <textarea id="rc_notes" rows="2" class="form-control" placeholder="cth: Gratis survei lokasi &amp; instalasi promo untuk kontrak 12 bulan."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('rateCardModal')">Batal</button>
        <button type="submit" class="btn btn-primary">📄 Terbitkan &amp; Cetak List Harga</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Edit Logo & Nama Sidebar Kiri -->
<div class="modal-backdrop no-print" id="brandLogoModal">
  <div class="modal-dialog" style="max-width:520px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title">🎨 Ubah Logo &amp; Nama Kiri Atas</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Ganti gambar logo aplikasi dan atur tampil atau sembunyikan teks nama di sebelahnya.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('brandLogoModal')">✕</button>
    </div>
    <form id="brandLogoForm" onsubmit="submitBrandLogoForm(event)">
      <div class="modal-body">
        <div class="brand-preview-card">
          <div class="brand-preview-bar">
            <span>Pratinjau Adaptif (Tanpa Background Putih)</span>
            <div class="brand-bg-toggle">
              <button type="button" class="brand-bg-pill active" id="blBgDarkBtn" onclick="setBrandPreviewBgMode('dark')">🌙 Sidebar Gelap</button>
              <button type="button" class="brand-bg-pill" id="blBgLightBtn" onclick="setBrandPreviewBgMode('light')">☀️ Latar Terang</button>
            </div>
          </div>
          <div class="brand-preview-strip is-dark" id="bl_preview_box"></div>
        </div>

        <div class="form-group" style="margin-bottom:10px;">
          <label>Upload Gambar Logo (PNG / JPG / SVG / WEBP)</label>
          <input type="file" id="bl_file_input" class="form-control" accept="image/*" onchange="onBrandLogoFileChange(this)">
          <div class="otc-presets" style="margin-top:6px;">
            <button type="button" class="otc-preset-chip" onclick="useOfficialViruzsSidebarLogo()">✨ Pakai Logo VIRUZS</button>
            <button type="button" class="otc-preset-chip" onclick="clearSidebarLogoImage()">🔤 Pakai Inisial Saja</button>
          </div>
          <input type="hidden" id="bl_logo_data">
        </div>

        <div class="form-grid" style="gap:10px;margin-bottom:10px;">
          <div class="form-group" style="margin:0;">
            <label>Nama Aplikasi</label>
            <input type="text" id="bl_company_name" class="form-control" placeholder="VIRUZS" oninput="renderBrandLogoPreview()">
          </div>
          <div class="form-group" style="margin:0;">
            <label>Inisial Lencana (Jika Tanpa Gambar)</label>
            <input type="text" id="bl_brand_code" class="form-control" maxlength="6" placeholder="VGC" oninput="renderBrandLogoPreview()">
          </div>
        </div>

        <label style="display:flex;align-items:center;gap:8px;padding:9px 11px;background:#f8fafc;border:1px solid var(--border);border-radius:8px;font-size:12.5px;font-weight:600;cursor:pointer;margin:0 0 10px;">
          <input type="checkbox" id="bl_show_text" onchange="renderBrandLogoPreview()">
          Tampilkan Nama &amp; Subjudul di sebelah Logo (hapus centang untuk sembunyikan nama)
        </label>

        <div class="logo-adjust-box">
          <div class="logo-adjust-head">
            <span>📐 Ukuran &amp; Posisi Logo</span>
            <button type="button" class="btn btn-ghost btn-xs" onclick="resetLogoSizeAndPos()">↺ Reset Default</button>
          </div>
          <div class="logo-adjust-row">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;">
              <label style="font-size:12px;font-weight:600;color:#334155;margin:0;">Ukuran Logo (Tinggi)</label>
              <div style="display:inline-flex;align-items:center;gap:5px;">
                <button type="button" class="btn btn-outline btn-xs" onclick="stepLogoSize(-4)" title="Perkecil Logo">➖</button>
                <span class="logo-val-pill" id="bl_height_label">38 px</span>
                <button type="button" class="btn btn-outline btn-xs" onclick="stepLogoSize(4)" title="Perbesar Logo">➕</button>
              </div>
            </div>
            <input type="range" id="bl_logo_height" class="logo-range" min="20" max="84" step="1" value="38" oninput="renderBrandLogoPreview()">
          </div>

          <div class="logo-adjust-row" style="margin-top:9px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
              <label style="font-size:12px;font-weight:600;color:#334155;margin:0;">Perataan Posisi</label>
              <div class="pill-group" id="bl_align_group">
                <button type="button" class="pill-btn active" data-align="left" onclick="setLogoAlign('left')">⫷ Kiri</button>
                <button type="button" class="pill-btn" data-align="center" onclick="setLogoAlign('center')">⫶ Tengah</button>
                <button type="button" class="pill-btn" data-align="right" onclick="setLogoAlign('right')">⫸ Kanan</button>
              </div>
              <input type="hidden" id="bl_logo_align" value="left">
            </div>
          </div>

          <div class="form-grid" style="gap:10px;margin-top:9px;">
            <div class="form-group" style="margin:0;">
              <div style="display:flex;justify-content:space-between;font-size:11.5px;font-weight:600;color:#475569;">
                <span>Geser Kiri / Kanan (X)</span>
                <span id="bl_offset_x_label">0 px</span>
              </div>
              <input type="range" id="bl_offset_x" class="logo-range" min="-50" max="50" step="1" value="0" oninput="renderBrandLogoPreview()">
            </div>
            <div class="form-group" style="margin:0;">
              <div style="display:flex;justify-content:space-between;font-size:11.5px;font-weight:600;color:#475569;">
                <span>Geser Atas / Bawah (Y)</span>
                <span id="bl_offset_y_label">0 px</span>
              </div>
              <input type="range" id="bl_offset_y" class="logo-range" min="-24" max="24" step="1" value="0" oninput="renderBrandLogoPreview()">
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('brandLogoModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Tampilan Logo</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Simple Workflow Guide (Alur Aplikasi) -->
<div class="modal-backdrop no-print" id="workflowGuideModal">
  <div class="modal-dialog wide">
    <div class="modal-header">
      <div>
        <h3 class="card-title">Alur Kerja Aplikasi (Pencarian Pelanggan → Closing Aktivasi)</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Panduan singkat 5 langkah operasional untuk tim Sales, Survey, NOC, dan Administrasi Surat.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('workflowGuideModal')">✕</button>
    </div>
    <div class="modal-body" id="workflowGuideBody"></div>
    <div class="modal-footer">
      <button type="button" class="btn btn-primary" onclick="closeModal('workflowGuideModal')">Mengerti, Tutup Panduan</button>
    </div>
  </div>
</div>

<!-- Modal: Tambah / Edit User & Hak Akses (Admin Only) -->
<div class="modal-backdrop no-print" id="userFormModal">
  <div class="modal-dialog" style="max-width:520px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title" id="userFormTitle">Tambah Akun Pengguna</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Atur peran (Admin, Sales, NOC, Finance, atau Portal Pelanggan) dan kata sandi.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('userFormModal')">✕</button>
    </div>
    <form id="userForm" onsubmit="submitUserForm(event)">
      <div class="modal-body">
        <input type="hidden" id="uf_id">
        <div class="form-grid" style="gap:10px;">
          <div class="form-group">
            <label>Username Login *</label>
            <input type="text" id="uf_username" class="form-control" required placeholder="cth: sales3, budi.noc" pattern="[a-z0-9._\-]{3,32}">
          </div>
          <div class="form-group">
            <label>Role / Hak Akses *</label>
            <select id="uf_role" class="form-control" onchange="onUserRoleSelectChange()">
              <option value="sales">Sales (Hanya Data Sendiri)</option>
              <option value="noc">Tim NOC / Teknis</option>
              <option value="finance">Finance &amp; Billing</option>
              <option value="admin">Admin / Manager (Full Akses)</option>
              <option value="pelanggan">Portal Pelanggan (1 Perusahaan)</option>
            </select>
          </div>
          <div class="form-group full">
            <label>Nama Lengkap / Nama Sales *</label>
            <input type="text" id="uf_full_name" class="form-control" required placeholder="cth: Budi Santoso">
          </div>
          <div class="form-group full" id="uf_customer_wrap" style="display:none;">
            <label>Tautkan ke Perusahaan Pelanggan *</label>
            <select id="uf_customer_id" class="form-control"></select>
          </div>
          <div class="form-group">
            <label id="uf_password_lbl">Password *</label>
            <input type="password" id="uf_password" class="form-control" placeholder="Minimal 4 karakter">
          </div>
          <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:6px;">
            <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;cursor:pointer;margin:0;">
              <input type="checkbox" id="uf_is_active" checked>
              Akun Aktif (Boleh Login)
            </label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('userFormModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Akun User</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Buat / Edit Invoice Penagihan -->
<div class="modal-backdrop no-print" id="invoiceFormModal">
  <div class="modal-dialog wide">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title" id="invoiceFormTitle">Terbitkan Invoice Penagihan Baru</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Susun rincian tagihan OTC/MRC, PPN 11%, HPP modal, serta jatuh tempo resmi.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('invoiceFormModal')">✕</button>
    </div>
    <form id="invoiceForm" onsubmit="submitBillingInvoice(event)">
      <div class="modal-body">
        <input type="hidden" id="invf_id">
        <div class="form-grid" style="gap:10px;margin-bottom:12px;">
          <div class="form-group">
            <label>Pelanggan / Perusahaan *</label>
            <select id="invf_customer_id" class="form-control" required onchange="onInvoiceCustomerChange()"></select>
          </div>
          <div class="form-group">
            <label>Jenis Tagihan *</label>
            <select id="invf_type" class="form-control" onchange="onInvoiceTypeQuickFill()">
              <option value="monthly">Tagihan Bulanan (MRC)</option>
              <option value="activation">Tagihan Aktivasi Awal (OTC + MRC)</option>
              <option value="custom">Tagihan Khusus / Ad-Hoc</option>
            </select>
          </div>
          <div class="form-group">
            <label>Nomor Invoice (Kosongkan = Auto)</label>
            <input type="text" id="invf_number" class="form-control" placeholder="Otomatis: 001/INV-FIN-VGC/...">
          </div>
          <div class="form-group">
            <label>Periode Tagihan (YYYY-MM)</label>
            <input type="month" id="invf_period" class="form-control">
          </div>
          <div class="form-group">
            <label>Tanggal Terbit *</label>
            <input type="date" id="invf_issue_date" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Jatuh Tempo Pembayaran *</label>
            <input type="date" id="invf_due_date" class="form-control" required>
          </div>
        </div>

        <div class="inv-items-box">
          <div class="inv-items-head">
            <strong>Rincian Item Tagihan</strong>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="btn btn-outline btn-xs" onclick="quickFillInvoiceItems('mrc')">Isi Otomatis MRC</button>
              <button type="button" class="btn btn-outline btn-xs" onclick="quickFillInvoiceItems('activation')">Isi OTC + MRC</button>
              <button type="button" class="btn btn-primary btn-xs" onclick="addInvoiceItemRow()">+ Tambah Baris</button>
            </div>
          </div>
          <div style="overflow-x:auto;">
            <table class="inv-items-table">
              <thead>
                <tr>
                  <th style="min-width:240px;">Deskripsi Layanan / Biaya</th>
                  <th style="width:90px;">Qty / Ket</th>
                  <th style="width:140px;">Harga Satuan (Rp)</th>
                  <th style="width:140px;">Subtotal (Rp)</th>
                  <th style="width:42px;"></th>
                </tr>
              </thead>
              <tbody id="invf_items_body"></tbody>
            </table>
          </div>
        </div>

        <div class="form-grid" style="gap:10px;margin-top:12px;">
          <div class="form-group">
            <label>Diskon Tambahan (Rp)</label>
            <input type="number" id="invf_discount" class="form-control" min="0" step="1" value="0" oninput="recalcInvoiceModalTotals()">
          </div>
          <div class="form-group">
            <label>Tarif PPN (%)</label>
            <input type="number" id="invf_tax_rate" class="form-control" min="0" max="30" step="0.5" value="11" oninput="recalcInvoiceModalTotals()">
          </div>
          <div class="form-group">
            <label>Estimasi HPP / Modal Layanan (Rp)</label>
            <input type="number" id="invf_cost_amount" class="form-control" min="0" step="1" value="0" oninput="recalcInvoiceModalTotals()">
          </div>
          <div class="form-group">
            <label>Nama Paket (Snapshot)</label>
            <input type="text" id="invf_package_name" class="form-control" placeholder="Otomatis dari pelanggan">
          </div>
          <div class="form-group full">
            <label>Catatan Invoice</label>
            <textarea id="invf_notes" class="form-control" rows="2" placeholder="Catatan pembayaran, termin kontrak, atau keterangan tambahan..."></textarea>
          </div>
        </div>

        <div class="inv-live-summary" id="invf_live_summary"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('invoiceFormModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan &amp; Terbitkan Invoice</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Catat Pembayaran Invoice -->
<div class="modal-backdrop no-print" id="paymentFormModal">
  <div class="modal-dialog" style="max-width:500px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title">Catat Pembayaran Invoice</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="payf_subtitle">Catat penerimaan transfer / cash dari pelanggan.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('paymentFormModal')">✕</button>
    </div>
    <form id="paymentForm" onsubmit="submitBillingPayment(event)">
      <div class="modal-body">
        <input type="hidden" id="payf_invoice_id">
        <div class="pay-summary-box" id="payf_info_box"></div>
        <div class="form-grid" style="gap:10px;margin-top:10px;">
          <div class="form-group">
            <label>Nominal Dibayar (Rp) *</label>
            <div style="display:flex;gap:6px;">
              <input type="number" id="payf_amount" class="form-control" min="1" step="1" required>
              <button type="button" class="btn btn-outline btn-sm" onclick="fillFullRemainingPayment()" title="Isi penuh sisa tagihan">Lunas</button>
            </div>
          </div>
          <div class="form-group">
            <label>Tanggal Pembayaran *</label>
            <input type="date" id="payf_date" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Metode Pembayaran *</label>
            <select id="payf_method" class="form-control">
              <option value="Transfer Bank">Transfer Bank</option>
              <option value="Virtual Account">Virtual Account</option>
              <option value="QRIS">QRIS</option>
              <option value="Cash">Tunai / Cash</option>
              <option value="Cek/Giro">Cek / Bilyet Giro</option>
            </select>
          </div>
          <div class="form-group">
            <label>No. Referensi / Bukti Mutasi</label>
            <input type="text" id="payf_ref" class="form-control" placeholder="cth: TRF-BCA-221226">
          </div>
          <div class="form-group full">
            <label>Catatan Pembayaran</label>
            <input type="text" id="payf_notes" class="form-control" placeholder="Keterangan verifikasi mutasi bank">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('paymentFormModal')">Batal</button>
        <button type="submit" class="btn btn-success">Simpan Pembayaran</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Generate Tagihan Bulanan Massal -->
<div class="modal-backdrop no-print" id="batchInvoiceModal">
  <div class="modal-dialog" style="max-width:480px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title">Generate Invoice Bulanan Massal</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Terbitkan otomatis tagihan bulanan (MRC + PPN) untuk seluruh klien Closing / Aktivasi / Aktif yang belum ditagih pada periode dipilih.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('batchInvoiceModal')">✕</button>
    </div>
    <form id="batchInvoiceForm" onsubmit="submitBatchMonthlyInvoices(event)">
      <div class="modal-body">
        <div class="form-grid" style="gap:10px;">
          <div class="form-group full">
            <label>Periode Tagihan (Bulan) *</label>
            <input type="month" id="batch_period" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Tanggal Terbit *</label>
            <input type="date" id="batch_issue_date" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Tanggal Jatuh Tempo *</label>
            <input type="date" id="batch_due_date" class="form-control" required>
          </div>
          <div class="form-group full">
            <label>Tarif PPN (%)</label>
            <input type="number" id="batch_tax_rate" class="form-control" min="0" max="30" step="0.5" value="11">
          </div>
        </div>
        <div class="alert-box-soft" id="batch_eligible_info" style="margin-top:10px;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('batchInvoiceModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Terbitkan Massal Sekarang</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Provision Akun Portal Pelanggan (1-Klik dari Workspace) -->
<div class="modal-backdrop no-print" id="portalProvisionModal">
  <div class="modal-dialog" style="max-width:520px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title" id="ppModalTitle">Kelola Akun Portal Pelanggan</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="ppModalSub">Atur kredensial login khusus klien untuk mengakses progres aktivasi, invoice, dan tiket bantuan.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('portalProvisionModal')">✕</button>
    </div>
    <form id="portalProvisionForm" onsubmit="submitPortalProvisionForm(event)">
      <div class="modal-body">
        <input type="hidden" id="pp_customer_id">
        <div class="alert-box-soft" id="pp_status_banner" style="margin-bottom:12px;"></div>
        <div class="form-grid" style="gap:10px;">
          <div class="form-group">
            <label>Username Login Portal *</label>
            <input type="text" id="pp_username" class="form-control" required pattern="[a-z0-9._\-]{3,32}" placeholder="cth: klien.indomart" oninput="updatePortalSharePreview()">
          </div>
          <div class="form-group">
            <label id="pp_password_lbl">Password Login *</label>
            <div style="display:flex;gap:6px;">
              <input type="text" id="pp_password" class="form-control" placeholder="Min. 4 karakter" oninput="updatePortalSharePreview()">
              <button type="button" class="btn btn-outline btn-sm" onclick="generatePortalPassword()" title="Buat password acak">🎲 Acak</button>
            </div>
          </div>
          <div class="form-group full">
            <label>Nama Tampilan Portal</label>
            <input type="text" id="pp_full_name" class="form-control" placeholder="cth: Portal Resmi Indomart">
          </div>
          <div class="form-group full" style="margin-bottom:0;">
            <label style="display:flex;align-items:center;gap:8px;padding:9px 11px;background:#f8fafc;border:1px solid var(--border);border-radius:8px;font-size:12.5px;font-weight:600;cursor:pointer;margin:0;">
              <input type="checkbox" id="pp_is_active" checked>
              Akun Portal Aktif (Pelanggan Diizinkan Login)
            </label>
          </div>
        </div>
        <div id="pp_share_box" class="portal-share-box" style="display:none;"></div>
      </div>
      <div class="modal-footer" style="justify-content:space-between;flex-wrap:wrap;gap:8px;">
        <div style="display:flex;gap:6px;">
          <button type="button" class="btn btn-outline btn-sm" onclick="copyPortalInviteText()">📋 Salin Akses</button>
          <button type="button" class="btn btn-success btn-sm" onclick="sendPortalInviteWa()">💬 Kirim via WA</button>
        </div>
        <div style="display:flex;gap:8px;">
          <button type="button" class="btn btn-outline" onclick="closeModal('portalProvisionModal')">Tutup</button>
          <button type="submit" class="btn btn-primary">Simpan Akun Portal</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Konfirmasi Pembayaran oleh Pelanggan -->
<div class="modal-backdrop no-print" id="portalPayConfirmModal">
  <div class="modal-dialog" style="max-width:520px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title">Konfirmasi Pembayaran Invoice</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="pconf_subtitle">Kirim informasi transfer agar segera diverifikasi oleh Tim Finance.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('portalPayConfirmModal')">✕</button>
    </div>
    <form id="portalPayConfirmForm" onsubmit="submitPortalPaymentConfirmation(event)">
      <div class="modal-body">
        <input type="hidden" id="pconf_invoice_id">
        <input type="hidden" id="pconf_proof_data">
        <div class="pay-summary-box" id="pconf_info_box" style="margin-bottom:10px;"></div>
        <div class="form-grid" style="gap:10px;">
          <div class="form-group">
            <label>Tanggal Transfer *</label>
            <input type="date" id="pconf_date" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Nominal Ditransfer (Rp) *</label>
            <input type="number" id="pconf_amount" class="form-control" min="1" step="1" required>
          </div>
          <div class="form-group">
            <label>Bank / Channel Pengirim *</label>
            <input type="text" id="pconf_bank_from" class="form-control" required placeholder="cth: BCA a.n PT Indomarco">
          </div>
          <div class="form-group">
            <label>Metode Pembayaran</label>
            <select id="pconf_method" class="form-control">
              <option value="Transfer Bank">Transfer Bank</option>
              <option value="Virtual Account">Virtual Account</option>
              <option value="QRIS">QRIS</option>
              <option value="Cek/Giro">Cek / Giro</option>
            </select>
          </div>
          <div class="form-group full">
            <label>Nomor Referensi / Kode Transaksi</label>
            <input type="text" id="pconf_ref" class="form-control" placeholder="cth: TRF-20261223-8821">
          </div>
          <div class="form-group full">
            <label>Unggah Bukti Transfer (Opsional — PNG/JPG/PDF, maks. 1.5 MB)</label>
            <input type="file" id="pconf_file" class="form-control" accept="image/*,application/pdf" onchange="onPortalProofFileChange(this)">
            <small id="pconf_file_info" style="color:var(--text-muted);font-size:11px;"></small>
          </div>
          <div class="form-group full" style="margin-bottom:0;">
            <label>Catatan Tambahan</label>
            <input type="text" id="pconf_notes" class="form-control" placeholder="Keterangan tambahan untuk tim Finance">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('portalPayConfirmModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Kirim Konfirmasi Pembayaran</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Buat Tiket Bantuan Pelanggan -->
<div class="modal-backdrop no-print" id="portalTicketModal">
  <div class="modal-dialog" style="max-width:520px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title">Buat Tiket Bantuan &amp; Layanan</h3>
        <div style="font-size:11.5px;color:var(--text-muted);">Laporkan kendala koneksi ke Tim NOC, ajukan upgrade bandwidth, atau konsultasi tagihan.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('portalTicketModal')">✕</button>
    </div>
    <form id="portalTicketForm" onsubmit="submitPortalTicketForm(event)">
      <div class="modal-body">
        <div class="form-grid" style="gap:10px;">
          <div class="form-group">
            <label>Kategori Layanan *</label>
            <select id="ptkt_category" class="form-control">
              <option value="Gangguan Jaringan / NOC">Gangguan Jaringan / NOC</option>
              <option value="Upgrade Bandwidth">Upgrade / Penambahan Bandwidth</option>
              <option value="Tagihan & Faktur">Tagihan &amp; Faktur Pajak</option>
              <option value="Administrasi & Kontrak">Administrasi &amp; Kontrak</option>
            </select>
          </div>
          <div class="form-group">
            <label>Tingkat Prioritas *</label>
            <select id="ptkt_priority" class="form-control">
              <option value="normal">Normal</option>
              <option value="tinggi">Tinggi (Perlu Prioritas)</option>
              <option value="kritis">Kritis (Koneksi Terputus / Down)</option>
            </select>
          </div>
          <div class="form-group full">
            <label>Subjek / Judul Permintaan *</label>
            <input type="text" id="ptkt_subject" class="form-control" required placeholder="cth: Permintaan Upgrade 300 Mbps ke 500 Mbps / Latency Meningkat">
          </div>
          <div class="form-group full" style="margin-bottom:0;">
            <label>Detail Keluhan atau Kebutuhan *</label>
            <textarea id="ptkt_desc" class="form-control" rows="4" required placeholder="Jelaskan kondisi jaringan, waktu kejadian, atau kapasitas yang dibutuhkan..."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('portalTicketModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Kirim Tiket Sekarang</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Tanggapi Tiket Pelanggan (Staff) -->
<div class="modal-backdrop no-print" id="staffTicketReplyModal">
  <div class="modal-dialog" style="max-width:540px;">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title" id="stkt_title">Tanggapi Tiket Pelanggan</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="stkt_sub">-</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('staffTicketReplyModal')">✕</button>
    </div>
    <form id="staffTicketReplyForm" onsubmit="submitStaffTicketReply(event)">
      <div class="modal-body">
        <input type="hidden" id="stkt_id">
        <div class="pay-summary-box" id="stkt_detail_box" style="margin-bottom:10px;"></div>
        <div class="form-group" style="margin-bottom:10px;">
          <label>Ubah Status Tiket *</label>
          <select id="stkt_status" class="form-control">
            <option value="open">Open (Menunggu Penanganan)</option>
            <option value="in_progress">Diproses Tim</option>
            <option value="resolved">Selesai (Resolved)</option>
            <option value="closed">Ditutup (Closed)</option>
          </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label>Balasan / Catatan Resmi untuk Pelanggan *</label>
          <textarea id="stkt_reply" class="form-control" rows="4" required placeholder="Tulis hasil pengecekan NOC, jadwal kunjungan, atau solusi resmi yang akan dibaca pelanggan..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('staffTicketReplyModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan &amp; Kirim Balasan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Preview Bukti Transfer -->
<div class="modal-backdrop no-print" id="proofPreviewModal">
  <div class="modal-dialog" style="max-width:680px;">
    <div class="modal-header">
      <h3 class="card-title" id="proofModalTitle">Bukti Transfer Pelanggan</h3>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('proofPreviewModal')">✕</button>
    </div>
    <div class="modal-body" id="proofModalBody" style="text-align:center;background:#f8fafc;"></div>
  </div>
</div>

<!-- Modal: Surat Perubahan Paket Cerdas (Upgrade / Downgrade) -->
<div class="modal-backdrop no-print" id="serviceChangeModal">
  <div class="modal-dialog wide">
    <div class="modal-header modal-header-accent">
      <div>
        <h3 class="card-title" id="scModalTitle">🔄 Surat Perubahan Paket (Upgrade / Downgrade)</h3>
        <div style="font-size:11.5px;color:var(--text-muted);" id="scModalSub">Deteksi otomatis Upgrade vs Downgrade, kalkulasi selisih biaya bulanan + PPN 11%, dan hitung prorata bulan berjalan secara cerdas.</div>
      </div>
      <button class="btn btn-ghost btn-sm" type="button" onclick="closeModal('serviceChangeModal')">✕</button>
    </div>
    <form id="serviceChangeForm" onsubmit="submitServiceChangeForm(event)">
      <div class="modal-body">
        <div class="form-grid" style="gap:10px;margin-bottom:10px;">
          <div class="form-group">
            <label>Pelanggan / Perusahaan *</label>
            <select id="sc_customer_id" class="form-control" required onchange="onScCustomerChange()"></select>
          </div>
          <div class="form-group">
            <label>Jenis Perubahan</label>
            <select id="sc_change_mode" class="form-control" onchange="recalcServiceChangePreview()">
              <option value="auto">🤖 Otomatis (Deteksi Bandwidth &amp; Harga)</option>
              <option value="upgrade">📈 Paksa Kategori: UPGRADE Paket</option>
              <option value="downgrade">📉 Paksa Kategori: DOWNGRADE Paket</option>
            </select>
          </div>
        </div>

        <div id="sc_old_summary" class="sc-summary-box"></div>

        <div class="form-grid" style="gap:10px;margin-top:10px;">
          <div class="form-group">
            <label>Pilih Paket Baru (Dari Katalog) *</label>
            <select id="sc_new_package_id" class="form-control" onchange="onScPackageChange()"></select>
          </div>
          <div class="form-group">
            <label>Nama Paket Tercetak di Surat *</label>
            <input type="text" id="sc_new_package_name" class="form-control" required placeholder="cth: Dedicated Enterprise 300 Mbps" oninput="recalcServiceChangePreview()">
          </div>
          <div class="form-group">
            <label>Bandwidth Baru (Mbps) *</label>
            <input type="number" id="sc_new_bw" class="form-control" min="1" step="1" required oninput="recalcServiceChangePreview()">
          </div>
          <div class="form-group">
            <label>Harga Bulanan / MRC Baru (Rp, DPP) *</label>
            <input type="number" id="sc_new_mrc" class="form-control" min="0" step="1" required oninput="recalcServiceChangePreview()">
          </div>
          <div class="form-group">
            <label>Diskon (%)</label>
            <input type="number" id="sc_new_disc" class="form-control" min="0" max="50" step="0.5" value="0" oninput="recalcServiceChangePreview()">
          </div>
          <div class="form-group">
            <label>Masa Kontrak Baru (Bulan)</label>
            <input type="number" id="sc_new_contract" class="form-control" min="1" max="60" value="12" oninput="recalcServiceChangePreview()">
          </div>
          <div class="form-group">
            <label>Tanggal Efektif Perubahan *</label>
            <input type="date" id="sc_effective_date" class="form-control" required onchange="recalcServiceChangePreview()">
          </div>
          <div class="form-group">
            <label>Biaya Migrasi / Perangkat (Rp, Opsional)</label>
            <input type="number" id="sc_migration_fee" class="form-control" min="0" step="1" value="0" oninput="recalcServiceChangePreview()">
          </div>
        </div>

        <div style="display:flex;gap:14px;flex-wrap:wrap;margin-top:8px;">
          <label style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;cursor:pointer;">
            <input type="checkbox" id="sc_prorate_enabled" checked onchange="recalcServiceChangePreview()">
            Hitung Prorata Otomatis Bulan Berjalan
          </label>
          <label style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;cursor:pointer;" id="sc_penalty_wrap">
            <input type="checkbox" id="sc_penalty_waived" checked onchange="recalcServiceChangePreview()">
            Bebas Biaya Penalti Administrasi (Downgrade Disetujui)
          </label>
        </div>

        <div class="form-group" style="margin-top:10px;margin-bottom:8px;">
          <label>Alasan / Konteks Perubahan Paket</label>
          <input type="text" id="sc_reason" class="form-control" placeholder="cth: Permintaan pelanggan peningkatan kapasitas untuk cabang & CCTV cloud.">
          <div class="otc-presets">
            <button type="button" class="otc-preset-chip" onclick="applyScReasonPreset('upgrade')">📈 Preset Alasan Upgrade</button>
            <button type="button" class="otc-preset-chip" onclick="applyScReasonPreset('downgrade')">📉 Preset Alasan Downgrade</button>
            <button type="button" class="otc-preset-chip" onclick="applyScReasonPreset('ticket')">🎫 Penyelarasan Tiket Klien</button>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:10px;">
          <label>Catatan Tambahan Addendum (Opsional)</label>
          <textarea id="sc_notes" class="form-control" rows="2" placeholder="cth: Perangkat mikrotik/ONT eksisting tidak perlu diganti."></textarea>
        </div>

        <div id="sc_live_diff_box" class="sc-diff-box"></div>

        <label id="sc_apply_wrap" style="display:flex;align-items:center;gap:8px;padding:9px 11px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;margin-top:10px;margin-bottom:0;color:#1e40af;">
          <input type="checkbox" id="sc_apply_customer">
          Langsung terapkan paket &amp; bandwidth baru ke Profil Pelanggan setelah surat terbit
        </label>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('serviceChangeModal')">Batal</button>
        <button type="submit" class="btn btn-primary" id="sc_submit_btn">📄 Terbitkan Surat Perubahan Paket →</button>
      </div>
    </form>
  </div>
</div>

<!-- Print Root (Hidden on screen, visible on print) -->
<div class="print-only-root" id="printRoot"></div>

<!-- Toast Container -->
<div class="toast-container no-print" id="toastContainer"></div>

<script>window.__LETTER_LOGO_VER = <?= (int)(@filemtime(__DIR__ . '/assets/img/viruzs-logo.png') ?: time()) ?>;</script>
<script src="assets/js/app.js?v=<?= $jsVer ?>"></script>
</body>
</html>
