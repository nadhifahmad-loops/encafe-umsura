<?php
include 'config/database.php';
$body_class = 'header-light';
include 'partials/header.php';

$id = (int)$_GET['id'];
$p = mysqli_fetch_assoc(
  mysqli_query($conn,"SELECT * FROM produk WHERE id=$id")
);
$varian_produk = [];
$qv = mysqli_query($conn, "SELECT * FROM produk_varian WHERE produk_id = $id AND is_aktif = 1 ORDER BY id ASC");
while ($vr = mysqli_fetch_assoc($qv)) { $varian_produk[] = $vr; }
$has_varian = !empty($varian_produk);

// ambil foto
$images = [];
$images[] = $p['foto'];

if (!empty($p['foto_lain'])) {
  $extra = json_decode($p['foto_lain'], true);
  if (is_array($extra)) {
    $images = array_merge($images, $extra);
  }
}

/* HITUNG HARGA FINAL */
$harga_normal = (int)$p['harga_asli'] + (int)$p['margin_admin'];
$harga_final  = (int)$p['harga_jual'];
$harga_min    = $harga_final;
$harga_max    = $harga_final;
if ($has_varian) {
    $range_q = mysqli_query($conn, "SELECT MIN(harga_jual) as min_h, MAX(harga_jual) as max_h FROM produk_varian WHERE produk_id = $id AND is_aktif = 1");
    $range   = mysqli_fetch_assoc($range_q);
    $harga_min = isset($range['min_h']) ? (int)$range['min_h'] : 0;
    $harga_max = isset($range['max_h']) ? (int)$range['max_h'] : 0;
    $harga_final = $harga_min;
}
$is_diskon    = (!$has_varian && $harga_final < $harga_normal);

$diskon_label = null;
$diskon_persen = 0;
if ($is_diskon && !empty($p['diskon_nilai'])) {
    if ($p['diskon_tipe'] == 'persen') {
        $diskon_label  = $p['diskon_nilai'] . '%';
        $diskon_persen = (int)$p['diskon_nilai'];
    } else {
        $diskon_label  = 'Rp ' . number_format($p['diskon_nilai'], 0, ',', '.');
        $diskon_persen = round((($harga_normal - $harga_final) / $harga_normal) * 100);
    }
}
?>

<!-- ======== BREADCRUMB ======== -->
<nav class="breadcrumb-nav" aria-label="Breadcrumb">
    <div class="bc-container">
        <a href="produk.php" class="bc-link">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6" />
            </svg>
            Semua Produk
        </a>
        <span class="bc-sep" aria-hidden="true">/</span>
        <span class="bc-current"><?= htmlspecialchars($p['nama_produk']) ?></span>
    </div>
</nav>

