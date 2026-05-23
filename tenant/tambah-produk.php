<?php
session_start();
include '../config/database.php';
$page_title = 'Tambah Produk';
$active_menu = 'tambah-produk';
include 'includes/header.php';

$tid = $t['id'];
$kategori = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
?>

<style>
/* Layout Kiri (Form) dan Kanan (Aksi & Info) */
.page-layout {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    align-items: start;
}

.t-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    border: 1px solid #eef0f3;
    overflow: hidden;
}

.t-card-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eef0f3;
    background: #fafbfc;
}

.t-card-header h3 {
    font-size: 16px;
    font-weight: 800;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
}

.t-card-body {
    padding: 24px;
}

/* Form Grid */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 8px;
}

.form-group label .req {
    color: #ef4444;
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    font-family: inherit;
    font-size: 14px;
    color: #0f172a;
    transition: all 0.2s ease;
    outline: none;
}

.form-control:focus {
    background: #ffffff;
    border-color: #0a6b4e;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

textarea.form-control {
    min-height: 100px;
    resize: vertical;
}

/* Upload Area */
.upload-section {
    margin-top: 20px;
}

.upload-section label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 10px;
}

.upload-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}

.upload-box {
    aspect-ratio: 1;
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: 0.2s;
    position: relative;
    overflow: hidden;
}

.upload-box:hover {
    border-color: #0a6b4e;
    background: #ecfdf5;
}

.upload-placeholder {
    text-align: center;
    color: #94a3b8;
}

.upload-placeholder span {
    display: block;
    font-size: 11px;
    font-weight: 600;
    margin-top: 5px;
}

.preview-img-container {
    width: 100%;
    height: 100%;
    position: relative;
}

.preview-img-container img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.btn-remove-foto {
    position: absolute;
    top: 6px;
    right: 6px;
    background: rgba(220, 38, 38, 0.9);
    border: none;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    color: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
}

/* BAGIAN KANAN */
.side-panel {
    display: flex;
    flex-direction: column;
    gap: 20px;
    position: sticky;
}

/* Tombol Aksi */
.action-box {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.btn {
    width: 100%;
    padding: 12px 20px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    border: none;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
}

.btn-primary {
    background: #0a6b4e;
    color: white;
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
    color: #1e293b;
}

/* Info Area */
.info-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #eef0f3;
    padding: 24px;
}

