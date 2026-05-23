<?php
// Pengaturan Pagination
$limit = 9; // Jumlah data per halaman
$page = isset($_GET['pagi']) ? (int)$_GET['pagi'] : 1;
$offset = ($page - 1) * $limit;

// Ambil data pelanggan
$search = $_GET['search'] ?? '';
$whereClause = "WHERE p.deleted_at IS NULL";

if (!empty($search)) {
    $search = mysqli_real_escape_string($conn, $search);
    $whereClause .= " AND (p.nama LIKE '%$search%' 
                        OR p.no_telp LIKE '%$search%' 
                        OR p.email LIKE '%$search%')";
}

// Query hitung total data untuk pagination
$countQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM pelanggan p $whereClause");
$totalData = mysqli_fetch_assoc($countQuery)['total'];
$totalPages = ceil($totalData / $limit);

// Query utama dengan LIMIT dan OFFSET
$qPelanggan = mysqli_query($conn, "
    SELECT p.*, 
           COUNT(t.id) as total_transaksi,
           COALESCE(SUM(t.total_harga), 0) as total_belanja
    FROM pelanggan p
    LEFT JOIN transaksi t ON p.id = t.pelanggan_id AND t.status = 'paid'
    $whereClause
    GROUP BY p.id
    ORDER BY p.created_at DESC
    LIMIT $limit OFFSET $offset
");

$totalPelangganTampil = mysqli_num_rows($qPelanggan);
?>

<style>
.pelanggan-header {
    background: linear-gradient(135deg, #0a6b4e 0%, #16a34a 100%);
    color: white;
    padding: 30px;
    border-radius: 20px;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px -5px rgba(10, 107, 78, 0.3);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.search-bar {
    background: white;
    padding: 20px 25px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    margin-bottom: 24px;
    display: flex;
    gap: 12px;
    align-items: center;
}

.search-input {
    flex: 1;
    padding: 14px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    transition: 0.2s;
}

.search-input:focus {
    outline: none;
    border-color: #0a6b4e;
}

.btn-primary {
    background: #0a6b4e;
    color: white;
    border: none;
    padding: 14px 24px;
    border-radius: 12px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: 0.2s;
}

.btn-primary:hover {
    background: #16a34a;
    transform: translateY(-2px);
}

.pelanggan-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
}

.pelanggan-card {
    background: white;
    padding: 24px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    transition: 0.3s;
    position: relative;
}

.pelanggan-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
}

.pelanggan-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    font-weight: 800;
    color: white;
    margin-bottom: 16px;
}

.pelanggan-name {
    font-size: 17px;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 4px;
}

.pelanggan-info {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin: 16px 0;
    padding: 16px 0;
    border-top: 1px solid #f1f5f9;
    border-bottom: 1px solid #f1f5f9;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    color: #64748b;
}

.info-item i {
    width: 16px;
    color: #94a3b8;
}

.pelanggan-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 16px;
}

.stat-box {
    background: #f8fafc;
    padding: 12px;
    border-radius: 10px;
    text-align: center;
}

.stat-value {
    font-size: 18px;
    font-weight: 800;
    color: #1e293b;
}

.stat-label {
    font-size: 11px;
    color: #94a3b8;
    text-transform: uppercase;
    font-weight: 700;
}

.card-actions {
    display: flex;
    gap: 8px;
    margin-top: 16px;
}

.btn-action {
    flex: 1;
    padding: 10px;
    border: none;
    border-radius: 10px;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    transition: 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.btn-edit {
    background: #eff6ff;
    color: #2563eb;
}

.btn-edit:hover {
    background: #dbeafe;
}

.btn-delete {
    background: #fef2f2;
    color: #dc2626;
}

.btn-delete:hover {
    background: #fee2e2;
}

.gender-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
}

.empty-state {
    text-align: center;
    padding: 80px 20px;
    color: #94a3b8;
}

.empty-state i {
    font-size: 64px;
    opacity: 0.3;
    margin-bottom: 16px;
}

.pagination-container {
    margin-top: 40px;
    display: flex;
    justify-content: center;
    gap: 8px;
    padding-bottom: 50px;
}

