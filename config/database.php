<?php
date_default_timezone_set('Asia/Jakarta');

/* =========================
   ENV DETECTION
========================= */
$is_local = in_array($_SERVER['SERVER_NAME'], ['localhost', '127.0.0.1']);

/* =========================
   DATABASE CONFIG
========================= */
$host = "localhost";

if ($is_local) {
    $user = "root";
    $pass = "";
    $db   = "enginee4_wonosunyo_db";
} else {
    $user = "enginee4_wonosunyo_betro";
    $pass = "8zu%1ML!&&ec[gAl";
    $db   = "enginee4_wonosunyo_db";
}

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

/* =========================
   BASE URL (FIXED PRODUCTION SAFE)
========================= */
$protocol = $is_local ? "http://" : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://");

/*
   FIX IMPORTANT:
   Jangan pakai SCRIPT_NAME karena bisa beda folder.
   Gunakan root project berbasis folder eksplisit.
*/
$host_url = $_SERVER['HTTP_HOST'];

/*
   AUTO DETECT PROJECT ROOT
   contoh:
   http://localhost/encafe/
   https://domain.com/
*/


$script_name = $_SERVER['SCRIPT_NAME'];

/*
   Ambil folder project
   contoh:
   /encafe/admin/dashboard.php → /encafe/
*/
$project_folder = explode('/', trim($script_name, '/'))[0];

if ($is_local) {
    $base_url = $protocol . $host_url . "/" . $project_folder . "/";
} else {
    $base_url = $protocol . $host_url . "/";
}

/* =========================
   GLOBAL DEFINE (IMPORTANT)
========================= */
if (!defined('BASE_URL')) {
    define('BASE_URL', $base_url);
}
?>