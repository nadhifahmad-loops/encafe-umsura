<?php
// ============================================================
// FILE: kasir/ajax/produk_by_kategori.php  (FIXED v2)
// - Tambah foto produk dengan onerror fallback
// - Tambah range harga varian (Rp X.xxx – Y.yyy)
// - Gunakan langsungTambahKeCart (bukan openDetail)
// ============================================================
session_start();
include __DIR__ . '/../../config/database.php';

$kategori_id     = $_GET['kategori_id'] ?? '';
$jenis_penjualan = $_SESSION['jenis_penjualan'] ?? 'normal';
$isGrosir        = ($jenis_penjualan === 'grosir');

$where = "is_aktif = 1";

if ($kategori_id === '0') {
    $where .= " AND kategori_id IS NULL";
} else {
    $where .= " AND kategori_id = " . intval($kategori_id);
}

if ($isGrosir) {
    $where .= " AND bisa_reseller = 1";
}

$q = mysqli_query($conn, "SELECT * FROM produk WHERE $where ORDER BY nama_produk ASC");

if (mysqli_num_rows($q) > 0):
while ($p = mysqli_fetch_assoc($q)):
    $has_varian = (int)($p['has_varian'] ?? 0);

    // ─── Harga dasar ───
    $harga = (int)$p['harga_jual'];
    if ($isGrosir && $p['bisa_reseller'] && (int)($p['harga_reseller'] ?? 0) > 0) {
        $harga = min((int)$p['harga_reseller'], $harga);
    }

    // ─── Range harga varian ───
    $harga_min   = $harga;
    $harga_max   = $harga;
    $harga_label = 'Rp ' . number_format($harga, 0, ',', '.');

    if ($has_varian) {
        $p_id = (int)$p['id'];
        if ($isGrosir) {
            $qR = mysqli_query($conn,
                "SELECT MIN(LEAST(harga_jual, COALESCE(harga_reseller, harga_jual))) AS min_h,
                        MAX(LEAST(harga_jual, COALESCE(harga_reseller, harga_jual))) AS max_h
                 FROM produk_varian WHERE produk_id = $p_id AND is_aktif = 1"
            );
        } else {
            $qR = mysqli_query($conn,
                "SELECT MIN(harga_jual) AS min_h, MAX(harga_jual) AS max_h
                 FROM produk_varian WHERE produk_id = $p_id AND is_aktif = 1"
            );
        }
        if ($qR && ($rR = mysqli_fetch_assoc($qR)) && $rR['min_h'] !== null) {
            $harga_min = (int)$rR['min_h'];
            $harga_max = (int)$rR['max_h'];
            $harga     = $harga_min; // pakai harga terendah sebagai base
            $harga_label = $harga_min !== $harga_max
                ? 'Rp ' . number_format($harga_min, 0, ',', '.') . ' – ' . number_format($harga_max, 0, ',', '.')
                : 'Rp ' . number_format($harga_min, 0, ',', '.');
        }
    }

    // ─── Stok status ───
    if ($has_varian) {
        $stok_status = 'Pilih Ukuran/Rasa';
        $stok_class  = '';
    } elseif ($p['stok'] <= 0) {
        $stok_status = 'STOK HABIS';
        $stok_class  = 'danger';
    } elseif ($p['stok'] <= 5) {
        $stok_status = 'Stok: ' . $p['stok'] . ' (Menipis)';
        $stok_class  = 'warning';
    } else {
        $stok_status = 'Stok: ' . $p['stok'];
        $stok_class  = '';
    }

    // ─── onclick ───
    $onclick = $has_varian
        ? "openVarianModal(" . $p['id'] . ", \"" . addslashes($p['nama_produk']) . "\")"
        : "langsungTambahKeCart(" . $p['id'] . ", \"" . addslashes($p['nama_produk']) . "\", " . $harga . ", " . $p['stok'] . ")";

    // ─── Foto ───
    $foto_path = !empty($p['foto']) ? htmlspecialchars($p['foto']) : '';

    // ─── Harga font size ───
    $font_size = ($has_varian && $harga_min !== $harga_max) ? '13px' : '15px';
?>
<div class="produk-row <?= $has_varian ? 'has-varian' : '' ?>"
     data-nama="<?= strtolower(htmlspecialchars($p['nama_produk'])) ?>"
     data-has-varian="<?= $has_varian ?>"
     data-produk-id="<?= $p['id'] ?>"
     onclick='<?= $onclick ?>'>

    <?php if ($foto_path): ?>
    <div class="produk-row-img">
        <img src="../assets/img/produk/<?= $foto_path ?>"
             alt="<?= htmlspecialchars($p['nama_produk']) ?>"
             onerror="this.parentElement.innerHTML='<i class=\'fas fa-image\'></i>'">
    </div>
    <?php else: ?>
    <div class="produk-row-img"><i class="fas fa-image"></i></div>
    <?php endif; ?>

    <div class="produk-row-info">
        <div class="produk-nama">
            <?= htmlspecialchars($p['nama_produk']) ?>
            <?php if ($has_varian): ?>
                <span class="badge-varian">Varian</span>
            <?php endif; ?>
        </div>
        <div class="produk-stok <?= $stok_class ?>">
            <i class="fas fa-box"></i> <?= $stok_status ?>
        </div>
        <div class="produk-harga" style="font-size:<?= $font_size ?>;">
            <strong><?= $harga_label ?></strong>
        </div>
    </div>
</div>
<?php endwhile; else: ?>
<div class="empty-state">Tidak ada produk</div>
<?php endif;
