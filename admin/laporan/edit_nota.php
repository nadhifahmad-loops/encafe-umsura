<?php
session_start();
include '../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

// Validasi session (Langsung cek session tanpa include auth.php agar tidak bentrok)
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    $redirect_url = defined('BASE_URL') ? BASE_URL . "auth/login.php" : "../../auth/login.php";
    header("Location: " . $redirect_url);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: index.php"); exit; }

$msg   = '';
$error = '';

// ── Handle POST (save) ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catatan       = trim($_POST['catatan'] ?? '');
    $metode_bayar  = in_array($_POST['metode_bayar'] ?? '', ['cash','qris','transfer']) ? $_POST['metode_bayar'] : 'cash';
    $tipe_pesanan  = in_array($_POST['tipe_pesanan'] ?? '', ['pickup','delivery'])       ? $_POST['tipe_pesanan'] : 'pickup';
    $nama_nota     = trim($_POST['nama_nota'] ?? '');
    $bayar         = (int)($_POST['bayar'] ?? 0);
    $action        = $_POST['action'] ?? 'save';

    if ($action === 'cancel') {
        $alasan = trim($_POST['alasan_cancel'] ?? '');
        if (!$alasan) {
            $error = 'Alasan pembatalan wajib diisi.';
        } else {
            mysqli_query($conn, "
                UPDATE transaksi SET
                    status = 'cancel',
                    alasan_cancel = '".mysqli_real_escape_string($conn,$alasan)."',
                    canceled_at   = NOW()
                WHERE id = $id
            ");
            $msg = 'Transaksi berhasil dibatalkan.';
        }
    } else {
        $total = (int)(mysqli_fetch_assoc(mysqli_query($conn,"SELECT total_harga FROM transaksi WHERE id=$id"))['total_harga']);
        $kembalian = max(0, $bayar - $total);
        mysqli_query($conn, "
            UPDATE transaksi SET
                catatan      = '".mysqli_real_escape_string($conn,$catatan)."',
                nama_nota    = '".mysqli_real_escape_string($conn,$nama_nota)."',
                metode_bayar = '$metode_bayar',
                tipe_pesanan = '$tipe_pesanan',
                bayar        = $bayar,
                kembalian    = $kembalian
            WHERE id = $id
        ");
        $msg = 'Data nota berhasil diperbarui.';
    }
}

// ── Fetch data ──────────────────────────────────────────────────────────
$q = mysqli_query($conn, "
    SELECT t.*, tnt.nama_toko, pel.nama AS nama_pelanggan, r.nama_lengkap AS nama_reseller
    FROM transaksi t
    LEFT JOIN tenant tnt    ON tnt.id = t.tenant_id
    LEFT JOIN pelanggan pel ON pel.id = t.pelanggan_id
    LEFT JOIN reseller r    ON r.id   = t.reseller_id
    WHERE t.id = $id LIMIT 1
");
$tx = mysqli_fetch_assoc($q);
if (!$tx) { header("Location: index.php"); exit; }

$qItems = mysqli_query($conn, "
    SELECT td.*, COALESCE(k.nama_kategori,'Tanpa Kategori') AS nama_kategori
    FROM transaksi_detail td
    LEFT JOIN produk p   ON p.id = td.produk_id
    LEFT JOIN kategori k ON k.id = p.kategori_id
    WHERE td.transaksi_id = $id ORDER BY td.id
");
$items = [];
while ($r = mysqli_fetch_assoc($qItems)) $items[] = $r;

$page = "Edit Nota #" . htmlspecialchars($tx['no_nota']);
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
    --sh-sm: 0 1px 3px rgba(0, 0, 0, .06);
    --sh-md: 0 4px 20px rgba(0, 0, 0, .08);
    --font: 'Plus Jakarta Sans', sans-serif;
    --mono: 'JetBrains Mono', monospace
}

*,
*::before,
*::after {
    box-sizing: border-box
}

body {
    font-family: var(--font);
    background: var(--bg)
}

.content {
    padding: 80px 32px 48px;
    min-height: 100vh;
}


.breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: var(--muted);
    margin-bottom: 22px;
    flex-wrap: wrap
}

.breadcrumb a {
    color: var(--muted);
    text-decoration: none
}

.breadcrumb a:hover {
    color: var(--green)
}

.breadcrumb .cur {
    font-weight: 700;
    color: var(--ink)
}

.alert {
    padding: 12px 18px;
    border-radius: var(--r-lg);
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 10px
}

.alert-success {
    background: #dcfce7;
    border: 1px solid #86efac;
    color: #15803d
}

.alert-error {
    background: #fee2e2;
    border: 1px solid #fca5a5;
    color: #dc2626
}

.card {
    background: var(--surface);
    border: 1.5px solid var(--border);
    border-radius: var(--r-xl);
    box-shadow: var(--sh-sm);
    overflow: hidden;
    margin-bottom: 20px
}

.card-head {
    padding: 16px 22px;
    border-bottom: 1px solid var(--border);
    background: #fafbfc;
    display: flex;
    align-items: center;
    gap: 10px
}

.card-head h4 {
    margin: 0;
    font-size: 14px;
    font-weight: 800;
    color: var(--ink)
}

.card-body {
    padding: 22px 24px
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 20px
}

.form-group label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .04em;
    margin-bottom: 6px
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 13px;
    border: 1.5px solid var(--border);
    border-radius: var(--r-md);
    font-size: 13px;
    font-family: var(--font);
    color: var(--ink);
    outline: none;
    transition: .15s;
    background: #fff
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--green);
    box-shadow: 0 0 0 3px rgba(10, 107, 78, .12)
}

