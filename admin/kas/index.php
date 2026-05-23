<?php
session_start();
include '../../partials/auth.php';
include '../../config/database.php';
$page = "Dashboard Kas";
include '../includes/header.php';
include '../includes/sidebar.php';

date_default_timezone_set('Asia/Jakarta');

// ==========================================================
// FILTER TANGGAL
// ==========================================================
$today = date('Y-m-d');
$filter = $_GET['filter'] ?? '1bulan';
$start_filter = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end_filter = (!empty($_GET['end'])) ? $_GET['end'] : $today;

switch ($filter) {
    case 'harian':
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $periodeText = "Harian — " . date('d/m/Y', strtotime($today));
        $periodeShort = "Hari Ini";
        break;
    case '7hari':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -6 days"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "7 Hari — " . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter));
        $periodeShort = "7 Hari";
        break;
    case '1bulan':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -1 month +1 day"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "1 Bulan — " . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter));
        $periodeShort = "1 Bulan";
        break;
    case 'custom':
        $start_filter = !empty($_GET['start']) ? $_GET['start'] : $today;
        $end_filter = !empty($_GET['end']) ? $_GET['end'] : $today;
        if ($start_filter > $end_filter) $end_filter = $start_filter;
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "Custom — " . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter));
        $periodeShort = "Custom";
        break;
    default:
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $periodeText = "Harian — " . date('d/m/Y', strtotime($today));
        $periodeShort = "Hari Ini";
}

// Hitung Omset & Kas
$qOmsetAll = mysqli_query($conn, "SELECT SUM(total_harga) as total_omset FROM transaksi WHERE status = 'paid'");
$omset_all = mysqli_fetch_assoc($qOmsetAll)['total_omset'] ?? 0;

$qManualMasukAll = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='masuk' AND (sumber='manual' OR sumber='pencairan')");
$manual_masuk_all = mysqli_fetch_assoc($qManualMasukAll)['total'] ?? 0;

$qManualKeluarAll = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='keluar'");
$manual_keluar_all = mysqli_fetch_assoc($qManualKeluarAll)['total'] ?? 0;

$qOmsetPeriode = mysqli_query($conn, "SELECT SUM(total_harga) as total_omset, COUNT(*) as jumlah_transaksi FROM transaksi WHERE status = 'paid' AND tanggal BETWEEN '$start_date' AND '$end_date'");
$row_omset = mysqli_fetch_assoc($qOmsetPeriode);
$omset_periode = $row_omset['total_omset'] ?? 0;
$jumlah_transaksi = $row_omset['jumlah_transaksi'] ?? 0;

$qManualMasukPeriode = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='masuk' AND (sumber='manual' OR sumber='pencairan') AND tanggal BETWEEN '$start_date' AND '$end_date'");
$manual_masuk_periode = mysqli_fetch_assoc($qManualMasukPeriode)['total'] ?? 0;

$qManualKeluarPeriode = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='keluar' AND tanggal BETWEEN '$start_date' AND '$end_date'");
$manual_keluar_periode = mysqli_fetch_assoc($qManualKeluarPeriode)['total'] ?? 0;

$masuk_all   = $omset_all + $manual_masuk_all;
$saldo_all   = $masuk_all - $manual_keluar_all;
$masuk_periode  = $omset_periode + $manual_masuk_periode;
$saldo_periode  = $masuk_periode - $manual_keluar_periode;

// Pagination
$items_per_page = 10;
$current_page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($current_page - 1) * $items_per_page;

// Count Query
$countQuery = "
    (SELECT t.id as ref_id FROM transaksi t WHERE t.status = 'paid' AND t.tanggal BETWEEN '$start_date' AND '$end_date')
    UNION ALL
    (SELECT id as ref_id FROM kas WHERE tanggal BETWEEN '$start_date' AND '$end_date')
";
$totalRows = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ($countQuery) as combined"))['total'] ?? 0;
$totalPages = ceil($totalRows / $items_per_page);

// Riwayat Data
$queryRiwayat = "
    (SELECT t.id as ref_id, t.tanggal, 'masuk' as jenis, 'transaksi' as sumber, 'Penjualan Nota' as kategori, t.total_harga as jumlah, CONCAT('Omset Transaksi #', t.no_nota) as keterangan, NULL as foto
    FROM transaksi t WHERE t.status = 'paid' AND t.tanggal BETWEEN '$start_date' AND '$end_date')
    UNION ALL
    (SELECT id as ref_id, tanggal, jenis, sumber, COALESCE(kategori, 'Umum') as kategori, jumlah, keterangan, foto FROM kas WHERE tanggal BETWEEN '$start_date' AND '$end_date')
    ORDER BY tanggal DESC LIMIT $offset, $items_per_page
";
$kas = mysqli_query($conn, $queryRiwayat);
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap"
    rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- NOTIFICATION ALERT -->
