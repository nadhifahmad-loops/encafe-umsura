<?php
session_start();
include '../../config/database.php';
$page = "Laporan Penjualan";

date_default_timezone_set('Asia/Jakarta');
mysqli_query($conn, "SET time_zone = '+07:00'");

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$filter = $_GET['filter'] ?? '1bulan';
$today  = date('Y-m-d');
$start  = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end    = (!empty($_GET['end']))   ? $_GET['end']   : $today;

switch ($filter) {
    case 'harian':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$start 23:59:59'";
        $periodeText  = "Harian · " . date('d M Y', strtotime($start));
        break;
    case '7hari':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -6 days"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "7 Hari Terakhir";
        break;
    case '1bulan':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -1 month +1 day"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "1 Bulan Terakhir";
        break;
    case 'range':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = date('d M Y', strtotime($start)) . " – " . date('d M Y', strtotime($end));
        break;
    default:
        $whereTanggal = "t.tanggal BETWEEN '$today 00:00:00' AND '$today 23:59:59'";
        $periodeText  = "Hari ini";
}

// Search & filter
$search      = trim($_GET['q'] ?? '');
$whereSearch = $search ? "AND (t.no_nota LIKE '%".mysqli_real_escape_string($conn,$search)."%' OR tnt.nama_toko LIKE '%".mysqli_real_escape_string($conn,$search)."%')" : '';
$filterMetode = $_GET['metode'] ?? 'all';
$whereMetode  = ($filterMetode !== 'all') ? "AND t.metode_bayar = '".mysqli_real_escape_string($conn,$filterMetode)."'" : '';

// Pagination
$items_per_page = 15;
$current_page   = max(1, (int)($_GET['page'] ?? 1));
$queryCount     = "SELECT COUNT(DISTINCT t.id) AS total_rows
    FROM transaksi t
    LEFT JOIN tenant tnt ON tnt.id = t.tenant_id
    WHERE t.status = 'paid' AND $whereTanggal $whereSearch $whereMetode";
$total_rows  = mysqli_fetch_assoc(mysqli_query($conn, $queryCount))['total_rows'];
$total_pages = max(1, ceil($total_rows / $items_per_page));
$offset      = ($current_page - 1) * $items_per_page;

// Detail rows
$queryDetail = "
    SELECT t.id, t.no_nota, t.tanggal, t.tipe_pesanan, t.metode_bayar, t.status,
        tnt.nama_toko, t.total_harga, t.bayar, t.kembalian,
        (t.total_harga - SUM(COALESCE(pv.harga_asli, p.harga_asli) * td.qty)) AS keuntungan_admin,
        SUM(COALESCE(pv.harga_asli, p.harga_asli) * td.qty) AS netto_tenant,
        r.nama_lengkap AS nama_reseller, pel.nama AS nama_pelanggan,
        t.tipe_pembeli
    FROM transaksi t
    JOIN transaksi_detail td ON td.transaksi_id = t.id
    JOIN produk p ON p.id = td.produk_id
    LEFT JOIN tenant tnt ON tnt.id = t.tenant_id
    LEFT JOIN produk_varian pv ON pv.id = td.varian_id
    LEFT JOIN reseller r ON r.id = t.reseller_id
    LEFT JOIN pelanggan pel ON pel.id = t.pelanggan_id
    WHERE t.status = 'paid' AND $whereTanggal $whereSearch $whereMetode
    GROUP BY t.id ORDER BY t.tanggal DESC
    LIMIT $offset, $items_per_page";
$dataDetail = mysqli_query($conn, $queryDetail);

// Summary
$querySummary = "
    SELECT SUM(t.total_harga) AS total_jual,
        SUM(COALESCE(pv.harga_asli, p.harga_asli) * td.qty) AS total_netto,
        COUNT(DISTINCT t.id) AS total_transaksi,
        SUM(CASE WHEN t.metode_bayar='cash' THEN t.total_harga ELSE 0 END) AS cash_total,
        SUM(CASE WHEN t.metode_bayar='qris' THEN t.total_harga ELSE 0 END) AS qris_total,
        SUM(CASE WHEN t.metode_bayar='transfer' THEN t.total_harga ELSE 0 END) AS transfer_total
    FROM transaksi t
    JOIN transaksi_detail td ON td.transaksi_id = t.id
    JOIN produk p ON p.id = td.produk_id
    LEFT JOIN produk_varian pv ON pv.id = td.varian_id
    WHERE t.status = 'paid' AND $whereTanggal";
$summary         = mysqli_fetch_assoc(mysqli_query($conn, $querySummary));
$total_penjualan = (int)($summary['total_jual']    ?? 0);
$total_netto     = (int)($summary['total_netto']   ?? 0);
$total_admin_val = $total_penjualan - $total_netto;
$total_transaksi = (int)($summary['total_transaksi'] ?? 0);
$avg_transaksi   = $total_transaksi > 0 ? round($total_penjualan / $total_transaksi) : 0;

