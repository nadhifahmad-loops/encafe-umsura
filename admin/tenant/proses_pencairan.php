<?php
session_start();
include '../../config/database.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: daftar-tenant.php");
    exit;
}

$tenant_id  = (int)$_POST['tenant_id'];
$jumlah     = (int)$_POST['jumlah'];
$keterangan = mysqli_real_escape_string($conn, trim($_POST['keterangan']));
$kasir_id   = (int)($_SESSION['user_session']['id'] ?? 0);

// Validasi dasar
if (!$tenant_id || $jumlah <= 0 || empty($keterangan)) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Data tidak valid. Mohon isi semua field.'];
    header("Location: detail.php?id=$tenant_id");
    exit;
}

// Pastikan tenant ada
$qTenant = mysqli_query($conn, "SELECT nama_toko FROM tenant WHERE id = $tenant_id");
$tenant  = mysqli_fetch_assoc($qTenant);
if (!$tenant) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Tenant tidak ditemukan.'];
    header("Location: daftar-tenant.php");
    exit;
}

// Hitung hak tenant (modal produk terjual)
$qHak = mysqli_query($conn, "
    SELECT COALESCE(SUM(p.harga_asli * td.qty), 0) AS hak_tenant
    FROM transaksi t
    JOIN transaksi_detail td ON td.transaksi_id = t.id
    JOIN produk p ON p.id = td.produk_id
    WHERE t.status = 'paid' AND t.tenant_id = $tenant_id
");
$hak_tenant = (int)mysqli_fetch_assoc($qHak)['hak_tenant'];

// Hitung sudah dicairkan (PERBAIKAN: ubah 'pencairan_tenant' menjadi 'pencairan' sesuai ENUM db)
$qCair = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) AS total_cair
    FROM kas
    WHERE jenis = 'keluar' AND sumber = 'pencairan' AND tenant_id = $tenant_id
");
$sudah_dicairkan = (int)mysqli_fetch_assoc($qCair)['total_cair'];
$belum_dicairkan = $hak_tenant - $sudah_dicairkan;

// Validasi: jangan boleh lebih dari yang belum dicairkan
if ($jumlah > $belum_dicairkan) {
    $_SESSION['alert'] = [
        'type'    => 'error',
        'message' => 'Jumlah melebihi dana yang harus diserahkan (Rp ' . number_format($belum_dicairkan, 0, ',', '.') . ')'
    ];
    header("Location: detail.php?id=$tenant_id");
    exit;
}

// Validasi saldo kas mencukupi (opsional tapi lebih aman)
$qSaldo = mysqli_query($conn, "
    SELECT 
        (SELECT COALESCE(SUM(t2.total_harga),0) FROM transaksi t2 WHERE t2.status='paid') +
        (SELECT COALESCE(SUM(k.jumlah),0) FROM kas k WHERE k.jenis='masuk') -
        (SELECT COALESCE(SUM(k.jumlah),0) FROM kas k WHERE k.jenis='keluar')
    AS saldo
");
$saldo_kas = (int)mysqli_fetch_assoc($qSaldo)['saldo'];

if ($jumlah > $saldo_kas) {
    $_SESSION['alert'] = [
        'type'    => 'error',
        'message' => 'Saldo kas tidak mencukupi untuk pencairan ini.'
    ];
    header("Location: detail.php?id=$tenant_id");
    exit;
}

// ============================================================
// INSERT ke tabel KAS
// ============================================================
$kasir_val = $kasir_id ? $kasir_id : 'NULL';
$kategori_kas = 'pencairan_dana'; 

// PERBAIKAN: kolom sumber diubah dari 'pencairan_tenant' ke 'pencairan' agar tidak error ENUM
$query = "
    INSERT INTO kas (kasir_id, jenis, sumber, kategori, jumlah, keterangan, tanggal, tenant_id)
    VALUES ($kasir_val, 'keluar', 'pencairan', '$kategori_kas', $jumlah, '$keterangan', NOW(), $tenant_id)
";

if (mysqli_query($conn, $query)) {
    // 1. SIAPKAN DATA NOTIFIKASI
    $judul_notif = "Pencairan Dana Berhasil";
    $pesan_notif = "Dana sebesar Rp " . number_format($jumlah, 0, ',', '.') . " telah diserahkan. Keterangan: " . $keterangan;
    $tipe_notif  = "success"; // Sesuai dengan CSS di notifikasi.php (success, info, warning, error)

    // 2. QUERY INSERT KE TABEL NOTIFIKASI
    // Pastikan nama kolom sesuai dengan yang ada di database Anda
    $qNotif = "INSERT INTO notifikasi_tenant (tenant_id, tipe, judul, pesan, is_read, tgl_dibuat) 
               VALUES ($tenant_id, '$tipe_notif', '$judul_notif', '$pesan_notif', 0, NOW())";
    
    mysqli_query($conn, $qNotif);

    // Set alert sukses untuk Admin
    $_SESSION['alert'] = [
        'type'    => 'success',
        'message' => 'Dana berhasil diserahkan dan notifikasi telah dikirim ke tenant!'
    ];
} else {
    $_SESSION['alert'] = [
        'type'    => 'error',
        'message' => 'Gagal menyimpan data kas: ' . mysqli_error($conn)
    ];
}

header("Location: detail.php?id=$tenant_id");
exit;
?>