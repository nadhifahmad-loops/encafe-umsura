<?php
session_start();
include '../../config/database.php';

date_default_timezone_set('Asia/Jakarta');

$today = date('Y-m-d');
$filter = $_GET['filter'] ?? 'harian';
$start_filter = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end_filter = (!empty($_GET['end'])) ? $_GET['end'] : $today;

$start_date = "";
$end_date = "";
$periodeText = "";

switch ($filter) {
    case 'harian':
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $periodeText = "Harian (" . date('d/m/Y', strtotime($today)) . ")";
        break;
    case '7hari':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -6 days"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "7 Hari (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    case '1bulan':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -1 month +1 day"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "1 Bulan (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    case 'custom':
        $start_filter = !empty($_GET['start']) ? $_GET['start'] : $today;
        $end_filter = !empty($_GET['end']) ? $_GET['end'] : $today;
        if ($start_filter > $end_filter) $end_filter = $start_filter;
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "Custom (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    default:
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $periodeText = "Harian (" . date('d/m/Y', strtotime($today)) . ")";
}

// ==========================================================
// HITUNG OMSET (BUKAN MARGIN)
// ==========================================================
$qOmset = mysqli_query($conn, "
    SELECT SUM(total_harga) as total_omset, COUNT(*) as jumlah_trx
    FROM transaksi
    WHERE status = 'paid' AND tanggal BETWEEN '$start_date' AND '$end_date'
");
$row_omset = mysqli_fetch_assoc($qOmset);
$omset = $row_omset['total_omset'] ?? 0;
$jumlah_trx = $row_omset['jumlah_trx'] ?? 0;

$qManualMasuk = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='masuk' AND sumber='manual' AND tanggal BETWEEN '$start_date' AND '$end_date'");
$manual_masuk = mysqli_fetch_assoc($qManualMasuk)['total'] ?? 0;

$qManualKeluar = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='keluar' AND tanggal BETWEEN '$start_date' AND '$end_date'");
$manual_keluar = mysqli_fetch_assoc($qManualKeluar)['total'] ?? 0;

$masuk = $omset + $manual_masuk;
$keluar = $manual_keluar;
$saldo = $masuk - $keluar;

// ==========================================================
// QUERY DETAIL
// ==========================================================
$queryRiwayat = "
    (SELECT
        t.tanggal,
        'Omset Transaksi' as jenis,
        'Transaksi' as sumber,
        t.total_harga as jumlah,
        CONCAT('Omset Transaksi #', t.no_nota) as keterangan
    FROM transaksi t
    WHERE t.status = 'paid' AND t.tanggal BETWEEN '$start_date' AND '$end_date')

    UNION ALL

    (SELECT tanggal,
            CASE WHEN jenis = 'masuk' THEN 'Kas Masuk' ELSE 'Kas Keluar' END as jenis,
            sumber, jumlah, keterangan
     FROM kas
     WHERE tanggal BETWEEN '$start_date' AND '$end_date')

    ORDER BY tanggal DESC
";
$result = mysqli_query($conn, $queryRiwayat);

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Kas_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"
    xmlns="http://www.w3.org/TR/REC-html40">

<head>
    <meta charset="UTF-8">
    <style>
    table {
        border-collapse: collapse;
        width: 100%;
    }

    td,
    th {
        border: 1px solid #ccc;
        padding: 8px 12px;
        font-family: Arial;
        font-size: 11pt;
    }

    th {
        background-color: #0a6b4e;
        color: white;
        font-weight: bold;
    }

    .hdr2 {
        background-color: #1a9e75;
        color: white;
        font-weight: bold;
    }

    .sub {
        background-color: #f0fdf4;
        font-weight: bold;
    }

    .sub-val {
        background-color: #f0fdf4;
        text-align: right;
    }

    .saldo-row {
        background-color: #dcfce7;
        font-weight: bold;
        color: #0a6b4e;
    }

    .saldo-val {
        background-color: #dcfce7;
        font-weight: bold;
        color: #0a6b4e;
        text-align: right;
    }

    .num {
        text-align: right;
    }

    .center {
        text-align: center;
    }

    .masuk {
        color: #15803d;
        font-weight: bold;
    }

    .keluar {
        color: #b91c1c;
        font-weight: bold;
    }
    </style>
</head>

<body>
    <table>
        <tr>
            <td colspan="5"
                style="font-size:15pt; font-weight:bold; background:#0a6b4e; color:white; text-align:center; padding:16px;">
                LAPORAN KAS &amp; KEUANGAN
            </td>
        </tr>
        <tr>
            <td colspan="5" class="center" style="background:#f8f9fa; font-size:10pt; color:#555;">
                Periode: <?= $periodeText ?> &nbsp;|&nbsp; Dicetak: <?= date('d/m/Y H:i:s') ?> WIB
            </td>
        </tr>
        <tr>
            <td colspan="5" style="border:none; padding:6px;"></td>
        </tr>

        <!-- RINGKASAN -->
        <tr>
            <th colspan="5" class="center">RINGKASAN KAS</th>
        </tr>
        <tr>
            <td colspan="3" class="sub">Total Omset Transaksi</td>
            <td colspan="2" class="sub-val">Rp <?= number_format($omset, 0, ',', '.') ?>
                &nbsp;<small>(<?= number_format($jumlah_trx) ?> transaksi)</small>
            </td>
        </tr>
        <tr>
            <td colspan="3" class="sub">Kas Masuk Manual</td>
            <td colspan="2" class="sub-val">Rp <?= number_format($manual_masuk, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="3" style="font-weight:bold; background:#dbeafe;">Total Masuk (Omset + Manual)</td>
            <td colspan="2" style="font-weight:bold; background:#dbeafe; text-align:right;">Rp
                <?= number_format($masuk, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="3" class="sub">Total Pengeluaran</td>
            <td colspan="2" class="sub-val" style="color:#b91c1c;">Rp <?= number_format($keluar, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="3" class="saldo-row">Saldo Bersih</td>
            <td colspan="2" class="saldo-val">Rp <?= number_format($saldo, 0, ',', '.') ?></td>
        </tr>

        <tr>
            <td colspan="5" style="border:none; padding:6px;"></td>
        </tr>

        <!-- DETAIL -->
        <tr>
            <th>Tanggal &amp; Waktu</th>
            <th>Jenis</th>
            <th>Sumber</th>
            <th>Keterangan</th>
            <th>Jumlah</th>
        </tr>

        <?php
    $total_masuk_d = 0;
    $total_keluar_d = 0;
    while($row = mysqli_fetch_assoc($result)):
        $jml = (float)$row['jumlah'];
        $is_masuk = ($row['jenis'] == 'Kas Masuk' || $row['jenis'] == 'Omset Transaksi');
        if($is_masuk) $total_masuk_d += $jml; else $total_keluar_d += $jml;
    ?>
        <tr>
            <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
            <td class="center <?= $is_masuk ? 'masuk' : 'keluar' ?>"><?= htmlspecialchars($row['jenis']) ?></td>
            <td class="center"><?= htmlspecialchars(ucfirst($row['sumber'])) ?></td>
            <td><?= htmlspecialchars($row['keterangan']) ?></td>
            <td class="num <?= $is_masuk ? 'masuk' : 'keluar' ?>">
                <?= $is_masuk ? '+' : '-' ?> Rp <?= number_format($jml, 0, ',', '.') ?>
            </td>
        </tr>
        <?php endwhile; ?>

        <tr>
            <td colspan="5" style="border:none; padding:4px;"></td>
        </tr>
        <tr>
            <td colspan="4" class="sub">Total Masuk (Detail)</td>
            <td class="sub-val masuk">+ Rp <?= number_format($total_masuk_d, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="4" class="sub">Total Keluar (Detail)</td>
            <td class="sub-val keluar">- Rp <?= number_format($total_keluar_d, 0, ',', '.') ?></td>
        </tr>
    </table>
</body>

</html>