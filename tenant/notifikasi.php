<?php
session_start();
include '../config/database.php';
$page_title = 'Semua Notifikasi';
$active_menu = 'notifikasi';
include 'includes/header.php';

$tid = $t['id'];

// Ambil semua notifikasi
$query = $conn->query("SELECT * FROM notifikasi_tenant WHERE tenant_id=$tid ORDER BY tgl_dibuat DESC LIMIT 100");

$semua_notif = [];
$count_unread = 0;
$count_read = 0;

if ($query) {
    while ($n = $query->fetch_assoc()) {
        $semua_notif[] = $n;
        if ($n['is_read'] == 0) {
            $count_unread++;
        } else {
            $count_read++;
        }
    }
}
$count_all = count($semua_notif);
?>

<style>
/* DIUBAH: Menghilangkan max-width agar full memenuhi content */
.notif-container {
    width: 100%;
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
    padding: 20px 24px 0 24px;
    background: #fafbfc;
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
    background: #e0f2fe;
    color: #0284c7;
    border: 1px solid #bae6fd;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: 0.2s;
}

.btn-mark-all:hover {
    background: #bae6fd;
}

/* --- WHATSAPP STYLE TABS --- */
.notif-tabs {
    display: flex;
    gap: 8px;
    padding-bottom: 16px;
    border-bottom: 1px solid #eef0f3;
    overflow-x: auto;
}

.tab-btn {
    background: #f1f5f9;
    color: #64748b;
    border: none;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 6px;
}

.tab-btn:hover {
    background: #e2e8f0;
}

.tab-btn.active {
    background: #e0f2fe;
    color: #0284c7;
}

.badge-count {
    background: #fff;
    color: inherit;
    padding: 2px 6px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 700;
}

.tab-btn.active .badge-count {
    background: #0284c7;
    color: #fff;
}

/* --- NOTIF LIST --- */
.notif-list {
    display: flex;
    flex-direction: column;
}

.notif-item {
    display: flex;
    gap: 16px;
    padding: 20px 24px;
    border-bottom: 1px solid #eef0f3;
    cursor: pointer;
    transition: 0.2s;
    text-decoration: none;
    position: relative;
}

.notif-item:last-child {
    border-bottom: none;
}

.notif-item:hover {
    background: #f8fafc;
}

.notif-item.unread {
    background: #eff6ff;
}

.notif-item.unread:hover {
    background: #e0f2fe;
}

.notif-item.unread .notif-title {
    font-weight: 800;
    color: #0f172a;
}

.notif-item.read .notif-title {
    font-weight: 600;
    color: #475569;
}

.unread-dot {
    width: 10px;
    height: 10px;
    background: #3b82f6;
    border-radius: 50%;
    position: absolute;
    right: 24px;
    top: 24px;
}

