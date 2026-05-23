<?php
session_start();

// 1. Hapus hanya session khusus tenant agar tidak mengganggu session admin (jika ada di browser yang sama)
if (isset($_SESSION['tenant_session'])) {
    unset($_SESSION['tenant_session']);
}

// Opsional: Hapus seluruh session jika Anda ingin benar-benar membersihkan semuanya
// session_unset();
// session_destroy();

// 2. Bersihkan Cookie "Ingat Saya" (Remember Me)
// Set waktu kedaluwarsa ke masa lalu (time() - 3600) agar browser otomatis menghapusnya
if (isset($_COOKIE['tenant_username'])) {
    setcookie('tenant_username', '', time() - 3600, "/");
}
if (isset($_COOKIE['tenant_password'])) {
    setcookie('tenant_password', '', time() - 3600, "/");
}

// 3. Redirect kembali ke halaman login tenant
// Asumsi file logout.php dan login.php berada di folder yang sama (tenant/auth/)
header("Location: login.php");
exit;
?>