<?php
include '../../partials/auth.php';
include '../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$page = "Laporan Keuntungan";
include '../includes/header.php';
include '../includes/sidebar.php';

$tipe_pembeli = $_GET['tipe_pembeli'] ?? 'all';
$whereTipe = ($tipe_pembeli === 'umkm') ? "t.tipe_pembeli = 'umkm'" : (($tipe_pembeli === 'reseller') ? "t.tipe_pembeli = 'reseller'" : "1");

$query = "
SELECT
    p.id AS produk_id, p.nama_produk, tnt.nama_toko, COALESCE(k.nama_kategori, 'Tanpa Kategori') AS nama_kategori, t.tipe_pembeli,
    r.nama_lengkap AS nama_reseller, SUM(td.qty) AS total_qty, SUM((td.harga - COALESCE(pv.harga_asli, p.harga_asli)) * td.qty) AS keuntungan, SUM(td.subtotal) AS total_pendapatan
FROM transaksi t JOIN transaksi_detail td ON td.transaksi_id = t.id JOIN produk p ON p.id = td.produk_id
LEFT JOIN produk_varian pv ON pv.id = td.varian_id
LEFT JOIN kategori k ON k.id = p.kategori_id LEFT JOIN tenant tnt ON tnt.id = t.tenant_id LEFT JOIN reseller r ON r.id = t.reseller_id
WHERE t.status = 'paid' AND $whereTipe
GROUP BY p.id, p.nama_produk, tnt.nama_toko, k.nama_kategori, t.tipe_pembeli, r.nama_lengkap
ORDER BY keuntungan DESC
";
$result = mysqli_query($conn, $query);

