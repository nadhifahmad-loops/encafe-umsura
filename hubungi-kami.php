<?php 
session_start(); 
$body_class = 'header-light';
include 'partials/header.php'; 
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
/* ========================================
   CSS MODERN UNTUK HUBUNGI KAMI
   ======================================== */
:root {
    --primary-color: #0a6b4e;
    --primary-hover: #085a3e;
    --secondary-color: #f1f5f9;
    --text-dark: #1e293b;
    --text-muted: #64748b;
    --bg-light: #f8fafc;
    --white: #ffffff;
    --border-light: #e2e8f0;
}

body {
    background-color: var(--bg-light);
}

.contact-section {
    padding: 160px 20px 80px;
}

.contact-container {
    max-width: 1100px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: start;
    /* Align to top for better balance */
}

/* --- Left Side: Info --- */
.contact-info {
    padding-right: 20px;
}

.sub-title {
    color: var(--primary-color);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-size: 13px;
    display: inline-block;
    margin-bottom: 12px;
    background: #e6f4ea;
    padding: 6px 14px;
    border-radius: 20px;
}

.contact-info h2 {
    font-size: 42px;
    font-weight: 800;
    color: var(--text-dark);
    margin-bottom: 20px;
    line-height: 1.2;
}

.desc {
    color: var(--text-muted);
    font-size: 16px;
    line-height: 1.7;
    margin-bottom: 40px;
}

.info-list {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.info-item {
    display: flex;
    gap: 18px;
    align-items: flex-start;
}

.icon-box {
    width: 54px;
    height: 54px;
    background: var(--white);
    color: var(--primary-color);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    font-size: 22px;
    flex-shrink: 0;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-light);
    transition: all 0.3s ease;
}

.info-item:hover .icon-box {
    background: var(--primary-color);
    color: var(--white);
    transform: translateY(-3px);
}

.info-item-content {
    flex: 1;
}

.info-item strong {
    display: block;
    font-size: 18px;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 6px;
}

.info-item p,
.info-item a {
    color: var(--text-muted);
    font-size: 15px;
    line-height: 1.6;
    margin: 0;
    text-decoration: none;
    transition: color 0.3s ease;
}

.info-item a:hover {
    color: var(--primary-color);
    font-weight: 600;
}

.social-wrapper {
    margin-top: 50px;
    padding-top: 30px;
    border-top: 1px solid var(--border-light);
}

.social-wrapper span {
    font-size: 15px;
    font-weight: 600;
    color: var(--text-dark);
    display: block;
    margin-bottom: 16px;
}

.social-icon {
    display: flex;
    gap: 15px;
}

.social-icon a {
    width: 48px;
    height: 48px;
    background: var(--white);
    border: 1px solid var(--border-light);
    color: var(--text-muted);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.3s ease;
    font-size: 18px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.social-icon a:hover {
    background: var(--primary-color);
    color: var(--white);
    border-color: var(--primary-color);
    transform: translateY(-4px);
    box-shadow: 0 6px 15px rgba(10, 107, 78, 0.2);
}

/* --- Right Side: Form --- */
.contact-form-card {
    background: var(--white);
    padding: 45px;
    border-radius: 24px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.5);
}

.contact-form-card h3 {
    margin-top: 0;
    margin-bottom: 30px;
    color: var(--text-dark);
    font-size: 26px;
    font-weight: 800;
    position: relative;
    padding-bottom: 15px;
}

.contact-form-card h3::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 60px;
    height: 3px;
    background: var(--primary-color);
    border-radius: 3px;
}

.form-group {
    margin-bottom: 22px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #475569;
    font-size: 14px;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 14px 18px;
    border: 1.5px solid var(--border-light);
    background: #f8fafc;
    border-radius: 12px;
    font-size: 15px;
    font-family: inherit;
    color: var(--text-dark);
    transition: all 0.3s ease;
}

