<?php
session_start();
include 'config/database.php';

// Ambil banner dari database
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='reseller_banner' LIMIT 1");
$d = mysqli_fetch_assoc($q);
$bg_banner = !empty($d['nilai']) ? $d['nilai'] : 'assets/img/defaults/default-reseller-bg.jpg';

$body_class = 'header-dark';
include 'partials/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<section class="hero-reseller" style="background-image: url('<?= $bg_banner ?>');"> 
  <div class="overlay">
    <h1>Gabung Jadi Reseller UMKM Betro</h1>
    <p>Dapatkan harga khusus reseller dan peluang usaha bersama UMKM lokal Betro</p>
    <a href="#form-wrapper" class="btn-cta">Daftar Sekarang</a>
  </div>
</section>

<section class="benefit-section">
  <h2>Keuntungan Menjadi Reseller</h2>
  <div class="benefit-grid">
    <div class="benefit-card">
      <i class="fas fa-tag"></i>
      <h4>Harga Khusus Reseller</h4>
      <p>Dapatkan harga lebih murah untuk margin keuntungan maksimal</p>
    </div>
    <div class="benefit-card">
      <i class="fas fa-globe"></i>
      <h4>Produk Lokal Berkualitas</h4>
      <p>Produk asli UMKM Betro terjamin kualitasnya</p>
    </div>
    <div class="benefit-card">
      <i class="fas fa-chart-line"></i>
      <h4>Potensi Keuntungan Besar</h4>
      <p>Cocok untuk usaha rumahan maupun online shop</p>
    </div>
  </div>
</section>

<section class="step-section">
  <h2>Cara Bergabung Menjadi Reseller</h2>
  <div class="step-grid">
    <div class="step">
      <span><i class="fa-solid fa-1"></i></span>
      <p>Isi Formulir Pendaftaran dibawah ini</p>
    </div>
    <div class="step">
      <span><i class="fa-solid fa-2"></i></span>
      <p>Menunggu Konfirmasi dari Admin</p>
    </div>
    <div class="step">
      <span><i class="fa-solid fa-3"></i></span>
      <p>Dapatkan Konfirmasi Persetujuan Melalui WhatsApp</p>
    </div>
    <div class="step">
      <span><i class="fa-solid fa-4"></i></span>
      <p>Mulai Berjualan</p>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if(isset($_SESSION['alert'])): ?>
<script>
Swal.fire({
  toast: true,
  position: 'top-end',
  icon: '<?= $_SESSION['alert']['type'] ?>',
  title: '<?= $_SESSION['alert']['message'] ?>',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true
});
</script>
<?php unset($_SESSION['alert']); endif; ?>

<div class="form-wrapper" id="form-wrapper">
  <h2>Formulir Pendaftaran</h2>

  <form method="post" enctype="multipart/form-data" action="proses-gabung-reseller.php">

    <label>Nama Lengkap *</label>
    <input type="text" name="nama" required>

    <label>Nomor HP *</label>
    <input type="text" name="wa" required>

    <label>Alamat *</label>
    <input type="text" name="alamat" required>

    <label>NPWP *</label>
    <input type="text" name="npwp" required>

    <label>No KTP *</label>
    <input type="text" name="ktp" required>

    <label>Upload KTP *</label>
    <input type="file" name="foto_ktp" required>

    <h4>Pilih Produk</h4>
    <p class="hint">Scroll untuk melihat lebih banyak produk</p>

    <?php $produk = mysqli_query($conn,"SELECT * FROM produk WHERE bisa_reseller=1 AND is_aktif=1"); ?>

    <div class="produk-container">
      <div class="produk-list">
        <?php while($p=mysqli_fetch_assoc($produk)): ?>
          <label class="produk-card">
            <input type="checkbox" name="produk[]" value="<?= $p['id'] ?>">
            <div class="produk-content">
              <strong><?= $p['nama_produk'] ?></strong>
              <span>Produk UMKM</span>
            </div>
            <span class="checkmark"></span>
          </label>
        <?php endwhile ?>
      </div>
    </div>

    <button type="submit" class="btn-submit">Submit</button>

  </form>
</div>

<?php include 'partials/footer.php'; ?>

