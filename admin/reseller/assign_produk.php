<?php
session_start();
include '../../config/database.php';
$page = "Assign Produk Reseller";
include '../includes/header.php';
include '../includes/sidebar.php';

$reseller_id = (int)$_GET['id'];

// Ambil data reseller untuk judul
$reseller = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_lengkap FROM reseller WHERE id = $reseller_id"));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Bersihkan data lama agar tidak duplikat saat update
    mysqli_query($conn, "DELETE FROM reseller_produk WHERE reseller_id = $reseller_id");
    
    if (!empty($_POST['produk'])) {
        foreach ($_POST['produk'] as $produk_id) {
            $p_id = (int)$produk_id;
            mysqli_query($conn, "INSERT INTO reseller_produk (reseller_id, produk_id) VALUES ($reseller_id, $p_id)");
        }
    }
    // Menggunakan SweetAlert jika ada, jika tidak alert biasa
    echo "<script>alert('Akses produk berhasil diperbarui!'); window.location.href='daftar_reseller.php';</script>";
}

// Ambil ID produk yang sudah dimiliki reseller ini
$assigned_q = mysqli_query($conn, "SELECT produk_id FROM reseller_produk WHERE reseller_id = $reseller_id");
$assigned_ids = [];
while($row = mysqli_fetch_assoc($assigned_q)) $assigned_ids[] = $row['produk_id'];

// Ambil semua produk yang aktif dan mendukung reseller
$produk_data = mysqli_query($conn, "SELECT id, nama_produk, harga_reseller, foto FROM produk WHERE bisa_reseller = 1 AND is_aktif = 1");
?>

<style>
/* Container & Card */
.card-section {
    background: #fff;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
    border: 1px solid #f1f5f9;
}

/* Header & Search Area */
.assign-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    gap: 20px;
    flex-wrap: wrap;
}

.search-box {
    position: relative;
    flex: 1;
    max-width: 400px;
}

.search-box input {
    width: 100%;
    padding: 12px 15px 12px 45px;
    border-radius: 12px;
    border: 2px solid #e2e8f0;
    font-size: 14px;
    transition: all 0.3s;
}

.search-box input:focus {
    border-color: #0a6b4e;
    outline: none;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

.search-box i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
}

/* Table Design */
.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table thead th {
    background: #f8fafc;
    padding: 15px;
    text-align: left;
    font-size: 12px;
    text-transform: uppercase;
    color: #64748b;
    font-weight: 700;
    border-bottom: 2px solid #edf2f7;
}

.product-table tbody td {
    padding: 15px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

.product-table tr:hover {
    background: #f0fdf4;
}

/* Checkbox Styling */
.custom-checkbox {
    width: 22px;
    height: 22px;
    accent-color: #0a6b4e;
    cursor: pointer;
}

/* Buttons */
.action-footer {
    position: sticky;
    bottom: 0;
    background: #fff;
    padding: 20px 0;
    margin-top: 20px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    justify-content: flex-end;
}

.btn-primary {
    background: #0a6b4e;
    color: #fff;
    padding: 12px 30px;
    border-radius: 12px;
    border: none;
    font-weight: 700;
    cursor: pointer;
    transition: 0.3s;
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-primary:hover {
    background: #08563f;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(10, 107, 78, 0.3);
}

.btn-back {
    background: #f1f5f9;
    color: #475569;
    padding: 12px 25px;
    border-radius: 12px;
    font-weight: 700;
    text-decoration: none;
}

.select-all-btn {
    background: #e2e8f0;
    border: none;
    padding: 8px 15px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    color: #475569;
}
</style>

<div class="content">
    <div class="card-section">
        <div class="assign-header">
            <div class="title-area">
                <h2 style="margin:0; font-size: 1.4rem;"><i class="fas fa-plus-circle"
                        style="color: #0a6b4e; margin-right: 10px;"></i>Akses Produk</h2>
                <p style="margin: 5px 0 0; color: #64748b;">Berikan izin jual kepada:
                    <strong><?= htmlspecialchars($reseller['nama_lengkap']) ?></strong></p>
            </div>

            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="productSearch" placeholder="Cari nama produk...">
            </div>
        </div>

        <form method="POST" id="assignForm">
            <div style="margin-bottom: 15px; display: flex; justify-content: flex-end;">
                <button type="button" class="select-all-btn" id="selectAll">
                    <i class="fas fa-check-double"></i> Pilih Semua Produk
                </button>
            </div>

            <table class="product-table" id="tableProduk">
                <thead>
                    <tr>
                        <th width="50">Pilih</th>
                        <th width="80">Foto</th>
                        <th>Nama Produk</th>
                        <th>Harga Reseller</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($p = mysqli_fetch_assoc($produk_data)): ?>
                    <tr class="product-row">
                        <td style="text-align: center;">
                            <input type="checkbox" name="produk[]" value="<?= $p['id'] ?>" class="custom-checkbox"
                                <?= in_array($p['id'], $assigned_ids) ? 'checked' : '' ?>>
                        </td>
                        <td>
                            <img src="../../assets/img/<?= $p['foto'] ?>"
                                style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid #eee;">
                        </td>
                        <td class="prod-name"><strong><?= htmlspecialchars($p['nama_produk']) ?></strong></td>
                        <td><span style="color: #0a6b4e; font-weight: 700;">Rp
                                <?= number_format($p['harga_reseller'], 0, ',', '.') ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="action-footer">
                <a href="daftar_reseller.php" class="btn-back">Batal</a>
                <button type="submit" class="btn-primary" style="margin-left:15px;">
                    <i class="fas fa-save"></i> Simpan Akses Produk
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// --- FITUR LIVE SEARCH ---
document.getElementById('productSearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#tableProduk tbody tr');

    rows.forEach(row => {
        let name = row.querySelector('.prod-name').textContent.toLowerCase();
        if (name.includes(filter)) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
});

// --- FITUR SELECT ALL ---
let selectAllBtn = document.getElementById('selectAll');
let isAllSelected = false;

selectAllBtn.addEventListener('click', function() {
    let checkboxes = document.querySelectorAll('.custom-checkbox');
    isAllSelected = !isAllSelected;

    checkboxes.forEach(cb => {
        // Hanya tandai checkbox yang terlihat (tidak ter-filter search)
        if (cb.closest('tr').style.display !== "none") {
            cb.checked = isAllSelected;
        }
    });

    this.innerHTML = isAllSelected ?
        '<i class="fas fa-times"></i> Batalkan Semua' :
        '<i class="fas fa-check-double"></i> Pilih Semua Produk';
    this.style.background = isAllSelected ? '#fee2e2' : '#e2e8f0';
    this.style.color = isAllSelected ? '#991b1b' : '#475569';
});
</script>