// Top Produk
$topProduk = mysqli_query($conn, "
    SELECT p.nama_produk, tnt.nama_toko,
        SUM(td.qty) AS total_qty,
        SUM(td.qty * p.harga_jual) AS total_pendapatan
    FROM produk p
    JOIN transaksi_detail td ON td.produk_id = p.id
    JOIN transaksi t ON t.id = td.transaksi_id
    JOIN tenant tnt ON tnt.id = p.tenant_id
    WHERE t.status = 'paid' AND $whereTanggal
    GROUP BY p.id ORDER BY total_qty DESC LIMIT 5");

// Chart
$chartLabels = []; $chartRevenue = []; $chartProfit = [];
if ($filter === 'harian') {
    for ($h = 0; $h < 24; $h++) {
        $hh = str_pad($h, 2, '0', STR_PAD_LEFT);
        $chartLabels[] = $hh . ':00';
        $r = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COALESCE(SUM(t.total_harga),0) AS val,
                    COALESCE(SUM(t.total_harga) - SUM(COALESCE(pv.harga_asli, p.harga_asli) * td.qty),0) AS profit
             FROM transaksi t
             JOIN transaksi_detail td ON td.transaksi_id = t.id
             JOIN produk p ON p.id = td.produk_id
             LEFT JOIN produk_varian pv ON pv.id = td.varian_id
             WHERE t.status='paid' AND DATE(t.tanggal)='$start' AND HOUR(t.tanggal)=$h"));
        $chartRevenue[] = (int)$r['val'];
        $chartProfit[]  = (int)$r['profit'];
    }
} else {
    $days = (int)ceil((strtotime($end) - strtotime($start)) / 86400) + 1;
    for ($i = 0; $i < min($days, 31); $i++) {
        $d = date('Y-m-d', strtotime($start) + $i * 86400);
        $chartLabels[] = date('d/m', strtotime($d));
        $r = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COALESCE(SUM(t.total_harga),0) AS val,
                    COALESCE(SUM(t.total_harga) - SUM(COALESCE(pv.harga_asli, p.harga_asli) * td.qty),0) AS profit
             FROM transaksi t
             JOIN transaksi_detail td ON td.transaksi_id = t.id
             JOIN produk p ON p.id = td.produk_id
             LEFT JOIN produk_varian pv ON pv.id = td.varian_id
             WHERE t.status='paid' AND DATE(t.tanggal)='$d'"));
        $chartRevenue[] = (int)$r['val'];
        $chartProfit[]  = (int)$r['profit'];
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');

:root {
    --green: #0a6b4e;
    --green-mid: #0d8862;
    --green-light: #ecfdf5;
    --green-ring: rgba(10, 107, 78, .15);
    --amber: #d97706;
    --amber-light: #fffbeb;
    --blue: #2563eb;
    --blue-light: #eff6ff;
    --purple: #7c3aed;
    --purple-light: #f5f3ff;
    --rose: #e11d48;
    --rose-light: #fff1f2;
    --ink: #0f172a;
    --ink-2: #334155;
    --muted: #64748b;
    --border: #e2e8f0;
    --surface: #ffffff;
    --bg: #f1f5f9;
    --r-xl: 18px;
    --r-lg: 12px;
    --r-md: 8px;
    --r-sm: 5px;
    --sh-sm: 0 1px 3px rgba(0, 0, 0, .06);
    --sh-md: 0 4px 20px rgba(0, 0, 0, .08);
    --sh-lg: 0 12px 40px rgba(0, 0, 0, .12);
    --font: 'Plus Jakarta Sans', sans-serif;
    --mono: 'JetBrains Mono', monospace;
}

*,
*::before,
*::after {
    box-sizing: border-box;
}

body {
    font-family: var(--font);
    background: var(--bg);
}

/* ── Layout ──────────────────────────────── */
.content {
    padding: 80px 32px 48px;
    min-height: 100vh;
}

/* ── Page Header ─────────────────────────── */
.lp-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 22px;
    gap: 14px;
    flex-wrap: wrap;
}

.lp-header-left h2 {
    margin: 0 0 6px;
    font-size: 22px;
    font-weight: 800;
    color: var(--ink);
    display: flex;
    align-items: center;
    gap: 8px;
}

.lp-header-left h2 i {
    color: var(--green);
}

.period-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: var(--green);
    background: var(--green-light);
    padding: 4px 12px;
    border-radius: 20px;
    border: 1px solid rgba(10, 107, 78, .2);
}

.period-chip .pulse {
    width: 7px;
    height: 7px;
    background: var(--green);
    border-radius: 50%;
    animation: pulse 1.8s ease-in-out infinite;
}

@keyframes pulse {

    0%,
    100% {
        opacity: 1;
        transform: scale(1)
    }

    50% {
        opacity: .35;
        transform: scale(.8)
    }
}

.lp-header-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

/* ── Buttons ──────────────────────────────── */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 16px;
    border-radius: var(--r-lg);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    border: 1.5px solid var(--border);
    background: var(--surface);
    color: var(--muted);
    text-decoration: none;
    transition: all .18s;
    white-space: nowrap;
}

.btn:hover {
    border-color: var(--green);
    color: var(--green);
    background: var(--green-light);
}

.btn-primary {
    background: var(--green);
    color: #fff !important;
    border-color: var(--green);
}

.btn-primary:hover {
    background: var(--green-mid);
    border-color: var(--green-mid);
}

.btn-outline-green {
    border-color: var(--green);
    color: var(--green);
}

.btn-danger {
    border-color: #fee2e2;
    background: #fff5f5;
    color: var(--rose);
}

.btn-danger:hover {
    background: var(--rose);
    color: #fff;
    border-color: var(--rose);
}

