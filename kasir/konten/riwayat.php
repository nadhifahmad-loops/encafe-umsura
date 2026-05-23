<?php
// Pengaturan Pagination
$limit = 10; // Jumlah data per halaman
$page = isset($_GET['pagi']) ? max(1, (int)$_GET['pagi']) : 1;
$offset = ($page - 1) * $limit;

// Filter Default (Hari Ini)
$filter_dari   = !empty($_GET['dari']) ? $_GET['dari'] : date('Y-m-d');
$filter_sampai = !empty($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-d');
$filter_status = !empty($_GET['status']) ? $_GET['status'] : 'all';

$whereClause = "1=1";

// Filter Tanggal
if (!empty($filter_dari) && !empty($filter_sampai)) {
    $whereClause .= " AND DATE(t.tanggal) BETWEEN '$filter_dari' AND '$filter_sampai'";
}

// Filter Status
if ($filter_status !== 'all') {
    if ($filter_status === 'draft') {
        $whereClause .= " AND (t.status = 'draft' OR t.status = '' OR t.status IS NULL)";
    } else {
        $whereClause .= " AND t.status = '$filter_status'";
    }
} else {
    // Jika all, sembunyikan yang draft agar rapi (opsional, tergantung kebutuhan toko)
    $whereClause .= " AND t.status != 'draft'";
}

// Cek apakah user sedang menggunakan filter khusus (Bukan Hari Ini atau Bukan Status 'All')
$isFiltered = ($filter_dari != date('Y-m-d') || $filter_sampai != date('Y-m-d') || $filter_status != 'all');

// HITUNG TOTAL DATA (Untuk Pagination)
$countTotal = mysqli_query($conn, "SELECT COUNT(*) as total FROM transaksi t WHERE $whereClause");
$totalRows = mysqli_fetch_assoc($countTotal)['total'];
$totalPages = ceil($totalRows / $limit);

// Query Riwayat dengan LIMIT & OFFSET
$qRiwayat = mysqli_query($conn, "
    SELECT t.*, p.nama as nama_pelanggan, r.nama_lengkap as nama_reseller 
    FROM transaksi t 
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id 
    LEFT JOIN reseller r ON t.reseller_id = r.id 
    WHERE $whereClause 
    ORDER BY t.tanggal DESC
    LIMIT $limit OFFSET $offset
");

// Statistik (Hanya untuk transaksi 'paid')
$qStats = mysqli_query($conn, "
    SELECT 
        COUNT(t.id) as total_transaksi,
        COALESCE(SUM(CASE WHEN t.status = 'paid' THEN t.total_harga ELSE 0 END), 0) as total_penjualan
    FROM transaksi t 
    WHERE $whereClause
");
$totalData = mysqli_fetch_assoc($qStats);
?>

<style>
/* Header & Stats */
.riwayat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

.stats-mini {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.stat-mini {
    background: white;
    padding: 16px 20px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    transition: 0.3s;
}

.stat-mini:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
}

.stat-mini-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

/* Buttons */
.btn-filter-trigger {
    background: white;
    color: #1e293b;
    border: 1px solid #e2e8f0;
    padding: 12px 16px;
    border-radius: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: 0.2s;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    font-size: 13px;
}

.btn-filter-trigger:hover {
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

.btn-download {
    background: #f0fdf4;
    color: #059669;
    border: 1px solid #a7f3d0;
    padding: 8px 14px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    transition: 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-download:hover {
    background: #059669;
    color: white;
}

.btn-detail {
    background: #eff6ff;
    color: #2563eb;
    border: none;
    padding: 8px 14px;
    border-radius: 8px;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-detail:hover {
    background: #dbeafe;
}

/* Table */
.table-container {
    background: white;
    padding: 0;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.custom-table {
    width: 100%;
    border-collapse: collapse;
}

.custom-table th {
    padding: 16px 20px;
    font-size: 12px;
    color: #64748b;
    text-transform: uppercase;
    background: #f8fafc;
    border-bottom: 2px solid #e2e8f0;
    font-weight: 800;
    text-align: left;
}

.custom-table td {
    padding: 16px 20px;
    font-size: 14px;
    color: #1e293b;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}

.custom-table tbody tr {
    transition: 0.2s;
}

.custom-table tbody tr:hover {
    background: #f8fafc;
}

/* Badges */
.badge {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    display: inline-block;
    text-align: center;
    min-width: 80px;
}

.badge-paid {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #d1fae5;
}

.badge-draft {
    background: #fef3c7;
    color: #d97706;
    border: 1px solid #fde68a;
}

.badge-cancel {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

/* Pagination */
.pagination-container {
    display: flex;
    justify-content: center;
    gap: 8px;
    padding: 24px;
    background: white;
    border-top: 1px solid #e2e8f0;
}

.page-link {
    padding: 10px 16px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    color: #64748b;
    text-decoration: none;
    font-weight: 700;
    font-size: 13px;
    transition: 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
}

.page-link:hover:not(.disabled) {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #0f172a;
}

.page-link.active {
    background: #0a6b4e;
    color: white;
    border-color: #0a6b4e;
}

.page-link.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #f8fafc;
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
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.3s ease;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    max-height: 90vh;
}

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
    z-index: 10;
}

.modal-body {
    padding: 24px;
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

<!-- HEADER & ACTION BUTTONS -->
<div class="riwayat-header">
    <div>
        <h2 style="margin: 0; font-size: 24px; font-weight: 800; color: #1e293b;">Riwayat Transaksi</h2>
        <p style="margin: 5px 0 0 0; color: #64748b; font-size: 14px;">
            <i class="fas fa-calendar-alt"></i>
            <?= date('d M Y', strtotime($filter_dari)) ?> — <?= date('d M Y', strtotime($filter_sampai)) ?>
        </p>
    </div>
    <div style="display: flex; gap: 10px;">
        <button class="btn-filter-trigger" onclick="downloadExcel()" title="Export data ke Excel">
            <i class="fas fa-file-excel" style="color: #16a34a; font-size: 16px;"></i>
            <span>Export</span>
        </button>

        <!-- TOMBOL RESET: Hanya muncul jika ada filter yang diubah -->
        <?php if ($isFiltered): ?>
        <button class="btn-filter-trigger btn-reset" onclick="resetFilter()" title="Hapus semua filter">
            <i class="fas fa-times-circle" style="font-size: 16px;"></i>
            <span>Reset</span>
        </button>
        <?php endif; ?>

        <!-- Tambahkan class active jika ada filter yang digunakan -->
        <button class="btn-filter-trigger <?= $isFiltered ? 'btn-filter-active' : '' ?>"
            onclick="openModal('modalFilter')">
            <i class="fas fa-sliders-h" style="font-size: 16px;"></i>
            <span>Filter
                <?= $isFiltered ? '<span style="background:#3b82f6;color:white;padding:2px 6px;border-radius:6px;font-size:11px;">Aktif</span>' : '' ?></span>
        </button>
    </div>
</div>

<!-- STATISTIK MINI -->
<div class="stats-mini">
    <div class="stat-mini">
        <div class="stat-mini-icon" style="background: #eff6ff; color: #2563eb;">
            <i class="fas fa-receipt"></i>
        </div>
        <div>
            <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Transaksi
            </div>
            <div style="font-size: 20px; font-weight: 800; color: #1e293b; margin-top: 4px;">
                <?= number_format($totalData['total_transaksi']) ?></div>
        </div>
    </div>
    <div class="stat-mini">
        <div class="stat-mini-icon" style="background: #ecfdf5; color: #059669;">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div>
            <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Penjualan
                (Selesai)</div>
            <div style="font-size: 20px; font-weight: 800; color: #0a6b4e; margin-top: 4px;">Rp
                <?= number_format($totalData['total_penjualan'], 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<!-- TABEL RIWAYAT -->
<div class="table-container">
    <div style="overflow-x: auto;">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Waktu Transaksi</th>
                    <th>No. Nota</th>
                    <th>Pelanggan</th>
                    <th style="text-align: right;">Total Harga</th>
                    <th style="text-align: center;">Tipe</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($qRiwayat) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($qRiwayat)): ?>
                <tr>
                    <td>
                        <strong
                            style="display:block; color: #1e293b; font-size: 14px;"><?= date('d M Y', strtotime($row['tanggal'])) ?></strong>
                        <span style="font-size: 12px; color: #64748b;"><?= date('H:i', strtotime($row['tanggal'])) ?>
                            WIB</span>
                    </td>
                    <td>
                        <strong style="color: #0a6b4e;"><?= htmlspecialchars($row['no_nota']) ?></strong>
                    </td>
                    <td>
                        <div style="font-weight: 700; color: #1e293b; font-size: 14px;">
                            <?= htmlspecialchars($row['nama_reseller'] ?? $row['nama_pelanggan'] ?? 'Umum') ?>
                        </div>
                    </td>
                    <td style="text-align: right; font-weight: 800; color: #1e293b; font-size: 15px;">
                        Rp <?= number_format($row['total_harga'], 0, ',', '.') ?>
                    </td>
                    <td style="text-align: center;">
                        <?php
                            $tipe = $row['tipe_pesanan'] ?? 'pickup';
                            if($tipe == 'delivery'):
                        ?>
                        <span
                            style="color: #0284c7; font-weight: 700; font-size: 12px; background: #e0f2fe; padding: 4px 8px; border-radius: 6px;">
                            <i class="fas fa-motorcycle"></i> Delivery
                        </span>
                        <?php else: ?>
                        <span
                            style="color: #16a34a; font-weight: 700; font-size: 12px; background: #dcfce7; padding: 4px 8px; border-radius: 6px;">
                            <i class="fas fa-store"></i> Pick Up
                        </span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <?php
                                $currentStatus = empty($row['status']) ? 'draft' : $row['status'];
                                $badgeClass = 'badge-' . $currentStatus;
                                $statusText = ($currentStatus == 'paid') ? 'SELESAI' : strtoupper($currentStatus);
                            ?>
                        <span class="badge <?= $badgeClass ?>"><?= $statusText ?></span>
                    </td>
                    <td style="text-align: center;">
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <button onclick="showDetail(<?= $row['id'] ?>)" class="btn-detail" title="Lihat Detail">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if($currentStatus == 'paid'): ?>
                            <a href="ajax/cetak_nota.php?id=<?= $row['id'] ?>" target="_blank" class="btn-download"
                                title="Cetak Nota">
                                <i class="fas fa-print"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 60px 20px;">
                        <i class="fas fa-inbox"
                            style="font-size: 48px; color: #cbd5e1; margin-bottom: 16px; display: block;"></i>
                        <h3 style="color: #475569; font-weight: 700; margin:0 0 8px 0;">Tidak ada transaksi</h3>
                        <p style="color: #94a3b8; font-size: 14px; margin:0;">Coba sesuaikan filter pencarian Anda.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINATION -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination-container">
        <?php $queryString = "&dari=$filter_dari&sampai=$filter_sampai&status=$filter_status"; ?>

        <a href="?page=riwayat&pagi=1<?= $queryString ?>" class="page-link <?= $page <= 1 ? 'disabled' : '' ?>"
            title="Awal">
            <i class="fas fa-angle-double-left"></i>
        </a>
        <a href="?page=riwayat&pagi=<?= max(1, $page - 1) . $queryString ?>"
            class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">
            <i class="fas fa-chevron-left"></i>
        </a>

        <?php
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($i = $start; $i <= $end; $i++):
        ?>
        <a href="?page=riwayat&pagi=<?= $i . $queryString ?>" class="page-link <?= $page == $i ? 'active' : '' ?>">
            <?= $i ?>
        </a>
        <?php endfor; ?>

        <a href="?page=riwayat&pagi=<?= min($totalPages, $page + 1) . $queryString ?>"
            class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <i class="fas fa-chevron-right"></i>
        </a>
        <a href="?page=riwayat&pagi=<?= $totalPages . $queryString ?>"
            class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>" title="Akhir">
            <i class="fas fa-angle-double-right"></i>
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- MODAL FILTER -->
<div class="modal-overlay" id="modalFilter">
    <div class="modal-box" style="max-width: 480px;">
        <div class="modal-header">
            <h3 style="margin: 0; font-weight: 800; color: #1e293b;">Filter Transaksi</h3>
            <button onclick="closeModal('modalFilter')"
                style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #64748b; transition: 0.2s;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <label style="font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase;">Pilih Waktu
                Cepat</label>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 8px;">
                <button class="btn-quick-filter" onclick="setQuickDate('today')">Hari Ini</button>
                <button class="btn-quick-filter" onclick="setQuickDate('week')">7 Hari</button>
                <button class="btn-quick-filter" onclick="setQuickDate('month')">30 Hari</button>
            </div>

            <hr style="border: 0; border-top: 1px solid #f1f5f9; margin: 24px 0;">

            <div style="margin-bottom: 20px;">
                <label
                    style="display:block; font-size: 12px; font-weight: 700; color:#475569; margin-bottom: 8px; text-transform:uppercase;">Status
                    Pembayaran</label>
                <select id="popStatus"
                    style="width:100%; padding:14px; border-radius:12px; border:2px solid #e2e8f0; font-weight:600; outline:none; transition:0.2s;">
                    <option value="all" <?= $filter_status == 'all' ? 'selected' : '' ?>>Semua Status</option>
                    <option value="paid" <?= $filter_status == 'paid' ? 'selected' : '' ?>>Selesai (Paid)</option>
                    <option value="draft" <?= $filter_status == 'draft' ? 'selected' : '' ?>>Draft Tersimpan</option>
                    <option value="cancel" <?= $filter_status == 'cancel' ? 'selected' : '' ?>>Dibatalkan</option>
                </select>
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

            <button onclick="applyPopFilter()"
                style="width:100%; padding:16px; background:linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%); color:white; border:none; border-radius:12px; font-size:15px; font-weight:800; cursor:pointer; transition:0.3s; box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);">
                <i class="fas fa-check-circle" style="margin-right: 8px;"></i> TERAPKAN FILTER
            </button>
        </div>
    </div>
</div>

<!-- Modal Detail Transaksi -->
<div class="modal-overlay" id="modalDetail">
    <div class="modal-box" style="max-width: 700px;">
        <div class="modal-header">
            <h2 style="font-weight: 800; color: #1e293b; margin: 0; font-size: 20px;">Detail Transaksi</h2>
            <button onclick="closeModal('modalDetail')"
                style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #64748b; transition: 0.2s;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body" id="detailContent">
            <!-- Isi detail akan dimuat via JS -->
        </div>
    </div>
</div>

<script>
// RESET FILTER
function resetFilter() {
    // Kembalikan ke URL tanpa parameter tambahan
    window.location.href = 'opening.php?page=riwayat';
}

// EXPORT EXCEL AMAN
function downloadExcel() {
    const urlParams = new URLSearchParams(window.location.search);
    const dari = urlParams.get('dari') || '<?= $filter_dari ?>';
    const sampai = urlParams.get('sampai') || '<?= $filter_sampai ?>';
    const status = urlParams.get('status') || '<?= $filter_status ?>';

    window.open(`ajax/export_excel.php?dari=${dari}&sampai=${sampai}&status=${status}`, '_blank');
}

// BUKA & TUTUP MODAL
function openModal(id) {
    document.getElementById(id).classList.add('show');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
}

// OPSI FILTER CEPAT
function setQuickDate(type) {
    const d = new Date();
    // Format YYYY-MM-DD dengan menyesuaikan timezone lokal
    const offset = d.getTimezoneOffset() * 60000;
    const today = (new Date(d - offset)).toISOString().split('T')[0];

    let dari = today;

    if (type === 'week') {
        d.setDate(d.getDate() - 6); // 7 hari termasuk hari ini
        dari = (new Date(d - offset)).toISOString().split('T')[0];
    } else if (type === 'month') {
        d.setDate(d.getDate() - 29); // 30 hari termasuk hari ini
        dari = (new Date(d - offset)).toISOString().split('T')[0];
    }

    document.getElementById('popDari').value = dari;
    document.getElementById('popSampai').value = today;
}

// TERAPKAN FILTER
function applyPopFilter() {
    const dari = document.getElementById('popDari').value;
    const sampai = document.getElementById('popSampai').value;
    const status = document.getElementById('popStatus').value;

    if (!dari || !sampai) {
        Swal.fire('Info', 'Harap isi rentang tanggal dengan benar.', 'info');
        return;
    }

    if (new Date(sampai) < new Date(dari)) {
        Swal.fire('Oops...', 'Tanggal "Sampai" tidak boleh mendahului tanggal "Dari"', 'error');
        return;
    }

    window.location.href = `opening.php?page=riwayat&dari=${dari}&sampai=${sampai}&status=${status}`;
}

// MUAT DETAIL VIA AJAX
// MUAT DETAIL VIA AJAX
async function showDetail(id) {
    try {
        const response = await fetch(`ajax/get_transaksi_detail.php?id=${id}`);
        const data = await response.json();

        if (data.success) {
            const t = data.transaksi;
            const items = data.items;

            let itemsHtml = '';
            items.forEach(item => {
                // Tampilkan nama_varian jika tersedia di database,
                // dan pastikan tidak tumpang tindih jika nama_produk sudah mencakup nama_varian.
                let displayName = item.nama_produk;

                // Cek jika sistem mengembalikan nama_varian (dari tabel transaksi_detail)
                if (item.nama_varian && item.nama_varian.trim() !== '') {
                    // Hindari duplikasi jika `nama_produk` ternyata sudah direkam seperti "Es Teh (Manis)"
                    if (!displayName.includes(item.nama_varian)) {
                        displayName +=
                            ` <span style="font-size:11px; background:#eff6ff; color:#2563eb; padding:2px 6px; border-radius:12px; font-weight:700; border: 1px solid #bfdbfe; margin-left:6px; display:inline-block;">${item.nama_varian}</span>`;
                    }
                }

                itemsHtml += `
                    <tr>
                        <td style="padding: 14px 12px; font-size: 14px; color: #1e293b; font-weight:600; border-bottom: 1px solid #f1f5f9; line-height: 1.5;">${displayName}</td>
                        <td style="padding: 14px 12px; text-align: center; font-weight: 700; color: #64748b; border-bottom: 1px solid #f1f5f9;">${item.qty}</td>
                        <td style="padding: 14px 12px; text-align: right; font-size: 14px; color: #64748b; border-bottom: 1px solid #f1f5f9;">Rp ${parseInt(item.harga).toLocaleString('id-ID')}</td>
                        <td style="padding: 14px 12px; text-align: right; font-weight: 800; color: #0a6b4e; border-bottom: 1px solid #f1f5f9;">Rp ${parseInt(item.subtotal).toLocaleString('id-ID')}</td>
                    </tr>
                `;
            });

            let bgStatus = t.status === 'paid' ? '#ecfdf5' : (t.status === 'cancel' ? '#fee2e2' : '#fef3c7');
            let colorStatus = t.status === 'paid' ? '#059669' : (t.status === 'cancel' ? '#dc2626' : '#d97706');
            let txtStatus = t.status === 'paid' ? 'SELESAI' : t.status.toUpperCase();

            let iconTipe = t.tipe_pesanan === 'delivery' ?
                '<span style="color:#0284c7;"><i class="fas fa-motorcycle"></i> Delivery</span>' :
                '<span style="color:#16a34a;"><i class="fas fa-store"></i> Pick Up</span>';

            const html = `
                <div style="background: #f8fafc; padding: 20px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e2e8f0;">
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; font-size: 13px;">
                        <div>
                            <div style="color: #94a3b8; text-transform:uppercase; font-weight:700; font-size:11px; margin-bottom:4px;">No. Nota</div>
                            <div style="font-weight: 800; color: #1e293b; font-size: 15px;">${t.no_nota}</div>
                        </div>
                        <div>
                            <div style="color: #94a3b8; text-transform:uppercase; font-weight:700; font-size:11px; margin-bottom:4px;">Tanggal</div>
                            <div style="font-weight: 700; color: #475569;">${new Date(t.tanggal).toLocaleString('id-ID', {day: 'numeric', month:'long', year:'numeric', hour:'2-digit', minute:'2-digit'})}</div>
                        </div>
                        <div>
                            <div style="color: #94a3b8; text-transform:uppercase; font-weight:700; font-size:11px; margin-bottom:4px;">Pelanggan</div>
                            <div style="font-weight: 700; color: #475569;">${t.nama_pelanggan || t.nama_reseller || 'Umum'}</div>
                        </div>
                        
                        <div>
                            <div style="color: #94a3b8; text-transform:uppercase; font-weight:700; font-size:11px; margin-bottom:4px;">Tipe Pesanan</div>
                            <div style="font-weight: 800; font-size: 13px;">${iconTipe}</div>
                        </div>

                        <div>
                            <div style="color: #94a3b8; text-transform:uppercase; font-weight:700; font-size:11px; margin-bottom:4px;">Status</div>
                            <span style="background: ${bgStatus}; color: ${colorStatus}; padding: 4px 10px; border-radius: 6px; font-weight: 800; font-size: 11px;">${txtStatus}</span>
                        </div>
                    </div>
                </div>
            
                <h4 style="font-size:14px; font-weight:800; color:#1e293b; margin:0 0 12px 0;">Item yang dibeli</h4>
                <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 24px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                <th style="padding: 14px 12px; text-align: left; font-size: 11px; font-weight:800; color: #64748b; text-transform: uppercase;">Produk</th>
                                <th style="padding: 14px 12px; text-align: center; font-size: 11px; font-weight:800; color: #64748b; text-transform: uppercase;">Qty</th>
                                <th style="padding: 14px 12px; text-align: right; font-size: 11px; font-weight:800; color: #64748b; text-transform: uppercase;">Harga</th>
                                <th style="padding: 14px 12px; text-align: right; font-size: 11px; font-weight:800; color: #64748b; text-transform: uppercase;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>${itemsHtml}</tbody>
                    </table>
                </div>
                
                <div style="background: #eff6ff; padding: 20px; border-radius: 16px; border: 1px solid #bfdbfe;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; align-items: center;">
                        <span style="font-weight: 700; color: #475569; font-size: 14px;">Total Tagihan</span>
                        <span style="font-weight: 800; color: #1e293b; font-size: 22px;">Rp ${parseInt(t.total_harga).toLocaleString('id-ID')}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px;">
                        <span style="color: #64748b;">Metode & Bayar</span>
                        <span style="font-weight: 700; color: #0a6b4e;">${t.metode_bayar.toUpperCase()} — Rp ${parseInt(t.bayar).toLocaleString('id-ID')}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 14px;">
                        <span style="color: #64748b;">Kembalian</span>
                        <span style="font-weight: 700; color: #059669;">Rp ${parseInt(t.kembalian).toLocaleString('id-ID')}</span>
                    </div>
                </div>
                
                ${t.catatan ? `<div style="margin-top: 16px; padding: 16px; background: #fffbeb; border-radius: 12px; border: 1px solid #fde68a;">
                    <strong style="color: #d97706; font-size: 12px; text-transform:uppercase;">Catatan Tambahan:</strong>
                    <p style="color: #92400e; margin: 6px 0 0 0; font-size: 14px; font-weight:500;">${t.catatan}</p>
                </div>` : ''}

                ${t.alasan_cancel ? `<div style="margin-top: 16px; padding: 16px; background: #fef2f2; border-radius: 12px; border: 1px solid #fecaca;">
                    <strong style="color: #dc2626; font-size: 12px; text-transform:uppercase;">Alasan Pembatalan:</strong>
                    <p style="color: #991b1b; margin: 6px 0 0 0; font-size: 14px; font-weight:500;">${t.alasan_cancel}</p>
                </div>` : ''}
            `;

            document.getElementById('detailContent').innerHTML = html;
            openModal('modalDetail');
        } else {
            Swal.fire('Error', data.message || 'Gagal memuat detail', 'error');
        }
    } catch (err) {
        Swal.fire('Error', 'Terjadi kesalahan sistem saat memuat detail', 'error');
    }
}
</script>