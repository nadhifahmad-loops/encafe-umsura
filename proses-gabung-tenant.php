<?php
session_start();
include 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $nama      = trim($_POST['nama']);
    $wa        = trim($_POST['wa']);
    $nama_toko = trim($_POST['nama_toko']);
    $alamat    = trim($_POST['alamat_usaha']);
    $lat       = isset($_POST['lat']) ? floatval($_POST['lat']) : null;
    $lng       = isset($_POST['lng']) ? floatval($_POST['lng']) : null;

    if (empty($nama) || empty($wa) || empty($nama_toko) || empty($alamat) || empty($lat) || empty($lng)) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Semua field termasuk lokasi wajib diisi!'];
        header("Location: gabung-tenant.php");
        exit();
    }

    // Insert ke tabel tenant (status otomatis 'pending', is_aktif otomatis 0)
    $stmt = $conn->prepare("
        INSERT INTO tenant 
        (nama_pemilik, nomor_wa, nama_toko, alamat_usaha, latitude, longitude, status, is_aktif) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', 0)
    ");

    $stmt->bind_param("ssssdd", $nama, $wa, $nama_toko, $alamat, $lat, $lng);

    if ($stmt->execute()) {
        $_SESSION['alert'] = ['type' => 'success', 'message' => 'Pendaftaran berhasil! Tunggu konfirmasi admin 🚀'];
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Database error: ' . $stmt->error];
    }

    header("Location: gabung-tenant.php");
    exit();
} else {
    header("Location: gabung-tenant.php");
    exit();
}