<?php
session_start();
// Proteksi Admin
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
$page = "Dashboard";

include '../config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

date_default_timezone_set('Asia/Jakarta');

// --- STATISTIK ---
$produk_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM produk WHERE is_aktif = 1"))['total'];
$tenant_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tenant WHERE is_aktif = 1"))['total'];

$bulan_ini = date('m');
$tahun_ini = date('Y');

$q_omzet = mysqli_query($conn, "SELECT SUM(total_harga) as total_rupiah FROM transaksi 
    WHERE MONTH(tanggal)='$bulan_ini' AND YEAR(tanggal)='$tahun_ini' AND status='paid'");
$total_omzet = mysqli_fetch_assoc($q_omzet)['total_rupiah'] ?? 0;

$q_untung = mysqli_query($conn, "SELECT SUM(
        CASE WHEN p.has_varian = 1
            THEN (td.harga - COALESCE(pv.harga_asli, 0)) * td.qty
            ELSE td.qty * p.margin_admin
        END
    ) as total_untung 
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    LEFT JOIN produk_varian pv ON pv.id = td.varian_id
    WHERE MONTH(t.tanggal)='$bulan_ini' AND YEAR(t.tanggal)='$tahun_ini' AND t.status='paid'");
$total_untung = mysqli_fetch_assoc($q_untung)['total_untung'] ?? 0;

// --- TOTAL TRANSAKSI HARI INI ---
$today = date('Y-m-d');
$q_today = mysqli_query($conn, "SELECT COUNT(*) as cnt, COALESCE(SUM(total_harga),0) as sum FROM transaksi 
    WHERE DATE(tanggal)='$today' AND status='paid'");
$today_data   = mysqli_fetch_assoc($q_today);
$today_cnt    = $today_data['cnt'];
$today_omzet  = $today_data['sum'];

// --- GRAFIK: Omzet 7 hari terakhir ---
$chart7_labels = [];
$chart7_omzet  = [];
$chart7_transaksi = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart7_labels[] = date('d/m', strtotime($d));
    $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga),0) AS omz, COUNT(*) AS cnt FROM transaksi WHERE DATE(tanggal)='$d' AND status='paid'"));
    $chart7_omzet[]      = (int)$r['omz'];
    $chart7_transaksi[]  = (int)$r['cnt'];
}

// --- TOP 5 PRODUK bulan ini ---
$topProduk = mysqli_query($conn, "SELECT p.nama_produk, SUM(td.qty) as qty, SUM(td.subtotal) as rev
    FROM produk p
    JOIN transaksi_detail td ON td.produk_id=p.id
    JOIN transaksi t ON t.id=td.transaksi_id
    WHERE MONTH(t.tanggal)='$bulan_ini' AND YEAR(t.tanggal)='$tahun_ini' AND t.status='paid'
    GROUP BY p.id ORDER BY qty DESC LIMIT 5");
$topProds = [];
while ($r = mysqli_fetch_assoc($topProduk)) { $topProds[] = $r; }

// --- VERIFIKASI TENANT & PRODUK ---
$data_tenant = mysqli_query($conn, "SELECT * FROM tenant WHERE status='pending' ORDER BY tgl_daftar DESC LIMIT 5");
$data_produk_pending = mysqli_query($conn, "SELECT pt.id, pt.nama_produk, pt.harga, t.nama_toko 
    FROM produk_tenant pt JOIN tenant t ON pt.tenant_id=t.id 
    WHERE pt.status='pending' ORDER BY pt.tgl_dibuat ASC LIMIT 5");
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap');

:root {
    --green: #0a6b4e;
    --green-mid: #0d8862;
    --green-light: #e8f5f0;
    --green-glow: rgba(10, 107, 78, .12);
    --amber: #f59e0b;
    --amber-light: #fff7ed;
    --blue: #3b82f6;
    --blue-light: #eff6ff;
    --rose: #f43f5e;
    --rose-light: #fff1f2;
    --violet: #7c3aed;
    --violet-light: #f5f3ff;
    --ink: #0f172a;
    --ink-2: #334155;
    --muted: #64748b;
    --border: #e8ecf1;
    --surface: #ffffff;
    --bg: #f0f4f8;
    --font: 'Outfit', sans-serif;
    --mono: 'JetBrains Mono', monospace;
    --r-lg: 16px;
    --r-md: 10px;
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, .06);
    --shadow-md: 0 4px 16px rgba(0, 0, 0, .07);
    --shadow-lg: 0 8px 30px rgba(0, 0, 0, .09);
}

body {
    font-family: var(--font);
}

.content {
    background: var(--bg);
    padding: 80px 32px 48px;
    min-height: 100vh;
}

/* ── Welcome Banner ─────────────────────────── */
.welcome-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, var(--green) 0%, var(--green-mid) 55%, #16a97a 100%);
    border-radius: 20px;
    padding: 28px 36px;
    margin-bottom: 28px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 30px rgba(10, 107, 78, .25);
}

