<?php
session_start();
require_once '../../config/database.php';
$page_title = 'Verifikasi Produk Tenant';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}


// Ambil data produk yang berstatus 'pending'
$query = "
    SELECT pt.*, t.nama_toko, k.nama_kategori AS nama_kategori 
    FROM produk_tenant pt 
    JOIN tenant t ON pt.tenant_id = t.id 
    LEFT JOIN kategori k ON pt.kategori_id = k.id
    WHERE pt.status = 'pending'
    ORDER BY pt.tgl_dibuat ASC
";
$pending_products = $conn->query($query);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
/* ===== STYLE KHUSUS HALAMAN VERIFIKASI ===== */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.page-title h2 {
    font-size: 22px;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 4px;
}

.page-title p {
    color: #64748b;
    font-size: 14px;
    margin: 0;
}

.admin-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    border: 1px solid #eef0f3;
    overflow: hidden;
}

.table-responsive {
    overflow-x: auto;
    width: 100%;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
}

.modern-table th {
    background: #f8fafc;
    padding: 16px 20px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

.modern-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #eef0f3;
    vertical-align: middle;
    font-size: 14px;
}

.modern-table tr:hover {
    background: #f8fafc;
}

.toko-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #f1f5f9;
    padding: 4px 10px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 12px;
    color: #0f172a;
}

.toko-badge i {
    color: #0a6b4e;
}

.btn-review {
    background: #0a6b4e;
    color: white;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: none;
    cursor: pointer;
    transition: 0.2s;
}

.btn-review:hover {
    background: #085c42;
    transform: translateY(-2px);
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state i {
    font-size: 48px;
    color: #cbd5e1;
    margin-bottom: 16px;
}

/* === MODAL STYLING === */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.modal-overlay.show {
    display: flex;
    opacity: 1;
}

.modal-content {
    background: white;
    border-radius: 16px;
    width: 90%;
    max-width: 650px;
    /* Diperlebar sedikit untuk ruang foto */
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
    transform: translateY(20px);
    transition: transform 0.3s ease;
}

.modal-overlay.show .modal-content {
    transform: translateY(0);
}

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eef0f3;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8fafc;
    position: sticky;
    top: 0;
    z-index: 10;
}

.modal-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
}

.btn-close {
    background: none;
    border: none;
    font-size: 20px;
    color: #64748b;
    cursor: pointer;
}

.modal-body {
    padding: 24px;
}

.review-grid {
    display: grid;
    grid-template-columns: 140px 1fr;
    gap: 16px;
    margin-bottom: 24px;
}

.review-label {
    font-weight: 700;
    color: #64748b;
    font-size: 13px;
}

.review-value {
    font-weight: 600;
    color: #1e293b;
    font-size: 14px;
}

/* Modifikasi Galeri Foto Modal */
.gallery-preview-modal {
    display: flex;
    gap: 12px;
    overflow-x: auto;
    padding-bottom: 8px;
}

.gallery-preview-modal img {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    flex-shrink: 0;
    background: #f8fafc;
}

.modal-footer {
    padding: 20px 24px;
    border-top: 1px solid #eef0f3;
    display: flex;
    gap: 12px;
    background: #f8fafc;
    position: sticky;
    bottom: 0;
}

.btn-acc {
    background: #10b981;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 700;
    border: none;
    cursor: pointer;
    flex: 1;
}

.btn-tolak {
    background: #ef4444;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: 700;
    border: none;
    cursor: pointer;
    flex: 1;
}

/* Textarea Tolak */
.tolak-area {
    display: none;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px dashed #e2e8f0;
}

.tolak-area textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #f87171;
    border-radius: 8px;
    outline: none;
    margin-bottom: 12px;
}
</style>