<!-- ======== DETAIL SECTION ======== -->
<section class="pd-section">
    <div class="pd-container">

        <div class="pd-grid">

            <!-- ===== FOTO KIRI ===== -->
            <div class="pd-gallery">

                <!-- Gambar Utama -->
                <div class="pd-main-wrap" id="mainWrap">
                    <?php if ($diskon_persen > 0): ?>
                    <div class="pd-discount-badge">-<?= $diskon_persen ?>%</div>
                    <?php endif ?>

                    <img src="assets/img/produk/<?= $p['foto'] ?>" id="mainImg" class="pd-main-img"
                        alt="<?= htmlspecialchars($p['nama_produk']) ?>"
                        onerror="this.onerror=null; this.src='assets/img/default-produk.jpg';">

                    <!-- Overlay zoom hint -->
                    <div class="pd-zoom-hint">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                            <line x1="11" y1="8" x2="11" y2="14" />
                            <line x1="8" y1="11" x2="14" y2="11" />
                        </svg>
                    </div>
                </div>

                <!-- Thumbnails -->
                <?php if (count($images) > 1): ?>
                <div class="pd-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                    <button class="pd-thumb <?= $i === 0 ? 'active' : '' ?>"
                        onclick="switchImage('assets/img/produk/<?= $img ?>', this)" aria-label="Foto <?= $i + 1 ?>">
                        <img src="assets/img/produk/<?= $img ?>" alt="Foto <?= $i + 1 ?>"
                            onerror="this.onerror=null; this.src='assets/img/default-produk.jpg';">
                    </button>
                    <?php endforeach ?>
                </div>
                <?php endif ?>

            </div><!-- /pd-gallery -->

            <!-- ===== INFO KANAN ===== -->
            <div class="pd-info">

                <!-- Nama Produk -->
                <h1 class="pd-title"><?= htmlspecialchars($p['nama_produk']) ?></h1>

                <!-- Harga -->
                <div class="pd-price-block">
                    <?php if ($has_varian): ?>
                    <?php if ($harga_min !== $harga_max): ?>
                    <span class="pd-price-final">Rp <?= number_format($harga_min, 0, ',', '.') ?> - Rp
                        <?= number_format($harga_max, 0, ',', '.') ?></span>
                    <?php else: ?>
                    <span class="pd-price-final">Rp <?= number_format($harga_min, 0, ',', '.') ?></span>
                    <?php endif; ?>
                    <?php else: ?>
                    <?php if ($is_diskon): ?>
                    <span class="pd-price-original">Rp <?= number_format($harga_normal, 0, ',', '.') ?></span>
                    <?php endif ?>
                    <span class="pd-price-final">Rp <?= number_format($harga_final, 0, ',', '.') ?></span>
                    <?php if ($diskon_label): ?>
                    <span class="pd-badge-diskon">Hemat <?= $diskon_label ?></span>
                    <?php endif ?>
                    <?php endif; ?>
                </div>

                <!-- Deskripsi Singkat -->
                <?php if (!empty($p['deskripsi_singkat'])): ?>
                <p class="pd-short-desc"><?= nl2br(htmlspecialchars($p['deskripsi_singkat'])) ?></p>
                <?php endif ?>

                <div class="pd-divider"></div>

                <!-- ===== VARIAN PRODUK ===== -->
                <?php if ($has_varian): ?>
                <div class="ux-varian-box">
                    <div class="ux-varian-header">
                        <span class="ux-varian-title">Pilih Varian <span style="color:#ef4444">*</span></span>
                    </div>
                    <div class="ux-varian-grid">
                        <?php foreach ($varian_produk as $vr): ?>
                        <button type="button" class="ux-varian-btn <?= $vr['stok'] <= 0 ? 'is-disabled' : '' ?>"
                            data-id="<?= $vr['id'] ?>" data-harga="<?= $vr['harga_jual'] ?>"
                            data-stok="<?= $vr['stok'] ?>" data-nama="<?= htmlspecialchars($vr['nama_varian']) ?>"
                            onclick="pilihVarianUX(this)" <?= $vr['stok'] <= 0 ? 'disabled' : '' ?>>
                            <?= htmlspecialchars($vr['nama_varian']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="pd-divider"></div>
                <?php endif; ?>

                <!-- Stok & Qty -->
                <div class="pd-stok-row" id="stokAmanRow" style="<?= $has_varian ? 'display:none;' : '' ?>">
                    <span class="pd-stok-label">Sisa Stok</span>
                    <span class="pd-stok-num" id="lblSisaStok">
                        <?= !$has_varian ? ($p['stok'] > 0 ? $p['stok'] . ' tersedia' : 'Habis') : '-' ?>
                    </span>
                </div>

                <?php $stok_max = $has_varian ? 0 : (int)$p['stok']; ?>

                <div class="pd-qty-row" id="qtySection"
                    style="<?= ($has_varian || $stok_max == 0) ? 'display:none;' : '' ?>">
                    <span class="pd-qty-label">Jumlah</span>
                    <div class="pd-qty-control">
                        <button class="pd-qty-btn" onclick="changeQty(-1)">−</button>
                        <input type="number" id="qty" value="1" min="1" max="<?= $stok_max ?: 1 ?>" readonly>
                        <button class="pd-qty-btn" onclick="changeQty(1)">+</button>
                    </div>
                    <span class="pd-subtotal" id="subtotalText">
                        = Rp <?= !$has_varian ? number_format($harga_final, 0, ',', '.') : '0' ?>
                    </span>
                </div>

                <!-- Action Buttons -->
                <div class="pd-actions" id="actionSection">
                    <?php if ($has_varian): ?>
                    <div id="actionPlaceholder"
                        style="width:100%; padding:16px; background:#f8fafc; border:1.5px dashed #cbd5e1; border-radius:14px; color:#64748b; font-size:14px; font-weight:600; text-align:center;">
                        Silakan pilih varian produk terlebih dahulu
                    </div>
                    <?php endif; ?>

                    <div id="actionButtons"
                        style="display: <?= $has_varian ? 'none' : 'flex' ?>; width: 100%; gap: 14px;">
                        <?php if (!$has_varian && $p['stok'] <= 0): ?>
                        <button class="pd-btn-cart"
                            style="background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0; cursor:not-allowed;"
                            disabled>
                            Stok Habis
                        </button>
                        <?php else: ?>
                        <button class="pd-btn-cart" id="btnAddCart" onclick="executeAddToCart()">
                            <i class="fa-solid fa-cart-plus"></i> Keranjang
                        </button>
                        <a href="#" id="waLink" class="pd-btn-wa" target="_blank">
                            <i class="fa-brands fa-whatsapp" style="font-size:18px;"></i> Beli Sekarang
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Share Row -->
                <div class="pd-share-row">
                    <span class="pd-share-label">Bagikan:</span>
                    <button class="pd-share-btn" onclick="copyLink()" title="Salin link">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
                        </svg>
                        Salin Link
                    </button>
                    <a class="pd-share-btn"
                        href="https://wa.me/?text=<?= urlencode($p['nama_produk'] . ' - ' . (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>"
                        target="_blank" title="Share ke WhatsApp">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <path
                                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z" />
                        </svg>
                        WhatsApp
                    </a>
                </div>
            </div><!-- /pd-info -->

            <!-- Floating bottom bar (mobile only) -->
            <div class="pd-sticky-bar" id="stickyBar">
                <div class="pd-sticky-price">
                    <small>Total</small>
                    <strong id="stickyTotal">Rp <?= number_format($harga_final, 0, ',', '.') ?></strong>
                </div>
                <button class="pd-sticky-cart" onclick="executeAddToCart()">+ Keranjang</button>
                <a href="#" id="waLinkSticky" class="pd-sticky-wa" target="_blank">Beli</a>
            </div>

        </div><!-- /pd-grid -->

        <!-- ===== DESKRIPSI PANJANG ===== -->
        <?php if (!empty($p['deskripsi_panjang'])): ?>
        <div class="pd-longdesc">
            <div class="pd-longdesc-header">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                    <line x1="16" y1="13" x2="8" y2="13" />
                    <line x1="16" y1="17" x2="8" y2="17" />
                    <polyline points="10 9 9 9 8 9" />
                </svg>
                Deskripsi Produk
            </div>
            <div class="pd-longdesc-body">
                <?= nl2br($p['deskripsi_panjang']) ?>
            </div>
        </div>
        <?php endif ?>

        <!-- ===== PRODUK LAINNYA ===== -->
        <?php
        $rel_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM produk WHERE id != $id AND is_aktif = 1");
        $rel_count = mysqli_fetch_assoc($rel_query)['total'];
        if ($rel_count > 0):
        ?>
        <div class="pd-related">
            <div class="pd-related-header">
                <h3>Produk Lainnya</h3>
                <a href="produk.php" class="pd-see-all">Lihat Semua →</a>
            </div>
            <div class="pd-related-grid">
                <?php
                $rel = mysqli_query($conn,"
                    SELECT * FROM produk
                    WHERE id != $id AND is_aktif = 1
                    ORDER BY RAND()
                    LIMIT 4
                ");
                while($r = mysqli_fetch_assoc($rel)):
                    $rn = (int)$r['harga_asli'] + (int)$r['margin_admin'];
                    $rf = (int)$r['harga_jual'];
                    $rd = ($rf < $rn && !empty($r['diskon_nilai']));
                    $rd_label = null;
                    if ($rd) {
                        $rd_label = ($r['diskon_tipe'] == 'persen') ? $r['diskon_nilai'] . '%' : 'Rp ' . number_format($r['diskon_nilai'],0,',','.');
                    }
                    $img_src = !empty($r['foto']) && file_exists('assets/img/produk/' . $r['foto']) ? 'assets/img/produk/' . $r['foto'] : 'assets/img/default-produk.jpg';
                ?>
                <a href="produk-detail.php?id=<?= $r['id'] ?>" class="pd-rcard">
                    <div class="pd-rcard-img">
                        <img src="<?= $img_src ?>" alt="<?= htmlspecialchars($r['nama_produk']) ?>" loading="lazy"
                            onerror="this.onerror=null; this.src='assets/img/default-produk.jpg';">
                        <?php if ($rd_label): ?>
                        <span class="pd-rcard-badge">-<?= $rd_label ?></span>
                        <?php endif ?>
                        <?php if ((int)$r['stok'] <= 0): ?>
                        <span class="pd-rcard-habis">Habis</span>
                        <?php endif ?>
                    </div>
                    <div class="pd-rcard-body">
                        <h4><?= htmlspecialchars($r['nama_produk']) ?></h4>
                        <?php if ($rd): ?>
                        <small class="pd-rcard-coret">Rp <?= number_format($rn,0,',','.') ?></small>
                        <?php endif ?>
                        <p class="pd-rcard-price">Rp <?= number_format($rf,0,',','.') ?></p>
                    </div>
                </a>
                <?php endwhile ?>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /pd-container -->
</section>

<!-- Toast Notification -->
<div class="pd-toast" id="pdToast"></div>

<?php include 'partials/footer.php'; ?>

<style>
/* ============================================================
   RESET & BREADCRUMB
   ============================================================ */
*,
*::before,
*::after {
    box-sizing: border-box;
}

.breadcrumb-nav {
    margin-top: 100px;
    position: sticky;
    top: 70px;
    z-index: 90;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(8px);
    border-bottom: 1px solid #eef0f3;
    padding: 12px 0;
}

.bc-container {
    max-width: 1200px;
    margin: auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
}

.bc-link {
    display: flex;
    align-items: center;
    gap: 4px;
    color: #0a6b4e;
    text-decoration: none;
    font-weight: 500;
    padding: 4px 10px;
    border-radius: 8px;
    transition: background .15s;
}

.bc-link:hover {
    background: #f0faf5;
}

.bc-sep {
    color: #c0c8d0;
}

.bc-current {
    color: #6b7280;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 240px;
}

/* ============================================================
   SECTION & GRID
   ============================================================ */
.pd-section {
    padding: 30px 0 80px;
    background: #f5f7fa;
    min-height: 100vh;
}

.pd-container {
    max-width: 1200px;
    margin: auto;
    padding: 0 24px;
}

.pd-grid {
    display: grid;
    grid-template-columns: 1fr 1.1fr;
    gap: 48px;
    align-items: start;
    margin-bottom: 56px;
}

/* ============================================================
   GALLERY
   ============================================================ */
.pd-gallery {
    display: flex;
    flex-direction: column;
    gap: 14px;
    position: sticky;
    top: 130px;
}

.pd-main-wrap {
    position: relative;
    border-radius: 20px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 8px 32px rgba(0, 0, 0, .08);
    aspect-ratio: 1 / 1;
    cursor: zoom-in;
}

.pd-main-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .45s cubic-bezier(.25, .46, .45, .94), opacity .25s ease;
    display: block;
}

.pd-main-wrap:hover .pd-main-img {
    transform: scale(1.04);
}

.pd-discount-badge {
    position: absolute;
    top: 16px;
    left: 16px;
    background: #e53935;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 100px;
    letter-spacing: .5px;
    z-index: 2;
    box-shadow: 0 4px 12px rgba(229, 57, 53, .3);
}

.pd-zoom-hint {
    position: absolute;
    bottom: 14px;
    right: 14px;
    background: rgba(255, 255, 255, .85);
    backdrop-filter: blur(6px);
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #555;
    box-shadow: 0 2px 8px rgba(0, 0, 0, .12);
    transition: opacity .2s;
    pointer-events: none;
}

.pd-main-wrap:hover .pd-zoom-hint {
    opacity: 0;
}

.pd-thumbs {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 4px;
    scrollbar-width: thin;
    scrollbar-color: #ddd transparent;
}

.pd-thumbs::-webkit-scrollbar {
    height: 3px;
}

.pd-thumbs::-webkit-scrollbar-thumb {
    background: #ddd;
    border-radius: 4px;
}

.pd-thumb {
    flex-shrink: 0;
    width: 72px;
    height: 72px;
    border-radius: 12px;
    overflow: hidden;
    border: 2.5px solid transparent;
    background: #fff;
    cursor: pointer;
    padding: 0;
    transition: border-color .2s, transform .2s, box-shadow .2s;
    box-shadow: 0 2px 8px rgba(0, 0, 0, .06);
}

.pd-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pd-thumb.active {
    border-color: #0a6b4e;
    transform: translateY(-3px);
    box-shadow: 0 6px 16px rgba(10, 107, 78, .2);
}

.pd-thumb:hover:not(.active) {
    border-color: #a8d5c4;
    transform: translateY(-2px);
}

/* ============================================================
   INFO KANAN & TYPOGRAPHY
   ============================================================ */
.pd-info {
    display: flex;
    flex-direction: column;
    gap: 0;
    padding: 4px 0;
}

.pd-title {
    font-size: 28px;
    font-weight: 800;
    color: #1e293b;
    line-height: 1.3;
    margin: 0 0 16px;
    letter-spacing: -.5px;
}

.pd-price-block {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

.pd-price-final {
    font-size: 32px;
    font-weight: 800;
    color: #0a6b4e;
    letter-spacing: -.5px;
}

.pd-price-original {
    font-size: 16px;
    color: #94a3b8;
    text-decoration: line-through;
    font-weight: 500;
}

.pd-badge-diskon {
    background: #fef2f2;
    color: #ef4444;
    border: 1px solid #fecaca;
    font-size: 12px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    letter-spacing: .3px;
}

.pd-short-desc {
    font-size: 15px;
    color: #475569;
    line-height: 1.6;
    margin: 0 0 20px;
}

.pd-divider {
    height: 1px;
    background: #e2e8f0;
    margin: 0 0 24px;
    border: none;
}

/* ============================================================
   UX VARIAN (CHIPS / PILL DESIGN)
   ============================================================ */
.ux-varian-box {
    margin-bottom: 24px;
}

.ux-varian-header {
    margin-bottom: 14px;
}

.ux-varian-title {
    font-size: 14px;
    font-weight: 700;
    color: #334155;
    display: block;
}

.ux-varian-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.ux-varian-btn {
    padding: 10px 22px;
    background: #fff;
    border: 1.5px solid #cbd5e1;
    border-radius: 100px;
    /* Bentuk Chip/Kapsul */
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 14px;
    font-weight: 600;
    color: #475569;
    text-align: center;
}

.ux-varian-btn:hover:not(.is-disabled) {
    border-color: #0a6b4e;
    color: #0a6b4e;
    background: #f0fdf4;
}

.ux-varian-btn.active {
    border-color: #0a6b4e;
    background: #0a6b4e;
    color: #fff;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.25);
}

.ux-varian-btn.is-disabled {
    background: #f8fafc;
    color: #94a3b8;
    border-color: #e2e8f0;
    cursor: not-allowed;
    opacity: 0.6;
    text-decoration: line-through;
}

/* ============================================================
   STOK & QTY
   ============================================================ */
.pd-stok-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.pd-stok-label {
    font-size: 14px;
    color: #64748b;
    font-weight: 600;
}

.pd-stok-num {
    font-size: 13px;
    font-weight: 700;
    color: #0a6b4e;
    background: #f0fdf4;
    padding: 4px 12px;
    border-radius: 6px;
}

.pd-qty-row {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.pd-qty-label {
    font-size: 14px;
    color: #64748b;
    font-weight: 600;
    min-width: 52px;
}

.pd-qty-control {
    display: flex;
    align-items: center;
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
}

.pd-qty-btn {
    width: 44px;
    height: 44px;
    background: none;
    border: none;
    font-size: 20px;
    color: #334155;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background .15s;
}

.pd-qty-btn:hover {
    background: #f1f5f9;
    color: #0a6b4e;
}

.pd-qty-control input {
    width: 50px;
    text-align: center;
    border: none;
    outline: none;
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    background: transparent;
    -moz-appearance: textfield;
    pointer-events: none;
}

.pd-subtotal {
    font-size: 15px;
    color: #64748b;
    font-weight: 600;
}

/* ============================================================
   ACTION BUTTONS
   ============================================================ */
.pd-actions {
    display: flex;
    gap: 14px;
    margin-bottom: 24px;
}

.pd-btn-cart,
.pd-btn-wa {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 15px 20px;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    transition: all .25s ease;
    border: none;
}

.pd-btn-cart {
    background: #fff;
    color: #0a6b4e;
    border: 2px solid #0a6b4e;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.05);
}

.pd-btn-cart:hover {
    background: #f0fdf4;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(10, 107, 78, 0.15);
}

.pd-btn-wa {
    background: #25d366;
    color: #fff;
    box-shadow: 0 4px 12px rgba(37, 211, 102, 0.2);
}

.pd-btn-wa:hover {
    background: #20bc59;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(37, 211, 102, 0.3);
}

/* Share Row */
.pd-share-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 10px;
}

.pd-share-label {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
}

.pd-share-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    background: #f1f5f9;
    border: none;
    border-radius: 8px;
    padding: 6px 12px;
    cursor: pointer;
    text-decoration: none;
    transition: background .2s;
}

.pd-share-btn:hover {
    background: #e2e8f0;
    color: #0a6b4e;
}

/* ============================================================
   STICKY MOBILE BAR
   ============================================================ */
.pd-sticky-bar {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 500;
    background: #fff;
    border-top: 1px solid #e2e8f0;
    padding: 14px 16px;
    box-shadow: 0 -4px 20px rgba(0, 0, 0, .06);
    align-items: center;
    gap: 12px;
}

.pd-sticky-price {
    display: flex;
    flex-direction: column;
    flex: 1;
}

.pd-sticky-price small {
    font-size: 11px;
    color: #64748b;
    font-weight: 500;
}

.pd-sticky-price strong {
    font-size: 16px;
    font-weight: 800;
    color: #0a6b4e;
}

.pd-sticky-cart {
    padding: 12px 18px;
    border-radius: 10px;
    background: #f0fdf4;
    color: #0a6b4e;
    border: 1.5px solid #0a6b4e;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background .15s;
}

.pd-sticky-cart:hover {
    background: #dcfce7;
}

.pd-sticky-wa {
    padding: 12px 18px;
    border-radius: 10px;
    background: #25d366;
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
}

/* ============================================================
   DESKRIPSI PANJANG
   ============================================================ */
.pd-longdesc {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    margin-bottom: 48px;
}

.pd-longdesc-header {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 18px 24px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
}

.pd-longdesc-body {
    padding: 24px;
    font-size: 15px;
    line-height: 1.8;
    color: #475569;
}

/* ============================================================
   RELATED PRODUCTS
   ============================================================ */
.pd-related-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
}

