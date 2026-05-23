// ==========================================
// NOTA.JS - FIXED VERSION - SEMUA FUNGSI LENGKAP
// ==========================================

console.log('🚀 Loading nota.js...');

// 1. Variabel Global
let modeSimpan = 'simpan';
let transaksiStatus = 'baru';
let transaksiIdAktif = null;
let selectedItemIndex = null;
let cart = [];
let totalHarga = 0;
let dataPembayaranTerakhir = null;
let totalTransaksi = 0;
let transaksiSelesai = false;

// 2. Fungsi Pembersih Popup - CRITICAL FIX
function initPopupSecurity() {
    console.log('🔧 initPopupSecurity called');
    const overlays = document.querySelectorAll('.popup-overlay');
    console.log(`Found ${overlays.length} overlays`);
    
    overlays.forEach((overlay, index) => {
        overlay.classList.remove('active', 'show');
        overlay.style.display = 'none';
        overlay.style.visibility = 'hidden';
        overlay.style.pointerEvents = 'none';
    });
    
    document.body.style.overflow = 'auto';
    console.log('✅ All overlays cleared');
}

// 3. Inisialisasi saat Halaman Dimuat
document.addEventListener('DOMContentLoaded', () => {
    console.log('📱 DOM Content Loaded');
    
    // BERSIHKAN SEMUA OVERLAY DULU
    initPopupSecurity();

    const storedCart = localStorage.getItem('pos_cart');
    try {
        cart = storedCart ? JSON.parse(storedCart) : [];
        console.log(`Cart loaded: ${cart.length} items`);
    } catch (e) {
        console.error('Error parsing cart:', e);
        cart = [];
    }

    const id = localStorage.getItem('transaksi_id_aktif');
    if (id) {
        transaksiIdAktif = parseInt(id);
        transaksiStatus = 'draft';
        cart = cart.map(item => ({ ...item, locked: true }));
        console.log(`Active transaction: ${transaksiIdAktif}`);
    }

    try {
        const pelanggan = JSON.parse(localStorage.getItem('pos_pelanggan') || 'null');
        if (pelanggan && pelanggan.nama) {
            const headerNama = document.getElementById('namaPelangganHeader');
            if (headerNama) headerNama.innerText = pelanggan.nama;
            const inputPlgId = document.getElementById('pelanggan_id');
            if (inputPlgId) inputPlgId.value = pelanggan.id || '';
            console.log(`Customer: ${pelanggan.nama}`);
        }
    } catch(e) {
        console.error('Error loading pelanggan:', e);
    }

    renderNota();
    updateBtnHapus();
    
    console.log('✅ Initialization complete');
});

// 4. Fungsi Render Nota
function renderNota() {
    console.log('🎨 renderNota called');
    const list = document.getElementById('notaList');
    const totalEl = document.getElementById('notaTotal');
    const countEl = document.getElementById('countItem');
    if (!list) {
        console.error('notaList element not found!');
        return;
    }

    list.innerHTML = "";
    let subtotal = 0;
    let totalQty = 0;

    if (cart.length === 0) {
        list.innerHTML = `<div class="empty-state-nota">
            <i class="fas fa-shopping-basket"></i>
            <p>Belum ada produk dipilih</p>
        </div>`;
        if (totalEl) totalEl.textContent = 'Rp 0';
        if (countEl) countEl.textContent = '0';
        console.log('Cart is empty');
        return;
    }

    const umum = cart.filter(i => i.jenis === 'normal' && !i.is_custom);
    const grosir = cart.filter(i => i.jenis === 'grosir' && !i.is_custom);
    const custom = cart.filter(i => i.is_custom || i.jenis === 'biaya_tambahan');

    function renderGroup(title, items) {
        if (items.length === 0) return '';
        let html = `<h2 class="nota-judul">${title}</h2>`;
        items.forEach((item) => {
            const idx = cart.indexOf(item);
            const sub = (parseInt(item.qty) || 0) * (parseInt(item.harga) || 0);
            subtotal += sub;
            totalQty += parseInt(item.qty);

            html += `
              <div class="nota-row-card">
                <div class="nota-row-info" onclick="openQtyPopup(${idx})">
                    <div class="item-name">${item.nama}</div>
                    <div class="item-meta">
                        ${item.reseller_nama ? `<span class="reseller-tag"><i class="fas fa-user"></i> ${item.reseller_nama}</span>` : ''}
                        <span class="item-qty-price">${item.qty} x Rp ${parseInt(item.harga).toLocaleString('id-ID')}</span>
                    </div>
                </div>
                <div class="nota-row-action">
                    <span class="item-subtotal">Rp ${sub.toLocaleString('id-ID')}</span>
                    ${item.locked ? '' : `<button class="btn-del" onclick="event.stopPropagation(); hapusItem(${idx})"><i class="fas fa-times-circle"></i></button>`}
                </div>
              </div>`;
        });
        return html;
    }

    list.innerHTML += renderGroup('Produk Normal', umum);
    list.innerHTML += renderGroup('Produk Grosir', grosir);
    list.innerHTML += renderGroup('Biaya Tambahan', custom);

    totalHarga = subtotal;
    if (totalEl) totalEl.textContent = 'Rp ' + totalHarga.toLocaleString('id-ID');
    if (countEl) countEl.textContent = totalQty;

    localStorage.setItem('pos_cart', JSON.stringify(cart));
    console.log(`✅ Rendered ${totalQty} items, Total: Rp ${totalHarga.toLocaleString('id-ID')}`);
}

