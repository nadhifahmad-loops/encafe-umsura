<?php
// Sesuaikan path database jika berbeda
include '../../config/database.php'; 

// Tangkap ID yang dikirim dari JavaScript
if (isset($_POST['tenant_id'])) {
    // Amankan input angka
    $tid = (int)$_POST['tenant_id']; 

    // Update notifikasi
    $query = $conn->query("UPDATE notifikasi_tenant SET is_read = 1 WHERE tenant_id = $tid AND is_read = 0");

    if ($query) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'pesan' => 'Error DB: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'pesan' => 'Tenant ID tidak diterima oleh sistem.']);
}
?>