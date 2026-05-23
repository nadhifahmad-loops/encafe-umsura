<?php
session_start();
include '../../config/database.php';
$page = "Verifikasi Reseller";
include '../includes/header.php';
include '../includes/sidebar.php';

$status = $_GET['status'] ?? 'all';

$where = '';
if($status == 'pending')   $where = "WHERE status='pending'";
if($status == 'disetujui')  $where = "WHERE status='disetujui'";
if($status == 'ditolak')  $where = "WHERE status='ditolak'";

$data = mysqli_query($conn,"
  SELECT * FROM reseller
  $where
  ORDER BY created_at DESC
");

$total_all = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM reseller"))['total'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM reseller WHERE status='pending'"))['total'];
$total_approved = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM reseller WHERE status='disetujui'"))['total'];
$total_rejected = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM reseller WHERE status='ditolak'"))['total'];
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<div class="content">

    <div class="filter-produk">
        <a href="?status=all" class="<?= $status=='all'?'active':'' ?>">Semua (<?= $total_all ?>)</a>
        <a href="?status=pending" class="<?= $status=='pending'?'active':'' ?>">Menunggu (<?= $total_pending ?>)</a>
        <a href="?status=disetujui" class="<?= $status=='disetujui'?'active':'' ?>">Disetujui
            (<?= $total_approved ?>)</a>
        <a href="?status=ditolak" class="<?= $status=='ditolak'?'active':'' ?>">Ditolak (<?= $total_rejected ?>)</a>
    </div>

    <?php if(mysqli_num_rows($data) == 0): ?>
    <div class="empty-state">
        <img src="../../assets/img/Empty-cuate.svg" alt="Data kosong">
        <h3>Belum ada data reseller</h3>
        <p>Data reseller dengan status <strong><?= htmlspecialchars($status) ?></strong> belum tersedia.</p>
    </div>
    <?php else: ?>
    <table class="product-table">
        <thead>
            <tr>
                <th>Nama Reseller</th>
                <th>Kontak & Alamat</th>
                <th>Dokumen</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th style="text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while($r = mysqli_fetch_assoc($data)): ?>
            <tr class="product-row">
                <td class="product-name">
                    <strong><?= htmlspecialchars($r['nama_lengkap']) ?></strong><br>
                    <small class="text-muted">ID: #<?= $r['id'] ?></small>
                </td>

                <td>
                    <?= htmlspecialchars($r['no_hp'] ?? '-') ?><br>
                    <small style="color:#777;"><?= htmlspecialchars($r['alamat'] ?? '-') ?></small>
                </td>

                <td>
                    <a href="javascript:void(0)" class="view-image-popup doc-link"
                        data-src="<?= BASE_URL ?>assets/img/ktp/<?= $r['foto_ktp'] ?>"
                        data-title="KTP: <?= htmlspecialchars($r['nama_lengkap']) ?>">
                        <i class="fas fa-id-card"></i> Lihat KTP
                    </a>
                </td>

                <td>
                    <?php
                            if($r['status'] == 'disetujui'){
                                echo '<span class="status aktif">Disetujui</span>';
                            } elseif($r['status'] == 'ditolak'){
                                echo '<span class="status nonaktif">Ditolak</span>';
                            } else {
                                echo '<span class="status pending">Menunggu</span>';
                            }
                            ?>
                </td>

                <td>
                    <?= date('d M Y', strtotime($r['created_at'])) ?>
                </td>

                <td style="text-align: center;">
                    <div class="action-links">
                        <?php if($r['status'] == 'pending'): ?>
                        <a href="approve.php?id=<?= $r['id'] ?>" class="btn-table approve"
                            onclick="return confirm('Setujui pendaftaran ini?')" title="Setujui">
                            <i class="fas fa-check"></i> Setujui
                        </a>
                        <a href="reject.php?id=<?= $r['id'] ?>" class="btn-table reject"
                            onclick="return confirm('Tolak pendaftaran ini?')" title="Tolak">
                            <i class="fas fa-times"></i> Tolak
                        </a>
                        <?php else: ?>
                        <span class="text-muted" style="font-size: 11px; font-style: italic;">
                            <i class="fas fa-check-circle"></i> Selesai
                        </span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <?php endif; ?>


</div>

<style>
.empty-state {
    background: #fff;
    border-radius: 14px;
    padding: 70px 20px;
    text-align: center;

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    box-shadow: 0 6px 16px rgba(0, 0, 0, .06);
    animation: fadeUp .4s ease;
}

.empty-state img {
    max-width: 260px;
    width: 100%;
    margin-bottom: 24px;
    opacity: .95;
}

.empty-state h3 {
    font-size: 20px;
    color: #2c2c2c;
    margin-bottom: 8px;
}

.empty-state p {
    font-size: 14px;
    color: #777;
    max-width: 420px;
    line-height: 1.6;
}

@keyframes fadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.product-table {
    width: 100%;
    background: #fff;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .05);
}

.product-table thead {
    background: #f5f7f9;
}

