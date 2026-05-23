<?php
// Filter Default: Hari Ini
$filter_dari   = $_GET['dari'] ?? date('Y-m-d');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-d');

// Base Where Clause untuk Laporan
$whereClause = "kasir_id = '$user_id' AND DATE(created_at) BETWEEN '$filter_dari' AND '$filter_sampai'";

// Cek apakah filter aktif (Bukan hari ini)
$isFiltered = ($filter_dari != date('Y-m-d') || $filter_sampai != date('Y-m-d'));

// 1. Query data laporan lengkap
$qLaporan = mysqli_query($conn, "
    SELECT 
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as total_transaksi,
        COALESCE(SUM(CASE WHEN status = 'paid' THEN total_harga ELSE 0 END), 0) as total_penjualan,
        -- Hitung jumlah transaksi per metode
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'cash' THEN 1 END) as transaksi_cash,
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'qris' THEN 1 END) as transaksi_qris,
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'transfer' THEN 1 END) as transaksi_transfer,
        -- Hitung nominal per metode
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'cash' THEN total_harga ELSE 0 END), 0) as nominal_cash,
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'qris' THEN total_harga ELSE 0 END), 0) as nominal_qris,
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'transfer' THEN total_harga ELSE 0 END), 0) as nominal_transfer
    FROM transaksi 
    WHERE $whereClause
");
$laporan = mysqli_fetch_assoc($qLaporan);

// 2. Query untuk menghitung margin admin (keuntungan website) dan total untuk Tenant
$qMargin = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(td.subtotal - (td.qty * p.harga_asli)), 0) as total_margin_admin,
        COALESCE(SUM(td.qty * p.harga_asli), 0) as total_untuk_tenant
    FROM transaksi t
    INNER JOIN transaksi_detail td ON t.id = td.transaksi_id
    INNER JOIN produk p ON td.produk_id = p.id
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
");
$marginData = mysqli_fetch_assoc($qMargin);

// 3. Query detail per Tenant
$qPerTenant = mysqli_query($conn, "
    SELECT 
        tnt.id,
        tnt.nama_toko,
        tnt.nama_pemilik,
        COUNT(DISTINCT t.id) as jumlah_transaksi,
        SUM(td.qty) as total_qty_produk,
        COALESCE(SUM(td.qty * p.harga_asli), 0) as total_pendapatan_tenant,
        COALESCE(SUM(td.subtotal - (td.qty * p.harga_asli)), 0) as margin_admin_dari_tenant
    FROM transaksi t
    INNER JOIN transaksi_detail td ON t.id = td.transaksi_id
    INNER JOIN produk p ON td.produk_id = p.id
    -- Asumsi kolom di tabel produk adalah tenant_id. Jika masih umkm_id, ubah jadi p.umkm_id
    INNER JOIN tenant tnt ON p.tenant_id = tnt.id 
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
    GROUP BY tnt.id, tnt.nama_toko, tnt.nama_pemilik
    ORDER BY total_pendapatan_tenant DESC
");

// 4. Query produk terlaris
$qTerlaris = mysqli_query($conn, "
    SELECT 
        td.nama_produk,
        SUM(td.qty) as total_qty,
        SUM(td.subtotal) as total_nominal
    FROM transaksi_detail td
    INNER JOIN transaksi t ON td.transaksi_id = t.id
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
    GROUP BY td.nama_produk
    ORDER BY total_qty DESC
    LIMIT 5
");

// 5. Query kas manual
$qKas = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(CASE WHEN jenis = 'masuk' AND sumber = 'manual' THEN jumlah ELSE 0 END), 0) as kas_masuk_manual,
        COALESCE(SUM(CASE WHEN jenis = 'keluar' AND sumber = 'manual' THEN jumlah ELSE 0 END), 0) as kas_keluar_manual
    FROM kas
    WHERE DATE(tanggal) BETWEEN '$filter_dari' AND '$filter_sampai'
");
$kasData = mysqli_fetch_assoc($qKas);

// 6. Query sesi kasir
$qSesi = mysqli_query($conn, "
    SELECT * FROM kasir_session 
    WHERE user_id = '$user_id' 
    AND DATE(tanggal_buka) BETWEEN '$filter_dari' AND '$filter_sampai'
    ORDER BY tanggal_buka DESC 
    LIMIT 1
");
$sesi = mysqli_fetch_assoc($qSesi);

// Kalkulasi Saldo
$saldo_awal = $sesi['saldo_awal'] ?? 0;
$saldo_akhir_sistem = $saldo_awal + $laporan['total_penjualan'] + ($kasData['kas_masuk_manual'] ?? 0) - ($kasData['kas_keluar_manual'] ?? 0); 
?>

<style>
/* CSS Utama Laporan */
.report-header {
    background: linear-gradient(135deg, #0a6b4e 0%, #16a34a 100%);
    color: white;
    padding: 30px;
    border-radius: 20px;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px -5px rgba(10, 107, 78, 0.3);
}

.report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.report-card {
    background: white;
    padding: 24px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    transition: 0.3s;
}

.report-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
}

.report-label {
    font-size: 11px;
    color: #94a3b8;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 1px;
    margin-bottom: 8px;
}

.report-value {
    font-size: 24px;
    font-weight: 800;
    color: #1e293b;
}

.report-section {
    background: white;
    padding: 28px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    margin-bottom: 24px;
}

.section-title {
    font-size: 16px;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Buttons Header */
.btn-print {
    background: white;
    color: #0a6b4e;
    border: 1px solid #e2e8f0;
    padding: 12px 16px;
    border-radius: 12px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: 0.2s;
    font-size: 13px;
}

.btn-print:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}

.btn-filter-active {
    background: #eff6ff;
    color: #1d4ed8;
    border-color: #bfdbfe;
}

.btn-reset {
    background: #fef2f2;
    color: #dc2626;
    border-color: #fecaca;
}

.btn-reset:hover {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #b91c1c;
}

/* Ringkasan Kas & Highlight */
.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid #f1f5f9;
}

.summary-row:last-child {
    border-bottom: none;
    padding-top: 16px;
    margin-top: 8px;
    border-top: 2px dashed #e2e8f0;
}

.highlight-card {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    border: 2px solid #fbbf24;
    padding: 24px;
    border-radius: 16px;
    margin-bottom: 24px;
}

.tenant-card {
    background: #f8fafc;
    padding: 16px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    margin-bottom: 12px;
    transition: 0.2s;
}

.tenant-card:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

/* Modal Terpusat */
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
    max-width: 450px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.3s ease;
    overflow: hidden;
    display: flex;
    flex-direction: column;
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
    overflow-y: auto;
}