.notif-icon {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.notif-content {
    flex: 1;
    padding-right: 20px;
}

.notif-title {
    font-size: 14px;
    margin-bottom: 4px;
}

.notif-message {
    font-size: 13px;
    color: #64748b;
    line-height: 1.5;
    margin-bottom: 8px;
}

.notif-time {
    font-size: 11px;
    color: #94a3b8;
    display: flex;
    align-items: center;
    gap: 4px;
    font-weight: 500;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state i {
    font-size: 48px;
    color: #cbd5e1;
    margin-bottom: 16px;
}

.empty-state p {
    color: #64748b;
    font-size: 14px;
}
</style>

<div class="notif-container">
    <div class="modern-card">
        <div class="modern-card-header">
            <div class="header-top">
                <h3><i class="fa-solid fa-bell"></i> Notifikasi</h3>
                <?php if ($count_unread > 0): ?>
                <button onclick="tandaiSemuaDibaca(<?= $tid ?>)" class="btn-mark-all">
                    <i class="fa-solid fa-check-double"></i> Tandai Semua Dibaca
                </button>
                <?php endif; ?>
            </div>

            <div class="notif-tabs">
                <button class="tab-btn active" onclick="filterNotif('all', this)">
                    Semua <span class="badge-count" id="count-all"><?= $count_all ?></span>
                </button>
                <button class="tab-btn" onclick="filterNotif('unread', this)">
                    Belum Dibaca <span class="badge-count" id="count-unread"><?= $count_unread ?></span>
                </button>
                <button class="tab-btn" onclick="filterNotif('read', this)">
                    Sudah Dibaca <span class="badge-count" id="count-read"><?= $count_read ?></span>
                </button>
            </div>
        </div>

        <div class="notif-list" id="notifListContainer">
            <?php if ($count_all === 0): ?>
            <div class="empty-state">
                <i class="fa-regular fa-bell-slash"></i>
                <p>Belum ada notifikasi saat ini.</p>
            </div>
            <?php endif; ?>

            <?php 
            $colors = [
                'success' => ['bg'=>'#d1fae5','fg'=>'#10b981','icon'=>'fa-check'],
                'error'   => ['bg'=>'#fee2e2','fg'=>'#ef4444','icon'=>'fa-xmark'],
                'warning' => ['bg'=>'#fef08a','fg'=>'#eab308','icon'=>'fa-exclamation'],
                'info'    => ['bg'=>'#e0f2fe','fg'=>'#0284c7','icon'=>'fa-info']
            ];

            foreach ($semua_notif as $n): 
                $c = $colors[$n['tipe']] ?? $colors['info'];
                $status_class = ($n['is_read'] == 0) ? 'unread' : 'read';
                
                $link_tujuan = 'produk.php';
            ?>
            <a href="javascript:void(0)"
                onclick="klikNotif(<?= $n['id'] ?>, '<?= $status_class ?>', this, '<?= $link_tujuan ?>')"
                class="notif-item <?= $status_class ?>" data-status="<?= $status_class ?>">

                <div class="notif-icon" style="background: <?= $c['bg'] ?>; color: <?= $c['fg'] ?>;">
                    <i class="fa-solid <?= $c['icon'] ?>"></i>
                </div>
                <div class="notif-content">
                    <div class="notif-title"><?= htmlspecialchars($n['judul']) ?></div>
                    <div class="notif-message"><?= htmlspecialchars($n['pesan']) ?></div>
                    <div class="notif-time">
                        <i class="fa-regular fa-clock"></i>
                        <?= date('d M Y, H:i', strtotime($n['tgl_dibuat'])) ?>
                    </div>
                </div>
                <?php if ($n['is_read'] == 0): ?>
                <div class="unread-dot"></div>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function filterNotif(status, btnElement) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    btnElement.classList.add('active');

    const items = document.querySelectorAll('.notif-item');
    let visibleCount = 0;

    items.forEach(item => {
        if (status === 'all') {
            item.style.display = 'flex';
            visibleCount++;
        } else if (item.getAttribute('data-status') === status) {
            item.style.display = 'flex';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    let emptyState = document.getElementById('tab-empty-state');
    if (visibleCount === 0 && items.length > 0) {
        if (!emptyState) {
            emptyState = document.createElement('div');
            emptyState.id = 'tab-empty-state';
            emptyState.className = 'empty-state';
            emptyState.innerHTML =
                `<i class="fa-regular fa-envelope-open"></i><p>Tidak ada notifikasi di kategori ini.</p>`;
            document.getElementById('notifListContainer').appendChild(emptyState);
        }
        emptyState.style.display = 'block';
    } else if (emptyState) {
        emptyState.style.display = 'none';
    }
}

async function klikNotif(id, currentStatus, element, urlTujuan) {
    if (currentStatus === 'unread') {
        try {
            await fetch('aksi/baca-notif.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'id=' + id
            });

            element.classList.remove('unread');
            element.classList.add('read');
            element.setAttribute('data-status', 'read');

            const dot = element.querySelector('.unread-dot');
            if (dot) dot.remove();

            const unreadBadge = document.getElementById('count-unread');
            const readBadge = document.getElementById('count-read');

            let unreadCount = parseInt(unreadBadge.innerText);
            let readCount = parseInt(readBadge.innerText);

            if (unreadCount > 0) unreadBadge.innerText = unreadCount - 1;
            readBadge.innerText = readCount + 1;

        } catch (e) {
            console.error("Gagal menandai dibaca", e);
        }
    }
    window.location.href = urlTujuan;
}

function tandaiSemuaDibaca(tenantId) {
    const btn = document.querySelector('.btn-mark-all');
    if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

    fetch('aksi/tandai-semua-dibaca.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            // Mengirimkan ID tenant ke PHP
            body: 'tenant_id=' + tenantId
        })
        .then(res => res.json())
        .then(d => {
            if (d.success) {
                location.reload();
            } else {
                let errorMsg = d.pesan ? d.pesan : 'Terjadi kesalahan saat menandai notifikasi.';
                Swal.fire('Gagal', errorMsg, 'error');
                if (btn) btn.innerHTML = '<i class="fa-solid fa-check-double"></i> Tandai Semua Dibaca';
            }
        })
        .catch(e => {
            console.error("Gagal memproses", e);
            location.reload();
        });
}
</script>

<?php include 'includes/footer.php'; ?>