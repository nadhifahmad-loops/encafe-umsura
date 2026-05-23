<?php
session_start();
include '../../config/database.php';
$page = "Detail Tenant";
include '../includes/header.php';
include '../includes/sidebar.php';

date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header("Location: daftar-tenant.php");
    exit;
}

// Ambil data tenant
$qTenant = mysqli_query($conn, "SELECT * FROM tenant WHERE id = $id");
$tenant = mysqli_fetch_assoc($qTenant);
if (!$tenant) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Tenant tidak ditemukan.'];
    header("Location: daftar-tenant.php");
    exit;
}

// ============================================================
// HITUNG KEUANGAN TENANT
// ============================================================

// 1. Total omset dari semua transaksi tenant (semua waktu)
$qOmset = mysqli_query($conn, "
    SELECT COALESCE(SUM(t.total_harga), 0) AS total_omset, COUNT(t.id) AS total_trx
    FROM transaksi t
    WHERE t.status = 'paid' AND t.tenant_id = $id
");
$omsetRow = mysqli_fetch_assoc($qOmset);
$total_omset    = (int)$omsetRow['total_omset'];
$total_trx      = (int)$omsetRow['total_trx'];

// 2. Total harga modal (harga_asli) dari produk yang terjual milik tenant ini
$qModal = mysqli_query($conn, "
    SELECT COALESCE(SUM(COALESCE(pv.harga_asli, p.harga_asli) * td.qty), 0) AS total_modal
    FROM transaksi t
    JOIN transaksi_detail td ON td.transaksi_id = t.id
    JOIN produk p ON p.id = td.produk_id
    LEFT JOIN produk_varian pv ON pv.id = td.varian_id
    WHERE t.status = 'paid' AND t.tenant_id = $id
");
// Keterangan: COALESCE(pv.harga_asli, p.harga_asli) memastikan produk varian
// mengambil harga modal dari tabel produk_varian (bukan produk yang nilainya 0)
$total_modal = (int)mysqli_fetch_assoc($qModal)['total_modal'];

// 3. Total yang sudah dicairkan ke tenant ini (dari tabel kas)
$qSudahCair = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total_cair
    FROM kas
    WHERE jenis = 'keluar' AND sumber = 'pencairan' AND tenant_id = $id
");
$sudah_dicairkan = (int)mysqli_fetch_assoc($qSudahCair)['total_cair'];

// 4. Hitung: keuntungan admin = omset - modal, uang tenant = modal, belum dicairkan
$keuntungan_admin   = $total_omset - $total_modal;   // margin/laba admin
$hak_tenant         = $total_modal;                  // uang tenant = modal produknya
$belum_dicairkan    = $hak_tenant - $sudah_dicairkan; // sisa yang belum diserahkan

// 5. Riwayat pencairan untuk tenant ini
$qRiwayat = mysqli_query($conn, "
    SELECT * FROM kas
    WHERE jenis = 'keluar' AND sumber = 'pencairan' AND tenant_id = $id
    ORDER BY tanggal DESC
    LIMIT 20
");

// 6. Produk terlaris tenant
$qProduk = mysqli_query($conn, "
    SELECT
        p.nama_produk,
        p.has_varian,
        SUM(td.qty)      AS total_qty,
        SUM(td.subtotal) AS total_pendapatan,
        MIN(COALESCE(pv.harga_asli, p.harga_asli)) AS harga_asli_min,
        MAX(COALESCE(pv.harga_asli, p.harga_asli)) AS harga_asli_max,
        MIN(COALESCE(pv.harga_jual, p.harga_jual)) AS harga_jual_min,
        MAX(COALESCE(pv.harga_jual, p.harga_jual)) AS harga_jual_max
    FROM transaksi t
    JOIN transaksi_detail td ON td.transaksi_id = t.id
    JOIN produk p            ON p.id = td.produk_id
    LEFT JOIN produk_varian pv ON pv.id = td.varian_id
    WHERE t.status = 'paid' AND t.tenant_id = $id
    GROUP BY p.id
    ORDER BY total_qty DESC
    LIMIT 5
");
// MIN/MAX dipakai supaya produk dengan banyak varian tetap tampil range harga yang benar

// 7. Transaksi terbaru
$qTrxTerbaru = mysqli_query($conn, "
    SELECT t.no_nota, t.total_harga, t.tanggal
    FROM transaksi t
    WHERE t.status = 'paid' AND t.tenant_id = $id
    ORDER BY t.tanggal DESC
    LIMIT 5
");
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap"
    rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if(isset($_SESSION['alert'])): ?>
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
<?php unset($_SESSION['alert']); endif; ?>

<div class="content">
    <div class="detail-page">

        <!-- ===== BREADCRUMB ===== -->
        <div class="breadcrumb-bar">
            <a href="daftar-tenant.php"><i class="fas fa-store"></i> Daftar Tenant</a>
            <span class="bc-sep"><i class="fas fa-chevron-right"></i></span>
            <span><?= htmlspecialchars($tenant['nama_toko']) ?></span>
        </div>

        <!-- ===== HERO TENANT ===== -->
        <div class="tenant-hero">
            <div class="tenant-hero-left">
                <div class="tenant-avatar"><?= strtoupper(substr($tenant['nama_toko'], 0, 2)) ?></div>
                <div class="tenant-hero-info">
                    <h1 class="tenant-name"><?= htmlspecialchars($tenant['nama_toko']) ?></h1>
                    <p class="tenant-owner"><i class="fas fa-user"></i> <?= htmlspecialchars($tenant['nama_pemilik']) ?>
                    </p>
                    <div class="tenant-tags">
                        <span class="tag-status <?= $tenant['is_aktif'] ? 'tag-aktif' : 'tag-nonaktif' ?>">
                            <i class="fas fa-circle" style="font-size:7px;"></i>
                            <?= $tenant['is_aktif'] ? 'Toko Aktif' : 'Toko Nonaktif' ?>
                        </span>
                        <span class="tag-info"><i class="fab fa-whatsapp"></i>
                            <?= htmlspecialchars($tenant['nomor_wa']) ?></span>
                        <?php if(!empty($tenant['latitude']) && !empty($tenant['longitude'])): ?>
                        <a href="https://www.google.com/maps?q=<?= $tenant['latitude'] ?>,<?= $tenant['longitude'] ?>"
                            target="_blank" class="tag-maps">
                            <i class="fas fa-map-marker-alt"></i> Buka Maps
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="tenant-hero-right">
                <a href="edit-tenant.php?id=<?= $tenant['id'] ?>" class="btn-edit-tenant">
                    <i class="fas fa-edit"></i> Edit Tenant
                </a>
            </div>
        </div>

        <!-- ===== SUMMARY KEUANGAN ===== -->
        <div class="keu-grid">
            <!-- CARD: Total Omset -->
            <div class="keu-card keu-omset">
                <div class="keu-icon-wrap"><i class="fas fa-chart-line"></i></div>
                <div class="keu-info">
                    <span class="keu-label">Total Omset Terjual</span>
                    <span class="keu-val">Rp <?= number_format($total_omset, 0, ',', '.') ?></span>
                    <span class="keu-sub"><?= number_format($total_trx) ?> transaksi</span>
                </div>
            </div>

            <!-- CARD: Modal Tenant -->
            <div class="keu-card keu-modal">
                <div class="keu-icon-wrap"><i class="fas fa-boxes-stacked"></i></div>
                <div class="keu-info">
                    <span class="keu-label">Total Hak Tenant (Modal)</span>
                    <span class="keu-val">Rp <?= number_format($hak_tenant, 0, ',', '.') ?></span>
                    <span class="keu-sub">Harga asli produk terjual</span>
                </div>
            </div>

            <!-- CARD: Keuntungan Admin -->
            <div class="keu-card keu-profit">
                <div class="keu-icon-wrap"><i class="fas fa-coins"></i></div>
                <div class="keu-info">
                    <span class="keu-label">Margin / Laba Admin</span>
                    <span class="keu-val">Rp <?= number_format($keuntungan_admin, 0, ',', '.') ?></span>
                    <span class="keu-sub">Omset − Modal tenant</span>
                </div>
            </div>

            <!-- CARD: Sudah Dicairkan -->
            <div class="keu-card keu-cair">
                <div class="keu-icon-wrap"><i class="fas fa-hand-holding-dollar"></i></div>
                <div class="keu-info">
                    <span class="keu-label">Sudah Dicairkan</span>
                    <span class="keu-val">Rp <?= number_format($sudah_dicairkan, 0, ',', '.') ?></span>
                    <span class="keu-sub">Total yang telah diserahkan</span>
                </div>
            </div>
        </div>

        <!-- ===== BANNER PENCAIRAN ===== -->
        <?php if ($belum_dicairkan > 0): ?>
        <div class="pencairan-banner">
            <div class="pcb-left">
                <div class="pcb-icon"><i class="fas fa-money-bill-transfer"></i></div>
                <div class="pcb-text">
                    <div class="pcb-label">Dana Yang Harus Diserahkan ke Tenant</div>
                    <div class="pcb-amount">Rp <?= number_format($belum_dicairkan, 0, ',', '.') ?></div>
                    <div class="pcb-note">Belum dicairkan dari total hak tenant Rp
                        <?= number_format($hak_tenant, 0, ',', '.') ?></div>
                </div>
            </div>
            <button class="btn-cairkan" onclick="openModalCairkan()">
                <i class="fas fa-paper-plane"></i>
                Serahkan Dana ke Tenant
            </button>
        </div>
        <?php else: ?>
        <div class="pencairan-banner pencairan-lunas">
            <div class="pcb-left">
                <div class="pcb-icon pcb-icon-lunas"><i class="fas fa-circle-check"></i></div>
                <div class="pcb-text">
                    <div class="pcb-label">Status Pencairan</div>
                    <div class="pcb-amount" style="color: #16a34a;">Semua Dana Sudah Diserahkan ✓</div>
                    <div class="pcb-note">Tidak ada dana yang perlu dicairkan saat ini</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== 2 KOLOM: PRODUK TERLARIS + TRANSAKSI TERBARU ===== -->
        <div class="two-col-grid">

            <!-- Produk Terlaris -->
            <div class="box-card">
                <div class="box-card-header">
                    <span><i class="fas fa-fire" style="color:#f97316;"></i> Produk Terlaris</span>
                </div>
                <div class="box-card-body">
                    <?php if (mysqli_num_rows($qProduk) > 0): ?>
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th style="text-align:center;">Terjual</th>
                                <th style="text-align:right;">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($p = mysqli_fetch_assoc($qProduk)): ?>
                            <tr>
                                <td>
                                    <div class="prod-name"><?= htmlspecialchars($p['nama_produk']) ?></div>
                                    <div class="prod-harga">
                                        <?php if ($p['has_varian']): ?>
                                        <?php if ($p['harga_asli_min'] === $p['harga_asli_max']): ?>
                                        Modal: Rp <?= number_format($p['harga_asli_min'], 0, ',', '.') ?>
                                        &nbsp;|&nbsp; Jual: Rp <?= number_format($p['harga_jual_min'], 0, ',', '.') ?>
                                        <?php else: ?>
                                        Modal: Rp
                                        <?= number_format($p['harga_asli_min'], 0, ',', '.') ?>–<?= number_format($p['harga_asli_max'], 0, ',', '.') ?>
                                        &nbsp;|&nbsp; Jual: Rp
                                        <?= number_format($p['harga_jual_min'], 0, ',', '.') ?>–<?= number_format($p['harga_jual_max'], 0, ',', '.') ?>
                                        <?php endif; ?>
                                        <span class="varian-tag"><i class="fas fa-layer-group"></i> Varian</span>
                                        <?php else: ?>
                                        Modal: Rp <?= number_format($p['harga_asli_min'], 0, ',', '.') ?>
                                        &nbsp;|&nbsp; Jual: Rp <?= number_format($p['harga_jual_min'], 0, ',', '.') ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="text-align:center;">
                                    <span class="qty-badge"><?= number_format($p['total_qty']) ?> pcs</span>
                                </td>
                                <td style="text-align:right;" class="num-green">Rp
                                    <?= number_format($p['total_pendapatan'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-mini"><i class="fas fa-box-open"></i>
                        <p>Belum ada produk terjual</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Transaksi Terbaru -->
            <div class="box-card">
                <div class="box-card-header">
                    <span><i class="fas fa-receipt" style="color:#2563eb;"></i> Transaksi Terbaru</span>
                </div>
                <div class="box-card-body">
                    <?php if (mysqli_num_rows($qTrxTerbaru) > 0): ?>
                    <table class="mini-table">
                        <thead>
                            <tr>
                                <th>No. Nota</th>
                                <th>Tanggal</th>
                                <th style="text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($trx = mysqli_fetch_assoc($qTrxTerbaru)): ?>
                            <tr>
                                <td><span class="nota-badge"><?= htmlspecialchars($trx['no_nota']) ?></span></td>
                                <td class="tgl-cell">
                                    <span><?= date('d M Y', strtotime($trx['tanggal'])) ?></span>
                                    <span class="tgl-time"><?= date('H:i', strtotime($trx['tanggal'])) ?></span>
                                </td>
                                <td style="text-align:right;" class="num-green">Rp
                                    <?= number_format($trx['total_harga'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-mini"><i class="fas fa-receipt"></i>
                        <p>Belum ada transaksi</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== RIWAYAT PENCAIRAN ===== -->
        <div class="box-card" style="margin-top: 20px;">
            <div class="box-card-header">
                <span><i class="fas fa-history" style="color:#0a6b4e;"></i> Riwayat Pencairan Dana</span>
            </div>
            <div class="box-card-body">
                <?php if (mysqli_num_rows($qRiwayat) > 0): ?>
                <table class="mini-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th style="text-align:right;">Jumlah Diserahkan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($r = mysqli_fetch_assoc($qRiwayat)): ?>
                        <tr>
                            <td class="tgl-cell">
                                <span><?= date('d M Y', strtotime($r['tanggal'])) ?></span>
                                <span class="tgl-time"><?= date('H:i', strtotime($r['tanggal'])) ?></span>
                            </td>
                            <td style="color:#555;"><?= htmlspecialchars($r['keterangan']) ?></td>
                            <td style="text-align:right;" class="num-red">− Rp
                                <?= number_format($r['jumlah'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-mini"><i class="fas fa-hand-holding-dollar"></i>
                    <p>Belum ada riwayat pencairan</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- /.detail-page -->
</div><!-- /.content -->

<!-- ===== MODAL CAIRKAN ===== -->
<div id="modalCairkan" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-head">
            <h4><i class="fas fa-money-bill-transfer" style="color:#0a6b4e;"></i> Serahkan Dana ke Tenant</h4>
            <button class="modal-close" onclick="closeModalCairkan()"><i class="fas fa-xmark"></i></button>
        </div>
        <div class="modal-tenant-info">
            <div class="mti-avatar"><?= strtoupper(substr($tenant['nama_toko'], 0, 2)) ?></div>
            <div>
                <div class="mti-name"><?= htmlspecialchars($tenant['nama_toko']) ?></div>
                <div class="mti-owner"><?= htmlspecialchars($tenant['nama_pemilik']) ?></div>
            </div>
        </div>
        <div class="modal-info-row">
            <div class="mir-item">
                <span class="mir-label">Hak Tenant (Modal)</span>
                <span class="mir-val">Rp <?= number_format($hak_tenant, 0, ',', '.') ?></span>
            </div>
            <div class="mir-item">
                <span class="mir-label">Sudah Dicairkan</span>
                <span class="mir-val" style="color:#dc2626;">− Rp
                    <?= number_format($sudah_dicairkan, 0, ',', '.') ?></span>
            </div>
            <div class="mir-item mir-item-total">
                <span class="mir-label">Sisa Harus Diserahkan</span>
                <span class="mir-val" style="color:#0a6b4e; font-size:1.2rem;">Rp
                    <?= number_format($belum_dicairkan, 0, ',', '.') ?></span>
            </div>
        </div>
        <form action="proses_pencairan.php" method="POST" class="modal-form">
            <input type="hidden" name="tenant_id" value="<?= $tenant['id'] ?>">
            <div class="form-field">
                <label class="form-label"><i class="fas fa-money-bill-wave"></i> Jumlah Yang Diserahkan (Rp)</label>
                <input type="number" name="jumlah" id="inputJumlah" class="form-input" value="<?= $belum_dicairkan ?>"
                    max="<?= $belum_dicairkan ?>" min="1" step="1" required placeholder="Nominal pencairan...">
                <small class="form-hint">Maksimal: Rp <?= number_format($belum_dicairkan, 0, ',', '.') ?></small>
            </div>
            <div class="form-field">
                <label class="form-label"><i class="fas fa-note-sticky"></i> Keterangan</label>
                <textarea name="keterangan" class="form-textarea" rows="2" required
                    placeholder="Contoh: Pencairan bulan April 2025"><?= "Pencairan dana Tenant: " . htmlspecialchars($tenant['nama_toko']) ?></textarea>
            </div>
            <button type="submit" class="btn-submit-cair">
                <i class="fas fa-paper-plane"></i> Konfirmasi & Serahkan Dana
            </button>
        </form>
    </div>
</div>

<style>
.detail-page {
    font-family: 'Plus Jakarta Sans', sans-serif;
    max-width: 100%;
    padding-bottom: 60px;
}

/* BREADCRUMB */
.breadcrumb-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: #64748b;
    margin-bottom: 20px;
}

.breadcrumb-bar a {
    color: #0a6b4e;
    text-decoration: none;
    font-weight: 600;
}

.breadcrumb-bar a:hover {
    text-decoration: underline;
}

.bc-sep {
    font-size: 10px;
    color: #cbd5e1;
}

/* HERO */
.tenant-hero {
    background: #fff;
    border-radius: 18px;
    padding: 28px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
    border: 1px solid #f0f2f5;
    gap: 20px;
    flex-wrap: wrap;
}

.tenant-hero-left {
    display: flex;
    align-items: center;
    gap: 20px;
}

.tenant-avatar {
    width: 70px;
    height: 70px;
    background: linear-gradient(135deg, #0a6b4e, #1a9e75);
    color: #fff;
    font-size: 24px;
    font-weight: 800;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 6px 18px rgba(10, 107, 78, 0.3);
    flex-shrink: 0;
}

.tenant-name {
    font-size: 22px;
    font-weight: 800;
    color: #111;
    margin: 0 0 4px;
}

.tenant-owner {
    font-size: 13px;
    color: #64748b;
    margin: 0 0 10px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.tenant-tags {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}

.tag-status,
.tag-info,
.tag-maps {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.tag-aktif {
    background: #dcfce7;
    color: #166534;
}

.tag-nonaktif {
    background: #f1f5f9;
    color: #475569;
}

.tag-info {
    background: #f0fdf4;
    color: #065f46;
}

.tag-maps {
    background: #fef2f2;
    color: #dc2626;
    text-decoration: none;
}

.tag-maps:hover {
    background: #fee2e2;
}

.btn-edit-tenant {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    background: #f8fafc;
    color: #334155;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
}

.btn-edit-tenant:hover {
    border-color: #0a6b4e;
    color: #0a6b4e;
    background: #f0fdf4;
}

/* SUMMARY KEUANGAN */
.keu-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 20px;
}

.keu-card {
    background: #fff;
    border-radius: 16px;
    padding: 20px;
    display: flex;
    gap: 14px;
    align-items: flex-start;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
    border: 1px solid #f0f0f0;
    position: relative;
    overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
}

.keu-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
}

.keu-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    border-radius: 16px 16px 0 0;
}

.keu-omset::before {
    background: linear-gradient(90deg, #0a6b4e, #1a9e75);
}

.keu-modal::before {
    background: linear-gradient(90deg, #7c3aed, #a78bfa);
}

.keu-profit::before {
    background: linear-gradient(90deg, #d97706, #fbbf24);
}

.keu-cair::before {
    background: linear-gradient(90deg, #0284c7, #38bdf8);
}

.keu-icon-wrap {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.keu-omset .keu-icon-wrap {
    background: #ecfdf5;
    color: #059669;
}

.keu-modal .keu-icon-wrap {
    background: #f5f3ff;
    color: #7c3aed;
}

.keu-profit .keu-icon-wrap {
    background: #fffbeb;
    color: #d97706;
}

.keu-cair .keu-icon-wrap {
    background: #f0f9ff;
    color: #0284c7;
}

.keu-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.keu-label {
    font-size: 11px;
    font-weight: 700;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.keu-val {
    font-size: 1.15rem;
    font-weight: 800;
    color: #111;
    letter-spacing: -0.5px;
}

.keu-sub {
    font-size: 11px;
    color: #aaa;
}

/* BANNER PENCAIRAN */
.pencairan-banner {
    background: linear-gradient(135deg, #fff7ed, #ffedd5);
    border: 2px solid #fed7aa;
    border-radius: 16px;
    padding: 22px 26px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 20px;
    flex-wrap: wrap;
}

.pencairan-lunas {
    background: linear-gradient(135deg, #f0fdf4, #dcfce7);
    border-color: #bbf7d0;
}

.pcb-left {
    display: flex;
    align-items: center;
    gap: 18px;
}

.pcb-icon {
    width: 52px;
    height: 52px;
    background: linear-gradient(135deg, #ea580c, #f97316);
    color: #fff;
    font-size: 22px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 14px rgba(234, 88, 12, 0.3);
    flex-shrink: 0;
}

.pcb-icon-lunas {
    background: linear-gradient(135deg, #16a34a, #22c55e);
    box-shadow: 0 4px 14px rgba(22, 163, 74, 0.3);
}

.pcb-label {
    font-size: 12px;
    font-weight: 700;
    color: #9a3412;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}

.pencairan-lunas .pcb-label {
    color: #166534;
}

.pcb-amount {
    font-size: 1.6rem;
    font-weight: 800;
    color: #c2410c;
    letter-spacing: -0.5px;
}

.pcb-note {
    font-size: 12px;
    color: #9a3412;
    margin-top: 2px;
}

.btn-cairkan {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 24px;
    background: linear-gradient(135deg, #0a6b4e, #0d8a60);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    box-shadow: 0 4px 16px rgba(10, 107, 78, 0.35);
    transition: all 0.2s;
}

.btn-cairkan:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(10, 107, 78, 0.45);
}

/* 2 KOLOM */
.two-col-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 0;
}

/* BOX CARD */
.box-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #f0f2f5;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}

.box-card-header {
    padding: 16px 20px;
    border-bottom: 1px solid #f0f2f5;
    font-size: 14px;
    font-weight: 700;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 8px;
    background: #fafafa;
}

.box-card-body {
    padding: 4px 0;
}

/* MINI TABLE */
.mini-table {
    width: 100%;
    border-collapse: collapse;
}

.mini-table thead th {
    padding: 11px 16px;
    font-size: 11px;
    font-weight: 700;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #f4f6f8;
    text-align: left;
    background: #fafafa;
}

.mini-table tbody tr {
    border-bottom: 1px solid #f8fafc;
    transition: background 0.12s;
}

.mini-table tbody tr:hover {
    background: #fafcfb;
}

.mini-table tbody td {
    padding: 13px 16px;
    font-size: 13px;
    color: #374151;
    vertical-align: middle;
}

.mini-table tbody tr:last-child {
    border-bottom: none;
}

.prod-name {
    font-weight: 600;
    color: #1f2937;
    font-size: 13px;
}

.prod-harga {
    font-size: 11px;
    color: #9ca3af;
    margin-top: 2px;
}

.varian-tag {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    margin-left: 6px;
    padding: 2px 7px;
    background: #eff6ff;
    color: #2563eb;
    border-radius: 5px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.3px;
    vertical-align: middle;
}

.qty-badge {
    background: #eff6ff;
    color: #2563eb;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
}

.nota-badge {
    font-family: 'DM Mono', monospace;
    font-size: 12px;
    background: #f8fafc;
    padding: 3px 8px;
    border-radius: 5px;
    color: #334155;
}

.tgl-cell span:first-child {
    display: block;
    font-weight: 600;
    font-size: 13px;
    color: #1f2937;
}

.tgl-time {
    font-size: 11px;
    color: #9ca3af;
    font-family: 'DM Mono', monospace;
}

.num-green {
    font-weight: 700;
    color: #16a34a;
    font-family: 'DM Mono', monospace;
    font-size: 13px;
}

.num-red {
    font-weight: 700;
    color: #dc2626;
    font-family: 'DM Mono', monospace;
    font-size: 13px;
}

.empty-mini {
    text-align: center;
    padding: 40px 20px;
    color: #d1d5db;
}

.empty-mini i {
    font-size: 32px;
    margin-bottom: 10px;
    display: block;
}

.empty-mini p {
    font-size: 13px;
    color: #9ca3af;
    margin: 0;
}

/* MODAL */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9000;
    background: rgba(0, 0, 0, 0.45);
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-overlay.active {
    display: flex;
}

.modal-box {
    background: #fff;
    border-radius: 20px;
    width: 100%;
    max-width: 460px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
    overflow: hidden;
    animation: modalIn 0.2s ease;
}

@keyframes modalIn {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(12px);
    }

    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.modal-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px 18px;
    border-bottom: 2px solid #f0f2f5;
}

.modal-head h4 {
    font-size: 16px;
    font-weight: 700;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.modal-close {
    width: 32px;
    height: 32px;
    background: #f3f4f6;
    border: none;
    border-radius: 8px;
    color: #6b7280;
    font-size: 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s;
}

.modal-close:hover {
    background: #e5e7eb;
    color: #111;
}

.modal-tenant-info {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 24px;
    background: #f8fafc;
    border-bottom: 1px solid #f0f2f5;
}

.mti-avatar {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, #0a6b4e, #1a9e75);
    color: #fff;
    font-size: 16px;
    font-weight: 800;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.mti-name {
    font-weight: 700;
    color: #111;
    font-size: 14px;
}

.mti-owner {
    font-size: 12px;
    color: #64748b;
}

.modal-info-row {
    padding: 16px 24px 12px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    border-bottom: 1px solid #f0f2f5;
}

.mir-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.mir-item-total {
    padding-top: 10px;
    border-top: 1px dashed #e2e8f0;
}

.mir-label {
    font-size: 12px;
    color: #64748b;
    font-weight: 600;
}

.mir-val {
    font-size: 14px;
    font-weight: 700;
    color: #111;
    font-family: 'DM Mono', monospace;
}

.modal-form {
    padding: 16px 24px 24px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.form-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.form-label {
    font-size: 12px;
    font-weight: 700;
    color: #374151;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.form-input,
.form-textarea {
    padding: 11px 14px;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    color: #111;
    transition: border-color 0.2s, box-shadow 0.2s;
    outline: none;
}

.form-textarea {
    resize: vertical;
}

.form-input:focus,
.form-textarea:focus {
    border-color: #0a6b4e;
    box-shadow: 0 0 0 3px rgba(10, 107, 78, 0.1);
}

.form-hint {
    font-size: 11px;
    color: #9ca3af;
}

.btn-submit-cair {
    padding: 14px;
    background: linear-gradient(135deg, #0a6b4e, #0d8a60);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s;
    box-shadow: 0 4px 14px rgba(10, 107, 78, 0.3);
}

.btn-submit-cair:hover {
    transform: scale(1.01);
    box-shadow: 0 6px 20px rgba(10, 107, 78, 0.4);
}

/* RESPONSIVE */
@media (max-width: 1024px) {
    .keu-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .two-col-grid {
        grid-template-columns: 1fr;
    }

    .keu-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .pencairan-banner {
        flex-direction: column;
        align-items: flex-start;
    }

    .tenant-hero {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (max-width: 540px) {
    .keu-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
function openModalCairkan() {
    document.getElementById('modalCairkan').style.display = 'flex';
}

function closeModalCairkan() {
    document.getElementById('modalCairkan').style.display = 'none';
}
window.addEventListener('click', function(e) {
    if (e.target.id === 'modalCairkan') closeModalCairkan();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModalCairkan();
});
</script>