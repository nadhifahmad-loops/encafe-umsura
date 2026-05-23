<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/log_activity.php';

$username = $_SESSION['user_session']['username'] ?? 'Admin';
$email    = 'Administrator';
$admin_id = 0;

if ($username !== 'admin') {
    $username_safe = mysqli_real_escape_string($conn, $username);
    // Pastikan hanya ambil akun dengan role='admin' agar admin_id tidak salah ambil kasir
    $q = mysqli_query($conn, "SELECT id, email FROM admin WHERE username='$username_safe' AND role='admin' LIMIT 1");
    if ($data = mysqli_fetch_assoc($q)) {
        $email    = $data['email'];
        $admin_id = $data['id'];
    }
}

$initial = strtoupper(substr($username, 0, 1));
$page    = $page ?? 'Dashboard';

// Helper: tentukan URL tujuan dari isi notifikasi
function getNotifLinkHeader($judul, $pesan) {
    $text = strtolower($judul . ' ' . $pesan);
    if (strpos($text, 'transaksi') !== false || strpos($text, 'penjualan') !== false || strpos($text, 'laporan') !== false)
        return BASE_URL . 'admin/laporan/index.php';
    if (strpos($text, 'verifikasi produk') !== false || strpos($text, 'produk baru') !== false)
        return BASE_URL . 'admin/produk/verifikasi.php';
    if (strpos($text, 'produk') !== false)
        return BASE_URL . 'admin/produk/index.php';
    if (strpos($text, 'tenant') !== false || strpos($text, 'umkm') !== false)
        return BASE_URL . 'admin/tenant/index.php';
    if (strpos($text, 'reseller') !== false)
        return BASE_URL . 'admin/reseller/index.php';
    if (strpos($text, 'kas') !== false || strpos($text, 'keuangan') !== false)
        return BASE_URL . 'admin/kas/index.php';
    return BASE_URL . 'admin/dashboard.php';
}

$notif_count     = 0;
$notifs_dropdown = null;

