<?php
// 1. Pastikan path include benar
require_once __DIR__ . '/../../config/database.php';

// 2. Ambil logo dari database (Gunakan variabel $conn dari database.php)
$qLogo    = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='site_logo' LIMIT 1");
$logo     = mysqli_fetch_assoc($qLogo);
$logoPath = $logo['nilai'] ?? null;

$currentPage = $_GET['page'] ?? 'dashboard';
?>

<style>
.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 240px;
    height: 100vh;
    background: #0a6b4e;
    padding: 20px 15px;
    display: flex;
    flex-direction: column;
    z-index: 999;
    overflow-y: auto;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
}

.sidebar::-webkit-scrollbar {
    width: 4px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3);
    border-radius: 4px;
}

.sidebar-logo {
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    padding-bottom: 15px;
}

.sidebar-logo img {
    width: 56px;
    height: 56px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
}

.sidebar-logo h3 {
    color: white;
    font-size: 16px;
    font-weight: 800;
    margin: 0;
}

.sidebar-menu {
    flex: 1;
}

.menu-label {
    font-size: 10px;
    color: rgba(255, 255, 255, 0.5);
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 1px;
    margin: 20px 0 10px 14px;
}

.sidebar a {
    color: #e8f5f0;
    text-decoration: none;
    padding: 12px 14px;
    border-radius: 10px;
    margin-bottom: 6px;
    transition: all 0.25s ease;
    font-size: 14px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 12px;
}

.sidebar a i {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.sidebar a:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #fff;
    transform: translateX(3px);
}

.sidebar a.active {
    background: #fff;
    color: #0a6b4e;
    font-weight: 700;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
}

.sidebar a.active i {
    color: #0a6b4e;
}

/* --- TAMBAHAN CSS UNTUK LOGOUT --- */
.sidebar-footer {
    padding-top: 15px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    margin-top: auto;
    /* Memastikan footer selalu di bawah */
    flex-shrink: 0;
}

.sidebar-logout {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    color: #fca5a5 !important;
    /* Warna merah muda */
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.25s ease;
}

.sidebar-logout i {
    width: 20px;
    text-align: center;
    font-size: 16px;
}

.sidebar-logout:hover {
    background: rgba(239, 68, 68, 0.15) !important;
    color: #ef4444 !important;
    /* Warna merah solid saat di-hover */
    transform: translateX(3px);
}

/* Responsive Mobile */
@media (max-width: 768px) {
    .sidebar {
        width: 70px;
        padding: 20px 10px;
    }

    /* Sembunyikan text saat mobile */
    .sidebar-logo h3,
    .menu-label,
    .sidebar a span,
    .sidebar-logout span {
        display: none;
    }

    .sidebar a,
    .sidebar-logout {
        justify-content: center;
        padding: 12px;
    }

    .sidebar a i,
    .sidebar-logout i {
        margin: 0;
    }
}
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<!-- Pastikan SweetAlert diload agar animasi konfirmasi logout muncul -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="sidebar">
    <div class="sidebar-logo">
        <a href="opening.php" class="logo-wrap" style="display: flex; align-items: center; text-decoration: none;">
            <?php if($logoPath): ?>
            <img src="<?= BASE_URL . ltrim($logoPath, '/') ?>" alt="Logo" class="logo-img">
            <?php endif; ?>

            <div class="logo-text" style="margin-left: 10px; text-align: left;">
                <span class="brand" style="color: white; display: block; font-weight: bold;">ENCAFE</span>
                <span class="brand-sub" style="color: rgba(255,255,255,0.7); font-size: 12px;">UMSURA</span>
            </div>
        </a>
    </div>

    <div class="sidebar-menu">
        <div class="menu-label">Menu Utama</div>
        <a href="opening.php" class="<?= $currentPage == 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>

        <a href="opening.php?page=pelanggan" class="<?= $currentPage == 'pelanggan' ? 'active' : '' ?>">
            <i class="fas fa-users"></i>
            <span>Pelanggan</span>
        </a>

        <a href="opening.php?page=riwayat" class="<?= $currentPage == 'riwayat' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Riwayat Penjualan</span>
        </a>

        <div class="menu-label">Laporan</div>
        <a href="opening.php?page=laporan" class="<?= $currentPage == 'laporan' ? 'active' : '' ?>">
            <i class="fas fa-file-invoice"></i>
            <span>Laporan Harian</span>
        </a>

        <div class="menu-label">Pengaturan</div>
        <a href="opening.php?page=password" class="<?= $currentPage == 'password' ? 'active' : '' ?>">
            <i class="fas fa-key"></i>
            <span>Ganti Password</span>
        </a>
    </div>

    <!-- --- TAMBAHAN FOOTER LOGOUT --- -->
    <div class="sidebar-footer">
        <a href="javascript:void(0)" onclick="confirmLogout()" class="sidebar-logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Keluar</span>
        </a>
    </div>
</div>

<!-- --- SCRIPT KONFIRMASI LOGOUT --- -->
<script>
function confirmLogout() {
    Swal.fire({
        title: 'Yakin ingin keluar?',
        text: 'Anda harus login kembali untuk masuk ke sistem.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626', // Warna merah untuk tombol logout
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Keluar!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Path diarahkan ke auth/logout.php
            window.location.href = '<?= BASE_URL ?>auth/logout.php';
        }
    });
}
</script>