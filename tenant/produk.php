<?php
session_start();
include '../config/database.php';
$page_title = 'Kelola Produk';
$active_menu = 'produk';
include 'includes/header.php';

$tid = $t['id'];

// Ambil parameter status untuk filter (Default: 'all')
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Validasi input status
$allowed_statuses = ['all', 'draft', 'pending', 'live', 'ditolak', 'diarsipkan'];
if (!in_array($status_filter, $allowed_statuses)) {
    $status_filter = 'all';
}

// Susun Query berdasarkan filter
$where_clause = "WHERE p.tenant_id = $tid";
if ($status_filter !== 'all') {
    $where_clause .= " AND p.status = '$status_filter'";
}

// Ambil data produk tenant
$query = "SELECT p.*, k.nama_kategori as nama_kategori, 
          COALESCE(v.min_harga, 0) AS min_harga_varian, 
          COALESCE(v.max_harga, 0) AS max_harga_varian, 
          COALESCE(v.total_stok, 0) AS stok_varian 
          FROM produk_tenant p 
          LEFT JOIN kategori k ON p.kategori_id = k.id 
          LEFT JOIN (
              SELECT produk_tenant_id, MIN(harga) AS min_harga, MAX(harga) AS max_harga, SUM(stok) AS total_stok
              FROM produk_tenant_varian
              WHERE is_aktif = 1
              GROUP BY produk_tenant_id
          ) v ON v.produk_tenant_id = p.id 
          $where_clause 
          ORDER BY p.tgl_dibuat DESC";
$produk = $conn->query($query);

// Hitung jumlah untuk masing-masing tab (Opsional, agar tab terlihat dinamis)
$counts = $conn->query("SELECT status, COUNT(id) as jml FROM produk_tenant WHERE tenant_id = $tid GROUP BY status")->fetch_all(MYSQLI_ASSOC);
$count_data = ['all' => 0, 'draft' => 0, 'pending' => 0, 'live' => 0, 'ditolak' => 0, 'diarsipkan' => 0];
foreach($counts as $c) {
    $count_data[$c['status']] = $c['jml'];
    $count_data['all'] += $c['jml'];
}
?>

<style>
/* ... (Style lama Anda tetap dipertahankan) ... */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.t-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    border: 1px solid #eef0f3;
    overflow: hidden;
}

.table-responsive {
    overflow-x: auto;
    width: 100%;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
}

.modern-table th {
    background: #f8fafc;
    padding: 16px 20px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

.modern-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #eef0f3;
    vertical-align: middle;
    font-size: 14px;
}

.modern-table tr:hover {
    background: #f8fafc;
}

.prod-info {
    display: flex;
    align-items: center;
    gap: 14px;
}

.prod-img {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    object-fit: cover;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
}

.prod-img-fallback {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #cbd5e1;
    font-size: 20px;
    border: 1px solid #e2e8f0;
}

.prod-name {
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 4px;
}

.prod-cat {
    font-size: 12px;
    color: #64748b;
    font-weight: 500;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.status-badge.draft {
    background: #f1f5f9;
    color: #475569;
}

.status-badge.pending {
    background: #fefce8;
    color: #ca8a04;
}

.status-badge.live {
    background: #ecfdf5;
    color: #059669;
}

.status-badge.ditolak {
    background: #fef2f2;
    color: #dc2626;
}

.status-badge.diarsipkan {
    background: #f1f5f9;
    color: #475569;
    border: 1px dashed #cbd5e1;
}

.btn-primary {
    background: #0a6b4e;
    color: white;
    padding: 10px 18px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: 0.2s;
}

.btn-primary:hover {
    background: #085c42;
}

.action-btns {
    display: flex;
    gap: 8px;
}

.btn-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    background: #f1f5f9;
    text-decoration: none;
    transition: 0.2s;
}

.btn-icon:hover {
    background: #e2e8f0;
    color: #0f172a;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state i {
    font-size: 48px;
    color: #cbd5e1;
    margin-bottom: 16px;
}

/* ===== CSS BARU UNTUK FILTER TABS ===== */
.filter-tabs {
    display: flex;
    gap: 10px;
    padding: 16px 20px;
    background: #fafbfc;
    border-bottom: 1px solid #eef0f3;
    overflow-x: auto;
    white-space: nowrap;
}

