<?php
session_start();
header('Content-Type: application/json');

// Pastikan koneksi database benar
include __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Ambil data dari POST
$id = intval($_POST['id'] ?? 0);
$nama = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
$gender = mysqli_real_escape_string($conn, trim($_POST['gender'] ?? ''));
$no_telp = mysqli_real_escape_string($conn, trim($_POST['no_telp'] ?? ''));
$email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
$alamat = mysqli_real_escape_string($conn, trim($_POST['alamat'] ?? ''));
$catatan = mysqli_real_escape_string($conn, trim($_POST['catatan'] ?? ''));

// Validasi input wajib
if (empty($nama)) {
    echo json_encode(['success' => false, 'message' => 'Nama harus diisi']);
    exit;
}

// PERBAIKAN: Cek duplikat nomor telepon (hanya pada pelanggan yang aktif/tidak dihapus)
if (!empty($no_telp)) {
    // Tambahkan AND deleted_at IS NULL agar tidak bentrok dengan data lama yang sudah dihapus
    $qCek = mysqli_query($conn, "SELECT id FROM pelanggan WHERE no_telp = '$no_telp' AND id != $id AND deleted_at IS NULL");
    if (mysqli_num_rows($qCek) > 0) {
        echo json_encode(['success' => false, 'message' => 'Nomor telepon sudah digunakan pelanggan lain']);
        exit;
    }
}

// PERBAIKAN: Cek duplikat email (hanya pada pelanggan yang aktif)
if (!empty($email)) {
    $qCekEmail = mysqli_query($conn, "SELECT id FROM pelanggan WHERE email = '$email' AND id != $id AND deleted_at IS NULL");
    if (mysqli_num_rows($qCekEmail) > 0) {
        echo json_encode(['success' => false, 'message' => 'Email sudah digunakan pelanggan lain']);
        exit;
    }
}

if ($id > 0) {
    // Proses Update
    $query = "UPDATE pelanggan SET
                nama = '$nama',
                gender = " . ($gender !== '' ? "'$gender'" : "NULL") . ",
                no_telp = " . ($no_telp !== '' ? "'$no_telp'" : "NULL") . ",
                email = " . ($email !== '' ? "'$email'" : "NULL") . ",
                alamat = " . ($alamat !== '' ? "'$alamat'" : "NULL") . ",
                catatan = " . ($catatan !== '' ? "'$catatan'" : "NULL") . "
            WHERE id = $id AND deleted_at IS NULL";
    $message = 'Data pelanggan berhasil diperbarui';
} else {
    // Proses Insert Baru
    $query = "INSERT INTO pelanggan (nama, gender, no_telp, email, alamat, catatan) 
              VALUES ('$nama', 
                " . (!empty($gender) ? "'$gender'" : "NULL") . ", 
                " . (!empty($no_telp) ? "'$no_telp'" : "NULL") . ", 
                " . (!empty($email) ? "'$email'" : "NULL") . ", 
                " . (!empty($alamat) ? "'$alamat'" : "NULL") . ", 
                " . (!empty($catatan) ? "'$catatan'" : "NULL") . ")";
    $message = 'Pelanggan baru berhasil ditambahkan';
}

$result = mysqli_query($conn, $query);

if ($result) {
    // Jika $id > 0 berarti update, jika tidak berarti insert baru (ambil ID barunya)
    $pelanggan_id = ($id > 0) ? $id : mysqli_insert_id($conn);
    
    echo json_encode([
        'success' => true, 
        'message' => $message,
        'id'      => $pelanggan_id,
        'nama'    => $nama
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Gagal menyimpan data: ' . mysqli_error($conn)
    ]);
}