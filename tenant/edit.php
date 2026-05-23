<?php
session_start();
include '../config/database.php';
$page_title = 'Edit Produk';
$active_menu = 'produk';
include 'includes/header.php';

$tid = $t['id'];
$id  = (int)($_GET['id'] ?? 0);

$p = $conn->query("SELECT * FROM produk_tenant WHERE id=$id AND tenant_id=$tid")->fetch_assoc();
if (!$p) {
    $_SESSION['tenant_alert'] = ['type'=>'error','message'=>'Produk tidak ditemukan.'];
    header("Location: produk.php"); exit;
}

$editable = in_array($p['status'], ['draft','ditolak']);
$kategori = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");

// Load varian dari tabel produk_tenant_varian
$varianListTenant = [];
$q_vtv = $conn->query("SELECT * FROM produk_tenant_varian WHERE produk_tenant_id = $id AND is_aktif = 1 ORDER BY id ASC");
if ($q_vtv && $q_vtv->num_rows > 0) {
    while ($vtv = $q_vtv->fetch_assoc()) { $varianListTenant[] = $vtv; }
}
?>

<style>
/* DIUBAH: Menghilangkan max-width agar memenuhi layar */
.form-container {
    width: 100%;
}

.modern-alert {
    padding: 16px 20px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 24px;
    line-height: 1.5;
}

.modern-alert i {
    font-size: 18px;
    margin-top: 2px;
}

.alert-warning {
    background: #fffbeb;
    border: 1px solid #fef08a;
    color: #b45309;
}

.alert-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #dc2626;
}

.modern-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef0f3;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    overflow: hidden;
    margin-bottom: 24px;
}

.modern-card-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eef0f3;
    background: #fafbfc;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modern-card-header h3 {
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modern-card-header h3 i {
    color: #0a6b4e;
}

.modern-card-body {
    padding: 24px;
}

.form-grid {
    display: grid;
    /* DIUBAH: Membuat kolom responsif berapapun lebar layarnya */
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 20px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #4b5563;
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    background: #f9fafb;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-size: 14px;
    outline: none;
    transition: 0.2s;
    font-family: inherit;
}