// 5. Fungsi Cetak
function cetakEnotaDraft() {
    console.log('📄 cetakEnotaDraft called');
    if (cart.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Tidak Ada Produk',
            text: 'Tambahkan produk untuk dicetak',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    if (transaksiStatus === 'draft' || transaksiStatus === 'active') {
        openPopup('popupCetak');
        return;
    }

    modeSimpan = 'cetak';
    openPopup('popupSimpan');
}

// 6. Update Tombol Hapus
function updateBtnHapus() {
    const btn = document.getElementById('btnHapusAction');
    if (!btn) return;

    if (transaksiStatus === 'paid') {
        btn.innerHTML = `<div class="icon-box gray"><i class="fa-solid fa-lock"></i></div><span>Lunas</span>`;
        btn.disabled = true;
        btn.style.opacity = "0.5";
        btn.style.cursor = "not-allowed";
    } else if (transaksiStatus === 'draft' || transaksiStatus === 'active') {
        btn.innerHTML = `<div class="icon-box red"><i class="fa-solid fa-xmark"></i></div><span>Batalkan</span>`;
        btn.disabled = false;
        btn.style.opacity = "1";
        btn.style.cursor = "pointer";
    } else {
        btn.innerHTML = `<div class="icon-box red"><i class="fas fa-trash-alt"></i></div><span>Hapus</span>`;
        btn.disabled = false;
        btn.style.opacity = "1";
        btn.style.cursor = "pointer";
    }
}

// 7. Popup Manager
function openPopup(id) {
    console.log(`🔓 Opening popup: ${id}`);
    const popup = document.getElementById(id);
    if (!popup) {
        console.error(`Popup ${id} not found!`);
        return;
    }
    
    popup.style.visibility = 'visible';
    popup.style.pointerEvents = 'auto';
    popup.style.display = 'flex';
    setTimeout(() => {
        popup.classList.add('active');
    }, 10);
}

function closePopup(id) {
    console.log(`🔒 Closing popup: ${id}`);
    const popup = document.getElementById(id);
    if (!popup) return;
    
    popup.classList.remove('active');
    setTimeout(() => {
        popup.style.display = 'none';
        popup.style.visibility = 'hidden';
        popup.style.pointerEvents = 'none';
    }, 200);
}

function closeAllPopups() {
    console.log('🔒 Closing all popups');
    document.querySelectorAll('.popup-overlay').forEach(p => {
        p.classList.remove('active');
        p.style.display = 'none';
        p.style.visibility = 'hidden';
        p.style.pointerEvents = 'none';
    });
    document.body.style.overflow = 'auto';
}

// 8. Event listener untuk klik area gelap
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('popup-overlay')) {
        const id = e.target.id;
        if (id === 'popupKembalian' && transaksiSelesai) {
            selesaiTanpaCetak();
            return;
        }
        closePopup(id);
    }
});

function tutupPopup() {
    closeAllPopups();
}

