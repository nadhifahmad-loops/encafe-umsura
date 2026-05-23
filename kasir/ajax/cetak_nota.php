<?php
session_start();
include __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_session'])) {
    die("Unauthorized access.");
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) die("ID tidak valid.");

// =====================================================================
// BUG FIX: versi lama pakai $t['nama_kasir'] yang TIDAK ADA di tabel
// transaksi. Sekarang di-JOIN ke tabel admin untuk ambil username kasir.
// =====================================================================
$qTransaksi = mysqli_query($conn, "
    SELECT t.*,
           p.nama                          AS nama_pelanggan,
           r.nama_lengkap                  AS nama_reseller,
           a.username                      AS nama_kasir
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
    LEFT JOIN reseller  r ON t.reseller_id  = r.id
    LEFT JOIN admin     a ON t.kasir_id     = a.id
    WHERE t.id = $id
    LIMIT 1
");

$t = mysqli_fetch_assoc($qTransaksi);
if (!$t) die("Transaksi tidak ditemukan.");

// Fallback: jika kasir cetak sendiri, gunakan nama dari session
$nama_kasir = $t['nama_kasir']
    ?? $_SESSION['user_session']['nama_lengkap']
    ?? $_SESSION['user_session']['username']
    ?? 'Kasir';

$qItems = mysqli_query($conn, "
    SELECT td.nama_produk, td.qty, td.harga, td.subtotal, td.catatan
    FROM transaksi_detail td
    WHERE td.transaksi_id = $id
");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Nota - <?= htmlspecialchars($t['no_nota']) ?></title>
    <style>
    @page {
        size: 80mm auto;
        margin: 0;
    }

    body {
        font-family: 'Courier New', Courier, monospace;
        width: 72mm;
        margin: 0 auto;
        padding: 4mm;
        font-size: 12px;
        color: #000;
    }

    .header {
        text-align: center;
        margin-bottom: 8px;
    }

    .header h2 {
        margin: 0;
        font-size: 15px;
    }

    .header p {
        margin: 2px 0;
        font-size: 10px;
    }

    .divider {
        border: none;
        border-top: 1px dashed #000;
        margin: 6px 0;
    }

    .info-table {
        width: 100%;
        font-size: 11px;
        border-collapse: collapse;
    }

    .info-table td {
        padding: 1px 0;
    }

    .items {
        width: 100%;
        border-collapse: collapse;
        margin: 6px 0;
        font-size: 11px;
    }

    .items th {
        border-bottom: 1px dashed #000;
        text-align: left;
        padding: 4px 0;
    }

    .items td {
        padding: 3px 0;
        vertical-align: top;
    }

    .items .right {
        text-align: right;
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        margin: 2px 0;
        font-size: 12px;
    }

    .total-row.bold {
        font-weight: bold;
        font-size: 13px;
    }

    .footer {
        text-align: center;
        margin-top: 12px;
        font-size: 10px;
    }

    @media print {
        .no-print {
            display: none;
        }
    }
    </style>
</head>

<body>
    <div class="no-print" style="margin-bottom:16px;">
        <button onclick="window.print()" style="padding:8px 16px;cursor:pointer;">🖨 Cetak</button>
        <button onclick="window.close()" style="padding:8px 16px;cursor:pointer;">✕ Tutup</button>
    </div>

    <div class="header">
        <h2>ENCAFE UMSURA</h2>
        <p>Jl. Raya Sutorejo No.59, Dukuh Sutorejo, Kec. Mulyorejo, Surabaya, Jawa Timur 60113</p>
    </div>

    <hr class="divider">

    <table class="info-table">
        <tr>
            <td>Nota</td>
            <td>: <?= htmlspecialchars($t['no_nota']) ?></td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td>: <?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td>: <?= htmlspecialchars($nama_kasir) ?></td>
        </tr>
        <tr>
            <td>Pelanggan</td>
            <td>: <?= htmlspecialchars($t['nama_reseller'] ?? $t['nama_pelanggan'] ?? 'Umum') ?></td>
        </tr>
        <tr>
            <td>Metode</td>
            <td>: <?= strtoupper($t['metode_bayar'] ?? 'CASH') ?></td>
        </tr>
    </table>

    <hr class="divider">

    <table class="items">
        <thead>
            <tr>
                <th style="width:50%">Produk</th>
                <th style="width:10%">Qty</th>
                <th class="right" style="width:40%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($item = mysqli_fetch_assoc($qItems)): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($item['nama_produk']) ?>
                    <?php if ($item['catatan']): ?>
                    <br><small style="color:#555;font-size:10px;">*<?= htmlspecialchars($item['catatan']) ?></small>
                    <?php endif; ?>
                </td>
                <td><?= $item['qty'] ?>x</td>
                <td class="right"><?= number_format($item['subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <hr class="divider">

    <div class="total-row bold">
        <span>TOTAL</span>
        <span>Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></span>
    </div>
    <div class="total-row">
        <span>BAYAR</span>
        <span>Rp <?= number_format($t['bayar'], 0, ',', '.') ?></span>
    </div>
    <div class="total-row">
        <span>KEMBALI</span>
        <span>Rp <?= number_format($t['kembalian'], 0, ',', '.') ?></span>
    </div>

    <?php if ($t['catatan']): ?>
    <hr class="divider">
    <div style="font-size:10px;font-style:italic;">Catatan: <?= htmlspecialchars($t['catatan']) ?></div>
    <?php endif; ?>

    <div class="footer">
        <p>*** TERIMA KASIH ***</p>
        <p>Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.</p>
    </div>

    <script>
    window.onload = function() {
        window.print();
    };
    </script>
</body>

</html>