<div class="content">

    <?php if (isset($_SESSION['alert'])): ?>
    <div
        style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 16px; border-radius: 8px; margin-bottom: 24px; font-weight: 600;">
        <i class="fa-solid fa-circle-check"></i> <?= $_SESSION['alert']['message'] ?>
    </div>
    <?php unset($_SESSION['alert']); endif; ?>

    <div class="page-header">
        <div class="page-title">
            <h2>Verifikasi Produk Tenant</h2>
            <p>Daftar produk baru yang menunggu persetujuan (ACC) dari Admin.</p>
        </div>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Tanggal Pengajuan</th>
                        <th>Tenant / Toko</th>
                        <th>Nama Produk</th>
                        <th>Harga Pengajuan</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pending_products->num_rows === 0): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="fa-solid fa-clipboard-check"></i>
                                <h3 style="font-size: 18px; color: #333; margin-bottom: 8px;">Semua Bersih!</h3>
                                <p style="color: #64748b;">Tidak ada produk baru yang perlu diverifikasi saat ini.</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>

                    <?php while ($p = $pending_products->fetch_assoc()): ?>
                    <tr>
                        <td style="color: #64748b; font-size: 13px;">
                            <?= date('d M Y, H:i', strtotime($p['tgl_dibuat'])) ?>
                        </td>
                        <td>
                            <div class="toko-badge">
                                <i class="fa-solid fa-store"></i> <?= htmlspecialchars($p['nama_toko']) ?>
                            </div>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($p['nama_produk']) ?></strong>
                            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                                Kategori: <?= htmlspecialchars($p['nama_kategori'] ?? '-') ?>
                            </div>
                        </td>
                        <td style="font-weight: 700; color: #0a6b4e;">
                            Rp <?= number_format($p['harga'], 0, ',', '.') ?>
                        </td>
                        <td style="text-align: center;">
                            <!-- Meneruskan seluruh data row dalam format JSON ke JS -->
                            <button type="button" class="btn-review" onclick='bukaModalTinjau(<?= json_encode($p) ?>)'>
                                <i class="fa-solid fa-magnifying-glass"></i> Tinjau
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<div class="modal-overlay" id="modalTinjau">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Tinjau Produk Tenant</h3>
            <button class="btn-close" onclick="tutupModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="modal-body">
            <div class="review-grid">
                <div class="review-label">Nama Toko</div>
                <div class="review-value" id="m_toko"></div>

                <div class="review-label">Kategori</div>
                <div class="review-value" id="m_kategori"></div>

                <div class="review-label">Nama Produk</div>
                <div class="review-value" id="m_produk"></div>

                <div class="review-label">Deskripsi Singkat</div>
                <div class="review-value" id="m_deskripsi_singkat"
                    style="font-weight: 400; font-size: 13px; line-height: 1.5; color: #475569;">
                </div>

                <div class="review-label">Deskripsi Panjang</div>
                <div class="review-value" id="m_deskripsi_panjang"
                    style="font-weight: 400; font-size: 13px; line-height: 1.6; color: #475569; white-space: pre-wrap;">
                </div>

                <div class="review-label">Stok & Satuan</div>
                <div class="review-value" id="m_stok"></div>

                <div class="review-label">Harga Diajukan</div>
                <div class="review-value">
                    <span id="m_harga" style="font-size: 16px; color: #0a6b4e;"></span>
                    <div style="font-size: 12px; color: #ef4444; margin-top: 4px; font-weight: 500;">
                        *Potongan Encafe (10%): <span id="m_fee"></span><br>
                        *Pendapatan Bersih Tenant: <span id="m_bersih"></span>
                    </div>
                </div>

                <div class="review-label">Galeri Foto</div>
                <div class="review-value">
                    <!-- Penampung foto yang di-generate via JS -->
                    <div class="gallery-preview-modal" id="m_galeri_foto"></div>
                </div>
            </div>

            <div class="tolak-area" id="areaTolak">
                <form action="aksi_tolak_produk.php" method="POST">
                    <input type="hidden" name="id_produk_tenant" id="id_tolak">
                    <label
                        style="font-weight: 700; color: #ef4444; font-size: 13px; display: block; margin-bottom: 8px;">Berikan
                        Alasan Penolakan:</label>
                    <textarea name="catatan_admin" rows="3"
                        placeholder="Contoh: Foto buram, tolong ganti dengan yang lebih jelas." required></textarea>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="btn-tolak">Kirim Penolakan</button>
                        <button type="button" class="btn-review" style="background: #64748b;"
                            onclick="batalTolak()">Batal</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal-footer" id="footerAksi">
            <form action="aksi_approve.php" method="POST" style="flex: 1;"
                onsubmit="return confirm('Yakin ingin menyetujui produk ini? Anda harus mengatur margin admin setelah ini.')">
                <input type="hidden" name="id_produk_tenant" id="id_acc">
                <button type="submit" class="btn-acc"><i class="fa-solid fa-check"></i> Setujui Produk</button>
            </form>

            <button type="button" class="btn-tolak" onclick="tampilkanAreaTolak()"><i class="fa-solid fa-xmark"></i>
                Tolak</button>
        </div>
    </div>
