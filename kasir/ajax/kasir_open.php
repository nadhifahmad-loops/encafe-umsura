<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Sesi berakhir atau tidak memiliki izin.']);
    exit;
}

include __DIR__ . '/../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$user_id    = (int) $_SESSION['user_session']['id'];
$saldo_awal = isset($_POST['saldo_awal']) ? (int) filter_var($_POST['saldo_awal'], FILTER_SANITIZE_NUMBER_INT) : 0;
$catatan    = trim($_POST['catatan'] ?? '');

if ($saldo_awal < 0) {
    echo json_encode(['success' => false, 'message' => 'Saldo awal tidak boleh minus!']);
    exit;
}

// Cek sesi aktif
$stmtCheck = mysqli_prepare($conn,
    "SELECT id FROM kasir_session WHERE user_id = ? AND status = 'buka' LIMIT 1"
);
mysqli_stmt_bind_param($stmtCheck, 'i', $user_id);
mysqli_stmt_execute($stmtCheck);
mysqli_stmt_store_result($stmtCheck);

if (mysqli_stmt_num_rows($stmtCheck) > 0) {
    mysqli_stmt_close($stmtCheck);
    echo json_encode(['success' => false, 'message' => 'Anda masih memiliki sesi kasir yang aktif.']);
    exit;
}
mysqli_stmt_close($stmtCheck);

$tanggal_buka = date('Y-m-d H:i:s');
$status       = 'buka';

// =====================================================================
// BUG FIX: versi lama pakai tipe 'd' (double) untuk saldo_awal bigint
// Sekarang pakai 'i' (integer). Catatan disimpan juga.
// =====================================================================
$stmtInsert = mysqli_prepare($conn,
    "INSERT INTO kasir_session (user_id, saldo_awal, catatan, status, tanggal_buka) VALUES (?, ?, ?, ?, ?)"
);
mysqli_stmt_bind_param($stmtInsert, 'iisss',
    $user_id,
    $saldo_awal,
    $catatan,
    $status,
    $tanggal_buka
);

if (mysqli_stmt_execute($stmtInsert)) {
    $new_session_id = mysqli_stmt_insert_id($stmtInsert);
    mysqli_stmt_close($stmtInsert);

    echo json_encode([
        'success' => true,
        'message' => 'Kasir berhasil dibuka',
        'data'    => [
            'saldo_awal'   => $saldo_awal,
            'tanggal_buka' => $tanggal_buka,
        ]
    ]);
} else {
    $err = mysqli_error($conn);
    mysqli_stmt_close($stmtInsert);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data: ' . $err]);
}