.btn-quick-filter {
    padding: 12px 10px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    text-align: center;
    color: #64748b;
    transition: 0.2s;
}

.btn-quick-filter:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    color: #2563eb;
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

@media print {

    .sidebar,
    .admin-header,
    .btn-print,
    .no-print,
    .btn-reset {
        display: none !important;
    }

    .content {
        margin: 0;
        padding: 20px;
    }
}
</style>

<!-- Report Header -->
<div class="report-header">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
        <div>
            <h2 style="margin: 0 0 8px 0; font-size: 28px; font-weight: 800;">Laporan Penjualan</h2>
            <p style="margin: 0; opacity: 0.9; font-size: 15px;">
                <i class="fas fa-calendar-alt"></i>
                <?= date('d M Y', strtotime($filter_dari)) ?> — <?= date('d M Y', strtotime($filter_sampai)) ?>
            </p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;" class="no-print">
            <button onclick="downloadExcelLaporan()" class="btn-print"
                style="background: #16a34a; color: white; border-color: #16a34a;">
                <i class="fas fa-file-excel"></i> Export
            </button>

            <!-- Tombol Reset Filter jika aktif -->
            <?php if ($isFiltered): ?>
            <button onclick="resetFilterLaporan()" class="btn-print btn-reset" title="Kembali ke Hari Ini">
                <i class="fas fa-times-circle"></i> Reset
            </button>
            <?php endif; ?>

            <button onclick="openModal('modalFilterLaporan')"
                class="btn-print <?= $isFiltered ? 'btn-filter-active' : '' ?>">
                <i class="fas fa-sliders-h"></i> Filter
                <?= $isFiltered ? '<span style="background:#3b82f6;color:white;padding:2px 6px;border-radius:6px;font-size:11px;">Aktif</span>' : '' ?>
            </button>
        </div>
    </div>
</div>

