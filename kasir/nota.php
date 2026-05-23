<?php
session_start();
include '../config/database.php';

// Pastikan hanya kasir yang bisa akses
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Kasir - ENCAFE</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
    /* ==================================================
            UI/UX MODERN POS CHECKOUT (SPLIT SCREEN)
            ================================================== */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Inter', sans-serif;
    }

    body {
        background: #f5f7fa;
        /* Ganti 100vh menjadi 100dvh agar aman saat keyboard HP muncul */
        height: 100dvh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    /* ==================================================
           ANTI-BUG: KUNCI LAYOUT DARI GANGGUAN SWEETALERT
        ================================================== */
    body.swal2-shown:not(.swal2-no-backdrop):not(.swal2-toast-shown) {
        overflow: hidden !important;
        height: 100dvh !important;
        padding-right: 0 !important;
        /* Mencegah layar bergeser ke kiri */
    }

    body.swal2-height-auto {
        height: 100dvh !important;
    }

    .swal2-container {
        z-index: 2000 !important;
        /* Pastikan SweetAlert selalu paling depan */
    }

    /* HEADER */
    .nota-header {
        background: white;
        padding: 16px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        z-index: 10;
    }

    .btn-back {
        background: #f1f5f9;
        border: none;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
    }

    .btn-back:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    /* LAYOUT 2 KOLOM */
    .pos-container {
        display: flex;
        flex: 1;
        overflow: hidden;
        padding: 20px 30px;
        gap: 24px;
    }

    /* KOLOM KIRI (KERANJANG) */
    .cart-section {
        flex: 2;
        background: white;
        border-radius: 16px;
        display: flex;
        flex-direction: column;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }

    .cart-header {
        padding: 20px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
    }

    .cart-header h2 {
        font-size: 18px;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .cart-items {
        flex: 1;
        overflow-y: auto;
        padding: 10px 24px;
    }

    .cart-item-card {
        display: flex;
        align-items: center;
        padding: 16px 0;
        border-bottom: 1px solid #f1f5f9;
        gap: 16px;
    }

    .item-info {
        flex: 1;
    }

    .item-name {
        font-weight: 700;
        font-size: 15px;
        color: #1e293b;
        margin-bottom: 4px;
    }

    .item-price {
        font-weight: 600;
        color: #0a6b4e;
        font-size: 14px;
    }

    .qty-controls {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #f8fafc;
        padding: 6px;
        border-radius: 8px;
    }

    .btn-qty {
        width: 32px;
        height: 32px;
        border-radius: 6px;
        border: none;
        background: white;
        color: #0a6b4e;
        font-weight: bold;
        cursor: pointer;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .btn-qty:hover {
        background: #0a6b4e;
        color: white;
    }

    .qty-val {
        font-weight: 700;
        width: 30px;
        text-align: center;
    }

    .item-total {
        font-weight: 800;
        font-size: 16px;
        color: #1e293b;
        min-width: 100px;
        text-align: right;
    }

    .btn-delete {
        background: #fee2e2;
        color: #ef4444;
        border: none;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        cursor: pointer;
        transition: 0.2s;
    }

    .btn-delete:hover {
        background: #ef4444;
        color: white;
    }

    /* KOLOM KANAN (RINGKASAN & BAYAR) */
    .summary-section {
        flex: 1;
        background: white;
        border-radius: 16px;
        padding: 24px;
        display: flex;
        flex-direction: column;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        border: 1px solid #e2e8f0;
    }

    .pelanggan-box {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        padding: 16px;
        border-radius: 12px;
        margin-bottom: 24px;
        cursor: pointer;
        transition: 0.2s;
        text-align: center;
    }

    .pelanggan-box:hover {
        border-color: #0a6b4e;
        background: #f0fdf4;
    }

    .pelanggan-box h4 {
        margin: 0;
        color: #64748b;
        font-size: 13px;
        text-transform: uppercase;
        margin-bottom: 8px;
    }

    .pelanggan-box p {
        margin: 0;
        font-weight: 700;
        color: #0a6b4e;
        font-size: 16px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 16px;
        color: #64748b;
        font-size: 15px;
    }

    .summary-total {
        display: flex;
        justify-content: space-between;
        margin-top: 20px;
        padding-top: 20px;
        border-top: 2px dashed #e2e8f0;
    }

    .summary-total span {
        font-size: 16px;
        font-weight: 600;
        color: #1e293b;
    }

    .summary-total strong {
        font-size: 28px;
        font-weight: 800;
        color: #0a6b4e;
    }

    .btn-bayar-utama {
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
        border: none;
        padding: 20px;
        border-radius: 12px;
        font-size: 18px;
        font-weight: 800;
        cursor: pointer;
        margin-top: auto;
        box-shadow: 0 8px 16px rgba(10, 107, 78, 0.2);
        transition: 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .btn-bayar-utama:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(10, 107, 78, 0.3);
    }

    .action-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 16px;
    }

    .btn-outline {
        background: white;
        border: 2px solid #e2e8f0;
        padding: 12px;
        border-radius: 10px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: 0.2s;
    }

    .btn-outline:hover {
        border-color: #0a6b4e;
        color: #0a6b4e;
    }

    /* QUICK NOMINAL BUTTONS */
    .nominal-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-top: 12px;
    }

    .btn-nominal {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        padding: 10px;
        border-radius: 8px;
        font-weight: 700;
        color: #1e293b;
        cursor: pointer;
        transition: 0.2s;
        font-size: 14px;
    }

    .btn-nominal:hover {
        background: #e0f2fe;
        border-color: #3b82f6;
        color: #1d4ed8;
    }

    .btn-nominal.exact {
        background: #f0fdf4;
        border-color: #10b981;
        color: #047857;
    }

    /* POPUP MODAL (FIXED) */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        opacity: 0;
        pointer-events: none;
        transition: 0.3s ease;
        backdrop-filter: blur(4px);
    }

    .modal-overlay.show {
        opacity: 1;
        pointer-events: auto;
    }

    .modal-box {
        background: white;
        width: 100%;
        max-width: 450px;
        border-radius: 16px;
        overflow: hidden;
        transform: translateY(20px);
        transition: 0.3s ease;
    }

    .modal-overlay.show .modal-box {
        transform: translateY(0);
    }

    .modal-header {
        padding: 20px 24px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h3 {
        margin: 0;
        font-size: 18px;
    }

    .modal-close {
        background: #f1f5f9;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        cursor: pointer;
        transition: 0.2s;
    }

    .modal-close:hover {
        background: #e2e8f0;
    }

    .modal-body {
        padding: 24px;
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
        color: #475569;
    }

    .form-control {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        font-size: 15px;
    }

    .form-control:focus {
        outline: none;
        border-color: #0a6b4e;
    }

    .method-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin-bottom: 20px;
    }

    .method-item {
        text-align: center;
        padding: 15px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        color: #64748b;
        transition: 0.2s;
    }

    .method-item.active {
        border-color: #0a6b4e;
        background: #f0fdf4;
        color: #0a6b4e;
    }

    .empty-cart {
        text-align: center;
        padding: 50px 20px;
        color: #94a3b8;
    }

    .empty-cart i {
        font-size: 64px;
        margin-bottom: 16px;
        opacity: 0.5;
    }

    /* DRAFT LIST */
    .draft-list-wrapper {
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        background: #f8fafc;
    }

    .draft-item {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .draft-item:hover {
        border-color: #0a6b4e;
        box-shadow: 0 4px 12px rgba(10, 107, 78, 0.08);
        transform: translateY(-2px);
    }

    .draft-info {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .draft-icon {
        width: 48px;
        height: 48px;
        background: #e8f5e9;
        color: #0a6b4e;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .draft-details {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .draft-title {
        font-weight: 700;
        font-size: 15px;
        color: #1e293b;
    }

    .draft-meta {
        font-size: 13px;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .draft-meta span {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .draft-price {
        font-weight: 800;
        color: #0a6b4e;
        font-size: 15px;
    }

    .draft-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .btn-delete-draft {
        background: #fee2e2;
        color: #ef4444;
        border: none;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .btn-delete-draft:hover {
        background: #ef4444;
        color: white;
    }

    .empty-draft {
        text-align: center;
        padding: 40px 20px;
        color: #94a3b8;
    }

    .empty-draft i {
        font-size: 48px;
        margin-bottom: 16px;
        opacity: 0.5;
    }

    @media(max-width: 768px) {
        .pos-container {
            flex-direction: column;
            overflow-y: auto;
        }

        .cart-section,
        .summary-section {
            flex: none;
        }
    }
    </style>
</head>

<body>
    <header class="nota-header">
        <button class="btn-back" onclick="kembaliKeTransaksi()">
            <i class="fas fa-arrow-left"></i> Kembali Belanja
        </button>
        <div style="font-weight: 700; color: #1e293b;">
            <i class="fas fa-cash-register text-green-600"></i> Pembayaran
        </div>
    </header>

    <div class="pos-container">
        <div class="cart-section">
            <div class="cart-header">
                <h2><i class="fas fa-shopping-cart"></i> Item Keranjang</h2>
                <button class="btn-outline" style="padding: 6px 12px; font-size: 13px;" onclick="kosongkanKeranjang()">
                    <i class="fas fa-trash"></i> Kosongkan
                </button>
            </div>
            <div class="cart-items" id="cartItemsContainer"></div>
        </div>

        <div class="summary-section">
            <div class="pelanggan-box" onclick="bukaModal('modalPelanggan')">
                <h4><i class="fas fa-user"></i> Pelanggan</h4>
                <p id="pelangganText">UMUM (Pilih Pelanggan)</p>
            </div>

            <div class="summary-row">
                <span>Total Item</span>
                <strong id="summaryTotalItem">0</strong>
            </div>

            <div class="summary-total">
                <span>Total Bayar</span>
                <strong id="summaryTotalHarga">Rp 0</strong>
            </div>

            <button class="btn-bayar-utama" onclick="bukaModalBayar()">
                BAYAR SEKARANG
            </button>

            <div class="action-grid">
                <button class="btn-outline" onclick="bukaDaftarDraft()">
                    <i class="fas fa-folder-open"></i> Buka Draft
                </button>
                <button class="btn-outline" onclick="simpanDraft()">
                    <i class="fas fa-file-invoice"></i> Simpan Draft
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PELANGGAN -->
    <div class="modal-overlay" id="modalPelanggan">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Pilih Pelanggan</h3>
                <button class="modal-close" onclick="tutupModal('modalPelanggan')"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <input type="text" class="form-control" id="searchPelanggan" placeholder="Cari nama pelanggan..."
                        oninput="filterPelanggan()">
                </div>
                <div style="max-height: 250px; overflow-y: auto;" id="listPelanggan">
                    <?php 
                    $qPel = mysqli_query($conn, "SELECT * FROM pelanggan ORDER BY nama ASC LIMIT 10");
                    while($pel = mysqli_fetch_assoc($qPel)): ?>
                    <div class="pelanggan-item"
                        style="padding: 12px; border-bottom: 1px solid #e2e8f0; cursor: pointer;"
                        onclick="pilihPelanggan(<?= $pel['id'] ?>, '<?= addslashes($pel['nama']) ?>')">
                        <strong><?= htmlspecialchars($pel['nama']) ?></strong>
                        <small
                            style="display: block; color: #64748b;"><?= htmlspecialchars($pel['no_telp'] ?? '-') ?></small>
                    </div>
                    <?php endwhile; ?>
                </div>
                <button class="btn-bayar-utama" style="width: 100%; margin-top: 15px; padding: 12px; font-size: 14px;"
                    onclick="bukaModal('modalPelangganBaru')">
                    + PELANGGAN BARU
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PELANGGAN BARU -->
    <div class="modal-overlay" id="modalPelangganBaru">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Tambah Pelanggan</h3>
                <button class="modal-close" onclick="tutupModal('modalPelangganBaru')"><i
                        class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <form id="formPelangganBaru" onsubmit="simpanPelangganBaru(event)">
                    <div class="form-group">
                        <label>Nama Pelanggan <span style="color:red;">*</span></label>
                        <input type="text" class="form-control" name="nama" required>
                    </div>
                    <div class="form-group">
                        <label>No. Telp / WhatsApp</label>
                        <input type="text" class="form-control" name="no_telp">
                    </div>
                    <div class="form-group">
                        <label>Alamat (Opsional)</label>
                        <input type="text" class="form-control" name="alamat">
                    </div>
                    <div style="display: flex; gap: 10px; margin-top: 15px;">
                        <button type="button" class="btn-outline" style="flex: 1;"
                            onclick="bukaModal('modalPelanggan')">KEMBALI</button>
                        <button type="submit" class="btn-bayar-utama"
                            style="flex: 2; margin-top: 0; padding: 12px; font-size: 14px;">SIMPAN & PILIH</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL BAYAR -->
    <div class="modal-overlay" id="modalBayar">
        <div class="modal-box">
            <div class="modal-header">
                <h3>Selesaikan Pembayaran</h3>
                <button class="modal-close" onclick="tutupModal('modalBayar')"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <div style="text-align: center; margin-bottom: 24px;">
                    <span style="color: #64748b;">Total Tagihan</span>
                    <h2 id="tagihanBayar" style="font-size: 32px; color: #0a6b4e; margin: 5px 0;">Rp 0</h2>
                </div>

                <!-- TAMBAHAN: Opsi Tipe Pesanan -->
                <label style="font-weight: 600; margin-bottom: 10px; display: block; color: #475569;">Tipe
                    Pesanan</label>
                <div class="method-grid">
                    <div class="method-item active" id="btnPickup" onclick="pilihTipePesanan('pickup', this)">
                        <i class="fas fa-store"></i><br>Pick Up
                    </div>
                    <div class="method-item" id="btnDelivery" onclick="pilihTipePesanan('delivery', this)">
                        <i class="fas fa-motorcycle"></i><br>Delivery
                    </div>
                </div>
                <small id="deliveryWarning"
                    style="color: #ef4444; font-weight: 500; display: none; margin-top: -15px; margin-bottom: 15px; display: block;">
                    *Delivery hanya tersedia untuk transaksi minimal Rp 20.000
                </small>

                <label style="font-weight: 600; margin-bottom: 10px; display: block; color: #475569;">Metode
                    Pembayaran</label>
                <div class="method-grid">
                    <div class="method-item active" onclick="pilihMetode('cash', this)"><i
                            class="fas fa-money-bill"></i><br>Tunai</div>
                    <div class="method-item" onclick="pilihMetode('qris', this)"><i class="fas fa-qrcode"></i><br>QRIS
                    </div>
                    <div class="method-item" onclick="pilihMetode('transfer', this)"><i
                            class="fas fa-university"></i><br>Transfer</div>
                </div>

                <div class="form-group" id="inputUangContainer">
                    <label>Nominal Uang Diterima</label>
                    <input type="number" class="form-control" id="uangDiterima"
                        placeholder="Ketik nominal atau pilih di bawah..." style="font-size: 20px; font-weight: bold;">
                    <!-- TOMBOL QUICK NOMINAL -->
                    <div class="nominal-grid" id="quickNominalContainer">
                        <!-- Akan diisi otomatis oleh JavaScript -->
                    </div>
                </div>

                <button class="btn-bayar-utama" style="width: 100%; margin-top: 10px;" onclick="prosesCheckout()">
                    KONFIRMASI BAYAR
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL PEMBAYARAN SUKSES -->
    <div class="modal-overlay" id="modalSukses">
        <div class="modal-box" style="text-align: center; padding-bottom: 24px;">
            <div style="background: #0a6b4e; color: white; padding: 30px 20px; border-radius: 16px 16px 0 0;">
                <i class="fas fa-check-circle" style="font-size: 50px; margin-bottom: 10px;"></i>
                <h2 style="margin:0; font-size: 22px;">Pembayaran Berhasil!</h2>
            </div>
            <div class="modal-body">
                <p style="color: #64748b; font-weight: 600; margin-bottom: 5px;">Kembalian</p>
                <h1 style="color: #1e293b; font-size: 36px; margin-bottom: 24px; font-weight: 800;" id="teksKembalian">
                    Rp 0</h1>

                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <button class="btn-bayar-utama" style="width: 100%; padding: 14px; font-size: 15px;"
                        onclick="cetakStrukSekarang()">
                        <i class="fas fa-print"></i> CETAK STRUK
                    </button>
                    <button class="btn-outline" style="width: 100%; padding: 14px; font-size: 15px;"
                        onclick="kembaliKeTransaksi()">
                        <i class="fas fa-arrow-left"></i> KEMBALI KE TRANSAKSI
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL DAFTAR DRAFT -->
    <div class="modal-overlay" id="modalDaftarDraft">
        <div class="modal-box" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Draft Nota Tersimpan</h3>
                <button class="modal-close" onclick="tutupModal('modalDaftarDraft')"><i
                        class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" style="padding: 0; max-height: 400px; overflow-y: auto;">
                <div id="listDraftContainer"></div>
            </div>
        </div>
    </div>

    <script>
    let cart = [];
    let pelangganAktif = {
        id: null,
        nama: 'UMUM'
    };
    let metodeBayar = 'cash';
    let lastTransaksiId = null;
    let tipePesanan = 'pickup'; // Default selalu pickup

    document.addEventListener('DOMContentLoaded', () => {
        muatKeranjang();
    });

    function muatKeranjang() {
        try {
            const saved = localStorage.getItem('pos_cart');
            if (saved) cart = JSON.parse(saved);
        } catch (e) {
            cart = [];
        }
        renderUI();
    }

    function kembaliKeTransaksi() {
        window.location.href = 'transaksi.php';
    }

    function renderUI() {
        const container = document.getElementById('cartItemsContainer');
        let totalHarga = 0;
        let totalQty = 0;

        if (cart.length === 0) {
            container.innerHTML =
                `<div class="empty-cart"><i class="fas fa-shopping-basket"></i><h3>Keranjang Kosong</h3><p>Silakan pilih produk terlebih dahulu.</p></div>`;
            document.getElementById('summaryTotalItem').innerText = '0';
            document.getElementById('summaryTotalHarga').innerText = 'Rp 0';
            return;
        }

        let html = '';
        cart.forEach((item, index) => {
            const subtotal = item.qty * item.harga;
            totalHarga += subtotal;
            totalQty += item.qty;
            html += `
                <div class="cart-item-card">
                    <div class="item-info">
                        <div class="item-name">${item.nama}</div>
                        <div class="item-price">Rp ${item.harga.toLocaleString('id-ID')} / item</div>
                    </div>
                    <div class="qty-controls">
                        <button class="btn-qty" onclick="ubahQty(${index}, -1)">-</button>
                        <span class="qty-val">${item.qty}</span>
                        <button class="btn-qty" onclick="ubahQty(${index}, 1)">+</button>
                    </div>
                    <div class="item-total">Rp ${subtotal.toLocaleString('id-ID')}</div>
                    <button class="btn-delete" onclick="hapusItem(${index})"><i class="fas fa-trash"></i></button>
                </div>`;
        });
        container.innerHTML = html;
        document.getElementById('summaryTotalItem').innerText = totalQty;
        document.getElementById('summaryTotalHarga').innerText = 'Rp ' + totalHarga.toLocaleString('id-ID');
    }

    function ubahQty(index, delta) {
        let item = cart[index];
        let newQty = item.qty + delta;

        // Jika jumlah jadi 0, hapus dari keranjang
        if (newQty <= 0) {
            hapusItem(index);
            return;
        }

        // Cek batasan stok (JIKA data stok tersedia di keranjang)
        if (item.stok !== undefined && newQty > item.stok) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Stok Tidak Cukup!',
                text: `Sisa stok ${item.nama} hanya ${item.stok}`,
                showConfirmButton: false,
                timer: 2500
            });
            return;
        }

        // Jika lolos, update dan simpan
        item.qty = newQty;
        simpanKeranjang();
    }

    function hapusItem(index) {
        cart.splice(index, 1);
        simpanKeranjang();
    }

    function kosongkanKeranjang() {
        Swal.fire({
                title: 'Kosongkan?',
                text: 'Semua produk di keranjang akan dihapus!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, Kosongkan!'
            })
            .then((result) => {
                if (result.isConfirmed) {
                    cart = [];
                    simpanKeranjang();
                }
            });
    }

    function simpanKeranjang() {
        localStorage.setItem('pos_cart', JSON.stringify(cart));
        renderUI();
    }

    function bukaModal(id) {
        document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('show'));
        document.getElementById(id).classList.add('show');
    }

    function tutupModal(id) {
        document.getElementById(id).classList.remove('show');
    }

    // FUNGSI GENEREATE TEBAK NOMINAL
    function generateNominalButtons(total) {
        let container = document.getElementById('quickNominalContainer');
        container.innerHTML = '';

        // Buat daftar nominal logis (selalu ada opsi uang pas)
        let nominals = [total];

        // Pecahan umum Indonesia
        const pecahans = [50000, 100000];
        pecahans.forEach(p => {
            if (total < p) nominals.push(p);
        });

        // Pembulatan ke atas terdekat (kelipatan 5.000, 10.000, atau 50.000)
        let next5k = Math.ceil(total / 5000) * 5000;
        if (next5k > total) nominals.push(next5k);

        let next10k = Math.ceil(total / 10000) * 10000;
        if (next10k > total) nominals.push(next10k);

        let next50k = Math.ceil(total / 50000) * 50000;
        if (next50k > total) nominals.push(next50k);

        // Hapus duplikat & urutkan, ambil max 4 tombol
        nominals = [...new Set(nominals)].sort((a, b) => a - b).slice(0, 4);

        nominals.forEach(nom => {
            let isExact = nom === total;
            let text = isExact ? "Uang Pas" : "Rp " + nom.toLocaleString('id-ID');
            let btnClass = isExact ? "btn-nominal exact" : "btn-nominal";

            container.innerHTML +=
                `<button class="${btnClass}" onclick="setUangDiterima(${nom})">${text}</button>`;
        });
    }

    function setUangDiterima(val) {
        document.getElementById('uangDiterima').value = val;
    }

    function bukaModalBayar() {
        if (cart.length === 0) return Swal.fire('Oops!', 'Keranjang masih kosong.', 'warning');

        const total = cart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
        document.getElementById('tagihanBayar').innerText = 'Rp ' + total.toLocaleString('id-ID');

        // LOGIKA PENGUNCIAN DELIVERY
        const btnDelivery = document.getElementById('btnDelivery');
        const warningText = document.getElementById('deliveryWarning');

        if (total < 20000) {
            btnDelivery.style.opacity = '0.5';
            btnDelivery.style.cursor = 'not-allowed';
            warningText.style.display = 'block';
            // Paksa kembali ke pickup jika total tiba-tiba turun di bawah 20rb
            pilihTipePesanan('pickup', document.getElementById('btnPickup'));
        } else {
            btnDelivery.style.opacity = '1';
            btnDelivery.style.cursor = 'pointer';
            warningText.style.display = 'none';
        }

        // Kosongkan input dan generate tombol uang
        document.getElementById('uangDiterima').value = '';
        generateNominalButtons(total);
        pilihMetode('cash', document.querySelector('.method-item'));

        bukaModal('modalBayar');
    }

    function pilihMetode(metode, el) {
        metodeBayar = metode;
        document.querySelectorAll('.method-item').forEach(m => m.classList.remove('active'));
        el.classList.add('active');

        const total = cart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
        const container = document.getElementById('quickNominalContainer');
        const input = document.getElementById('uangDiterima');

        if (metode !== 'cash') {
            input.value = total; // Kalo QRIS/TF langsung auto isi uang pas
            container.style.display = 'none';
        } else {
            input.value = ''; // Kalo tunai, biarkan user ngetik/pilih
            container.style.display = 'grid';
        }
    }

    async function prosesCheckout() {
        const total = cart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
        const dibayar = parseInt(document.getElementById('uangDiterima').value) || 0;

        if (dibayar < total && metodeBayar === 'cash') return Swal.fire('Uang Kurang!',
            'Nominal yang diterima tidak cukup.', 'error');
        if (dibayar === 0 && metodeBayar === 'cash') return Swal.fire('Uang Kosong!',
            'Masukkan nominal uang yang diterima dari pelanggan.', 'error');

        const kembalian = dibayar - total;
        const payload = {
            cart: cart,
            pelanggan_id: pelangganAktif.id,
            metode_pembayaran: metodeBayar,
            tipe_pesanan: tipePesanan, // <---- DATA INI SEKARANG DIKIRIM
            total_bayar: total,
            uang_diterima: dibayar,
            kembalian: kembalian
        };

        Swal.fire({
            title: 'Memproses...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const response = await fetch('ajax/nota_bayar.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const res = await response.json();

            if (res.success) {
                Swal.close();
                cart = [];
                simpanKeranjang();

                // Simpan ID buat nanti dicetak
                lastTransaksiId = res.transaksi_id;

                // Update Layar Sukses
                document.getElementById('teksKembalian').innerText = 'Rp ' + kembalian.toLocaleString('id-ID');
                bukaModal('modalSukses'); // Tampilkan opsi cetak/kembali
            } else {
                Swal.fire('Gagal!', res.message || 'Gagal menyimpan transaksi', 'error');
            }
        } catch (error) {
            Swal.fire('Error Sistem', 'Gagal menghubungi server.', 'error');
        }
    }

    function pilihTipePesanan(tipe, el) {
        // Cek lagi logikanya (jaga-jaga jika dipaksa klik)
        const total = cart.reduce((sum, item) => sum + (item.harga * item.qty), 0);
        if (tipe === 'delivery' && total < 20000) {
            return Swal.fire('Tidak Tersedia', 'Delivery hanya untuk total belanja di atas Rp 20.000', 'warning');
        }

        tipePesanan = tipe;

        // Reset warna tombol tipe pesanan
        document.getElementById('btnPickup').classList.remove('active');
        document.getElementById('btnDelivery').classList.remove('active');

        // Set aktif tombol yang diklik
        el.classList.add('active');
    }

    function cetakStrukSekarang() {
        if (lastTransaksiId) {
            window.open('ajax/cetak_nota.php?id=' + lastTransaksiId, '_blank');
        }
    }

    // FUNGSI LAINNYA (PELANGGAN & DRAFT) TETAP SAMA
    function pilihPelanggan(id, nama) {
        pelangganAktif = {
            id,
            nama
        };
        document.getElementById('pelangganText').innerText = nama;
        tutupModal('modalPelanggan');
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Pelanggan: ' + nama,
            showConfirmButton: false,
            timer: 1500
        });
    }

    function filterPelanggan() {
        const keyword = document.getElementById('searchPelanggan').value.toLowerCase();
        document.querySelectorAll('.pelanggan-item').forEach(item => {
            item.style.display = item.innerText.toLowerCase().includes(keyword) ? 'block' : 'none';
        });
    }
    async function simpanPelangganBaru(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        Swal.fire({
            title: 'Menyimpan...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        try {
            const response = await fetch('ajax/pelanggan_simpan.php', {
                method: 'POST',
                body: formData
            });
            const textResponse = await response.text();
            try {
                const res = JSON.parse(textResponse);
                if (res.success) {
                    pilihPelanggan(res.id, res.nama);
                    tutupModal('modalPelangganBaru');
                    form.reset();
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Pelanggan berhasil ditambahkan',
                        showConfirmButton: false,
                        timer: 1500
                    });
                } else Swal.fire('Gagal', res.message, 'error');
            } catch (err) {
                Swal.fire('Error', 'Format respon dari server salah.', 'error');
            }
        } catch (err) {
            Swal.fire('Error Sistem', 'Gagal menghubungi server.', 'error');
        }
    }

    async function simpanDraft() {
        if (cart.length === 0) return Swal.fire('Oops', 'Keranjang kosong', 'warning');
        Swal.fire({
            title: 'Simpan Draft?',
            input: 'text',
            inputPlaceholder: 'Keterangan (Opsional)',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            confirmButtonColor: '#0a6b4e'
        }).then(async (result) => {
            if (result.isConfirmed) {
                const payload = {
                    cart: cart,
                    pelanggan_id: pelangganAktif.id,
                    keterangan: result.value || pelangganAktif.nama
                };
                Swal.fire({
                    title: 'Menyimpan...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                try {
                    const response = await fetch('ajax/nota_simpan.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    const res = await response.json();
                    if (res.success) {
                        Swal.fire('Tersimpan!', 'Nota masuk ke draft', 'success').then(() => {
                            cart = [];
                            simpanKeranjang();
                            kembaliKeTransaksi();
                        });
                    } else Swal.fire('Gagal', res.message, 'error');
                } catch (e) {
                    Swal.fire('Error', 'Gagal menghubungi server', 'error');
                }
            }
        });
    }

    async function bukaDaftarDraft() {
        bukaModal('modalDaftarDraft');
        const container = document.getElementById('listDraftContainer');
        container.innerHTML =
            `<div style="padding: 30px; text-align: center; color: #94a3b8;"><i class="fas fa-spinner fa-spin" style="font-size: 24px; margin-bottom: 10px;"></i><p>Memuat draft...</p></div>`;
        try {
            const response = await fetch('ajax/nota_tersimpan_list.php');
            container.innerHTML = await response.text();
        } catch (error) {
            container.innerHTML = `<p style="text-align:center;color:red;">Gagal memuat data.</p>`;
        }
    }

    async function lanjutkanDraft(transaksiId) {
        tutupModal('modalDaftarDraft');
        if (cart.length > 0) {
            const konfirm = await Swal.fire({
                title: 'Timpa Keranjang?',
                text: 'Keranjang saat ini tidak kosong. Yakin ingin menimpanya?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                confirmButtonColor: '#0a6b4e'
            });
            if (!konfirm.isConfirmed) {
                bukaModal('modalDaftarDraft');
                return;
            }
        }
        Swal.fire({
            title: 'Memuat...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        try {
            const response = await fetch(`ajax/nota_load.php?id=${transaksiId}`);
            const res = await response.json();
            if (res.success) {
                cart = res.cart;
                simpanKeranjang();
                if (res.pelanggan_id) pilihPelanggan(res.pelanggan_id, res.pelanggan_nama);
                else {
                    pelangganAktif = {
                        id: null,
                        nama: 'UMUM'
                    };
                    document.getElementById('pelangganText').innerText = 'UMUM (Pilih Pelanggan)';
                }
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Draft dimuat',
                    showConfirmButton: false,
                    timer: 1500
                });
            } else {
                Swal.fire('Gagal', res.message, 'error');
                bukaModal('modalDaftarDraft');
            }
        } catch (error) {
            Swal.fire('Error Sistem', 'Gagal menghubungi server.', 'error');
        }
    }

    async function hapusDraft(transaksiId, event) {
        event.stopPropagation();
        tutupModal('modalDaftarDraft');
        const konfirm = await Swal.fire({
            title: 'Hapus Draft?',
            text: 'Akan dihapus permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            confirmButtonColor: '#ef4444'
        });
        if (konfirm.isConfirmed) {
            Swal.fire({
                title: 'Menghapus...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            try {
                const fd = new FormData();
                fd.append('id', transaksiId);
                const response = await fetch('ajax/nota_batal.php', {
                    method: 'POST',
                    body: fd
                });
                const res = await response.json();
                if (res.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Dihapus',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    bukaDaftarDraft();
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                    bukaDaftarDraft();
                }
            } catch (e) {
                Swal.fire('Error', 'Gagal menghubungi server.', 'error');
                bukaDaftarDraft();
            }
        } else {
            bukaModal('modalDaftarDraft');
        }
    }
    </script>
</body>

</html>