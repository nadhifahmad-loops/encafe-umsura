<?php
session_start();
include '../config/database.php';
$page_title = 'Dashboard';
$active_menu = 'dashboard';
include 'includes/header.php';

$tid = $t['id'];

// JEMBATAN PINTAR: Cari tahu ID lawas (bekas umkm_id) di tabel produk
$q_cari_live_id = $conn->query("
    SELECT p.tenant_id AS live_id 
    FROM produk_tenant pt 
    JOIN produk p ON pt.produk_id = p.id 
    WHERE pt.tenant_id = $tid 
    AND p.tenant_id IS NOT NULL 
    LIMIT 1
");
// Jika ketemu ID lamanya pakai itu, jika tidak ada (tenant baru) pakai $tid asli
$live_id = ($q_cari_live_id && $q_cari_live_id->num_rows > 0) ? $q_cari_live_id->fetch_assoc()['live_id'] : $tid;

// Stats Produk
$total_produk   = $conn->query("SELECT COUNT(*) FROM produk_tenant WHERE tenant_id=$tid")->fetch_row()[0];
$total_live     = $conn->query("SELECT COUNT(*) FROM produk_tenant WHERE tenant_id=$tid AND status='live'")->fetch_row()[0];
$total_pending  = $conn->query("SELECT COUNT(*) FROM produk_tenant WHERE tenant_id=$tid AND status='pending'")->fetch_row()[0];
$total_draft    = $conn->query("SELECT COUNT(*) FROM produk_tenant WHERE tenant_id=$tid AND status='draft'")->fetch_row()[0];

// Omset bulan ini (Berdasarkan transaksi Kasir terpusat)
$q_omset_bulan = $conn->query("
    SELECT 
        COALESCE(SUM(td.subtotal), 0) as kotor,
        COALESCE(SUM(td.qty * p.harga_asli), 0) as bersih
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE p.tenant_id = $live_id 
      AND t.status = 'paid'
      AND MONTH(t.tanggal) = MONTH(NOW()) 
      AND YEAR(t.tanggal) = YEAR(NOW())
")->fetch_assoc();

$omset_kotor_bulan = $q_omset_bulan['kotor'];
$omset_bersih_bulan = $q_omset_bulan['bersih'];

// Omset bulan lalu (untuk trend)
$omset_lalu = $conn->query("
    SELECT COALESCE(SUM(td.subtotal), 0)
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE p.tenant_id = $live_id 
      AND t.status = 'paid'
      AND MONTH(t.tanggal) = MONTH(NOW() - INTERVAL 1 MONTH) 
      AND YEAR(t.tanggal) = YEAR(NOW() - INTERVAL 1 MONTH)
")->fetch_row()[0];

$omset_bulan = $omset_kotor_bulan;
$omset_trend = $omset_lalu > 0 ? round((($omset_bulan - $omset_lalu) / $omset_lalu) * 100, 1) : null;

// Produk terbaru
$produk_baru = $conn->query("
    SELECT p.*, k.nama_kategori as nama_kategori
    FROM produk_tenant p
    LEFT JOIN kategori k ON k.id = p.kategori_id
    WHERE p.tenant_id=$tid
    ORDER BY p.tgl_dibuat DESC LIMIT 5
");

// Penjualan terbaru (Mengambil langsung dari rincian nota kasir)
$jual_baru = $conn->query("
    SELECT 
        t.tanggal AS tgl_jual, 
        td.nama_produk, 
        td.qty AS jumlah, 
        td.harga AS harga_satuan, 
        td.subtotal AS total
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE p.tenant_id = $live_id 
      AND t.status = 'paid'
    ORDER BY t.tanggal DESC 
    LIMIT 5
");

// Notif terbaru
$notif_baru = $conn->query("
    SELECT * FROM notifikasi_tenant WHERE tenant_id=$tid ORDER BY tgl_dibuat DESC LIMIT 3
");
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap');

:root {
    --primary: #10b981;
    /* Emerald 500 */
    --primary-dark: #059669;
    /* Emerald 600 */
    --bg-body: #f8fafc;
    /* Slate 50 */
    --bg-card: #ffffff;
    --text-main: #0f172a;
    /* Slate 900 */
    --text-muted: #64748b;
    /* Slate 500 */
    --border-color: #e2e8f0;
    /* Slate 200 */

    --success-bg: #d1fae5;
    --success-text: #059669;
    --warning-bg: #fef08a;
    --warning-text: #a16207;
    --draft-bg: #f1f5f9;
    --draft-text: #475569;
}

body {
    font-family: 'DM Sans', sans-serif;
    background-color: var(--bg-body);
    color: var(--text-main);
}

/* --- GRID LAYOUTS --- */
.dash-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 28px;
}

.dash-content-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 24px;
    margin-bottom: 24px;
}

@media (max-width: 1024px) {
    .dash-content-grid {
        grid-template-columns: 1fr;
    }
}

/* --- CARDS --- */
.dash-card {
    background: var(--bg-card);
    border-radius: 20px;
    border: 1px solid var(--border-color);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    padding: 24px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.dash-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
}

.card-primary {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    border: none;
}

.card-primary .text-muted {
    color: rgba(255, 255, 255, 0.85);
}

.card-primary .stat-title {
    color: white;
}

/* --- STATS CONTENT --- */
.stat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
}

.stat-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--text-muted);
}

.stat-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.icon-white {
    background: rgba(255, 255, 255, 0.2);
    color: white;
}

.icon-success {
    background: #ecfdf5;
    color: var(--success-text);
}

.icon-warning {
    background: #fefce8;
    color: var(--warning-text);
}

.icon-draft {
    background: #f1f5f9;
    color: var(--draft-text);
}

.stat-value {
    font-size: 32px;
    font-weight: 700;
    line-height: 1.1;
    margin-bottom: 8px;
    letter-spacing: -0.5px;
}

.stat-desc {
    font-size: 13px;
    color: var(--text-muted);
    font-weight: 500;
}

.trend-up {
    color: #34d399;
    font-weight: 600;
}

.trend-down {
    color: #fca5a5;
    font-weight: 600;
}

/* --- SECTIONS (Tables & Lists) --- */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.section-title {
    font-size: 18px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--text-main);
}

