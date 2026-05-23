<?php
session_start();
include '../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

// Validasi session (Langsung cek session seperti di cetak_nota)
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    // Pastikan BASE_URL terbaca, jika tidak fallback ke path relatif
    $redirect_url = defined('BASE_URL') ? BASE_URL . "auth/login.php" : "../../auth/login.php";
    header("Location: " . $redirect_url);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: index.php"); exit; }

// ==========================================
// QUERY SESUAI DENGAN CETAK NOTA YANG BERHASIL
// ==========================================
$q = mysqli_query($conn, "
    SELECT t.*, tnt.nama_toko, tnt.alamat_usaha AS alamat_toko, tnt.nomor_wa AS hp_toko,
        pel.nama AS nama_pelanggan, pel.no_telp AS hp_pelanggan,
        r.nama_lengkap AS nama_reseller,
        a.username AS nama_kasir
    FROM transaksi t
    LEFT JOIN tenant tnt      ON tnt.id = t.tenant_id
    LEFT JOIN pelanggan pel   ON pel.id = t.pelanggan_id
    LEFT JOIN reseller r      ON r.id   = t.reseller_id
    LEFT JOIN admin a         ON a.id   = t.kasir_id
    WHERE t.id = $id
    LIMIT 1
");

$tx = mysqli_fetch_assoc($q);
if (!$tx) { header("Location: index.php"); exit; }

// Fetch detail items
$qItems = mysqli_query($conn, "
    SELECT td.*, COALESCE(pv.harga_asli, p.harga_asli) AS harga_asli,
           COALESCE(k.nama_kategori, 'Tanpa Kategori') AS nama_kategori
    FROM transaksi_detail td
    LEFT JOIN produk p  ON p.id  = td.produk_id
    LEFT JOIN produk_varian pv ON pv.id = td.varian_id
    LEFT JOIN kategori k  ON k.id  = p.kategori_id
    WHERE td.transaksi_id = $id
    ORDER BY td.id ASC
");
$items = [];
$total_modal = 0;
while ($row = mysqli_fetch_assoc($qItems)) {
    $items[] = $row;
    $total_modal += (int)$row['harga_asli'] * (int)$row['qty'];
}
$profit_admin = (int)$tx['total_harga'] - $total_modal;

$page = "Detail Nota #" . htmlspecialchars($tx['no_nota']);
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap');

:root {
    --green: #0a6b4e;
    --green-light: #ecfdf5;
    --amber: #d97706;
    --amber-light: #fffbeb;
    --blue: #2563eb;
    --blue-light: #eff6ff;
    --rose: #e11d48;
    --rose-light: #fff1f2;
    --ink: #0f172a;
    --ink-2: #334155;
    --muted: #64748b;
    --border: #e2e8f0;
    --surface: #fff;
    --bg: #f1f5f9;
    --r-xl: 18px;
    --r-lg: 12px;
    --r-md: 8px;
    --r-sm: 5px;
    --sh-sm: 0 1px 3px rgba(0, 0, 0, .06);
    --sh-md: 0 4px 20px rgba(0, 0, 0, .08);
    --font: 'Plus Jakarta Sans', sans-serif;
    --mono: 'JetBrains Mono', monospace;
}

*,
*::before,
*::after {
    box-sizing: border-box
}

body {
    font-family: var(--font);
    background: var(--bg);
}

.content {
    padding: 80px 32px 48px;
    min-height: 100vh;
}


/* Breadcrumb */
.breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: var(--muted);
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.breadcrumb a {
    color: var(--muted);
    text-decoration: none;
}

.breadcrumb a:hover {
    color: var(--green);
}

.breadcrumb .sep {
    color: #cbd5e1;
}

.breadcrumb .cur {
    font-weight: 700;
    color: var(--ink);
}

/* Header card */
.tx-header {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-xl);
    padding: 24px 28px;
    margin-bottom: 20px;
    box-shadow: var(--sh-sm);
}

.tx-header-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.tx-nota {
    font-family: var(--mono);
    font-size: 20px;
    font-weight: 700;
    color: var(--green);
}

.tx-date {
    font-size: 13px;
    color: var(--muted);
    margin-top: 4px;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
}

.status-paid {
    background: #dcfce7;
    color: #15803d;
}

.status-cancel {
    background: #fee2e2;
    color: #dc2626;
}

.status-draft {
    background: #f1f5f9;
    color: var(--muted);
}

.tx-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
    padding-top: 20px;
    border-top: 1px solid var(--border);
}

