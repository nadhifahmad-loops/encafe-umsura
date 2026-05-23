<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Proteksi Admin
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Ambil ID Produk dari URL
$id = (int)$_GET['id'];
$p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM produk WHERE id=$id"));

if (!$p) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Produk tidak ditemukan'];
    header('Location: index.php');
    exit;
}

// --- BAGIAN 1: LOGIC UPDATE PRODUK (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $desc_panjang = mysqli_real_escape_string($conn, $_POST['deskripsi_panjang']);
    $desc_singkat = mysqli_real_escape_string($conn, $_POST['deskripsi_singkat']);
    $tenant_id = (int)$_POST['tenant_id']; // DIUBAH DARI umkm_id
    $kategori_id = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : "NULL";
    $harga_asli   = max(0, (int)$_POST['harga_asli']);
    $stok = (int)$_POST['stok'];
    $bisa_reseller = isset($_POST['bisa_reseller']) ? 1 : 0;

    // Diskon
    $diskon_tipe = !empty($_POST['diskon_tipe']) ? $_POST['diskon_tipe'] : NULL;
    $diskon_nilai = max(0, (int)$_POST['diskon_nilai']);
    $potongan_diskon = 0;

    // Perhitungan Margin & Harga Jual
    $margin_type = $_POST['margin_type'];
    $margin_value = max(0, (int)$_POST['margin_value']);
    $margin_admin = ($margin_type === 'persen') ? round($harga_asli * $margin_value / 100) : $margin_value;
    $harga_sebelum_diskon = $harga_asli + $margin_admin;

    if ($diskon_nilai > 0) {
        $potongan_diskon = ($diskon_tipe === 'persen') ? round($harga_sebelum_diskon * $diskon_nilai / 100) : $diskon_nilai;
    }

    // Validasi final sebelum query UPDATE
    if (($harga_sebelum_diskon - $potongan_diskon) < $harga_asli) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Update gagal: Diskon terlalu besar (Harga di bawah modal)!'];
        header("Location: edit.php?id=$id");
        exit;
    }

    $harga_jual = $harga_sebelum_diskon - $potongan_diskon;
    $harga_reseller = null;
    
    if ($bisa_reseller && isset($_POST['harga_reseller'])) {
        $harga_reseller = (int)$_POST['harga_reseller'];

        // 🚨 VALIDASI WAJIB
        if ($harga_reseller > $harga_jual) {
            $_SESSION['alert'] = [
                'type' => 'error',
                'message' => 'Harga reseller tidak boleh lebih besar dari harga jual situs'
            ];
            header("Location: edit.php?id=$id");
            exit;
        }
    }

    // Foto Utama
    $foto = $p['foto'];
    $foto_tenant_sync = ""; // Untuk sinkronisasi query produk_tenant

    if (isset($_POST['hapus_foto']) && $_POST['hapus_foto'] == '1') {
        if ($foto && file_exists('../../assets/img/produk/' . $foto)) unlink('../../assets/img/produk/' . $foto);
        $foto = null;
        $foto_tenant_sync = ", foto_utama = NULL";
    }
    if (!empty($_FILES['foto']['name'])) {
        if ($p['foto'] && file_exists('../../assets/img/produk/' . $p['foto'])) unlink('../../assets/img/produk/' . $p['foto']);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto = 'produk_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], '../../assets/img/produk/' . $foto);
        $foto_tenant_sync = ", foto_utama = '$foto'";
    }

    // Galeri
    $galeri_lama = json_decode($p['foto_lain'], true) ?: [];
    if (!empty($_POST['hapus_galeri'])) {
        $hapus = json_decode($_POST['hapus_galeri'], true);
        foreach ($hapus as $h) {
            if (file_exists('../../assets/img/produk/' . $h)) unlink('../../assets/img/produk/' . $h);
            $galeri_lama = array_diff($galeri_lama, [$h]);
        }
    }
    if (!empty($_FILES['foto_lain']['name'][0])) {
        foreach ($_FILES['foto_lain']['tmp_name'] as $i => $tmp) {
            $ext = pathinfo($_FILES['foto_lain']['name'][$i], PATHINFO_EXTENSION);
            $filename = 'gallery_' . time() . '_' . rand(100, 999) . '.' . $ext;
            move_uploaded_file($tmp, '../../assets/img/produk/' . $filename);
            $galeri_lama[] = $filename;
        }
    }
    $galeri_json = mysqli_real_escape_string($conn, json_encode(array_values($galeri_lama)));

