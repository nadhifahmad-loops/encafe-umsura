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

$id = (int)$_GET['id'];

if ($id > 0) {
    // 1. Ambil info produk dan tenant_id sebelum di-update
    $qInfo = mysqli_query($conn, "
        SELECT p.nama_produk, p.is_aktif, pt.tenant_id 
        FROM produk p 
        LEFT JOIN produk_tenant pt ON p.id = pt.produk_id 
        WHERE p.id = $id
    ");
    
    if (mysqli_num_rows($qInfo) > 0) {
        $info = mysqli_fetch_assoc($qInfo);
        $nama_produk = mysqli_real_escape_string($conn, $info['nama_produk']);
        $tenant_id = $info['tenant_id'];
        
        // Tentukan status baru
        $status_baru = ($info['is_aktif'] == 1) ? 0 : 1;
        
        // 2. Toggle status di tabel utama (produk)
        mysqli_query($conn, "UPDATE produk SET is_aktif = $status_baru WHERE id = $id");

        // 3. Sinkronisasi tabel produk_tenant & Kirim Notifikasi ke Tenant
        if ($status_baru == 1) {
            // -- JIKA DIAKTIFKAN --
            mysqli_query($conn, "UPDATE produk_tenant SET status = 'live' WHERE produk_id = $id");
            $label = 'diaktifkan';
            
            // Kirim notifikasi ke tenant
            if ($tenant_id) {
                $judul_notif = "Produk Diaktifkan";
                $pesan_notif = "Produk Anda yang berjudul \'$nama_produk\' telah diaktifkan kembali oleh Admin dan sekarang tayang (live).";
                mysqli_query($conn, "INSERT INTO notifikasi_tenant (tenant_id, judul, pesan, tipe, is_read) 
                                     VALUES ('$tenant_id', '$judul_notif', '$pesan_notif', 'success', 0)");
            }
        } else {
            // -- JIKA DINONAKTIFKAN --
            mysqli_query($conn, "UPDATE produk_tenant SET status = 'diarsipkan' WHERE produk_id = $id");
            $label = 'dinonaktifkan & diarsipkan';
            
            // Kirim notifikasi ke tenant
            if ($tenant_id) {
                $judul_notif = "Produk Dinonaktifkan";
                $pesan_notif = "Produk Anda yang berjudul \'$nama_produk\' telah dinonaktifkan oleh Admin dan dipindahkan ke arsip.";
                mysqli_query($conn, "INSERT INTO notifikasi_tenant (tenant_id, judul, pesan, tipe, is_read) 
                                     VALUES ('$tenant_id', '$judul_notif', '$pesan_notif', 'warning', 0)");
            }
        }

        // Set Notifikasi Alert untuk Admin
        $_SESSION['alert'] = [
          'type' => 'success',
          'message' => "Produk berhasil $label!"
        ];
        $tipe_log = ($status_baru == 1) ? 'success' : 'warning';
        logActivity($conn, $admin_id, ($status_baru == 1 ? 'Aktifkan Produk' : 'Nonaktifkan Produk'),
            "Produk '$nama_produk' (ID: $id) " . ($status_baru == 1 ? 'diaktifkan' : 'dinonaktifkan') . ".",
            'produk', $id, $tipe_log);
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Produk tidak ditemukan.'];
    }
}

// Kembalikan ke halaman index produk (ambil referer jika ada filter yang sedang aktif)
$redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
header("Location: $redirect");
exit;