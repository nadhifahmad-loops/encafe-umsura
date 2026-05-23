<?php include 'config/database.php'; ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <title>ENCAFE</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;600&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body class="<?= isset($body_class) ? htmlspecialchars($body_class) : '' ?>">

    <?php
    $qLogo = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='site_logo' LIMIT 1");
    $logo  = mysqli_fetch_assoc($qLogo);
    $logoPath = $logo['nilai'] ?? null;
    $current_page = basename($_SERVER['SCRIPT_NAME']);
    ?>

    <!-- ========== HEADER ========== -->
    <header id="mainHeader">
        <div class="site-logo">
            <a href="index.php">
                <?php if ($logoPath): ?>
                <img src="<?= htmlspecialchars($logoPath) ?>" alt="ENCAFE">
                <?php else: ?>
                ENCAFE
                <?php endif; ?>
            </a>
        </div>

        <div class="header-right">
            <nav id="nav" role="navigation" aria-label="Menu utama">
                <a href="index.php" class="<?= $current_page === 'index.php'        ? 'active' : '' ?>">Beranda</a>
                <a href="tentang-kami.php" class="<?= $current_page === 'tentang-kami.php' ? 'active' : '' ?>">Tentang
                    Kami</a>
                <a href="produk.php" class="<?= $current_page === 'produk.php'       ? 'active' : '' ?>">Semua
                    Produk</a>
                <a href="gabung-tenant.php" class="<?= $current_page === 'gabung-tenant.php' ? 'active' : '' ?>">Gabung
                    Tenant</a>
                <a href="hubungi-kami.php" class="<?= $current_page === 'hubungi-kami.php' ? 'active' : '' ?>">Hubungi
                    Kami</a>
            </nav>

            <button class="cart-trigger" id="cartTrigger" aria-label="Buka keranjang">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1" />
                    <circle cx="20" cy="21" r="1" />
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                </svg>
                <span class="cart-badge" id="cartCount">0</span>
            </button>

            <button class="hamburger" id="hamburger" aria-label="Buka menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </header>

    <!-- ========== OVERLAY ========== -->
    <div id="cartOverlay" class="cart-overlay" role="presentation"></div>

    <!-- ========== CART SIDEBAR (DESKTOP) ========== -->
    <aside id="cartSidebar" class="cart-panel" aria-label="Keranjang belanja" aria-hidden="true">
        <div class="cart-header">
            <h3>Keranjang belanja</h3>
            <button class="cart-close-btn" onclick="closeCart()" aria-label="Tutup keranjang">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
        <div id="cartItems" class="cart-items"></div>
        <div class="cart-footer" id="cartFooterDesktop"></div>
    </aside>

    <!-- ========== CART BOTTOM SHEET (MOBILE) ========== -->
    <div id="cartBottomSheet" class="cart-bottom" aria-label="Keranjang belanja" aria-hidden="true">
        <div class="drag-handle" aria-hidden="true"></div>
        <div class="cart-header">
            <h3>Keranjang belanja</h3>
            <button class="cart-close-btn" onclick="closeCart()" aria-label="Tutup keranjang">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>
        <div id="cartItemsMobile" class="cart-items"></div>
        <div class="cart-footer" id="cartFooterMobile"></div>
    </div>

    <style>
    /* ============================================================
   RESET & BASE
   ============================================================ */
    *,
    *::before,
    *::after {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: #f4f6f8;
        color: #333;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    /* ============================================================
   HEADER
   ============================================================ */
    header {
        position: fixed;
        inset: 0 0 auto 0;
        z-index: 999;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 60px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(3px);
        transition: box-shadow 0.3s ease, background 0.3s ease;
    }

    header.scrolled {
        box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
    }

    /* Dark header variant */
    body.header-dark header:not(.scrolled) {
        background: transparent;
    }

    body.header-dark header:not(.scrolled) nav a,
    body.header-dark header:not(.scrolled) .cart-trigger {
        color: rgba(255, 255, 255, 0.9);
    }

    body.header-dark header:not(.scrolled) .hamburger span {
        background: #fff;
    }

    body.header-dark nav a:hover,
    body.header-dark nav a.active {
        color: #5fa537 !important;
    }

    /* Light header variant */
    body.header-light nav a {
        color: #444;
    }

    body.header-light nav a:hover,
    body.header-light nav a.active {
        color: #0a6b4e !important;
    }

    body.header-light .hamburger span {
        background: #333;
    }

    .header-right {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    /* ============================================================
   LOGO
   ============================================================ */
    .site-logo img {
        height: 90px;
        width: auto;
        display: block;
    }

    .site-logo a {
        text-decoration: none;
        font-size: 22px;
        font-weight: 700;
        color: inherit;
    }

    /* ============================================================
   NAVIGATION
   ============================================================ */
    header nav {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    header nav a {
        text-decoration: none;
        padding: 6px 12px;
        font-size: 14px;
        font-weight: 500;
        color: #444;
        border-radius: 8px;
        position: relative;
        transition: color 0.2s ease, background 0.2s ease;
    }

    header nav a::after {
        content: '';
        position: absolute;
        bottom: 2px;
        left: 12px;
        right: 12px;
        height: 2px;
        background: #0a6b4e;
        transform: scaleX(0);
        transition: transform 0.25s ease;
        border-radius: 2px;
    }

    header nav a:hover::after,
    header nav a.active::after {
        transform: scaleX(1);
    }

    header nav a.active {
        color: #0a6b4e;
    }

    /* ============================================================
   CART TRIGGER BUTTON
   ============================================================ */
    .cart-trigger {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        margin-left: 8px;
        background: #0a6b4e;
        color: #fff;
        border: none;
        border-radius: 12px;
        cursor: pointer;
        transition: background 0.2s ease, transform 0.15s ease;
    }

    .cart-trigger:hover {
        background: #085c43;
    }

    .cart-trigger:active {
        transform: scale(0.95);
    }

    .cart-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 18px;
        height: 18px;
        padding: 0 4px;
        background: #e24b4a;
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        border-radius: 99px;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        border: 2px solid #fff;
    }

    /* ============================================================
   HAMBURGER
   ============================================================ */
    .hamburger {
        display: none;
        flex-direction: column;
        background: none;
        border: none;
        cursor: pointer;
        padding: 8px;
        gap: 5px;
        z-index: 101;
    }

    .hamburger span {
        display: block;
        width: 24px;
        height: 2.5px;
        background: #333;
        border-radius: 2px;
        transition: transform 0.3s ease, opacity 0.3s ease;
    }

    .hamburger.active span:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
    }

    .hamburger.active span:nth-child(2) {
        opacity: 0;
        transform: translateX(-8px);
    }

    .hamburger.active span:nth-child(3) {
        transform: rotate(-45deg) translate(5px, -5px);
    }

    /* ============================================================
   CART OVERLAY
   ============================================================ */
    .cart-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.4);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.25s ease, visibility 0.25s ease;
        z-index: 1000;
    }

    .cart-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    /* ============================================================
   CART PANEL (SIDEBAR)
   ============================================================ */
    .cart-panel {
        position: fixed;
        top: 0;
        right: -440px;
        width: min(440px, 100%);
        height: 100%;
        background: #fff;
        z-index: 1001;
        display: flex;
        flex-direction: column;
        box-shadow: -12px 0 40px rgba(0, 0, 0, 0.08);
        transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .cart-panel.active {
        right: 0;
    }

    /* ============================================================
   CART BOTTOM SHEET (MOBILE)
   ============================================================ */
    .cart-bottom {
        position: fixed;
        inset: auto 0 0 0;
        height: 82%;
        background: #fff;
        border-radius: 20px 20px 0 0;
        z-index: 1001;
        display: flex;
        flex-direction: column;
        box-shadow: 0 -8px 32px rgba(0, 0, 0, 0.12);
        transform: translateY(100%);
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .cart-bottom.active {
        transform: translateY(0);
    }

    .drag-handle {
        width: 48px;
        height: 5px;
        background: #e0e0e0;
        border-radius: 99px;
        margin: 10px auto 0;
        flex-shrink: 0;
    }

    /* ============================================================
   CART SHARED COMPONENTS
   ============================================================ */
    .cart-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 20px 14px;
        border-bottom: 1px solid #f0f0f0;
        flex-shrink: 0;
    }

    .cart-header h3 {
        font-size: 16px;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }

    .cart-close-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        background: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #6b7280;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .cart-close-btn:hover {
        background: #f3f4f6;
        color: #111;
    }

    /* ============================================================
   CART ITEMS LIST
   ============================================================ */
    .cart-items {
        flex: 1;
        overflow-y: auto;
        padding: 12px 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    /* Scrollbar styling */
    .cart-items::-webkit-scrollbar {
        width: 4px;
    }

    .cart-items::-webkit-scrollbar-track {
        background: transparent;
    }

    .cart-items::-webkit-scrollbar-thumb {
        background: #e0e0e0;
        border-radius: 4px;
    }

    /* Single cart item */
    .cart-item {
        display: flex;
        gap: 12px;
        padding: 12px;
        background: #f9fafb;
        border-radius: 14px;
        border: 1px solid #f0f0f0;
        align-items: center;
    }

    .cart-item-thumb {
        width: 60px;
        height: 60px;
        border-radius: 10px;
        overflow: hidden;
        background: #fff;
        flex-shrink: 0;
        border: 1px solid #f0f0f0;
    }

    .cart-item-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .cart-item-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .cart-item-name {
        font-size: 13px;
        font-weight: 600;
        color: #1f2937;
        line-height: 1.3;
    }

    .cart-item-price {
        font-size: 12px;
        color: #6b7280;
    }

    .cart-item-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 4px;
    }

    .qty-btn {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        background: #fff;
        color: #374151;
        font-size: 15px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: border-color 0.15s, color 0.15s, background 0.15s;
        line-height: 1;
    }

    .qty-btn:hover {
        border-color: #0a6b4e;
        color: #0a6b4e;
        background: #f0faf5;
    }

    .qty-value {
        min-width: 24px;
        text-align: center;
        font-size: 13px;
        font-weight: 600;
        color: #1f2937;
    }

    .remove-btn {
        margin-left: auto;
        background: none;
        border: none;
        color: #9ca3af;
        font-size: 11px;
        cursor: pointer;
        padding: 4px;
        transition: color 0.15s;
        display: flex;
        align-items: center;
        gap: 3px;
    }

    .remove-btn:hover {
        color: #e24b4a;
    }

    .cart-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 40px 20px;
        color: #9ca3af;
        flex: 1;
    }

    .cart-empty-icon {
        width: 48px;
        height: 48px;
        background: #f3f4f6;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 4px;
    }

    .cart-empty p {
        font-size: 14px;
        font-weight: 600;
        color: #6b7280;
        margin: 0;
    }

    .cart-empty small {
        font-size: 12px;
        color: #9ca3af;
    }

    /* ============================================================
   CART FOOTER
   ============================================================ */
    .cart-footer {
        padding: 14px 16px 20px;
        border-top: 1px solid #f0f0f0;
        flex-shrink: 0;
    }

    /* Order type tabs */
    .order-type-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 12px;
    }

    .order-tab {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 10px;
        border-radius: 10px;
        border: 1.5px solid #e5e7eb;
        background: none;
        font-size: 13px;
        font-weight: 500;
        color: #6b7280;
        cursor: pointer;
        transition: border-color 0.2s, color 0.2s, background 0.2s;
    }

    .order-tab:hover {
        border-color: #b0d4c4;
        color: #0a6b4e;
    }

    .order-tab.active {
        border-color: #0a6b4e;
        background: rgba(10, 107, 78, 0.06);
        color: #0a6b4e;
    }

    /* Input fields */
    .cart-input-group {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 0 12px;
        margin-bottom: 8px;
        transition: border-color 0.2s;
    }

    .cart-input-group:focus-within {
        border-color: #0a6b4e;
    }

    .cart-input-group svg {
        flex-shrink: 0;
        color: #9ca3af;
    }

    .cart-input-group input {
        flex: 1;
        border: none;
        background: none;
        padding: 10px 0;
        font-size: 13px;
        color: #1f2937;
        outline: none;
    }

    .cart-input-group input::placeholder {
        color: #9ca3af;
    }

    /* Delivery fields wrapper */
    .delivery-fields {
        display: none;
    }

    .delivery-fields.visible {
        display: block;
    }

    /* Warning */
    .delivery-warning {
        display: none;
        align-items: center;
        gap: 6px;
        background: #fffbeb;
        border: 1px solid #fcd34d;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 12px;
        color: #92400e;
        margin-bottom: 8px;
    }

    .delivery-warning.visible {
        display: flex;
    }

    /* Note */
    .cart-note {
        font-size: 11px;
        color: #9ca3af;
        margin-bottom: 12px;
        line-height: 1.6;
    }

    /* Total */
    .cart-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .cart-total-label {
        font-size: 13px;
        color: #6b7280;
    }

    .cart-total-value {
        font-size: 18px;
        font-weight: 700;
        color: #1f2937;
    }

    /* Checkout button */
    .checkout-btn {
        width: 100%;
        padding: 13px;
        background: #0a6b4e;
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.01em;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: background 0.2s, transform 0.15s;
    }

    .checkout-btn:hover:not(:disabled) {
        background: #085c43;
    }

    .checkout-btn:active:not(:disabled) {
        transform: scale(0.98);
    }

    .checkout-btn:disabled {
        background: #e5e7eb;
        color: #9ca3af;
        cursor: not-allowed;
    }

    /* ============================================================
   DROPDOWN
   ============================================================ */
    .dropdown {
        position: relative;
        display: flex;
        align-items: center;
    }

    .dropdown-content {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        min-width: 200px;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transform: translateY(6px);
        transition: opacity 0.2s, transform 0.2s, visibility 0.2s;
        overflow: hidden;
    }

    .dropdown:hover .dropdown-content,
    .dropdown.active .dropdown-content {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .dropdown-content a {
        display: block;
        padding: 11px 16px !important;
        font-size: 13px;
        color: #374151 !important;
        text-decoration: none;
        border-bottom: 1px solid #f3f4f6;
        transition: background 0.15s, color 0.15s;
        margin: 0 !important;
    }

    .dropdown-content a:last-child {
        border-bottom: none;
    }

    .dropdown-content a::after {
        display: none !important;
    }

    .dropdown-content a:hover {
        background: #f0faf5 !important;
        color: #0a6b4e !important;
    }

    /* ============================================================
   RESPONSIVE – MOBILE ≤ 900px
   ============================================================ */
    @media (max-width: 900px) {
        header {
            padding: 12px 20px;
        }

        .site-logo img {
            height: 56px;
        }

        .hamburger {
            display: flex;
        }

        header nav {
            position: fixed;
            top: 0;
            right: -100%;
            width: 280px;
            height: 100vh;
            background: linear-gradient(150deg, #0a6b4e, #085c43);
            flex-direction: column;
            align-items: flex-start;
            padding: 80px 24px 32px;
            gap: 0;
            overflow-y: auto;
            z-index: 100;
            transition: right 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: -4px 0 20px rgba(0, 0, 0, 0.2);
        }

        header nav.active {
            right: 0;
        }

        header nav a {
            width: 100%;
            padding: 13px 4px;
            color: rgba(255, 255, 255, 0.85) !important;
            font-size: 15px;
            border-radius: 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        header nav a::after {
            display: none;
        }

        header nav a.active {
            color: #fbef76 !important;
            font-weight: 600;
            border-left: 3px solid #fbef76;
            padding-left: 12px;
        }

        header nav a:hover {
            color: #fbef76 !important;
            background: rgba(255, 255, 255, 0.05);
        }


        /* Mobile dropdown */
        .dropdown {
            flex-direction: column;
            width: 100%;
        }

        .dropdown-content {
            position: static;
            width: 100%;
            background: rgba(0, 0, 0, 0.15);
            border: none;
            border-radius: 0;
            box-shadow: none;
            max-height: 0;
            overflow: hidden;
            opacity: 1;
            visibility: visible;
            transform: none;
            transition: max-height 0.3s ease;
            padding: 0;
        }

        .dropdown.active .dropdown-content {
            max-height: 300px;
        }

        .dropdown-content a {
            color: rgba(255, 255, 255, 0.8) !important;
            padding: 10px 16px 10px 28px !important;
        }

        .dropdown-content a:hover {
            color: #fbef76 !important;
            background: rgba(255, 255, 255, 0.08) !important;
        }
    }

    @media (max-width: 480px) {
        header {
            padding: 10px 16px;
        }

        .site-logo img {
            height: 46px;
        }

        header nav {
            width: 260px;
        }
    }
    </style>

    <script>
    /* ============================================================
   CART & NAVIGATION — ENCAFE
   ============================================================ */

    const WA_NUMBER = "628975054804";

    /* ---- Utilities ---- */
    const $ = id => document.getElementById(id);

    function formatRupiah(n) {
        return 'Rp\u00a0' + Number(n).toLocaleString('id-ID');
    }

    function normalizeImage(path) {
        if (!path || ['null', 'undefined', ''].includes(String(path).trim())) {
            return 'assets/img/default-produk.jpg'; // <-- Hapus garis miring di depan
        }
        if (/^https?:\/\//i.test(path)) return path;

        // Jaga-jaga jika path dari database sudah ada kata 'assets' nya
        if (String(path).includes('assets/')) {
            return path.startsWith('/') ? path.substring(1) : path;
        }

        return 'assets/img/produk/' + path; // <-- Hapus garis miring di depan
    }

    /* ---- Cart Storage ---- */
    function getCart() {
        try {
            return JSON.parse(localStorage.getItem('cart')) || [];
        } catch {
            return [];
        }
    }

    function saveCart(cart) {
        localStorage.setItem('cart', JSON.stringify(cart));
        updateCartCount();
    }

    function getCartTotal() {
        return getCart().reduce((sum, item) => {
            return sum + Number(item.price ?? item.harga ?? 0) * (item.qty || 1);
        }, 0);
    }

    function updateCartCount() {
        const total = getCart().reduce((s, i) => s + (i.qty || 1), 0);
        const el = $('cartCount');
        if (el) el.textContent = total;
    }

    /* ---- Cart Open / Close ---- */
    function openCart() {
        $('cartOverlay').classList.add('active');
        if (window.innerWidth <= 900) {
            $('cartBottomSheet').classList.add('active');
            $('cartBottomSheet').setAttribute('aria-hidden', 'false');
        } else {
            $('cartSidebar').classList.add('active');
            $('cartSidebar').setAttribute('aria-hidden', 'false');
        }
        renderCart();
    }

    function closeCart() {
        $('cartOverlay').classList.remove('active');
        $('cartSidebar').classList.remove('active');
        $('cartBottomSheet').classList.remove('active');
        ['cartSidebar', 'cartBottomSheet'].forEach(id => {
            const el = $(id);
            if (el) el.setAttribute('aria-hidden', 'true');
        });
    }

    /* ---- Cart Footer HTML (shared between sidebar & bottom sheet) ---- */
    function buildCartFooter(suffix) {
        return `
        <div class="order-type-tabs">
            <button class="order-tab active" id="tabPickup${suffix}" onclick="setOrderType('pickup','${suffix}')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                </svg>
                Pickup
            </button>
            <button class="order-tab" id="tabDelivery${suffix}" onclick="setOrderType('delivery','${suffix}')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                    <circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                </svg>
                Delivery
            </button>
        </div>

            <div class="delivery-warning" id="deliveryWarn${suffix}">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                Minimum order delivery Rp 20.000
            </div>

            <!-- INPUT NAMA (SELALU ADA) -->
            <div class="cart-input-group">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <input type="text" id="custName${suffix}" placeholder="Nama pembeli *" oninput="validateCheckout()">
            </div>

            <!-- DELIVERY ONLY -->
            <div class="delivery-fields" id="deliveryFields${suffix}">
                <div class="cart-input-group">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <input type="text" id="custAddr${suffix}" placeholder="Alamat lengkap *" oninput="validateCheckout()">
                </div>
            </div>

        <p class="cart-note">Gratis ongkir area UM Surabaya &bull; Di luar area dikenakan biaya tambahan</p>

        <div class="cart-total-row">
            <span class="cart-total-label">Total pembayaran</span>
            <span class="cart-total-value" id="totalDisplay${suffix}">Rp 0</span>
        </div>

        <button class="checkout-btn" id="checkoutBtn${suffix}" onclick="checkoutWA()" disabled>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/>
            </svg>
            Checkout via WhatsApp
        </button>
    `;
    }

    /* Track order type per panel */
    const orderTypes = {
        desktop: 'pickup',
        mobile: 'pickup'
    };

    function setOrderType(type, suffix) {
        const key = suffix === 'D' ? 'desktop' : 'mobile';
        orderTypes[key] = type;

        $(`tabPickup${suffix}`).classList.toggle('active', type === 'pickup');
        $(`tabDelivery${suffix}`).classList.toggle('active', type === 'delivery');

        const df = $(`deliveryFields${suffix}`);
        if (df) df.classList.toggle('visible', type === 'delivery');

        updateDeliveryWarning(suffix);
        validateCheckout();
    }

    function updateDeliveryWarning(suffix) {
        const total = getCartTotal();
        const type = suffix === 'D' ? orderTypes.desktop : orderTypes.mobile;
        const warnEl = $(`deliveryWarn${suffix}`);
        if (warnEl) warnEl.classList.toggle('visible', type === 'delivery' && total < 20000);
    }

    /* ---- Render Cart ---- */
    function renderCart() {
        const cart = getCart();
        const total = getCartTotal();

        let itemsHtml = '';
        if (cart.length === 0) {
            itemsHtml = `
            <div class="cart-empty">
                <div class="cart-empty-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                </div>
                <p>Keranjang kosong</p>
                <small>Tambahkan produk untuk memulai</small>
            </div>`;
        } else {
            itemsHtml = cart.map((item, i) => {
                const name = item.name || item.nama || 'Produk';
                const price = Number(item.price ?? item.harga ?? 0);
                const qty = item.qty || item.jumlah || 1;
                const img = normalizeImage(item.image || item.gambar);
                return `
                <div class="cart-item">
                    <div class="cart-item-thumb">
                        <img src="${img}" alt="${name}"
                            onerror="this.onerror=null; this.src='assets/img/default-produk.jpg';">
                    </div>
                    <div class="cart-item-body">
                        <div class="cart-item-name">${name}</div>
                        <div class="cart-item-price">${formatRupiah(price)}</div>
                        <div class="cart-item-actions">
                            <button class="qty-btn" onclick="changeQty(${i},-1)" aria-label="Kurangi">−</button>
                            <span class="qty-value">${qty}</span>
                            <button class="qty-btn" onclick="changeQty(${i},1)" aria-label="Tambah">+</button>
                            <button class="remove-btn" onclick="removeItem(${i})" aria-label="Hapus item">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/>
                                    <path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/>
                                </svg>
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>`;
            }).join('');
        }

        // Render to both panels
        const desktopItems = $('cartItems');
        const mobileItems = $('cartItemsMobile');
        if (desktopItems) desktopItems.innerHTML = itemsHtml;
        if (mobileItems) mobileItems.innerHTML = itemsHtml;

        // Build footer if needed
        const desktopFooter = $('cartFooterDesktop');
        const mobileFooter = $('cartFooterMobile');
        if (desktopFooter && !desktopFooter.dataset.built) {
            desktopFooter.innerHTML = buildCartFooter('D');
            desktopFooter.dataset.built = '1';
            desktopFooter.querySelectorAll('input').forEach(el => el.addEventListener('input', validateCheckout));
        }
        if (mobileFooter && !mobileFooter.dataset.built) {
            mobileFooter.innerHTML = buildCartFooter('M');
            mobileFooter.dataset.built = '1';
            mobileFooter.querySelectorAll('input').forEach(el => el.addEventListener('input', validateCheckout));
        }

        // Update totals
        ['D', 'M'].forEach(s => {
            const el = $(`totalDisplay${s}`);
            if (el) el.textContent = formatRupiah(total);
            updateDeliveryWarning(s);
        });

        validateCheckout();
    }

    /* ---- Validate & Enable Checkout ---- */
    function validateCheckout() {
        ['D', 'M'].forEach(s => {
            const key = s === 'D' ? 'desktop' : 'mobile';
            const type = orderTypes[key];
            const total = getCartTotal();
            const name = $(`custName${s}`)?.value.trim() || '';
            const addr = $(`custAddr${s}`)?.value.trim() || '';

            let valid = false;
            if (type === 'pickup') {
                valid = name.length > 0 && total > 0;
            } else {
                valid = name.length > 0 && addr.length > 0 && total >= 20000;
            }

            const btn = $(`checkoutBtn${s}`);
            if (btn) btn.disabled = !valid;
        });
    }

    /* ---- Cart Actions ---- */
    function changeQty(index, delta) {
        const cart = getCart();
        if (!cart[index]) return;
        cart[index].qty = Math.max(1, (cart[index].qty || 1) + delta);
        saveCart(cart);
        renderCart();
    }

    function removeItem(index) {
        const cart = getCart();
        cart.splice(index, 1);
        saveCart(cart);
        renderCart();
    }

    /* ---- Checkout WhatsApp ---- */
    function checkoutWA() {
        const cart = getCart();
        const total = getCartTotal();

        const isMobile = window.innerWidth <= 900;
        const suffix = isMobile ? 'M' : 'D';
        const key = isMobile ? 'mobile' : 'desktop';
        const type = orderTypes[key];
        const name = $(`custName${suffix}`)?.value.trim() || '-';
        const addr = type === 'delivery' ? ($(`custAddr${suffix}`)?.value.trim() || '-') : '';

        if (!cart.length) return;
        if (type === 'delivery' && total < 20000) {
            alert('Minimum order delivery Rp\u00a020.000');
            return;
        }

        let msg = `🛒 *ENCAFE ORDER*\n\nNama: ${name}\n\n`;
        cart.forEach(item => {
            const n = item.name || item.nama || 'Produk';
            const p = Number(item.price ?? item.harga ?? 0);
            const q = item.qty || 1;
            msg += `• ${n} ×${q}  (${formatRupiah(p)})\n`;
        });
        msg += `\nTotal : ${formatRupiah(total)}`;
        msg += `\nMetode: ${type === 'pickup' ? 'Pickup' : 'Delivery'}`;
        if (addr) msg += `\nAlamat: ${addr}`;

        window.open(`https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(msg)}`);
    }

    /* ---- Header Hamburger ---- */
    (function() {
        const hamburger = $('hamburger');
        const nav = $('nav');
        const body = document.body;

        function openMenu() {
            hamburger.classList.add('active');
            nav.classList.add('active');
            hamburger.setAttribute('aria-expanded', 'true');
            body.style.overflow = 'hidden';
        }

        function closeMenu() {
            hamburger.classList.remove('active');
            nav.classList.remove('active');
            hamburger.setAttribute('aria-expanded', 'false');
            body.style.overflow = '';
        }

        hamburger?.addEventListener('click', e => {
            e.stopPropagation();
            hamburger.classList.contains('active') ? closeMenu() : openMenu();
        });

        document.addEventListener('click', e => {
            if (window.innerWidth <= 900 && nav?.classList.contains('active') &&
                !nav.contains(e.target) && !hamburger.contains(e.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                if (nav?.classList.contains('active')) closeMenu();
                closeCart();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 900) closeMenu();
        });

        /* Header scroll shadow */
        window.addEventListener('scroll', () => {
            const header = document.querySelector('header');
            if (header) header.classList.toggle('scrolled', window.scrollY > 50);
        }, {
            passive: true
        });

        /* Mobile dropdown accordion */
        document.querySelectorAll('.dropdown .dropbtn').forEach(btn => {
            btn.addEventListener('click', e => {
                if (window.innerWidth > 900) return;
                e.preventDefault();
                e.stopPropagation();
                btn.closest('.dropdown').classList.toggle('active');
            });
        });
    })();

    /* ---- Init ---- */
    document.addEventListener('DOMContentLoaded', () => {
        updateCartCount();

        $('cartTrigger')?.addEventListener('click', e => {
            e.preventDefault();
            openCart();
        });
        $('cartOverlay')?.addEventListener('click', closeCart);
    });
    </script>

</body>

</html>