<?php
session_start();
include '../config/database.php';
$page_title = 'Profil Toko';
$active_menu = 'profil';

$tid = $_SESSION['tenant_session']['id'];

// Data tenant dan akun
$tenant = $conn->query("SELECT * FROM tenant WHERE id=$tid")->fetch_assoc();
// Mencari data entah itu berdasarkan tenant_id atau id akun itu sendiri
$akun   = $conn->query("SELECT * FROM tenant_akun WHERE tenant_id=$tid OR id=$tid LIMIT 1")->fetch_assoc();

// Baris bantuan untuk mengecek apakah datanya benar-benar ketemu
if (!$akun) {
    die("<div style='padding:20px; color:red;'><b>ERROR:</b> Data akun tidak ditemukan di database untuk ID: $tid. Silakan relogin.</div>");
}

// Handle ganti password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ganti_password') {
    // Tambahkan trim() untuk menghapus spasi tidak sengaja di awal/akhir ketikan
    $old = trim($_POST['password_lama'] ?? '');
    $new = trim($_POST['password_baru'] ?? '');
    $confirm = trim($_POST['password_konfirmasi'] ?? '');

    // Pastikan variabel $akun benar-benar berisi data
    $db_password = $akun['password'] ?? ''; 
    $is_password_correct = false;

    /* ======================================================
       🔥 MODE DEBUGGING (Buka komentar di bawah ini jika ingin melihat datanya langsung)
    ====================================================== */
    // echo "Password yang Anda Ketik: '" . $old . "'<br>";
    // echo "Password Ketikan versi MD5: '" . md5($old) . "'<br>";
    // echo "Password Asli di Database: '" . $db_password . "'<br>";
    // die("Berhenti di sini untuk ngecek data.");
    /* ====================================================== */

    // 1. Cek apakah password di DB pakai Bcrypt
    if (password_verify($old, $db_password)) {
        $is_password_correct = true;
    } 
    // 2. Cek apakah password di DB pakai MD5
    elseif (md5($old) === $db_password) {
        $is_password_correct = true;
    } 
    // 3. Cek apakah password di DB Plain Text
    elseif ($old === $db_password) {
        $is_password_correct = true;
    }

    // --- PROSES VALIDASI ---
    if (empty($old) || empty($new) || empty($confirm)) {
        $_SESSION['tenant_alert'] = ['type'=>'error','message'=>'Semua field wajib diisi.'];
    } elseif ($new !== $confirm) {
        $_SESSION['tenant_alert'] = ['type'=>'error','message'=>'Password baru tidak cocok.'];
    } elseif (strlen($new) < 6) {
        $_SESSION['tenant_alert'] = ['type'=>'error','message'=>'Password minimal 6 karakter.'];
    } elseif (!$is_password_correct) {
        $_SESSION['tenant_alert'] = ['type'=>'error','message'=>'Password lama salah.'];
    } else {
        // Jika berhasil, hash password baru dengan Bcrypt
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $conn->query("UPDATE tenant_akun SET password='$hash' WHERE id={$akun['id']}");
        $_SESSION['tenant_alert'] = ['type'=>'success','message'=>'Password berhasil diperbarui dengan keamanan tingkat tinggi.'];
    }
    
    header("Location: profil.php"); 
    exit;
}

// Setelah urusan form (post) selesai, baru kita panggil header (cetak HTML)
include 'includes/header.php';
?>

<style>
.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    align-items: start;
}

.modern-card {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #eef0f3;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    overflow: hidden;
}

.modern-card-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eef0f3;
    background: #fafbfc;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modern-card-header h3 {
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
}

.modern-card-header i {
    color: #0a6b4e;
}

.modern-card-body {
    padding: 24px;
}

.info-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.info-item {
    padding: 12px 0;
    border-bottom: 1px solid #eef0f3;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.info-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.info-label {
    font-size: 12px;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-value {
    font-size: 15px;
    color: #1e293b;
    font-weight: 700;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #4b5563;
    margin-bottom: 8px;
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    background: #f9fafb;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-size: 14px;
    outline: none;
    transition: 0.2s;
    font-family: inherit;
}

.form-control:focus {
    background: #fff;
    border-color: #0a6b4e;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

.btn-primary {
    width: 100%;
    background: #0a6b4e;
    color: #fff;
    padding: 14px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: 0.2s;
    margin-top: 10px;
}

.btn-primary:hover {
    background: #085c42;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}

.profile-avatar {
    width: 80px;
    height: 80px;
    border-radius: 20px;
    background: linear-gradient(135deg, #0a6b4e, #10b981);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    margin-bottom: 20px;
    box-shadow: 0 10px 20px rgba(10, 107, 78, 0.3);
}

@media (max-width: 768px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="profile-grid">
    <div class="modern-card">
        <div class="modern-card-header">
            <i class="fa-solid fa-store"></i>
            <h3>Informasi Usaha</h3>
        </div>
        <div class="modern-card-body">
            <div class="profile-avatar">
                <?= strtoupper(substr($tenant['nama_toko'], 0, 1)) ?>
            </div>
            <ul class="info-list">
                <li class="info-item">
                    <span class="info-label">Nama Brand / Toko</span>
                    <span class="info-value"><?= htmlspecialchars($tenant['nama_toko']) ?></span>
                </li>
                <li class="info-item">
                    <span class="info-label">Nama Pemilik</span>
                    <span class="info-value"><?= htmlspecialchars($tenant['nama_pemilik']) ?></span>
                </li>
                <li class="info-item">
                    <span class="info-label">Nomor WhatsApp</span>
                    <span class="info-value"><?= htmlspecialchars($tenant['nomor_wa']) ?></span>
                </li>
                <li class="info-item">
                    <span class="info-label">Username Login</span>
                    <span class="info-value">@<?= htmlspecialchars($akun['username']) ?></span>
                </li>
                <li class="info-item">
                    <span class="info-label">Status Akun</span>
                    <span class="info-value" style="color: #0a6b4e;"><i class="fa-solid fa-circle-check"></i> Aktif
                        (Disetujui)</span>
                </li>
            </ul>
        </div>
    </div>

    <div class="modern-card">
        <div class="modern-card-header">
            <i class="fa-solid fa-shield-halved"></i>
            <h3>Keamanan Akun</h3>
        </div>
        <div class="modern-card-body">
            <form method="POST">
                <input type="hidden" name="action" value="ganti_password">

                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter"
                        required>
                </div>

                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="password_konfirmasi" class="form-control"
                        placeholder="Ulangi password baru" required>
                </div>

                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-lock"></i> Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>