.btn-sm {
    padding: 6px 11px;
    font-size: 12px;
    border-radius: var(--r-md);
}

/* Live Pill */
.live-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 14px;
    border-radius: 20px;
    border: 1.5px solid var(--border);
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    cursor: pointer;
    transition: .2s;
    user-select: none;
    background: var(--surface);
}

.live-pill .live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #cbd5e1;
    transition: .2s;
}

.live-pill.on {
    background: var(--green-light);
    border-color: var(--green);
    color: var(--green);
}

.live-pill.on .live-dot {
    background: var(--green);
    animation: pulse 1.4s infinite;
}

/* ── Filter Bar ───────────────────────────── */
.filter-bar {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-xl);
    padding: 0;
    margin-bottom: 22px;
    overflow: hidden;
    box-shadow: var(--sh-sm);
    display: none;
    animation: slideDown .2s ease;
}

.filter-bar.open {
    display: block;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-8px)
    }

    to {
        opacity: 1;
        transform: translateY(0)
    }
}

.filter-bar-inner {
    padding: 20px 24px;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
    gap: 14px;
    margin-bottom: 16px;
}

.fg label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .04em;
    margin-bottom: 6px;
}

.fg select,
.fg input[type=date],
.fg input[type=text] {
    width: 100%;
    padding: 9px 12px;
    border: 1.5px solid var(--border);
    border-radius: var(--r-md);
    font-size: 13px;
    font-family: var(--font);
    color: var(--ink);
    outline: none;
    transition: border-color .15s;
    background: #fff;
}

.fg select:focus,
.fg input:focus {
    border-color: var(--green);
    box-shadow: 0 0 0 3px var(--green-ring);
}

.filter-actions {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
}

/* Quick filter tabs */
.quick-tabs {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.q-tab {
    padding: 7px 16px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    border: 1.5px solid var(--border);
    background: var(--surface);
    color: var(--muted);
    cursor: pointer;
    text-decoration: none;
    transition: .15s;
}

.q-tab:hover {
    border-color: var(--green);
    color: var(--green);
}

.q-tab.active {
    background: var(--green);
    color: #fff;
    border-color: var(--green);
}

/* ── KPI Row ──────────────────────────────── */
.kpi-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 20px;
}

.kpi-card {
    background: var(--surface);
    border-radius: var(--r-xl);
    padding: 20px 22px;
    border: 1.5px solid var(--border);
    box-shadow: var(--sh-sm);
    position: relative;
    overflow: hidden;
    transition: transform .18s, box-shadow .18s;
}

.kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--sh-md);
}

.kpi-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    border-radius: var(--r-xl) var(--r-xl) 0 0;
}

.kpi-card.c-green::after {
    background: linear-gradient(90deg, var(--green), var(--green-mid));
}

.kpi-card.c-amber::after {
    background: linear-gradient(90deg, var(--amber), #f59e0b);
}

.kpi-card.c-blue::after {
    background: linear-gradient(90deg, var(--blue), #60a5fa);
}

.kpi-card.c-rose::after {
    background: linear-gradient(90deg, var(--rose), #fb7185);
}

.kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}

.kpi-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

.c-green .kpi-icon {
    background: var(--green-light);
    color: var(--green);
}

.c-amber .kpi-icon {
    background: var(--amber-light);
    color: var(--amber);
}

.c-blue .kpi-icon {
    background: var(--blue-light);
    color: var(--blue);
}

.c-rose .kpi-icon {
    background: var(--rose-light);
    color: var(--rose);
}

.kpi-badge {
    font-size: 10px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 20px;
}

.c-green .kpi-badge {
    background: var(--green-light);
    color: var(--green);
}

.c-amber .kpi-badge {
    background: var(--amber-light);
    color: var(--amber);
}

.c-blue .kpi-badge {
    background: var(--blue-light);
    color: var(--blue);
}

.c-rose .kpi-badge {
    background: var(--rose-light);
    color: var(--rose);
}

.kpi-label {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .04em;
    margin-bottom: 4px;
}

.kpi-val {
    font-size: 22px;
    font-weight: 800;
    color: var(--ink);
    line-height: 1.2;
}

.kpi-sub {
    font-size: 11px;
    color: var(--muted);
    margin-top: 4px;
}

/* ── Section Grid ─────────────────────────── */
.section-grid {
    display: grid;
    grid-template-columns: 1.8fr 1fr;
    gap: 18px;
    margin-bottom: 20px;
}

.card {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-xl);
    box-shadow: var(--sh-sm);
    overflow: hidden;
}

.card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-bottom: 1px solid var(--border);
    background: #fafbfc;
}

.card-head-left {
    display: flex;
    align-items: center;
    gap: 10px;
}

