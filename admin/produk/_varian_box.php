<?php
// ============================================================
// FILE: admin/produk/_varian_box.php  (VERSI 2 — Tanpa Harga Reseller)
// ============================================================
$varianList = $varianList ?? [];
$varianAktif = !empty($varianList);
?>

<!-- ======== VARIAN PRODUK BOX ======== -->
<div class="vb-wrapper" id="varianBox">

    <!-- HEADER TOGGLE -->
    <div class="vb-header">
        <div class="vb-header-left">
            <div class="vb-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="3" width="7" height="7" />
                    <rect x="15" y="3" width="7" height="7" />
                    <rect x="15" y="14" width="7" height="7" />
                    <rect x="2" y="14" width="7" height="7" />
                </svg>
            </div>
            <div>
                <div class="vb-title">Varian Produk <span class="vb-badge-opsional">Opsional</span></div>
                <div class="vb-subtitle">Ukuran, rasa, warna — tiap varian bisa punya harga berbeda</div>
            </div>
        </div>
        <label class="vb-toggle" title="Aktifkan varian">
            <input type="checkbox" id="toggleVarian" name="has_varian" value="1"
                onchange="toggleVarianSection(this.checked)" <?= $varianAktif ? 'checked' : '' ?>>
            <span class="vb-toggle-track">
                <span class="vb-toggle-thumb"></span>
            </span>
        </label>
    </div>

    <!-- BODY (collapsible) -->
    <div id="varianSection" class="vb-body <?= $varianAktif ? 'vb-open' : '' ?>">

        <!-- INFO BANNER -->
        <div class="vb-info-banner">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            Jika varian diaktifkan, <strong>harga & stok di atas diabaikan</strong> — gunakan harga & stok per varian di
            bawah.
        </div>

        <!-- KOLOM HEADER TABLE -->
        <div class="vb-table-head">
            <span class="vb-col-nama">Nama Varian</span>
            <span class="vb-col-num">Harga Modal</span>
            <span class="vb-col-num">Harga Jual</span>
            <span class="vb-col-stok">Stok</span>
            <span class="vb-col-action"></span>
        </div>

        <!-- ROWS CONTAINER -->
        <div id="varianRows" class="vb-rows">
            <?php if (!empty($varianList)): ?>
            <?php foreach ($varianList as $i => $v): ?>
            <div class="vb-row" data-index="<?= $i ?>">
                <input type="hidden" name="varian_id[]" value="<?= $v['id'] ?>">
                <div class="vb-col-nama">
                    <input type="text" name="varian_nama[]" class="vb-input vb-input-nama"
                        placeholder="cth: Ukuran M, Rasa Coklat…" value="<?= htmlspecialchars($v['nama_varian']) ?>"
                        required>
                </div>
                <div class="vb-col-num">
                    <div class="vb-input-prefix-wrap">
                        <span class="vb-prefix">Rp</span>
                        <input type="number" name="varian_harga_asli[]" class="vb-input vb-input-has-prefix"
                            placeholder="0" value="<?= $v['harga_asli'] ?>" min="0" required
                            onchange="hitungHargaJualVarian(this)">
                    </div>
                </div>
                <div class="vb-col-num">
                    <div class="vb-input-prefix-wrap">
                        <span class="vb-prefix">Rp</span>
                        <input type="number" name="varian_harga_jual[]"
                            class="vb-input vb-input-has-prefix vb-harga-jual" placeholder="0"
                            value="<?= $v['harga_jual'] ?>" min="0" required>
                    </div>
                </div>
                <div class="vb-col-stok">
                    <input type="number" name="varian_stok[]" class="vb-input vb-input-stok" placeholder="0"
                        value="<?= $v['stok'] ?>" min="0" required>
                </div>
                <div class="vb-col-action">
                    <button type="button" class="vb-btn-hapus" onclick="hapusVarian(this)" title="Hapus varian">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="3 6 5 6 21 6" />
                            <path d="M19 6l-1 14H6L5 6" />
                            <path d="M10 11v6" />
                            <path d="M14 11v6" />
                            <path d="M9 6V4h6v2" />
                        </svg>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="vb-row" data-index="0">
                <input type="hidden" name="varian_id[]" value="">
                <div class="vb-col-nama">
                    <input type="text" name="varian_nama[]" class="vb-input vb-input-nama"
                        placeholder="cth: Ukuran M, Rasa Coklat…" required>
                </div>
                <div class="vb-col-num">
                    <div class="vb-input-prefix-wrap">
                        <span class="vb-prefix">Rp</span>
                        <input type="number" name="varian_harga_asli[]" class="vb-input vb-input-has-prefix"
                            placeholder="0" min="0" required onchange="hitungHargaJualVarian(this)">
                    </div>
                </div>
                <div class="vb-col-num">
                    <div class="vb-input-prefix-wrap">
                        <span class="vb-prefix">Rp</span>
                        <input type="number" name="varian_harga_jual[]"
                            class="vb-input vb-input-has-prefix vb-harga-jual" placeholder="0" min="0" required>
                    </div>
                </div>
                <div class="vb-col-stok">
                    <input type="number" name="varian_stok[]" class="vb-input vb-input-stok" placeholder="0" min="0"
                        required>
                </div>
                <div class="vb-col-action">
                    <button type="button" class="vb-btn-hapus" onclick="hapusVarian(this)" title="Hapus varian">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round">
                            <polyline points="3 6 5 6 21 6" />
                            <path d="M19 6l-1 14H6L5 6" />
                            <path d="M10 11v6" />
                            <path d="M14 11v6" />
                            <path d="M9 6V4h6v2" />
                        </svg>
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- FOOTER: Tombol Tambah + Counter -->
        <div class="vb-footer">
            <button type="button" class="vb-btn-tambah" onclick="tambahVarianRow()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round">
                    <line x1="12" y1="5" x2="12" y2="19" />
                    <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                Tambah Varian
            </button>
            <span class="vb-counter" id="varianCounter"></span>
        </div>

    </div><!-- /vb-body -->