.product-table th {
    padding: 14px 12px;
    font-size: 13px;
    text-transform: uppercase;
    color: #666;
    text-align: left;
}

.product-table td {
    padding: 14px 12px;
    border-top: 1px solid #eee;
    vertical-align: top;
    font-size: 14px;
}

.product-row {
    transition: background .2s ease;
}

.product-row:hover {
    background: #f9fbfc;
}

/* ===== Reseller Info ===== */
.product-info {
    display: flex;
    flex-direction: column;
    gap: 6px;
}



.product-info strong {
    font-size: 15px;
    color: #222;
}

.reseller-id {
    font-size: 12px;
    color: #888;
}

/* ===== HOVER ACTION (TIDAK LOMPAT) ===== */
/* ... (Gunakan style filter-produk Anda yang sudah ada) ... */

.product-table {
    width: 100%;
    background: #fff;
    border-collapse: collapse;
    /* Ubah ke collapse untuk kestabilan border */
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .05);
}

.product-table th {
    background: #f5f7f9;
    padding: 15px 12px;
    font-size: 12px;
    text-transform: uppercase;
    color: #666;
    border-bottom: 2px solid #eee;
    text-align: left;
}

.product-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #eee;
    vertical-align: middle;
    font-size: 14px;
}

.product-row:hover {
    background: #f9fbfc;
}

/* Hilangkan transisi hover lama yang membuat tabel bergetar */
.row-actions {
    display: none;
    /* Kita sudah pindah ke action-links fixed */
}

/* Action Links Container */
.action-links {
    display: flex;
    gap: 8px;
    justify-content: center;
}

/* Button Table Style (Kotak Modern) */
.btn-table {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    text-decoration: none;
    font-size: 13px;
    transition: all 0.2s ease;
}

.doc-link {
    font-size: 13px;
    color: #2563eb;
    text-decoration: none;
    font-weight: 500;
    display: inline-block;
    margin-bottom: 4px;
}

.doc-link:hover {
    transform: translateX(3px);
    transition: 0.2s;
    color: #1e40af;
}

/* Detail (Biru) */
.action-links .detail {
    background: #e3f2fd;
    color: #1976d2;
    border: 1px solid #1976d2;
}

.action-links .detail:hover {
    background: #1976d2;
    color: #fff;
}

/* Approve (Hijau) */
.action-links .approve {
    background: #e8f5e9;
    color: #2e7d32;
    border: 1px solid #2e7d32;
}

.action-links .approve:hover {
    background: #2e7d32;
    color: #fff;
}

/* Reject (Merah) */
.action-links .reject {
    background: #fbe9e7;
    color: #d84315;
    border: 1px solid #d84315;
}

.action-links .reject:hover {
    background: #d84315;
    color: #fff;
}

.text-muted {
    color: #999;
    font-size: 11px;
}

.status {
    min-width: 80px;
    text-align: center;
    display: inline-block;
    padding: 5px 12px;
}

.reseller-id {
    font-size: 12px;
    color: #777;
    display: block;
    margin-bottom: 4px;
}

.action-links {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
}

.action-links a {
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    color: #0a6b4e;
}

.action-links a:hover {
    text-decoration: underline;
}

.action-links .approve {
    color: #2e7d32;
}

.action-links .reject {
    color: #d84315;
}


.container-detail {
    margin: 3px 0;
}

.row-actions a {
    text-decoration: none;
    font-weight: 500;
}

.row-actions .approve {
    color: #2e7d32;
}

.row-actions .reject {
    color: #d84315;
}

/* ===== Status ===== */
.status {
    display: inline-block;
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    color: #fff;
}

.status.aktif {
    background: #2e7d32;
}

.status.nonaktif {
    background: #d84315;
}

.status.pending {
    background: #f9a825;
}

/* ===== Filter ===== */
.filter-produk {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
}

.filter-produk a {
    text-decoration: none;
    padding: 6px 16px;
    border-radius: 20px;
    background: #eee;
    font-size: 13px;
    color: #555;
    transition: .2s;
}

.filter-produk a:hover {
    background: #ddd;
}

.filter-produk a.active {
    background: #0a6b4e;
    color: #fff;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Logic Preview Gambar Popup
// Logic Preview Gambar Popup dengan Ukuran Tetap
document.querySelectorAll('.view-image-popup').forEach(link => {
    link.addEventListener('click', function() {
        const imageSrc = this.getAttribute('data-src');
        const title = this.getAttribute('data-title');

        Swal.fire({
            title: title,
            imageUrl: imageSrc,
            imageAlt: 'Dokumen Tenant',
            // Menetapkan ukuran foto di dalam modal
            imageWidth: 500, // Lebar maksimal 500px
            imageHeight: 350, // Tinggi tetap 350px
            imagePlaceholder: 'blur',
            showConfirmButton: false,
            showCloseButton: true,
            width: '600px', // Lebar modal container
            customClass: {
                image: 'swal2-fixed-image'
            }
        });
    });
});
</script>