.ch-icon {
    width: 34px;
    height: 34px;
    border-radius: var(--r-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

.card-head h4 {
    margin: 0;
    font-size: 14px;
    font-weight: 800;
    color: var(--ink);
}

.card-head small {
    font-size: 11px;
    color: var(--muted);
    display: block;
}

.card-body {
    padding: 20px 22px;
}

/* Chart toggle */
.chart-toggle {
    display: flex;
    gap: 4px;
}

.ct-btn {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    border: 1.5px solid var(--border);
    background: transparent;
    color: var(--muted);
    cursor: pointer;
}

.ct-btn.active {
    background: var(--green);
    color: #fff;
    border-color: var(--green);
}

.chart-wrap {
    position: relative;
    height: 230px;
}

/* Payment method breakdown */
.pay-breakdown {
    display: flex;
    gap: 8px;
    padding: 14px 22px;
    border-top: 1px solid var(--border);
}

.pay-item {
    flex: 1;
    text-align: center;
    padding: 10px 8px;
    border-radius: var(--r-md);
    background: #f8fafc;
}

.pay-item i {
    font-size: 16px;
    margin-bottom: 4px;
    display: block;
}

.pay-item .pi-label {
    font-size: 10px;
    color: var(--muted);
    font-weight: 700;
    text-transform: uppercase;
}

.pay-item .pi-val {
    font-size: 12px;
    font-weight: 800;
    color: var(--ink);
}

.pay-cash {
    background: #f0fdf4;
}

.pay-cash i {
    color: var(--green);
}

.pay-qris {
    background: #eff6ff;
}

.pay-qris i {
    color: var(--blue);
}

.pay-transfer {
    background: var(--amber-light);
}

.pay-transfer i {
    color: var(--amber);
}

/* Top Products */
.top-list {
    padding: 14px 18px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.tp-item {
    display: flex;
    align-items: center;
    gap: 12px;
}

.tp-rank {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 800;
    flex-shrink: 0;
}

.r1 {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #b45309;
}

.r2 {
    background: #f1f5f9;
    color: #475569;
}

.r3 {
    background: #fff7ed;
    color: #c2410c;
}

.r4,
.r5 {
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

.tp-store {
    font-size: 11px;
    color: var(--muted);
}

.tp-bar-wrap {
    margin-top: 5px;
    height: 3px;
    background: #f1f5f9;
    border-radius: 3px;
    overflow: hidden;
}

.tp-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--green), var(--green-mid));
    border-radius: 3px;
}

.tp-qty {
    font-size: 12px;
    font-weight: 800;
    color: var(--green);
    flex-shrink: 0;
}

/* ── Search & Table ───────────────────────── */
.tbl-card {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-xl);
    box-shadow: var(--sh-sm);
    overflow: visible;
}

.tbl-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-bottom: 1px solid var(--border);
    background: #fafbfc;
    gap: 12px;
    flex-wrap: wrap;
}

.tbl-head h4 {
    margin: 0;
    font-size: 14px;
    font-weight: 800;
    color: var(--ink);
}

.tbl-head-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.search-box {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #f8fafc;
    border: 1.5px solid var(--border);
    border-radius: var(--r-lg);
    padding: 7px 13px;
    width: 240px;
    transition: border-color .15s, box-shadow .15s;
}

.search-box:focus-within {
    border-color: var(--green);
    box-shadow: 0 0 0 3px var(--green-ring);
    background: #fff;
}

.search-box i {
    color: var(--muted);
    font-size: 12px;
}

.search-box input {
    border: none;
    background: transparent;
    outline: none;
    font-size: 13px;
    font-family: var(--font);
    color: var(--ink);
    width: 100%;
}

.metode-filter select {
    padding: 7px 12px;
    border: 1.5px solid var(--border);
    border-radius: var(--r-lg);
    font-size: 13px;
    font-family: var(--font);
    color: var(--muted);
    background: #f8fafc;
    outline: none;
    cursor: pointer;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

thead tr {
    background: #f8fafc;
}

th {
    padding: 12px 16px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .04em;
    border-bottom: 1.5px solid var(--border);
    white-space: nowrap;
}

td {
    padding: 13px 16px;
    font-size: 13px;
    color: var(--ink-2);
    border-bottom: 1px solid #f5f7fa;
    vertical-align: middle;
}

tbody tr:hover {
    background: #fafbfc;
}

tbody tr:last-child td {
    border-bottom: none;
}

.nota-badge {
    font-family: var(--mono);
    font-size: 11.5px;
    font-weight: 700;
    color: var(--green);
    background: var(--green-light);
    padding: 3px 8px;
    border-radius: var(--r-sm);
    display: inline-block;
}

.tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.tag-delivery {
    background: #dbeafe;
    color: #1d4ed8;
}

.tag-pickup {
    background: var(--green-light);
    color: var(--green);
}

.tag-cash {
    background: #dcfce7;
    color: #15803d;
}

.tag-qris {
    background: #e0f2fe;
    color: #0369a1;
}

.tag-transfer {
    background: #fef9c3;
    color: #a16207;
}

.tag-reseller {
    background: #f5f3ff;
    color: var(--purple);
}

.tag-umkm {
    background: var(--green-light);
    color: var(--green);
}

.amt {
    font-family: var(--mono);
    font-weight: 700;
    color: var(--ink);
    font-size: 13px;
}

.amt-profit {
    color: var(--green);
    font-size: 12px;
}

/* Row number */
.row-no {
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
}

/* ── Action Dropdown ──────────────────────── */
.action-menu {
    position: relative;
    display: inline-block;
}

.btn-dots {
    width: 30px;
    height: 30px;
    border-radius: var(--r-md);
    background: #f8fafc;
    border: 1.5px solid var(--border);
    color: var(--muted);
    font-size: 14px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: .15s;
}

.btn-dots:hover {
    background: var(--green-light);
    color: var(--green);
    border-color: var(--green);
}

.action-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 4px);
    background: var(--surface);
    min-width: 165px;
    box-shadow: var(--sh-lg);
    border-radius: var(--r-lg);
    border: 1.5px solid var(--border);
    z-index: 999;
    overflow: hidden;
}