<style>
* { box-sizing: border-box; }
body{ font-family: 'Segoe UI', sans-serif; background:#f6f7f9; color:#333; }
h1,h2,h3,h4{ margin:0 0 15px; }
section{ padding:80px 20px; }

.hero-reseller{
  position: relative;
  height: 70vh;
  background-size: cover;
  background-position: center;
  color: #fff;
}

.hero-reseller .overlay{
  position:absolute;
  inset:0;
  background:rgba(0,0,0,.55);
  display:flex;
  flex-direction:column;
  justify-content:center;
  align-items:center;
  text-align:center;
  color:#fff;
}

.hero-reseller h1{ font-size:38px; margin-bottom:10px; }
.hero-reseller p{ max-width:600px; margin-bottom:25px; }

.btn-cta{
  background:#084d3a;
  color:#fff;
  padding:14px 28px;
  border-radius:8px;
  text-decoration:none;
  font-weight:600;
}

.btn-cta:hover{ background:#0a6b4e; }

.benefit-section{
  background:#fff;
  text-align:center;
}

.benefit-grid{
  max-width:1100px;
  margin:40px auto 0;
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
  gap:25px;
}

.benefit-card{
  background:#f9fafb;
  padding:30px 20px;
  border-radius:14px;
}

.benefit-card i{
  font-size:32px;
  width:55px;
  margin-bottom:15px;
}

.step-section{
  background:#f6f7f9;
  text-align:center;
}

.step-grid{
  max-width:900px;
  margin:40px auto 0;
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
  gap:20px;
}

.step{
  background:#fff;
  border-radius:14px;
  padding:25px;
}

.step span{
  display:inline-flex;
  width:45px;
  height:45px;
  background:#0a6b4e;
  color:#fff;
  align-items:center;
  justify-content:center;
  border-radius:50%;
  font-weight:700;
  margin-bottom:10px;
}

.step p{
  font-size:14px;
  font-weight:600;
}

.form-wrapper{
  max-width:650px;
  margin:0 auto 120px;
  background:#fff;
  padding:40px 28px;
  border-radius:16px;
  border:2px solid #e0e0e0;
}

.form-wrapper h2{
  text-align:center;
  margin-bottom:30px;
}

.form-wrapper label{
  font-size:14px;
  font-weight:600;
  display:block;
  margin-bottom:6px;
}

.form-wrapper input,
.form-wrapper select{
  width:100%;
  padding:12px 14px;
  border-radius:8px;
  border:1px solid #dcdcdc;
  margin-bottom:18px;
  font-size:14px;
}

.form-wrapper input:focus,
.form-wrapper select:focus{
  outline:none;
  border-color:#0a6b4e;
}

.form-wrapper h4{
  margin:30px 0 15px;
}

.hint{
  font-size:13px;
  color:#777;
  margin-bottom:15px;
}

.produk-container {
  max-height: 300px;
  overflow-y: auto;
  padding: 10px;
  background: #fdfdfd;
  border: 1px solid #eee;
  border-radius: 10px;
  margin-bottom: 30px;
}

.produk-container::-webkit-scrollbar { width: 6px; }
.produk-container::-webkit-scrollbar-track { background: #f1f1f1; }
.produk-container::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }
.produk-container::-webkit-scrollbar-thumb:hover { background: #0a6b4e; }

.produk-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 12px;
}

.produk-card {
  padding: 12px 15px;
  display: flex;
  align-items: center;
  gap: 12px;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  cursor: pointer;
  transition: 0.3s;
  background: #fff;
}

.produk-card:hover{
  border-color:#0a6b4e;
  transform:translateY(-2px);
  box-shadow:0 6px 18px rgba(0,0,0,.06);
}

.produk-card input{
  display:none;
}

.produk-content strong{
  display:block;
  font-size:14px;
  margin-bottom:3px;
}

.produk-content span{
  font-size:11px;
  color:#777;
}

.checkmark{
  width:22px;
  height:22px;
  border-radius:50%;
  border:2px solid #cbd5e1;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:14px;
  color:#fff;
  transition:.25s;
  margin-left: auto;
}

.produk-card input:checked ~ .checkmark{
  background:#084d3a;
  border-color:#0a6b4e;
}

.produk-card input:checked ~ .checkmark::after{
  content:"✓";
}

.produk-card input:checked ~ .produk-content strong{
  color:#0a6b4e;
}

.btn-submit{
  width:100%;
  background:#084d3a;
  color:#fff;
  padding:15px;
  border:none;
  border-radius:10px;
  font-size:16px;
  font-weight:700;
  cursor:pointer;
}

.btn-submit:hover{
  background:#0a6b4e;
}

@media(max-width:768px){
  .hero-reseller h1{ font-size:28px; }
  .form-wrapper{ padding:25px; }
}

/* ========================================
   RESPONSIVE CSS UNTUK GABUNG-RESELLER.PHP
   ======================================== */

/* TABLET (768px - 1024px) */
@media (max-width: 1024px) {
    .hero-reseller {
        height: 60vh;
        min-height: 450px;
    }

    .hero-reseller h1 {
        font-size: 32px;
        padding: 0 20px;
    }

    .hero-reseller p {
        max-width: 500px;
        padding: 0 20px;
    }

    .benefit-section,
    .step-section {
        padding: 60px 20px;
    }

    .benefit-grid {
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 20px;
        max-width: 900px;
    }

    .benefit-card {
        padding: 25px 18px;
    }

    .step-grid {
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 18px;
        max-width: 800px;
    }

    .form-wrapper {
        max-width: 550px;
        padding: 35px 25px;
        margin: 0 20px 100px;
    }

    .produk-list {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    }
}

/* MOBILE (max-width: 767px) */
@media (max-width: 767px) {
    section {
        padding: 60px 15px;
    }

    /* Hero Section */
    .hero-reseller {
        height: 50vh;
        min-height: 380px;
    }

    .hero-reseller h1 {
        font-size: 26px;
        margin-bottom: 8px;
        padding: 0 15px;
        line-height: 1.3;
    }

    .hero-reseller p {
        font-size: 15px;
        max-width: 100%;
        padding: 0 15px;
        margin-bottom: 20px;
    }

    .btn-cta {
        padding: 12px 24px;
        font-size: 15px;
        border-radius: 7px;
    }

    /* Benefit Section */
    .benefit-section h2 {
        font-size: 24px;
        margin-bottom: 10px;
    }

    .benefit-grid {
        grid-template-columns: 1fr;
        gap: 18px;
        margin-top: 30px;
    }

    .benefit-card {
        padding: 25px 20px;
        border-radius: 12px;
    }

    .benefit-card i {
        font-size: 28px;
        width: 50px;
        margin-bottom: 12px;
    }

    .benefit-card h4 {
        font-size: 17px;
        margin-bottom: 8px;
    }

    .benefit-card p {
        font-size: 14px;
        line-height: 1.6;
    }

    /* Step Section */
    .step-section h2 {
        font-size: 24px;
    }

    .step-grid {
        grid-template-columns: 1fr;
        gap: 15px;
        margin-top: 30px;
    }

    .step {
        padding: 20px;
        border-radius: 12px;
    }

    .step span {
        width: 40px;
        height: 40px;
        font-size: 18px;
        margin-bottom: 8px;
    }

    .step span i {
        font-size: 18px;
    }

    .step p {
        font-size: 13px;
        line-height: 1.5;
    }

    /* Form Wrapper */
    .form-wrapper {
        max-width: 100%;
        margin: 0 15px 80px;
        padding: 30px 20px;
        border-radius: 12px;
    }

    .form-wrapper h2 {
        font-size: 22px;
        margin-bottom: 25px;
    }

    .form-wrapper label {
        font-size: 13px;
        margin-bottom: 5px;
    }

    .form-wrapper input,
    .form-wrapper select {
        padding: 11px 12px;
        font-size: 14px;
        margin-bottom: 15px;
        border-radius: 8px;
    }

    .form-wrapper h4 {
        margin: 25px 0 12px;
        font-size: 16px;
    }

    .hint {
        font-size: 12px;
        margin-bottom: 12px;
    }

    /* Produk Container */
    .produk-container {
        max-height: 350px;
        padding: 8px;
        border-radius: 8px;
        margin-bottom: 25px;
    }

    .produk-list {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .produk-card {
        padding: 12px 14px;
        gap: 10px;
        border-radius: 10px;
    }

    .produk-content strong {
        font-size: 13px;
        margin-bottom: 2px;
    }

    .produk-content span {
        font-size: 11px;
    }

    .checkmark {
        width: 20px;
        height: 20px;
        font-size: 12px;
    }

    .btn-submit {
        padding: 13px;
        font-size: 15px;
        border-radius: 8px;
    }
}

/* MOBILE SMALL (max-width: 480px) */
@media (max-width: 480px) {
    .hero-reseller {
        height: 45vh;
        min-height: 350px;
    }

    .hero-reseller h1 {
        font-size: 22px;
    }

    .hero-reseller p {
        font-size: 14px;
    }

    .btn-cta {
        padding: 11px 22px;
        font-size: 14px;
    }

    .benefit-section h2,
    .step-section h2 {
        font-size: 20px;
    }

    .benefit-card {
        padding: 20px 18px;
    }

    .benefit-card h4 {
        font-size: 16px;
    }

    .benefit-card p {
        font-size: 13px;
    }

    .step {
        padding: 18px;
    }

    .step span {
        width: 38px;
        height: 38px;
        font-size: 16px;
    }

    .step p {
        font-size: 12px;
    }

    .form-wrapper {
        padding: 25px 18px;
    }

    .form-wrapper h2 {
        font-size: 20px;
    }

    .form-wrapper input,
    .form-wrapper select {
        padding: 10px;
        font-size: 13px;
    }

    .produk-container {
        max-height: 300px;
    }

    .produk-card {
        padding: 10px 12px;
    }

    .produk-content strong {
        font-size: 12px;
    }

    .produk-content span {
        font-size: 10px;
    }

    .checkmark {
        width: 18px;
        height: 18px;
    }
}

/* LANDSCAPE MODE untuk Mobile */
@media (max-width: 767px) and (orientation: landscape) {
    .hero-reseller {
        height: 70vh;
    }

    .step-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .benefit-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .produk-list {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* FIX untuk Scrollable Product List */
@media (max-width: 767px) {
    .produk-container::-webkit-scrollbar {
        width: 5px;
    }

    .produk-container::-webkit-scrollbar-track {
        background: #f5f5f5;
        border-radius: 10px;
    }

    .produk-container::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 10px;
    }

    .produk-container::-webkit-scrollbar-thumb:hover {
        background: #0a6b4e;
    }
}

/* Accessibility Improvements */
@media (max-width: 767px) {
    .btn-cta:active,
    .btn-submit:active {
        transform: scale(0.98);
    }

    .produk-card:active {
        transform: scale(0.98);
    }
}

/* Loading Optimization for Mobile */
@media (max-width: 767px) {
    .hero-reseller {
        background-attachment: scroll; /* Fix parallax on mobile */
    }
}
</style>