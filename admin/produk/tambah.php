<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
$page = "Tambah Produk";

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 2. SANITASI INPUT DASAR
    $nama           = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $desc_panjang   = mysqli_real_escape_string($conn, $_POST['deskripsi_panjang']);
    $desc_singkat   = mysqli_real_escape_string($conn, $_POST['deskripsi_singkat']);
    $tenant_id      = (int)$_POST['tenant_id']; // DIUBAH DARI umkm_id
    $stok           = (int)$_POST['stok'];
    $bisa_reseller  = isset($_POST['bisa_reseller']) ? 1 : 0;
    $harga_asli     = (int)$_POST['harga_asli'];
    $kategori_id    = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : "NULL";

    // 3. LOGIKA HARGA & MARGIN (MENCEGAH MINUS)
    $margin_value   = max(0, (int)$_POST['margin_value']); // Tidak boleh minus
    $margin_type    = $_POST['margin_type'] ?? 'rupiah';
    
    // Hitung nominal margin admin
    $margin_admin = ($margin_type === 'persen') ? round($harga_asli * $margin_value / 100) : $margin_value;
    $harga_sebelum_diskon = $harga_asli + $margin_admin;

    // 4. LOGIKA DISKON (BATASI AGAR TIDAK DIBAWAH HARGA ASLI)
    $diskon_tipe    = !empty($_POST['diskon_tipe']) ? $_POST['diskon_tipe'] : NULL;
    $diskon_nilai   = max(0, (int)$_POST['diskon_nilai']);
    
    $potongan_diskon = 0;
    if ($diskon_nilai > 0) {
        $potongan_diskon = ($diskon_tipe === 'persen') ? round($harga_sebelum_diskon * $diskon_nilai / 100) : $diskon_nilai;
    }

    $harga_jual = $harga_sebelum_diskon - $potongan_diskon;

    // VALIDASI: Harga Jual tidak boleh lebih rendah dari harga asli (Proteksi Admin)
    if ($harga_jual < $harga_asli) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Diskon terlalu besar! Harga jual tidak boleh di bawah harga modal Tenant.'];
        header('Location: index.php');
        exit;
    }

    // 5. VALIDASI HARGA RESELLER
    // Bagian PHP sebelum INSERT
    $harga_reseller = null;
    if ($bisa_reseller) {
        // Jika input ada, gunakan itu. Jika kosong (jarang terjadi karena JS), gunakan harga asli
        $harga_reseller = (!empty($_POST['harga_reseller'])) ? (int)$_POST['harga_reseller'] : $harga_asli;
        
        // Admin dilarang rugi: Reseller tidak boleh di bawah harga modal
        if ($harga_reseller < $harga_asli) {
            $harga_reseller = $harga_asli;
        }
    }

    // 6. PROSES UPLOAD GAMBAR (VALIDASI TIPE & UKURAN)
    $foto = '';
    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
    
    if (!empty($_FILES['foto']['name'])) {
        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $file_size = $_FILES['foto']['size'];

        if (in_array($file_ext, $allowed_ext) && $file_size <= 2000000) {
            $foto = 'produk_' . time() . '.' . $file_ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], '../../assets/img/produk/' . $foto);
        } else {
            $_SESSION['alert'] = ['type' => 'error', 'message' => 'Foto utama harus gambar & maks 2MB.'];
            header('Location: tambah.php'); exit;
        }
    }

    // Galeri
    $gallery = [];
    if (!empty($_FILES['foto_lain']['name'][0])) {
        foreach ($_FILES['foto_lain']['tmp_name'] as $i => $tmp) {
            if(empty($tmp)) continue;
            $file_ext = strtolower(pathinfo($_FILES['foto_lain']['name'][$i], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed_ext)) {
                $filename = 'gallery_' . time() . '_' . rand(100,999) . '.' . $file_ext;
                move_uploaded_file($tmp, '../../assets/img/produk/' . $filename);
                $gallery[] = $filename;
            }
        }
    }
    $gallery_json = !empty($gallery) ? json_encode($gallery) : NULL;

