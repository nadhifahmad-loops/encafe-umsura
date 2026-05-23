<?php
session_start();
include '../../config/database.php';
$page = "Kelola Produk Reseller";
include '../includes/header.php';
include '../includes/sidebar.php';

$reseller_id = (int)$_GET['id'];
$reseller = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_lengkap FROM reseller WHERE id = $reseller_id"));

// Logika Hapus Akses
if (isset($_GET['hapus_rp'])) {
    $rp_id = (int)$_GET['hapus_rp'];
    mysqli_query($conn, "DELETE FROM reseller_produk WHERE id = $rp_id");
    header("Location: kelola_produk.php?id=$reseller_id");
    exit;
}

// Ambil data produk
$query = "SELECT rp.id as rp_id, p.nama_produk, p.foto, p.harga_reseller, p.stok, p.is_aktif 
          FROM reseller_produk rp 
          JOIN produk p ON rp.produk_id = p.id 
          WHERE rp.reseller_id = $reseller_id";
$data_produk = mysqli_query($conn, $query);
?>

<style>
/* Header Styling */
.header-produk {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
}

.header-produk h2 {
    font-size: 1.4rem;
    color: #1e293b;
    margin: 0;
    font-weight: 800;
}

/* Table Card Modernization */
.table-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    border: 1px solid #edf2f7;
    overflow: hidden;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table th {
    background: #f8fafc;
    padding: 18px 15px;
    font-size: 12px;
    text-transform: uppercase;
    color: #64748b;
    font-weight: 700;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #edf2f7;
    text-align: left;
}

.product-table td {
    padding: 15px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

/* Product Info */
.product-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.product-info img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 10px;
    border: 2px solid #f1f5f9;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
}

.product-name-wrapper {
    display: flex;
    flex-direction: column;
}

.product-info strong {
    color: #1e293b;
    font-size: 15px;
    margin-bottom: 2px;
}

.sku-text {
    font-size: 11px;
    color: #94a3b8;
    text-transform: uppercase;
}

/* Price & Stock Badge */
.price-text {
    font-weight: 700;
    color: #0a6b4e;
    font-size: 15px;
}

.stock-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.stock-in {
    background: #dcfce7;
    color: #166534;
}

.stock-out {
    background: #fee2e2;
    color: #991b1b;
}

/* Action Button */
.btn-icon.delete {
    background: #fff;
    color: #ef4444;
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    border: 1.5px solid #fee2e2;
    transition: all 0.3s ease;
}

.btn-icon.delete:hover {
    background: #ef4444;
    color: #fff;
    border-color: #ef4444;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(239, 68, 68, 0.2);
}

.btn-primary {
    background: #0a6b4e;
    color: #fff;
    padding: 10px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}

.btn-primary:hover {
    background: #08563f;
    transform: translateY(-2px);
}

.empty-state {
    padding: 60px 0;
    text-align: center;
    color: #94a3b8;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 15px;
    opacity: 0.3;
}

.btn-back-outline {
    background: #fff;
    color: #64748b;
    padding: 10px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s;
    border: 1.5px solid #e2e8f0;
}

.btn-back-outline:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #1e293b;
    transform: translateY(-2px);
}

/* Penyesuaian Header Actions untuk Mobile */
@media (max-width: 768px) {
    .header-produk {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }

    .header-actions {
        width: 100%;
    }

    .btn-primary,
    .btn-back-outline {
        flex: 1;
        justify-content: center;
    }
}
</style>

<div class="content">
    <div class="header-produk">
        <div class="header-info">
            <a href="daftar_reseller.php"
                style="text-decoration: none; color: #64748b; font-size: 13px; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 10px;">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Reseller
            </a>
            <h2><i class="fas fa-store-alt" style="margin-right: 10px; color: #0a6b4e;"></i>Produk Aktif:
                <?= htmlspecialchars($reseller['nama_lengkap']) ?></h2>
            <p style="margin: 5px 0 0; font-size: 13px; color: #64748b;">Daftar produk yang saat ini dapat dijual oleh
                reseller ini.</p>
        </div>
        <div class="header-actions" style="display: flex; gap: 10px;">
            <a href="daftar_reseller.php" class="btn-back-outline">
                <i class="fas fa-chevron-left"></i> Kembali
            </a>
            <a href="assign_produk.php?id=<?= $reseller_id ?>" class="btn-primary">
                <i class="fas fa-edit"></i> Edit Akses Produk
            </a>
        </div>
    </div>

    <div class="table-card">
        <table class="product-table">
            <thead>
                <tr>
                    <th>Info Produk</th>
                    <th>Harga Reseller</th>
                    <th>Status Stok</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($data_produk) > 0): ?>
                <?php while($p = mysqli_fetch_assoc($data_produk)): ?>
                <tr>
                    <td>
                        <div class="product-info">
                            <img src="../../assets/img/<?= $p['foto'] ?>"
                                alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                            <div class="product-name-wrapper">
                                <strong><?= htmlspecialchars($p['nama_produk']) ?></strong>
                                <span class="sku-text">ID: PRD-<?= str_pad($p['rp_id'], 4, '0', STR_PAD_LEFT) ?></span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="price-text">Rp <?= number_format($p['harga_reseller'], 0, ',', '.') ?></div>
                    </td>
                    <td>
                        <?php if($p['stok'] > 0): ?>
                        <span class="stock-badge stock-in">
                            <i class="fas fa-check-circle" style="margin-right: 5px;"></i><?= $p['stok'] ?> Unit
                            Tersedia
                        </span>
                        <?php else: ?>
                        <span class="stock-badge stock-out">
                            <i class="fas fa-times-circle" style="margin-right: 5px;"></i>Stok Habis
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-buttons" style="display:flex; justify-content:center;">
                            <a href="kelola_produk.php?id=<?= $reseller_id ?>&hapus_rp=<?= $p['rp_id'] ?>"
                                class="btn-icon delete"
                                onclick="return confirm('Apakah Anda yakin ingin mencabut izin jual produk ini? Reseller tidak akan bisa memproses pesanan untuk produk ini lagi.')"
                                title="Cabut Izin Jual">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="4">
                        <div class="empty-state">
                            <i class="fas fa-box-open"></i>
                            <p>Belum ada produk yang ditugaskan untuk reseller ini.</p>
                            <a href="assign_produk.php?id=<?= $reseller_id ?>"
                                style="color: #0a6b4e; font-weight: 700; text-decoration: none;">+ Beri Akses
                                Sekarang</a>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>