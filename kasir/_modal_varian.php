<!-- ============================================================
FILE: kasir/_modal_varian.php  (FIXED)
Include di akhir body transaksi.php sebelum </body>
============================================================ -->

<!-- ===== MODAL PILIH VARIAN ===== -->
<div id="modalVarian" class="modal-varian-overlay" style="display:none;" onclick="tutupModalVarian(event)">
    <div class="modal-varian-box">
        <div class="modal-varian-header">
            <h3 id="varianProdukNama">Pilih Varian</h3>
            <button class="btn-close-varian" onclick="tutupModalVarian(null, true)">✕</button>
        </div>
        <div class="modal-varian-body">
            <p style="font-size:13px;color:#888;margin-bottom:14px;">Pilih varian yang diinginkan:</p>
            <div id="varianOptionList" class="varian-option-list">
                <!-- Varian cards di-render via JS -->
            </div>
        </div>
        <!-- Input qty setelah varian dipilih -->
        <div id="varianQtySection" style="display:none;" class="varian-qty-section">
            <div class="varian-selected-info">
                <span id="varianSelectedNama"></span>
                <span id="varianSelectedHarga"></span>
            </div>
            <div class="qty-row">
                <button type="button" onclick="ubahQtyVarian(-1)">−</button>
                <input type="number" id="varianQtyInput" value="1" min="1">
                <button type="button" onclick="ubahQtyVarian(1)">+</button>
            </div>
            <textarea id="varianCatatan" placeholder="Catatan (opsional)" rows="2"></textarea>
            <button class="btn-tambah-ke-keranjang" onclick="tambahVarianKeKeranjang()">
                <i class="fas fa-cart-plus" style="margin-right:6px;"></i> Tambah ke Keranjang
            </button>
        </div>
    </div>
</div>