function tutupPopupBatal() {
    closePopup('popupAlasanBatal');
}

function tampilkanPopupKembalian(kembalian) {
    transaksiSelesai = true;
    const judul = document.getElementById('judulKembalian');
    const nilai = document.getElementById('nilaiKembalian');

    if (kembalian === 0) {
        judul.innerText = 'Tanpa Kembalian';
        nilai.innerText = '';
    } else {
        judul.innerText = 'Kembalian';
        nilai.innerText = 'Rp ' + kembalian.toLocaleString('id-ID');
    }

    openPopup('popupKembalian');
}

// 9. Fungsi Hapus Item
function hapusItem(index) {
    console.log(`Deleting item at index ${index}`);
    cart.splice(index, 1);
    renderNota();
}

// 10. Fungsi Hapus/Batal Nota
function hapusNota() {
    console.log('🗑️ hapusNota called');
    if (transaksiStatus === 'paid') {
        Swal.fire({
            icon: 'error',
            title: 'Tidak Dapat Dihapus',
            text: 'Nota sudah dibayar tidak bisa dihapus',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    if (transaksiStatus === 'draft' || transaksiStatus === 'active') {
        openPopup('popupAlasanBatal');
        return;
    }

    if (cart.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Keranjang Kosong',
            text: 'Tidak ada item untuk dihapus',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    Swal.fire({
        title: 'Hapus Keranjang?',
        text: 'Semua item di keranjang akan dihapus',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            cart = [];
            localStorage.removeItem('pos_cart');
            resetPelanggan();
            renderNota();
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Keranjang berhasil dikosongkan',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}

function submitBatal(alasan) {
    console.log(`Submitting batal with reason: ${alasan}`);
    if (!transaksiIdAktif) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'ID Transaksi tidak ditemukan',
            confirmButtonColor: '#0a6b4e'
        });
        closePopup('popupAlasanBatal');
        return;
    }

    Swal.fire({
        title: 'Batalkan Nota?',
        text: 'Nota akan dibatalkan secara permanen!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Batalkan',
        cancelButtonText: 'Tidak'
    }).then((result) => {
        if (!result.isConfirmed) return;

        fetch('ajax/nota_batal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ transaksi_id: transaksiIdAktif, alasan: alasan })
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Nota berhasil dibatalkan',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    closePopup('popupAlasanBatal');
                    resetKasir();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: res.msg,
                    confirmButtonColor: '#0a6b4e'
                });
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Terjadi kesalahan koneksi',
                confirmButtonColor: '#0a6b4e'
            });
        });
    });
}

// 11. Fungsi Pelanggan
function bukaPopup() {
    console.log('👤 bukaPopup called');
    openPopup('popupPelanggan');
    showList();
    loadPelanggan();
}

function showForm() {
    document.getElementById('listPelanggan').style.display = 'none';
    document.getElementById('formPelanggan').style.display = 'block';
    document.getElementById('popupTitle').textContent = 'Tambah Pelanggan';
    document.getElementById('btnBaru').style.display = 'none';
}

function showList() {
    document.getElementById('formPelanggan').style.display = 'none';
    document.getElementById('listPelanggan').style.display = 'block';
    document.getElementById('popupTitle').textContent = 'Pelanggan';
    document.getElementById('btnBaru').style.display = 'block';
}

function loadPelanggan(q = '') {
    fetch('ajax/pelanggan_list.php?q=' + encodeURIComponent(q))
        .then(res => res.text())
        .then(html => {
            document.getElementById('pelangganList').innerHTML = html;
        });
}

function pilihPelanggan(id, nama) {
    console.log(`Selected customer: ${nama} (${id})`);
    const pelanggan = { id: id, nama: nama };
    localStorage.setItem('pos_pelanggan', JSON.stringify(pelanggan));
    
    const headerNama = document.getElementById('namaPelangganHeader');
    if (headerNama) headerNama.innerText = nama;
    
    const inputPlgId = document.getElementById('pelanggan_id');
    if (inputPlgId) inputPlgId.value = id;
    
    closePopup('popupPelanggan');
}

function resetPelanggan() {
    localStorage.removeItem('pos_pelanggan');
    const headerNama = document.getElementById('namaPelangganHeader');
    if (headerNama) headerNama.innerText = '-';
}

