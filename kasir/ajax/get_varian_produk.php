<?php
// ============================================================
// FILE BARU: kasir/ajax/get_varian_produk.php
// Dipanggil via AJAX saat kasir klik produk yang has_varian=1
// Return: JSON array varian beserta harga sesuai jenis penjualan
// ============================================================
session_start();
include __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$produk_id = (int)($_GET['produk_id'] ?? 0);
$jenis_penjualan = $_SESSION['jenis_penjualan'] ?? 'normal';
$isGrosir = ($jenis_penjualan === 'grosir');

if ($produk_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'produk_id tidak valid']);
    exit;
}

$q = mysqli_query($conn, "SELECT * FROM produk_varian 
    WHERE produk_id = $produk_id AND is_aktif = 1 ORDER BY id ASC");

if (!$q) {
    echo json_encode(['success' => false, 'message' => 'Query error: ' . mysqli_error($conn)]);
    exit;
}

$varianList = [];
while ($v = mysqli_fetch_assoc($q)) {
    // Tentukan harga yang ditampilkan
    $harga = (int)$v['harga_jual'];
    if ($isGrosir && !empty($v['harga_reseller'])) {
        $harga = min((int)$v['harga_reseller'], (int)$v['harga_jual']);
    }
    $varianList[] = [
        'id'          => (int)$v['id'],
        'nama_varian' => $v['nama_varian'],
        'harga'       => $harga,
        'stok'        => (int)$v['stok'],
    ];
}

echo json_encode(['success' => true, 'varianList' => $varianList]);
