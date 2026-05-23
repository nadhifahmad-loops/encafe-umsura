<?php
session_start();
include '../../config/database.php';
$page = "Daftar Reseller Aktif"; // Menentukan judul header
include '../includes/header.php';
include '../includes/sidebar.php';

// Ambil hanya reseller yang sudah disetujui
$query = "SELECT * FROM reseller WHERE status = 'disetujui' ORDER BY nama_lengkap ASC";
$result = mysqli_query($conn, $query);

// Fungsi untuk menghitung jumlah produk yang di-assign ke reseller
function countResellerProducts($conn, $reseller_id) {
    $q = mysqli_query($conn, "SELECT COUNT(*) as total FROM reseller_produk WHERE reseller_id = $reseller_id");
    $d = mysqli_fetch_assoc($q);
    return $d['total'] ?? 0;
}
?>
<style>
/* Header & Layout */
.header-produk {
    margin-top: 10px;
    margin-bottom: 25px;
}

/* Table Design */
.table-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    border: 1px solid #edf2f7;
}

.product-table th {
    background: #f8fafc;
    padding: 18px 15px;
    font-size: 12px;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.5px;
}

.product-table td {
    padding: 18px 15px;
    vertical-align: middle;
}

/* Badges & Text */
.status-pill.aktif {
    background: #0a6b4e;
    color: #fff;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.btn-icon:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    filter: brightness(0.95);
}

/* Styling Tombol Verifikasi Baru */
.btn-verify {
    background: #0a6b4e;
    /* Warna Navy Gelap yang Elegan */
    color: #ffffff !important;
    text-decoration: none;
    padding: 10px 20px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    border: none;
}

.btn-verify i {
    font-size: 16px;
    background: rgba(255, 255, 255, 0.1);
    padding: 5px;
    border-radius: 6px;
}

.btn-verify:hover {
    background: #075e44;
    /* Warna lebih gelap saat hover */
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

.btn-verify:active {
    transform: translateY(0);
}
</style>

<div class="content">
    <div class="header-produk"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="margin:0;">Manajemen Mitra Reseller</h2>
        <a href="index.php?status=pending" class="btn-verify">
            <i class="fas fa-user-check"></i>
            <span>Verifikasi Pendaftar Baru</span>
        </a>
    </div>

    <div class="table-card"
        style="background: #fff; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden;">
        <table class="product-table" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #edf2f7;">
                    <th style="padding: 15px; text-align: left;">Reseller</th>
                    <th style="padding: 15px; text-align: left;">Informasi Kontak</th>
                    <th style="padding: 15px; text-align: left;">Produk Dijual</th>
                    <th style="padding: 15px; text-align: left;">Status</th>
                    <th style="padding: 15px; text-align: center;">Manajemen Produk</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while($r = mysqli_fetch_assoc($result)): ?>
                <tr style="border-bottom: 1px solid #edf2f7;">
                    <td style="padding: 15px;">
                        <div style="font-weight: 700; color: #1e293b;"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                        <small style="color: #64748b;">NIK: <?= htmlspecialchars($r['no_ktp']) ?></small>
                    </td>
                    <td style="padding: 15px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <i class="fab fa-whatsapp" style="color: #25d366;"></i>
                            <span><?= htmlspecialchars($r['no_hp']) ?></span>
                        </div>
                        <small
                            style="display: block; color: #64748b; margin-top: 4px; max-width: 200px;"><?= htmlspecialchars($r['alamat']) ?></small>
                    </td>
                    <td style="padding: 15px;">
                        <span
                            style="background: #eff6ff; color: #2563eb; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                            <?= countResellerProducts($conn, $r['id']) ?> Produk
                        </span>
                    </td>
                    <td style="padding: 15px;">
                        <span class="status-pill aktif"
                            style="background: #0a6b4e; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700;">AKTIF</span>
                    </td>
                    <td style="padding: 15px; text-align: center;">
                        <div class="action-buttons" style="display: flex; gap: 8px; justify-content: center;">
                            <a href="kelola_produk.php?id=<?= $r['id'] ?>" class="btn-icon edit" title="Kelola Produk"
                                style="background: #f0fdf4; color: #166534; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none;">
                                <i class="fas fa-boxes"></i>
                            </a>
                            <a href="assign_produk.php?id=<?= $r['id'] ?>" class="btn-icon toggle on"
                                title="Tambah Produk"
                                style="background: #eff6ff; color: #1e40af; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none;">
                                <i class="fas fa-plus-circle"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="5" style="padding: 50px; text-align: center; color: #94a3b8;">
                        <i class="fas fa-users-slash fa-3x"
                            style="margin-bottom: 15px; display: block; opacity: 0.5;"></i>
                        Belum ada reseller yang disetujui.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>