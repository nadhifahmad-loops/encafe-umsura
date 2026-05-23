<?php
// Guard: harus login
if (!isset($_SESSION['tenant_session'])) {
    header("Location: " . BASE_URL . "tenant/auth/login.php");
    exit;
}
$t = $_SESSION['tenant_session'];
$tid = $t['id'];

// Hitung Unread notifications
$notif_count = $conn->query("SELECT COUNT(*) FROM notifikasi_tenant WHERE tenant_id=$tid AND is_read=0")->fetch_row()[0];

// Ambil 5 notifikasi terbaru untuk Dropdown
$notifs_dropdown = $conn->query("SELECT * FROM notifikasi_tenant WHERE tenant_id=$tid ORDER BY tgl_dibuat DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Dashboard' ?> – <?= htmlspecialchars($t['nama_toko']) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
    /* ======================================================
        TENANT DASHBOARD – Design System
    ====================================================== */
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    :root {
        --brand-green: #0a6b4e;
        --brand-green-hover: #085c42;
        --bg-body: #f5f7fa;
        --text-main: #333333;
        --text-muted: #6b7280;
        --sidebar-w: 240px;
        --header-h: 65px;
    }

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 14px;
        color: var(--text-main);
        background: var(--bg-body);
        display: flex;
        min-height: 100vh;
        overflow-x: hidden;
    }

    /* === SIDEBAR === */
    .t-sidebar {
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

    .t-sidebar-brand {
        padding: 20px 15px 15px;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .t-sidebar-brand .logo-row {
        display: flex;
        align-items: center;
        gap: 12px;
        justify-content: center;
        text-decoration: none;
    }

    .t-sidebar-brand .logo-icon {
        width: 36px;
        height: 36px;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 18px;
    }

    .t-sidebar-brand .logo-text {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        line-height: 1.1;
    }

    .t-sidebar-brand .logo-text strong {
        color: #fff;
        font-size: 15px;
        font-weight: 800;
        letter-spacing: 0.5px;
    }

    .t-sidebar-brand .logo-text span {
        color: rgba(255, 255, 255, 0.7);
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 1px;
        margin-top: 2px;
    }

    .t-sidebar-store {
        padding: 15px;
    }

    .t-store-badge {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 10px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .t-store-avatar {
        width: 34px;
        height: 34px;
        background: #ffffff;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 14px;
        color: var(--brand-green);
        flex-shrink: 0;
    }

    .t-store-info {
        flex: 1;
        min-width: 0;
    }

    .t-store-info strong {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: white;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-bottom: 2px;
    }

    .t-store-info span {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 10px;
        color: rgba(255, 255, 255, 0.7);
        font-weight: 600;
    }

    /* Navigation */
    .t-nav {
        flex: 1;
        overflow-y: auto;
        padding: 10px 15px;
    }

    .t-nav::-webkit-scrollbar {
        width: 4px;
    }

    .t-nav::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 10px;
    }

    .t-nav-group-label {
        font-size: 10px;
        color: rgba(255, 255, 255, 0.5);
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 1px;
        margin: 20px 0 10px 14px;
    }

    .t-nav-item {
        color: #e8f5f0;
        text-decoration: none;
        padding: 12px 14px;
        border-radius: 10px;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 14px;
        font-weight: 500;
        transition: 0.25s;
    }

    .t-nav-item i {
        width: 20px;
        text-align: center;
        font-size: 15px;
    }

    .t-nav-item:hover:not(.active) {
        background: rgba(255, 255, 255, 0.1);
        transform: translateX(3px);
        color: #ffffff;
    }

    .t-nav-item.active {
        background: #fff;
        color: var(--brand-green);
        font-weight: 700;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    }

    /* Sidebar Dot Merah untuk Notifikasi */
    .sidebar-dot {
        width: 8px;
        height: 8px;
        background: #ef4444;
        border-radius: 50%;
        margin-left: auto;
        box-shadow: 0 0 0 2px var(--brand-green);
    }

    .t-sidebar-footer {
        padding: 15px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        margin-top: auto;
    }

    .t-logout {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 10px;
        color: #fca5a5;
        text-decoration: none;
        font-weight: 600;
        transition: 0.25s;
    }

    .t-logout i {
        width: 20px;
        text-align: center;
    }

    .t-logout:hover {
        background: rgba(239, 68, 68, 0.15);
        color: #ef4444;
        transform: translateX(3px);
    }

    /* === MAIN CONTENT === */
    .t-main {
        margin-left: var(--sidebar-w);
        flex: 1;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        width: calc(100% - var(--sidebar-w));
    }

    .t-topbar {
        height: var(--header-h);
        background: #ffffff;
        border-bottom: 1px solid #eef0f3;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        position: sticky;
        top: 0;
        z-index: 50;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }

    .mobile-toggle {
        display: none;
        background: none;
        border: none;
        font-size: 20px;
        color: var(--brand-green);
        cursor: pointer;
        padding: 8px;
        margin-right: 12px;
    }

    .t-topbar-left {
        display: flex;
        align-items: center;
    }

    .t-topbar-left h1 {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-main);
        margin-bottom: 2px;
    }

    .t-topbar-left p {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 500;
    }

    .t-topbar-right {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    /* === NOTIFICATION DROPDOWN UI === */
    .notif-dropdown-wrapper {
        position: relative;
    }

    .t-notif-btn {
        position: relative;
        width: 38px;
        height: 38px;
        background: #f5f7fa;
        border: none;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: var(--text-muted);
        font-size: 16px;
        transition: 0.2s;
    }

    .t-notif-btn:hover {
        background: #eef0f3;
        color: var(--brand-green);
    }

    .t-notif-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: #ef4444;
        color: white;
        font-size: 10px;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 20px;
        border: 2px solid white;
        line-height: 1;
    }

    .notif-dropdown {
        position: absolute;
        top: 50px;
        right: 0;
        width: 340px;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        border: 1px solid #eef0f3;
        display: none;
        flex-direction: column;
        z-index: 1000;
        overflow: hidden;
        transform-origin: top right;
        animation: scaleIn 0.2s ease;
    }

    .notif-dropdown.show {
        display: flex;
    }

    @keyframes scaleIn {
        from {
            opacity: 0;
            transform: scale(0.95);
        }

        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    .notif-header {
        padding: 16px 20px;
        border-bottom: 1px solid #eef0f3;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #fafbfc;
    }

    .notif-header h4 {
        margin: 0;
        font-size: 14px;
        font-weight: 800;
        color: #1e293b;
    }

    .mark-read-btn {
        font-size: 12px;
        color: #2563eb;
        background: none;
        border: none;
        cursor: pointer;
        font-weight: 600;
    }

    .mark-read-btn:hover {
        text-decoration: underline;
    }

    .notif-body {
        max-height: 350px;
        overflow-y: auto;
    }

    .notif-item {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        gap: 12px;
        cursor: pointer;
        transition: 0.2s;
        text-decoration: none;
    }

    .notif-item:last-child {
        border-bottom: none;
    }

    .notif-item:hover {
        background: #f8fafc;
    }

    .notif-item.unread {
        background: #eff6ff;
    }

    .notif-item.unread:hover {
        background: #e0f2fe;
    }

    .n-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 14px;
    }

    .n-text {
        flex: 1;
    }

    .n-title {
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 4px;
    }

    .notif-item.unread .n-title {
        font-weight: 700;
    }

    .notif-item.read .n-title {
        font-weight: 600;
    }

    .n-desc {
        font-size: 12px;
        color: #64748b;
        line-height: 1.4;
        margin-bottom: 6px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .n-time {
        font-size: 10px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .n-dot {
        width: 8px;
        height: 8px;
        background: #3b82f6;
        border-radius: 50%;
        margin-top: 4px;
        flex-shrink: 0;
    }

    .notif-footer {
        padding: 12px;
        text-align: center;
        border-top: 1px solid #eef0f3;
        background: #fff;
    }

    .notif-footer a {
        font-size: 13px;
        font-weight: 700;
        color: var(--brand-green);
        text-decoration: none;
        display: block;
    }

    .notif-footer a:hover {
        text-decoration: underline;
    }

    .t-topbar-profile {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        padding: 4px 10px 4px 4px;
        border-radius: 50px;
        transition: 0.2s;
    }

    .t-topbar-profile:hover {
        background: #f5f7fa;
    }

    .t-topbar-avatar {
        width: 34px;
        height: 34px;
        background: var(--brand-green);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
        color: white;
    }

    .t-topbar-name {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-main);
    }

    .t-content {
        padding: 24px;
        flex: 1;
        overflow-y: auto;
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

    @media (max-width: 768px) {
        .t-sidebar {
            transform: translateX(-100%);
        }

        .t-sidebar.open {
            transform: translateX(0);
        }

        .sidebar-overlay.show {
            display: block;
            opacity: 1;
        }

        .t-main {
            margin-left: 0;
            width: 100%;
        }

        .t-topbar {
            padding: 0 16px;
        }

        .mobile-toggle {
            display: block;
        }

        .t-topbar-left h1 {
            font-size: 16px;
        }

        .t-topbar-name {
            display: none;
        }

        .t-content {
            padding: 16px;
        }

        .notif-dropdown {
            width: 300px;
            right: -50px;
        }

        /* Adjust untuk mobile */
    }
    </style>

    <?php if (isset($_SESSION['tenant_alert'])): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: '<?= $_SESSION['tenant_alert']['type'] ?>',
            title: '<?= addslashes($_SESSION['tenant_alert']['message']) ?>',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    });
    </script>
    <?php unset($_SESSION['tenant_alert']); endif; ?>
</head>

<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="t-sidebar" id="tSidebar">
        <div class="t-sidebar-brand">
            <a href="index.php" class="logo-row">
                <div class="logo-icon"><i class="fa-solid fa-store"></i></div>
                <div class="logo-text"><strong>ENCAFE</strong><span>UM SURABAYA</span></div>
            </a>
        </div>
        <div class="t-sidebar-store">
            <div class="t-store-badge">
                <div class="t-store-avatar"><?= strtoupper(substr($t['nama_toko'], 0, 1)) ?></div>
                <div class="t-store-info">
                    <strong><?= htmlspecialchars($t['nama_toko']) ?></strong>
                    <span><i class="fa-solid fa-circle-check"></i> Tenant Aktif</span>
                </div>
            </div>
        </div>

        <nav class="t-nav">
            <div class="t-nav-group-label">Utama</div>
            <a href="index.php" class="t-nav-item <?= ($active_menu ?? '') === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>

            <a href="notifikasi.php" class="t-nav-item <?= ($active_menu ?? '') === 'notifikasi' ? 'active' : '' ?>">
                <i class="fa-solid fa-bell"></i> Notifikasi
                <?php if ($notif_count > 0): ?>
                <span class="sidebar-dot"></span>
                <?php endif; ?>
            </a>

            <div class="t-nav-group-label">Manajemen</div>
            <a href="produk.php" class="t-nav-item <?= ($active_menu ?? '') === 'produk' ? 'active' : '' ?>">
                <i class="fa-solid fa-box-open"></i> Kelola Produk
            </a>
            <a href="tambah-produk.php"
                class="t-nav-item <?= ($active_menu ?? '') === 'tambah-produk' ? 'active' : '' ?>">
                <i class="fa-solid fa-plus"></i> Tambah Produk
            </a>

            <div class="t-nav-group-label">Transaksi</div>
            <a href="penjualan.php" class="t-nav-item <?= ($active_menu ?? '') === 'penjualan' ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-line"></i> Riwayat Penjualan
            </a>
        </nav>

        <div class="t-sidebar-footer">
            <a href="#" onclick="konfirmasiLogout(event, 'auth/logout.php')" class="t-logout">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
            </a>
        </div>
    </aside>

    <div class="t-main">
        <header class="t-topbar">
            <div class="t-topbar-left">
                <button class="mobile-toggle" id="mobileToggle"><i class="fa-solid fa-bars"></i></button>
                <div>
                    <h1><?= $page_title ?? 'Dashboard' ?></h1>
                    <p><?= date('l, d F Y') ?></p>
                </div>
            </div>

            <div class="t-topbar-right">
                <div class="notif-dropdown-wrapper">
                    <button class="t-notif-btn" id="notifToggle">
                        <i class="fa-solid fa-bell"></i>
                        <?php if ($notif_count > 0): ?>
                        <span class="t-notif-badge"><?= $notif_count ?></span>
                        <?php endif; ?>
                    </button>

                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-header">
                            <h4>Notifikasi Baru</h4>
                            <?php if ($notif_count > 0): ?>
                            <button class="mark-read-btn" onclick="tandaiSemuaDibaca()">Tandai dibaca</button>
                            <?php endif; ?>
                        </div>
                        <div class="notif-body">
                            <?php if ($notifs_dropdown->num_rows === 0): ?>
                            <div style="padding: 30px 20px; text-align: center; color: #94a3b8;">
                                <i class="fa-regular fa-bell-slash" style="font-size: 24px; margin-bottom: 10px;"></i>
                                <p style="font-size: 13px;">Belum ada notifikasi.</p>
                            </div>
                            <?php else: ?>
                            <?php 
                                // Warna & Icon Icon berdasarkan tipe notif
                                $n_colors = [
                                    'success' => ['bg'=>'#d1fae5','fg'=>'#059669','icon'=>'fa-check'],
                                    'error'   => ['bg'=>'#fee2e2','fg'=>'#dc2626','icon'=>'fa-xmark'],
                                    'warning' => ['bg'=>'#fef08a','fg'=>'#ca8a04','icon'=>'fa-exclamation'],
                                    'info'    => ['bg'=>'#e0f2fe','fg'=>'#0284c7','icon'=>'fa-info']
                                ];
                                
                                while($n = $notifs_dropdown->fetch_assoc()): 
                                    $is_unread = ($n['is_read'] == 0);
                                    $c = $n_colors[$n['tipe']] ?? $n_colors['info'];
                                    
                                    // Tentukan Link Redirect (Semua diarahkan ke produk.php karena notif kita saat ini tentang produk)
                                    $link = 'produk.php'; 
                                ?>
                            <a href="javascript:void(0)" onclick="bacaDanArahkan(<?= $n['id'] ?>, '<?= $link ?>')"
                                class="notif-item <?= $is_unread ? 'unread' : 'read' ?>">
                                <div class="n-icon" style="background: <?= $c['bg'] ?>; color: <?= $c['fg'] ?>;">
                                    <i class="fa-solid <?= $c['icon'] ?>"></i>
                                </div>
                                <div class="n-text">
                                    <div class="n-title"><?= htmlspecialchars($n['judul']) ?></div>
                                    <div class="n-desc"><?= htmlspecialchars($n['pesan']) ?></div>
                                    <div class="n-time"><i class="fa-regular fa-clock"></i>
                                        <?= date('d M H:i', strtotime($n['tgl_dibuat'])) ?></div>
                                </div>
                                <?php if($is_unread): ?>
                                <div class="n-dot"></div>
                                <?php endif; ?>
                            </a>
                            <?php endwhile; ?>
                            <?php endif; ?>
                        </div>
                        <div class="notif-footer">
                            <a href="notifikasi.php">Lihat Semua Notifikasi &rarr;</a>
                        </div>
                    </div>
                </div>

                <a href="profil.php" class="t-topbar-profile">
                    <div class="t-topbar-avatar"><?= strtoupper(substr($t['nama_toko'], 0, 1)) ?></div>
                    <span class="t-topbar-name">Hi,
                        <?= htmlspecialchars(explode(' ', trim($t['nama_pemilik']))[0]) ?></span>
                </a>
            </div>
        </header>

        <main class="t-content">

            <script>
            // Logika Sidebar Mobile
            document.addEventListener('DOMContentLoaded', function() {
                const sidebar = document.getElementById('tSidebar');
                const overlay = document.getElementById('sidebarOverlay');
                const toggleBtn = document.getElementById('mobileToggle');

                toggleBtn.addEventListener('click', () => {
                    sidebar.classList.add('open');
                    overlay.classList.add('show');
                    document.body.style.overflow = 'hidden';
                });
                overlay.addEventListener('click', () => {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('show');
                    document.body.style.overflow = '';
                });
            });

            // Logika Dropdown Notifikasi
            const notifBtn = document.getElementById('notifToggle');
            const notifDropdown = document.getElementById('notifDropdown');

            notifBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                notifDropdown.classList.toggle('show');
            });

            // Tutup dropdown jika klik di luar
            document.addEventListener('click', function(e) {
                if (!notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) {
                    notifDropdown.classList.remove('show');
                }
            });

            // Fungsi AJAX: Baca 1 Notif lalu Pindah Halaman
            async function bacaDanArahkan(notif_id, url) {
                try {
                    await fetch('aksi/baca-notif.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'id=' + notif_id
                    });
                    window.location.href = url; // Pindah halaman setelah AJAX selesai
                } catch (e) {
                    window.location.href = url; // Tetap pindah walau gagal
                }
            }

            // Fungsi AJAX: Tandai Semua Dibaca
            async function tandaiSemuaDibaca() {
                try {
                    await fetch('aksi/baca-notif.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'action=all'
                    });
                    location.reload(); // Refresh halaman agar badge/dot merah hilang
                } catch (e) {}
            }

            function konfirmasiLogout(event, urlLogout) {
                event.preventDefault(); // Mencegah browser langsung pindah halaman

                Swal.fire({
                    title: 'Yakin ingin keluar?',
                    text: "Anda harus login kembali untuk masuk ke sistem.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626', // Warna merah untuk tombol keluar
                    cancelButtonColor: '#64748b', // Warna abu-abu untuk batal
                    confirmButtonText: 'Ya, Keluar!',
                    cancelButtonText: 'Batal',
                    reverseButtons: true // Menukar posisi tombol agar "Batal" di kiri
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Jika tombol "Ya, Keluar!" diklik, baru arahkan ke file logout.php
                        window.location.href = urlLogout;
                    }
                });
            }
            </script>