// 1. UPDATE TABEL PRODUK UTAMA
    $query = "UPDATE produk SET
        tenant_id = $tenant_id, kategori_id = $kategori_id, nama_produk = '$nama',
        deskripsi_panjang = '$desc_panjang', deskripsi_singkat = '$desc_singkat',
        harga_asli = $harga_asli, margin_type = '$margin_type', margin_value = $margin_value,
        margin_admin = $margin_admin, harga_jual = $harga_jual,
        harga_reseller = " . ($harga_reseller !== null ? $harga_reseller : "NULL") . ",
        diskon_tipe = " . ($diskon_tipe ? "'$diskon_tipe'" : "NULL") . ",
        diskon_nilai = " . ($diskon_nilai > 0 ? $diskon_nilai : "NULL") . ",
        stok = $stok, bisa_reseller = $bisa_reseller,
        foto = " . ($foto ? "'$foto'" : "NULL") . ", foto_lain = '$galeri_json'
        WHERE id = $id";

    if (mysqli_query($conn, $query)) {
        
        // CEK APAKAH ADA DATA YANG BENAR-BENAR BERUBAH
        if (mysqli_affected_rows($conn) > 0) {
            
            // --- ADA PERUBAHAN: LAKUKAN SINKRONISASI DAN KIRIM NOTIFIKASI ---
            
            // Ambil tenant_id asli dari database
            $q_tenant = mysqli_query($conn, "SELECT tenant_id FROM produk_tenant WHERE produk_id = $id");
            $tenant_id_asli = 0;
            if(mysqli_num_rows($q_tenant) > 0){
                $tenant_id_asli = mysqli_fetch_assoc($q_tenant)['tenant_id'];
            }

            // 2. SINKRONISASI KE TABEL PRODUK_TENANT
            $sync_query = "UPDATE produk_tenant SET 
                kategori_id = $kategori_id,
                nama_produk = '$nama',
                deskripsi_singkat = '$desc_singkat',
                deskripsi_panjang = '$desc_panjang',
                harga = $harga_asli,
                stok = $stok
                $foto_tenant_sync
                WHERE produk_id = $id";
            mysqli_query($conn, $sync_query);

            // 3. KIRIM NOTIFIKASI KE TENANT
            if ($tenant_id_asli > 0) {
                $judul_notif = "Perubahan Produk oleh Admin";
                $pesan_notif = "Detail produk Anda yang berjudul '$nama' telah diperbarui oleh Admin.";
                mysqli_query($conn, "INSERT INTO notifikasi_tenant (tenant_id, judul, pesan, tipe, is_read) 
                                     VALUES ($tenant_id_asli, '$judul_notif', '$pesan_notif', 'info', 0)");
            }

            // 4. KIRIM NOTIFIKASI KE ADMIN
            $admin_user = $_SESSION['user_session']['username'];
            $q_admin = mysqli_query($conn, "SELECT id FROM admin WHERE username='$admin_user' LIMIT 1");
            if ($d_admin = mysqli_fetch_assoc($q_admin)) {
                $admin_id = $d_admin['id'];
                $pesan_admin = "Anda telah berhasil memperbarui dan menyinkronkan produk: $nama.";
                mysqli_query($conn, "INSERT INTO notifikasi_admin (admin_id, judul, pesan, tipe, is_read) 
                                     VALUES ($admin_id, 'Produk Diperbarui', '$pesan_admin', 'success', 0)");
            }

            // Alert Sukses
            $_SESSION['alert'] = ['type' => 'success', 'message' => 'Produk berhasil diperbarui & disinkronkan'];

        } else {
            // --- TIDAK ADA PERUBAHAN SAMA SEKALI ---
            // Hanya kirim alert info, jangan kirim notif database atau sync
            $_SESSION['alert'] = ['type' => 'info', 'message' => 'Tidak ada perubahan data yang disimpan.'];
        }

        // Simpan/update varian produk
        $produk_id = $id;
        include '_simpan_varian.php';

        // Alihkan kembali ke halaman index
        header('Location: index.php');
        exit;
    }
}

// --- BAGIAN 2: DATA UNTUK FORM (GET) ---
$page = "Edit Produk";
include '../includes/header.php';
include '../includes/sidebar.php';

$tenantQuery = mysqli_query($conn, "SELECT id, nama_toko FROM tenant ORDER BY nama_toko ASC"); // DIUBAH
$katQuery  = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$varianResult = mysqli_query($conn, "SELECT * FROM produk_varian WHERE produk_id = $id ORDER BY id ASC");
$varianList = [];
while ($vr = mysqli_fetch_assoc($varianResult)) { $varianList[] = $vr; }
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="content">
    <div class="header-tambah-produk">
        <h2>Edit Produk</h2>
        <div class="box-actions">
            <!-- Tombol Kembali -->
            <a href="index.php" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            <!-- Tombol Simpan -->
            <button class="btn-publish" form="product-form">
                <i class="fa-solid fa-save"></i> Simpan Perubahan
            </button>
        </div>
    </div>

    <form method="post" enctype="multipart/form-data" class="product-form" id="product-form">

        <div class="container">

            <!-- LEFT -->
            <div class="left">
                <input type="text" name="nama_produk" placeholder="Nama Produk"
                    value="<?= htmlspecialchars($p['nama_produk']) ?>" required>

                <textarea name="deskripsi_panjang" rows="8"
                    placeholder="Deskripsi Panjang Produk"><?= htmlspecialchars($p['deskripsi_panjang']) ?></textarea>

                <textarea name="deskripsi_singkat" rows="4"
                    placeholder="Deskripsi Singkat Produk"><?= htmlspecialchars($p['deskripsi_singkat']) ?></textarea>

                <label>Pilih Toko / Tenant</label>
                <select name="tenant_id" required>
                    <option value="">-- Pilih Toko / Tenant --</option>
                    <?php while($t = mysqli_fetch_assoc($tenantQuery)): ?>
                    <option value="<?= $t['id'] ?>" <?= $t['id'] == $p['tenant_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t['nama_toko']) ?>
                    </option>
                    <?php endwhile ?>
                </select>

                <label>Kategori Produk</label>
                <div class="category-wrapper">
                    <div class="category-select-group">
                        <select name="kategori_id" id="kategori_id">
                            <option value="">Tanpa kategori</option>
                            <?php mysqli_data_seek($katQuery, 0); while ($k = mysqli_fetch_assoc($katQuery)): ?>
                            <option value="<?= $k['id'] ?>" <?= $k['id'] == $p['kategori_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kategori']) ?></option>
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

                <h4 style="margin-top: 20px;">Harga</h4>

                <div class="price-wrapper">
                    <!-- Harga Modal Tenant -->
                    <div class="field">
                        <label>Harga Asli/Modal Tenant</label>
                        <input type="number" id="harga_asli" name="harga_asli" value="<?= $p['harga_asli'] ?>" required>
                    </div>

                    <!-- Margin -->
                    <div class="field margin-field">
                        <label>Margin Admin</label>
                        <div class="margin-input">
                            <input type="number" name="margin_value" id="margin_value" min="0"
                                value="<?= $p['margin_value'] ?>" required>
                            <select id="margin_type" name="margin_type">
                                <option value="nominal" <?= $p['margin_type'] == 'nominal' ? 'selected' : '' ?>>Rp
                                </option>
                                <option value="persen" <?= $p['margin_type'] == 'persen' ? 'selected' : '' ?>>%</option>
                            </select>
                        </div>
                        <small id="error-margin" class="error-text"></small>
                    </div>

                    <!-- Harga Jual -->
                    <div class="field">
                        <label>Harga Jual (Di Situs)</label>
                        <input type="text" id="harga_jual" readonly>
                    </div>
                </div>

                <div class="info-note">
                    Harga jual otomatis = Harga Tenant + Margin Admin
                </div>

                <h4 style="margin-top: 20px;">Diskon (Opsional)</h4>

                <div class="price-wrapper">
                    <div class="field">
                        <label>Diskon</label>
                        <div class="margin-input">
                            <input type="number" id="diskon_nilai" name="diskon_nilai" min="0"
                                value="<?= $p['diskon_nilai'] ?>">
                            <select id="diskon_tipe" name="diskon_tipe">
                                <option value="nominal" <?= $p['diskon_tipe'] == 'nominal' ? 'selected' : '' ?>>Rp
                                </option>
                                <option value="persen" <?= $p['diskon_tipe'] == 'persen' ? 'selected' : '' ?>>%</option>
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
                    Harga coret/diskon akan terlihat menarik di halaman pembeli.
                </p>
            </div>

            <!-- RIGHT -->
            <div class="right">

                <div class="box">
                    <label class="box-label">Gambar Utama</label>
                    <div class="image-preview" id="mainPreview">
                        <?php if($p['foto']): ?>
                        <img src="../../assets/img/produk/<?= htmlspecialchars($p['foto']) ?>"
                            onerror="this.onerror=null; this.src='../../assets/img/default-product.png';">
                        <?php else: ?>
                        <span class="placeholder">Tidak Ada Gambar</span>
                        <?php endif ?>
                    </div>
                    <input type="file" name="foto" id="fotoInput" accept="image/*">

                    <input type="hidden" name="hapus_foto" id="hapusFoto" value="0">
                    <button type="button" class="btn-remove" id="removeMainImage"
                        <?= $p['foto'] ? '' : 'hidden' ?>>Hapus Gambar</button>
                </div>


                <div class="box">
                    <label class="box-label">Galeri Tambahan</label>

                    <?php $gallery = json_decode($p['foto_lain'], true); ?>

                    <div class="gallery-preview" id="galleryPreview">
                        <?php if($gallery): foreach($gallery as $g): ?>
                        <div class="img-box" data-file="<?= htmlspecialchars($g) ?>">
                            <img src="../../assets/img/produk/<?= htmlspecialchars($g) ?>"
                                onerror="this.onerror=null; this.src='../../assets/img/default-product.png';">
                            <button type="button" class="remove">×</button>
                        </div>
                        <?php endforeach; endif ?>
                        <input type="hidden" name="hapus_galeri" id="hapusGaleri">
                    </div>

                    <label class="btn-gallery">
                        + Tambah Gambar Galeri
                        <input type="file" name="foto_lain[]" id="galleryInput" multiple hidden accept="image/*">
                    </label>
                </div>

                <div class="box">
                    <label class="box-label">Stok Produk</label>
                    <div class="stok-input">
                        <button type="button" onclick="ubahStok(-1)">−</button>
                        <input type="number" name="stok" id="stok" min="0" value="<?= $p['stok'] ?>" required>
                        <button type="button" onclick="ubahStok(1)">+</button>
                    </div>
                </div>

                <!-- <div class="box toggle-box">
                    <label class="box-label" style="margin:0;">Bisa Reseller?</label>
                    <label class="switch">
                        <input type="checkbox" name="bisa_reseller" value="1"
                            <?= $p['bisa_reseller'] ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                    <span class="toggle-label" id="resellerStatus"><?= $p['bisa_reseller'] ? 'ON' : 'OFF' ?></span>
                </div> -->

                <div class="box" id="boxHargaReseller" style="display:none;">
                    <label class="box-label">Harga Spesial Reseller</label>
                    <input type="number" name="harga_reseller" id="harga_reseller" value="<?= $p['harga_reseller'] ?>"
                        style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                    <small id="error-reseller" class="error-text"></small>
                </div>

            </div>
        </div>

        <div class="varian-full-width">
            <?php 
                include '_varian_box.php';
                
            ?>
        </div>
    </form>
</div>

<style>
/* Styling CSS Dibiarkan Utuh Dari Request Anda */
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
    font-weight: 600;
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

#harga_jual,
#harga_diskon {
    background: #f0f0f0;
    font-weight: 600;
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

.btn-save-kat {
    background: #0a6b4e;
    color: white;
    border: none;
    border-radius: 0 8px 8px 0;
    padding: 0 15px;
    cursor: pointer;
    height: 45px;
}

#new_kat_name {
    margin-bottom: 0 !important;
    border-radius: 8px 0 0 8px !important;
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

.img-box .remove {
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

.box-actions {
    display: flex;
    gap: 12px;
}

.btn-back {
    background: #f1f5f9;
    color: #64748b;
    padding: 14px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: 0.3s;
}

.btn-back:hover {
    background: #e2e8f0;
    color: #334155;
}

.btn-publish {
    background: #0a6b4e;
    color: #fff;
    padding: 14px 20px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: 0.3s;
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

.toggle-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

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

.switch input:checked+.slider {
    background-color: #0a6b4e;
}

.switch input:checked+.slider:before {
    transform: translateX(24px);
}

.toggle-label {
    font-size: 13px;
    font-weight: 600;
    color: #999;
}

.switch input:checked~.toggle-label {
    color: #0a6b4e;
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
    cursor: not-allowed;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Kumpulan Variabel Element
    const hargaAsliInput = document.getElementById('harga_asli');
    const marginValue = document.getElementById('margin_value');
    const marginType = document.getElementById('margin_type');
    const hargaJualInput = document.getElementById('harga_jual');
    const diskonNilai = document.getElementById('diskon_nilai');
    const diskonTipe = document.getElementById('diskon_tipe');
    const hargaDiskonView = document.getElementById('harga_diskon');
    const diskonResultBox = document.getElementById('diskonResult');
    const hargaResellerInput = document.getElementById('harga_reseller');
    const resellerToggle = document.querySelector('[name="bisa_reseller"]');
    const resellerStatus = document.getElementById('resellerStatus');
    const resellerBox = document.getElementById('boxHargaReseller');

    const errMargin = document.getElementById('error-margin');
    const errDiskon = document.getElementById('error-diskon');
    const errReseller = document.getElementById('error-reseller');

    let isResellerEditedManually = false;

    // 2. Fungsi Format Rupiah
    function rupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    // 3. Fungsi Utama Kalkulasi & Validasi (Dipanggil saat apapun diketik)
    function validasiRealTime() {
        const hargaAsli = parseFloat(hargaAsliInput.value) || 0;
        const mValue = parseFloat(marginValue.value) || 0;
        const dValue = parseFloat(diskonNilai.value) || 0;
        const hReseller = hargaResellerInput ? parseFloat(hargaResellerInput.value) || 0 : 0;

        // Margin
        if (mValue < 0) {
            errMargin.textContent = "⚠️ Margin tidak boleh minus!";
            marginValue.classList.add('input-error');
        } else {
            errMargin.textContent = "";
            marginValue.classList.remove('input-error');
        }

        // Harga Jual (Asli + Margin)
        let marginNominal = (marginType.value === 'persen') ? (hargaAsli * Math.max(0, mValue) / 100) : Math
            .max(0, mValue);
        let hargaJualDasar = hargaAsli + marginNominal;
        hargaJualInput.value = hargaJualDasar > 0 ? rupiah(hargaJualDasar) : '';

        // Diskon
        let potonganDiskon = (diskonTipe.value === 'persen') ? (hargaJualDasar * dValue / 100) : dValue;
        let hargaSetelahDiskon = hargaJualDasar - potonganDiskon;

        if (dValue > 0) {
            if (hargaSetelahDiskon < hargaAsli) {
                errDiskon.textContent = "⚠️ Diskon terlalu besar (di bawah harga modal)!";
                diskonNilai.classList.add('input-error');
            } else {
                errDiskon.textContent = "";
                diskonNilai.classList.remove('input-error');
            }
            hargaDiskonView.value = rupiah(hargaSetelahDiskon);
            diskonResultBox.style.display = 'block';
        } else {
            errDiskon.textContent = "";
            diskonNilai.classList.remove('input-error');
            diskonResultBox.style.display = 'none';
        }

        // Harga Reseller
        if (resellerToggle && resellerToggle.checked && hReseller > 0) {
            const hargaFinalSitus = (dValue > 0) ? hargaSetelahDiskon : hargaJualDasar;
            if (hReseller > hargaFinalSitus) {
                errReseller.textContent = "⚠️ Tidak boleh lebih mahal dari harga situs.";
                hargaResellerInput.classList.add('input-error');
            } else if (hReseller < hargaAsli) {
                errReseller.textContent = "⚠️ Tidak boleh di bawah modal Tenant!";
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

    // 4. Logika Toggle Reseller
    function handleResellerToggle() {
        if (!resellerToggle) return;
        if (resellerToggle.checked) {
            resellerBox.style.display = 'block';
            if (resellerStatus) resellerStatus.textContent = "ON";
            if (hargaResellerInput.value === "" || hargaResellerInput.value === "0") {
                hargaResellerInput.value = hargaAsliInput.value;
            }
        } else {
            resellerBox.style.display = 'none';
            if (resellerStatus) resellerStatus.textContent = "OFF";
            hargaResellerInput.value = '';
            isResellerEditedManually = false;
        }
        validasiRealTime();
    }

    // 5. Event Listeners
    if (hargaResellerInput) {
        hargaResellerInput.addEventListener('input', () => {
            isResellerEditedManually = true;
            validasiRealTime();
        });
    }
    marginValue.addEventListener('input', validasiRealTime);
    marginType.addEventListener('change', validasiRealTime);
    diskonNilai.addEventListener('input', validasiRealTime);
    diskonTipe.addEventListener('change', validasiRealTime);
    if (resellerToggle) {
        resellerToggle.addEventListener('change', handleResellerToggle);
    }

    hargaAsliInput.addEventListener('input', function() {
        if (resellerToggle && resellerToggle.checked && !isResellerEditedManually) {
            hargaResellerInput.value = this.value;
        }
        validasiRealTime();
    });

    // Validasi Form sebelum submit
    document.getElementById('product-form').addEventListener('submit', function(e) {
        validasiRealTime();
        if (document.querySelectorAll('.input-error').length > 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Opps...',
                text: 'Periksa kembali input harga yang ditandai merah!',
                confirmButtonColor: '#0a6b4e'
            });
        }
    });

    // Eksekusi Pengecekan saat halaman selesai dimuat
    validasiRealTime();
    handleResellerToggle();

    /* ======================
       UPLOAD GAMBAR & GALERI
    ====================== */
    const fotoInput = document.getElementById('fotoInput');
    const previewBox = document.getElementById('mainPreview');
    const removeBtn = document.getElementById('removeMainImage');

    fotoInput?.addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
            previewBox.innerHTML = `<img src="${e.target.result}">`;
            removeBtn.hidden = false;
        };
        reader.readAsDataURL(file);
    });

    removeBtn?.addEventListener('click', () => {
        fotoInput.value = '';
        previewBox.innerHTML = `<span class="placeholder">Tidak Ada Gambar</span>`;
        removeBtn.hidden = true;
        document.getElementById('hapusFoto').value = '1';
    });

    // Galeri
    const galleryInput = document.getElementById('galleryInput');
    const galleryPreview = document.getElementById('galleryPreview');
    let galeriHapus = [];

    galleryInput?.addEventListener('change', function() {
        [...this.files].forEach(file => {
            const reader = new FileReader();
            reader.onload = e => {
                const div = document.createElement('div');
                div.className = 'img-box';
                div.innerHTML =
                    `<img src="${e.target.result}"><button type="button" class="remove">×</button>`;
                div.querySelector('.remove').onclick = () => div.remove();
                galleryPreview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
    });

    // Hapus galeri lama
    document.querySelectorAll('#galleryPreview .remove').forEach(btn => {
        btn.addEventListener('click', () => {
            const box = btn.parentElement;
            const file = box.dataset.file;
            if (file) galeriHapus.push(file);
            document.getElementById('hapusGaleri').value = JSON.stringify(galeriHapus);
            box.remove();
        });
    });
});

/* ======================
   GLOBAL (HTML onclick)
====================== */
function ubahStok(val) {
    const stok = document.getElementById('stok');
    stok.value = Math.max(0, (parseInt(stok.value) || 0) + val);
}

function toggleAddCategory() {
    const div = document.getElementById('new-category-input');
    div.style.display = div.style.display === 'none' ? 'block' : 'none';
}

function saveNewCategory() {
    const name = document.getElementById('new_kat_name').value;
    if (!name) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'warning',
            title: 'Kategori kosong',
            showConfirmButton: false,
            timer: 2000
        });
        return;
    }
    const fd = new FormData();
    fd.append('nama_kategori', name);
    fetch('tambah_kategori.php', {
            method: 'POST',
            body: fd
        })
        .then(r => r.json()).then(d => {
            if (d.status === 'success') {
                const s = document.getElementById('kategori_id');
                s.add(new Option(d.name, d.id, true, true));
                toggleAddCategory();
            } else {
                alert(d.message);
            }
        });
}
</script>