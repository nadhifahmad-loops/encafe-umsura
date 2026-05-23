<?php
session_start();
include __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_session'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$id           = $data['transaksi_id'] ?? null;
$bayar        = (int) ($data['uang_diterima'] ?? 0);
$metode       = $data['metode_pembayaran'] ?? 'cash';
$cart         = $data['cart'] ?? [];
$pelanggan_id = $data['pelanggan_id'] ?? null;
$kasir_id     = $_SESSION['user_session']['id'] ?? null;

if (empty($cart)) {
    echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
    exit;
}

mysqli_begin_transaction($conn);

try {
    $total           = 0;
    $final_tenant_id = null;
    $tipe_pembeli    = 'umkm';

    foreach ($cart as $item) {
        if (isset($item['jenis'])) {
            $tipe_pembeli = ($item['jenis'] === 'grosir') ? 'reseller' : 'umkm';
        }
        if (strpos((string) $item['id'], 'custom') === false) {
            $p_id = (int) $item['id'];
            $res  = mysqli_query($conn, "SELECT tenant_id FROM produk WHERE id = '$p_id'");
            if ($res && $row = mysqli_fetch_assoc($res)) {
                $final_tenant_id = $row['tenant_id'];
            }
        }
        $total += $item['qty'] * $item['harga'];
    }

    // Buat transaksi baru jika belum ada
    if (!$id) {
        $no_nota       = 'DRAFT-' . time();
        $sql_pelanggan = $pelanggan_id ? (int) $pelanggan_id : "NULL";
        $sql_tenant    = $final_tenant_id ? (int) $final_tenant_id : "NULL";
        $sql_kasir     = $kasir_id ? (int) $kasir_id : "NULL";

        $q = "INSERT INTO transaksi
                (no_nota, total_harga, bayar, kembalian, metode_bayar,
                 pelanggan_id, tenant_id, kasir_id, status, tipe_pembeli)
              VALUES
                ('$no_nota', '$total', 0, 0, '$metode',
                 $sql_pelanggan, $sql_tenant, $sql_kasir, 'draft', '$tipe_pembeli')";

        if (!mysqli_query($conn, $q)) {
            throw new Exception("Gagal membuat transaksi: " . mysqli_error($conn));
        }
        $id = mysqli_insert_id($conn);
    }

    $q   = mysqli_query($conn, "SELECT no_nota, status FROM transaksi WHERE id = '$id'");
    $trx = mysqli_fetch_assoc($q);

    // Hapus detail lama, ganti dengan cart terbaru
    mysqli_query($conn, "DELETE FROM transaksi_detail WHERE transaksi_id = '$id'");

    foreach ($cart as $c) {
        $sub        = $c['qty'] * $c['harga'];
        $qty_beli   = (int) $c['qty'];
        $jenis_item = mysqli_real_escape_string($conn, $c['jenis'] ?? 'normal');
        $nama_prod  = mysqli_real_escape_string($conn, $c['nama']);
        $is_custom  = strpos((string) $c['id'], 'custom') !== false;
        $produk_id  = $is_custom ? "NULL" : (int) $c['id'];
        $catatan    = isset($c['catatan']) ? "'" . mysqli_real_escape_string($conn, $c['catatan']) . "'" : "NULL";

        // ===== FIX: gunakan $c (bukan $item) untuk baca varian =====
        $varian_id   = !empty($c['varian_id'])   ? (int)$c['varian_id']   : 'NULL';
        $nama_varian = !empty($c['nama_varian'])
                    ? "'" . mysqli_real_escape_string($conn, $c['nama_varian']) . "'"
                    : 'NULL';
        // ===========================================================

        $sqlDetail = "INSERT INTO transaksi_detail
                        (transaksi_id, produk_id, nama_produk, harga, qty, subtotal, catatan, jenis, varian_id, nama_varian)
                      VALUES
                        ('$id', $produk_id, '$nama_prod', '{$c['harga']}', '$qty_beli', '$sub', $catatan, '$jenis_item', $varian_id, $nama_varian)";

        if (!mysqli_query($conn, $sqlDetail)) {
            throw new Exception("Gagal menyimpan detail: " . mysqli_error($conn));
        }

        // Kurangi stok produk (bukan custom)
        if (!$is_custom) {
            $p_id = (int) $c['id'];

            if ($varian_id !== 'NULL') {
                // ===== FIX: Produk dengan VARIAN — kurangi stok di produk_varian =====
                mysqli_query($conn,
                    "UPDATE produk_varian SET stok = stok - $qty_beli
                     WHERE id = $varian_id AND produk_id = $p_id AND stok >= $qty_beli AND is_aktif = 1"
                );
                if (mysqli_affected_rows($conn) <= 0) {
                    throw new Exception("Stok varian '{$c['nama']}' tidak cukup atau tidak ditemukan.");
                }
                // Sinkronkan stok ringkasan di tabel produk utama (opsional: pakai MIN stok varian)
                mysqli_query($conn,
                    "UPDATE produk SET stok = (
                        SELECT COALESCE(SUM(stok), 0) FROM produk_varian
                        WHERE produk_id = $p_id AND is_aktif = 1
                     ) WHERE id = $p_id"
                );
            } else {
                // ===== Produk tanpa varian — kurangi stok di produk & produk_tenant =====
                mysqli_query($conn,
                    "UPDATE produk SET stok = stok - $qty_beli WHERE id = '$p_id' AND stok >= $qty_beli"
                );
                if (mysqli_affected_rows($conn) <= 0) {
                    throw new Exception("Stok utama '{$c['nama']}' tidak cukup.");
                }

                mysqli_query($conn,
                    "UPDATE produk_tenant SET stok = stok - $qty_beli WHERE produk_id = '$p_id' AND stok >= $qty_beli"
                );
                if (mysqli_affected_rows($conn) <= 0) {
                    throw new Exception("Stok tenant untuk '{$c['nama']}' tidak cukup atau data tenant tidak ditemukan.");
                }
            }
        }
    }

    if ($bayar < $total && $metode === 'cash') {
        throw new Exception("Uang yang diterima kurang dari total tagihan.");
    }

    $kembalian      = max(0, $bayar - $total);
    $no_nota_final  = (str_starts_with($trx['no_nota'], 'DRAFT'))
        ? 'NT-' . date('Ymd-His')
        : $trx['no_nota'];
    $sql_tenant_fin = $final_tenant_id ? (int) $final_tenant_id : "NULL";
    $sql_kasir_fin  = $kasir_id ? (int) $kasir_id : "NULL";

    $queryUpdate = "UPDATE transaksi SET
        no_nota      = '$no_nota_final',
        total_harga  = '$total',
        bayar        = '$bayar',
        kembalian    = '$kembalian',
        metode_bayar = '$metode',
        tenant_id    = $sql_tenant_fin,
        kasir_id     = $sql_kasir_fin,
        tipe_pembeli = '$tipe_pembeli',
        status       = 'paid'
        WHERE id = '$id'";

    if (!mysqli_query($conn, $queryUpdate)) {
        throw new Exception("Gagal update transaksi: " . mysqli_error($conn));
    }

    mysqli_commit($conn);

    echo json_encode([
        'success'      => true,
        'transaksi_id' => $id,
        'no_nota'      => $no_nota_final,
        'total'        => $total,
        'bayar'        => $bayar,
        'kembalian'    => $kembalian,
    ]);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
