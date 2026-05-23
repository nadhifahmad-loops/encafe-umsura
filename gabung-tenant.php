<?php
session_start();
include 'config/database.php';
$body_class = 'header-dark';
include 'partials/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

<?php
// Banner khusus tenant atau gunakan fallback
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='tenant_banner' LIMIT 1");
$banner = mysqli_fetch_assoc($q);
$bg_banner = $banner ? $banner['nilai'] : 'assets/img/tenant-default.jpg';
?>

<section class="hero-tenant" style="background-image: url('<?= $bg_banner ?>');">
    <div class="overlay">
        <span class="badge-mitra">Kemitraan UMKM</span>
        <h1>Jadi Mitra Tenant Encafe</h1>
        <p>Bergabunglah dengan kantin digital Fakultas Teknik UM Surabaya dan perluas jangkauan jualanmu ke ribuan
            mahasiswa.</p>
        <a href="#form-tenant" class="btn-cta-tenant">Daftarkan Usaha Anda</a>
    </div>
</section>

<section class="benefit-section">
    <div class="section-header">
        <h2>Mengapa Bergabung di Encafe?</h2>
        <p>Keuntungan yang akan Anda dapatkan sebagai mitra tenant kami</p>
    </div>

    <div class="benefit-grid">
        <div class="benefit-card tenant-card">
            <div class="icon-wrapper">
                <i class="fas fa-bullhorn"></i>
            </div>
            <h4>Jangkauan Mahasiswa</h4>
            <p>Produkmu langsung dilihat oleh mahasiswa Fakultas Teknik setiap hari tanpa perlu promosi ekstra.</p>
        </div>

        <div class="benefit-card tenant-card">
            <div class="icon-wrapper">
                <i class="fas fa-store"></i>
            </div>
            <h4>Penjualan Omnichannel</h4>
            <p>Maksimalkan jualanmu dari kantin fisik sekaligus melalui platform pemesanan digital Encafe.</p>
        </div>

        <div class="benefit-card tenant-card">
            <div class="icon-wrapper">
                <i class="fas fa-box-open"></i>
            </div>
            <h4>Manajemen Terpadu</h4>
            <p>Upload produk, atur stok, dan pantau grafik penjualan dengan sistem dashboard yang mudah digunakan.</p>
        </div>
    </div>
</section>

<section class="step-section-tenant">
    <div class="section-header">
        <h2>Alur Bergabung Tenant</h2>
        <p>Ikuti proses sederhana berikut hingga produk Anda siap tampil di Encafe</p>
    </div>

    <div class="timeline">
        <div class="timeline-line"></div>

        <div class="timeline-item">
            <div class="circle">1</div>
            <div class="content">
                <h4>Isi Formulir</h4>
                <p>Lengkapi data personal dan informasi usaha Anda di bagian bawah halaman ini.</p>
            </div>
        </div>

        <div class="timeline-item">
            <div class="circle">2</div>
            <div class="content">
                <h4>Verifikasi Admin</h4>
                <p>Tim kami akan meninjau dan memastikan kesesuaian data usaha yang didaftarkan.</p>
            </div>
        </div>

        <div class="timeline-item">
            <div class="circle">3</div>
            <div class="content">
                <h4>Dapat Akun</h4>
                <p>Kredensial login (username & password) khusus akun tenant akan dikirimkan ke Anda.</p>
            </div>
        </div>

        <div class="timeline-item">
            <div class="circle">4</div>
            <div class="content">
                <h4>Login Dashboard</h4>
                <p>Masuk ke dalam sistem Encafe menggunakan akun yang telah diberikan.</p>
            </div>
        </div>

        <div class="timeline-item">
            <div class="circle">5</div>
            <div class="content">
                <h4>Upload Produk</h4>
                <p>Tambahkan foto menu, deskripsi, harga, dan ketersediaan stok produk Anda.</p>
            </div>
        </div>

        <div class="timeline-item">
            <div class="circle"><i class="fas fa-check"></i></div>
            <div class="content">
                <h4>Mulai Berjualan</h4>
                <p>Setelah ditinjau, produk Anda akan langsung tampil dan bisa dibeli oleh mahasiswa.</p>
            </div>
        </div>
    </div>
</section>