<?php if(isset($_SESSION['alert'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: '<?= $_SESSION['alert']['type'] ?>',
        title: '<?= addslashes($_SESSION['alert']['message']) ?>',
        showConfirmButton: false,
        timer: 2800,
        timerProgressBar: true
    });
});
</script>
<?php unset($_SESSION['alert']); endif; ?>

<div class="content">
    <div class="kas-page">

        <!-- Top Header -->
        <div class="kas-topbar">
            <div class="kas-topbar-left">
                <div class="kas-icon-wrap"><i class="fas fa-wallet"></i></div>
                <div>
                    <h2 class="kas-title">Kas & Keuangan</h2>
                    <p class="kas-subtitle"><i class="fas fa-circle-dot"></i> <?= $periodeText ?></p>
                </div>
            </div>
            <div class="kas-topbar-right">
                <a href="export_excel.php?<?= http_build_query($_GET) ?>" class="btn-export" target="_blank"><i
                        class="fas fa-file-excel"></i> Export</a>
                <button class="btn-filter-top" onclick="openFilterModal()"><i
                        class="fas fa-sliders"></i><span><?= $periodeShort ?></span></button>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="saldo-card">
                <div class="saldo-inner">
                    <div class="saldo-badge">SALDO BERSIH</div>
                    <div class="saldo-amount">Rp <?= number_format($saldo_all, 0, ',', '.') ?></div>
                    <div class="saldo-meta">
                        <span><i class="fas fa-database"></i> Semua Waktu</span>
                        <span class="saldo-trend <?= $saldo_all >= 0 ? 'up' : 'down' ?>"><i
                                class="fas fa-arrow-<?= $saldo_all >= 0 ? 'up' : 'down' ?>-right"></i>
                            <?= $saldo_all >= 0 ? 'Surplus' : 'Defisit' ?></span>
                    </div>
                </div>
                <div class="saldo-deco"></div>
            </div>
            <div class="stat-card stat-omset">
                <div class="stat-icon-wrap">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Omset <?= $periodeShort ?></span>
                    <span class="stat-value">Rp <?= number_format($omset_periode, 0, ',', '.') ?></span>
                    <span class="stat-sub"><?= number_format($jumlah_transaksi) ?> transaksi</span>
                </div>
            </div>
            <div class="stat-card stat-masuk">
                <div class="stat-icon-wrap">
                    <div class="stat-icon"><i class="fas fa-download"></i></div>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Kas Masuk Manual</span>
                    <span class="stat-value">Rp <?= number_format($manual_masuk_periode, 0, ',', '.') ?></span>
                    <span class="stat-sub">Periode <?= $periodeShort ?></span>
                </div>
            </div>
            <div class="stat-card stat-keluar">
                <div class="stat-icon-wrap">
                    <div class="stat-icon"><i class="fas fa-arrow-up-from-bracket"></i></div>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Total Pengeluaran</span>
                    <span class="stat-value">Rp <?= number_format($manual_keluar_periode, 0, ',', '.') ?></span>
                    <span class="stat-sub">Periode <?= $periodeShort ?></span>
                </div>
            </div>
        </div>

        <div class="net-banner">
            <div class="net-banner-inner">
                <div class="net-item"><span class="net-label"><i class="fas fa-plus-circle"></i> Total Masuk</span><span
                        class="net-val green">+ Rp <?= number_format($masuk_periode, 0, ',', '.') ?></span></div>
                <div class="net-divider"></div>
                <div class="net-item"><span class="net-label"><i class="fas fa-minus-circle"></i> Total
                        Keluar</span><span class="net-val red">− Rp
                        <?= number_format($manual_keluar_periode, 0, ',', '.') ?></span></div>
                <div class="net-divider"></div>
                <div class="net-item"><span class="net-label"><i class="fas fa-equals"></i> Selisih</span><span
                        class="net-val <?= $saldo_periode >= 0 ? 'green' : 'red' ?>"><?= $saldo_periode >= 0 ? '+' : '−' ?>
                        Rp <?= number_format(abs($saldo_periode), 0, ',', '.') ?></span></div>
            </div>
        </div>

        <!-- TABEL RIWAYAT -->
        <div class="table-box">
            <div class="table-box-header">
                <div class="table-box-title"><i class="fas fa-list-ul"></i> Riwayat Transaksi</div>
            </div>
            <div class="table-responsive">
                <table class="kas-table">
                    <thead>
                        <tr>
                            <th>Tanggal & Waktu</th>
                            <th>Jenis</th>
                            <th>Kategori</th>
                            <th>Sumber</th>
                            <th>Keterangan</th>
                            <th style="text-align:right;">Jumlah</th>
                            <th style="text-align:center; width:80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($kas) > 0): ?>
                        <?php while($k = mysqli_fetch_assoc($kas)): ?>
                        <tr>
                            <td>
                                <span class="tgl-date"><?= date('d M Y', strtotime($k['tanggal'])) ?></span>
                                <span class="tgl-time"><?= date('H:i', strtotime($k['tanggal'])) ?></span>
                            </td>
                            <td>
                                <span
                                    class="badge-jenis <?= $k['jenis'] == 'masuk' ? 'badge-masuk' : 'badge-keluar' ?>">
                                    <i class="fas fa-<?= $k['jenis'] == 'masuk' ? 'arrow-down' : 'arrow-up' ?>"></i>
                                    <?= $k['jenis'] == 'masuk' ? 'Masuk' : 'Keluar' ?>
                                </span>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: #4b5563; font-size: 13px;">
                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $k['kategori']))) ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                // Menentukan style berdasarkan sumber
                                $badgeClass = 'sumber-manual';
                                $iconClass = 'fa-pen';
                                if ($k['sumber'] == 'transaksi') {
                                    $badgeClass = 'sumber-trx';
                                    $iconClass = 'fa-receipt';
                                } elseif ($k['sumber'] == 'pencairan') {
                                    $badgeClass = 'sumber-pencairan';
                                    $iconClass = 'fa-money-check-dollar';
                                }
                                ?>
                                <span class="badge-sumber <?= $badgeClass ?>">
                                    <i class="fas <?= $iconClass ?>"></i>
                                    <?= ucfirst($k['sumber']) ?>
                                </span>
                            </td>
                            <td class="keterangan-cell"><?= htmlspecialchars($k['keterangan']) ?></td>
                            <td class="jumlah-cell <?= $k['jenis'] == 'masuk' ? 'jumlah-masuk' : 'jumlah-keluar' ?>">
                                <span class="jumlah-sign"><?= $k['jenis'] == 'masuk' ? '+' : '−' ?></span> Rp
                                <?= number_format($k['jumlah'], 0, ',', '.') ?>
                            </td>
                            <td style="text-align:center;">
                                <button type="button" class="btn-detail-sm" data-jenis="<?= $k['jenis'] ?>"
                                    data-sumber="<?= $k['sumber'] ?>"
                                    data-kategori="<?= htmlspecialchars(ucwords(str_replace('_', ' ', $k['kategori']))) ?>"
                                    data-jumlah="<?= $k['jumlah'] ?>"
                                    data-tanggal="<?= date('d F Y, H:i', strtotime($k['tanggal'])) ?> WIB"
                                    data-keterangan="<?= htmlspecialchars($k['keterangan']) ?>"
                                    data-foto="<?= htmlspecialchars($k['foto'] ?? '') ?>" data-id="<?= $k['ref_id'] ?>"
                                    onclick="openDetailModal(this)">
                                    <i class="fas fa-eye"></i> Detail
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-state">
                                <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                                <p>Belum ada riwayat keuangan</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if($totalPages > 1): ?>
            <div class="pagination-wrap">
                <div class="pagination-info">Hal <?= $current_page ?> dari <?= $totalPages ?></div>
                <div class="pagination-btns">
                    <?php if($current_page > 1): ?><a href="?filter=<?= $filter ?>&page=<?= $current_page - 1 ?>"
                        class="pg-btn">‹</a><?php endif; ?>
                    <?php for($i = max(1, $current_page - 2); $i <= min($totalPages, $current_page + 2); $i++): ?>
                    <a href="?filter=<?= $filter ?>&page=<?= $i ?>"
                        class="pg-btn <?= $i == $current_page ? 'pg-active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if($current_page < $totalPages): ?><a
                        href="?filter=<?= $filter ?>&page=<?= $current_page + 1 ?>" class="pg-btn">›</a><?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- FAB -->
