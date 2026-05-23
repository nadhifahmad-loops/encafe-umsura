<?php
session_start();
include '../../config/database.php';
// Proteksi Admin

$page = "Daftar Tenant / UMKM";
include '../includes/header.php';
include '../includes/sidebar.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// Ambil status filter dari URL
$status = $_GET['status'] ?? 'all';

$where = '';
if($status == 'pending')    $where = "WHERE status='pending'";
if($status == 'disetujui')  $where = "WHERE status='disetujui'";
if($status == 'ditolak')    $where = "WHERE status='ditolak'";

// Query Data Tenant
$data = mysqli_query($conn,"
    SELECT * FROM tenant 
    $where 
    ORDER BY tgl_daftar DESC
");

// Hitung Statistik untuk Angka di Filter
$total_all = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant"))['total'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant WHERE status='pending'"))['total'];
$total_approved = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant WHERE status='disetujui'"))['total'];
$total_rejected = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant WHERE status='ditolak'"))['total'];
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
        <i class="fas fa-folder-open" style="font-size: 60px; color: #cbd5e1; margin-bottom: 15px;"></i>
        <h3>Belum ada pendaftaran tenant</h3>
        <p>Data tenant dengan status <strong><?= htmlspecialchars($status) ?></strong> belum tersedia.</p>
    </div>
    <?php else: ?>
    <table class="product-table">
        <thead>
            <tr>
                <th>Nama Toko / Pemilik</th>
                <th>Kontak & Alamat</th>
                <th>Lokasi Maps</th>
                <th>Status</th>
                <th>Tanggal Daftar</th>
                <th style="text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while($r = mysqli_fetch_assoc($data)): ?>
            <tr class="product-row">
                <td class="product-name">
                    <strong><?= htmlspecialchars($r['nama_toko']) ?></strong><br>
                    <small class="text-muted"><i class="fas fa-user"></i>
                        <?= htmlspecialchars($r['nama_pemilik']) ?></small>
                </td>

                <td>
                    <span style="font-weight: 600; color: #0f172a;"><i class="fab fa-whatsapp"
                            style="color: #25D366;"></i> <?= htmlspecialchars($r['nomor_wa']) ?></span><br>
                    <small
                        style="color:#64748b; line-height: 1.4; display: block; margin-top: 4px;"><?= htmlspecialchars($r['alamat_usaha']) ?></small>
                </td>

                <td>
                    <?php if(!empty($r['latitude']) && !empty($r['longitude'])): ?>
                    <a href="https://www.google.com/maps?q=<?= $r['latitude'] ?>,<?= $r['longitude'] ?>" target="_blank"
                        class="doc-link">
                        <i class="fas fa-map-marker-alt" style="color: #ea4335;"></i> Buka Maps
                    </a>
                    <?php else: ?>
                    <span style="font-size: 12px; color: #94a3b8;">Tidak ada kordinat</span>
                    <?php endif; ?>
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
                    <span
                        style="font-size: 13px; color: #475569;"><?= date('d M Y', strtotime($r['tgl_daftar'])) ?></span>
                </td>

                <td style="text-align: center;">
                    <div class="action-links" style="justify-content: center;">
                        <?php if($r['status'] == 'pending'): ?>
                        <a href="approve.php?id=<?= $r['id'] ?>" class="approve"
                            onclick="return confirm('Setujui UMKM ini?')"><i class="fas fa-check-circle"></i>
                            Setujui</a>
                        <a href="reject.php?id=<?= $r['id'] ?>" class="reject"
                            onclick="return confirm('Tolak pendaftaran ini?')"><i class="fas fa-times-circle"></i>
                            Tolak</a>
                        <?php else: ?>
                        <span class="text-muted"
                            style="font-size: 11px; background: #f1f5f9; padding: 4px 8px; border-radius: 6px;">Selesai
                            diverifikasi</span>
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
/* ====== FILTER STYLE ====== */
.filter-produk {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
}

.filter-produk a {
    text-decoration: none;
    padding: 8px 16px;
    border-radius: 8px;
    background: #f1f5f9;
    font-size: 13px;
    color: #475569;
    font-weight: 600;
    transition: .2s;
}

.filter-produk a:hover {
    background: #e2e8f0;
}

.filter-produk a.active {
    background: #0a6b4e;
    color: #fff;
}

/* ====== TABLE ====== */
.product-table {
    width: 100%;
    background: #fff;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .03);
    border: 1px solid #eef0f3;
}

.product-table thead {
    background: #f8fafc;
}

.product-table th {
    padding: 16px 14px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    color: #64748b;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

.product-table td {
    padding: 16px 14px;
    border-bottom: 1px solid #eef0f3;
    vertical-align: middle;
    font-size: 14px;
}

.product-row:hover {
    background: #f8fafc;
}

/* ====== LINKS & BUTTONS ====== */
.action-links {
    display: flex;
    gap: 12px;
}

.action-links a {
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 6px 10px;
    border-radius: 6px;
    transition: 0.2s;
}

.action-links .approve {
    color: #10b981;
    background: #ecfdf5;
}

.action-links .approve:hover {
    background: #d1fae5;
}

.action-links .reject {
    color: #ef4444;
    background: #fef2f2;
}

.action-links .reject:hover {
    background: #fee2e2;
}

/* ====== STATUS BADGE ====== */
.status {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.status.aktif {
    background: #dcfce7;
    color: #166534;
}

.status.nonaktif {
    background: #fee2e2;
    color: #991b1b;
}

.status.pending {
    background: #fef9c3;
    color: #854d0e;
}

/* ====== DOKUMEN LINK ====== */
.doc-link {
    font-size: 13px;
    color: #2563eb;
    background: #eff6ff;
    padding: 6px 10px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: 0.2s;
}

.doc-link:hover {
    background: #dbeafe;
    color: #1e40af;
}

/* ====== EMPTY STATE ====== */
.empty-state {
    background: #fff;
    border-radius: 16px;
    padding: 60px 20px;
    text-align: center;
    border: 1px dashed #cbd5e1;
}
</style>

<?php if(isset($_SESSION['alert'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: '<?= $_SESSION['alert']['type'] ?>',
        title: '<?= $_SESSION['alert']['message'] ?>',
        showConfirmButton: false,
        timer: 3000
    });
});
</script>
<?php unset($_SESSION['alert']); endif; ?>