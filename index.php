<?php include 'config/database.php'; ?>
<?php $body_class = 'header-dark'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<?php
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='banner_image' LIMIT 1");
$banner = mysqli_fetch_assoc($q);

// fallback kalau kosong
$bg_banner = $banner ? $banner['nilai'] : 'assets/img/default-banner.png';
?>

<section class="hero" style="background-image: url('<?= $bg_banner ?>');">

    <?php include 'partials/header.php'; ?>

    <div class="hero-overlay"></div>

    <div class="hero-inner">
        <p class="subtitle">SELAMAT DATANG DI ENCAFE</p>
        <h1>Temukan <span class="span-subtitle"> Produk<br>UMKM </span> Terbaik Kami</h1>
        <a class="btn cta" href="produk.php">Beli Sekarang</a>
    </div>
</section>


<section class="new-arrival">
    <div class="arrival-container">

        <div class="top-arrival">
            <h3 class="section-title">PRODUK TERBARU</h3>
            <a href="produk.php" class="see-all-btn">Lihat Semua Produk →</a>
        </div>

        <div class="produk">
            <?php
        $q = mysqli_query($conn, "
            SELECT p.*,
                   CASE WHEN pv.id IS NOT NULL THEN 1 ELSE 0 END as has_varian,
                   MIN(pv.harga_jual) as harga_min,
                   MAX(pv.harga_jual) as harga_max
            FROM produk p
            LEFT JOIN produk_varian pv ON p.id = pv.produk_id AND pv.is_aktif = 1
            WHERE p.is_aktif = 1
            AND p.stok >= 0
            GROUP BY p.id
            ORDER BY p.created_at DESC
            LIMIT 8
        ");

        if(mysqli_num_rows($q) > 0):

            while($p = mysqli_fetch_assoc($q)){
                $has_varian = $p['has_varian'];
                $harga_normal = $p['harga_asli'] + $p['margin_admin'];
                $harga_final = $p['harga_jual'];

                if ($has_varian) {
                    $harga_min = isset($p['harga_min']) ? (int)$p['harga_min'] : 0;
                    $harga_max = isset($p['harga_max']) ? (int)$p['harga_max'] : 0;
                    $harga_final = $harga_min;
                }

                $is_diskon = (!$has_varian && $harga_final < $harga_normal);

                $label_diskon = "";
                if($is_diskon) {
                    if($p['diskon_tipe'] == 'persen') {
                        $label_diskon = "-" . $p['diskon_nilai'] . "%";
                    } else {
                        $label_diskon = "-Rp" . number_format($p['diskon_nilai'], 0, ',', '.');
                    }
                }
        ?>
            <a href="produk-detail.php?id=<?= $p['id'] ?>" class="product-card">
                <div class="card-img">

                    <?php 
                        $foto_produk = $p['foto'];
                        $path_foto = "assets/img/produk/" . $foto_produk;

                        if (empty($foto_produk) || !file_exists($path_foto)) {
                            $gambar_tampil = "assets/img/default-produk.jpg";
                        } else {
                            $gambar_tampil = $path_foto;
                        }
                    ?>

                    <img src="<?= $gambar_tampil ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">

                    <?php if(!$has_varian && $is_diskon): ?>
                    <div class="badge-diskon"><?= $label_diskon ?></div>
                    <?php endif; ?>

                </div>

                <div class="card-body">
                    <h4><?= htmlspecialchars($p['nama_produk']) ?></h4>

                    <p class="price">
                        <?php if ($has_varian): ?>
                        <?php if ($harga_min !== $harga_max): ?>
                        <span class="new">Rp<?= number_format($harga_min, 0, ',', '.') ?> -
                            Rp<?= number_format($harga_max, 0, ',', '.') ?></span>
                        <?php else: ?>
                        <span class="new">Rp<?= number_format($harga_min, 0, ',', '.') ?></span>
                        <?php endif; ?>
                        <?php else: ?>
                        <?php if($is_diskon): ?>
                        <span class="old">
                            Rp<?= number_format($harga_normal, 0, ',', '.') ?>
                        </span>
                        <?php endif; ?>

                        <span class="new">
                            Rp<?= number_format($harga_final, 0, ',', '.') ?>
                        </span>
                        <?php endif; ?>
                    </p>
                </div>
            </a>

            <?php 
            }
        else:
        ?>
            <div class="produk-kosong">
                <i class="fa-solid fa-box-open"></i>
                <h3>Produk terbaru belum tersedia</h3>
                <p>Produk baru akan segera hadir.</p>
                <a href="produk.php" class="btn">Lihat Semua Produk</a>
            </div>
            <?php endif; ?>
        </div>

    </div>
</section>


<style>
/* ========================================
   CSS UNTUK INDEX.PHP - ENCAFE
   Fully Responsive Design
   ======================================== */

/* --- HERO SECTION --- */
.hero {
    position: relative;
    height: 100vh;
    background-size: cover;
    background-position: center;
    color: #fff;
    display: flex;
    align-items: center;
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1;
}

.hero-inner {
    position: relative;
    z-index: 2;
    max-width: 850px;
    margin-left: 80px;
}

.hero .subtitle {
    font-size: 13px;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    margin-bottom: 18px;
    opacity: 0.9;
}

.hero h1 {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    font-size: clamp(36px, 6vw, 72px);
    line-height: 1.05;
}

.span-subtitle {
    color: #fbef76;
}

.hero .btn.cta {
    display: inline-block;
    margin-top: 32px;
    background: #fff;
    color: #111;
    padding: 14px 36px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    transition: .3s;
}

.hero .btn.cta:hover {
    background: #0a6b4e;
    color: #fff;
}

/* --- NEW ARRIVAL SECTION --- */
.produk-kosong {
    grid-column: 1 / -1;
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.produk-kosong i {
    font-size: 50px;
    margin-bottom: 15px;
    color: #0a6b4e;
}

.produk-kosong h3 {
    margin-bottom: 10px;
}

.produk-kosong p {
    margin-bottom: 20px;
}

.new-arrival {
    background: #fff;
    padding: 60px 0;
}

.arrival-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.top-arrival {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
}

.section-title {
    font-family: 'Inter', sans-serif;
    font-size: 28px;
    font-weight: 700;
    margin: 0;
    letter-spacing: 1px;
}

.see-all-btn {
    background: #0a6b4e;
    color: #fff;
    padding: 10px 18px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: 0.25s ease;
    white-space: nowrap;
}

.see-all-btn:hover {
    background: #08805c;
}

/* Product Grid */
.produk {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    justify-items: center;
}

.product-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
    transition: transform 0.25s, box-shadow 0.25s;
    text-decoration: none;
    color: inherit;
    display: block;
    max-width: 260px;
    width: 100%;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
}

.product-card .card-img {
    position: relative;
    height: 240px;
    overflow: hidden;
    background: #f5f5f5;
}

.product-card .card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.badge-diskon {
    position: absolute;
    top: 12px;
    right: 12px;
    background: #ff4444;
    color: #fff;
    padding: 6px 10px;
    border-radius: 6px;
    font-weight: 700;
    font-size: 12px;
}

.card-body {
    padding: 16px;
}

.card-body h4 {
    font-size: 16px;
    font-weight: 600;
    margin: 0 0 12px;
    color: #222;
    line-height: 1.4;
}

.price {
    display: flex;
    align-items: center;
    gap: 8px;
}

.price .old {
    font-size: 13px;
    color: #999;
    text-decoration: line-through;
}

.price .new {
    font-size: 18px;
    font-weight: 700;
    color: #0a6b4e;
}

/* --- WHY US SECTION --- */
.why-us {
    background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%);
    padding: 80px 40px;
}

