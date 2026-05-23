<?php
// Tambahkan 2 baris ini sebelum session_start() - sama persis seperti login.php
ini_set('session.gc_maxlifetime', 86400);
session_set_cookie_params(86400);
session_start();

include __DIR__ . '/../../config/database.php';
header('Content-Type: application/json; charset=utf-8');

// Tambah debug session sementara
if (!isset($_SESSION['user_session']['id'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'DEBUG: Session kosong. Isi session: ' . json_encode($_SESSION)
    ]);
    exit;
}

// BACA id kasir yang sedang login
$user_id = $_SESSION['user_session']['id'];

// Tangkap data dari form 
$pass_lama = $_POST['password_lama'] ?? '';
$pass_baru = $_POST['password_baru'] ?? '';
$pass_konfirm = $_POST['password_konfirmasi'] ?? '';

// 1. Validasi Input Kosong
if (empty($pass_lama) || empty($pass_baru) || empty($pass_konfirm)) {
    echo json_encode(['success' => false, 'message' => 'Semua kolom password harus diisi.']);
    exit;
}

// 2. Validasi Kecocokan Password Baru
if ($pass_baru !== $pass_konfirm) {
    echo json_encode(['success' => false, 'message' => 'Password baru dan konfirmasi tidak cocok.']);
    exit;
}

// 3. Ambil password lama dari database (TABEL 'admin')
$query = "SELECT password FROM admin WHERE id = ?"; 
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Data pengguna tidak ditemukan.']);
    exit;
}

// 4. VERIFIKASI PASSWORD LAMA (Membaca Hash dari database)
if (!password_verify($pass_lama, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Password lama yang Anda masukkan salah.']);
    exit;
}

// 5. HASH PASSWORD BARU (Bikin jadi acak dan aman)
$hashed_password_baru = password_hash($pass_baru, PASSWORD_DEFAULT);

// 6. UPDATE KE DATABASE (TABEL 'admin' sekalian update kolom 'updated_at')
$update_query = "UPDATE admin SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
$update_stmt = mysqli_prepare($conn, $update_query);
mysqli_stmt_bind_param($update_stmt, "si", $hashed_password_baru, $user_id);

if (mysqli_stmt_execute($update_stmt)) {
    echo json_encode(['success' => true, 'message' => 'Password berhasil diperbarui!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal mengupdate database: ' . mysqli_error($conn)]);
}

mysqli_stmt_close($stmt);
mysqli_stmt_close($update_stmt);
?>