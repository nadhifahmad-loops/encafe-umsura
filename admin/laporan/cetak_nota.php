<?php
session_start();
include '../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$id = (int)($_GET['id'] ?? 0);
if (!$id) die('ID tidak valid.');

// Query mengambil data transaksi
$q = mysqli_query($conn, "
    SELECT t.*, tnt.nama_toko, tnt.alamat_usaha AS alamat_toko, tnt.nomor_wa AS hp_toko,
        pel.nama AS nama_pelanggan, pel.no_telp AS hp_pelanggan,
        r.nama_lengkap AS nama_reseller,
        a.username AS nama_kasir
    FROM transaksi t
    LEFT JOIN tenant tnt    ON tnt.id = t.tenant_id
    LEFT JOIN pelanggan pel ON pel.id = t.pelanggan_id
    LEFT JOIN reseller r    ON r.id   = t.reseller_id
    LEFT JOIN admin a       ON a.id   = t.kasir_id
    WHERE t.id = $id LIMIT 1
");

$tx = mysqli_fetch_assoc($q);
if (!$tx) die('Transaksi tidak ditemukan.');

$qItems = mysqli_query($conn, "
    SELECT td.* FROM transaksi_detail td WHERE td.transaksi_id = $id ORDER BY td.id
");
$items = [];
while ($r = mysqli_fetch_assoc($qItems)) $items[] = $r;

// Prioritaskan ambil data pelanggan (jika kosong, anggap 'Umum')
$nm_pembeli = $tx['nama_pelanggan'] ?? $tx['nama_reseller'] ?? 'Umum';

// Menentukan Kasir
$nama_kasir = $tx['nama_kasir']
    ?? $_SESSION['user_session']['nama_lengkap']
    ?? $_SESSION['user_session']['username']
    ?? 'Kasir';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Nota - <?= htmlspecialchars($tx['no_nota']) ?></title>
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
        background: #fff;
    }

    .header {
        text-align: center;
        margin-bottom: 8px;
    }

    .header h2 {
        margin: 0;
        font-size: 16px;
        font-weight: bold;
    }

    .header p {
        margin: 2px 0;
        font-size: 11px;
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
        vertical-align: top;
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
        margin-top: 4px;
        margin-bottom: 4px;
    }

    .footer {
        text-align: center;
        margin-top: 12px;
        font-size: 10px;
    }

    /* Print specific */
    @media print {
        .no-print {
            display: none;
        }
    }
    </style>
</head>

<body>
    <div class="no-print" style="margin-bottom:16px; text-align: center;">
        <!-- Ubah onclick menjadi mengarah ke index.php -->
        <button onclick="window.location.href='index.php'" style="padding:8px 16px;cursor:pointer;">← Kembali</button>
        <button onclick="window.print()" style="padding:8px 16px;cursor:pointer;">🖨 Cetak</button>
    </div>

    <!-- HEADER DIGANTI MENJADI ENCAFE UMSURA -->
    <div class="header">
        <h2>ENCAFE UMSURA</h2>
        <p>Jl. Raya Sutorejo No.59, Surabaya</p>
    </div>

    <hr class="divider">

    <table class="info-table">
        <tr>
            <td style="width: 25%">Nota</td>
            <td>: <?= htmlspecialchars($tx['no_nota']) ?></td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td>: <?= date('d/m/Y H:i', strtotime($tx['tanggal'])) ?></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td>: <?= htmlspecialchars($nama_kasir) ?></td>
        </tr>

        <!-- NAMA TENANT DIPINDAH KE SINI -->
        <tr>
            <td>Tenant</td>
            <td>: <?= htmlspecialchars($tx['nama_toko'] ?? 'Pusat/Umum') ?></td>
        </tr>

        <tr>
            <td>Pelanggan</td>
            <td>: <?= htmlspecialchars($nm_pembeli) ?></td>
        </tr>
        <tr>
            <td>Tipe</td>
            <td>: <?= ($tx['tipe_pesanan'] === 'delivery') ? 'DELIVERY' : 'PICK-UP' ?></td>
        </tr>
        <tr>
            <td>Metode</td>
            <td>: <?= strtoupper($tx['metode_bayar'] ?? 'CASH') ?></td>
        </tr>
    </table>

    <hr class="divider">

    <table class="items">
        <thead>
            <tr>
                <th style="width:45%">Produk</th>
                <th style="width:15%">Qty</th>
                <th class="right" style="width:40%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($item['nama_produk'] ?? '—') ?>
                    <?php if (!empty($item['nama_varian'])): ?>
                    <br><small style="color:#333;font-size:10px;">Varian: <?= htmlspecialchars($item['nama_varian']) ?></small>
                    <?php endif; ?>
                    <?php if (!empty($item['catatan'])): ?>
                    <br><small style="color:#555;font-size:10px;">*<?= htmlspecialchars($item['catatan']) ?></small>
                    <?php endif; ?>
                </td>
                <td><?= $item['qty'] ?>x</td>
                <td class="right"><?= number_format($item['subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <hr class="divider">

    <div class="total-row bold">
        <span>TOTAL</span>
        <span>Rp <?= number_format($tx['total_harga'], 0, ',', '.') ?></span>
    </div>
    <div class="total-row">
        <span>BAYAR</span>
        <span>Rp <?= number_format($tx['bayar'], 0, ',', '.') ?></span>
    </div>
    <div class="total-row">
        <span>KEMBALI</span>
        <span>Rp <?= number_format($tx['kembalian'], 0, ',', '.') ?></span>
    </div>

    <?php if (!empty($tx['status']) && $tx['status'] === 'cancel'): ?>
    <hr class="divider">
    <div style="font-weight: bold; text-align: center; margin-top: 5px;">
        *** TRANSAKSI DIBATALKAN ***
    </div>
    <?php endif; ?>

    <?php if (!empty($tx['catatan'])): ?>
    <hr class="divider">
    <div style="font-size:10px;font-style:italic;">Catatan: <?= htmlspecialchars($tx['catatan']) ?></div>
    <?php endif; ?>

    <div class="footer">
        <p>*** TERIMA KASIH ***</p>
        <p>Simpan nota ini sebagai bukti pembayaran.</p>
        <p>Dicetak: <?= date('d M Y H:i') ?></p>
    </div>

    <script>
    window.onload = function() {
        window.print();
    };
    </script>
</body>

</html>