.why-container {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: start;
}

.why-left {
    text-align: left;
}

.why-badge {
    display: inline-block;
    background: #e8f5e9;
    color: #0a6b4e;
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.5px;
    margin-bottom: 20px;
}

.why-left h2 {
    font-family: 'Playfair Display', serif;
    font-size: 36px;
    font-weight: 700;
    margin: 0 0 20px;
    line-height: 1.2;
    color: #1a1a1a;
}

.why-left p {
    font-size: 16px;
    line-height: 1.7;
    color: #555;
    margin-bottom: 30px;
    max-width: 500px;
}

.btn-shop {
    display: inline-block;
    background: #0a6b4e;
    color: #fff;
    padding: 14px 32px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: 0.3s;
}

.btn-shop:hover {
    background: #08805c;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.3);
}

.why-right {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.why-item {
    width: 100%;
}

.feature-item {
    background: #fff;
    padding: 24px;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
    display: flex;
    gap: 18px;
    align-items: flex-start;
    transition: 0.3s;
}

.feature-item:hover {
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
    transform: translateY(-3px);
}

.feature-item .icon {
    color: #0a6b4e;
    font-size: 36px;
    flex-shrink: 0;
}

.feature-text h4 {
    font-size: 15px;
    font-weight: 700;
    margin: 0 0 8px;
    color: #222;
}

.feature-text p {
    font-size: 14px;
    line-height: 1.6;
    color: #666;
    margin: 0;
}

/* --- RESELLER HERO SECTION --- */
.reseller-hero {
    position: relative;
    height: 420px;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
}

.reseller-hero .overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.55);
}

