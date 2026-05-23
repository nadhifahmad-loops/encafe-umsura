<?php
/**
 * Helper: Catat aktivitas admin ke tabel admin_activity_log
 * 
 * Cara pakai:
 *   require_once __DIR__ . '/../config/activity_log.php';
 *   catat_aktivitas($conn, $admin_id, 'Approve Tenant', 'Menyetujui tenant "Warung Pak Budi"', 'tenant', 5, 'approve');
 */

function catat_aktivitas($conn, $admin_id, $aksi, $detail = '', $modul = '', $target_id = null, $tipe = 'info') {
    if (!$admin_id || $admin_id <= 0) return false;

    $ip          = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $ip          = explode(',', $ip)[0];
    $user_agent  = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $url         = $_SERVER['REQUEST_URI'] ?? '';

    $admin_id   = (int) $admin_id;
    $aksi       = mysqli_real_escape_string($conn, $aksi);
    $detail     = mysqli_real_escape_string($conn, $detail);
    $modul      = mysqli_real_escape_string($conn, $modul);
    $target_id  = $target_id !== null ? (int) $target_id : 'NULL';
    $tipe       = mysqli_real_escape_string($conn, $tipe);
    $ip         = mysqli_real_escape_string($conn, substr($ip, 0, 45));
    $user_agent = mysqli_real_escape_string($conn, substr($user_agent, 0, 255));
    $url        = mysqli_real_escape_string($conn, substr($url, 0, 255));

    $target_sql = ($target_id === 'NULL') ? 'NULL' : "'$target_id'";

    $sql = "INSERT INTO admin_activity_log 
            (admin_id, aksi, detail, modul, target_id, tipe, ip_address, user_agent, url, created_at)
            VALUES 
            ('$admin_id', '$aksi', '$detail', '$modul', $target_sql, '$tipe', '$ip', '$user_agent', '$url', NOW())";

    return mysqli_query($conn, $sql);
}