</div><!-- /vb-wrapper -->

<style>
/* =============================================
   VARIAN BOX — ADMIN PRODUK (v2)
   ============================================= */
.vb-wrapper {
    margin-top: 20px;
    background: #fff;
    border: 1.5px solid #e8edf2;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 1px 4px rgba(0, 0, 0, .04);
    transition: border-color .2s;
}

.vb-wrapper:has(#toggleVarian:checked) {
    border-color: #c7d7ff;
    box-shadow: 0 0 0 3px rgba(79, 108, 255, .07), 0 1px 4px rgba(0, 0, 0, .04);
}

/* HEADER */
.vb-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    cursor: default;
    background: #fafbfc;
    border-bottom: 1.5px solid transparent;
    transition: border-color .2s;
}

.vb-wrapper:has(#toggleVarian:checked) .vb-header {
    border-bottom-color: #e8edf2;
    background: #f6f8ff;
}

.vb-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.vb-icon {
    width: 36px;
    height: 36px;
    background: #eef2ff;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #4f6cff;
    flex-shrink: 0;
}

.vb-title {
    font-size: 14px;
    font-weight: 700;
    color: #1a2035;
    display: flex;
    align-items: center;
    gap: 8px;
}

.vb-badge-opsional {
    font-size: 10px;
    font-weight: 600;
    color: #94a3b8;
    background: #f1f5f9;
    border-radius: 20px;
    padding: 2px 8px;
    letter-spacing: .3px;
    text-transform: uppercase;
}

.vb-subtitle {
    font-size: 12px;
    color: #94a3b8;
    margin-top: 2px;
}

/* TOGGLE SWITCH */
.vb-toggle {
    position: relative;
    cursor: pointer;
    flex-shrink: 0;
}

.vb-toggle input {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}

.vb-toggle-track {
    display: block;
    width: 46px;
    height: 26px;
    background: #e2e8f0;
    border-radius: 26px;
    transition: background .2s;
    position: relative;
}

.vb-toggle input:checked+.vb-toggle-track {
    background: #4f6cff;
}

.vb-toggle-thumb {
    position: absolute;
    top: 3px;
    left: 3px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 4px rgba(0, 0, 0, .2);
    transition: transform .2s cubic-bezier(.34, 1.56, .64, 1);
}

.vb-toggle input:checked+.vb-toggle-track .vb-toggle-thumb {
    transform: translateX(20px);
}

/* BODY */
.vb-body {
    max-height: 0;
    overflow: hidden;
    transition: max-height .3s ease, padding .3s ease;
    padding: 0 20px;
}

.vb-body.vb-open {
    max-height: 2000px;
    padding: 20px;
}

/* INFO BANNER */
.vb-info-banner {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    background: #fef9ec;
    border: 1px solid #fde68a;
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 12.5px;
    color: #92400e;
    margin-bottom: 20px;
    line-height: 1.5;
}

