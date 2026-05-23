<?php
session_start();
include __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if(!$data){
        throw new Exception('Data JSON tidak valid');
    }

    $nama_nota = trim($data['keterangan'] ?? '');
    $pelanggan_id = $data['pelanggan_id'] ?? null;
    $cart = $data['cart'] ?? [];
    
    $kasir_id = $_SESSION['user_session']['id'] ?? null;

    if($nama_nota === '' || empty($cart)){
      echo json_encode(['success' => false, 'message' => 'Keranjang kosong atau nama draft tidak diisi']);
      exit;
    }

    $total = 0;
    $final_tenant_id = null;
    $tipe_pembeli = 'umkm'; // Biarkan default enum tabel

    // Hitung total dan identifikasi tenant
    foreach($cart as $item){
        if (isset($item['jenis'])) {
            $tipe_pembeli = ($item['jenis'] === 'grosir') ? 'reseller' : 'umkm';
        }
        
        // PASTIKAN ID di-cast ke (string) agar strpos tidak error di PHP 8
        if (strpos((string)$item['id'], 'custom') === false) {
            $p_id = (int)$item['id'];
            // Ambil tenant_id dari tabel produk
            $res_tenant = mysqli_query($conn, "SELECT tenant_id FROM produk WHERE id = '$p_id'");
            if($res_tenant && $row_tenant = mysqli_fetch_assoc($res_tenant)) {
                $final_tenant_id = $row_tenant['tenant_id'];
            }
        }
        $total += $item['qty'] * $item['harga'];
    }

    $no_nota = 'DRAFT-' . date('YmdHis');
    
    $sql_pelanggan = $pelanggan_id ? (int)$pelanggan_id : "NULL";
    $sql_kasir = $kasir_id ? (int)$kasir_id : "NULL";
    $sql_tenant = $final_tenant_id ? (int)$final_tenant_id : "NULL";

    /* INSERT TRANSAKSI DRAFT DENGAN DATA LENGKAP */
    $sql_insert = "
      INSERT INTO transaksi
      (no_nota, total_harga, bayar, kembalian, pelanggan_id, nama_nota, status, kasir_id, tenant_id, tipe_pembeli)
      VALUES 
      ('$no_nota', $total, 0, 0, $sql_pelanggan, '" . mysqli_real_escape_string($conn, $nama_nota) . "', 'draft', $sql_kasir, $sql_tenant, '$tipe_pembeli')
    ";

    if(!mysqli_query($conn, $sql_insert)){
        throw new Exception('Gagal menyimpan draft utama: ' . mysqli_error($conn));
    }

    $transaksi_id = mysqli_insert_id($conn);
    
    if(!$transaksi_id){
        throw new Exception('Gagal mendapatkan ID draft');
    }

    /* INSERT DETAIL ITEM */
    foreach ($cart as $item) {
        $sub = $item['qty'] * $item['harga'];

        $is_custom  = (strpos((string)$item['id'], 'custom') !== false);
        $produk_id  = $is_custom ? "NULL" : (int)$item['id'];

        $jenis      = mysqli_real_escape_string($conn, $item['jenis']    ?? 'normal');
        $nama       = mysqli_real_escape_string($conn, $item['nama']);
        $catatan    = mysqli_real_escape_string($conn, $item['catatan']  ?? '');
        $harga      = (int)$item['harga'];
        $qty        = (int)$item['qty'];

        // ===== VARIAN: ambil varian_id dan nama_varian =====
        $varian_id   = !empty($item['varian_id'])   ? (int)$item['varian_id']                            : 'NULL';
        $nama_varian = !empty($item['nama_varian'])
                    ? "'" . mysqli_real_escape_string($conn, $item['nama_varian']) . "'"
                    : 'NULL';
        // ====================================================

        $sql = "
            INSERT INTO transaksi_detail
            (transaksi_id, produk_id, nama_produk, harga, qty, subtotal, catatan, jenis, varian_id, nama_varian)
            VALUES
            ($transaksi_id, $produk_id, '$nama', $harga, $qty, $sub, '$catatan', '$jenis', $varian_id, $nama_varian)
        ";

        if (!mysqli_query($conn, $sql)) {
            throw new Exception('Gagal menyimpan detail draft: ' . mysqli_error($conn));
        }
    }

    echo json_encode([
        'success' => true, 
        'transaksi_id' => $transaksi_id
    ]);

} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}