.page-link {
    padding: 10px 18px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    color: #64748b;
    text-decoration: none;
    font-weight: 700;
    transition: 0.2s;
}

.page-link:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

.page-link.active {
    background: #0a6b4e;
    color: white;
    border-color: #0a6b4e;
}

.page-link.disabled {
    opacity: 0.5;
    pointer-events: none;
    background: #f8fafc;
}

/* MODAL FIX */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1050;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(4px);
}

.modal-overlay.show {
    display: flex;
    animation: fadeIn 0.2s ease;
}

.modal-box {
    background: white;
    border-radius: 16px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.3s ease;
}

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-body {
    padding: 24px;
    max-height: 80vh;
    overflow-y: auto;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }

    to {
        opacity: 1;
    }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<!-- Header -->
<div class="pelanggan-header">
    <div>
        <h2 style="margin: 0 0 8px 0; font-size: 28px; font-weight: 800;">Data Pelanggan</h2>
        <p style="margin: 0; opacity: 0.9; font-size: 15px;">
            <i class="fas fa-users"></i> Total <?= $totalPelangganTampil ?> pelanggan terdaftar
        </p>
    </div>
    <button onclick="showAddModal()" class="btn-primary">
        <i class="fas fa-user-plus"></i>
        <span>Tambah Pelanggan</span>
    </button>
</div>

<!-- Search Bar -->
<div class="search-bar">
    <i class="fas fa-search" style="color: #94a3b8; font-size: 18px;"></i>
    <input type="text" id="searchInput" class="search-input" placeholder="Cari pelanggan (nama, telepon, email)..."
        value="<?= htmlspecialchars($search) ?>">
    <button onclick="doSearch()" class="btn-primary">
        <i class="fas fa-search"></i> Cari
    </button>
    <?php if(!empty($search)): ?>
    <button onclick="window.location.href='opening.php?page=pelanggan'"
        style="background: #f1f5f9; color: #64748b; border: none; padding: 14px 20px; border-radius: 12px; font-weight: 700; cursor: pointer;">
        <i class="fas fa-times"></i> Reset
    </button>
    <?php endif; ?>
</div>

<!-- Pelanggan Grid -->
<?php if(mysqli_num_rows($qPelanggan) > 0): ?>
<div class="pelanggan-grid">
    <?php 
    $colors = ['#0a6b4e', '#2563eb', '#d97706', '#dc2626', '#7c3aed', '#059669'];
    $index = 0;
    while($p = mysqli_fetch_assoc($qPelanggan)): 
        $color = $colors[$index % count($colors)];
        $initial = strtoupper(substr($p['nama'], 0, 1));
        $index++;
    ?>
    <div class="pelanggan-card">
        <?php if($p['gender']): ?>
        <div class="gender-badge"
            style="background: <?= $p['gender'] == 'Laki-laki' ? '#dbeafe' : '#fce7f3' ?>; color: <?= $p['gender'] == 'Laki-laki' ? '#1e40af' : '#be185d' ?>;">
            <i class="fas fa-<?= $p['gender'] == 'Laki-laki' ? 'mars' : 'venus' ?>"></i>
            <?= $p['gender'] ?>
        </div>
        <?php endif; ?>

        <div class="pelanggan-avatar" style="background: <?= $color ?>;">
            <?= $initial ?>
        </div>

        <div class="pelanggan-name"><?= htmlspecialchars($p['nama']) ?></div>
        <div style="font-size: 12px; color: #94a3b8;">
            Member sejak <?= date('d M Y', strtotime($p['created_at'])) ?>
        </div>

        <div class="pelanggan-info">
            <?php if($p['no_telp']): ?>
            <div class="info-item">
                <i class="fas fa-phone"></i>
                <span><?= htmlspecialchars($p['no_telp']) ?></span>
            </div>
            <?php endif; ?>

            <?php if($p['email']): ?>
            <div class="info-item">
                <i class="fas fa-envelope"></i>
                <span><?= htmlspecialchars($p['email']) ?></span>
            </div>
            <?php endif; ?>

            <?php if($p['alamat']): ?>
            <div class="info-item">
                <i class="fas fa-map-marker-alt"></i>
                <span><?= htmlspecialchars(substr($p['alamat'], 0, 50)) . (strlen($p['alamat']) > 50 ? '...' : '') ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="pelanggan-stats">
            <div class="stat-box">
                <div class="stat-value"><?= $p['total_transaksi'] ?></div>
                <div class="stat-label">Transaksi</div>
            </div>
            <div class="stat-box">
                <div class="stat-value" style="color: #0a6b4e;">Rp <?= number_format($p['total_belanja'] / 1000, 0) ?>K
                </div>
                <div class="stat-label">Total Belanja</div>
            </div>
        </div>

        <div class="card-actions">
            <button onclick="showEditModal(<?= $p['id'] ?>)" class="btn-action btn-edit">
                <i class="fas fa-edit"></i> Edit
            </button>
            <button onclick="deletePelanggan(<?= $p['id'] ?>, '<?= addslashes($p['nama']) ?>')"
                class="btn-action btn-delete">
                <i class="fas fa-trash"></i> Hapus
            </button>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php else: ?>
