<?php
// ============================================================
// FILE: tenant/_varian_box_tenant.php (VERSI FINAL + EDIT STOK LIVE)
// $varianListTenant = array dari produk_tenant_varian
// $editable = bool (true jika draft/ditolak, false jika live/pending)
// ============================================================
$varianListTenant = $varianListTenant ?? [];
$editable         = $editable ?? true;
$varianAktif      = !empty($varianListTenant);
?>

<div class="vt-wrapper <?= $varianAktif ? 'is-active' : '' ?>" id="tenantVarianBox">
    <!-- HEADER TOGGLE -->
    <div class="vt-header-box">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="vt-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div style="display: flex; flex-direction: column;">
                <span class="vt-title">
                    Varian Produk <span class="vt-badge">Opsional</span>
                    <?php if (!$editable && $varianAktif): ?>
                    <span class="vt-badge-lock" title="Nama & harga terkunci saat produk Live/Pending">
                        <i class="fa-solid fa-lock" style="color:#94a3b8;font-size:11px;"></i> Stok dapat diubah
                    </span>
                    <?php endif; ?>
                </span>
                <span class="vt-subtitle">
                    <?php if (!$editable): ?>
                    Produk sudah live — hanya stok yang bisa diubah per varian
                    <?php else: ?>
                    Aktifkan jika produk memiliki ukuran, warna, atau rasa
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <?php if ($editable): ?>
        <label class="switch-tenant" title="Aktifkan varian">
            <input type="checkbox" class="toggle-varian-input" onchange="toggleVarianTenant(this)"
                <?= $varianAktif ? 'checked' : '' ?>>
            <span class="slider-tenant"></span>
        </label>
        <?php endif; ?>
    </div>

    <!-- BODY (collapsible) -->
    <div class="vt-body" style="<?= $varianAktif ? 'display: block;' : 'display: none;' ?>">

        <?php if ($editable): ?>
        <div
            style="display:flex;gap:10px;align-items:flex-start;background:#fffbeb;border:1px solid #fef08a;color:#b45309;padding:12px 16px;border-radius:8px;margin-bottom:20px;">
            <i class="fa-solid fa-circle-info" style="margin-top:2px;color:#d97706;"></i>
            <div style="font-size:12.5px;line-height:1.5;">Jika varian diaktifkan, <strong>harga &amp; stok utama di
                    atas akan diabaikan</strong>.</div>
        </div>
        <?php else: ?>
        <div
            style="display:flex;gap:10px;align-items:flex-start;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;padding:12px 16px;border-radius:8px;margin-bottom:20px;">
            <i class="fa-solid fa-circle-info" style="margin-top:2px;color:#3b82f6;"></i>
            <div style="font-size:12.5px;line-height:1.5;">Produk sudah disetujui. <strong>Nama varian &amp; harga
                    dikunci</strong> — hanya stok yang bisa diperbarui.</div>
        </div>
        <?php endif; ?>

        <!-- Header Kolom -->
        <div class="vt-table-head">
            <span>Nama Varian</span>
            <span>Harga Jual</span>
            <span>Stok</span>
            <?php if ($editable): ?><span></span><?php endif; ?>
        </div>

        <!-- Rows Container -->
        <div class="vt-rows">
            <?php if ($varianAktif): ?>
            <?php foreach ($varianListTenant as $i => $vt): ?>
            <div class="vt-row">
                <input type="hidden" name="vt_id[]" value="<?= $vt['id'] ?>">

                <input type="text" name="vt_nama[]" class="form-control vt-input-nama" placeholder="cth: Ukuran L"
                    value="<?= htmlspecialchars($vt['nama_varian']) ?>" <?= !$editable ? 'readonly' : 'required' ?>>

                <div class="vt-input-prefix-wrap">
                    <span class="vt-prefix">Rp</span>
                    <input type="number" name="vt_harga[]" class="form-control vt-input-has-prefix" placeholder="0"
                        value="<?= $vt['harga'] ?>" min="0" <?= !$editable ? 'readonly' : 'required' ?>>
                </div>

                <input type="number" name="vt_stok[]" class="form-control vt-input-stok" placeholder="0"
                    value="<?= $vt['stok'] ?>" min="0" required>

                <?php if ($editable): ?>
                <button type="button" class="vt-hapus" onclick="hapusVarianTenant(this)" title="Hapus varian">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php elseif ($editable): ?>
            <div class="vt-row">
                <input type="hidden" name="vt_id[]" value="">
                <input type="text" name="vt_nama[]" class="form-control vt-input-nama" placeholder="cth: Ukuran L"
                    required>
                <div class="vt-input-prefix-wrap">
                    <span class="vt-prefix">Rp</span>
                    <input type="number" name="vt_harga[]" class="form-control vt-input-has-prefix" placeholder="0"
                        min="0" required>
                </div>
                <input type="number" name="vt_stok[]" class="form-control vt-input-stok" placeholder="0" min="0"
                    required>
                <button type="button" class="vt-hapus" onclick="hapusVarianTenant(this)" title="Hapus varian">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($editable): ?>
        <div style="border-top:1px dashed #e2e8f0;margin-top:16px;padding-top:16px;">
            <button type="button" class="btn-vt-tambah" onclick="tambahVarianTenantRow(this)">
                <i class="fa-solid fa-plus"></i> Tambah Varian Baru
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.vt-wrapper {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    overflow: hidden;
    margin-top: 10px;
    transition: all 0.3s ease;
}