// 7. EKSEKUSI DATABASE KE TABEL 'produk'
    $query = "INSERT INTO produk (
        tenant_id, kategori_id, nama_produk, deskripsi_panjang, deskripsi_singkat,
        harga_asli, margin_value, margin_type, margin_admin,
        harga_jual, harga_reseller, diskon_tipe, diskon_nilai,
        stok, bisa_reseller, foto, foto_lain, created_at
    ) VALUES (
        $tenant_id, $kategori_id, '$nama', '$desc_panjang', '$desc_singkat',
        $harga_asli, $margin_value, '$margin_type', $margin_admin,
        $harga_jual, 
        ".($harga_reseller !== null ? $harga_reseller : "NULL").",
        ".($diskon_tipe ? "'$diskon_tipe'" : "NULL").",
        ".($diskon_nilai > 0 ? $diskon_nilai : "NULL").",
        $stok, $bisa_reseller, '$foto',
        ".($gallery_json ? "'$gallery_json'" : "NULL").",
        NOW()
    )";

    if(mysqli_query($conn, $query)){
        // Tangkap ID produk yang baru saja dibuat
        $produk_id = mysqli_insert_id($conn);
        
        // --- PROSES SIMPAN KE TABEL 'produk_tenant' ---
        
        // Ekstrak foto_2 dan foto_3 dari array gallery jika ada
        $foto_2 = isset($gallery[0]) ? "'" . $gallery[0] . "'" : "NULL";
        $foto_3 = isset($gallery[1]) ? "'" . $gallery[1] . "'" : "NULL";
        
        // Atur status default di tenant. Karena tombolnya "Terbitkan", kita set 'live' 
        // (Ubah jadi 'pending' jika butuh approval admin)
        $status_tenant = 'live'; 
        
        $query_tenant = "INSERT INTO produk_tenant (
            tenant_id, produk_id, kategori_id, nama_produk, deskripsi_singkat, deskripsi_panjang,
            harga, stok, foto_utama, foto_2, foto_3, status, tgl_dibuat, tgl_diupdate
        ) VALUES (
            $tenant_id, 
            $produk_id, 
            $kategori_id, 
            '$nama', 
            '$desc_singkat', 
            '$desc_panjang',
            $harga_asli, 
            $stok, 
            '$foto', 
            $foto_2, 
            $foto_3, 
            '$status_tenant', 
            NOW(), 
            NOW()
        )";
        
        // Eksekusi insert ke tabel produk_tenant
        $insert_tenant = mysqli_query($conn, $query_tenant);
        
        if(!$insert_tenant) {
            // Opsional: Log error jika insert ke produk_tenant gagal
            error_log("Gagal insert produk_tenant: " . mysqli_error($conn));
        }
        // ----------------------------------------------

        include '_simpan_varian.php'; // Simpan varian setelah produk berhasil tersimpan
        $_SESSION['alert'] = ['type' => 'success', 'message' => 'Produk berhasil diterbitkan ke pusat dan tenant!'];
        header('Location: index.php');
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Database Error: ' . mysqli_error($conn)];
        header('Location: tambah.php');
    }
    exit;
}

// --- BAGIAN 2: PENGAMBILAN DATA UNTUK FORM (GET) ---
include '_simpan_varian.php';
include '../includes/header.php';
include '../includes/sidebar.php';

// CEK JUMLAH PRODUK SAAT INI UNTUK NOTIFIKASI
$countQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM produk");
$countResult = mysqli_fetch_assoc($countQuery);
$jumlahProduk = $countResult['total'];

// Pastikan query ini berada di luar blok POST agar selalu terpanggil
// DIUBAH DARI umkm MENJADI tenant
$tenantQuery = mysqli_query($conn, "SELECT id, nama_toko FROM tenant ORDER BY nama_toko ASC");

// Ambil list kategori untuk ditampilkan di dropdown saat halaman dimuat
$katQuery = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
?>

