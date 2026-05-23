<?php
session_start();
include '../../config/database.php';
require_once '../includes/log_activity.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$admin_id = getAdminId($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_produk_tenant'])) {
    $id_pt = (int)$_POST['id_produk_tenant'];
    $catatan = $conn->real_escape_string($_POST['catatan_admin']); // Alasan penolakan
    
    // Update status menjadi ditolak
    $query = "UPDATE produk_tenant SET status = 'ditolak', catatan_admin = '$catatan' WHERE id = $id_pt";
    
    if ($conn->query($query)) {
        // Ambil nama produk untuk log
        $pt_q = $conn->query("SELECT nama_produk FROM produk_tenant WHERE id = $id_pt LIMIT 1");
        $pt_row = $pt_q ? $pt_q->fetch_assoc() : null;
        $nama_pt = $pt_row['nama_produk'] ?? "ID $id_pt";
        logActivity($conn, $admin_id, 'Tolak Produk', "Produk '$nama_pt' (produk_tenant ID: $id_pt) ditolak. Alasan: $catatan", 'produk', $id_pt, 'warning');
        $_SESSION['alert'] = ['type' => 'success', 'message' => 'Produk dikembalikan ke tenant untuk diperbaiki.'];
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Gagal menolak produk.'];
    }

    header("Location: verifikasi.php");
    exit;
}
?>