.form-control:focus {
    background: #fff;
    border-color: #0a6b4e;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

.form-control[readonly],
.form-control:disabled {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
    border-color: #e2e8f0;
}

textarea.form-control {
    min-height: 100px;
    resize: vertical;
}

/* DIUBAH: Agar kotak foto tidak membesar tanpa kendali di layar lebar */
.upload-grid {
    display: flex;
    gap: 20px;
    margin-top: 10px;
    flex-wrap: wrap;
}

.upload-box {
    width: 200px;
    height: 200px;
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    overflow: hidden;
    position: relative;
    transition: 0.2s;
}

.upload-box:hover {
    border-color: #0a6b4e;
}

.upload-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.upload-placeholder {
    text-align: center;
    color: #94a3b8;
}

.upload-placeholder i {
    font-size: 24px;
    margin-bottom: 8px;
    color: #cbd5e1;
}

.upload-placeholder span {
    font-size: 12px;
    font-weight: 600;
    display: block;
}

.action-bar {
    display: flex;
    gap: 12px;
    margin-top: 32px;
    padding-top: 24px;
    border-top: 1px solid #eef0f3;
    flex-wrap: wrap;
}

.btn {
    padding: 12px 20px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    transition: 0.2s;
}

.btn-primary {
    background: #0a6b4e;
    color: #fff;
}

.btn-primary:hover {
    background: #085c42;
    transform: translateY(-2px);
}

.btn-secondary {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}

.btn-secondary:hover {
    background: #e2e8f0;
}

.btn-back {
    margin-left: auto;
}

.badge {
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.badge.draft {
    background: #f1f5f9;
    color: #475569;
}

.badge.pending {
    background: #fefce8;
    color: #ca8a04;
}

.badge.live {
    background: #ecfdf5;
    color: #059669;
}

.badge.ditolak {
    background: #fef2f2;
    color: #dc2626;
}

@media (max-width: 640px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    .upload-box {
        width: 100%;
        height: auto;
        aspect-ratio: 1;
    }

    .action-bar {
        flex-direction: column;
    }

    .btn {
        width: 100%;
        justify-content: center;
    }

    .btn-back {
        margin-left: 0;
    }
}
</style>

<div class="form-container">

    <?php if (!$editable): ?>
    <div class="modern-alert alert-warning">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <div>Produk berstatus <strong><?= ucfirst($p['status']) ?></strong> tidak bisa diubah info dasarnya. Hanya stok
            yang bisa diperbarui.</div>
    </div>
    <?php endif; ?>

    <div class="modern-card">
        <div class="modern-card-header">
            <h3><i class="fa-solid fa-pen-to-square"></i> Edit Produk</h3>
            <span class="badge <?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span>
        </div>

        <div class="modern-card-body">
            <form method="POST" action="aksi/update-produk.php" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">

                <?php if ($p['catatan_admin'] && $p['status'] === 'ditolak'): ?>
                <div class="modern-alert alert-error">
                    <i class="fa-solid fa-circle-info"></i>
                    <div><strong>Catatan Penolakan
                            Admin:</strong><br><?= nl2br(htmlspecialchars($p['catatan_admin'])) ?></div>
                </div>
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Nama Produk <span style="color:#ef4444">*</span>
                            <?= !$editable ? '<i class="fa-solid fa-lock" style="color:#94a3b8; font-size:11px; margin-left:4px;" title="Dikunci saat Live/Pending"></i>' : '' ?></label>
                        <input type="text" name="nama_produk" class="form-control"
                            value="<?= htmlspecialchars($p['nama_produk']) ?>" required
                            <?= !$editable ? 'readonly' : '' ?>>
                    </div>

                    <div class="form-group">
                        <label>Kategori
                            <?= !$editable ? '<i class="fa-solid fa-lock" style="color:#94a3b8; font-size:11px; margin-left:4px;"></i>' : '' ?></label>
                        <select name="kategori_id" class="form-control" <?= !$editable ? 'disabled' : '' ?>>
                            <option value="">-- Pilih --</option>
                            <?php while ($k = $kategori->fetch_assoc()): ?>
                            <option value="<?= $k['id'] ?>" <?= $p['kategori_id'] == $k['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                        <?php if(!$editable): ?>
                        <input type="hidden" name="kategori_id" value="<?= $p['kategori_id'] ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Satuan
                            <?= !$editable ? '<i class="fa-solid fa-lock" style="color:#94a3b8; font-size:11px; margin-left:4px;"></i>' : '' ?></label>
                        <select name="satuan" class="form-control" <?= !$editable ? 'disabled' : '' ?>>
                            <?php foreach (['pcs','pack','kg','gram','liter','botol','box','lusin'] as $s): ?>
                            <option value="<?= $s ?>" <?= $p['satuan'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if(!$editable): ?>
                        <input type="hidden" name="satuan" value="<?= $p['satuan'] ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Harga (Rp) <span style="color:#ef4444">*</span>
                            <?= !$editable ? '<i class="fa-solid fa-lock" style="color:#94a3b8; font-size:11px; margin-left:4px;"></i>' : '' ?></label>
                        <input type="number" name="harga" class="form-control" value="<?= $p['harga'] ?>" min="0"
                            required <?= !$editable ? 'readonly' : '' ?>>
                    </div>

                    <div class="form-group"
                        style="background: #f0fdf4; padding: 12px; border-radius: 10px; border: 1px dashed #10b981;">
                        <label style="color: #059669;">Update Stok Terkini <span style="color:#ef4444">*</span></label>
                        <input type="number" name="stok" class="form-control" value="<?= $p['stok'] ?>" min="0" required
                            style="border-color: #10b981; font-weight: bold; color: #047857;">
                        <span style="font-size: 11px; color: #059669; margin-top: 4px; display: block;"><i
                                class="fa-solid fa-arrows-rotate"></i> Akan otomatis sinkron dengan Kasir</span>
                    </div>

                    <div class="form-group full-width">
                        <label>Deskripsi Singkat <span style="color:#ef4444">*</span>
                            <?= !$editable ? '<i class="fa-solid fa-lock" style="color:#94a3b8; font-size:11px; margin-left:4px;"></i>' : '' ?></label>
                        <textarea name="deskripsi_singkat" class="form-control" rows="2" required
                            <?= !$editable ? 'readonly' : '' ?>><?= htmlspecialchars($p['deskripsi_singkat'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label>Deskripsi Panjang / Detail
                            <?= !$editable ? '<i class="fa-solid fa-lock" style="color:#94a3b8; font-size:11px; margin-left:4px;"></i>' : '' ?></label>
                        <textarea name="deskripsi_panjang" class="form-control" rows="4"
                            <?= !$editable ? 'readonly' : '' ?>><?= htmlspecialchars($p['deskripsi_panjang'] ?? '') ?></textarea>
                    </div>
                </div>

                <?php if ($editable): ?>
                <div style="margin-top: 10px;">
                    <label
                        style="display:block; font-size:13px; font-weight:600; color:#4b5563; margin-bottom:10px;">Foto
                        Produk (Abaikan jika tidak diubah)</label>
                    <div class="upload-grid">
                        <?php foreach ([['foto_utama','Foto Utama'],['foto_2','Foto 2'],['foto_3','Foto 3']] as [$fname,$flabel]): ?>
                        <div>
                            <div id="preview_<?= $fname ?>" class="upload-box"
                                onclick="document.getElementById('inp_<?= $fname ?>').click()">
                                <?php if ($p[$fname]): ?>
                                <img src="../assets/img/produk/<?= htmlspecialchars($p[$fname]) ?>">
                                <?php else: ?>
                                <div class="upload-placeholder">
                                    <i class="fa-solid fa-camera"></i>
                                    <span><?= $flabel ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            <input type="file" id="inp_<?= $fname ?>" name="<?= $fname ?>" accept="image/*"
                                style="display:none;" onchange="previewFoto(this,'preview_<?= $fname ?>')">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div style="margin-top: 32px;">
                    <?php include '_varian_box_tenant.php'; ?>
                </div>

                <div class="action-bar">
                    <button type="submit" name="action" value="save" class="btn btn-secondary">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                    <?php if ($editable): ?>
                    <button type="submit" name="action" value="pending" class="btn btn-primary">
                        <i class="fa-solid fa-paper-plane"></i> Ajukan ke Admin
                    </button>
                    <?php endif; ?>
                    <a href="produk.php" class="btn btn-secondary btn-back">Kembali</a>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
function previewFoto(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById(previewId).innerHTML =
                `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'includes/footer.php'; ?>