function pilihGender(value, el) {
    document.getElementById('genderInput').value = value;
    el.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
}


function changePopupQty(step) {
    const input = document.getElementById('popupQty');
    let val = parseInt(input.value) || 1;
    val += step;
    if (val < 1) val = 1;
    input.value = val;
}

function selectMethod(method, element) {
    // Update Hidden Input
    document.getElementById('metodePembayaran').value = method;
    
    // Update Visual Active State
    document.querySelectorAll('.method-item').forEach(item => {
        item.classList.remove('active');
    });
    element.classList.add('active');
}

function simpanPelanggan(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    fetch('ajax/pelanggan_simpan.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Pelanggan berhasil ditambahkan',
                timer: 1500,
                showConfirmButton: false
            });
            
            pilihPelanggan(res.id, res.nama);
            e.target.reset();
            showList();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: res.msg,
                confirmButtonColor: '#0a6b4e'
            });
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Terjadi kesalahan koneksi',
            confirmButtonColor: '#0a6b4e'
        });
    });
}

// 12. Fungsi Simpan Nota
function simpanNota() {
    console.log('💾 simpanNota called');
    if (cart.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Keranjang Kosong',
            text: 'Tambahkan produk terlebih dahulu',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    if (transaksiStatus === 'paid') {
        Swal.fire({
            icon: 'info',
            title: 'Nota Sudah Lunas',
            text: 'Nota ini sudah dibayar',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    if (transaksiIdAktif) {
        Swal.fire({
            icon: 'info',
            title: 'Nota Sudah Disimpan',
            text: 'Nota ini sudah tersimpan sebagai draft',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    modeSimpan = 'simpan';
    openPopup('popupSimpan');
    
    const pelanggan = JSON.parse(localStorage.getItem('pos_pelanggan') || 'null');
    const inputNama = document.getElementById('namaNota');
    if (inputNama && pelanggan && pelanggan.nama) {
        inputNama.value = pelanggan.nama;
    }
}

function tutupPopupSimpan() {
    closePopup('popupSimpan');
    if (modeSimpan === 'cetak') {
        modeSimpan = 'simpan';
    }
}

function submitSimpanNota() {
    const namaNota = document.getElementById('namaNota').value.trim();
    
    if (!namaNota) {
        Swal.fire({
            icon: 'warning',
            title: 'Nama Diperlukan',
            text: 'Masukkan nama pelanggan untuk nota',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    const pelanggan = JSON.parse(localStorage.getItem('pos_pelanggan') || 'null');
    const pelanggan_id = pelanggan ? pelanggan.id : null;

    simpanNotaKeServer(namaNota, pelanggan_id);
}

function simpanNotaKeServer(namaNota, pelanggan_id) {
    const data = {
        nama_nota: namaNota,
        pelanggan_id: pelanggan_id,
        cart: cart
    };

    fetch('ajax/nota_simpan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            transaksiIdAktif = res.transaksi_id;
            transaksiStatus = 'draft';
            localStorage.setItem('transaksi_id_aktif', res.transaksi_id);
            
            cart = cart.map(item => ({ ...item, locked: true }));
            localStorage.setItem('pos_cart', JSON.stringify(cart));
            
            renderNota();
            updateBtnHapus();
            closePopup('popupSimpan');
            
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Nota berhasil disimpan',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                if (modeSimpan === 'cetak') {
                    modeSimpan = 'simpan';
                    openPopup('popupCetak');
                }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: res.msg,
                confirmButtonColor: '#0a6b4e'
            });
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Terjadi kesalahan koneksi',
            confirmButtonColor: '#0a6b4e'
        });
    });
}

// 13. Fungsi Nota Tersimpan
function openPopupNota() {
    console.log('📋 openPopupNota called');
    openPopup('popupNota');
    refreshDaftarNota();
}

// FUNGSI PENTING YANG HILANG!!!
function bukaNotaTersimpan(id) {
    console.log(`📂 Opening saved nota: ${id}`);
    loadNota(id);
}

async function loadNota(id) {
    if (transaksiIdAktif === id) {
        closeAllPopups();
        return;
    }

    if (cart.length > 0 && !transaksiIdAktif) {
        const confirmHapus = await Swal.fire({
            title: 'Ada Item Baru',
            text: 'Item baru di keranjang akan TERHAPUS jika Anda membuka nota lain. Lanjutkan?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Lanjutkan'
        });
        if (!confirmHapus.isConfirmed) return;
    }

    if (transaksiIdAktif && (transaksiStatus === 'active' || transaksiStatus === 'draft')) {
        await fetch('ajax/nota_set_draft.php?id=' + transaksiIdAktif);
    }

    try {
        const response = await fetch('ajax/nota_load.php?id=' + id);
        const res = await response.json();

        if (res.status === 'success') {
            transaksiIdAktif = id;
            transaksiStatus = 'active';
            localStorage.setItem('transaksi_id_aktif', id);
            cart = res.cart.map(item => ({ ...item, locked: true }));
            localStorage.setItem('pos_cart', JSON.stringify(cart));
            localStorage.setItem('pos_pelanggan', JSON.stringify(res.pelanggan));

            const headerNama = document.getElementById('namaPelangganHeader');
            if (headerNama) {
                headerNama.innerText = res.pelanggan?.nama || res.nama_nota || '-';
            }

            renderNota();
            updateBtnHapus();
            closeAllPopups();

            await fetch('ajax/nota_set_active.php?id=' + id);
            refreshDaftarNota();
            
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: `Nota ${res.pelanggan?.nama || res.nama_nota} dimuat`,
                timer: 1500,
                showConfirmButton: false
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal Memuat',
                text: res.msg,
                confirmButtonColor: '#0a6b4e'
            });
        }
    } catch (err) {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Terjadi kesalahan koneksi',
            confirmButtonColor: '#0a6b4e'
        });
    }
}