<div class="empty-state">
    <i class="fas fa-user-slash"></i>
    <h3 style="color: #64748b; font-weight: 700; margin-bottom: 8px;">
        <?= !empty($search) ? 'Tidak ada hasil pencarian' : 'Belum ada pelanggan' ?>
    </h3>
    <p style="color: #94a3b8; margin-bottom: 24px;">
        <?= !empty($search) ? 'Coba kata kunci lain' : 'Mulai tambahkan pelanggan baru' ?>
    </p>
    <?php if(empty($search)): ?>
    <button onclick="showAddModal()" class="btn-primary">
        <i class="fas fa-user-plus"></i> Tambah Pelanggan Pertama
    </button>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="pagination-container">
    <a href="?page=pelanggan&pagi=<?= max(1, $page - 1) ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>"
        class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">
        <i class="fas fa-chevron-left"></i>
    </a>

    <?php
    $start_page = max(1, $page - 2);
    $end_page = min($totalPages, $page + 2);

    for ($i = $start_page; $i <= $end_page; $i++):
    ?>
    <a href="?page=pelanggan&pagi=<?= $i ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>"
        class="page-link <?= $page == $i ? 'active' : '' ?>">
        <?= $i ?>
    </a>
    <?php endfor; ?>

    <a href="?page=pelanggan&pagi=<?= min($totalPages, $page + 1) ?><?= !empty($search) ? '&search='.urlencode($search) : '' ?>"
        class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">
        <i class="fas fa-chevron-right"></i>
    </a>
</div>
<?php endif; ?>


<!-- Modal Tambah/Edit (DI PERBAIKI BUG HTML-NYA) -->
<div class="modal-overlay" id="modalPelanggan">
    <div class="modal-box">
        <div class="modal-header">
            <h2 id="modalTitle" style="font-weight: 800; color: #1e293b; margin: 0;">Tambah Pelanggan</h2>
            <button type="button" onclick="closeModal('modalPelanggan')"
                style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #64748b;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="modal-body">
            <form id="formPelanggan" onsubmit="handleSubmit(event)">
                <input type="hidden" id="pelangganId" name="id">

                <div style="margin-bottom: 20px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                        Nama Lengkap <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="text" name="nama" id="inputNama" required
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; font-weight: 600;"
                        placeholder="Masukkan nama lengkap">
                </div>

                <div style="margin-bottom: 20px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                        Jenis Kelamin
                    </label>
                    <select name="gender" id="inputGender"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; font-weight: 600;">
                        <option value="">Pilih jenis kelamin</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div>
                        <label
                            style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                            No. Telepon
                        </label>
                        <input type="tel" name="no_telp" id="inputTelp"
                            style="width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; font-weight: 600;"
                            placeholder="08xxxxxxxxxx">
                    </div>
                    <div>
                        <label
                            style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                            Email
                        </label>
                        <input type="email" name="email" id="inputEmail"
                            style="width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 15px; font-weight: 600;"
                            placeholder="email@example.com">
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                        Alamat
                    </label>
                    <textarea name="alamat" id="inputAlamat"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 14px; min-height: 80px; resize: vertical;"
                        placeholder="Alamat lengkap (opsional)"></textarea>
                </div>

                <div style="margin-bottom: 20px;">
                    <label
                        style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px; text-transform: uppercase;">
                        Catatan
                    </label>
                    <textarea name="catatan" id="inputCatatan"
                        style="width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 14px; min-height: 60px; resize: vertical;"
                        placeholder="Catatan tambahan (opsional)"></textarea>
                </div>

                <!-- TOMBOL SEKARANG BERADA DI DALAM TAG FORM -->
                <div style="display: flex; gap: 12px;">
                    <button type="button" onclick="closeModal('modalPelanggan')"
                        style="flex: 1; padding: 15px; border: none; border-radius: 12px; background: #f1f5f9; color: #475569; font-weight: 700; cursor: pointer;">
                        Batal
                    </button>
                    <button type="submit"
                        style="flex: 2; padding: 15px; border: none; border-radius: 12px; background: #0a6b4e; color: white; font-weight: 700; cursor: pointer;">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Tutup Modal
