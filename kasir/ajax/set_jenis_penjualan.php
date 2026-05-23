<?php
session_start();

include __DIR__ . '/../../config/database.php';

if (isset($_POST['jenis'])) {
    $_SESSION['jenis_penjualan'] = $_POST['jenis'];
}


echo json_encode(['status' => 'ok']);