<div class="fab-wrap">
    <button class="fab-btn fab-masuk" onclick="openModal('masuk')"><i class="fas fa-plus"></i><span>Kas
            Masuk</span></button>
    <button class="fab-btn fab-keluar" onclick="openModal('keluar')"><i class="fas fa-minus"></i><span>Kas
            Keluar</span></button>
</div>

<!-- MODAL TAMBAH KAS -->
<div id="kasModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-box-header" id="kasModalHeader">
            <h4 id="modalTitle"><i class="fas fa-plus-circle"></i> Tambah Kas</h4>
            <button type="button" class="modal-close-btn" onclick="closeModal()"><i class="fas fa-xmark"></i></button>
        </div>
        <form action="proses_kas.php" method="POST" enctype="multipart/form-data" class="modal-form">
            <input type="hidden" name="jenis" id="formJenis">

            <div class="form-field">
                <label class="form-label"><i class="fas fa-calendar-alt"></i> Tanggal Transaksi</label>
                <input type="datetime-local" name="tanggal_input" value="<?= date('Y-m-d\TH:i') ?>" class="form-input">
            </div>

            <!-- Kategori Kas -->
            <div class="form-field">
                <label class="form-label"><i class="fas fa-tags"></i> Kategori</label>
                <select name="kategori" id="formKategori" class="form-input">
                    <!-- Opsi akan diisi oleh JavaScript berdasarkan Kas Masuk / Keluar -->
                </select>
            </div>

            <div class="form-field">
                <label class="form-label"><i class="fas fa-money-bill-wave"></i> Jumlah (Rp) *</label>
                <input type="number" name="jumlah" required placeholder="Contoh: 50000" min="1" step="1"
                    class="form-input">
            </div>

            <div class="form-field">
                <label class="form-label"><i class="fas fa-note-sticky"></i> Keterangan *</label>
                <textarea name="keterangan" rows="2" required placeholder="Catatan detail transaksi..."
                    class="form-textarea"></textarea>
            </div>

            <div class="form-field">
                <label class="form-label"><i class="fas fa-camera"></i> Upload Bukti (Opsional)</label>
                <input type="file" name="foto" accept="image/jpeg, image/png, image/webp, image/jfif" class="form-input"
                    style="padding: 8px;">
                <small style="color:#888; font-size:11px;">Maksimal 2MB. Format: JPG, PNG, WEBP, JFIF.</small>
            </div>

            <button type="submit" class="btn-submit-form" id="btnSubmitKas" style="margin-top:10px;">Simpan</button>
        </form>
    </div>
