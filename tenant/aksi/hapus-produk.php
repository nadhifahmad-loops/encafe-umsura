<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['tenant_session'])) { 
    header("Location: ../auth/login.php"); 
    exit; 
}

$tid = $_SESSION['tenant_session']['id'];
$id = (int)($_GET['id'] ?? 0);

// 1. Pastikan produk ini milik tenant dan statusnya BUKAN live/pending (untuk keamanan ganda)
$cek = $conn->query("SELECT * FROM produk_tenant WHERE id = $id AND tenant_id = $tid AND status IN ('draft', 'ditolak')");

if ($cek->num_rows > 0) {
    $p = $cek->fetch_assoc();
    
    // 2. Gunakan path relatif agar lebih fleksibel di hosting mana pun
    $upload_dir = '../../assets/img/produk/'; 

    // 3. Hapus foto fisik dari folder jika ada
    $files_to_delete = ['foto_utama', 'foto_2', 'foto_3'];
    foreach ($files_to_delete as $f) {
        if (!empty($p[$f])) {
            $full_path = $upload_dir . $p[$f];
            if (file_exists($full_path)) {
                unlink($full_path);
            }
        }
    }

    // 4. Hapus data dari database
    $stmt = $conn->prepare("DELETE FROM produk_tenant WHERE id = ? AND tenant_id = ?");
    $stmt->bind_param("ii", $id, $tid);
    
    if ($stmt->execute()) {
        $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Produk berhasil dihapus secara permanen.'];
    } else {
        $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Gagal menghapus data dari database.'];
    }

} else {
    $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Produk tidak ditemukan atau tidak boleh dihapus.'];
}

header("Location: ../produk.php");
exit;