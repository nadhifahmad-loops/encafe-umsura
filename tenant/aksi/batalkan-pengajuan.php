<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['tenant_session'])) {
    header("Location: ../auth/login.php"); exit;
}

$tid = $_SESSION['tenant_session']['id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // 1. Pastikan produk berstatus PENDING atau LIVE. 
    // Ambil juga produk_id (ID di tabel kasir) untuk dihapus nanti jika statusnya Live.
    $q_prod = $conn->query("SELECT nama_produk, status, produk_id FROM produk_tenant WHERE id = $id AND tenant_id = $tid AND status IN ('pending', 'live')");
    
    if ($q_prod->num_rows > 0) {
        $row = $q_prod->fetch_assoc();
        $nama_produk_esc = $conn->real_escape_string($row['nama_produk']);
        $status_sebelumnya = $row['status'];
        $produk_id_kasir = (int)$row['produk_id'];
        
        // 2. Update status produk tenant dikembalikan ke 'draft'
        $conn->query("UPDATE produk_tenant SET status = 'draft' WHERE id = $id AND tenant_id = $tid");
        
        // 3. JIKA SEBELUMNYA LIVE: Eksekusi penghapusan dari layar Kasir!
        if ($status_sebelumnya == 'live' && $produk_id_kasir > 0) {
            // PERBAIKAN: Gunakan tenant_id untuk memastikan tenant hanya menghapus miliknya sendiri
            $conn->query("DELETE FROM produk WHERE id = $produk_id_kasir AND tenant_id = $tid");
            
            $conn->query("UPDATE produk_tenant SET produk_id = NULL WHERE id = $id AND tenant_id = $tid");
        }
        
        // 4. Pesan notifikasi menyesuaikan kondisi (Live vs Pending)
        $judul_notif = ($status_sebelumnya == 'live') ? 'Produk Ditarik' : 'Pengajuan Dibatalkan';
        $pesan_notif = ($status_sebelumnya == 'live') ? "Produk \"$nama_produk_esc\" telah ditarik dari kasir dan kembali menjadi draft." : "Pengajuan produk \"$nama_produk_esc\" ditarik kembali menjadi draft.";
        
        // Simpan Notifikasi ke Database
        $conn->query("INSERT INTO notifikasi_tenant (tenant_id, judul, pesan, tipe) 
                      VALUES ($tid, '$judul_notif', '$pesan_notif', 'warning')");
        
        // 5. Pesan Alert Popup untuk Tenant
        $msg_alert = ($status_sebelumnya == 'live') ? 'Produk berhasil ditarik dari kasir (Unpublish).' : 'Pengajuan dibatalkan, produk kembali menjadi Draft.';
        $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => $msg_alert];

    } else {
        $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Produk ini tidak valid untuk ditarik.'];
    }
}

header("Location: ../produk.php");
exit;
?>