<?php
session_start();

// HAPUS SEMUA SESSION
$_SESSION = [];
session_unset();
session_destroy();

// REDIRECT KE LOGIN DENGAN FLAG
header("Location: login.php?logout=success");
exit;
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
<script>
Swal.fire({
  icon: 'success',
  title: 'Berhasil Logout',
  text: 'Anda telah keluar dari sistem.',
  timer: 2000,
  showConfirmButton: false
});
</script>
<?php endif; ?>
