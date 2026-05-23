<?php
// Ambil HANYA jumlah transaksi nota (karena total penjualan sudah dihitung di opening.php)
$qStats = mysqli_query($conn, "
    SELECT COUNT(id) as total_transaksi 
    FROM transaksi 
    WHERE (kasir_id = '$user_id' OR kasir_id IS NULL OR kasir_id = 0)
    AND DATE(tanggal) = '$today' 
    AND status = 'paid'
");
$stats = mysqli_fetch_assoc($qStats);

// Ambil Transaksi Terakhir HARI INI khusus untuk kasir ini
$qRiwayat = mysqli_query($conn, "
    SELECT t.*, p.nama as nama_pelanggan 
    FROM transaksi t 
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id 
    WHERE (t.kasir_id = '$user_id' OR t.kasir_id IS NULL OR t.kasir_id = 0)
    AND DATE(t.tanggal) = '$today'
    AND t.status = 'paid'
    ORDER BY t.tanggal DESC 
    LIMIT 2
");

$nama_depan = htmlspecialchars(explode(' ', $kasir_name)[0]);

// Cek apakah greeting sudah ditampilkan di session ini
$showGreeting = !isset($_SESSION['greeting_shown']);
if ($showGreeting) {
    $_SESSION['greeting_shown'] = true;
}
?>

<!-- Greeting Header (hanya tampil saat pertama login) -->
<?php if ($showGreeting): ?>
<div class="content-header" id="greetingHeader">
    <div class="greeting">
        <p style="color: #64748b; font-size: 14px; margin-bottom: 4px;">Selamat datang kembali,</p>
        <h2 style="font-weight: 800; font-size: 24px; color: #1e293b; margin: 0;">
            <?= $nama_depan ?>! 👋
        </h2>
    </div>
    <button class="btn-close-header" onclick="closeGreeting()">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php endif; ?>

<!-- Warning Banner jika harus tutup kasir dulu -->
<?php if ($harusTutupDulu): ?>
<div class="warning-banner" id="warningBanner">
    <div style="display: flex; align-items: center; gap: 15px;">
        <div style="font-size: 32px;">⚠️</div>
        <div style="flex: 1;">
            <p style="font-weight: 800; font-size: 16px; margin: 0 0 5px 0; color: #92400e;">
                Sesi Kasir Belum Ditutup!
            </p>
            <p style="margin: 0; font-size: 13px; color: #78350f;">
                Anda memiliki sesi kasir dari
                <strong><?= date('d F Y', strtotime($sessionAktif['tanggal_buka'])) ?></strong> yang belum ditutup.
                Silakan tutup kasir terlebih dahulu sebelum memulai sesi baru.
            </p>
        </div>
        <button onclick="showCloseModal()" class="btn-warning-action">
            <i class="fas fa-file-invoice"></i> Rekap & Tutup Sekarang
        </button>
    </div>
</div>
<?php endif; ?>

<style>
.content-header {
    background: white;
    padding: 20px 25px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    margin-bottom: 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    animation: fadeInDown 0.5s ease;
    transition: all 0.4s ease;
}

.warning-banner {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    border: 2px solid #fbbf24;
    padding: 20px;
    border-radius: 16px;
    margin-bottom: 25px;
    animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {

    0%,
    100% {
        box-shadow: 0 0 0 0 rgba(251, 191, 36, 0.4);
    }

    50% {
        box-shadow: 0 0 20px 5px rgba(251, 191, 36, 0.2);
    }
}

.btn-warning-action {
    background: #92400e;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-warning-action:hover {
    background: #78350f;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(146, 64, 14, 0.3);
}

@keyframes fadeInDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.btn-close-header {
    background: #f1f5f9;
    border: none;
    color: #64748b;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: 0.2s;
}

.btn-close-header:hover {
    background: #ffe4e6;
    color: #e11d48;
}

.admin-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 24px;
    margin-bottom: 32px;
}

.stat-card {
    background: #fff;
    padding: 24px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 20px;
    transition: 0.3s;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
}

.stat-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.quick-actions {
    margin-bottom: 32px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
}

.action-btn {
    background: #fff;
    border: 1px solid #e2e8f0;
    padding: 20px;
    border-radius: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: all 0.3s ease;
    text-align: left;
}

.action-btn:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.1);
}