.tab-btn {
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    text-decoration: none;
    transition: 0.2s;
    background: transparent;
    border: 1px solid transparent;
}

.tab-btn:hover {
    background: #f1f5f9;
    color: #1e293b;
}

.tab-btn.active {
    background: #fff;
    color: #0a6b4e;
    border-color: #e2e8f0;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
}

.tab-count {
    background: #e2e8f0;
    color: #475569;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 11px;
    margin-left: 4px;
}

.tab-btn.active .tab-count {
    background: #d1fae5;
    color: #059669;
}
</style>

<div class="page-header">
    <div>
        <h2 style="font-size: 24px; font-weight: 800; color: #1e293b; margin-bottom: 4px;">Kelola Produk</h2>
        <p style="color: #64748b; font-size: 14px;">Daftar semua produk yang Anda ajukan ke Encafe.</p>
    </div>
    <a href="tambah-produk.php" class="btn-primary">
        <i class="fa-solid fa-plus"></i> Tambah Produk Baru
    </a>
</div>

<div class="t-card">
    <div class="filter-tabs">
        <a href="?status=all" class="tab-btn <?= $status_filter == 'all' ? 'active' : '' ?>">Semua <span
                class="tab-count"><?= $count_data['all'] ?></span></a>
        <a href="?status=live" class="tab-btn <?= $status_filter == 'live' ? 'active' : '' ?>">Live <span
                class="tab-count"><?= $count_data['live'] ?></span></a>
        <a href="?status=pending" class="tab-btn <?= $status_filter == 'pending' ? 'active' : '' ?>">Pending <span
                class="tab-count"><?= $count_data['pending'] ?></span></a>
        <a href="?status=draft" class="tab-btn <?= $status_filter == 'draft' ? 'active' : '' ?>">Draft <span
                class="tab-count"><?= $count_data['draft'] ?></span></a>
        <a href="?status=ditolak" class="tab-btn <?= $status_filter == 'ditolak' ? 'active' : '' ?>">Ditolak <span
                class="tab-count"><?= $count_data['ditolak'] ?></span></a>
        <a href="?status=diarsipkan" class="tab-btn <?= $status_filter == 'diarsipkan' ? 'active' : '' ?>">Diarsipkan
            <span class="tab-count"><?= $count_data['diarsipkan'] ?></span></a>
    </div>

    <div class="table-responsive">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Info Produk</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($produk->num_rows === 0): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <i class="fa-solid fa-box-open"></i>
                            <h3 style="font-size: 18px; color: #333; margin-bottom: 8px;">Tidak Ada Data</h3>
                            <p style="color: #64748b; margin-bottom: 16px;">Tidak ada produk dengan status
                                <strong><?= ucfirst($status_filter) ?></strong> saat ini.
                            </p>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>

                <?php while ($p = $produk->fetch_assoc()): 
                    $has_varian      = (int)$p['has_varian'] === 1;
                    $harga_min_varian = $has_varian ? $p['min_harga_varian'] : $p['harga'];
                    $harga_max_varian = $has_varian ? $p['max_harga_varian'] : $p['harga'];
                    $stok_terlihat   = $has_varian ? ($p['stok_varian'] > 0 ? $p['stok_varian'] . ' ' . $p['satuan'] : 'Habis') : ($p['stok'] . ' ' . $p['satuan']);
                ?>
                <tr>
                    <td>
                        <div class="prod-info">
                            <?php if ($p['foto_utama']): ?>
                            <img src="../assets/img/produk/<?= htmlspecialchars($p['foto_utama']) ?>" class="prod-img">
                            <?php else: ?>
                            <div class="prod-img-fallback"><i class="fa-solid fa-image"></i></div>
                            <?php endif; ?>
                            <div>
                                <div class="prod-name"><?= htmlspecialchars($p['nama_produk']) ?>
                                    <?php if ($has_varian): ?>
                                    <span
                                        style="display:inline-block; font-size:10px; background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; padding:2px 6px; border-radius:12px; margin-left:6px;">Varian</span>
                                    <?php endif; ?>
                                </div>
                                <div class="prod-cat"><i class="fa-solid fa-tag" style="color:#94a3b8;"></i>
                                    <?= htmlspecialchars($p['nama_kategori'] ?? 'Tanpa Kategori') ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="font-weight: 700; color: #0a6b4e;">
                        <?php if ($has_varian && $harga_min_varian !== $harga_max_varian): ?>
                        Rp <?= number_format($harga_min_varian, 0, ',', '.') ?> - Rp
                        <?= number_format($harga_max_varian, 0, ',', '.') ?>
                        <?php else: ?>
                        Rp <?= number_format($harga_min_varian, 0, ',', '.') ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="background: #f1f5f9; padding: 4px 10px; border-radius: 6px; font-weight: 600;">
                            <?= $stok_terlihat ?>
                        </span>
                    </td>
                    <td>
                        <span class="status-badge <?= $p['status'] ?>">
                            <?php if($p['status'] == 'draft') echo '<i class="fa-solid fa-pen-ruler"></i> Draft'; ?>
                            <?php if($p['status'] == 'pending') echo '<i class="fa-solid fa-clock-rotate-left"></i> Menunggu Review'; ?>
                            <?php if($p['status'] == 'live') echo '<i class="fa-solid fa-check-circle"></i> Sedang Tayang'; ?>
                            <?php if($p['status'] == 'ditolak') echo '<i class="fa-solid fa-circle-xmark"></i> Ditolak'; ?>
                            <?php if($p['status'] == 'diarsipkan') echo '<i class="fa-solid fa-box-archive"></i> Diarsipkan'; ?>
                        </span>
                        <?php if($p['status'] == 'ditolak' && $p['catatan_admin']): ?>
                        <div style="font-size: 11px; color: #ef4444; margin-top: 6px; max-width: 200px;">
                            <strong>Alasan:</strong> <?= htmlspecialchars($p['catatan_admin']) ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns" style="justify-content: center;">

                            <?php if($p['status'] == 'draft' || $p['status'] == 'ditolak'): ?>
                            <a href="aksi/ajukan-produk.php?id=<?= $p['id'] ?>" class="btn-icon"
                                style="background: #e0f2fe; color: #0284c7;" title="Ajukan ke Admin Sekarang"
                                onclick="return confirm('Ajukan produk \'<?= htmlspecialchars($p['nama_produk']) ?>\' ke Admin untuk direview?')">
                                <i class="fa-solid fa-paper-plane"></i>
                            </a>
                            <?php endif; ?>

                            <?php if($p['status'] == 'pending' || $p['status'] == 'live'): ?>
                            <a href="aksi/batalkan-pengajuan.php?id=<?= $p['id'] ?>" class="btn-icon"
                                style="background: #ffedd5; color: #ea580c;"
                                title="<?= $p['status'] == 'live' ? 'Tarik Produk ke Draft (Unpublish)' : 'Tarik Kembali / Batalkan Pengajuan' ?>"
                                onclick="return confirm('<?= $p['status'] == 'live' ? 'Yakin ingin menarik produk ini dari kasir? Produk akan kembali menjadi Draft dan tidak bisa dijual sebelum disetujui ulang.' : 'Tarik kembali pengajuan produk ini menjadi Draft?' ?>')">
                                <i
                                    class="fa-solid <?= $p['status'] == 'live' ? 'fa-store-slash' : 'fa-rotate-left' ?>"></i>
                            </a>
                            <?php endif; ?>

                            <?php if($p['status'] != 'diarsipkan'): ?>
                            <a href="edit.php?id=<?= $p['id'] ?>" class="btn-icon" title="Edit Produk">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <?php else: ?>
                            <span style="font-size: 12px; color: #94a3b8; font-style: italic;">Locked</span>
                            <?php endif; ?>
                            <?php if($p['status'] == 'draft' || $p['status'] == 'ditolak'): ?>
                            <a href="aksi/hapus-produk.php?id=<?= $p['id'] ?>" class="btn-icon"
                                style="background: #fef2f2; color: #ef4444;" title="Hapus Permanen"
                                onclick="return confirm('Yakin ingin menghapus produk \'<?= htmlspecialchars($p['nama_produk']) ?>\' secara permanen? Tindakan ini tidak bisa dibatalkan.')">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                            <?php endif; ?>

                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>