<div class="content">

    <div class="header-tambah-produk">
        <h2></h2>
        <div class="box publish">
            <button class="btn-publish" form="product-form">
                Terbitkan
            </button>
        </div>
    </div>


    <form method="post" enctype="multipart/form-data" class="product-form" id="product-form">

        <div class="container">

            <!-- LEFT -->
            <div class="left">
                <input type="text" name="nama_produk" placeholder="Nama Produk" required>

                <textarea name="deskripsi_panjang" rows="8" placeholder="Deskripsi Produk"></textarea>

                <textarea name="deskripsi_singkat" rows="4" placeholder="Deskripsi Singkat Produk"></textarea>

                <label>Pilih Toko / Tenant</label>
                <select name="tenant_id" required>
                    <option value="">-- Pilih Toko / Tenant --</option>
                    <?php while($t = mysqli_fetch_assoc($tenantQuery)): ?>
                    <option value="<?= $t['id'] ?>">
                        <?= htmlspecialchars($t['nama_toko']) ?>
                    </option>
                    <?php endwhile ?>
                </select>

                <label>Kategori Produk</label>
                <div class="category-wrapper">
                    <div class="category-select-group">
                        <select name="kategori_id" id="kategori_id">
                            <option value="">Tanpa Kategori</option>
                            <?php while($k = mysqli_fetch_assoc($katQuery)): ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                        <button type="button" class="btn-add-kat" onclick="toggleAddCategory()">+ Baru</button>
                    </div>

                    <div id="new-category-input" style="display:none; margin-top: 10px;">
                        <div class="margin-input">
                            <input type="text" id="new_kat_name" placeholder="Nama Kategori Baru">
                            <button type="button" class="btn-save-kat" onclick="saveNewCategory()">✔ Simpan</button>
                        </div>
                    </div>
                </div>


                <h4>Harga</h4>

                <div class="price-wrapper">
                    <!-- Harga Modal Tenant -->
                    <div class="field">
                        <label>Harga Modal (Tenant)</label>
                        <input type="number" id="harga_asli" name="harga_asli" required>
                    </div>

                    <!-- Margin -->
                    <div class="field margin-field">
                        <label>Margin</label>
                        <div class="margin-input">
                            <input type="number" id="margin_value" name="margin_value" min="0" required>
                            <select id="margin_type" name="margin_type">
                                <option value="rupiah" selected>Rp</option>
                                <option value="persen">%</option>
                            </select>
                        </div>
                        <small id="error-margin" class="error-text"></small>
                    </div>

                    <!-- Harga Jual -->
                    <div class="field">
                        <label>Harga Jual</label>
                        <input type="text" id="harga_jual" readonly>
                    </div>
                </div>

                <p class="info-note">
                    Harga jual dihitung otomatis dari harga modal Tenant + margin
                </p>


                <div class="info-note">
                    Harga jual otomatis = Harga Modal Tenant + Margin Admin
                </div>


                <h4>Diskon (Opsional)</h4>

                <div class="price-wrapper">

                    <div class="field">
                        <label>Diskon</label>
                        <div class="margin-input">
                            <input type="number" id="diskon_nilai" name="diskon_nilai" min="0" placeholder="0">
                            <select id="diskon_tipe" name="diskon_tipe">
                                <option value="nominal">Rp</option>
                                <option value="persen">%</option>
                            </select>
                        </div>
                        <small id="error-diskon" class="error-text"></small>
                    </div>

                    <div class="field hasil-harga" id="diskonResult" style="display:none">
                        <label>Harga Setelah Diskon</label>
                        <input type="text" id="harga_diskon" readonly>
                    </div>

                </div>

                <p class="info-note">
                    Harga setelah diskon akan terlihat di halaman produk
                </p>
            </div>



            <!-- RIGHT -->
            <div class="right">

                <div class="box">
                    <label>Gambar Produk</label>

                    <div class="image-preview" id="mainPreview">
                        <span class="placeholder">Tidak Ada Gambar</span>
                    </div>

                    <input type="file" name="foto" id="fotoInput" accept="image/*">

                    <button type="button" class="btn-remove" id="removeMainImage" hidden>
                        Hapus gambar
                    </button>
                </div>


                <div class="box">
                    <label>Galeri Produk</label>

                    <div class="gallery-preview" id="galleryPreview"></div>

                    <label class="btn-gallery">
                        + Tambah Gambar Galeri Produk
                        <input type="file" name="foto_lain[]" id="galleryInput" multiple hidden>
                    </label>
                </div>


                <div class="box">
                    <label class="box-label">Stok Produk</label>

                    <div class="stok-input">
                        <button type="button" onclick="ubahStok(-1)">−</button>
                        <input type="number" name="stok" id="stok" min="0" value="0" required>
                        <button type="button" onclick="ubahStok(1)">+</button>
                    </div>
                </div>



                <!-- <div class="box toggle-box">
                    <label>Bisa Reseller</label>

                    <label class="switch">
                        <input type="checkbox" name="bisa_reseller" value="1">
                        <span class="slider"></span>
                    </label>

                    <span class="toggle-label" id="resellerStatus">OFF</span>
                </div> -->

                <div class="box" id="resellerPriceBox" style="display:none;">
                    <label>Harga Reseller</label>
                    <input type="number" name="harga_reseller" id="harga_reseller"
                        placeholder="Masukkan harga reseller">
                    <small id="error-reseller" class="error-text"></small>
                </div>



            </div>

        </div>

        <div class="varian-full-width">
            <?php 
                // Gunakan ini untuk tambah.php
                $varianList = []; include '_varian_box.php'; 
                
            ?>
        </div>
    </form>
