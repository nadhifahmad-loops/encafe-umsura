<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_session'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang']);
    exit;
}

include __DIR__ . '/../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$kasir_id   = (int) $_SESSION['user_session']['id'];
$jenis      = trim($_POST['jenis'] ?? '');
$jumlah     = (float) ($_POST['jumlah'] ?? 0);
$keterangan = trim($_POST['keterangan'] ?? '');
$kategori   = trim($_POST['kategori'] ?? 'Umum');
$tanggal    = !empty($_POST['tanggal_input']) ? $_POST['tanggal_input'] : date('Y-m-d H:i:s');
$foto_name  = null;

// Logika Upload Foto
if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
    $target_dir = "../../assets/img/kas/";
    $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
    $foto_name = "KAS_" . time() . "_" . rand(100, 999) . "." . $ext;
    move_uploaded_file($_FILES['foto']['tmp_name'], $target_dir . $foto_name);
}

// Query Insert (Ditambah kolom kategori & foto)[cite: 9]
$stmtInsert = mysqli_prepare($conn,
    "INSERT INTO kas (kasir_id, jenis, sumber, jumlah, keterangan, kategori, foto, tanggal)
     VALUES (?, ?, 'manual', ?, ?, ?, ?, ?)"
);

mysqli_stmt_bind_param($stmtInsert, 'isdssss',
    $kasir_id, $jenis, $jumlah, $keterangan, $kategori, $foto_name, $tanggal
);

if (mysqli_stmt_execute($stmtInsert)) {
    echo json_encode(['success' => true, 'message' => 'Kas ' . $jenis . ' berhasil disimpan']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal: ' . mysqli_error($conn)]);
}