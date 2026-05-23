<?php
session_start();

// Proteksi Admin
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
$page = "Ganti Password";

include '../config/database.php';
require_once 'includes/log_activity.php';

$user_id  = (int) $_SESSION['user_session']['id'];
$admin_id = getAdminId($conn);
$success_message = '';
$error_message = '';

// Proses form ketika di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass_lama = $_POST['password_lama'] ?? '';
    $pass_baru = $_POST['password_baru'] ?? '';
    $pass_konfirmasi = $_POST['password_konfirmasi'] ?? '';

    // VALIDASI BASIC
    if (empty($pass_lama) || empty($pass_baru) || empty($pass_konfirmasi)) {
        $error_message = 'Semua kolom password wajib diisi';
    }
    // VALIDASI KONFIRMASI PASSWORD
    elseif ($pass_baru !== $pass_konfirmasi) {
        $error_message = 'Konfirmasi password tidak cocok';
    }
    // VALIDASI PANJANG PASSWORD
    elseif (strlen($pass_baru) < 6) {
        $error_message = 'Password baru minimal 6 karakter';
    }
    else {
        // AMBIL PASSWORD USER
        $stmt = mysqli_prepare($conn, "SELECT password FROM admin WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

if (!$user) {
            $error_message = 'User tidak ditemukan';
        }
        // VERIFIKASI PASSWORD LAMA DENGAN BCRYPT
        elseif (!password_verify($pass_lama, $user['password'])) {
            $error_message = 'Password lama yang Anda masukkan salah';
        }
        // CEK PASSWORD BARU ≠ PASSWORD LAMA
        elseif (password_verify($pass_baru, $user['password'])) {
            $error_message = 'Password baru tidak boleh sama dengan password lama';
        }
        else {
            // HASH PASSWORD BARU DENGAN BCRYPT (STANDAR AMAN PHP)
            $new_hash = password_hash($pass_baru, PASSWORD_DEFAULT);

            // UPDATE PASSWORD
            $stmtUpdate = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmtUpdate, "si", $new_hash, $user_id);
            $update = mysqli_stmt_execute($stmtUpdate);

            if ($update) {
                $success_message = 'Password Anda berhasil diperbarui!';
                logActivity($conn, $admin_id, 'Ganti Password', 'Admin mengubah password akun sendiri.', 'auth', $user_id, 'warning');
                // Reset form
                $_POST = array();
            } else {
                $error_message = 'Gagal mengupdate password, terjadi kesalahan sistem.';
            }
        }
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<style>
/* ====== GANTI PASSWORD STYLE ====== */
.gp-container {
    max-width: 520px;
    margin: 30px auto;
    background: #ffffff;
    border-radius: 18px;
    border: 1px solid #eef0f3;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
    overflow: hidden;
}

.gp-header {
    text-align: center;
    padding: 35px 30px 20px;
    border-bottom: 1px solid #f1f5f9;
}

.gp-icon-wrapper {
    width: 64px;
    height: 64px;
    background: #f0fdf4;
    color: #0a6b4e;
    border-radius: 16px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    margin-bottom: 16px;
    box-shadow: 0 4px 10px rgba(10, 107, 78, 0.1);
}

.gp-header h2 {
    margin: 0 0 8px 0;
    font-size: 20px;
    font-weight: 800;
    color: #1e293b;
}

.gp-header p {
    margin: 0;
    font-size: 13px;
    color: #64748b;
    line-height: 1.5;
}

.gp-body {
    padding: 30px;
}

.gp-info-box {
    display: flex;
    gap: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 24px;
}

.gp-info-box i {
    color: #3b82f6;
    font-size: 16px;
    margin-top: 2px;
}

.gp-info-box p {
    margin: 0;
    font-size: 12px;
    color: #475569;
    line-height: 1.5;
}

.gp-form-group {
    margin-bottom: 20px;
}

.gp-label {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
}

.gp-label .req {
    color: #ef4444;
}

.gp-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.gp-input-icon {
    position: absolute;
    left: 16px;
    color: #94a3b8;
    font-size: 14px;
    transition: 0.2s;
}

.gp-input {
    width: 100%;
    padding: 12px 42px 12px 40px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    font-weight: 500;
    color: #0f172a;
    transition: all 0.2s;
}

.gp-input::placeholder {
    color: #cbd5e1;
    font-weight: 400;
}

.gp-input:focus {
    outline: none;
    background: #ffffff;
    border-color: #0a6b4e;
    box-shadow: 0 0 0 3px rgba(10, 107, 78, 0.1);
}

.gp-input:focus~.gp-input-icon {
    color: #0a6b4e;
}

.gp-toggle-btn {
    position: absolute;
    right: 14px;
    background: transparent;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    font-size: 14px;
    padding: 4px;
    transition: 0.2s;
}

.gp-toggle-btn:hover {
    color: #475569;
}

.gp-btn-submit {
    width: 100%;
    background: #0a6b4e;
    color: #ffffff;
    border: none;
    padding: 14px;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 700;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: 0.25s;
    margin-top: 10px;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}

.gp-btn-submit:hover {
    background: #08553e;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(10, 107, 78, 0.3);
}

.gp-btn-submit:active {
    transform: translateY(0);
}

.gp-match-text {
    font-size: 12px;
    font-weight: 600;
    margin-top: 6px;
    display: flex;
    align-items: center;
    gap: 5px;
    height: 18px;
    /* Fixed height agar tidak lompat */
}
</style>

<div class="content">
    <div class="gp-container">

        <div class="gp-header">
            <div class="gp-icon-wrapper">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h2>Keamanan Akun</h2>
            <p>Perbarui kata sandi Anda secara berkala untuk menjaga keamanan akun administrator.</p>
        </div>

        <div class="gp-body">
            <div class="gp-info-box">
                <i class="fa-solid fa-circle-info"></i>
                <p>Kata sandi baru harus terdiri dari <strong>minimal 6 karakter</strong>. Sangat disarankan untuk
                    menggunakan kombinasi huruf dan angka.</p>
            </div>

            <form method="POST" action="" id="formPassword" onsubmit="return validasiForm(event)">

                <div class="gp-form-group">
                    <label class="gp-label">Password Saat Ini <span class="req">*</span></label>
                    <div class="gp-input-wrap">
                        <i class="fa-solid fa-lock gp-input-icon"></i>
                        <input type="password" name="password_lama" id="passLama" class="gp-input"
                            placeholder="Ketik kata sandi saat ini" required>
                        <button type="button" class="gp-toggle-btn" onclick="togglePass('passLama', this)">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="gp-form-group">
                    <label class="gp-label">Password Baru <span class="req">*</span></label>
                    <div class="gp-input-wrap">
                        <i class="fa-solid fa-key gp-input-icon"></i>
                        <input type="password" name="password_baru" id="passBaru" class="gp-input"
                            placeholder="Buat kata sandi baru" required minlength="6" oninput="cekKecocokan()">
                        <button type="button" class="gp-toggle-btn" onclick="togglePass('passBaru', this)">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="gp-form-group">
                    <label class="gp-label">Konfirmasi Password Baru <span class="req">*</span></label>
                    <div class="gp-input-wrap">
                        <i class="fa-solid fa-circle-check gp-input-icon"></i>
                        <input type="password" name="password_konfirmasi" id="passKonfirm" class="gp-input"
                            placeholder="Ketik ulang kata sandi baru" required minlength="6" oninput="cekKecocokan()">
                        <button type="button" class="gp-toggle-btn" onclick="togglePass('passKonfirm', this)">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <div id="matchPesan" class="gp-match-text"></div>
                </div>

                <button type="submit" class="gp-btn-submit">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                </button>
            </form>
        </div>

    </div>
</div>

<script>
// Fungsi Hide/Show Password
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
        icon.style.color = '#0a6b4e';
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
        icon.style.color = '#94a3b8';
    }
}