.pd-related-header h3 {
    font-size: 20px;
    font-weight: 800;
    color: #1e293b;
    margin: 0;
}

.pd-see-all {
    font-size: 14px;
    color: #0a6b4e;
    text-decoration: none;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 8px;
    background: #f0fdf4;
    transition: background .2s;
}

.pd-see-all:hover {
    background: #dcfce7;
}

.pd-related-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.pd-rcard {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    border: 1px solid #e2e8f0;
    transition: transform .25s, box-shadow .25s;
    display: flex;
    flex-direction: column;
}

.pd-rcard:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, .08);
    border-color: #cbd5e1;
}

.pd-rcard-img {
    position: relative;
    width: 100%;
    aspect-ratio: 1 / 1;
    overflow: hidden;
    background: #f1f5f9;
}

.pd-rcard-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .4s ease;
}

.pd-rcard:hover .pd-rcard-img img {
    transform: scale(1.08);
}

.pd-rcard-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #ef4444;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 100px;
    box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
}

.pd-rcard-habis {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(15, 23, 42, 0.7);
    backdrop-filter: blur(4px);
    color: #fff;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 100px;
}

.pd-rcard-body {
    padding: 14px;
    display: flex;
    flex-direction: column;
    flex: 1;
    justify-content: space-between;
}

