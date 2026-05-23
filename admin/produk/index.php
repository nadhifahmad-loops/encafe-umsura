<?php
session_start();
include '../../config/database.php';

// Tentukan judul halaman sebelum include header
$page = "Semua Produk"; 

include '../includes/header.php';
include '../includes/sidebar.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// Ambil status filter dari query string
$status = $_GET['status'] ?? 'all';
$where = '';
if($status == 'aktif') $where = "WHERE produk.is_aktif = 1";
if($status == 'nonaktif') $where = "WHERE produk.is_aktif = 0";

// Hitung total
$total_all = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM produk"))['total'];
$total_aktif = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM produk WHERE is_aktif=1"))['total'];
$total_nonaktif = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM produk WHERE is_aktif=0"))['total'];

// Ambil data produk + nama Tenant
$data = mysqli_query($conn,"
    SELECT produk.*, tenant.nama_toko,
           COALESCE(v.min_harga, 0) AS min_harga_varian,
           COALESCE(v.max_harga, 0) AS max_harga_varian,
           COALESCE(v.total_stok, 0) AS stok_varian
    FROM produk
    LEFT JOIN tenant ON produk.tenant_id = tenant.id
    LEFT JOIN (
        SELECT produk_id, MIN(harga_jual) AS min_harga, MAX(harga_jual) AS max_harga, SUM(stok) AS total_stok
        FROM produk_varian
        WHERE is_aktif = 1
        GROUP BY produk_id
    ) v ON v.produk_id = produk.id
    $where
    ORDER BY produk.created_at DESC
");
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="content">
    <div class="header-produk">
        <div class="filter-produk">
            <a href="?status=all" class="<?= $status=='all'?'active':'' ?>">Semua (<?= $total_all ?>)</a>
            <a href="?status=aktif" class="<?= $status=='aktif'?'active':'' ?>">Aktif (<?= $total_aktif ?>)</a>
            <a href="?status=nonaktif" class="<?= $status=='nonaktif'?'active':'' ?>">Nonaktif
                (<?= $total_nonaktif ?>)</a>
        </div>
        <a href="tambah.php" class="btn-primary"><i class="fas fa-plus"></i> Tambah Produk</a>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Info Produk</th>
                        <th class="text-center">Toko / Tenant</th>
                        <th class="text-center">Stok</th>
                        <th class="text-center">Harga Jual</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($data) == 0): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <h3>Produk tidak tersedia</h3>
                                <p>
                                    Tidak ada produk pada filter ini.
                                    Silakan tambahkan produk baru atau ubah filter.
                                </p>
                            </div>
                        </td>
                    </tr>

                    <?php else: ?>
                    <?php while($p = mysqli_fetch_assoc($data)): 
                        $has_varian = (int)$p['has_varian'] === 1;
                        $stok_terlihat = $has_varian ? ($p['stok_varian'] > 0 ? "Tersedia: {$p['stok_varian']}" : 'Habis') : ($p['stok'] > 0 ? "Tersedia: {$p['stok']}" : 'Habis');
                        $harga_min = $has_varian ? $p['min_harga_varian'] : $p['harga_jual'];
                        $harga_max = $has_varian ? $p['max_harga_varian'] : $p['harga_jual'];
                    ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <?php 
                                $foto_produk = !empty($p['foto']) ? $p['foto'] : 'default-product.png';
                                ?>
                                <img src="../../assets/img/produk/<?= htmlspecialchars($foto_produk) ?>"
                                    alt="<?= htmlspecialchars($p['nama_produk']) ?>"
                                    onerror="this.onerror=null; this.src='../../assets/img/default-produk.jpg';">

                                <div>
                                    <span class="product-id">#<?= $p['id'] ?></span>
                                    <div class="product-name-text"><?= htmlspecialchars($p['nama_produk']) ?>
                                        <?php if ($has_varian): ?>
                                        <span class="variant-badge">Varian</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?= date('d M Y', strtotime($p['created_at'])) ?></small>
                                </div>
                            </div>
                        </td>

                        <td class="text-center">
                            <div class="tenant-owner">
                                <i class="fas fa-store"></i> <?= htmlspecialchars($p['nama_toko'] ?? '-') ?>
                            </div>
                        </td>

                        <td class="text-center">
                            <span class="stock-badge <?= strip_tags($stok_terlihat) == 'Habis' ? 'out' : 'in' ?>">
                                <?= $stok_terlihat ?>
                            </span>
                        </td>

                        <td class="text-center">
                            <div class="price-container">
                                <?php if (!$has_varian && $p['diskon_nilai'] > 0): 
                                $harga_sebelum_diskon = $p['harga_asli'] + $p['margin_admin'];
                                ?>
                                <small class="price-old">Rp <?= number_format($harga_sebelum_diskon) ?></small>
                                <?php endif; ?>
                                <div class="price-new">
                                    <?php if ($has_varian && $harga_min !== $harga_max): ?>
                                    Rp <?= number_format($harga_min) ?> - Rp <?= number_format($harga_max) ?>
                                    <?php else: ?>
                                    Rp <?= number_format($harga_min) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <td class="text-center">
                            <span class="status-pill <?= $p['is_aktif'] ? 'aktif' : 'nonaktif' ?>">
                                <?= $p['is_aktif'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>

                        <td class="text-center">
                            <div class="action-buttons">
                                <a href="edit.php?id=<?= $p['id'] ?>" class="btn-icon edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <a href="toggle.php?id=<?= $p['id'] ?>"
                                    class="btn-icon toggle <?= $p['is_aktif'] ? 'off' : 'on' ?>"
                                    title="<?= $p['is_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="fas <?= $p['is_aktif'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </a>

                                <?php if ($p['is_aktif'] == 0): ?>
                                <a href="javascript:void(0)" onclick="confirmDelete(<?= $p['id'] ?>)"
                                    class="btn-icon delete" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* CSS Reset & Content Spacing */
.content {
    padding-top: 85px !important;
}

/* CLASS BARU UNTUK MEMUSATKAN TEXT */
.text-center {
    text-align: center !important;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #64748b;
}

.empty-state h3 {
    margin: 10px 0;
    color: #1e293b;
}

.empty-state i {
    font-size: 50px;
}

.empty-state p {
    margin-bottom: 15px;
}

.header-produk {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

/* Filter Styling */
.filter-produk {
    display: flex;
    background: #fff;
    padding: 5px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.filter-produk a {
    text-decoration: none;
    color: #64748b;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    transition: 0.3s;
}

.filter-produk a.active {
    background: #0a6b4e;
    color: #fff;
}

/* Table Card Styling */
.table-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table th {
    background: #f8fafc;
    padding: 15px;
    font-size: 13px;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #edf2f7;
}

.product-table td {
    padding: 15px;
    border-bottom: 1px solid #edf2f7;
    vertical-align: middle;
}

/* Product Info */
.product-info {
    display: flex;
    gap: 15px;
    align-items: center;
}

.product-info img {
    width: 55px;
    height: 55px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #eee;
}

.product-id {
    font-size: 10px;
    background: #f1f5f9;
    padding: 2px 6px;
    border-radius: 4px;
    color: #64748b;
}

.product-name-text {
    font-weight: 700;
    color: #1e293b;
    margin: 2px 0;
}

/* Badges */
.stock-badge {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.variant-badge {
    display: inline-block;
    margin-left: 8px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    background: #eff6ff;
    color: #2563eb;
}

.stock-badge.in {
    background: #dcfce7;
    color: #166534;
}

.stock-badge.out {
    background: #fee2e2;
    color: #991b1b;
}

.status-pill {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    display: inline-block;
}

.status-pill.aktif {
    background: #0a6b4e;
    color: #fff;
}

.status-pill.nonaktif {
    background: #94a3b8;
    color: #fff;
}

/* Price Styling */
.price-old {
    text-decoration: line-through;
    color: #94a3b8;
    font-size: 12px;
    display: block;
}

.price-new {
    color: #0a6b4e;
    font-weight: 800;
    font-size: 15px;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
    justify-content: center;
}

.btn-icon {
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.2s;
}

.btn-icon.edit {
    background: #eff6ff;
    color: #2563eb;
}

.btn-icon.toggle.on {
    background: #ecfdf5;
    color: #059669;
}

.btn-icon.toggle.off {
    background: #fff7ed;
    color: #ea580c;
}

.btn-icon.delete {
    background: #fef2f2;
    color: #dc2626;
}

.btn-icon:hover {
    transform: translateY(-2px);
    filter: brightness(0.9);
}

/* Standard Buttons */
.btn-primary {
    background: #0a6b4e;
    color: #fff;
    padding: 10px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}
</style>

<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Hapus Produk?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `hapus.php?type=produk&id=${id}`;
        }
    })
}
</script>

<!-- Script Alert Terpisah Agar Tidak Error -->
<?php if (isset($_SESSION['alert'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: '<?= $_SESSION['alert']['type'] ?>',
        title: '<?= addslashes($_SESSION['alert']['message']) ?>',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
});
</script>
<?php 
// Hapus session setelah ditampilkan
unset($_SESSION['alert']); 
endif; 
?>