</div>

<style>
.varian-full-width {
    margin-top: 25px;
    width: 100%;
}

.header-tambah-produk {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.product-form {
    max-width: none;
}

.container {
    display: flex;
    gap: 30px;
}

.left {
    width: 75%;
    background: #fff;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, .08);
}

.left input,
.left textarea,
.left select {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.price-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 15px;
    margin-bottom: 15px;
}

.field label {
    font-size: 13px;
    margin-bottom: 5px;
    display: block;
}

.margin-input {
    display: flex;
}

.margin-input input {
    flex: 1;
    border-radius: 8px 0 0 8px;
}

.margin-input select {
    width: 70px;
    border-left: 0;
    border-radius: 0 8px 8px 0;
}

#harga_jual {
    background: #f0f0f0;
    font-weight: 600;
}

#harga_diskon {
    background: #f0f0f0;
    font-weight: 600;
}


.info-note {
    font-size: 13px;
    color: #666;
    margin-bottom: 20px;
}

.right {
    width: 25%;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.right .box {
    background: #fff;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, .08);
}

.publish {
    position: sticky;
    top: 90px;
}

.btn-publish {
    width: 100%;
    background: #0a6b4e;
    color: #fff;
    padding: 14px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
}

.btn-publish:hover {
    background: #095c42;
}

.btn-publish:disabled {
    background: #ccc;
    cursor: not-allowed;
    opacity: 0.6;
}

.check {
    display: flex;
    gap: 8px;
    align-items: center;
}

.image-preview {
    width: 100%;
    height: 180px;
    margin-top: 5px;
    border: 2px dashed #ddd;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-bottom: 10px;
    background: #fafafa;
}

.image-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.image-preview .placeholder {
    color: #aaa;
    font-size: 13px;
}

.btn-remove {
    margin-top: 5px;
    background: #d32f2f;
    color: #fff;
    border: none;
    padding: 8px;
    border-radius: 8px;
    cursor: pointer;
    width: 100%;
    font-size: 13px;
}

.btn-remove:hover {
    background: #b71c1c;
}

.btn-remove:disabled {
    background: #ccc;
    cursor: not-allowed;
}


.gallery-preview {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    margin-bottom: 10px;
}

.gallery-preview .img-box {
    position: relative;
}

.gallery-preview img {
    width: 100%;
    height: 70px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid #ddd;
}

.gallery-preview .remove {
    position: absolute;
    top: 4px;
    right: 4px;
    background: #d32f2f;
    color: #fff;
    border: none;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    font-size: 12px;
    cursor: pointer;
}

.btn-gallery {
    display: block;
    text-align: center;
    padding: 10px;
    border: 1px dashed #aaa;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    color: #0a6b4e;
    transition: .2s;
}

.btn-gallery:hover {
    background: #f0f7f5;
}

.box-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
}

.stok-input {
    display: flex;
    align-items: center;
    border: 1px solid #ddd;
    border-radius: 10px;
    overflow: hidden;
}

.stok-input input {
    width: 100%;
    text-align: center;
    border: none;
    padding: 12px;
    font-size: 16px;
    outline: none;
}

.stok-input button {
    width: 45px;
    height: 45px;
    border: none;
    background: #f0f0f0;
    font-size: 18px;
    cursor: pointer;
}

.stok-input button:hover {
    background: #e0e0e0;
}

.stok-input button:disabled {
    background: #f5f5f5;
    cursor: not-allowed;
    opacity: 0.5;
}