.pd-rcard-body h4 {
    font-size: 14px;
    font-weight: 600;
    color: #1e293b;
    margin: 0 0 8px;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pd-rcard-coret {
    font-size: 12px;
    color: #94a3b8;
    text-decoration: line-through;
    margin-bottom: 2px;
}

.pd-rcard-price {
    font-size: 16px;
    font-weight: 800;
    color: #0a6b4e;
    margin: 0;
}

/* ============================================================
   TOAST
   ============================================================ */
.pd-toast {
    position: fixed;
    bottom: 90px;
    left: 50%;
    transform: translateX(-50%) translateY(20px);
    background: #1e293b;
    color: #fff;
    font-size: 14px;
    font-weight: 600;
    padding: 12px 24px;
    border-radius: 100px;
    white-space: nowrap;
    box-shadow: 0 8px 24px rgba(0, 0, 0, .2);
    z-index: 9999;
    opacity: 0;
    transition: opacity .25s, transform .25s;
    pointer-events: none;
}

.pd-toast.show {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 1024px) {
    .pd-grid {
        gap: 32px;
    }

    .pd-related-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 900px) {
    .pd-grid {
        grid-template-columns: 1fr;
        gap: 32px;
    }

    .pd-gallery {
        position: static;
    }

    .pd-main-wrap {
        max-width: 600px;
        margin: 0 auto;
    }

    .pd-thumbs {
        max-width: 600px;
        margin: 0 auto;
    }

    .pd-related-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }

    .pd-sticky-bar {
        display: flex;
    }

    .pd-section {
        padding-bottom: 100px;
    }

    .pd-actions {
        display: none;
    }

    .breadcrumb-nav {
        margin-top: 80px;
        top: 60px;
    }
}

