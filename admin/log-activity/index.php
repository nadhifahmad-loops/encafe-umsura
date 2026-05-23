<?php
session_start();
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$page = "Log Aktivitas Admin";

include '../../config/database.php';
include '../includes/header.php';
include '../includes/sidebar.php';

date_default_timezone_set('Asia/Jakarta');

// ── FILTER ──────────────────────────────────────────
$filter_modul  = $_GET['modul']  ?? '';
$filter_dari   = $_GET['dari']   ?? '';
$filter_sampai = $_GET['sampai'] ?? '';
$filter_cari   = $_GET['cari']   ?? '';
$page_num      = max(1, (int)($_GET['pagi'] ?? 1));
$per_page      = 20;
$offset        = ($page_num - 1) * $per_page;

$where  = ["1=1"];
if ($filter_modul)  $where[] = "modul = '" . mysqli_real_escape_string($conn, $filter_modul) . "'";
if ($filter_dari)   $where[] = "DATE(created_at) >= '" . mysqli_real_escape_string($conn, $filter_dari) . "'";
if ($filter_sampai) $where[] = "DATE(created_at) <= '" . mysqli_real_escape_string($conn, $filter_sampai) . "'";
if ($filter_cari)   $where[] = "(aksi LIKE '%" . mysqli_real_escape_string($conn, $filter_cari) . "%' OR detail LIKE '%" . mysqli_real_escape_string($conn, $filter_cari) . "%')";

$where_sql = implode(' AND ', $where);

// ── SISTEM DETEKSI ERROR DATABASE ────────────────────
$total_q = mysqli_query($conn, "SELECT COUNT(*) FROM admin_activity_log WHERE $where_sql");

if (!$total_q) {
    // JIKA GAGAL, TAMPILKAN KOTAK ERROR BUKAN BLANK SCREEN
    echo "<div class='content'><div style='margin: 30px; padding: 25px; background: #fef2f2; color: #991b1b; border: 2px solid #fecaca; border-radius: 12px; font-family: sans-serif; box-shadow: 0 4px 6px rgba(0,0,0,0.05);'>";
    echo "<h3 style='margin-top:0; color:#dc2626; font-size:20px;'><i class='fa-solid fa-triangle-exclamation'></i> Terjadi Kesalahan Database!</h3>";
    echo "<p style='font-size: 15px; margin-bottom: 10px;'><b>Pesan Error MySQL:</b> <code>" . mysqli_error($conn) . "</code></p>";
    echo "<hr style='border:none; border-top:1px dashed #fca5a5; margin: 15px 0;'>";
    echo "<p style='margin-bottom: 8px;'><b>Penyebab Paling Sering di Hosting:</b></p>";
    echo "<ul style='margin-top: 0; line-height: 1.6;'>";
    echo "<li>Tabel <b>admin_activity_log</b> belum kamu <i>Import</i> ke database hosting. Silakan cek phpMyAdmin.</li>";
    echo "<li>Penulisan nama tabel di database hosting ada huruf besarnya (misal: <i>Admin_Activity_Log</i>). Sistem Linux di hosting sangat sensitif terhadap huruf besar/kecil. Harus 100% huruf kecil.</li>";
    echo "</ul>";
    echo "</div></div>";
    exit; // Hentikan eksekusi kode ke bawah agar tidak memicu Fatal Error
}

$total   = (int)mysqli_fetch_row($total_q)[0];
$total_pages = max(1, ceil($total / $per_page));

