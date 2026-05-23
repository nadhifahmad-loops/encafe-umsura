<?php
include '../../config/database.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

// Pastikan output berupa JSON
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = isset($_POST['nama_kategori']) ? mysqli_real_escape_string($conn, $_POST['nama_kategori']) : '';

    if (empty($nama)) {
        echo json_encode(['status' => 'error', 'message' => 'Nama kategori tidak boleh kosong']);
        exit;
    }

    $query = "INSERT INTO kategori (nama_kategori) VALUES ('$nama')";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode([
            'status' => 'success',
            'id' => mysqli_insert_id($conn),
            'name' => $nama
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Gagal simpan ke database: ' . mysqli_error($conn)
        ]);
    }
    exit;
}