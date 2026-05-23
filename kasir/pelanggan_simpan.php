<?php
include '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

if(empty($data['id'])){
  mysqli_query($conn,"
  INSERT INTO pelanggan
  (nama, gender, email, no_telp, alamat, catatan)
  VALUES
  ('{$data['nama']}', '{$data['gender']}', '{$data['email']}', '{$data['no_telp']}', '{$data['alamat']}', '{$data['catatan']}')
  ");
  $id = mysqli_insert_id($conn);
} else {
  mysqli_query($conn,"
  UPDATE pelanggan SET
    nama='{$data['nama']}',
    gender='{$data['gender']}',
    email='{$data['email']}',
    no_telp='{$data['no_telp']}',
    alamat='{$data['alamat']}',
    catatan='{$data['catatan']}'
  WHERE id={$data['id']}
  ");
  $id = $data['id'];
}

echo json_encode(['id'=>$id]);