$logs = mysqli_query($conn, "
    SELECT *
    FROM admin_activity_log
    WHERE $where_sql
    ORDER BY created_at DESC
    LIMIT $per_page OFFSET $offset
");

// ── AMANKAN QUERY STATISTIK ─────────────────────────
$today = date('Y-m-d');

$q_today = mysqli_query($conn, "SELECT COUNT(*) as c FROM admin_activity_log WHERE DATE(created_at)='$today'");
$stat_today = $q_today ? mysqli_fetch_assoc($q_today)['c'] : 0;

$q_danger = mysqli_query($conn, "SELECT COUNT(*) as c FROM admin_activity_log WHERE DATE(created_at)='$today' AND tipe='danger'");
$stat_danger = $q_danger ? mysqli_fetch_assoc($q_danger)['c'] : 0;

$q_total = mysqli_query($conn, "SELECT COUNT(*) as c FROM admin_activity_log");
$stat_total = $q_total ? mysqli_fetch_assoc($q_total)['c'] : 0;
?>

<style>
/* ─── PAGE ─────────────────────────────────────── */
.log-page {
    max-width: 1300px;
}

.log-page-title {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 24px;
}

.log-page-title .icon-box {
    width: 46px;
    height: 46px;
    background: linear-gradient(135deg, #0a6b4e, #0d8f6a);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 20px;
    box-shadow: 0 4px 12px rgba(10, 107, 78, .3);
}

.log-page-title h1 {
    font-size: 22px;
    font-weight: 800;
    color: #1e293b;
    margin: 0;
}

.log-page-title p {
    font-size: 13px;
    color: #64748b;
    margin: 2px 0 0;
}

/* ─── STATS ────────────────────────────────────── */
.log-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}

.stat-card {
    background: #fff;
    border-radius: 14px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, .06);
    border: 1px solid #f1f5f9;
    transition: .2s;
}

.stat-card:hover {
    box-shadow: 0 4px 16px rgba(0, 0, 0, .1);
    transform: translateY(-2px);
}

.stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.stat-icon.green {
    background: #d1fae5;
    color: #059669;
}

.stat-icon.blue {
    background: #dbeafe;
    color: #2563eb;
}

.stat-icon.red {
    background: #fee2e2;
    color: #dc2626;
}

.stat-icon.purple {
    background: #ede9fe;
    color: #7c3aed;
}

.stat-info strong {
    display: block;
    font-size: 22px;
    font-weight: 800;
    color: #1e293b;
}

.stat-info span {
    font-size: 12px;
    color: #64748b;
}

/* ─── FILTER BAR ───────────────────────────────── */
.filter-bar {
    background: #fff;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid #f1f5f9;
    box-shadow: 0 1px 4px rgba(0, 0, 0, .06);
}

.filter-bar form {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: flex-end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
    flex: 1;
    min-width: 140px;
}

.filter-group label {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.filter-group select,
.filter-group input {
    height: 38px;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    padding: 0 12px;
    font-size: 13px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: #334155;
    background: #f8fafc;
    transition: .2s;
    width: 100%;
}

.filter-group select:focus,
.filter-group input:focus {
    outline: none;
    border-color: #0a6b4e;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(10, 107, 78, .1);
}

.btn-filter {
    height: 38px;
    padding: 0 20px;
    background: #0a6b4e;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    font-family: 'Plus Jakarta Sans', sans-serif;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 7px;
    transition: .2s;
    white-space: nowrap;
}

.btn-filter:hover {
    background: #085d42;
}

.btn-reset {
    height: 38px;
    padding: 0 16px;
    background: #f1f5f9;
    color: #475569;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    font-family: 'Plus Jakarta Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 7px;
    transition: .2s;
    white-space: nowrap;
}

.btn-reset:hover {
    background: #e2e8f0;
}

/* ─── TABLE CARD ───────────────────────────────── */
.table-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #f1f5f9;
    box-shadow: 0 1px 6px rgba(0, 0, 0, .07);
    overflow: hidden;
}

.table-card-header {
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fafbfc;
}

.table-card-header h3 {
    font-size: 15px;
    font-weight: 800;
    color: #1e293b;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.total-badge {
    background: #f1f5f9;
    color: #475569;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.btn-export {
    display: flex;
    align-items: center;
    gap: 7px;
    background: #0a6b4e;
    color: #fff;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s;
}

.btn-export:hover {
    background: #085d42;
}

table.log-table {
    width: 100%;
    border-collapse: collapse;
}

table.log-table thead th {
    padding: 12px 16px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #64748b;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    white-space: nowrap;
}

table.log-table tbody td {
    padding: 13px 16px;
    font-size: 13px;
    color: #334155;
    border-bottom: 1px solid #f8fafc;
    vertical-align: middle;
}

table.log-table tbody tr:last-child td {
    border-bottom: none;
}

table.log-table tbody tr:hover td {
    background: #f8fafc;
}

/* ─── BADGES & CELLS ───────────────────────────── */
.badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.badge-info {
    background: #dbeafe;
    color: #1d4ed8;
}

.badge-success {
    background: #d1fae5;
    color: #065f46;
}

