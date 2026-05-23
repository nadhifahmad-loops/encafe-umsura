<?php
session_start();
include '../../config/database.php';

// Proteksi Admin (Sesuai dengan referensi yang sudah benar)
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$page = 'Semua Notifikasi';
include '../includes/header.php';
include '../includes/sidebar.php';

// Ambil ID admin (Prioritaskan dari session jika ada, kalau tidak fallback ke database)
$admin_id = $_SESSION['user_session']['id'] ?? 0;
if ($admin_id == 0) {
    $username_session = $_SESSION['user_session']['username'] ?? '';
    if ($username_session) {
        $user_safe = mysqli_real_escape_string($conn, $username_session);
        $qAdmin = mysqli_query($conn, "SELECT id FROM admin WHERE username='$user_safe' LIMIT 1");
        if ($d = mysqli_fetch_assoc($qAdmin)) {
            $admin_id = $d['id'];
        }
    }
}

// ===========================================================
// Helper: tentukan URL tujuan berdasarkan isi notifikasi
// ===========================================================
function getNotifLink($judul, $pesan) {
    $text = strtolower($judul . ' ' . $pesan);

    if (strpos($text, 'transaksi') !== false || strpos($text, 'penjualan') !== false || strpos($text, 'laporan') !== false) {
        return BASE_URL . 'admin/laporan/index.php';
    } elseif (strpos($text, 'verifikasi produk') !== false || strpos($text, 'produk baru') !== false) {
        return BASE_URL . 'admin/produk/verifikasi.php';
    } elseif (strpos($text, 'produk') !== false) {
        return BASE_URL . 'admin/produk/index.php';
    } elseif (strpos($text, 'tenant') !== false || strpos($text, 'umkm') !== false) {
        return BASE_URL . 'admin/tenant/index.php';
    } elseif (strpos($text, 'reseller') !== false) {
        return BASE_URL . 'admin/reseller/index.php';
    } elseif (strpos($text, 'kas') !== false || strpos($text, 'keuangan') !== false) {
        return BASE_URL . 'admin/kas/index.php';
    } else {
        return BASE_URL . 'admin/dashboard.php';
    }
}

// Ambil semua notifikasi
$semua_notif  = [];
$count_unread = 0;
$count_read   = 0;

if ($admin_id > 0) {
    $query = $conn->query("SELECT * FROM notifikasi_admin WHERE admin_id = '$admin_id' ORDER BY tgl_dibuat DESC LIMIT 100");
    if ($query) {
        while ($n = $query->fetch_assoc()) {
            $semua_notif[] = $n;
            if ($n['is_read'] == 0) $count_unread++;
            else $count_read++;
        }
    }
}
$count_all = count($semua_notif);
?>

<style>
/* CSS tetap sama persis dengan aslimu karena sudah bagus */
.notif-container {
    width: 100%;
}

.modern-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef0f3;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
    overflow: hidden;
    margin-bottom: 24px;
}

.modern-card-header {
    padding: 20px 24px 0;
    background: #fafbfc;
    border-bottom: 1px solid #eef0f3;
}

.header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.header-top h3 {
    font-size: 18px;
    font-weight: 800;
    color: #1e293b;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.header-top h3 i {
    color: #0a6b4e;
}

.btn-mark-all {
    background: #f0fdf4;
    color: #15803d;
    border: 1.5px solid #bbf7d0;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 7px;
    transition: 0.2s;
    font-family: 'Plus Jakarta Sans', sans-serif;
}

.btn-mark-all:hover {
    background: #dcfce7;
    border-color: #86efac;
}

.btn-mark-all:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.notif-tabs {
    display: flex;
    gap: 8px;
    padding-bottom: 0;
    overflow-x: auto;
}

.tab-btn {
    background: transparent;
    color: #64748b;
    border: none;
    border-bottom: 3px solid transparent;
    padding: 10px 16px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 7px;
    border-radius: 0;
}

.tab-btn:hover {
    color: #0a6b4e;
}

.tab-btn.active {
    color: #0a6b4e;
    border-bottom-color: #0a6b4e;
}

