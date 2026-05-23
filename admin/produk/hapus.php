<?php
session_start();
include '../../config/database.php';
require_once '../includes/log_activity.php';

// Proteksi Admin
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$admin_id = getAdminId($conn);

$type = $_GET['type'] ?? '';
$id   = (int)($_GET['id'] ?? 0);

if(!$id || !$type){
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Data tidak valid'];
    header('Location: index.php');
    exit;
}

// ==========================================
// LOGIKA HAPUS PRODUK (DENGAN PENGAMAN)
// ==========================================
if($type === 'produk'){
    $redirect = 'index.php';
    
    // 1. Ambil data produk untuk dicek statusnya (UBAH umkm_id menjadi tenant_id)
    $get_prod = mysqli_query($conn, "SELECT nama_produk, tenant_id, foto, foto_lain, is_aktif FROM produk WHERE id=$id");
    
    if ($prod_data = mysqli_fetch_assoc($get_prod)) {
        
        // 2. CEK STATUS: Tolak jika produk masih AKTIF
        if ($prod_data['is_aktif'] == 1) {
            $_SESSION['alert'] = [
                'type' => 'warning', 
                'message' => 'Tindakan Ditolak! Produk yang sedang "Aktif" tidak boleh dihapus. Silakan nonaktifkan (klik ikon mata) terlebih dahulu.'
            ];
        } else {
            // --- JIKA SUDAH NONAKTIF (Aman dihapus) ---
            $nama_p = mysqli_real_escape_string($conn, $prod_data['nama_produk']);
            $tenant_id = (int)$prod_data['tenant_id']; // UBAH DISINI
            $foto = $prod_data['foto'];
            $foto_lain = json_decode($prod_data['foto_lain'], true);
            
            // Hapus File Fisik di Server
            if (!empty($foto) && file_exists('../../assets/img/produk/' . $foto)) {
                unlink('../../assets/img/produk/' . $foto);
            }
            if (is_array($foto_lain)) {
                foreach ($foto_lain as $g) {
                    if (!empty($g) && file_exists('../../assets/img/produk/' . $g)) {
                        unlink('../../assets/img/produk/' . $g);
                    }
                }
            }

            // Hapus dari tabel produk_tenant 
            mysqli_query($conn, "DELETE FROM produk_tenant WHERE produk_id = $id");

            // Hapus Permanen dari tabel utama 'produk'
            if (mysqli_query($conn, "DELETE FROM produk WHERE id = $id")) {
                
                // Kirim Notifikasi ke Tenant (Gunakan $tenant_id)
                if ($tenant_id > 0) {
                    $pesan = "Produk Anda yang berjudul \'$nama_p\' telah dihapus permanen oleh Admin.";
                    mysqli_query($conn, "INSERT INTO notifikasi_tenant (tenant_id, tipe, judul, pesan, is_read) 
                                         VALUES ($tenant_id, 'error', 'Produk Dihapus', '$pesan', 0)");
                }

                $_SESSION['alert'] = ['type' => 'success', 'message' => 'Produk Nonaktif berhasil dihapus permanen.'];
                logActivity($conn, $admin_id, 'Hapus Produk', "Produk '$nama_p' (ID: $id) dihapus permanen.", 'produk', $id, 'danger');
            } else {
                $_SESSION['alert'] = ['type' => 'error', 'message' => 'Database error: Gagal menghapus produk.'];
            }
        }
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Produk tidak ditemukan di database.'];
    }

// ==========================================
// LOGIKA HAPUS UMKM / TENANT
// ==========================================
} elseif($type === 'umkm'){ // Atau bisa diganti 'tenant' tergantung link dari view-nya
    $redirect = '../tenant/daftar_umkm.php'; 
    
    // Saya asumsikan nama tabelnya sudah menjadi 'tenant', bukan 'umkm'
    $sql = "DELETE FROM tenant WHERE id=$id"; 
    if(mysqli_query($conn, $sql)){
        $_SESSION['alert'] = ['type' => 'success', 'message' => 'Toko / Tenant berhasil dihapus permanen.'];
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Gagal menghapus Toko / Tenant.'];
    }

} else {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Tipe penghapusan tidak dikenali.'];
    $redirect = 'index.php';
}

// Redirect cerdas
$url_kembali = $_SERVER['HTTP_REFERER'] ?? $redirect;
header("Location: $url_kembali");
exit;
?>