<?php
session_start();
header('Content-Type: application/json');
include __DIR__ . '/../../config/database.php';

$isGrosir    = (($_SESSION['jenis_penjualan'] ?? 'normal') === 'grosir');
$kategori_id = $_POST['kategori_id'] ?? '0';

// Build WHERE
$where = "is_aktif = 1";

if ($kategori_id === '0') {
    $where .= " AND kategori_id IS NULL";
} else {
    $where .= " AND kategori_id = " . intval($kategori_id);
}

if ($isGrosir) {
    $where .= " AND bisa_reseller = 1";
}

$query = mysqli_query($conn, "SELECT * FROM produk WHERE $where ORDER BY nama_produk ASC");

$produk = [];
while ($row = mysqli_fetch_assoc($query)) {
    $pakai_harga_reseller = ($isGrosir && (int)($row['harga_reseller'] ?? 0) > 0);
    $has_varian           = (int)($row['has_varian'] ?? 0);

    $harga_aktif = $pakai_harga_reseller
        ? (int)$row['harga_reseller']
        : (int)$row['harga_jual'];

    // ─── PERBAIKAN: ambil range harga varian & sinkronkan harga_aktif ───
    $harga_min = $harga_aktif;
    $harga_max = $harga_aktif;

    if ($has_varian) {
        $p_id   = (int)$row['id'];
        $qRange = mysqli_query($conn,
            "SELECT MIN(harga_jual) AS min_h, MAX(harga_jual) AS max_h
             FROM produk_varian
             WHERE produk_id = $p_id AND is_aktif = 1"
        );
        if ($qRange && $rRange = mysqli_fetch_assoc($qRange)) {
            if ($rRange['min_h'] !== null) {
                // Jika grosir, terapkan perbandingan harga_reseller per varian
                if ($isGrosir) {
                    $qGrosir = mysqli_query($conn,
                        "SELECT MIN(LEAST(harga_jual, COALESCE(harga_reseller, harga_jual))) AS min_h,
                                MAX(LEAST(harga_jual, COALESCE(harga_reseller, harga_jual))) AS max_h
                         FROM produk_varian
                         WHERE produk_id = $p_id AND is_aktif = 1"
                    );
                    if ($qGrosir && $rGrosir = mysqli_fetch_assoc($qGrosir)) {
                        $harga_min = (int)$rGrosir['min_h'];
                        $harga_max = (int)$rGrosir['max_h'];
                    }
                } else {
                    $harga_min = (int)$rRange['min_h'];
                    $harga_max = (int)$rRange['max_h'];
                }
                // harga_aktif untuk varian = harga terendah
                $harga_aktif = $harga_min;
            }
        }
    }
    // ────────────────────────────────────────────────────────────────────

    $row['pakai_harga_reseller'] = $pakai_harga_reseller;
    $row['harga_aktif']          = $harga_aktif;
    $row['harga_min']            = $harga_min;   // ← BARU
    $row['harga_max']            = $harga_max;   // ← BARU
    $row['stok']                 = (int)$row['stok'];
    // foto sudah ikut karena SELECT * ← pastikan kolom foto ada di tabel produk

    $produk[] = $row;
}

echo json_encode($produk);
exit;
