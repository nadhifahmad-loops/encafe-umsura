<?php
session_start();
include '../config/database.php';
$page_title = 'Riwayat Penjualan';
$active_menu = 'penjualan';
include 'includes/header.php';

$tid = $t['id'];

// Filter Tanggal
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

// 1. Ambil Data Penjualan dari tabel `transaksi` & `transaksi_detail`
// MENGGUNAKAN p.tenant_id = $tid
$penjualan = $conn->query("
    SELECT 
        t.tanggal AS tgl_jual, 
        t.no_nota, 
        t.catatan, 
        td.nama_produk, 
        td.qty AS jumlah, 
        td.harga AS harga_satuan, 
        td.subtotal AS total_kotor,
        p.harga_asli AS harga_bersih_satuan,
        (td.qty * p.harga_asli) AS total_bersih,
        p.foto AS foto_utama
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE p.tenant_id = $tid 
      AND t.status = 'paid'
      AND MONTH(t.tanggal) = $bulan 
      AND YEAR(t.tanggal) = $tahun
    ORDER BY t.tanggal DESC
");

// 2. Summary / Ringkasan (Kotor & Bersih)
$summary = $conn->query("
    SELECT 
        COUNT(DISTINCT t.id) as total_transaksi,
        SUM(td.qty) as total_item,
        SUM(td.subtotal) as total_omset_kotor,
        SUM(td.qty * p.harga_asli) as total_omset_bersih
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE p.tenant_id = $tid 
      AND t.status = 'paid'
      AND MONTH(t.tanggal) = $bulan 
      AND YEAR(t.tanggal) = $tahun
")->fetch_assoc();

// 3. Chart Data (Omset Kotor & Bersih per hari)
$chart_raw = $conn->query("
    SELECT 
        DAY(t.tanggal) as hari, 
        SUM(td.subtotal) as omset_kotor,
        SUM(td.qty * p.harga_asli) as omset_bersih
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE p.tenant_id = $tid 
      AND t.status = 'paid'
      AND MONTH(t.tanggal) = $bulan 
      AND YEAR(t.tanggal) = $tahun
    GROUP BY DAY(t.tanggal) 
    ORDER BY hari
");

$chart_labels = []; 
$chart_data_kotor = [];
$chart_data_bersih = [];
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);

for ($i=1; $i<=$days_in_month; $i++) { 
    $chart_labels[] = $i; 
    $chart_data_kotor[$i] = 0; 
    $chart_data_bersih[$i] = 0; 
}

if($chart_raw) {
    while ($r = $chart_raw->fetch_assoc()) { 
        $chart_data_kotor[$r['hari']] = (float)$r['omset_kotor']; 
        $chart_data_bersih[$r['hari']] = (float)$r['omset_bersih']; 
    }
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* CSS tetap sama */
.stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.stat-card {
    background: #fff;
    border-radius: 16px;
    padding: 24px;
    border: 1px solid #eef0f3;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
    display: flex;
    align-items: center;
    gap: 16px;
    transition: 0.2s;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
}

.stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 24px;
    flex-shrink: 0;
}

.icon-blue {
    background: #eff6ff;
    color: #3b82f6;
}

.icon-green {
    background: #ecfdf5;
    color: #10b981;
}

.icon-orange {
    background: #fff7ed;
    color: #f97316;
}

.stat-info h4 {
    margin: 0;
    font-size: 13px;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-info p {
    margin: 6px 0 0;
    font-size: 24px;
    font-weight: 800;
    color: #1e293b;
}

.modern-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef0f3;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    overflow: hidden;
    margin-bottom: 24px;
}

.modern-card-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eef0f3;
    background: #fafbfc;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.modern-card-header h3 {
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modern-card-header h3 i {
    color: #0a6b4e;
}

.modern-card-body {
    padding: 24px;
}

.filter-form {
    display: flex;
    gap: 10px;
}

.filter-form select {
    padding: 8px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    outline: none;
    background: #fff;
    font-family: inherit;
}

.filter-form button {
    padding: 8px 16px;
    background: #0a6b4e;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.modern-table {
    width: 100%;
    border-collapse: collapse;
}

.modern-table th {
    background: #f8fafc;
    padding: 16px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

.modern-table td {
    padding: 16px;
    border-bottom: 1px solid #eef0f3;
    font-size: 14px;
    vertical-align: middle;
}

.modern-table tr:hover {
    background: #f8fafc;
}

.prod-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.prod-img {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
    background: #f1f5f9;
}

.badge-qty {
    background: #f1f5f9;
    color: #334155;
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12px;
}

.nota-badge {
    background: #eef2ff;
    color: #1e40af;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    font-family: monospace;
}
</style>

<div class="stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
    <div class="stat-card">
        <div class="stat-icon icon-blue"><i class="fa-solid fa-receipt"></i></div>
        <div class="stat-info">
            <h4>Total Transaksi</h4>
            <p><?= number_format($summary['total_transaksi'] ?? 0) ?></p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon icon-orange"><i class="fa-solid fa-box-open"></i></div>
        <div class="stat-info">
            <h4>Item Terjual</h4>
            <p><?= number_format($summary['total_item'] ?? 0) ?></p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #f1f5f9; color: #64748b;"><i class="fa-solid fa-calculator"></i></div>
        <div class="stat-info">
            <h4>Omset Kotor</h4>
            <p style="font-size: 18px;">Rp <?= number_format($summary['total_omset_kotor'] ?? 0, 0, ',', '.') ?></p>
        </div>
    </div>
    <div class="stat-card" style="border: 2px solid #10b981; background: #f0fdf4;">
        <div class="stat-icon icon-green"><i class="fa-solid fa-hand-holding-dollar"></i></div>
        <div class="stat-info">
            <h4 style="color: #059669;">Pendapatan Bersih</h4>
            <p style="color: #047857;">Rp <?= number_format($summary['total_omset_bersih'] ?? 0, 0, ',', '.') ?></p>
        </div>
    </div>
</div>

<div class="modern-card">
    <div class="modern-card-header">
        <h3><i class="fa-solid fa-chart-area"></i> Grafik Omset Bulan Ini</h3>
        <form class="filter-form" method="GET">
            <select name="bulan">
                <?php for($i=1;$i<=12;$i++): ?>
                <option value="<?= $i ?>" <?= $i == $bulan ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$i,10)) ?>
                </option>
                <?php endfor; ?>
            </select>
            <select name="tahun">
                <?php for($i=date('Y');$i>=2024;$i--): ?>
                <option value="<?= $i ?>" <?= $i == $tahun ? 'selected' : '' ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit">Filter</button>
        </form>
    </div>
    <div class="modern-card-body">
        <canvas id="omsetChart" height="80"></canvas>
    </div>
</div>

<div class="modern-card">
    <div class="modern-card-header">
        <h3><i class="fa-solid fa-list"></i> Rincian Penjualan Sukses</h3>
    </div>
    <div style="overflow-x:auto;">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Waktu & Nota</th>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Harga Jual <br><small>(Di Kasir)</small></th>
                    <th>Pendapatan Anda <br><small>(Bersih)</small></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($penjualan && $penjualan->num_rows === 0): ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding: 40px; color: #94a3b8;">Belum ada data penjualan
                        produk Anda di bulan ini.</td>
                </tr>
                <?php endif; ?>

                <?php if($penjualan): while ($j = $penjualan->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="color: #64748b; font-size: 13px; margin-bottom: 4px;">
                            <i class="fa-regular fa-clock"></i> <?= date('d M Y, H:i', strtotime($j['tgl_jual'])) ?>
                        </div>
                        <span class="nota-badge"><?= htmlspecialchars($j['no_nota']) ?></span>
                    </td>
                    <td>
                        <div class="prod-cell">
                            <?php if ($j['foto_utama']): ?>
                            <img src="../assets/img/produk/<?= $j['foto_utama'] ?>" class="prod-img">
                            <?php else: ?>
                            <div class="prod-img"
                                style="display:flex;align-items:center;justify-content:center;color:#cbd5e1;"><i
                                    class="fa-solid fa-box"></i></div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight: 600;"><?= htmlspecialchars($j['nama_produk']) ?></div>
                                <?php if($j['catatan']): ?>
                                <div style="font-size: 11px; color: #ea580c; margin-top: 4px;"><i
                                        class="fa-solid fa-comment-dots"></i> <?= htmlspecialchars($j['catatan']) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge-qty"><?= $j['jumlah'] ?>x</span></td>
                    <td style="color: #64748b;">
                        Rp <?= number_format($j['harga_satuan'], 0, ',', '.') ?> <br>
                        <small>Total: Rp <?= number_format($j['total_kotor'], 0, ',', '.') ?></small>
                    </td>
                    <td style="font-weight: 800; color: #0a6b4e; font-size: 15px;">
                        Rp <?= number_format($j['harga_bersih_satuan'], 0, ',', '.') ?> <br>
                        <small style="color: #059669; font-weight: 600;">Total: Rp
                            <?= number_format($j['total_bersih'], 0, ',', '.') ?></small>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const ctx = document.getElementById('omsetChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($chart_labels) ?>,
        datasets: [{
                label: 'Pendapatan Bersih (Milik Anda)',
                data: <?= json_encode(array_values($chart_data_bersih)) ?>,
                borderColor: '#059669',
                backgroundColor: 'rgba(5, 150, 105, 0.1)',
                borderWidth: 3,
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#059669',
                pointRadius: 4,
                pointHoverRadius: 7,
                order: 1
            },
            {
                label: 'Omset Kotor (Total Kasir)',
                data: <?= json_encode(array_values($chart_data_kotor)) ?>,
                borderColor: '#1e293b',
                backgroundColor: 'transparent',
                borderWidth: 2,
                tension: 0.3,
                fill: false,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#1e293b',
                pointRadius: 4,
                pointHoverRadius: 7,
                order: 2
            }
        ]
    },
    options: {
        responsive: true,
        // Baris maintainAspectRatio Dihapus agar ukuran kembali normal mengikuti height="80" di canvas
        interaction: {
            mode: 'nearest',
            intersect: true
        },
        plugins: {
            legend: {
                display: true,
                position: 'top',
                labels: {
                    usePointStyle: true,
                    padding: 20,
                    font: {
                        size: 12,
                        weight: '600'
                    }
                }
            },
            tooltip: {
                backgroundColor: '#1e293b',
                padding: 12,
                titleFont: {
                    size: 14
                },
                bodyFont: {
                    size: 13
                },
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        return label + 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: v => 'Rp ' + new Intl.NumberFormat('id-ID').format(v),
                    color: '#64748b'
                },
                grid: {
                    color: '#f1f5f9'
                }
            },
            x: {
                ticks: {
                    color: '#64748b'
                },
                grid: {
                    display: false
                }
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>