<!-- Modal Filter -->
<div class="modal-overlay" id="modalFilterLaporan">
    <div class="modal-box">
        <div class="modal-header">
            <h3 style="margin: 0; font-weight: 800; color: #1e293b;">Filter Periode</h3>
            <button onclick="closeModal('modalFilterLaporan')"
                style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #64748b; transition: 0.2s;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="modal-body">
            <label
                style="font-size: 11px; font-weight: 700; color: #94a3b8; margin-bottom: 6px; display: block; text-transform: uppercase;">Pilih
                Waktu Cepat</label>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 24px;">
                <button class="btn-quick-filter" onclick="setQuickDateLaporan('today')">Hari Ini</button>
                <button class="btn-quick-filter" onclick="setQuickDateLaporan('week')">7 Hari</button>
                <button class="btn-quick-filter" onclick="setQuickDateLaporan('month')">30 Hari</button>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 30px;">
                <div>
                    <label
                        style="display:block; font-size: 12px; font-weight: 700; color:#475569; margin-bottom: 8px; text-transform:uppercase;">Dari
                        Tanggal</label>
                    <input type="date" id="popDari" value="<?= $filter_dari ?>"
                        style="width:100%; padding:14px; border-radius:12px; border:2px solid #e2e8f0; font-weight:600; outline:none;">
                </div>
                <div>
                    <label
                        style="display:block; font-size: 12px; font-weight: 700; color:#475569; margin-bottom: 8px; text-transform:uppercase;">Sampai
                        Tanggal</label>
                    <input type="date" id="popSampai" value="<?= $filter_sampai ?>"
                        style="width:100%; padding:14px; border-radius:12px; border:2px solid #e2e8f0; font-weight:600; outline:none;">
                </div>
            </div>

            <button onclick="applyPopFilterLaporan()"
                style="width: 100%; justify-content: center; padding: 16px; background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%); color: white; border: none; border-radius: 12px; font-weight: 800; font-size: 15px; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-check-circle"></i> TERAPKAN FILTER
            </button>
        </div>
    </div>
</div>

<!-- RINGKASAN PENGHASILAN (HIGHLIGHT) -->
<div class="highlight-card">
    <h3
        style="margin: 0 0 20px 0; font-size: 18px; font-weight: 800; color: #92400e; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-chart-line"></i>
        Ringkasan Penghasilan <?= $isFiltered ? 'Periode Terpilih' : 'Hari Ini' ?>
    </h3>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
        <!-- Total Penghasilan Keseluruhan -->
        <div style="background: white; padding: 16px; border-radius: 12px; border: 2px solid #fbbf24;">
            <div
                style="font-size: 11px; color: #92400e; font-weight: 700; margin-bottom: 6px; text-transform: uppercase;">
                💰 TOTAL PENGHASILAN
            </div>
            <div style="font-size: 24px; font-weight: 900; color: #92400e;">
                Rp <?= number_format($laporan['total_penjualan'], 0, ',', '.') ?>
            </div>
            <div style="font-size: 11px; color: #78716c; margin-top: 4px; font-weight: 600;">
                Dari <?= $laporan['total_transaksi'] ?> transaksi
            </div>
        </div>

        <!-- Keuntungan Website (Margin Admin) -->
        <div style="background: white; padding: 16px; border-radius: 12px; border: 2px solid #10b981;">
            <div
                style="font-size: 11px; color: #065f46; font-weight: 700; margin-bottom: 6px; text-transform: uppercase;">
                💵 KEUNTUNGAN WEBSITE
            </div>
            <div style="font-size: 24px; font-weight: 900; color: #059669;">
                Rp <?= number_format($marginData['total_margin_admin'], 0, ',', '.') ?>
            </div>
            <div style="font-size: 11px; color: #78716c; margin-top: 4px; font-weight: 600;">
                Margin dari penjualan
            </div>
        </div>

        <!-- Total untuk Tenant -->
        <div style="background: white; padding: 16px; border-radius: 12px; border: 2px solid #3b82f6;">
            <div
                style="font-size: 11px; color: #1e3a8a; font-weight: 700; margin-bottom: 6px; text-transform: uppercase;">
                🏪 TOTAL UNTUK TENANT
            </div>
            <div style="font-size: 24px; font-weight: 900; color: #2563eb;">
                Rp <?= number_format($marginData['total_untuk_tenant'], 0, ',', '.') ?>
            </div>
            <div style="font-size: 11px; color: #78716c; margin-top: 4px; font-weight: 600;">
                Harga asli produk
            </div>
        </div>
    </div>

    <!-- Penjelasan Singkat -->
    <div
        style="background: white; padding: 14px 16px; border-radius: 10px; margin-top: 16px; border: 1px dashed #d97706;">
        <div style="font-size: 13px; color: #78716c; line-height: 1.6;">
            <strong style="color: #92400e;">Info:</strong>
            Total Penghasilan = Keuntungan Website + Total untuk Tenant
            <em style="font-weight:700; color:#1e293b;">(Rp
                <?= number_format($marginData['total_margin_admin'] + $marginData['total_untuk_tenant'], 0, ',', '.') ?>)</em>
        </div>
    </div>