// Cek Kecocokan secara Real-Time
function cekKecocokan() {
    const passBaru = document.getElementById('passBaru').value;
    const passKonfirm = document.getElementById('passKonfirm').value;
    const pesan = document.getElementById('matchPesan');

    if (passKonfirm === "") {
        pesan.innerHTML = "";
        return;
    }

    if (passBaru === passKonfirm) {
        pesan.innerHTML =
            '<i class="fa-solid fa-check" style="color: #10b981;"></i> <span style="color: #10b981;">Password cocok</span>';
    } else {
        pesan.innerHTML =
            '<i class="fa-solid fa-xmark" style="color: #ef4444;"></i> <span style="color: #ef4444;">Password tidak cocok</span>';
    }
}

// Validasi saat tombol submit ditekan
function validasiForm(e) {
    const passBaru = document.getElementById('passBaru').value;
    const passKonfirm = document.getElementById('passKonfirm').value;

    if (passBaru !== passKonfirm) {
        e.preventDefault();
        Swal.fire({
            icon: 'error',
            title: 'Tidak Cocok',
            text: 'Konfirmasi password yang Anda masukkan tidak sesuai!',
            confirmButtonColor: '#0a6b4e'
        });
        return false;
    }

    if (passBaru.length < 6) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Terlalu Pendek',
            text: 'Password minimal harus 6 karakter!',
            confirmButtonColor: '#0a6b4e'
        });
        return false;
    }

    return true;
}

// Handle Notifikasi dari PHP menggunakan SweetAlert2
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($success_message): ?>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil',
        text: '<?= addslashes($success_message) ?>',
        confirmButtonColor: '#0a6b4e'
    });
    <?php elseif ($error_message): ?>
    Swal.fire({
        icon: 'error',
        title: 'Gagal',
        text: '<?= addslashes($error_message) ?>',
        confirmButtonColor: '#ef4444'
    });
    <?php endif; ?>
});
</script>