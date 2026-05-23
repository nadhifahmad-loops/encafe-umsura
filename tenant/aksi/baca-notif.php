<?php
session_start();
require_once '../../config/database.php';

// Pastikan hanya bisa diakses via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['tenant_session'])) {
    http_response_code(403);
    exit;
}

$tid = $_SESSION['tenant_session']['id'];

// Cek apakah aksi adalah "tandai semua"
if (isset($_POST['action']) && $_POST['action'] === 'all') {
    $stmt = $conn->prepare("UPDATE notifikasi_tenant SET is_read = 1 WHERE tenant_id = ? AND is_read = 0");
    $stmt->bind_param("i", $tid);
    $stmt->execute();
    echo json_encode(['success' => true]);
    exit;
}

// Cek apakah aksi adalah klik 1 notifikasi
if (isset($_POST['id'])) {
    $notif_id = (int)$_POST['id'];
    $stmt = $conn->prepare("UPDATE notifikasi_tenant SET is_read = 1 WHERE id = ? AND tenant_id = ?");
    $stmt->bind_param("ii", $notif_id, $tid);
    $stmt->execute();
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false]);
?>