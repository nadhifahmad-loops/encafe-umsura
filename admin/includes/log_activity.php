<?php
/**
 * Helper: Catat aktivitas admin ke tabel admin_activity_log
 *
 * @param mysqli  $conn       Koneksi database
 * @param int     $admin_id   ID admin (dari tabel admin WHERE role='admin')
 * @param string  $aksi       Nama singkat aksi, cth: "Approve Tenant"
 * @param string  $detail     Deskripsi detail aktivitas
 * @param string  $modul      Nama modul: tenant, produk, laporan, kas, reseller, dll
 * @param int|null $target_id ID data yang menjadi target aksi
 * @param string  $tipe       info | success | warning | danger
 */
function logActivity($conn, $admin_id, $aksi, $detail = '', $modul = '', $target_id = null, $tipe = 'info')
{
    if (empty($admin_id) || $admin_id <= 0) return;

    // Ambil IP address (dukung IPv6 & proxy)
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['HTTP_X_REAL_IP']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '';
    // Jika ada beberapa IP (proxy chain), ambil yang pertama
    if (strpos($ip, ',') !== false) {
        $ip = trim(explode(',', $ip)[0]);
    }

    $ua         = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $url        = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
                . '://' . ($_SERVER['HTTP_HOST'] ?? '')
                . ($_SERVER['REQUEST_URI'] ?? '');

    $admin_id_i  = (int)$admin_id;
    $aksi_s      = mysqli_real_escape_string($conn, substr($aksi, 0, 150));
    $detail_s    = mysqli_real_escape_string($conn, $detail);
    $modul_s     = mysqli_real_escape_string($conn, substr($modul, 0, 50));
    $target_s    = ($target_id !== null) ? (int)$target_id : 'NULL';
    $tipe_s      = in_array($tipe, ['info','success','warning','danger']) ? $tipe : 'info';
    $ip_s        = mysqli_real_escape_string($conn, substr($ip, 0, 45));
    $ua_s        = mysqli_real_escape_string($conn, substr($ua, 0, 255));
    $url_s       = mysqli_real_escape_string($conn, substr($url, 0, 255));

    mysqli_query($conn, "
        INSERT INTO admin_activity_log
            (admin_id, aksi, detail, modul, target_id, tipe, ip_address, user_agent, url, created_at)
        VALUES
            ($admin_id_i, '$aksi_s', '$detail_s', '$modul_s', $target_s, '$tipe_s', '$ip_s', '$ua_s', '$url_s', NOW())
    ");
}

/**
 * Helper: Ambil admin_id dari session — hanya untuk role='admin'
 * Gunakan setelah header.php di-include (karena $admin_id sudah tersedia di scope itu),
 * atau panggil sendiri di action file sebelum include header.
 *
 * @param mysqli $conn
 * @return int   0 jika bukan admin
 */
function getAdminId($conn)
{
    if (!isset($_SESSION['user_session'])) return 0;
    $sess = $_SESSION['user_session'];
    if (($sess['role'] ?? '') !== 'admin') return 0;

    $username = mysqli_real_escape_string($conn, $sess['username'] ?? '');
    $q = mysqli_query($conn, "SELECT id FROM admin WHERE username='$username' AND role='admin' LIMIT 1");
    if ($q && $row = mysqli_fetch_assoc($q)) {
        return (int)$row['id'];
    }
    return 0;
}
