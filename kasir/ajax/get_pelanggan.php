<?php
// Pastikan tidak ada spasi atau baris kosong sebelum tag <?php di atas

// Bersihkan output buffer untuk mencegah karakter tidak diinginkan keluar
ob_clean(); 
header('Content-Type: application/json');

session_start();
include __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Gunakan intval untuk keamanan dari SQL Injection
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}

// Pastikan data yang diambil belum dihapus (deleted_at IS NULL)
$qPelanggan = mysqli_query($conn, "SELECT * FROM pelanggan WHERE id = $id AND deleted_at IS NULL");

if (!$qPelanggan || mysqli_num_rows($qPelanggan) == 0) {
    echo json_encode(['success' => false, 'message' => 'Pelanggan tidak ditemukan']);
    exit;
}

$pelanggan = mysqli_fetch_assoc($qPelanggan);
echo json_encode(['success' => true, 'pelanggan' => $pelanggan]);
exit; // Pastikan eksekusi berhenti di sini