function filterDaftarNota(keyword) {
    const key = keyword.toLowerCase().trim();
    const wrapper = document.getElementById('listDraftWrapper');
    if (!wrapper) return;

    const items = wrapper.querySelectorAll('.item-draft');
    const labels = wrapper.querySelectorAll('.draft-group-label');

    if (key === "") {
        items.forEach(el => el.style.display = "");
        labels.forEach(el => el.style.display = "");
        return;
    }

    labels.forEach(el => el.style.display = "none");

    items.forEach(item => {
        const nameText = item.querySelector('.item-draft-name')?.innerText.toLowerCase() || "";
        const priceText = item.querySelector('.item-draft-price')?.innerText.toLowerCase() || "";
        const prodCount = item.querySelector('.item-draft-mid')?.innerText.toLowerCase() || "";
        
        const priceNumber = priceText.replace(/[^0-9]/g, '');
        const keyNumber = key.replace(/[^0-9]/g, '');
        
        const match = nameText.includes(key) || 
                     priceText.includes(key) || 
                     prodCount.includes(key) ||
                     (keyNumber && priceNumber.includes(keyNumber));

        item.style.display = match ? "flex" : "none";
    });
}

function refreshDaftarNota() {
    fetch('ajax/nota_tersimpan_list.php')
        .then(res => res.text())
        .then(html => {
            const container = document.getElementById('listDraftWrapper');
            if (container) {
                container.innerHTML = html;
            }
        });
}