.action-menu.open .action-dropdown {
    display: block;
    animation: fadeIn .15s ease;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-4px)
    }

    to {
        opacity: 1;
        transform: translateY(0)
    }
}

.action-item {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 10px 14px;
    font-size: 13px;
    font-weight: 600;
    color: var(--ink-2);
    text-decoration: none;
    transition: .12s;
    cursor: pointer;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
}

.action-item:hover {
    background: var(--bg);
    color: var(--green);
}

.action-item.red:hover {
    background: #fff5f5;
    color: var(--rose);
}

.action-sep {
    height: 1px;
    background: var(--border);
    margin: 4px 0;
}

.action-item i {
    width: 16px;
    text-align: center;
}

/* ── Pagination ───────────────────────────── */
.pager-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 13px 20px;
    border-top: 1.5px solid var(--border);
    background: #fafbfc;
    border-radius: 0 0 var(--r-xl) var(--r-xl);
    flex-wrap: wrap;
    gap: 10px;
}

.pager-info {
    font-size: 12px;
    color: var(--muted);
    font-weight: 600;
}

.pager-btns {
    display: flex;
    gap: 4px;
}

.pg-btn {
    min-width: 32px;
    height: 32px;
    border-radius: var(--r-md);
    border: 1.5px solid var(--border);
    background: var(--surface);
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: .15s;
}

.pg-btn:hover,
.pg-btn.active {
    background: var(--green);
    border-color: var(--green);
    color: #fff;
}

.pg-btn.disabled {
    opacity: .35;
    pointer-events: none;
}

/* ── Empty State ──────────────────────────── */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--muted);
}

.empty-state i {
    font-size: 36px;
    margin-bottom: 12px;
    display: block;
    opacity: .4;
}

.empty-state p {
    margin: 0;
    font-size: 14px;
}

/* ── Responsive ───────────────────────────── */
@media (max-width: 1100px) {
    .kpi-row {
        grid-template-columns: repeat(2, 1fr);
    }

    .section-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 700px) {
    .lp-wrap {
        padding: 72px 14px 36px;
    }

    .kpi-row {
        grid-template-columns: 1fr 1fr;
    }

    .kpi-val {
        font-size: 17px;
    }

    .search-box {
        width: 180px;
    }
}
</style>

<?php
// Build query params without page for pagination
$qpBase = $_GET; unset($qpBase['page']);
$qpStr = http_build_query($qpBase);
?>