.action-btn .icon-wrapper {
    width: 50px;
    height: 50px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    transition: 0.3s ease;
}

.action-btn.pelanggan:hover {
    border-color: #8b5cf6;
}

.action-btn.pelanggan:hover .icon-wrapper {
    background: #8b5cf6 !important;
    color: white !important;
}

.action-btn.riwayat:hover {
    border-color: #ea580c;
}

.action-btn.riwayat:hover .icon-wrapper {
    background: #ea580c !important;
    color: white !important;
}

.action-btn.rekap:hover {
    border-color: #2563eb;
}

.action-btn.rekap:hover .icon-wrapper {
    background: #2563eb !important;
    color: white !important;
}

.main-cta {
    text-align: center;
    margin-top: 48px;
    padding-bottom: 20px;
}

.btn-cta {
    background: linear-gradient(135deg, #0a6b4e 0%, #16a34a 100%);
    color: white;
    border: none;
    padding: 18px 48px;
    border-radius: 18px;
    font-weight: 800;
    font-size: 16px;
    cursor: pointer;
    box-shadow: 0 12px 24px -6px rgba(10, 107, 78, 0.35);
    display: inline-flex;
    align-items: center;
    gap: 14px;
    transition: 0.3s;
}

.btn-cta:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 32px -8px rgba(10, 107, 78, 0.45);
}