<style>
/* ===== BADGE VARIAN di kartu produk ===== */
.badge-varian {
    display: inline-block;
    background: #eff6ff;
    color: #2563eb;
    font-size: 10px;
    font-weight: 700;
    border-radius: 4px;
    padding: 1px 6px;
    margin-left: 4px;
    vertical-align: middle;
    text-transform: uppercase;
    letter-spacing: .3px;
}
.produk-row.has-varian .produk-harga strong { color: #2563eb; font-size: 13px; }

/* ===== MODAL ===== */
.modal-varian-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,.45);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
}
.modal-varian-box {
    background: #fff;
    border-radius: 16px;
    width: 480px;
    max-width: 95vw;
    max-height: 85vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,.25);
    animation: slideUpVarian .2s ease;
}
@keyframes slideUpVarian {
    from { transform: translateY(20px); opacity:0; }
    to   { transform: translateY(0);    opacity:1; }
}
.modal-varian-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 20px 12px;
    border-bottom: 1px solid #f0f0f0;
    position: sticky; top: 0; background: #fff; z-index: 1;
}
.modal-varian-header h3 { margin: 0; font-size: 16px; font-weight: 700; color: #1e293b; }
.btn-close-varian {
    background: #f1f5f9; border: none; border-radius: 50%;
    width: 32px; height: 32px; cursor: pointer; font-size: 16px;
    display: flex; align-items: center; justify-content: center; color: #64748b;
    transition: background .15s;
}
.btn-close-varian:hover { background: #e2e8f0; }
.modal-varian-body { padding: 16px 20px; }
.varian-option-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 10px;
}
.varian-option-card {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px;
    cursor: pointer;
    text-align: center;
    transition: all .15s;
    background: #fafafa;
}
.varian-option-card:hover { border-color: #3b82f6; background: #eff6ff; transform: translateY(-1px); }
.varian-option-card.selected { border-color: #2563eb; background: #dbeafe; }
.varian-option-card.stok-habis { opacity: .45; cursor: not-allowed; pointer-events: none; }
.varian-option-card .varian-nama-card { font-size: 13px; font-weight: 600; color: #1e293b; }
.varian-option-card .varian-harga-card { font-size: 12px; color: #16a34a; margin-top: 4px; font-weight: 600; }
.varian-option-card .varian-stok-card  { font-size: 11px; color: #94a3b8; margin-top: 2px; }
.varian-option-card.selected .varian-stok-card { color: #3b82f6; }

/* Qty section */
.varian-qty-section { padding: 16px 20px 20px; border-top: 1px solid #f0f0f0; }
.varian-selected-info {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 12px; font-size: 14px; font-weight: 600; color: #1e293b;
    background: #f8fafc; padding: 10px 14px; border-radius: 8px;
}
.varian-selected-info #varianSelectedHarga { color: #16a34a; }
.qty-row { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.qty-row button {
    width: 36px; height: 36px; border-radius: 8px;
    border: 1px solid #dde1ea; background: #f8fafc;
    font-size: 18px; cursor: pointer; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    transition: background .15s;
}
.qty-row button:hover { background: #e2e8f0; }
.qty-row input {
    width: 70px; text-align: center;
    border: 1px solid #dde1ea; border-radius: 8px;
    padding: 8px; font-size: 16px; font-weight: 700;
}
#varianCatatan {
    width: 100%; border: 1px solid #dde1ea; border-radius: 8px;
    padding: 8px 10px; font-size: 13px; resize: vertical; margin-bottom: 12px;
    box-sizing: border-box;
}
.btn-tambah-ke-keranjang {
    width: 100%; padding: 12px;
    background: #2563eb; color: #fff;
    border: none; border-radius: 10px;
    font-size: 15px; font-weight: 700; cursor: pointer;
    transition: background .15s;
}
.btn-tambah-ke-keranjang:hover { background: #1d4ed8; }
</style>

<script>
// ===== STATE MODAL VARIAN =====
let _varianCurrentProdukId   = null;
let _varianCurrentProdukNama = null;
let _varianSelectedId        = null;
let _varianSelectedNama      = null;
let _varianSelectedHarga     = null;
let _varianSelectedStok      = null;

function openVarianModal(produkId, produkNama) {
    _varianCurrentProdukId   = produkId;
    _varianCurrentProdukNama = produkNama;
    _varianSelectedId        = null;

    document.getElementById('varianProdukNama').textContent  = produkNama;
    document.getElementById('varianOptionList').innerHTML    = '<p style="color:#888;font-size:13px;text-align:center;padding:20px;">Memuat varian…</p>';
    document.getElementById('varianQtySection').style.display = 'none';
    document.getElementById('modalVarian').style.display    = 'flex';

    fetch(`ajax/get_varian_produk.php?produk_id=${produkId}`)
        .then(r => r.json())
        .then(data => {
            if (!data.success || !data.varianList.length) {
                document.getElementById('varianOptionList').innerHTML =
                    '<p style="color:#e11d48;text-align:center;padding:20px;">Varian tidak tersedia.</p>';
                return;
            }
            let html = '';
            data.varianList.forEach(v => {
                const habis = v.stok <= 0;
                html += `
                <div class="varian-option-card ${habis ? 'stok-habis' : ''}"
                     onclick="pilihVarian(${v.id}, '${escHtml(v.nama_varian)}', ${v.harga}, ${v.stok})"
                     id="varianCard_${v.id}">
                    <div class="varian-nama-card">${escHtml(v.nama_varian)}</div>
                    <div class="varian-harga-card">Rp ${formatRp(v.harga)}</div>
                    <div class="varian-stok-card">${habis ? '⚠ Habis' : 'Stok: ' + v.stok}</div>
                </div>`;
            });
            document.getElementById('varianOptionList').innerHTML = html;
        })
        .catch(() => {
            document.getElementById('varianOptionList').innerHTML =
                '<p style="color:#e11d48;text-align:center;padding:20px;">Gagal memuat varian. Coba lagi.</p>';
        });
}

function pilihVarian(id, nama, harga, stok) {
    document.querySelectorAll('.varian-option-card').forEach(el => el.classList.remove('selected'));
    document.getElementById('varianCard_' + id)?.classList.add('selected');

    _varianSelectedId    = id;
    _varianSelectedNama  = nama;
    _varianSelectedHarga = harga;
    _varianSelectedStok  = stok;

    document.getElementById('varianSelectedNama').textContent  = nama;
    document.getElementById('varianSelectedHarga').textContent = 'Rp ' + formatRp(harga);
    document.getElementById('varianQtyInput').value = 1;
    document.getElementById('varianQtyInput').max   = stok;
    document.getElementById('varianCatatan').value  = '';
    document.getElementById('varianQtySection').style.display  = 'block';
    // Scroll ke bagian qty
    document.getElementById('varianQtySection').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function ubahQtyVarian(delta) {
    const inp = document.getElementById('varianQtyInput');
    let val = parseInt(inp.value) + delta;
    val = Math.max(1, Math.min(val, _varianSelectedStok || 999));
    inp.value = val;
}

function tambahVarianKeKeranjang() {
    if (!_varianSelectedId) {
        alert('Pilih varian terlebih dahulu.');
        return;
    }
    const qty     = parseInt(document.getElementById('varianQtyInput').value) || 1;
    const catatan = document.getElementById('varianCatatan').value.trim();

    // FIX: Selalu panggil langsungTambahKeCart dengan parameter lengkap termasuk varian
    if (typeof langsungTambahKeCart === 'function') {
        langsungTambahKeCart(
            _varianCurrentProdukId,
            _varianCurrentProdukNama + ' - ' + _varianSelectedNama,
            _varianSelectedHarga,
            _varianSelectedStok,
            _varianSelectedId,   // varian_id
            _varianSelectedNama, // nama_varian
            catatan,             // catatan
            qty                  // qty (tambah sejumlah qty, bukan 1)
        );
    } else {
        console.error('Fungsi langsungTambahKeCart tidak ditemukan!');
        alert('Terjadi kesalahan sistem. Refresh halaman dan coba lagi.');
        return;
    }

    tutupModalVarian(null, true);
}

function tutupModalVarian(event, force) {
    if (!force && event && event.target !== document.getElementById('modalVarian')) return;
    document.getElementById('modalVarian').style.display = 'none';
    _varianSelectedId = null;
}

// Helper
function escHtml(s) {
    return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
function formatRp(n) { return Number(n).toLocaleString('id-ID'); }
</script>