.badge-warning {
    background: #fef9c3;
    color: #854d0e;
}

.badge-danger {
    background: #fee2e2;
    color: #991b1b;
}

.badge-purple {
    background: #ede9fe;
    color: #5b21b6;
}

.badge-gray {
    background: #f1f5f9;
    color: #475569;
}

.modul-badge {
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
}

.ip-cell {
    font-family: monospace;
    font-size: 11px;
    color: #94a3b8;
}

.detail-text {
    max-width: 260px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: #64748b;
    font-size: 12px;
    cursor: pointer;
    transition: .15s;
}

.detail-text:hover {
    color: #0a6b4e;
}

.time-cell {
    color: #94a3b8;
    font-size: 11px;
    white-space: nowrap;
}

.time-date {
    display: block;
    color: #475569;
    font-weight: 700;
    font-size: 12px;
}

/* ─── PAGINATION ───────────────────────────────── */
.pagination {
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid #f1f5f9;
    background: #fafbfc;
}

.pagination-info {
    font-size: 12px;
    color: #64748b;
}

.pagination-btns {
    display: flex;
    gap: 4px;
}

.page-btn {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1.5px solid #e2e8f0;
    background: #fff;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: .15s;
}

.page-btn:hover {
    border-color: #0a6b4e;
    color: #0a6b4e;
}

.page-btn.active {
    background: #0a6b4e;
    border-color: #0a6b4e;
    color: #fff;
}

.page-btn.disabled {
    opacity: .4;
    pointer-events: none;
}

/* ─── EMPTY & MODAL ────────────────────────────── */
.empty-state {
    padding: 60px 20px;
    text-align: center;
}

.empty-state i {
    font-size: 36px;
    color: #cbd5e1;
    margin-bottom: 12px;
    display: block;
}

.empty-state p {
    color: #94a3b8;
    font-size: 14px;
    margin: 0;
}

.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, .5);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(4px);
}

.modal-overlay.show {
    display: flex;
}

.modal-box {
    background: #fff;
    border-radius: 18px;
    width: 100%;
    max-width: 520px;
    padding: 28px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, .2);
    animation: modalIn .2s ease;
    max-height: 90vh;
    overflow-y: auto;
}

@keyframes modalIn {
    from {
        opacity: 0;
        transform: scale(.95) translateY(12px)
    }

    to {
        opacity: 1;
        transform: scale(1) translateY(0)
    }
}