.reseller-content {
    position: relative;
    z-index: 2;
    max-width: 800px;
    padding: 20px;
    color: #fff;
}

.reseller-content h1 {
    font-family: 'Playfair Display', serif;
    font-size: 42px;
    font-weight: 500;
    margin-bottom: 15px;
    line-height: 1.2;
}

.reseller-content p {
    font-size: 16px;
    line-height: 1.6;
    margin-bottom: 30px;
}

.btn-reseller {
    display: inline-block;
    background: #fff;
    color: #000;
    padding: 14px 28px;
    font-weight: 600;
    text-decoration: none;
    border-radius: 6px;
    transition: 0.3s;
}

.btn-reseller:hover {
    background: #0a6b4e;
    color: #fff;
    transform: translateY(-2px);
}

/* Utility Classes */
.btn {
    background: #0a6b4e;
    color: #fff;
    padding: 10px 16px;
    text-decoration: none;
    border-radius: 6px;
    transition: 0.3s;
    display: inline-block;
}

.btn:hover {
    background: #08805c;
}

/* ============================================
   RESPONSIVE - TABLET (max-width: 1024px)
   ============================================ */
@media (max-width: 1024px) {

    /* Hero Section */
    .hero {
        height: 90vh;
        min-height: 500px;
    }

    .hero-inner {
        margin-left: 50px;
        max-width: 700px;
    }

    .hero h1 {
        font-size: clamp(42px, 6vw, 60px);
    }

    .hero .subtitle {
        font-size: 12px;
        letter-spacing: 2px;
    }

    .hero .btn.cta {
        padding: 13px 32px;
        font-size: 15px;
    }

    /* New Arrival Section */
    .new-arrival {
        padding: 50px 0;
    }

    .arrival-container {
        padding: 0 30px;
    }

    .section-title {
        font-size: 26px;
    }

    .see-all-btn {
        font-size: 13px;
        padding: 9px 16px;
    }

    .produk {
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 15px;
    }

    .product-card .card-img {
        height: 200px;
    }

    /* Why Us Section - TETAP 2 KOLOM DI TABLET */
    .why-us {
        padding: 60px 30px;
    }

    .why-container {
        gap: 50px;
    }

    .why-left h2 {
        font-size: 30px;
    }

    .why-right {
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }

    .feature-item {
        padding: 20px;
        gap: 16px;
    }

    .feature-item .icon {
        font-size: 32px;
    }

    .feature-text h4 {
        font-size: 17px;
    }

    .feature-text p {
        font-size: 13px;
    }

    /* Reseller Hero */
    .reseller-hero {
        height: 380px;
    }

    .reseller-content h1 {
        font-size: 36px;
    }

    .reseller-content p {
        font-size: 15px;
        margin-bottom: 25px;
    }

    .btn-reseller {
        padding: 12px 24px;
        font-size: 15px;
    }
}

/* ============================================
   RESPONSIVE - TABLET KECIL (max-width: 900px)
   KENAPA ENCAFE JADI DISPLAY BLOCK
   ============================================ */
