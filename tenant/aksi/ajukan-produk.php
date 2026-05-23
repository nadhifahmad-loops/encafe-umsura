<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['tenant_session'])) {
    header("Location: ../auth/login.php"); exit;
}

$tid = $_SESSION['tenant_session']['id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Ambil produk jika statusnya DRAFT atau DITOLAK
    $q_prod = $conn->query("SELECT nama_produk, status FROM produk_tenant WHERE id = $id AND tenant_id = $tid AND status IN ('draft', 'ditolak')");
    
    if ($q_prod->num_rows > 0) {
        $p = $q_prod->fetch_assoc();
        $nama_produk_esc = $conn->real_escape_string($p['nama_produk']);
        $status_sblm = $p['status'];
        
        // Update status menjadi pending
        $conn->query("UPDATE produk_tenant SET status = 'pending' WHERE id = $id AND tenant_id = $tid");
        
        // Buat Notifikasi ke Tenant
        $pesan = ($status_sblm == 'ditolak') ? "Produk \"$nama_produk_esc\" telah diajukan ULANG dan sedang ditinjau Admin." : "Produk \"$nama_produk_esc\" sedang ditinjau oleh Admin.";
        $conn->query("INSERT INTO notifikasi_tenant (tenant_id, judul, pesan, tipe) 
                      VALUES ($tid, 'Produk Diajukan', '$pesan', 'info')");
        
        $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Produk berhasil diajukan ke Admin.'];
    } else {
        $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Produk tidak valid atau sudah berstatus Pending/Live.'];
    }
}

header("Location: ../produk.php");
exit;
?>