</div>

<!-- MODAL POP-UP DETAIL KAS -->
<div id="detailModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-box-header">
            <h4><i class="fas fa-file-invoice"></i> Detail Transaksi</h4>
            <button type="button" class="modal-close-btn" onclick="closeDetailModal()"><i
                    class="fas fa-xmark"></i></button>
        </div>
        <div class="modal-body" style="padding: 24px;">
            <div style="text-align: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px dashed #eee;">
                <div id="detIcon"
                    style="width:60px;height:60px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:24px;margin:0 auto 12px;">
                </div>
                <h2 id="detJenis" style="margin:0 0 6px;font-size:18px;font-weight:700;">Jenis</h2>
                <div id="detJumlah" style="font-size:26px;font-weight:800;">Rp 0</div>
            </div>

            <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f9fafb;">
                <span style="color:#6b7280;font-weight:600;font-size:13.5px;">Tanggal</span>
                <span id="detTanggal" style="font-weight:700;font-size:13.5px;color:#111;"></span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f9fafb;">
                <span style="color:#6b7280;font-weight:600;font-size:13.5px;">Sumber</span>
                <span id="detSumber" style="font-weight:700;font-size:13.5px;color:#111;"></span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f9fafb;">
                <span style="color:#6b7280;font-weight:600;font-size:13.5px;">Kategori</span>
                <span id="detKategori"
                    style="font-weight:700;font-size:13.5px;color:#2563eb;background:#eff6ff;padding:2px 8px;border-radius:6px;"></span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #f9fafb;">
                <span style="color:#6b7280;font-weight:600;font-size:13.5px;">Keterangan</span>
                <span id="detKeterangan"
                    style="font-weight:700;font-size:13.5px;color:#111;text-align:right;max-width:60%;"></span>
            </div>

            <div id="detFotoWrap" style="margin-top:20px;display:none;">
                <span
                    style="display:block;text-align:left;color:#6b7280;font-weight:600;font-size:13px;margin-bottom:10px;">Bukti
                    Lampiran / Foto</span>
                <div
                    style="background:#f9fafb; padding:10px; border-radius:12px; border:1px dashed #d1d5db; text-align:center;">
                    <img id="detFoto" src=""
                        style="max-height:180px; max-width:100%; border-radius:8px; object-fit:contain; margin:0 auto; display:block;">
                </div>
            </div>

            <div id="detLinkWrap" style="margin-top:24px;display:none;">
                <a id="detLink" href="#" class="btn-submit-form"
                    style="display:block;text-align:center;text-decoration:none;">Lihat Detail Nota Pesanan <i
                        class="fas fa-arrow-right" style="margin-left:5px;"></i></a>
            </div>
        </div>
    </div>
</div>

<!-- MODAL FILTER -->
<div id="filterModal" class="modal-overlay">
    <div class="modal-box modal-box-filter">
        <div class="modal-box-header">
            <h4><i class="fas fa-sliders"></i> Filter Periode</h4>
            <button type="button" class="modal-close-btn" onclick="closeFilterModal()"><i
                    class="fas fa-xmark"></i></button>
        </div>
        <form onsubmit="applyFilter(event)" class="modal-form">
            <div class="filter-chip-group">
                <button type="button" class="filter-chip <?= $filter == 'harian' ? 'chip-active' : '' ?>"
                    onclick="selectFilter(this, 'harian')">Harian</button>
                <button type="button" class="filter-chip <?= $filter == '7hari' ? 'chip-active' : '' ?>"
                    onclick="selectFilter(this, '7hari')">7 Hari</button>
                <button type="button" class="filter-chip <?= $filter == '1bulan' ? 'chip-active' : '' ?>"
                    onclick="selectFilter(this, '1bulan')">1 Bulan</button>
                <button type="button" class="filter-chip <?= $filter == 'custom' ? 'chip-active' : '' ?>"
                    onclick="selectFilter(this, 'custom')">Custom</button>
            </div>
            <input type="hidden" name="filter" id="selectedFilter" value="<?= $filter ?>">
            <div id="customDateSection" style="display: <?= $filter == 'custom' ? 'block' : 'none' ?>;">
                <div class="form-field"><label class="form-label">Mulai</label><input type="date" name="start"
                        id="startDate" value="<?= $start_filter ?>" class="form-input"></div>
                <div class="form-field"><label class="form-label">Akhir</label><input type="date" name="end"
                        id="endDate" value="<?= $end_filter ?>" class="form-input"></div>
            </div>
            <div class="filter-action-row">
                <button type="submit" class="btn-submit-form">Terapkan</button>
                <button type="button" class="btn-reset-form" onclick="resetFilter()">Reset</button>
            </div>
        </form>
    </div>