.welcome-banner::before {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 200px;
    height: 200px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .07);
}

.welcome-banner::after {
    content: '';
    position: absolute;
    bottom: -60px;
    right: 80px;
    width: 160px;
    height: 160px;
    border-radius: 50%;
    background: rgba(255, 255, 255, .05);
}

.wb-left h2 {
    margin: 0 0 5px;
    font-size: 22px;
    font-weight: 800;
    color: #fff;
    letter-spacing: -.3px;
}

.wb-left p {
    margin: 0;
    color: rgba(255, 255, 255, .75);
    font-size: 14px;
    font-weight: 500;
}

.wb-today {
    display: flex;
    gap: 20px;
    z-index: 1;
}

.wb-stat {
    background: rgba(255, 255, 255, .15);
    backdrop-filter: blur(6px);
    border: 1px solid rgba(255, 255, 255, .2);
    border-radius: 12px;
    padding: 12px 18px;
    text-align: center;
    min-width: 110px;
}

.wb-stat .wbs-val {
    font-size: 18px;
    font-weight: 800;
    color: #fff;
    font-family: var(--mono);
    display: block;
    line-height: 1.2;
}

.wb-stat .wbs-label {
    font-size: 11px;
    color: rgba(255, 255, 255, .7);
    font-weight: 600;
    margin-top: 3px;
    display: block;
}

/* ── KPI Grid ───────────────────────────────── */
.admin-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}

.stat-card {
    background: var(--surface);
    padding: 22px;
    border-radius: var(--r-lg);
    display: flex;
    align-items: center;
    gap: 18px;
    border: 1.5px solid var(--border);
    box-shadow: var(--shadow-sm);
    position: relative;
    overflow: hidden;
    transition: transform .22s, box-shadow .22s;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-md);
}

.stat-card::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    border-radius: 0 0 var(--r-lg) var(--r-lg);
}