$grand_keuntungan = 0; $grand_pendapatan = 0; $grand_qty = 0; $rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row; $grand_keuntungan += (int)$row['keuntungan']; $grand_pendapatan += (int)$row['total_pendapatan']; $grand_qty += (int)$row['total_qty'];
}
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="content">
    <div class="header-laporan"
        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <div>
            <h3 style="margin: 0; font-size: 20px; font-weight: 700; color: #1a1a1a;"><i class="fas fa-chart-line"
                    style="color:#0a6b4e;"></i> Laporan Keuntungan</h3>
            <p style="margin: 6px 0 0; font-size: 13px; color: #888;"><i class="fas fa-calendar"
                    style="color:#0a6b4e;"></i> Semua Periode</p>
        </div>
        <div class="realtime-toggle"
            style="display:flex; align-items:center; gap:8px; background:#fff; padding:6px 12px; border-radius:20px; border:1px solid #e2e8f0;">
            <span style="font-size: 12px; font-weight:600; color:#64748b;">Live Update:</span>
            <label class="switch" style="position: relative; display: inline-block; width: 34px; height: 20px;">
                <input type="checkbox" id="autoRefreshToggle" style="opacity: 0; width: 0; height: 0;">
                <span class="slider round"
                    style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 34px;"></span>
            </label>
        </div>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="summary-row"
        style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-bottom: 28px;">
        <div
            style="background: #fff; padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
            <div
                style="width:48px; height:48px; border-radius:10px; background:#e8f5e9; color:#0a6b4e; display:flex; align-items:center; justify-content:center; font-size:20px;">
                <i class="fas fa-coins"></i></div>
            <div><small style="font-size:11px; color:#888; font-weight:700;">TOTAL KEUNTUNGAN</small>
                <h3 style="margin:0; font-size:20px;">Rp <?= number_format($grand_keuntungan, 0, ',', '.') ?></h3>
            </div>
        </div>
        <div
            style="background: #fff; padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
            <div
                style="width:48px; height:48px; border-radius:10px; background:#e3f2fd; color:#1976d2; display:flex; align-items:center; justify-content:center; font-size:20px;">
                <i class="fas fa-money-bill-wave"></i></div>
            <div><small style="font-size:11px; color:#888; font-weight:700;">TOTAL PENDAPATAN</small>
                <h3 style="margin:0; font-size:20px;">Rp <?= number_format($grand_pendapatan, 0, ',', '.') ?></h3>
            </div>
        </div>
        <div
            style="background: #fff; padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 16px; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
            <div
                style="width:48px; height:48px; border-radius:10px; background:#fff3e0; color:#f9a825; display:flex; align-items:center; justify-content:center; font-size:20px;">
                <i class="fas fa-box"></i></div>
            <div><small style="font-size:11px; color:#888; font-weight:700;">TOTAL ITEM TERJUAL</small>
                <h3 style="margin:0; font-size:20px;"><?= number_format($grand_qty, 0, ',', '.') ?> pcs</h3>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div style="background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8f9fa;">
                    <th
                        style="padding: 16px; text-align:left; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        #</th>
                    <th
                        style="padding: 16px; text-align:left; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        Produk</th>
                    <th
                        style="padding: 16px; text-align:left; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        Toko / Tenant</th>
                    <th
                        style="padding: 16px; text-align:left; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        Kategori</th>
                    <th
                        style="padding: 16px; text-align:left; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        Tipe Pembeli</th>
                    <th
                        style="padding: 16px; text-align:right; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        Qty Terjual</th>
                    <th
                        style="padding: 16px; text-align:right; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        Total Pendapatan</th>
                    <th
                        style="padding: 16px; text-align:right; font-size: 12px; color: #666; border-bottom: 2px solid #e0e0e0;">
                        Keuntungan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) > 0): $no=1; foreach ($rows as $d): $margin_persen = $d['total_pendapatan'] > 0 ? ($d['keuntungan'] / $d['total_pendapatan'] * 100) : 0; ?>
                <tr>
                    <td style="padding: 16px; border-bottom: 1px solid #f0f0f0;"><?= $no ?></td>
                    <td style="padding: 16px; border-bottom: 1px solid #f0f0f0; font-weight:600;">
                        <?= htmlspecialchars($d['nama_produk']) ?></td>
                    <td style="padding: 16px; border-bottom: 1px solid #f0f0f0;">
                        <?= htmlspecialchars($d['nama_toko'] ?? '—') ?></td>
                    <td style="padding: 16px; border-bottom: 1px solid #f0f0f0;"><span
                            style="background: #e3f2fd; color: #1976d2; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600;"><?= htmlspecialchars($d['nama_kategori']) ?></span>
                    </td>
                    <td style="padding: 16px; border-bottom: 1px solid #f0f0f0;">
                        <?= $d['tipe_pembeli'] === 'reseller' ? '<span style="background:#ede9fe; color:#7c3aed; padding:4px 10px; border-radius:6px; font-size:12px; font-weight:600;"><i class="fas fa-users"></i> Reseller</span>' : '<span style="background:#e8f5e9; color:#0a6b4e; padding:4px 10px; border-radius:6px; font-size:12px; font-weight:600;"><i class="fas fa-store"></i> Tenant</span>' ?>
                    </td>
                    <td style="padding: 16px; border-bottom: 1px solid #f0f0f0; text-align:right;">
                        <?= number_format($d['total_qty'], 0, ',', '.') ?> pcs</td>
                    <td style="padding: 16px; border-bottom: 1px solid #f0f0f0; text-align:right;">Rp
                        <?= number_format($d['total_pendapatan'], 0, ',', '.') ?></td>
                    <td
                        style="padding: 16px; border-bottom: 1px solid #f0f0f0; text-align:right; color:#0a6b4e; font-weight:600;">
                        Rp <?= number_format($d['keuntungan'], 0, ',', '.') ?></td>
                </tr>
                <?php $no++; endforeach; else: ?>
                <tr>
                    <td colspan="8" style="text-align:center; padding: 40px; color:#999;"><i class="fas fa-inbox"
                            style="font-size:28px; margin-bottom:8px;"></i><br>Tidak ada data.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
const style = document.createElement('style');
style.innerHTML = `
        .slider:before { position: absolute; content: ""; height: 14px; width: 14px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #0a6b4e; }
        input:checked + .slider:before { transform: translateX(14px); }
    `;
document.head.appendChild(style);

let refreshInterval2;
const tgl = document.getElementById('autoRefreshToggle');
tgl.addEventListener('change', function(e) {
    if (e.target.checked) {
        sessionStorage.setItem('autoRefreshKeuntungan', 'true');
        refreshInterval2 = setInterval(() => window.location.reload(), 15000);
    } else {
        sessionStorage.setItem('autoRefreshKeuntungan', 'false');
        clearInterval(refreshInterval2);
    }
});
if (sessionStorage.getItem('autoRefreshKeuntungan') === 'true') {
    tgl.checked = true;
    refreshInterval2 = setInterval(() => window.location.reload(), 15000);
}
</script>
<?php include '../includes/footer.php'; ?>