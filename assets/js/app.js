const STAGES = [
  { key: 'prospek', aliases: ['prospek', 'kualifikasi'], label: '1. Pengantar & Prospek', full: 'Surat Pengantar & Profil Perusahaan', desc: 'Surat Pengantar & List Harga', color: '#0284c7' },
  { key: 'survei', aliases: ['survei'], label: '2. Survei Lokasi', full: 'Survei Lokasi & GPS', desc: 'Tugas Survei, GPS & Hasil BHS', color: '#d97706' },
  { key: 'penawaran', aliases: ['penawaran', 'closing'], label: '3. Penawaran & Closing', full: 'Penawaran Final & Kontrak', desc: 'Penawaran SPH, PO & Kontrak PKS', color: '#7c3aed' },
  { key: 'aktif', aliases: ['aktivasi', 'aktif'], label: '4. Aktivasi & Aktif', full: 'Aktivasi NOC, BAST & Billing', desc: 'SPK-AKT, Uji NOC, BAST & Invoice', color: '#059669' },
];

function normalizeSimpleStage(stage) {
  if (stage === 'batal') return 'batal';
  const found = STAGES.find((s) => s.key === stage || (s.aliases && s.aliases.includes(stage)));
  return found ? found.key : 'prospek';
}

const LETTER_TYPES = [
  { key: 'intro', code: 'SPK-PNW', label: 'Surat Pengantar & Profil Perusahaan', stageHint: 'Prospek' },
  { key: 'pricelist', code: 'LST-HRG', label: 'Penawaran List Harga Resmi', stageHint: 'Penawaran' },
  { key: 'survey_request', code: 'ST-SRV', label: 'Surat Permohonan / Tugas Survei', stageHint: 'Survei' },
  { key: 'survey_result', code: 'BHS', label: 'Berita Hasil Survei Teknis', stageHint: 'Survei' },
  { key: 'quotation', code: 'SPH', label: 'Surat Penawaran Harga Resmi', stageHint: 'Penawaran' },
  { key: 'pks', code: 'PKS', label: 'Perjanjian Kerja Sama (Kontrak)', stageHint: 'Closing' },
  { key: 'spk_activation', code: 'SPK-AKT', label: 'SPK Instalasi & Aktivasi NOC', stageHint: 'Aktivasi' },
  { key: 'bast', code: 'BAST', label: 'Berita Acara Serah Terima (BAST)', stageHint: 'Closing Aktivasi' },
  { key: 'invoice', code: 'INV', label: 'Proforma Invoice / Tagihan Awal', stageHint: 'Billing' },
  { key: 'service_change', code: 'ADD-UBH', label: 'Surat Perubahan Paket (Upgrade / Downgrade)', stageHint: 'Perubahan Layanan' },
];

const state = {
  user: null,
  dbInfo: null,
  salesUsers: [],
  usersList: [],
  usersCustomers: [],
  auditLogs: [],
  view: 'dashboard',
  segmentFilter: 'Semua',
  searchQuery: '',
  pipelineMode: 'table',
  settings: {},
  defaultSegmentPitches: {},
  packages: [],
  coverages: [],
  customers: [],
  activities: [],
  letters: [],
  directory: [],
  billingInvoices: [],
  billingPayments: [],
  billingCustomers: [],
  portalAccounts: [],
  customerTickets: [],
  paymentConfirmations: [],
  selectedCustomerId: null,
  detailTab: 'overview',
  portal: {
    tab: 'overview',
  },
  ticketsFilter: {
    status: 'all',
    search: '',
  },
  billing: {
    tab: 'invoices',
    statusFilter: 'all',
    periodFilter: 'all',
    search: '',
    reportPeriod: 'all',
  },
  calc: {
    segment: 'Sekolah',
    scale: 500,
    profile: 'standard',
    coverageId: '',
    name: '',
    lat: '',
    lng: '',
    discount: 0,
    contractMonths: 12,
    packageOverrideId: '',
    needIp: true,
    needWifi: false,
    needBackup: false,
    otcMode: 'auto',
    cableMeters: 150,
    otcRate: 15000,
  },
  finder: {
    subView: 'directory',
    city: 'Semua',
    status: 'all',
    localSearch: '',
    sort: 'newest',
    selectedIds: [],
    editId: '',
  },
  pkgView: {
    mode: 'table',
    sort: 'speed_asc',
    localSearch: '',
  },
  pricelistPage: {
    customerId: null,
    manualCompany: '',
    manualPic: '',
    subject: '',
    letterDate: new Date().toISOString().slice(0, 10),
    validUntil: new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
    discountPct: 0,
    includePpn: true,
    otcMode: 'package',
    otcFlat: 2500000,
    otcRatePerM: 15000,
    otcFreeM: 50,
    otcEstM: 150,
    showOtcPpn: true,
    customOtcMap: {},
    notes: '',
    selectedPkgIds: null,
    previewHtml: '',
    previewNumber: '',
    previewSubject: '',
    previewRecipientCompany: '',
  },
  pipeline: {
    priority: 'Semua',
    sales: 'Semua',
    city: 'Semua',
    stage: 'Semua',
    followup: 'Semua',
    surveyOnly: false,
    localSearch: '',
    sort: 'deal_score',
    selectedIds: [],
    activeCustomerId: null,
  },
  studio: {
    customerId: null,
    letterType: 'quotation',
    letterDate: new Date().toISOString().slice(0, 10),
    validUntil: new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10),
    packageId: '',
    bandwidth: '',
    mrc: '',
    otc: '',
    discount: '',
    contractMonths: '',
    customNotes: '',
    editable: false,
    zoom: 'auto',
    preview: null,
  },
  activeArchiveLetterId: null,
};

// Utilities
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[m]));

const rp = (n) => 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');

function hasCoords(lat, lng) {
  return lat !== null && lat !== undefined && lat !== '' && lng !== null && lng !== undefined && lng !== '' && !Number.isNaN(Number(lat)) && !Number.isNaN(Number(lng));
}

function formatCoord(lat, lng) {
  if (!hasCoords(lat, lng)) return '';
  return `${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}`;
}

function mapsPinUrl(lat, lng) {
  return `https://www.google.com/maps?q=${encodeURIComponent(`${Number(lat)},${Number(lng)}`)}`;
}

function mapsRouteUrl(lat1, lng1, lat2, lng2) {
  return `https://www.google.com/maps/dir/${encodeURIComponent(`${Number(lat1)},${Number(lng1)}`)}/${encodeURIComponent(`${Number(lat2)},${Number(lng2)}`)}`;
}

function haversineMeters(lat1, lng1, lat2, lng2) {
  if (!hasCoords(lat1, lng1) || !hasCoords(lat2, lng2)) return null;
  const R = 6371000;
  const toRad = (deg) => (Number(deg) * Math.PI) / 180;
  const dLat = toRad(Number(lat2) - Number(lat1));
  const dLng = toRad(Number(lng2) - Number(lng1));
  const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
  return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a))));
}

function formatDistanceLabel(m) {
  if (m === null || m === undefined) return '';
  return m >= 1000 ? `${(m / 1000).toFixed(2)} km` : `${m} m`;
}

function findNearestCoverage(lat, lng) {
  if (!hasCoords(lat, lng)) return null;
  let best = null;
  for (const cov of state.coverages) {
    const dist = haversineMeters(lat, lng, cov.latitude, cov.longitude);
    if (dist !== null && (!best || dist < best.distanceMeters)) {
      best = { coverage: cov, distanceMeters: dist };
    }
  }
  return best;
}

function handleCoordPairInput(latEl, lngEl, onUpdated = null, sourceEl = null) {
  if (!latEl || !lngEl) return;
  const activeEl = sourceEl || latEl;
  const raw = String(activeEl.value || '').trim();
  const match = raw.match(/^\s*(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)\s*$/);
  if (match) {
    latEl.value = Number(match[1]).toFixed(6);
    lngEl.value = Number(match[2]).toFixed(6);
    toast('Koordinat "lat, lng" otomatis dipisahkan.');
  }
  if (typeof onUpdated === 'function') onUpdated();
}

function fillCurrentGps(latId, lngId, onUpdated = null) {
  if (!navigator.geolocation) {
    return toast('Browser tidak mendukung GPS / Geolocation.', 'error');
  }
  toast('Mengambil titik koordinat GPS perangkat...');
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      const latEl = document.getElementById(latId);
      const lngEl = document.getElementById(lngId);
      if (latEl) latEl.value = pos.coords.latitude.toFixed(6);
      if (lngEl) lngEl.value = pos.coords.longitude.toFixed(6);
      toast('Koordinat GPS berhasil diambil!');
      if (typeof onUpdated === 'function') onUpdated();
    },
    (err) => toast('Gagal mengambil GPS: ' + (err.message || 'Izin lokasi ditolak'), 'error'),
    { enableHighAccuracy: true, timeout: 8000 }
  );
}
window.fillCurrentGps = fillCurrentGps;

function segmentBadge(seg) {
  if (seg === 'Sekolah') return '<span class="badge seg-sekolah">Sekolah</span>';
  if (seg === 'Hotel') return '<span class="badge seg-hotel">Hotel</span>';
  if (seg === 'Mitra Reseller') return '<span class="badge seg-reseller">Mitra Reseller</span>';
  if (seg === 'POP') return '<span class="badge seg-pop">POP</span>';
  return '<span class="badge seg-perusahaan">Perusahaan Swasta</span>';
}

function stageBadge(stage) {
  if (stage === 'batal') return '<span class="badge stage-batal">Batal</span>';
  if (stage === 'aktivasi') return '<span class="badge stage-aktivasi">4. Proses Aktivasi NOC</span>';
  if (stage === 'aktif') return '<span class="badge stage-aktif">4. Aktif &amp; BAST</span>';
  const norm = normalizeSimpleStage(stage);
  const s = STAGES.find((x) => x.key === norm);
  const label = s ? s.label : norm;
  return `<span class="badge stage-${esc(norm)}">${esc(label)}</span>`;
}

function toast(msg, type = 'success') {
  const box = document.getElementById('toastContainer');
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.textContent = msg;
  box.appendChild(el);
  setTimeout(() => el.remove(), 3500);
}

function userRole() {
  return state.user?.role || '';
}
function canSeeCostMargin() {
  return ['admin', 'finance'].includes(userRole());
}
function canManagePackages() {
  return ['admin', 'finance'].includes(userRole());
}
function canManageCustomers() {
  return ['admin', 'sales'].includes(userRole());
}
function canActivateNoc() {
  return ['admin', 'noc'].includes(userRole());
}
function canEditSurvey() {
  return ['admin', 'sales', 'noc'].includes(userRole());
}
function canIssueTypeClient(letterType) {
  const r = userRole();
  if (r === 'admin') return true;
  if (r === 'sales') return ['intro', 'pricelist', 'survey_request', 'quotation', 'pks', 'service_change'].includes(letterType);
  if (r === 'noc') return ['survey_request', 'survey_result', 'spk_activation', 'bast', 'service_change'].includes(letterType);
  if (r === 'finance') return ['invoice', 'pricelist', 'pks', 'service_change'].includes(letterType);
  return false;
}

function showLoginScreen() {
  const ls = document.getElementById('loginScreen');
  const app = document.getElementById('appShell');
  if (ls) ls.style.display = 'flex';
  if (app) app.style.display = 'none';
}

function showAppShell() {
  const ls = document.getElementById('loginScreen');
  const app = document.getElementById('appShell');
  if (ls) ls.style.display = 'none';
  if (app) app.style.display = 'flex';
}

function toggleLoginPasswordVisibility() {
  const pw = document.getElementById('login_password');
  const btn = document.getElementById('btnToggleLoginPw');
  if (!pw) return;
  const show = pw.type === 'password';
  pw.type = show ? 'text' : 'password';
  if (btn) {
    btn.innerHTML = show
      ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
      : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  }
}
window.toggleLoginPasswordVisibility = toggleLoginPasswordVisibility;

function fillDemoLogin(username, password) {
  const uEl = document.getElementById('login_username');
  const pEl = document.getElementById('login_password');
  const errEl = document.getElementById('loginError');
  if (uEl) uEl.value = username;
  if (pEl) pEl.value = password;
  if (errEl) errEl.style.display = 'none';
}
window.fillDemoLogin = fillDemoLogin;

async function submitLoginForm(e) {
  e.preventDefault();
  const errEl = document.getElementById('loginError');
  const btn = document.getElementById('btnLoginSubmit');
  if (errEl) errEl.style.display = 'none';
  const username = document.getElementById('login_username')?.value.trim() || '';
  const password = document.getElementById('login_password')?.value || '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<span>Memverifikasi...</span>';
  }
  try {
    const res = await api('login', { username, password });
    state.user = res.user;
    showAppShell();
    // Pick smart initial view per role
    if (state.user?.role === 'noc') {
      state.view = 'finder';
      state.finder.subView = 'survei';
    } else {
      state.view = 'dashboard';
    }
    await reloadData(false);
    switchView(state.view);
    toast(`Selamat datang, ${state.user.full_name}!`);
  } catch (err) {
    if (errEl) {
      errEl.textContent = err.message || 'Gagal login.';
      errEl.style.display = 'block';
    } else {
      toast(err.message, 'error');
    }
  } finally {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<span>Masuk ke Portal</span><span aria-hidden="true">→</span>';
    }
  }
}
window.submitLoginForm = submitLoginForm;

async function logoutUser() {
  try {
    await api('logout', {});
  } catch (_) {}
  state.user = null;
  state.customers = [];
  state.letters = [];
  state.activities = [];
  state.directory = [];
  state.pipeline.activeCustomerId = null;
  state.selectedCustomerId = null;
  showLoginScreen();
  const pEl = document.getElementById('login_password');
  if (pEl) pEl.value = '';
}
window.logoutUser = logoutUser;

function applyRoleUiRestrictions() {
  const role = userRole();
  const u = state.user;
  if (!u) return;

  const initials = (u.full_name || u.username || 'US')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0].toUpperCase())
    .join('') || 'US';

  const setElText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  setElText('sidebarUserAvatar', initials);
  setElText('sidebarUserName', u.full_name || u.username);
  const roleBadge = document.getElementById('sidebarUserRole');
  if (roleBadge) {
    roleBadge.textContent = u.role_label || role.toUpperCase();
  }

  const brandBox = document.querySelector('.sidebar-brand');
  if (brandBox) {
    const canEditBrand = role === 'admin';
    brandBox.style.cursor = canEditBrand ? 'pointer' : 'default';
    brandBox.onclick = canEditBrand ? () => openBrandLogoModal() : null;
    const hint = brandBox.querySelector('.brand-edit-hint');
    if (hint) hint.style.display = canEditBrand ? 'inline-block' : 'none';
  }

  const showEl = (sel, visible) => {
    const el = typeof sel === 'string' ? document.querySelector(sel) : sel;
    if (el) el.style.display = visible ? '' : 'none';
  };

  // Topbar role controls
  showEl('#btnOpenCsvModal', ['admin', 'sales'].includes(role));
  showEl('#btnNewCustomer', ['admin', 'sales'].includes(role));
  showEl('#globalSegmentFilter', role !== 'pelanggan');
  showEl('.search-box', role !== 'pelanggan');

  // Sidebar menu visibility by role
  const isPortal = role === 'pelanggan';
  setElText('navMainSectionLabel', isPortal ? 'Portal Pelanggan' : 'Menu Utama');
  showEl('#navDashboardBtn', !isPortal);
  showEl('#portalNavGroup', isPortal);

  const navGroup = document.querySelector('.nav-group');
  showEl(navGroup, ['admin', 'sales', 'noc', 'finance'].includes(role));
  showEl('[data-finder-sub="directory"]', ['admin', 'sales'].includes(role));
  showEl('[data-finder-sub="prospek"]', ['admin', 'sales'].includes(role));
  showEl('[data-finder-sub="survei"]', ['admin', 'sales', 'noc'].includes(role));
  showEl('[data-finder-sub="penawaran"]', ['admin', 'sales', 'noc', 'finance'].includes(role));
  showEl('[data-finder-sub="aktif"]', ['admin', 'sales', 'noc', 'finance'].includes(role));
  showEl('[data-view="packages"]', ['admin', 'sales', 'finance'].includes(role));
  showEl('#navPricelistBtn', ['admin', 'sales', 'finance'].includes(role));
  showEl('#navBillingBtn', ['admin', 'finance'].includes(role));
  showEl('#navTicketsBtn', ['admin', 'sales', 'noc', 'finance'].includes(role));
  showEl('#navUsersBtn', role === 'admin');

  const footEl = document.getElementById('sidebarFooterNote');
  if (footEl) {
    footEl.innerHTML = isPortal
      ? '<div>Layanan Pelanggan Resmi:</div><div style="color:#fff;font-weight:600;margin-top:2px;">NOC 24/7 &bull; SLA Monitoring &bull; Billing</div>'
      : '<div>Segmen Target:</div><div style="color:#fff;font-weight:600;margin-top:2px;">Sekolah • Hotel • Perusahaan • Mitra Reseller • POP</div>';
  }
}

async function initAuthAndBootstrap() {
  try {
    const me = await api('me');
    if (!me.authenticated || !me.user) {
      showLoginScreen();
      return;
    }
    state.user = me.user;
    showAppShell();
    if (state.user?.role === 'noc') {
      state.view = 'finder';
      state.finder.subView = 'survei';
    } else {
      state.view = 'dashboard';
    }
    await reloadData(false);
    switchView(state.view);
  } catch (err) {
    showLoginScreen();
  }
}

async function api(action, body = null) {
  const opts = body !== null
    ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }
    : { method: 'GET' };
  const res = await fetch(`api.php?action=${encodeURIComponent(action)}`, opts);
  const data = await res.json();
  if (res.status === 401 && data.auth_required) {
    showLoginScreen();
    throw new Error(data.error || 'Sesi berakhir. Silakan login kembali.');
  }
  if (!res.ok || data.error) {
    throw new Error(data.error || 'Terjadi kesalahan server');
  }
  return data;
}

async function reloadData(keepView = true) {
  const data = await api('bootstrap');
  state.user = data.user || state.user;
  state.dbInfo = data.db_info || state.dbInfo;
  state.salesUsers = data.sales_users || [];
  state.settings = data.settings || {};
  state.defaultSegmentPitches = data.default_segment_pitches || {};
  state.packages = data.packages || [];
  state.coverages = data.coverages || [];
  state.customers = data.customers || [];
  state.activities = data.activities || [];
  state.letters = data.letters || [];
  state.directory = data.directory || [];
  state.billingInvoices = data.billing_invoices || [];
  state.billingPayments = data.billing_payments || [];
  state.billingCustomers = data.billing_customers || [];
  state.portalAccounts = data.portal_accounts || [];
  state.customerTickets = data.customer_tickets || [];
  state.paymentConfirmations = data.payment_confirmations || [];

  const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  setText('sidebarBrandName', state.settings.company_name || 'VIRUZS');
  setText('sidebarBrandCode', state.settings.brand_code || 'VGC');
  applySidebarBrandingUI();
  applyRoleUiRestrictions();
  setText('navDirectoryCount', state.directory.filter((d) => !Number(d.is_imported)).length);
  setText('navPipelineCount', state.customers.filter((c) => !['aktif', 'batal'].includes(c.stage)).length);
  setText('navPackageCount', state.packages.length);
  setText('navPricelistCount', state.letters.filter((l) => l.letter_type === 'pricelist').length);
  const unpaidInvCount = state.billingInvoices.filter((inv) => ['unpaid', 'partial', 'overdue'].includes(inv.status)).length;
  const pendingConfCount = state.paymentConfirmations.filter((p) => p.status === 'pending').length;
  setText('navBillingUnpaidCount', unpaidInvCount + pendingConfCount);
  const openTicketsCount = state.customerTickets.filter((t) => ['open', 'in_progress'].includes(t.status)).length;
  setText('navTicketsOpenCount', openTicketsCount);
  setText('navPortalUnpaidCount', unpaidInvCount);
  setText('navPortalDocsCount', state.letters.length);
  setText('navPortalTicketsCount', openTicketsCount);
  updateSidebarSubmenuCounts();

  if (userRole() === 'admin' && state.view === 'users') {
    const uRes = await api('list_users');
    state.usersList = uRes.users || [];
    state.usersCustomers = uRes.customers || [];
    state.auditLogs = uRes.audit_logs || [];
    state.dbInfo = uRes.db_info || state.dbInfo;
    setText('navUsersCount', state.usersList.length);
  }

  if (!state.studio.customerId && state.customers.length > 0) {
    state.studio.customerId = state.customers[0].id;
  }

  if (keepView) renderView();
}

let brandPreviewBgMode = 'dark';

function parseCssRgb(colorStr) {
  const m = String(colorStr || '').match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/i);
  if (!m) return null;
  const a = m[4] === undefined ? 1 : Number(m[4]);
  if (a <= 0.05) return null;
  return { r: Number(m[1]), g: Number(m[2]), b: Number(m[3]), a };
}

function isElementBackgroundDark(el) {
  let cur = el;
  while (cur && cur.nodeType === 1) {
    const rgb = parseCssRgb(getComputedStyle(cur).backgroundColor);
    if (rgb) {
      const lum = (0.2126 * rgb.r + 0.7152 * rgb.g + 0.0722 * rgb.b) / 255;
      return lum < 0.5;
    }
    cur = cur.parentElement;
  }
  return false;
}

function inspectLogoPixelStats(imgEl) {
  const w = Math.min(180, Math.max(1, imgEl.naturalWidth || 120));
  const h = Math.min(90, Math.max(1, Math.round(w * ((imgEl.naturalHeight || 40) / Math.max(1, imgEl.naturalWidth || 120)))));
  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext('2d', { willReadFrequently: true });
  ctx.drawImage(imgEl, 0, 0, w, h);
  const { data } = ctx.getImageData(0, 0, w, h);

  let transparentCount = 0;
  let fgLumSum = 0;
  let fgCount = 0;
  const corners = [
    0,
    (w - 1) * 4,
    ((h - 1) * w) * 4,
    ((h - 1) * w + (w - 1)) * 4,
  ];
  let cornerOpaqueWhite = 0;
  corners.forEach((idx) => {
    if (data[idx + 3] > 235 && data[idx] > 232 && data[idx + 1] > 232 && data[idx + 2] > 232) {
      cornerOpaqueWhite += 1;
    }
  });

  for (let i = 0; i < data.length; i += 4) {
    const a = data[i + 3];
    if (a < 200) {
      transparentCount += 1;
      continue;
    }
    const r = data[i];
    const g = data[i + 1];
    const b = data[i + 2];
    const isNearWhite = r > 238 && g > 238 && b > 238;
    if (cornerOpaqueWhite >= 3 && isNearWhite) continue;
    fgLumSum += (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;
    fgCount += 1;
  }

  return {
    hasTransparency: transparentCount > (w * h * 0.04),
    hasSolidWhiteBg: transparentCount <= (w * h * 0.04) && cornerOpaqueWhite >= 3,
    avgFgLum: fgCount > 0 ? fgLumSum / fgCount : 0.2,
  };
}

function stripSolidWhiteBackgroundDataUrl(dataUrl) {
  return new Promise((resolve) => {
    const img = new Image();
    img.onload = () => {
      try {
        const stats = inspectLogoPixelStats(img);
        if (!stats.hasSolidWhiteBg) {
          resolve(dataUrl);
          return;
        }
        const maxW = 640;
        const scale = img.naturalWidth > maxW ? (maxW / img.naturalWidth) : 1;
        const w = Math.max(1, Math.round(img.naturalWidth * scale));
        const h = Math.max(1, Math.round(img.naturalHeight * scale));
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(img, 0, 0, w, h);
        const imgData = ctx.getImageData(0, 0, w, h);
        const px = imgData.data;
        for (let i = 0; i < px.length; i += 4) {
          const r = px[i];
          const g = px[i + 1];
          const b = px[i + 2];
          const minCh = Math.min(r, g, b);
          const maxCh = Math.max(r, g, b);
          const sat = maxCh - minCh;
          if (minCh >= 242 && sat <= 18) {
            px[i + 3] = 0;
          } else if (minCh >= 218 && sat <= 24) {
            const fade = (242 - minCh) / 24;
            px[i + 3] = Math.round(px[i + 3] * Math.max(0, Math.min(1, fade)));
          }
        }
        ctx.putImageData(imgData, 0, 0);
        resolve(canvas.toDataURL('image/png'));
      } catch (_) {
        resolve(dataUrl);
      }
    };
    img.onerror = () => resolve(dataUrl);
    img.src = dataUrl;
  });
}

function adaptLogoContrastForContainer(imgEl, containerEl) {
  if (!imgEl || !imgEl.getAttribute('src')) return;
  const apply = () => {
    const darkBg = isElementBackgroundDark(containerEl || imgEl.parentElement);
    imgEl.classList.remove('logo-keep-color', 'logo-invert-dark');
    let avgFgLum = 0.25;
    try {
      const stats = inspectLogoPixelStats(imgEl);
      avgFgLum = stats.avgFgLum;
      // If an older saved logo has a solid white background, strip it transparently on the fly
      if (stats.hasSolidWhiteBg && !imgEl.dataset.whiteStripped) {
        imgEl.dataset.whiteStripped = '1';
        stripSolidWhiteBackgroundDataUrl(imgEl.src).then((cleanUrl) => {
          if (cleanUrl && cleanUrl !== imgEl.src) imgEl.src = cleanUrl;
        });
        return;
      }
    } catch (_) {
      avgFgLum = 0.25;
    }

    if (darkBg) {
      // On dark background: already-white/bright logos keep original color; dark/colored logos auto-turn pure white
      if (avgFgLum > 0.72) {
        imgEl.classList.add('logo-keep-color');
      }
    } else {
      // On light background: keep original color unless logo itself is pure white, in which case auto-darken
      imgEl.classList.add('logo-keep-color');
      if (avgFgLum > 0.85) {
        imgEl.classList.add('logo-invert-dark');
      }
    }
  };

  imgEl.onload = apply;
  if (imgEl.complete && imgEl.naturalWidth > 0) {
    apply();
  }
}

function getLogoAlignJustify(align) {
  if (align === 'center') return 'center';
  if (align === 'right') return 'flex-end';
  return 'flex-start';
}

function applySidebarBrandingUI() {
  const brandBox = document.querySelector('.sidebar-brand');
  const brandMain = document.getElementById('sidebarBrandMain');
  const logoImg = document.getElementById('sidebarLogoImg');
  const badgeEl = document.getElementById('sidebarBrandCode');
  const textWrap = document.getElementById('sidebarBrandTextWrap');
  const logoData = (state.settings.sidebar_logo_data || '').trim();
  const showText = state.settings.sidebar_show_text === undefined || Number(state.settings.sidebar_show_text) === 1;
  const logoHeight = Math.max(20, Math.min(84, Number(state.settings.sidebar_logo_height || (showText ? 38 : 44))));
  const logoAlign = ['left', 'center', 'right'].includes(state.settings.sidebar_logo_align) ? state.settings.sidebar_logo_align : 'left';
  const offsetX = Math.max(-50, Math.min(50, Number(state.settings.sidebar_logo_offset_x || 0)));
  const offsetY = Math.max(-24, Math.min(24, Number(state.settings.sidebar_logo_offset_y || 0)));

  if (brandMain) {
    brandMain.style.justifyContent = getLogoAlignJustify(logoAlign);
  }
  if (logoImg) {
    delete logoImg.dataset.whiteStripped;
    logoImg.src = logoData;
    logoImg.style.display = logoData ? 'block' : 'none';
    logoImg.style.height = `${logoHeight}px`;
    logoImg.style.transform = `translate(${offsetX}px, ${offsetY}px)`;
    if (logoData) {
      adaptLogoContrastForContainer(logoImg, brandBox);
    }
  }
  const loginImg = document.querySelector('.login-brand-img');
  if (loginImg && logoData) {
    loginImg.src = logoData;
    loginImg.style.height = `${Math.min(54, logoHeight)}px`;
  }
  if (badgeEl) {
    badgeEl.style.display = logoData ? 'none' : 'flex';
  }
  if (textWrap) {
    textWrap.style.display = showText ? 'block' : 'none';
  }
  if (brandBox) {
    brandBox.classList.toggle('logo-only', !showText);
  }
}

function setBrandPreviewBgMode(mode) {
  brandPreviewBgMode = mode === 'light' ? 'light' : 'dark';
  document.getElementById('blBgDarkBtn')?.classList.toggle('active', brandPreviewBgMode === 'dark');
  document.getElementById('blBgLightBtn')?.classList.toggle('active', brandPreviewBgMode === 'light');
  renderBrandLogoPreview();
}
window.setBrandPreviewBgMode = setBrandPreviewBgMode;

function setLogoAlign(align) {
  const clean = ['left', 'center', 'right'].includes(align) ? align : 'left';
  const hidden = document.getElementById('bl_logo_align');
  if (hidden) hidden.value = clean;
  document.querySelectorAll('#bl_align_group .pill-btn').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.align === clean);
  });
  renderBrandLogoPreview();
}
window.setLogoAlign = setLogoAlign;

function stepLogoSize(delta) {
  const slider = document.getElementById('bl_logo_height');
  if (!slider) return;
  const next = Math.max(20, Math.min(84, (Number(slider.value) || 38) + delta));
  slider.value = String(next);
  renderBrandLogoPreview();
}
window.stepLogoSize = stepLogoSize;

function resetLogoSizeAndPos() {
  const showText = Boolean(document.getElementById('bl_show_text')?.checked);
  const hEl = document.getElementById('bl_logo_height');
  const xEl = document.getElementById('bl_offset_x');
  const yEl = document.getElementById('bl_offset_y');
  if (hEl) hEl.value = showText ? '38' : '44';
  if (xEl) xEl.value = '0';
  if (yEl) yEl.value = '0';
  setLogoAlign(showText ? 'left' : 'center');
}
window.resetLogoSizeAndPos = resetLogoSizeAndPos;

function openBrandLogoModal() {
  const showText = state.settings.sidebar_show_text === undefined || Number(state.settings.sidebar_show_text) === 1;
  const h = Math.max(20, Math.min(84, Number(state.settings.sidebar_logo_height || (showText ? 38 : 44))));
  const align = ['left', 'center', 'right'].includes(state.settings.sidebar_logo_align) ? state.settings.sidebar_logo_align : 'left';
  const ox = Math.max(-50, Math.min(50, Number(state.settings.sidebar_logo_offset_x || 0)));
  const oy = Math.max(-24, Math.min(24, Number(state.settings.sidebar_logo_offset_y || 0)));

  document.getElementById('bl_logo_data').value = state.settings.sidebar_logo_data || '';
  document.getElementById('bl_company_name').value = state.settings.company_name || 'VIRUZS';
  document.getElementById('bl_brand_code').value = state.settings.brand_code || 'VGC';
  document.getElementById('bl_show_text').checked = showText;
  document.getElementById('bl_logo_height').value = String(h);
  document.getElementById('bl_offset_x').value = String(ox);
  document.getElementById('bl_offset_y').value = String(oy);
  document.getElementById('bl_logo_align').value = align;
  document.querySelectorAll('#bl_align_group .pill-btn').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.align === align);
  });

  const fileEl = document.getElementById('bl_file_input');
  if (fileEl) fileEl.value = '';
  setBrandPreviewBgMode('dark');
  openModal('brandLogoModal');
}
window.openBrandLogoModal = openBrandLogoModal;

function onBrandLogoFileChange(input) {
  const file = input?.files?.[0];
  if (!file) return;
  if (file.size > 1800000) {
    toast('Ukuran file logo maksimal 1.8 MB.', 'error');
    input.value = '';
    return;
  }
  const reader = new FileReader();
  reader.onload = async () => {
    const raw = String(reader.result || '');
    const isRaster = /^data:image\/(png|jpeg|jpg|webp)/i.test(raw);
    const cleaned = isRaster ? await stripSolidWhiteBackgroundDataUrl(raw) : raw;
    document.getElementById('bl_logo_data').value = cleaned;
    renderBrandLogoPreview();
  };
  reader.readAsDataURL(file);
}
window.onBrandLogoFileChange = onBrandLogoFileChange;

function useOfficialViruzsSidebarLogo() {
  document.getElementById('bl_logo_data').value = 'assets/img/viruzs-logo.png';
  renderBrandLogoPreview();
}
window.useOfficialViruzsSidebarLogo = useOfficialViruzsSidebarLogo;

function clearSidebarLogoImage() {
  document.getElementById('bl_logo_data').value = '';
  const fileEl = document.getElementById('bl_file_input');
  if (fileEl) fileEl.value = '';
  renderBrandLogoPreview();
}
window.clearSidebarLogoImage = clearSidebarLogoImage;

function renderBrandLogoPreview() {
  const box = document.getElementById('bl_preview_box');
  if (!box) return;
  box.classList.toggle('is-dark', brandPreviewBgMode === 'dark');
  box.classList.toggle('is-light', brandPreviewBgMode === 'light');
  const logoData = (document.getElementById('bl_logo_data')?.value || '').trim();
  const compName = (document.getElementById('bl_company_name')?.value || 'VIRUZS').trim();
  const code = (document.getElementById('bl_brand_code')?.value || 'VGC').trim().toUpperCase();
  const showText = Boolean(document.getElementById('bl_show_text')?.checked);
  const logoHeight = Math.max(20, Math.min(84, Number(document.getElementById('bl_logo_height')?.value || 38)));
  const logoAlign = document.getElementById('bl_logo_align')?.value || 'left';
  const ox = Number(document.getElementById('bl_offset_x')?.value || 0);
  const oy = Number(document.getElementById('bl_offset_y')?.value || 0);

  const hLbl = document.getElementById('bl_height_label');
  const xLbl = document.getElementById('bl_offset_x_label');
  const yLbl = document.getElementById('bl_offset_y_label');
  if (hLbl) hLbl.textContent = `${logoHeight} px`;
  if (xLbl) xLbl.textContent = `${ox > 0 ? '+' : ''}${ox} px`;
  if (yLbl) yLbl.textContent = `${oy > 0 ? '+' : ''}${oy} px`;

  box.style.justifyContent = getLogoAlignJustify(logoAlign);
  box.innerHTML = `
    <div style="display:flex;align-items:center;gap:10px;transform:translate(${ox}px, ${oy}px);">
      ${logoData
        ? `<img id="blPreviewImg" src="${esc(logoData)}" alt="Preview Logo" class="brand-logo-img" style="height:${logoHeight}px;">`
        : `<div class="brand-badge">${esc(code || 'ISP')}</div>`}
      ${showText ? `
        <div>
          <div class="brand-title">${esc(compName || 'VIRUZS')}</div>
          <div class="brand-sub">B2B ISP Sales &amp; Activation</div>
        </div>
      ` : ''}
    </div>
  `;
  const prevImg = document.getElementById('blPreviewImg');
  if (prevImg) {
    adaptLogoContrastForContainer(prevImg, box);
  }
}
window.renderBrandLogoPreview = renderBrandLogoPreview;

async function submitBrandLogoForm(e) {
  e.preventDefault();
  const payload = {
    sidebar_logo_data: document.getElementById('bl_logo_data').value,
    company_name: document.getElementById('bl_company_name').value,
    brand_code: document.getElementById('bl_brand_code').value,
    sidebar_show_text: document.getElementById('bl_show_text').checked ? 1 : 0,
    sidebar_logo_height: Number(document.getElementById('bl_logo_height').value || 38),
    sidebar_logo_align: document.getElementById('bl_logo_align').value || 'left',
    sidebar_logo_offset_x: Number(document.getElementById('bl_offset_x').value || 0),
    sidebar_logo_offset_y: Number(document.getElementById('bl_offset_y').value || 0),
  };
  try {
    await api('save_brand_logo', payload);
    state.settings = { ...state.settings, ...payload };
    applySidebarBrandingUI();
    closeModal('brandLogoModal');
    toast('Tampilan, ukuran & posisi logo berhasil disimpan!');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitBrandLogoForm = submitBrandLogoForm;

function filteredCustomers() {
  const q = state.searchQuery.trim().toLowerCase();
  return state.customers.filter((c) => {
    if (state.segmentFilter !== 'Semua' && c.segment !== state.segmentFilter) return false;
    if (!q) return true;
    const hay = [
      c.company_name, c.lead_code, c.pic_name, c.pic_phone, c.city,
      c.district, c.customer_cid, c.po_number, c.segment, c.sub_segment
    ].join(' ').toLowerCase();
    return hay.includes(q);
  });
}

// Navigation & Modals
function updateSidebarSubmenuCounts() {
  const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  const active = state.customers.filter((c) => c.stage !== 'batal');
  const readyDirCount = state.directory.filter((d) => !Number(d.is_imported)).length;
  setText('subFinderDirCount', readyDirCount);
  setText('subFinderProspekCount', active.filter((c) => normalizeSimpleStage(c.stage) === 'prospek').length);
  setText('subFinderSurveiCount', active.filter((c) => normalizeSimpleStage(c.stage) === 'survei').length);
  setText('subFinderPenawaranCount', active.filter((c) => normalizeSimpleStage(c.stage) === 'penawaran').length);
  setText('subFinderAktifCount', active.filter((c) => normalizeSimpleStage(c.stage) === 'aktif').length);
}

function syncSidebarSubmenuActive() {
  const items = document.querySelectorAll('.nav-subitem[data-finder-sub]');
  if (!items.length) return;
  let activeKey = null;
  if (state.view === 'finder') {
    if (state.pipeline.activeCustomerId) {
      const c = state.customers.find((x) => Number(x.id) === Number(state.pipeline.activeCustomerId));
      activeKey = c ? normalizeSimpleStage(c.stage) : (state.finder.subView || 'directory');
    } else {
      activeKey = state.finder.subView || 'directory';
    }
  }
  items.forEach((btn) => {
    btn.classList.toggle('active', activeKey !== null && btn.dataset.finderSub === activeKey);
  });
}

function toggleFinderSubmenu(e) {
  if (e) e.stopPropagation();
  const menu = document.getElementById('finderSubmenu');
  const caret = document.getElementById('finderSubCaret');
  if (!menu) return;
  const isOpen = menu.classList.toggle('open');
  if (caret) caret.classList.toggle('collapsed', !isOpen);
}
window.toggleFinderSubmenu = toggleFinderSubmenu;

function selectFinderSubmenu(subKey) {
  state.pipeline.activeCustomerId = null;
  state.selectedCustomerId = null;
  state.finder.subView = subKey || 'directory';
  if (state.finder.subView !== 'directory') {
    state.pipelineMode = 'table';
    state.pipeline.stage = state.finder.subView;
  }
  document.getElementById('finderSubmenu')?.classList.add('open');
  document.getElementById('finderSubCaret')?.classList.remove('collapsed');
  switchView('finder');
}
window.selectFinderSubmenu = selectFinderSubmenu;

function selectPortalTab(tab) {
  state.portal.tab = ['overview', 'tech', 'billing', 'docs', 'tickets', 'security'].includes(tab) ? tab : 'overview';
  document.querySelectorAll('[data-portal-tab]').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.portalTab === state.portal.tab);
  });
  const portalTitles = {
    overview: 'Portal Pelanggan — Ringkasan Layanan',
    tech: 'Teknis & Monitoring Jaringan',
    billing: 'Tagihan & Konfirmasi Pembayaran',
    docs: 'Arsip Dokumen & Persetujuan PO',
    tickets: 'Pusat Bantuan & Tiket Layanan',
    security: 'Keamanan Akun & Kata Sandi',
  };
  const h = document.getElementById('pageTitle');
  if (h) h.textContent = portalTitles[state.portal.tab] || 'Portal Pelanggan';
  document.querySelector('.app-shell')?.classList.remove('sidebar-mobile-open');
  renderView();
  window.scrollTo({ top: 0, behavior: 'instant' });
}
window.selectPortalTab = selectPortalTab;

function switchView(viewName) {
  const role = userRole();
  let allowed = ['dashboard', 'finder', 'packages', 'pricelist', 'tickets'];
  if (role === 'admin') allowed.push('billing', 'users');
  if (role === 'noc') allowed = ['dashboard', 'finder', 'tickets'];
  if (role === 'finance') allowed = ['dashboard', 'finder', 'packages', 'pricelist', 'billing', 'tickets'];
  if (role === 'pelanggan') allowed = ['dashboard'];

  let target = allowed.includes(viewName) ? viewName : allowed[0];
  if (role === 'noc' && target === 'finder' && ['directory', 'prospek'].includes(state.finder.subView)) {
    state.finder.subView = 'survei';
  }
  if (role === 'finance' && target === 'finder' && ['directory', 'prospek', 'survei'].includes(state.finder.subView)) {
    state.finder.subView = 'penawaran';
  }

  state.pipeline.activeCustomerId = null;
  state.selectedCustomerId = null;
  state.view = target;
  document.querySelectorAll('.nav-item[data-view]').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.view === target);
  });
  let pageTitle = {
    dashboard: role === 'pelanggan' ? 'Portal Pelanggan' : 'Dashboard',
    finder: role === 'noc' ? 'Survei & Aktivasi NOC' : (role === 'finance' ? 'Tagihan & Kontrak' : 'Pencarian Pelanggan'),
    packages: 'Paket Internet',
    pricelist: 'List Harga Resmi',
    billing: 'Invoice & Keuangan',
    tickets: 'Tiket Layanan Pelanggan',
    users: 'Manajemen User & Hak Akses',
  }[target] || 'Dashboard';

  if (target === 'finder') {
    if (state.finder.subView === 'directory') {
      pageTitle = 'Target Direktori';
    } else {
      const stObj = STAGES.find((s) => s.key === state.finder.subView);
      if (stObj) pageTitle = stObj.label;
    }
  }
  document.getElementById('pageTitle').textContent = pageTitle;
  document.querySelector('.app-shell')?.classList.remove('sidebar-mobile-open');
  syncSidebarSubmenuActive();
  renderView();
  window.scrollTo({ top: 0, behavior: 'instant' });
}
window.switchView = switchView;

let previewDebounceTimer = null;
function parseCsvLine(line) {
  const out = [];
  let cur = '';
  let inQuotes = false;
  for (let i = 0; i < line.length; i++) {
    const ch = line[i];
    if (ch === '"') {
      if (inQuotes && line[i + 1] === '"') {
        cur += '"';
        i++;
      } else {
        inQuotes = !inQuotes;
      }
    } else if (ch === ',' && !inQuotes) {
      out.push(cur.trim());
      cur = '';
    } else {
      cur += ch;
    }
  }
  out.push(cur.trim());
  return out;
}

function openModal(id) {
  document.getElementById(id).classList.add('open');
}

function closeModal(id) {
  document.getElementById(id).classList.remove('open');
}
window.closeModal = closeModal;

const WORKFLOW_STEPS = [
  {
    num: '1',
    subKey: 'directory',
    title: 'Riset Target & Cek Peta',
    btnLabel: 'Target Direktori',
    color: '#334155',
    desc: 'Cari target (Sekolah, Hotel, Perusahaan, Mitra, POP), isi PIC & titik GPS, cek estimasi jaringan di peta, lalu hitung Mbps & paket.',
    letters: 'Data Target + Kalkulator BW',
  },
  {
    num: '2',
    subKey: 'prospek',
    title: 'Pengantar & List Harga',
    btnLabel: '1. Pengantar & Prospek',
    color: '#0284c7',
    desc: 'Kirim Surat Pengantar & Profil Perusahaan (SPK-PNW) dan List Harga (LST-HRG). Pastikan prospek cocok anggaran sebelum survei.',
    letters: 'Surat Pengantar & List Harga',
  },
  {
    num: '3',
    subKey: 'survei',
    title: 'Survei Lokasi & Jalur FO',
    btnLabel: '2. Survei Lokasi',
    color: '#d97706',
    desc: 'Setelah PIC izinkan survei, bawa Tugas Survei (ST-SRV), cek jalur FO/tiang/shaft & panjang kabel, lalu terbitkan Hasil Survei (BHS).',
    letters: 'Tugas Survei (ST-SRV) & BHS',
  },
  {
    num: '4',
    subKey: 'penawaran',
    title: 'Penawaran Final, PO & PKS',
    btnLabel: '3. Penawaran & Closing',
    color: '#7c3aed',
    desc: 'Susun Penawaran Harga Final (SPH) sesuai hasil survei (+PPN 11%), terima PO/persetujuan klien, lalu terbitkan Kontrak PKS.',
    letters: 'Penawaran (SPH) & Kontrak PKS',
  },
  {
    num: '5',
    subKey: 'aktif',
    title: 'Aktivasi NOC, BAST & Tagihan',
    btnLabel: '4. Aktivasi & Aktif',
    color: '#059669',
    desc: 'Terbitkan SPK Aktivasi (SPK-AKT), konfigurasi CID/IP/VLAN & uji Speedtest, tandatangani BAST, lalu terbitkan Proforma Invoice (INV).',
    letters: 'SPK-AKT, BAST & Invoice (INV)',
  },
];

function openWorkflowGuide() {
  const body = document.getElementById('workflowGuideBody');
  if (body) {
    body.innerHTML = `
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:12px;">
        ${WORKFLOW_STEPS.map((s) => `
          <div style="border:1px solid var(--border);border-top:4px solid ${s.color};border-radius:10px;padding:13px 14px;background:#fff;display:flex;flex-direction:column;justify-content:space-between;gap:10px;">
            <div>
              <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                <span style="width:24px;height:24px;border-radius:50%;background:${s.color};color:#fff;font-weight:800;font-size:12px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">${s.num}</span>
                <strong style="font-size:13.5px;color:var(--text);">${esc(s.title)}</strong>
              </div>
              <p style="margin:0 0 8px;font-size:12px;color:var(--text-muted);line-height:1.45;">${esc(s.desc)}</p>
            </div>
            <div style="padding-top:8px;border-top:1px dashed var(--border);display:flex;align-items:center;justify-content:space-between;gap:8px;">
              <small style="color:${s.color};font-weight:700;font-size:11px;">📄 ${esc(s.letters)}</small>
              <button type="button" class="btn btn-outline btn-sm" onclick="goWorkflowStep('${s.subKey}')">${esc(s.btnLabel)} →</button>
            </div>
          </div>
        `).join('')}
      </div>
    `;
  }
  openModal('workflowGuideModal');
}
window.openWorkflowGuide = openWorkflowGuide;

function goWorkflowStep(subKey) {
  closeModal('workflowGuideModal');
  if (subKey === 'packages') {
    switchView('packages');
  } else {
    selectFinderSubmenu(subKey || 'directory');
  }
}
window.goWorkflowStep = goWorkflowStep;

function renderView() {
  syncSidebarSubmenuActive();
  const root = document.getElementById('viewContainer');
  if (userRole() === 'pelanggan') {
    renderCustomerPortalView(root);
    return;
  }
  if (state.pipeline.activeCustomerId) {
    const activeCust = state.customers.find((x) => Number(x.id) === Number(state.pipeline.activeCustomerId));
    if (activeCust) {
      renderPipelineWorkspace(root, activeCust);
      return;
    }
    state.pipeline.activeCustomerId = null;
  }
  if (state.view === 'finder') {
    renderFinder(root);
  } else if (state.view === 'packages') {
    renderPackages(root);
  } else if (state.view === 'pricelist') {
    renderPricelistPage(root);
  } else if (state.view === 'billing' && ['admin', 'finance'].includes(userRole())) {
    renderBillingView(root);
  } else if (state.view === 'tickets' && ['admin', 'sales', 'noc', 'finance'].includes(userRole())) {
    renderTicketsView(root);
  } else if (state.view === 'users' && userRole() === 'admin') {
    renderUsersView(root);
  } else {
    state.view = 'dashboard';
    renderDashboard(root);
  }
}

function initPricelistPageState() {
  const pl = state.pricelistPage;
  if (pl.customerId === null) {
    pl.customerId = state.customers[0]?.id ? String(state.customers[0].id) : '0';
  }
  if (!Array.isArray(pl.selectedPkgIds)) {
    pl.selectedPkgIds = state.packages.map((p) => Number(p.id));
  } else {
    const validIds = new Set(state.packages.map((p) => Number(p.id)));
    pl.selectedPkgIds = pl.selectedPkgIds.filter((id) => validIds.has(Number(id)));
  }
  if (!pl.subject) {
    pl.subject = getPricelistDefaultSubject();
  }
}

function getPricelistDefaultSubject() {
  const pl = state.pricelistPage;
  const cid = Number(pl.customerId || 0);
  let targetName = 'Calon Pelanggan Korporat';
  if (cid > 0) {
    const c = state.customers.find((x) => Number(x.id) === cid);
    if (c) targetName = c.company_name;
  } else if ((pl.manualCompany || '').trim()) {
    targetName = pl.manualCompany.trim();
  }
  return `Penawaran Daftar Harga Layanan Internet Fiber Optik - ${targetName}`;
}

function getPricelistPkgEffectiveOtc(p) {
  const pl = state.pricelistPage;
  if (pl.otcMode === 'flat') return Math.max(0, Number(pl.otcFlat || 0));
  if (pl.otcMode === 'per_meter') {
    return Math.max(0, Number(pl.otcFlat || 0) + Math.max(0, Number(pl.otcEstM || 0) - Number(pl.otcFreeM || 0)) * Number(pl.otcRatePerM || 0));
  }
  const key = String(p.id);
  if (pl.customOtcMap && Object.prototype.hasOwnProperty.call(pl.customOtcMap, key)) {
    return Math.max(0, Number(pl.customOtcMap[key] || 0));
  }
  return Math.max(0, Number(computePackageOtc(p).total || 0));
}

function renderPricelistPage(root) {
  initPricelistPageState();
  const pl = state.pricelistPage;
  const sortedPkgs = [...state.packages].sort((a, b) => Number(a.bandwidth_mbps || 0) - Number(b.bandwidth_mbps || 0) || Number(a.mrc_price || 0) - Number(b.mrc_price || 0));
  const savedRateCards = state.letters.filter((l) => l.letter_type === 'pricelist');
  const isManual = Number(pl.customerId || 0) === 0;
  const discPct = Math.max(0, Math.min(50, Number(pl.discountPct || 0)));
  const allChecked = sortedPkgs.length > 0 && sortedPkgs.every((p) => pl.selectedPkgIds.includes(Number(p.id)));
  const hasCustomOtc = pl.customOtcMap && Object.keys(pl.customOtcMap).length > 0;

  root.innerHTML = `
    <div class="finder-hero">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">Penawaran List Harga Resmi (Rate Card VIRUZS)</h2>
          <p class="finder-hero-sub">Kelola tabel tarif paket beserta biaya instalasi (OTC), langsung pratinjau A4 dan cetak PDF / Word resmi.</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>📦 Total Paket</span><strong>${sortedPkgs.length}</strong></div>
          <div class="finder-stat-chip"><span>✓ Dipilih di Surat</span><strong>${pl.selectedPkgIds.length}</strong></div>
          <div class="finder-stat-chip"><span>🔧 Skema OTC</span><strong>${pl.otcMode === 'flat' ? 'Flat Seragam' : (pl.otcMode === 'per_meter' ? 'Per Meter' : 'Per Paket')}</strong></div>
          <div class="finder-stat-chip"><span>📄 Arsip List Harga</span><strong>${savedRateCards.length}</strong></div>
        </div>
      </div>
      <div class="finder-hero-actions">
        <button type="button" class="btn btn-hero-glass" onclick="switchView('packages')">Kelola Paket →</button>
        <button type="button" class="btn btn-hero-accent" id="plpHeroPreviewBtn" onclick="refreshPricelistPagePreview({ openModal: true })">🔄 Muat Pratinjau</button>
        <button type="button" class="btn btn-hero-white" onclick="submitPricelistPage()">📄 Terbitkan Resmi</button>
      </div>
    </div>

    <div class="card" style="margin-bottom:16px;">
      <div class="card-header" style="flex-wrap:wrap;gap:10px;">
        <div>
          <h3 class="card-title">📋 Tabel Daftar Harga Paket &amp; Lampiran Biaya OTC (${pl.selectedPkgIds.length} dari ${sortedPkgs.length} dipilih)</h3>
          <div style="font-size:11.5px;color:var(--text-muted);">Centang paket yang ingin ditawarkan dan ubah biaya OTC langsung per paket, seragam (Flat), atau per meter.</div>
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
          <button type="button" class="otc-preset-chip" onclick="selectPricelistPagePreset('all')">✓ Semua</button>
          <button type="button" class="otc-preset-chip" onclick="selectPricelistPagePreset('tier_mid')">⚡ 100–500 Mbps</button>
          <button type="button" class="otc-preset-chip" onclick="selectPricelistPagePreset('tier_high')">🚀 1–10 Gbps</button>
          <button type="button" class="otc-preset-chip" onclick="selectPricelistPagePreset('none')">✕ Kosongkan</button>
          <select class="form-control" id="plp_otc_mode_select" style="width:auto;padding:5px 9px;font-size:12px;font-weight:600;" onchange="onPricelistOtcModeChange(this.value)">
            <option value="package" ${pl.otcMode === 'package' ? 'selected' : ''}>OTC: Edit Per Paket</option>
            <option value="flat" ${pl.otcMode === 'flat' ? 'selected' : ''}>OTC: Flat Seragam</option>
            <option value="per_meter" ${pl.otcMode === 'per_meter' ? 'selected' : ''}>OTC: Per Meter (Rp/m)</option>
          </select>
          <label style="display:flex;align-items:center;gap:5px;font-size:12px;font-weight:600;cursor:pointer;margin:0 0 0 4px;">
            <input type="checkbox" id="plp_show_otc_ppn" ${pl.showOtcPpn ? 'checked' : ''} onchange="onPricelistPageField('showOtcPpn', this.checked, false)">
            +PPN 11% OTC
          </label>
          <button type="button" id="plpResetOtcBtn" class="btn btn-outline btn-sm" style="display:${hasCustomOtc && pl.otcMode === 'package' ? 'inline-flex' : 'none'};" onclick="resetPricelistCustomOtc()">↺ Reset OTC</button>
        </div>
      </div>

      ${pl.otcMode !== 'package' ? `
        <div style="padding:10px 14px;background:#eff6ff;border-bottom:1px solid #bfdbfe;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
          ${pl.otcMode === 'flat' ? `
            <div class="form-group" style="margin:0;min-width:240px;">
              <label>Nominal OTC Flat Seragam (Rp — isi 0 jika Promo Gratis OTC)</label>
              <input type="number" class="form-control" min="0" step="50000" value="${esc(pl.otcFlat)}" onchange="onPricelistPageField('otcFlat', Number(this.value || 0), false)">
            </div>
          ` : `
            <div class="form-group" style="margin:0;width:150px;"><label>Biaya Dasar (Rp)</label><input type="number" class="form-control" min="0" step="50000" value="${esc(pl.otcFlat)}" onchange="onPricelistPageField('otcFlat', Number(this.value || 0), false)"></div>
            <div class="form-group" style="margin:0;width:140px;"><label>Tarif / Meter (Rp)</label><input type="number" class="form-control" min="0" step="1000" value="${esc(pl.otcRatePerM)}" onchange="onPricelistPageField('otcRatePerM', Number(this.value || 0), false)"></div>
            <div class="form-group" style="margin:0;width:120px;"><label>Gratis Awal (m)</label><input type="number" class="form-control" min="0" step="10" value="${esc(pl.otcFreeM)}" onchange="onPricelistPageField('otcFreeM', Number(this.value || 0), false)"></div>
            <div class="form-group" style="margin:0;width:130px;"><label>Estimasi Tarikan (m)</label><input type="number" class="form-control" min="0" step="10" value="${esc(pl.otcEstM)}" onchange="onPricelistPageField('otcEstM', Number(this.value || 0), false)"></div>
          `}
        </div>
      ` : ''}

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:32px;"><input type="checkbox" ${allChecked ? 'checked' : ''} onchange="selectPricelistPagePreset(this.checked ? 'all' : 'none')" title="Pilih/kosongkan semua paket"></th>
              <th>Nama Paket Layanan</th>
              <th>Upload / Download</th>
              <th>Harga Bulanan (MRC)</th>
              <th>+ PPN 11% / Bln</th>
              <th>Biaya OTC (Instalasi)</th>
            </tr>
          </thead>
          <tbody>
            ${sortedPkgs.length ? sortedPkgs.map((p) => {
              const m = calcPackageMetrics(p);
              const isChk = pl.selectedPkgIds.includes(Number(p.id));
              const mrcNet = Math.round(m.sell * (1 - discPct / 100));
              const mrcPpn = Math.round(mrcNet * 1.11);
              const otcVal = getPricelistPkgEffectiveOtc(p);
              const otcPpn = Math.round(otcVal * 1.11);
              return `
                <tr style="${isChk ? '' : 'opacity:0.58;'}">
                  <td><input type="checkbox" ${isChk ? 'checked' : ''} onchange="togglePricelistPagePkg(${p.id}, this.checked)"></td>
                  <td>
                    <strong style="font-size:13px;color:#0f172a;">${esc(p.name)}</strong>
                  </td>
                  <td class="nowrap">↑ ${formatSpeedMbps(m.upload)} / ↓ ${formatSpeedMbps(m.download)}</td>
                  <td class="nowrap">
                    <strong style="color:var(--primary);">${rp(mrcNet)}</strong>
                    ${discPct > 0 ? `<div style="font-size:10.5px;color:#059669;">Diskon ${discPct}% (dari ${rp(m.sell)})</div>` : ''}
                  </td>
                  <td class="nowrap"><strong>${rp(mrcPpn)}</strong></td>
                  <td class="nowrap">
                    ${pl.otcMode === 'package' ? `
                      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <input type="number" class="form-control" min="0" step="50000" style="width:125px;padding:4px 8px;font-size:12px;font-weight:700;" value="${otcVal}" onchange="setPricelistCustomOtc(${p.id}, this.value)" title="Ubah nominal OTC paket ini untuk penawaran List Harga">
                        ${pl.showOtcPpn ? `<small style="color:var(--text-muted);" id="plp_otc_ppn_${p.id}">+PPN: <strong>${rp(otcPpn)}</strong></small>` : ''}
                      </div>
                    ` : `
                      <strong style="color:${otcVal <= 0 ? '#059669' : '#0f172a'};">${otcVal <= 0 ? 'Gratis / Rp 0' : rp(otcVal)}</strong>
                      ${pl.showOtcPpn && otcVal > 0 ? `<div style="font-size:11px;color:var(--text-muted);">+PPN 11%: ${rp(otcPpn)}</div>` : ''}
                    `}
                  </td>
                </tr>
              `;
            }).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:20px;">Belum ada paket layanan internet.</td></tr>'}
          </tbody>
        </table>
      </div>
    </div>

    <div class="pl-page-grid">
      <div class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Pengaturan Surat &amp; Penerima</h3>
            <div style="font-size:11.5px;color:var(--text-muted);">Atur tujuan surat, perihal, diskon, dan masa berlaku penawaran.</div>
          </div>
        </div>
        <div class="card-body">
          <form onsubmit="submitPricelistPage(event)">
            <div class="form-group" style="margin-bottom:10px;">
              <label>Ditujukan Kepada (Pelanggan)</label>
              <select id="plp_customer_id" class="form-control" onchange="onPricelistPageField('customerId', this.value, true)">
                <option value="0" ${isManual ? 'selected' : ''}>Umum / Calon Pelanggan (Tanpa Simpan Arsip)</option>
                ${state.customers.map((c) => `<option value="${c.id}" ${Number(pl.customerId) === Number(c.id) ? 'selected' : ''}>${esc(c.company_name)} (${esc(c.city)})</option>`).join('')}
              </select>
            </div>

            ${isManual ? `
              <div class="form-grid" style="gap:8px;margin-bottom:10px;">
                <div class="form-group" style="margin:0;">
                  <label>Nama Instansi Tujuan</label>
                  <input type="text" class="form-control" value="${esc(pl.manualCompany)}" placeholder="cth: Hotel Permata / PT ABC" oninput="onPricelistPageField('manualCompany', this.value, true)">
                </div>
                <div class="form-group" style="margin:0;">
                  <label>PIC / Jabatan</label>
                  <input type="text" class="form-control" value="${esc(pl.manualPic)}" placeholder="cth: IT Manager" oninput="onPricelistPageField('manualPic', this.value, false)">
                </div>
              </div>
            ` : ''}

            <div class="form-group" style="margin-bottom:10px;">
              <label>Perihal Surat List Harga *</label>
              <input type="text" id="plp_subject" class="form-control" required value="${esc(pl.subject)}" oninput="onPricelistPageField('subject', this.value, false)">
            </div>

            <div class="form-grid" style="gap:8px;margin-bottom:10px;">
              <div class="form-group" style="margin:0;">
                <label>Tanggal Surat</label>
                <input type="date" class="form-control" value="${esc(pl.letterDate)}" onchange="onPricelistPageField('letterDate', this.value, false)">
              </div>
              <div class="form-group" style="margin:0;">
                <label>Berlaku Sampai</label>
                <input type="date" class="form-control" value="${esc(pl.validUntil)}" onchange="onPricelistPageField('validUntil', this.value, false)">
              </div>
              <div class="form-group" style="margin:0;">
                <label>Diskon Khusus (%)</label>
                <input type="number" class="form-control" min="0" max="50" step="1" value="${esc(pl.discountPct)}" onchange="onPricelistPageField('discountPct', Number(this.value || 0), false)">
              </div>
              <div class="form-group" style="margin:0;display:flex;align-items:flex-end;padding-bottom:6px;">
                <label style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;cursor:pointer;margin:0;">
                  <input type="checkbox" ${pl.includePpn ? 'checked' : ''} onchange="onPricelistPageField('includePpn', this.checked, false)">
                  Kolom +PPN 11% / Bln
                </label>
              </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
              <label>Catatan Tambahan (Opsional)</label>
              <textarea rows="2" class="form-control" placeholder="cth: Promo gratis instalasi kontrak 12 bulan..." oninput="onPricelistPageField('notes', this.value, false)">${esc(pl.notes)}</textarea>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button type="button" class="btn btn-outline" onclick="refreshPricelistPagePreview({ scrollToPreview: true })">🔄 Refresh Pratinjau</button>
              <button type="submit" class="btn btn-primary" style="flex:1;">📄 Terbitkan &amp; Cetak List Harga</button>
            </div>
          </form>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:14px;">
        <div class="card" id="plpPreviewCard">
          <div class="card-header" style="flex-wrap:wrap;gap:8px;">
            <div>
              <h3 class="card-title">Pratinjau Dokumen List Harga + OTC (A4)</h3>
              <div style="font-size:11.5px;color:var(--text-muted);" id="plpPreviewMeta">${esc(pl.previewSubject || pl.subject)}</div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="btn btn-outline btn-sm" onclick="wordPricelistPageDirect()">📝 Download Word</button>
              <button type="button" class="btn btn-primary btn-sm" onclick="printPricelistPageDirect()">🖨️ Cetak / PDF</button>
            </div>
          </div>
          <div class="card-body">
            <div class="pl-preview-box" id="plpPreviewHost">
              ${pl.previewHtml || '<div style="padding:36px;color:#475569;font-size:13px;">Memuat pratinjau List Harga resmi...</div>'}
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <div>
              <h3 class="card-title">Riwayat Surat List Harga Tersimpan (${savedRateCards.length})</h3>
              <div style="font-size:11.5px;color:var(--text-muted);">Daftar penawaran rate card resmi yang pernah diterbitkan untuk pelanggan.</div>
            </div>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Nomor Surat</th><th>Pelanggan</th><th>Perihal</th><th>Tanggal</th><th>Aksi</th></tr></thead>
              <tbody>
                ${savedRateCards.length ? savedRateCards.map((l) => `
                  <tr>
                    <td><strong>${esc(l.letter_number)}</strong></td>
                    <td>${esc(l.recipient_company)}</td>
                    <td>${esc(l.subject)}</td>
                    <td>${esc(l.letter_date)}</td>
                    <td class="nowrap">
                      <div style="display:flex;gap:5px;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="openArchivedLetter(${l.id})">Lihat / Cetak</button>
                        <button type="button" class="btn btn-danger btn-sm" title="Hapus surat" onclick="deleteArchivedLetter(${l.id})">✕</button>
                      </div>
                    </td>
                  </tr>
                `).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);">Belum ada arsip List Harga tersimpan. Pilih pelanggan lalu klik "Terbitkan Resmi" untuk menyimpan ke arsip.</td></tr>'}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  `;

  if (!pl.previewHtml) {
    refreshPricelistPagePreview();
  }
}

let plPreviewTimer = null;
function schedulePricelistPreview() {
  clearTimeout(plPreviewTimer);
  plPreviewTimer = setTimeout(() => {
    refreshPricelistPagePreview();
  }, 220);
}

function setPricelistCustomOtc(pkgId, val) {
  if (!state.pricelistPage.customOtcMap) state.pricelistPage.customOtcMap = {};
  const amount = Math.max(0, Number(val || 0));
  state.pricelistPage.customOtcMap[String(pkgId)] = amount;
  const ppnEl = document.getElementById(`plp_otc_ppn_${pkgId}`);
  if (ppnEl) ppnEl.innerHTML = `+PPN: <strong>${rp(Math.round(amount * 1.11))}</strong>`;
  const resetBtn = document.getElementById('plpResetOtcBtn');
  if (resetBtn && state.pricelistPage.otcMode === 'package') resetBtn.style.display = 'inline-flex';
  schedulePricelistPreview();
}
window.setPricelistCustomOtc = setPricelistCustomOtc;

function resetPricelistCustomOtc() {
  state.pricelistPage.customOtcMap = {};
  renderView();
  schedulePricelistPreview();
}
window.resetPricelistCustomOtc = resetPricelistCustomOtc;

function onPricelistPageField(key, val, updateSubject = false) {
  state.pricelistPage[key] = val;
  if (updateSubject) {
    state.pricelistPage.subject = getPricelistDefaultSubject();
    if (key === 'customerId') {
      renderView();
    } else {
      const subjEl = document.getElementById('plp_subject');
      if (subjEl) subjEl.value = state.pricelistPage.subject;
    }
  } else if (key === 'discountPct' || key === 'showOtcPpn' || key === 'otcFlat' || key === 'otcRatePerM' || key === 'otcFreeM' || key === 'otcEstM') {
    renderView();
  }
  schedulePricelistPreview();
}
window.onPricelistPageField = onPricelistPageField;

function onPricelistOtcModeChange(mode) {
  state.pricelistPage.otcMode = mode || 'package';
  if (mode === 'per_meter' && Number(state.pricelistPage.otcFlat) === 2500000) {
    state.pricelistPage.otcFlat = 1000000;
  }
  renderView();
  schedulePricelistPreview();
}
window.onPricelistOtcModeChange = onPricelistOtcModeChange;

function togglePricelistPagePkg(pkgId, checked) {
  const num = Number(pkgId);
  const arr = state.pricelistPage.selectedPkgIds || [];
  if (checked) {
    if (!arr.includes(num)) arr.push(num);
  } else {
    state.pricelistPage.selectedPkgIds = arr.filter((x) => x !== num);
  }
  renderView();
  schedulePricelistPreview();
}
window.togglePricelistPagePkg = togglePricelistPagePkg;

function selectPricelistPagePreset(mode) {
  if (mode === 'all') {
    state.pricelistPage.selectedPkgIds = state.packages.map((p) => Number(p.id));
  } else if (mode === 'none') {
    state.pricelistPage.selectedPkgIds = [];
  } else if (mode === 'tier_mid') {
    state.pricelistPage.selectedPkgIds = state.packages.filter((p) => {
      const bw = Number(p.download_mbps || p.bandwidth_mbps || 0);
      return bw >= 100 && bw <= 500;
    }).map((p) => Number(p.id));
  } else if (mode === 'tier_high') {
    state.pricelistPage.selectedPkgIds = state.packages.filter((p) => {
      const bw = Number(p.download_mbps || p.bandwidth_mbps || 0);
      return bw >= 1000;
    }).map((p) => Number(p.id));
  }
  renderView();
  schedulePricelistPreview();
}
window.selectPricelistPagePreset = selectPricelistPagePreset;

async function refreshPricelistPagePreview(opts = {}) {
  initPricelistPageState();
  const pl = state.pricelistPage;
  const host = document.getElementById('plpPreviewHost');
  const openModal = Boolean(opts && opts.openModal);
  const scrollToPreview = Boolean(opts && opts.scrollToPreview);
  if (!pl.selectedPkgIds.length) {
    pl.previewHtml = '<div style="padding:36px;color:#b91c1c;font-size:13px;font-weight:600;">Pilih minimal 1 paket internet di sebelah kiri untuk menampilkan pratinjau List Harga.</div>';
    if (host) host.innerHTML = pl.previewHtml;
    if (openModal || scrollToPreview) {
      toast('Pilih minimal 1 paket internet di tabel terlebih dahulu.', 'error');
    }
    return;
  }
  const heroBtn = document.getElementById('plpHeroPreviewBtn');
  if (openModal && heroBtn) {
    heroBtn.disabled = true;
    heroBtn.textContent = '⏳ Memuat Pratinjau...';
  }
  try {
    const res = await api('issue_pricelist', {
      customer_id: Number(pl.customerId || 0),
      package_ids: pl.selectedPkgIds,
      letter_date: pl.letterDate,
      valid_until: pl.validUntil,
      subject: pl.subject,
      discount_pct: Number(pl.discountPct || 0),
      include_ppn: Boolean(pl.includePpn),
      otc_mode: pl.otcMode || 'package',
      otc_flat: Number(pl.otcFlat || 0),
      otc_rate_per_m: Number(pl.otcRatePerM || 15000),
      otc_free_m: Number(pl.otcFreeM || 0),
      otc_est_m: Number(pl.otcEstM || 150),
      show_otc_ppn: Boolean(pl.showOtcPpn),
      custom_otc_map: pl.customOtcMap || {},
      custom_notes: pl.notes,
      recipient_company: pl.manualCompany,
      recipient_name: pl.manualPic,
      preview_only: true,
    });
    pl.previewHtml = bustLetterAssetUrls(res.html || '');
    pl.previewNumber = res.letter_number || '';
    pl.previewSubject = res.subject || pl.subject;
    pl.previewRecipientCompany = res.recipient_company || '';
    if (host) host.innerHTML = pl.previewHtml;
    const meta = document.getElementById('plpPreviewMeta');
    if (meta) meta.textContent = pl.previewSubject;
    if (openModal) {
      openPreviewDocumentDirect({
        letterNumber: pl.previewNumber || 'Pratinjau Rate Card',
        subject: pl.previewSubject,
        recipientCompany: pl.previewRecipientCompany || pl.manualCompany || 'Calon Pelanggan',
        html: pl.previewHtml,
      });
      toast('Pratinjau A4 List Harga siap dicetak!', 'success');
    } else if (scrollToPreview) {
      document.getElementById('plpPreviewCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      toast('Pratinjau dokumen List Harga diperbarui!', 'success');
    }
  } catch (err) {
    if (host) host.innerHTML = `<div style="padding:24px;color:#b91c1c;">${esc(err.message)}</div>`;
    if (openModal || scrollToPreview) {
      toast(err.message || 'Gagal memuat pratinjau List Harga.', 'error');
    }
  } finally {
    if (openModal && heroBtn) {
      heroBtn.disabled = false;
      heroBtn.textContent = '🔄 Muat Pratinjau';
    }
  }
}
window.refreshPricelistPagePreview = refreshPricelistPagePreview;

async function submitPricelistPage(e) {
  if (e) e.preventDefault();
  initPricelistPageState();
  const pl = state.pricelistPage;
  if (!pl.selectedPkgIds.length) {
    toast('Pilih minimal 1 paket internet untuk list harga.', 'error');
    return;
  }
  try {
    const res = await api('issue_pricelist', {
      customer_id: Number(pl.customerId || 0),
      package_ids: pl.selectedPkgIds,
      letter_date: pl.letterDate,
      valid_until: pl.validUntil,
      subject: pl.subject,
      discount_pct: Number(pl.discountPct || 0),
      include_ppn: Boolean(pl.includePpn),
      otc_mode: pl.otcMode || 'package',
      otc_flat: Number(pl.otcFlat || 0),
      otc_rate_per_m: Number(pl.otcRatePerM || 15000),
      otc_free_m: Number(pl.otcFreeM || 0),
      otc_est_m: Number(pl.otcEstM || 150),
      show_otc_ppn: Boolean(pl.showOtcPpn),
      custom_otc_map: pl.customOtcMap || {},
      custom_notes: pl.notes,
      recipient_company: pl.manualCompany,
      recipient_name: pl.manualPic,
      preview_only: false,
    });
    if (res.saved && res.letter_id) {
      toast(`List Harga Resmi tersimpan: ${res.letter_number}`);
      await reloadData();
      openArchivedLetter(res.letter_id);
    } else {
      toast(`List Harga siap dicetak (${res.letter_number})`);
      openPreviewDocumentDirect({
        letterNumber: res.letter_number,
        subject: res.subject,
        recipientCompany: res.recipient_company,
        html: res.html,
      });
    }
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitPricelistPage = submitPricelistPage;

function printPricelistPageDirect() {
  const html = state.pricelistPage.previewHtml || document.getElementById('plpPreviewHost')?.innerHTML || '';
  if (!html.includes('doc-sheet')) return toast('Pratinjau surat belum siap dicetak.', 'error');
  printHtmlDocument(html);
}
window.printPricelistPageDirect = printPricelistPageDirect;

function wordPricelistPageDirect() {
  const html = state.pricelistPage.previewHtml || document.getElementById('plpPreviewHost')?.innerHTML || '';
  if (!html.includes('doc-sheet')) return toast('Pratinjau surat belum siap diunduh.', 'error');
  downloadWordDoc('List_Harga_VIRUZS', html);
}
window.wordPricelistPageDirect = wordPricelistPageDirect;

// 1. DASHBOARD
function jumpToFinderSegment(seg) {
  state.segmentFilter = seg || 'Semua';
  document.querySelectorAll('#globalSegmentFilter .pill-btn').forEach((b) => {
    b.classList.toggle('active', b.dataset.seg === state.segmentFilter);
  });
  switchView('finder');
}
window.jumpToFinderSegment = jumpToFinderSegment;

function jumpToFinderCity(city) {
  state.finder.city = city || 'Semua';
  switchView('finder');
}
window.jumpToFinderCity = jumpToFinderCity;

function renderDashboard(root) {
  const custList = filteredCustomers();
  const qGlobal = state.searchQuery.trim().toLowerCase();
  const dirList = state.directory.filter((d) => {
    if (state.segmentFilter !== 'Semua' && d.segment !== state.segmentFilter) return false;
    if (!qGlobal) return true;
    return [d.name, d.sub_segment, d.city, d.district, d.address, d.segment, d.phone_hint].join(' ').toLowerCase().includes(qGlobal);
  });

  const readyDirs = dirList.filter((d) => !Number(d.is_imported));
  const activeCust = custList.filter((c) => c.stage === 'aktif');
  const pipelineCust = custList.filter((c) => !['aktif', 'batal'].includes(c.stage));
  const closingCust = custList.filter((c) => ['closing', 'aktivasi'].includes(c.stage));

  const pipelineMrc = pipelineCust.reduce((s, c) => s + Number(c.estimated_mrc || 0) * (1 - Number(c.discount_percent || 0) / 100), 0);
  const activeMrc = activeCust.reduce((s, c) => s + Number(c.estimated_mrc || 0) * (1 - Number(c.discount_percent || 0) / 100), 0);
  const dirEstMrc = readyDirs.reduce((s, d) => {
    const pkg = findRecommendedPackageForTarget(d.segment, d.est_bandwidth_mbps);
    return s + (pkg ? Number(pkg.mrc_price || 0) : 0);
  }, 0);
  const mappedCount = dirList.filter((d) => hasCoords(d.latitude, d.longitude)).length + custList.filter((c) => hasCoords(c.latitude, c.longitude)).length;

  const segments = ['Sekolah', 'Hotel', 'Perusahaan Swasta', 'Mitra Reseller', 'POP'];
  const segColors = {
    'Sekolah': '#0284c7',
    'Hotel': '#d97706',
    'Perusahaan Swasta': '#7c3aed',
    'Mitra Reseller': '#0f766e',
    'POP': '#be123c',
  };
  const maxSegTotal = Math.max(1, ...segments.map((seg) => dirList.filter((d) => d.segment === seg).length + custList.filter((c) => c.segment === seg).length));

  // City aggregation across Directory + Customers
  const cityMap = new Map();
  const ensureCity = (name) => {
    const key = (name || '').trim() || 'Lainnya';
    if (!cityMap.has(key)) cityMap.set(key, { city: key, dirCount: 0, custCount: 0, mbps: 0, gpsCount: 0 });
    return cityMap.get(key);
  };
  dirList.forEach((d) => {
    const row = ensureCity(d.city);
    row.dirCount++;
    row.mbps += Number(d.est_bandwidth_mbps || 0);
    if (hasCoords(d.latitude, d.longitude)) row.gpsCount++;
  });
  custList.forEach((c) => {
    const row = ensureCity(c.city);
    row.custCount++;
    row.mbps += Number(c.bandwidth_need_mbps || 0);
    if (hasCoords(c.latitude, c.longitude)) row.gpsCount++;
  });
  const topCities = [...cityMap.values()]
    .sort((a, b) => (b.dirCount + b.custCount) - (a.dirCount + a.custCount))
    .slice(0, 5);
  const maxCityTotal = Math.max(1, ...topCities.map((ct) => ct.dirCount + ct.custCount));

  const recentFollowups = [...custList]
    .filter((c) => c.stage !== 'batal')
    .sort((a, b) => (a.next_followup_date || '9999-99-99').localeCompare(b.next_followup_date || '9999-99-99'))
    .slice(0, 6);

  root.innerHTML = `
    <div class="finder-hero">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">Dashboard Pencarian &amp; Akuisisi Pelanggan B2B</h2>
          <p class="finder-hero-sub">${esc(state.settings.legal_name || 'PT VIRUZS GLOBAL CONNECTION')} • Segmen Sekolah, Hotel, Perusahaan, Mitra Reseller &amp; POP</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>🎯 Target Direktori</span><strong>${dirList.length}</strong></div>
          <div class="finder-stat-chip"><span>✅ Siap Approach</span><strong>${readyDirs.length}</strong></div>
          <div class="finder-stat-chip"><span>🚀 Prospek Terdaftar</span><strong>${custList.length}</strong></div>
          <div class="finder-stat-chip"><span>📍 Titik GPS</span><strong>${mappedCount}</strong></div>
          <div class="finder-stat-chip" style="cursor:pointer;" onclick="switchView('packages')" title="Buka Katalog Paket Internet"><span>📦 Paket Layanan</span><strong>${state.packages.length}</strong></div>
        </div>
      </div>
      <div class="finder-hero-actions">
        <button type="button" class="btn btn-hero-glass" onclick="openBandwidthCalcModal()">🧮 Kalkulator Bandwidth</button>
        <button type="button" class="btn btn-hero-white" onclick="switchView('finder')">🔍 Pencarian Pelanggan →</button>
      </div>
    </div>

    <div class="grid-4" style="margin-bottom:16px;">
      <div class="card kpi-card">
        <div class="kpi-top">
          <span>Target Siap Diprospek</span>
          <span class="kpi-icon" style="background:#eff6ff;color:#2563eb;">🎯</span>
        </div>
        <div class="kpi-value">${readyDirs.length}</div>
        <div class="kpi-sub">Potensi baru: <strong>${rp(dirEstMrc)}</strong>/bln</div>
      </div>
      <div class="card kpi-card">
        <div class="kpi-top">
          <span>Prospek Berjalan</span>
          <span class="kpi-icon" style="background:#f5f3ff;color:#7c3aed;">📋</span>
        </div>
        <div class="kpi-value">${pipelineCust.length}</div>
        <div class="kpi-sub">${closingCust.length} tahap closing / aktivasi</div>
      </div>
      <div class="card kpi-card">
        <div class="kpi-top">
          <span>Potensi Tagihan (MRC)</span>
          <span class="kpi-icon" style="background:#fffbeb;color:#d97706;">📈</span>
        </div>
        <div class="kpi-value" style="font-size:21px;white-space:nowrap;">${rp(pipelineMrc)}</div>
        <div class="kpi-sub">+PPN 11%: <strong>${rp(pipelineMrc * 1.11)}</strong>/bln</div>
      </div>
      <div class="card kpi-card">
        <div class="kpi-top">
          <span>Pelanggan Aktif</span>
          <span class="kpi-icon" style="background:#ecfdf5;color:#059669;">✅</span>
        </div>
        <div class="kpi-value" style="font-size:21px;white-space:nowrap;">${rp(activeMrc)}</div>
        <div class="kpi-sub">${activeCust.length} klien aktif berlangganan</div>
      </div>
    </div>

    <div class="card sop-visual-card">
      <div class="card-header" style="flex-wrap:wrap;gap:8px;">
        <div>
          <h3 class="card-title">🗺️ Menu Alur Kerja Sales Resmi &amp; Profesional (Awal s/d Akhir)</h3>
          <div style="font-size:11.5px;color:var(--text-muted);">Standar operasional sales B2B ISP dari riset target hingga aktivasi layanan — klik kartu untuk langsung membuka menunya.</div>
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="openWorkflowGuide()">📖 Detail Panduan</button>
      </div>
      <div class="card-body">
        <div class="sop-grid">
          ${WORKFLOW_STEPS.map((s) => {
            const countVal = s.subKey === 'directory'
              ? `${readyDirs.length} siap`
              : `${custList.filter((c) => c.stage !== 'batal' && normalizeSimpleStage(c.stage) === s.subKey).length} klien`;
            return `
              <button type="button" class="sop-step" style="--sop-accent:${s.color};" onclick="selectFinderSubmenu('${s.subKey}')">
                <div>
                  <div class="sop-step-top">
                    <span class="sop-num">${s.num}</span>
                    <span class="sop-count">${countVal}</span>
                  </div>
                  <div class="sop-title">${esc(s.title)}</div>
                  <p class="sop-desc">${esc(s.desc)}</p>
                </div>
                <div class="sop-foot">
                  <div class="sop-doc">📄 ${esc(s.letters)}</div>
                  <div class="sop-link"><span>${esc(s.btnLabel)}</span><span>→</span></div>
                </div>
              </button>
            `;
          }).join('')}
        </div>
      </div>
    </div>

    <div class="grid-2" style="margin-bottom:16px;">
      <div class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Sebaran Target &amp; Prospek per Segmen</h3>
            <div style="font-size:11.5px;color:var(--text-muted);">Klik segmen untuk langsung membuka daftar di Pencarian Pelanggan.</div>
          </div>
          <button class="btn btn-outline btn-sm" onclick="jumpToFinderSegment('Semua')">Semua Segmen</button>
        </div>
        <div class="card-body">
          ${segments.map((seg) => {
            const dCount = dirList.filter((d) => d.segment === seg).length;
            const cItems = custList.filter((c) => c.segment === seg);
            const total = dCount + cItems.length;
            const mrc = cItems.reduce((s, c) => s + getCustomerNetMrc(c), 0);
            const pct = Math.round((total / maxSegTotal) * 100);
            return `
              <div class="dash-seg-row" onclick="jumpToFinderSegment('${esc(seg)}')">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                  <div style="display:flex;align-items:center;gap:8px;">
                    ${segmentBadge(seg)}
                    <span style="font-size:12px;color:var(--text-muted);"><strong>${dCount}</strong> target • <strong>${cItems.length}</strong> prospek</span>
                  </div>
                  <strong style="color:var(--primary);font-size:12.5px;">${mrc > 0 ? rp(mrc) + '/bln' : `${total} data`}</strong>
                </div>
                <div class="bar-track"><div class="bar-fill" style="width:${pct}%;background:${segColors[seg]};"></div></div>
              </div>
            `;
          }).join('')}
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Wilayah &amp; Kota Teratas</h3>
            <div style="font-size:11.5px;color:var(--text-muted);">Klik kota untuk memfilter target pencarian pelanggan di wilayah tersebut.</div>
          </div>
          <button class="btn btn-outline btn-sm" onclick="jumpToFinderCity('Semua')">Reset Kota</button>
        </div>
        <div class="card-body">
          ${topCities.length ? topCities.map((ct) => {
            const total = ct.dirCount + ct.custCount;
            const pct = Math.round((total / maxCityTotal) * 100);
            return `
              <div class="dash-seg-row" onclick="jumpToFinderCity('${esc(ct.city)}')">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                  <div>
                    <strong style="font-size:13px;color:#0f172a;">📍 ${esc(ct.city)}</strong>
                    <span style="font-size:11.5px;color:var(--text-muted);margin-left:6px;">${ct.dirCount} target • ${ct.custCount} prospek • ${ct.gpsCount} GPS</span>
                  </div>
                  <strong style="color:var(--primary);font-size:12px;white-space:nowrap;">${ct.mbps.toLocaleString('id-ID')} Mbps</strong>
                </div>
                <div class="bar-track"><div class="bar-fill" style="width:${pct}%;background:var(--primary-light);"></div></div>
              </div>
            `;
          }).join('') : '<div style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada data wilayah.</div>'}
        </div>
      </div>
    </div>

    <div class="grid-2">
      <div class="card dash-bottom-card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Target Siap Diprospek (${readyDirs.length})</h3>
            <div style="font-size:11.5px;color:var(--text-muted);">Kandidat pelanggan baru yang siap dihubungi.</div>
          </div>
          <button class="btn btn-primary btn-sm" onclick="switchView('finder')">Lihat Semua →</button>
        </div>
        <div class="card-body dash-bottom-scroll" style="padding:0;">
          <table class="data-table">
            <thead><tr><th>Target &amp; Wilayah</th><th>Kebutuhan</th><th>Aksi</th></tr></thead>
            <tbody>
              ${readyDirs.length ? readyDirs.slice(0, 5).map((d) => `
                <tr>
                  <td>
                    <strong style="font-size:12.5px;">${esc(d.name)}</strong>
                    <div style="display:flex;align-items:center;gap:6px;margin-top:3px;font-size:11px;color:var(--text-muted);">
                      ${segmentBadge(d.segment)}
                      <span>${esc(d.city)}</span>
                      ${hasCoords(d.latitude, d.longitude) ? `<a href="${mapsPinUrl(d.latitude, d.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;">Peta ↗</a>` : ''}
                    </div>
                  </td>
                  <td class="nowrap"><strong>${d.est_bandwidth_mbps} Mbps</strong></td>
                  <td>
                    <div style="display:flex;gap:4px;">
                      <button class="btn btn-outline btn-sm" onclick="viewDirectoryProspect(${d.id})">👁 View</button>
                      <button class="btn btn-primary btn-sm" onclick="importProspect(${d.id})">+ Prospek</button>
                    </div>
                  </td>
                </tr>
              `).join('') : '<tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:20px;">Semua target sudah diprospek.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>

      <div class="card dash-bottom-card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Prospek &amp; Jadwal Follow-Up (${recentFollowups.length})</h3>
            <div style="font-size:11.5px;color:var(--text-muted);">Klik Detail untuk kelola prospek, survei, atau aktivasi.</div>
          </div>
          <button class="btn btn-outline btn-sm" onclick="openCustomerModal()">+ Prospek Baru</button>
        </div>
        <div class="card-body dash-bottom-scroll" style="padding:0;">
          <table class="data-table">
            <thead><tr><th>Pelanggan</th><th>Tahap &amp; Nilai</th><th>Aksi</th></tr></thead>
            <tbody>
              ${recentFollowups.length ? recentFollowups.map((c) => `
                <tr>
                  <td>
                    <strong style="font-size:12.5px;">${esc(c.company_name)}</strong>
                    <div style="font-size:11.5px;color:var(--text-muted);">${esc(c.pic_name)} • ${esc(c.city)}</div>
                  </td>
                  <td class="nowrap">
                    ${stageBadge(c.stage)}
                    <div style="font-size:11.5px;font-weight:700;color:var(--primary);margin-top:2px;">${rp(getCustomerNetMrc(c))}/bln</div>
                  </td>
                  <td><button class="btn btn-outline btn-sm" onclick="openCustomerDetail(${c.id})">👁 View</button></td>
                </tr>
              `).join('') : '<tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:20px;">Belum ada prospek aktif.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  `;
}

// 2. LEAD FINDER & BANDWIDTH CALCULATOR
function getFilteredDirectory() {
  const f = state.finder;
  const qGlobal = state.searchQuery.trim().toLowerCase();
  const qLocal = f.localSearch.trim().toLowerCase();
  let list = state.directory.filter((d) => {
    if (state.segmentFilter !== 'Semua' && d.segment !== state.segmentFilter) return false;
    if (f.city !== 'Semua' && d.city !== f.city) return false;
    if (f.status === 'ready' && Number(d.is_imported)) return false;
    if (f.status === 'imported' && !Number(d.is_imported)) return false;
    const hay = [d.name, d.sub_segment, d.city, d.district, d.address, d.segment, d.phone_hint].join(' ').toLowerCase();
    if (qGlobal && !hay.includes(qGlobal)) return false;
    if (qLocal && !hay.includes(qLocal)) return false;
    return true;
  });

  if (f.sort === 'bw_desc') {
    list = [...list].sort((a, b) => Number(b.est_bandwidth_mbps || 0) - Number(a.est_bandwidth_mbps || 0));
  } else if (f.sort === 'bw_asc') {
    list = [...list].sort((a, b) => Number(a.est_bandwidth_mbps || 0) - Number(b.est_bandwidth_mbps || 0));
  } else if (f.sort === 'name') {
    list = [...list].sort((a, b) => (a.name || '').localeCompare(b.name || ''));
  } else if (f.sort === 'city') {
    list = [...list].sort((a, b) => (a.city || '').localeCompare(b.city || ''));
  }
  return list;
}

function renderFinder(root) {
  const f = state.finder;
  if (f.subView && f.subView !== 'directory') {
    renderFinderStageView(root, f.subView);
    return;
  }
  const cities = ['Semua', ...new Set(state.directory.map((d) => d.city).filter(Boolean))];
  const dirList = getFilteredDirectory();
  const readyCount = state.directory.filter((d) => !Number(d.is_imported)).length;
  const importedCount = state.directory.filter((d) => Number(d.is_imported)).length;
  const mappedCount = state.directory.filter((d) => hasCoords(d.latitude, d.longitude)).length;
  const hasFilter = f.city !== 'Semua' || f.status !== 'all' || f.localSearch.trim() !== '' || f.sort !== 'newest';

  root.innerHTML = `
    <div class="finder-hero">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">Pencarian &amp; Direktori Pelanggan B2B</h2>
          <p class="finder-hero-sub">Temukan target Sekolah, Hotel, Perusahaan, Mitra Reseller &amp; POP, hitung bandwidth, lalu jadikan prospek aktif.</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>🎯 Total Target</span><strong>${state.directory.length}</strong></div>
          <div class="finder-stat-chip"><span>✅ Siap Diprospek</span><strong>${readyCount}</strong></div>
          <div class="finder-stat-chip"><span>🚀 Sudah Prospek</span><strong>${importedCount}</strong></div>
          <div class="finder-stat-chip"><span>📍 Titik GPS</span><strong>${mappedCount}</strong></div>
          ${f.city !== 'Semua' ? `<div class="finder-stat-chip" style="background:rgba(249,115,22,0.25);border-color:rgba(251,146,60,0.6);"><span>Kota: <strong>${esc(f.city)}</strong></span><button type="button" onclick="setFinderCity('Semua')" style="border:none;background:transparent;color:#fff;cursor:pointer;font-weight:700;padding:0 2px;" title="Reset filter kota">✕</button></div>` : ''}
        </div>
      </div>
      <div class="finder-hero-actions">
        <button type="button" class="btn btn-hero-glass" onclick="exportDirectoryCsv()">Export CSV</button>
        <button type="button" class="btn btn-hero-accent" onclick="openBandwidthCalcModal()">🧮 Kalkulator Bandwidth</button>
        <button type="button" class="btn btn-hero-white" onclick="openDirFormModal()">+ Tambah Target</button>
      </div>
    </div>

    <div class="card">
      <div class="card-header" style="flex-wrap:wrap;gap:10px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <div>
            <h3 class="card-title" id="finderDirTitle">Target Pelanggan (${dirList.length} dari ${state.directory.length})</h3>
          </div>
          <div class="pill-group" id="finderStatusPills">
            <button type="button" class="pill-btn ${f.status === 'all' ? 'active' : ''}" onclick="setFinderStatus('all')">Semua</button>
            <button type="button" class="pill-btn ${f.status === 'ready' ? 'active' : ''}" onclick="setFinderStatus('ready')">Siap Approach (${readyCount})</button>
            <button type="button" class="pill-btn ${f.status === 'imported' ? 'active' : ''}" onclick="setFinderStatus('imported')">Sudah Prospek (${importedCount})</button>
          </div>
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
          <input type="text" id="finderLocalSearchInput" class="form-control" style="width:190px;padding:5px 9px;font-size:12px;" placeholder="Cari nama, alamat, telp..." value="${esc(f.localSearch)}" oninput="setFinderSearch(this.value)">
          <select id="finderCitySelect" class="form-control" style="width:auto;padding:5px 9px;font-size:12px;" onchange="setFinderCity(this.value)">
            ${cities.map((ct) => `<option value="${esc(ct)}" ${f.city === ct ? 'selected' : ''}>${ct === 'Semua' ? 'Semua Kota' : esc(ct)}</option>`).join('')}
          </select>
          <select id="finderSortSelect" class="form-control" style="width:auto;padding:5px 9px;font-size:12px;" onchange="setFinderSort(this.value)">
            <option value="newest" ${f.sort === 'newest' ? 'selected' : ''}>Urut: Terbaru</option>
            <option value="bw_desc" ${f.sort === 'bw_desc' ? 'selected' : ''}>BW Tertinggi</option>
            <option value="bw_asc" ${f.sort === 'bw_asc' ? 'selected' : ''}>BW Terendah</option>
            <option value="name" ${f.sort === 'name' ? 'selected' : ''}>Nama A–Z</option>
            <option value="city" ${f.sort === 'city' ? 'selected' : ''}>Kota A–Z</option>
          </select>
          ${hasFilter ? `<button type="button" class="btn btn-ghost btn-sm" onclick="resetFinderFilters()">Reset</button>` : ''}
          <button class="btn btn-success btn-sm" id="btnBulkImportDir" style="display:none;" onclick="importSelectedProspects()">+ Jadikan Prospek (0)</button>
        </div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:30px;"><input type="checkbox" id="dirSelectAll" title="Pilih semua yang siap diprospek" onchange="toggleSelectAllDir(this.checked)"></th>
              <th>Calon Pelanggan</th>
              <th>Segmen &amp; Kota</th>
              <th>Kebutuhan</th>
              <th>Rekomendasi Paket</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="finderDirTbody"></tbody>
        </table>
      </div>
    </div>
  `;
  renderFinderDirectoryTable();
}

function openBandwidthCalcModal() {
  const cState = state.calc;
  const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
  const setChk = (id, v) => { const el = document.getElementById(id); if (el) el.checked = Boolean(v); };
  setVal('calcSegment', cState.segment || 'Sekolah');
  setVal('calcScale', cState.scale || 500);
  setVal('calcProfile', cState.profile || 'standard');
  setVal('calcDiscount', cState.discount || 0);
  setVal('calcContract', cState.contractMonths || 12);
  setVal('calcName', cState.name || '');
  setVal('calcCity', cState.city || '');
  setVal('calcLat', cState.lat || '');
  setVal('calcLng', cState.lng || '');
  setChk('calcNeedIp', cState.needIp);
  setChk('calcNeedWifi', cState.needWifi);
  setChk('calcNeedBackup', cState.needBackup);
  setVal('calcOtcMode', cState.otcMode || 'auto');
  setVal('calcCableMeters', cState.cableMeters ?? 150);
  setVal('calcOtcRate', cState.otcRate ?? 15000);

  updateBandwidthCalc();
  openModal('calcModal');
}
window.openBandwidthCalcModal = openBandwidthCalcModal;

function renderFinderDirectoryTable() {
  const tbody = document.getElementById('finderDirTbody');
  if (!tbody) return;
  const f = state.finder;
  const dirList = getFilteredDirectory();

  const titleEl = document.getElementById('finderDirTitle');
  if (titleEl) titleEl.textContent = `Target Pelanggan (${dirList.length} dari ${state.directory.length})`;

  const visibleReadyIds = dirList.filter((d) => !Number(d.is_imported)).map((d) => Number(d.id));
  f.selectedIds = f.selectedIds.filter((id) => visibleReadyIds.includes(Number(id)));

  const bulkBtn = document.getElementById('btnBulkImportDir');
  if (bulkBtn) {
    bulkBtn.style.display = f.selectedIds.length > 0 ? 'inline-flex' : 'none';
    bulkBtn.textContent = `+ Jadikan Prospek (${f.selectedIds.length})`;
  }
  const selectAllEl = document.getElementById('dirSelectAll');
  if (selectAllEl) {
    selectAllEl.checked = visibleReadyIds.length > 0 && visibleReadyIds.every((id) => f.selectedIds.includes(id));
  }

  if (!dirList.length) {
    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:26px;">Tidak ada target calon pelanggan yang sesuai dengan filter pencarian.</td></tr>';
    return;
  }

  tbody.innerHTML = dirList.map((d) => {
    const recPkg = findRecommendedPackageForTarget(d.segment, d.est_bandwidth_mbps);
    const matchedCust = state.customers.find((c) => c.company_name.toLowerCase() === d.name.toLowerCase());
    const hasGps = hasCoords(d.latitude, d.longitude);
    const isImported = Number(d.is_imported);
    const isChecked = f.selectedIds.includes(Number(d.id));

    return `
      <tr>
        <td>
          ${isImported ? '' : `<input type="checkbox" ${isChecked ? 'checked' : ''} onchange="toggleDirSelection(${d.id}, this.checked)">`}
        </td>
        <td>
          <div style="font-weight:700;font-size:13px;color:#0f172a;">${esc(d.name)}</div>
          <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;">
            ${esc(d.address)}${d.phone_hint ? ` • ☎ ${esc(d.phone_hint)}` : ''}
            ${hasGps ? ` • <a href="${mapsPinUrl(d.latitude, d.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;">📍 Peta ↗</a>` : ''}
          </div>
        </td>
        <td>
          <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            ${segmentBadge(d.segment)}
            <strong style="font-size:12.5px;">${esc(d.city)}</strong>
          </div>
          <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">${esc(d.sub_segment || '-')}${d.district ? ` • Kec. ${esc(d.district)}` : ''}</div>
        </td>
        <td class="nowrap">
          <strong style="font-size:13px;">${d.est_bandwidth_mbps} Mbps</strong>
          <div style="font-size:11px;color:var(--text-muted);">${Number(d.est_scale_value).toLocaleString('id-ID')} ${esc(d.est_scale_label)}</div>
        </td>
        <td class="nowrap">
          ${recPkg
            ? `<strong style="color:var(--primary);font-size:12.5px;">${rp(recPkg.mrc_price)}/bln</strong><div style="font-size:11px;color:var(--text-muted);">${esc(recPkg.code)} • SLA ${recPkg.sla_percent}%</div>`
            : '<span style="color:var(--text-muted);">-</span>'}
        </td>
        <td>
          <div style="display:flex;gap:5px;align-items:center;">
            <button class="btn btn-outline btn-sm" title="Lihat detail target" onclick="viewDirectoryProspect(${d.id})">👁 View</button>
            <button class="btn btn-outline btn-sm" title="Edit target" onclick="editDirectoryProspect(${d.id})">Edit</button>
            ${isImported
              ? (matchedCust
                  ? `<button class="btn btn-success btn-sm" title="Sudah terdaftar di prospek" onclick="openCustomerDetail(${matchedCust.id})">✓ Prospek</button>`
                  : '<span class="badge stage-aktif">✓ Terdaftar</span>')
              : `<button class="btn btn-primary btn-sm" onclick="importProspect(${d.id})">+ Prospek</button>`
            }
            <button class="btn btn-danger btn-sm" title="Hapus target" onclick="deleteDirectoryProspect(${d.id})">✕</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

function findRecommendedPackageForTarget(segment, targetMbps) {
  const segPkgs = state.packages.filter((p) => p.segment === segment || p.segment === 'Semua Segmen');
  const pool = segPkgs.length ? segPkgs : state.packages;
  if (!pool.length) return null;
  const need = Number(targetMbps || 0);
  return pool.reduce((best, cur) => {
    const curMeets = Number(cur.bandwidth_mbps) >= need;
    const bestMeets = Number(best.bandwidth_mbps) >= need;
    if (curMeets !== bestMeets) return curMeets ? cur : best;
    return Math.abs(Number(cur.bandwidth_mbps) - need) < Math.abs(Number(best.bandwidth_mbps) - need) ? cur : best;
  });
}

function showDetailViewModal({ badgesHtml = '', title = 'Detail', subtitle = '', bodyHtml = '', footerHtml = '' }) {
  const bEl = document.getElementById('dvBadges');
  const tEl = document.getElementById('dvTitle');
  const sEl = document.getElementById('dvSubtitle');
  const bodyEl = document.getElementById('dvBody');
  const footEl = document.getElementById('dvFooter');
  if (bEl) bEl.innerHTML = badgesHtml;
  if (tEl) tEl.textContent = title;
  if (sEl) sEl.textContent = subtitle;
  if (bodyEl) bodyEl.innerHTML = bodyHtml;
  if (footEl) {
    footEl.innerHTML = footerHtml || '<button type="button" class="btn btn-outline" onclick="closeModal(\'detailViewModal\')">Tutup</button>';
  }
  openModal('detailViewModal');
}

function viewDirectoryProspect(id) {
  const d = state.directory.find((x) => Number(x.id) === Number(id));
  if (!d) return;
  const recPkg = findRecommendedPackageForTarget(d.segment, d.est_bandwidth_mbps);
  const matchedCust = state.customers.find((c) => c.company_name.toLowerCase() === d.name.toLowerCase());
  const coordTxt = formatCoord(d.latitude, d.longitude);
  const distM = haversineMeters(d.latitude, d.longitude, d.coverage_lat, d.coverage_lng);
  const isImported = Number(d.is_imported);

  showDetailViewModal({
    badgesHtml: `${segmentBadge(d.segment)} <span class="badge ${isImported ? 'stage-aktif' : 'stage-prospek'}">${isImported ? 'Sudah Jadi Prospek' : 'Siap Approach'}</span>`,
    title: d.name,
    subtitle: `${d.sub_segment || d.segment} • ${d.city}${d.district ? ' (' + d.district + ')' : ''}`,
    bodyHtml: `
      <div class="dv-grid">
        <div class="dv-box full">
          <div class="dv-label">Alamat &amp; Kontak</div>
          <div class="dv-val">
            <strong>${esc(d.address || '-')}</strong><br>
            <span style="color:var(--text-muted);">Kota: ${esc(d.city)}${d.district ? ', Kec. ' + esc(d.district) : ''} • Telepon: <strong>${esc(d.phone_hint || '-')}</strong></span>
          </div>
        </div>
        <div class="dv-box">
          <div class="dv-label">Wilayah Layanan</div>
          <div class="dv-val">
            Kota / Kab: <strong>${esc(d.city)}</strong>
            ${d.district ? `<div style="font-size:12px;color:var(--text-muted);">Kecamatan / Kawasan: ${esc(d.district)}</div>` : ''}
          </div>
        </div>
        <div class="dv-box">
          <div class="dv-label">Titik Koordinat GPS</div>
          <div class="dv-val">
            ${coordTxt
              ? `<code>${esc(coordTxt)}</code><div style="margin-top:4px;font-size:12px;"><a href="${mapsPinUrl(d.latitude, d.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;">Buka Peta ↗</a></div>`
              : '<span style="color:var(--text-muted);">Koordinat belum diisi</span>'}
          </div>
        </div>
        <div class="dv-box">
          <div class="dv-label">Skala &amp; Kebutuhan Bandwidth</div>
          <div class="dv-val">
            <strong>${Number(d.est_scale_value || 0).toLocaleString('id-ID')} ${esc(d.est_scale_label || '')}</strong><br>
            Kebutuhan Ideal: <strong style="color:var(--primary);">${d.est_bandwidth_mbps} Mbps</strong>
          </div>
        </div>
        <div class="dv-box">
          <div class="dv-label">Rekomendasi Paket Terbaik</div>
          <div class="dv-val">
            ${recPkg
              ? `<strong>${esc(recPkg.code)} — ${esc(recPkg.name)}</strong><div style="font-size:12px;color:var(--primary);">${rp(recPkg.mrc_price)}/bln • OTC ${rp(recPkg.otc_price)} • SLA ${recPkg.sla_percent}%</div>`
              : '<span style="color:var(--text-muted);">Belum ada paket di segmen ini</span>'}
          </div>
        </div>
      </div>
    `,
    footerHtml: `
      <button type="button" class="btn btn-outline" onclick="closeModal('detailViewModal')">Tutup</button>
      <button type="button" class="btn btn-outline" onclick="closeModal('detailViewModal'); useDirInCalculator(${d.id});">🧮 Hitung di Kalkulator</button>
      <button type="button" class="btn btn-outline" onclick="closeModal('detailViewModal'); editDirectoryProspect(${d.id});">Edit Target</button>
      ${isImported
        ? (matchedCust ? `<button type="button" class="btn btn-success" onclick="closeModal('detailViewModal'); openCustomerDetail(${matchedCust.id});">Lihat Detail Prospek →</button>` : '')
        : `<button type="button" class="btn btn-primary" onclick="closeModal('detailViewModal'); importProspect(${d.id});">+ Jadikan Prospek</button>`}
    `,
  });
}
window.viewDirectoryProspect = viewDirectoryProspect;

function useDirInCalculator(id) {
  const d = state.directory.find((x) => Number(x.id) === Number(id));
  if (!d) return;
  state.calc.segment = d.segment || 'Sekolah';
  state.calc.scale = Number(d.est_scale_value || 100);
  state.calc.name = d.name || '';
  state.calc.city = d.city || '';
  state.calc.lat = d.latitude ?? '';
  state.calc.lng = d.longitude ?? '';
  state.calc.packageOverrideId = '';
  openBandwidthCalcModal();
}
window.useDirInCalculator = useDirInCalculator;

function setFinderCity(city) {
  state.finder.city = state.finder.city === city && city !== 'Semua' ? 'Semua' : city;
  const sel = document.getElementById('finderCitySelect');
  if (sel) sel.value = state.finder.city;
  renderView();
}
window.setFinderCity = setFinderCity;

function setFinderStatus(status) {
  state.finder.status = status;
  renderView();
}
window.setFinderStatus = setFinderStatus;

function setFinderSort(sort) {
  state.finder.sort = sort || 'newest';
  renderView();
}
window.setFinderSort = setFinderSort;

function resetFinderFilters() {
  state.finder.city = 'Semua';
  state.finder.status = 'all';
  state.finder.localSearch = '';
  state.finder.sort = 'newest';
  renderView();
}
window.resetFinderFilters = resetFinderFilters;

function setFinderSearch(val) {
  state.finder.localSearch = val;
  renderFinderDirectoryTable();
}
window.setFinderSearch = setFinderSearch;

function toggleDirSelection(id, checked) {
  const numId = Number(id);
  if (checked) {
    if (!state.finder.selectedIds.includes(numId)) state.finder.selectedIds.push(numId);
  } else {
    state.finder.selectedIds = state.finder.selectedIds.filter((x) => x !== numId);
  }
  renderFinderDirectoryTable();
}
window.toggleDirSelection = toggleDirSelection;

function toggleSelectAllDir(checked) {
  const dirList = getFilteredDirectory().filter((d) => !Number(d.is_imported)).map((d) => Number(d.id));
  state.finder.selectedIds = checked ? dirList : [];
  renderFinderDirectoryTable();
}
window.toggleSelectAllDir = toggleSelectAllDir;

async function importSelectedProspects() {
  if (!state.finder.selectedIds.length) return;
  try {
    const res = await api('import_prospects_bulk', { directory_ids: state.finder.selectedIds });
    state.finder.selectedIds = [];
    toast(`${res.imported} target berhasil terdaftar sebagai Prospek (${(res.lead_codes || []).join(', ')})`);
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.importSelectedProspects = importSelectedProspects;

function exportDirectoryCsv() {
  const rows = getFilteredDirectory();
  const header = ['Nama', 'Segmen', 'SubSegmen', 'Kota', 'Kecamatan', 'Alamat', 'Telepon', 'Skala', 'Satuan', 'Bandwidth_Mbps', 'Latitude', 'Longitude', 'Status'];
  const csvCell = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [header.join(',')].concat(rows.map((d) => [
    d.name, d.segment, d.sub_segment, d.city, d.district, d.address, d.phone_hint,
    d.est_scale_value, d.est_scale_label, d.est_bandwidth_mbps,
    d.latitude ?? '', d.longitude ?? '', Number(d.is_imported) ? 'Sudah Prospek' : 'Siap'
  ].map(csvCell).join(',')));
  const blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `direktori_target_${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}
window.exportDirectoryCsv = exportDirectoryCsv;

function onCalcSegmentChange() {
  state.calc.packageOverrideId = '';
  updateBandwidthCalc();
}
window.onCalcSegmentChange = onCalcSegmentChange;

function onCalcCoordInput(sourceEl = null) {
  handleCoordPairInput(document.getElementById('calcLat'), document.getElementById('calcLng'), updateBandwidthCalc, sourceEl);
}
window.onCalcCoordInput = onCalcCoordInput;

function onCalcPackageOverride(pkgId) {
  state.calc.packageOverrideId = pkgId;
  const pkg = state.packages.find((p) => String(p.id) === String(pkgId));
  if (pkg) {
    const rateEl = document.getElementById('calcOtcRate');
    const meterEl = document.getElementById('calcCableMeters');
    if (pkg.otc_mode === 'per_meter') {
      if (rateEl && Number(pkg.otc_per_meter) > 0) rateEl.value = pkg.otc_per_meter;
      if (meterEl && Number(pkg.otc_default_meters) > 0) meterEl.value = pkg.otc_default_meters;
    }
  }
  updateBandwidthCalc();
}
window.onCalcPackageOverride = onCalcPackageOverride;

function updateBandwidthCalc() {
  const seg = document.getElementById('calcSegment')?.value || state.calc.segment;
  const scale = Math.max(10, Number(document.getElementById('calcScale')?.value || 100));
  const prof = document.getElementById('calcProfile')?.value || state.calc.profile;
  const cityVal = document.getElementById('calcCity')?.value || '';
  const nameVal = document.getElementById('calcName')?.value || '';
  const latVal = document.getElementById('calcLat')?.value || '';
  const lngVal = document.getElementById('calcLng')?.value || '';
  const discount = Math.max(0, Math.min(50, Number(document.getElementById('calcDiscount')?.value || 0)));
  const contractMos = Math.max(1, Number(document.getElementById('calcContract')?.value || 12));
  const needIp = Boolean(document.getElementById('calcNeedIp')?.checked);
  const needWifi = Boolean(document.getElementById('calcNeedWifi')?.checked);
  const needBackup = Boolean(document.getElementById('calcNeedBackup')?.checked);
  const otcModeInput = document.getElementById('calcOtcMode')?.value || state.calc.otcMode || 'auto';
  const cableMeters = Math.max(0, Number(document.getElementById('calcCableMeters')?.value ?? state.calc.cableMeters ?? 150));
  const manualRate = Math.max(0, Number(document.getElementById('calcOtcRate')?.value ?? state.calc.otcRate ?? 15000));

  state.calc = {
    ...state.calc,
    segment: seg, scale, profile: prof, city: cityVal, name: nameVal,
    lat: latVal, lng: lngVal, discount, contractMonths: contractMos,
    needIp, needWifi, needBackup,
    otcMode: otcModeInput, cableMeters, otcRate: manualRate,
  };

  const labelEl = document.getElementById('calcScaleLabel');
  if (labelEl) {
    const calcLabels = {
      'Sekolah': 'Jumlah Siswa & Guru',
      'Hotel': 'Jumlah Kamar Hotel',
      'Mitra Reseller': 'Jumlah Pelanggan Aktif Mitra',
      'POP': 'Jumlah Unit OLT / Link POP',
      'Perusahaan Swasta': 'Jumlah Karyawan / Perangkat',
    };
    labelEl.textContent = calcLabels[seg] || 'Skala Kebutuhan';
  }

  const unitRates = { 'Sekolah': 0.25, 'Hotel': 1.5, 'Mitra Reseller': 2.0, 'POP': 100.0, 'Perusahaan Swasta': 1.2 };
  let mbpsPerUnit = unitRates[seg] || 1.2;
  if (prof === 'heavy') mbpsPerUnit *= 1.6;
  if (prof === 'enterprise') mbpsPerUnit *= 2.4;
  if (needWifi) mbpsPerUnit *= 1.15;
  if (needBackup) mbpsPerUnit *= 1.2;

  const minMbps = seg === 'POP' ? 500 : (seg === 'Mitra Reseller' ? 200 : 50);
  const rawMbps = Math.max(minMbps, Math.round((scale * mbpsPerUnit) / 50) * 50);
  const segPkgs = state.packages.filter((p) => p.segment === seg);
  const pool = segPkgs.length ? segPkgs : state.packages;

  let recPkg = pool[0] || null;
  if (state.calc.packageOverrideId) {
    const manual = pool.find((p) => String(p.id) === String(state.calc.packageOverrideId));
    if (manual) recPkg = manual;
  } else if (pool.length) {
    // Prefer smallest package that meets or exceeds rawMbps; fallback to highest capacity in segment
    const meeting = pool.filter((p) => Number(p.bandwidth_mbps) >= rawMbps);
    if (meeting.length) {
      recPkg = meeting.reduce((best, cur) => Number(cur.bandwidth_mbps) < Number(best.bandwidth_mbps) ? cur : best);
    } else {
      recPkg = pool.reduce((best, cur) => Number(cur.bandwidth_mbps) > Number(best.bandwidth_mbps) ? cur : best);
    }
  }

  const mrcBase = recPkg ? Number(recPkg.mrc_price) : (rawMbps * 25000);
  const pkgIsPerMeter = recPkg?.otc_mode === 'per_meter';
  const resolvedOtcMode = otcModeInput === 'auto' ? (pkgIsPerMeter ? 'per_meter' : 'flat') : otcModeInput;
  const cableGroupEl = document.getElementById('calcCableGroup');
  if (cableGroupEl) cableGroupEl.style.opacity = resolvedOtcMode === 'per_meter' ? '1' : '0.6';

  let otcBase = 0;
  let otcHint = 'Sekali Nominal';
  if (resolvedOtcMode === 'per_meter') {
    const rateUsed = (otcModeInput === 'auto' && pkgIsPerMeter) ? Number(recPkg.otc_per_meter || manualRate || 15000) : manualRate;
    const freeUsed = pkgIsPerMeter ? Number(recPkg.otc_free_meters || 0) : 0;
    const baseFee = pkgIsPerMeter ? Number(recPkg.otc_price || 0) : 0;
    const billableM = Math.max(0, cableMeters - freeUsed);
    otcBase = baseFee + (billableM * rateUsed);
    otcHint = `${cableMeters}m × ${rp(rateUsed)}/m${freeUsed > 0 ? ` (free ${freeUsed}m)` : ''}`;
  } else {
    otcBase = recPkg ? Number(recPkg.otc_price || 0) : 2000000;
  }

  const mrcNet = mrcBase * (1 - discount / 100);
  const ppnMrc = mrcNet * 0.11;
  const mrcPpn = mrcNet + ppnMrc;
  const otcPpn = otcBase * 1.11;
  const firstPay = mrcPpn + otcPpn;
  const tcv = (mrcPpn * contractMos) + otcPpn;
  const recRatio = (prof === 'enterprise' || needIp || needBackup) ? 'Dedicated 1:1 Simetris' : (recPkg?.ratio || '1:1');

  const box = document.getElementById('calcResultBox');
  if (!box) return;
  box.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
      <div style="min-width:0;flex:1;">
        <div style="font-size:11px;color:var(--primary);font-weight:700;letter-spacing:0.03em;">REKOMENDASI ENGINEERING (${esc(seg.toUpperCase())})</div>
        <div style="font-size:16.5px;font-weight:800;margin:2px 0;">Kebutuhan Ideal: ${rawMbps} Mbps <span style="font-size:12px;font-weight:600;color:var(--primary);">(${esc(recRatio)})</span></div>
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:4px;">
          <label style="font-size:12px;font-weight:600;">Paket:</label>
          <select class="form-control" style="width:auto;max-width:100%;padding:3px 8px;font-size:12px;" onchange="onCalcPackageOverride(this.value)">
            ${pool.map((p) => `<option value="${p.id}" ${recPkg && Number(p.id) === Number(recPkg.id) ? 'selected' : ''}>${esc(p.name)} (${p.bandwidth_mbps} Mbps • SLA ${p.sla_percent}%)</option>`).join('')}
          </select>
        </div>
        ${hasCoords(latVal, lngVal) ? `<div style="font-size:11.5px;color:var(--success);font-weight:700;margin-top:4px;">📍 Koordinat: <code>${esc(formatCoord(latVal, lngVal))}</code> <a href="${mapsPinUrl(latVal, lngVal)}" target="_blank" style="color:var(--primary-light);font-weight:600;margin-left:4px;">Peta ↗</a></div>` : ''}
      </div>
      <div style="text-align:right;">
        <div style="font-size:11px;color:var(--text-muted);">Tagihan Bulanan + PPN 11%</div>
        <div style="font-size:17px;font-weight:800;color:var(--primary);">${rp(mrcPpn)}<span style="font-size:11.5px;font-weight:600;">/bln</span></div>
        <div style="font-size:11px;color:var(--text-muted);">TCV ${contractMos} Bln: <strong>${rp(tcv)}</strong></div>
      </div>
    </div>

    <div class="calc-metrics-row">
      <div class="calc-metric-pill"><span style="color:var(--text-muted);display:block;">MRC Nett${discount > 0 ? ` (-${discount}%)` : ''}</span><strong>${rp(mrcNet)}</strong></div>
      <div class="calc-metric-pill"><span style="color:var(--text-muted);display:block;">PPN 11% (MRC)</span><strong>${rp(ppnMrc)}</strong></div>
      <div class="calc-metric-pill"><span style="color:var(--text-muted);display:block;">OTC (${esc(otcHint)})</span><strong>${rp(otcBase)}</strong></div>
      <div class="calc-metric-pill"><span style="color:var(--text-muted);display:block;">Bayar Awal (OTC+Bln1)</span><strong>${rp(firstPay)}</strong></div>
    </div>

    ${recPkg?.features ? `<div style="margin-top:7px;"><small style="color:#1e3a8a;">${esc(recPkg.features)}</small></div>` : ''}
  `;
  const footerActions = document.getElementById('calcFooterActions');
  if (footerActions) {
    footerActions.innerHTML = `
      <button type="button" class="btn btn-outline btn-sm" onclick="copyCalcSummary(${rawMbps}, ${recPkg ? recPkg.id : 'null'}, ${Math.round(mrcPpn)}, ${Math.round(otcBase)}, '${esc(otcHint)}')">Salin WA</button>
      <button type="button" class="btn btn-outline btn-sm" onclick="saveCalcToDirectory(${rawMbps})">+ Direktori</button>
      <button type="button" class="btn btn-primary" onclick="createLeadFromCalc(${rawMbps}, ${recPkg ? recPkg.id : 'null'}, ${Math.round(otcBase)}, '${resolvedOtcMode}')">Buat Prospek →</button>
    `;
  }
}
window.updateBandwidthCalc = updateBandwidthCalc;

async function saveCalcToDirectory(mbps) {
  const c = state.calc;
  const targetName = (c.name || '').trim();
  if (!targetName) {
    document.getElementById('calcName')?.focus();
    return toast('Isi Nama Instansi Target terlebih dahulu untuk menyimpan ke Direktori.', 'error');
  }
  try {
    await api('save_directory_prospect', {
      name: targetName,
      segment: c.segment,
      city: (c.city || '').trim() || 'Jakarta',
      district: '',
      address: '-',
      coverage_area_id: '',
      est_scale_value: c.scale || 100,
      est_bandwidth_mbps: mbps,
      latitude: c.lat || '',
      longitude: c.lng || '',
    });
    toast(`"${targetName}" ditambahkan ke Direktori Target!`);
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.saveCalcToDirectory = saveCalcToDirectory;

function copyCalcSummary(mbps, pkgId, mrcPpn, otc, otcHint = '') {
  const pkg = state.packages.find((p) => Number(p.id) === Number(pkgId));
  const c = state.calc;
  const text = `*Estimasi Layanan Internet ${state.settings.company_name || ''}*\n`
    + `Instansi: ${c.name || c.segment}\n`
    + `Segmen: ${c.segment} (Skala: ${c.scale})\n`
    + `Kebutuhan Bandwidth: ${mbps} Mbps\n`
    + `Rekomendasi Paket: ${pkg ? pkg.name : 'Custom'} (SLA ${pkg ? pkg.sla_percent : '99.8'}%)\n`
    + (c.discount > 0 ? `Diskon Kemitraan: ${c.discount}%\n` : '')
    + `Kontrak: ${c.contractMonths} Bulan\n`
    + `Biaya Bulanan (inc. PPN 11%): ${rp(mrcPpn)}/bln\n`
    + `Biaya Instalasi Awal (OTC): ${rp(otc)}${otcHint ? ` [${otcHint}]` : ''} (+PPN 11%)`;
  if (navigator.clipboard?.writeText) {
    navigator.clipboard.writeText(text).then(() => toast('Ringkasan estimasi disalin untuk WhatsApp!'));
  } else {
    toast('Clipboard tidak tersedia di browser ini', 'error');
  }
}
window.copyCalcSummary = copyCalcSummary;

function createLeadFromCalc(mbps, pkgId, computedOtc = null, resolvedMode = 'flat') {
  const c = state.calc;
  const pkg = state.packages.find((p) => Number(p.id) === Number(pkgId));
  const pkgOtc = pkg ? computePackageOtc(pkg, c.cableMeters) : { total: 2000000, rate: 15000, freeM: 0, base: 0 };
  const reqNotes = [];
  if (c.needIp) reqNotes.push('Butuh IP Public Static/VPN');
  if (c.needWifi) reqNotes.push('Butuh Managed Wi-Fi/Captive Portal');
  if (c.needBackup) reqNotes.push('Butuh Backup Link');

  closeModal('calcModal');
  openCustomerModal({
    company_name: c.name || '',
    segment: c.segment || 'Sekolah',
    city: c.city || '',
    district: '',
    coverage_area_id: '',
    latitude: hasCoords(c.lat, c.lng) ? c.lat : '',
    longitude: hasCoords(c.lat, c.lng) ? c.lng : '',
    bandwidth_need_mbps: pkg ? pkg.bandwidth_mbps : mbps,
    package_id: pkgId || '',
    estimated_mrc: pkg ? pkg.mrc_price : 3500000,
    estimated_otc: computedOtc !== null ? computedOtc : pkgOtc.total,
    install_otc_mode: resolvedMode || (pkg?.otc_mode || 'flat'),
    install_cable_m: resolvedMode === 'per_meter' ? (c.cableMeters || 150) : 0,
    install_rate_per_m: resolvedMode === 'per_meter' ? (pkg?.otc_mode === 'per_meter' && c.otcMode === 'auto' ? Number(pkg.otc_per_meter || c.otcRate) : (c.otcRate || 15000)) : 0,
    install_free_m: resolvedMode === 'per_meter' ? Number(pkg?.otc_free_meters || 0) : 0,
    install_base_otc: resolvedMode === 'per_meter' ? Number(pkg?.otc_price || 0) : 0,
    discount_percent: c.discount || 0,
    contract_months: c.contractMonths || (pkg ? pkg.contract_months : 12),
    scale_metric_value: c.scale || 100,
    notes: reqNotes.length ? 'Dari Kalkulator: ' + reqNotes.join(', ') + '.' : '',
  });
}
window.createLeadFromCalc = createLeadFromCalc;

function syncDirFormSegmentUI() {
  const seg = document.getElementById('dir_seg')?.value || 'Sekolah';
  const lbl = document.getElementById('dir_scale_bw_label');
  if (lbl) {
    const dirLabels = {
      'Sekolah': 'Est. Siswa & Bandwidth (Mbps)',
      'Hotel': 'Est. Kamar & Bandwidth (Mbps)',
      'Mitra Reseller': 'Est. Pelanggan Mitra & BW (Mbps)',
      'POP': 'Est. OLT/Link & Kapasitas (Mbps)',
      'Perusahaan Swasta': 'Est. Karyawan & Bandwidth (Mbps)',
    };
    lbl.textContent = dirLabels[seg] || 'Skala & Bandwidth (Mbps)';
  }
}
window.syncDirFormSegmentUI = syncDirFormSegmentUI;

function openDirFormModal() {
  state.finder.editId = '';
  document.getElementById('dirForm')?.reset();
  const heading = document.getElementById('dirFormHeading');
  if (heading) heading.textContent = 'Tambah Target Baru ke Direktori Pencarian';
  document.getElementById('dir_id').value = '';
  document.getElementById('dir_seg').value = 'Sekolah';
  document.getElementById('dir_scale').value = 150;
  document.getElementById('dir_bw').value = 200;
  const picEl = document.getElementById('dir_pic');
  if (picEl) picEl.value = '';
  const impBtn = document.getElementById('btnDirSaveImport');
  if (impBtn) impBtn.style.display = 'inline-flex';
  syncDirFormSegmentUI();
  openModal('dirFormModal');
  setTimeout(() => document.getElementById('dir_name')?.focus(), 40);
}
window.openDirFormModal = openDirFormModal;

function toggleDirForm(forceOpen = null) {
  if (forceOpen === false) {
    closeModal('dirFormModal');
  } else {
    openDirFormModal();
  }
}
window.toggleDirForm = toggleDirForm;

function editDirectoryProspect(id) {
  const d = state.directory.find((x) => Number(x.id) === Number(id));
  if (!d) return;
  state.finder.editId = String(d.id);
  const heading = document.getElementById('dirFormHeading');
  if (heading) heading.textContent = `Edit Target: ${d.name}`;
  document.getElementById('dir_id').value = d.id;
  document.getElementById('dir_name').value = d.name || '';
  document.getElementById('dir_seg').value = d.segment || 'Sekolah';
  syncDirFormSegmentUI();
  document.getElementById('dir_sub').value = d.sub_segment || '';
  document.getElementById('dir_city').value = d.city || '';
  document.getElementById('dir_district').value = d.district || '';
  if (document.getElementById('dir_pic')) document.getElementById('dir_pic').value = d.pic_hint || '';
  document.getElementById('dir_phone').value = d.phone_hint || '';
  document.getElementById('dir_addr').value = d.address || '';
  document.getElementById('dir_scale').value = d.est_scale_value || 100;
  document.getElementById('dir_bw').value = d.est_bandwidth_mbps || 100;
  document.getElementById('dir_lat').value = d.latitude ?? '';
  document.getElementById('dir_lng').value = d.longitude ?? '';
  const impBtn = document.getElementById('btnDirSaveImport');
  if (impBtn) impBtn.style.display = Number(d.is_imported) ? 'none' : 'inline-flex';
  openModal('dirFormModal');
  setTimeout(() => document.getElementById('dir_name')?.focus(), 40);
}
window.editDirectoryProspect = editDirectoryProspect;

async function submitDirectoryProspect(e) {
  e.preventDefault();
  const alsoImport = e.submitter?.dataset?.after === 'import';
  try {
    const editId = document.getElementById('dir_id').value;
    const res = await api('save_directory_prospect', {
      id: editId,
      name: document.getElementById('dir_name').value,
      segment: document.getElementById('dir_seg').value,
      sub_segment: document.getElementById('dir_sub').value,
      city: document.getElementById('dir_city').value,
      district: document.getElementById('dir_district').value,
      pic_hint: document.getElementById('dir_pic')?.value || '',
      phone_hint: document.getElementById('dir_phone').value,
      address: document.getElementById('dir_addr').value,
      coverage_area_id: '',
      est_scale_value: document.getElementById('dir_scale').value,
      est_bandwidth_mbps: document.getElementById('dir_bw').value,
      latitude: document.getElementById('dir_lat').value,
      longitude: document.getElementById('dir_lng').value,
      also_import: alsoImport ? 1 : 0,
    });
    state.finder.editId = '';
    closeModal('dirFormModal');
    if (res.promoted?.lead_code) {
      toast(`Target disimpan & masuk Prospek (${res.promoted.lead_code})`);
    } else {
      toast(editId ? 'Target direktori diperbarui' : 'Target ditambahkan ke Direktori Pencarian');
    }
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitDirectoryProspect = submitDirectoryProspect;

async function deleteDirectoryProspect(id) {
  if (!confirm('Hapus target ini dari direktori pencarian?')) return;
  try {
    await api('delete_directory_prospect', { id });
    toast('Target dihapus dari direktori');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.deleteDirectoryProspect = deleteDirectoryProspect;

async function importProspect(dirId) {
  try {
    const res = await api('import_prospect', { directory_id: dirId });
    toast(`Target berhasil terdaftar sebagai Prospek (${res.lead_code})`);
    await reloadData();
  } catch (e) {
    toast(e.message, 'error');
  }
}
window.importProspect = importProspect;

// 3. PIPELINE (KANBAN & TABLE + AUTO-ENGINE)
function getCustomerNetMrc(c) {
  return Number(c.estimated_mrc || 0) * (1 - Number(c.discount_percent || 0) / 100);
}

function getFollowupMeta(dateStr, stage) {
  if (!dateStr || ['aktif', 'batal'].includes(stage)) return null;
  const today = new Date().toISOString().slice(0, 10);
  if (dateStr < today) return { cls: 'overdue', label: `Terlambat (${dateStr})` };
  if (dateStr === today) return { cls: 'today', label: `Follow-up Hari Ini` };
  return { cls: 'upcoming', label: `Follow-up: ${dateStr}` };
}

function getCustomerDealMeta(c) {
  const today = new Date().toISOString().slice(0, 10);
  let score = 0;
  if (c.pic_name && c.pic_phone && c.pic_phone !== '-') score += 15;
  if (hasCoords(c.latitude, c.longitude)) score += 15;
  if (c.package_id && Number(c.estimated_mrc || 0) > 0) score += 20;
  if (c.survey_status === 'layak' || c.survey_status === 'perlu_tarikan') score += 20;
  else if (c.survey_status === 'terjadwal') score += 10;
  if (c.next_followup_date && c.next_followup_date >= today) score += 10;
  const norm = normalizeSimpleStage(c.stage);
  const stageBonus = { prospek: 5, survei: 10, penawaran: 15, aktif: 20, batal: 0 };
  score += stageBonus[norm] || 0;
  score = Math.max(10, Math.min(100, score));

  let chk = {};
  try { chk = JSON.parse(c.activation_checklist || '{}'); } catch (_) {}

  const color = score >= 80 ? '#059669' : (score >= 55 ? '#2563eb' : '#d97706');
  let nextAction = { label: '⚡ Auto Lanjut', nextStage: null, autoLetter: false };
  if (norm === 'prospek') {
    nextAction = { label: '⚡ Lanjut Survei', nextStage: 'survei', autoLetter: true };
  } else if (norm === 'survei') {
    if (c.survey_status === 'layak' || c.survey_status === 'perlu_tarikan') {
      nextAction = { label: '⚡ Penawaran & Closing', nextStage: 'penawaran', autoLetter: true };
    } else {
      nextAction = { label: '📍 Isi Survei', openTab: 'survey' };
    }
  } else if (norm === 'penawaran') {
    nextAction = { label: '⚡ Proses Aktivasi (SPK)', nextStage: 'aktivasi', autoLetter: true, openTabAfter: 'activation' };
  } else if (norm === 'aktif') {
    if (c.stage === 'aktivasi' || !chk.bast_signed) {
      nextAction = { label: '⚡ Selesaikan BAST & Aktifkan', openTab: 'activation' };
    } else {
      nextAction = { label: '📄 Terbitkan Invoice', letterType: 'invoice' };
    }
  }

  return { score, color, nextAction };
}

async function runPipelineAutoNext(id) {
  const c = state.customers.find((x) => Number(x.id) === Number(id));
  if (!c) return;
  const meta = getCustomerDealMeta(c);
  const act = meta.nextAction;
  if (act.openTab) {
    openCustomerDetail(c.id, act.openTab);
    return;
  }
  if (act.letterType) {
    await openStudioForCustomer(c.id, act.letterType);
    return;
  }
  if (act.nextStage) {
    try {
      const res = await api('move_stage', {
        id: c.id,
        stage: act.nextStage,
        auto_letter: Boolean(act.autoLetter),
        note: `Auto-Advance dari ${c.stage} ke ${act.nextStage}.`,
      });
      toast(res.letter?.letter_number
        ? `Tahap maju ke ${act.nextStage.toUpperCase()} & surat ${res.letter.letter_number} terbit otomatis!`
        : `Tahap diperbarui ke ${act.nextStage.toUpperCase()}`);
      if (act.openTabAfter && Number(state.pipeline.activeCustomerId) === Number(c.id)) {
        state.detailTab = act.openTabAfter;
      }
      await reloadData();
      if (res.letter?.letter_id) {
        openArchivedLetter(res.letter.letter_id);
      }
    } catch (err) {
      toast(err.message, 'error');
    }
  }
}
window.runPipelineAutoNext = runPipelineAutoNext;

async function runPipelineAutoPilot() {
  try {
    const res = await api('pipeline_auto_sweep', {});
    toast(`Auto-Pilot selesai (${res.scanned} prospek): ${res.pkg_matched} paket dipasangkan, ${res.followup_updated} jadwal follow-up & ${res.priority_updated} prioritas diperbarui!`);
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.runPipelineAutoPilot = runPipelineAutoPilot;

function openWhatsAppCustomer(id) {
  const c = state.customers.find((x) => Number(x.id) === Number(id));
  if (!c) return;
  const digits = (c.pic_phone || '').replace(/[^0-9]/g, '').replace(/^0/, '62');
  const msg = encodeURIComponent(
    `Halo ${c.pic_name} (${c.company_name}),\n`
    + `Saya ${c.assigned_sales || 'Tim Sales'} dari ${state.settings.company_name || 'VIRUZS'}.\n`
    + `Menindaklanjuti rencana layanan internet ${c.bandwidth_need_mbps} Mbps di lokasi ${c.city}. Apakah ada waktu untuk koordinasi hari ini?`
  );
  window.open(`https://wa.me/${digits}?text=${msg}`, '_blank');
}
window.openWhatsAppCustomer = openWhatsAppCustomer;

function getFilteredPipelineList() {
  const p = state.pipeline;
  const showLost = state.pipelineMode === 'lost';
  const today = new Date().toISOString().slice(0, 10);
  const qLocal = (p.localSearch || '').trim().toLowerCase();

  let list = filteredCustomers().filter((c) => showLost ? c.stage === 'batal' : c.stage !== 'batal');
  if (!showLost && p.stage && p.stage !== 'Semua') list = list.filter((c) => normalizeSimpleStage(c.stage) === p.stage);
  if (p.priority !== 'Semua') list = list.filter((c) => c.priority === p.priority);
  if (p.sales !== 'Semua') list = list.filter((c) => (c.assigned_sales || '') === p.sales);
  if (p.city !== 'Semua') list = list.filter((c) => (c.city || '') === p.city);
  if (p.followup === 'due') {
    list = list.filter((c) => c.next_followup_date && c.next_followup_date <= today && !['aktif', 'batal'].includes(c.stage));
  }
  if (p.surveyOnly) {
    list = list.filter((c) => c.survey_status === 'layak' || c.survey_status === 'perlu_tarikan');
  }
  if (qLocal) {
    list = list.filter((c) => [
      c.company_name, c.lead_code, c.pic_name, c.pic_phone, c.city, c.customer_cid, c.po_number, c.package_name
    ].join(' ').toLowerCase().includes(qLocal));
  }

  const prioRank = { tinggi: 3, sedang: 2, rendah: 1 };
  if (p.sort === 'deal_score') {
    list = [...list].sort((a, b) => getCustomerDealMeta(b).score - getCustomerDealMeta(a).score || getCustomerNetMrc(b) - getCustomerNetMrc(a));
  } else if (p.sort === 'mrc_desc') {
    list = [...list].sort((a, b) => getCustomerNetMrc(b) - getCustomerNetMrc(a));
  } else if (p.sort === 'priority') {
    list = [...list].sort((a, b) => (prioRank[b.priority] || 0) - (prioRank[a.priority] || 0));
  } else if (p.sort === 'followup') {
    list = [...list].sort((a, b) => (a.next_followup_date || '9999-99-99').localeCompare(b.next_followup_date || '9999-99-99'));
  }
  return list;
}

function renderFinderStageView(root, stageKey) {
  const p = state.pipeline;
  const stObj = STAGES.find((s) => s.key === stageKey) || STAGES[0];
  state.pipeline.stage = stObj.key;
  const baseCustomers = filteredCustomers();
  const stageAll = baseCustomers.filter((c) => c.stage !== 'batal' && normalizeSimpleStage(c.stage) === stObj.key);
  const lostCount = baseCustomers.filter((c) => c.stage === 'batal').length;
  const list = getFilteredPipelineList();

  const cityList = ['Semua', ...new Set(state.customers.map((c) => c.city).filter(Boolean))];
  const today = new Date().toISOString().slice(0, 10);
  const dueCount = stageAll.filter((c) => c.next_followup_date && c.next_followup_date <= today && c.stage !== 'aktif').length;
  const totalNetMrc = list.reduce((s, c) => s + getCustomerNetMrc(c), 0);
  const lettersTotal = stageAll.reduce((s, c) => s + Number(c.letter_count || 0), 0);
  const hasExtraFilter = p.priority !== 'Semua' || p.city !== 'Semua' || p.followup !== 'Semua' || (p.localSearch || '').trim() !== '' || p.sort !== 'deal_score';

  root.innerHTML = `
    <div class="finder-hero">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">${esc(stObj.label)}</h2>
          <p class="finder-hero-sub">${esc(stObj.full)} — ${esc(stObj.desc)}. Klik nama pelanggan atau 👁 View untuk membuka detail kerja langsung di halaman.</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>📋 Pelanggan di Tahap</span><strong>${stageAll.length}</strong></div>
          <div class="finder-stat-chip"><span>💰 Nilai MRC</span><strong>${rp(totalNetMrc)}/bln</strong></div>
          <div class="finder-stat-chip"><span>⏰ Jatuh Tempo</span><strong>${dueCount}</strong></div>
          <div class="finder-stat-chip"><span>📄 Surat Terbit</span><strong>${lettersTotal}</strong></div>
        </div>
      </div>
      <div class="finder-hero-actions">
        ${canManageCustomers() ? '<button type="button" class="btn btn-hero-glass" onclick="exportCustomersCsv()">Export CSV</button>' : ''}
        ${canManageCustomers() ? '<button type="button" class="btn btn-hero-accent" onclick="runPipelineAutoPilot()" title="Pasangkan paket otomatis dan perbarui jadwal follow-up">⚡ Rapikan Otomatis</button>' : ''}
        ${canManageCustomers() ? '<button type="button" class="btn btn-hero-white" onclick="openCustomerModal()">+ Prospek Baru</button>' : ''}
      </div>
    </div>

    <div class="card" style="margin-bottom:12px;">
      <div class="card-body" style="padding:10px 14px;">
        <div class="filter-bar" style="margin:0;">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong style="font-size:13px;color:#0f172a;">${list.length} Pelanggan</strong>
            ${lostCount > 0 ? `
              <div class="pill-group">
                <button type="button" class="pill-btn ${state.pipelineMode !== 'lost' ? 'active' : ''}" onclick="setPipelineMode('table')">Aktif (${stageAll.length})</button>
                <button type="button" class="pill-btn ${state.pipelineMode === 'lost' ? 'active' : ''}" onclick="setPipelineMode('lost')">Batal (${lostCount})</button>
              </div>
            ` : ''}
          </div>
          <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <input type="text" class="form-control" style="width:180px;padding:5px 8px;font-size:12px;" placeholder="Cari nama, PIC, kota, CID..." value="${esc(p.localSearch)}" oninput="setPipelineSearch(this.value)">
            <select class="form-control" style="width:auto;padding:5px 8px;font-size:12px;" onchange="setPipelineFilter('priority', this.value)">
              <option value="Semua" ${p.priority === 'Semua' ? 'selected' : ''}>Semua Prioritas</option>
              <option value="tinggi" ${p.priority === 'tinggi' ? 'selected' : ''}>Prioritas Tinggi</option>
              <option value="sedang" ${p.priority === 'sedang' ? 'selected' : ''}>Prioritas Sedang</option>
              <option value="rendah" ${p.priority === 'rendah' ? 'selected' : ''}>Prioritas Rendah</option>
            </select>
            <select class="form-control" style="width:auto;padding:5px 8px;font-size:12px;" onchange="setPipelineFilter('city', this.value)">
              ${cityList.map((ct) => `<option value="${esc(ct)}" ${p.city === ct ? 'selected' : ''}>${ct === 'Semua' ? 'Semua Kota' : esc(ct)}</option>`).join('')}
            </select>
            <select class="form-control" style="width:auto;padding:5px 8px;font-size:12px;" onchange="setPipelineFilter('sort', this.value)">
              <option value="deal_score" ${p.sort === 'deal_score' ? 'selected' : ''}>Urut: Skor Kesiapan</option>
              <option value="updated" ${p.sort === 'updated' ? 'selected' : ''}>Urut: Terbaru</option>
              <option value="mrc_desc" ${p.sort === 'mrc_desc' ? 'selected' : ''}>Urut: MRC Tertinggi</option>
              <option value="priority" ${p.sort === 'priority' ? 'selected' : ''}>Urut: Prioritas</option>
              <option value="followup" ${p.sort === 'followup' ? 'selected' : ''}>Urut: Follow-up Terdekat</option>
            </select>
            ${hasExtraFilter ? `<button type="button" class="btn btn-outline btn-sm" onclick="resetPipelineFilters()">Reset</button>` : ''}
          </div>
        </div>
      </div>
    </div>

    <div id="pipelineHost">
      ${renderPipelineTable(list)}
    </div>
  `;
}

function renderPipeline(root) {
  renderFinderStageView(root, state.finder.subView !== 'directory' ? state.finder.subView : 'prospek');
}

function setPipelineFilter(key, val) {
  state.pipeline[key] = val;
  if (key === 'stage') {
    if (val !== 'Semua') state.finder.subView = val;
    syncSidebarSubmenuActive();
    const stObj = STAGES.find((s) => s.key === val);
    document.getElementById('pageTitle').textContent = stObj ? stObj.label : 'Pencarian Pelanggan';
  }
  renderView();
}
window.setPipelineFilter = setPipelineFilter;

function setPipelineSearch(val) {
  state.pipeline.localSearch = val;
  const host = document.getElementById('pipelineHost');
  if (!host) return;
  host.innerHTML = renderPipelineTable(getFilteredPipelineList());
}
window.setPipelineSearch = setPipelineSearch;

function togglePipelineDueFilter() {
  state.pipeline.followup = state.pipeline.followup === 'due' ? 'Semua' : 'due';
  renderView();
}
window.togglePipelineDueFilter = togglePipelineDueFilter;

function togglePipelineSurveyFilter() {
  state.pipeline.surveyOnly = !state.pipeline.surveyOnly;
  renderView();
}
window.togglePipelineSurveyFilter = togglePipelineSurveyFilter;

function resetPipelineFilters() {
  const stageKeep = state.finder.subView && state.finder.subView !== 'directory' ? state.finder.subView : 'Semua';
  state.pipeline = { ...state.pipeline, priority: 'Semua', sales: 'Semua', city: 'Semua', stage: stageKeep, followup: 'Semua', surveyOnly: false, localSearch: '', sort: 'deal_score', selectedIds: [] };
  renderView();
}
window.resetPipelineFilters = resetPipelineFilters;

function exportCustomersCsv() {
  const rows = getFilteredPipelineList();
  const header = ['LeadCode', 'Instansi', 'Segmen', 'PIC', 'Telepon', 'Email', 'Kota', 'Latitude', 'Longitude', 'Bandwidth_Mbps', 'MRC', 'DiskonPct', 'OTC', 'Tahap', 'CID', 'PO'];
  const csvCell = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [header.join(',')].concat(rows.map((c) => [
    c.lead_code, c.company_name, c.segment, c.pic_name, c.pic_phone, c.pic_email,
    c.city, c.latitude ?? '', c.longitude ?? '', c.bandwidth_need_mbps, c.estimated_mrc, c.discount_percent || 0, c.estimated_otc, c.stage, c.customer_cid, c.po_number
  ].map(csvCell).join(',')));
  const blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `daftar_pelanggan_${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}
window.exportCustomersCsv = exportCustomersCsv;

function setPipelineMode(mode) {
  state.pipelineMode = mode === 'lost' ? 'lost' : 'table';
  state.pipeline.selectedIds = [];
  syncSidebarSubmenuActive();
  const stObj = STAGES.find((s) => s.key === state.finder.subView);
  const baseLabel = stObj ? stObj.label : 'Pencarian Pelanggan';
  document.getElementById('pageTitle').textContent = state.pipelineMode === 'lost' ? `${baseLabel} (Batal)` : baseLabel;
  renderView();
}
window.setPipelineMode = setPipelineMode;

function togglePipelineSelection(id, checked) {
  const numId = Number(id);
  if (checked) {
    if (!state.pipeline.selectedIds.includes(numId)) state.pipeline.selectedIds.push(numId);
  } else {
    state.pipeline.selectedIds = state.pipeline.selectedIds.filter((x) => x !== numId);
  }
  renderView();
}
window.togglePipelineSelection = togglePipelineSelection;

function toggleSelectAllPipeline(checked) {
  const list = getFilteredPipelineList().map((c) => Number(c.id));
  state.pipeline.selectedIds = checked ? list : [];
  renderView();
}
window.toggleSelectAllPipeline = toggleSelectAllPipeline;

async function bulkMovePipelineStage() {
  const ids = state.pipeline.selectedIds;
  const stage = document.getElementById('bulkPipelineStage')?.value;
  if (!ids.length || !stage) return;
  try {
    const res = await api('move_stages_bulk', { ids, stage });
    state.pipeline.selectedIds = [];
    toast(`${res.updated} pelanggan berhasil dipindahkan tahapnya.`);
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.bulkMovePipelineStage = bulkMovePipelineStage;

async function bulkDeletePipeline() {
  const ids = state.pipeline.selectedIds;
  if (!ids.length) return;
  if (!confirm(`Hapus permanen ${ids.length} pelanggan terpilih beserta aktivitas & suratnya?`)) return;
  try {
    const res = await api('delete_customers_bulk', { ids });
    state.pipeline.selectedIds = [];
    toast(`${res.deleted} pelanggan dihapus.`);
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.bulkDeletePipeline = bulkDeletePipeline;

function renderPipelineTable(list) {
  const isLost = state.pipelineMode === 'lost';
  const visibleIds = list.map((c) => Number(c.id));
  state.pipeline.selectedIds = state.pipeline.selectedIds.filter((id) => visibleIds.includes(Number(id)));
  const selCount = state.pipeline.selectedIds.length;
  const allChecked = visibleIds.length > 0 && visibleIds.every((id) => state.pipeline.selectedIds.includes(id));

  return `
    ${selCount > 0 ? `
      <div class="card" style="margin-bottom:10px;background:var(--primary-soft);border-color:#93c5fd;">
        <div class="card-body" style="padding:9px 14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
          <strong style="color:var(--primary);font-size:12.5px;">${selCount} pelanggan dipilih</strong>
          <div style="display:flex;gap:7px;align-items:center;flex-wrap:wrap;">
            <select id="bulkPipelineStage" class="form-control" style="width:auto;padding:4px 8px;font-size:12px;">
              ${STAGES.map((st) => `<option value="${st.key}">${esc(st.label)}</option>`).join('')}
              <option value="batal">Batal / Lost</option>
            </select>
            <button class="btn btn-primary btn-sm" onclick="bulkMovePipelineStage()">Pindah Tahap</button>
            <button class="btn btn-danger btn-sm" onclick="bulkDeletePipeline()">Hapus Terpilih</button>
          </div>
        </div>
      </div>
    ` : ''}

    <div class="card">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:30px;"><input type="checkbox" ${allChecked ? 'checked' : ''} onchange="toggleSelectAllPipeline(this.checked)"></th>
              <th>Pelanggan</th>
              <th>PIC &amp; Kontak</th>
              <th>Paket &amp; Tagihan</th>
              <th>Tahap &amp; Follow-Up</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            ${list.length ? list.map((c) => {
              const netMrc = getCustomerNetMrc(c);
              const fu = getFollowupMeta(c.next_followup_date, c.stage);
              const deal = getCustomerDealMeta(c);
              const checked = state.pipeline.selectedIds.includes(Number(c.id));
              return `
                <tr>
                  <td><input type="checkbox" ${checked ? 'checked' : ''} onchange="togglePipelineSelection(${c.id}, this.checked)"></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                      <button type="button" style="background:none;border:none;padding:0;text-align:left;cursor:pointer;font-weight:700;font-size:13px;color:#0f172a;" onclick="openCustomerDetail(${c.id})" title="Buka alur kerja pelanggan">${esc(c.company_name)}</button>
                      <span class="badge prio-${esc(c.priority)}" style="font-size:10px;">${esc(c.priority)}</span>
                      <span style="font-size:10.5px;font-weight:700;color:${deal.color};">${deal.score}%</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:4px;font-size:11.5px;color:var(--text-muted);">
                      ${segmentBadge(c.segment)}
                      <span>${esc(c.city)}</span>
                      ${hasCoords(c.latitude, c.longitude) ? `<a href="${mapsPinUrl(c.latitude, c.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;">Peta ↗</a>` : ''}
                      ${c.customer_cid ? `<code style="font-size:10.5px;">${esc(c.customer_cid)}</code>` : ''}
                    </div>
                  </td>
                  <td>
                    <div style="font-weight:600;">${esc(c.pic_name)}</div>
                    <div style="display:flex;align-items:center;gap:6px;margin-top:3px;font-size:11.5px;color:var(--text-muted);">
                      <span>${esc(c.pic_phone)}</span>
                      <button type="button" class="card-act-btn wa" onclick="openWhatsAppCustomer(${c.id})">WA ↗</button>
                    </div>
                  </td>
                  <td class="nowrap">
                    <strong style="color:var(--primary);font-size:13px;">${rp(netMrc)}/bln</strong>
                    <div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">
                      <strong>${c.bandwidth_need_mbps} Mbps</strong> • Survei: <strong>${esc(c.survey_status)}</strong>
                    </div>
                  </td>
                  <td>
                    <select class="form-control" style="width:auto;padding:4px 8px;font-size:12px;font-weight:600;" onchange="quickMoveStage(${c.id}, this.value)">
                      ${STAGES.map((st) => `<option value="${st.key}" ${normalizeSimpleStage(c.stage) === st.key ? 'selected' : ''}>${esc(st.label)}</option>`).join('')}
                      <option value="batal" ${c.stage === 'batal' ? 'selected' : ''}>Batal / Lost</option>
                    </select>
                    ${fu && fu.cls !== 'upcoming' ? `<div style="margin-top:4px;"><span class="followup-chip ${fu.cls}">⏰ ${esc(fu.label)}</span></div>` : ''}
                  </td>
                  <td class="nowrap">
                    <div style="display:flex;gap:4px;align-items:center;">
                      ${canManageCustomers() ? `<button type="button" class="lead-auto-btn" onclick="runPipelineAutoNext(${c.id})" title="Jalankan aksi otomatis tahap berikutnya">${esc(deal.nextAction.label)}</button>` : ''}
                      <button class="btn btn-outline btn-sm" onclick="openCustomerDetail(${c.id})">👁 View</button>
                      ${userRole() !== 'pelanggan' ? `<button class="btn btn-primary btn-sm" onclick="openStudioForCustomer(${c.id})">Surat</button>` : ''}
                      ${isLost && canManageCustomers()
                        ? `<button class="btn btn-success btn-sm" title="Pulihkan ke Prospek" onclick="quickMoveStage(${c.id}, 'prospek')">Pulihkan</button>`
                        : ''
                      }
                      ${canManageCustomers() ? `<button class="btn btn-danger btn-sm" title="Hapus permanen" onclick="deleteCustomer(${c.id})">✕</button>` : ''}
                    </div>
                  </td>
                </tr>
              `;
            }).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">Tidak ada data pelanggan pada tampilan ini.</td></tr>'}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

async function quickMoveStage(id, stage) {
  try {
    await api('move_stage', { id, stage });
    toast('Tahap pelanggan berhasil diperbarui');
    await reloadData();
  } catch (e) {
    toast(e.message, 'error');
  }
}
window.quickMoveStage = quickMoveStage;

// 4. ACTIVATION QUEUE (CLOSING -> AKTIF)
function renderActivation(root) {
  const list = filteredCustomers().filter((c) => ['closing', 'aktivasi', 'aktif'].includes(c.stage));
  root.innerHTML = `
    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Kontrol Closing, Provisioning NOC &amp; BAST (${list.length})</h3>
          <div style="font-size:12px;color:var(--text-muted);">Kelola nomor PO/PKS, penarikan Fiber Optic, konfigurasi IP/VLAN, Speedtest, hingga terbit BAST &amp; Invoice Awal.</div>
        </div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Pelanggan &amp; CID</th>
              <th>Tahap</th>
              <th>PO / Kontrak</th>
              <th>Parameter NOC (IP / VLAN / Test)</th>
              <th>Progress Checklist</th>
              <th>Aksi &amp; Dokumen Closing</th>
            </tr>
          </thead>
          <tbody>
            ${list.map((c) => {
              let chk = {};
              try { chk = JSON.parse(c.activation_checklist || '{}'); } catch (_) {}
              const doneCount = ['fo_pull', 'splicing', 'router_config', 'speedtest', 'bast_signed'].filter((k) => chk[k]).length;
              return `
                <tr>
                  <td>
                    ${segmentBadge(c.segment)}<br>
                    <strong>${esc(c.company_name)}</strong><br>
                    <small style="color:var(--primary);font-weight:700;">CID: ${esc(c.customer_cid || 'Belum terbit')}</small>
                    ${hasCoords(c.latitude, c.longitude) ? `<div style="font-size:11px;margin-top:2px;">📍 <code>${esc(formatCoord(c.latitude, c.longitude))}</code> <a href="${mapsPinUrl(c.latitude, c.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;">Peta ↗</a></div>` : ''}
                  </td>
                  <td>${stageBadge(c.stage)}<br><small>${c.activation_date ? 'RFS: ' + esc(c.activation_date) : 'Menunggu RFS'}</small></td>
                  <td><strong>${esc(c.po_number || '-')}</strong><br><small>Closing: ${esc(c.closing_date || '-')}</small></td>
                  <td>
                    <code>${esc(c.ip_address || 'IP Belum Set')}</code><br>
                    <small>${esc(c.vlan_id || '-')} | Test: ${c.speedtest_down_mbps || 0}/${c.speedtest_up_mbps || 0} Mbps (${c.latency_ms || 0} ms)</small>
                  </td>
                  <td>
                    <strong>${doneCount}/5 Tahap</strong>
                    <div class="bar-track" style="width:110px;margin-top:4px;"><div class="bar-fill" style="width:${doneCount * 20}%;background:#059669;"></div></div>
                  </td>
                  <td>
                    <div style="display:flex;gap:5px;flex-wrap:wrap;">
                      <button class="btn btn-primary btn-sm" onclick="openCustomerDetail(${c.id}, 'activation')">Atur NOC</button>
                      <button class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'spk_activation')">SPK</button>
                      <button class="btn btn-success btn-sm" onclick="openStudioForCustomer(${c.id}, 'bast')">BAST</button>
                      <button class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'invoice')">Invoice</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

// 5. PROFESSIONAL CORRESPONDENCE STUDIO
function renderCorrespondence(root) {
  const s = state.studio;
  const cust = state.customers.find((c) => Number(c.id) === Number(s.customerId)) || state.customers[0];
  if (cust && !s.customerId) s.customerId = cust.id;

  root.innerHTML = `
    <div class="studio-layout">
      <div class="card no-print">
        <div class="card-header">
          <h3 class="card-title">Pengaturan Dokumen Resmi</h3>
        </div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:12px;">
          <div class="form-group">
            <label>1. Pilih Pelanggan / Prospek</label>
            <select id="stCustomer" class="form-control" onchange="onStudioCustomerChange()">
              ${state.customers.map((c) => `<option value="${c.id}" ${Number(c.id) === Number(s.customerId) ? 'selected' : ''}>${esc(c.company_name)} (${esc(c.segment)})</option>`).join('')}
            </select>
          </div>

          <div class="form-group">
            <label>2. Jenis Surat Resmi (10 Template Lengkap)</label>
            <div class="letter-type-grid">
              ${LETTER_TYPES.map((lt) => `
                <button type="button" class="letter-type-btn ${s.letterType === lt.key ? 'active' : ''}" onclick="selectLetterType('${lt.key}')">
                  <div style="font-weight:700;font-size:11px;color:var(--primary);">${lt.code} • ${lt.stageHint}</div>
                  <div>${esc(lt.label)}</div>
                </button>
              `).join('')}
            </div>
          </div>

          ${s.letterType === 'service_change' ? `
            <div class="alert-box-soft" style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
              <div><strong>Mode Perubahan Paket Aktif:</strong> Pilih Paket Baru di bawah untuk membandingkan Upgrade/Downgrade, atau buka kalkulator prorata penuh.</div>
              <button type="button" class="btn btn-primary btn-xs" onclick="openServiceChangeModal(${Number(s.customerId)})">⚡ Buka Kalkulator Upgrade/Downgrade</button>
            </div>
          ` : ''}

          <div class="form-grid">
            <div class="form-group">
              <label>Tanggal Surat</label>
              <input type="date" id="stDate" class="form-control" value="${esc(s.letterDate)}" onchange="onStudioParamChange()">
            </div>
            <div class="form-group">
              <label>Berlaku / Jatuh Tempo</label>
              <input type="date" id="stValidUntil" class="form-control" value="${esc(s.validUntil)}" onchange="onStudioParamChange()">
            </div>
          </div>

          <div class="form-group">
            <label>Override Paket Layanan (Opsional)</label>
            <select id="stPackage" class="form-control" onchange="onStudioPackageChange()">
              <option value="">-- Gunakan Paket Pelanggan --</option>
              ${state.packages.map((p) => `<option value="${p.id}" ${String(p.id) === String(s.packageId) ? 'selected' : ''}>${esc(p.name)} (${rp(p.mrc_price)})</option>`).join('')}
            </select>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label>Diskon (%)</label>
              <input type="number" id="stDiscount" class="form-control" min="0" max="50" value="${esc(s.discount)}" placeholder="Otomatis" oninput="onStudioParamDebounced()">
            </div>
            <div class="form-group">
              <label>Kontrak (Bulan)</label>
              <input type="number" id="stContract" class="form-control" value="${esc(s.contractMonths)}" placeholder="Otomatis" oninput="onStudioParamDebounced()">
            </div>
          </div>

          <div class="form-group">
            <label>Catatan Tambahan / Klausul Khusus</label>
            <textarea id="stNotes" rows="2" class="form-control" placeholder="cth: Gratis instalasi untuk kontrak 24 bulan..." oninput="onStudioParamDebounced()">${esc(s.customNotes)}</textarea>
          </div>

          <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;background:var(--surface-alt);border-radius:8px;border:1px solid var(--border);">
            <label style="font-size:12.5px;font-weight:600;cursor:pointer;">
              <input type="checkbox" id="stEditableToggle" ${s.editable ? 'checked' : ''} onchange="toggleStudioEditable(this.checked)"> Mode Edit Teks Langsung di Kertas A4
            </label>
          </div>

          <div style="display:flex;flex-direction:column;gap:8px;margin-top:4px;">
            <button class="btn btn-primary" onclick="saveCurrentLetter()">💾 Simpan ke Arsip Surat Keluar</button>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
              <button class="btn btn-success" onclick="printStudioLetter()">🖨️ Cetak / PDF A4</button>
              <button class="btn btn-outline" onclick="downloadStudioWord()">📄 Download Word</button>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
              <button class="btn btn-outline btn-sm" onclick="shareWhatsApp()">💬 Kirim WhatsApp</button>
              <button class="btn btn-outline btn-sm" onclick="shareEmail()">📧 Kirim Email</button>
            </div>
          </div>
        </div>
      </div>

      <div>
        <div class="card no-print" style="margin-bottom:10px;">
          <div class="card-body" style="padding:9px 14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <div style="min-width:0;">
              <span style="font-size:11.5px;color:var(--text-muted);">Nomor Surat:</span>
              <strong id="stPreviewNumber" style="margin-left:5px;color:var(--primary);font-size:12.5px;">Memuat...</strong>
              <div id="stPreviewSubject" style="font-size:12px;font-weight:600;color:var(--text);"></div>
            </div>
            <div class="pill-group" id="stZoomBar">
              <button type="button" class="pill-btn ${s.zoom === 'auto' ? 'active' : ''}" onclick="setStudioZoom('auto')">Auto</button>
              <button type="button" class="pill-btn ${s.zoom === '70' ? 'active' : ''}" onclick="setStudioZoom('70')">70%</button>
              <button type="button" class="pill-btn ${s.zoom === '85' ? 'active' : ''}" onclick="setStudioZoom('85')">85%</button>
              <button type="button" class="pill-btn ${s.zoom === '100' ? 'active' : ''}" onclick="setStudioZoom('100')">100%</button>
            </div>
          </div>
        </div>
        <div class="preview-stage zoom-${esc(s.zoom)}" id="studioPreviewStage">
          <div id="studioPaperHost">Memuat pratinjau dokumen profesional...</div>
        </div>
      </div>
    </div>
  `;

  refreshStudioPreview();
}

async function openStudioForCustomer(customerId, letterType = null) {
  if (letterType === 'intro') {
    openLetterCustomizerModal(customerId, null, 'intro');
    return;
  }
  if (letterType === 'service_change') {
    openServiceChangeModal(customerId);
    return;
  }
  try {
    const res = await api('auto_issue_letter', { customer_id: customerId, letter_type: letterType });
    toast(`Surat otomatis diterbitkan: ${res.letter_number}`);
    await reloadData();
    if (res.letter_id) {
      openArchivedLetter(res.letter_id);
    }
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.openStudioForCustomer = openStudioForCustomer;

function selectLetterType(type) {
  state.studio.letterType = type;
  renderView();
}
window.selectLetterType = selectLetterType;

function setStudioZoom(z) {
  state.studio.zoom = z;
  const stage = document.getElementById('studioPreviewStage');
  if (stage) {
    stage.className = `preview-stage zoom-${z}`;
  }
  document.querySelectorAll('#stZoomBar .pill-btn').forEach((btn) => {
    const label = z === 'auto' ? 'Auto' : `${z}%`;
    btn.classList.toggle('active', btn.textContent.trim() === label);
  });
}
window.setStudioZoom = setStudioZoom;

function onStudioPackageChange() {
  state.studio.packageId = document.getElementById('stPackage')?.value || '';
  onStudioParamChange();
}
window.onStudioPackageChange = onStudioPackageChange;

function onStudioCustomerChange() {
  const s = state.studio;
  s.customerId = document.getElementById('stCustomer')?.value || s.customerId;
  s.packageId = '';
  s.discount = '';
  s.contractMonths = '';
  const pkgEl = document.getElementById('stPackage');
  const discEl = document.getElementById('stDiscount');
  const contEl = document.getElementById('stContract');
  if (pkgEl) pkgEl.value = '';
  if (discEl) discEl.value = '';
  if (contEl) contEl.value = '';
  refreshStudioPreview();
}
window.onStudioCustomerChange = onStudioCustomerChange;

function onStudioParamDebounced() {
  clearTimeout(previewDebounceTimer);
  previewDebounceTimer = setTimeout(() => onStudioParamChange(), 260);
}
window.onStudioParamDebounced = onStudioParamDebounced;

function onStudioParamChange() {
  const s = state.studio;
  s.customerId = document.getElementById('stCustomer')?.value || s.customerId;
  s.letterDate = document.getElementById('stDate')?.value || s.letterDate;
  s.validUntil = document.getElementById('stValidUntil')?.value || s.validUntil;
  s.discount = document.getElementById('stDiscount')?.value ?? '';
  s.contractMonths = document.getElementById('stContract')?.value ?? '';
  s.customNotes = document.getElementById('stNotes')?.value ?? '';
  refreshStudioPreview();
}
window.onStudioParamChange = onStudioParamChange;

function toggleStudioEditable(enabled) {
  state.studio.editable = enabled;
  const sheet = document.querySelector('#studioPaperHost .doc-sheet');
  if (sheet) {
    sheet.setAttribute('contenteditable', enabled ? 'true' : 'false');
    if (enabled) toast('Anda sekarang dapat mengedit teks surat langsung pada lembar A4.');
  }
}
window.toggleStudioEditable = toggleStudioEditable;

async function refreshStudioPreview() {
  const s = state.studio;
  if (!s.customerId) return;
  const payload = {
    customer_id: Number(s.customerId),
    letter_type: s.letterType,
    letter_date: s.letterDate,
    valid_until: s.validUntil,
    custom_notes: s.customNotes,
  };
  if (s.packageId) {
    payload.package_id = Number(s.packageId);
    const pkg = state.packages.find((p) => Number(p.id) === Number(s.packageId));
    if (pkg) {
      if (s.letterType === 'service_change') {
        payload.new_package_id = Number(pkg.id);
        payload.new_package_name = pkg.name;
        payload.new_mrc_base = Number(pkg.mrc_price);
        payload.new_bandwidth_mbps = Number(pkg.bandwidth_mbps);
      } else {
        payload.estimated_mrc = Number(pkg.mrc_price);
        payload.estimated_otc = Number(pkg.otc_price);
        payload.bandwidth_need_mbps = Number(pkg.bandwidth_mbps);
      }
    }
  }
  if (s.discount !== '') {
    if (s.letterType === 'service_change') payload.new_discount_percent = Number(s.discount);
    else payload.discount_percent = Number(s.discount);
  }
  if (s.contractMonths !== '') {
    if (s.letterType === 'service_change') payload.new_contract_months = Number(s.contractMonths);
    else payload.contract_months = Number(s.contractMonths);
  }

  try {
    const res = await api('preview_letter', payload);
    s.preview = res;
    const host = document.getElementById('studioPaperHost');
    const numEl = document.getElementById('stPreviewNumber');
    const subEl = document.getElementById('stPreviewSubject');
    if (host) {
      host.innerHTML = bustLetterAssetUrls(res.html);
      const sheet = host.querySelector('.doc-sheet');
      if (sheet && s.editable) sheet.setAttribute('contenteditable', 'true');
    }
    if (numEl) numEl.textContent = res.letter_number;
    if (subEl) subEl.textContent = res.subject;
  } catch (e) {
    toast(e.message, 'error');
  }
}

async function saveCurrentLetter() {
  const host = document.getElementById('studioPaperHost');
  const preview = state.studio.preview;
  if (!host || !preview) return;

  try {
    const res = await api('save_letter', {
      customer_id: Number(state.studio.customerId),
      letter_type: state.studio.letterType,
      letter_number: preview.letter_number,
      subject: preview.subject,
      letter_date: state.studio.letterDate,
      valid_until: state.studio.validUntil,
      content_html: host.innerHTML,
      status: 'final',
    });
    toast(`Surat berhasil disimpan ke Arsip (${res.letter_number})`);
    await reloadData(false);
    document.getElementById('navLetterCount').textContent = state.letters.length;
  } catch (e) {
    toast(e.message, 'error');
  }
}
window.saveCurrentLetter = saveCurrentLetter;

async function printHtmlDocument(htmlContent) {
  const printRoot = document.getElementById('printRoot');
  if (!printRoot) return;
  printRoot.innerHTML = htmlContent || '';
  printRoot.querySelectorAll('[contenteditable]').forEach((el) => el.removeAttribute('contenteditable'));
  const imgs = [...printRoot.querySelectorAll('img')];
  if (imgs.length) {
    await Promise.race([
      Promise.all(imgs.map((img) => (
        img.complete ? Promise.resolve() : new Promise((resolve) => {
          img.addEventListener('load', resolve, { once: true });
          img.addEventListener('error', resolve, { once: true });
        })
      ))),
      new Promise((resolve) => setTimeout(resolve, 600)),
    ]);
  }
  const sheet = printRoot.querySelector('.doc-sheet-viruzs');
  if (sheet) {
    try {
      // Measure true A4 print height (297mm ≈ 1122.5px at 96dpi) offscreen before opening print dialog
      printRoot.style.cssText = 'position:fixed;left:-9999px;top:0;display:block;width:210mm;visibility:hidden;pointer-events:none;';
      if (sheet.scrollHeight > 1118 && sheet.scrollHeight <= 1360) {
        sheet.classList.add('doc-print-compact');
      }
    } finally {
      printRoot.removeAttribute('style');
    }
  }
  window.print();
}

function printStudioLetter() {
  const host = document.getElementById('studioPaperHost');
  if (!host) return;
  printHtmlDocument(host.innerHTML);
}
window.printStudioLetter = printStudioLetter;

function bustLetterAssetUrls(html) {
  const raw = String(html || '');
  const v = window.__LETTER_LOGO_VER || '';
  if (!v || !raw.includes('viruzs-logo.png')) return raw;
  return raw.replace(/assets\/img\/viruzs-logo\.png(\?v=[^"'\s>]*)?/g, `assets/img/viruzs-logo.png?v=${v}`);
}

function inlineStationeryImagesForExport(rawHtml) {
  const wrap = document.createElement('div');
  wrap.innerHTML = rawHtml;
  const imgs = wrap.querySelectorAll('img');
  imgs.forEach((img) => {
    const src = img.getAttribute('src') || '';
    if (!src || src.startsWith('data:')) return;
    // Try finding an already-loaded matching <img> in document to extract crisp base64 data URI
    const loaded = Array.from(document.querySelectorAll('img')).find(
      (el) => el.complete && el.naturalWidth > 0 && (el.getAttribute('src') || '') === src
    );
    if (loaded) {
      try {
        const c = document.createElement('canvas');
        c.width = loaded.naturalWidth;
        c.height = loaded.naturalHeight;
        c.getContext('2d').drawImage(loaded, 0, 0);
        const mime = src.toLowerCase().split('?')[0].endsWith('.jpg') ? 'image/jpeg' : 'image/png';
        img.setAttribute('src', c.toDataURL(mime, 0.92));
        return;
      } catch (e) {
        // fallback below
      }
    }
    img.setAttribute('src', new URL(src, window.location.href).href);
  });
  return wrap.innerHTML;
}

function downloadWordDoc(filename, htmlContent) {
  const exportBody = inlineStationeryImagesForExport(htmlContent);
  const fullHtml = `
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
    <head><meta charset="utf-8"><title>${esc(filename)}</title>
    <style>
      body { font-family: 'Times New Roman', serif; font-size: 11pt; color: #111; }
      table { border-collapse: collapse; width: 100%; }
      .doc-table th { background: #491d74; color: #fff; padding: 6px; border: 1px solid #491d74; }
      .doc-table td { padding: 6px; border: 1px solid #cbd5e1; }
      .doc-info-table td { padding: 4px; border-bottom: 1px solid #cbd5e1; }
      .doc-viruzs-legal { color: #5f497a; font-weight: bold; font-size: 11.5pt; }
      .doc-viruzs-email-link { color: #0000ee; text-decoration: underline; }
      .doc-highlight-box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px; margin: 10px 0; }
      .doc-viruzs-watermark { display: none; }
      .text-right { text-align: right; }
      .text-center { text-align: center; }
    </style></head>
    <body>${exportBody}</body></html>`;
  const blob = new Blob(['\ufeff', fullHtml], { type: 'application/msword' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename.replace(/[^a-zA-Z0-9_-]/g, '_') + '.doc';
  a.click();
  URL.revokeObjectURL(url);
}

function downloadStudioWord() {
  const host = document.getElementById('studioPaperHost');
  const num = state.studio.preview?.letter_number || 'Surat_Resmi';
  if (host) downloadWordDoc(num, host.innerHTML);
}
window.downloadStudioWord = downloadStudioWord;

function shareWhatsApp() {
  const cust = state.customers.find((c) => Number(c.id) === Number(state.studio.customerId));
  const p = state.studio.preview;
  if (!cust || !p) return;
  const digits = (cust.pic_phone || '').replace(/[^0-9]/g, '').replace(/^0/, '62');
  const msg = encodeURIComponent(
    `Yth. ${cust.pic_name} (${cust.company_name}),\n\n` +
    `Berikut kami sampaikan informasi surat resmi dari ${state.settings.company_name}:\n` +
    `Nomor: ${p.letter_number}\n` +
    `Perihal: ${p.subject}\n\n` +
    `Dokumen PDF resmi kami lampirkan terpisah. Terima kasih.`
  );
  window.open(`https://wa.me/${digits}?text=${msg}`, '_blank');
}
window.shareWhatsApp = shareWhatsApp;

function shareEmail() {
  const cust = state.customers.find((c) => Number(c.id) === Number(state.studio.customerId));
  const p = state.studio.preview;
  if (!cust || !p) return;
  const subject = encodeURIComponent(`${p.subject} [${p.letter_number}]`);
  const body = encodeURIComponent(
    `Kepada Yth. ${cust.pic_name} - ${cust.company_name},\n\n` +
    `Dengan hormat,\nTerlampir kami sampaikan ${p.subject} dengan Nomor Surat ${p.letter_number}.\n\n` +
    `Hormat kami,\n${state.settings.sales_manager_name}\n${state.settings.company_name}`
  );
  window.location.href = `mailto:${cust.pic_email || ''}?subject=${subject}&body=${body}`;
}
window.shareEmail = shareEmail;

// 6. LETTERS ARCHIVE
function renderLettersArchive(root) {
  const q = state.searchQuery.trim().toLowerCase();
  const list = state.letters.filter((l) => {
    if (state.segmentFilter !== 'Semua' && l.segment !== state.segmentFilter) return false;
    if (!q) return true;
    return [l.letter_number, l.subject, l.recipient_company, l.recipient_name].join(' ').toLowerCase().includes(q);
  });

  root.innerHTML = `
    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Arsip Surat Keluar &amp; Dokumen Resmi (${list.length})</h3>
          <div style="font-size:12px;color:var(--text-muted);">Seluruh surat pengantar, penawaran harga, survei, PKS, SPK, BAST, dan invoice yang telah diterbitkan.</div>
        </div>
        <button class="btn btn-primary btn-sm" onclick="switchView('correspondence')">+ Buat Surat Baru</button>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nomor Surat</th>
              <th>Jenis &amp; Perihal</th>
              <th>Tujuan Pelanggan</th>
              <th>Tanggal</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            ${list.length ? list.map((l) => {
              const meta = LETTER_TYPES.find((t) => t.key === l.letter_type);
              return `
                <tr>
                  <td class="nowrap"><strong>${esc(l.letter_number)}</strong></td>
                  <td>
                    <span class="badge stage-penawaran">${esc(meta ? meta.label : l.letter_type)}</span><br>
                    <small>${esc(l.subject)}</small>
                  </td>
                  <td>
                    <strong>${esc(l.recipient_company)}</strong><br>
                    <small style="color:var(--text-muted)">${esc(l.recipient_name)} • ${esc(l.segment)}</small>
                  </td>
                  <td class="nowrap">${esc(l.letter_date)}</td>
                  <td><span class="badge ${l.status === 'disetujui' ? 'stage-aktif' : (l.status === 'terkirim' ? 'stage-closing' : 'stage-prospek')}">${esc(l.status.toUpperCase())}</span></td>
                  <td>
                    <div style="display:flex;gap:6px;">
                      <button class="btn btn-primary btn-sm" onclick="openArchivedLetter(${l.id})">Lihat / Cetak</button>
                      <button class="btn btn-danger btn-sm" onclick="deleteArchivedLetter(${l.id})">Hapus</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Belum ada arsip surat.</td></tr>'}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

function openArchivedLetter(letterId) {
  const l = state.letters.find((x) => Number(x.id) === Number(letterId));
  if (!l) return;
  state.activeArchiveLetterId = l.id;
  document.getElementById('lpTitle').textContent = `${l.letter_number} — ${l.recipient_company}`;
  document.getElementById('lpMeta').textContent = l.subject;
  const role = userRole();
  const isCustPortal = role === 'pelanggan';
  const canEditLetter = canIssueTypeClient(l.letter_type) && !isCustPortal;
  const canDelLetter = ['admin', 'sales'].includes(role);

  const statusEl = document.getElementById('lpStatusSelect');
  if (statusEl) {
    statusEl.style.display = canEditLetter ? 'inline-block' : 'none';
    statusEl.value = l.status;
  }
  const showBtn = (id, vis) => {
    const el = document.getElementById(id);
    if (el) el.style.display = vis ? 'inline-flex' : 'none';
  };
  showBtn('lpBtnCustomize', canEditLetter);
  showBtn('lpBtnEditToggle', canEditLetter);
  showBtn('lpBtnWa', !isCustPortal);
  showBtn('lpBtnEmail', !isCustPortal);
  showBtn('lpBtnDelete', canDelLetter);
  document.getElementById('lpContent').innerHTML = bustLetterAssetUrls(l.content_html);
  const saveBtn = document.getElementById('lpBtnSaveEdit');
  const editBtn = document.getElementById('lpBtnEditToggle');
  if (saveBtn) saveBtn.style.display = 'none';
  if (editBtn) editBtn.textContent = 'Edit Teks';
  openModal('letterPreviewModal');
}
window.openArchivedLetter = openArchivedLetter;

function openPreviewDocumentDirect({ letterNumber, subject, recipientCompany, html }) {
  state.activeArchiveLetterId = null;
  document.getElementById('lpTitle').textContent = `${letterNumber || 'Rate Card'} — ${recipientCompany || 'Umum'}`;
  document.getElementById('lpMeta').textContent = subject || '';
  const statusEl = document.getElementById('lpStatusSelect');
  if (statusEl) statusEl.style.display = 'none';
  ['lpBtnCustomize', 'lpBtnSaveEdit', 'lpBtnDelete', 'lpBtnWa', 'lpBtnEmail'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
  });
  const editBtn = document.getElementById('lpBtnEditToggle');
  if (editBtn) {
    editBtn.style.display = 'inline-flex';
    editBtn.textContent = 'Edit Teks';
  }
  document.getElementById('lpContent').innerHTML = bustLetterAssetUrls(html || '');
  openModal('letterPreviewModal');
}

function openRateCardModal(customerId = null) {
  const custSelect = document.getElementById('rc_customer_id');
  if (custSelect) {
    const opts = ['<option value="0">Umum / Calon Pelanggan (Tanpa Simpan Arsip Klien)</option>']
      .concat(state.customers.map((c) => `<option value="${c.id}">${esc(c.company_name)} (${esc(c.city)})</option>`));
    custSelect.innerHTML = opts.join('');
    custSelect.value = customerId ? String(customerId) : (state.customers[0]?.id ? String(state.customers[0].id) : '0');
  }
  const today = new Date().toISOString().slice(0, 10);
  const valid = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
  document.getElementById('rc_date').value = today;
  document.getElementById('rc_valid_until').value = valid;
  document.getElementById('rc_discount').value = 0;
  document.getElementById('rc_include_ppn').checked = true;
  if (document.getElementById('rc_show_otc_ppn')) document.getElementById('rc_show_otc_ppn').checked = true;
  if (document.getElementById('rc_otc_mode')) document.getElementById('rc_otc_mode').value = 'package';
  if (document.getElementById('rc_otc_flat')) document.getElementById('rc_otc_flat').value = 2500000;
  if (document.getElementById('rc_otc_rate_m')) document.getElementById('rc_otc_rate_m').value = 15000;
  if (document.getElementById('rc_otc_free_m')) document.getElementById('rc_otc_free_m').value = 50;
  if (document.getElementById('rc_otc_est_m')) document.getElementById('rc_otc_est_m').value = 150;
  onRateCardOtcModeChange();
  document.getElementById('rc_notes').value = '';
  document.getElementById('rc_manual_company').value = '';
  document.getElementById('rc_manual_pic').value = '';

  const listEl = document.getElementById('rc_package_list');
  const sortedPkgs = [...state.packages].sort((a, b) => Number(a.bandwidth_mbps || 0) - Number(b.bandwidth_mbps || 0) || Number(a.mrc_price || 0) - Number(b.mrc_price || 0));
  if (listEl) {
    listEl.innerHTML = sortedPkgs.length ? sortedPkgs.map((p) => {
      const m = calcPackageMetrics(p);
      return `
        <label class="rc-pkg-item">
          <input type="checkbox" class="rc-pkg-chk" value="${p.id}" data-bw="${m.download}" checked onchange="updateRateCardSelectedCount()">
          <div style="min-width:0;flex:1;">
            <div style="font-size:12.5px;font-weight:700;color:#0f172a;line-height:1.25;">${esc(p.name)}</div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">↑ ${formatSpeedMbps(m.upload)} / ↓ ${formatSpeedMbps(m.download)} • <strong style="color:var(--primary);">${rp(m.sell)}/bln</strong> • OTC ${rp(p.otc_price)}</div>
          </div>
        </label>
      `;
    }).join('') : '<div style="grid-column:1/-1;color:var(--text-muted);font-size:12px;padding:8px;">Belum ada paket layanan internet.</div>';
  }

  onRateCardCustomerChange();
  updateRateCardSelectedCount();
  openModal('rateCardModal');
}
window.openRateCardModal = openRateCardModal;

function onRateCardOtcModeChange() {
  const mode = document.getElementById('rc_otc_mode')?.value || 'package';
  const flatWrap = document.getElementById('rc_otc_flat_wrap');
  const pmWrap = document.getElementById('rc_otc_pm_wrap');
  const flatLbl = document.getElementById('rc_otc_flat_lbl');
  if (flatWrap) flatWrap.style.display = (mode === 'flat' || mode === 'per_meter') ? 'block' : 'none';
  if (pmWrap) pmWrap.style.display = mode === 'per_meter' ? 'block' : 'none';
  if (flatLbl) flatLbl.textContent = mode === 'per_meter' ? 'Biaya Dasar / Aktivasi (Rp)' : 'Biaya OTC Flat (Rp — 0 jika Gratis)';
}
window.onRateCardOtcModeChange = onRateCardOtcModeChange;

function onRateCardCustomerChange() {
  const cid = Number(document.getElementById('rc_customer_id')?.value || 0);
  const manualRow = document.getElementById('rc_manual_recipient_row');
  if (manualRow) manualRow.style.display = cid === 0 ? 'block' : 'none';
  syncRateCardSubject();
}
window.onRateCardCustomerChange = onRateCardCustomerChange;

function syncRateCardSubject() {
  const cid = Number(document.getElementById('rc_customer_id')?.value || 0);
  let targetName = 'Calon Pelanggan Korporat';
  if (cid > 0) {
    const c = state.customers.find((x) => Number(x.id) === cid);
    if (c) targetName = c.company_name;
  } else {
    const manual = document.getElementById('rc_manual_company')?.value?.trim();
    if (manual) targetName = manual;
  }
  const subjEl = document.getElementById('rc_subject');
  if (subjEl) subjEl.value = `Penawaran Daftar Harga Layanan Internet Fiber Optik - ${targetName}`;
}
window.syncRateCardSubject = syncRateCardSubject;

function updateRateCardSelectedCount() {
  const cnt = document.querySelectorAll('.rc-pkg-chk:checked').length;
  const el = document.getElementById('rc_selected_count');
  if (el) el.textContent = cnt;
}
window.updateRateCardSelectedCount = updateRateCardSelectedCount;

function selectRateCardPreset(mode) {
  document.querySelectorAll('.rc-pkg-chk').forEach((chk) => {
    const bw = Number(chk.dataset.bw || 0);
    if (mode === 'all') chk.checked = true;
    else if (mode === 'none') chk.checked = false;
    else if (mode === 'tier_mid') chk.checked = bw >= 100 && bw <= 500;
    else if (mode === 'tier_high') chk.checked = bw >= 1000;
  });
  updateRateCardSelectedCount();
}
window.selectRateCardPreset = selectRateCardPreset;

async function submitRateCardForm(e) {
  e.preventDefault();
  const packageIds = [...document.querySelectorAll('.rc-pkg-chk:checked')].map((x) => Number(x.value));
  if (!packageIds.length) {
    toast('Pilih minimal 1 paket internet untuk list harga.', 'error');
    return;
  }
  const cid = Number(document.getElementById('rc_customer_id')?.value || 0);
  try {
    const res = await api('issue_pricelist', {
      customer_id: cid,
      package_ids: packageIds,
      letter_date: document.getElementById('rc_date').value,
      valid_until: document.getElementById('rc_valid_until').value,
      subject: document.getElementById('rc_subject').value,
      discount_pct: Number(document.getElementById('rc_discount').value || 0),
      include_ppn: document.getElementById('rc_include_ppn').checked,
      otc_mode: document.getElementById('rc_otc_mode')?.value || 'package',
      otc_flat: Number(document.getElementById('rc_otc_flat')?.value || 0),
      otc_rate_per_m: Number(document.getElementById('rc_otc_rate_m')?.value || 15000),
      otc_free_m: Number(document.getElementById('rc_otc_free_m')?.value || 0),
      otc_est_m: Number(document.getElementById('rc_otc_est_m')?.value || 150),
      show_otc_ppn: Boolean(document.getElementById('rc_show_otc_ppn')?.checked),
      custom_notes: document.getElementById('rc_notes').value,
      recipient_company: document.getElementById('rc_manual_company')?.value || '',
      recipient_name: document.getElementById('rc_manual_pic')?.value || '',
    });
    closeModal('rateCardModal');
    if (res.saved && res.letter_id) {
      toast(`List Harga Resmi diterbitkan: ${res.letter_number}`);
      await reloadData();
      openArchivedLetter(res.letter_id);
    } else {
      toast(`Pratinjau List Harga siap dicetak (${res.letter_number})`);
      openPreviewDocumentDirect({
        letterNumber: res.letter_number,
        subject: res.subject,
        recipientCompany: res.recipient_company,
        html: res.html,
      });
    }
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitRateCardForm = submitRateCardForm;

function parseLetterCustomPresets() {
  try {
    const raw = state.settings?.custom_letter_presets;
    if (!raw) return {};
    return typeof raw === 'object' ? raw : JSON.parse(raw);
  } catch (_) {
    return {};
  }
}

function getDefaultSubjectForType(letterType, companyName, segment) {
  const presets = parseLetterCustomPresets();
  const segPreset = presets?.[segment] || {};
  if (letterType === 'intro') {
    if (segPreset.subject_template) {
      return segPreset.subject_template
        .replace(/\{pelanggan\}/gi, companyName)
        .replace(/\{brand\}/gi, state.settings?.company_name || 'VIRUZS');
    }
    return `Surat Pengantar & Profil Perusahaan Layanan Internet Fiber Optik untuk ${companyName}`;
  }
  const map = {
    pricelist: `Penawaran Daftar Harga Layanan Internet Fiber Optik - ${companyName}`,
    quotation: `Penawaran Harga Resmi Layanan Internet - ${companyName}`,
    survey_request: `Permohonan Izin & Surat Tugas Survei Teknis Lokasi - ${companyName}`,
    survey_result: `Laporan Hasil Survei & Kelayakan Teknis Jaringan - ${companyName}`,
    pks: `Perjanjian Kerja Sama Penyediaan Layanan Internet Korporat`,
    spk_activation: `Surat Perintah Kerja (SPK) Instalasi & Aktivasi Pelanggan - ${companyName}`,
    bast: `Berita Acara Aktivasi & Serah Terima Layanan (BAST) - ${companyName}`,
    invoice: `Proforma Invoice Pembayaran Awal & Biaya Layanan - ${companyName}`,
    service_change: `Addendum & Berita Acara Perubahan Paket Layanan Internet - ${companyName}`,
  };
  return map[letterType] || `Surat Resmi - ${companyName}`;
}

function openLetterCustomizerModal(customerId = null, letterId = null, forcedType = null) {
  const letter = letterId ? state.letters.find((x) => Number(x.id) === Number(letterId)) : null;
  const targetCustId = letter ? letter.customer_id : customerId;
  const cust = state.customers.find((c) => Number(c.id) === Number(targetCustId));
  if (!cust) return toast('Pilih pelanggan terlebih dahulu.', 'error');

  let metaOv = {};
  if (letter?.metadata_json) {
    try {
      const parsed = typeof letter.metadata_json === 'object' ? letter.metadata_json : JSON.parse(letter.metadata_json);
      if (parsed?.overrides) metaOv = parsed.overrides;
    } catch (_) {}
  }

  const seg = cust.segment || 'Perusahaan Swasta';
  const presets = parseLetterCustomPresets();
  const segPreset = presets?.[seg] || {};
  const defPitch = state.defaultSegmentPitches?.[seg] || { intro_paragraph: '', bullets: [] };
  const brandName = state.settings?.company_name || 'VIRUZS';

  const autoTypeMap = {
    prospek: 'intro', kualifikasi: 'intro', survei: 'survey_request',
    penawaran: 'quotation', closing: 'pks', aktivasi: 'spk_activation', aktif: 'bast',
  };
  const letterType = forcedType || letter?.letter_type || autoTypeMap[cust.stage] || 'intro';

  document.getElementById('lc_letter_id').value = letter ? letter.id : '';
  document.getElementById('lc_customer_id').value = cust.id;
  document.getElementById('lc_segment').value = seg;
  document.getElementById('lc_company_name').value = cust.company_name;
  document.getElementById('lc_type').value = letterType;
  document.getElementById('lc_date').value = letter?.letter_date || new Date().toISOString().slice(0, 10);

  const defaultHl = (segPreset.highlight_title || `Keunggulan Layanan {brand} untuk {pelanggan}:`)
    .replace(/\{pelanggan\}/gi, cust.company_name)
    .replace(/\{brand\}/gi, brandName);

  document.getElementById('lc_subject').value = metaOv.subject || letter?.subject || getDefaultSubjectForType(letterType, cust.company_name, seg);
  document.getElementById('lc_highlight_title').value = metaOv.highlight_title || defaultHl;

  const bulletsSource = (Array.isArray(metaOv.bullets) && metaOv.bullets.length)
    ? metaOv.bullets
    : (Array.isArray(segPreset.bullets) && segPreset.bullets.length ? segPreset.bullets : (defPitch.bullets || []));
  document.getElementById('lc_bullets').value = bulletsSource.join('\n');
  document.getElementById('lc_intro').value = metaOv.intro_paragraph || segPreset.intro_paragraph || defPitch.intro_paragraph || '';
  document.getElementById('lc_notes').value = metaOv.custom_notes || '';
  document.getElementById('lc_save_default').checked = false;

  const titleEl = document.getElementById('lcModalTitle');
  const subEl = document.getElementById('lcModalSubtitle');
  if (titleEl) titleEl.textContent = letter ? `⚙️ Atur Isi Surat: ${letter.letter_number}` : `⚙️ Buat Surat Custom: ${cust.company_name}`;
  if (subEl) subEl.textContent = `Pelanggan: ${cust.company_name} (${seg}) • Ubah Perihal, Judul Keunggulan, dan daftar keunggulan secara bebas.`;
  const saveLbl = document.getElementById('lc_save_default_label');
  if (saveLbl) saveLbl.textContent = `Simpan susunan Perihal & Keunggulan ini sebagai Default segmen "${seg}"`;

  onLcTypeChange();
  openModal('letterCustomizeModal');
}
window.openLetterCustomizerModal = openLetterCustomizerModal;

function onLcTypeChange() {
  const type = document.getElementById('lc_type')?.value || 'intro';
  const introBox = document.getElementById('lcIntroSection');
  if (introBox) introBox.style.display = type === 'intro' ? 'block' : 'none';
  if (!document.getElementById('lc_letter_id')?.value) {
    const comp = document.getElementById('lc_company_name')?.value || '';
    const seg = document.getElementById('lc_segment')?.value || 'Perusahaan Swasta';
    document.getElementById('lc_subject').value = getDefaultSubjectForType(type, comp, seg);
  }
}
window.onLcTypeChange = onLcTypeChange;

function applyLcSubjectPreset(prefix) {
  const comp = document.getElementById('lc_company_name')?.value || '';
  const el = document.getElementById('lc_subject');
  if (el) el.value = `${prefix.trim()} ${comp}`.trim();
}
window.applyLcSubjectPreset = applyLcSubjectPreset;

function loadLcDefaultBullets() {
  const seg = document.getElementById('lc_segment')?.value || 'Perusahaan Swasta';
  const comp = document.getElementById('lc_company_name')?.value || '';
  const brand = state.settings?.company_name || 'VIRUZS';
  const def = state.defaultSegmentPitches?.[seg] || { intro_paragraph: '', bullets: [] };
  document.getElementById('lc_highlight_title').value = `Keunggulan Layanan ${brand} untuk ${comp}:`;
  document.getElementById('lc_bullets').value = (def.bullets || []).join('\n');
  document.getElementById('lc_intro').value = def.intro_paragraph || '';
  toast(`Poin default segmen "${seg}" dimuat.`);
}
window.loadLcDefaultBullets = loadLcDefaultBullets;

function loadLcRetailPreset() {
  const comp = document.getElementById('lc_company_name')?.value || 'Gerai Retail';
  const brand = state.settings?.company_name || 'VIRUZS';
  document.getElementById('lc_subject').value = `Penawaran Kemitraan Layanan Internet Fiber Optik untuk ${comp}`;
  document.getElementById('lc_highlight_title').value = `Keunggulan Layanan ${brand} untuk ${comp}:`;
  document.getElementById('lc_intro').value = `Dalam operasional jaringan ritel modern dan gerai cabang, kestabilan koneksi internet sangat krusial untuk kelancaran transaksi kasir POS, pembayaran QRIS/EDC, sinkronisasi stok real-time, serta pemantauan CCTV terpusat.`;
  document.getElementById('lc_bullets').value = [
    'Koneksi Kasir POS, EDC & QRIS Anti-Putus: Jalur fiber optik stabil dengan latensi rendah untuk kelancaran transaksi pelanggan setiap saat.',
    'Dukungan VPN & Sinkronisasi Sistem Pusat–Cabang: Memastikan pelaporan stok, ERP, dan transaksi harian antar gerai berjalan real-time.',
    'Jaminan SLA Tinggi & Opsi Jalur Redundan: Menjaga operasional toko tetap online sepanjang jam buka tanpa gangguan.',
    'Respon Teknis NOC Siaga 24/7: Penanganan proaktif dan dukungan tim lapangan cepat untuk seluruh titik lokasi usaha.',
  ].join('\n');
  toast('Preset Retail / Minimarket diterapkan!');
}
window.loadLcRetailPreset = loadLcRetailPreset;

function clearLcBullets() {
  document.getElementById('lc_bullets').value = '';
  document.getElementById('lc_bullets')?.focus();
}
window.clearLcBullets = clearLcBullets;

async function resetSegmentLetterPreset() {
  const seg = document.getElementById('lc_segment')?.value || '';
  if (!seg) return;
  try {
    await api('reset_letter_preset', { segment: seg });
    toast(`Default surat segmen "${seg}" dikembalikan ke bawaan awal.`);
    await reloadData(false);
    loadLcDefaultBullets();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.resetSegmentLetterPreset = resetSegmentLetterPreset;

async function submitLetterCustomizerForm(e) {
  e.preventDefault();
  try {
    const res = await api('customize_letter', {
      letter_id: document.getElementById('lc_letter_id').value || null,
      customer_id: document.getElementById('lc_customer_id').value,
      segment: document.getElementById('lc_segment').value,
      letter_type: document.getElementById('lc_type').value,
      letter_date: document.getElementById('lc_date').value,
      subject: document.getElementById('lc_subject').value,
      highlight_title: document.getElementById('lc_highlight_title').value,
      bullets: document.getElementById('lc_bullets').value,
      intro_paragraph: document.getElementById('lc_intro').value,
      custom_notes: document.getElementById('lc_notes').value,
      save_segment_default: document.getElementById('lc_save_default').checked,
    });
    closeModal('letterCustomizeModal');
    toast(`Surat diperbarui & siap dicetak (${res.letter_number})`);
    await reloadData();
    if (res.letter_id) {
      openArchivedLetter(res.letter_id);
    }
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitLetterCustomizerForm = submitLetterCustomizerForm;

async function deleteArchivedLetter(id, closePreview = false) {
  if (!id) return;
  if (!confirm('Hapus surat ini dari arsip?')) return;
  try {
    await api('delete_letter', { id });
    if (closePreview) {
      closeModal('letterPreviewModal');
      if (Number(state.activeArchiveLetterId) === Number(id)) state.activeArchiveLetterId = null;
    }
    toast('Surat dihapus');
    await reloadData();
  } catch (e) {
    toast(e.message, 'error');
  }
}
window.deleteArchivedLetter = deleteArchivedLetter;

// 7. PACKAGES (PAKET LAYANAN INTERNET: NAMA, UPLOAD/DOWNLOAD, MODAL, JUAL, MARGIN)
function formatSpeedMbps(val) {
  const n = Number(val || 0);
  if (n >= 1000) {
    return `${(n / 1000).toFixed(1).replace(/\.0$/, '')} Gbps`;
  }
  return `${n} Mbps`;
}

function computePackageOtc(p, metersOverride = null) {
  const mode = p?.otc_mode === 'per_meter' ? 'per_meter' : 'flat';
  const base = Math.max(0, Number(p?.otc_price || 0));
  if (mode !== 'per_meter') {
    return { mode: 'flat', base, rate: 0, freeM: 0, meters: 0, billableM: 0, total: base };
  }
  const rate = Math.max(0, Number(p?.otc_per_meter || 0));
  const freeM = Math.max(0, Number(p?.otc_free_meters || 0));
  const meters = Math.max(0, Number(metersOverride !== null ? metersOverride : (p?.otc_default_meters || 150)));
  return { mode: 'per_meter', base, rate, freeM, meters, billableM: Math.max(0, meters - freeM), total: base + Math.max(0, meters - freeM) * rate };
}

function calcPackageMetrics(p) {
  const upload = Math.max(1, Number(p.upload_mbps || p.bandwidth_mbps || 1));
  const download = Math.max(1, Number(p.download_mbps || p.bandwidth_mbps || 1));
  const bw = Math.max(upload, download);
  const cost = Math.max(0, Number(p.cost_price || 0));
  const sell = Math.max(0, Number(p.mrc_price || 0));
  const sellPpn = Math.round(sell * 1.11);
  const margin = sell - cost;
  const marginPct = sell > 0 ? Math.round((margin / sell) * 1000) / 10 : 0;
  return { upload, download, bw, cost, sell, sellPpn, margin, marginPct };
}

function getFilteredPackages() {
  const pv = state.pkgView;
  const qGlobal = state.searchQuery.trim().toLowerCase();
  const qLocal = (pv.localSearch || '').trim().toLowerCase();

  let list = state.packages.filter((p) => {
    const hay = [p.name, p.upload_mbps, p.download_mbps, p.bandwidth_mbps].join(' ').toLowerCase();
    if (qGlobal && !hay.includes(qGlobal)) return false;
    if (qLocal && !hay.includes(qLocal)) return false;
    return true;
  });

  list = [...list];
  if (pv.sort === 'margin_desc') {
    list.sort((a, b) => calcPackageMetrics(b).margin - calcPackageMetrics(a).margin);
  } else if (pv.sort === 'speed_desc') {
    list.sort((a, b) => calcPackageMetrics(b).download - calcPackageMetrics(a).download);
  } else if (pv.sort === 'sell_asc') {
    list.sort((a, b) => calcPackageMetrics(a).sell - calcPackageMetrics(b).sell);
  } else if (pv.sort === 'sell_desc') {
    list.sort((a, b) => calcPackageMetrics(b).sell - calcPackageMetrics(a).sell);
  } else if (pv.sort === 'name') {
    list.sort((a, b) => (a.name || '').localeCompare(b.name || ''));
  } else {
    list.sort((a, b) => calcPackageMetrics(a).download - calcPackageMetrics(b).download || calcPackageMetrics(a).sell - calcPackageMetrics(b).sell);
  }
  return list;
}

function setPackageFilterField(field, val) {
  state.pkgView[field] = val;
  if (field === 'localSearch') {
    renderPackageContentOnly();
    return;
  }
  renderView();
}
window.setPackageFilterField = setPackageFilterField;

function resetPackageFilters() {
  state.pkgView.sort = 'speed_asc';
  state.pkgView.localSearch = '';
  renderView();
}
window.resetPackageFilters = resetPackageFilters;

function renderPackageCollectionHtml(list) {
  const showCostMargin = canSeeCostMargin();
  const canEditPkg = canManagePackages();
  const canDelPkg = userRole() === 'admin';

  if (!list.length) {
    return `
      <div class="card" style="padding:36px 20px;text-align:center;">
        <div style="font-size:28px;margin-bottom:8px;">📦</div>
        <div style="font-weight:700;font-size:15px;margin-bottom:4px;">Belum ada paket layanan internet yang sesuai</div>
        <div style="font-size:12.5px;color:var(--text-muted);margin-bottom:14px;">Tambahkan paket baru atau ubah kata kunci pencarian.</div>
        ${canEditPkg ? '<button type="button" class="btn btn-primary btn-sm" onclick="openPackageModal()">+ Tambah Paket</button>' : ''}
      </div>
    `;
  }

  return `
    <div class="card">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Paket</th>
              <th>Upload / Download</th>
              ${showCostMargin ? '<th>Modal</th>' : ''}
              <th>Jual</th>
              ${showCostMargin ? '<th>Margin</th>' : ''}
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            ${list.map((p) => {
              const m = calcPackageMetrics(p);
              const marginColor = m.margin > 0 ? '#047857' : (m.margin === 0 ? '#b45309' : '#b91c1c');
              const marginBg = m.margin > 0 ? '#ecfdf5' : (m.margin === 0 ? '#fef3c7' : '#fee2e2');
              return `
                <tr>
                  <td>
                    <strong style="font-size:13.5px;color:#0f172a;">${esc(p.name)}</strong>
                  </td>
                  <td class="nowrap">
                    <strong>↑ ${m.upload} Mbps / ↓ ${m.download} Mbps</strong>
                  </td>
                  ${showCostMargin ? `<td class="nowrap"><strong>${rp(m.cost)}</strong></td>` : ''}
                  <td class="nowrap">
                    <strong style="color:var(--primary);">${rp(m.sell)}</strong><br>
                    <small style="color:var(--text-muted);">+PPN 11%: ${rp(m.sellPpn)}</small>
                  </td>
                  ${showCostMargin ? `
                    <td class="nowrap">
                      <strong style="color:${marginColor};">${m.margin >= 0 ? '+' : ''}${rp(m.margin)}</strong>
                      <span style="margin-left:5px;padding:2px 7px;border-radius:999px;font-size:11px;font-weight:700;background:${marginBg};color:${marginColor};">${m.marginPct}%</span>
                    </td>
                  ` : ''}
                  <td class="nowrap">
                    <div style="display:flex;gap:5px;align-items:center;">
                      <button type="button" class="btn btn-outline btn-sm" onclick="viewPackage(${p.id})">👁 View</button>
                      ${canEditPkg ? `<button type="button" class="btn btn-outline btn-sm" onclick="editPackage(${p.id})">Edit</button>` : ''}
                      ${canDelPkg ? `<button type="button" class="btn btn-danger btn-sm" onclick="deletePackage(${p.id})" title="Hapus paket">✕</button>` : ''}
                    </div>
                  </td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

function renderPackageContentOnly() {
  const host = document.getElementById('pkgCollectionHost');
  const countEl = document.getElementById('pkgFilteredCountLabel');
  if (!host) return;
  const list = getFilteredPackages();
  if (countEl) countEl.textContent = `${list.length} dari ${state.packages.length} Paket`;
  host.innerHTML = renderPackageCollectionHtml(list);
}

function renderPackages(root) {
  const pv = state.pkgView;
  const list = getFilteredPackages();
  const countAll = state.packages.length;
  const metrics = state.packages.map(calcPackageMetrics);
  const avgCost = countAll ? Math.round(metrics.reduce((s, m) => s + m.cost, 0) / countAll) : 0;
  const avgSell = countAll ? Math.round(metrics.reduce((s, m) => s + m.sell, 0) / countAll) : 0;
  const avgMargin = countAll ? Math.round(metrics.reduce((s, m) => s + m.margin, 0) / countAll) : 0;
  const avgMarginPct = avgSell > 0 ? Math.round((avgMargin / avgSell) * 1000) / 10 : 0;
  const maxDown = countAll ? Math.max(...metrics.map((m) => m.download)) : 0;
  const minDown = countAll ? Math.min(...metrics.map((m) => m.download)) : 0;
  const hasFilter = (pv.localSearch || '').trim() !== '' || pv.sort !== 'speed_asc';
  const showCostMargin = canSeeCostMargin();
  const canEditPkg = canManagePackages();

  root.innerHTML = `
    <div class="finder-hero">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">Paket Layanan Internet</h2>
          <p class="finder-hero-sub">${showCostMargin
            ? 'Kelola daftar paket internet: Nama Paket, kecepatan Upload / Download, Harga Modal, Harga Jual, dan Margin otomatis.'
            : 'Katalog kecepatan dan harga jual resmi untuk penawaran pelanggan (Harga Modal &amp; Margin dikelola oleh Admin/Finance).'}</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>📦 Total Paket</span><strong>${countAll}</strong></div>
          <div class="finder-stat-chip"><span>⚡ Kecepatan</span><strong>${minDown}–${maxDown} Mbps</strong></div>
          ${showCostMargin ? `<div class="finder-stat-chip"><span>💰 Rata-rata Modal</span><strong>${rp(avgCost)}</strong></div>` : ''}
          ${showCostMargin ? `<div class="finder-stat-chip"><span>📈 Rata-rata Margin</span><strong>${rp(avgMargin)} (${avgMarginPct}%)</strong></div>` : ''}
        </div>
      </div>
      <div class="finder-hero-actions">
        ${canEditPkg ? '<button type="button" class="btn btn-hero-glass" onclick="exportPackagesCsv()">Export CSV</button>' : ''}
        <button type="button" class="btn btn-hero-accent" onclick="openRateCardModal()">📋 Cetak List Harga</button>
        ${canEditPkg ? '<button type="button" class="btn btn-hero-white" onclick="openPackageModal()">+ Tambah Paket</button>' : ''}
      </div>
    </div>

    <div class="pipeline-kpi-strip">
      <div class="pipeline-kpi-box" style="flex-direction:column;align-items:flex-start;gap:4px;">
        <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.04em;">Total Paket</div>
        <div style="font-size:20px;font-weight:800;line-height:1.15;">${countAll} Paket</div>
        <div style="font-size:11.5px;color:var(--text-muted);">Rentang ${minDown}–${maxDown} Mbps</div>
      </div>
      ${showCostMargin ? `
        <div class="pipeline-kpi-box" style="flex-direction:column;align-items:flex-start;gap:4px;">
          <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.04em;">Rata-rata Harga Modal</div>
          <div style="font-size:20px;font-weight:800;line-height:1.15;">${rp(avgCost)}</div>
          <div style="font-size:11.5px;color:var(--text-muted);">Biaya dasar rata-rata per paket</div>
        </div>
      ` : ''}
      <div class="pipeline-kpi-box" style="flex-direction:column;align-items:flex-start;gap:4px;">
        <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.04em;">Rata-rata Harga Jual</div>
        <div style="font-size:20px;font-weight:800;color:var(--primary);line-height:1.15;">${rp(avgSell)}</div>
        <div style="font-size:11.5px;color:var(--text-muted);">+PPN 11%: <strong>${rp(Math.round(avgSell * 1.11))}</strong></div>
      </div>
      ${showCostMargin ? `
        <div class="pipeline-kpi-box" style="flex-direction:column;align-items:flex-start;gap:4px;">
          <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:0.04em;">Rata-rata Margin</div>
          <div style="font-size:20px;font-weight:800;color:#047857;line-height:1.15;">+${rp(avgMargin)}</div>
          <div style="font-size:11.5px;color:var(--text-muted);">Profit rata-rata <strong>${avgMarginPct}%</strong></div>
        </div>
      ` : ''}
    </div>

    <div class="card" style="margin-bottom:14px;">
      <div class="card-body" style="padding:11px 14px;">
        <div class="pkg-toolbar">
          <div class="pkg-toolbar-left">
            <strong style="font-size:13.5px;" id="pkgFilteredCountLabel">${list.length} dari ${countAll} Paket</strong>
          </div>
          <div class="pkg-toolbar-right">
            <input type="text" class="form-control" style="width:200px;padding:5px 9px;font-size:12px;" placeholder="Cari nama paket, Mbps..." value="${esc(pv.localSearch)}" oninput="setPackageFilterField('localSearch', this.value)">
            <select class="form-control" style="width:auto;padding:5px 9px;font-size:12px;" onchange="setPackageFilterField('sort', this.value)">
              <option value="speed_asc" ${pv.sort === 'speed_asc' ? 'selected' : ''}>Urut: Speed Terendah</option>
              <option value="speed_desc" ${pv.sort === 'speed_desc' ? 'selected' : ''}>Urut: Speed Tertinggi</option>
              ${showCostMargin ? `<option value="margin_desc" ${pv.sort === 'margin_desc' ? 'selected' : ''}>Urut: Margin Tertinggi</option>` : ''}
              <option value="sell_asc" ${pv.sort === 'sell_asc' ? 'selected' : ''}>Urut: Jual Termurah</option>
              <option value="sell_desc" ${pv.sort === 'sell_desc' ? 'selected' : ''}>Urut: Jual Termahal</option>
              <option value="name" ${pv.sort === 'name' ? 'selected' : ''}>Urut: Nama A–Z</option>
            </select>
            ${hasFilter ? '<button type="button" class="btn btn-outline btn-sm" onclick="resetPackageFilters()">Reset</button>' : ''}
          </div>
        </div>
      </div>
    </div>

    <div id="pkgCollectionHost">
      ${renderPackageCollectionHtml(list)}
    </div>
  `;
}

function viewPackage(id) {
  const p = state.packages.find((x) => Number(x.id) === Number(id));
  if (!p) return;
  const m = calcPackageMetrics(p);
  const showCostMargin = canSeeCostMargin();
  const canEditPkg = canManagePackages();
  const marginColor = m.margin > 0 ? '#047857' : (m.margin === 0 ? '#b45309' : '#b91c1c');
  showDetailViewModal({
    badgesHtml: `<span class="badge stage-penawaran">↑ ${m.upload} / ↓ ${m.download} Mbps</span>`,
    title: p.name,
    subtitle: `Paket Layanan Internet • Upload ${m.upload} Mbps / Download ${m.download} Mbps`,
    bodyHtml: `
      <div class="dv-grid">
        <div class="dv-box">
          <div class="dv-label">Kapasitas Kecepatan</div>
          <div class="dv-val">
            Upload: <strong>${m.upload} Mbps</strong><br>
            Download: <strong>${m.download} Mbps</strong>
          </div>
        </div>
        <div class="dv-box">
          <div class="dv-label">${showCostMargin ? 'Modal, Jual &amp; Margin' : 'Harga Jual Resmi'}</div>
          <div class="dv-val">
            ${showCostMargin ? `Harga Modal: <strong>${rp(m.cost)}</strong><br>` : ''}
            Harga Jual: <strong style="color:var(--primary);">${rp(m.sell)}</strong> <small>(+PPN: ${rp(m.sellPpn)})</small>${showCostMargin ? `<br>Margin: <strong style="color:${marginColor};">${m.margin >= 0 ? '+' : ''}${rp(m.margin)} (${m.marginPct}%)</strong>` : ''}
          </div>
        </div>
      </div>
    `,
    footerHtml: `
      <button type="button" class="btn btn-outline" onclick="closeModal('detailViewModal')">Tutup</button>
      ${canEditPkg ? `<button type="button" class="btn btn-primary" onclick="closeModal('detailViewModal'); editPackage(${p.id});">Edit Paket</button>` : ''}
    `,
  });
}
window.viewPackage = viewPackage;

function exportPackagesCsv() {
  const rows = getFilteredPackages();
  const header = ['Nama_Paket', 'Upload_Mbps', 'Download_Mbps', 'Harga_Modal_Rp', 'Harga_Jual_Rp', 'Margin_Rp', 'Margin_Persen'];
  const csvCell = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const lines = [header.join(',')].concat(rows.map((p) => {
    const m = calcPackageMetrics(p);
    return [p.name, m.upload, m.download, m.cost, m.sell, m.margin, m.marginPct].map(csvCell).join(',');
  }));
  const blob = new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `paket_layanan_internet_${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(url);
  toast(`${rows.length} paket diekspor ke CSV.`);
}
window.exportPackagesCsv = exportPackagesCsv;

function onPkgSpeedInput() {
  updatePackageMarginPreview();
}
window.onPkgSpeedInput = onPkgSpeedInput;

function applyPkgSpeedPreset(up, down) {
  const upEl = document.getElementById('pkg_upload');
  const downEl = document.getElementById('pkg_download');
  if (upEl) upEl.value = up;
  if (downEl) downEl.value = down;
  updatePackageMarginPreview();
}
window.applyPkgSpeedPreset = applyPkgSpeedPreset;

function recalcPkgMarginFromPrices() {
  const cost = Math.max(0, Number(document.getElementById('pkg_cost')?.value || 0));
  const sell = Math.max(0, Number(document.getElementById('pkg_mrc')?.value || 0));
  const marginEl = document.getElementById('pkg_margin');
  if (marginEl) marginEl.value = sell - cost;
  updatePackageMarginPreview();
}
window.recalcPkgMarginFromPrices = recalcPkgMarginFromPrices;

function recalcPkgSellFromMargin() {
  const cost = Math.max(0, Number(document.getElementById('pkg_cost')?.value || 0));
  const margin = Number(document.getElementById('pkg_margin')?.value || 0);
  const sellEl = document.getElementById('pkg_mrc');
  if (sellEl) sellEl.value = Math.max(0, cost + margin);
  updatePackageMarginPreview();
}
window.recalcPkgSellFromMargin = recalcPkgSellFromMargin;

function updatePackageMarginPreview() {
  const cost = Math.max(0, Number(document.getElementById('pkg_cost')?.value || 0));
  const sell = Math.max(0, Number(document.getElementById('pkg_mrc')?.value || 0));
  const up = Math.max(1, Number(document.getElementById('pkg_upload')?.value || 100));
  const down = Math.max(1, Number(document.getElementById('pkg_download')?.value || 100));
  const margin = sell - cost;
  const pct = sell > 0 ? Math.round((margin / sell) * 1000) / 10 : 0;
  const sellPpn = Math.round(sell * 1.11);

  const badge = document.getElementById('pkgMarginPctBadge');
  if (badge) {
    badge.textContent = `${pct}% Margin`;
    badge.style.background = margin > 0 ? '#ecfdf5' : (margin === 0 ? '#fef3c7' : '#fee2e2');
    badge.style.color = margin > 0 ? '#047857' : (margin === 0 ? '#b45309' : '#b91c1c');
    badge.style.borderColor = margin > 0 ? '#a7f3d0' : (margin === 0 ? '#fde68a' : '#fecaca');
  }
  const box = document.getElementById('pkgMarginPreviewBox');
  if (box) {
    box.innerHTML = `
      <div>⚡ <strong>Upload / Download:</strong> ↑ ${up} Mbps / ↓ ${down} Mbps</div>
      <div>📊 <strong>Margin:</strong> <strong style="color:${margin >= 0 ? '#047857' : '#b91c1c'};">${margin >= 0 ? '+' : ''}${rp(margin)} (${pct}%)</strong> • Harga Jual + PPN 11%: <strong>${rp(sellPpn)}</strong></div>
    `;
  }
}
window.updatePackageMarginPreview = updatePackageMarginPreview;

function openPackageModal() {
  document.getElementById('packageForm')?.reset();
  const titleEl = document.getElementById('pkgFormTitle');
  if (titleEl) titleEl.textContent = 'Tambah Paket Layanan Internet';
  document.getElementById('pkg_id').value = '';
  document.getElementById('pkg_name').value = '';
  document.getElementById('pkg_upload').value = 100;
  document.getElementById('pkg_download').value = 100;
  document.getElementById('pkg_cost').value = 2000000;
  document.getElementById('pkg_mrc').value = 3500000;
  recalcPkgMarginFromPrices();
  openModal('packageFormModal');
  setTimeout(() => document.getElementById('pkg_name')?.focus(), 40);
}
window.openPackageModal = openPackageModal;

function editPackage(id) {
  const p = state.packages.find((x) => Number(x.id) === Number(id));
  if (!p) return;
  const titleEl = document.getElementById('pkgFormTitle');
  if (titleEl) titleEl.textContent = `Edit Paket: ${p.name}`;
  document.getElementById('pkg_id').value = p.id;
  document.getElementById('pkg_name').value = p.name || '';
  document.getElementById('pkg_upload').value = Number(p.upload_mbps || p.bandwidth_mbps || 100);
  document.getElementById('pkg_download').value = Number(p.download_mbps || p.bandwidth_mbps || 100);
  document.getElementById('pkg_cost').value = Number(p.cost_price || 0);
  document.getElementById('pkg_mrc').value = Number(p.mrc_price || 0);
  recalcPkgMarginFromPrices();
  openModal('packageFormModal');
  setTimeout(() => document.getElementById('pkg_name')?.focus(), 40);
}
window.editPackage = editPackage;

async function submitPackageForm(e) {
  e.preventDefault();
  try {
    await api('save_package', {
      id: document.getElementById('pkg_id').value,
      name: document.getElementById('pkg_name').value,
      upload_mbps: document.getElementById('pkg_upload').value,
      download_mbps: document.getElementById('pkg_download').value,
      cost_price: document.getElementById('pkg_cost').value,
      mrc_price: document.getElementById('pkg_mrc').value,
    });
    closeModal('packageFormModal');
    toast('Paket layanan internet disimpan');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitPackageForm = submitPackageForm;

async function deletePackage(id) {
  if (!confirm('Hapus paket ini? Pelanggan yang memakai paket ini tidak akan terhapus.')) return;
  try {
    await api('delete_package', { id });
    toast('Paket dihapus');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.deletePackage = deletePackage;

// 8. SETTINGS (KOP SURAT & IDENTITAS ISP)
function renderSettings(root) {
  const st = state.settings;
  root.innerHTML = `
    <div class="card" style="max-width:920px;">
      <div class="card-header">
        <div>
          <h3 class="card-title">Pengaturan Identitas ISP, Kop Surat Resmi &amp; Penandatangan</h3>
          <div style="font-size:12px;color:var(--text-muted);">Perubahan di sini otomatis diterapkan ke seluruh Kop Surat, PKS, BAST, dan Proforma Invoice.</div>
        </div>
      </div>
      <form class="card-body" onsubmit="submitSettingsForm(event)">
        <div class="form-grid">
          <div class="form-group"><label>Nama Brand ISP</label><input id="set_company_name" class="form-control" value="${esc(st.company_name)}"></div>
          <div class="form-group"><label>Nama Badan Hukum (PT)</label><input id="set_legal_name" class="form-control" value="${esc(st.legal_name)}"></div>
          <div class="form-group"><label>Kode Surat / Brand (3 Huruf)</label><input id="set_brand_code" class="form-control" value="${esc(st.brand_code)}"></div>
          <div class="form-group"><label>Warna Aksen Kop Surat</label><input id="set_primary_color" type="color" class="form-control" style="height:38px;padding:3px;" value="${esc(st.primary_color || '#1e3a8a')}"></div>
          <div class="form-group full"><label>Tagline Layanan</label><input id="set_tagline" class="form-control" value="${esc(st.tagline)}"></div>
          <div class="form-group full"><label>Alamat Kantor Pusat</label><input id="set_address" class="form-control" value="${esc(st.address)}"></div>
          <div class="form-group"><label>Kota (Tercetak di Tanggal Surat)</label><input id="set_city" class="form-control" value="${esc(st.city)}"></div>
          <div class="form-group"><label>Telepon Kantor</label><input id="set_phone" class="form-control" value="${esc(st.phone)}"></div>
          <div class="form-group"><label>WhatsApp Corporate</label><input id="set_whatsapp" class="form-control" value="${esc(st.whatsapp)}"></div>
          <div class="form-group"><label>Email Resmi</label><input id="set_email" class="form-control" value="${esc(st.email)}"></div>
          <div class="form-group"><label>Website</label><input id="set_website" class="form-control" value="${esc(st.website)}"></div>
          <div class="form-group"><label>NPWP Perusahaan</label><input id="set_npwp" class="form-control" value="${esc(st.npwp)}"></div>
          <div class="form-group"><label>NIB / Izin Penyelenggaraan</label><input id="set_nib" class="form-control" value="${esc(st.nib)}"></div>
          <div class="form-group"><label>Nama Direktur (Tanda Tangan PKS)</label><input id="set_director_name" class="form-control" value="${esc(st.director_name)}"></div>
          <div class="form-group"><label>Jabatan Direktur</label><input id="set_director_title" class="form-control" value="${esc(st.director_title)}"></div>
          <div class="form-group"><label>Nama Manager Sales (Tanda Tangan Penawaran)</label><input id="set_sales_name" class="form-control" value="${esc(st.sales_manager_name)}"></div>
          <div class="form-group"><label>Jabatan Manager Sales</label><input id="set_sales_title" class="form-control" value="${esc(st.sales_manager_title)}"></div>
          <div class="form-group"><label>Nama Bank Pembayaran</label><input id="set_bank_name" class="form-control" value="${esc(st.bank_name)}"></div>
          <div class="form-group"><label>Nomor Rekening</label><input id="set_bank_no" class="form-control" value="${esc(st.bank_account_no)}"></div>
          <div class="form-group full"><label>Atas Nama Rekening</label><input id="set_bank_holder" class="form-control" value="${esc(st.bank_account_name)}"></div>
        </div>
        <div style="margin-top:16px;">
          <button type="submit" class="btn btn-primary">Simpan Pengaturan Kop Surat</button>
        </div>
      </form>
    </div>
  `;
}

async function submitSettingsForm(e) {
  e.preventDefault();
  try {
    await api('save_settings', {
      company_name: document.getElementById('set_company_name').value,
      legal_name: document.getElementById('set_legal_name').value,
      brand_code: document.getElementById('set_brand_code').value,
      primary_color: document.getElementById('set_primary_color').value,
      tagline: document.getElementById('set_tagline').value,
      address: document.getElementById('set_address').value,
      city: document.getElementById('set_city').value,
      phone: document.getElementById('set_phone').value,
      whatsapp: document.getElementById('set_whatsapp').value,
      email: document.getElementById('set_email').value,
      website: document.getElementById('set_website').value,
      npwp: document.getElementById('set_npwp').value,
      nib: document.getElementById('set_nib').value,
      director_name: document.getElementById('set_director_name').value,
      director_title: document.getElementById('set_director_title').value,
      sales_manager_name: document.getElementById('set_sales_name').value,
      sales_manager_title: document.getElementById('set_sales_title').value,
      bank_name: document.getElementById('set_bank_name').value,
      bank_account_no: document.getElementById('set_bank_no').value,
      bank_account_name: document.getElementById('set_bank_holder').value,
    });
    toast('Identitas perusahaan & kop surat berhasil diperbarui!');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitSettingsForm = submitSettingsForm;

// CUSTOMER FORM MODAL
function syncCustomerFormSegmentUI() {
  const seg = document.getElementById('cf_segment')?.value || 'Sekolah';
  const scaleLabelMap = {
    'Sekolah': 'Jumlah Siswa & Guru',
    'Hotel': 'Jumlah Kamar Hotel',
    'Mitra Reseller': 'Jumlah Pelanggan Aktif Mitra',
    'POP': 'Kapasitas Link / Unit OLT POP',
    'Perusahaan Swasta': 'Jumlah Karyawan / Perangkat',
  };
  const labelText = scaleLabelMap[seg] || 'Skala Kapasitas';
  const lblEl = document.getElementById('cf_scale_label');
  const hiddenLblEl = document.getElementById('cf_scale_label_input');
  if (lblEl) lblEl.textContent = labelText;
  if (hiddenLblEl) hiddenLblEl.value = labelText;

  const picTitleEl = document.getElementById('cf_pic_title');
  if (picTitleEl && !document.getElementById('cf_id').value) {
    const picPlaceholders = {
      'Sekolah': 'cth: Wakasek Sarpras / Kepala Lab',
      'Hotel': 'cth: General Manager / IT Manager',
      'Mitra Reseller': 'cth: Owner / Direktur Mitra ISP',
      'POP': 'cth: NOC Engineer / PIC POP',
      'Perusahaan Swasta': 'cth: IT Manager / Procurement',
    };
    picTitleEl.placeholder = picPlaceholders[seg] || 'cth: Penanggung Jawab';
  }
}

function onCustomerOtcModeChange(recalc = true) {
  const mode = document.getElementById('cf_otc_mode')?.value === 'per_meter' ? 'per_meter' : 'flat';
  const box = document.getElementById('cf_per_meter_box');
  const otcEl = document.getElementById('cf_otc');
  const lblEl = document.getElementById('cf_otc_label');
  if (box) box.style.display = mode === 'per_meter' ? 'block' : 'none';
  if (otcEl) otcEl.readOnly = mode === 'per_meter';
  if (lblEl) lblEl.textContent = mode === 'per_meter' ? 'Total OTC Terhitung (Rp)' : 'Biaya Instalasi / OTC (Rp)';
  if (mode === 'per_meter' && recalc) {
    recalcCustomerPerMeterOtc();
  } else {
    updateCustomerFormSummary();
  }
}
window.onCustomerOtcModeChange = onCustomerOtcModeChange;

function recalcCustomerPerMeterOtc() {
  const cableM = Math.max(0, Number(document.getElementById('cf_cable_m')?.value || 0));
  const rate = Math.max(0, Number(document.getElementById('cf_rate_per_m')?.value || 0));
  const freeM = Math.max(0, Number(document.getElementById('cf_free_m')?.value || 0));
  const base = Math.max(0, Number(document.getElementById('cf_base_otc')?.value || 0));
  const billableM = Math.max(0, cableM - freeM);
  const total = base + (billableM * rate);
  const otcEl = document.getElementById('cf_otc');
  if (otcEl) otcEl.value = total;
  const noteEl = document.getElementById('cf_otc_formula_note');
  if (noteEl) {
    noteEl.innerHTML = `${base > 0 ? `Base ${rp(base)} + ` : ''}(${cableM}m${freeM > 0 ? ` − ${freeM}m gratis = ${billableM}m` : ''}) × ${rp(rate)}/m = <strong>${rp(total)}</strong> <small>(+PPN 11%: ${rp(Math.round(total * 1.11))})</small>`;
  }
  updateCustomerFormSummary();
}
window.recalcCustomerPerMeterOtc = recalcCustomerPerMeterOtc;

function updateCustomerFormSummary() {
  const box = document.getElementById('cf_price_summary');
  if (!box) return;
  const mrc = Math.max(0, Number(document.getElementById('cf_mrc')?.value || 0));
  const otc = Math.max(0, Number(document.getElementById('cf_otc')?.value || 0));
  const disc = Math.max(0, Math.min(50, Number(document.getElementById('cf_discount')?.value || 0)));
  const months = Math.max(1, Number(document.getElementById('cf_contract_months')?.value || 12));

  const mrcNet = mrc * (1 - disc / 100);
  const mrcPpn = mrcNet * 1.11;
  const otcPpn = otc * 1.11;
  const firstPay = mrcPpn + otcPpn;
  const tcv = (mrcPpn * months) + otcPpn;

  box.innerHTML = `
    <div><span style="color:var(--text-muted);">MRC Nett:</span> <strong>${rp(mrcNet)}</strong>/bln</div>
    <div><span style="color:var(--text-muted);">MRC + PPN 11%:</span> <strong style="color:var(--primary);">${rp(mrcPpn)}</strong>/bln</div>
    <div><span style="color:var(--text-muted);">Tagihan Awal (OTC+Bln 1):</span> <strong>${rp(firstPay)}</strong></div>
    <div><span style="color:var(--text-muted);">Nilai Kontrak (${months} Bln):</span> <strong>${rp(tcv)}</strong></div>
  `;
}

function updateCustomerCoordReadout() {
  const box = document.getElementById('cf_coord_readout');
  if (!box) return;
  const lat = document.getElementById('cf_lat')?.value;
  const lng = document.getElementById('cf_lng')?.value;
  if (!hasCoords(lat, lng)) {
    box.style.display = 'none';
    box.innerHTML = '';
    return;
  }
  box.style.display = 'block';
  box.innerHTML = `
    <div class="cf-summary-box" style="margin-top:0;">
      <div>
        📍 <code>${esc(formatCoord(lat, lng))}</code>
      </div>
      <div style="display:flex;gap:10px;">
        <a href="${mapsPinUrl(lat, lng)}" target="_blank" style="color:var(--primary-light);font-weight:600;">Buka Peta ↗</a>
      </div>
    </div>
  `;
}
window.updateCustomerCoordReadout = updateCustomerCoordReadout;

function openCustomerModal(prefill = null) {
  const pkgSelect = document.getElementById('cf_package_id');
  pkgSelect.innerHTML = '<option value="">-- Pilih Paket Layanan --</option>' +
    state.packages.map((p) => `<option value="${p.id}">${esc(p.name)} (↑${p.upload_mbps || p.bandwidth_mbps}/↓${p.download_mbps || p.bandwidth_mbps} Mbps) — ${rp(p.mrc_price)}</option>`).join('');

  const d = prefill || {};
  const isEdit = Boolean(d.id);
  document.getElementById('customerFormTitle').textContent = isEdit ? `Edit Pelanggan: ${d.company_name}` : 'Tambah Prospek Pelanggan Baru';
  document.getElementById('customerFormSubtitle').textContent = isEdit
    ? `Kode Prospek: ${d.lead_code || '-'} • Perbarui profil, titik koordinat GPS, dan estimasi paket layanan.`
    : 'Lengkapi profil (Sekolah, Hotel, Perusahaan, Mitra Reseller, POP), titik koordinat GPS, dan estimasi paket layanan.';

  document.getElementById('cf_id').value = d.id || '';
  document.getElementById('cf_company_name').value = d.company_name || '';
  document.getElementById('cf_segment').value = d.segment || 'Sekolah';
  document.getElementById('cf_sub_segment').value = d.sub_segment || '';
  document.getElementById('cf_stage').value = normalizeSimpleStage(d.stage || 'prospek');
  document.getElementById('cf_pic_name').value = d.pic_name || '';
  document.getElementById('cf_pic_title').value = d.pic_title || '';
  document.getElementById('cf_pic_phone').value = d.pic_phone || '';
  document.getElementById('cf_pic_email').value = d.pic_email || '';
  document.getElementById('cf_address').value = d.address || '';
  document.getElementById('cf_lat').value = d.latitude ?? '';
  document.getElementById('cf_lng').value = d.longitude ?? '';
  document.getElementById('cf_city').value = d.city || '';
  document.getElementById('cf_district').value = d.district || '';
  document.getElementById('cf_package_id').value = d.package_id || '';
  document.getElementById('cf_bandwidth').value = d.bandwidth_need_mbps ?? 100;
  document.getElementById('cf_scale_val').value = d.scale_metric_value ?? 100;
  document.getElementById('cf_mrc').value = d.estimated_mrc ?? 3500000;
  document.getElementById('cf_otc').value = d.estimated_otc ?? 2000000;
  document.getElementById('cf_otc_mode').value = d.install_otc_mode === 'per_meter' ? 'per_meter' : 'flat';
  document.getElementById('cf_cable_m').value = d.install_cable_m ?? 150;
  document.getElementById('cf_rate_per_m').value = Number(d.install_rate_per_m || 0) || 15000;
  document.getElementById('cf_free_m').value = d.install_free_m ?? 0;
  document.getElementById('cf_base_otc').value = d.install_base_otc ?? 0;
  document.getElementById('cf_discount').value = d.discount_percent ?? 0;

  const cmSel = document.getElementById('cf_contract_months');
  const cmVal = String(d.contract_months ?? 12);
  if (![...cmSel.options].some((o) => o.value === cmVal)) {
    const opt = document.createElement('option');
    opt.value = cmVal;
    opt.textContent = `${cmVal} Bln`;
    cmSel.appendChild(opt);
  }
  cmSel.value = cmVal;

  document.getElementById('cf_priority').value = d.priority || 'sedang';
  const assignedSel = document.getElementById('cf_assigned_user_id');
  const salesInput = document.getElementById('cf_sales');
  if (userRole() === 'admin' && assignedSel && state.salesUsers.length) {
    assignedSel.style.display = 'block';
    salesInput.style.display = 'none';
    assignedSel.innerHTML = state.salesUsers.map((su) =>
      `<option value="${su.id}">${esc(su.full_name)} (${esc(su.username)})</option>`
    ).join('');
    const targetUid = d.assigned_user_id || state.salesUsers.find((su) => su.role === 'sales')?.id || state.salesUsers[0].id;
    assignedSel.value = String(targetUid);
    syncAssignedSalesTextFromSelect();
  } else {
    if (assignedSel) assignedSel.style.display = 'none';
    if (salesInput) {
      salesInput.style.display = 'block';
      salesInput.value = userRole() === 'sales' ? (state.user?.full_name || 'Sales') : (d.assigned_sales || state.user?.full_name || 'Tim Sales');
      salesInput.readOnly = userRole() === 'sales';
    }
  }
  const defaultFollowup = new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10);
  document.getElementById('cf_followup').value = isEdit ? (d.next_followup_date || '') : (d.next_followup_date || defaultFollowup);
  document.getElementById('cf_lead_source').value = d.lead_source || 'Cold Hunting';
  document.getElementById('cf_current_isp').value = d.current_isp || '';
  document.getElementById('cf_po_number').value = d.po_number || '';
  document.getElementById('cf_notes').value = d.notes || '';

  syncCustomerFormSegmentUI();
  onCustomerOtcModeChange(d.install_otc_mode === 'per_meter');
  updateCustomerFormSummary();
  updateCustomerCoordReadout();
  openModal('customerFormModal');
  const body = document.getElementById('cfModalBody');
  if (body) body.scrollTop = 0;
  setTimeout(() => document.getElementById('cf_company_name')?.focus(), 50);
}
window.openCustomerModal = openCustomerModal;

// CUSTOMER 360 DETAIL MODAL
function getSmartDefaultDetailTab(c) {
  const norm = normalizeSimpleStage(c?.stage || 'prospek');
  if (norm === 'survei') return 'survey';
  if (norm === 'penawaran') return 'letters';
  if (norm === 'aktif') return 'activation';
  return 'overview';
}

function openCustomerDetail(id, tab = null) {
  const c = state.customers.find((x) => Number(x.id) === Number(id));
  state.selectedCustomerId = Number(id);
  state.pipeline.activeCustomerId = Number(id);
  state.detailTab = tab || getSmartDefaultDetailTab(c);
  renderView();
  window.scrollTo({ top: 0, behavior: 'instant' });
}
window.openCustomerDetail = openCustomerDetail;

function closePipelineWorkspace() {
  state.pipeline.activeCustomerId = null;
  state.selectedCustomerId = null;
  renderView();
}
window.closePipelineWorkspace = closePipelineWorkspace;

function editWorkspaceCustomer(id) {
  const c = state.customers.find((x) => Number(x.id) === Number(id));
  if (c) openCustomerModal(c);
}
window.editWorkspaceCustomer = editWorkspaceCustomer;

function setDetailTab(tab) {
  state.detailTab = tab;
  renderView();
}
window.setDetailTab = setDetailTab;

function renderCustomerDetail() {
  if (state.pipeline.activeCustomerId) {
    renderView();
  }
}

function renderPipelineWorkspace(root, c) {
  const normStage = normalizeSimpleStage(c.stage);
  const curIdx = STAGES.findIndex((s) => s.key === normStage);
  const custActs = state.activities.filter((a) => Number(a.customer_id) === Number(c.id));
  const custLetters = state.letters.filter((l) => Number(l.customer_id) === Number(c.id));
  const deal = getCustomerDealMeta(c);

  const mrcNet = getCustomerNetMrc(c);
  const mrcWithPpn = mrcNet * 1.11;
  let chk = {};
  try { chk = JSON.parse(c.activation_checklist || '{}'); } catch (_) {}

  const custCoord = formatCoord(c.latitude, c.longitude);
  const hasPicOk = Boolean(c.pic_name && c.pic_phone && c.pic_phone !== '-');
  const hasCoordOk = hasCoords(c.latitude, c.longitude);
  const hasPkgOk = Boolean(c.package_id && Number(c.estimated_mrc || 0) > 0);
  const hasSurveyOk = c.survey_status === 'layak' || c.survey_status === 'perlu_tarikan';
  const role = userRole();
  const isNoc = role === 'noc';
  const isFin = role === 'finance';
  const canEditCust = canManageCustomers();
  const canSrv = canEditSurvey();
  const canActv = canActivateNoc();

  let tabBody = '';

  if (state.detailTab === 'overview') {
    tabBody = `
      <div class="grid-2">
        <div class="card">
          <div class="card-body">
            <h4 style="margin-top:0;">Profil Pelanggan &amp; ${isNoc ? 'Spesifikasi Teknis' : 'Estimasi Kontrak'}</h4>
            <div style="font-size:13px;display:flex;flex-direction:column;gap:7px;">
              <div><strong>PIC:</strong> ${esc(c.pic_name)} (${esc(c.pic_title || '-')})</div>
              <div><strong>Telepon / WA:</strong> ${esc(c.pic_phone)} | <strong>Email:</strong> ${esc(c.pic_email || '-')}</div>
              <div><strong>Alamat:</strong> ${esc(c.address)}, ${esc(c.district)}, ${esc(c.city)}</div>
              <div><strong>Koordinat GPS:</strong> ${custCoord ? `<code>${esc(custCoord)}</code> <a href="${mapsPinUrl(c.latitude, c.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;margin-left:4px;">Buka Peta ↗</a>` : '<span style="color:var(--text-muted)">Belum diisi</span>'}</div>
              <div><strong>Paket:</strong> ${esc(c.package_name || 'Custom')} (${c.bandwidth_need_mbps} Mbps)</div>
              ${!isNoc ? `
                <div><strong>MRC Nett + PPN 11%:</strong> <strong style="color:var(--primary);">${rp(mrcWithPpn)} / bulan</strong></div>
                <div><strong>OTC Instalasi:</strong> ${rp(c.estimated_otc)} (+ PPN 11%)${c.install_otc_mode === 'per_meter' ? ` <small style="color:var(--primary);">[${c.install_cable_m || 0}m • ${rp(c.install_rate_per_m)}/m]</small>` : ''} • Kontrak ${c.contract_months} bulan</div>
              ` : '<div><strong>Info Tagihan / Harga:</strong> <span style="color:var(--text-muted);">Dikelola Divisi Sales &amp; Finance</span></div>'}
              <div><strong>Catatan:</strong> ${esc(c.notes || '-')}</div>
            </div>

            ${canEditCust ? `
              <div style="margin-top:14px;padding:12px;border-radius:10px;border:1px solid #bfdbfe;background:#eff6ff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                <div>
                  <strong style="font-size:12.5px;color:#1e3a8a;">1️⃣ Dokumen Pendekatan Awal (Sebelum Survei)</strong>
                  <div style="font-size:11.5px;color:#475569;">Terbitkan Surat Pengantar &amp; Profil Perusahaan (judul bebas diketik), lalu lampirkan List Harga bila klien meminta kisaran tarif.</div>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <button type="button" class="btn btn-primary btn-sm" onclick="openLetterCustomizerModal(${c.id}, null, 'intro')">1. ✉️ Surat Pengantar &amp; Profil</button>
                  <button type="button" class="btn btn-outline btn-sm" onclick="openRateCardModal(${c.id})">2. 📋 List Harga</button>
                  <button type="button" class="btn btn-outline btn-sm" onclick="openLetterCustomizerModal(${c.id})">⚙️ Custom</button>
                </div>
              </div>
              ${renderCustomerPortalAccountChip(c)}
            ` : ''}

            <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--border);">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:12.5px;">Kesiapan Deal Otomatis</strong>
                <span style="font-size:12px;font-weight:800;color:${deal.color};">${deal.score}% Siap</span>
              </div>
              <div class="ws-readiness-grid">
                <div class="ws-readiness-item ${canEditCust ? 'clickable' : ''} ${hasPicOk ? 'ok' : ''}" ${canEditCust ? `onclick="editWorkspaceCustomer(${c.id})"` : ''}>
                  <span>Kontak PIC</span>
                  <strong>${hasPicOk ? '✓ Lengkap' : (canEditCust ? 'Lengkapi ✎' : 'Belum')}</strong>
                </div>
                <div class="ws-readiness-item ${canSrv ? 'clickable' : ''} ${hasCoordOk ? 'ok' : ''}" ${canSrv ? `onclick="setDetailTab('survey')"` : ''}>
                  <span>Titik GPS</span>
                  <strong>${hasCoordOk ? '✓ Ada Pin' : (canSrv ? 'Isi GPS →' : 'Belum')}</strong>
                </div>
                <div class="ws-readiness-item ${canEditCust ? 'clickable' : ''} ${hasPkgOk ? 'ok' : ''}" ${canEditCust ? `onclick="editWorkspaceCustomer(${c.id})"` : ''}>
                  <span>Paket &amp; Bandwidth</span>
                  <strong>${hasPkgOk ? '✓ Terpasang' : (canEditCust ? 'Pilih Paket ✎' : 'Belum')}</strong>
                </div>
                <div class="ws-readiness-item ${canSrv ? 'clickable' : ''} ${hasSurveyOk ? 'ok' : ''}" ${canSrv ? `onclick="setDetailTab('survey')"` : ''}>
                  <span>Survei Lokasi</span>
                  <strong>${hasSurveyOk ? '✓ Layak' : esc(c.survey_status || 'Belum →')}</strong>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-body">
            <h4 style="margin-top:0;">Catat Aktivitas &amp; Follow-up</h4>
            <form onsubmit="submitActivityForm(event, ${c.id})">
              <div class="form-grid">
                <div class="form-group">
                  <label>Jenis Aktivitas</label>
                  <select id="act_type" class="form-control">
                    <option value="WhatsApp">WhatsApp</option>
                    <option value="Telepon">Telepon</option>
                    <option value="Email">Email</option>
                    <option value="Kunjungan">Kunjungan / Presentasi</option>
                    <option value="Penawaran">Negosiasi Harga</option>
                    <option value="Closing">Konfirmasi Closing</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Jadwal Follow-up Berikutnya</label>
                  <input type="date" id="act_next_date" class="form-control" value="${esc(c.next_followup_date || '')}">
                </div>
                <div class="form-group full">
                  <label>Ringkasan Aktivitas *</label>
                  <input id="act_title" class="form-control" required placeholder="cth: Kirim penawaran via WA ke IT Manager">
                </div>
                <div class="form-group full">
                  <label>Detail / Hasil Pembicaraan</label>
                  <textarea id="act_desc" rows="2" class="form-control"></textarea>
                </div>
              </div>
              <button type="submit" class="btn btn-primary btn-sm" style="margin-top:10px;">Simpan Aktivitas</button>
            </form>
            <div style="margin-top:14px;max-height:220px;overflow-y:auto;border-top:1px solid var(--border);padding-top:8px;">
              ${custActs.map((a) => `
                <div style="padding:7px 0;border-bottom:1px dashed var(--border);font-size:12.5px;">
                  <strong>[${esc(a.activity_type)}] ${esc(a.title)}</strong>
                  <div style="color:var(--text-muted);">${esc(a.description)} <small>(${esc(a.created_at.slice(0, 16))})</small></div>
                </div>
              `).join('') || '<small style="color:var(--text-muted);">Belum ada log aktivitas.</small>'}
            </div>
          </div>
        </div>
      </div>
    `;
  } else if (state.detailTab === 'survey') {
    const distDisplay = c.survey_odp_distance_m || 0;
    tabBody = `
      <form onsubmit="submitSurveyForm(event, ${c.id})" class="card">
        <div class="card-body">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
            <div>
              <h4 style="margin:0;">Survei Lokasi, Titik Koordinat &amp; Kelayakan Fiber Optic</h4>
              <small style="color:var(--text-muted);">Isi koordinat GPS dan hasil survei lapangan sebelum mengirim penawaran resmi.</small>
            </div>
            ${custCoord ? `<a href="${mapsPinUrl(c.latitude, c.longitude)}" target="_blank" class="btn btn-outline btn-sm">🗺️ Buka Google Maps ↗</a>` : ''}
          </div>

          <div class="form-grid">
            <div class="form-group"><label>Tanggal Survei</label><input type="date" id="srv_date" class="form-control" value="${esc(c.survey_date || new Date().toISOString().slice(0, 10))}"></div>
            <div class="form-group"><label>Status Kelayakan</label>
              <select id="srv_status" class="form-control">
                <option value="belum" ${c.survey_status === 'belum' ? 'selected' : ''}>Belum Survei</option>
                <option value="terjadwal" ${c.survey_status === 'terjadwal' ? 'selected' : ''}>Terjadwal</option>
                <option value="layak" ${c.survey_status === 'layak' ? 'selected' : ''}>Layak Instalasi</option>
                <option value="perlu_tarikan" ${c.survey_status === 'perlu_tarikan' ? 'selected' : ''}>Layak (Perlu Penarikan Tambahan)</option>
                <option value="tidak_layak" ${c.survey_status === 'tidak_layak' ? 'selected' : ''}>Tidak Terjangkau</option>
              </select>
            </div>
            <div class="form-group"><label>Latitude Pelanggan (atau tempel &quot;lat, lng&quot;)</label>
              <input id="srv_lat" class="form-control" value="${esc(c.latitude ?? '')}" placeholder="-6.262180" oninput="handleCoordPairInput(this, document.getElementById('srv_lng'))">
            </div>
            <div class="form-group"><label>Longitude Pelanggan &amp; GPS</label>
              <div style="display:flex;gap:6px;">
                <input id="srv_lng" class="form-control" value="${esc(c.longitude ?? '')}" placeholder="106.813450" oninput="handleCoordPairInput(document.getElementById('srv_lat'), this, null, this)">
                <button type="button" class="btn btn-outline btn-sm" onclick="fillCurrentGps('srv_lat','srv_lng')">📍 GPS</button>
              </div>
            </div>
            <div class="form-group full"><label>Estimasi Tarikan Kabel Fiber Optic (Meter)</label><input type="number" id="srv_dist" class="form-control" value="${esc(distDisplay)}"></div>
            <div class="form-group full"><label>Catatan Teknis Lapangan (Jalur Tiang, Shaft Gedung, Ruang Server)</label><textarea id="srv_notes" rows="3" class="form-control">${esc(c.survey_notes || '')}</textarea></div>
          </div>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;justify-content:space-between;align-items:center;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              ${canSrv ? '<button type="submit" class="btn btn-primary">Simpan Hasil Survei &amp; Koordinat</button>' : ''}
              <button type="button" class="btn btn-outline" onclick="setDetailTab('letters')">Lanjut ke Penawaran &amp; Surat →</button>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              ${canIssueTypeClient('survey_request') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'survey_request')">3. 📋 Tugas Survei (ST-SRV)</button>` : ''}
              ${canIssueTypeClient('survey_result') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'survey_result')">4. 📊 Hasil Survei (BHS)</button>` : ''}
            </div>
          </div>
        </div>
      </form>
    `;
  } else if (state.detailTab === 'activation') {
    tabBody = `
      <form onsubmit="submitActivationForm(event, ${c.id}, false)" class="card">
        <div class="card-body">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
            <div>
              <h4 style="margin:0;">Provisioning NOC, Speedtest &amp; Closing Aktivasi (BAST)</h4>
              <small style="color:var(--text-muted);">Koordinat Lokasi: ${custCoord ? `<code>${esc(custCoord)}</code> <a href="${mapsPinUrl(c.latitude, c.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;">Peta ↗</a>` : 'Belum diisi'}</small>
            </div>
          </div>
          <div class="form-grid">
            <div class="form-group"><label>Customer ID (CID) — Otomatis jika kosong</label><input id="actv_cid" class="form-control" value="${esc(c.customer_cid || '')}" placeholder="VGC-CRP-2612xx"></div>
            <div class="form-group"><label>Nomor PO / SPK Pelanggan</label><input id="actv_po" class="form-control" value="${esc(c.po_number || '')}"></div>
            <div class="form-group"><label>Alokasi IP Public / Gateway</label><input id="actv_ip" class="form-control" value="${esc(c.ip_address || '')}" placeholder="103.188.xx.xx/30"></div>
            <div class="form-group"><label>VLAN ID</label><input id="actv_vlan" class="form-control" value="${esc(c.vlan_id || '')}" placeholder="VLAN-1402"></div>
            <div class="form-group"><label>Serial Number Router / ONT</label><input id="actv_sn" class="form-control" value="${esc(c.router_sn || '')}" placeholder="MK-CCR2004-xxx"></div>
            <div class="form-group"><label>Tanggal Aktivasi Resmi (RFS)</label><input type="date" id="actv_date" class="form-control" value="${esc(c.activation_date || new Date().toISOString().slice(0, 10))}"></div>
            <div class="form-group"><label>Speedtest Download (Mbps)</label><input type="number" step="0.1" id="actv_down" class="form-control" value="${esc(c.speedtest_down_mbps || c.bandwidth_need_mbps)}"></div>
            <div class="form-group"><label>Speedtest Upload (Mbps) &amp; Latency (ms)</label>
              <div style="display:flex;gap:8px;">
                <input type="number" step="0.1" id="actv_up" class="form-control" value="${esc(c.speedtest_up_mbps || c.bandwidth_need_mbps)}" placeholder="Upload">
                <input type="number" step="0.1" id="actv_lat" class="form-control" value="${esc(c.latency_ms || 4.5)}" placeholder="Latency ms">
              </div>
            </div>
          </div>

          <div style="margin-top:14px;padding:12px;background:var(--surface-alt);border-radius:10px;border:1px solid var(--border);">
            <strong style="display:block;margin-bottom:8px;">Checklist Aktivasi Teknis Lapangan &amp; NOC:</strong>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;font-size:13px;">
              <label><input type="checkbox" id="chk_fo_pull" ${chk.fo_pull ? 'checked' : ''}> 1. Penarikan Kabel FO</label>
              <label><input type="checkbox" id="chk_splicing" ${chk.splicing ? 'checked' : ''}> 2. Splicing &amp; Redaman OK</label>
              <label><input type="checkbox" id="chk_router" ${chk.router_config ? 'checked' : ''}> 3. Konfigurasi Router/IP</label>
              <label><input type="checkbox" id="chk_speedtest" ${chk.speedtest ? 'checked' : ''}> 4. Uji Speedtest &amp; Ping</label>
              <label><input type="checkbox" id="chk_bast" ${chk.bast_signed ? 'checked' : ''}> 5. BAST Ditandatangani</label>
            </div>
          </div>

          <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;justify-content:space-between;align-items:center;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              ${canActv ? `
                <button type="submit" class="btn btn-outline">Simpan Progress Teknis</button>
                <button type="button" class="btn btn-success" onclick="submitActivationForm(event, ${c.id}, true)">✅ Selesaikan Closing Aktivasi (Status: AKTIF)</button>
              ` : '<span style="font-size:12px;color:var(--text-muted);font-weight:600;">🔒 Parameter provisioning NOC hanya dapat diubah oleh Tim NOC / Admin.</span>'}
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              ${canIssueTypeClient('spk_activation') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'spk_activation')">📄 SPK Aktivasi</button>` : ''}
              ${canIssueTypeClient('bast') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'bast')">✅ Terbit BAST</button>` : ''}
              ${canIssueTypeClient('invoice') ? `<button type="button" class="btn btn-primary btn-sm" onclick="openStudioForCustomer(${c.id}, 'invoice')">🧾 Invoice (INV)</button>` : ''}
              ${canIssueTypeClient('service_change') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openServiceChangeModal(${c.id})">🔄 Upgrade / Downgrade</button>` : ''}
            </div>
          </div>
        </div>
      </form>
    `;
  } else if (state.detailTab === 'letters') {
    tabBody = `
      <div class="card">
        <div class="card-header" style="flex-wrap:wrap;gap:8px;">
          <div>
            <h4 style="margin:0;">Urutan Penerbitan Surat Resmi &amp; Arsip (${custLetters.length})</h4>
            <div style="font-size:12px;color:var(--text-muted);">Hanya jenis surat sesuai kewenangan peran Anda yang diaktifkan.</div>
          </div>
          ${['admin', 'sales'].includes(role) ? `<button type="button" class="btn btn-outline btn-sm" onclick="openLetterCustomizerModal(${c.id})">⚙️ Buat Surat Custom Manual</button>` : ''}
        </div>

        <div class="letter-seq-bar">
          <div class="letter-seq-group ${normStage === 'prospek' ? 'active' : ''}">
            <div class="letter-seq-title">Tahap 1 • Pendekatan</div>
            <div class="letter-seq-btns">
              ${canIssueTypeClient('intro') ? `<button type="button" class="btn ${normStage === 'prospek' ? 'btn-primary' : 'btn-outline'} btn-sm" onclick="openLetterCustomizerModal(${c.id}, null, 'intro')">1. ✉️ Pengantar &amp; Profil (SPK-PNW)</button>` : ''}
              ${canIssueTypeClient('pricelist') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openRateCardModal(${c.id})">2. 📋 List Harga (LST-HRG)</button>` : ''}
              ${!canIssueTypeClient('intro') && !canIssueTypeClient('pricelist') ? '<small style="color:var(--text-muted);">Dikelola Sales</small>' : ''}
            </div>
          </div>
          <div class="letter-seq-group ${normStage === 'survei' ? 'active' : ''}">
            <div class="letter-seq-title">Tahap 2 • Survei Lokasi</div>
            <div class="letter-seq-btns">
              ${canIssueTypeClient('survey_request') ? `<button type="button" class="btn ${normStage === 'survei' ? 'btn-primary' : 'btn-outline'} btn-sm" onclick="openStudioForCustomer(${c.id}, 'survey_request')">3. 📋 Tugas Survei (ST-SRV)</button>` : ''}
              ${canIssueTypeClient('survey_result') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'survey_result')">4. 📊 Hasil Survei (BHS)</button>` : ''}
              ${!canIssueTypeClient('survey_request') && !canIssueTypeClient('survey_result') ? '<small style="color:var(--text-muted);">Dikelola NOC / Sales</small>' : ''}
            </div>
          </div>
          <div class="letter-seq-group ${normStage === 'penawaran' ? 'active' : ''}">
            <div class="letter-seq-title">Tahap 3 • Penawaran &amp; PKS</div>
            <div class="letter-seq-btns">
              ${canIssueTypeClient('quotation') ? `<button type="button" class="btn ${normStage === 'penawaran' ? 'btn-primary' : 'btn-outline'} btn-sm" onclick="openStudioForCustomer(${c.id}, 'quotation')">5. 💰 Penawaran Final (SPH)</button>` : ''}
              ${canIssueTypeClient('pks') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'pks')">6. 📜 Kontrak Kerja (PKS)</button>` : ''}
              ${!canIssueTypeClient('quotation') && !canIssueTypeClient('pks') ? '<small style="color:var(--text-muted);">Dikelola Sales / Finance</small>' : ''}
            </div>
          </div>
          <div class="letter-seq-group ${normStage === 'aktif' ? 'active' : ''}">
            <div class="letter-seq-title">Tahap 4 • Aktivasi &amp; Billing</div>
            <div class="letter-seq-btns">
              ${canIssueTypeClient('spk_activation') ? `<button type="button" class="btn ${normStage === 'aktif' ? 'btn-primary' : 'btn-outline'} btn-sm" onclick="openStudioForCustomer(${c.id}, 'spk_activation')">7. 📄 SPK Aktivasi (SPK-AKT)</button>` : ''}
              ${canIssueTypeClient('bast') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'bast')">8. ✅ Serah Terima (BAST)</button>` : ''}
              ${canIssueTypeClient('invoice') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openStudioForCustomer(${c.id}, 'invoice')">9. 🧾 Invoice Awal (INV)</button>` : ''}
              ${canIssueTypeClient('service_change') ? `<button type="button" class="btn btn-outline btn-sm" onclick="openServiceChangeModal(${c.id})">10. 🔄 Upgrade / Downgrade (ADD-UBH)</button>` : ''}
            </div>
          </div>
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Nomor Surat</th><th>Perihal</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              ${custLetters.length ? custLetters.map((l) => `
                <tr>
                  <td><strong>${esc(l.letter_number)}</strong></td>
                  <td>${esc(l.subject)}</td>
                  <td>${esc(l.letter_date)}</td>
                  <td><span class="badge stage-prospek">${esc(l.status)}</span></td>
                  <td class="nowrap">
                    <div style="display:flex;gap:5px;">
                      ${canIssueTypeClient(l.letter_type) ? `<button type="button" class="btn btn-outline btn-sm" onclick="openLetterCustomizerModal(null, ${l.id})">⚙️ Atur</button>` : ''}
                      <button type="button" class="btn btn-primary btn-sm" onclick="openArchivedLetter(${l.id})">Lihat / Cetak</button>
                      ${canEditCust ? `<button type="button" class="btn btn-danger btn-sm" title="Hapus surat" onclick="deleteArchivedLetter(${l.id})">✕</button>` : ''}
                    </div>
                  </td>
                </tr>
              `).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);">Belum ada surat tersimpan untuk pelanggan ini.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    `;
  }

  root.innerHTML = `
    <div class="ws-topbar">
      <div class="ws-topbar-left">
        <button type="button" class="btn btn-outline btn-sm" onclick="closePipelineWorkspace()">← Kembali</button>
        <select class="form-control" style="width:auto;min-width:210px;padding:5px 10px;font-size:12.5px;font-weight:600;" onchange="openCustomerDetail(this.value)" title="Pindah cepat ke pelanggan lain">
          ${state.customers.map((x) => `<option value="${x.id}" ${Number(x.id) === Number(c.id) ? 'selected' : ''}>${esc(x.company_name)} (${esc(x.city)})</option>`).join('')}
        </select>
      </div>
      <div class="ws-topbar-actions">
        <button type="button" class="btn btn-outline btn-sm" onclick="openWhatsAppCustomer(${c.id})">💬 WA PIC</button>
        ${canEditCust ? `<button type="button" class="btn btn-outline btn-sm" onclick="openLetterCustomizerModal(${c.id})">⚙️ Surat Custom</button>` : ''}
        <button type="button" class="btn btn-primary btn-sm" onclick="openStudioForCustomer(${c.id})" title="Terbitkan surat resmi otomatis sesuai tahap pelanggan saat ini">📄 Surat Tahap Ini</button>
        ${canEditCust ? `<button type="button" class="btn btn-outline btn-sm" onclick="editWorkspaceCustomer(${c.id})">✏️ Edit Profil</button>` : ''}
        ${canEditCust ? `<button type="button" class="btn btn-danger btn-sm" onclick="deleteCustomer(${c.id}, true)">✕ Hapus</button>` : ''}
      </div>
    </div>

    <div class="finder-hero">
      <div class="finder-hero-left">
        <div>
          <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:6px;">
            <span class="badge stage-prospek">${esc(c.lead_code)}</span>
            ${segmentBadge(c.segment)}
            ${stageBadge(c.stage)}
            <span class="badge prio-${esc(c.priority)}">${esc(c.priority)}</span>
            ${c.customer_cid ? `<span class="badge stage-aktif">CID: ${esc(c.customer_cid)}</span>` : ''}
          </div>
          <h2 class="finder-hero-title">${esc(c.company_name)}</h2>
          <p class="finder-hero-sub">
            ${esc(c.pic_name)} • ${esc(c.city)}${c.district ? ` (${esc(c.district)})` : ''}
            ${custCoord ? ` • <a href="${mapsPinUrl(c.latitude, c.longitude)}" target="_blank" style="color:#93c5fd;font-weight:700;">📍 Peta GPS ↗</a>` : ''}
          </p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>⚡ Bandwidth</span><strong>${c.bandwidth_need_mbps} Mbps</strong></div>
          ${!isNoc ? `<div class="finder-stat-chip"><span>💰 MRC + PPN</span><strong>${rp(mrcWithPpn)}/bln</strong></div>` : ''}
          ${!isNoc ? `<div class="finder-stat-chip"><span>🔧 OTC</span><strong>${rp(c.estimated_otc)}</strong></div>` : ''}
          <div class="finder-stat-chip"><span>🎯 Skor Deal</span><strong>${deal.score}%</strong></div>
        </div>
      </div>
    </div>

    <div class="ws-stepper-card">
      <div class="ws-stepper-head">
        <div>
          <strong style="font-size:13.5px;color:#0f172a;">Alur Layanan &amp; Aktivasi (4 Langkah)</strong>
          <div style="font-size:12px;color:var(--text-muted);">Klik langkah mana saja untuk memindahkan tahap pelanggan secara instan.</div>
        </div>
        ${c.stage === 'batal'
          ? `<button type="button" class="btn btn-success btn-sm" onclick="changeCustomerStageInDetail(${c.id}, 'prospek')">Pulihkan ke Prospek</button>`
          : `<button type="button" class="lead-auto-btn" onclick="runPipelineAutoNext(${c.id})">${esc(deal.nextAction.label)} →</button>`}
      </div>
      <div class="ws-stepper">
        ${STAGES.map((st, idx) => {
          const isDone = curIdx !== -1 && idx < curIdx;
          const isCurrent = idx === curIdx;
          const cls = isDone ? 'done' : (isCurrent ? 'current' : '');
          const cleanTitle = st.label.replace(/^\d+\.\s*/, '');
          return `
            <button type="button" class="ws-step ${cls}" onclick="changeCustomerStageInDetail(${c.id}, '${st.key}')">
              <span class="ws-step-num">${isDone ? '✓' : (idx + 1)}</span>
              <div>
                <div class="ws-step-title">${esc(cleanTitle)}</div>
                <div class="ws-step-sub">${esc(st.desc)}</div>
              </div>
            </button>
          `;
        }).join('')}
      </div>
    </div>

    <div class="ws-tabs">
      <button type="button" class="ws-tab-btn ${state.detailTab === 'overview' ? 'active' : ''}" onclick="setDetailTab('overview')">1. Pengantar &amp; Follow-up</button>
      <button type="button" class="ws-tab-btn ${state.detailTab === 'survey' ? 'active' : ''}" onclick="setDetailTab('survey')">2. Survei Lokasi &amp; GPS</button>
      <button type="button" class="ws-tab-btn ${state.detailTab === 'letters' ? 'active' : ''}" onclick="setDetailTab('letters')">3. Surat &amp; Penawaran (${custLetters.length})</button>
      <button type="button" class="ws-tab-btn ${state.detailTab === 'activation' ? 'active' : ''}" onclick="setDetailTab('activation')">4. Aktivasi &amp; BAST</button>
    </div>

    ${tabBody}
  `;
}

function syncAssignedSalesTextFromSelect() {
  const sel = document.getElementById('cf_assigned_user_id');
  const inp = document.getElementById('cf_sales');
  if (!sel || !inp) return;
  const opt = sel.options[sel.selectedIndex];
  const su = state.salesUsers.find((x) => Number(x.id) === Number(sel.value));
  inp.value = su ? su.full_name : (opt ? opt.textContent : '');
}
window.syncAssignedSalesTextFromSelect = syncAssignedSalesTextFromSelect;

async function deleteCustomer(id, fromWorkspace = false) {
  if (!confirm('Hapus permanen pelanggan beserta riwayat aktivitas & suratnya?')) return;
  try {
    await api('delete_customer', { id });
    if (fromWorkspace || Number(state.pipeline.activeCustomerId) === Number(id)) {
      state.pipeline.activeCustomerId = null;
      state.selectedCustomerId = null;
    }
    toast('Data pelanggan dihapus');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.deleteCustomer = deleteCustomer;

async function changeCustomerStageInDetail(id, stage) {
  await quickMoveStage(id, stage);
}
window.changeCustomerStageInDetail = changeCustomerStageInDetail;

async function submitActivityForm(e, customerId) {
  e.preventDefault();
  try {
    await api('add_activity', {
      customer_id: customerId,
      activity_type: document.getElementById('act_type').value,
      next_followup_date: document.getElementById('act_next_date').value,
      title: document.getElementById('act_title').value,
      description: document.getElementById('act_desc').value,
    });
    toast('Aktivitas berhasil dicatat');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitActivityForm = submitActivityForm;

async function submitSurveyForm(e, customerId) {
  e.preventDefault();
  try {
    await api('save_survey', {
      id: customerId,
      survey_date: document.getElementById('srv_date').value,
      survey_status: document.getElementById('srv_status').value,
      coverage_area_id: '',
      latitude: document.getElementById('srv_lat').value,
      longitude: document.getElementById('srv_lng').value,
      survey_odp_distance_m: document.getElementById('srv_dist').value,
      survey_notes: document.getElementById('srv_notes').value,
    });
    toast('Hasil survei lokasi & koordinat tersimpan');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitSurveyForm = submitSurveyForm;

async function submitActivationForm(e, customerId, markActive) {
  if (e) e.preventDefault();
  try {
    await api('save_activation', {
      id: customerId,
      customer_cid: document.getElementById('actv_cid').value,
      po_number: document.getElementById('actv_po').value,
      ip_address: document.getElementById('actv_ip').value,
      vlan_id: document.getElementById('actv_vlan').value,
      router_sn: document.getElementById('actv_sn').value,
      activation_date: document.getElementById('actv_date').value,
      speedtest_down_mbps: document.getElementById('actv_down').value,
      speedtest_up_mbps: document.getElementById('actv_up').value,
      latency_ms: document.getElementById('actv_lat').value,
      activation_checklist: {
        fo_pull: document.getElementById('chk_fo_pull').checked,
        splicing: document.getElementById('chk_splicing').checked,
        router_config: document.getElementById('chk_router').checked,
        speedtest: document.getElementById('chk_speedtest').checked,
        bast_signed: markActive || document.getElementById('chk_bast').checked,
      },
      mark_active: markActive,
    });
    toast(markActive ? 'Selamat! Pelanggan resmi AKTIF & siap terbit BAST!' : 'Data provisioning NOC disimpan');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitActivationForm = submitActivationForm;

// GLOBAL EVENT BINDINGS
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('btnToggleSidebar')?.addEventListener('click', (e) => {
    e.stopPropagation();
    const shell = document.querySelector('.app-shell');
    if (!shell) return;
    if (window.innerWidth <= 768) {
      shell.classList.toggle('sidebar-mobile-open');
    } else {
      shell.classList.toggle('sidebar-collapsed');
    }
  });

  document.querySelector('.main-area')?.addEventListener('click', () => {
    if (window.innerWidth <= 768) {
      document.querySelector('.app-shell')?.classList.remove('sidebar-mobile-open');
    }
  });

  document.querySelectorAll('.nav-item[data-view]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (btn.dataset.view === 'finder') {
        selectFinderSubmenu('directory');
      } else {
        switchView(btn.dataset.view);
      }
    });
  });

  document.getElementById('globalSearch').addEventListener('input', (e) => {
    state.searchQuery = e.target.value;
    renderView();
  });

  document.querySelectorAll('#globalSegmentFilter .pill-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#globalSegmentFilter .pill-btn').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      state.segmentFilter = btn.dataset.seg;
      renderView();
    });
  });

  document.getElementById('btnNewCustomer').addEventListener('click', () => openCustomerModal());
  document.getElementById('btnOpenCsvModal').addEventListener('click', () => openModal('csvModal'));

  document.getElementById('cf_segment').addEventListener('change', () => {
    syncCustomerFormSegmentUI();
  });

  ['cf_lat', 'cf_lng'].forEach((id) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', () => handleCoordPairInput(document.getElementById('cf_lat'), document.getElementById('cf_lng'), updateCustomerCoordReadout, el));
  });

  document.getElementById('cf_package_id').addEventListener('change', (e) => {
    const pkg = state.packages.find((p) => Number(p.id) === Number(e.target.value));
    if (pkg) {
      document.getElementById('cf_bandwidth').value = pkg.bandwidth_mbps;
      document.getElementById('cf_mrc').value = pkg.mrc_price;
      document.getElementById('cf_contract_months').value = pkg.contract_months;
      const otcMode = pkg.otc_mode === 'per_meter' ? 'per_meter' : 'flat';
      document.getElementById('cf_otc_mode').value = otcMode;
      if (otcMode === 'per_meter') {
        document.getElementById('cf_cable_m').value = Number(pkg.otc_default_meters || 150);
        document.getElementById('cf_rate_per_m').value = Number(pkg.otc_per_meter || 15000);
        document.getElementById('cf_free_m').value = Number(pkg.otc_free_meters || 0);
        document.getElementById('cf_base_otc').value = Number(pkg.otc_price || 0);
      } else {
        document.getElementById('cf_otc').value = pkg.otc_price;
      }
      onCustomerOtcModeChange(true);
      updateCustomerFormSummary();
    }
  });

  ['cf_mrc', 'cf_otc', 'cf_discount', 'cf_contract_months'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', updateCustomerFormSummary);
    if (el) el.addEventListener('change', updateCustomerFormSummary);
  });

  document.getElementById('customerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const afterAction = e.submitter?.dataset?.after || 'close';
    const formData = new FormData(e.target);
    const payload = Object.fromEntries(formData.entries());
    try {
      const res = await api('save_customer', payload);
      closeModal('customerFormModal');
      toast(res.message || 'Data pelanggan berhasil disimpan');
      await reloadData();
      if (afterAction === 'letter' && res.id) {
        openStudioForCustomer(res.id);
      }
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  document.getElementById('csvFileInput').addEventListener('change', (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => { document.getElementById('csvRawText').value = reader.result; };
    reader.readAsText(file);
  });

  document.getElementById('btnProcessCsv').addEventListener('click', async () => {
    const raw = document.getElementById('csvRawText').value.trim();
    if (!raw) return toast('Masukkan data CSV terlebih dahulu', 'error');
    const rows = raw.split(/\r?\n/).map(parseCsvLine).filter((c) => c.length >= 2).map((cols) => ({
      company_name: cols[0] || '',
      segment: cols[1] || 'Perusahaan Swasta',
      pic_name: cols[2] || 'PIC Utama',
      pic_phone: cols[3] || '-',
      pic_email: cols[4] || '',
      address: cols[5] || '-',
      city: cols[6] || 'Jakarta',
      bandwidth_need_mbps: Number(cols[7] || 100),
      latitude: cols[8] || '',
      longitude: cols[9] || '',
    }));
    try {
      const res = await api('import_csv_leads', { rows });
      closeModal('csvModal');
      toast(`${res.imported} prospek berhasil diimpor!`);
      await reloadData();
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  document.getElementById('lpBtnPrint').addEventListener('click', () => {
    printHtmlDocument(document.getElementById('lpContent').innerHTML);
  });

  window.addEventListener('afterprint', () => {
    const pr = document.getElementById('printRoot');
    if (pr) pr.innerHTML = '';
  });

  document.getElementById('lpBtnDelete')?.addEventListener('click', () => {
    if (state.activeArchiveLetterId) {
      deleteArchivedLetter(state.activeArchiveLetterId, true);
    }
  });

  document.getElementById('lpBtnWord').addEventListener('click', () => {
    const l = state.letters.find((x) => Number(x.id) === Number(state.activeArchiveLetterId));
    downloadWordDoc(l ? l.letter_number : 'Surat_Arsip', document.getElementById('lpContent').innerHTML);
  });

  document.getElementById('lpBtnEditToggle').addEventListener('click', () => {
    const sheet = document.querySelector('#lpContent .doc-sheet');
    const saveBtn = document.getElementById('lpBtnSaveEdit');
    const editBtn = document.getElementById('lpBtnEditToggle');
    if (!sheet) return;
    const isEditing = sheet.getAttribute('contenteditable') === 'true';
    sheet.setAttribute('contenteditable', isEditing ? 'false' : 'true');
    saveBtn.style.display = isEditing ? 'none' : 'inline-flex';
    editBtn.textContent = isEditing ? 'Edit Teks' : 'Batal Edit';
    if (!isEditing) toast('Silakan klik langsung teks di lembar surat untuk mengedit.');
  });

  document.getElementById('lpBtnSaveEdit').addEventListener('click', async () => {
    if (!state.activeArchiveLetterId) return;
    const sheet = document.querySelector('#lpContent .doc-sheet');
    if (sheet) sheet.setAttribute('contenteditable', 'false');
    try {
      await api('update_letter', {
        id: state.activeArchiveLetterId,
        content_html: document.getElementById('lpContent').innerHTML,
      });
      document.getElementById('lpBtnSaveEdit').style.display = 'none';
      document.getElementById('lpBtnEditToggle').textContent = 'Edit Teks';
      toast('Perubahan teks surat berhasil disimpan');
      await reloadData();
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  document.getElementById('lpBtnWa').addEventListener('click', () => {
    const l = state.letters.find((x) => Number(x.id) === Number(state.activeArchiveLetterId));
    if (!l) return;
    const digits = (l.pic_phone || '').replace(/[^0-9]/g, '').replace(/^0/, '62');
    const msg = encodeURIComponent(`Yth. ${l.recipient_name} (${l.recipient_company}),\n\nBerikut informasi surat resmi dari ${state.settings.company_name}:\nNomor: ${l.letter_number}\nPerihal: ${l.subject}\n\nTerima kasih.`);
    window.open(`https://wa.me/${digits}?text=${msg}`, '_blank');
  });

  document.getElementById('lpBtnEmail').addEventListener('click', () => {
    const l = state.letters.find((x) => Number(x.id) === Number(state.activeArchiveLetterId));
    if (!l) return;
    const subject = encodeURIComponent(`${l.subject} [${l.letter_number}]`);
    const body = encodeURIComponent(`Kepada Yth. ${l.recipient_name} - ${l.recipient_company},\n\nDengan hormat,\nTerlampir kami sampaikan ${l.subject} dengan Nomor Surat ${l.letter_number}.\n\nHormat kami,\n${state.settings.sales_manager_name}\n${state.settings.company_name}`);
    window.location.href = `mailto:${l.pic_email || ''}?subject=${subject}&body=${body}`;
  });

  document.getElementById('lpStatusSelect').addEventListener('change', async (e) => {
    if (!state.activeArchiveLetterId) return;
    try {
      await api('update_letter', { id: state.activeArchiveLetterId, status: e.target.value });
      toast('Status surat diperbarui');
      await reloadData();
    } catch (err) {
      toast(err.message, 'error');
    }
  });

  // Close modal on backdrop click or Escape key
  document.querySelectorAll('.modal-backdrop').forEach((bd) => {
    bd.addEventListener('click', (e) => {
      if (e.target === bd) bd.classList.remove('open');
    });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const openModals = [...document.querySelectorAll('.modal-backdrop.open')];
      if (openModals.length) openModals[openModals.length - 1].classList.remove('open');
    }
  });

  initAuthAndBootstrap();
});

async function loadAndRenderUsersView() {
  try {
    const res = await api('list_users');
    state.usersList = res.users || [];
    state.usersCustomers = res.customers || [];
    state.auditLogs = res.audit_logs || [];
    state.dbInfo = res.db_info || state.dbInfo;
    const pill = document.getElementById('navUsersCount');
    if (pill) pill.textContent = state.usersList.length;
    const root = document.getElementById('viewContainer');
    if (root && state.view === 'users') {
      renderUsersViewHtml(root);
    }
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.loadAndRenderUsersView = loadAndRenderUsersView;

async function syncSqliteToMySqlNowAction() {
  try {
    const res = await api('sync_sqlite_to_mysql', {});
    toast(res.message || 'Sinkronisasi ke MySQL berhasil!');
    await loadAndRenderUsersView();
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.syncSqliteToMySqlNowAction = syncSqliteToMySqlNowAction;

function renderUsersView(root) {
  if (!state.usersList.length) {
    root.innerHTML = '<div class="card"><div class="card-body">Memuat daftar pengguna...</div></div>';
    loadAndRenderUsersView();
    return;
  }
  renderUsersViewHtml(root);
}

function renderUsersViewHtml(root) {
  const users = state.usersList || [];
  const logs = state.auditLogs || [];
  const db = state.dbInfo || { configured_driver: 'mysql', active_driver: 'sqlite', host: '127.0.0.1', port: 3306, dbname: 'viruzs_corporate', fallback_used: false };
  const isMysqlActive = db.active_driver === 'mysql';
  const roleNames = {
    admin: 'Admin / Manager',
    sales: 'Sales',
    noc: 'Tim NOC',
    finance: 'Finance',
    pelanggan: 'Pelanggan',
  };
  const salesCount = users.filter((u) => u.role === 'sales' && Number(u.is_active) === 1).length;
  const activeCount = users.filter((u) => Number(u.is_active) === 1).length;

  root.innerHTML = `
    <div class="finder-hero">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">Manajemen Akun, Database MySQL &amp; Audit Log</h2>
          <p class="finder-hero-sub">Kelola akun Multi-Role, status koneksi database MySQL, serta catatan aktivitas sistem.</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>👥 Total Akun</span><strong>${users.length}</strong></div>
          <div class="finder-stat-chip"><span>✅ Akun Aktif</span><strong>${activeCount}</strong></div>
          <div class="finder-stat-chip"><span>💼 Akun Sales</span><strong>${salesCount}</strong></div>
          <div class="finder-stat-chip"><span>🗄️ Engine DB</span><strong>${isMysqlActive ? 'MySQL' : 'SQLite Fallback'}</strong></div>
        </div>
      </div>
      <div class="finder-hero-actions">
        <button type="button" class="btn btn-hero-glass" onclick="syncSqliteToMySqlNowAction()" title="Uji koneksi &amp; migrasi data ke MySQL">🗄️ Sync MySQL</button>
        <button type="button" class="btn btn-hero-glass" onclick="loadAndRenderUsersView()">🔄 Refresh</button>
        <button type="button" class="btn btn-hero-white" onclick="openUserModal()">+ Tambah User</button>
      </div>
    </div>

    <div class="card" style="margin-bottom:14px;border-left:4px solid ${isMysqlActive ? '#059669' : '#d97706'};">
      <div class="card-body" style="padding:12px 16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div style="font-size:12.5px;color:#334155;line-height:1.5;">
          <strong>Status Mesin Database:</strong>
          ${isMysqlActive
            ? `<span class="badge stage-aktif">MySQL Aktif</span> <code>${esc(db.dbname)} @ ${esc(db.host)}:${esc(db.port)}</code> (InnoDB utf8mb4)`
            : `<span class="badge stage-survei">SQLite Cadangan Aktif</span> Target MySQL <code>${esc(db.dbname)} @ ${esc(db.host)}:${esc(db.port)}</code> belum aktif. Hidupkan <strong>MySQL</strong> di XAMPP Control Panel lalu klik <strong>Sync MySQL</strong>.`}
          ${!isMysqlActive && db.fallback_reason ? `<div style="font-size:11px;color:#b45309;margin-top:2px;">Info koneksi: ${esc(db.fallback_reason)}</div>` : ''}
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="syncSqliteToMySqlNowAction()">🔄 Uji / Migrasi ke MySQL</button>
      </div>
    </div>

    <div class="card" style="margin-bottom:14px;">
      <div class="card-body" style="padding:12px 16px;">
        <div style="font-size:12.5px;color:#334155;line-height:1.5;">
          <strong>Ringkasan Pembatasan Sistem (Server-Side):</strong>
          <span class="role-pill role-sales">Sales</span> hanya bisa melihat &amp; mengelola prospek miliknya sendiri (dan Harga Modal/Margin tersembunyi) &bull;
          <span class="role-pill role-noc">NOC</span> fokus survei GPS, SPK Aktivasi, IP/VLAN/Speedtest &amp; BAST &bull;
          <span class="role-pill role-finance">Finance</span> mengelola Harga Modal/Margin, List Harga, PKS &amp; Invoice &bull;
          <span class="role-pill role-pelanggan">Pelanggan</span> portal baca-saja untuk progres &amp; unduh dokumen resmi perusahaannya sendiri.
        </div>
      </div>
    </div>

    <div class="card" style="margin-bottom:16px;">
      <div class="card-header">
        <h4 style="margin:0;">Daftar Akun Pengguna (${users.length})</h4>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Username</th>
              <th>Nama Lengkap</th>
              <th>Role / Hak Akses</th>
              <th>Cakupan Data</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            ${users.map((u) => {
              const scopeTxt = u.role === 'admin'
                ? 'Full Akses Semua Data &amp; Pengaturan'
                : (u.role === 'sales'
                  ? `Hanya milik sendiri (<strong>${Number(u.assigned_count || 0)} prospek</strong>)`
                  : (u.role === 'pelanggan'
                    ? `Portal Klien: <strong>${esc(u.customer_name || 'Belum ditautkan')}</strong>`
                    : (u.role === 'noc' ? 'Survei GPS &amp; Aktivasi NOC' : 'Penawaran, PKS, Modal/Margin &amp; Invoice')));
              const isSelf = Number(u.id) === Number(state.user?.id);
              return `
                <tr>
                  <td><strong><code>${esc(u.username)}</code></strong></td>
                  <td><strong>${esc(u.full_name)}</strong> ${isSelf ? '<span class="badge stage-prospek">Anda</span>' : ''}</td>
                  <td><span class="role-pill role-${esc(u.role)}">${esc(roleNames[u.role] || u.role)}</span></td>
                  <td style="font-size:12.5px;">${scopeTxt}</td>
                  <td>${Number(u.is_active) === 1 ? '<span class="badge stage-aktif">Aktif</span>' : '<span class="badge stage-batal">Nonaktif</span>'}</td>
                  <td class="nowrap">
                    <div style="display:flex;gap:5px;">
                      <button type="button" class="btn btn-outline btn-sm" onclick="editUserAccount(${u.id})">Edit</button>
                      ${!isSelf ? `<button type="button" class="btn btn-danger btn-sm" onclick="deleteUserAccount(${u.id})" title="Hapus akun">✕</button>` : ''}
                    </div>
                  </td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h4 style="margin:0;">Audit Trail Aktivitas Sistem (${logs.length} Terbaru)</h4>
        <span style="font-size:12px;color:var(--text-muted);">Mencatat login, perubahan prospek, aktivasi, paket &amp; manajemen user</span>
      </div>
      <div class="table-wrap" style="max-height:320px;overflow-y:auto;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>User</th>
              <th>Role</th>
              <th>Aksi</th>
              <th>Detail</th>
              <th>IP</th>
            </tr>
          </thead>
          <tbody>
            ${logs.length ? logs.map((lg) => `
              <tr>
                <td class="nowrap" style="font-size:11.5px;color:var(--text-muted);">${esc(lg.created_at || '-')}</td>
                <td><strong><code>${esc(lg.username || '-')}</code></strong></td>
                <td><span class="role-pill role-${esc(lg.user_role || 'sales')}">${esc(lg.user_role || '-')}</span></td>
                <td><code>${esc(lg.action)}</code></td>
                <td style="font-size:12.5px;">${esc(lg.detail || '-')}</td>
                <td class="nowrap" style="font-size:11.5px;color:var(--text-muted);">${esc(lg.ip_address || '-')}</td>
              </tr>
            `).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:18px;">Belum ada catatan aktivitas sistem.</td></tr>'}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

function populateUserCustomerSelect(selectedId = '') {
  const sel = document.getElementById('uf_customer_id');
  if (!sel) return;
  const custs = state.usersCustomers.length ? state.usersCustomers : state.customers;
  sel.innerHTML = '<option value="">-- Pilih Perusahaan Pelanggan --</option>' +
    custs.map((c) => `<option value="${c.id}">${esc(c.company_name)} (${esc(c.city || '-')})</option>`).join('');
  sel.value = selectedId ? String(selectedId) : (custs[0]?.id ? String(custs[0].id) : '');
}

function onUserRoleSelectChange() {
  const role = document.getElementById('uf_role')?.value || 'sales';
  const wrap = document.getElementById('uf_customer_wrap');
  if (wrap) wrap.style.display = role === 'pelanggan' ? 'block' : 'none';
}
window.onUserRoleSelectChange = onUserRoleSelectChange;

function openUserModal() {
  document.getElementById('userForm')?.reset();
  document.getElementById('uf_id').value = '';
  document.getElementById('userFormTitle').textContent = 'Tambah Akun Pengguna Baru';
  document.getElementById('uf_username').disabled = false;
  document.getElementById('uf_role').value = 'sales';
  document.getElementById('uf_is_active').checked = true;
  document.getElementById('uf_password').required = true;
  document.getElementById('uf_password_lbl').textContent = 'Password *';
  populateUserCustomerSelect();
  onUserRoleSelectChange();
  openModal('userFormModal');
}
window.openUserModal = openUserModal;

function editUserAccount(id) {
  const u = (state.usersList || []).find((x) => Number(x.id) === Number(id));
  if (!u) return;
  document.getElementById('uf_id').value = u.id;
  document.getElementById('userFormTitle').textContent = `Edit Akun: ${u.full_name}`;
  document.getElementById('uf_username').value = u.username;
  document.getElementById('uf_full_name').value = u.full_name;
  document.getElementById('uf_role').value = u.role;
  document.getElementById('uf_is_active').checked = Number(u.is_active) === 1;
  document.getElementById('uf_password').value = '';
  document.getElementById('uf_password').required = false;
  document.getElementById('uf_password_lbl').textContent = 'Password Baru (Kosongkan jika tetap)';
  populateUserCustomerSelect(u.customer_id || '');
  onUserRoleSelectChange();
  openModal('userFormModal');
}
window.editUserAccount = editUserAccount;

async function submitUserForm(e) {
  e.preventDefault();
  try {
    await api('save_user', {
      id: document.getElementById('uf_id').value || null,
      username: document.getElementById('uf_username').value.trim(),
      full_name: document.getElementById('uf_full_name').value.trim(),
      role: document.getElementById('uf_role').value,
      customer_id: document.getElementById('uf_customer_id').value || null,
      password: document.getElementById('uf_password').value,
      is_active: document.getElementById('uf_is_active').checked ? 1 : 0,
    });
    closeModal('userFormModal');
    toast('Akun pengguna berhasil disimpan!');
    await loadAndRenderUsersView();
    await reloadData(false);
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitUserForm = submitUserForm;

async function deleteUserAccount(id) {
  if (!confirm('Hapus permanen akun pengguna ini?')) return;
  try {
    await api('delete_user', { id });
    toast('Akun pengguna dihapus.');
    await loadAndRenderUsersView();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.deleteUserAccount = deleteUserAccount;

function portalTicketStatusBadge(status) {
  const map = {
    open: ['tkt-status-open', 'Terbuka (Open)'],
    in_progress: ['tkt-status-in_progress', 'Diproses Tim'],
    resolved: ['tkt-status-resolved', 'Selesai'],
    closed: ['tkt-status-closed', 'Ditutup'],
  };
  const [cls, lbl] = map[status] || map.open;
  return `<span class="inv-status-badge ${cls}">${lbl}</span>`;
}

function portalConfirmStatusBadge(status) {
  const map = {
    pending: ['pconf-status-pending', '⏳ Menunggu Verifikasi'],
    approved: ['pconf-status-approved', '✓ Disetujui Finance'],
    rejected: ['pconf-status-rejected', '✕ Ditolak'],
  };
  const [cls, lbl] = map[status] || map.pending;
  return `<span class="inv-status-badge ${cls}">${lbl}</span>`;
}

function getCustomerPortalAccountChip(c) {
  return (state.portalAccounts || []).find((pa) => Number(pa.customer_id) === Number(c.id)) || null;
}

function renderCustomerPortalAccountChip(c) {
  const acc = getCustomerPortalAccountChip(c);
  const statusPill = acc
    ? (Number(acc.is_active) === 1
      ? `<span class="badge stage-aktif">Portal Aktif: <code>${esc(acc.username)}</code></span>`
      : `<span class="badge stage-batal">Portal Nonaktif: <code>${esc(acc.username)}</code></span>`)
    : '<span class="badge stage-prospek">Belum Punya Akun Portal</span>';
  return `
    <div style="margin-top:10px;padding:11px 12px;border-radius:10px;border:1px solid #cbd5e1;background:#f8fafc;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
      <div>
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
          <strong style="font-size:12.5px;color:#0f172a;">🔐 Akun Portal Pelanggan</strong>
          ${statusPill}
        </div>
        <div style="font-size:11.5px;color:#475569;margin-top:2px;">Berikan akses portal mandiri agar klien memantau progres, invoice, tiket NOC, dan konfirmasi transfer.</div>
      </div>
      <button type="button" class="btn btn-outline btn-sm" onclick="openCustomerPortalAccountModal(${c.id})">${acc ? '⚙️ Kelola Akses Portal' : '+ Buat Akun Portal'}</button>
    </div>
  `;
}

let lastProvisionedSecret = '';
function suggestPortalUsername(companyName) {
  const slug = String(companyName || 'klien')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '.')
    .replace(/^\.+|\.+$/g, '')
    .slice(0, 20) || 'pelanggan';
  return `klien.${slug}`.slice(0, 32);
}

function generatePortalPassword() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
  let out = 'Vgc@';
  for (let i = 0; i < 6; i++) {
    out += chars[Math.floor(Math.random() * chars.length)];
  }
  const pwEl = document.getElementById('pp_password');
  if (pwEl) pwEl.value = out;
  lastProvisionedSecret = out;
  updatePortalSharePreview();
}
window.generatePortalPassword = generatePortalPassword;

function updatePortalSharePreview() {
  const box = document.getElementById('pp_share_box');
  if (!box) return;
  const cid = Number(document.getElementById('pp_customer_id')?.value || 0);
  const cust = state.customers.find((x) => Number(x.id) === cid);
  const uname = document.getElementById('pp_username')?.value.trim() || '';
  const pw = document.getElementById('pp_password')?.value.trim() || '';
  if (!cust || !uname) {
    box.style.display = 'none';
    return;
  }
  const portalUrl = window.location.origin + window.location.pathname;
  box.style.display = 'block';
  box.innerHTML = `
    <strong>Undangan Siap Kirim ke Klien:</strong><br>
    Link Portal: <code>${esc(portalUrl)}</code><br>
    Username: <code>${esc(uname)}</code> &bull; Password: <code>${pw ? esc(pw) : '(menggunakan password tersimpan / ketik baru untuk reset)'}</code>
  `;
}

function openCustomerPortalAccountModal(customerId) {
  const cust = state.customers.find((x) => Number(x.id) === Number(customerId));
  if (!cust) return;
  const acc = getCustomerPortalAccountChip(cust);
  lastProvisionedSecret = '';
  document.getElementById('pp_customer_id').value = cust.id;
  document.getElementById('ppModalTitle').textContent = acc ? `Kelola Portal: ${cust.company_name}` : `Buat Akun Portal: ${cust.company_name}`;
  document.getElementById('ppModalSub').textContent = `PIC: ${cust.pic_name} (${cust.pic_phone || '-'}) • CID: ${cust.customer_cid || 'Proses Aktivasi'}`;
  document.getElementById('pp_username').value = acc ? acc.username : suggestPortalUsername(cust.company_name);
  document.getElementById('pp_full_name').value = acc ? acc.full_name : `Portal Resmi ${cust.company_name}`;
  document.getElementById('pp_is_active').checked = acc ? Number(acc.is_active) === 1 : true;
  document.getElementById('pp_password').value = '';
  document.getElementById('pp_password').required = !acc;
  document.getElementById('pp_password_lbl').textContent = acc ? 'Reset Password (Opsional)' : 'Password Awal Portal *';
  document.getElementById('pp_status_banner').innerHTML = acc
    ? `Akun portal sudah terhubung sebagai <strong><code>${esc(acc.username)}</code></strong> (Status: <strong>${Number(acc.is_active) === 1 ? 'Aktif' : 'Nonaktif'}</strong>). Kosongkan kolom password jika tidak ingin mengganti password saat ini.`
    : `Perusahaan <strong>${esc(cust.company_name)}</strong> belum memiliki akun portal. Klik <strong>🎲 Acak</strong> untuk membuat password otomatis lalu simpan.`;
  if (!acc) generatePortalPassword();
  updatePortalSharePreview();
  openModal('portalProvisionModal');
}
window.openCustomerPortalAccountModal = openCustomerPortalAccountModal;

async function submitPortalProvisionForm(e) {
  e.preventDefault();
  const pw = document.getElementById('pp_password').value.trim();
  try {
    const res = await api('provision_portal_account', {
      customer_id: Number(document.getElementById('pp_customer_id').value),
      username: document.getElementById('pp_username').value.trim(),
      full_name: document.getElementById('pp_full_name').value.trim(),
      password: pw,
      is_active: document.getElementById('pp_is_active').checked ? 1 : 0,
    });
    if (pw) lastProvisionedSecret = pw;
    toast(res.message || 'Akun portal berhasil disimpan!', 'success');
    await reloadData();
    updatePortalSharePreview();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitPortalProvisionForm = submitPortalProvisionForm;

function buildPortalInviteMessage() {
  const cid = Number(document.getElementById('pp_customer_id')?.value || 0);
  const cust = state.customers.find((x) => Number(x.id) === cid);
  const uname = document.getElementById('pp_username')?.value.trim() || '';
  const pw = document.getElementById('pp_password')?.value.trim() || lastProvisionedSecret || '[Sesuai Password Sebelumnya]';
  const portalUrl = window.location.origin + window.location.pathname;
  const brand = state.settings?.legal_name || state.settings?.company_name || 'PT VIRUZS GLOBAL CONNECTION';
  return [
    `Yth. Bapak/Ibu ${cust?.pic_name || cust?.company_name || 'Pelanggan'},`,
    `Berikut kami sampaikan akses resmi *Portal Pelanggan ${brand}* untuk perusahaan *${cust?.company_name || ''}*:`,
    `- Alamat Portal: ${portalUrl}`,
    `- Username: *${uname}*`,
    `- Password: *${pw}*`,
    cust?.customer_cid ? `- Customer ID (CID): *${cust.customer_cid}*` : '',
    '',
    'Melalui portal ini Bapak/Ibu dapat memantau progres survei & aktivasi fiber optik, mengunduh surat/kontrak & invoice PDF resmi, melakukan konfirmasi pembayaran, serta menghubungi tim NOC 24/7.',
    'Demi keamanan, mohon segera mengganti password melalui menu Keamanan Akun setelah login.',
  ].filter(Boolean).join('\n');
}

function copyPortalInviteText() {
  const msg = buildPortalInviteMessage();
  navigator.clipboard?.writeText(msg);
  toast('Pesan akses Portal Pelanggan disalin ke clipboard.', 'success');
}
window.copyPortalInviteText = copyPortalInviteText;

function sendPortalInviteWa() {
  const cid = Number(document.getElementById('pp_customer_id')?.value || 0);
  const cust = state.customers.find((x) => Number(x.id) === cid);
  const msg = buildPortalInviteMessage();
  const raw = String(cust?.pic_phone || '').replace(/[^0-9]/g, '');
  const phone = raw.startsWith('0') ? '62' + raw.slice(1) : raw;
  if (!phone) {
    copyPortalInviteText();
    return;
  }
  window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener');
}
window.sendPortalInviteWa = sendPortalInviteWa;

function renderCustomerPortalView(root) {
  const c = state.customers[0];
  if (!c) {
    root.innerHTML = `
      <div class="card" style="padding:36px 24px;text-align:center;max-width:620px;margin:24px auto;">
        <div style="font-size:34px;margin-bottom:8px;">🏢</div>
        <h3 style="margin:0 0 6px;">Akun Portal Pelanggan Belum Tertaut</h3>
        <p style="margin:0;color:var(--text-muted);font-size:13px;">Hubungi Account Manager atau Admin ${esc(state.settings.company_name || 'VIRUZS')} untuk menautkan akun ini ke profil layanan perusahaan Anda.</p>
      </div>
    `;
    return;
  }

  const tab = state.portal?.tab || 'overview';
  document.querySelectorAll('[data-portal-tab]').forEach((btn) => {
    btn.classList.toggle('active', btn.dataset.portalTab === tab);
  });

  const isCancelled = c.stage === 'batal';
  const normStage = normalizeSimpleStage(c.stage);
  const curIdx = isCancelled ? -1 : STAGES.findIndex((s) => s.key === normStage);
  const mrcNet = getCustomerNetMrc(c);
  const mrcWithPpn = mrcNet * 1.11;
  const myLetters = state.letters.filter((l) => Number(l.customer_id) === Number(c.id));
  const myInvoices = (state.billingInvoices || []).filter((inv) => inv.status !== 'void');
  const myConfirmations = state.paymentConfirmations || [];
  const myTickets = state.customerTickets || [];
  const openTickets = myTickets.filter((t) => ['open', 'in_progress'].includes(t.status));
  const unpaidInvoices = myInvoices.filter((inv) => ['unpaid', 'partial', 'overdue'].includes(inv.status));
  const totalUnpaidAmount = unpaidInvoices.reduce((acc, inv) => acc + Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0)), 0);
  const totalPaidAmount = myInvoices.reduce((acc, inv) => acc + Number(inv.paid_amount || 0), 0);

  const heroHtml = `
    <div class="finder-hero" style="margin-bottom:14px;">
      <div class="finder-hero-left">
        <div>
          <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px;">
            <span class="badge stage-prospek">${esc(c.lead_code)}</span>
            ${segmentBadge(c.segment)}
            ${stageBadge(c.stage)}
            ${c.customer_cid ? `<span class="badge stage-aktif">CID: ${esc(c.customer_cid)}</span>` : ''}
          </div>
          <h2 class="finder-hero-title">Portal Layanan Resmi: ${esc(c.company_name)}</h2>
          <p class="finder-hero-sub">${esc(state.settings.legal_name || 'PT VIRUZS GLOBAL CONNECTION')} &bull; Pemantauan Aktivasi, Parameter Teknis, Tagihan &amp; Dukungan NOC 24/7.</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>⚡ Paket</span><strong>${esc(c.package_name || `${c.bandwidth_need_mbps} Mbps`)}</strong></div>
          <div class="finder-stat-chip"><span>💳 Tagihan Terbuka</span><strong>${rp(totalUnpaidAmount)} (${unpaidInvoices.length})</strong></div>
          <div class="finder-stat-chip"><span>📄 Dokumen</span><strong>${myLetters.length} Surat</strong></div>
          <div class="finder-stat-chip"><span>🛠️ Tiket Aktif</span><strong>${openTickets.length}</strong></div>
        </div>
      </div>
    </div>

    <div class="ws-tabs" style="margin-bottom:14px;">
      <button type="button" class="ws-tab-btn ${tab === 'overview' ? 'active' : ''}" onclick="selectPortalTab('overview')">🏠 Ringkasan</button>
      <button type="button" class="ws-tab-btn ${tab === 'tech' ? 'active' : ''}" onclick="selectPortalTab('tech')">📡 Teknis &amp; Link</button>
      <button type="button" class="ws-tab-btn ${tab === 'billing' ? 'active' : ''}" onclick="selectPortalTab('billing')">🧾 Tagihan (${myInvoices.length})</button>
      <button type="button" class="ws-tab-btn ${tab === 'docs' ? 'active' : ''}" onclick="selectPortalTab('docs')">📄 Dokumen &amp; PO (${myLetters.length})</button>
      <button type="button" class="ws-tab-btn ${tab === 'tickets' ? 'active' : ''}" onclick="selectPortalTab('tickets')">🛠️ Tiket (${openTickets.length})</button>
      <button type="button" class="ws-tab-btn ${tab === 'security' ? 'active' : ''}" onclick="selectPortalTab('security')">🔐 Keamanan</button>
    </div>
  `;

  let bodyHtml = '';

  if (tab === 'tech') {
    const bwTarget = Math.max(1, Number(c.bandwidth_need_mbps || 100));
    const downVal = Number(c.speedtest_down_mbps || 0);
    const upVal = Number(c.speedtest_up_mbps || 0);
    const downRatio = downVal > 0 ? Math.min(100, Math.round((downVal / bwTarget) * 100)) : 0;
    const upRatio = upVal > 0 ? Math.min(100, Math.round((upVal / bwTarget) * 100)) : 0;
    const custCoord = (c.latitude && c.longitude) ? `${Number(c.latitude).toFixed(6)}, ${Number(c.longitude).toFixed(6)}` : '';

    bodyHtml = `
      <div class="grid-2" style="margin-bottom:14px;">
        <div class="card">
          <div class="card-header"><h4 style="margin:0;">Parameter Teknis &amp; Jaringan Pelanggan</h4></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:9px;font-size:13px;">
            <div><strong>Customer ID (CID):</strong> <code>${esc(c.customer_cid || 'Menunggu Aktivasi')}</code></div>
            <div><strong>Paket Berlangganan:</strong> ${esc(c.package_name || 'Dedicated Korporat')} (<strong>${bwTarget} Mbps</strong> &bull; SLA ${esc(c.package_sla || '99.9')}%)</div>
            <div><strong>Alokasi IP Address:</strong> <code>${esc(c.ip_address || 'Akan dialokasikan saat aktivasi')}</code></div>
            <div><strong>VLAN ID:</strong> <code>${esc(c.vlan_id || '-')}</code> &bull; <strong>S/N Router/ONT:</strong> <code>${esc(c.router_sn || '-')}</code></div>
            <div><strong>Status Survei &amp; Jarak Tarikan FO:</strong> ${esc(c.survey_status || 'Belum')} ${c.survey_odp_distance_m > 0 ? `(${c.survey_odp_distance_m} meter)` : ''}</div>
            <div><strong>Titik Koordinat Instalasi:</strong> ${custCoord ? `<code>${esc(custCoord)}</code> <a href="${mapsPinUrl(c.latitude, c.longitude)}" target="_blank" style="color:var(--primary-light);font-weight:600;">Buka Peta ↗</a>` : '-'}</div>
            <div><strong>Tanggal Aktif (RFS):</strong> <strong>${esc(c.activation_date || 'Dalam Proses')}</strong></div>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h4 style="margin:0;">Hasil Uji Kualitas &amp; Performa Link (NOC)</h4></div>
          <div class="card-body">
            ${downVal > 0 ? `
              <div style="margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;font-size:12.5px;">
                  <span>Throughput Download</span>
                  <strong>${downVal} / ${bwTarget} Mbps (${downRatio}%)</strong>
                </div>
                <div class="portal-link-meter"><div class="portal-link-meter-fill" style="width:${downRatio}%"></div></div>
              </div>
              <div style="margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;font-size:12.5px;">
                  <span>Throughput Upload</span>
                  <strong>${upVal} / ${bwTarget} Mbps (${upRatio}%)</strong>
                </div>
                <div class="portal-link-meter"><div class="portal-link-meter-fill" style="width:${upRatio}%"></div></div>
              </div>
              <div class="alert-box-soft">
                <strong>Latency Terukur:</strong> ${Number(c.latency_ms || 0).toFixed(1)} ms &bull; <strong>Status Link:</strong> <span style="color:#15803d;font-weight:700;">Optimal &amp; Terpantau NOC 24/7</span>
              </div>
            ` : `
              <div class="alert-box-soft">
                Pengujian speedtest dan aktivasi parameter teknis akan tampil secara otomatis setelah Tim NOC menyelesaikan instalasi &amp; uji terima (RFS).
              </div>
            `}
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
              <button type="button" class="btn btn-primary btn-sm" onclick="openPortalTicketWithPreset('Gangguan Jaringan / NOC', 'Permintaan Pengecekan Kualitas Jaringan')">🛠️ Laporkan Kendala NOC</button>
              <button type="button" class="btn btn-outline btn-sm" onclick="openPortalTicketWithPreset('Upgrade Bandwidth', 'Permohonan Upgrade Kapasitas Bandwidth')">⚡ Ajukan Upgrade Bandwidth</button>
            </div>
          </div>
        </div>
      </div>
    `;
  } else if (tab === 'billing') {
    bodyHtml = `
      <div class="billing-kpi-grid billing-kpi-grid-3" style="margin-bottom:14px;">
        <div class="billing-kpi-card">
          <div class="billing-kpi-label">Tagihan Belum Lunas</div>
          <div class="billing-kpi-value" style="color:${totalUnpaidAmount > 0 ? '#b91c1c' : '#15803d'};">${rp(totalUnpaidAmount)}</div>
          <div class="billing-kpi-sub">${unpaidInvoices.length} invoice menunggu pembayaran</div>
        </div>
        <div class="billing-kpi-card">
          <div class="billing-kpi-label">Total Sudah Dibayar</div>
          <div class="billing-kpi-value" style="color:#15803d;">${rp(totalPaidAmount)}</div>
          <div class="billing-kpi-sub">Dari ${myInvoices.length} invoice diterbitkan</div>
        </div>
        <div class="billing-kpi-card">
          <div class="billing-kpi-label">Rekening Resmi Pembayaran</div>
          <div style="font-size:13px;font-weight:800;color:#0f172a;margin-top:4px;">${esc(state.settings.bank_name || '-')} &bull; ${esc(state.settings.bank_account_no || '-')}</div>
          <div class="billing-kpi-sub">a.n ${esc(state.settings.bank_account_name || state.settings.legal_name || '-')}</div>
        </div>
      </div>

      <div class="card" style="margin-bottom:16px;">
        <div class="card-header">
          <h4 style="margin:0;">Tagihan &amp; Invoice Resmi Perusahaan (${myInvoices.length})</h4>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>No. Invoice</th><th>Periode</th><th>Jatuh Tempo</th><th>Total Tagihan</th><th>Terbayar / Sisa</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              ${myInvoices.length ? myInvoices.map((inv) => {
                const rem = Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0));
                const hasPending = myConfirmations.some((pc) => Number(pc.invoice_id) === Number(inv.id) && pc.status === 'pending');
                const canConfirm = ['unpaid', 'partial', 'overdue'].includes(inv.status) && rem > 0 && !hasPending;
                return `
                  <tr>
                    <td><strong>${esc(inv.invoice_number)}</strong><div style="font-size:11px;color:var(--text-muted);">${esc(inv.package_name || '-')}</div></td>
                    <td>${esc(inv.billing_period || inv.issue_date)}</td>
                    <td>${esc(inv.due_date)}</td>
                    <td><strong>${rp(inv.total_amount)}</strong><div style="font-size:11px;color:var(--text-muted);">incl. PPN ${inv.tax_rate || 11}%</div></td>
                    <td><div style="color:#15803d;font-weight:700;">${rp(inv.paid_amount)}</div><div style="font-size:11px;color:${rem > 0 ? '#b91c1c' : '#64748b'};">Sisa: ${rp(rem)}</div></td>
                    <td>
                      ${invoiceStatusBadge(inv.status)}
                      ${hasPending ? '<div style="margin-top:3px;"><span class="inv-status-badge pconf-status-pending">⏳ Menunggu Verifikasi</span></div>' : ''}
                    </td>
                    <td class="nowrap">
                      <div style="display:flex;gap:5px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-primary btn-xs" onclick="viewBillingInvoicePdf(${inv.id})">👁 PDF</button>
                        ${canConfirm ? `<button type="button" class="btn btn-success btn-xs" onclick="openPortalPayConfirmModal(${inv.id})">💳 Konfirmasi Bayar</button>` : ''}
                      </div>
                    </td>
                  </tr>
                `;
              }).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:18px;">Belum ada invoice penagihan yang diterbitkan untuk akun perusahaan Anda.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h4 style="margin:0;">Riwayat Konfirmasi Pembayaran Anda (${myConfirmations.length})</h4></div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>No. Konfirmasi</th><th>Invoice &amp; Tgl Transfer</th><th>Bank &amp; Ref</th><th>Nominal</th><th>Status &amp; Catatan Finance</th></tr></thead>
            <tbody>
              ${myConfirmations.length ? myConfirmations.map((pc) => `
                <tr>
                  <td><strong>${esc(pc.confirmation_no)}</strong></td>
                  <td><strong>${esc(pc.invoice_number)}</strong><div style="font-size:11px;color:var(--text-muted);">Tgl: ${esc(pc.transfer_date)}</div></td>
                  <td>${esc(pc.bank_from)}${pc.reference_no ? `<div style="font-size:11px;color:var(--text-muted);">Ref: ${esc(pc.reference_no)}</div>` : ''}</td>
                  <td><strong>${rp(pc.amount)}</strong></td>
                  <td>
                    ${portalConfirmStatusBadge(pc.status)}
                    ${pc.review_notes ? `<div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">${esc(pc.review_notes)}</div>` : ''}
                  </td>
                </tr>
              `).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:18px;">Belum ada pengajuan konfirmasi pembayaran mandiri.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } else if (tab === 'docs') {
    bodyHtml = `
      ${!isCancelled ? `
        <div class="card" style="margin-bottom:14px;border-left:4px solid var(--primary);">
          <div class="card-body">
            <h4 style="margin:0 0 6px;">Konfirmasi Persetujuan &amp; Nomor Purchase Order (PO)</h4>
            <p style="margin:0 0 10px;font-size:12.5px;color:var(--text-muted);">
              ${c.po_number ? `Nomor PO resmi tercatat saat ini: <strong><code>${esc(c.po_number)}</code></strong>. Anda dapat memperbaruinya apabila terdapat revisi PO.` : 'Sudah menyetujui penawaran harga kami? Masukkan Nomor PO / Surat Persetujuan perusahaan Anda agar jadwal instalasi & aktivasi segera diproses.'}
            </p>
            <form onsubmit="submitPortalPoForm(event)" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
              <input type="text" id="portal_po_no" class="form-control" style="max-width:260px;" required placeholder="Nomor PO Resmi (cth: PO/2026/001)" value="${esc(c.po_number || '')}">
              <input type="text" id="portal_po_note" class="form-control" style="flex:1;min-width:220px;" placeholder="Catatan jadwal instalasi / PIC gedung (opsional)">
              <button type="submit" class="btn btn-primary btn-sm">✓ Kirim / Konfirmasi PO</button>
            </form>
          </div>
        </div>
      ` : ''}

      <div class="card">
        <div class="card-header">
          <h4 style="margin:0;">Arsip Dokumen Resmi Perusahaan Anda (${myLetters.length})</h4>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Nomor Surat</th><th>Perihal</th><th>Tanggal</th><th>Status</th><th>Dokumen</th></tr></thead>
            <tbody>
              ${myLetters.length ? myLetters.map((l) => `
                <tr>
                  <td><strong>${esc(l.letter_number)}</strong></td>
                  <td>${esc(l.subject)}</td>
                  <td>${esc(l.letter_date)}</td>
                  <td><span class="badge stage-prospek">${esc(l.status)}</span></td>
                  <td class="nowrap">
                    <button type="button" class="btn btn-primary btn-sm" onclick="openArchivedLetter(${l.id})">👁 Lihat / Cetak PDF</button>
                  </td>
                </tr>
              `).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:20px;">Belum ada dokumen yang diterbitkan untuk akun Anda.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } else if (tab === 'tickets') {
    bodyHtml = `
      <div class="card">
        <div class="card-header" style="flex-wrap:wrap;gap:8px;">
          <div>
            <h4 style="margin:0;">Pusat Bantuan, Komplain NOC &amp; Permintaan Layanan (${myTickets.length})</h4>
            <div style="font-size:12px;color:var(--text-muted);">Tim NOC, Sales &amp; Finance kami akan menanggapi setiap tiket secara langsung.</div>
          </div>
          <button type="button" class="btn btn-primary btn-sm" onclick="openPortalTicketModal()">+ Buat Tiket Baru</button>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>No. Tiket &amp; Kategori</th><th>Subjek &amp; Deskripsi</th><th>Prioritas</th><th>Status</th><th>Tanggapan Resmi Tim</th></tr></thead>
            <tbody>
              ${myTickets.length ? myTickets.map((t) => `
                <tr>
                  <td class="nowrap">
                    <strong>${esc(t.ticket_number)}</strong>
                    <div style="font-size:11px;color:var(--text-muted);">${esc(t.category)} &bull; ${esc((t.created_at || '').slice(0, 10))}</div>
                  </td>
                  <td style="min-width:220px;">
                    <strong>${esc(t.subject)}</strong>
                    <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;">${esc(t.description)}</div>
                  </td>
                  <td><span class="badge ${t.priority === 'kritis' || t.priority === 'tinggi' ? 'prio-tinggi' : 'prio-sedang'}">${esc(t.priority)}</span></td>
                  <td>${portalTicketStatusBadge(t.status)}</td>
                  <td style="min-width:220px;">
                    ${t.staff_reply ? `<div style="font-size:12px;color:#0f172a;">${esc(t.staff_reply)}</div><small style="color:var(--text-muted);">Oleh ${esc(t.replied_by || t.assigned_team)}</small>` : '<span style="color:var(--text-muted);font-size:11.5px;">Menunggu respons tim ' + esc(t.assigned_team || 'NOC') + '...</span>'}
                  </td>
                </tr>
              `).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada tiket bantuan. Klik <strong>+ Buat Tiket Baru</strong> jika membutuhkan dukungan NOC, upgrade, atau billing.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    `;
  } else if (tab === 'security') {
    bodyHtml = `
      <div class="grid-2">
        <form class="card" onsubmit="submitChangeOwnPassword(event)">
          <div class="card-header"><h4 style="margin:0;">Ubah Kata Sandi Akun Portal</h4></div>
          <div class="card-body">
            <div class="form-group" style="margin-bottom:10px;">
              <label>Username Aktif</label>
              <input type="text" class="form-control" value="${esc(state.user?.username || '')}" disabled>
            </div>
            <div class="form-group" style="margin-bottom:10px;">
              <label>Password Lama *</label>
              <input type="password" id="cp_old_pw" class="form-control" required placeholder="Masukkan password Anda saat ini">
            </div>
            <div class="form-group" style="margin-bottom:10px;">
              <label>Password Baru (Min. 6 karakter) *</label>
              <input type="password" id="cp_new_pw" class="form-control" minlength="6" required placeholder="Kombinasi huruf & angka yang kuat">
            </div>
            <div class="form-group" style="margin-bottom:14px;">
              <label>Konfirmasi Password Baru *</label>
              <input type="password" id="cp_confirm_pw" class="form-control" minlength="6" required placeholder="Ketik ulang password baru">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Password Baru</button>
          </div>
        </form>

        <div class="card">
          <div class="card-header"><h4 style="margin:0;">Informasi Akun &amp; Keamanan Sesi</h4></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:9px;font-size:13px;">
            <div><strong>Perusahaan Terhubung:</strong> ${esc(c.company_name)}</div>
            <div><strong>Customer ID (CID):</strong> <code>${esc(c.customer_cid || 'Proses Aktivasi')}</code></div>
            <div><strong>Account Manager:</strong> ${esc(c.assigned_sales || '-')}</div>
            <div><strong>Kontak NOC / Helpdesk:</strong> ${esc(state.settings.whatsapp || state.settings.phone || '-')}</div>
            <div><strong>Email Resmi:</strong> ${esc(state.settings.email || '-')}</div>
            <div class="alert-box-soft" style="margin-top:6px;">
              Akun portal ini hanya dapat mengakses data layanan, dokumen resmi, dan tagihan milik <strong>${esc(c.company_name)}</strong>.
            </div>
          </div>
        </div>
      </div>
    `;
  } else {
    // Overview Tab
    const recentActs = (state.activities || []).slice(0, 8);
    bodyHtml = `
      ${isCancelled ? `
        <div class="card" style="margin-bottom:14px;border-left:4px solid #dc2626;background:#fef2f2;">
          <div class="card-body" style="padding:12px 16px;color:#991b1b;font-size:13px;">
            <strong>Status Layanan: Dibatalkan / Nonaktif.</strong> Silakan hubungi Account Manager kami jika ingin mengaktifkan kembali permohonan layanan.
          </div>
        </div>
      ` : `
        <div class="ws-stepper-card">
          <div class="ws-stepper-head">
            <div>
              <strong style="font-size:13.5px;color:#0f172a;">Progres Pemasangan &amp; Aktivasi Layanan</strong>
              <div style="font-size:12px;color:var(--text-muted);">Tahapan layanan Anda bersama ${esc(state.settings.legal_name || 'PT VIRUZS GLOBAL CONNECTION')}.</div>
            </div>
          </div>
          <div class="ws-stepper">
            ${STAGES.map((st, idx) => {
              const isDone = curIdx !== -1 && idx < curIdx;
              const isCurrent = idx === curIdx;
              const cls = isDone ? 'done' : (isCurrent ? 'current' : '');
              const cleanTitle = st.label.replace(/^\d+\.\s*/, '');
              return `
                <div class="ws-step ${cls}" style="cursor:default;">
                  <span class="ws-step-num">${isDone ? '✓' : (idx + 1)}</span>
                  <div>
                    <div class="ws-step-title">${esc(cleanTitle)}</div>
                    <div class="ws-step-sub">${esc(st.desc)}</div>
                  </div>
                </div>
              `;
            }).join('')}
          </div>
        </div>
      `}

      <div class="grid-2" style="margin-bottom:16px;">
        <div class="card">
          <div class="card-body">
            <h4 style="margin-top:0;">Informasi Layanan &amp; Penanggung Jawab</h4>
            <div style="font-size:13px;display:flex;flex-direction:column;gap:7px;">
              <div><strong>Perusahaan / Instansi:</strong> ${esc(c.company_name)}</div>
              <div><strong>PIC Lokasi:</strong> ${esc(c.pic_name)} (${esc(c.pic_title || '-')})</div>
              <div><strong>Alamat Instalasi:</strong> ${esc(c.address)}, ${esc(c.city)}</div>
              <div><strong>Account Manager:</strong> ${esc(c.assigned_sales || '-')}</div>
              <div><strong>Nomor PO / Referensi:</strong> <code>${esc(c.po_number || 'Belum diinput')}</code></div>
              <div><strong>Paket &amp; Bandwidth:</strong> ${esc(c.package_name || 'Custom')} (${c.bandwidth_need_mbps} Mbps)</div>
              <div><strong>Biaya Bulanan (+ PPN 11%):</strong> <strong style="color:var(--primary);">${rp(mrcWithPpn)} / bulan</strong></div>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-body">
            <h4 style="margin-top:0;">Status Survei, Teknis &amp; Aksi Cepat</h4>
            <div style="font-size:13px;display:flex;flex-direction:column;gap:7px;">
              <div><strong>Status Survei:</strong> ${esc(c.survey_status || 'Belum')} ${c.survey_date ? `(${esc(c.survey_date)})` : ''}</div>
              <div><strong>Customer ID (CID):</strong> <code>${esc(c.customer_cid || 'Menunggu Aktivasi')}</code></div>
              <div><strong>Alokasi IP / VLAN:</strong> <code>${esc(c.ip_address || '-')}</code> / <code>${esc(c.vlan_id || '-')}</code></div>
              <div><strong>Hasil Speedtest (Down/Up):</strong> ${c.speedtest_down_mbps > 0 ? `<strong>${c.speedtest_down_mbps} / ${c.speedtest_up_mbps} Mbps</strong> (Latency ${c.latency_ms} ms)` : 'Menunggu Aktivasi'}</div>
              <div><strong>Tanggal Aktif (RFS):</strong> ${esc(c.activation_date || '-')}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
              <button type="button" class="btn btn-primary btn-sm" onclick="selectPortalTab('billing')">🧾 Lihat &amp; Konfirmasi Tagihan</button>
              <button type="button" class="btn btn-outline btn-sm" onclick="openPortalTicketModal()">🛠️ Hubungi NOC / Buat Tiket</button>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h4 style="margin:0;">Linimasa Progres Layanan (${recentActs.length})</h4></div>
        <div class="card-body" style="padding:12px 16px;">
          ${recentActs.length ? recentActs.map((a) => `
            <div style="padding:8px 0;border-bottom:1px dashed var(--border);font-size:12.5px;">
              <strong>[${esc(a.activity_type)}] ${esc(a.title)}</strong>
              <div style="color:var(--text-muted);">${esc(a.description)} <small>&bull; ${esc((a.created_at || '').slice(0, 16))}</small></div>
            </div>
          `).join('') : '<small style="color:var(--text-muted);">Belum ada riwayat aktivitas layanan.</small>'}
        </div>
      </div>
    `;
  }

  root.innerHTML = heroHtml + bodyHtml;
}

function openPortalPayConfirmModal(invId) {
  const inv = (state.billingInvoices || []).find((x) => Number(x.id) === Number(invId));
  if (!inv) return;
  const rem = Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0));
  document.getElementById('pconf_invoice_id').value = inv.id;
  document.getElementById('pconf_proof_data').value = '';
  document.getElementById('pconf_file').value = '';
  document.getElementById('pconf_file_info').textContent = '';
  document.getElementById('pconf_subtitle').textContent = `Konfirmasi untuk ${inv.invoice_number} (Jatuh tempo: ${inv.due_date})`;
  document.getElementById('pconf_info_box').innerHTML = `
    <div><strong>No. Invoice:</strong> ${esc(inv.invoice_number)} &bull; <strong>Periode:</strong> ${esc(inv.billing_period || '-')}</div>
    <div><strong>Sisa Tagihan (+PPN):</strong> <strong style="color:#b91c1c;">${rp(rem)}</strong></div>
    <div style="font-size:11.5px;color:#475569;margin-top:3px;">Rekening Tujuan: <strong>${esc(state.settings.bank_name || '')} ${esc(state.settings.bank_account_no || '')}</strong> a.n <strong>${esc(state.settings.bank_account_name || '')}</strong></div>
  `;
  document.getElementById('pconf_date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('pconf_amount').value = Math.round(rem);
  document.getElementById('pconf_bank_from').value = '';
  document.getElementById('pconf_method').value = 'Transfer Bank';
  document.getElementById('pconf_ref').value = '';
  document.getElementById('pconf_notes').value = '';
  openModal('portalPayConfirmModal');
}
window.openPortalPayConfirmModal = openPortalPayConfirmModal;

function onPortalProofFileChange(input) {
  const file = input?.files?.[0];
  const info = document.getElementById('pconf_file_info');
  if (!file) {
    document.getElementById('pconf_proof_data').value = '';
    if (info) info.textContent = '';
    return;
  }
  if (file.size > 1500000) {
    toast('Ukuran file bukti transfer maksimal 1.5 MB.', 'error');
    input.value = '';
    return;
  }
  const reader = new FileReader();
  reader.onload = () => {
    document.getElementById('pconf_proof_data').value = String(reader.result || '');
    if (info) info.textContent = `Terlampir: ${file.name} (${Math.round(file.size / 1024)} KB)`;
  };
  reader.readAsDataURL(file);
}
window.onPortalProofFileChange = onPortalProofFileChange;

async function submitPortalPaymentConfirmation(e) {
  e.preventDefault();
  try {
    const res = await api('portal_submit_payment_confirmation', {
      invoice_id: Number(document.getElementById('pconf_invoice_id').value),
      transfer_date: document.getElementById('pconf_date').value,
      amount: parseFloat(document.getElementById('pconf_amount').value || '0') || 0,
      bank_from: document.getElementById('pconf_bank_from').value.trim(),
      method: document.getElementById('pconf_method').value,
      reference_no: document.getElementById('pconf_ref').value.trim(),
      proof_data: document.getElementById('pconf_proof_data').value,
      notes: document.getElementById('pconf_notes').value.trim(),
    });
    closeModal('portalPayConfirmModal');
    toast(`Konfirmasi ${res.confirmation_no} terkirim! Menunggu verifikasi Finance.`, 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitPortalPaymentConfirmation = submitPortalPaymentConfirmation;

function openPortalTicketModal() {
  document.getElementById('portalTicketForm')?.reset();
  openModal('portalTicketModal');
}
window.openPortalTicketModal = openPortalTicketModal;

function openPortalTicketWithPreset(category, subject) {
  document.getElementById('portalTicketForm')?.reset();
  document.getElementById('ptkt_category').value = category;
  document.getElementById('ptkt_subject').value = subject;
  openModal('portalTicketModal');
}
window.openPortalTicketWithPreset = openPortalTicketWithPreset;

async function submitPortalTicketForm(e) {
  e.preventDefault();
  try {
    const res = await api('portal_create_ticket', {
      category: document.getElementById('ptkt_category').value,
      priority: document.getElementById('ptkt_priority').value,
      subject: document.getElementById('ptkt_subject').value.trim(),
      description: document.getElementById('ptkt_desc').value.trim(),
    });
    closeModal('portalTicketModal');
    toast(`Tiket ${res.ticket_number} berhasil dikirim ke tim kami!`, 'success');
    state.portal.tab = 'tickets';
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitPortalTicketForm = submitPortalTicketForm;

async function submitPortalPoForm(e) {
  e.preventDefault();
  try {
    const res = await api('portal_submit_po', {
      po_number: document.getElementById('portal_po_no').value.trim(),
      notes: document.getElementById('portal_po_note').value.trim(),
    });
    toast(`PO ${res.po_number} berhasil dikonfirmasi!`, 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitPortalPoForm = submitPortalPoForm;

async function submitChangeOwnPassword(e) {
  e.preventDefault();
  const oldPw = document.getElementById('cp_old_pw').value;
  const newPw = document.getElementById('cp_new_pw').value;
  const confPw = document.getElementById('cp_confirm_pw').value;
  if (newPw !== confPw) {
    toast('Konfirmasi password baru tidak cocok.', 'error');
    return;
  }
  try {
    const res = await api('change_own_password', { old_password: oldPw, new_password: newPw });
    e.target.reset();
    toast(res.message || 'Password berhasil diubah!', 'success');
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitChangeOwnPassword = submitChangeOwnPassword;

function renderTicketsView(root) {
  const all = state.customerTickets || [];
  const fSt = state.ticketsFilter?.status || 'all';
  const q = (state.ticketsFilter?.search || '').trim().toLowerCase();
  const list = all.filter((t) => {
    if (fSt !== 'all' && t.status !== fSt) return false;
    if (q) {
      const hay = `${t.ticket_number} ${t.company_name} ${t.subject} ${t.category} ${t.customer_cid || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
  const openCnt = all.filter((t) => t.status === 'open').length;
  const progCnt = all.filter((t) => t.status === 'in_progress').length;
  const resCnt = all.filter((t) => ['resolved', 'closed'].includes(t.status)).length;

  root.innerHTML = `
    <div class="finder-hero" style="margin-bottom:14px;">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">Tiket Bantuan, Komplain NOC &amp; Permintaan Pelanggan</h2>
          <p class="finder-hero-sub">Kelola seluruh laporan gangguan, permintaan upgrade bandwidth, serta pertanyaan penagihan yang dikirim langsung oleh pelanggan melalui Portal.</p>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>🔴 Open</span><strong>${openCnt}</strong></div>
          <div class="finder-stat-chip"><span>🟡 Diproses</span><strong>${progCnt}</strong></div>
          <div class="finder-stat-chip"><span>✅ Selesai</span><strong>${resCnt}</strong></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header" style="gap:10px;flex-wrap:wrap;">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <input type="text" class="form-control" style="width:240px;" placeholder="Cari no. tiket, pelanggan, subjek..." value="${esc(state.ticketsFilter?.search || '')}" oninput="state.ticketsFilter.search=this.value;renderView();">
          <select class="form-control" style="width:auto;" onchange="state.ticketsFilter.status=this.value;renderView();">
            <option value="all" ${fSt === 'all' ? 'selected' : ''}>Semua Status</option>
            <option value="open" ${fSt === 'open' ? 'selected' : ''}>Open</option>
            <option value="in_progress" ${fSt === 'in_progress' ? 'selected' : ''}>Diproses Tim</option>
            <option value="resolved" ${fSt === 'resolved' ? 'selected' : ''}>Selesai</option>
            <option value="closed" ${fSt === 'closed' ? 'selected' : ''}>Ditutup</option>
          </select>
        </div>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>No. Tiket &amp; Tanggal</th><th>Pelanggan</th><th>Kategori &amp; Subjek</th><th>Prioritas</th><th>Status</th><th>Tanggapan Terakhir</th><th>Aksi</th></tr></thead>
          <tbody>
            ${list.length ? list.map((t) => `
              <tr>
                <td class="nowrap"><strong>${esc(t.ticket_number)}</strong><div style="font-size:11px;color:var(--text-muted);">${esc((t.created_at || '').slice(0, 16))}</div></td>
                <td><strong>${esc(t.company_name)}</strong> ${segmentBadge(t.segment)}<div style="font-size:11px;color:var(--text-muted);">${esc(t.pic_name || '-')} ${t.customer_cid ? `&bull; ${esc(t.customer_cid)}` : ''}</div></td>
                <td><small style="color:var(--primary);font-weight:700;">${esc(t.category)}</small><div><strong>${esc(t.subject)}</strong></div><div style="font-size:11.5px;color:var(--text-muted);">${esc(t.description)}</div></td>
                <td><span class="badge ${t.priority === 'kritis' || t.priority === 'tinggi' ? 'prio-tinggi' : 'prio-sedang'}">${esc(t.priority)}</span></td>
                <td>${portalTicketStatusBadge(t.status)}</td>
                <td>${t.staff_reply ? `<div style="font-size:12px;">${esc(t.staff_reply)}</div><small style="color:var(--text-muted);">${esc(t.replied_by || '-')}</small>` : '<small style="color:var(--text-muted);">Belum dibalas</small>'}</td>
                <td class="nowrap"><button type="button" class="btn btn-primary btn-xs" onclick="openStaffTicketReplyModal(${t.id})">💬 Tanggapi</button></td>
              </tr>
            `).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada tiket pelanggan pada filter ini.</td></tr>'}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

function openStaffTicketReplyModal(id) {
  const t = (state.customerTickets || []).find((x) => Number(x.id) === Number(id));
  if (!t) return;
  document.getElementById('stkt_id').value = t.id;
  document.getElementById('stkt_title').textContent = `Tiket ${t.ticket_number} — ${t.company_name}`;
  document.getElementById('stkt_sub').textContent = `${t.category} • Prioritas: ${t.priority}`;
  document.getElementById('stkt_detail_box').innerHTML = `
    <strong>${esc(t.subject)}</strong>
    <div style="margin-top:4px;">${esc(t.description)}</div>
    ${canIssueTypeClient('service_change') ? `
      <div style="margin-top:8px;padding-top:8px;border-top:1px dashed #cbd5e1;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
        <button type="button" class="btn btn-outline btn-xs" onclick="closeModal('staffTicketReplyModal'); openServiceChangeModal(${Number(t.customer_id)}, '${String(t.subject || '').toLowerCase().includes('downgrade') ? 'downgrade' : (String(t.category || '').toLowerCase().includes('upgrade') || String(t.subject || '').toLowerCase().includes('upgrade') ? 'upgrade' : 'auto')}', ${JSON.stringify('Menindaklanjuti tiket ' + t.ticket_number + ': ' + t.subject)})">🔄 Buat Surat Upgrade / Downgrade</button>
      </div>
    ` : ''}
  `;
  document.getElementById('stkt_status').value = t.status === 'open' ? 'in_progress' : t.status;
  document.getElementById('stkt_reply').value = t.staff_reply || '';
  openModal('staffTicketReplyModal');
}
window.openStaffTicketReplyModal = openStaffTicketReplyModal;

async function submitStaffTicketReply(e) {
  e.preventDefault();
  try {
    await api('reply_customer_ticket', {
      id: Number(document.getElementById('stkt_id').value),
      status: document.getElementById('stkt_status').value,
      staff_reply: document.getElementById('stkt_reply').value.trim(),
    });
    closeModal('staffTicketReplyModal');
    toast('Balasan tiket berhasil dikirim ke Portal Pelanggan!', 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitStaffTicketReply = submitStaffTicketReply;

function viewPortalProofModal(confId) {
  const pc = (state.paymentConfirmations || []).find((x) => Number(x.id) === Number(confId));
  if (!pc || !pc.proof_data) {
    toast('Tidak ada lampiran bukti pada konfirmasi ini.', 'info');
    return;
  }
  document.getElementById('proofModalTitle').textContent = `Bukti Transfer: ${pc.confirmation_no} (${pc.company_name})`;
  const body = document.getElementById('proofModalBody');
  if (pc.proof_data.startsWith('data:application/pdf')) {
    body.innerHTML = `<iframe src="${pc.proof_data}" style="width:100%;height:480px;border:none;border-radius:8px;"></iframe>`;
  } else {
    body.innerHTML = `<img src="${pc.proof_data}" alt="Bukti Transfer" style="max-width:100%;max-height:520px;border-radius:8px;box-shadow:var(--shadow);">`;
  }
  openModal('proofPreviewModal');
}
window.viewPortalProofModal = viewPortalProofModal;

async function reviewPortalConfirmation(confId, decision) {
  let reviewNotes = '';
  if (decision === 'reject') {
    reviewNotes = prompt('Masukkan alasan penolakan konfirmasi transfer ini (akan dibaca pelanggan):') || '';
    if (!reviewNotes.trim()) return;
  } else {
    if (!confirm('Setujui konfirmasi transfer ini dan catat otomatis sebagai pembayaran resmi?')) return;
  }
  try {
    const res = await api('review_payment_confirmation', { id: confId, decision, review_notes: reviewNotes.trim() });
    toast(decision === 'approve' ? `Pembayaran disetujui (${res.payment_number})!` : 'Konfirmasi pembayaran ditolak.', 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.reviewPortalConfirmation = reviewPortalConfirmation;

/* ============================================================================
 * INVOICE PENAGIHAN & LAPORAN KEUANGAN (ADMIN & FINANCE)
 * ==========================================================================*/
function invoiceStatusBadge(status) {
  const map = {
    paid: ['inv-st-paid', '✓ Lunas'],
    unpaid: ['inv-st-unpaid', '⏳ Belum Lunas'],
    partial: ['inv-st-partial', '◐ Dibayar Sebagian'],
    overdue: ['inv-st-overdue', '⚠ Jatuh Tempo'],
    void: ['inv-st-void', 'Dibatalkan'],
  };
  const [cls, label] = map[status] || map.unpaid;
  return `<span class="inv-status-badge ${cls}">${label}</span>`;
}

function computeBillingMetrics(invList) {
  const active = invList.filter((i) => i.status !== 'void');
  let totalBilled = 0;
  let totalDpp = 0;
  let totalTax = 0;
  let totalCost = 0;
  let totalPaid = 0;
  let totalReceivable = 0;
  let totalOverdue = 0;
  const monthlyMap = {};
  const segMap = {};

  active.forEach((inv) => {
    const sub = Number(inv.subtotal || 0);
    const disc = Number(inv.discount_amount || 0);
    const dpp = Math.max(0, sub - disc);
    const tax = Number(inv.tax_amount || 0);
    const total = Number(inv.total_amount || 0);
    const cost = Number(inv.cost_amount || 0);
    const paid = Number(inv.paid_amount || 0);
    const rem = Math.max(0, total - paid);

    totalBilled += total;
    totalDpp += dpp;
    totalTax += tax;
    totalCost += cost;
    totalPaid += paid;
    totalReceivable += rem;
    if (inv.status === 'overdue') totalOverdue += rem;

    const pKey = inv.billing_period || String(inv.issue_date || '').slice(0, 7) || 'Lainnya';
    if (!monthlyMap[pKey]) {
      monthlyMap[pKey] = { period: pKey, count: 0, billed: 0, dpp: 0, ppn: 0, cost: 0, profit: 0, cashIn: 0, receivable: 0 };
    }
    monthlyMap[pKey].count += 1;
    monthlyMap[pKey].billed += total;
    monthlyMap[pKey].dpp += dpp;
    monthlyMap[pKey].ppn += tax;
    monthlyMap[pKey].cost += cost;
    monthlyMap[pKey].profit += (dpp - cost);
    monthlyMap[pKey].cashIn += paid;
    monthlyMap[pKey].receivable += rem;

    const seg = inv.segment || 'Lainnya';
    if (!segMap[seg]) {
      segMap[seg] = { segment: seg, count: 0, billed: 0, cashIn: 0, receivable: 0, profit: 0 };
    }
    segMap[seg].count += 1;
    segMap[seg].billed += total;
    segMap[seg].cashIn += paid;
    segMap[seg].receivable += rem;
    segMap[seg].profit += (dpp - cost);
  });

  const grossProfit = totalDpp - totalCost;
  const marginPct = totalDpp > 0 ? (grossProfit / totalDpp) * 100 : 0;
  const collectionPct = totalBilled > 0 ? (totalPaid / totalBilled) * 100 : 0;

  const monthlyRows = Object.values(monthlyMap).sort((a, b) => b.period.localeCompare(a.period));
  const segmentRows = Object.values(segMap).sort((a, b) => b.billed - a.billed);

  return {
    count: active.length,
    unpaidCount: active.filter((i) => ['unpaid', 'partial', 'overdue'].includes(i.status)).length,
    overdueCount: active.filter((i) => i.status === 'overdue').length,
    totalBilled,
    totalDpp,
    totalTax,
    totalCost,
    grossProfit,
    marginPct,
    totalPaid,
    totalReceivable,
    totalOverdue,
    collectionPct,
    monthlyRows,
    segmentRows,
  };
}

function setBillingTab(tab) {
  state.billing.tab = tab;
  renderView();
}
window.setBillingTab = setBillingTab;

function setBillingFilter(key, value) {
  state.billing[key] = value;
  renderView();
}
window.setBillingFilter = setBillingFilter;

function renderBillingView(root) {
  const allInv = state.billingInvoices || [];
  const periods = [...new Set(allInv.map((i) => i.billing_period || String(i.issue_date || '').slice(0, 7)).filter(Boolean))].sort().reverse();
  const years = [...new Set(periods.map((p) => p.slice(0, 4)).filter(Boolean))].sort().reverse();
  const overallMetrics = computeBillingMetrics(allInv);

  const tab = state.billing.tab || 'invoices';

  const heroHtml = `
    <div class="finder-hero" style="margin-bottom:14px;">
      <div class="finder-hero-left">
        <div>
          <h2 class="finder-hero-title">Invoice Penagihan &amp; Laporan Keuangan</h2>
          <p class="finder-hero-sub">Terbitkan tagihan aktivasi/bulanan otomatis dengan PPN 11%, catat pelunasan kas masuk, dan pantau laba kotor serta piutang perusahaan.</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
            <button type="button" class="btn btn-primary btn-sm" onclick="openInvoiceModal()">+ Terbitkan Invoice Baru</button>
            <button type="button" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.3);" onclick="openBatchInvoiceModal()">⚡ Generate Tagihan Bulanan</button>
            <button type="button" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.3);" onclick="printFinancialReportPdf()">🖨 Cetak Laporan Keuangan PDF</button>
            <button type="button" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.3);" onclick="exportFinancialCsv()">⬇ Export CSV</button>
          </div>
        </div>
        <div class="finder-hero-stats">
          <div class="finder-stat-chip"><span>🧾 Invoice Aktif</span><strong>${overallMetrics.count}</strong></div>
          <div class="finder-stat-chip"><span>⏳ Belum Lunas</span><strong>${overallMetrics.unpaidCount} (${overallMetrics.overdueCount} Overdue)</strong></div>
          <div class="finder-stat-chip"><span>💵 Kas Masuk</span><strong>${rp(overallMetrics.totalPaid)}</strong></div>
          <div class="finder-stat-chip"><span>📈 Laba Kotor</span><strong>${rp(overallMetrics.grossProfit)}</strong></div>
        </div>
      </div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
      <div class="billing-tabs">
        <button type="button" class="billing-tab-btn ${tab === 'invoices' ? 'active' : ''}" onclick="setBillingTab('invoices')">🧾 Invoice Penagihan (${allInv.length})</button>
        <button type="button" class="billing-tab-btn ${tab === 'confirmations' ? 'active' : ''}" onclick="setBillingTab('confirmations')">💳 Verifikasi Bayar Klien (${(state.paymentConfirmations || []).filter((p) => p.status === 'pending').length})</button>
        <button type="button" class="billing-tab-btn ${tab === 'reports' ? 'active' : ''}" onclick="setBillingTab('reports')">📊 Laporan Keuangan &amp; Laba/Rugi</button>
      </div>
    </div>
  `;

  if (tab === 'confirmations') {
    const confs = state.paymentConfirmations || [];
    root.innerHTML = heroHtml + `
      <div class="card">
        <div class="card-header">
          <h4 style="margin:0;">Daftar Konfirmasi Transfer dari Portal Pelanggan (${confs.length})</h4>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>No. Konfirmasi &amp; Tgl</th><th>Pelanggan &amp; Invoice</th><th>Bank &amp; Referensi</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              ${confs.length ? confs.map((pc) => `
                <tr>
                  <td><strong>${esc(pc.confirmation_no)}</strong><div style="font-size:11px;color:var(--text-muted);">Tgl Transfer: ${esc(pc.transfer_date)}</div></td>
                  <td><strong>${esc(pc.company_name)}</strong> ${segmentBadge(pc.segment)}<div style="font-size:11px;color:var(--text-muted);">${esc(pc.invoice_number)} (Tagihan: ${rp(pc.total_amount)})</div></td>
                  <td>${esc(pc.bank_from)} (${esc(pc.method)})${pc.reference_no ? `<div style="font-size:11px;color:var(--text-muted);">Ref: ${esc(pc.reference_no)}</div>` : ''}${pc.notes ? `<div style="font-size:11px;color:var(--text-muted);">${esc(pc.notes)}</div>` : ''}</td>
                  <td><strong style="color:#15803d;">${rp(pc.amount)}</strong></td>
                  <td>${portalConfirmStatusBadge(pc.status)}${pc.review_notes ? `<div style="font-size:11px;color:var(--text-muted);margin-top:2px;">${esc(pc.review_notes)}</div>` : ''}</td>
                  <td class="nowrap">
                    <div style="display:flex;gap:4px;flex-wrap:wrap;">
                      ${pc.proof_data ? `<button type="button" class="btn btn-outline btn-xs" onclick="viewPortalProofModal(${pc.id})">👁 Bukti</button>` : ''}
                      ${pc.status === 'pending' ? `<button type="button" class="btn btn-success btn-xs" onclick="reviewPortalConfirmation(${pc.id}, 'approve')">✓ Setujui &amp; Lunas</button><button type="button" class="btn btn-danger btn-xs" onclick="reviewPortalConfirmation(${pc.id}, 'reject')">✕ Tolak</button>` : ''}
                    </div>
                  </td>
                </tr>
              `).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada konfirmasi pembayaran yang dikirim pelanggan melalui Portal.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    `;
    return;
  }

  if (tab === 'reports') {
    const repPeriod = state.billing.reportPeriod || 'all';
    const repFiltered = allInv.filter((inv) => {
      if (inv.status === 'void') return false;
      const p = inv.billing_period || String(inv.issue_date || '').slice(0, 7);
      if (repPeriod === 'all') return true;
      if (repPeriod.length === 4) return p.startsWith(repPeriod);
      return p === repPeriod;
    });
    const m = computeBillingMetrics(repFiltered);
    const unpaidRows = repFiltered
      .filter((i) => ['unpaid', 'partial', 'overdue'].includes(i.status))
      .sort((a, b) => String(a.due_date || '').localeCompare(String(b.due_date || '')));
    const payFiltered = (state.billingPayments || []).filter((pay) => {
      if (repPeriod === 'all') return true;
      const p = pay.billing_period || String(pay.payment_date || '').slice(0, 7);
      if (repPeriod.length === 4) return p.startsWith(repPeriod);
      return p === repPeriod;
    });

    root.innerHTML = heroHtml + `
      <div class="card" style="margin-bottom:14px;">
        <div class="card-body" style="padding:12px 15px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <strong style="font-size:13px;">Filter Periode Laporan Keuangan:</strong>
            <select class="form-control" style="width:auto;min-width:210px;" onchange="setBillingFilter('reportPeriod', this.value)">
              <option value="all" ${repPeriod === 'all' ? 'selected' : ''}>Semua Periode (Keseluruhan)</option>
              ${years.map((y) => `<option value="${esc(y)}" ${repPeriod === y ? 'selected' : ''}>Tahun ${esc(y)}</option>`).join('')}
              ${periods.map((p) => `<option value="${esc(p)}" ${repPeriod === p ? 'selected' : ''}>Bulan ${esc(p)}</option>`).join('')}
            </select>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" onclick="printFinancialReportPdf()">🖨 Cetak Laporan Resmi A4 (PDF)</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="exportFinancialCsv()">⬇ Unduh CSV Rekap</button>
          </div>
        </div>
      </div>

      <div class="billing-kpi-grid">
        <div class="billing-kpi-card">
          <div class="billing-kpi-label">Kas Masuk Realisasi (Cash-In)</div>
          <div class="billing-kpi-value" style="color:#15803d;">${rp(m.totalPaid)}</div>
          <div class="billing-kpi-sub">Collection Rate: <strong>${m.collectionPct.toFixed(1)}%</strong> dari ${rp(m.totalBilled)}</div>
        </div>
        <div class="billing-kpi-card">
          <div class="billing-kpi-label">Omzet Bersih (DPP) &amp; PPN 11%</div>
          <div class="billing-kpi-value" style="color:#1d4ed8;">${rp(m.totalDpp)}</div>
          <div class="billing-kpi-sub">Kewajiban PPN 11%: <strong>${rp(m.totalTax)}</strong></div>
        </div>
        <div class="billing-kpi-card">
          <div class="billing-kpi-label">Laba Kotor (DPP − HPP Modal)</div>
          <div class="billing-kpi-value" style="color:#0f766e;">${rp(m.grossProfit)}</div>
          <div class="billing-kpi-sub">HPP Modal: ${rp(m.totalCost)} &bull; Margin <strong>${m.marginPct.toFixed(1)}%</strong></div>
        </div>
        <div class="billing-kpi-card">
          <div class="billing-kpi-label">Piutang Usaha (AR Belum Lunas)</div>
          <div class="billing-kpi-value" style="color:#b91c1c;">${rp(m.totalReceivable)}</div>
          <div class="billing-kpi-sub">Termasuk Jatuh Tempo: <strong>${rp(m.totalOverdue)}</strong></div>
        </div>
      </div>

      <div class="card" style="margin-bottom:14px;">
        <div class="card-header">
          <h4 style="margin:0;">Rekap Arus Kas, PPN, HPP &amp; Laba Kotor Per Periode</h4>
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Periode</th>
                <th>Inv</th>
                <th>Omzet DPP</th>
                <th>PPN 11%</th>
                <th>HPP Modal</th>
                <th>Laba Kotor</th>
                <th>Kas Masuk</th>
                <th>Piutang</th>
                <th style="min-width:130px;">Rasio Koleksi</th>
              </tr>
            </thead>
            <tbody>
              ${m.monthlyRows.length ? m.monthlyRows.map((r) => {
                const cashPct = r.billed > 0 ? Math.min(100, Math.round((r.cashIn / r.billed) * 100)) : 0;
                const arPct = Math.max(0, 100 - cashPct);
                return `
                  <tr>
                    <td><strong>${esc(r.period)}</strong></td>
                    <td>${r.count}</td>
                    <td>${rp(r.dpp)}</td>
                    <td>${rp(r.ppn)}</td>
                    <td>${rp(r.cost)}</td>
                    <td style="color:#15803d;font-weight:700;">${rp(r.profit)}</td>
                    <td style="color:#1d4ed8;font-weight:700;">${rp(r.cashIn)}</td>
                    <td style="color:${r.receivable > 0 ? '#b91c1c' : '#64748b'};font-weight:700;">${rp(r.receivable)}</td>
                    <td>
                      <div style="font-size:11px;font-weight:700;margin-bottom:3px;">${cashPct}% Lunas</div>
                      <div class="fin-bar-track"><div class="fin-bar-cash" style="width:${cashPct}%"></div><div class="fin-bar-ar" style="width:${arPct}%"></div></div>
                    </td>
                  </tr>
                `;
              }).join('') : '<tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:20px;">Belum ada data invoice pada periode laporan ini.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>

      <div class="grid-2" style="margin-bottom:14px;">
        <div class="card">
          <div class="card-header"><h4 style="margin:0;">Pendapatan &amp; Profit Per Segmen Pelanggan</h4></div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Segmen</th><th>Inv</th><th>Total Tagihan</th><th>Kas Masuk</th><th>Laba Kotor</th></tr></thead>
              <tbody>
                ${m.segmentRows.length ? m.segmentRows.map((s) => `
                  <tr>
                    <td>${segmentBadge(s.segment)}</td>
                    <td>${s.count}</td>
                    <td><strong>${rp(s.billed)}</strong></td>
                    <td style="color:#15803d;font-weight:700;">${rp(s.cashIn)}</td>
                    <td style="color:#0f766e;font-weight:700;">${rp(s.profit)}</td>
                  </tr>
                `).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:18px;">Belum ada data segmen.</td></tr>'}
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h4 style="margin:0;">Piutang Usaha &amp; Pengingat Jatuh Tempo (${unpaidRows.length})</h4></div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Pelanggan / Invoice</th><th>Jatuh Tempo</th><th>Sisa Tagihan</th><th>Aksi Cepat</th></tr></thead>
              <tbody>
                ${unpaidRows.length ? unpaidRows.map((inv) => {
                  const rem = Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0));
                  return `
                    <tr>
                      <td><strong>${esc(inv.company_name)}</strong><div style="font-size:11px;color:var(--text-muted);">${esc(inv.invoice_number)}</div></td>
                      <td>${esc(inv.due_date)}<div>${invoiceStatusBadge(inv.status)}</div></td>
                      <td style="color:#b91c1c;font-weight:700;">${rp(rem)}</td>
                      <td class="nowrap">
                        <button type="button" class="btn btn-success btn-xs" onclick="openPaymentModal(${inv.id})">💰 Bayar</button>
                        <button type="button" class="btn btn-outline btn-xs" onclick="sendBillingWaReminder(${inv.id})">💬 WA</button>
                      </td>
                    </tr>
                  `;
                }).join('') : '<tr><td colspan="4" style="text-align:center;color:#15803d;padding:18px;">🎉 Seluruh invoice pada periode ini sudah lunas!</td></tr>'}
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h4 style="margin:0;">Riwayat Kas Masuk / Mutasi Pembayaran Diterima (${payFiltered.length})</h4></div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>No. Kwitansi</th><th>Tanggal</th><th>Pelanggan &amp; No. Invoice</th><th>Metode &amp; Ref</th><th>Nominal Masuk</th><th>Dicatat Oleh</th><th>Aksi</th></tr></thead>
            <tbody>
              ${payFiltered.length ? payFiltered.map((p) => `
                <tr>
                  <td><strong>${esc(p.payment_number)}</strong></td>
                  <td>${esc(p.payment_date)}</td>
                  <td><strong>${esc(p.company_name)}</strong><div style="font-size:11px;color:var(--text-muted);">${esc(p.invoice_number)}</div></td>
                  <td>${esc(p.method)}${p.reference_no ? `<div style="font-size:11px;color:var(--text-muted);">Ref: ${esc(p.reference_no)}</div>` : ''}</td>
                  <td style="color:#15803d;font-weight:700;">${rp(p.amount)}</td>
                  <td>${esc(p.recorded_by || '-')}</td>
                  <td><button type="button" class="btn btn-ghost btn-xs" style="color:#b91c1c;" onclick="deleteBillingPayment(${p.id})" title="Batalkan/hapus catatan pembayaran">🗑</button></td>
                </tr>
              `).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:18px;">Belum ada catatan pembayaran kas masuk.</td></tr>'}
            </tbody>
          </table>
        </div>
      </div>
    `;
    return;
  }

  // Sub-tab: Invoice Penagihan
  const q = (state.billing.search || '').trim().toLowerCase();
  const stFilter = state.billing.statusFilter || 'all';
  const perFilter = state.billing.periodFilter || 'all';

  const filteredInv = allInv.filter((inv) => {
    const p = inv.billing_period || String(inv.issue_date || '').slice(0, 7);
    if (perFilter !== 'all' && p !== perFilter) return false;
    if (stFilter !== 'all' && inv.status !== stFilter) return false;
    if (q) {
      const hay = `${inv.invoice_number} ${inv.company_name} ${inv.customer_cid || ''} ${inv.package_name || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
  const m = computeBillingMetrics(filteredInv);

  root.innerHTML = heroHtml + `
    <div class="billing-kpi-grid">
      <div class="billing-kpi-card">
        <div class="billing-kpi-label">Total Tagihan (Filter Ini)</div>
        <div class="billing-kpi-value" style="color:#1e3a8a;">${rp(m.totalBilled)}</div>
        <div class="billing-kpi-sub">${m.count} invoice aktif (DPP: ${rp(m.totalDpp)})</div>
      </div>
      <div class="billing-kpi-card">
        <div class="billing-kpi-label">Sudah Dibayar (Cash-In)</div>
        <div class="billing-kpi-value" style="color:#15803d;">${rp(m.totalPaid)}</div>
        <div class="billing-kpi-sub">PPN 11%: ${rp(m.totalTax)}</div>
      </div>
      <div class="billing-kpi-card">
        <div class="billing-kpi-label">Sisa Piutang Usaha</div>
        <div class="billing-kpi-value" style="color:#b45309;">${rp(m.totalReceivable)}</div>
        <div class="billing-kpi-sub">${m.unpaidCount} invoice menunggu pelunasan</div>
      </div>
      <div class="billing-kpi-card">
        <div class="billing-kpi-label">Tagihan Jatuh Tempo (Overdue)</div>
        <div class="billing-kpi-value" style="color:#b91c1c;">${rp(m.totalOverdue)}</div>
        <div class="billing-kpi-sub">${m.overdueCount} invoice melewati tenggat</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header" style="gap:10px;flex-wrap:wrap;">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <input type="text" class="form-control" style="width:230px;" placeholder="Cari no. invoice, pelanggan, CID..." value="${esc(state.billing.search)}" oninput="setBillingFilter('search', this.value)">
          <select class="form-control" style="width:auto;" onchange="setBillingFilter('periodFilter', this.value)">
            <option value="all" ${perFilter === 'all' ? 'selected' : ''}>Semua Periode</option>
            ${periods.map((p) => `<option value="${esc(p)}" ${perFilter === p ? 'selected' : ''}>${esc(p)}</option>`).join('')}
          </select>
          <select class="form-control" style="width:auto;" onchange="setBillingFilter('statusFilter', this.value)">
            <option value="all" ${stFilter === 'all' ? 'selected' : ''}>Semua Status</option>
            <option value="unpaid" ${stFilter === 'unpaid' ? 'selected' : ''}>Belum Lunas</option>
            <option value="partial" ${stFilter === 'partial' ? 'selected' : ''}>Dibayar Sebagian</option>
            <option value="overdue" ${stFilter === 'overdue' ? 'selected' : ''}>Jatuh Tempo (Overdue)</option>
            <option value="paid" ${stFilter === 'paid' ? 'selected' : ''}>Lunas</option>
            <option value="void" ${stFilter === 'void' ? 'selected' : ''}>Dibatalkan (Void)</option>
          </select>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openInvoiceModal()">+ Buat Invoice</button>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>No. Invoice &amp; Periode</th>
              <th>Pelanggan &amp; Paket</th>
              <th>Terbit / Jatuh Tempo</th>
              <th>Total Tagihan</th>
              <th>Terbayar / Sisa</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            ${filteredInv.length ? filteredInv.map((inv) => {
              const rem = Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0));
              const canPay = inv.status !== 'void' && inv.status !== 'paid';
              return `
                <tr>
                  <td>
                    <strong>${esc(inv.invoice_number)}</strong>
                    <div style="font-size:11px;color:var(--text-muted);">${esc(inv.invoice_type === 'activation' ? 'Aktivasi/OTC' : (inv.invoice_type === 'custom' ? 'Ad-Hoc' : 'Bulanan'))} &bull; ${esc(inv.billing_period || '-')}</div>
                  </td>
                  <td>
                    <strong>${esc(inv.company_name)}</strong> ${segmentBadge(inv.segment)}
                    <div style="font-size:11px;color:var(--text-muted);">${esc(inv.package_name || '-')} ${inv.customer_cid ? `&bull; CID: ${esc(inv.customer_cid)}` : ''}</div>
                  </td>
                  <td>
                    <div>Terbit: ${esc(inv.issue_date)}</div>
                    <div style="font-size:11px;color:${inv.status === 'overdue' ? '#b91c1c' : 'var(--text-muted)'};font-weight:${inv.status === 'overdue' ? '700' : '400'};">Tempo: ${esc(inv.due_date)}</div>
                  </td>
                  <td>
                    <strong>${rp(inv.total_amount)}</strong>
                    <div style="font-size:11px;color:var(--text-muted);">DPP ${rp(Number(inv.subtotal || 0) - Number(inv.discount_amount || 0))} + PPN</div>
                  </td>
                  <td>
                    <div style="color:#15803d;font-weight:700;">${rp(inv.paid_amount)}</div>
                    <div style="font-size:11px;color:${rem > 0 && inv.status !== 'void' ? '#b91c1c' : 'var(--text-muted)'};">Sisa: ${rp(rem)}</div>
                  </td>
                  <td>${invoiceStatusBadge(inv.status)}</td>
                  <td class="nowrap">
                    <div style="display:flex;gap:4px;flex-wrap:wrap;">
                      <button type="button" class="btn btn-primary btn-xs" onclick="viewBillingInvoicePdf(${inv.id})" title="Pratinjau & Cetak PDF Resmi">👁 PDF</button>
                      ${canPay ? `<button type="button" class="btn btn-success btn-xs" onclick="openPaymentModal(${inv.id})" title="Catat Pembayaran">💰 Bayar</button>` : ''}
                      ${inv.status !== 'void' && rem > 0 ? `<button type="button" class="btn btn-outline btn-xs" onclick="sendBillingWaReminder(${inv.id})" title="Kirim Pengingat WA">💬 WA</button>` : ''}
                      <button type="button" class="btn btn-outline btn-xs" onclick="openInvoiceModal(${inv.id})" title="Edit Invoice">Edit</button>
                      <button type="button" class="btn btn-ghost btn-xs" onclick="toggleVoidInvoice(${inv.id}, '${inv.status === 'void' ? 'unpaid' : 'void'}')">${inv.status === 'void' ? '↩ Aktif' : 'Void'}</button>
                      <button type="button" class="btn btn-ghost btn-xs" style="color:#b91c1c;" onclick="deleteBillingInvoice(${inv.id})" title="Hapus Permanen">🗑</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:26px;">Belum ada data invoice pada filter ini. Klik <strong>+ Terbitkan Invoice Baru</strong> atau <strong>⚡ Generate Tagihan Bulanan</strong>.</td></tr>'}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

function addInvoiceItemRow(item = {}) {
  const tbody = document.getElementById('invf_items_body');
  if (!tbody) return;
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td><input type="text" class="form-control inv-it-desc" placeholder="cth: Langganan Dedicated 100 Mbps" value="${esc(item.description || '')}" required></td>
    <td><input type="text" class="form-control inv-it-qty" value="${esc(item.qty || '1 Bln')}" oninput="recalcInvoiceRow(this)"></td>
    <td><input type="number" class="form-control inv-it-unit" min="0" step="1000" value="${Number(item.unit_price || 0)}" oninput="recalcInvoiceRow(this)"></td>
    <td><input type="number" class="form-control inv-it-amt" min="0" step="1000" value="${Number(item.amount || item.unit_price || 0)}" oninput="recalcInvoiceModalTotals()"></td>
    <td><button type="button" class="btn btn-ghost btn-xs" style="color:#b91c1c;" onclick="removeInvoiceItemRow(this)">✕</button></td>
  `;
  tbody.appendChild(tr);
  recalcInvoiceModalTotals();
}
window.addInvoiceItemRow = addInvoiceItemRow;

function removeInvoiceItemRow(btn) {
  const tbody = document.getElementById('invf_items_body');
  if (!tbody) return;
  if (tbody.querySelectorAll('tr').length <= 1) {
    toast('Minimal harus ada 1 baris item tagihan.', 'error');
    return;
  }
  btn.closest('tr').remove();
  recalcInvoiceModalTotals();
}
window.removeInvoiceItemRow = removeInvoiceItemRow;

function recalcInvoiceRow(inputEl) {
  const tr = inputEl.closest('tr');
  if (!tr) return;
  const qtyRaw = String(tr.querySelector('.inv-it-qty').value || '1');
  const qtyNum = parseFloat(qtyRaw.replace(/[^0-9.]/g, '')) || 1;
  const unitPrice = parseFloat(tr.querySelector('.inv-it-unit').value || '0') || 0;
  tr.querySelector('.inv-it-amt').value = Math.round(qtyNum * unitPrice);
  recalcInvoiceModalTotals();
}
window.recalcInvoiceRow = recalcInvoiceRow;

function recalcInvoiceModalTotals() {
  const tbody = document.getElementById('invf_items_body');
  if (!tbody) return;
  let subtotal = 0;
  tbody.querySelectorAll('tr').forEach((tr) => {
    subtotal += parseFloat(tr.querySelector('.inv-it-amt').value || '0') || 0;
  });
  const discount = Math.max(0, parseFloat(document.getElementById('invf_discount')?.value || '0') || 0);
  const taxRate = Math.max(0, parseFloat(document.getElementById('invf_tax_rate')?.value || '11') || 0);
  const cost = Math.max(0, parseFloat(document.getElementById('invf_cost_amount')?.value || '0') || 0);
  const dpp = Math.max(0, subtotal - discount);
  const tax = Math.round(dpp * (taxRate / 100));
  const total = dpp + tax;
  const estProfit = dpp - cost;
  const box = document.getElementById('invf_live_summary');
  if (box) {
    box.innerHTML = `
      <div><span>DPP Omzet:</span> <strong>${rp(dpp)}</strong></div>
      <div><span>PPN ${taxRate}%:</span> <strong>${rp(tax)}</strong></div>
      <div><span>Total Tagihan:</span> <strong style="color:var(--primary);font-size:15px;">${rp(total)}</strong></div>
      <div><span>Est. Laba Kotor:</span> <strong style="color:${estProfit >= 0 ? '#15803d' : '#b91c1c'};">${rp(estProfit)}</strong></div>
    `;
  }
}
window.recalcInvoiceModalTotals = recalcInvoiceModalTotals;

function getBillingCustomerPool() {
  return (state.billingCustomers && state.billingCustomers.length) ? state.billingCustomers : (state.customers || []);
}

function quickFillInvoiceItems(mode) {
  const custId = Number(document.getElementById('invf_customer_id')?.value || 0);
  const cust = getBillingCustomerPool().find((c) => Number(c.id) === custId);
  if (!cust) return;
  const pkg = state.packages.find((p) => Number(p.id) === Number(cust.package_id));
  const pkgName = cust.package_name || pkg?.name || `Layanan Internet ${cust.bandwidth_need_mbps || 100} Mbps`;
  const mrcNet = getCustomerNetMrc(cust);
  const otcBase = Number(cust.estimated_otc || pkg?.otc_price || 0);
  const period = document.getElementById('invf_period')?.value || new Date().toISOString().slice(0, 7);

  document.getElementById('invf_package_name').value = pkgName;
  const pkgCost = Number(pkg?.cost_price || 0);
  document.getElementById('invf_cost_amount').value = pkgCost > 0 ? pkgCost : Math.round(mrcNet * 0.65);

  const tbody = document.getElementById('invf_items_body');
  tbody.innerHTML = '';
  if (mode === 'activation') {
    if (otcBase > 0) {
      addInvoiceItemRow({
        description: `Biaya Instalasi & Aktivasi Fiber Optik Awal (OTC) - ${pkgName}`,
        qty: '1 Kali',
        unit_price: otcBase,
        amount: otcBase,
      });
    }
    addInvoiceItemRow({
      description: `Langganan Layanan Internet Bulan Ke-1 (${pkgName}, ${cust.bandwidth_need_mbps || 100} Mbps)`,
      qty: '1 Bln',
      unit_price: mrcNet,
      amount: mrcNet,
    });
  } else {
    addInvoiceItemRow({
      description: `Langganan Layanan ${pkgName} (${cust.bandwidth_need_mbps || 100} Mbps) — Periode ${period}`,
      qty: '1 Bln',
      unit_price: mrcNet,
      amount: mrcNet,
    });
  }
}
window.quickFillInvoiceItems = quickFillInvoiceItems;

function onInvoiceCustomerChange() {
  if (!document.getElementById('invf_id').value) {
    const type = document.getElementById('invf_type').value === 'activation' ? 'activation' : 'mrc';
    quickFillInvoiceItems(type);
  }
}
window.onInvoiceCustomerChange = onInvoiceCustomerChange;

function onInvoiceTypeQuickFill() {
  if (!document.getElementById('invf_id').value) {
    const type = document.getElementById('invf_type').value === 'activation' ? 'activation' : 'mrc';
    quickFillInvoiceItems(type);
  }
}
window.onInvoiceTypeQuickFill = onInvoiceTypeQuickFill;

function openInvoiceModal(invId = null) {
  const selCust = document.getElementById('invf_customer_id');
  const pool = getBillingCustomerPool();
  if (!pool.length) {
    toast('Belum ada data pelanggan di sistem.', 'error');
    return;
  }
  selCust.innerHTML = pool.map((c) => `<option value="${c.id}">${esc(c.company_name)} (${esc(c.segment)})</option>`).join('');
  const tbody = document.getElementById('invf_items_body');
  tbody.innerHTML = '';

  const inv = invId ? state.billingInvoices.find((x) => Number(x.id) === Number(invId)) : null;
  if (inv) {
    document.getElementById('invoiceFormTitle').textContent = `Edit Invoice ${inv.invoice_number}`;
    document.getElementById('invf_id').value = inv.id;
    selCust.value = String(inv.customer_id);
    document.getElementById('invf_type').value = inv.invoice_type || 'monthly';
    document.getElementById('invf_number').value = inv.invoice_number || '';
    document.getElementById('invf_period').value = inv.billing_period || '';
    document.getElementById('invf_issue_date').value = inv.issue_date || '';
    document.getElementById('invf_due_date').value = inv.due_date || '';
    document.getElementById('invf_discount').value = Number(inv.discount_amount || 0);
    document.getElementById('invf_tax_rate').value = Number(inv.tax_rate ?? 11);
    document.getElementById('invf_cost_amount').value = Number(inv.cost_amount || 0);
    document.getElementById('invf_package_name').value = inv.package_name || '';
    document.getElementById('invf_notes').value = inv.notes || '';
    let items = [];
    try { items = JSON.parse(inv.items_json || '[]'); } catch (_) { items = []; }
    if (!Array.isArray(items) || !items.length) {
      addInvoiceItemRow({ description: inv.package_name || 'Layanan Internet', qty: '1', unit_price: inv.subtotal, amount: inv.subtotal });
    } else {
      items.forEach((it) => addInvoiceItemRow(it));
    }
  } else {
    const today = new Date().toISOString().slice(0, 10);
    const due = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
    document.getElementById('invoiceFormTitle').textContent = 'Terbitkan Invoice Penagihan Baru';
    document.getElementById('invf_id').value = '';
    selCust.value = String(pool[0].id);
    document.getElementById('invf_type').value = 'monthly';
    document.getElementById('invf_number').value = '';
    document.getElementById('invf_period').value = today.slice(0, 7);
    document.getElementById('invf_issue_date').value = today;
    document.getElementById('invf_due_date').value = due;
    document.getElementById('invf_discount').value = '0';
    document.getElementById('invf_tax_rate').value = '11';
    document.getElementById('invf_notes').value = '';
    quickFillInvoiceItems('mrc');
  }
  recalcInvoiceModalTotals();
  openModal('invoiceFormModal');
}
window.openInvoiceModal = openInvoiceModal;

async function submitBillingInvoice(e) {
  e.preventDefault();
  const items = [];
  document.querySelectorAll('#invf_items_body tr').forEach((tr) => {
    const description = tr.querySelector('.inv-it-desc').value.trim();
    if (!description) return;
    items.push({
      description,
      qty: tr.querySelector('.inv-it-qty').value.trim() || '1',
      unit_price: parseFloat(tr.querySelector('.inv-it-unit').value || '0') || 0,
      amount: parseFloat(tr.querySelector('.inv-it-amt').value || '0') || 0,
    });
  });
  try {
    const res = await api('save_billing_invoice', {
      id: document.getElementById('invf_id').value || null,
      customer_id: Number(document.getElementById('invf_customer_id').value),
      invoice_type: document.getElementById('invf_type').value,
      invoice_number: document.getElementById('invf_number').value.trim(),
      billing_period: document.getElementById('invf_period').value,
      issue_date: document.getElementById('invf_issue_date').value,
      due_date: document.getElementById('invf_due_date').value,
      package_name: document.getElementById('invf_package_name').value.trim(),
      discount_amount: parseFloat(document.getElementById('invf_discount').value || '0') || 0,
      tax_rate: parseFloat(document.getElementById('invf_tax_rate').value || '11') || 0,
      cost_amount: parseFloat(document.getElementById('invf_cost_amount').value || '0') || 0,
      notes: document.getElementById('invf_notes').value.trim(),
      items,
    });
    closeModal('invoiceFormModal');
    toast(`Invoice ${res.invoice_number} berhasil disimpan!`, 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitBillingInvoice = submitBillingInvoice;

function openPaymentModal(invId) {
  const inv = state.billingInvoices.find((x) => Number(x.id) === Number(invId));
  if (!inv) return;
  const remaining = Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0));
  document.getElementById('payf_invoice_id').value = inv.id;
  document.getElementById('payf_subtitle').textContent = `${inv.invoice_number} — ${inv.company_name}`;
  document.getElementById('payf_info_box').innerHTML = `
    <div><strong>Pelanggan:</strong> ${esc(inv.company_name)}</div>
    <div><strong>Total Tagihan (+PPN):</strong> ${rp(inv.total_amount)} &bull; <strong>Sudah Dibayar:</strong> ${rp(inv.paid_amount)}</div>
    <div><strong>Sisa Harus Dibayar:</strong> <strong style="color:#b91c1c;">${rp(remaining)}</strong></div>
  `;
  document.getElementById('payf_amount').value = Math.round(remaining);
  document.getElementById('payf_amount').dataset.remaining = String(remaining);
  document.getElementById('payf_date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('payf_method').value = 'Transfer Bank';
  document.getElementById('payf_ref').value = '';
  document.getElementById('payf_notes').value = '';
  openModal('paymentFormModal');
}
window.openPaymentModal = openPaymentModal;

function fillFullRemainingPayment() {
  const inp = document.getElementById('payf_amount');
  if (inp && inp.dataset.remaining) {
    inp.value = Math.round(parseFloat(inp.dataset.remaining) || 0);
  }
}
window.fillFullRemainingPayment = fillFullRemainingPayment;

async function submitBillingPayment(e) {
  e.preventDefault();
  try {
    const res = await api('record_billing_payment', {
      invoice_id: Number(document.getElementById('payf_invoice_id').value),
      amount: parseFloat(document.getElementById('payf_amount').value || '0') || 0,
      payment_date: document.getElementById('payf_date').value,
      method: document.getElementById('payf_method').value,
      reference_no: document.getElementById('payf_ref').value.trim(),
      notes: document.getElementById('payf_notes').value.trim(),
    });
    closeModal('paymentFormModal');
    toast(`Pembayaran ${res.payment_number} berhasil dicatat!`, 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitBillingPayment = submitBillingPayment;

function openBatchInvoiceModal() {
  const today = new Date().toISOString().slice(0, 10);
  const due = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
  document.getElementById('batch_period').value = today.slice(0, 7);
  document.getElementById('batch_issue_date').value = today;
  document.getElementById('batch_due_date').value = due;
  document.getElementById('batch_tax_rate').value = '11';
  const eligible = getBillingCustomerPool().filter((c) => ['closing', 'aktivasi', 'aktif'].includes(normalizeSimpleStage(c.stage)) && Number(c.estimated_mrc || 0) > 0);
  document.getElementById('batch_eligible_info').innerHTML = `Ditemukan <strong>${eligible.length} pelanggan</strong> pada tahap Closing / Aktivasi / Aktif yang siap diterbitkan invoice bulanan. Pelanggan yang sudah memiliki invoice aktif pada periode ini akan dilewati otomatis.`;
  openModal('batchInvoiceModal');
}
window.openBatchInvoiceModal = openBatchInvoiceModal;

async function submitBatchMonthlyInvoices(e) {
  e.preventDefault();
  try {
    const res = await api('generate_monthly_invoices', {
      billing_period: document.getElementById('batch_period').value,
      issue_date: document.getElementById('batch_issue_date').value,
      due_date: document.getElementById('batch_due_date').value,
      tax_rate: parseFloat(document.getElementById('batch_tax_rate').value || '11') || 0,
    });
    closeModal('batchInvoiceModal');
    toast(`Selesai! ${res.created_count} invoice diterbitkan, ${res.skipped_count} dilewati.`, 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitBatchMonthlyInvoices = submitBatchMonthlyInvoices;

async function viewBillingInvoicePdf(invId) {
  try {
    const res = await api('render_billing_invoice_html', { id: invId });
    openPreviewDocumentDirect({
      letterNumber: res.letter_number,
      subject: res.subject,
      recipientCompany: res.recipient_company,
      html: res.html,
    });
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.viewBillingInvoicePdf = viewBillingInvoicePdf;

async function printFinancialReportPdf() {
  try {
    const res = await api('render_financial_report_html', { period: state.billing.reportPeriod || 'all' });
    openPreviewDocumentDirect({
      letterNumber: res.letter_number,
      subject: res.subject,
      recipientCompany: res.recipient_company,
      html: res.html,
    });
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.printFinancialReportPdf = printFinancialReportPdf;

async function toggleVoidInvoice(invId, status) {
  const msg = status === 'void'
    ? 'Batalkan (VOID) invoice ini? Invoice VOID tidak masuk perhitungan omzet & piutang.'
    : 'Aktifkan kembali invoice ini?';
  if (!confirm(msg)) return;
  try {
    await api('update_billing_invoice_status', { id: invId, status });
    toast(status === 'void' ? 'Invoice di-VOID.' : 'Invoice diaktifkan kembali.', 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.toggleVoidInvoice = toggleVoidInvoice;

async function deleteBillingInvoice(invId) {
  if (!confirm('Hapus permanen invoice ini beserta riwayat pembayarannya?')) return;
  try {
    await api('delete_billing_invoice', { id: invId });
    toast('Invoice dihapus.', 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.deleteBillingInvoice = deleteBillingInvoice;

async function deleteBillingPayment(payId) {
  if (!confirm('Hapus catatan pembayaran ini dan hitung ulang sisa tagihan invoice?')) return;
  try {
    await api('delete_billing_payment', { id: payId });
    toast('Catatan pembayaran dibatalkan.', 'success');
    await reloadData();
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.deleteBillingPayment = deleteBillingPayment;

function sendBillingWaReminder(invId) {
  const inv = state.billingInvoices.find((x) => Number(x.id) === Number(invId));
  if (!inv) return;
  const rem = Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0));
  const rawPhone = String(inv.pic_phone || '').replace(/[^0-9]/g, '');
  const phone = rawPhone.startsWith('0') ? '62' + rawPhone.slice(1) : rawPhone;
  const s = state.settings;
  const msg = [
    `Halo Bapak/Ibu ${inv.pic_name || inv.company_name},`,
    `Kami dari Divisi Finance ${s.legal_name || s.company_name || 'PT VIRUZS GLOBAL CONNECTION'} menginformasikan rincian tagihan layanan internet:`,
    `- No. Invoice: *${inv.invoice_number}*`,
    `- Perusahaan: *${inv.company_name}*`,
    `- Periode: ${inv.billing_period || '-'}`,
    `- Jatuh Tempo: *${inv.due_date}*`,
    `- Sisa Tagihan (+PPN): *${rp(rem)}*`,
    '',
    `Pembayaran dapat ditransfer ke *${s.bank_name || ''}* No. Rek *${s.bank_account_no || ''}* a.n *${s.bank_account_name || ''}*.`,
    'Mohon konfirmasi bukti transfer setelah pembayaran. Terima kasih.',
  ].join('\n');
  if (!phone) {
    navigator.clipboard?.writeText(msg);
    toast('Nomor WA pelanggan belum diisi; teks tagihan disalin ke clipboard.', 'info');
    return;
  }
  window.open(`https://wa.me/${phone}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener');
}
window.sendBillingWaReminder = sendBillingWaReminder;

function exportFinancialCsv() {
  const rows = state.billingInvoices || [];
  const header = ['No Invoice', 'Tipe', 'Periode', 'Terbit', 'Jatuh Tempo', 'Pelanggan', 'Segmen', 'Paket', 'DPP', 'PPN', 'Total Tagihan', 'HPP Modal', 'Terbayar', 'Sisa Piutang', 'Status'];
  const csvRows = [header.join(',')];
  rows.forEach((inv) => {
    const dpp = Math.max(0, Number(inv.subtotal || 0) - Number(inv.discount_amount || 0));
    const rem = Math.max(0, Number(inv.total_amount || 0) - Number(inv.paid_amount || 0));
    const vals = [
      inv.invoice_number, inv.invoice_type, inv.billing_period, inv.issue_date, inv.due_date,
      inv.company_name, inv.segment, inv.package_name, dpp, inv.tax_amount, inv.total_amount,
      inv.cost_amount, inv.paid_amount, rem, inv.status,
    ].map((v) => `"${String(v ?? '').replace(/"/g, '""')}"`);
    csvRows.push(vals.join(','));
  });
  const blob = new Blob(['\uFEFF' + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `Laporan-Keuangan-Invoice-${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  toast('CSV Laporan Keuangan berhasil diunduh.', 'success');
}
window.exportFinancialCsv = exportFinancialCsv;

/* ======================== SURAT PERUBAHAN PAKET (UPGRADE / DOWNGRADE) ======================== */
function getScOldSnapshot(cust) {
  const pkg = state.packages.find((p) => Number(p.id) === Number(cust.package_id));
  const bw = Number(cust.bandwidth_need_mbps || pkg?.bandwidth_mbps || 100);
  const mrcBase = Number(cust.estimated_mrc || pkg?.mrc_price || 0);
  const disc = Math.max(0, Math.min(50, Number(cust.discount_percent || 0)));
  const mrcNet = Math.max(0, mrcBase * (1 - disc / 100));
  return {
    packageName: cust.package_name || pkg?.name || `Layanan Internet ${bw} Mbps`,
    bw,
    mrcBase,
    disc,
    mrcNet,
    total: mrcNet * 1.11,
    contractMonths: Number(cust.contract_months || 12),
  };
}

function openServiceChangeModal(customerId = null, presetMode = 'auto', presetReason = '') {
  if (!canIssueTypeClient('service_change')) {
    return toast('Role Anda tidak memiliki akses menerbitkan surat perubahan paket.', 'error');
  }
  const selCust = document.getElementById('sc_customer_id');
  const customers = state.customers || [];
  if (!customers.length) return toast('Belum ada data pelanggan.', 'error');
  selCust.innerHTML = customers.map((c) => `<option value="${c.id}">${esc(c.company_name)} (${esc(c.customer_cid || c.segment)})</option>`).join('');
  if (customerId && customers.some((c) => Number(c.id) === Number(customerId))) {
    selCust.value = String(customerId);
  }

  document.getElementById('sc_change_mode').value = ['auto', 'upgrade', 'downgrade'].includes(presetMode) ? presetMode : 'auto';
  document.getElementById('sc_effective_date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('sc_migration_fee').value = '0';
  document.getElementById('sc_prorate_enabled').checked = true;
  document.getElementById('sc_penalty_waived').checked = true;
  document.getElementById('sc_reason').value = presetReason || '';
  document.getElementById('sc_notes').value = '';
  const canApply = ['admin', 'sales', 'noc'].includes(userRole());
  document.getElementById('sc_apply_wrap').style.display = canApply ? 'flex' : 'none';
  document.getElementById('sc_apply_customer').checked = false;

  onScCustomerChange(presetMode);
  openModal('serviceChangeModal');
}
window.openServiceChangeModal = openServiceChangeModal;

function onScCustomerChange(presetMode = null) {
  const cid = Number(document.getElementById('sc_customer_id')?.value || 0);
  const cust = state.customers.find((c) => Number(c.id) === cid);
  if (!cust) return;
  const old = getScOldSnapshot(cust);

  document.getElementById('sc_old_summary').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;">
      <div>
        <span style="font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--text-muted);">Paket Saat Ini (Sebelum Perubahan)</span>
        <div style="font-weight:800;color:#0f172a;font-size:13px;">${esc(old.packageName)} &bull; ${old.bw} Mbps</div>
      </div>
      <div style="text-align:right;">
        <div style="font-weight:800;color:var(--primary);">${rp(old.total)} <small style="font-weight:500;color:var(--text-muted);">/bln incl. PPN 11%</small></div>
        <div style="font-size:11px;color:var(--text-muted);">DPP: ${rp(old.mrcNet)}${old.disc > 0 ? ` (Disc ${old.disc}%)` : ''} • Kontrak ${old.contractMonths} bln</div>
      </div>
    </div>
  `;

  const pkgSel = document.getElementById('sc_new_package_id');
  const segPkgs = (state.packages || []).slice().sort((a, b) => Number(a.bandwidth_mbps) - Number(b.bandwidth_mbps));
  pkgSel.innerHTML = `<option value="">-- Kustom Manual / Tanpa Referensi Katalog --</option>` + segPkgs.map((p) => {
    const tag = Number(p.bandwidth_mbps) > old.bw ? '📈 Upgrade' : (Number(p.bandwidth_mbps) < old.bw ? '📉 Downgrade' : '⚖️ Sama');
    return `<option value="${p.id}">[${tag}] ${esc(p.name)} (${p.bandwidth_mbps} Mbps — ${rp(p.mrc_price)}/bln)</option>`;
  }).join('');

  // Smart default: pick next higher package for upgrade, or next lower for downgrade
  const mode = presetMode || document.getElementById('sc_change_mode')?.value || 'auto';
  let suggested = null;
  if (mode === 'downgrade') {
    const lower = segPkgs.filter((p) => Number(p.bandwidth_mbps) < old.bw);
    suggested = lower.length ? lower[lower.length - 1] : null;
  } else {
    const higher = segPkgs.filter((p) => Number(p.bandwidth_mbps) > old.bw);
    suggested = higher.length ? higher[0] : segPkgs.find((p) => Number(p.id) !== Number(cust.package_id));
  }

  if (suggested) {
    pkgSel.value = String(suggested.id);
    onScPackageChange();
  } else {
    pkgSel.value = '';
    const fallbackBw = mode === 'downgrade' ? Math.max(20, Math.round(old.bw * 0.5)) : old.bw + 100;
    document.getElementById('sc_new_package_name').value = `Layanan Internet ${fallbackBw} Mbps`;
    document.getElementById('sc_new_bw').value = String(fallbackBw);
    document.getElementById('sc_new_mrc').value = String(Math.round(old.mrcBase * (fallbackBw / Math.max(1, old.bw))));
    document.getElementById('sc_new_disc').value = String(old.disc);
    document.getElementById('sc_new_contract').value = String(old.contractMonths);
    recalcServiceChangePreview();
  }
}
window.onScCustomerChange = onScCustomerChange;

function onScPackageChange() {
  const pkgId = Number(document.getElementById('sc_new_package_id')?.value || 0);
  const pkg = state.packages.find((p) => Number(p.id) === pkgId);
  const cid = Number(document.getElementById('sc_customer_id')?.value || 0);
  const cust = state.customers.find((c) => Number(c.id) === cid);
  if (pkg) {
    document.getElementById('sc_new_package_name').value = pkg.name;
    document.getElementById('sc_new_bw').value = String(pkg.bandwidth_mbps);
    document.getElementById('sc_new_mrc').value = String(pkg.mrc_price);
    document.getElementById('sc_new_contract').value = String(pkg.contract_months || cust?.contract_months || 12);
    if (cust) {
      document.getElementById('sc_new_disc').value = String(cust.discount_percent || 0);
    }
  }
  recalcServiceChangePreview();
}
window.onScPackageChange = onScPackageChange;

function applyScReasonPreset(kind) {
  const el = document.getElementById('sc_reason');
  if (!el) return;
  if (kind === 'upgrade') {
    el.value = 'Peningkatan kebutuhan kapasitas bandwidth untuk operasional aplikasi bisnis, cloud server, dan pengguna serentak.';
  } else if (kind === 'downgrade') {
    el.value = 'Penyesuaian dan efisiensi alokasi kapasitas bandwidth sesuai evaluasi utilisasi trafik terkini.';
  } else {
    el.value = 'Penyelarasan paket layanan berdasarkan permintaan resmi pelanggan melalui tim layanan.';
  }
}
window.applyScReasonPreset = applyScReasonPreset;

function recalcServiceChangePreview() {
  const cid = Number(document.getElementById('sc_customer_id')?.value || 0);
  const cust = state.customers.find((c) => Number(c.id) === cid);
  const box = document.getElementById('sc_live_diff_box');
  if (!cust || !box) return;

  const old = getScOldSnapshot(cust);
  const newBw = Math.max(1, Number(document.getElementById('sc_new_bw')?.value || 0));
  const newMrcBase = Math.max(0, Number(document.getElementById('sc_new_mrc')?.value || 0));
  const newDisc = Math.max(0, Math.min(50, Number(document.getElementById('sc_new_disc')?.value || 0)));
  const newMrcNet = Math.max(0, newMrcBase * (1 - newDisc / 100));
  const newTotal = newMrcNet + Math.round(newMrcNet * 0.11);

  const reqMode = document.getElementById('sc_change_mode')?.value || 'auto';
  let mode = reqMode;
  if (reqMode === 'auto') {
    if (newBw > old.bw || (newBw === old.bw && newMrcNet > old.mrcNet + 1)) mode = 'upgrade';
    else if (newBw < old.bw || (newBw === old.bw && newMrcNet < old.mrcNet - 1)) mode = 'downgrade';
    else mode = 'modify';
  }

  const penaltyWrap = document.getElementById('sc_penalty_wrap');
  if (penaltyWrap) penaltyWrap.style.display = mode === 'downgrade' ? 'flex' : 'none';

  const effStr = document.getElementById('sc_effective_date')?.value || new Date().toISOString().slice(0, 10);
  const effParts = effStr.split('-').map(Number);
  const daysInMonth = (effParts[0] && effParts[1]) ? new Date(effParts[0], effParts[1], 0).getDate() : 30;
  const effDay = effParts[2] || 1;
  const prorateDays = Math.max(1, daysInMonth - effDay + 1);
  const prorateEnabled = !!document.getElementById('sc_prorate_enabled')?.checked;
  const mrcDeltaNet = newMrcNet - old.mrcNet;
  const prorateDpp = prorateEnabled ? Math.round((mrcDeltaNet * prorateDays) / daysInMonth) : 0;
  const prorateTotal = prorateDpp + Math.round(prorateDpp * 0.11);
  const migFee = Math.max(0, Number(document.getElementById('sc_migration_fee')?.value || 0));
  const migTotal = migFee + Math.round(migFee * 0.11);
  const adjTotal = prorateTotal + migTotal;

  const bwDelta = newBw - old.bw;
  const totalDelta = newTotal - old.total;
  const signedRp = (v) => (v > 0 ? `+${rp(v)}` : (v < 0 ? `-${rp(Math.abs(v))}` : rp(0)));
  const badgeHtml = mode === 'upgrade'
    ? '<span class="badge stage-aktif">📈 TERDETEKSI: UPGRADE PAKET</span>'
    : (mode === 'downgrade'
      ? '<span class="badge stage-survei">📉 TERDETEKSI: DOWNGRADE PAKET</span>'
      : '<span class="badge stage-penawaran">⚖️ PENYESUAIAN PAKET</span>');

  box.className = `sc-diff-box ${mode === 'upgrade' ? 'upgrade' : (mode === 'downgrade' ? 'downgrade' : '')}`;
  box.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;">
      ${badgeHtml}
      <span style="font-size:11.5px;color:var(--text-muted);">Prorata Efektif: <strong>${prorateDays} / ${daysInMonth} hari</strong></span>
    </div>
    <div class="sc-diff-grid">
      <div>
        <div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Selisih Bandwidth</div>
        <div style="font-size:15px;font-weight:800;color:#0f172a;">${bwDelta > 0 ? '+' : ''}${bwDelta} Mbps</div>
        <div style="font-size:11px;color:var(--text-muted);">${old.bw} Mbps → ${newBw} Mbps</div>
      </div>
      <div>
        <div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Selisih Tagihan / Bln (incl. PPN)</div>
        <div style="font-size:15px;font-weight:800;color:${totalDelta >= 0 ? '#15803d' : '#b45309'};">${signedRp(totalDelta)}</div>
        <div style="font-size:11px;color:var(--text-muted);">Tagihan baru: ${rp(newTotal)}/bln</div>
      </div>
      <div>
        <div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Penyesuaian Bulan Ini</div>
        <div style="font-size:15px;font-weight:800;color:#1e40af;">${signedRp(adjTotal)}</div>
        <div style="font-size:11px;color:var(--text-muted);">${prorateEnabled ? 'Termasuk prorata' : 'Non-prorata'}${migTotal > 0 ? ` + migrasi ${rp(migTotal)}` : ''}</div>
      </div>
    </div>
  `;

  const btn = document.getElementById('sc_submit_btn');
  if (btn) {
    btn.textContent = mode === 'upgrade'
      ? '📈 Terbitkan Surat Upgrade Paket →'
      : (mode === 'downgrade' ? '📉 Terbitkan Surat Downgrade Paket →' : '📄 Terbitkan Surat Perubahan Paket →');
  }
}
window.recalcServiceChangePreview = recalcServiceChangePreview;

async function submitServiceChangeForm(e) {
  e.preventDefault();
  try {
    const pkgIdRaw = document.getElementById('sc_new_package_id').value;
    const res = await api('issue_service_change_letter', {
      customer_id: Number(document.getElementById('sc_customer_id').value),
      change_mode: document.getElementById('sc_change_mode').value,
      new_package_id: pkgIdRaw ? Number(pkgIdRaw) : null,
      new_package_name: document.getElementById('sc_new_package_name').value.trim(),
      new_bandwidth_mbps: Number(document.getElementById('sc_new_bw').value),
      new_mrc_base: Number(document.getElementById('sc_new_mrc').value),
      new_discount_percent: Number(document.getElementById('sc_new_disc').value || 0),
      new_contract_months: Number(document.getElementById('sc_new_contract').value || 12),
      effective_date: document.getElementById('sc_effective_date').value,
      prorate_enabled: document.getElementById('sc_prorate_enabled').checked,
      migration_fee: Number(document.getElementById('sc_migration_fee').value || 0),
      penalty_waived: document.getElementById('sc_penalty_waived').checked,
      change_reason: document.getElementById('sc_reason').value.trim(),
      custom_notes: document.getElementById('sc_notes').value.trim(),
      apply_to_customer: document.getElementById('sc_apply_customer').checked,
    });
    closeModal('serviceChangeModal');
    toast(res.message || `Surat diterbitkan (${res.letter_number})`, 'success');
    await reloadData();
    if (res.letter_id) {
      openArchivedLetter(res.letter_id);
    }
  } catch (err) {
    toast(err.message, 'error');
  }
}
window.submitServiceChangeForm = submitServiceChangeForm;