</div>

<style>
.btn-detail-sm {
    background: #e0f2fe;
    color: #2563eb;
    padding: 6px 12px;
    border-radius: 6px;
    border: none;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
    display: inline-block;
}

.btn-detail-sm:hover {
    background: #2563eb;
    color: #fff;
}

.kas-page {
    font-family: 'Plus Jakarta Sans', sans-serif;
    padding-bottom: 80px;
    max-width: 100%
}

.kas-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
    flex-wrap: wrap;
    gap: 14px
}

.kas-topbar-left {
    display: flex;
    align-items: center;
    gap: 14px
}

.kas-icon-wrap {
    width: 46px;
    height: 46px;
    background: linear-gradient(135deg, #0a6b4e, #1a9e75);
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 20px;
    box-shadow: 0 4px 12px rgba(10, 107, 78, .3);
    flex-shrink: 0
}

.kas-title {
    font-size: 20px;
    font-weight: 800;
    color: #111;
    margin: 0 0 2px
}

.kas-subtitle {
    font-size: 12px;
    color: #888;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 5px
}

.kas-subtitle i {
    font-size: 8px;
    color: #0a6b4e
}

.kas-topbar-right {
    display: flex;
    gap: 10px;
    align-items: center
}

.btn-export {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 16px;
    background: #f0fdf4;
    color: #0a6b4e;
    border: 1.5px solid #bbf7d0;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all .2s
}

.btn-export:hover {
    background: #0a6b4e;
    color: #fff;
    border-color: #0a6b4e
}

.btn-filter-top {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    background: #fff;
    color: #333;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all .2s;
    box-shadow: 0 1px 4px rgba(0, 0, 0, .05)
}

.btn-filter-top:hover {
    border-color: #0a6b4e;
    color: #0a6b4e
}

.summary-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr 1fr 1fr;
    gap: 16px;
    margin-bottom: 18px
}

.saldo-card {
    background: linear-gradient(145deg, #0a6b4e 0%, #0d8660 50%, #0a6b4e 100%);
    border-radius: 18px;
    padding: 28px;
    color: #fff;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(10, 107, 78, .3);
    transition: transform .25s, box-shadow .25s
}

.saldo-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 40px rgba(10, 107, 78, .4)
}

.saldo-inner {
    position: relative;
    z-index: 2
}

.saldo-badge {
    display: inline-block;
    background: rgba(255, 255, 255, .15);
    border: 1px solid rgba(255, 255, 255, .2);
    color: rgba(255, 255, 255, .9);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    padding: 4px 10px;
    border-radius: 20px;
    margin-bottom: 14px;
    text-transform: uppercase
}

.saldo-amount {
    font-size: 2rem;
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 16px;
    letter-spacing: -.5px
}

.saldo-meta {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 12px;
    opacity: .8
}

.saldo-trend {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600
}

.saldo-trend.up {
    background: rgba(255, 255, 255, .2)
}

.saldo-trend.down {
    background: rgba(239, 68, 68, .3)
}

.saldo-deco {
    position: absolute;
    right: -20px;
    bottom: -20px;
    width: 130px;
    height: 130px;
    background: rgba(255, 255, 255, .06);
    border-radius: 50%;
    z-index: 1
}

.saldo-deco::before {
    content: '';
    position: absolute;
    right: 20px;
    top: 20px;
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, .05);
    border-radius: 50%
}

.stat-card {
    background: #fff;
    border-radius: 16px;
    padding: 22px 20px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, .05);
    border: 1px solid #f0f0f0;
    transition: transform .25s, box-shadow .25s;
    position: relative;
    overflow: hidden
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, .09)
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    border-radius: 16px 16px 0 0
}