.tx-meta-item .tm-label {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .04em;
    margin-bottom: 4px;
}

.tx-meta-item .tm-val {
    font-size: 14px;
    font-weight: 600;
    color: var(--ink);
}

.tx-meta-item .tm-val a {
    color: var(--green);
    text-decoration: none;
}

/* Tag pills */
.tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.tag-cash {
    background: #dcfce7;
    color: #15803d;
}

.tag-qris {
    background: #dbeafe;
    color: #1d4ed8;
}

.tag-transfer {
    background: #fef9c3;
    color: #a16207;
}

.tag-pickup {
    background: var(--green-light);
    color: var(--green);
}

.tag-delivery {
    background: #dbeafe;
    color: #1d4ed8;
}

.tag-pelanggan {
    background: #f1f5f9;
    color: #475569;
}

.tag-reseller {
    background: #f5f3ff;
    color: #7c3aed;
}

/* Items table */
.items-card {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-xl);
    margin-bottom: 20px;
    box-shadow: var(--sh-sm);
    overflow: hidden;
}

.items-head {
    padding: 16px 22px;
    border-bottom: 1px solid var(--border);
    background: #fafbfc;
    display: flex;
    align-items: center;
    gap: 10px;
}

.items-head h4 {
    margin: 0;
    font-size: 14px;
    font-weight: 800;
    color: var(--ink);
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    padding: 11px 16px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .04em;
    border-bottom: 1.5px solid var(--border);
    background: #f8fafc;
}

td {
    padding: 13px 16px;
    font-size: 13px;
    color: var(--ink-2);
    border-bottom: 1px solid #f5f7fa;
    vertical-align: middle;
}

tbody tr:last-child td {
    border-bottom: none;
}

tbody tr:hover {
    background: #fafbfc;
}

.mono {
    font-family: var(--mono);
    font-weight: 700;
}

.text-right {
    text-align: right;
}

/* Summary box */
.summary-box {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-xl);
    padding: 22px 26px;
    margin-bottom: 20px;
    box-shadow: var(--sh-sm);
}

.sum-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
}

.sum-row+.sum-row {
    border-top: 1px solid #f1f5f9;
}

.sum-row.total {
    border-top: 2px solid var(--border);
    margin-top: 8px;
    padding-top: 16px;
}

.sum-label {
    font-size: 14px;
    color: var(--muted);
    font-weight: 600;
}

.sum-val {
    font-size: 14px;
    font-weight: 700;
    color: var(--ink);
    font-family: var(--mono);
}

.sum-row.total .sum-label {
    font-size: 16px;
    font-weight: 800;
    color: var(--ink);
}

.sum-row.total .sum-val {
    font-size: 18px;
    color: var(--green);
}

.profit-row .sum-label {
    color: var(--green);
}

.profit-row .sum-val {
    color: var(--green);
}

.change-row .sum-label {
    color: var(--amber);
}

/* Note box */
.note-box {
    background: #fffbeb;
    border: 1.5px solid #fde68a;
    border-radius: var(--r-lg);
    padding: 14px 18px;
    margin-bottom: 20px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.note-box i {
    color: var(--amber);
    margin-top: 2px;
}

.note-box p {
    margin: 0;
    font-size: 13px;
    color: var(--ink-2);
}

/* Actions */
.action-bar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 18px;
    border-radius: var(--r-lg);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    border: 1.5px solid var(--border);
    background: var(--surface);
    color: var(--muted);
    text-decoration: none;
    transition: .18s;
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
    background: #0d8862;
    border-color: #0d8862;
}

