<?php
session_start();
require_once '../../../config/database.php';

if (!isset($_SESSION['tenant_session'])) { header("Location: ../auth/login.php"); exit; }
$tid = $_SESSION['tenant_session']['id'];
$id = (int)($_GET['id'] ?? 0);

// Gunakan ID tenant agar tidak bisa hapus notif orang lain
$stmt = $conn->prepare("DELETE FROM notifikasi_tenant WHERE id = ? AND tenant_id = ?");
$stmt->bind_param("ii", $id, $tid);
$stmt->execute();

$_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Notifikasi dihapus.'];
header("Location: ../notifikasi.php");
exit;
?>