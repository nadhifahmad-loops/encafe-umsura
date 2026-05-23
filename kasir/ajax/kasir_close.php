<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

include __DIR__ . '/../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$user_id = (int) $_SESSION['user_session']['id'];

// =====================================================================
// BUG FIX: opening.php mengirim 'total_fisik', bukan 'total_uang_fisik'
// Versi lama: intval($_POST['total_uang_fisik'] ?? 0)  ← SALAH (selalu 0)
// =====================================================================
$total_uang_fisik = intval($_POST['total_fisik'] ?? 0);
$selisih          = intval($_POST['selisih'] ?? 0);
$alasan_selisih   = trim($_POST['alasan_selisih'] ?? '');

if ($selisih != 0 && empty($alasan_selisih)) {
    echo json_encode(['success' => false, 'message' => 'Alasan selisih harus diisi']);
    exit;
}

// Cari sesi BUKA milik kasir ini (kapanpun dibukanya — untuk support force-close sesi kemarin)
$stmtCheck = mysqli_prepare($conn,
    "SELECT id FROM kasir_session WHERE user_id = ? AND status = 'buka' ORDER BY tanggal_buka DESC LIMIT 1"
);
mysqli_stmt_bind_param($stmtCheck, 'i', $user_id);
mysqli_stmt_execute($stmtCheck);
mysqli_stmt_bind_result($stmtCheck, $session_id);

if (!mysqli_stmt_fetch($stmtCheck)) {
    mysqli_stmt_close($stmtCheck);
    echo json_encode(['success' => false, 'message' => 'Tidak ada sesi kasir yang aktif']);
    exit;
}
mysqli_stmt_close($stmtCheck);

$tanggal_tutup = date('Y-m-d H:i:s');

$stmtUpdate = mysqli_prepare($conn,
    "UPDATE kasir_session
     SET status           = 'tutup',
         tanggal_tutup    = ?,
         total_uang_fisik = ?,
         selisih          = ?,
         alasan_selisih   = ?,
         updated_at       = NOW()
     WHERE id = ? AND user_id = ? AND status = 'buka'"
);
mysqli_stmt_bind_param($stmtUpdate, 'siisii',
    $tanggal_tutup,
    $total_uang_fisik,
    $selisih,
    $alasan_selisih,
    $session_id,
    $user_id
);

if (mysqli_stmt_execute($stmtUpdate) && mysqli_stmt_affected_rows($stmtUpdate) > 0) {
    mysqli_stmt_close($stmtUpdate);
    echo json_encode([
        'success'  => true,
        'message'  => 'Kasir berhasil ditutup',
        'data'     => [
            'total_uang_fisik' => $total_uang_fisik,
            'selisih'          => $selisih,
            'tanggal_tutup'    => $tanggal_tutup,
        ]
    ]);
} else {
    $err = mysqli_error($conn);
    mysqli_stmt_close($stmtUpdate);
    echo json_encode(['success' => false, 'message' => 'Gagal menutup kasir: ' . $err]);
}
