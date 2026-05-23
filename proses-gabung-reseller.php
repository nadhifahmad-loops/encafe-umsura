<?php
session_start();
include 'config/database.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  header('Location: gabung-reseller.php');
  exit;
}

$nama   = trim($_POST['nama']);
$wa     = preg_replace('/[^0-9]/','',$_POST['wa']);
$alamat = trim($_POST['alamat']);
$npwp   = trim($_POST['npwp']);
$ktp    = preg_replace('/[^0-9]/','',$_POST['ktp']);
$produk = $_POST['produk'] ?? [];

if($nama=='' || $wa=='' || $alamat=='' || $npwp=='' || $ktp=='' || empty($produk)){
  $_SESSION['alert'] = [
    'type' => 'error',
    'message' => 'Data wajib belum lengkap'
  ];
  header('Location: gabung-reseller.php#form-wrapper');
  exit;
}

/* Cek duplikat */
$cek = mysqli_query($conn,"
  SELECT id FROM reseller WHERE no_hp='$wa' OR no_ktp='$ktp'
");
if(mysqli_num_rows($cek) > 0){
  $_SESSION['alert'] = [
    'type' => 'error',
    'message' => 'Nomor WA atau KTP sudah terdaftar'
  ];
  header('Location: gabung-reseller.php#form-wrapper');
  exit;
}

/* Upload KTP */
$foto_ktp = null;
if(!empty($_FILES['foto_ktp']['name'])){
  $ext = pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION);
  $foto_ktp = 'ktp_'.time().'.'.$ext;
  move_uploaded_file($_FILES['foto_ktp']['tmp_name'], 'assets/img/ktp/'.$foto_ktp);
}

/* Insert reseller */
mysqli_query($conn,"
  INSERT INTO reseller
  (nama_lengkap,no_hp,alamat,npwp,no_ktp,foto_ktp,status,created_at)
  VALUES
  ('$nama','$wa','$alamat','$npwp','$ktp','$foto_ktp','pending',NOW())
");

$reseller_id = mysqli_insert_id($conn);

/* Insert produk reseller */
foreach($produk as $pid){
  $pid = (int)$pid;
  mysqli_query($conn,"
    INSERT INTO reseller_produk (reseller_id, produk_id)
    VALUES ($reseller_id, $pid)
  ");
}

/* SUCCESS */
$_SESSION['alert'] = [
  'type' => 'success',
  'message' => 'Pendaftaran berhasil. Menunggu persetujuan admin.'
];

header('Location: gabung-reseller.php#form-wrapper');
exit;
