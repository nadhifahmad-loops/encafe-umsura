<?php
session_start();
include '../../config/database.php'; // Sesuaikan path database

if (!isset($_SESSION['user_session'])) {
    die("Unauthorized");
}

$user_id = $_SESSION['user_session']['id'];

// Ambil filter yang sama dengan halaman riwayat
$filter_dari   = $_GET['dari'] ?? date('Y-m-d');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-d');
$filter_status = $_GET['status'] ?? 'all';

// Base Where Clause
$whereClause = "(t.kasir_id = '$user_id' OR t.kasir_id IS NULL)";

if (!empty($filter_dari) && !empty($filter_sampai)) {
    $whereClause .= " AND DATE(t.tanggal) BETWEEN '$filter_dari' AND '$filter_sampai'";
}

if ($filter_status !== 'all') {
    if ($filter_status === 'draft') {
        $whereClause .= " AND (t.status = 'draft' OR t.status = '' OR t.status IS NULL)";
    } else {
        $whereClause .= " AND t.status = '$filter_status'";
    }
}

// Query ambil semua data (Tanpa Limit Pagination)
$query = mysqli_query($conn, "
    SELECT t.*, p.nama as nama_pelanggan, r.nama_lengkap as nama_reseller 
    FROM transaksi t 
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id 
    LEFT JOIN reseller r ON t.reseller_id = r.id 
    WHERE $whereClause 
    ORDER BY t.tanggal DESC
");

// Set Header agar browser mengenali file sebagai Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Transaksi_".$filter_dari."_ke_".$filter_sampai.".xls");
?>

<table border="1">
    <thead>
        <tr>
            <th bgcolor="#0a6b4e" style="color:white">No</th>
            <th bgcolor="#0a6b4e" style="color:white">Tanggal</th>
            <th bgcolor="#0a6b4e" style="color:white">No. Nota</th>
            <th bgcolor="#0a6b4e" style="color:white">Pelanggan</th>
            <th bgcolor="#0a6b4e" style="color:white">Tipe</th>
            <th bgcolor="#0a6b4e" style="color:white">Total Harga</th>
            <th bgcolor="#0a6b4e" style="color:white">Metode Bayar</th>
            <th bgcolor="#0a6b4e" style="color:white">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1;
        while($row = mysqli_fetch_assoc($query)): 
            $cust = $row['nama_reseller'] ?? $row['nama_pelanggan'] ?? 'Umum';
            $status = empty($row['status']) ? 'DRAFT' : strtoupper($row['status']);
        ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
            <td>'<?= $row['no_nota'] ?></td>
            <td><?= $cust ?></td>
            <td><?= strtoupper($row['tipe_pembeli']) ?></td>
            <td><?= $row['total_harga'] ?></td>
            <td><?= strtoupper($row['metode_bayar']) ?></td>
            <td><?= $status ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>