.stat-omset::before {
    background: linear-gradient(90deg, #0a6b4e, #1a9e75)
}

.stat-masuk::before {
    background: linear-gradient(90deg, #16a34a, #4ade80)
}

.stat-keluar::before {
    background: linear-gradient(90deg, #dc2626, #f87171)
}

.stat-icon-wrap {
    display: flex
}

.stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px
}

.stat-omset .stat-icon {
    background: #ecfdf5;
    color: #059669
}

.stat-masuk .stat-icon {
    background: #f0fdf4;
    color: #16a34a
}

.stat-keluar .stat-icon {
    background: #fff1f2;
    color: #dc2626
}

.stat-info {
    display: flex;
    flex-direction: column;
    gap: 2px
}

.stat-label {
    font-size: 11px;
    font-weight: 600;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: .6px
}

.stat-value {
    font-size: 1.2rem;
    font-weight: 800;
    color: #111;
    letter-spacing: -.5px
}

.stat-sub {
    font-size: 11px;
    color: #aaa
}

.net-banner {
    background: #f8fafc;
    border: 1px solid #e8ecef;
    border-radius: 14px;
    padding: 16px 24px;
    margin-bottom: 24px
}

.net-banner-inner {
    display: flex;
    align-items: center;
    gap: 0;
    flex-wrap: wrap
}

.net-item {
    flex: 1;
    min-width: 160px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 8px 0
}

.net-label {
    font-size: 11px;
    color: #888;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 5px
}

.net-val {
    font-size: 1rem;
    font-weight: 800
}

.net-val.green {
    color: #16a34a
}

.net-val.red {
    color: #dc2626
}

.net-divider {
    width: 1px;
    height: 44px;
    background: #e2e8f0;
    margin: 0 24px
}

.table-box {
    background: #fff;
    border-radius: 18px;
    border: 1px solid #f0f2f5;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0, 0, 0, .04)
}

.table-box-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px 18px;
    border-bottom: 1px solid #f0f2f5
}

.table-box-title {
    font-size: 14px;
    font-weight: 700;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 8px
}

.table-box-title i {
    color: #0a6b4e
}

.table-box-meta {
    display: flex;
    gap: 12px
}

.table-box-meta span {
    font-size: 11px;
    font-weight: 600;
    color: #9ca3af;
    background: #f8fafc;
    padding: 4px 10px;
    border-radius: 20px;
    border: 1px solid #eee
}

.table-responsive {
    overflow-x: auto
}

.kas-table {
    width: 100%;
    border-collapse: collapse
}

.kas-table thead th {
    background: #f8fafc;
    padding: 13px 16px;
    font-size: 11px;
    font-weight: 700;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: .7px;
    border-bottom: 1px solid #eef0f3;
    white-space: nowrap
}

.kas-table tbody tr {
    border-bottom: 1px solid #f4f6f8;
    transition: background .15s
}

.kas-table tbody tr:hover {
    background: #fafcfb
}

.kas-table tbody td {
    padding: 14px 16px;
    font-size: 13.5px;
    color: #374151;
    vertical-align: middle
}

.tgl-date {
    display: block;
    font-weight: 600;
    color: #1f2937;
    font-size: 13px
}

.tgl-time {
    display: block;
    font-size: 11px;
    color: #9ca3af;
    font-family: 'DM Mono', monospace;
    margin-top: 1px
}

.badge-jenis {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    white-space: nowrap
}

.badge-masuk {
    background: #dcfce7;
    color: #15803d
}

.badge-keluar {
    background: #fee2e2;
    color: #b91c1c
}

/* CSS SUMBER DAN PENCAIRAN */
.badge-sumber {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap
}

.sumber-trx {
    background: #eff6ff;
    color: #2563eb
}

.sumber-manual {
    background: #fff7ed;
    color: #c2410c
}

.sumber-pencairan {
    background: #f3e8ff;
    color: #6d28d9;
    /* Warna ungu elegan untuk pencairan */
    border: 1px solid #e9d5ff;
}

.keterangan-cell {
    color: #6b7280;
    font-size: 13px;
    max-width: 260px
}

.jumlah-cell {
    text-align: right;
    font-weight: 700;
    font-size: 14px;
    white-space: nowrap;
    font-family: 'DM Mono', monospace
}

.jumlah-masuk {
    color: #15803d
}

.jumlah-keluar {
    color: #b91c1c
}

.jumlah-sign {
    opacity: .7;
    margin-right: 1px
}

.empty-state {
    text-align: center;
    padding: 60px 20px
}

.empty-icon {
    font-size: 36px;
    color: #d1d5db;
    margin-bottom: 12px
}

.empty-state p {
    color: #9ca3af;
    font-size: 14px
}

.pagination-wrap {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 24px;
    border-top: 1px solid #f0f2f5;
    flex-wrap: wrap;
    gap: 12px
}

.pagination-info {
    font-size: 12px;
    color: #9ca3af;
    font-weight: 500
}

.pagination-btns {
    display: flex;
    gap: 4px
}

.pg-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #fff;
    color: #374151;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all .15s
}

.pg-btn:hover {
    border-color: #0a6b4e;
    color: #0a6b4e
}

.pg-btn.pg-active {
    background: #0a6b4e;
    border-color: #0a6b4e;
    color: #fff
}

.fab-wrap {
    position: fixed;
    bottom: 30px;
    right: 24px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    z-index: 100
}

.fab-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 13px 20px;
    border: none;
    border-radius: 14px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all .2s;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .15);
    white-space: nowrap
}