<div class="content">

    <!-- ── Page Header ───────────────────────── -->
    <div class="lp-header">
        <div class="lp-header-left">
            <h2><i class="fas fa-chart-line"></i> Laporan Penjualan</h2>
            <span class="period-chip"><span class="pulse"></span><?= htmlspecialchars($periodeText) ?></span>
        </div>
        <div class="lp-header-actions">
            <div class="live-pill" id="livePill" onclick="toggleLive()" title="Refresh otomatis tiap 15 detik">
                <span class="live-dot"></span>
                <span id="liveLabel">Live Update</span>
            </div>
            <button class="btn" onclick="document.getElementById('filterBar').classList.toggle('open')">
                <i class="fas fa-sliders-h"></i> Filter
            </button>
            <a href="export_excel.php?<?= $qpStr ?>" class="btn btn-outline-green">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
            <a href="export_detail_transaksi.php?<?= $qpStr ?>" class="btn btn-primary">
                <i class="fas fa-download"></i> Export Detail
            </a>
        </div>
    </div>

    <!-- ── Quick Tabs ────────────────────────── -->
    <div class="quick-tabs">
        <?php
        $tabs = ['harian'=>'Hari Ini','7hari'=>'7 Hari','1bulan'=>'1 Bulan','range'=>'Custom'];
        foreach ($tabs as $k => $v):
            $active = $filter === $k ? ' active' : '';
        ?>
        <a href="?filter=<?= $k ?>&end=<?= $today ?>" class="q-tab<?= $active ?>"><?= $v ?></a>
        <?php endforeach; ?>
    </div>

    <!-- ── Filter Bar ────────────────────────── -->
    <div class="filter-bar <?= ($filter==='range' || $search || $filterMetode!=='all') ? 'open' : '' ?>" id="filterBar">
        <div class="filter-bar-inner">
            <form method="GET" id="filterForm">
                <div class="filter-grid">
                    <div class="fg">
                        <label>Periode</label>
                        <select name="filter" onchange="handleFilterChange(this.value)">
                            <option value="harian" <?= $filter=='harian' ?'selected':'' ?>>Harian</option>
                            <option value="7hari" <?= $filter=='7hari'  ?'selected':'' ?>>7 Hari Terakhir</option>
                            <option value="1bulan" <?= $filter=='1bulan' ?'selected':'' ?>>1 Bulan Terakhir</option>
                            <option value="range" <?= $filter=='range'  ?'selected':'' ?>>Custom Range</option>
                        </select>
                    </div>
                    <div class="fg" id="startWrap">
                        <label id="startLabel">Tanggal</label>
                        <input type="date" name="start" value="<?= htmlspecialchars($start) ?>">
                    </div>
                    <div class="fg" id="endWrap" style="<?= $filter!=='range'?'display:none':'' ?>">
                        <label>Tanggal Akhir</label>
                        <input type="date" name="end" value="<?= htmlspecialchars($end) ?>">
                    </div>
                    <div class="fg">
                        <label>Metode Bayar</label>
                        <select name="metode">
                            <option value="all" <?= $filterMetode==='all'     ?'selected':'' ?>>Semua Metode</option>
                            <option value="cash" <?= $filterMetode==='cash'    ?'selected':'' ?>>Cash</option>
                            <option value="qris" <?= $filterMetode==='qris'    ?'selected':'' ?>>QRIS</option>
                            <option value="transfer" <?= $filterMetode==='transfer'?'selected':'' ?>>Transfer</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Cari Nota / Toko</label>
                        <input type="text" name="q" placeholder="No. nota atau nama toko..."
                            value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="filter-actions">
                    <a href="index.php" class="btn">Reset</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── KPI Cards ─────────────────────────── -->
    <div class="kpi-row">
        <div class="kpi-card c-green">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fas fa-money-bill-wave"></i></div>
                <span class="kpi-badge">Total</span>
            </div>
            <div class="kpi-label">Total Penjualan</div>
            <div class="kpi-val">Rp <?= number_format($total_penjualan,0,',','.') ?></div>
            <div class="kpi-sub">Avg / transaksi: Rp <?= number_format($avg_transaksi,0,',','.') ?></div>
        </div>
        <div class="kpi-card c-amber">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fas fa-percentage"></i></div>
                <span class="kpi-badge">Admin</span>
            </div>
            <div class="kpi-label">Pendapatan Admin</div>
            <div class="kpi-val">Rp <?= number_format($total_admin_val,0,',','.') ?></div>
            <div class="kpi-sub">Margin:
                <?= $total_penjualan > 0 ? number_format($total_admin_val/$total_penjualan*100,1) : 0 ?>%</div>
        </div>
        <div class="kpi-card c-blue">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fas fa-store"></i></div>
                <span class="kpi-badge">Tenant</span>
            </div>
            <div class="kpi-label">Netto Tenant</div>
            <div class="kpi-val">Rp <?= number_format($total_netto,0,',','.') ?></div>
            <div class="kpi-sub"><?= $total_penjualan > 0 ? number_format($total_netto/$total_penjualan*100,1) : 0 ?>%
                dari total</div>
        </div>
        <div class="kpi-card c-rose">
            <div class="kpi-top">
                <div class="kpi-icon"><i class="fas fa-receipt"></i></div>
                <span class="kpi-badge">Nota</span>
            </div>
            <div class="kpi-label">Total Transaksi</div>
            <div class="kpi-val"><?= number_format($total_transaksi,0,',','.') ?></div>
            <div class="kpi-sub">Periode: <?= htmlspecialchars($periodeText) ?></div>
        </div>
    </div>

    <!-- ── Chart + Top Products ──────────────── -->
    <div class="section-grid">
        <div class="card">
            <div class="card-head">
                <div class="card-head-left">
                    <div class="ch-icon" style="background:var(--green-light);color:var(--green)"><i
                            class="fas fa-chart-area"></i></div>
                    <div>
                        <h4>Tren Penjualan</h4>
                        <small><?= htmlspecialchars($periodeText) ?></small>
                    </div>
                </div>
                <div class="chart-toggle">
                    <button class="ct-btn active" id="ctRevenue" onclick="switchChart('revenue')">Penjualan</button>
                    <button class="ct-btn" id="ctProfit" onclick="switchChart('profit')">Keuntungan</button>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-wrap"><canvas id="salesChart"></canvas></div>
            </div>
            <div class="pay-breakdown">
                <div class="pay-item pay-cash">
                    <i class="fas fa-money-bill"></i>
                    <div class="pi-label">Cash</div>
                    <div class="pi-val">Rp <?= number_format((int)$summary['cash_total'],0,',','.') ?></div>
                </div>
                <div class="pay-item pay-qris">
                    <i class="fas fa-qrcode"></i>
                    <div class="pi-label">QRIS</div>
                    <div class="pi-val">Rp <?= number_format((int)$summary['qris_total'],0,',','.') ?></div>
                </div>
                <div class="pay-item pay-transfer">
                    <i class="fas fa-exchange-alt"></i>
                    <div class="pi-label">Transfer</div>
                    <div class="pi-val">Rp <?= number_format((int)$summary['transfer_total'],0,',','.') ?></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-head-left">
                    <div class="ch-icon" style="background:var(--amber-light);color:var(--amber)"><i
                            class="fas fa-trophy"></i></div>
                    <div>
                        <h4>Top 5 Produk Terlaris</h4>
                    </div>
                </div>
            </div>
            <div class="top-list">
                <?php
                $rankClass = ['r1','r2','r3','r4','r5'];
                $ri = 0; $topArr = [];
                while ($tp = mysqli_fetch_assoc($topProduk)) $topArr[] = $tp;
                $maxQ = !empty($topArr) ? max(array_column($topArr,'total_qty')) : 1;
                foreach ($topArr as $tp):
                    $pct = $maxQ > 0 ? round($tp['total_qty']/$maxQ*100) : 0;
                ?>
                <div class="tp-item">
                    <div class="tp-rank <?= $rankClass[$ri] ?>">#<?= $ri+1 ?></div>
                    <div class="tp-info">
                        <div class="tp-name"><?= htmlspecialchars($tp['nama_produk']) ?></div>
                        <div class="tp-store"><?= htmlspecialchars($tp['nama_toko'] ?? 'Umum') ?></div>
                        <div class="tp-bar-wrap">
                            <div class="tp-bar" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>
                    <div class="tp-qty"><?= number_format($tp['total_qty'],0,',','.') ?> pcs</div>
                </div>
                <?php $ri++; endforeach; ?>
                <?php if (empty($topArr)): ?>
                <div class="empty-state" style="padding:24px">
                    <p>Belum ada data.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ── Transaction Table ─────────────────── -->
    <div class="tbl-card">
        <div class="tbl-head">
            <div>
                <h4><i class="fas fa-list-ul" style="color:var(--green);margin-right:6px;"></i>Riwayat Nota Pembayaran
                </h4>
                <span style="font-size:12px;color:var(--muted);"><?= number_format($total_rows,0,',','.') ?> transaksi
                    ditemukan</span>
            </div>
            <div class="tbl-head-right">
                <form method="GET" style="display:contents" id="searchForm">
                    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                    <input type="hidden" name="start" value="<?= htmlspecialchars($start) ?>">
                    <input type="hidden" name="end" value="<?= htmlspecialchars($end) ?>">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="q" placeholder="Cari nota / toko…"
                            value="<?= htmlspecialchars($search) ?>"
                            onchange="document.getElementById('searchForm').submit()">
                    </div>
                    <div class="metode-filter">
                        <select name="metode" onchange="document.getElementById('searchForm').submit()">
                            <option value="all" <?= $filterMetode==='all'     ?'selected':'' ?>>Semua Bayar</option>
                            <option value="cash" <?= $filterMetode==='cash'    ?'selected':'' ?>>Cash</option>
                            <option value="qris" <?= $filterMetode==='qris'    ?'selected':'' ?>>QRIS</option>
                            <option value="transfer" <?= $filterMetode==='transfer'?'selected':'' ?>>Transfer</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th width="40">#</th>
                        <th>No. Nota</th>
                        <th>Tanggal</th>
                        <th>Toko / Tenant</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th>Pesanan</th>
                        <th>Total</th>
                        <th style="text-align:center; width:60px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($dataDetail) > 0):
                        $no = $offset + 1;
                        while ($d = mysqli_fetch_assoc($dataDetail)):
                            $nm_pel = $d['nama_pelanggan'] ?? $d['nama_reseller'] ?? 'Umum';
                            $metode = $d['metode_bayar'] ?? 'cash';
                            $metode_label = strtoupper($metode);
                            $metode_tag = 'tag-'.$metode;
                            $pesanan_tag = $d['tipe_pesanan']==='delivery' ? 'tag-delivery' : 'tag-pickup';
                            $pesanan_lbl = $d['tipe_pesanan']==='delivery'
                                ? '<i class="fas fa-motorcycle"></i> Delivery'
                                : '<i class="fas fa-store"></i> Pick-up';
                            $profit = (int)$d['keuntungan_admin'];
                    ?>
                    <tr>
                        <td><span class="row-no"><?= $no++ ?></span></td>
                        <td><span class="nota-badge"><?= htmlspecialchars($d['no_nota']) ?></span></td>
                        <td>
                            <span
                                style="font-weight:600;color:var(--ink-2)"><?= date('d M Y', strtotime($d['tanggal'])) ?></span>
                            <br><span
                                style="font-size:11px;color:var(--muted)"><?= date('H:i', strtotime($d['tanggal'])) ?></span>
                        </td>
                        <td style="font-weight:700;color:var(--ink)"><?= htmlspecialchars($d['nama_toko'] ?? '—') ?>
                        </td>
                        <td>
                            <span style="font-size:12px;display:flex;align-items:center;gap:5px">
                                <i class="fas fa-user" style="color:var(--muted);font-size:10px"></i>
                                <?= htmlspecialchars($nm_pel) ?>
                            </span>
                            <?php if ($d['tipe_pembeli'] === 'reseller'): ?>
                            <span class="tag tag-reseller" style="margin-top:3px"><i class="fas fa-users"
                                    style="font-size:9px"></i> Reseller</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="tag <?= $metode_tag ?>"><?= $metode_label ?></span></td>
                        <td><span class="tag <?= $pesanan_tag ?>"><?= $pesanan_lbl ?></span></td>
                        <td>
                            <span class="amt">Rp <?= number_format($d['total_harga'],0,',','.') ?></span>
                        </td>
                        <td align="center">
                            <div class="action-menu" id="menu-<?= $d['id'] ?>">
                                <button class="btn-dots" onclick="toggleMenu(<?= $d['id'] ?>, event)" title="Aksi">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div class="action-dropdown">
                                    <a href="detail_nota.php?id=<?= $d['id'] ?>" class="action-item">
                                        <i class="fas fa-eye" style="color:var(--blue)"></i> Detail Nota
                                    </a>
                                    <a href="edit_nota.php?id=<?= $d['id'] ?>" class="action-item">
                                        <i class="fas fa-edit" style="color:var(--amber)"></i> Edit Nota
                                    </a>
                                    <div class="action-sep"></div>
                                    <a href="cetak_nota.php?id=<?= $d['id'] ?>" target="_blank" class="action-item">
                                        <i class="fas fa-print" style="color:var(--green)"></i> Cetak Nota
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="10">
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <p>Tidak ada riwayat transaksi pada periode ini.</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1 || $total_rows > 0): ?>
        <div class="pager-row">
            <span class="pager-info">
                Menampilkan <?= $offset+1 ?>–<?= min($offset+$items_per_page, $total_rows) ?>
                dari <?= number_format($total_rows,0,',','.') ?> transaksi
            </span>
            <div class="pager-btns">
                <?php
                $qp = $_GET; $qp['page'] = $current_page - 1;
                echo '<a href="?'.http_build_query($qp).'" class="pg-btn'.($current_page==1?' disabled':'').'"><i class="fas fa-chevron-left"></i></a>';
                $from = max(1, $current_page - 2);
                $to   = min($total_pages, $current_page + 2);
                if ($from > 1) { $qp['page']=1; echo '<a href="?'.http_build_query($qp).'" class="pg-btn">1</a>'; if($from>2) echo '<span class="pg-btn" style="pointer-events:none">…</span>'; }
                for ($p = $from; $p <= $to; $p++) {
                    $qp['page'] = $p;
                    echo '<a href="?'.http_build_query($qp).'" class="pg-btn'.($p==$current_page?' active':'').'">'.$p.'</a>';
                }
                if ($to < $total_pages) { if($to<$total_pages-1) echo '<span class="pg-btn" style="pointer-events:none">…</span>'; $qp['page']=$total_pages; echo '<a href="?'.http_build_query($qp).'" class="pg-btn">'.$total_pages.'</a>'; }
                $qp['page'] = $current_page + 1;
                echo '<a href="?'.http_build_query($qp).'" class="pg-btn'.($current_page==$total_pages?' disabled':'').'"><i class="fas fa-chevron-right"></i></a>';
                ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div><!-- /.content -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ── Chart ─────────────────────────────────
