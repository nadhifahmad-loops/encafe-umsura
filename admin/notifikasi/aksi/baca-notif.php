<?php
session_start();

// Mundur 3 folder: aksi -> notifikasi -> admin -> (root) -> config/database.php
include '../../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil ID admin dari POST
    $admin_id = intval($_POST['admin_id'] ?? 0);

    // Jika yang diklik adalah tombol "Tandai Semua Dibaca"
    if (isset($_POST['action']) && $_POST['action'] === 'all') {
        $updateQuery = "UPDATE notifikasi_admin SET is_read = 1 WHERE admin_id = '$admin_id' AND is_read = 0";
        mysqli_query($conn, $updateQuery);
        
        echo json_encode(['success' => true]);
        exit;
    }

    // Jika yang diklik adalah 1 baris notifikasi saja
    if (isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $updateQuery = "UPDATE notifikasi_admin SET is_read = 1 WHERE id = '$id' AND admin_id = '$admin_id'";
        mysqli_query($conn, $updateQuery);
        
        echo json_encode(['success' => true]);
        exit;
    }
}

// Jika request bukan POST
echo json_encode(['success' => false, 'message' => 'Invalid request']);
exit;