<section class="form-section-bg" id="form-tenant">
    <div class="form-wrapper tenant-form-wrapper">
        <div class="form-header">
            <h2>Formulir Pendaftaran</h2>
            <p>Mohon lengkapi data usaha Anda dengan detail dan akurat</p>
        </div>

        <form method="post" enctype="multipart/form-data" action="proses-gabung-tenant.php">

            <div class="form-section-title">
                <span>Informasi Pemilik</span>
            </div>
            <div class="row">
                <div class="input-group">
                    <label>Nama Lengkap <span class="required">*</span></label>
                    <input type="text" name="nama" placeholder="Sesuai KTP" required>
                </div>
                <div class="input-group">
                    <label>Nomor WhatsApp <span class="required">*</span></label>
                    <input type="number" name="wa" placeholder="Contoh: 0812xxxx" required>
                </div>
            </div>

            <div class="form-section-title">
                <span>Informasi Usaha</span>
            </div>
            <div class="input-group">
                <label>Nama Brand / Toko <span class="required">*</span></label>
                <input type="text" name="nama_toko" placeholder="Contoh: Keripik Betro Jaya" required>
            </div>

            <div class="form-section-title">
                <span>Lokasi Usaha</span>
            </div>
            <div class="input-group">
                <label>Alamat Lengkap <span class="required">*</span></label>
                <input type="text" id="alamat" name="alamat_usaha" placeholder="Ketik detail alamat usaha..."
                    onkeyup="cariAlamat()" required>
            </div>

            <div class="map-container">
                <button type="button" onclick="getLocation()" class="btn-lokasi">
                    <i class="fas fa-location-crosshairs"></i> Gunakan Lokasi Saat Ini
                </button>
                <div id="map" style="height:350px;"></div>
            </div>

            <input type="hidden" name="lat" id="lat">
            <input type="hidden" name="lng" id="lng">

            <div class="container-button">
                <button type="submit" class="btn-submit-tenant" id="btnSubmit">
                    Kirim Pendaftaran Mitra
                </button>
            </div>
        </form>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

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

<script>
// Skrip Peta tidak diubah, tetap mempertahankan logika yang sudah berjalan baik
var map = L.map('map').setView([-7.2575, 112.7521], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

var marker = L.marker([-7.2575, 112.7521], {
    draggable: true
}).addTo(map);

document.getElementById('lat').value = -7.2575;
document.getElementById('lng').value = 112.7521;

marker.on('dragend', function(e) {
    var position = marker.getLatLng();
    document.getElementById('lat').value = position.lat;
    document.getElementById('lng').value = position.lng;
    updateAlamat(position.lat, position.lng);
});

map.on('click', function(e) {
    marker.setLatLng(e.latlng);
    document.getElementById('lat').value = e.latlng.lat;
    document.getElementById('lng').value = e.latlng.lng;
    updateAlamat(e.latlng.lat, e.latlng.lng);
});

let delayReverse;

function updateAlamat(lat, lng) {
    clearTimeout(delayReverse);
    delayReverse = setTimeout(() => {
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
            .then(response => response.json())
            .then(data => {
                if (data && data.display_name) {
                    document.getElementById('alamat').value = data.display_name;
                } else {
                    document.getElementById('alamat').value = "Alamat tidak ditemukan";
                }
            })
            .catch(err => {
                console.log(err);
                document.getElementById('alamat').value = "Gagal mengambil alamat";
            });
    }, 500);
}

document.querySelector("form").addEventListener("submit", function() {
    const btn = document.getElementById("btnSubmit");
    btn.innerHTML = "<i class='fas fa-spinner fa-spin'></i> Memproses...";
    btn.disabled = true;
});

function getLocation() {
    document.getElementById('map').scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            var lat = position.coords.latitude;
            var lng = position.coords.longitude;

            map.setView([lat, lng], 16);
            marker.setLatLng([lat, lng]);

            document.getElementById('lat').value = lat;
            document.getElementById('lng').value = lng;

            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.display_name) {
                        document.getElementById('alamat').value = data.display_name;
                    } else {
                        document.getElementById('alamat').value = "Alamat tidak ditemukan";
                    }
                })
                .catch(err => {
                    console.log(err);
                    document.getElementById('alamat').value = "Gagal mengambil alamat";
                });

        }, function(error) {
            alert("Gagal mengambil lokasi. Pastikan izin lokasi diaktifkan pada browser/HP Anda.");
        });
    } else {
        alert("Browser tidak mendukung fitur lokasi (geolocation)");
    }
}

let delayTimer;

function cariAlamat() {
    clearTimeout(delayTimer);
    delayTimer = setTimeout(function() {
        let query = document.getElementById('alamat').value;
        if (query.length < 5) return;

        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${query}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    let lat = data[0].lat;
                    let lon = data[0].lon;

                    map.setView([lat, lon], 16);
                    marker.setLatLng([lat, lon]);

                    document.getElementById('lat').value = lat;
                    document.getElementById('lng').value = lon;
                }
            })
            .catch(err => console.log(err));
    }, 800);
}
</script>

