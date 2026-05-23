<?php
session_start();
header('Content-Type: application/json');

include '../../config/database.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = intval($data['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}

// Soft delete
$query = mysqli_query($conn, "
    UPDATE pelanggan 
    SET deleted_at = NOW() 
    WHERE id = $id
");

if ($query) {
    echo json_encode([
        'success' => true,
        'message' => 'Pelanggan berhasil dihapus'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menghapus pelanggan'
    ]);
}