.form-group textarea {
    resize: vertical;
    min-height: 80px
}

.form-group input:disabled,
.form-group select:disabled {
    background: #f8fafc;
    color: var(--muted);
    cursor: not-allowed
}

table {
    width: 100%;
    border-collapse: collapse
}

th {
    padding: 10px 14px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    border-bottom: 1.5px solid var(--border);
    background: #f8fafc
}

td {
    padding: 12px 14px;
    font-size: 13px;
    color: var(--ink-2);
    border-bottom: 1px solid #f5f7fa
}

tbody tr:last-child td {
    border-bottom: none
}

.mono {
    font-family: var(--mono);
    font-weight: 700
}

.info-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700
}

.badge-green {
    background: var(--green-light);
    color: var(--green)
}

.badge-amber {
    background: var(--amber-light);
    color: var(--amber)
}

.badge-blue {
    background: #dbeafe;
    color: #1d4ed8
}

.cancel-zone {
    background: #fff5f5;
    border: 1.5px dashed #fca5a5;
    border-radius: var(--r-xl);
    padding: 22px 24px;
    margin-bottom: 20px
}

.cancel-zone h4 {
    margin: 0 0 14px;
    color: var(--rose);
    font-size: 14px;
    font-weight: 800
}

.action-bar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 20px;
    border-radius: var(--r-lg);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    border: 1.5px solid var(--border);
    background: var(--surface);
    color: var(--muted);
    text-decoration: none;
    transition: .18s
}

.btn:hover {
    border-color: var(--green);
    color: var(--green);
    background: var(--green-light)
}

.btn-primary {
    background: var(--green);
    color: #fff !important;
    border-color: var(--green)
}

.btn-primary:hover {
    background: #0d8862;
    border-color: #0d8862
}

.btn-danger {
    background: #fff5f5;
    color: var(--rose) !important;
    border-color: #fca5a5
}

.btn-danger:hover {
    background: var(--rose);
    color: #fff !important;
    border-color: var(--rose)
}

.readonly-notice {
    font-size: 12px;
    color: var(--muted);
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: var(--r-md);
    padding: 10px 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px
}
</style>