</div>

<!-- DETAIL PER TENANT -->
<div class="report-section">
    <h3 class="section-title">
        <i class="fas fa-store" style="color: #3b82f6;"></i>
        Detail Penghasilan Per Tenant
    </h3>

    <?php if(mysqli_num_rows($qPerTenant) > 0): ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px;">
        <?php while($tenant = mysqli_fetch_assoc($qPerTenant)): ?>
        <div class="tenant-card">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 16px;">
                <div>
                    <h4 style="margin: 0 0 4px 0; font-size: 16px; font-weight: 800; color: #1e293b;">
                        <?= htmlspecialchars($tenant['nama_toko']) ?>
                    </h4>
                    <p style="margin: 0; font-size: 13px; color: #64748b; font-weight: 600;">
                        <i class="fas fa-user" style="margin-right: 4px;"></i>
                        <?= htmlspecialchars($tenant['nama_pemilik']) ?>
                    </p>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 20px; font-weight: 900; color: #2563eb;">
                        Rp <?= number_format($tenant['total_pendapatan_tenant'], 0, ',', '.') ?>
                    </div>
                    <div style="font-size: 11px; font-weight:700; text-transform:uppercase; color: #64748b;">
                        Porsi Tenant
                    </div>
                </div>
            </div>

            <div
                style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; padding-top: 16px; border-top: 1px solid #e2e8f0;">
                <div>
                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Transaksi
                    </div>
                    <div style="font-size: 16px; font-weight: 800; color: #1e293b;"><?= $tenant['jumlah_transaksi'] ?>x
                    </div>
                </div>
                <div>
                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Terjual
                    </div>
                    <div style="font-size: 16px; font-weight: 800; color: #1e293b;"><?= $tenant['total_qty_produk'] ?>
                        pcs</div>
                </div>
                <div>
                    <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Porsi
                        Admin</div>
                    <div style="font-size: 16px; font-weight: 800; color: #059669;">
                        Rp <?= number_format($tenant['margin_admin_dari_tenant'], 0, ',', '.') ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div style="text-align: center; padding: 40px; color: #94a3b8;">
        <i class="fas fa-store-slash" style="font-size: 48px; opacity: 0.3; margin-bottom: 12px;"></i>
        <p style="margin: 0; font-size: 14px; font-weight:600;">Belum ada transaksi dari Tenant pada periode ini.</p>
    </div>
    <?php endif; ?>
</div>

<!-- Metrik Utama -->
<div class="report-grid">
    <div class="report-card">
        <div class="report-label">Total Transaksi Selesai</div>
        <div class="report-value"><?= $laporan['total_transaksi'] ?></div>
    </div>

    <div class="report-card">
        <div class="report-label">Total Pendapatan Kotor</div>
        <div class="report-value" style="color: #0a6b4e;">
            Rp <?= number_format($laporan['total_penjualan'], 0, ',', '.') ?>
        </div>
    </div>

    <div class="report-card">
        <div class="report-label">Rata-rata Transaksi</div>
        <div class="report-value" style="color: #2563eb;">
            Rp
            <?= $laporan['total_transaksi'] > 0 ? number_format($laporan['total_penjualan'] / $laporan['total_transaksi'], 0, ',', '.') : '0' ?>
        </div>
    </div>
</div>

