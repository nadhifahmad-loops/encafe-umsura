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

if (!$id || $type !== 'tenant') {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Data permintaan tidak valid!'];
    header('Location: daftar-tenant.php');
    exit;
}

// ==========================================
// LOGIKA HAPUS TENANT (SMART DELETE)
// ==========================================

// 1. CEK TRANSAKSI: Apakah Tenant ini sudah pernah ada di riwayat kasir?
// (Catatan: Pastikan kolom di tabel transaksi bernama tenant_id)
$cek_transaksi = mysqli_query($conn, "SELECT id FROM transaksi WHERE tenant_id = $id LIMIT 1");

if ($cek_transaksi && mysqli_num_rows($cek_transaksi) > 0) {
    // --- JIKA SUDAH PERNAH TRANSAKSI ---
    $_SESSION['alert'] = [
        'type' => 'warning',
        'message' => 'Tindakan Ditolak! Tenant ini sudah memiliki riwayat transaksi di kasir. Silakan klik tombol Edit lalu nonaktifkan saja statusnya.'
    ];
} else {
    // 2. CEK PRODUK: Apakah Tenant ini masih punya katalog produk?
    // Menggunakan tabel produk_tenant dan kolom tenant_id berdasarkan struktur sistem kamu
    $cek_produk = mysqli_query($conn, "SELECT id FROM produk_tenant WHERE tenant_id = $id LIMIT 1");
    
    if ($cek_produk && mysqli_num_rows($cek_produk) > 0) {
        // --- JIKA MASIH PUNYA PRODUK ---
        $_SESSION['alert'] = [
            'type' => 'warning',
            'message' => 'Tindakan Ditolak! Tenant ini masih memiliki produk yang terdaftar. Hapus semua produknya terlebih dahulu, atau nonaktifkan saja status akunnya.'
        ];
    } else {
        // --- JIKA BERSIH (Belum ada transaksi & Tidak punya produk) ---
        // Aman untuk dihapus permanen (Hard Delete)
        
        // Ambil nama toko sebelum dihapus untuk log
        $nama_toko_q = mysqli_query($conn, "SELECT nama_toko FROM tenant WHERE id = $id LIMIT 1");
        $nama_toko_row = $nama_toko_q ? mysqli_fetch_assoc($nama_toko_q) : null;
        $nama_toko_log = $nama_toko_row['nama_toko'] ?? "ID $id";

        $hapus_tenant = mysqli_query($conn, "DELETE FROM tenant WHERE id = $id");

        if ($hapus_tenant) {
            $_SESSION['alert'] = [
                'type' => 'success', 
                'message' => 'Data Tenant berhasil dihapus permanen dari sistem.'
            ];
            logActivity($conn, $admin_id, 'Hapus Tenant', "Tenant '$nama_toko_log' (ID: $id) dihapus permanen.", 'tenant', $id, 'danger');
        } else {
            $_SESSION['alert'] = [
                'type' => 'error', 
                'message' => 'Database error: Gagal menghapus data Tenant.'
            ];
        }
    }
}

// Alihkan kembali ke halaman daftar tenant
header("Location: daftar-tenant.php");
exit;