.form-group textarea {
    min-height: 140px;
    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus {
    border-color: var(--primary-color);
    background: var(--white);
    outline: none;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #94a3b8;
}

.btn-send {
    width: 100%;
    padding: 16px;
    background: var(--primary-color);
    color: var(--white);
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 10px;
}

.btn-send:hover:not(:disabled) {
    background: var(--primary-hover);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(10, 107, 78, 0.25);
}

.btn-send:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

/* --- Map --- */
.map-wrapper {
    margin-top: 40px;
}

.map-wrapper iframe {
    width: 100%;
    height: 450px;
    border: 0;
    display: block;
    filter: grayscale(0.1) contrast(1.1);
    /* Subtle styling to map */
}

/* ========================================
   RESPONSIVE CSS
   ======================================== */

@media (max-width: 1024px) {
    .contact-container {
        gap: 40px;
    }

    .contact-info h2 {
        font-size: 36px;
    }

    .contact-form-card {
        padding: 35px;
    }
}

@media (max-width: 900px) {
    .contact-container {
        grid-template-columns: 1fr;
        max-width: 700px;
    }

    .contact-info {
        padding-right: 0;
        text-align: center;
    }

    .info-item {
        text-align: left;
    }

    /* Keep info items left-aligned */
    .social-wrapper {
        text-align: center;
    }

    .social-icon {
        justify-content: center;
    }

    .contact-form-card {
        margin-top: 20px;
    }
}

@media (max-width: 767px) {
    .contact-section {
        padding: 120px 20px 60px;
    }

    .contact-info h2 {
        font-size: 30px;
    }

    .desc {
        font-size: 15px;
        margin-bottom: 30px;
    }

    .contact-form-card {
        padding: 25px 20px;
        border-radius: 16px;
    }

    .contact-form-card h3 {
        font-size: 22px;
    }

    .icon-box {
        width: 48px;
        height: 48px;
        font-size: 18px;
    }

    .info-item strong {
        font-size: 16px;
    }

    .info-item p {
        font-size: 14px;
    }

    .map-wrapper iframe {
        height: 350px;
    }
}

@media (max-width: 480px) {
    .contact-info h2 {
        font-size: 26px;
    }

    .form-group input,
    .form-group textarea {
        padding: 12px 15px;
        font-size: 14px;
    }

    .btn-send {
        padding: 14px;
        font-size: 15px;
    }

    .map-wrapper iframe {
        height: 280px;
    }
}
</style>

<section class="contact-section">
    <div class="contact-container">

        <!-- LEFT SIDE -->
        <div class="contact-info">
            <span class="sub-title">Pusat Bantuan Encafe</span>
            <h2>Kami Siap<br>Mendengarkan Anda</h2>
            <p class="desc">
                Punya pertanyaan seputar pemesanan, tertarik menjalin kemitraan sebagai tenant, atau membutuhkan bantuan
                teknis? Tim kami selalu siap sedia membantu Anda.
            </p>

            <div class="info-list">

                <div class="info-item">
                    <div class="icon-box"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="info-item-content">
                        <strong>Kunjungi Kami</strong>
                        <p>Kantin Fakultas Teknik<br>Universitas Muhammadiyah Surabaya</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon-box"><i class="fa-brands fa-whatsapp"></i></div>
                    <div class="info-item-content">
                        <strong>Layanan Cepat (WhatsApp)</strong>
                        <p>
                            <a href="https://wa.me/628123456789" target="_blank">
                                +62 812-3456-7890
                            </a>
                        </p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="icon-box"><i class="fa-regular fa-envelope"></i></div>
                    <div class="info-item-content">
                        <strong>Kirim Email</strong>
                        <p><a href="mailto:support@encafe.id">support@encafe.id</a></p>
                    </div>
                </div>

            </div>

            <div class="social-wrapper">
                <span>Terhubung Bersama Kami</span>
                <div class="social-icon">
                    <a href="#" target="_blank" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" target="_blank" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="https://wa.me/628123456789" target="_blank" title="WhatsApp"><i
                            class="fa-brands fa-whatsapp"></i></a>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE -->
        <div class="contact-form-card">
            <h3>Kirim Pesan Langsung</h3>

            <form action="send_email.php" method="POST" id="contactForm">
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap Anda" required
                        autocomplete="name">
                </div>

                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" name="email" placeholder="contoh@email.com" required
                        autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="pesan">Pesan Anda</label>
                    <textarea id="pesan" name="pesan"
                        placeholder="Jelaskan pertanyaan atau kendala yang Anda alami secara detail..."
                        required></textarea>
                </div>

                <button type="submit" class="btn-send" id="btnSubmit">
                    <span class="btn-text">Kirim Pesan Sekarang <i class="fa-solid fa-paper-plane"
                            style="margin-left: 5px;"></i></span>
                    <span class="btn-loading" style="display:none;"><i class="fa-solid fa-spinner fa-spin"></i> Sedang
                        Memproses...</span>
                </button>
            </form>
        </div>

    </div>
</section>

<div class="map-wrapper">
    <iframe src="https://www.google.com/maps?q=Universitas+Muhammadiyah+Surabaya&output=embed" allowfullscreen=""
        loading="lazy" title="Peta Lokasi Universitas Muhammadiyah Surabaya"></iframe>
</div>

<?php if(isset($_SESSION['success'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: 'success',
        title: 'Pesan Terkirim!',
        text: '<?= $_SESSION['success'] ?>',
        timer: 3500,
        showConfirmButton: false,
        confirmButtonColor: '#0a6b4e'
    });
});
</script>
<?php unset($_SESSION['success']); endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const formContact = document.getElementById('contactForm');
    const btnSubmit = document.getElementById('btnSubmit');

    if (formContact && btnSubmit) {
        formContact.addEventListener('submit', function() {
            // Disable button to prevent double submission
            btnSubmit.disabled = true;

            // Switch text to loading state
            btnSubmit.querySelector('.btn-text').style.display = 'none';
            btnSubmit.querySelector('.btn-loading').style.display = 'inline-block';
        });
    }
});
</script>

<?php include 'partials/footer.php'; ?>