function closeModal(id) {
    document.getElementById(id).classList.remove('show');
}

// Search pelanggan (Bisa tekan enter)
function doSearch() {
    const keyword = document.getElementById('searchInput').value;
    window.location.href = `opening.php?page=pelanggan&search=${encodeURIComponent(keyword)}`;
}

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') doSearch();
});

// Show Add Modal
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Pelanggan Baru';
    document.getElementById('formPelanggan').reset();
    document.getElementById('pelangganId').value = '0'; // Set 0 agar di PHP dianggap Insert
    document.getElementById('modalPelanggan').classList.add('show');
}

// Show Edit Modal
async function showEditModal(id) {
    // Pastikan di file ajax/get_pelanggan.php bisa menangkap id ini dan mengeluarkan data pelanggan
    try {
        const response = await fetch(`ajax/get_pelanggan.php?id=${id}`);
        const data = await response.json();

        if (data.success) {
            const p = data.pelanggan;
            document.getElementById('modalTitle').textContent = 'Edit Pelanggan';
            document.getElementById('pelangganId').value = p.id;
            document.getElementById('inputNama').value = p.nama;
            document.getElementById('inputGender').value = p.gender || '';
            document.getElementById('inputTelp').value = p.no_telp || '';
            document.getElementById('inputEmail').value = p.email || '';
            document.getElementById('inputAlamat').value = p.alamat || '';
            document.getElementById('inputCatatan').value = p.catatan || '';
            document.getElementById('modalPelanggan').classList.add('show');
        } else {
            Swal.fire('Error', data.message || 'Gagal memuat data', 'error');
        }
    } catch (err) {
        Swal.fire('Error', 'Terjadi kesalahan saat mengambil data', 'error');
    }
}

// Handle Submit (SIMPAN/UPDATE)
async function handleSubmit(e) {
    e.preventDefault();
    const formData = new FormData(e.target);

    // Mencegah klik ganda
    Swal.fire({
        title: 'Menyimpan...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    try {
        // Tembak ke pelanggan_simpan.php yang kita gunakan di nota.php tadi biar sama
        const response = await fetch('ajax/pelanggan_simpan.php', {
            method: 'POST',
            body: formData
        });
        const res = await response.json();

        if (res.success) {
            Swal.fire('Berhasil!', res.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Gagal', res.message || 'Terjadi kesalahan input', 'error');
        }
    } catch (err) {
        Swal.fire('Error', 'Gagal menyimpan data ke server', 'error');
    }
}

// Delete Pelanggan
async function deletePelanggan(id, nama) {
    const result = await Swal.fire({
        title: 'Hapus Pelanggan?',
        html: `Apakah Anda yakin ingin menghapus <strong>${nama}</strong>?<br><small style="color: #94a3b8;">Riwayat transaksi akan tetap tersimpan.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b'
    });

    if (!result.isConfirmed) return;

    Swal.fire({
        title: 'Menghapus...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    try {
        const response = await fetch('ajax/delete_pelanggan.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: id
            })
        });
        const res = await response.json();

        if (res.success) {
            Swal.fire('Terhapus!', res.message, 'success').then(() => location.reload());
        } else {
            Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
        }
    } catch (err) {
        Swal.fire('Error', 'Gagal menghapus data', 'error');
    }
}
</script>