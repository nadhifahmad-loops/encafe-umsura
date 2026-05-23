<?php
session_start();
header('Content-Type: application/json');
include __DIR__ . '/../../config/database.php';

// =====================================================================
// FIX: versi lama tidak ada auth check sama sekali — siapapun bisa akses
// =====================================================================
if (!isset($_SESSION['user_session'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Unauthorized']);
    exit;
}

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'msg' => 'ID tidak valid']);
    exit;
}

$stmt = mysqli_prepare($conn,
    "UPDATE transaksi SET status = 'active' WHERE id = ? AND status IN ('draft')"
);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected > 0) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'msg' => 'Nota tidak ditemukan atau sudah tidak berstatus draft']);
}