.toggle-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

/* SWITCH */
.switch {
    position: relative;
    display: inline-block;
    width: 52px;
    height: 28px;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background-color: #ccc;
    border-radius: 50px;
    transition: .3s;
}

.slider:before {
    position: absolute;
    content: "";
    height: 22px;
    width: 22px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    border-radius: 50%;
    transition: .3s;
}

/* ON */
.switch input:checked+.slider {
    background-color: #0a6b4e;
}

.switch input:checked+.slider:before {
    transform: translateX(24px);
}

/* TEXT ON / OFF */
.toggle-label {
    font-size: 13px;
    font-weight: 600;
    color: #999;
}

.switch input:checked~.toggle-label {
    color: #0a6b4e;
}

.category-select-group {
    display: flex;
    gap: 10px;
}

.btn-add-kat {
    background: #f0f0f0;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 0 15px;
    cursor: pointer;
    height: 45px;
}

.btn-add-kat:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.btn-save-kat {
    background: #0a6b4e;
    color: white;
    border: none;
    border-radius: 0 8px 8px 0;
    padding: 0 15px;
    cursor: pointer;
}

#new_kat_name {
    margin-bottom: 0 !important;
    border-radius: 8px 0 0 8px !important;
}

#resellerPriceBox input {
    width: 100%;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #ddd;
}

/* Alert Styles */
.alert {
    padding: 15px 20px;
    margin-bottom: 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
}

.alert-error {
    background-color: #fee;
    border-left: 4px solid #d32f2f;
    color: #c62828;
}

.alert-warning {
    background-color: #fff3cd;
    border-left: 4px solid #ff9800;
    color: #856404;
}

.error-text {
    color: #d32f2f;
    font-size: 11px;
    display: block;
    margin-top: 4px;
    font-weight: 500;
    min-height: 15px;
}

input.input-error {
    border-color: #d32f2f !important;
    background-color: #fff8f8;
}

input[readonly] {
    background-color: #f8f9fa;
    border-color: #e9ecef;
    color: #495057;
}
</style>



<script>
const hargaAsliInput = document.getElementById('harga_asli');
const marginValue = document.getElementById('margin_value');
const marginType = document.getElementById('margin_type');
const hargaJualInput = document.getElementById('harga_jual');
const diskonNilai = document.getElementById('diskon_nilai');
const diskonTipe = document.getElementById('diskon_tipe');
const hargaDiskonView = document.getElementById('harga_diskon');
const diskonResultBox = document.getElementById('diskonResult');
const hargaResellerInput = document.getElementById('harga_reseller');

// Element Pesan Error
const errMargin = document.getElementById('error-margin');
const errDiskon = document.getElementById('error-diskon');
const errReseller = document.getElementById('error-reseller');