.badge-count {
    background: #e2e8f0;
    color: #64748b;
    padding: 2px 7px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.tab-btn.active .badge-count {
    background: #0a6b4e;
    color: #fff;
}

.notif-list {
    display: flex;
    flex-direction: column;
}

.notif-item-row {
    display: flex;
    gap: 16px;
    padding: 18px 24px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background 0.15s;
    text-decoration: none;
    position: relative;
    color: inherit;
}

.notif-item-row:last-child {
    border-bottom: none;
}

.notif-item-row:hover {
    background: #f8fafc;
}

.notif-item-row.unread {
    background: #f0f9ff;
}

.notif-item-row.unread:hover {
    background: #e0f2fe;
}

.notif-icon-wrap {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}

.notif-body-content {
    flex: 1;
    padding-right: 18px;
}

.notif-title-text {
    font-size: 14px;
    margin-bottom: 4px;
    color: #0f172a;
}

.unread .notif-title-text {
    font-weight: 800;
}

.read .notif-title-text {
    font-weight: 600;
    color: #475569;
}

.notif-msg {
    font-size: 13px;
    color: #64748b;
    line-height: 1.5;
    margin-bottom: 7px;
}

.notif-meta {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 11px;
    color: #94a3b8;
    font-weight: 500;
}

.notif-meta i {
    font-size: 10px;
}

.notif-link-hint {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #f1f5f9;
    color: #64748b;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.unread .notif-link-hint {
    background: #dbeafe;
    color: #2563eb;
}

.unread-pill {
    position: absolute;
    right: 24px;
    top: 50%;
    transform: translateY(-50%);
    width: 9px;
    height: 9px;
    background: #3b82f6;
    border-radius: 50%;
    flex-shrink: 0;
}

.empty-notif {
    text-align: center;
    padding: 60px 20px;
}

.empty-notif i {
    font-size: 48px;
    color: #cbd5e1;
    margin-bottom: 14px;
    display: block;
}

.empty-notif p {
    color: #94a3b8;
    font-size: 14px;
}
</style>

<div class="content">
    <div class="notif-container">
        <div class="modern-card">
            <div class="modern-card-header">
                <div class="header-top">
                    <h3><i class="fa-solid fa-bell"></i> Kotak Masuk Notifikasi</h3>
                    <?php if ($count_unread > 0): ?>
                    <button id="btnMarkAll" class="btn-mark-all" onclick="tandaiSemuaDibaca()">
                        <i class="fa-solid fa-check-double"></i>
                        Tandai Semua Dibaca
                        <span
                            style="background:#bbf7d0;color:#15803d;padding:2px 7px;border-radius:20px;font-size:11px;"><?= $count_unread ?></span>
                    </button>
                    <?php endif; ?>
                </div>

                <div class="notif-tabs">
                    <button class="tab-btn active" onclick="filterNotif('all', this)">
                        <i class="fa-solid fa-inbox"></i> Semua
                        <span class="badge-count" id="badge-all"><?= $count_all ?></span>
                    </button>
                    <button class="tab-btn" onclick="filterNotif('unread', this)">
                        <i class="fa-solid fa-circle-dot"></i> Belum Dibaca
                        <span class="badge-count" id="badge-unread"><?= $count_unread ?></span>
                    </button>
                    <button class="tab-btn" onclick="filterNotif('read', this)">
                        <i class="fa-regular fa-circle-check"></i> Sudah Dibaca
                        <span class="badge-count" id="badge-read"><?= $count_read ?></span>
                    </button>
                </div>
            </div>

            <div class="notif-list" id="notifListContainer">
                <?php if ($count_all === 0): ?>
                <div class="empty-notif">
                    <i class="fa-regular fa-bell-slash"></i>
                    <p>Belum ada notifikasi saat ini.</p>
                </div>
                <?php else:
                $colors = [
                    'success' => ['bg'=>'#d1fae5','fg'=>'#10b981','icon'=>'fa-check-circle'],
                    'error'   => ['bg'=>'#fee2e2','fg'=>'#ef4444','icon'=>'fa-circle-xmark'],
                    'warning' => ['bg'=>'#fef9c3','fg'=>'#ca8a04','icon'=>'fa-triangle-exclamation'],
                    'info'    => ['bg'=>'#e0f2fe','fg'=>'#0284c7','icon'=>'fa-circle-info']
                ];

                $link_labels = [
                    'laporan'  => ['label'=>'Laporan Penjualan', 'icon'=>'fa-chart-line'],
                    'produk/verifikasi' => ['label'=>'Verifikasi Produk', 'icon'=>'fa-clipboard-check'],
                    'produk'   => ['label'=>'Produk', 'icon'=>'fa-box-open'],
                    'tenant'   => ['label'=>'Tenant', 'icon'=>'fa-store'],
                    'reseller' => ['label'=>'Reseller', 'icon'=>'fa-users'],
                    'kas'      => ['label'=>'Kas & Keuangan', 'icon'=>'fa-wallet'],
                    'dashboard'=> ['label'=>'Dashboard', 'icon'=>'fa-gauge'],
                ];

                foreach ($semua_notif as $n):
                    $c = $colors[$n['tipe']] ?? $colors['info'];
                    $status = ($n['is_read'] == 0) ? 'unread' : 'read';
                    $link = getNotifLink($n['judul'], $n['pesan']);

                    // Determine label
                    $lbl = $link_labels['dashboard'];
                    foreach ($link_labels as $key => $val) {
                        if (strpos($link, $key) !== false) { $lbl = $val; break; }
                    }
                ?>
                <div class="notif-item-row <?= $status ?>" data-status="<?= $status ?>" data-id="<?= $n['id'] ?>"
                    data-link="<?= htmlspecialchars($link) ?>" onclick="klikNotif(this)">

                    <div class="notif-icon-wrap" style="background:<?= $c['bg'] ?>; color:<?= $c['fg'] ?>;">
                        <i class="fa-solid <?= $c['icon'] ?>"></i>
                    </div>

                    <div class="notif-body-content">
                        <div class="notif-title-text"><?= htmlspecialchars($n['judul']) ?></div>
                        <div class="notif-msg"><?= htmlspecialchars($n['pesan']) ?></div>
                        <div class="notif-meta">
                            <span><i class="fa-regular fa-clock"></i>
                                <?= date('d M Y, H:i', strtotime($n['tgl_dibuat'])) ?></span>
                            <span class="notif-link-hint">
                                <i class="fa-solid <?= $lbl['icon'] ?>"></i> <?= $lbl['label'] ?>
                            </span>
                        </div>
                    </div>

                    <?php if ($n['is_read'] == 0): ?>
                    <div class="unread-pill"></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; endif; ?>

                <!-- empty state for tab filter -->
                <div id="tab-empty" class="empty-notif" style="display:none;">
                    <i class="fa-regular fa-envelope-open"></i>
                    <p>Tidak ada notifikasi di kategori ini.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// ---- Filter Tab ----
function filterNotif(status, btnEl) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btnEl.classList.add('active');

    const items = document.querySelectorAll('.notif-item-row');
    let visible = 0;
    items.forEach(item => {
        const show = (status === 'all') || (item.dataset.status === status);
        item.style.display = show ? 'flex' : 'none';
        if (show) visible++;
    });

    document.getElementById('tab-empty').style.display = (visible === 0 && items.length > 0) ? 'block' : 'none';
}

// ---- Klik item → tandai baca lalu navigasi ----
async function klikNotif(el) {
    const id = el.dataset.id;
    const link = el.dataset.link;
    const status = el.dataset.status;
    const adminId = <?= $admin_id ?>;

    if (status === 'unread') {
        try {
            // URL disesuaikan dengan folder aksi/ di dalam notifikasi/
            await fetch('aksi/baca-notif.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `id=${id}&admin_id=${adminId}`
            });
        } catch (e) {
            console.error('Fetch error:', e);
        }
    }
    // Pindah halaman
    window.location.href = link;
}

// ---- Tandai Semua Dibaca ----
async function tandaiSemuaDibaca() {
    const btn = document.getElementById('btnMarkAll');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    }
    const adminId = <?= $admin_id ?>;

    try {
        // URL disesuaikan dengan folder aksi/ di dalam notifikasi/
        await fetch('aksi/baca-notif.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `action=all&admin_id=${adminId}`
        });
        location.reload();
    } catch (e) {
        console.error('Fetch error:', e);
        location.reload();
    }
}
</script>