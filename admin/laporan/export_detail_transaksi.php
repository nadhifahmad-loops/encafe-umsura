<?php
session_start();
include '../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

// (Sama seperti filter diatas)
$filter = $_GET['filter'] ?? 'harian';
$today = date('Y-m-d');
$start = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end = (!empty($_GET['end'])) ? $_GET['end'] : $today;
$tenant_id = $_GET['tenant_id'] ?? 'all';
$produk_id = $_GET['produk_id'] ?? 'all';
$kategori_id = $_GET['kategori_id'] ?? 'all';
$reseller_id = $_GET['reseller_id'] ?? 'all';
$tipe_pembeli = $_GET['tipe_pembeli'] ?? 'all';

$whereTenant = ($tenant_id !== 'all') ? "t.tenant_id = " . (int)$tenant_id : "1";
$whereProduk = ($produk_id !== 'all') ? "td.produk_id = " . (int)$produk_id : "1";
$whereKategori = ($kategori_id !== 'all') ? "p.kategori_id = " . (int)$kategori_id : "1";
$whereReseller = ($reseller_id !== 'all') ? "t.reseller_id = " . (int)$reseller_id : "1";
$whereTipe = ($tipe_pembeli !== 'all') ? "t.tipe_pembeli = '$tipe_pembeli'" : "1";

switch ($filter) {
    case 'harian': $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$start 23:59:59'"; $periodeText = "Harian ($start)"; break;
    case '7hari': $start = date('Y-m-d', strtotime("$end -6 days")); $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'"; $periodeText = "7 Hari Terakhir ($start s/d $end)"; break;
    case '1bulan': $start = date('Y-m-d', strtotime("$end -1 month +1 day")); $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'"; $periodeText = "1 Bulan Terakhir ($start s/d $end)"; break;
    case 'range': $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'"; $periodeText = "Custom ($start s/d $end)"; break;
    default: $whereTanggal = "t.tanggal BETWEEN '$today 00:00:00' AND '$today 23:59:59'"; $periodeText = "Hari ini ($today)";
}

$query = "
SELECT
    t.id, t.no_nota AS kode_transaksi, t.tanggal, t.tipe_pembeli,
    tnt.nama_toko, t.total_harga,
    (t.total_harga - SUM(p.harga_asli * td.qty)) AS keuntungan_admin,
    SUM(p.harga_asli * td.qty) AS netto_tenant, r.nama_lengkap AS nama_reseller
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
LEFT JOIN kategori k ON k.id = p.kategori_id
LEFT JOIN tenant tnt ON tnt.id = t.tenant_id
LEFT JOIN reseller r ON r.id = t.reseller_id
WHERE t.status = 'paid' AND $whereTanggal AND $whereTenant AND $whereProduk AND $whereKategori AND $whereReseller AND $whereTipe
GROUP BY t.id ORDER BY t.tanggal DESC
";
$result = mysqli_query($conn, $query);

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Detail_Transaksi_{$start}_sd_{$end}.xls");

echo "<table border='1' cellpadding='4' cellspacing='0'>";
echo "<tr><th colspan='10' style='background-color:#0a6b4e; color:#fff;'>Laporan Detail Transaksi</th></tr>";
echo "<tr><th colspan='10' style='background-color:#e8f5e9;'>Periode: $periodeText</th></tr>";
echo "<tr><th>#</th><th>No. Nota</th><th>Tanggal</th><th>Toko / Tenant</th><th>Tipe Pembeli</th><th>Produk</th><th>Kategori</th><th>Total Penjualan</th><th>Admin Website</th><th>Netto Tenant</th></tr>";

$no = 1; $grand_total_penjualan = 0; $grand_total_admin = 0; $grand_total_netto = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $total_harga = (int)$row['total_harga'];
    $keuntungan_admin = (int)$row['keuntungan_admin'];
    $netto = (int)$row['netto_tenant'];

    $grand_total_penjualan += $total_harga; $grand_total_admin += $keuntungan_admin; $grand_total_netto += $netto;

    $qDetail = mysqli_query($conn, "SELECT p.nama_produk, COALESCE(k.nama_kategori, 'Tanpa Kategori') AS nama_kategori FROM transaksi_detail td JOIN produk p ON p.id = td.produk_id LEFT JOIN kategori k ON k.id = p.kategori_id WHERE td.transaksi_id = {$row['id']}");
    $produk_list = []; $kategori_list = [];
    while ($det = mysqli_fetch_assoc($qDetail)) {
        if (!in_array($det['nama_produk'], $produk_list)) $produk_list[] = $det['nama_produk'];
        if (!in_array($det['nama_kategori'], $kategori_list)) $kategori_list[] = $det['nama_kategori'];
    }
    $produk_str = implode(', ', $produk_list); $kategori_str = implode(', ', $kategori_list);

    echo "<tr>
      <td>$no</td><td>{$row['kode_transaksi']}</td><td>".date('d/m/Y H:i', strtotime($row['tanggal']))."</td><td>{$row['nama_toko']}</td>
      <td>".($row['tipe_pembeli']==='reseller' ? 'Reseller' : 'Tenant')."</td><td>{$produk_str}</td><td>{$kategori_str}</td>
      <td style='text-align:right;'>$total_harga</td><td style='text-align:right;'>$keuntungan_admin</td><td style='text-align:right;'>$netto</td>
    </tr>"; $no++;
}
echo "<tr style='font-weight:bold;'><td colspan='7'>TOTAL</td><td style='text-align:right;'>$grand_total_penjualan</td><td style='text-align:right;'>$grand_total_admin</td><td style='text-align:right;'>$grand_total_netto</td></tr></table>";
exit;
?>