.fab-masuk {
    background: linear-gradient(135deg, #0a6b4e, #0d8a60);
    color: #fff
}

.fab-masuk:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(10, 107, 78, .4)
}

.fab-keluar {
    background: linear-gradient(135deg, #dc2626, #ef4444);
    color: #fff
}

.fab-keluar:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(220, 38, 38, .4)
}

.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9000;
    background: rgba(0, 0, 0, .45);
    backdrop-filter: blur(3px);
    align-items: center;
    justify-content: center;
    padding: 20px
}

.modal-overlay.active {
    display: flex
}

.modal-box {
    background: #fff;
    border-radius: 20px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, .2);
    overflow: hidden;
    animation: modalIn .2s ease
}

.modal-box-filter {
    max-width: 380px
}

@keyframes modalIn {
    from {
        opacity: 0;
        transform: scale(.95) translateY(10px)
    }

    to {
        opacity: 1;
        transform: scale(1) translateY(0)
    }
}

.modal-box-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px 18px;
    border-bottom: 2px solid #f0f2f5
}

.modal-box-header h4 {
    font-size: 15px;
    font-weight: 700;
    color: #111;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px
}

.modal-close-btn {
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
    transition: all .15s
}

.modal-close-btn:hover {
    background: #e5e7eb;
    color: #111
}

.modal-form {
    padding: 20px 24px 24px;
    display: flex;
    flex-direction: column;
    gap: 16px
}

.form-field {
    display: flex;
    flex-direction: column;
    gap: 6px
}

.form-label {
    font-size: 12px;
    font-weight: 700;
    color: #374151;
    text-transform: uppercase;
    letter-spacing: .5px;
    display: flex;
    align-items: center;
    gap: 6px
}

.form-input,
.form-textarea {
    padding: 11px 14px;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    color: #111;
    transition: border-color .2s, box-shadow .2s;
    outline: none
}

.form-textarea {
    resize: vertical
}

.form-input:focus,
.form-textarea:focus {
    border-color: #0a6b4e;
    box-shadow: 0 0 0 3px rgba(10, 107, 78, .1)
}