.vt-wrapper.is-active {
    border-color: #6ee7b7;
}

.vt-header-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    background: #f8fafc;
    border-bottom: 1px solid transparent;
    transition: background 0.3s;
}

.vt-wrapper.is-active .vt-header-box {
    background: #f0fdf4;
    border-bottom-color: #dcfce7;
}

.vt-icon {
    width: 38px;
    height: 38px;
    background: #fff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 1px 3px rgba(0, 0, 0, .05);
    color: #0a6b4e;
    font-size: 16px;
}

.vt-title {
    font-size: 15px;
    font-weight: 700;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 8px;
}

.vt-badge {
    font-size: 10px;
    font-weight: 600;
    background: #e2e8f0;
    color: #64748b;
    padding: 2px 8px;
    border-radius: 20px;
    text-transform: uppercase;
}

.vt-badge-lock {
    font-size: 11px;
    color: #64748b;
}

.vt-subtitle {
    font-size: 12px;
    color: #94a3b8;
    margin-top: 2px;
}

.vt-body {
    padding: 20px;
}

.switch-tenant {
    position: relative;
    display: inline-block;
    width: 42px;
    height: 24px;
    margin: 0;
    cursor: pointer;
    flex-shrink: 0;
}

.switch-tenant input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider-tenant {
    position: absolute;
    inset: 0;
    background: #cbd5e1;
    border-radius: 24px;
    transition: .3s;
}

.slider-tenant::before {
    content: '';
    position: absolute;
    width: 18px;
    height: 18px;
    left: 3px;
    bottom: 3px;
    background: #fff;
    border-radius: 50%;
    transition: transform .3s cubic-bezier(.34, 1.56, .64, 1);
    box-shadow: 0 1px 3px rgba(0, 0, 0, .2);
}

.switch-tenant input:checked+.slider-tenant {
    background: #0a6b4e;
}

.switch-tenant input:checked+.slider-tenant::before {
    transform: translateX(18px);
}

.vt-table-head {
    display: grid;
    grid-template-columns: 2.5fr 1.5fr 1fr 40px;
    gap: 12px;
    padding: 0 4px 8px;
    border-bottom: 1.5px solid #e2e8f0;
    margin-bottom: 12px;
}

