<?php
session_start();
header('Content-Type: application/json');
include __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_session'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID reseller tidak valid']);
    exit;
}

// =====================================================================
// BUG FIX: versi lama SELECT 'nama' tapi field di tabel reseller adalah
// 'nama_lengkap' (konsisten dengan get_reseller.php, nota_bayar.php, dll)
// Juga ditambahkan JSON response agar JS bisa cek sukses/gagal
// =====================================================================
$stmt = mysqli_prepare($conn, "SELECT id, nama_lengkap FROM reseller WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$r = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$r) {
    echo json_encode(['success' => false, 'message' => 'Reseller tidak ditemukan']);
    exit;
}

$_SESSION['reseller_aktif'] = [
    'id'   => (int) $r['id'],
    'nama' => $r['nama_lengkap'],
];

echo json_encode([
    'success' => true,
    'message' => 'Reseller dipilih',
    'data'    => $_SESSION['reseller_aktif'],
]);
