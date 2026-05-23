<?php
session_start();
include __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_session'])) {
    echo '<div style="padding:10px;color:#e11d48;">Unauthorized</div>';
    exit;
}

// =====================================================================
// BUG FIX: versi lama langsung interpolasi $_GET['q'] ke SQL → SQL Injection
// Sekarang pakai prepared statement dengan LIKE parameter yang aman
// =====================================================================
$q    = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';

$stmt = mysqli_prepare($conn,
    "SELECT id, nama_lengkap FROM reseller WHERE nama_lengkap LIKE ? ORDER BY nama_lengkap ASC LIMIT 50"
);
mysqli_stmt_bind_param($stmt, 's', $like);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($res) === 0) {
    echo '<div style="padding:16px;text-align:center;color:#94a3b8;">Reseller tidak ditemukan</div>';
    exit;
}

while ($r = mysqli_fetch_assoc($res)):
?>
<div onclick="pilihReseller(<?= (int)$r['id'] ?>, '<?= addslashes(htmlspecialchars($r['nama_lengkap'])) ?>')"
     style="padding:10px 14px;border-bottom:1px solid #eee;cursor:pointer;transition:background .15s;"
     onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
    <?= htmlspecialchars($r['nama_lengkap']) ?>
</div>
<?php endwhile;

mysqli_stmt_close($stmt);
?>