if ($admin_id > 0) {
    $qNotifCount = $conn->query("SELECT COUNT(*) FROM notifikasi_admin WHERE admin_id='$admin_id' AND is_read=0");
    if ($qNotifCount) $notif_count = $qNotifCount->fetch_row()[0];

    $notifs_dropdown = $conn->query("SELECT * FROM notifikasi_admin WHERE admin_id='$admin_id' ORDER BY tgl_dibuat DESC LIMIT 6");
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
    :root {
        --sidebar-width: 240px;
        --header-height: 65px;
        --brand-green: #0a6b4e;
        --text-main: #333333;
        --text-muted: #6b7280;
    }

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    /* ===== HEADER ===== */
    .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 30px;
        height: var(--header-height);
        background: rgba(255, 255, 255, .95);
        backdrop-filter: blur(12px);
        border-bottom: 1px solid #e2e8f0;
        position: fixed;
        top: 0;
        left: var(--sidebar-width);
        right: 0;
        z-index: 998;
    }

    .page-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .status-dot {
        width: 8px;
        height: 8px;
        background: #22c55e;
        border-radius: 50%;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, .2);
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        50% {
            opacity: .5
        }
    }

    .page-title {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-main);
    }

    .header-right-actions {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    /* ===== NOTIF BUTTON ===== */
    .notif-dropdown-wrapper {
        position: relative;
    }

    .t-notif-btn {
        position: relative;
        width: 38px;
        height: 38px;
        background: #f5f7fa;
        border: none;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: var(--text-muted);
        font-size: 16px;
        transition: 0.2s;
    }

    .t-notif-btn:hover {
        background: #eef0f3;
        color: var(--brand-green);
    }

    .t-notif-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: #ef4444;
        color: white;
        font-size: 10px;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 20px;
        border: 2px solid white;
        line-height: 1;
        min-width: 18px;
        text-align: center;
    }

    /* ===== DROPDOWN PANEL ===== */
    .notif-dropdown {
        position: absolute;
        top: 50px;
        right: 0;
        width: 360px;
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
        border: 1px solid #eef0f3;
        display: none;
        flex-direction: column;
        z-index: 1001;
        overflow: hidden;
        transform-origin: top right;
        animation: scaleIn 0.18s ease;
    }

    .notif-dropdown.show {
        display: flex;
    }

    @keyframes scaleIn {
        from {
            opacity: 0;
            transform: scale(0.94) translateY(-4px);
        }

        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    .nd-header {
        padding: 16px 18px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #fafbfc;
    }

    .nd-header-left {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nd-header h4 {
        margin: 0;
        font-size: 14px;
        font-weight: 800;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .nd-header h4 i {
        color: var(--brand-green);
    }

    .nd-unread-pill {
        background: #ef4444;
        color: #fff;
        font-size: 10px;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 20px;
    }

    .nd-mark-all {
        font-size: 12px;
        color: var(--brand-green);
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 6px;
        padding: 4px 10px;
        cursor: pointer;
        font-weight: 600;
        font-family: 'Plus Jakarta Sans', sans-serif;
        transition: 0.15s;
        white-space: nowrap;
    }

    .nd-mark-all:hover {
        background: #dcfce7;
    }

    /* ===== NOTIF ITEMS ===== */
    .nd-body {
        max-height: 340px;
        overflow-y: auto;
    }

    .nd-body::-webkit-scrollbar {
        width: 4px;
    }

    .nd-body::-webkit-scrollbar-thumb {
        background: #e2e8f0;
        border-radius: 4px;
    }

    .nd-item {
        display: flex;
        gap: 12px;
        padding: 14px 18px;
        border-bottom: 1px solid #f8fafc;
        cursor: pointer;
        transition: background 0.15s;
        text-decoration: none;
        position: relative;
    }

    .nd-item:last-child {
        border-bottom: none;
    }

    .nd-item:hover {
        background: #f8fafc;
    }

    .nd-item.unread {
        background: #f0f9ff;
    }

    .nd-item.unread:hover {
        background: #e0f2fe;
    }

    .nd-icon {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .nd-text {
        flex: 1;
        min-width: 0;
    }

    .nd-title {
        font-size: 13px;
        color: #1e293b;
        margin-bottom: 3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .nd-item.unread .nd-title {
        font-weight: 700;
    }

    .nd-item.read .nd-title {
        font-weight: 600;
        color: #475569;
    }

    .nd-desc {
        font-size: 12px;
        color: #64748b;
        line-height: 1.4;
        margin-bottom: 4px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .nd-time {
        font-size: 10px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 3px;
    }

    .nd-dot {
        width: 8px;
        height: 8px;
        background: #3b82f6;
        border-radius: 50%;
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        flex-shrink: 0;
    }

    .nd-empty {
        padding: 36px 20px;
        text-align: center;
        color: #94a3b8;
    }

    .nd-empty i {
        font-size: 28px;
        display: block;
        margin-bottom: 10px;
    }

    .nd-empty p {
        font-size: 13px;
        margin: 0;
    }

    .nd-footer {
        padding: 12px 18px;
        border-top: 1px solid #f1f5f9;
        background: #fafbfc;
        text-align: center;
    }

    .nd-footer a {
        font-size: 13px;
        font-weight: 700;
        color: var(--brand-green);
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .nd-footer a:hover {
        text-decoration: underline;
    }

    /* ===== PROFILE ===== */
    .profile {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 6px 12px;
        border-radius: 10px;
        cursor: pointer;
        position: relative;
    }

    .profile:hover {
        background: #f1f5f9;
    }

    .profile-name {
        font-size: 13px;
        font-weight: 700;
    }

    .profile-role {
        font-size: 10px;
        color: #64748b;
    }

    .avatar {
        width: 34px;
        height: 34px;
        background: var(--brand-green);
        color: #fff;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
    }

    .profile-dropdown {
        position: absolute;
        top: 55px;
        right: 0;
        width: 200px;
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 25px rgba(0, 0, 0, .1);
        padding: 8px;
        opacity: 0;
        pointer-events: none;
        transform: translateY(10px);
        transition: .2s;
    }

    .profile.open .profile-dropdown {
        opacity: 1;
        pointer-events: auto;
        transform: translateY(0);
    }

    .dropdown-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
    }

    .dropdown-link:hover {
        background: #f1f5f9;
        color: var(--brand-green);
    }

    .dropdown-link.logout {
        color: #e11d48;
        border-top: 1px solid #f1f5f9;
        margin-top: 5px;
    }
    </style>
</head>

<body>

    <header class="admin-header">
        <div class="page-info">
            <div class="status-dot"></div>
            <span class="page-title"><?= htmlspecialchars($page) ?></span>
        </div>

        <div class="header-right-actions">

            <!-- ===== DROPDOWN NOTIFIKASI ===== -->
            <div class="notif-dropdown-wrapper">
                <button class="t-notif-btn" id="notifToggle" title="Notifikasi">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($notif_count > 0): ?>
                    <span class="t-notif-badge" id="headerNotifBadge"><?= $notif_count ?></span>
                    <?php endif; ?>
                </button>

                <div class="notif-dropdown" id="notifDropdown">
                    <!-- Header panel -->
                    <div class="nd-header">
                        <div class="nd-header-left">
                            <h4><i class="fa-solid fa-bell"></i> Notifikasi</h4>
                            <?php if ($notif_count > 0): ?>
                            <span class="nd-unread-pill"><?= $notif_count ?> baru</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($notif_count > 0): ?>
                        <button class="nd-mark-all" onclick="headerMarkAllRead(event)">
                            <i class="fa-solid fa-check-double"></i> Baca semua
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- List notif -->
                    <div class="nd-body">
                        <?php
                    $n_colors = [
                        'success' => ['bg'=>'#d1fae5','fg'=>'#10b981','icon'=>'fa-check-circle'],
                        'error'   => ['bg'=>'#fee2e2','fg'=>'#ef4444','icon'=>'fa-circle-xmark'],
                        'warning' => ['bg'=>'#fef9c3','fg'=>'#ca8a04','icon'=>'fa-triangle-exclamation'],
                        'info'    => ['bg'=>'#e0f2fe','fg'=>'#0284c7','icon'=>'fa-circle-info']
                    ];

                    if ($notifs_dropdown && $notifs_dropdown->num_rows === 0):
                    ?>
                        <div class="nd-empty">
                            <i class="fa-regular fa-bell-slash"></i>
                            <p>Belum ada notifikasi</p>
                        </div>
                        <?php elseif ($notifs_dropdown):
                        while ($n = $notifs_dropdown->fetch_assoc()):
                            $is_unread = ($n['is_read'] == 0);
                            $c = $n_colors[$n['tipe']] ?? $n_colors['info'];
                            $dest_link = getNotifLinkHeader($n['judul'], $n['pesan']);
                    ?>
                        <div class="nd-item <?= $is_unread ? 'unread' : 'read' ?>" data-id="<?= $n['id'] ?>"
                            data-unread="<?= $is_unread ? '1' : '0' ?>" data-link="<?= htmlspecialchars($dest_link) ?>"
                            onclick="headerKlikNotif(this)">

                            <div class="nd-icon" style="background:<?= $c['bg'] ?>; color:<?= $c['fg'] ?>;">
                                <i class="fa-solid <?= $c['icon'] ?>"></i>
                            </div>
                            <div class="nd-text">
                                <div class="nd-title"><?= htmlspecialchars($n['judul']) ?></div>
                                <div class="nd-desc"><?= htmlspecialchars($n['pesan']) ?></div>
                                <div class="nd-time">
                                    <i class="fa-regular fa-clock"></i>
                                    <?= date('d M, H:i', strtotime($n['tgl_dibuat'])) ?>
                                </div>
                            </div>
                            <?php if ($is_unread): ?>
                            <div class="nd-dot"></div>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; endif; ?>
                    </div>

                    <div class="nd-footer">
                        <a href="<?= BASE_URL ?>admin/notifikasi/index.php">
                            Lihat Semua Notifikasi <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- ===== PROFIL ADMIN ===== -->
            <div class="profile" id="profileToggle">
                <div class="avatar"><?= $initial ?></div>
                <div>
                    <div class="profile-name"><?= htmlspecialchars($username) ?></div>
                    <div class="profile-role"><?= htmlspecialchars($email) ?></div>
                </div>
                <i class="fas fa-chevron-down" style="font-size:10px;color:#94a3b8"></i>
                <div class="profile-dropdown">
                    <a href="<?= BASE_URL ?>admin/ganti-password.php" class="dropdown-link">
                        <i class="fas fa-shield-alt"></i> Keamanan
                    </a>
                    <a href="javascript:void(0)" onclick="confirmLogout()" class="dropdown-link logout">
                        <i class="fas fa-power-off"></i> Logout
                    </a>
                </div>
            </div>

        </div>
    </header>

    <script>
    // ---- Toggle Dropdown Notif ----
    const notifBtn = document.getElementById('notifToggle');
    const notifDrop = document.getElementById('notifDropdown');

    if (notifBtn && notifDrop) {
        notifBtn.addEventListener('click', e => {
            e.stopPropagation();
            notifDrop.classList.toggle('show');
        });
        document.addEventListener('click', e => {
            if (!notifDrop.contains(e.target) && !notifBtn.contains(e.target)) {
                notifDrop.classList.remove('show');
            }
        });
    }

    // ---- Klik item notif di dropdown → tandai baca + navigasi ----
    async function headerKlikNotif(el) {
        const id = el.dataset.id;
        const isUnread = el.dataset.unread === '1';
        const link = el.dataset.link;

        if (isUnread) {
            try {
                await fetch('<?= BASE_URL ?>admin/aksi/baca-notif.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'id=' + id
                });
            } catch (e) {
                /* tetap navigasi */
            }
        }
        window.location.href = link;
    }

    // ---- Tandai Semua Dibaca dari header ----
    async function headerMarkAllRead(e) {
        e.stopPropagation();
        try {
            await fetch('<?= BASE_URL ?>admin/aksi/baca-notif.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'action=all'
            });
            location.reload();
        } catch (err) {
            location.reload();
        }
    }

    // ---- Toggle Profil ----
    const profile = document.getElementById('profileToggle');
    profile.addEventListener('click', e => {
        e.stopPropagation();
        profile.classList.toggle('open');
    });
    document.addEventListener('click', () => profile.classList.remove('open'));

    function confirmLogout() {
        Swal.fire({
            title: 'Logout?',
            text: 'Keluar dari admin?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Logout',
            confirmButtonColor: '#e11d48',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (r.isConfirmed) location.href = '<?= BASE_URL ?>auth/logout.php';
        });
    }

    // legacy alias — digunakan jika halaman lain masih memanggil tandaiSemuaDibaca()
    async function tandaiSemuaDibaca() {
        await headerMarkAllRead({
            stopPropagation: () => {}
        });
    }
    </script>