</div>

<script>
// Fungsi Format Rupiah
const formatRp = (num) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0
}).format(num);

// Ambil elemen modal
const modal = document.getElementById('modalTinjau');
const areaTolak = document.getElementById('areaTolak');
const footerAksi = document.getElementById('footerAksi');

function bukaModalTinjau(data) {
    // Isi data teks
    document.getElementById('m_toko').innerText = data.nama_toko;
    document.getElementById('m_kategori').innerText = data.nama_kategori || '-';
    document.getElementById('m_produk').innerText = data.nama_produk;
    document.getElementById('m_deskripsi_singkat').innerText = data.deskripsi_singkat || '-';
    document.getElementById('m_deskripsi_panjang').innerText = data.deskripsi_panjang || '-';
    document.getElementById('m_stok').innerText = data.stok + ' ' + (data.satuan || 'pcs');

    // Kalkulasi Harga
    let harga = parseFloat(data.harga);
    let fee = harga * 0.10;
    let bersih = harga - fee;

    document.getElementById('m_harga').innerText = formatRp(harga);
    document.getElementById('m_fee').innerText = formatRp(fee);
    document.getElementById('m_bersih').innerText = formatRp(bersih);

    // Proses Galeri Foto
    const basePath = '../../assets/img/produk/';
    const galeriContainer = document.getElementById('m_galeri_foto');
    galeriContainer.innerHTML = ''; // Kosongkan galeri sebelum diisi ulang

    // Foto Utama (Wajib)
    if (data.foto_utama) {
        galeriContainer.innerHTML +=
            `<img src="${basePath + data.foto_utama}" alt="Foto Utama" onerror="this.src='../../assets/img/default-product.png'">`;
    } else {
        galeriContainer.innerHTML += `<img src="../../assets/img/default-product.png" alt="Tidak ada foto">`;
    }

    // Foto 2 (Opsional)
    if (data.foto_2) {
        galeriContainer.innerHTML +=
            `<img src="${basePath + data.foto_2}" alt="Foto 2" onerror="this.style.display='none'">`;
    }

    // Foto 3 (Opsional)
    if (data.foto_3) {
        galeriContainer.innerHTML +=
            `<img src="${basePath + data.foto_3}" alt="Foto 3" onerror="this.style.display='none'">`;
    }

    // Isi Input Hidden untuk Form Submit
    document.getElementById('id_acc').value = data.id;
    document.getElementById('id_tolak').value = data.id;

    // Reset UI Modal (Sembunyikan form penolakan)
    areaTolak.style.display = 'none';
    footerAksi.style.display = 'flex';

    // Tampilkan Modal
    modal.classList.add('show');
}

function tutupModal() {
    modal.classList.remove('show');
}

function tampilkanAreaTolak() {
    footerAksi.style.display = 'none';
    areaTolak.style.display = 'block';
}

function batalTolak() {
    areaTolak.style.display = 'none';
    footerAksi.style.display = 'flex';
}
</script>