.btn-amber {
    background: var(--amber-light);
    color: var(--amber) !important;
    border-color: #fde68a;
}

.btn-amber:hover {
    background: var(--amber);
    color: #fff !important;
    border-color: var(--amber);
}
</style>

<div class="content">
    <div class="dn-wrap">
        <!-- Breadcrumb Dinamis -->
        <div class="breadcrumb">
            <a href="index.php">Laporan Penjualan</a>

            <?php if (isset($_GET['from']) && $_GET['from'] === 'detail'): ?>
            <span class="sep">/</span>
            <a href="detail_nota.php?id=<?= $id ?>">Detail Nota</a>
            <?php endif; ?>

            <span class="sep">/</span>
            <span class="cur">Edit Nota <?= htmlspecialchars($tx['no_nota']) ?></span>
        </div>

        <!-- Header Card -->
        <div class="tx-header">
            <div class="tx-header-top">
                <div>
                    <div class="tx-nota"><?= htmlspecialchars($tx['no_nota']) ?></div>
                    <div class="tx-date">
                        <i class="fas fa-calendar" style="color:var(--muted)"></i>
                        <?= date('l, d F Y – H:i', strtotime($tx['tanggal'])) ?> WIB
                    </div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                    <?php $st = $tx['status'] ?? 'draft'; ?>
                    <span class="status-badge status-<?= $st ?>">
                        <i
                            class="fas fa-<?= $st==='paid'?'check-circle':($st==='cancel'?'times-circle':'clock') ?>"></i>
                        <?= ucfirst($st) ?>
                    </span>

                    <a href="cetak_nota.php?id=<?= $id ?>" target="_blank" class="btn">
                        <i class="fas fa-print"></i> Cetak
                    </a>

                    <a href="edit_nota.php?id=<?= $id ?>&from=detail" class="btn btn-amber">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                </div>
            </div>

            <div class="tx-meta-grid">
                <div class="tx-meta-item">
                    <div class="tm-label"><i class="fas fa-store"></i> Toko / Tenant</div>
                    <div class="tm-val"><?= htmlspecialchars($tx['nama_toko'] ?? 'ENCAFE UMSURA') ?></div>
                </div>
                <div class="tx-meta-item">
                    <div class="tm-label"><i class="fas fa-user"></i> Pelanggan</div>
                    <div class="tm-val">
                        <?= htmlspecialchars($tx['nama_pelanggan'] ?? $tx['nama_reseller'] ?? 'Umum') ?>
                    </div>
                </div>
                <div class="tx-meta-item">
                    <div class="tm-label"><i class="fas fa-credit-card"></i> Metode Bayar</div>
                    <div class="tm-val">
                        <?php $m = $tx['metode_bayar'] ?? 'cash'; ?>
                        <span class="tag tag-<?= $m ?>"><i
                                class="fas fa-<?= $m==='cash'?'money-bill':($m==='qris'?'qrcode':'exchange-alt') ?>"></i>
                            <?= strtoupper($m) ?></span>
                    </div>
                </div>
                <div class="tx-meta-item">
                    <div class="tm-label"><i class="fas fa-truck"></i> Tipe Pesanan</div>
                    <div class="tm-val">
                        <?php $tp = $tx['tipe_pesanan'] ?? 'pickup'; ?>
                        <span class="tag tag-<?= $tp ?>"><i
                                class="fas fa-<?= $tp==='delivery'?'motorcycle':'store' ?>"></i>
                            <?= ucfirst($tp) ?></span>
                    </div>
                </div>
                <?php if (!empty($tx['nama_kasir'])): ?>
                <div class="tx-meta-item">
                    <div class="tm-label"><i class="fas fa-user-tie"></i> Kasir</div>
                    <div class="tm-val"><?= htmlspecialchars($tx['nama_kasir']) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Catatan -->
        <?php if (!empty($tx['catatan'])): ?>
        <div class="note-box">
            <i class="fas fa-sticky-note"></i>
            <p><strong>Catatan:</strong> <?= htmlspecialchars($tx['catatan']) ?></p>
        </div>
        <?php endif; ?>

        <!-- Alasan Cancel -->
        <?php if ($tx['status'] === 'cancel' && !empty($tx['alasan_cancel'])): ?>
        <div class="note-box" style="background:#fff5f5;border-color:#fca5a5;">
            <i class="fas fa-exclamation-triangle" style="color:var(--rose)"></i>
            <p><strong style="color:var(--rose)">Alasan Pembatalan:</strong>
                <?= htmlspecialchars($tx['alasan_cancel']) ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Items Table -->
        <div class="items-card">
            <div class="items-head">
                <i class="fas fa-box" style="color:var(--green)"></i>
                <h4>Daftar Item (<?= count($items) ?> produk)</h4>
            </div>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th width="40">#</th>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th class="text-right">Harga Satuan</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Subtotal</th>
                            <?php if (!empty($items[0]['jenis']) && $items[0]['jenis'] !== 'normal'): ?>
                            <th>Jenis</th>
                            <?php endif; ?>
                            <?php if (!empty(array_filter(array_column($items, 'catatan')))): ?>
                            <th>Catatan</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($items as $it): ?>
                        <tr>
                            <td style="color:var(--muted);font-weight:600"><?= $no++ ?></td>
                            <td style="font-weight:700;color:var(--ink)">
                                <?= htmlspecialchars($it['nama_produk'] ?? '—') ?>
                            <?php if (!empty($it['nama_varian'])): ?>
                            <br><span style="font-size:11px;color:#6366f1;font-weight:600;">📦 <?= htmlspecialchars($it['nama_varian']) ?></span>
                            <?php endif; ?>
                            </td>
                            <td><span
                                    style="background:#e0f2fe;color:#0369a1;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700"><?= htmlspecialchars($it['nama_kategori']) ?></span>
                            </td>
                            <td class="text-right"><span class="mono">Rp
                                    <?= number_format($it['harga'],0,',','.') ?></span>
                            </td>
                            <td class="text-right"><span class="mono"><?= number_format($it['qty'],0,',','.') ?></span>
                            </td>
                            <td class="text-right"><span class="mono" style="color:var(--green)">Rp
                                    <?= number_format($it['subtotal'],0,',','.') ?></span></td>
                            <?php if (!empty($items[0]['jenis']) && $items[0]['jenis'] !== 'normal'): ?>
                            <td><?= htmlspecialchars($it['jenis'] ?? 'normal') ?></td>
                            <?php endif; ?>
                            <?php if (!empty(array_filter(array_column($items, 'catatan')))): ?>
                            <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($it['catatan'] ?? '—') ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Summary -->
        <div class="summary-box">
            <div class="sum-row">
                <span class="sum-label">Subtotal Penjualan</span>
                <span class="sum-val">Rp <?= number_format($tx['total_harga'],0,',','.') ?></span>
            </div>
            <div class="sum-row">
                <span class="sum-label">Modal / Netto Tenant</span>
                <span class="sum-val" style="color:var(--muted)">Rp <?= number_format($total_modal,0,',','.') ?></span>
            </div>
            <div class="sum-row profit-row">
                <span class="sum-label">Keuntungan Admin</span>
                <span class="sum-val">+Rp <?= number_format($profit_admin,0,',','.') ?></span>
            </div>
            <div class="sum-row total">
                <span class="sum-label">Total Tagihan</span>
                <span class="sum-val">Rp <?= number_format($tx['total_harga'],0,',','.') ?></span>
            </div>
            <div class="sum-row">
                <span class="sum-label" style="color:var(--blue)">Dibayar</span>
                <span class="sum-val" style="color:var(--blue)">Rp <?= number_format($tx['bayar'],0,',','.') ?></span>
            </div>
            <div class="sum-row change-row">
                <span class="sum-label">Kembalian</span>
                <span class="sum-val" style="color:var(--amber)">Rp
                    <?= number_format($tx['kembalian'],0,',','.') ?></span>
            </div>
        </div>
    </div>
</div>