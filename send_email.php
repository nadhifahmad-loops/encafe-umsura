<?php if(isset($_SESSION['error'])): ?>
<script>
Swal.fire({
    icon: 'error',
    title: 'Oops!',
    text: '<?= $_SESSION['error'] ?>',
});
</script>
<?php unset($_SESSION['error']); endif; ?>
<?php
session_start();
require 'config/email_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Ambil data
    $nama  = htmlspecialchars($_POST['nama']);
    $email = htmlspecialchars($_POST['email']);
    $pesan = htmlspecialchars($_POST['pesan']);

    // Validasi sederhana
    if (empty($nama) || empty($email) || empty($pesan)) {
        $_SESSION['error'] = "Semua field wajib diisi!";
        header("Location: hubungi-kami.php");
        exit();
    }

    // =========================
    // 1. EMAIL KE ADMIN
    // =========================
    $to_admin = "vindarahmatus@gmail.com"; // GANTI EMAIL ADMIN

    $subject_admin = "Pesan Baru dari $nama - Encafe";

    $body_admin = "
        <h2>Pesan Baru dari Website Encafe</h2>
        <hr>
        <p><strong>Nama:</strong> $nama</p>
        <p><strong>Email:</strong> $email</p>
        <hr>
        <p><strong>Isi Pesan:</strong></p>
        <p>$pesan</p>
    ";

    // =========================
    // 2. AUTO REPLY KE USER
    // =========================
    $subject_user = "Pesan Anda telah diterima - Encafe";

    $body_user = "
        <h2>Halo $nama 👋</h2>
        <p>Terima kasih telah menghubungi <strong>Encafe UMSURA</strong>.</p>
        <p>Kami telah menerima pesan Anda dan akan segera membalasnya.</p>

        <br>
        <p><strong>Pesan Anda:</strong></p>
        <blockquote>$pesan</blockquote>

        <br>
        <p>Salam hangat,</p>
        <p><strong>Tim Encafe ☕</strong></p>
    ";

    // =========================
    // KIRIM EMAIL
    // =========================
    $send_admin = send_email($to_admin, $subject_admin, $body_admin);
    $send_user  = send_email($email, $subject_user, $body_user);

    if ($send_admin) {
        $_SESSION['success'] = "Pesan berhasil dikirim! Kami akan segera menghubungi Anda.";
    } else {
        $_SESSION['error'] = "Gagal mengirim pesan. Coba lagi nanti.";
    }

    header("Location: hubungi-kami.php");
    exit();

} else {
    header("Location: hubungi-kami.php");
    exit();
}