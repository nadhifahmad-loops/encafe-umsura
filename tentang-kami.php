<?php 
include 'config/database.php'; 

// Helper function sederhana
function getImg($conn, $setting) {
    $q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='$setting' LIMIT 1");
    $d = mysqli_fetch_assoc($q);
    return !empty($d['nilai']) ? $d['nilai'] : '';
}

$body_class = 'header-light';
include 'partials/header.php'; 
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.about-section {
    padding: 150px 0 0;
    background: #fff;
}

.about-container {
    max-width: 1200px;
    margin: auto;
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 60px;
    align-items: start;
}

.about-title h1 {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    font-size: clamp(36px, 6vw, 72px);
    line-height: 1.05;
}


.about-content h2 {
    font-size: 28px;
    font-weight: 600;
    margin-bottom: 20px;
    text-align: justify;
    text-justify: inter-word;
}

.about-content p {
    font-size: 15px;
    line-height: 1.8;
    color: #444;
    margin-bottom: 15px;
    text-align: justify;
    text-justify: inter-word;
}

.about-media {
    margin-top: 60px;
}

.video-wrapper {
    max-width: 1200px;
    margin: auto;
    position: relative;
    padding-top: 56.25%;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
}

.video-wrapper iframe {
    border: 0;
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.sejarah-section {
    padding: 80px 0 0;
    background: #fff;
}

.container {
    width: 85%;
    max-width: 1200px;
    margin: auto;
}

.section-title {
    text-align: center;
    margin: 0;
    font-family: 'Poppins', sans-serif;
    line-height: 1.05;
    font-size: 42px;
    font-weight: 600;
    margin-bottom: 10px;
}

.sejarah-section .section-line {
    width: 150px;
    height: 2px;
    background: #0a6b4e;
    margin: 0 auto 50px;
}

.sejarah-grid {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    gap: 60px;
    align-items: start;
}

.sejarah-text h3 {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    line-height: 1.05;
    font-size: 30px;
}

.sejarah-text h4 {
    color: #7fbf4d;
    font-size: 25px;
    font-weight: 500;
    margin-bottom: 25px;
}

.sejarah-text p {
    font-size: 15px;
    line-height: 1.9;
    color: #444;
    margin-bottom: 18px;
    text-align: justify;
    text-justify: inter-word;
}

.dropcap::first-letter {
    float: left;
    font-size: 56px;
    line-height: 1;
    font-weight: 700;
    margin-right: 10px;
    color: #2f6f4e;
    font-family: 'Playfair Display', serif;
}

.sejarah-image {
    margin: 150px 0 0;
}

.sejarah-image img {
    width: 100%;
    border-radius: 4px;
    object-fit: cover;
}

.image-caption {
    display: block;
    text-align: center;
    font-size: 14px;
    margin-top: 10px;
    color: #444;
    font-weight: 500;
}

.struktur-section {
    padding: 80px 0 0;
    background: #fff;
}

.struktur-image {
    text-align: center;
}

.struktur-image img {
    width: 70%;
    border-radius: 4px;
    object-fit: cover;
}


.visi-misi-section {
    padding: 80px 0 0;
    background: #fff;
}

.visi-misi-section .container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 20px;
}

.section-line {
    width: 150px;
    height: 2px;
    background: #0a6b4e;
    margin: 0 auto 50px;
}

.visi-box {
    text-align: center;
    max-width: 720px;
    margin: 0 auto 70px;
}

.visi-box h3 {
    font-size: 30px;
    margin-bottom: 15px;
    color: #1f2d1f;
}

.visi-box p {
    font-size: 16px;
    line-height: 1.8;
    color: #555;
}

.misi-box {
    text-align: center;
    margin-bottom: 40px;
}

.misi-box h3 {
    font-size: 30px;
    color: #1f2d1f;
}

.misi-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 30px 40px;
}

.misi-item {
    display: flex;
    align-items: flex-start;
    gap: 18px;
    padding: 22px 24px;
    background: #f8faf8;
    border-radius: 14px;
    transition: all 0.3s ease;
}

.misi-item:hover {
    background: #eef5ee;
    transform: translateY(-4px);
}

.misi-item .icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 50%;
    background: #5fa24e;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 18px;
}

.misi-item p {
    font-size: 15px;
    line-height: 1.7;
    color: #333;
    margin: 0;
}

.galery-section {
    padding: 80px 0 80px;
    background: #fff;
}

.galery-section .section-line {
    width: 150px;
    height: 1.5px;
    background: #0a6b4e;
    margin: 0 auto 50px;
}