<?php include 'partials/footer.php'; ?>

<style>
/* ========================================================
   CSS CLEAN & MODERN UNTUK HALAMAN TENANT
   ======================================================== */
:root {
    --primary: #10b981;
    /* Emerald 500 */
    --primary-hover: #059669;
    /* Emerald 600 */
    --bg-light: #f8fafc;
    /* Slate 50 */
    --text-dark: #0f172a;
    /* Slate 900 */
    --text-muted: #64748b;
    /* Slate 500 */
    --border-color: #e2e8f0;
    /* Slate 200 */
    --surface: #ffffff;
    --radius-xl: 24px;
    --radius-lg: 16px;
    --radius-md: 12px;
}

body {
    background-color: var(--bg-light);
    color: var(--text-dark);
}

/* --- TYPOGRAPHY & LAYOUT --- */
section {
    padding: 100px 20px;
}

.section-header {
    text-align: center;
    max-width: 600px;
    margin: 0 auto 50px auto;
}

.section-header h2 {
    font-size: 36px;
    font-weight: 800;
    color: var(--text-dark);
    margin-bottom: 16px;
    letter-spacing: -0.5px;
}

.section-header p {
    font-size: 16px;
    color: var(--text-muted);
    line-height: 1.6;
}

/* --- HERO SECTION --- */
.hero-tenant {
    position: relative;
    height: 75vh;
    min-height: 500px;
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: center;
    justify-content: center;
}

.hero-tenant .overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(15, 23, 42, 0.85) 0%, rgba(15, 23, 42, 0.6) 100%);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 20px;
}

.badge-mitra {
    background: rgba(16, 185, 129, 0.2);
    color: #34d399;
    border: 1px solid rgba(52, 211, 153, 0.3);
    padding: 6px 16px;
    border-radius: 50px;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 24px;
}

.hero-tenant h1 {
    font-size: 52px;
    font-weight: 800;
    color: #fff;
    letter-spacing: -1px;
    margin-bottom: 20px;
    line-height: 1.15;
}

.hero-tenant p {
    font-size: 18px;
    color: #cbd5e1;
    max-width: 650px;
    margin-bottom: 40px;
    line-height: 1.6;
}

.btn-cta-tenant {
    background: var(--primary);
    color: #fff;
    padding: 16px 40px;
    border-radius: 50px;
    font-size: 16px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 4px 14px 0 rgba(16, 185, 129, 0.39);
}

.btn-cta-tenant:hover {
    background: var(--primary-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
    color: #fff;
}

/* --- BENEFIT SECTION --- */
.benefit-section {
    background: var(--surface);
}

.benefit-grid {
    max-width: 1100px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
}

.tenant-card {
    padding: 40px 30px;
    border-radius: var(--radius-xl);
    background: var(--surface);
    border: 1px solid var(--border-color);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    transition: all 0.3s ease;
    text-align: center;
}

.tenant-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    border-color: #a7f3d0;
}

.tenant-card .icon-wrapper {
    width: 72px;
    height: 72px;
    background: #ecfdf5;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    color: var(--primary);
    font-size: 32px;
    transform: rotate(-5deg);
    transition: transform 0.3s ease;
}

.tenant-card:hover .icon-wrapper {
    transform: rotate(0deg) scale(1.1);
    background: var(--primary);
    color: #fff;
}

.tenant-card h4 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 12px;
    color: var(--text-dark);
}

.tenant-card p {
    color: var(--text-muted);
    line-height: 1.6;
    font-size: 15px;
}

/* --- TIMELINE / CARA BERGABUNG --- */
.step-section-tenant {
    background: var(--bg-light);
}

.timeline {
    position: relative;
    max-width: 800px;
    margin: 0 auto;
}

.timeline-line {
    position: absolute;
    left: 28px;
    top: 20px;
    bottom: 20px;
    width: 2px;
    background: var(--border-color);
}

.timeline-item {
    display: flex;
    align-items: flex-start;
    gap: 24px;
    margin-bottom: 24px;
    position: relative;
}

.timeline-item:last-child {
    margin-bottom: 0;
}