/* Disable button jika harus tutup dulu */
<?php if ($harusTutupDulu): ?>.btn-cta {
    background: linear-gradient(135deg, #b91c1c 0%, #dc2626 100%);
    box-shadow: 0 12px 24px -6px rgba(185, 28, 28, 0.35);
    cursor: pointer;
}

.action-btn {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}

<?php endif;
?>
</style>

<!-- Statistik Cards -->
<div class="admin-stats">
    <div class="stat-card">
        <div class="stat-icon" style="background: #ecfdf5; color: #059669;">
            <i class="fas fa-wallet"></i>
        </div>
        <div>
            <span
                style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">Saldo
                Awal</span>
            <p style="font-size: 20px; font-weight: 800; margin: 0; color: #1e293b;">
                Rp <?= number_format($saldo_awal, 0, ',', '.') ?>
            </p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: #eff6ff; color: #2563eb;">
            <i class="fas fa-chart-line"></i>
        </div>
        <div>
            <span
                style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">Total
                Penjualan</span>
            <p style="font-size: 20px; font-weight: 800; margin: 0; color: #1e293b;">
                Rp <?= number_format($total_penjualan, 0, ',', '.') ?>
            </p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: #fff7ed; color: #ea580c;">
            <i class="fas fa-receipt"></i>
        </div>
        <div>
            <span
                style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; letter-spacing: 1px;">Transaksi</span>
            <p style="font-size: 20px; font-weight: 800; margin: 0; color: #1e293b;">
                <?= $stats['total_transaksi'] ?> Nota
            </p>
        </div>
    </div>
</div>

<!-- Quick Actions (hanya tampil jika sesi aktif DAN tidak harus tutup dulu) -->
<?php if ($isSessionActive && !$harusTutupDulu): ?>
<div class="quick-actions">
    <h3
        style="font-size: 13px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
        <i class="fas fa-bolt" style="color: #fbbf24;"></i> Menu Pintasan
    </h3>
    <div class="actions-grid">
        <!-- Shortcut ke Halaman Pelanggan -->
        <button onclick="window.location.href='opening.php?page=pelanggan'" class="action-btn pelanggan">
            <div class="icon-wrapper" style="background: #f5f3ff; color: #8b5cf6;">
                <i class="fas fa-users"></i>
            </div>
            <div>
                <span style="display:block; font-weight: 800; color: #1e293b; font-size: 15px;">Data Pelanggan</span>
                <span style="display:block; font-size: 12px; color: #64748b; margin-top: 4px;">Kelola
                    member/customer</span>
            </div>
        </button>

        <!-- Shortcut ke Riwayat Harian -->
        <button onclick="window.location.href='opening.php?page=riwayat'" class="action-btn riwayat">
            <div class="icon-wrapper" style="background: #fff7ed; color: #ea580c;">
                <i class="fas fa-history"></i>
            </div>
            <div>
                <span style="display:block; font-weight: 800; color: #1e293b; font-size: 15px;">Riwayat Nota</span>
                <span style="display:block; font-size: 12px; color: #64748b; margin-top: 4px;">Cek penjualan hari
                    ini</span>
            </div>
        </button>

        <!-- Tombol Rekap Kas / Tutup Shift -->
        <button onclick="showCloseModal()" class="action-btn rekap">
            <div class="icon-wrapper" style="background: #eff6ff; color: #2563eb;">
                <i class="fas fa-lock"></i>
            </div>
            <div>
                <span style="display:block; font-weight: 800; color: #1e293b; font-size: 15px;">Tutup Kasir</span>
                <span style="display:block; font-size: 12px; color: #64748b; margin-top: 4px;">Akhiri shift &
                    rekap</span>
            </div>
        </button>
    </div>
</div>
<?php endif; ?>

<!-- Tabel Riwayat Transaksi -->
<div
    style="background: #fff; padding: 28px; border-radius: 24px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h3 style="font-size: 17px; font-weight: 800; color: #1e293b;">Riwayat Penjualan Terakhir</h3>
        <a href="opening.php?page=riwayat"
            style="background: #eff6ff; color: #2563eb; text-decoration: none; padding: 8px 16px; border-radius: 10px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s ease;">
            <span>Lihat Semua</span>
            <i class="fas fa-arrow-right" style="font-size: 10px;"></i>
        </a>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align: left; border-bottom: 2px solid #f1f5f9;">
                    <th
                        style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">
                        Waktu</th>
                    <th
                        style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">
                        No. Nota</th>
                    <th
                        style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">
                        Pelanggan</th>
                    <th
                        style="padding: 14px 12px; font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">
                        Total</th>
                    <th
                        style="padding: 14px 12px; text-align: center; font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">
                        Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($qRiwayat) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($qRiwayat)): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 18px 12px; font-size: 14px; color: #64748b;">
                        <?= date('H:i', strtotime($row['tanggal'])) ?>
                    </td>
                    <td style="padding: 18px 12px; font-size: 14px; font-weight: 700; color: #1e293b;">
                        <?= htmlspecialchars($row['no_nota']) ?>
                    </td>
                    <td style="padding: 18px 12px; font-size: 14px; color: #64748b;">
                        <?= htmlspecialchars($row['nama_pelanggan'] ?? 'Umum') ?>
                    </td>
                    <td style="padding: 18px 12px; font-size: 15px; font-weight: 800; color: #0a6b4e;">
                        Rp <?= number_format($row['total_harga'], 0, ',', '.') ?>
                    </td>
                    <td style="padding: 18px 12px; text-align: center;">
                        <span
                            style="background: #ecfdf5; color: #059669; padding: 6px 14px; border-radius: 10px; font-size: 11px; font-weight: 800; border: 1px solid #d1fae5;">SELESAI</span>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 50px; color: #94a3b8;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; opacity: 0.3;"></i>
                        <p>Belum ada transaksi hari ini.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- CTA Button -->
<div class="main-cta">
    <button onclick="handleModeKasir()" class="btn-cta">
        <i class="fas fa-cart-plus"></i>
        <span><?= $harusTutupDulu ? 'TUTUP KASIR DULU' : ($isSessionActive ? 'MULAI TRANSAKSI BARU' : 'BUKA SESI KASIR') ?></span>
    </button>
</div>

<script>
function closeGreeting() {
    const header = document.getElementById('greetingHeader');
    if (header) {
        header.style.opacity = '0';
        header.style.transform = 'translateY(-10px)';
        setTimeout(() => {
            header.style.display = 'none';
        }, 400);
    }
}

// Auto-hide greeting setelah 8 detik
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        closeGreeting();
    }, 8000);
});
</script>