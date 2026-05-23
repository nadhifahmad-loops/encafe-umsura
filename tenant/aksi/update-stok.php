<?php
session_start();
require_once '../../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['tenant_session'])) { 
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit; 
}

$tid = $_SESSION['tenant_session']['id'];
$id = (int)($_POST['id'] ?? 0);
$stok = (int)($_POST['stok'] ?? 0);

if ($stok < 0) {
    echo json_encode(['success' => false, 'message' => 'Stok tidak boleh minus.']); exit;
}

$stmt = $conn->prepare("UPDATE produk_tenant SET stok = ? WHERE id = ? AND tenant_id = ?");
$stmt->bind_param("iii", $stok, $id, $tid);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode(['success' => true, 'message' => 'Stok diperbarui.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal atau tidak ada perubahan.']);
}
?>