.card-produk::after {
    background: linear-gradient(90deg, #10b981, #34d399);
}

.card-tenant::after {
    background: linear-gradient(90deg, var(--rose), #fb7185);
}

.card-omzet::after {
    background: linear-gradient(90deg, var(--amber), #fbbf24);
}

.card-keuntungan::after {
    background: linear-gradient(90deg, var(--violet), #a78bfa);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}

.card-produk .stat-icon {
    background: #ecfdf5;
    color: #059669;
}

.card-tenant .stat-icon {
    background: var(--rose-light);
    color: var(--rose);
}

.card-omzet .stat-icon {
    background: var(--amber-light);
    color: var(--amber);
}

.card-keuntungan .stat-icon {
    background: var(--violet-light);
    color: var(--violet);
}

.stat-data h3 {
    font-size: 11px;
    color: var(--muted);
    margin: 0 0 5px;
    text-transform: uppercase;
    letter-spacing: .7px;
    font-weight: 700;
}

.stat-number {
    font-size: 20px;
    font-weight: 800;
    color: var(--ink);
    margin: 0;
    font-family: var(--font);
    letter-spacing: -.4px;
    line-height: 1.1;
}

/* ── Section wrapper ────────────────────────── */
.section-label {
    font-size: 11px;
    font-weight: 800;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin: 0 0 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.section-label::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* ── Chart Grid ─────────────────────────────── */
.chart-grid {
    display: grid;
    grid-template-columns: 1.55fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
}


/* ── Card ───────────────────────────────────── */
.dash-card {
    background: var(--surface);
    border-radius: var(--r-lg);
    border: 1.5px solid var(--border);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}

.dash-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
}

.dch-left {
    display: flex;
    align-items: center;
    gap: 10px;
}

.dch-icon {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

.dch-title {
    font-size: 14px;
    font-weight: 800;
    color: var(--ink);
    margin: 0;
}

.dch-sub {
    font-size: 11px;
    color: var(--muted);
    font-weight: 500;
    margin-top: 1px;
}

.dch-badge {
    font-size: 12px;
    font-weight: 700;
    padding: 4px 11px;
    border-radius: 20px;
}

.dash-card-body {
    padding: 20px 22px;
}

.chart-wrap {
    position: relative;
    height: 200px;
}

.chart-wrap-tall {
    position: relative;
    height: 230px;
}

/* ── Top Products list ──────────────────────── */
.top-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 18px 22px;
}

.tp-item {
    display: flex;
    align-items: center;
    gap: 13px;
}

.tp-rank {
    width: 30px;
    height: 30px;
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 800;
    flex-shrink: 0;
}

.tp-rank.r1 {
    background: #fef3c7;
    color: #d97706;
}

.tp-rank.r2 {
    background: #f1f5f9;
    color: #475569;
}

.tp-rank.r3 {
    background: #fef9ee;
    color: #b45309;
}

.tp-rank.r4,
.tp-rank.r5 {
    background: #f8fafc;
    color: #94a3b8;
}

.tp-info {
    flex: 1;
    min-width: 0;
}

.tp-name {
    font-size: 13px;
    font-weight: 700;
    color: var(--ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.tp-bar-wrap {
    height: 4px;
    background: #f1f5f9;
    border-radius: 4px;
    overflow: hidden;
    margin-top: 5px;
}

.tp-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--green), var(--green-mid));
    border-radius: 4px;
}

.tp-right {
    text-align: right;
    flex-shrink: 0;
}

.tp-qty {
    font-size: 12px;
    font-weight: 700;
    color: var(--ink);
    font-family: var(--mono);
}

.tp-rev {
    font-size: 11px;
    color: var(--muted);
    margin-top: 1px;
}

/* ── Verification Grid ──────────────────────── */
.verification-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
    align-items: start;
}

.table-container {
    background: var(--surface);
    border-radius: var(--r-lg);
    border: 1.5px solid var(--border);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.tbl-scroll {
    overflow-y: auto;
    max-height: 340px;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
}

.table-header h3 {
    font-weight: 800;
    color: var(--ink);
    font-size: 14px;
    margin: 0;
}

.btn-view-all {
    background: var(--green-light);
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    color: var(--green);
    text-decoration: none;
    transition: .2s;
}

.btn-view-all:hover {
    background: var(--green);
    color: #fff;
}

.dashboard-table {
    width: 100%;
    border-collapse: collapse;
}

.dashboard-table th {
    text-align: left;
    font-size: 10px;
    color: var(--muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .6px;
    padding: 12px 18px;
    background: #f8fafc;
    border-bottom: 1.5px solid var(--border);
}

.dashboard-table td {
    padding: 13px 18px;
    border-bottom: 1px solid #f5f7fa;
    font-size: 13px;
    color: var(--ink-2);
}

.dashboard-table tbody tr:last-child td {
    border-bottom: none;
}

.dashboard-table tbody tr:hover {
    background: #f8fbf9;
}

.badge-cat {
    background: var(--green-light);
    color: var(--green);
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.action-btns {
    display: flex;
    gap: 7px;
}

.btn-approve,
.btn-tolak,
.btn-tinjau {
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 7px;
    text-decoration: none;
    font-size: 12px;
    transition: .2s;
}

.btn-approve {
    background: #dcfce7;
    color: #16a34a;
    border: 1.5px solid #bbf7d0;
}

.btn-approve:hover {
    background: #16a34a;
    color: #fff;
}

.btn-tolak {
    background: #fff1f2;
    color: #f43f5e;
    border: 1.5px solid #fecdd3;
}

.btn-tolak:hover {
    background: #f43f5e;
    color: #fff;
}

.btn-tinjau {
    background: var(--blue-light);
    color: var(--blue);
    border: 1.5px solid #bfdbfe;
    width: auto;
    padding: 0 12px;
    gap: 5px;
    font-size: 12px;
    font-weight: 600;
}

.btn-tinjau:hover {
    background: var(--blue);
    color: #fff;
}

.text-center {
    text-align: center;
    color: var(--muted);
    padding: 24px !important;
    font-size: 13px;
}

/* ── Responsive ─────────────────────────────── */
@media (max-width:1150px) {
    .admin-stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .chart-grid,
    .chart-grid-full,
    .verification-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width:650px) {
    .content {
        padding: 78px 14px 32px;
    }

    .admin-stats {
        grid-template-columns: 1fr 1fr;
    }

    .wb-today {
        display: none;
    }
}
</style>

<div class="content">

    <!-- ── Welcome Banner ──────────────────────── -->
    <div class="welcome-banner">
        <div class="wb-left">
            <h2>Halo, Admin 👋</h2>
            <p>Ringkasan operasional ENCAFE UMSURA — <?= date('l, d F Y') ?></p>
        </div>
        <div class="wb-today">
            <div class="wb-stat">
                <span class="wbs-val"><?= $today_cnt ?></span>
                <span class="wbs-label">Transaksi Hari Ini</span>
            </div>
            <div class="wb-stat">
                <span class="wbs-val" style="font-size:14px">Rp <?= number_format($today_omzet,0,',','.') ?></span>
                <span class="wbs-label">Omzet Hari Ini</span>
            </div>
        </div>
    </div>

    <!-- ── KPI Cards ───────────────────────────── -->
    <div class="admin-stats">
        <div class="stat-card card-produk">
            <div class="stat-icon"><i class="fas fa-box"></i></div>
            <div class="stat-data">
                <h3>Produk Aktif</h3>
                <p class="stat-number"><?= number_format($produk_aktif,0,',','.') ?></p>
            </div>
        </div>
        <div class="stat-card card-tenant">
            <div class="stat-icon"><i class="fas fa-store"></i></div>
            <div class="stat-data">
                <h3>UMKM / Tenant</h3>
                <p class="stat-number"><?= number_format($tenant_aktif,0,',','.') ?></p>
            </div>
        </div>
        <div class="stat-card card-omzet">
            <div class="stat-icon"><i class="fas fa-wallet"></i></div>
            <div class="stat-data">
                <h3>Omzet Bulan Ini</h3>
                <p class="stat-number">Rp <?= number_format($total_omzet,0,',','.') ?></p>
            </div>
        </div>
        <div class="stat-card card-keuntungan">
            <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
            <div class="stat-data">
                <h3>Keuntungan Admin</h3>
                <p class="stat-number" style="color:var(--violet)">Rp <?= number_format($total_untung,0,',','.') ?></p>
            </div>
        </div>
    </div>

    <!-- ── Chart Section Label ─────────────────── -->
    <p class="section-label"><i class="fas fa-chart-area" style="color:var(--green)"></i> Analitik Penjualan</p>

    <!-- ── Row 1: Line Chart + Top Produk ──────── -->
    <div class="chart-grid">

        <!-- 7-day line chart -->
        <div class="dash-card">
            <div class="dash-card-head">
                <div class="dch-left">
                    <div class="dch-icon" style="background:var(--green-light);color:var(--green)">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <p class="dch-title">Tren Penjualan</p>
                        <span class="dch-sub">7 Hari Terakhir</span>
                    </div>
                </div>
                <span class="dch-badge" style="background:var(--green-light);color:var(--green)">
                    Rp <?= number_format(array_sum($chart7_omzet),0,',','.') ?>
                </span>
            </div>
            <div class="dash-card-body">
                <div class="chart-wrap-tall">
                    <canvas id="chart7days"></canvas>
                </div>
            </div>
        </div>

        <!-- Top 5 Produk -->
        <div class="dash-card">
            <div class="dash-card-head">
                <div class="dch-left">
                    <div class="dch-icon" style="background:var(--amber-light);color:var(--amber)">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div>
                        <p class="dch-title">Top Produk</p>
                        <span class="dch-sub">Terlaris bulan <?= date('F Y') ?></span>
                    </div>
                </div>
            </div>
            <div class="top-list">
                <?php if (empty($topProds)): ?>
                <div style="text-align:center;color:var(--muted);padding:20px 0;font-size:13px;">
                    <i class="fas fa-box-open"
                        style="font-size:28px;color:#cbd5e1;display:block;margin-bottom:10px"></i>
                    Belum ada data produk.
                </div>
                <?php else:
                    $rankCls = ['r1','r2','r3','r4','r5'];
                    $maxQty  = max(array_column($topProds,'qty')) ?: 1;
                    foreach ($topProds as $i => $tp):
                        $pct = round($tp['qty']/$maxQty*100);
                ?>
                <div class="tp-item">
                    <div class="tp-rank <?= $rankCls[$i] ?>">#<?= $i+1 ?></div>
                    <div class="tp-info">
                        <div class="tp-name"><?= htmlspecialchars($tp['nama_produk']) ?></div>
                        <div class="tp-bar-wrap">
                            <div class="tp-bar" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>
                    <div class="tp-right">
                        <div class="tp-qty"><?= number_format($tp['qty'],0,',','.') ?> terjual</div>
                        <div class="tp-rev">Rp <?= number_format($tp['rev'],0,',','.') ?></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>


    <!-- ── Verification Tables ──────────────────── -->
    <p class="section-label"><i class="fas fa-clock-rotate-left" style="color:var(--amber)"></i> Antrian Verifikasi</p>

    <div class="verification-grid">
        <!-- Tenant Pending -->
        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-store" style="color:var(--green);margin-right:7px;font-size:13px"></i>Verifikasi
                    Tenant Baru</h3>
                <a href="tenant/index.php?status=pending" class="btn-view-all">Lihat Semua</a>
            </div>
            <div class="tbl-scroll">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Nama Toko</th>
                            <th>Kategori</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_tenant) > 0):
                        while ($t = mysqli_fetch_assoc($data_tenant)): ?>
                        <tr>
                            <td>
                                <strong style="color:var(--ink)"><?= htmlspecialchars($t['nama_toko']) ?></strong><br>
                                <small style="color:var(--muted)"><?= htmlspecialchars($t['nama_pemilik']) ?></small>
                            </td>
                            <td><span class="badge-cat"><?= htmlspecialchars($t['kategori_produk']) ?></span></td>
                            <td>
                                <div class="action-btns">
                                    <a href="tenant/approve.php?id=<?= $t['id'] ?>" class="btn-approve"
                                        title="Setujui"><i class="fas fa-check"></i></a>
                                    <a href="tenant/reject.php?id=<?= $t['id'] ?>" class="btn-tolak" title="Tolak"><i
                                            class="fas fa-xmark"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="3" class="text-center"><i class="fas fa-check-circle"
                                    style="color:#10b981;margin-right:6px"></i>Tidak ada antrian tenant baru.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Produk Pending -->
        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-box" style="color:var(--blue);margin-right:7px;font-size:13px"></i>Verifikasi
                    Produk Baru</h3>
                <a href="produk/verifikasi.php" class="btn-view-all">Lihat Semua</a>
            </div>
            <div class="tbl-scroll">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Toko / Tenant</th>
                            <th>Info Produk</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_produk_pending) > 0):
                        while ($p = mysqli_fetch_assoc($data_produk_pending)): ?>
                        <tr>
                            <td>
                                <i class="fas fa-store" style="color:var(--muted);font-size:10px;margin-right:5px"></i>
                                <strong style="color:var(--ink)"><?= htmlspecialchars($p['nama_toko']) ?></strong>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($p['nama_produk']) ?></strong><br>
                                <small style="color:var(--green);font-weight:700;font-family:var(--mono)">
                                    Rp <?= number_format($p['harga'],0,',','.') ?>
                                </small>
                            </td>
                            <td>
                                <a href="produk/verifikasi.php" class="btn-tinjau">
                                    <i class="fas fa-magnifying-glass"></i> Tinjau
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="3" class="text-center"><i class="fas fa-check-circle"
                                    style="color:#10b981;margin-right:6px"></i>Tidak ada pengajuan produk baru.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- ═══ CHARTS JS ═══════════════════════════════ -->
<script>
// ── PHP → JS data ────────────────────────────────
const c7Labels = <?= json_encode($chart7_labels) ?>;
const c7Omzet = <?= json_encode($chart7_omzet) ?>;
const c7Trx = <?= json_encode($chart7_transaksi) ?>;

// ── Shared tooltip style ─────────────────────────
const tooltipBase = {
    backgroundColor: '#0f172a',
    titleColor: '#94a3b8',
    bodyColor: '#ffffff',
    padding: 12,
    cornerRadius: 10,
    borderWidth: 0,
};

const rpFormat = v => 'Rp ' + v.toLocaleString('id-ID');
const rpAxis = v => v >= 1e6 ? 'Rp ' + (v / 1e6).toFixed(1) + 'jt' : v >= 1e3 ? 'Rp ' + (v / 1e3).toFixed(0) + 'rb' : v;

// ── 1. 7-Day Line Chart ──────────────────────────
(function() {
    const ctx = document.getElementById('chart7days').getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 230);
    grad.addColorStop(0, 'rgba(10,107,78,.2)');
    grad.addColorStop(1, 'rgba(10,107,78,0)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: c7Labels,
            datasets: [{
                    label: 'Omzet',
                    data: c7Omzet,
                    borderColor: '#0a6b4e',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#0a6b4e',
                    pointRadius: 4,
                    pointHoverRadius: 7,
                    fill: true,
                    backgroundColor: grad,
                    tension: 0.42,
                    yAxisID: 'yLeft',
                },
                {
                    label: 'Transaksi',
                    data: c7Trx,
                    borderColor: '#f59e0b',
                    borderWidth: 2,
                    borderDash: [5, 3],
                    pointBackgroundColor: '#f59e0b',
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    fill: false,
                    tension: 0.4,
                    yAxisID: 'yRight',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        boxWidth: 10,
                        boxHeight: 10,
                        font: {
                            size: 11,
                            family: 'Outfit'
                        },
                        color: '#64748b',
                        usePointStyle: true
                    }
                },
                tooltip: {
                    ...tooltipBase,
                    callbacks: {
                        label: ctx => ctx.datasetIndex === 0 ?
                            ' ' + rpFormat(ctx.parsed.y) :
                            ' ' + ctx.parsed.y + ' transaksi'
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11,
                            family: 'Outfit'
                        },
                        color: '#94a3b8'
                    }
                },
                yLeft: {
                    position: 'left',
                    grid: {
                        color: '#f1f5f9'
                    },
                    ticks: {
                        font: {
                            size: 11,
                            family: 'Outfit'
                        },
                        color: '#94a3b8',
                        callback: rpAxis
                    }
                },
                yRight: {
                    position: 'right',
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11,
                            family: 'Outfit'
                        },
                        color: '#f59e0b',
                        callback: v => v % 1 === 0 ? v : ''
                    }
                }
            }
        }
    });
})();

// ── KPI stagger animation ────────────────────────
document.querySelectorAll('.stat-card').forEach((el, i) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(14px)';
    el.style.transition = `opacity .4s ${i*80}ms, transform .4s ${i*80}ms`;
    setTimeout(() => {
        el.style.opacity = '1';
        el.style.transform = 'translateY(0)';
    }, 50);
});
</script>