.vt-table-head span {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.vt-rows {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.vt-row {
    display: grid;
    grid-template-columns: 2.5fr 1.5fr 1fr 40px;
    gap: 12px;
    align-items: center;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 12px;
    transition: all 0.2s;
    animation: vtFadeIn .3s ease;
}

.vt-row:hover {
    border-color: #cbd5e1;
    box-shadow: 0 2px 6px rgba(0, 0, 0, .04);
}

@keyframes vtFadeIn {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.vt-row .form-control {
    margin-bottom: 0;
    font-size: 13px;
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    box-shadow: none;
    height: 38px;
}

.vt-row .form-control:focus {
    border-color: #0a6b4e;
    box-shadow: 0 0 0 2px rgba(10, 107, 78, .1);
}

.vt-row .form-control[readonly] {
    background: #f8fafc;
    color: #64748b;
    cursor: not-allowed;
}

.vt-input-nama {
    font-weight: 600;
}

.vt-input-stok {
    text-align: center;
    font-weight: 600;
}

.vt-input-prefix-wrap {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
}

.vt-prefix {
    position: absolute;
    left: 12px;
    font-size: 13px;
    font-weight: 600;
    color: #94a3b8;
    pointer-events: none;
}

.vt-input-has-prefix {
    padding-left: 36px !important;
    font-weight: 500;
}

.vt-hapus {
    background: #fff;
    border: 1px solid #fecaca;
    color: #ef4444;
    border-radius: 6px;
    width: 34px;
    height: 34px;
    cursor: pointer;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: 0.2s;
}

.vt-hapus:hover {
    background: #fef2f2;
    border-color: #ef4444;
}

.btn-vt-tambah {
    background: #fff;
    color: #0a6b4e;
    border: 1px dashed #0a6b4e;
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    font-family: inherit;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-vt-tambah:hover {
    background: #f0fdf4;
    border-style: solid;
}

@media (max-width:768px) {
    .vt-table-head {
        display: none;
    }

    .vt-row {
        grid-template-columns: 1fr 1fr;
        grid-template-rows: auto auto;
        padding: 16px;
        gap: 16px;
    }

    .vt-row .form-control:first-child {
        grid-column: 1/-1;
    }

    .vt-hapus {
        grid-column: 1/-1;
        width: 100%;
        justify-content: center;
    }
}
</style>

<script>
function toggleVarianTenant(checkbox) {
    const wrapper = checkbox.closest('.vt-wrapper');
    const section = wrapper.querySelector('.vt-body');
    const on = checkbox.checked;

    // Tampilkan/sembunyikan box varian
    section.style.display = on ? 'block' : 'none';
    wrapper.classList.toggle('is-active', on);

    // Atur required untuk Harga & Stok Utama
    const fHarga = document.querySelector('input[name="harga"]');
    const fStok = document.querySelector('input[name="stok"]');
    if (fHarga) fHarga.required = !on;
    if (fStok) fStok.required = !on;

    // FIX: Atur required & disabled untuk input Varian
    const vtInputs = wrapper.querySelectorAll('.vt-rows input');
    vtInputs.forEach(input => {
        // Hapus required jika toggle mati
        if (input.type !== 'hidden') {
            input.required = on;
        }
        // Disable input jika toggle mati agar datanya tidak dikirim ke PHP
        input.disabled = !on;
    });
}

function tambahVarianTenantRow(btn) {
    const container = btn.closest('.vt-body').querySelector('.vt-rows');
    const div = document.createElement('div');
    div.className = 'vt-row';
    div.innerHTML = `
        <input type="hidden" name="vt_id[]" value="">
        <input type="text" name="vt_nama[]" class="form-control vt-input-nama" placeholder="cth: Ukuran L" required>
        <div class="vt-input-prefix-wrap">
            <span class="vt-prefix">Rp</span>
            <input type="number" name="vt_harga[]" class="form-control vt-input-has-prefix" placeholder="0" min="0" required>
        </div>
        <input type="number" name="vt_stok[]" class="form-control vt-input-stok" placeholder="0" min="0" required>
        <button type="button" class="vt-hapus" onclick="hapusVarianTenant(this)" title="Hapus varian"><i class="fa-solid fa-xmark"></i></button>
    `;
    container.appendChild(div);
    div.querySelector('.vt-input-nama').focus();
}

function hapusVarianTenant(btn) {
    const wrapper = btn.closest('.vt-body');
    const rows = wrapper.querySelectorAll('.vt-row');
    if (rows.length <= 1) {
        const box = wrapper.closest('.vt-wrapper');
        box.style.transform = 'translateX(-5px)';
        setTimeout(() => box.style.transform = 'translateX(5px)', 100);
        setTimeout(() => box.style.transform = 'translateX(0)', 200);
        return;
    }
    const row = btn.closest('.vt-row');
    row.style.opacity = '0';
    row.style.transform = 'translateX(10px)';
    setTimeout(() => row.remove(), 200);
}

document.addEventListener('DOMContentLoaded', () => {
    const toggles = document.querySelectorAll('.toggle-varian-input');
    toggles.forEach(toggle => toggleVarianTenant(toggle));
});
</script>