.vb-info-banner svg {
    flex-shrink: 0;
    margin-top: 1px;
    color: #d97706;
}

/* TABLE HEAD (Diupdate menjadi 5 kolom) */
.vb-table-head {
    display: grid;
    grid-template-columns: 2fr 1.4fr 1.4fr 0.7fr 44px;
    gap: 10px;
    padding: 0 0 8px;
    border-bottom: 1px solid #f0f3f7;
    margin-bottom: 10px;
}

.vb-table-head span {
    font-size: 11px;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: .5px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.vb-col-optional {
    font-weight: 400;
    color: #c0cad8;
    text-transform: none;
    letter-spacing: 0;
}

/* ROWS (Diupdate menjadi 5 kolom) */
.vb-rows {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.vb-row {
    display: grid;
    grid-template-columns: 2fr 1.4fr 1.4fr 0.7fr 44px;
    gap: 10px;
    align-items: center;
    background: #f8fafc;
    border: 1.5px solid #edf0f5;
    border-radius: 10px;
    padding: 10px 14px;
    transition: border-color .15s, box-shadow .15s;
    animation: vbRowIn .2s ease;
}

@keyframes vbRowIn {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.vb-row:hover {
    border-color: #d0d8ee;
    box-shadow: 0 2px 8px rgba(79, 108, 255, .07);
}

.vb-row:focus-within {
    border-color: #a5b4fc;
    box-shadow: 0 0 0 3px rgba(79, 108, 255, .1);
}

/* INPUTS */
.vb-input {
    width: 100%;
    padding: 8px 10px;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-family: inherit;
    color: #1a2035;
    background: #fff;
    transition: border-color .15s, box-shadow .15s;
    box-sizing: border-box;
    -moz-appearance: textfield;
}

.vb-input::-webkit-inner-spin-button,
.vb-input::-webkit-outer-spin-button {
    -webkit-appearance: none;
}

.vb-input:focus {
    outline: none;
    border-color: #6b8cff;
    box-shadow: 0 0 0 3px rgba(79, 108, 255, .12);
    background: #fff;
}

.vb-input::placeholder {
    color: #c0cad8;
}

/* Input dengan prefix Rp */
.vb-input-prefix-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.vb-prefix {
    position: absolute;
    left: 10px;
    font-size: 12px;
    font-weight: 600;
    color: #94a3b8;
    pointer-events: none;
    z-index: 1;
}

.vb-input-has-prefix {
    padding-left: 28px;
}

.vb-input-stok {
    text-align: center;
    font-weight: 600;
}

.vb-input-nama {
    font-weight: 500;
}

/* HAPUS BTN */
.vb-col-action {
    display: flex;
    justify-content: center;
}

.vb-btn-hapus {
    width: 34px;
    height: 34px;
    background: #fff0f0;
    border: 1.5px solid #fecdd3;
    border-radius: 8px;
    color: #e11d48;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background .15s, border-color .15s, transform .1s;
    flex-shrink: 0;
}

.vb-btn-hapus:hover {
    background: #ffe4e6;
    border-color: #fca5a5;
    transform: scale(1.08);
}

.vb-btn-hapus:active {
    transform: scale(.95);
}

/* FOOTER */
.vb-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid #f0f3f7;
}

.vb-btn-tambah {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #f0f4ff;
    color: #4f6cff;
    border: 1.5px dashed #a5b4fc;
    border-radius: 9px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    transition: background .15s, border-color .15s, transform .1s;
}

.vb-btn-tambah:hover {
    background: #e0e8ff;
    border-color: #818cf8;
    transform: translateY(-1px);
}

.vb-btn-tambah:active {
    transform: translateY(0);
}

.vb-counter {
    font-size: 12px;
    color: #94a3b8;
    font-weight: 500;
}

/* Nomor baris di sebelah kiri row */
.vb-row-num {
    position: absolute;
    left: -8px;
    top: 50%;
    transform: translateY(-50%);
    width: 20px;
    height: 20px;
    background: #4f6cff;
    color: #fff;
    border-radius: 50%;
    font-size: 10px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}

@media (max-width: 900px) {
    .vb-table-head {
        display: none;
    }

    .vb-row {
        grid-template-columns: 1fr 1fr;
        grid-template-rows: auto;
    }

    .vb-row>.vb-col-nama {
        grid-column: 1 / -1;
    }

    .vb-col-action {
        grid-column: 1 / -1;
        justify-content: flex-end;
    }
}
</style>

<script>
(function() {
    // ===== TOGGLE =====
    window.toggleVarianSection = function(on) {
        const sec = document.getElementById('varianSection');
        sec.classList.toggle('vb-open', on);

        const stokInput = document.getElementById('stok');
        const hargaInput = document.getElementById('harga_asli');
        if (stokInput) stokInput.required = !on;
        if (hargaInput) hargaInput.required = !on;

        // Disable/Enable input varian agar tidak memblokir form submit jika disembunyikan
        const varianInputs = sec.querySelectorAll('.vb-input');
        varianInputs.forEach(input => {
            input.disabled = !on;
        });

        updateCounter();
    };

    // ===== COUNTER =====
    function updateCounter() {
        const rows = document.querySelectorAll('#varianRows .vb-row');
        const el = document.getElementById('varianCounter');
        if (!el) return;
        el.textContent = rows.length > 0 ? rows.length + ' varian' : '';
    }

    // ===== TAMBAH ROW =====
    let varianIndex = document.querySelectorAll('.vb-row').length;

    window.tambahVarianRow = function() {
        const container = document.getElementById('varianRows');
        const div = document.createElement('div');
        div.className = 'vb-row';
        div.dataset.index = varianIndex;
        div.innerHTML = `
            <input type="hidden" name="varian_id[]" value="">
            <div class="vb-col-nama">
                <input type="text" name="varian_nama[]" class="vb-input vb-input-nama"
                    placeholder="cth: Ukuran M, Rasa Coklat…" required>
            </div>
            <div class="vb-col-num">
                <div class="vb-input-prefix-wrap">
                    <span class="vb-prefix">Rp</span>
                    <input type="number" name="varian_harga_asli[]" class="vb-input vb-input-has-prefix"
                        placeholder="0" min="0" required onchange="hitungHargaJualVarian(this)">
                </div>
            </div>
            <div class="vb-col-num">
                <div class="vb-input-prefix-wrap">
                    <span class="vb-prefix">Rp</span>
                    <input type="number" name="varian_harga_jual[]" class="vb-input vb-input-has-prefix vb-harga-jual"
                        placeholder="0" min="0" required>
                </div>
            </div>
            <div class="vb-col-stok">
                <input type="number" name="varian_stok[]" class="vb-input vb-input-stok"
                    placeholder="0" min="0" required>
            </div>
            <div class="vb-col-action">
                <button type="button" class="vb-btn-hapus" onclick="hapusVarian(this)" title="Hapus varian">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                        <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/>
                        <path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/>
                    </svg>
                </button>
            </div>
        `;
        container.appendChild(div);
        varianIndex++;
        updateCounter();
        // Focus ke input pertama row baru
        div.querySelector('.vb-input-nama')?.focus();
    };

    // ===== HAPUS ROW =====
    window.hapusVarian = function(btn) {
        const rows = document.querySelectorAll('#varianRows .vb-row');
        if (rows.length <= 1) {
            // Shake animation sebagai feedback
            const wrapper = document.getElementById('varianBox');
            wrapper.style.animation = 'vbShake .3s ease';
            setTimeout(() => wrapper.style.animation = '', 300);
            return;
        }
        const row = btn.closest('.vb-row');
        row.style.transition = 'opacity .15s, transform .15s';
        row.style.opacity = '0';
        row.style.transform = 'translateX(10px)';
        setTimeout(() => {
            row.remove();
            updateCounter();
        }, 150);
    };

    // ===== AUTO-ISI HARGA JUAL =====
    window.hitungHargaJualVarian = function(inputModal) {
        const row = inputModal.closest('.vb-row');
        const hargaJualInput = row.querySelector('.vb-harga-jual');
        if (hargaJualInput && !hargaJualInput.value) {
            hargaJualInput.value = inputModal.value;
        }
    };

    // Init
    document.addEventListener('DOMContentLoaded', () => {
        updateCounter();
        // Setel status awal saat halaman dimuat
        const toggle = document.getElementById('toggleVarian');
        if (toggle) toggleVarianSection(toggle.checked);
    });
})();
</script>

<style>
@keyframes vbShake {

    0%,
    100% {
        transform: translateX(0);
    }

    20% {
        transform: translateX(-6px);
    }

    40% {
        transform: translateX(6px);
    }

    60% {
        transform: translateX(-4px);
    }

    80% {
        transform: translateX(4px);
    }
}
</style>