<!-- Breakdown Metode Pembayaran & Produk Terlaris -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 24px;">
    <!-- Metode Pembayaran -->
    <div class="report-section" style="margin-bottom: 0;">
        <h3 class="section-title">
            <i class="fas fa-wallet" style="color: #8b5cf6;"></i> Metode Pembayaran
        </h3>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <div
                style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div
                        style="width: 40px; height: 40px; background: #ecfdf5; color: #059669; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div>
                        <div style="font-weight: 800; color: #1e293b; font-size: 14px;">Tunai (CASH)</div>
                        <div style="font-size: 12px; color: #64748b; font-weight: 600;">
                            <?= $laporan['transaksi_cash'] ?> transaksi</div>
                    </div>
                </div>
                <div style="font-size: 16px; font-weight: 800; color: #059669;">Rp
                    <?= number_format($laporan['nominal_cash'], 0, ',', '.') ?></div>
            </div>

            <div
                style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div
                        style="width: 40px; height: 40px; background: #f3e8ff; color: #8b5cf6; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <div>
                        <div style="font-weight: 800; color: #1e293b; font-size: 14px;">QRIS</div>
                        <div style="font-size: 12px; color: #64748b; font-weight: 600;">
                            <?= $laporan['transaksi_qris'] ?> transaksi</div>
                    </div>
                </div>
                <div style="font-size: 16px; font-weight: 800; color: #8b5cf6;">Rp
                    <?= number_format($laporan['nominal_qris'], 0, ',', '.') ?></div>
            </div>

            <div
                style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div
                        style="width: 40px; height: 40px; background: #fef3c7; color: #d97706; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                        <i class="fas fa-university"></i>
                    </div>
                    <div>
                        <div style="font-weight: 800; color: #1e293b; font-size: 14px;">TRANSFER</div>
                        <div style="font-size: 12px; color: #64748b; font-weight: 600;">
                            <?= $laporan['transaksi_transfer'] ?> transaksi</div>
                    </div>
                </div>
                <div style="font-size: 16px; font-weight: 800; color: #d97706;">Rp
                    <?= number_format($laporan['nominal_transfer'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>

    <!-- Produk Terlaris -->
    <div class="report-section" style="margin-bottom: 0;">
        <h3 class="section-title">
            <i class="fas fa-fire" style="color: #ef4444;"></i> Top 5 Paling Laris
        </h3>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <th
                        style="padding: 12px; text-align: left; font-size: 11px; color: #64748b; font-weight: 800; text-transform: uppercase;">
                        No</th>
                    <th
                        style="padding: 12px; text-align: left; font-size: 11px; color: #64748b; font-weight: 800; text-transform: uppercase;">
                        Nama Produk</th>
                    <th
                        style="padding: 12px; text-align: center; font-size: 11px; color: #64748b; font-weight: 800; text-transform: uppercase;">
                        Terjual</th>
                    <th
                        style="padding: 12px; text-align: right; font-size: 11px; color: #64748b; font-weight: 800; text-transform: uppercase;">
                        Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($qTerlaris) > 0): 
                    $no = 1;
                    while($prod = mysqli_fetch_assoc($qTerlaris)): ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 14px 12px; font-weight: 700; color: #94a3b8;"><?= $no++ ?></td>
                    <td style="padding: 14px 12px; font-weight: 700; color: #1e293b; font-size:13px;">
                        <?= htmlspecialchars($prod['nama_produk']) ?></td>
                    <td style="padding: 14px 12px; text-align: center; font-weight: 800; color: #2563eb;">
                        <?= $prod['total_qty'] ?> pcs</td>
                    <td style="padding: 14px 12px; text-align: right; font-weight: 800; color: #0a6b4e;">Rp
                        <?= number_format($prod['total_nominal'], 0, ',', '.') ?></td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 40px; color: #94a3b8;">
                        <i class="fas fa-box-open"
                            style="font-size: 40px; opacity: 0.3; margin-bottom: 8px; display:block;"></i>
                        <p style="margin:0; font-weight:600; font-size:14px;">Belum ada data terjual</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Ringkasan Kas -->
<?php if($sesi): ?>
<div class="report-section" style="margin-top: 24px;">
    <h3 class="section-title">
        <i class="fas fa-calculator" style="color: #059669;"></i>
        Ringkasan Arus Kas Laci
    </h3>

    <div style="background: #f8fafc; padding: 24px; border-radius: 16px; border: 1px solid #e2e8f0;">
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Modal / Saldo Awal</span>
            <span style="font-weight: 800; color: #1e293b;">Rp
                <?= number_format($sesi['saldo_awal'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Total Penjualan Masuk</span>
            <span style="font-weight: 700; color: #059669;">+ Rp
                <?= number_format($laporan['total_penjualan'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Kas Masuk Tambahan</span>
            <span style="font-weight: 700; color: #059669;">+ Rp
                <?= number_format($kasData['kas_masuk_manual'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Kas Keluar / Pengeluaran</span>
            <span style="font-weight: 700; color: #dc2626;">- Rp
                <?= number_format($kasData['kas_keluar_manual'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row"
            style="background: #eff6ff; padding: 16px; border-radius: 12px; margin-top: 16px; border: 1px solid #bfdbfe;">
            <span style="font-weight: 800; color: #1e293b; font-size: 16px;">ESTIMASI SALDO AKHIR SISTEM</span>
            <span style="font-weight: 900; color: #2563eb; font-size: 20px;">Rp
                <?= number_format($saldo_akhir_sistem, 0, ',', '.') ?></span>
        </div>

        <?php if($sesi['status'] == 'tutup'): ?>
        <div style="margin-top: 24px; padding-top: 20px; border-top: 2px dashed #cbd5e1;">
            <div class="summary-row" style="border: none; padding: 8px 0;">
                <span style="color: #475569; font-weight: 700; font-size: 15px;">Uang Fisik Dihitung (Aktual)</span>
                <span style="font-weight: 800; color: #1e293b; font-size: 16px;">Rp
                    <?= number_format($sesi['total_uang_fisik'], 0, ',', '.') ?></span>
            </div>
            <div class="summary-row" style="border: none; padding: 8px 0;">
                <span
                    style="font-weight: 800; color: <?= $sesi['selisih'] == 0 ? '#059669' : '#dc2626' ?>; font-size: 15px;">Selisih
                    Laci</span>
                <span
                    style="font-weight: 900; color: <?= $sesi['selisih'] == 0 ? '#059669' : '#dc2626' ?>; font-size: 18px; background: <?= $sesi['selisih'] == 0 ? '#d1fae5' : '#fee2e2' ?>; padding: 4px 12px; border-radius: 8px;">
                    Rp <?= number_format(abs($sesi['selisih']), 0, ',', '.') ?>
                    <?= $sesi['selisih'] > 0 ? '(Uang Lebih)' : ($sesi['selisih'] < 0 ? '(Uang Kurang)' : '(Sesuai)') ?>
                </span>
            </div>

            <?php if($sesi['alasan_selisih']): ?>
            <div
                style="background: #fef2f2; padding: 16px; border-radius: 12px; margin-top: 16px; border: 1px solid #fecaca;">
                <strong style="color: #dc2626; font-size: 12px; text-transform:uppercase;">Keterangan Selisih:</strong>
                <p style="color: #991b1b; margin: 4px 0 0 0; font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($sesi['alasan_selisih']) ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div
            style="background: #fffbeb; padding: 16px; border-radius: 12px; margin-top: 20px; text-align: center; border: 1px solid #fde68a;">
            <i class="fas fa-clock" style="color: #d97706; font-size:24px; margin-bottom:8px; display:block;"></i>
            <span style="color: #92400e; font-weight: 700; font-size: 14px;">Sesi kasir saat ini masih berjalan (belum
                ditutup)</span>
            <p style="color: #b45309; font-size: 12px; margin: 4px 0 0 0;">Perhitungan selisih laci akan muncul setelah
                Anda menutup sesi penjualan.</p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Footer Laporan -->
<div style="text-align: center; padding: 30px; color: #94a3b8; font-size: 13px; font-weight: 600;">
    <p style="margin:0;">Laporan dicetak pada <?= date('d M Y, H:i') ?> oleh <strong
            style="color:#64748b;"><?= htmlspecialchars($kasir_name) ?></strong></p>
    <p style="margin-top: 6px;">POS ENCAFE - Sistem Kasir Terpadu</p>
</div>

<script>
// FIX ZONA WAKTU SAAT KLIK TOMBOL QUICK DATE
function setQuickDateLaporan(type) {
    const d = new Date();
    const offset = d.getTimezoneOffset() * 60000;
    const today = (new Date(d - offset)).toISOString().split('T')[0];

    let dari = today;

    if (type === 'week') {
        d.setDate(d.getDate() - 6);
        dari = (new Date(d - offset)).toISOString().split('T')[0];
    } else if (type === 'month') {
        d.setDate(d.getDate() - 29);
        dari = (new Date(d - offset)).toISOString().split('T')[0];
    }

    document.getElementById('popDari').value = dari;
    document.getElementById('popSampai').value = today;
}

function applyPopFilterLaporan() {
    const dari = document.getElementById('popDari').value;
    const sampai = document.getElementById('popSampai').value;

    if (new Date(sampai) < new Date(dari)) {
        Swal.fire('Oops...', 'Tanggal "Sampai" tidak boleh mendahului tanggal "Dari"', 'error');
        return;
    }

    window.location.href = `opening.php?page=laporan&dari=${dari}&sampai=${sampai}`;
}

function resetFilterLaporan() {
    window.location.href = `opening.php?page=laporan`;
}

function downloadExcelLaporan() {
    const dari = '<?= $filter_dari ?>';
    const sampai = '<?= $filter_sampai ?>';
    window.open(`ajax/export_laporan_excel.php?dari=${dari}&sampai=${sampai}`, '_blank');
}

function openModal(id) {
    document.getElementById(id).classList.add('show');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
}
</script>