const labels = <?= json_encode($chartLabels) ?>;
const revenue = <?= json_encode($chartRevenue) ?>;
const profit = <?= json_encode($chartProfit) ?>;

let currentDataset = 'revenue';
const ctx = document.getElementById('salesChart').getContext('2d');

const gradient = ctx.createLinearGradient(0, 0, 0, 230);
gradient.addColorStop(0, 'rgba(10,107,78,.18)');
gradient.addColorStop(1, 'rgba(10,107,78,0)');

const chart = new Chart(ctx, {
    type: 'line',
    data: {
        labels,
        datasets: [{
            label: 'Penjualan (Rp)',
            data: revenue,
            borderColor: '#0a6b4e',
            backgroundColor: gradient,
            borderWidth: 2.5,
            tension: 0.4,
            fill: true,
            pointRadius: 3,
            pointHoverRadius: 6,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#0a6b4e',
            pointBorderWidth: 2,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: ctx => ' Rp ' + ctx.parsed.y.toLocaleString('id-ID')
                }
            }
        },
        scales: {
            y: {
                grid: {
                    color: '#f1f5f9'
                },
                ticks: {
                    font: {
                        size: 10
                    },
                    callback: v => 'Rp ' + (v >= 1000000 ? (v / 1000000).toFixed(1) + 'jt' : v >= 1000 ? (v /
                        1000).toFixed(0) + 'rb' : v)
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    font: {
                        size: 10
                    }
                }
            }
        }
    }
});

