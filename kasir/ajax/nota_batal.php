<?php
ob_start();
session_start();
include __DIR__ . '/../../config/database.php';
header('Content-Type: application/json; charset=utf-8');
ob_clean();

if (!isset($_SESSION['user_session'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // 1. Dukung pembacaan dari FormData (POST) maupun JSON agar fleksibel
    $transaksi_id = 0;
    $alasan = 'Dibatalkan oleh kasir (Hapus Draft)'; // Default alasan

    if (isset($_POST['id'])) {
        $transaksi_id = (int)$_POST['id'];
    } else {
        $input = file_get_contents('php://input');
        $data  = json_decode($input, true);
        if ($data) {
            $transaksi_id = isset($data['transaksi_id']) ? (int)$data['transaksi_id'] : (isset($data['id']) ? (int)$data['id'] : 0);
            if (!empty($data['alasan'])) {
                $alasan = trim($data['alasan']);
            }
        }
    }

    if ($transaksi_id <= 0) {
        throw new Exception('ID Transaksi tidak valid atau tidak ditemukan');
    }

    // 2. Cek status transaksi
    $stmtCek = mysqli_prepare($conn, "SELECT id, status FROM transaksi WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtCek, 'i', $transaksi_id);
    mysqli_stmt_execute($stmtCek);
    $result = mysqli_stmt_get_result($stmtCek);

    if (mysqli_num_rows($result) === 0) {
        throw new Exception('Transaksi tidak ditemukan');
    }

    $trx = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmtCek);

    if ($trx['status'] === 'paid') {
        throw new Exception('Transaksi yang sudah dibayar tidak dapat dibatalkan dari menu ini');
    }
    
    if ($trx['status'] === 'cancel') {
        throw new Exception('Transaksi sudah dibatalkan sebelumnya');
    }

    // 3. UPDATE status ke 'cancel' (Metode Soft Delete/Audit)
    $stmtUpdate = mysqli_prepare($conn,
        "UPDATE transaksi
         SET status        = 'cancel',
             alasan_cancel = ?,
             canceled_at   = NOW()
         WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmtUpdate, 'si', $alasan, $transaksi_id);

    if (mysqli_stmt_execute($stmtUpdate)) {
        mysqli_stmt_close($stmtUpdate);
        
        // BALASAN HARUS MENGGUNAKAN format 'success' => true
        echo json_encode(['success' => true, 'message' => 'Nota berhasil dibatalkan']);
    } else {
        throw new Exception('Gagal membatalkan nota: ' . mysqli_error($conn));
    }

} catch (Exception $e) {
    // BALASAN ERROR HARUS MENGGUNAKAN format 'success' => false
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
exit;