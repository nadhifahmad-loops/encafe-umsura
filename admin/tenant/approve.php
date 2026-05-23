<?php
session_start();
include '../../config/database.php';
require_once '../includes/log_activity.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$admin_id = getAdminId($conn);
$id = (int)$_GET['id'];

// 1. Ambil data tenant
$query_tenant = mysqli_query($conn, "SELECT * FROM tenant WHERE id = $id");
$t = mysqli_fetch_assoc($query_tenant);

if (!$t) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Data pendaftaran tidak ditemukan!'];
    header("Location: index.php"); exit;
}

if ($t['status'] !== 'pending') {
    $_SESSION['alert'] = ['type' => 'warning', 'message' => 'Tenant ini sudah diproses sebelumnya.'];
    header("Location: index.php"); exit;
}

// 2. Generate Username & Password Tenant
$username_base = strtolower(preg_replace('/[^a-z0-9]/', '', strtolower($t['nama_toko'])));
$username_base = substr($username_base, 0, 12);
$suffix = rand(100, 999);
$username = $username_base . $suffix;

$check = mysqli_query($conn, "SELECT id FROM tenant_akun WHERE username='$username'");
while (mysqli_fetch_assoc($check)) {
    $suffix = rand(100, 999);
    $username = $username_base . $suffix;
    $check = mysqli_query($conn, "SELECT id FROM tenant_akun WHERE username='$username'");
}

$chars    = 'abcdefghjkmnpqrstuvwxyz23456789';
$password = '';
for ($i = 0; $i < 8; $i++) $password .= $chars[random_int(0, strlen($chars) - 1)];
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Simpan akun tenant
mysqli_query($conn, "INSERT INTO tenant_akun (tenant_id, username, password) VALUES ($id, '$username', '$password_hash')");

// 3. UBAH STATUS DI TABEL TENANT MENJADI DISETUJUI & AKTIF
mysqli_query($conn, "UPDATE tenant SET status='disetujui', is_aktif=1, tgl_verifikasi=NOW() WHERE id=$id");

// 4. Kirim WA via Fonnte
$token       = "BhNf8XDR1b5CZGYqjArU"; 
$login_url   = (defined('BASE_URL') ? BASE_URL : 'https://umkmwonosunyo.desa.id/') . 'tenant/auth/login.php';
$kontak      = $t['nomor_wa'];

$pesan = "Halo *{$t['nama_pemilik']}* 👋\n\n" .
         "Selamat! Pendaftaran toko *{$t['nama_toko']}* telah *DISETUJUI* oleh Admin ✅\n\n" .
         "━━━━━━━━━━━━━━━━━━━━\n" .
         "🔐 *DATA LOGIN DASHBOARD TENANT*\n" .
         "━━━━━━━━━━━━━━━━━━━━\n" .
         "🌐 Link Login:\n{$login_url}\n\n" .
         "👤 Username : *{$username}*\n" .
         "🔑 Password : *{$password}*\n" .
         "━━━━━━━━━━━━━━━━━━━━\n\n" .
         "⚠️ *Simpan data login ini baik-baik!*\n\n" .
         "Terima kasih telah bergabung 🙏\n" .
         "_Tim Admin ENCAFE UMSURA_";

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL            => 'https://api.fonnte.com/send',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => ['target' => $kontak, 'message' => $pesan],
    CURLOPT_HTTPHEADER     => ['Authorization: ' . $token],
]);
curl_exec($curl);
curl_close($curl);

$_SESSION['alert'] = ['type' => 'success', 'message' => "Tenant disetujui! Akun login ($username) berhasil dikirim via WhatsApp."];
logActivity($conn, $admin_id, 'Approve Tenant', "Tenant '{$t['nama_toko']}' (ID: $id) disetujui. Akun: $username dikirim via WA.", 'tenant', $id, 'success');
header("Location: index.php?status=disetujui");
exit;