.info-card h4 {
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.workflow-list {
    list-style: none;
    padding: 0;
    margin: 0 0 20px 0;
}

.workflow-list li {
    position: relative;
    padding-left: 28px;
    margin-bottom: 16px;
    font-size: 13px;
    color: #64748b;
    line-height: 1.5;
}

.workflow-list li::before {
    content: '';
    position: absolute;
    left: 0;
    top: 4px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #e2e8f0;
    border: 3px solid #fff;
    box-shadow: 0 0 0 1px #cbd5e1;
}

.fee-calculator {
    background: #f0fdf4;
    border: 1px dashed #86efac;
    border-radius: 12px;
    padding: 16px;
}

.fee-row {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    color: #15803d;
    margin-bottom: 8px;
}

.fee-row.total {
    border-top: 1px solid #bbf7d0;
    padding-top: 8px;
    font-weight: 800;
    font-size: 15px;
}

@media (max-width: 992px) {
    .page-layout {
        grid-template-columns: 1fr;
    }

    .side-panel {
        position: static;
        order: -1;
    }
}
</style>

<div class="page-layout">

    <form method="POST" action="aksi/simpan-produk.php" enctype="multipart/form-data" id="formProduk"
        style="display: contents;">

        <div class="t-card">
            <div class="t-card-header">
                <h3><i class="fa-solid fa-box-open" style="color: #0a6b4e;"></i> Detail Produk Baru</h3>
            </div>
            <div class="t-card-body">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label>Nama Produk <span class="req">*</span></label>
                        <input type="text" name="nama_produk" class="form-control"
                            placeholder="Contoh: Roti Tawar Gandum" required>
                    </div>

                    <div class="form-group">
                        <label>Kategori <span class="req">*</span></label>
                        <select name="kategori_id" class="form-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php while ($k = $kategori->fetch_assoc()): ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Satuan Jual <span class="req">*</span></label>
                        <select name="satuan" class="form-control">
                            <option value="pcs">Pcs / Buah</option>
                            <option value="pack">Pack / Bungkus</option>
                            <option value="kg">Kilogram (kg)</option>
                            <option value="gram">Gram</option>
                            <option value="liter">Liter</option>
                            <option value="botol">Botol</option>
                            <option value="box">Box</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Stok Awal <span class="req">*</span></label>
                        <input type="number" name="stok" class="form-control" placeholder="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Harga Jual Konsumen (Rp) <span class="req">*</span></label>
                        <input type="number" id="inputHarga" name="harga" class="form-control" placeholder="15000"
                            min="0" required>
                    </div>

                    <!-- Ganti bagian form-group deskripsi lama dengan ini -->
                    <div class="form-group full-width">
                        <label>Deskripsi Singkat <span class="req">*</span></label>
                        <textarea name="deskripsi_singkat" class="form-control" style="min-height: 80px;"
                            placeholder="Tulis deskripsi singkat yang menarik (muncul di daftar produk)..."
                            required></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label>Deskripsi Detail / Panjang</label>
                        <textarea name="deskripsi_panjang" class="form-control" style="min-height: 150px;"
                            placeholder="Jelaskan detail lengkap produk Anda (komposisi, ukuran, dll)..."></textarea>
                    </div>
                </div>

                <div class="upload-section">
                    <label>Foto Produk <span>(Maks. 3 foto)</span></label>
                    <div class="upload-grid">
                        <?php foreach ([['foto_utama','Utama *',''],['foto_2','Foto 2',''],['foto_3','Foto 3','']] as [$name,$label,$req]): ?>
                        <div>
                            <div id="preview_<?= $name ?>" class="upload-box"
                                onclick="document.getElementById('<?= $name ?>').click()">
                                <div class="upload-placeholder">
                                    <i class="fa-solid fa-camera"></i>
                                    <span><?= $label ?></span>
                                </div>
                            </div>
                            <input type="file" id="<?= $name ?>" name="<?= $name ?>" accept="image/*"
                                style="display:none;" <?= $req ?>
                                onchange="previewFoto(this, 'preview_<?= $name ?>', '<?= $label ?>', '<?= $name ?>')">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="side-panel">

            <div class="action-box">
                <button type="submit" name="action" value="pending" class="btn btn-primary">
                    <i class="fa-solid fa-paper-plane"></i> Ajukan ke Admin
                </button>
                <button type="submit" name="action" value="draft" class="btn btn-secondary">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Draft
                </button>
            </div>

            <div class="info-card">
                <h4><i class="fa-solid fa-clipboard-check" style="color: #0a6b4e;"></i> Alur Persetujuan</h4>
                <ul class="workflow-list">
                    <li><strong>1. Ajukan</strong> Kirim data ke admin.</li>
                    <li><strong>2. Review</strong> Admin mengecek produk.</li>
                    <li><strong>3. Live</strong> Produk tayang di website.</li>
                </ul>

                <div class="fee-calculator">
                    <div id="calcResult" style="display: none;">
                        <div class="fee-row"><span>Harga Web:</span><span id="txtHarga">0</span></div>
                        <div class="fee-row" style="color:#ef4444"><span>Fee (10%):</span><span id="txtFee">0</span>
                        </div>
                        <div class="fee-row total"><span>Diterima:</span><span id="txtBersih">0</span></div>
                    </div>
                    <div id="calcPrompt" style="font-size:11px; color:#15803d; text-align:center;">Ketik harga untuk
                        simulasi.</div>
                </div>
            </div>

        </div>
        <div style="grid-column: 1 / -1; margin-top: 10px;">
            <?php $varianListTenant = []; include '_varian_box_tenant.php'; ?>
        </div>
    </form>
</div>

<script>
// Kalkulator Logic
document.getElementById('inputHarga').addEventListener('input', function() {
    const val = parseFloat(this.value);
    const res = document.getElementById('calcResult');
    const prompt = document.getElementById('calcPrompt');
    if (val > 0) {
        res.style.display = 'block';
        prompt.style.display = 'none';
        const fee = val * 0.10;
        const format = (n) => new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(n);
        document.getElementById('txtHarga').innerText = format(val);
        document.getElementById('txtFee').innerText = '- ' + format(fee);
        document.getElementById('txtBersih').innerText = format(val - fee);
    } else {
        res.style.display = 'none';
        prompt.style.display = 'block';
    }
});

// Preview Foto Logic
function previewFoto(input, previewId, label, inputId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.innerHTML = `
            <div class="preview-img-container">
                <img src="${e.target.result}">
                <button type="button" class="btn-remove-foto" onclick="hapusFoto(event, '${inputId}', '${previewId}', '${label}')"><i class="fa-solid fa-xmark"></i></button>
            </div>`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function hapusFoto(e, inputId, previewId, label) {
    e.stopPropagation();
    document.getElementById(inputId).value = '';
    document.getElementById(previewId).innerHTML =
        `<div class="upload-placeholder"><i class="fa-solid fa-camera"></i><span>${label}</span></div>`;
}
</script>

<?php include 'includes/footer.php'; ?>