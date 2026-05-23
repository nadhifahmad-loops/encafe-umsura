<?php
session_start();
include 'config/database.php';
$body_class = 'header-dark';
include 'partials/header.php';
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<section class="hero-mitra">
    <div class="overlay">
        <h1>Bergabung Bersama UMKM Betro</h1>
        <p>Pilih jalur kemitraan yang sesuai dengan profil usaha atau keinginan Anda</p>
    </div>
</section>

<section class="mitra-selection">
    <div class="container">
        <div class="mitra-grid">
            
            <div class="mitra-card">
                <div class="icon-box blue">
                    <i class="fas fa-store"></i>
                </div>
                <h3>Gabung Sebagai Tenant</h3>
                <p>Khusus bagi Anda <strong>pemilik produk (UMKM)</strong> di wilayah Betro yang ingin memasarkan produk di platform kami.</p>
                <ul class="benefit-list">
                    <li><i class="fas fa-check"></i> Akses pasar lebih luas</li>
                    <li><i class="fas fa-check"></i> Promosi produk gratis</li>
                    <li><i class="fas fa-check"></i> Pendataan UMKM Desa</li>
                </ul>
                <a href="gabung-tenant.php" class="btn-mitra btn-tenant">Daftar Tenant</a>
            </div>

            <div class="mitra-card">
                <div class="icon-box green">
                    <i class="fas fa-handshake"></i>
                </div>
                <h3>Gabung Sebagai Reseller</h3>
                <p>Bagi Anda yang ingin <strong>menjual kembali</strong> produk-produk UMKM Betro dan mendapatkan keuntungan margin.</p>
                <ul class="benefit-list">
                    <li><i class="fas fa-check"></i> Harga khusus reseller</li>
                    <li><i class="fas fa-check"></i> Tanpa perlu stok barang</li>
                    <li><i class="fas fa-check"></i> Produk terkurasi</li>
                </ul>
                <a href="gabung-reseller.php" class="btn-mitra btn-reseller">Daftar Reseller</a>
            </div>

        </div>
    </div>
</section>

<style>
/* CSS KHUSUS HALAMAN JADI MITRA */
.hero-mitra {
    height: 45vh;
    background: url('assets/img/mitra-bg.jpg') center/cover; /* Ganti dengan gambar suasana pasar/umkm */
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-align: center;
}
.hero-mitra .overlay {
    position: absolute; inset: 0;
    background: rgba(0, 0, 0, 0.6);
    display: flex; flex-direction: column; justify-content: center; padding: 20px;
}
.hero-mitra h1 { font-size: 2.5rem; margin-bottom: 10px; }

.mitra-selection { padding: 80px 20px; background: #f8f9fa; }
.container { max-width: 1000px; margin: 0 auto; }

.mitra-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 40px;
}

.mitra-card {
    background: #fff;
    padding: 40px 30px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    transition: transform 0.3s ease;
    border: 1px solid #eee;
    display: flex;
    flex-direction: column;
}
.mitra-card:hover { transform: translateY(-10px); }

.icon-box {
    width: 80px; height: 80px;
    margin: 0 auto 20px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 30px;
}
.icon-box.blue { background: #e0e7ff; color: #4338ca; }
.icon-box.green { background: #dcfce7; color: #15803d; }

.mitra-card h3 { margin-bottom: 15px; color: #333; }
.mitra-card p { font-size: 15px; color: #666; line-height: 1.6; margin-bottom: 20px; }

.benefit-list {
    list-style: none; padding: 0; margin: 0 0 30px 0;
    text-align: left; flex-grow: 1;
}
.benefit-list li { margin-bottom: 10px; font-size: 14px; color: #555; }
.benefit-list i { color: #15803d; margin-right: 10px; }

.btn-mitra {
    display: block;
    padding: 15px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    transition: 0.3s;
}
.btn-tenant { background: #4338ca; color: white; }
.btn-tenant:hover { background: #3730a3; }
.btn-reseller { background: #15803d; color: white; }
.btn-reseller:hover { background: #166534; }

@media (max-width: 768px) {
    .hero-mitra h1 { font-size: 1.8rem; }
    .mitra-grid { gap: 20px; }
}
</style>

<?php include 'partials/footer.php'; ?>