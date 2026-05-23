<?php
// pelanggan_list.php - Menampilkan daftar pelanggan aktif

include __DIR__ . '/../../config/database.php';

// Ambil query pencarian
$q = isset($_GET['q']) ? trim($_GET['q']) : '';

// Query untuk mendapatkan pelanggan aktif (deleted_at IS NULL)
$sql = "SELECT id, nama, gender, email, no_telp, alamat, catatan, created_at 
        FROM pelanggan 
        WHERE deleted_at IS NULL";

// Jika ada pencarian, tambahkan filter
if ($q !== '') {
    $q_safe = mysqli_real_escape_string($conn, $q);
    $sql .= " AND (nama LIKE '%{$q_safe}%' 
                   OR email LIKE '%{$q_safe}%' 
                   OR no_telp LIKE '%{$q_safe}%' 
                   OR alamat LIKE '%{$q_safe}%')";
}

// Order by terbaru dulu
$sql .= " ORDER BY created_at DESC LIMIT 50";

$result = mysqli_query($conn, $sql);

// Jika tidak ada data
if (mysqli_num_rows($result) === 0) {
    echo '<div style="text-align: center; padding: 40px 20px; color: #94a3b8;">
            <i class="fas fa-user-slash" style="font-size: 40px; margin-bottom: 10px;"></i>
            <p style="margin: 0;">Belum ada pelanggan aktif</p>
          </div>';
    exit;
}

// Tampilkan list pelanggan
while ($row = mysqli_fetch_assoc($result)) {
    $id = htmlspecialchars($row['id']);
    $nama = htmlspecialchars($row['nama']);
    $gender = htmlspecialchars($row['gender'] ?? '');
    $email = htmlspecialchars($row['email'] ?? '');
    $no_telp = htmlspecialchars($row['no_telp'] ?? '');
    $alamat = htmlspecialchars($row['alamat'] ?? '');
    
    // Icon gender
    $icon = '';
    if ($gender === 'Laki-laki') {
        $icon = '<i class="fas fa-mars" style="color: #3b82f6;"></i>';
    } else if ($gender === 'Perempuan') {
        $icon = '<i class="fas fa-venus" style="color: #ec4899;"></i>';
    } else {
        $icon = '<i class="fas fa-user" style="color: #64748b;"></i>';
    }
    
    // Info tambahan
    $info = [];
    if ($no_telp) $info[] = $no_telp;
    if ($email) $info[] = $email;
    if ($alamat) $info[] = $alamat;
    $info_text = implode(' • ', $info);
    
    echo '<div class="pelanggan-item" onclick="pilihPelanggan(\'' . $id . '\', \'' . addslashes($nama) . '\')">
            <div class="pelanggan-icon">' . $icon . '</div>
            <div class="pelanggan-info">
                <strong class="pelanggan-nama">' . $nama . '</strong>';
    
    if ($info_text) {
        echo '<small class="pelanggan-detail">' . $info_text . '</small>';
    }
    
    echo '    </div>
            <i class="fas fa-chevron-right" style="color: #cbd5e1; font-size: 14px;"></i>
          </div>';
}

mysqli_close($conn);
?>

<style>
/* ========================================
   STYLING LIST PELANGGAN
   ======================================== */

/* Container List */
#pelangganList {
    max-height: 400px;
    overflow-y: auto;
    background: #fff;
    border-radius: 8px;
    margin-top: 10px;
}

/* Item Pelanggan */
.pelanggan-item {
    display: flex;
    align-items: center;
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: all 0.2s ease;
    gap: 12px;
}

.pelanggan-item:hover {
    background: #f8fafc;
    border-left: 3px solid #0a6b4e;
    padding-left: 13px;
}

.pelanggan-item:active {
    background: #e0f2fe;
}

.pelanggan-item:last-child {
    border-bottom: none;
}

/* Icon */
.pelanggan-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

/* Info */
.pelanggan-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
    /* untuk text truncate */
}

.pelanggan-nama {
    font-size: 15px;
    font-weight: 600;
    color: #1e293b;
    display: block;
}

.pelanggan-detail {
    font-size: 12px;
    color: #64748b;
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Search Input */
.search {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.2s;
    background: #fff;
}

.search:focus {
    outline: none;
    border-color: #0a6b4e;
    box-shadow: 0 0 0 3px rgba(10, 107, 78, 0.1);
}

.search::placeholder {
    color: #94a3b8;
}

/* Empty State */
.empty-state-pelanggan {
    text-align: center;
    padding: 60px 20px;
    color: #cbd5e1;
}

.empty-state-pelanggan i {
    font-size: 48px;
    margin-bottom: 16px;
    display: block;
}

.empty-state-pelanggan p {
    margin: 0;
    font-size: 14px;
    color: #64748b;
}

/* Scrollbar Custom */
#pelangganList::-webkit-scrollbar {
    width: 6px;
}

#pelangganList::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 10px;
}

#pelangganList::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}

#pelangganList::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Loading State */
.pelanggan-loading {
    text-align: center;
    padding: 30px;
    color: #64748b;
}

.pelanggan-loading i {
    font-size: 24px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }

    to {
        transform: rotate(360deg);
    }
}

/* Responsive */
@media (max-width: 640px) {
    .pelanggan-item {
        padding: 12px 14px;
    }

    .pelanggan-icon {
        width: 36px;
        height: 36px;
        font-size: 16px;
    }

    .pelanggan-nama {
        font-size: 14px;
    }

    .pelanggan-detail {
        font-size: 11px;
    }
}
</style>