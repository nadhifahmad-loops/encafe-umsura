<?php
session_start();
include '../partials/auth.php';

if ($_SESSION['user_session']['role'] !== 'kasir') {
    header("Location: ../auth/login.php");
    exit;
}

include '../config/database.php';

date_default_timezone_set('Asia/Jakarta');

$user_id = $_SESSION['user_session']['id'];
$kasir_name = $_SESSION['user_session']['nama_lengkap'] ?? $_SESSION['user_session']['username'];
$isGrosir = ($_SESSION['jenis_penjualan'] ?? 'normal') === 'grosir';

// Handle jenis penjualan change
if (isset($_GET['jenis'])) {
    $_SESSION['jenis_penjualan'] = $_GET['jenis'] === 'grosir' ? 'grosir' : 'normal';
    $isGrosir = $_SESSION['jenis_penjualan'] === 'grosir';
    if ($_SESSION['jenis_penjualan'] === 'normal') {
        unset($_SESSION['reseller_aktif']);
    }
}

// Handle reset reseller (Semua Reseller selected)
if (isset($_GET['reset_reseller']) && $_GET['reset_reseller'] == 1) {
    unset($_SESSION['reseller_aktif']);
}

// Handle reseller change
if (isset($_GET['reseller']) && $isGrosir) {
    $reseller_id = (int)$_GET['reseller'];
    $res_query = mysqli_query($conn, "SELECT id, nama_lengkap FROM reseller WHERE id = $reseller_id AND status = 'disetujui' LIMIT 1");
    if ($res_query && mysqli_num_rows($res_query) > 0) {
        $res_data = mysqli_fetch_assoc($res_query);
        $_SESSION['reseller_aktif'] = $res_data;
    }
}

// Helper function untuk harga
function calculateHarga($p, $isGrosir) {
    $harga_final = $p['harga_jual'];
    if ($isGrosir && ($p['harga_reseller'] ?? 0)) {
        $harga_final = $p['harga_reseller'];
    }
    return $harga_final;
}

// Display harga info
function displayHargaInfo($p, $isGrosir) {
    if ($isGrosir && ($p['harga_reseller'] ?? 0)) {
        return '<small style="color: #0a6b4e; font-weight: 600; display: block; margin-bottom: 4px;">
                    <i class="fas fa-user"></i> Harga Reseller
                </small>';
    }
    return '';
}