.container-galery {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

.container-galery img {
    width: 100%;
    height: 220px;
    object-fit: cover;
    border-radius: 12px;
    transition: transform 0.3s ease;
}

.container-galery img:hover {
    transform: scale(1.05);
}

@media (max-width: 900px) {
    .sejarah-grid {
        grid-template-columns: 1fr;
    }

    .section-title {
        font-size: 34px;
    }
}

@media (max-width: 768px) {
    .misi-grid {
        grid-template-columns: 1fr;
    }

    .container-galery {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .container-galery {
        grid-template-columns: 1fr;
    }
}

/* ========================================
   RESPONSIVE CSS UNTUK TENTANG-KAMI.PHP
   ======================================== */

/* TABLET (768px - 1024px) */
@media (max-width: 1024px) {
    .about-section {
        padding: 120px 0 0;
    }

    .about-container {
        width: 90%;
        margin: auto;
        gap: 40px;
        grid-template-columns: 1fr;
    }

    .about-title h1 {
        font-size: 36px;
    }

    .about-content h2 {
        font-size: 24px;
    }

    .about-content p {
        font-size: 15px;
    }

    .about-media {
        margin-top: 50px;
    }

    /* Sejarah Section */
    .sejarah-section {
        padding: 60px 0 0;
    }

    .container {
        width: 90%;
    }

    .section-title {
        font-size: 36px;
    }

    .sejarah-grid {
        grid-template-columns: 1fr;
        gap: 40px;
    }

    .sejarah-text h3 {
        font-size: 26px;
    }

    .sejarah-text h4 {
        font-size: 22px;
    }

    .sejarah-image {
        margin-top: 0;
    }

    /* Struktur Section */
    .struktur-section {
        padding: 60px 0 0;
    }

    .struktur-image img {
        width: 85%;
    }

    /* Visi Misi Section */
    .visi-misi-section {
        padding: 60px 0 0;
    }

    .visi-box {
        max-width: 100%;
        margin-bottom: 50px;
    }

    .misi-grid {
        gap: 20px 30px;
    }

    /* Galeri Section */
    .galery-section {
        padding: 60px 0 60px;
    }

    .container-galery {
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }

    .container-galery img {
        height: 200px;
    }
}

/* MOBILE (max-width: 767px) */
@media (max-width: 767px) {

    /* About Section */
    .about-section {
        padding: 100px 20px 0;
    }

    .about-container {
        width: 100%;
        gap: 30px;
    }

    .about-title h1 {
        font-size: 28px;
    }

    .about-title .line {
        width: 100px;
        margin-top: 12px;
    }

    .about-content h2 {
        font-size: 20px;
        margin-bottom: 15px;
        line-height: 1.4;
    }

    .about-content p {
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 12px;
    }

    .about-media {
        margin-top: 40px;
    }

    .video-wrapper {
        border-radius: 12px;
    }

    /* Sejarah Section */
    .sejarah-section {
        padding: 50px 20px 0;
    }

    .container {
        width: 100%;
    }

    .section-title {
        font-size: 28px;
        margin-bottom: 8px;
    }

    .sejarah-section .section-line {
        width: 100px;
        margin-bottom: 35px;
    }

    .sejarah-grid {
        gap: 30px;
    }

    .sejarah-text h3 {
        font-size: 22px;
        margin-bottom: 10px;
    }

    .sejarah-text h4 {
        font-size: 18px;
        margin-bottom: 20px;
    }

    .sejarah-text p {
        font-size: 14px;
        line-height: 1.8;
        margin-bottom: 15px;
    }

    .dropcap::first-letter {
        font-size: 42px;
        margin-right: 8px;
    }

    .sejarah-image img {
        border-radius: 8px;
    }

    .image-caption {
        font-size: 13px;
        margin-top: 8px;
    }

    /* Struktur Section */
    .struktur-section {
        padding: 50px 20px 0;
    }

    .struktur-section .section-line {
        width: 100px;
        margin-bottom: 35px;
    }

    .struktur-image img {
        width: 100%;
        border-radius: 8px;
    }

    /* Visi Misi Section */
    .visi-misi-section {
        padding: 50px 20px 0;
    }

    .visi-misi-section .container {
        padding: 0;
    }

    .section-line {
        width: 60px;
        margin-bottom: 35px;
    }

    .visi-box {
        margin-bottom: 50px;
        padding: 0 10px;
    }

    .visi-box h3 {
        font-size: 24px;
        margin-bottom: 12px;
    }

    .visi-box p {
        font-size: 15px;
        line-height: 1.7;
    }

    .misi-box {
        margin-bottom: 30px;
    }

    .misi-box h3 {
        font-size: 24px;
    }

    .misi-grid {
        grid-template-columns: 1fr;
        gap: 18px;
    }

    .misi-item {
        gap: 15px;
        padding: 18px 20px;
        border-radius: 12px;
    }

    .misi-item .icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
        font-size: 16px;
    }

    .misi-item p {
        font-size: 14px;
        line-height: 1.6;
    }

    .misi-item:hover {
        transform: translateY(-2px);
    }

    /* Galeri Section */
    .galery-section {
        padding: 50px 20px 50px;
    }

    .galery-section .section-line {
        width: 100px;
        margin-bottom: 35px;
    }

    .container-galery {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .container-galery img {
        height: 180px;
        border-radius: 10px;
    }
}

/* MOBILE SMALL (max-width: 480px) */
@media (max-width: 480px) {
    .about-section {
        padding: 90px 15px 0;
    }

    .about-title h1 {
        font-size: 24px;
    }

    .about-content h2 {
        font-size: 18px;
        line-height: 1.3;
    }

    .about-content p {
        font-size: 13px;
    }

    .sejarah-section,
    .struktur-section,
    .visi-misi-section,
    .galery-section {
        padding-left: 15px;
        padding-right: 15px;
    }

    .section-title {
        font-size: 24px;
    }

    .sejarah-text h3 {
        font-size: 20px;
    }

    .sejarah-text h4 {
        font-size: 16px;
    }

    .sejarah-text p {
        font-size: 13px;
    }

    .dropcap::first-letter {
        font-size: 38px;
    }

    .visi-box h3 {
        font-size: 22px;
    }

    .visi-box p {
        font-size: 14px;
    }

    .misi-box h3 {
        font-size: 22px;
    }

    .misi-item {
        padding: 16px 18px;
    }

    .misi-item .icon {
        width: 36px;
        height: 36px;
        min-width: 36px;
        font-size: 15px;
    }

    .misi-item p {
        font-size: 13px;
    }

    .container-galery {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .container-galery img {
        height: 220px;
    }
}

/* LANDSCAPE MODE untuk Mobile */
@media (max-width: 767px) and (orientation: landscape) {
    .about-section {
        padding: 80px 20px 0;
    }

    .sejarah-grid {
        grid-template-columns: 1fr 1fr;
        gap: 25px;
    }

    .sejarah-image {
        margin-top: 0;
    }

    .misi-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .container-galery {
        grid-template-columns: repeat(4, 1fr);
    }

    .container-galery img {
        height: 150px;
    }
}

/* FIX untuk Struktur Organisasi Image pada Mobile */
@media (max-width: 767px) {
    .struktur-image {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .struktur-image img {
        min-width: 600px;
        width: auto;
        max-width: none;
    }
}

/* FIX untuk Video Embed Responsive */
@media (max-width: 767px) {
    .video-wrapper {
        padding-top: 56.25%;
        /* 16:9 Aspect Ratio */
    }
}
</style>

<section class="about-section">
    <div class="about-container">
        <div class="about-title">
            <h1>Tentang Kami</h1>
        </div>

        <div class="about-content">
            <h2>Encafe: Kantin Modern Fakultas Teknik UM Surabaya</h2>
            <p>
                Encafe merupakan kantin resmi yang berada di lingkungan Fakultas Teknik
                Universitas Muhammadiyah Surabaya. Kami hadir sebagai pusat kuliner dan
                produk UMKM yang menyediakan berbagai pilihan makanan, minuman, serta
                produk lokal untuk mahasiswa, dosen, dan masyarakat sekitar.

            </p>
            <p>
                Tidak hanya hadir secara offline melalui toko fisik, Encafe juga
                menghadirkan platform digital untuk memudahkan pelanggan dalam melihat
                produk, melakukan pemesanan, serta mendapatkan informasi terbaru dengan
                lebih praktis.
            </p>
            <p>
                Encafe juga membuka peluang bagi pelaku usaha untuk bergabung sebagai
                <strong>tenant</strong>, sehingga dapat memasarkan produknya baik secara
                langsung di lokasi maupun melalui sistem digital yang kami sediakan.
            </p>
        </div>
    </div>

    <?php
$videoUrl = getImg($conn, 'about_video');
if($videoUrl) {
  $embed = '';
  $host = parse_url($videoUrl, PHP_URL_HOST);
  $path = parse_url($videoUrl, PHP_URL_PATH);
  
  if(strpos($host, 'youtube.com') !== false){
    parse_str(parse_url($videoUrl, PHP_URL_QUERY), $params);
    if(isset($params['v'])) $embed = 'https://www.youtube.com/embed/' . $params['v'];
  }
  if(strpos($host, 'youtu.be') !== false){
    $embed = 'https://www.youtube.com/embed/' . trim($path, '/');
  }
  
  if($embed):
?>
    <div class="about-media">
        <div class="video-wrapper">
            <iframe src="<?= htmlspecialchars($embed) ?>" frameborder="0" allowfullscreen></iframe>
        </div>
    </div>
    <?php endif; } ?>

</section>

<section class="sejarah-section">
    <div class="container">
        <h2 class="section-title">SEJARAH KAMI</h2>
        <div class="section-line"></div>

        <div class="sejarah-grid">
            <div class="sejarah-text">
                <h3>Perjalanan Encafe</h3>
                <h4>Kantin Modern Berbasis Digital</h4>

                <p class="dropcap">
                    Encafe berawal dari kebutuhan akan sebuah kantin yang nyaman dan
                    representatif di lingkungan Fakultas Teknik Universitas Muhammadiyah Surabaya.
                    Sebagai pusat aktivitas mahasiswa, kehadiran kantin menjadi bagian penting
                    dalam menunjang kegiatan sehari-hari di kampus.
                </p>

                <p>
                    Seiring berjalannya waktu, Encafe tidak hanya berfungsi sebagai tempat makan,
                    tetapi juga berkembang menjadi wadah bagi pelaku UMKM untuk memasarkan
                    produk mereka secara langsung kepada civitas akademika.
                </p>

                <p>
                    Melihat potensi tersebut, Encafe mulai bertransformasi dengan menghadirkan
                    sistem digital yang memungkinkan produk-produk yang ada di kantin dapat
                    diakses secara online, sehingga jangkauan pasar menjadi lebih luas dan efisien.
                </p>

                <p>
                    Hingga saat ini, Encafe terus berkembang sebagai ekosistem yang
                    menghubungkan kantin fisik dengan platform digital, sekaligus membuka
                    peluang bagi tenant baru untuk tumbuh bersama di lingkungan kampus.
                </p>
            </div>

            <div class="sejarah-image">
                <img src="assets/img/candi-belahan.jpg" alt="Candi Belahan">
                <span class="image-caption">Encafe (Kantin Fakultas Teknik UMSURA)</span>
            </div>
        </div>
    </div>
</section>

<?php $strukturImg = getImg($conn, 'struktur_image'); ?>

<section class="struktur-section">
    <div class="container">
        <h2 class="section-title">STRUKTUR ORGANISASI</h2>
        <div class="section-line"></div>

        <div class="struktur-image">
            <img src="<?= $strukturImg ?>" alt="Struktur Organisasi Encafe">
            <span class="image-caption">Struktur Organisasi Encafe</span>
        </div>
    </div>
</section>

<section class="visi-misi-section">
    <div class="container">
        <h2 class="section-title">VISI & MISI</h2>
        <div class="section-line"></div>

        <div class="visi-box">
            <h3>Visi Kami</h3>
            <p>
                Menjadi kantin modern berbasis digital yang mendukung pertumbuhan UMKM
                serta memberikan pengalaman terbaik bagi civitas akademika.
            </p>
        </div>

        <div class="misi-box">
            <h3>Misi Kami</h3>
        </div>

        <div class="misi-grid">
            <div class="misi-item">
                <span class="icon"><i class="fas fa-store"></i></span>
                <p>Menyediakan kantin yang nyaman, bersih, dan modern di lingkungan kampus</p>
            </div>

            <div class="misi-item">
                <span class="icon"><i class="fas fa-utensils"></i></span>
                <p>Menyediakan beragam pilihan makanan dan minuman berkualitas</p>
            </div>

            <div class="misi-item">
                <span class="icon"><i class="fas fa-users"></i></span>
                <p>Menjadi wadah bagi UMKM dan tenant untuk berkembang bersama</p>
            </div>

            <div class="misi-item">
                <span class="icon"><i class="fas fa-laptop"></i></span>
                <p>Mengembangkan sistem digital untuk memudahkan akses dan pemesanan produk</p>
            </div>

            <div class="misi-item">
                <span class="icon"><i class="fas fa-handshake"></i></span>
                <p>Membangun kolaborasi antara mahasiswa, tenant, dan pengelola</p>
            </div>

            <div class="misi-item">
                <span class="icon"><i class="fas fa-chart-line"></i></span>
                <p>Meningkatkan daya saing UMKM melalui inovasi dan digitalisasi</p>
            </div>
        </div>
    </div>
</section>

<section class="galery-section">
    <div class="container">
        <h2 class="section-title">GALERI KAMI</h2>
        <div class="section-line"></div>

        <div class="container-galery">
            <?php
    for($i=1; $i<=12; $i++) {
        $img = getImg($conn, "gallery_$i");
        if($img):
    ?>
            <img src="<?= htmlspecialchars($img) ?>" alt="Galeri UMKM Wonosunyo" loading="lazy">
            <?php endif; } ?>
        </div>
    </div>
</section>

<?php include 'partials/footer.php'; ?>