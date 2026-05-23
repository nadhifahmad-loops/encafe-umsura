<?php
session_start();
require_once '../../../config/database.php';

if (!isset($_SESSION['tenant_session'])) { header("Location: ../auth/login.php"); exit; }
$tid = $_SESSION['tenant_session']['id'];
$id = (int)($_GET['id'] ?? 0);

// Cek apakah data penjualan milik tenant ini
$stmt = $conn->prepare("DELETE FROM history_penjualan WHERE id = ? AND tenant_id = ?");
$stmt->bind_param("ii", $id, $tid);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Riwayat penjualan dihapus.'];
} else {
    $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Gagal menghapus data.'];
}

header("Location: ../penjualan.php");
exit;
?>