function rupiah(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function validasiRealTime() {
    const hargaAsli = parseFloat(hargaAsliInput.value) || 0;
    const mValue = parseFloat(marginValue.value) || 0;
    const dValue = parseFloat(diskonNilai.value) || 0;
    const hReseller = parseFloat(hargaResellerInput.value) || 0;

    // --- VALIDASI MARGIN MINUS ---
    if (marginValue.value !== "" && mValue < 0) {
        errMargin.textContent = "⚠️ Margin tidak boleh minus!";
        marginValue.classList.add('input-error');
    } else {
        errMargin.textContent = "";
        marginValue.classList.remove('input-error');
    }

    // 1. Hitung Harga Jual Dasar (Harga Tenant + Margin)
    let marginNominal = (marginType.value === 'persen') ? (hargaAsli * Math.max(0, mValue) / 100) : Math.max(0, mValue);
    let hargaJualDasar = hargaAsli + marginNominal;

    hargaJualInput.value = hargaJualDasar > 0 ? rupiah(hargaJualDasar) : '';

    // 2. Hitung Potongan Diskon
    let potonganDiskon = (diskonTipe.value === 'persen') ? (hargaJualDasar * dValue / 100) : dValue;
    let hargaSetelahDiskon = hargaJualDasar - potonganDiskon;

    // --- VALIDASI DISKON ---
    if (dValue > 0) {
        if (dValue < 0) {
            errDiskon.textContent = "⚠️ Diskon tidak boleh minus!";
            diskonNilai.classList.add('input-error');
        } else if (hargaSetelahDiskon < hargaAsli) {
            errDiskon.textContent = "⚠️ Diskon melebihi margin! Harga turun di bawah modal Tenant.";
            diskonNilai.classList.add('input-error');
            hargaDiskonView.style.color = "#d32f2f";
        } else {
            errDiskon.textContent = "";
            diskonNilai.classList.remove('input-error');
            hargaDiskonView.style.color = "";
        }
        hargaDiskonView.value = rupiah(hargaSetelahDiskon);
        diskonResultBox.style.display = 'block';
    } else {
        errDiskon.textContent = "";
        diskonNilai.classList.remove('input-error');
        diskonResultBox.style.display = 'none';
    }

    // --- VALIDASI HARGA RESELLER ---
    if (resellerToggle && resellerToggle.checked && hReseller > 0) {
        const hargaFinalSitus = hargaSetelahDiskon;

        if (hReseller < 0) {
            errReseller.textContent = "⚠️ Harga reseller tidak boleh minus!";
            hargaResellerInput.classList.add('input-error');
        } else if (hReseller > hargaFinalSitus) {
            errReseller.textContent = "⚠️ Harga reseller tidak boleh lebih mahal dari harga jual situs.";
            hargaResellerInput.classList.add('input-error');
        } else if (hReseller < hargaAsli) {
            errReseller.textContent = "⚠️ Harga reseller di bawah modal Tenant! Admin akan rugi.";
            hargaResellerInput.classList.add('input-error');
        } else {
            errReseller.textContent = "";
            hargaResellerInput.classList.remove('input-error');
        }
    } else {
        if (errReseller) errReseller.textContent = "";
        if (hargaResellerInput) hargaResellerInput.classList.remove('input-error');
    }
}

// Pasang Event Listener ke semua input terkait
[hargaAsliInput, marginValue, marginType, diskonNilai, diskonTipe, hargaResellerInput].forEach(el => {
    if (el) {
        el.addEventListener('input', validasiRealTime);
    }
});

// Tambahan validasi saat Form dikirim agar data tidak bocor
document.getElementById('product-form').addEventListener('submit', function(e) {
    validasiRealTime();
    const errors = document.querySelectorAll('.input-error');
    if (errors.length > 0) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Opps...',
            text: 'Masih ada kesalahan harga. Periksa pesan berwarna merah!',
            confirmButtonColor: '#0a6b4e'
        });
    }
});
</script>



<script>
const fotoInput = document.getElementById('fotoInput');
const previewBox = document.getElementById('mainPreview');
const removeBtn = document.getElementById('removeMainImage');

fotoInput.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function(e) {
        previewBox.innerHTML = `<img src="${e.target.result}">`;
        removeBtn.hidden = false;
    };
    reader.readAsDataURL(file);
});

removeBtn.addEventListener('click', function() {
    fotoInput.value = '';
    previewBox.innerHTML = `<span class="placeholder">No image</span>`;
    removeBtn.hidden = true;
});
</script>


<script>
const galleryInput = document.getElementById('galleryInput');
const galleryPreview = document.getElementById('galleryPreview');

let filesArr = [];

galleryInput.addEventListener('change', function() {
    for (let file of this.files) {
        filesArr.push(file);
    }
    renderGallery();
});

function renderGallery() {
    galleryPreview.innerHTML = '';

    filesArr.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = e => {
            galleryPreview.innerHTML += `
        <div class="img-box">
          <img src="${e.target.result}">
          <button type="button" class="remove" onclick="removeImage(${index})">×</button>
        </div>
      `;
        };
        reader.readAsDataURL(file);
    });
}

function removeImage(index) {
    filesArr.splice(index, 1);
    renderGallery();
}
</script>

<script>
function ubahStok(val) {
    const stok = document.getElementById('stok');
    let angka = parseInt(stok.value) || 0;
    angka = Math.max(0, angka + val);
    stok.value = angka;
}
</script>

<script>
/* ===========================================
   LOGIKA SINKRONISASI HARGA RESELLER
   =========================================== */
const resellerToggle = document.querySelector('[name="bisa_reseller"]');

// Variabel untuk melacak apakah user pernah mengedit Harga Reseller secara manual
let isResellerEditedManually = false;