.modal-title {
    font-size: 17px;
    font-weight: 800;
    color: #1e293b;
    margin: 0 0 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-row {
    padding: 11px 0;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    gap: 12px;
}

.modal-row:last-child {
    border-bottom: none;
}

.modal-label {
    width: 110px;
    flex-shrink: 0;
    font-size: 12px;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: .5px;
    padding-top: 2px;
}

.modal-val {
    font-size: 13px;
    color: #334155;
    flex: 1;
    line-height: 1.6;
    word-break: break-word;
}

.modal-close {
    display: block;
    width: 100%;
    margin-top: 20px;
    background: #f1f5f9;
    color: #475569;
    border: none;
    border-radius: 10px;
    padding: 12px;
    font-size: 14px;
    font-weight: 700;
    font-family: 'Plus Jakarta Sans', sans-serif;
    cursor: pointer;
    transition: .15s;
}

.modal-close:hover {
    background: #e2e8f0;
}
</style>

<div class="content">
    <div class="log-page">

        <!-- PAGE TITLE -->
        <div class="log-page-title">
            <div class="icon-box"><i class="fa-solid fa-shield-halved"></i></div>
            <div>
                <h1>Log Aktivitas Admin</h1>
                <p>Rekam jejak seluruh aktivitas yang dilakukan admin di sistem</p>
            </div>
        </div>

        <!-- STATS -->
        <div class="log-stats">
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <div class="stat-info">
                    <strong><?= number_format($stat_today) ?></strong>
                    <span>Aktivitas Hari Ini</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div class="stat-info">
                    <strong><?= number_format($stat_danger) ?></strong>
                    <span>Aksi Kritikal Hari Ini</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fa-solid fa-database"></i></div>
                <div class="stat-info">
                    <strong><?= number_format($stat_total) ?></strong>
                    <span>Total Log Tersimpan</span>
                </div>
            </div>
        </div>

        <!-- FILTER -->
        <div class="filter-bar">
            <form method="GET" action="">
                <div class="filter-group">
                    <label><i class="fa-solid fa-magnifying-glass"></i> Cari</label>
                    <input type="text" name="cari" placeholder="Cari aksi atau detail…"
                        value="<?= htmlspecialchars($filter_cari) ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fa-solid fa-layer-group"></i> Modul</label>
                    <select name="modul">
                        <option value="">Semua Modul</option>
                        <?php foreach (['dashboard','tenant','produk','laporan','kas','reseller','konten','auth','notifikasi','pengaturan'] as $m): ?>
                        <option value="<?= $m ?>" <?= $filter_modul === $m ? 'selected' : '' ?>><?= ucfirst($m) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fa-solid fa-calendar"></i> Dari Tanggal</label>
                    <input type="date" name="dari" value="<?= htmlspecialchars($filter_dari) ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fa-solid fa-calendar"></i> Sampai</label>
                    <input type="date" name="sampai" value="<?= htmlspecialchars($filter_sampai) ?>">
                </div>
                <button type="submit" class="btn-filter"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="index.php" class="btn-reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
            </form>
        </div>

        <!-- TABLE CARD -->
        <div class="table-card">
            <div class="table-card-header">
                <h3><i class="fa-solid fa-list-ul" style="color:#0a6b4e"></i> Daftar Log Aktivitas</h3>
                <div style="display:flex;align-items:center;gap:12px">
                    <span class="total-badge"><?= number_format($total) ?> record</span>
                    <a href="aksi/export.php?<?= http_build_query($_GET) ?>" class="btn-export">
                        <i class="fa-solid fa-file-excel"></i> Export Excel
                    </a>
                </div>
            </div>

            <?php if ($logs && mysqli_num_rows($logs) > 0): ?>
            <div style="overflow-x:auto">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tipe</th>
                            <th>Modul</th>
                            <th>Aksi</th>
                            <th>Detail</th>
                            <th>IP Address</th>
                            <th>Waktu</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                $badge_map = ['info'=>'badge-info','success'=>'badge-success','warning'=>'badge-warning','danger'=>'badge-danger'];
                $tipe_icon = ['info'=>'fa-circle-info','success'=>'fa-circle-check','warning'=>'fa-triangle-exclamation','danger'=>'fa-circle-xmark'];
                $no = $offset + 1;
                while ($row = mysqli_fetch_assoc($logs)):
                    $tipe  = $row['tipe'] ?? 'info';
                    $bc = $badge_map[$tipe] ?? 'badge-gray';
                    $bi = $tipe_icon[$tipe]  ?? 'fa-circle';
                ?>
                        <tr>
                            <td style="color:#94a3b8;font-size:12px"><?= $no++ ?></td>
                            <td>
                                <span class="badge <?= $bc ?>">
                                    <i class="fa-solid <?= $bi ?>"></i>
                                    <?= ucfirst($tipe) ?>
                                </span>
                            </td>
                            <td><?php if ($row['modul']): ?><span
                                    class="modul-badge"><?= htmlspecialchars(ucfirst($row['modul'])) ?></span><?php else: ?><span
                                    style="color:#cbd5e1">—</span><?php endif; ?></td>
                            <td style="font-weight:700;color:#1e293b"><?= htmlspecialchars($row['aksi']) ?></td>
                            <td>
                                <div class="detail-text"
                                    onclick="openModal(<?= htmlspecialchars(json_encode($row)) ?>)">
                                    <?= htmlspecialchars($row['detail'] ?: '—') ?>
                                </div>
                            </td>
                            <td class="ip-cell"><?= htmlspecialchars($row['ip_address'] ?: '—') ?></td>
                            <td>
                                <span class="time-date"><?= date('d M Y', strtotime($row['created_at'])) ?></span>
                                <span class="time-cell"><?= date('H:i:s', strtotime($row['created_at'])) ?></span>
                            </td>
                            <td>
                                <button onclick="openModal(<?= htmlspecialchars(json_encode($row)) ?>)"
                                    style="background:#f0fdf4;border:1px solid #bbf7d0;color:#059669;border-radius:7px;padding:5px 11px;cursor:pointer;font-size:12px;font-weight:700;font-family:'Plus Jakarta Sans',sans-serif">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION -->
            <div class="pagination">
                <div class="pagination-info">
                    Menampilkan <?= $offset+1 ?>–<?= min($offset+$per_page, $total) ?> dari <?= number_format($total) ?>
                    data
                </div>
                <div class="pagination-btns">
                    <?php
                    $q_str = $_GET; unset($q_str['pagi']);
                    $qs = http_build_query($q_str);
                    $qs = $qs ? $qs.'&' : '';
                    ?>
                    <a href="?<?= $qs ?>pagi=<?= $page_num-1 ?>"
                        class="page-btn <?= $page_num <= 1 ? 'disabled' : '' ?>">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                    <?php
                    $start = max(1, $page_num - 2);
                    $end   = min($total_pages, $page_num + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                    <a href="?<?= $qs ?>pagi=<?= $p ?>"
                        class="page-btn <?= $p == $page_num ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                    <a href="?<?= $qs ?>pagi=<?= $page_num+1 ?>"
                        class="page-btn <?= $page_num >= $total_pages ? 'disabled' : '' ?>">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                </div>
            </div>

            <?php else: ?>
            <div class="empty-state">
                <i class="fa-regular fa-clock"></i>
                <p>Belum ada log
                    aktivitas<?= ($filter_cari || $filter_modul || $filter_dari || $filter_sampai) ? ' yang sesuai filter' : '' ?>
                </p>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- ─── MODAL DETAIL ──────────────────────────────── -->
<div class="modal-overlay" id="detailModal" onclick="if(event.target===this)closeModal()">
    <div class="modal-box">
        <p class="modal-title"><i class="fa-solid fa-shield-halved" style="color:#0a6b4e"></i> Detail Aktivitas</p>
        <div id="modalContent"></div>
        <button class="modal-close" onclick="closeModal()"><i class="fa-solid fa-xmark"></i> Tutup</button>
    </div>
</div>

<script>
function openModal(row) {
    const tipeColor = {
        info: '#2563eb',
        success: '#059669',
        warning: '#d97706',
        danger: '#dc2626'
    };
    const tipe = row.tipe || 'info';
    const color = tipeColor[tipe] || '#475569';

    const ua = row.user_agent || '—';
    const uaShort = ua.length > 80 ? ua.substring(0, 80) + '…' : ua;

    const html = `
        <div class="modal-row">
            <div class="modal-label">Tipe</div>
            <div class="modal-val"><span style="color:${color};font-weight:700">${tipe.toUpperCase()}</span></div>
        </div>
        <div class="modal-row">
            <div class="modal-label">Modul</div>
            <div class="modal-val">${escHtml(row.modul || '—')}</div>
        </div>
        <div class="modal-row">
            <div class="modal-label">Aksi</div>
            <div class="modal-val"><strong>${escHtml(row.aksi || '—')}</strong></div>
        </div>
        <div class="modal-row">
            <div class="modal-label">Detail</div>
            <div class="modal-val" style="white-space:pre-wrap">${escHtml(row.detail || '—')}</div>
        </div>
        <div class="modal-row">
            <div class="modal-label">Target ID</div>
            <div class="modal-val">${row.target_id || '—'}</div>
        </div>
        <div class="modal-row">
            <div class="modal-label">IP Address</div>
            <div class="modal-val" style="font-family:monospace">${escHtml(row.ip_address || '—')}</div>
        </div>
        <div class="modal-row">
            <div class="modal-label">URL</div>
            <div class="modal-val" style="font-family:monospace;font-size:11px;word-break:break-all">${escHtml(row.url || '—')}</div>
        </div>
        <div class="modal-row">
            <div class="modal-label">Browser</div>
            <div class="modal-val" style="font-size:11px;color:#64748b" title="${escHtml(ua)}">${escHtml(uaShort)}</div>
        </div>
        <div class="modal-row">
            <div class="modal-label">Waktu</div>
            <div class="modal-val"><strong>${escHtml(row.created_at || '—')}</strong></div>
        </div>
    `;
    document.getElementById('modalContent').innerHTML = html;
    document.getElementById('detailModal').classList.add('show');
}

function closeModal() {
    document.getElementById('detailModal').classList.remove('show');
}

function escHtml(str) {
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeModal();
});
</script>