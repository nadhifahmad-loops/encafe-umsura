<?php
session_start();
include '../../config/database.php';
$page = "Daftar Tenant"; // Judul diperbarui agar lebih umum
include '../includes/header.php';
include '../includes/sidebar.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// Tangkap parameter filter dari URL, default-nya 'semua'
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'semua';

// Buat kondisi WHERE berdasarkan filter
$where_klausul = "";
if($filter == 'aktif') {
    $where_klausul = "WHERE tenant.is_aktif = 1";
} elseif($filter == 'nonaktif') {
    $where_klausul = "WHERE tenant.is_aktif = 0";
}

// Terapkan kondisi WHERE ke dalam query
$data = mysqli_query($conn,"
  SELECT 
    tenant.*,
    GROUP_CONCAT(produk.nama_produk SEPARATOR '||') AS daftar_produk,
    COALESCE((
        SELECT SUM(COALESCE(pv2.harga_asli, p2.harga_asli) * td2.qty)
        FROM transaksi t2
        JOIN transaksi_detail td2 ON td2.transaksi_id = t2.id
        JOIN produk p2 ON p2.id = td2.produk_id
        LEFT JOIN produk_varian pv2 ON pv2.id = td2.varian_id
        WHERE t2.status = 'paid' AND t2.tenant_id = tenant.id
    ), 0) - COALESCE((
        SELECT SUM(k.jumlah) FROM kas k
        WHERE k.jenis = 'keluar' AND k.sumber = 'pencairan' AND k.tenant_id = tenant.id
    ), 0) AS sisa_belum_cair
  FROM tenant
  LEFT JOIN produk ON produk.tenant_id = tenant.id
  $where_klausul
  GROUP BY tenant.id
  ORDER BY tenant.nama_toko ASC
");
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Tangkap Session Alert -->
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

<div class="content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h2 style="margin:0; font-size:22px; font-weight:800; color:#1e293b;">Data Mitra Tenant</h2>
            <p style="margin:0; color:#64748b; font-size:13px;">Toko yang terdaftar di sistem.</p>
        </div>
        <a href="tambah-tenant.php"
            style="background:#0a6b4e; color:#fff; padding:10px 16px; border-radius:8px; text-decoration:none; font-weight:600; font-size:14px;">
            <i class="fas fa-plus"></i> Tambah Manual
        </a>
    </div>

    <!-- TOMBOL FILTER -->
    <div style="margin-bottom: 20px; display: flex; gap: 10px;">
        <a href="?filter=semua"
            style="padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; 
           <?= $filter == 'semua' ? 'background: #1e293b; color: #fff;' : 'background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;' ?>">
            Semua Tenant
        </a>
        <a href="?filter=aktif"
            style="padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; 
           <?= $filter == 'aktif' ? 'background: #166534; color: #fff;' : 'background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;' ?>">
            <i class="fas fa-check-circle"></i> Toko Aktif
        </a>
        <a href="?filter=nonaktif"
            style="padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; 
           <?= $filter == 'nonaktif' ? 'background: #475569; color: #fff;' : 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;' ?>">
            <i class="fas fa-times-circle"></i> Toko Nonaktif
        </a>
    </div>
    <!-- END TOMBOL FILTER -->

    <div
        style="background:#fff; border-radius:12px; box-shadow: 0 4px 20px rgba(0,0,0,.03); border: 1px solid #eef0f3; overflow:hidden;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                <tr>
                    <th
                        style="padding: 16px; font-size: 12px; color: #64748b; text-align: left; text-transform:uppercase;">
                        Toko / Tenant</th>
                    <th
                        style="padding: 16px; font-size: 12px; color: #64748b; text-align: left; text-transform:uppercase;">
                        Alamat & Kontak</th>
                    <th
                        style="padding: 16px; font-size: 12px; color: #64748b; text-align: left; text-transform:uppercase;">
                        Daftar Produk</th>
                    <th
                        style="padding: 16px; font-size: 12px; color: #64748b; text-align: center; text-transform:uppercase;">
                        Status</th>
                    <th
                        style="padding: 16px; font-size: 12px; color: #64748b; text-align: center; text-transform:uppercase;">
                        Pencariran Dana Tenant</th>
                    <th
                        style="padding: 16px; font-size: 12px; color: #64748b; text-align: center; text-transform:uppercase;">
                        Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($data) == 0): ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding: 60px 20px; color:#94a3b8;">
                        <i class="fas fa-store-slash" style="font-size: 40px; margin-bottom: 10px;"></i>
                        <h3>Belum ada Tenant terdaftar</h3>
                    </td>
                </tr>
                <?php else: ?>
                <?php while($t = mysqli_fetch_assoc($data)): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">

                    <!-- Kolom Nama Toko -->
                    <td style="padding: 16px;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div
                                style="width:45px; height:45px; background:#e2e8f0; color:#0f172a; display:flex; align-items:center; justify-content:center; border-radius:8px; font-weight:800; font-size:18px;">
                                <?= strtoupper(substr($t['nama_toko'], 0, 1)) ?>
                            </div>
                            <div>
                                <strong
                                    style="font-size: 15px; color:#0f172a;"><?= htmlspecialchars($t['nama_toko']) ?></strong><br>
                                <small style="color: #64748b;"><i class="fas fa-user"></i>
                                    <?= htmlspecialchars($t['nama_pemilik']) ?></small>
                            </div>
                        </div>
                    </td>

                    <!-- Kolom Alamat & Maps -->
                    <td style="padding: 16px; max-width: 250px;">
                        <div style="font-weight: 600; color: #0f172a; font-size: 13px; margin-bottom: 4px;">
                            <i class="fab fa-whatsapp" style="color: #25D366;"></i>
                            <?= htmlspecialchars($t['nomor_wa']) ?>
                        </div>
                        <small style="color: #64748b; display: block; line-height: 1.4;">
                            <?= nl2br(htmlspecialchars($t['alamat_usaha'])) ?>
                        </small>

                        <!-- Cek apakah ada koordinat Maps -->
                        <?php if(!empty($t['latitude']) && !empty($t['longitude'])): ?>
                        <a href="https://www.google.com/maps?q=<?= $t['latitude'] ?>,<?= $t['longitude'] ?>"
                            target="_blank"
                            style="display: inline-block; margin-top: 8px; font-size: 11px; color: #ea4335; text-decoration: none; font-weight: 600; background: #fef2f2; padding: 4px 8px; border-radius: 4px;">
                            <i class="fas fa-map-marker-alt"></i> Lihat Peta
                        </a>
                        <?php else: ?>
                        <span
                            style="display: inline-block; margin-top: 8px; font-size: 11px; color: #94a3b8; font-style: italic;">
                            <i class="fas fa-map-marker-slash"></i> Peta belum diset
                        </span>
                        <?php endif; ?>
                    </td>

                    <!-- Kolom Produk -->
                    <td style="padding: 16px;">
                        <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                            <?php if($t['daftar_produk']): ?>
                            <?php foreach(explode('||', $t['daftar_produk']) as $prd): ?>
                            <span
                                style="background: #e0e7ff; color: #4338ca; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; white-space: nowrap;"><?= htmlspecialchars($prd) ?></span>
                            <?php endforeach ?>
                            <?php else: ?>
                            <span style="color: #94a3b8; font-size: 12px; font-style: italic;">Belum ada produk</span>
                            <?php endif ?>
                        </div>
                    </td>

                    <!-- Kolom Klasifikasi Status -->
                    <td style="padding: 16px; text-align: center;">
                        <!-- Status Operasional (Aktif/Nonaktif) -->
                        <div>
                            <?php if($t['is_aktif'] == 1): ?>
                            <span
                                style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 700;">🟢
                                Toko Aktif</span>
                            <?php else: ?>
                            <span
                                style="background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 20px; font-size: 10px; font-weight: 700;">⚫
                                Toko Nonaktif</span>
                            <?php endif; ?>
                        </div>
                    </td>

                    <!-- Kolom Dana Belum Cair -->
                    <td style="padding: 16px; text-align: center;">
                        <?php if ((int)$t['sisa_belum_cair'] > 0): ?>
                        <a href="detail.php?id=<?= $t['id'] ?>"
                            style="display:inline-block; background:#fff7ed; color:#c2410c; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; text-decoration:none; border: 1.5px solid #fed7aa;">
                            <i class="fas fa-circle-exclamation"></i>
                            Rp <?= number_format((int)$t['sisa_belum_cair'], 0, ',', '.') ?>
                        </a>
                        <?php else: ?>
                        <span style="font-size: 12px; color: #16a34a; font-weight: 600;">
                            <i class="fas fa-circle-check"></i> Lunas
                        </span>
                        <?php endif; ?>
                    </td>

                    <!-- Kolom Aksi -->
                    <td style="padding: 16px; text-align: center;">
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <a href="detail.php?id=<?= $t['id'] ?>" title="Lihat Detail"
                                style="width:32px; height:32px; background:#ecfdf5; color:#0a6b4e; border-radius:6px; display:flex; align-items:center; justify-content:center; text-decoration:none;">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="edit-tenant.php?id=<?= $t['id'] ?>\" title="Edit Tenant"
                                style="width:32px; height:32px; background:#eff6ff; color:#2563eb; border-radius:6px; display:flex; align-items:center; justify-content:center; text-decoration:none;">
                                <i class="fas fa-edit"></i>
                            </a>

                            <!-- LOGIKA: Tombol hapus HANYA muncul jika is_aktif == 0 (Nonaktif) -->
                            <?php if($t['is_aktif'] == 0): ?>
                            <a href="javascript:void(0)" onclick="confirmDelete(<?= $t['id'] ?>)" title="Hapus Permanen"
                                style="width:32px; height:32px; background:#fef2f2; color:#dc2626; border-radius:6px; display:flex; align-items:center; justify-content:center; text-decoration:none;">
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

<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Hapus Permanen?',
        text: "Pastikan tenant ini belum pernah memiliki transaksi. Jika sudah pernah, harap biarkan statusnya Nonaktif saja.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `hapus.php?type=tenant&id=${id}`;
        }
    })
}
</script>