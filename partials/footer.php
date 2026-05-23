<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<footer class="main-footer">
    <div class="footer-container">

        <div class="footer-column branding">
            <h3>ENCAFE</h3>
            <p>
                Encafe adalah kantin modern di Fakultas Teknik Universitas Muhammadiyah Surabaya
                yang menghadirkan beragam pilihan makanan, minuman, dan camilan berkualitas
                dengan konsep praktis, higienis, dan ramah mahasiswa.
                <br><br>
                Kami berkomitmen memberikan pengalaman kuliner yang nyaman, cepat, dan terjangkau
                untuk mendukung aktivitas harian civitas kampus.
            </p>
            <div class="footer-social">
                <a href="https://www.instagram.com/username" target="_blank" aria-label="Instagram">
                    <i class="fa-brands fa-instagram"></i>
                </a>
                <a href="https://www.facebook.com/nama.halaman" target="_blank" aria-label="Facebook">
                    <i class="fa-brands fa-facebook"></i>
                </a>
                <a href="https://wa.me/628123456789" target="_blank" aria-label="WhatsApp">
                    <i class="fa-brands fa-whatsapp"></i>
                </a>
            </div>
        </div>

        <div class="footer-column links">
            <h4>Navigasi</h4>
            <ul>
                <li><a href="index.php"><i class="fa-solid fa-angle-right"></i> Beranda</a></li>
                <li><a href="tentang-kami.php"><i class="fa-solid fa-angle-right"></i> Tentang Kami</a></li>
                <li><a href="produk.php"><i class="fa-solid fa-angle-right"></i> Semua Produk</a></li>
                <li><a href="gabung-reseller.php"><i class="fa-solid fa-angle-right"></i> Gabung Tenant</a></li>
                <li><a href="hubungi-kami.php"><i class="fa-solid fa-angle-right"></i> Hubungi Kami</a></li>
            </ul>
        </div>

        <div class="footer-column contact">
            <h4>Hubungi Kami</h4>

            <div class="contact-item">
                <div class="contact-icon">
                    <i class="fa-solid fa-location-dot"></i>
                </div>
                <div class="contact-text">
                    <a href="https://maps.app.goo.gl/iShdhGXwu4M24Nsx8" target="_blank">
                        Fakultas Teknik UM Surabaya
                    </a>
                </div>
            </div>

            <div class="contact-item">
                <div class="contact-icon">
                    <i class="fa-solid fa-phone"></i>
                </div>
                <div class="contact-text">
                    <a href="https://wa.me/628123456789" target="_blank">
                        +62 812-3456-7890
                    </a>
                </div>
            </div>

            <div class="contact-item">
                <div class="contact-icon">
                    <i class="fa-solid fa-envelope"></i>
                </div>
                <div class="contact-text">
                    <a href="mailto:encafe@um-surabaya.ac.id">
                        encafe@um-surabaya.ac.id
                    </a>
                </div>
            </div>
        </div>

    </div>

    <div class="footer-bottom">
        <div class="footer-bottom-content">
            <p>&copy; <?=date('Y')?> <strong>ENCAFE</strong>. Seluruh Hak Cipta Dilindungi.</p>
            <div class="footer-badges">
                <span class="badge"><i class="fa-solid fa-leaf"></i> Makanan & Minuman</span>
                <span class="badge"><i class="fa-solid fa-heart"></i> Untuk Mahasiswa</span>
            </div>
        </div>
    </div>
</footer>

<script src="/assets/script.js"></script>
</body>

</html>

<style>
/* ===============================================
   FOOTER STYLING - UMKM BETRO WONOSUNYO
   Creative & Modern Design - Fully Responsive
   =============================================== */

/* ===== BASE FOOTER STYLING ===== */
.main-footer {
    background: linear-gradient(135deg, #1a1a1a 0%, #0d0d0d 100%);
    color: #e0e0e0;
    padding: 80px 0 0;
    font-family: 'Inter', sans-serif;
    position: relative;
    overflow: hidden;
}

.main-footer::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0a6b4e, #5fa537, #0a6b4e);
    background-size: 200% 100%;
    animation: gradientShift 3s ease infinite;
}