<div class="content">
    <div class="en-wrap">

        <!-- PERBAIKAN: Breadcrumb Dinamis -->
        <div class="breadcrumb">
            <a href="index.php">Laporan Penjualan</a>

            <?php if (isset($_GET['from']) && $_GET['from'] === 'detail'): ?>
            <span class="sep">/</span>
            <a href="detail_nota.php?id=<?= $id ?>">Detail Nota</a>
            <?php endif; ?>

            <span class="sep">/</span>
            <span class="cur">Edit Nota <?= htmlspecialchars($tx['no_nota']) ?></span>
        </div>

        <?php if ($msg):  ?><div class="alert alert-success"><i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <!-- Info Nota (readonly) -->
        <div class="card">
            <div class="card-head">
                <i class="fas fa-info-circle" style="color:var(--blue)"></i>
                <h4>Informasi Nota</h4>
            </div>
            <div class="card-body">
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px">
                    <span
                        style="font-family:var(--mono);font-size:18px;font-weight:700;color:var(--green)"><?= htmlspecialchars($tx['no_nota']) ?></span>
                    <span class="info-badge badge-green"><?= ucfirst($tx['status']) ?></span>
                    <span
                        style="font-size:13px;color:var(--muted)"><?= date('d M Y H:i', strtotime($tx['tanggal'])) ?></span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px">
                    <div>
                        <span
                            style="font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase">Toko</span><br>
                        <span style="font-weight:600"><?= htmlspecialchars($tx['nama_toko'] ?? 'Pusat/Umum') ?></span>
                    </div>
                    <div>
                        <span
                            style="font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase">Pelanggan</span><br>
                        <span
                            style="font-weight:600"><?= htmlspecialchars($tx['nama_pelanggan'] ?? $tx['nama_reseller'] ?? 'Umum') ?></span>
                    </div>
                    <div>
                        <span
                            style="font-size:11px;color:var(--muted);font-weight:700;text-transform:uppercase">Total</span><br>
                        <span class="mono" style="color:var(--green);font-size:16px">Rp
                            <?= number_format($tx['total_harga'],0,',','.') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Item List (readonly) -->
        <div class="card">
            <div class="card-head">
                <i class="fas fa-box" style="color:var(--amber)"></i>
                <h4>Daftar Item <span style="font-weight:500;color:var(--muted)">(<?= count($items) ?> produk ·
                        read-only)</span></h4>
            </div>
            <div class="readonly-notice" style="margin:14px 20px 0;margin-bottom:0">
                <i class="fas fa-lock"></i> Detail item tidak dapat diedit. Untuk mengubah item, buat transaksi baru
                atau batalkan transaksi ini.
            </div>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th style="text-align:right">Harga</th>
                            <th style="text-align:right">Qty</th>
                            <th style="text-align:right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; foreach($items as $it): ?>
                        <tr>
                            <td style="color:var(--muted);font-weight:600"><?= $no++ ?></td>
                            <td style="font-weight:700"><?= htmlspecialchars($it['nama_produk']??'—') ?></td>
                            <td><span
                                    style="background:#e0f2fe;color:#0369a1;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:700"><?= htmlspecialchars($it['nama_kategori']) ?></span>
                            </td>
                            <td style="text-align:right" class="mono">Rp <?= number_format($it['harga'],0,',','.') ?>
                            </td>
                            <td style="text-align:right" class="mono"><?= $it['qty'] ?></td>
                            <td style="text-align:right;color:var(--green)" class="mono">Rp
                                <?= number_format($it['subtotal'],0,',','.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Edit Form -->
        <?php if ($tx['status'] !== 'cancel'): ?>
        <div class="card">
            <div class="card-head">
                <i class="fas fa-edit" style="color:var(--amber)"></i>
                <h4>Edit Data Nota</h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="save">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nama Nota (Opsional)</label>
                            <input type="text" name="nama_nota" value="<?= htmlspecialchars($tx['nama_nota']??'') ?>"
                                placeholder="Contoh: Pesanan Pak Budi">
                        </div>
                        <div class="form-group">
                            <label>Metode Bayar</label>
                            <select name="metode_bayar">
                                <option value="cash" <?= ($tx['metode_bayar']??'cash')==='cash'    ?'selected':'' ?>>
                                    Cash</option>
                                <option value="qris" <?= ($tx['metode_bayar']??'')==='qris'        ?'selected':'' ?>>
                                    QRIS</option>
                                <option value="transfer"
                                    <?= ($tx['metode_bayar']??'')==='transfer'    ?'selected':'' ?>>Transfer Bank
                                </option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tipe Pesanan</label>
                            <select name="tipe_pesanan">
                                <option value="pickup"
                                    <?= ($tx['tipe_pesanan']??'pickup')==='pickup'  ?'selected':'' ?>>Pick-up</option>
                                <option value="delivery"
                                    <?= ($tx['tipe_pesanan']??'')==='delivery'      ?'selected':'' ?>>Delivery</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Jumlah Bayar (Rp)</label>
                            <input type="number" name="bayar" value="<?= (int)$tx['bayar'] ?>" min="0" step="500">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:20px">
                        <label>Catatan</label>
                        <textarea name="catatan"
                            placeholder="Catatan tambahan untuk transaksi ini…"><?= htmlspecialchars($tx['catatan']??'') ?></textarea>
                    </div>
                    <div class="action-bar">
                        <?php $backLink = isset($_GET['from']) && $_GET['from'] === 'detail' ? "detail_nota.php?id=$id" : "index.php"; ?>
                        <a href="<?= $backLink ?>" class="btn"><i class="fas fa-arrow-left"></i> Batal</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan
                            Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Cancel Zone -->
        <div class="cancel-zone">
            <h4><i class="fas fa-ban"></i> Batalkan Transaksi</h4>
            <p style="font-size:13px;color:var(--ink-2);margin:0 0 16px">Pembatalan bersifat permanen. Status nota akan
                berubah menjadi <strong>cancel</strong> dan tidak dapat di-undo.</p>
            <form method="POST" onsubmit="return confirm('Yakin ingin membatalkan transaksi ini?')">
                <input type="hidden" name="action" value="cancel">
                <div class="form-group" style="margin-bottom:14px">
                    <label>Alasan Pembatalan <span style="color:var(--rose)">*</span></label>
                    <input type="text" name="alasan_cancel" placeholder="Tuliskan alasan pembatalan…" required>
                </div>
                <button type="submit" class="btn btn-danger"><i class="fas fa-times-circle"></i> Batalkan
                    Transaksi</button>
            </form>
        </div>
        <?php else: ?>
        <div class="alert alert-error">
            <i class="fas fa-ban"></i>
            Transaksi ini sudah dibatalkan pada <?= date('d M Y H:i', strtotime($tx['canceled_at']??'now')) ?>.
            <?= $tx['alasan_cancel'] ? '<br>Alasan: <strong>'.htmlspecialchars($tx['alasan_cancel']).'</strong>' : '' ?>
        </div>
        <div class="action-bar">
            <?php $backLink = isset($_GET['from']) && $_GET['from'] === 'detail' ? "detail_nota.php?id=$id" : "index.php"; ?>
            <a href="<?= $backLink ?>" class="btn"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
        <?php endif; ?>
    </div>
</div>