@media (max-width: 600px) {
    .pd-section {
        padding: 20px 0 100px 0;
    }

    .pd-container {
        padding: 0 16px;
    }

    .pd-title {
        font-size: 24px;
        margin-bottom: 12px;
    }

    .pd-price-final {
        font-size: 26px;
    }

    .pd-related-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .pd-rcard-body {
        padding: 10px;
    }

    .pd-rcard-body h4 {
        font-size: 13px;
    }

    .pd-rcard-price {
        font-size: 14px;
    }

    .pd-longdesc-body {
        padding: 20px 16px;
    }

    .pd-longdesc-header {
        padding: 16px 20px;
        font-size: 15px;
    }

    .breadcrumb-nav {
        margin-top: 70px;
        top: 55px;
        padding: 10px 0;
    }
}
</style>

<script>
/* ============ DATA ============ */
const hargaFinal = <?= $harga_final ?>;
const stokMax = <?= $p['stok'] ?>;
const produkId = <?= $p['id'] ?>;
const produkNama = <?= json_encode($p['nama_produk']) ?>;
const produkFoto = <?= json_encode($p['foto']) ?>;

/* ============ SWITCH IMAGE ============ */
function switchImage(src, el) {
    const mainImg = document.getElementById('mainImg');
    mainImg.style.opacity = '0';
    mainImg.style.transform = 'scale(0.97)';
    setTimeout(() => {
        mainImg.src = src;
        mainImg.style.opacity = '1';
        mainImg.style.transform = 'scale(1)';
    }, 180);
    document.querySelectorAll('.pd-thumb').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
}