.section-title i {
    color: var(--primary);
}

.btn-soft {
    background: #f1f5f9;
    color: var(--text-main);
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
}

.btn-soft:hover {
    background: #e2e8f0;
    color: var(--primary-dark);
}

.btn-primary-sm {
    background: var(--primary);
    color: white;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-primary-sm:hover {
    background: var(--primary-dark);
}

/* --- TABLES --- */
.table-responsive {
    overflow-x: auto;
    margin: -10px;
    padding: 10px;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
}

.modern-table th {
    text-align: left;
    padding: 12px 16px;
    color: var(--text-muted);
    font-size: 13px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1.5px solid var(--border-color);
}

.modern-table td {
    padding: 16px;
    vertical-align: middle;
    border-bottom: 1px solid var(--border-color);
    font-size: 14px;
}

.modern-table tr:last-child td {
    border-bottom: none;
}

.modern-table tbody tr {
    transition: background-color 0.2s;
}

.modern-table tbody tr:hover {
    background-color: #f8fafc;
}

/* --- PRODUCT ITEM COMPONENT --- */
.product-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.product-img {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    object-fit: cover;
    background: #f1f5f9;
}

.product-img-fallback {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #cbd5e1;
    font-size: 18px;
}

.product-info .p-name {
    font-weight: 600;
    color: var(--text-main);
    margin-bottom: 4px;
}

.product-info .p-cat {
    font-size: 12px;
    color: var(--text-muted);
}

/* --- BADGES --- */
/* --- BADGES --- */
.badge {
    padding: 6px 12px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    /* Dibuat lebih tebal agar jelas */
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-transform: capitalize;
    gap: 4px;
}

/* Warna sesuai dengan halaman kelola produk */
.badge.live {
    background: #ecfdf5;
    color: #059669;
}

.badge.pending {
    background: #fefce8;
    color: #ca8a04;
}

.badge.draft {
    background: #f1f5f9;
    color: #475569;
}

.badge.ditolak {
    background: #fef2f2;
    color: #dc2626;
}

.badge.diarsipkan {
    background: #f1f5f9;
    color: #475569;
    border: 1px dashed #cbd5e1;
}

/* --- NOTIFICATIONS --- */
.notif-item {
    display: flex;
    gap: 14px;
    padding: 16px 0;
    border-bottom: 1px solid var(--border-color);
}

.notif-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.notif-item.read {
    opacity: 0.6;
}

.notif-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 16px;
}

.notif-content {
    flex: 1;
    min-width: 0;
}

.notif-title {
    font-weight: 600;
    font-size: 14px;
    color: var(--text-main);
    margin-bottom: 4px;
    line-height: 1.4;
}

.notif-time {
    font-size: 12px;
    color: var(--text-muted);
}

.notif-dot {
    width: 8px;
    height: 8px;
    background: var(--primary);
    border-radius: 50%;
    flex-shrink: 0;
    margin-top: 6px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 32px;
    color: #cbd5e1;
    margin-bottom: 12px;
    display: block;
}
</style>

