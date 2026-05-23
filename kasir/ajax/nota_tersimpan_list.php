<?php
include __DIR__ . '/../../config/database.php';

// Query dengan logika grup waktu (Hari Ini, Kemarin, dsb)
$query = mysqli_query($conn, "
    SELECT 
        t.id AS transaksi_id, 
        t.nama_nota, 
        p.nama AS nama_pelanggan, 
        SUM(td.qty) AS total_item, 
        t.total_harga,
        TIME_FORMAT(t.created_at, '%H:%i') as waktu,
        CASE 
            WHEN DATE(t.created_at) = CURDATE() THEN 'Hari Ini'
            WHEN DATE(t.created_at) = SUBDATE(CURDATE(),1) THEN 'Kemarin'
            WHEN YEARWEEK(t.created_at, 1) = YEARWEEK(CURDATE(), 1) THEN 'Minggu Ini'
            ELSE 'Lebih Lama'
        END as grup_waktu
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
    LEFT JOIN transaksi_detail td ON td.transaksi_id = t.id
    WHERE t.status = 'draft'
    GROUP BY t.id
    ORDER BY t.created_at DESC
");

echo '<div class="draft-list-wrapper">'; // Bungkus utama untuk CSS flexbox

if(mysqli_num_rows($query) == 0) {
    echo '<div class="empty-draft">
            <i class="fas fa-folder-open"></i>
            <p>Tidak ada nota tersimpan</p>
          </div>';
} else {
    $current_group = "";
    while($row = mysqli_fetch_assoc($query)) {
        
        // Tampilkan label grup jika berbeda
        if($current_group !== $row['grup_waktu']) {
            $current_group = $row['grup_waktu'];
            // Styling inline untuk label grup agar rapi
            echo '<div style="font-size: 12px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-top: 15px; margin-bottom: 5px; padding-left: 5px;">' . $current_group . '</div>';
        }

        $nama_display = $row['nama_pelanggan'] ?: ($row['nama_nota'] ?: 'Pelanggan Umum');
        ?>

<!-- Card Item Draft -->
<div class="draft-item" onclick="lanjutkanDraft(<?= $row['transaksi_id'] ?>)">
    <div class="draft-info">
        <div class="draft-icon"><i class="fas fa-file-invoice"></i></div>
        <div class="draft-details">
            <div class="draft-title"><?= htmlspecialchars($nama_display) ?></div>
            <div class="draft-meta">
                <span><i class="far fa-clock"></i> <?= $row['waktu'] ?> WIB</span>
                <span><i class="fas fa-box"></i> <?= (int)$row['total_item'] ?> Item</span>
            </div>
        </div>
    </div>

    <div class="draft-actions">
        <div class="draft-price">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></div>
        <!-- Tombol Hapus: Menggunakan event.stopPropagation() via JS agar tidak memicu klik lanjutkanDraft -->
        <button class="btn-delete-draft" onclick="hapusDraft(<?= $row['transaksi_id'] ?>, event)" title="Hapus Draft">
            <i class="fas fa-trash"></i>
        </button>
    </div>
</div>

<?php
    }
}
echo '</div>'; // Tutup bungkus utama
?>