/* ============ FLY TO CART ANIMATION ============ */
function flyToCart(sourceEl) {
    const cartIcon = document.getElementById('cartTrigger');
    if (!cartIcon || !sourceEl) return;

    const srcRect = sourceEl.getBoundingClientRect();
    const cartRect = cartIcon.getBoundingClientRect();

    const ghost = document.createElement('div');
    ghost.style.cssText =
        `position: fixed; left: ${srcRect.left + srcRect.width/2 - 25}px; top: ${srcRect.top + srcRect.height/2 - 25}px; width: 50px; height: 50px; border-radius: 12px; background: #0a6b4e; display: flex; align-items: center; justify-content: center; z-index: 99999; pointer-events: none; transition: all .65s cubic-bezier(.25,.46,.1,1); box-shadow: 0 8px 24px rgba(10,107,78,.4);`;
    ghost.innerHTML =
        `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>`;
    document.body.appendChild(ghost);

    requestAnimationFrame(() => {
        ghost.style.left = (cartRect.left + cartRect.width / 2 - 12) + 'px';
        ghost.style.top = (cartRect.top + cartRect.height / 2 - 12) + 'px';
        ghost.style.width = '24px';
        ghost.style.height = '24px';
        ghost.style.opacity = '0.3';
        ghost.style.borderRadius = '50%';
    });

    setTimeout(() => {
        ghost.remove();
        if (cartIcon) {
            cartIcon.style.transform = 'scale(1.35)';
            setTimeout(() => cartIcon.style.transform = 'scale(1)', 180);
        }
    }, 680);
}

