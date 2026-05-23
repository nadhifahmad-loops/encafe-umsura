<?php
require_once __DIR__ . '/../../config/database.php';

$currentUrl  = $_SERVER['REQUEST_URI'];
$currentFile = basename($_SERVER['PHP_SELF']);

if (!isset($notif_count)) {
    $notif_count = 0;
    if (!isset($admin_id)) {
        $admin_id     = 0;
        $session_user = $_SESSION['user_session']['username'] ?? '';
        if ($session_user) {
            $user_safe = mysqli_real_escape_string($conn, $session_user);
            $qAdmin    = mysqli_query($conn, "SELECT id FROM admin WHERE username='$user_safe' LIMIT 1");
            if ($d = mysqli_fetch_assoc($qAdmin)) $admin_id = $d['id'];
        }
    }
    if ($admin_id > 0) {
        $qNC = $conn->query("SELECT COUNT(*) FROM notifikasi_admin WHERE admin_id='$admin_id' AND is_read=0");
        if ($qNC) $notif_count = $qNC->fetch_row()[0];
    }
}

$admin_username = $_SESSION['user_session']['username'] ?? 'Admin';
$admin_initial  = strtoupper(substr($admin_username, 0, 1));

$qLogo    = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='site_logo' LIMIT 1");
$logo     = mysqli_fetch_assoc($qLogo);
$logoPath = $logo['nilai'] ?? null;
?>

<style>
* {
    box-sizing: border-box;
}

:root {
    --brand-green: #0a6b4e;
    --sidebar-w: 240px;
    --header-h: 65px;
}

body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    color: #333;
    background: #f5f7fa;
    display: flex;
    min-height: 100vh;
    overflow-x: hidden;
}

/* SIDEBAR SHELL */
.sidebar {
    width: var(--sidebar-w);
    height: 100vh;
    background: var(--brand-green);
    position: fixed;
    left: 0;
    top: 0;
    display: flex;
    flex-direction: column;
    z-index: 999;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

/* BRAND */
.sidebar-brand {
    padding: 20px 15px 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    flex-shrink: 0;
}

.sidebar-brand .logo-row {
    display: flex;
    align-items: center;
    gap: 12px;
    justify-content: center;
    text-decoration: none;
}

.sidebar-brand .logo-icon {
    width: 36px;
    height: 36px;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 18px;
    flex-shrink: 0;
}

.sidebar-brand img.logo-img {
    width: 56px;
    height: 56px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
}

.sidebar-brand .logo-text {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    line-height: 1.1;
}

.sidebar-brand .logo-text strong {
    color: #fff;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: 0.5px;
}

.sidebar-brand .logo-text span {
    color: rgba(255, 255, 255, 0.7);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    margin-top: 2px;
}

/* ADMIN BADGE */
.sidebar-admin-wrap {
    padding: 12px 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    flex-shrink: 0;
}

.sidebar-admin-badge {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 10px;
    padding: 10px 12px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.sidebar-admin-avatar {
    width: 34px;
    height: 34px;
    background: #fff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 14px;
    color: var(--brand-green);
    flex-shrink: 0;
}

.sidebar-admin-info {
    flex: 1;
    min-width: 0;
}

.sidebar-admin-info strong {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 2px;
}

.sidebar-admin-info span {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 10px;
    color: rgba(255, 255, 255, 0.7);
    font-weight: 600;
}

/* NAV AREA */
.sidebar-nav {
    flex: 1;
    overflow-y: auto;
    padding: 8px 15px 10px;
}

.sidebar-nav::-webkit-scrollbar {
    width: 4px;
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
}

/* GRUP LABEL */
.nav-group-label {
    font-size: 10px;
    color: rgba(255, 255, 255, 0.5);
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 1px;
    margin: 18px 0 8px 14px;
}

.nav-group-label:first-child {
    margin-top: 10px;
}

/* NAV ITEM */
.nav-item {
    color: #e8f5f0;
    text-decoration: none;
    padding: 11px 14px;
    border-radius: 10px;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    font-weight: 500;
    transition: 0.22s;
}

.nav-item i {
    width: 20px;
    text-align: center;
    font-size: 15px;
}

.nav-item:hover:not(.active) {
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(3px);
    color: #fff;
}

.nav-item.active {
    background: #fff;
    color: var(--brand-green);
    font-weight: 700;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
}

/* DOT NOTIF */
.sidebar-dot {
    width: 8px;
    height: 8px;
    background: #ef4444;
    border-radius: 50%;
    margin-left: auto;
    box-shadow: 0 0 0 2px var(--brand-green);
}

.nav-item.active .sidebar-dot {
    box-shadow: 0 0 0 2px #fff;
}

/* NAV DROPDOWN */
.nav-dropdown-toggle {
    color: #e8f5f0;
    padding: 11px 14px;
    border-radius: 10px;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: 0.22s;
    justify-content: space-between;
}

.nav-dropdown-toggle .toggle-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.nav-dropdown-toggle .toggle-left i {
    width: 20px;
    text-align: center;
    font-size: 15px;
}

.nav-dropdown-toggle .toggle-arrow {
    font-size: 10px;
    opacity: 0.7;
    transition: transform 0.3s ease;
}

.nav-dropdown.open .toggle-arrow {
    transform: rotate(180deg);
}

.nav-dropdown-toggle:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(3px);
    color: #fff;
}

.nav-dropdown.open .nav-dropdown-toggle {
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
}

.nav-dropdown-menu {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    display: flex;
    flex-direction: column;
    margin-left: 12px;
    transition: max-height 0.3s ease, opacity 0.25s ease;
}

.nav-dropdown.open .nav-dropdown-menu {
    max-height: 300px;
    opacity: 1;
}

/* FOOTER */
.sidebar-footer {
    padding: 12px 15px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    flex-shrink: 0;
}

.sidebar-logout {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border-radius: 10px;
    color: #fca5a5;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    transition: 0.22s;
}

.sidebar-logout i {
    width: 20px;
    text-align: center;
}

.sidebar-logout:hover {
    background: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    transform: translateX(3px);
}

/* LAYOUT */
.admin-wrapper {
    display: flex;
    width: 100%;
}

.content {
    background: #f5f7fa;
    margin-left: var(--sidebar-w);
    padding: 24px;
    padding-top: calc(var(--header-h) + 24px);
    min-height: 100vh;
    flex: 1;
    overflow-y: auto;
    width: calc(100% - var(--sidebar-w));
}

.sidebar-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.4);
    z-index: 90;
    opacity: 0;
    transition: opacity 0.3s;
}