.circle {
    width: 58px;
    height: 58px;
    border-radius: 50%;
    background: var(--surface);
    border: 2px solid var(--border-color);
    color: var(--text-muted);
    font-size: 20px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.timeline-item:hover .circle {
    border-color: var(--primary);
    color: var(--primary);
    background: #ecfdf5;
    box-shadow: 0 0 0 6px rgba(16, 185, 129, 0.1);
}

.timeline-item .content {
    background: var(--surface);
    padding: 24px 30px;
    border-radius: var(--radius-lg);
    border: 1px solid var(--border-color);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    flex: 1;
    transition: all 0.3s ease;
}

.timeline-item:hover .content {
    transform: translateX(5px);
    border-color: #cbd5e1;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

.timeline-item h4 {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 6px;
    color: var(--text-dark);
}

.timeline-item p {
    font-size: 15px;
    color: var(--text-muted);
    margin: 0;
    line-height: 1.5;
}

/* --- FORMULIR --- */
.form-section-bg {
    background: linear-gradient(180deg, var(--bg-light) 0%, #e2e8f0 100%);
    padding: 40px 20px 100px;
}

.form-header {
    text-align: center;
    margin-bottom: 40px;
}

.form-header h2 {
    font-size: 32px;
    font-weight: 800;
    margin-bottom: 8px;
}

.form-header p {
    color: var(--text-muted);
}

.tenant-form-wrapper {
    background: var(--surface);
    max-width: 800px;
    margin: 0 auto;
    padding: 48px;
    border-radius: var(--radius-xl);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.6);
}

.form-section-title {
    display: flex;
    align-items: center;
    margin: 36px 0 24px;
}

.form-section-title span {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--primary);
    background: #ecfdf5;
    padding: 6px 16px;
    border-radius: 50px;
}

.form-section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border-color);
    margin-left: 16px;
}

.row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}

.input-group {
    margin-bottom: 24px;
}

.tenant-form-wrapper label {
    font-size: 14px;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 8px;
    display: block;
}

.required {
    color: #ef4444;
}

.tenant-form-wrapper input,
.tenant-form-wrapper select {
    width: 100%;
    padding: 16px 20px;
    background: #f8fafc;
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    font-size: 15px;
    color: var(--text-dark);
    transition: all 0.2s ease;
}

.tenant-form-wrapper input:focus,
.tenant-form-wrapper select:focus {
    background: var(--surface);
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
    outline: none;
}

/* Map Style */
.map-container {
    position: relative;
    margin-bottom: 30px;
}

#map {
    border-radius: var(--radius-md);
    border: 1px solid var(--border-color);
    z-index: 1;
}

.btn-lokasi {
    position: absolute;
    top: -50px;
    right: 0;
    background: var(--surface);
    color: var(--text-dark);
    border: 1px solid var(--border-color);
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
}

.btn-lokasi:hover {
    color: var(--primary);
    border-color: var(--primary);
    background: #ecfdf5;
}

.btn-submit-tenant {
    width: 100%;
    background: var(--primary);
    color: #fff;
    padding: 18px;
    border: none;
    border-radius: var(--radius-md);
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 10px;
    box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);
}

.btn-submit-tenant:hover {
    background: var(--primary-hover);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
}

/* --- RESPONSIVE DESIGN --- */
@media (max-width: 1024px) {
    .hero-tenant h1 {
        font-size: 44px;
    }

    .tenant-form-wrapper {
        padding: 40px 30px;
    }
}

@media (max-width: 768px) {
    section {
        padding: 60px 15px;
    }

    .section-header h2 {
        font-size: 28px;
    }

    .hero-tenant {
        height: 60vh;
        min-height: 400px;
    }

    .hero-tenant h1 {
        font-size: 36px;
    }

    .row {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .timeline-line {
        left: 24px;
    }

    .circle {
        width: 48px;
        height: 48px;
        font-size: 16px;
    }

    .timeline-item .content {
        padding: 20px;
    }

    .tenant-form-wrapper {
        padding: 30px 20px;
        border-radius: 20px;
    }

    .btn-lokasi {
        position: relative;
        top: 0;
        width: 100%;
        margin-bottom: 12px;
    }
}

@media (max-width: 480px) {
    .hero-tenant h1 {
        font-size: 30px;
    }

    .hero-tenant p {
        font-size: 15px;
    }

    .btn-cta-tenant {
        padding: 14px 30px;
        width: 100%;
        text-align: center;
    }

    .timeline-item {
        gap: 16px;
    }

    .circle {
        width: 40px;
        height: 40px;
        font-size: 14px;
        border-width: 1px;
    }

    .timeline-line {
        left: 20px;
    }

    .timeline-item .content {
        padding: 16px;
    }

    .timeline-item h4 {
        font-size: 16px;
    }

    .timeline-item p {
        font-size: 14px;
    }
}
</style>