/* ============ TOAST & COPY ============ */
function showToast(msg) {
    const t = document.getElementById('pdToast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 2400);
}

function copyLink() {
    navigator.clipboard.writeText(window.location.href)
        .then(() => showToast('🔗 Link berhasil disalin!'))
        .catch(() => showToast('Gagal menyalin link'));
}

/* ============ DYNAMIC VARIAN & QTY ============ */
let selVarianId = null,
    selHarga = <?= $has_varian ? 0 : $harga_final ?>,
    selStok = <?= $has_varian ? 0 : $p['stok'] ?>,
    selNama = null;
const isHasVarian = <?= $has_varian ? 'true' : 'false' ?>;

function pilihVarianUX(btn) {
    document.querySelectorAll('.ux-varian-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    selVarianId = btn.dataset.id;
    selHarga = parseInt(btn.dataset.harga);
    selStok = parseInt(btn.dataset.stok);
    selNama = btn.dataset.nama;

    document.getElementById('lblSisaStok').textContent = selStok + ' tersedia';
    document.getElementById('stokAmanRow').style.display = 'flex';
    document.querySelector('.pd-price-final').textContent = 'Rp ' + selHarga.toLocaleString('id-ID');

    const qtyInp = document.getElementById('qty');
    qtyInp.max = selStok;
    qtyInp.value = 1;
    document.getElementById('qtySection').style.display = 'flex';
    document.getElementById('actionPlaceholder').style.display = 'none';
    document.getElementById('actionButtons').style.display = 'flex';

    updateAllDynamicData();
}

function changeQty(delta) {
    const inp = document.getElementById('qty');
    let v = parseInt(inp.value) + delta;
    v = Math.max(1, Math.min(v, selStok));
    inp.value = v;
    updateAllDynamicData();
}

function updateAllDynamicData() {
    const qty = parseInt(document.getElementById('qty').value) || 1;
    const total = selHarga * qty;

    const sub = document.getElementById('subtotalText');
    if (sub) sub.textContent = '= Rp ' + total.toLocaleString('id-ID');

    const st = document.getElementById('stickyTotal');
    if (st) st.textContent = 'Rp ' + total.toLocaleString('id-ID');

    const finalName = isHasVarian ? `${produkNama} (Varian: ${selNama})` : `${produkNama}`;
    const msg =
        `Halo, saya ingin memesan:\n\n*${finalName}*\nHarga: Rp ${selHarga.toLocaleString('id-ID')}\nJumlah: ${qty}\nTotal: *Rp ${total.toLocaleString('id-ID')}*\n\nTerima kasih 🙏`;
    const waUrl = "https://wa.me/628975054804?text=" + encodeURIComponent(msg);

    const waLink = document.getElementById('waLink');
    if (waLink) waLink.href = waUrl;

    const waSticky = document.getElementById('waLinkSticky');
    if (waSticky) waSticky.href = waUrl;
}

function executeAddToCart() {
    if (isHasVarian && !selVarianId) {
        showToast('Harap pilih varian dulu!');
        return;
    }

    const qty = parseInt(document.getElementById('qty').value) || 1;
    const finalName = isHasVarian ? `${produkNama} - ${selNama}` : `${produkNama}`;

    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    const keyId = isHasVarian ? `<?= $id ?>_v${selVarianId}` : `<?= $id ?>`;

    let existing = cart.find(c => c.key === keyId);
    if (existing) {
        existing.qty = Math.min(existing.qty + qty, selStok);
    } else {
        cart.push({
            key: keyId,
            id: <?= $id ?>,
            varian_id: selVarianId,
            name: finalName,
            price: selHarga,
            qty: qty,
            image: '<?= $p['foto'] ?>'
        });
    }

    localStorage.setItem('cart', JSON.stringify(cart));
    if (typeof updateCartCount === 'function') updateCartCount();

    const mainImg = document.getElementById('mainImg');
    if (mainImg) flyToCart(mainImg);
    showToast(`✓ ${qty} item masuk keranjang!`);
}

/* ============ INIT ============ */
document.addEventListener('DOMContentLoaded', () => {
    updateAllDynamicData();
    const firstThumb = document.querySelector('.pd-thumb');
    if (firstThumb) firstThumb.classList.add('active');

    // Auto-select first variant if available
    if (isHasVarian) {
        const firstVarian = document.querySelector('.ux-varian-btn:not(.is-disabled)');
        if (firstVarian) pilihVarianUX(firstVarian);
    }
});
</script>