.btn-submit-form {
    padding: 13px;
    background: linear-gradient(135deg, #0a6b4e, #0d8a60);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all .2s;
    width: 100%;
}

.btn-submit-form:hover {
    transform: scale(1.01);
    box-shadow: 0 4px 16px rgba(10, 107, 78, .3)
}

.btn-submit-form.btn-keluar-style {
    background: linear-gradient(135deg, #dc2626, #ef4444)
}

.filter-chip-group {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 4px
}

.filter-chip {
    padding: 8px 14px;
    background: #f3f4f6;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 12px;
    font-weight: 600;
    color: #6b7280;
    cursor: pointer;
    transition: all .15s;
    display: flex;
    align-items: center;
    gap: 6px
}

.filter-chip:hover {
    border-color: #0a6b4e;
    color: #0a6b4e
}

.filter-chip.chip-active {
    background: #ecfdf5;
    border-color: #0a6b4e;
    color: #0a6b4e
}

.filter-action-row {
    display: flex;
    gap: 10px
}

.filter-action-row .btn-submit-form {
    flex: 1
}

.btn-reset-form {
    flex: 0 0 auto;
    padding: 12px 18px;
    background: #f3f4f6;
    border: 1.5px solid #e5e7eb;
    border-radius: 12px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    font-weight: 600;
    color: #6b7280;
    cursor: pointer;
    transition: all .15s
}

.btn-reset-form:hover {
    background: #e9ecef
}

@media (max-width:900px) {
    .summary-grid {
        grid-template-columns: 1fr 1fr
    }

    .saldo-card {
        grid-column: span 2
    }
}

@media (max-width:600px) {
    .summary-grid {
        grid-template-columns: 1fr
    }

    .saldo-card {
        grid-column: span 1
    }

    .saldo-amount {
        font-size: 1.7rem
    }

    .net-banner-inner {
        flex-direction: column
    }

    .net-divider {
        width: 100%;
        height: 1px;
        margin: 0
    }

    .fab-wrap {
        bottom: 20px;
        right: 16px
    }

    .kas-topbar {
        flex-direction: column;
        align-items: flex-start
    }
}
</style>

<script>
const optMasuk = `
    <option value="modal_awal">Modal Awal / Suntikan Dana</option>
    <option value="pendapatan_lain">Pendapatan Lain-lain (Bukan Penjualan)</option>
`;
const optKeluar = `
    <option value="operasional">Biaya Operasional (Listrik, Air, Wifi)</option>
    <option value="bahan_baku">Pembelian Bahan Baku / Stok</option>
    <option value="gaji">Gaji Karyawan</option>
    <option value="pencairan_dana">Pencairan Dana ke Tenant</option>
    <option value="pengeluaran_lain">Pengeluaran Lain-lain</option>
`;

function openModal(jenis) {
    const modal = document.getElementById('kasModal');
    document.getElementById('formJenis').value = jenis;
    modal.querySelector('form').reset();
    document.getElementById('formJenis').value = jenis;

    const selKategori = document.getElementById('formKategori');
    const title = document.getElementById('modalTitle');
    const header = document.getElementById('kasModalHeader');
    const btn = document.getElementById('btnSubmitKas');

    if (jenis === 'masuk') {
        title.innerHTML = '<i class="fas fa-arrow-down-to-bracket" style="color:#15803d"></i> Tambah Kas Masuk';
        header.style.borderBottomColor = '#bbf7d0';
        btn.className = 'btn-submit-form';
        selKategori.innerHTML = optMasuk;
    } else {
        title.innerHTML = '<i class="fas fa-arrow-up-from-bracket" style="color:#b91c1c"></i> Tambah Kas Keluar';
        header.style.borderBottomColor = '#fecaca';
        btn.className = 'btn-submit-form btn-keluar-style';
        selKategori.innerHTML = optKeluar;
    }
    modal.style.display = 'flex';
}

function closeModal() {
    document.getElementById('kasModal').style.display = 'none';
}

function openDetailModal(btn) {
    const jenis = btn.getAttribute('data-jenis');
    const sumber = btn.getAttribute('data-sumber');
    const kategori = btn.getAttribute('data-kategori');
    const jumlah = parseInt(btn.getAttribute('data-jumlah'));
    const tanggal = btn.getAttribute('data-tanggal');
    const keterangan = btn.getAttribute('data-keterangan');
    const foto = btn.getAttribute('data-foto');
    const refId = btn.getAttribute('data-id');

    const modal = document.getElementById('detailModal');
    const formattedJumlah = new Intl.NumberFormat('id-ID').format(jumlah);

    const iconWrap = document.getElementById('detIcon');
    const elJumlah = document.getElementById('detJumlah');
    const elJenis = document.getElementById('detJenis');

    if (jenis === 'masuk') {
        iconWrap.style.backgroundColor = '#dcfce7';
        iconWrap.style.color = '#15803d';
        iconWrap.innerHTML = '<i class="fas fa-arrow-down"></i>';
        elJumlah.style.color = '#15803d';
        elJumlah.innerHTML = '+ Rp ' + formattedJumlah;
        elJenis.innerHTML = 'Kas Masuk';
    } else {
        iconWrap.style.backgroundColor = '#fee2e2';
        iconWrap.style.color = '#b91c1c';
        iconWrap.innerHTML = '<i class="fas fa-arrow-up"></i>';
        elJumlah.style.color = '#b91c1c';
        elJumlah.innerHTML = '− Rp ' + formattedJumlah;
        elJenis.innerHTML = 'Kas Keluar';
    }

    document.getElementById('detTanggal').innerText = tanggal;
    document.getElementById('detSumber').innerText = sumber.charAt(0).toUpperCase() + sumber.slice(1);
    document.getElementById('detKeterangan').innerText = keterangan;
    document.getElementById('detKategori').innerText = kategori;

    // Foto
    const fotoWrap = document.getElementById('detFotoWrap');
    if (foto && foto.trim() !== '') {
        document.getElementById('detFoto').src = '../../assets/img/kas/' + foto;
        fotoWrap.style.display = 'block';
    } else {
        fotoWrap.style.display = 'none';
    }

    // Link Transaksi
    const linkWrap = document.getElementById('detLinkWrap');
    if (sumber === 'transaksi') {
        document.getElementById('detLink').href = '../laporan/detail_nota.php?id=' + refId + '&from=kas';
        linkWrap.style.display = 'block';
    } else {
        linkWrap.style.display = 'none';
    }

    modal.style.display = 'flex';
}

function closeDetailModal() {
    document.getElementById('detailModal').style.display = 'none';
}

function openFilterModal() {
    document.getElementById('filterModal').style.display = 'flex';
}

function closeFilterModal() {
    document.getElementById('filterModal').style.display = 'none';
}

function selectFilter(btn, filterType) {
    document.querySelectorAll('.filter-chip').forEach(b => b.classList.remove('chip-active'));
    btn.classList.add('chip-active');
    document.getElementById('selectedFilter').value = filterType;
    document.getElementById('customDateSection').style.display = filterType === 'custom' ? 'block' : 'none';
}

function applyFilter(event) {
    event.preventDefault();
    const ft = document.getElementById('selectedFilter').value;
    let url = '?filter=' + ft;
    if (ft === 'custom') {
        const s = document.getElementById('startDate').value;
        const en = document.getElementById('endDate').value;
        if (!s || !en) return alert('Pilih tanggal mulai dan akhir');
        url += '&start=' + s + '&end=' + en;
    }
    window.location.href = url + '&page=1';
}

function resetFilter() {
    window.location.href = '?filter=harian&page=1';
}

window.onclick = function(e) {
    if (e.target.id === 'kasModal') closeModal();
    if (e.target.id === 'filterModal') closeFilterModal();
    if (e.target.id === 'detailModal') closeDetailModal();
};
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
        closeFilterModal();
        closeDetailModal();
    }
});
</script>