@keyframes gradientShift {

    0%,
    100% {
        background-position: 0% 50%;
    }

    50% {
        background-position: 100% 50%;
    }
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 60px 60px;
    display: grid;
    grid-template-columns: 1.8fr 1fr 1.3fr;
    gap: 60px;
    align-items: start;
}

/* ===== BRANDING COLUMN ===== */
.footer-column.branding {
    padding-right: 20px;
}

.footer-column.branding h3 {
    font-size: 30px;
    font-weight: 900;
    letter-spacing: 3px;
    margin-bottom: 20px;

    background: linear-gradient(135deg, #5fa537, #0a6b4e);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;

    position: relative;
    display: inline-block;
}

/* Glow effect */
.footer-column.branding h3::after {
    content: "ENCAFE";
    position: absolute;
    left: 0;
    top: 0;
    z-index: -1;
    color: rgba(95, 165, 55, 0.15);
    filter: blur(6px);
}

/* Underline stylish */
.footer-column.branding h3::before {
    content: "";
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 60%;
    height: 3px;
    background: linear-gradient(90deg, #5fa537, transparent);
    border-radius: 2px;
}

.footer-column.branding p {
    line-height: 1.9;
    font-size: 14px;
    color: #bbb;
    margin: 0 0 25px 0;
}

/* ===== SOCIAL MEDIA - CREATIVE LAYOUT ===== */
.footer-social {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.footer-social a {
    width: 42px;
    height: 42px;
    background: rgba(255, 255, 255, 0.05);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    overflow: hidden;
}

.footer-social a::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, #0a6b4e, #5fa537);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.footer-social a i {
    position: relative;
    z-index: 1;
    font-size: 18px;
}

.footer-social a:hover::before {
    opacity: 1;
}

.footer-social a:hover {
    transform: translateY(-4px) scale(1.05);
    box-shadow: 0 8px 20px rgba(95, 165, 55, 0.3);
    border-color: #5fa537;
}

/* ===== NAVIGATION COLUMN ===== */
.footer-column.links h4 {
    color: #fff;
    font-size: 18px;
    margin: 0 0 25px 0;
    font-weight: 700;
    position: relative;
    padding-bottom: 15px;
}

.footer-column.links h4::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: 0;
    width: 50px;
    height: 3px;
    background: linear-gradient(90deg, #0a6b4e, #5fa537);
    border-radius: 2px;
}

.footer-column ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-column ul li {
    margin-bottom: 14px;
}

.footer-column ul li a {
    text-decoration: none;
    color: #bbb;
    font-size: 14px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 5px 0;
}

.footer-column ul li a i {
    font-size: 12px;
    transition: transform 0.3s ease;
    color: #0a6b4e;
}

.footer-column ul li a:hover {
    color: #5fa537;
    padding-left: 8px;
}

.footer-column ul li a:hover i {
    transform: translateX(4px);
}

/* ===== CONTACT COLUMN ===== */
.footer-column.contact h4 {
    color: #fff;
    font-size: 18px;
    margin: 0 0 25px 0;
    font-weight: 700;
    position: relative;
    padding-bottom: 15px;
}

.footer-column.contact h4::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: 0;
    width: 50px;
    height: 3px;
    background: linear-gradient(90deg, #0a6b4e, #5fa537);
    border-radius: 2px;
}

.contact-item {
    display: flex;
    gap: 15px;
    margin-bottom: 18px;
    align-items: center;
}

.contact-icon {
    width: 40px;
    height: 40px;
    background: rgba(95, 165, 55, 0.15);
    border: 1px solid rgba(95, 165, 55, 0.3);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.3s ease;
}

.contact-icon i {
    color: #5fa537;
    font-size: 16px;
}

.contact-item:hover .contact-icon {
    background: rgba(95, 165, 55, 0.25);
    transform: scale(1.1);
}

.contact-text {
    flex: 1;
}

.contact-text a {
    color: #bbb;
    text-decoration: none;
    font-size: 14px;
    line-height: 1.6;
    transition: color 0.3s ease;
    display: block;
}

.contact-text a:hover {
    color: #5fa537;
}

/* ===== FOOTER BOTTOM - CREATIVE DESIGN ===== */
.footer-bottom {
    background: rgba(0, 0, 0, 0.3);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    padding: 25px 0;
}

.footer-bottom-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 60px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.footer-bottom p {
    font-size: 13px;
    color: #999;
    margin: 0;
}

.footer-bottom strong {
    color: #5fa537;
    font-weight: 700;
}

.footer-badges {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.footer-badges .badge {
    background: rgba(95, 165, 55, 0.15);
    border: 1px solid rgba(95, 165, 55, 0.3);
    color: #5fa537;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
}

.footer-badges .badge i {
    font-size: 11px;
}

.footer-badges .badge:hover {
    background: rgba(95, 165, 55, 0.25);
    transform: translateY(-2px);
}

/* ============================================
   RESPONSIVE - TABLET (max-width: 1024px)
   ============================================ */
@media (max-width: 1024px) {
    .footer-container {
        padding: 0 40px 50px;
        gap: 50px;
    }

    .footer-bottom-content {
        padding: 0 40px;
    }

    .footer-column.branding h3 {
        font-size: 24px;
    }

    .footer-column.branding p {
        font-size: 13px;
    }
}

/* ============================================
   RESPONSIVE - TABLET & MOBILE (max-width: 900px)
   ============================================ */
@media (max-width: 900px) {
    .main-footer {
        padding: 60px 0 0;
    }

    .footer-container {
        grid-template-columns: 1fr 1fr;
        padding: 0 25px 40px;
        gap: 40px;
    }

    /* Branding takes full width */
    .footer-column.branding {
        grid-column: 1 / -1;
        padding-right: 0;
        max-width: 100%;
    }

    .footer-column.branding h3 {
        font-size: 22px;
    }

    .footer-social {
        gap: 10px;
    }

    .footer-social a {
        width: 40px;
        height: 40px;
    }

    /* Links and Contact side by side */
    .footer-column.links,
    .footer-column.contact {
        width: 100%;
    }

    .footer-bottom-content {
        padding: 0 25px;
        flex-direction: column;
        text-align: center;
    }

    .footer-badges {
        justify-content: center;
    }
}

/* ============================================
   RESPONSIVE - MOBILE (max-width: 600px)
   ============================================ */
@media (max-width: 600px) {
    .main-footer {
        padding: 50px 0 0;
    }

    .footer-container {
        grid-template-columns: 1fr;
        padding: 0 20px 35px;
        gap: 35px;
    }

    .footer-column.branding {
        grid-column: 1;
    }

    .footer-column.branding h3 {
        font-size: 20px;
        letter-spacing: 1.5px;
    }

    .footer-column.branding p {
        font-size: 13px;
        line-height: 1.7;
    }

    .footer-social {
        justify-content: flex-start;
    }

    .footer-column.links h4,
    .footer-column.contact h4 {
        font-size: 17px;
        margin-bottom: 20px;
    }

    .footer-column ul li {
        margin-bottom: 12px;
    }

    .footer-column ul li a {
        font-size: 13px;
    }


    .contact-icon {
        width: 38px;
        height: 38px;
    }

    .contact-icon i {
        font-size: 15px;
    }

    .contact-text a {
        font-size: 13px;
    }

    .footer-bottom {
        padding: 20px 0;
    }

    .footer-bottom-content {
        padding: 0 20px;
        gap: 15px;
    }

    .footer-bottom p {
        font-size: 12px;
        line-height: 1.6;
    }

    .footer-badges .badge {
        font-size: 11px;
        padding: 5px 12px;
    }
}

/* ============================================
   RESPONSIVE - MOBILE SMALL (max-width: 480px)
   ============================================ */
@media (max-width: 480px) {
    .main-footer {
        padding: 40px 0 0;
    }

    .footer-container {
        padding: 0 20px 30px;
        gap: 30px;
    }

    .footer-column.branding h3 {
        font-size: 19px;
        letter-spacing: 1px;
    }

    .footer-column.branding p {
        font-size: 12px;
        line-height: 1.6;
    }

    .footer-social a {
        width: 38px;
        height: 38px;
    }

    .footer-social a i {
        font-size: 16px;
    }

    .footer-column.links h4,
    .footer-column.contact h4 {
        font-size: 16px;
        margin-bottom: 18px;
        padding-bottom: 12px;
    }

    .footer-column.links h4::after,
    .footer-column.contact h4::after {
        width: 40px;
        height: 2.5px;
    }

    .footer-column ul li a {
        font-size: 12px;
    }

    .contact-icon {
        width: 36px;
        height: 36px;
    }

    .contact-icon i {
        font-size: 14px;
    }

    .contact-text a {
        font-size: 12px;
    }

    .footer-bottom {
        padding: 18px 0;
    }

    .footer-bottom p {
        font-size: 11px;
    }

    .footer-badges .badge {
        font-size: 10px;
        padding: 4px 10px;
    }

    .footer-badges .badge i {
        font-size: 10px;
    }
}

/* ============================================
   LANDSCAPE MODE (Mobile & Tablet)
   ============================================ */
@media (max-width: 767px) and (orientation: landscape) {
    .main-footer {
        padding: 40px 0 0;
    }

    .footer-container {
        grid-template-columns: 1fr 1fr;
        gap: 30px;
    }

    .footer-column.branding {
        grid-column: 1 / -1;
    }

    .footer-column.branding p {
        columns: 2;
        column-gap: 30px;
    }

    .footer-bottom-content {
        flex-direction: row;
        text-align: left;
    }
}

/* ============================================
   ACCESSIBILITY & TOUCH IMPROVEMENTS
   ============================================ */
@media (max-width: 767px) {

    /* Better touch targets for mobile */
    .footer-social a {
        min-width: 44px;
        min-height: 44px;
    }

    .footer-column ul li a {
        min-height: 44px;
        display: flex;
        align-items: center;
    }

    .contact-item {
        min-height: 44px;
    }

    /* Active states for touch feedback */
    .footer-social a:active {
        transform: scale(0.95);
        transition: transform 0.1s;
    }

    .footer-column ul li a:active {
        opacity: 0.7;
    }

    .contact-text a:active {
        opacity: 0.7;
    }

    .footer-badges .badge:active {
        transform: scale(0.95);
    }
}

/* ============================================
   PREVENT HORIZONTAL SCROLL
   ============================================ */
@media (max-width: 767px) {
    .main-footer {
        overflow-x: hidden;
    }

    .footer-container,
    .footer-bottom-content {
        max-width: 100%;
    }
}

/* ============================================
   DARK MODE SUPPORT (Optional)
   ============================================ */
@media (prefers-color-scheme: light) {
    /* Footer stays dark even in light mode for contrast */
}

/* ============================================
   REDUCED MOTION
   ============================================ */
@media (prefers-reduced-motion: reduce) {
    .main-footer::before {
        animation: none;
    }

    .footer-social a,
    .contact-icon,
    .footer-badges .badge,
    .footer-column ul li a {
        transition: none;
    }
}

/* ============================================
   PRINT STYLES
   ============================================ */
@media print {
    .main-footer {
        padding: 20px 0;
        background: white;
        color: black;
    }

    .main-footer::before {
        display: none;
    }

    .footer-container {
        grid-template-columns: 1fr 1fr 1fr;
        padding: 0 20px;
    }

    .footer-column.branding h3 {
        color: black;
        -webkit-text-fill-color: initial;
    }

    .footer-column h4 {
        color: black;
    }

    .footer-column.branding p,
    .footer-column ul li a,
    .contact-text a {
        color: #333;
    }

    .footer-social,
    .footer-badges {
        display: none;
    }

    .contact-icon {
        background: #f0f0f0;
        border-color: #ddd;
    }

    .contact-icon i {
        color: #666;
    }

    .footer-bottom {
        background: #f5f5f5;
        border-top-color: #ddd;
    }

    .footer-bottom p {
        color: #666;
    }

    .footer-bottom strong {
        color: #333;
    }
}
</style>