.sidebar-overlay.show {
    display: block;
    opacity: 1;
}

@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.open {
        transform: translateX(0);
    }

    .content {
        margin-left: 0;
        width: 100%;
    }
}
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="admin-wrapper">
    <aside class="sidebar" id="adminSidebar">

        <!-- BRAND -->
        <div class="sidebar-brand">
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="logo-row">
                <?php if (!empty($logoPath)): ?>
                <img src="<?= BASE_URL . ltrim($logoPath, '/') ?>" alt="Logo" class="logo-img">
                <?php else: ?>
                <div class="logo-icon"><i class="fa-solid fa-store"></i></div>
                <?php endif; ?>
                <div class="logo-text">
                    <strong>ENCAFE</strong>
                    <span>UMSURA</span>
                </div>
            </a>
        </div>

        <!-- NAV -->
        <nav class="sidebar-nav">

            <!-- UTAMA -->
            <div class="nav-group-label">Utama</div>

            <a href="<?= BASE_URL ?>admin/dashboard.php"
                class="nav-item <?= strpos($currentUrl, 'dashboard.php') !== false ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>

            <a href="<?= BASE_URL ?>admin/notifikasi/index.php"
                class="nav-item <?= strpos($currentUrl, '/admin/notifikasi') !== false ? 'active' : '' ?>">
                <i class="fa-solid fa-bell"></i> Notifikasi
                <?php if ($notif_count > 0): ?>
                <span class="sidebar-dot"></span>
                <?php endif; ?>
            </a>

            <!-- MANAJEMEN -->
            <div class="nav-group-label">Manajemen</div>

            <div class="nav-dropdown <?= strpos($currentUrl, '/admin/tenant') !== false ? 'open' : '' ?>">
                <div class="nav-dropdown-toggle" onclick="this.parentElement.classList.toggle('open')">
                    <span class="toggle-left">
                        <i class="fa-solid fa-store"></i> Tenant / UMKM
                    </span>
                    <i class="fa-solid fa-chevron-down toggle-arrow"></i>
                </div>
                <div class="nav-dropdown-menu">
                    <a href="<?= BASE_URL ?>admin/tenant/index.php"
                        class="nav-item <?= ($currentFile == 'index.php' && strpos($currentUrl, '/tenant/') !== false) ? 'active' : '' ?>">
                        <i class="fa-solid fa-user-check"></i> Verifikasi Tenant
                    </a>
                    <a href="<?= BASE_URL ?>admin/tenant/daftar-tenant.php"
                        class="nav-item <?= ($currentFile == 'daftar-tenant.php') ? 'active' : '' ?>">
                        <i class="fa-solid fa-list-check"></i> Daftar Tenant
                    </a>
                    <a href="<?= BASE_URL ?>admin/tenant/tambah-tenant.php"
                        class="nav-item <?= ($currentFile == 'tambah-tenant.php') ? 'active' : '' ?>">
                        <i class="fa-solid fa-circle-plus"></i> Tambah Tenant
                    </a>
                </div>
            </div>

            <div
                class="nav-dropdown <?= (strpos($currentUrl, '/admin/produk') !== false && strpos($currentUrl, 'tenant') === false) ? 'open' : '' ?>">
                <div class="nav-dropdown-toggle" onclick="this.parentElement.classList.toggle('open')">
                    <span class="toggle-left">
                        <i class="fa-solid fa-box-open"></i> Produk
                    </span>
                    <i class="fa-solid fa-chevron-down toggle-arrow"></i>
                </div>
                <div class="nav-dropdown-menu">
                    <a href="<?= BASE_URL ?>admin/produk/index.php"
                        class="nav-item <?= strpos($currentUrl, 'produk/index') !== false ? 'active' : '' ?>">
                        <i class="fa-solid fa-list"></i> Semua Produk
                    </a>
                    <a href="<?= BASE_URL ?>admin/produk/tambah.php"
                        class="nav-item <?= strpos($currentUrl, 'produk/tambah') !== false ? 'active' : '' ?>">
                        <i class="fa-solid fa-plus"></i> Tambah Produk
                    </a>
                    <a href="<?= BASE_URL ?>admin/produk/verifikasi.php"
                        class="nav-item <?= strpos($currentUrl, 'produk/verifikasi') !== false ? 'active' : '' ?>">
                        <i class="fa-solid fa-clipboard-check"></i> Verifikasi Produk
                    </a>
                </div>
            </div>

            <div class="nav-dropdown <?= strpos($currentUrl, '/admin/konten') !== false ? 'open' : '' ?>">
                <div class="nav-dropdown-toggle" onclick="this.parentElement.classList.toggle('open')">
                    <span class="toggle-left">
                        <i class="fa-solid fa-pen-to-square"></i> Edit Konten
                    </span>
                    <i class="fa-solid fa-chevron-down toggle-arrow"></i>
                </div>
                <div class="nav-dropdown-menu">
                    <a href="<?= BASE_URL ?>admin/konten/home.php"
                        class="nav-item <?= strpos($currentUrl, 'konten/home') !== false ? 'active' : '' ?>">
                        <i class="fa-solid fa-house"></i> Beranda
                    </a>
                    <a href="<?= BASE_URL ?>admin/konten/tentang.php"
                        class="nav-item <?= strpos($currentUrl, 'konten/tentang') !== false ? 'active' : '' ?>">
                        <i class="fa-solid fa-circle-info"></i> Tentang Kami
                    </a>
                    <a href="<?= BASE_URL ?>admin/konten/reseller-page.php"
                        class="nav-item <?= strpos($currentUrl, 'konten/reseller-page') !== false ? 'active' : '' ?>">
                        <i class="fa-solid fa-user-plus"></i> Halaman Pendaftaran
                    </a>
                </div>
            </div>

            <!-- TRANSAKSI -->
            <div class="nav-group-label">Transaksi</div>

            <a href="<?= BASE_URL ?>admin/laporan/index.php"
                class="nav-item <?= strpos($currentUrl, '/admin/laporan') !== false ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-line"></i> Laporan Penjualan
            </a>

            <a href="<?= BASE_URL ?>admin/kas/index.php"
                class="nav-item <?= strpos($currentUrl, '/admin/kas') !== false ? 'active' : '' ?>">
                <i class="fa-solid fa-wallet"></i> Kas & Keuangan
            </a>

            <!-- SISTEM -->
            <div class="nav-group-label">Sistem</div>

            <a href="<?= BASE_URL ?>admin/log-activity/index.php"
                class="nav-item <?= strpos($currentUrl, '/admin/log-activity') !== false ? 'active' : '' ?>">
                <i class="fa-solid fa-shield-halved"></i> Log Aktivitas
            </a>

            <a href="<?= BASE_URL ?>admin/ganti-password.php"
                class="nav-item <?= strpos($currentUrl, '/admin/ganti-password') !== false ? 'active' : '' ?>">
                <i class="fa-solid fa-key"></i> Ganti Password
            </a>

        </nav>

        <!-- LOGOUT -->
        <div class="sidebar-footer">
            <a href="javascript:void(0)" onclick="confirmAdminLogout()" class="sidebar-logout">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
            </a>
        </div>

    </aside>

    <script>
    function confirmAdminLogout() {
        Swal.fire({
            title: 'Yakin ingin keluar?',
            text: 'Anda harus login kembali untuk masuk ke sistem.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Keluar!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '<?= BASE_URL ?>auth/logout.php';
            }
        });
    }
    </script>