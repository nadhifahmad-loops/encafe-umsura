<?php
session_start();
header('Content-Type: application/json');

// 1. Cek path database
if (file_exists('../config/database.php')) {
    include '../config/database.php';
} elseif (file_exists('../../config/database.php')) {
    include '../../config/database.php';
} else {
    echo json_encode(['success' => false, 'message' => 'Database config not found']);
    exit;
}

// 2. Validasi session
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_session']['id'];

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}

// 3. Ambil data transaksi (PERBAIKAN: Izinkan kasir_id IS NULL)
// Tipe data t.kasir_id di database banyak yang NULL untuk data draft/cancel lama
$qTransaksi = mysqli_query($conn, "
    SELECT t.*, p.nama as nama_pelanggan, r.nama_lengkap as nama_reseller 
    FROM transaksi t 
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id 
    LEFT JOIN reseller r ON t.reseller_id = r.id 
    WHERE t.id = $id AND (t.kasir_id = '$user_id' OR t.kasir_id IS NULL)
");

if (!$qTransaksi) {
    echo json_encode(['success' => false, 'message' => 'Query error: ' . mysqli_error($conn)]);
    exit;
}

if (mysqli_num_rows($qTransaksi) == 0) {
    echo json_encode(['success' => false, 'message' => 'Transaksi tidak ditemukan']);
    exit;
}

$transaksi = mysqli_fetch_assoc($qTransaksi);

// 4. Ambil detail item dengan join ke tabel produk untuk mendapatkan nama produk
$qItems = mysqli_query($conn, "
    SELECT td.*, p.nama_produk 
    FROM transaksi_detail td 
    LEFT JOIN produk p ON td.produk_id = p.id 
    WHERE td.transaksi_id = $id
");

if (!$qItems) {
    echo json_encode(['success' => false, 'message' => 'Query error items: ' . mysqli_error($conn)]);
    exit;
}

$items = [];
while ($row = mysqli_fetch_assoc($qItems)) {
    $items[] = $row;
}

// 5. Kembalikan Response
echo json_encode([
    'success' => true,
    'transaksi' => $transaksi,
    'items' => $items
]);