@media (max-width: 900px) {

    /* Why Us Section - UBAH JADI 1 KOLOM (DISPLAY BLOCK) */
    .why-container {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    .why-left {
        text-align: center;
    }

    .why-left h2 {
        font-size: 28px;
    }

    .why-left p {
        max-width: 100%;
        margin-left: auto;
        margin-right: auto;
    }

    /* Why Right - TETAP 2 KOLOM DI TABLET KECIL */
    .why-right {
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .feature-item {
        padding: 18px;
        flex-direction: column;
        text-align: center;
        align-items: center;
    }

    .feature-item .icon {
        font-size: 30px;
        margin-bottom: 10px;
    }
}

/* ============================================
   RESPONSIVE - MOBILE (max-width: 767px)
   ============================================ */
@media (max-width: 767px) {

    /* Hero Section */
    .hero {
        height: 90vh;
        min-height: 450px;
        align-items: center;
        justify-content: center;
        text-align: center;
        background-attachment: scroll;
    }

    .hero-inner {
        margin-left: 0;
        padding: 0 25px;
        max-width: 100%;
    }

    .hero h1 {
        font-size: clamp(36px, 10vw, 52px);
        line-height: 1.2;
    }

    .hero .subtitle {
        font-size: 11px;
        letter-spacing: 1.5px;
        margin-bottom: 15px;
    }

    .hero .btn.cta {
        margin-top: 25px;
        padding: 13px 28px;
        font-size: 14px;
    }

    /* New Arrival Section */
    .new-arrival {
        padding: 40px 0;
    }

    .arrival-container {
        padding: 0 15px;
    }

    .top-arrival {
        margin-bottom: 25px;
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .section-title {
        font-size: 22px;
        letter-spacing: 0.5px;
    }

    .see-all-btn {
        font-size: 13px;
        padding: 9px 16px;
        align-self: stretch;
        text-align: center;
    }

    /* Product Grid - 2 KOLOM */
    .produk {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .product-card {
        border-radius: 12px;
    }

    .product-card .card-img {
        height: 180px;
        border-radius: 12px 12px 0 0;
    }

    .product-card .card-img img {
        border-radius: 12px 12px 0 0;
    }

    .badge-diskon {
        top: 8px;
        right: 8px;
        padding: 4px 8px;
        font-size: 11px;
    }

    .card-body {
        padding: 12px;
    }

    .card-body h4 {
        font-size: 14px;
        margin-bottom: 8px;
        line-height: 1.3;
    }

    .price {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }

    .price .old {
        font-size: 12px;
    }

    .price .new {
        font-size: 16px;
    }

    /* Empty State */
    .produk-kosong {
        padding: 50px 20px;
        grid-column: 1 / -1;
    }

    .produk-kosong i {
        font-size: 40px;
        margin-bottom: 12px;
    }

    .produk-kosong h3 {
        font-size: 18px;
        margin-bottom: 8px;
    }

    .produk-kosong p {
        font-size: 14px;
        margin-bottom: 18px;
    }

    .produk-kosong .btn {
        padding: 10px 20px;
        font-size: 14px;
    }

    /* Why Us Section - DISPLAY BLOCK (1 KOLOM) */
    .why-us {
        padding: 50px 20px;
    }

    .why-container {
        grid-template-columns: 1fr;
        gap: 35px;
    }

    .why-left {
        text-align: center;
    }

    .why-badge {
        font-size: 12px;
        padding: 6px 14px;
    }

    .why-left h2 {
        font-size: 26px;
        margin: 15px 0;
    }

    .why-left p {
        max-width: 100%;
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    .btn-shop {
        padding: 12px 24px;
        font-size: 14px;
    }

    /* Why Right - UBAH JADI 1 KOLOM DI MOBILE */
    .why-right {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .why-item {
        margin-bottom: 0;
    }

    .feature-item {
        gap: 15px;
        text-align: left;
        padding: 18px;
        background: #f9fafb;
        border-radius: 12px;
        flex-direction: row;
        align-items: flex-start;
    }

    .feature-item .icon {
        font-size: 28px;
        margin-top: 2px;
        flex-shrink: 0;
        margin-bottom: 0;
    }

    .feature-text {
        text-align: left;
    }

    .feature-text h4 {
        font-size: 16px;
        margin-bottom: 5px;
    }

    .feature-text p {
        font-size: 13px;
        line-height: 1.6;
    }

    /* Reseller Hero */
    .reseller-hero {
        height: auto;
        min-height: 350px;
        padding: 60px 20px;
        background-attachment: scroll;
    }

    .reseller-content {
        padding: 20px;
    }

    .reseller-content h1 {
        font-size: 30px;
        margin-bottom: 12px;
    }

    .reseller-content p {
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    .btn-reseller {
        padding: 12px 22px;
        font-size: 14px;
    }
}

/* ============================================
   RESPONSIVE - MOBILE SMALL (max-width: 480px)
   ============================================ */
@media (max-width: 480px) {

    /* Hero Section */
    .hero {
        height: 90vh;
        min-height: 400px;
    }

    .hero-inner {
        padding: 0 20px;
    }

    .hero h1 {
        font-size: clamp(32px, 11vw, 48px);
    }

    .hero .btn.cta {
        padding: 12px 24px;
        font-size: 13px;
    }


    /* New Arrival */
    .new-arrival {
        padding: 20px 0;
    }

    .section-title {
        font-size: 20px;
    }

    .see-all-btn {
        font-size: 12px;
        padding: 8px 14px;
    }

    .product-card .card-img {
        height: 140px;
    }

    .card-body h4 {
        font-size: 13px;
    }

    .price .new {
        font-size: 15px;
    }

    /* Why Us */
    .why-left h2 {
        font-size: 24px;
    }

    .why-badge {
        font-size: 11px;
        padding: 5px 12px;
    }

    .btn-shop {
        padding: 11px 20px;
        font-size: 13px;
    }

    .feature-item {
        padding: 16px;
    }

    .feature-item .icon {
        font-size: 26px;
    }

    .feature-text h4 {
        font-size: 15px;
    }

    .feature-text p {
        font-size: 12px;
    }

    /* Reseller Hero */
    .reseller-hero {
        min-height: 320px;
        padding: 50px 15px;
    }

    .reseller-content h1 {
        font-size: 26px;
    }

    .reseller-content p {
        font-size: 13px;
    }

    .btn-reseller {
        padding: 10px 20px;
        font-size: 13px;
    }
}

/* ============================================
   LANDSCAPE MODE (Mobile & Tablet)
   ============================================ */
@media (max-width: 767px) and (orientation: landscape) {
    .hero {
        height: 85vh;
        min-height: 400px;
    }

    .hero h1 {
        font-size: clamp(32px, 8vw, 48px);
    }

    .produk {
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    .product-card .card-img {
        height: 150px;
    }

    .why-right {
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }

    .feature-item {
        flex-direction: column;
        text-align: center;
        align-items: center;
    }

    .reseller-hero {
        min-height: 300px;
    }
}

/* ============================================
   ACCESSIBILITY & TOUCH IMPROVEMENTS
   ============================================ */
@media (max-width: 767px) {

    /* Better touch targets */
    .hero .btn.cta,
    .see-all-btn,
    .btn-shop,
    .btn-reseller,
    .produk-kosong .btn {
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .product-card {
        min-height: 44px;
    }

    /* Active states */
    .product-card:active {
        transform: scale(0.98);
        transition: transform 0.1s;
    }

    .btn-shop:active,
    .see-all-btn:active,
    .btn-reseller:active {
        transform: scale(0.98);
    }
}

/* ============================================
   PREVENT HORIZONTAL SCROLL
   ============================================ */
@media (max-width: 767px) {

    .hero,
    .new-arrival,
    .why-us,
    .reseller-hero {
        overflow-x: hidden;
    }

    .arrival-container,
    .why-container,
    .reseller-content {
        max-width: 100%;
    }

    img {
        max-width: 100%;
        height: auto;
    }
}
</style>

<section class="why-us">
    <div class="why-container">

        <!-- LEFT CONTENT -->
        <div class="why-left">
            <span class="why-badge">Mengapa Memilih Kami</span>
            <h2>KENAPA ENCAFE?</h2>
            <p>
                Encafe adalah kantin modern dari Fakultas Teknik UM Surabaya yang menghadirkan berbagai pilihan camilan,
                minuman, dan makanan berkualitas. Kami menyediakan produk dari UMKM lokal hingga pilihan favorit
                mahasiswa dengan cita rasa terbaik.
            </p>

            <a href="produk.php" class="btn-shop">BELANJA SEKARANG</a>
        </div>

        <!-- RIGHT CONTENT -->
        <div class="why-right">

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <div class="feature-text">
                        <h4>PRODUK TERPILIH</h4>
                        <p>Produk di Encafe dipilih dengan standar kualitas untuk memenuhi kebutuhan mahasiswa.</p>
                    </div>
                </div>
            </div>

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                    <div class="feature-text">
                        <h4>HARGA TERJANGKAU</h4>
                        <p>Nikmati makanan dan minuman dengan harga ramah di kantong mahasiswa.</p>
                    </div>
                </div>
            </div>

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div class="feature-text">
                        <h4>KUALITAS TERJAGA</h4>
                        <p>Setiap produk dijaga kebersihan dan kualitasnya agar tetap aman dikonsumsi.</p>
                    </div>
                </div>
            </div>

            <div class="why-item">
                <div class="feature-item">
                    <div class="icon">
                        <i class="fa-solid fa-hand-holding-heart"></i>
                    </div>
                    <div class="feature-text">
                        <h4>DUKUNG UMKM</h4>
                        <p>Belanja di Encafe ikut mendukung perkembangan UMKM lokal sekitar kampus.</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='reseller_bg_image' LIMIT 1");
$reseller = mysqli_fetch_assoc($q);

// fallback kalau kosong
$bg_reseller = $reseller ? $reseller['nilai'] : 'assets/img/default-bg.jpg';
?>


<section class="reseller-hero" style="background-image: url('<?= $bg_reseller ?>');">

    <div class="overlay"></div>

    <div class="reseller-content">
        <h1>Jadi Tenant di Encafe</h1>
        <p>
            Kembangkan usahamu bersama Encafe dan jangkau lebih banyak pelanggan di lingkungan kampus.
        </p>

        <a href="gabung-tenant.php" class="btn-reseller">
            Gabung Sekarang
        </a>
    </div>
</section>


<?php include 'partials/footer.php'; ?>