// Tandai jika admin mengetik sendiri di kolom harga reseller
if (hargaResellerInput) {
    hargaResellerInput.addEventListener('input', () => {
        isResellerEditedManually = true;
    });
}

// Update otomatis saat Harga Asli berubah
hargaAsliInput.addEventListener('input', function() {
    // Jalankan validasi harga jual umum lebih dulu
    validasiRealTime();

    // Jika toggle ON dan belum pernah diedit manual, maka ikuti harga asli
    if (resellerToggle && resellerToggle.checked && !isResellerEditedManually) {
        hargaResellerInput.value = this.value;
        validasiRealTime(); // Jalankan validasi ulang untuk mengecek error harga reseller
    }
});

function updateResellerStatus() {
    const resellerBox = document.getElementById('resellerPriceBox');
    const resellerText = document.getElementById('resellerStatus');

    if (resellerToggle && resellerToggle.checked) {
        if (resellerText) resellerText.textContent = 'ON';
        if (resellerBox) resellerBox.style.display = 'block';

        // Saat pertama kali dinyalakan (OFF ke ON), isi dengan harga asli jika masih kosong
        if (hargaResellerInput.value === "" || hargaResellerInput.value === "0") {
            hargaResellerInput.value = hargaAsliInput.value;
        }

        validasiRealTime();
    } else {
        if (resellerText) resellerText.textContent = 'OFF';
        if (resellerBox) resellerBox.style.display = 'none';
        if (hargaResellerInput) hargaResellerInput.value = '';
        isResellerEditedManually = false; // Reset status manual saat dimatikan
        validasiRealTime();
    }
}

if (resellerToggle) {
    resellerToggle.addEventListener('change', updateResellerStatus);
}
</script>

<script>
function getHargaJualNumeric() {
    const hargaAsli = parseFloat(hargaAsliInput.value) || 0;
    const mValue = parseFloat(marginValue.value) || 0;
    let marginNominal = (marginType.value === 'persen') ? (hargaAsli * Math.max(0, mValue) / 100) : Math.max(0, mValue);
    const harga = hargaAsli + marginNominal;

    const diskon = parseFloat(diskonNilai.value) || 0;

    if (diskon > 0) {
        if (diskonTipe.value === 'persen') {
            return Math.round(harga - (harga * diskon / 100));
        } else {
            return Math.round(harga - diskon);
        }
    }
    return Math.round(harga);
}

if (hargaResellerInput) {
    hargaResellerInput.addEventListener('input', function() {
        const reseller = parseInt(this.value) || 0;
        const jual = getHargaJualNumeric();

        if (reseller > jual) {
            this.setCustomValidity('Harga reseller tidak boleh lebih besar dari harga jual');
        } else {
            this.setCustomValidity('');
        }
    });
}
</script>

<script>
document.getElementById('product-form').addEventListener('submit', function(e) {
    if (!resellerToggle || !resellerToggle.checked) return;

    const reseller = parseInt(hargaResellerInput.value) || 0;
    const jual = getHargaJualNumeric();

    if (reseller > jual) {
        alert('🚨 Harga reseller tidak boleh lebih besar dari harga jual');
        e.preventDefault();
    }
});
</script>



<script>
function toggleAddCategory() {
    const inputDiv = document.getElementById('new-category-input');
    inputDiv.style.display = inputDiv.style.display === 'none' ? 'block' : 'none';
    document.getElementById('new_kat_name').focus();
}

function saveNewCategory() {
    const name = document.getElementById('new_kat_name').value;
    if (name.trim() === "") return alert("Nama kategori tidak boleh kosong");

    const formData = new FormData();
    formData.append('nama_kategori', name);

    // Kita asumsikan membuat file pemroses kecil bernama ajax_tambah_kategori.php
    fetch('tambah_kategori.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Tambahkan ke dropdown
                const select = document.getElementById('kategori_id');
                const option = document.createElement('option');
                option.value = data.id;
                option.text = data.name;
                option.selected = true;
                select.add(option);

                // Reset input
                document.getElementById('new_kat_name').value = "";
                toggleAddCategory();
            } else {
                alert("Gagal menambah kategori: " + data.message);
            }
        })
        .catch(error => console.error('Error:', error));
}
</script>