// 14. Fungsi Pembayaran
function openPopupBayar() {
    console.log('💰 openPopupBayar called');
    if (cart.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Keranjang Kosong',
            text: 'Tambahkan produk terlebih dahulu',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    if (transaksiStatus === 'paid') {
        Swal.fire({
            icon: 'info',
            title: 'Sudah Dibayar',
            text: 'Transaksi ini sudah lunas',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    openPopup('popupBayar');
    const totalBayarText = document.getElementById('totalBayarText');
    if (totalBayarText) {
        totalBayarText.textContent = 'Rp ' + totalHarga.toLocaleString('id-ID');
    }
    generateAutoNominal(totalHarga);
    document.getElementById('inputBayar').value = '';
}

function closePopupBayar() {
    closePopup('popupBayar');
}

function generateAutoNominal(total) {
    const container = document.getElementById('autoNominal');
    if (!container) return;

    // Menghitung saran nominal: Uang pas, lalu bulatan 10rb, 20rb, 50rb terdekat
    const suggestions = [
        total,
        Math.ceil(total / 10000) * 10000,
        Math.ceil(total / 20000) * 20000,
        Math.ceil(total / 50000) * 50000
    ];
    
    // Pastikan nominal unik, lebih besar/sama dengan total, dan urut kecil ke besar
    const uniqueSuggestions = [...new Set(suggestions)]
        .filter(v => v >= total)
        .sort((a, b) => a - b);
    
    container.innerHTML = uniqueSuggestions.slice(0, 4).map((nominal, index) => {
        // Berikan class 'uang-pas' pada tombol pertama (nominal yang pas dengan tagihan)
        const isUangPas = (index === 0) ? 'uang-pas' : '';
        return `
            <button type="button" class="btn-nominal ${isUangPas}" 
                onclick="document.getElementById('inputBayar').value = ${nominal}">
                Rp ${nominal.toLocaleString('id-ID')}
            </button>`;
    }).join('');
}

function submitBayar(e) {
    e.preventDefault();
    console.log('💳 submitBayar called');
    
    const metode = document.getElementById('metodePembayaran').value;
    const bayar = parseInt(document.getElementById('inputBayar').value) || 0;

    if (bayar < totalHarga) {
        Swal.fire({
            icon: 'warning',
            title: 'Uang Kurang',
            text: `Minimal bayar: Rp ${totalHarga.toLocaleString('id-ID')}`,
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    const kembalian = bayar - totalHarga;
    dataPembayaranTerakhir = {
        bayar: bayar,
        kembalian: kembalian,
        metode: metode,
        no_nota: transaksiIdAktif || '-'
    };

    const data = {
        transaksi_id: transaksiIdAktif,
        total: totalHarga,
        bayar: bayar,
        kembalian: kembalian,
        metode: metode,
        cart: cart,
        pelanggan: JSON.parse(localStorage.getItem('pos_pelanggan') || 'null')
    };

    fetch('ajax/nota_bayar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            transaksiStatus = 'paid';
            updateBtnHapus();
            closePopup('popupBayar');
            tampilkanPopupKembalian(kembalian);
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: res.msg,
                confirmButtonColor: '#0a6b4e'
            });
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Terjadi kesalahan koneksi',
            confirmButtonColor: '#0a6b4e'
        });
    });
}

function cetakStrukPaid() {
    console.log('🖨️ cetakStrukPaid called');
    openPopup('popupCetak');
}

function selesaiTanpaCetak() {
    console.log('✅ selesaiTanpaCetak called');
    transaksiSelesai = false;
    closeAllPopups();
    setTimeout(() => {
        kembaliKeDashboard();
    }, 300);
}

function tutupPopupKembalian() {
    closePopup('popupKembalian');
}

// 15. Fungsi Cetak
function handleKembaliCetak() {
    closePopup('popupCetak');
    if (transaksiStatus === 'paid') {
        openPopup('popupKembalian');
    }
}

function jalankanCetak() {
    console.log('🖨️ jalankanCetak called');
    const content = generatePreviewText(); // Memanggil fungsi yang sudah diperbaiki
    
    const printWindow = window.open('', '', 'height=600,width=400');
    printWindow.document.write('<html><head><title>Print Nota</title>');
    printWindow.document.write('<style>body { font-family: monospace; white-space: pre; font-size: 12px; padding: 20px; }</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write(content);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    
    // Beri sedikit jeda agar konten ter-render sebelum dialog print muncul
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

function previewStruk() {
    const content = generatePreviewText();
    const container = document.getElementById('previewStruk');
    if (container) {
        // Paksa tampilan menjadi block agar tidak tersembunyi oleh CSS default
        container.style.display = 'block'; 
        container.innerHTML = `<pre style="background:#f8fafc; padding:15px; border:1px solid #e2e8f0; border-radius:8px; font-size:11px; font-family:monospace; margin-top:15px; overflow-x:auto;">${content}</pre>`;
    }
}

function generatePreviewText() {
    const pelanggan = JSON.parse(localStorage.getItem('pos_pelanggan') || 'null');
    const namaPlg = pelanggan?.nama || 'Umum';
    const displayId = transaksiIdAktif || '-';
    const waktu = new Date().toLocaleString('id-ID');
    const isLunas = (transaksiStatus === 'paid');

    let text = `UMKM WONOSUNYO\n`;
    text += `Desa Wonosunyo - Gempol\n`;
    text += `================================\n`;
    text += `Waktu : ${waktu}\n`;
    text += `Nota  : ${displayId}\n`;
    text += `Plg   : ${namaPlg}\n`;
    text += `================================\n\n`;

    let total = 0;
    cart.forEach(i => {
        let harga = typeof i.harga === 'string' ? 
                    parseInt(i.harga.replace(/[^0-9]/g, '')) : parseInt(i.harga);
        let qty = parseInt(i.qty) || 0;
        let sub = qty * (harga || 0);
        total += sub;

        text += `${i.nama}\n`;
        text += `${qty} x ${(harga || 0).toLocaleString('id-ID')} = ${sub.toLocaleString('id-ID')}\n\n`;
    });

    text += `================================\n`;
    text += `TOTAL: Rp ${total.toLocaleString('id-ID')}\n`;
    
    // PERBAIKAN: Cek apakah dataPembayaranTerakhir ada sebelum akses propertinya
    if (isLunas && dataPembayaranTerakhir) {
        text += `BAYAR: Rp ${dataPembayaranTerakhir.bayar.toLocaleString('id-ID')}\n`;
        text += `KEMBALI: Rp ${dataPembayaranTerakhir.kembalian.toLocaleString('id-ID')}\n`;
        text += `\n*** LUNAS ***\n`;
    } else {
        text += `\nBELUM LUNAS (DRAFT)\n`;
    }
    
    text += `================================\n`;
    text += `Terima kasih.\n`;

    return text;
}

function bagikanNota() {
    console.log('📤 bagikanNota called');
    const text = generatePreviewText();
    const encodedText = encodeURIComponent(text);
    const waUrl = `https://wa.me/?text=${encodedText}`;
    window.open(waUrl, '_blank');
}

function handleSimpanEnota() {
    const isLunas = (transaksiStatus === 'paid');
    simpanPDF(isLunas);

    if (isLunas) {
        setTimeout(() => {
            selesaiTanpaCetak();
        }, 2000);
    }
}

function simpanPDF(isLunas = false) {
    console.log('📄 simpanPDF called');
    const pelanggan = JSON.parse(localStorage.getItem('pos_pelanggan') || 'null');
    const namaPelanggan = pelanggan?.nama || 'Umum';
    const displayId = dataPembayaranTerakhir?.no_nota || transaksiIdAktif || '-';
    const waktuFull = new Date().toLocaleString('id-ID');

    let total = 0;
    let itemsHtml = '';

    cart.forEach(i => {
        let hargaMurni = typeof i.harga === 'string' ? 
                        parseInt(i.harga.replace(/[^0-9]/g, '')) : parseInt(i.harga);
        hargaMurni = hargaMurni || 0;

        let qtyMurni = parseInt(i.qty) || 0;
        let sub = qtyMurni * hargaMurni;
        total += sub;

        itemsHtml += `
            <div class="item">
                <div class="nama">${i.nama}</div>
                <div class="row">
                    <span>${qtyMurni} x ${hargaMurni.toLocaleString('id-ID')}</span>
                    <span>${sub.toLocaleString('id-ID')}</span>
                </div>
            </div>`;
    });

    let bayarHtml = '';
    if (isLunas && dataPembayaranTerakhir) {
        bayarHtml = `
            <hr>
            <div class="row"><span>Metode:</span> <span>${dataPembayaranTerakhir.metode.toUpperCase()}</span></div>
            <div class="row"><span>Total:</span> <strong>${total.toLocaleString('id-ID')}</strong></div>
            <div class="row"><span>Bayar:</span> <span>${dataPembayaranTerakhir.bayar.toLocaleString('id-ID')}</span></div>
            <div class="row"><span>Kembali:</span> <span>${dataPembayaranTerakhir.kembalian.toLocaleString('id-ID')}</span></div>
            <div class="total" style="font-size:14px; border:1px solid #000; margin: 10px 0; padding: 5px;">
                <span>*** LUNAS ***</span>
            </div>`;
    } else {
        bayarHtml = `
            <hr>
            <div class="row"><span>Total:</span> <strong>${total.toLocaleString('id-ID')}</strong></div>
            <div class="total">
                <span>BELUM LUNAS</span>
            </div>`;
    }

    const thermalHtml = `
    <div id="thermal" style="width: 58mm; padding: 2mm; background: #fff; font-family: 'Courier New', monospace;">
        <h2 style="text-align: center; margin: 0; font-size: 14px;">UMKM WONOSUNYO</h2>
        <p style="text-align: center; font-size: 10px; margin: 2px 0;">
            Desa Wonosunyo Kec. Gempol<br>Pasuruan, Jawa Timur
        </p>
        <hr style="border: none; border-top: 1px dashed #000;">
        <div style="font-size: 10px;">
            <div>Tgl : ${waktuFull}</div>
            <div>Nota: ${displayId}</div>
            <div>Plg : ${namaPelanggan}</div>
        </div>
        <hr style="border: none; border-top: 1px dashed #000;">
        ${itemsHtml}
        ${bayarHtml}
        <hr style="border: none; border-top: 1px dashed #000;">
        <p style="text-align: center; font-size: 9px; margin: 0;">
            TERIMA KASIH<br>SELAMAT BELANJA KEMBALI
        </p>
    </div>`;

    const container = document.createElement('div');
    container.style.position = 'absolute';
    container.style.left = '-9999px';
    container.innerHTML = thermalHtml;
    document.body.appendChild(container);

    const el = container.querySelector('#thermal');
    const heightMm = el.offsetHeight * 0.264583;

    const opt = {
        margin: 0,
        filename: `Nota-${displayId}.pdf`,
        html2canvas: { scale: 3 },
        jsPDF: {
            unit: 'mm',
            format: [58, heightMm + 5],
            orientation: 'portrait'
        }
    };

    if (typeof html2pdf !== 'undefined') {
        html2pdf().set(opt).from(el).save().then(() => {
            document.body.removeChild(container);
        });
    } else {
        console.error('html2pdf library not loaded!');
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Library PDF tidak dimuat',
            confirmButtonColor: '#0a6b4e'
        });
        document.body.removeChild(container);
    }
}

// 16. Fungsi Quantity Popup
function openQtyPopup(index) {
    if (transaksiStatus === 'paid') return;

    selectedItemIndex = index;
    document.getElementById('popupQty').value = cart[index].qty;
    openPopup('qtyPopup');
}

function closeQtyPopup() {
    selectedItemIndex = null;
    closePopup('qtyPopup');
}

function changePopupQty(delta) {
    const input = document.getElementById('popupQty');
    let val = parseInt(input.value) || 1;
    val += delta;
    if (val < 1) val = 1;
    input.value = val;
}

function saveQty() {
    if (selectedItemIndex === null) return;

    const val = parseInt(document.getElementById('popupQty').value);
    if (isNaN(val) || val < 1) {
        Swal.fire({
            icon: 'warning',
            title: 'Qty Tidak Valid',
            text: 'Masukkan jumlah yang valid',
            confirmButtonColor: '#0a6b4e'
        });
        return;
    }

    cart[selectedItemIndex].qty = val;
    localStorage.setItem('pos_cart', JSON.stringify(cart));
    renderNota();
    closeQtyPopup();
}

// 17. Fungsi Navigasi
function kembaliKeDashboard() {
    console.log('🔙 kembaliKeDashboard called');
    if (transaksiIdAktif && transaksiStatus === 'active') {
        navigator.sendBeacon('ajax/nota_set_draft.php?id=' + transaksiIdAktif);
    }

    localStorage.removeItem('transaksi_id_aktif');
    localStorage.removeItem('pos_cart');
    localStorage.removeItem('pos_pelanggan');

    window.location.href = 'dashboard.php';
}

function kembalikanKeDraft() {
    if (transaksiIdAktif && transaksiStatus === 'active') {
        navigator.sendBeacon('ajax/nota_set_draft.php?id=' + transaksiIdAktif);
    }
}

window.addEventListener('beforeunload', kembalikanKeDraft);

// 18. Fungsi Reset
function resetKasir() {
    localStorage.removeItem('pos_cart');
    localStorage.removeItem('pos_pelanggan');
    localStorage.removeItem('transaksi_id_aktif');
    transaksiIdAktif = null;
    location.reload();
}

console.log('✅ nota.js loaded successfully - ALL FUNCTIONS DEFINED');