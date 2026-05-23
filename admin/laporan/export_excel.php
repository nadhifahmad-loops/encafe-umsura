<?php
session_start();
include '../../config/database.php';

date_default_timezone_set('Asia/Jakarta');

$filter      = $_GET['filter'] ?? 'harian';
$today       = date('Y-m-d');
$start       = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end         = (!empty($_GET['end'])) ? $_GET['end'] : $today;
$tenant_id   = $_GET['tenant_id'] ?? 'all';
$produk_id   = $_GET['produk_id'] ?? 'all';
$kategori_id = $_GET['kategori_id'] ?? 'all';
$reseller_id = $_GET['reseller_id'] ?? 'all';

$whereTenant = "1";
if ($tenant_id !== 'all') {
    $whereTenant = "t.tenant_id = " . (int)$tenant_id;
}

$whereProduk = "1";
if ($produk_id !== 'all') {
    $whereProduk = "td.produk_id = " . (int)$produk_id;
}

$whereKategori = "1";
if ($kategori_id !== 'all') {
    $whereKategori = "p.kategori_id = " . (int)$kategori_id;
}

$whereReseller = "1";
if ($reseller_id !== 'all') {
    $whereReseller = "t.reseller_id = " . (int)$reseller_id;
}

$tipe_pembeli = $_GET['tipe_pembeli'] ?? 'all';
$whereTipe = "1";
if ($tipe_pembeli === 'umkm') {
    $whereTipe = "t.tipe_pembeli = 'umkm'"; // Enum di database tetap 'umkm'
} elseif ($tipe_pembeli === 'reseller') {
    $whereTipe = "t.tipe_pembeli = 'reseller'";
}

switch ($filter) {
    case 'harian':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$start 23:59:59'";
        $periodeText  = "Harian ($start)";
        break;
    case '7hari':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -6 days"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "7 Hari Terakhir ($start s/d $end)";
        break;
    case '1bulan':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -1 month +1 day"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "1 Bulan Terakhir ($start s/d $end)";
        break;
    case 'range':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "Custom ($start s/d $end)";
        break;
    default:
        $whereTanggal = "t.tanggal BETWEEN '$today 00:00:00' AND '$today 23:59:59'";
        $periodeText  = "Hari ini ($today)";
}

$queryChart = "
SELECT
    DATE(t.tanggal) AS tgl,
    SUM(t.total_harga) AS total_jual,
    SUM(p.harga_asli * td.qty) AS total_harga_asli
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
WHERE t.status = 'paid'
  AND $whereTanggal
  AND $whereTenant
  AND $whereProduk
  AND $whereKategori
  AND $whereReseller
  AND $whereTipe
GROUP BY DATE(t.tanggal)
ORDER BY tgl ASC
";
$result = mysqli_query($conn, $queryChart);

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Grafik_Penjualan_Harian_{$start}_sd_{$end}.xls");

echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family: Arial, sans-serif; font-size: 12px;'>";
echo "<tr><th colspan='4' style='background-color:#0a6b4e; color:#fff; font-size:15px; padding:12px;'>Laporan Tren Penjualan Harian</th></tr>";
echo "<tr><th colspan='4' style='background-color:#e8f5e9; color:#0a6b4e; font-size:12px; padding:8px;'>Periode: $periodeText</th></tr>";
echo "<tr style='background-color:#f8f9fa;'>
  <th>Tanggal</th>
  <th>Total Penjualan</th>
  <th>Pendapatan Website</th>
  <th>Netto Tenant</th>
</tr>";

$total_penjualan = 0; $total_admin = 0; $total_tenant = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $jual       = (int)$row['total_jual'];
    $harga_asli = (int)$row['total_harga_asli'];
    $admin      = $jual - $harga_asli;
    $tenant     = $harga_asli;

    $total_penjualan += $jual; $total_admin += $admin; $total_tenant += $tenant;

    echo "<tr>
      <td>".date('d/m/Y', strtotime($row['tgl']))."</td>
      <td style='text-align:right;'>$jual</td>
      <td style='text-align:right;'>$admin</td>
      <td style='text-align:right;'>$tenant</td>
    </tr>";
}

echo "<tr style='background-color:#e8f5e9; font-weight:bold;'>
  <td>TOTAL</td>
  <td style='text-align:right;'>$total_penjualan</td>
  <td style='text-align:right;'>$total_admin</td>
  <td style='text-align:right;'>$total_tenant</td>
</tr></table>";
exit;
?>