<div class="dash-stats-grid">

    <div class="dash-card card-primary">
        <div class="stat-header">
            <span class="stat-title">Pendapatan Bersih</span>
            <div class="stat-icon icon-white">
                <i class="fas fa-hand-holding-dollar"></i>
            </div>
        </div>
        <div class="stat-value" style="font-size: 28px;">
            Rp <?= number_format($omset_bersih_bulan, 0, ',', '.') ?>
        </div>
        <div class="stat-desc"
            style="margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(255,255,255,0.2);">
            <span class="text-muted" style="color: rgba(255,255,255,0.9); font-size: 12px;">
                <i class="fas fa-receipt"></i> Omset Kotor: Rp <?= number_format($omset_kotor_bulan, 0, ',', '.') ?>
            </span>
        </div>
    </div>

    <div class="dash-card">
        <div class="stat-header">
            <span class="stat-title">Produk Tayang</span>
            <div class="stat-icon icon-success">
                <i class="fas fa-box-open"></i>
            </div>
        </div>
        <div class="stat-value"><?= $total_live ?></div>
        <div class="stat-desc">dari <?= $total_produk ?> total produk</div>
    </div>

    <div class="dash-card">
        <div class="stat-header">
            <span class="stat-title">Menunggu Review</span>
            <div class="stat-icon icon-warning">
                <i class="fas fa-clock-rotate-left"></i>
            </div>
        </div>
        <div class="stat-value"><?= $total_pending ?></div>
        <div class="stat-desc">produk pending admin</div>
    </div>

    <div class="dash-card">
        <div class="stat-header">
            <span class="stat-title">Draft Produk</span>
            <div class="stat-icon icon-draft">
                <i class="fas fa-file-lines"></i>
            </div>
        </div>
        <div class="stat-value"><?= $total_draft ?></div>
        <div class="stat-desc">produk belum diajukan</div>
    </div>

</div>

<div class="dash-content-grid">

    <div class="dash-card" style="padding: 24px 0;">
        <div class="section-header" style="padding: 0 24px;">
            <h3 class="section-title"><i class="fas fa-cubes"></i> Produk Terbaru</h3>
            <a href="produk.php" class="btn-soft">Lihat Semua</a>
        </div>

        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th style="padding-left: 24px;">Info Produk</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th style="padding-right: 24px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($produk_baru->num_rows === 0): ?>
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <p>Belum ada produk. <a href="tambah-produk.php"
                                        style="color:var(--primary); font-weight:600;">Tambah sekarang</a></p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>

                    <?php while ($p = $produk_baru->fetch_assoc()): ?>
                    <tr>
                        <td style="padding-left: 24px;">
                            <div class="product-cell">
                                <?php if ($p['foto_utama']): ?>
                                <img src="../assets/img/produk/<?= htmlspecialchars($p['foto_utama']) ?>"
                                    class="product-img" alt="Foto">
                                <?php else: ?>
                                <div class="product-img-fallback">
                                    <i class="fas fa-image"></i>
                                </div>
                                <?php endif; ?>
                                <div class="product-info">
                                    <div class="p-name"><?= htmlspecialchars($p['nama_produk']) ?></div>
                                    <div class="p-cat"><?= htmlspecialchars($p['nama_kategori'] ?? 'Tanpa Kategori') ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td style="font-weight:600;">Rp <?= number_format($p['harga'], 0, ',', '.') ?></td>
                        <td><?= $p['stok'] ?> <span
                                style="font-size:12px; color:var(--text-muted);"><?= htmlspecialchars($p['satuan']) ?></span>
                        </td>
                        <td style="padding-right: 24px;">
                            <span class="badge <?= $p['status'] ?>">
                                <?php if($p['status'] == 'draft') echo '<i class="fa-solid fa-pen-ruler"></i>'; ?>
                                <?php if($p['status'] == 'pending') echo '<i class="fa-solid fa-clock-rotate-left"></i>'; ?>
                                <?php if($p['status'] == 'live') echo '<i class="fa-solid fa-check-circle"></i>'; ?>
                                <?php if($p['status'] == 'ditolak') echo '<i class="fa-solid fa-circle-xmark"></i>'; ?>
                                <?php if($p['status'] == 'diarsipkan') echo '<i class="fa-solid fa-box-archive"></i>'; ?>
                                <?= ucfirst($p['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<div class="dash-card" style="padding: 24px 0;">
    <div class="section-header" style="padding: 0 24px;">
        <h3 class="section-title"><i class="fas fa-receipt"></i> Penjualan Terakhir</h3>
        <a href="penjualan.php" class="btn-soft">Lihat Semua</a>
    </div>

    <div class="table-responsive">
        <table class="modern-table">
            <thead>
                <tr>
                    <th style="padding-left: 24px;">Tanggal</th>
                    <th>Nama Produk</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan</th>
                    <th style="padding-right: 24px;">Total Belanja</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($jual_baru->num_rows === 0): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <i class="fas fa-chart-simple"></i>
                            <p>Belum ada riwayat penjualan.</p>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>

                <?php while ($j = $jual_baru->fetch_assoc()): ?>
                <tr>
                    <td style="padding-left: 24px; white-space:nowrap; color: var(--text-muted); font-weight: 500;">
                        <i class="far fa-calendar-alt" style="margin-right: 6px;"></i>
                        <?= date('d M Y', strtotime($j['tgl_jual'])) ?>
                    </td>
                    <td style="font-weight: 600;"><?= htmlspecialchars($j['nama_produk']) ?></td>
                    <td>
                        <span
                            style="background: var(--bg-body); padding: 4px 10px; border-radius: 8px; font-weight: 600;">
                            <?= $j['jumlah'] ?>x
                        </span>
                    </td>
                    <td style="color: var(--text-muted);">Rp <?= number_format($j['harga_satuan'], 0, ',', '.') ?></td>
                    <td style="padding-right: 24px; font-weight: 700; color: var(--primary-dark);">
                        Rp <?= number_format($j['total'], 0, ',', '.') ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>