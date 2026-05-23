<?php
session_start();
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../../auth/login.php");
    exit;
}

include '../../../config/database.php';

date_default_timezone_set('Asia/Jakarta');

// ── Filter (sesuai index.php) ───────────────────────────
$filter_modul  = $_GET['modul']  ?? '';
$filter_dari   = $_GET['dari']   ?? '';
$filter_sampai = $_GET['sampai'] ?? '';
$filter_cari   = $_GET['cari']   ?? '';

// Hanya log dari role='admin'
$where = ["a.role = 'admin'"];
if ($filter_modul)  $where[] = "al.modul = '"  . mysqli_real_escape_string($conn, $filter_modul)  . "'";
if ($filter_dari)   $where[] = "DATE(al.created_at) >= '" . mysqli_real_escape_string($conn, $filter_dari)   . "'";
if ($filter_sampai) $where[] = "DATE(al.created_at) <= '" . mysqli_real_escape_string($conn, $filter_sampai) . "'";
if ($filter_cari)   $where[] = "(al.aksi LIKE '%" . mysqli_real_escape_string($conn, $filter_cari) . "%' OR al.detail LIKE '%" . mysqli_real_escape_string($conn, $filter_cari) . "%')";
$where_sql = implode(' AND ', $where);

// Ambil data tanpa limit jika ingin full export, tapi dibatasi 10.000 agar memori server aman
$logs = mysqli_query($conn, "
    SELECT al.tipe, al.modul, al.aksi, al.detail, al.target_id,
           al.ip_address, al.url, al.created_at
    FROM admin_activity_log al
    LEFT JOIN admin a ON a.id = al.admin_id
    WHERE $where_sql
    ORDER BY al.created_at DESC
    LIMIT 10000
");

// ── Info filter untuk Header Laporan di Excel ──────────────────────────────────────
$filter_parts = [];
if ($filter_modul)  $filter_parts[] = 'Modul: ' . ucfirst($filter_modul);
if ($filter_dari)   $filter_parts[] = 'Dari: ' . date('d/m/Y', strtotime($filter_dari));
if ($filter_sampai) $filter_parts[] = 'Sampai: ' . date('d/m/Y', strtotime($filter_sampai));
if ($filter_cari)   $filter_parts[] = 'Pencarian: ' . $filter_cari;

$filter_info = $filter_parts ? implode('  |  ', $filter_parts) : 'Semua Data';
$print_date  = date('d F Y H:i:s');
$filename    = 'Log_Aktivitas_Encafe_' . date('d-m-Y_Hi') . '.xls';

// ── Set Header HTTP untuk Download Excel ──────────────────────────────────────────
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// ── Output HTML dengan Styling Excel ──────────────────────────────────────────────
?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <style>
    .title {
        font-size: 16px;
        font-weight: bold;
        color: #0A6B4E;
        text-align: center;
    }

    .meta {
        font-size: 11px;
        color: #64748B;
        text-align: center;
        font-style: italic;
    }

    .table-header {
        background-color: #0A6B4E;
        color: #ffffff;
        font-weight: bold;
        text-align: center;
        vertical-align: middle;
    }

    .cell-center {
        text-align: center;
        vertical-align: top;
        border: 1px solid #E2E8F0;
    }

    .cell-left {
        text-align: left;
        vertical-align: top;
        border: 1px solid #E2E8F0;
    }

    .tipe-info {
        color: #1D4ED8;
        font-weight: bold;
    }

    .tipe-success {
        color: #059669;
        font-weight: bold;
    }

    .tipe-warning {
        color: #D97706;
        font-weight: bold;
    }

    .tipe-danger {
        color: #DC2626;
        font-weight: bold;
    }
    </style>
</head>

<body>
    <table>
        <!-- Judul -->
        <tr>
            <td colspan="7" class="title">LAPORAN AKTIVITAS ADMIN ENCAFE</td>
        </tr>
        <tr>
            <td colspan="7" class="meta"><?= htmlspecialchars($filter_info) ?></td>
        </tr>
        <tr>
            <td colspan="7" class="meta">Dicetak pada: <?= $print_date ?></td>
        </tr>
        <tr>
            <td colspan="7"></td>
        </tr> <!-- Baris kosong -->

        <!-- Header Tabel -->
        <tr>
            <th class="table-header" style="height: 30px; width: 50px;">No</th>
            <th class="table-header" style="width: 150px;">Waktu</th>
            <th class="table-header" style="width: 100px;">Tipe</th>
            <th class="table-header" style="width: 120px;">Modul</th>
            <th class="table-header" style="width: 250px;">Aksi</th>
            <th class="table-header" style="width: 400px;">Detail</th>
            <th class="table-header" style="width: 150px;">IP Address</th>
        </tr>

        <!-- Looping Data -->
        <?php 
        $no = 1;
        while ($row = mysqli_fetch_assoc($logs)): 
            $waktu = date('d M Y, H:i:s', strtotime($row['created_at']));
            $tipe = strtolower($row['tipe']);
            $modul = ucfirst($row['modul'] ?: '-');
            $aksi = $row['aksi'];
            $detail = $row['detail'] ?: '-';
            $ip = $row['ip_address'] ?: '-';
            
            // Tentukan class warna teks berdasarkan tipe log
            $tipeClass = 'tipe-info';
            if ($tipe === 'success') $tipeClass = 'tipe-success';
            if ($tipe === 'warning') $tipeClass = 'tipe-warning';
            if ($tipe === 'danger') $tipeClass = 'tipe-danger';
        ?>
        <tr>
            <td class="cell-center"><?= $no++ ?></td>
            <td class="cell-center"><?= $waktu ?></td>
            <td class="cell-center <?= $tipeClass ?>"><?= strtoupper($tipe) ?></td>
            <td class="cell-center"><?= htmlspecialchars($modul) ?></td>
            <td class="cell-left"><strong><?= htmlspecialchars($aksi) ?></strong></td>
            <td class="cell-left"><?= htmlspecialchars($detail) ?></td>
            <td class="cell-center"><?= htmlspecialchars($ip) ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>

</html>