// Ambil data - FAVORIT berdasarkan history penjualan yang sudah PAID
if ($isGrosir) {
    $favorit = mysqli_query($conn, "
        SELECT p.*, SUM(td.qty) as total_qty
        FROM produk p
        INNER JOIN transaksi_detail td ON p.id = td.produk_id
        INNER JOIN transaksi t ON td.transaksi_id = t.id
        WHERE p.is_aktif = 1 AND p.bisa_reseller = 1 AND t.status = 'paid' AND t.tipe_pembeli = 'reseller'
        GROUP BY p.id ORDER BY total_qty DESC LIMIT 20
    ");

    if (isset($_SESSION['reseller_aktif']['id'])) {
        $reseller_id = $_SESSION['reseller_aktif']['id'];
        $produk = mysqli_query($conn, "
            SELECT p.* FROM produk p
            INNER JOIN reseller_produk rp ON p.id = rp.produk_id
            WHERE p.is_aktif = 1 AND rp.reseller_id = $reseller_id
            ORDER BY p.nama_produk ASC
        ");
    } else {
        $produk = mysqli_query($conn, "SELECT * FROM produk WHERE is_aktif = 1 AND bisa_reseller = 1 ORDER BY nama_produk ASC");
    }
} else {
    $favorit = mysqli_query($conn, "
        SELECT p.*, SUM(td.qty) as total_qty
        FROM produk p
        INNER JOIN transaksi_detail td ON p.id = td.produk_id
        INNER JOIN transaksi t ON td.transaksi_id = t.id
        WHERE p.is_aktif = 1 AND t.status = 'paid' AND t.tipe_pembeli = 'umkm'
        GROUP BY p.id ORDER BY total_qty DESC LIMIT 20
    ");
    $produk = mysqli_query($conn, "SELECT * FROM produk WHERE is_aktif = 1 ORDER BY nama_produk ASC");
}

// Data Kategori
if ($isGrosir && isset($_SESSION['reseller_aktif']['id'])) {
    $reseller_id = $_SESSION['reseller_aktif']['id'];
    $kategoriQuery = mysqli_query($conn, "
        SELECT k.id, k.nama_kategori, COUNT(p.id) AS total_produk FROM kategori k
        LEFT JOIN produk p ON p.kategori_id = k.id AND p.is_aktif = 1
        LEFT JOIN reseller_produk rp ON p.id = rp.produk_id AND rp.reseller_id = $reseller_id
        WHERE rp.produk_id IS NOT NULL GROUP BY k.id, k.nama_kategori ORDER BY k.nama_kategori ASC
    ");
    $tanpaKategori = mysqli_query($conn, "SELECT 0 AS id, 'Tanpa Kategori' AS nama_kategori, COUNT(p.id) AS total_produk FROM produk p INNER JOIN reseller_produk rp ON p.id = rp.produk_id WHERE p.kategori_id IS NULL AND p.is_aktif = 1 AND rp.reseller_id = $reseller_id");
} else if ($isGrosir) {
    $kategoriQuery = mysqli_query($conn, "
        SELECT k.id, k.nama_kategori, COUNT(p.id) AS total_produk FROM kategori k
        LEFT JOIN produk p ON p.kategori_id = k.id AND p.is_aktif = 1 AND p.bisa_reseller = 1
        GROUP BY k.id, k.nama_kategori ORDER BY k.nama_kategori ASC
    ");
    $tanpaKategori = mysqli_query($conn, "SELECT 0 AS id, 'Tanpa Kategori' AS nama_kategori, COUNT(id) AS total_produk FROM produk WHERE kategori_id IS NULL AND is_aktif = 1 AND bisa_reseller = 1");
} else {
    $kategoriQuery = mysqli_query($conn, "
        SELECT k.id, k.nama_kategori, COUNT(p.id) AS total_produk FROM kategori k
        LEFT JOIN produk p ON p.kategori_id = k.id AND p.is_aktif = 1
        GROUP BY k.id, k.nama_kategori ORDER BY k.nama_kategori ASC
    ");
    $tanpaKategori = mysqli_query($conn, "SELECT 0 AS id, 'Tanpa Kategori' AS nama_kategori, COUNT(id) AS total_produk FROM produk WHERE kategori_id IS NULL AND is_aktif = 1");
}

$selected_kategori = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
$reseller = mysqli_query($conn, "SELECT id, nama_lengkap FROM reseller WHERE status = 'disetujui' ORDER BY nama_lengkap ASC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - ENCAFE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        background: #f5f7fa;
        height: 100vh;
        overflow: hidden;
    }

    .dashboard {
        display: flex;
        flex-direction: column;
        height: 100vh;
    }

    .dashboard-header {
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
        padding: 15px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        flex-shrink: 0;
        z-index: 100;
    }

    .header-left h2 {
        font-size: 24px;
        margin: 0;
    }

    .header-left small {
        display: block;
        opacity: 0.9;
        font-size: 12px;
    }

    .header-right {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .dropdown-wrapper {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .dropdown-group {
        background: rgba(255, 255, 255, 0.15);
        padding: 8px 12px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: all 0.2s ease-in-out;
        cursor: pointer;
    }

    .dropdown-group:hover {
        background: rgba(255, 255, 255, 0.25);
    }

    .dropdown-group select {
        background: transparent;
        color: white;
        border: none;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        outline: none;
        appearance: none;
        -webkit-appearance: none;
        padding-right: 15px;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white' width='18px' height='18px'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right center;
    }

    .dropdown-group select option {
        background-color: #0a6b4e;
        color: #f0f0f0;
        padding: 15px;
        font-weight: 500;
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-back {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .btn-back:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    /* TAB NAVIGATION */
    .tab-navigation {
        display: flex;
        border-bottom: 2px solid #e0e0e0;
        background: white;
        padding: 0 30px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        flex-shrink: 0;
        position: sticky;
        top: 0;
        z-index: 90;
    }

    .tab-button {
        flex: 1;
        max-width: 150px;
        padding: 16px 20px;
        background: none;
        border: none;
        font-size: 15px;
        font-weight: 600;
        color: #666;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
        white-space: nowrap;
    }

    .tab-button:hover {
        color: #0a6b4e;
    }

    .tab-button.active {
        color: #0a6b4e;
        border-bottom-color: #0a6b4e;
    }

    /* CONTENT */
    .dashboard-content {
        flex: 1;
        overflow-y: auto;
        background: #f5f7fa;
    }

    .tab-content {
        display: none;
        padding: 25px 30px 100px 30px;
        animation: fadeIn 0.3s ease;
    }

    .tab-content.active {
        display: block;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    /* SEARCH */
    .search-section {
        margin-bottom: 30px;
    }

    .search-input {
        width: 100%;
        max-width: 400px;
        padding: 12px 16px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .search-input:focus {
        outline: none;
        border-color: #0a6b4e;
        box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
    }

    /* KATEGORI GRID */
    .kategori-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
        position: sticky;
        top: 0;
        background: #f5f7fa;
        padding: 10px 0;
        z-index: 10;
        border-bottom: 1px solid #ddd;
    }

    .kategori-card {
        background: white;
        padding: 20px;
        text-align: center;
        border-radius: 10px;
        cursor: pointer;
        border: 2px solid #e0e0e0;
        transition: all 0.3s;
        font-weight: 600;
        color: #333;
        font-size: 14px;
    }

    .kategori-card:hover,
    .kategori-card.active {
        background: #0a6b4e;
        color: white;
        border-color: #0a6b4e;
    }

    /* PRODUK GRID */
    .produk-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 20px;
    }

    .produk-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        transition: all 0.3s;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        border: 1.5px solid transparent;
    }

    .produk-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        border-color: #0a6b4e;
    }

    .produk-image {
        width: 100%;
        height: 180px;
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        color: #cbd5e1;
        overflow: hidden;
    }

    .produk-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .produk-info {
        padding: 16px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .produk-nama {
        font-size: 14px;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 8px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.4;
    }

    .produk-stok {
        font-size: 12px;
        color: #94a3b8;
        margin-bottom: 4px;
        font-weight: 600;
    }

    .produk-stok.warning {
        color: #f59e0b;
    }

    .produk-stok.danger {
        color: #ef4444;
    }

    .produk-harga {
        font-weight: 800;
        color: #0a6b4e;
        margin-top: auto;
        margin-bottom: 4px;
    }

    .reseller-badge {
        color: #0a6b4e;
        font-weight: 700;
        font-size: 10px;
        display: inline-block;
        margin-bottom: 8px;
        background: #e8f5e9;
        padding: 3px 8px;
        border-radius: 6px;
        text-transform: uppercase;
        border: 1px solid #c8e6c9;
    }

    /* produk-row: layout list di tab Kategori (AJAX HTML mode) */
    .produk-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
        background: #fff;
        transition: background .15s, border-color .15s;
        margin-bottom: 6px;
    }
    .produk-row:hover { background: #f8fafc; border-color: #cbd5e1; }
    .produk-row.has-varian:hover { border-color: #3b82f6; background: #eff6ff; }
    .produk-row-img {
        width: 52px; height: 52px;
        border-radius: 8px; overflow: hidden; flex-shrink: 0;
        background: #f1f5f9; display: flex;
        align-items: center; justify-content: center;
        color: #cbd5e1; font-size: 20px;
    }
    .produk-row-img img { width: 100%; height: 100%; object-fit: cover; }
    .produk-row-info { flex: 1; min-width: 0; }
    .produk-row-info .produk-nama {
        font-size: 13px; font-weight: 600; color: #1a1a1a;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        margin-bottom: 3px;
    }
    .produk-row-info .produk-stok { font-size: 11px; color: #94a3b8; font-weight: 600; margin-bottom: 2px; }
    .produk-row-info .produk-stok.warning { color: #f59e0b; }
    .produk-row-info .produk-stok.danger  { color: #ef4444; }
    .produk-row-info .produk-harga { font-weight: 800; color: #0a6b4e; font-size: 13px; line-height: 1.3; }
    .produk-row.has-varian .produk-harga strong { color: #2563eb; }
    .badge-varian {
        display: inline-block; background: #eff6ff; color: #2563eb;
        font-size: 9px; font-weight: 700; border-radius: 4px;
        padding: 1px 5px; margin-left: 4px; vertical-align: middle;
        border: 1px solid #bfdbfe; text-transform: uppercase; letter-spacing: .3px;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #94a3b8;
        grid-column: 1 / -1;
    }

    .empty-state i {
        font-size: 64px;
        color: #cbd5e1;
        margin-bottom: 20px;
    }

    .cart-button {
        position: relative;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 10px 20px;
        border-radius: 8px;
        font-size: 18px;
        cursor: pointer;
        transition: all 0.3s;
    }

    .cart-button:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateY(-2px);
    }

    .cart-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #ef4444;
        color: white;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        border: 2px solid #0a6b4e;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    }

    /* CUSTOM TAB */
    .custom-form {
        background: white;
        padding: 30px;
        border-radius: 12px;
        max-width: 500px;
        margin: 0 auto;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #666;
        margin-bottom: 8px;
        text-transform: uppercase;
    }

    .form-group input {
        width: 100%;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 14px;
        font-family: inherit;
        transition: all 0.3s;
    }

    .form-group input:focus {
        outline: none;
        border-color: #0a6b4e;
        box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
    }

    .form-group button {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .form-group button:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(10, 107, 78, 0.3);
    }

    @media (max-width: 768px) {
        .dashboard-header {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }

        .header-right {
            justify-content: center;
            width: 100%;
        }

        .tab-navigation {
            padding: 0 15px;
            overflow-x: auto;
        }

        .tab-button {
            max-width: none;
        }

        .produk-grid {
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 12px;
        }

        .tab-content {
            padding: 20px;
        }
    }
    </style>
</head>

<body>
    <div class="dashboard">
        <!-- HEADER -->
        <div class="dashboard-header">
            <div class="header-left">
                <div>
                    <h2>Dashboard Kasir</h2>
                    <small><?= htmlspecialchars($kasir_name) ?> | <?= date('l, d F Y') ?></small>
                </div>
            </div>
            <div class="header-right">
                <div class="dropdown-wrapper">
                    <?php if ($isGrosir): ?>
                    <div class="dropdown-group">
                        <i class="fas fa-user"></i>
                        <select id="resellerSelect" onchange="changeReseller()">
                            <option value="" <?= !isset($_SESSION['reseller_aktif']['id']) ? 'selected' : '' ?>>Semua
                                Reseller</option>
                            <?php 
                            $reseller2 = mysqli_query($conn, "SELECT id, nama_lengkap FROM reseller WHERE status = 'disetujui' ORDER BY nama_lengkap ASC");
                            while ($r = mysqli_fetch_assoc($reseller2)): 
                                $isSelected = ($_SESSION['reseller_aktif']['id'] ?? null) == $r['id'];
                            ?>
                            <option value="<?= $r['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['nama_lengkap']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                <!-- ID diubah ke cartButton agar JS update badge bekerja -->
                <button class="cart-button" onclick="goToCart()" id="cartButton">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cartBadge">0</span>
                </button>
                <a href="opening.php" class="btn btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <!-- TAB NAVIGATION -->
        <div class="tab-navigation">
            <button class="tab-button active" onclick="switchTab(event, 'favorit')"><i class="fas fa-fire"></i> Paling
                Laris</button>
            <button class="tab-button" onclick="switchTab(event, 'kategori')"><i class="fas fa-th"></i>
                Kategori</button>
            <button class="tab-button" onclick="switchTab(event, 'produk')"><i class="fas fa-box"></i> Semua
                Produk</button>
            <button class="tab-button" onclick="switchTab(event, 'custom')"><i class="fas fa-plus-circle"></i>
                Custom</button>
        </div>

        <!-- CONTENT -->
        <div class="dashboard-content">

            <!-- TAB FAVORIT -->
            <div id="favorit" class="tab-content active">
                <div class="search-section">
                    <input type="text" class="search-input" id="searchFavorit" placeholder="Cari produk laris...">
                </div>
                <div class="produk-grid" id="produkFavorit">
                    <?php
                    if (mysqli_num_rows($favorit) > 0) {
                        while ($p = mysqli_fetch_assoc($favorit)) {
                            $hasVarianMode = (isset($p['has_varian']) && $p['has_varian'] == 1);
                            $harga_final = calculateHarga($p, $isGrosir);
                            $harga_min = $harga_final;
                            $harga_max = $harga_final;

                            if ($hasVarianMode) {
                                $qRange = mysqli_query($conn, "SELECT MIN(harga_jual) as min_h, MAX(harga_jual) as max_h FROM produk_varian WHERE produk_id = {$p['id']} AND is_aktif = 1");
                                if ($rRange = mysqli_fetch_assoc($qRange)) {
                                    $harga_min = $rRange['min_h'] ? (int)$rRange['min_h'] : $harga_final;
                                    $harga_max = $rRange['max_h'] ? (int)$rRange['max_h'] : $harga_final;
                                    $harga_final = $harga_min;
                                }
                            }

                            $onclickAction = $hasVarianMode 
                                ? "openVarianModal({$p['id']}, '".addslashes($p['nama_produk'])."')" 
                                : "langsungTambahKeCart({$p['id']}, '".addslashes($p['nama_produk'])."', {$harga_final}, {$p['stok']})";
                            
                            $stok_status = $p['stok'] > 0 ? ($p['stok'] <= 5 ? 'Stok: ' . $p['stok'] . ' (Menipis)' : 'Stok: ' . $p['stok']) : 'STOK HABIS';
                            if ($hasVarianMode) $stok_status = 'Pilih Ukuran/Rasa';
                            $stok_class = ($p['stok'] <= 0 && !$hasVarianMode) ? 'danger' : ($p['stok'] <= 5 && !$hasVarianMode ? 'warning' : '');
                            
                            $img = !empty($p['foto']) ? '../assets/img/produk/' . $p['foto'] : null;
                    ?>
                    <div class="produk-card" data-nama="<?= strtolower($p['nama_produk']) ?>" data-id="<?= $p['id'] ?>"
                        onclick="<?= $onclickAction ?>">
                        <div class="produk-image">
                            <?php if ($img && file_exists($img)): ?><img src="<?= $img ?>"
                                alt="<?= htmlspecialchars($p['nama_produk']) ?>"><?php else: ?><i
                                class="fas fa-image"></i><?php endif; ?>
                        </div>
                        <div class="produk-info">
                            <div class="produk-nama">
                                <?= htmlspecialchars($p['nama_produk']) ?>
                                <?php if ($hasVarianMode): ?>
                                <span
                                    style="display:inline-block; font-size:9px; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:2px 6px; border-radius:12px; margin-left:4px; font-weight:800; vertical-align:middle;">VARIAN</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($isGrosir && ($p['harga_reseller'] ?? 0) > 0 && !$hasVarianMode): ?>
                            <div class="reseller-badge"><i class="fas fa-tag"></i> Harga Reseller</div>
                            <?php endif; ?>
                            <div class="produk-stok <?= $stok_class ?>"><i class="fas fa-box"></i> <?= $stok_status ?>
                            </div>
                            <div class="produk-harga"
                                style="font-size: <?= ($hasVarianMode && $harga_min != $harga_max) ? '15px' : '18px' ?>;">
                                <?php if ($hasVarianMode && $harga_min != $harga_max): ?>
                                Rp <?= number_format($harga_min, 0, ',', '.') ?> -
                                <?= number_format($harga_max, 0, ',', '.') ?>
                                <?php else: ?>
                                Rp <?= number_format($harga_final, 0, ',', '.') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php }} else { ?>
                    <div class="empty-state"><i class="fas fa-inbox"></i>
                        <p>Tidak ada produk paling laris</p>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <!-- TAB KATEGORI -->
            <div id="kategori" class="tab-content">
                <div class="kategori-grid" id="kategoriGrid">
                    <?php $tk = mysqli_fetch_assoc($tanpaKategori); $isDefaultKategori = ($selected_kategori === 0); ?>
                    <div class="kategori-card <?= $isDefaultKategori ? 'active' : '' ?>" data-kategori-id="0"
                        onclick="selectKategori(0, this, 'Tanpa Kategori')">
                        <i class="fas fa-tag"></i><br><?= $tk['nama_kategori'] ?>
                    </div>
                    <?php while($k = mysqli_fetch_assoc($kategoriQuery)) { $isKategoriSelected = ($selected_kategori === (int)$k['id']); ?>
                    <div class="kategori-card <?= $isKategoriSelected ? 'active' : '' ?>"
                        data-kategori-id="<?= $k['id'] ?>"
                        onclick="selectKategori(<?= $k['id'] ?>, this, '<?= addslashes($k['nama_kategori']) ?>')">
                        <i class="fas fa-th"></i><br><?= htmlspecialchars($k['nama_kategori']) ?>
                    </div>
                    <?php } ?>
                </div>
                <div class="search-section"><input type="text" class="search-input" id="searchKategori"
                        placeholder="Cari dalam kategori..."></div>
                <div class="produk-grid" id="produkKategori"></div>
            </div>

            <!-- TAB SEMUA PRODUK -->
            <div id="produk" class="tab-content">
                <div class="search-section"><input type="text" class="search-input" id="searchProduk"
                        placeholder="Cari semua produk..."></div>
                <div class="produk-grid" id="produkAll">
                    <?php
                    if (mysqli_num_rows($produk) > 0) {
                        while ($p = mysqli_fetch_assoc($produk)) {
                            $hasVarianMode = (isset($p['has_varian']) && $p['has_varian'] == 1);
                            $harga_final = calculateHarga($p, $isGrosir);
                            $harga_min = $harga_final;
                            $harga_max = $harga_final;

                            if ($hasVarianMode) {
                                $qRange = mysqli_query($conn, "SELECT MIN(harga_jual) as min_h, MAX(harga_jual) as max_h FROM produk_varian WHERE produk_id = {$p['id']} AND is_aktif = 1");
                                if ($rRange = mysqli_fetch_assoc($qRange)) {
                                    $harga_min = $rRange['min_h'] ? (int)$rRange['min_h'] : $harga_final;
                                    $harga_max = $rRange['max_h'] ? (int)$rRange['max_h'] : $harga_final;
                                    $harga_final = $harga_min;
                                }
                            }

                            $onclickAction = $hasVarianMode 
                                ? "openVarianModal({$p['id']}, '".addslashes($p['nama_produk'])."')" 
                                : "langsungTambahKeCart({$p['id']}, '".addslashes($p['nama_produk'])."', {$harga_final}, {$p['stok']})";
                            
                            $stok_status = $p['stok'] > 0 ? ($p['stok'] <= 5 ? 'Stok: ' . $p['stok'] . ' (Menipis)' : 'Stok: ' . $p['stok']) : 'STOK HABIS';
                            if ($hasVarianMode) $stok_status = 'Pilih Ukuran/Rasa';
                            $stok_class = ($p['stok'] <= 0 && !$hasVarianMode) ? 'danger' : ($p['stok'] <= 5 && !$hasVarianMode ? 'warning' : '');
                            
                            $img = !empty($p['foto']) ? '../assets/img/produk/' . $p['foto'] : null;
                    ?>
                    <div class="produk-card" data-nama="<?= strtolower($p['nama_produk']) ?>" data-id="<?= $p['id'] ?>"
                        onclick="<?= $onclickAction ?>">
                        <div class="produk-image">
                            <?php if ($img && file_exists($img)): ?><img src="<?= $img ?>"
                                alt="<?= htmlspecialchars($p['nama_produk']) ?>"><?php else: ?><i
                                class="fas fa-image"></i><?php endif; ?>
                        </div>
                        <div class="produk-info">
                            <div class="produk-nama">
                                <?= htmlspecialchars($p['nama_produk']) ?>
                                <?php if ($hasVarianMode): ?>
                                <span
                                    style="display:inline-block; font-size:9px; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:2px 6px; border-radius:12px; margin-left:4px; font-weight:800; vertical-align:middle;">VARIAN</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($isGrosir && ($p['harga_reseller'] ?? 0) > 0 && !$hasVarianMode): ?>
                            <div class="reseller-badge"><i class="fas fa-tag"></i> Harga Reseller</div>
                            <?php endif; ?>
                            <div class="produk-stok <?= $stok_class ?>"><i class="fas fa-box"></i> <?= $stok_status ?>
                            </div>
                            <div class="produk-harga"
                                style="font-size: <?= ($hasVarianMode && $harga_min != $harga_max) ? '15px' : '18px' ?>;">
                                <?php if ($hasVarianMode && $harga_min != $harga_max): ?>
                                Rp <?= number_format($harga_min, 0, ',', '.') ?> -
                                <?= number_format($harga_max, 0, ',', '.') ?>
                                <?php else: ?>
                                Rp <?= number_format($harga_final, 0, ',', '.') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php }} else { ?>
                    <div class="empty-state"><i class="fas fa-inbox"></i>
                        <p>Tidak ada produk yang tersedia</p>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <!-- TAB CUSTOM -->
            <div id="custom" class="tab-content">
                <div class="custom-form">
                    <h3 style="text-align: center; margin-bottom: 30px; color: #333;"><i class="fas fa-plus-circle"></i>
                        Tambah Item Custom</h3>
                    <div class="form-group">
                        <label>Nama Item</label>
                        <input type="text" id="customNama" placeholder="Contoh: Servis, Konsultasi, dll..."
                            maxlength="100">
                    </div>
                    <div class="form-group">
                        <label>Harga (Rp)</label>
                        <input type="number" id="customHarga" placeholder="Masukkan harga..." min="0" max="999999999">
                    </div>
                    <div class="form-group">
                        <label>Jumlah</label>
                        <input type="number" id="customQty" placeholder="Jumlah item" min="1" value="1" max="999">
                    </div>
                    <div class="form-group">
                        <button onclick="tambahCustom()" style="margin-bottom: 15px;"><i class="fas fa-plus"></i> Tambah
                            ke Keranjang</button>
                        <button onclick="clearCustomForm()" style="background: #f0f0f0; color: #666;"><i
                                class="fas fa-times"></i> Bersihkan</button>
                    </div>
                    <div
                        style="margin-top: 20px; padding: 15px; background: #f5f7fa; border-radius: 8px; font-size: 13px; color: #666;">
                        <i class="fas fa-info-circle"></i> Gunakan untuk item yang tidak ada di daftar produk
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Panggil File Modal Varian -->
    <?php include '_modal_varian.php'; ?>

    <script>
    var cart = [];
    try {
        const savedCart = localStorage.getItem('pos_cart');
        cart = savedCart ? JSON.parse(savedCart) : [];
    } catch (e) {
        localStorage.removeItem('pos_cart');
        cart = [];
    }

    var selectedKategoriId = 0;

    document.addEventListener('DOMContentLoaded', () => {
        const kategoriDefault = document.querySelector('[data-kategori-id="0"]');
        if (kategoriDefault) selectKategori(0, kategoriDefault, 'Tanpa Kategori');
        updateCartBadge();
    });

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 1000,
        timerProgressBar: true
    });

    function updateCartBadge() {
        const badge = document.getElementById('cartBadge');
        const total = cart.reduce((s, i) => s + i.qty, 0);
        badge.textContent = total;
        badge.style.display = total > 0 ? 'flex' : 'none';

        // Animasi pop cart
        const btn = document.getElementById('cartButton');
        if (btn) {
            btn.style.transform = 'scale(1.1)';
            setTimeout(() => btn.style.transform = 'scale(1)', 200);
        }
    }

    // FUNGSI UTAMA TAMBAH KE KERANJANG (Mendukung Varian + Qty + Catatan)
    // Parameter:
    //   id         - produk_id
    //   nama       - nama tampilan (sudah include nama varian jika ada)
    //   harga      - harga satuan
    //   stok       - stok tersedia
    //   varian_id  - (opsional) ID varian yang dipilih
    //   nama_varian- (opsional) Nama varian untuk disimpan ke DB
    //   catatan    - (opsional) Catatan item
    //   qty        - (opsional) Jumlah yang ditambahkan, default 1
    function langsungTambahKeCart(id, nama, harga, stok, varian_id = null, nama_varian = null, catatan = '', qty = 1) {
        if (stok <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Stok Habis',
                text: 'Produk/Varian ini tidak tersedia',
                confirmButtonColor: '#0a6b4e'
            });
            return;
        }

        qty = parseInt(qty) || 1;

        // Untuk produk varian, cart key unik berdasarkan id + varian_id
        const index = cart.findIndex(i => i.id === id && i.varian_id === varian_id);
        let currentQtyInCart = index !== -1 ? cart[index].qty : 0;

        if (currentQtyInCart + qty > stok) {
            Swal.fire({
                icon: 'error',
                title: 'Stok Tidak Cukup',
                text: `Di keranjang sudah ada ${currentQtyInCart}, sisa stok hanya ${stok}`,
                confirmButtonColor: '#0a6b4e'
            });
            return;
        }

        if (index !== -1) {
            // Update qty existing item
            cart[index].qty += qty;
            // Update catatan jika diisi (catatan terbaru menang)
            if (catatan) cart[index].catatan = catatan;
        } else {
            const itemData = {
                id        : id,
                varian_id : varian_id,
                nama_varian: nama_varian,
                nama      : nama,
                harga     : harga,
                qty       : qty,
                stok      : stok,
                catatan   : catatan || '',
                jenis     : '<?= $isGrosir ? "grosir" : "normal" ?>'
            };
            <?php if ($isGrosir && isset($_SESSION['reseller_aktif']['id'])): ?>
            itemData.reseller_id   = <?= $_SESSION['reseller_aktif']['id'] ?>;
            itemData.reseller_nama = '<?= addslashes($_SESSION['reseller_aktif']['nama_lengkap']) ?>';
            <?php endif; ?>
            cart.push(itemData);
        }

        localStorage.setItem('pos_cart', JSON.stringify(cart));
        updateCartBadge();
        Toast.fire({
            icon : 'success',
            title: `+${qty} ${nama}`
        });
    }

    function goToCart() {
        if (!cart.length) {
            Swal.fire({
                icon: 'info',
                title: 'Keranjang kosong',
                text: 'Tambahkan produk terlebih dahulu',
                confirmButtonColor: '#0a6b4e'
            });
            return;
        }
        window.location.href = 'nota.php'; // Atau halaman checkout kasir kamu
    }

    function changeReseller() {
        const reseller = document.getElementById('resellerSelect').value;
        location.href = reseller ? 'transaksi.php?reseller=' + reseller : 'transaksi.php?reset_reseller=1';
    }

    function switchTab(e, tab) {
        e.preventDefault();
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('active'));
        document.getElementById(tab).classList.add('active');
        e.currentTarget.classList.add('active');
        if (tab === 'kategori' && selectedKategoriId === 0) {
            const def = document.querySelector('[data-kategori-id="0"]');
            if (def) selectKategori(0, def, 'Tanpa Kategori');
        }
    }

    function filterCards(gridId, keyword) {
        const k = keyword.toLowerCase();
        document.querySelectorAll(`#${gridId} .produk-card`).forEach(card => {
            card.style.display = card.dataset.nama.includes(k) ? 'flex' : 'none';
        });
    }

    const searchGrids = {
        'searchFavorit': 'produkFavorit',
        'searchKategori': 'produkKategori',
        'searchProduk': 'produkAll'
    };
    for (const [inputId, gridId] of Object.entries(searchGrids)) {
        const el = document.getElementById(inputId);
        if (el) el.addEventListener('input', e => filterCards(gridId, e.target.value));
    }

    function selectKategori(id, el, nama) {
        selectedKategoriId = id;
        document.querySelectorAll('.kategori-card').forEach(k => k.classList.remove('active'));
        el.classList.add('active');

        const fd = new FormData();
        fd.append('kategori_id', id);

        fetch('ajax/get_produk_kategori.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.text())
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    renderProdukKategori(data);
                } catch {
                    console.error('JSON ERROR:', text);
                }
            });
    }

    function renderProdukKategori(data) {
        const grid = document.getElementById('produkKategori');
        if (!data || !data.length) {
            grid.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>Tidak ada produk</p></div>';
            return;
        }

        grid.innerHTML = data.map(p => {
            const hasVarian = p.has_varian == 1;
            let hMin = p.harga_min ? parseInt(p.harga_min) : p.harga_aktif;
            let hMax = p.harga_max ? parseInt(p.harga_max) : p.harga_aktif;
            let hargaTampil = `Rp ${new Intl.NumberFormat('id-ID').format(p.harga_aktif)}`;
            let fontSz = '18px';

            if (hasVarian && hMin !== hMax) {
                hargaTampil =
                    `Rp ${new Intl.NumberFormat('id-ID').format(hMin)} - ${new Intl.NumberFormat('id-ID').format(hMax)}`;
                fontSz = '15px';
            } else if (hasVarian) {
                hargaTampil = `Rp ${new Intl.NumberFormat('id-ID').format(hMin)}`;
            }

            // ─── FOTO: pakai onerror fallback ke icon, tidak andalkan file_exists di JS ───
            const imgSrc  = p.foto ? `../assets/img/produk/${p.foto}` : '';
            const imgHTML = imgSrc
                ? `<img src="${imgSrc}" alt="${p.nama_produk.replace(/"/g,'&quot;')}"
                       onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                   <i class="fas fa-image" style="display:none;"></i>`
                : `<i class="fas fa-image"></i>`;

            const badgeHTML = (p.pakai_harga_reseller && !hasVarian) ?
                `<div class="reseller-badge"><i class="fas fa-tag"></i> Harga Reseller</div>` : '';
            const varBadge = hasVarian ?
                `<span style="display:inline-block; font-size:9px; background:#eff6ff; color:#2563eb; padding:2px 6px; border-radius:12px; margin-left:4px; font-weight:800; border:1px solid #bfdbfe; vertical-align:middle;">VARIAN</span>` :
                '';

            const onclickStr = hasVarian ?
                `openVarianModal(${p.id}, '${p.nama_produk.replace(/'/g,"\\'")}')` :
                `langsungTambahKeCart(${p.id}, '${p.nama_produk.replace(/'/g,"\\'")}', ${p.harga_aktif}, ${p.stok}, null, null, '', 1)`;

            let stokTeks = 'Pilih Ukuran/Rasa';
            let stokClass = '';
            if (!hasVarian) {
                if (p.stok <= 0) {
                    stokTeks = 'STOK HABIS';
                    stokClass = 'danger';
                } else if (p.stok <= 5) {
                    stokTeks = `Stok: ${p.stok} (Menipis)`;
                    stokClass = 'warning';
                } else {
                    stokTeks = `Stok: ${p.stok}`;
                }
            }

            return `
            <div class="produk-card" data-nama="${p.nama_produk.toLowerCase()}" onclick="${onclickStr}">
                <div class="produk-image">${imgHTML}</div>
                <div class="produk-info">
                    <div class="produk-nama">${p.nama_produk} ${varBadge}</div>
                    ${badgeHTML}
                    <div class="produk-stok ${stokClass}"><i class="fas fa-box"></i> ${stokTeks}</div>
                    <div class="produk-harga" style="font-size: ${fontSz};">${hargaTampil}</div>
                </div>
            </div>`;
        }).join('');
    }

    /* FUNGSI UNTUK TAB CUSTOM */
    function tambahCustom() {
        const nama = document.getElementById('customNama').value.trim();
        const harga = parseInt(document.getElementById('customHarga').value);
        const qty = parseInt(document.getElementById('customQty').value) || 1;

        if (!nama || isNaN(harga) || harga <= 0) {
            Swal.fire('Error', 'Data custom tidak valid', 'error');
            return;
        }

        const item = {
            id: 'custom_' + Date.now(),
            varian_id: null,
            nama: nama,
            harga: harga,
            qty: qty,
            stok: 999, // Custom tidak dibatasi stok
            is_custom: true,
            jenis: '<?= $isGrosir ? "grosir" : "normal" ?>'
        };

        cart.push(item);
        localStorage.setItem('pos_cart', JSON.stringify(cart));
        updateCartBadge();
        clearCustomForm();

        Toast.fire({
            icon: 'success',
            title: 'Item custom ditambahkan'
        });
    }

    function clearCustomForm() {
        document.getElementById('customNama').value = '';
        document.getElementById('customHarga').value = '';
        document.getElementById('customQty').value = 1;
    }
    </script>
</body>

</html>