function switchChart(type) {
    currentDataset = type;
    if (type === 'revenue') {
        chart.data.datasets[0].data = revenue;
        chart.data.datasets[0].label = 'Penjualan (Rp)';
        chart.data.datasets[0].borderColor = '#0a6b4e';
        document.getElementById('ctRevenue').classList.add('active');
        document.getElementById('ctProfit').classList.remove('active');
    } else {
        chart.data.datasets[0].data = profit;
        chart.data.datasets[0].label = 'Keuntungan (Rp)';
        chart.data.datasets[0].borderColor = '#d97706';
        document.getElementById('ctProfit').classList.add('active');
        document.getElementById('ctRevenue').classList.remove('active');
    }
    chart.update();
}

// ── Dropdown Action ───────────────────────
function toggleMenu(id, e) {
    e.stopPropagation();
    document.querySelectorAll('.action-menu').forEach(el => {
        if (el.id !== 'menu-' + id) el.classList.remove('open');
    });
    document.getElementById('menu-' + id).classList.toggle('open');
}
document.addEventListener('click', () => {
    document.querySelectorAll('.action-menu').forEach(el => el.classList.remove('open'));
});

// ── Filter ────────────────────────────────
function handleFilterChange(val) {
    document.getElementById('endWrap').style.display = val === 'range' ? '' : 'none';
    document.getElementById('startLabel').textContent = val === 'range' ? 'Tanggal Awal' : 'Tanggal';
}

// ── Live Update ───────────────────────────
let liveTimer = null;
let liveOn = sessionStorage.getItem('liveLP') === 'true';

function updateLiveUI() {
    const pill = document.getElementById('livePill');
    document.getElementById('liveLabel').textContent = liveOn ? 'Live: ON' : 'Live Update';
    pill.classList.toggle('on', liveOn);
    clearInterval(liveTimer);
    if (liveOn) liveTimer = setInterval(() => location.reload(), 15000);
}

function toggleLive() {
    liveOn = !liveOn;
    sessionStorage.setItem('liveLP', liveOn);
    updateLiveUI();
}
updateLiveUI();
</script>