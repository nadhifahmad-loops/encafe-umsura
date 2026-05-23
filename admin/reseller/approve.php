<?php
session_start();
include '../../config/database.php';
require_once '../includes/log_activity.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$admin_id = getAdminId($conn);
$id = (int)$_GET['id'];

// update status reseller
mysqli_query($conn, "UPDATE reseller SET status='disetujui' WHERE id=$id");

// ambil data reseller
$r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM reseller WHERE id=$id"));

if(!$r){
  die('Reseller tidak ditemukan');
}

// TOKEN FONNTE
$token = "BhNf8XDR1b5CZGYqjArU";


// pesan WA
$pesan = "Halo {$r['nama_lengkap']} 👋\n\n".
         "Pendaftaran Anda sebagai *RESELLER UMKM Wonosunyo* telah *DISETUJUI* ✅\n\n".
         "Silakan mulai berjualan produk UMKM.\n\n".
         "Terkait info selanjutnya silahkan menghubungi nomor ini.\n\n".
         "Terima kasih 🙏";

// kirim ke fonnte
$curl = curl_init();

curl_setopt_array($curl, array(
  CURLOPT_URL => 'https://api.fonnte.com/send',
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => array(
    'target' => $r['no_hp'],
    'message' => $pesan,
  ),
  CURLOPT_HTTPHEADER => array(
    'Authorization: '.$token
  ),
));

$response = curl_exec($curl);
$error    = curl_error($curl);

curl_close($curl);

if($error){
  die('Gagal kirim WA: '.$error);
}

// redirect
logActivity($conn, $admin_id, 'Approve Reseller', "Reseller '{$r['nama_lengkap']}' (ID: $id) disetujui.", 'reseller', $id, 'success');
header("Location: index.php?status=approved");
exit;
