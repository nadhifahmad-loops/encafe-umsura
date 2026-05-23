<?php
session_start();
include '../config/database.php';
include '../config/email_config.php';

$error = '';
$success = '';
$email = '';
$step = 1;

function check_rate_limit($conn, $email) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM password_resets WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] < MAX_RESET_REQUESTS_PER_HOUR;
}

if (isset($_POST['request_reset'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = "Email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, email FROM admin WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            if (!check_rate_limit($conn, $email)) {
                $error = "Terlalu banyak permintaan. Silakan coba lagi dalam 1 jam.";
            } else {
                $token = bin2hex(random_bytes(32));
                $user_id = $row['id'];
                $username = $row['username'];
                $expires_at = date('Y-m-d H:i:s', time() + RESET_TOKEN_EXPIRY);
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                
                $delete_stmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE user_id = ? AND used = 0");
                mysqli_stmt_bind_param($delete_stmt, "i", $user_id);
                mysqli_stmt_execute($delete_stmt);
                
                $insert_stmt = mysqli_prepare($conn, "INSERT INTO password_resets (user_id, email, token, expires_at, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($insert_stmt, "isssss", $user_id, $email, $token, $expires_at, $ip_address, $user_agent);
                
                if (mysqli_stmt_execute($insert_stmt)) {
                    $log_stmt = mysqli_prepare($conn, "INSERT INTO password_audit_log (user_id, action, email, ip_address, user_agent) VALUES (?, 'reset_requested', ?, ?, ?)");
                    mysqli_stmt_bind_param($log_stmt, "isss", $user_id, $email, $ip_address, $user_agent);
                    mysqli_stmt_execute($log_stmt);
                    
                    $resetLink = APP_URL . "/auth/reset-password.php?token=" . $token;
                    $emailBody = get_reset_email_template($username, $resetLink);
                    $emailSent = send_email($email, "Reset Password - UMKM Wonosunyo", $emailBody);
                    
                    if ($emailSent) {
                        $success = "Link reset password telah dikirim ke <strong>" . htmlspecialchars($email) . "</strong>";
                        $step = 2;
                        $email = '';
                    } else {
                        $error = "Gagal mengirim email. Silakan coba lagi.";
                    }
                } else {
                    $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
                }
            }
        } else {
            $error = "Email <strong>" . htmlspecialchars($email) . "</strong> tidak terdaftar.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Lupa Password - UMKM Wonosunyo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    html,
    body {
        height: 100vh;
        overflow: hidden;
    }

    body {
        background: linear-gradient(135deg, #0a6b4e 0%, #0f8f68 50%, #14a67d 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        position: relative;
    }

    body::before,
    body::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        opacity: 0.1;
        pointer-events: none;
    }

    body::before {
        width: 300px;
        height: 300px;
        background: white;
        top: -150px;
        right: -75px;
        animation: float 6s ease-in-out infinite;
    }

    body::after {
        width: 250px;
        height: 250px;
        background: white;
        bottom: -125px;
        left: -65px;
        animation: float 8s ease-in-out infinite reverse;
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0) rotate(0deg);
        }

        50% {
            transform: translateY(-15px) rotate(5deg);
        }
    }

    .reset-container {
        background: #fff;
        width: 90vw;
        max-width: 450px;
        height: auto;
        max-height: 100vh;
        border-radius: 0;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        overflow-y: auto;
        overflow-x: hidden;
        animation: slideUp 0.6s ease;
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .reset-header {
        background: linear-gradient(135deg, #0a6b4e, #0f8f68);
        padding: 25px 20px;
        text-align: center;
        color: white;
        flex-shrink: 0;
    }

    .reset-header .icon {
        width: 60px;
        height: 60px;
        background: white;
        border-radius: 50%;
        margin: 0 auto 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        color: #0a6b4e;
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
    }

    .reset-header h2 {
        margin: 0 0 5px;
        font-size: 22px;
        font-weight: 600;
    }

    .reset-header p {
        margin: 0;
        font-size: 12px;
        opacity: 0.95;
    }

    .reset-body {
        padding: 20px;
        flex: 1;
        overflow-y: auto;
    }

    .alert {
        padding: 11px 14px;
        border-radius: 10px;
        font-size: 12px;
        margin-bottom: 16px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        line-height: 1.4;
    }

    .alert-error {
        background: #fee;
        color: #c00;
        border-left: 4px solid #c00;
    }

    .alert-success {
        background: #e8f5e9;
        color: #2e7d32;
        border-left: 4px solid #4caf50;
    }

    .alert i {
        font-size: 14px;
        margin-top: 1px;
        flex-shrink: 0;
    }

    .info-box {
        background: #e3f2fd;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 12px;
        color: #1565c0;
        border-left: 3px solid #2196f3;
        line-height: 1.5;
    }

    .info-box i {
        color: #2196f3;
        margin-right: 5px;
        font-size: 13px;
    }

    .info-box ul {
        margin: 6px 0 0;
        padding-left: 18px;
    }

    .info-box li {
        margin: 3px 0;
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        color: #333;
        font-size: 13px;
        font-weight: 500;
    }

    .input-wrapper {
        position: relative;
    }

    .input-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
        font-size: 14px;
        pointer-events: none;
    }

    .form-group input {
        width: 100%;
        padding: 11px 40px 11px 38px;
        border-radius: 8px;
        border: 2px solid #e0e0e0;
        font-size: 13px;
        transition: all 0.3s;
        background: #fafafa;
    }

    .form-group input:focus {
        outline: none;
        border-color: #0a6b4e;
        background: white;
        box-shadow: 0 0 0 3px rgba(10, 107, 78, 0.1);
    }

    .btn {
        width: 100%;
        padding: 12px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        border: none;
    }

    .btn-primary {
        background: linear-gradient(135deg, #0a6b4e, #0f8f68);
        color: white;
        box-shadow: 0 4px 10px rgba(10, 107, 78, 0.3);
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, #085c42, #0a6b4e);
        transform: translateY(-1px);
    }

    .btn-secondary {
        background: white;
        color: #0a6b4e;
        border: 2px solid #0a6b4e;
        margin-top: 8px;
    }

    .security-notes {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #e0e0e0;
    }

    .security-notes h4 {
        margin: 0 0 8px;
        color: #555;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .security-notes ul {
        margin: 0;
        padding-left: 16px;
        color: #666;
        font-size: 11px;
        line-height: 1.6;
    }

    .success-message {
        text-align: center;
        padding: 15px 0;
    }

    .success-icon {
        width: 70px;
        height: 70px;
        background: #4caf50;
        border-radius: 50%;
        margin: 0 auto 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 35px;
        color: white;
    }

    .success-message h3 {
        margin: 0 0 12px;
        color: #2e7d32;
        font-size: 18px;
    }

    .success-message p {
        margin: 0 0 8px;
        color: #666;
        font-size: 13px;
        line-height: 1.5;
    }

    .reset-container::-webkit-scrollbar {
        width: 5px;
    }

    .reset-container::-webkit-scrollbar-thumb {
        background: #0a6b4e;
        border-radius: 3px;
    }

    .reset-body::-webkit-scrollbar {
        width: 5px;
    }

    .reset-body::-webkit-scrollbar-thumb {
        background: #0a6b4e;
        border-radius: 3px;
    }

    @media (min-width: 481px) {
        .reset-container {
            border-radius: 16px;
            max-height: 90vh;
        }
    }

    @media (max-height: 600px) {
        .reset-header {
            padding: 18px 15px;
        }

        .reset-header .icon {
            width: 50px;
            height: 50px;
            font-size: 24px;
            margin-bottom: 8px;
        }

        .reset-header h2 {
            font-size: 20px;
        }

        .reset-body {
            padding: 15px;
        }

        .info-box {
            padding: 10px;
            margin-bottom: 12px;
        }

        .form-group {
            margin-bottom: 12px;
        }
    }
    </style>
</head>

<body>
    <div class="reset-container">
        <div class="reset-header">
            <div class="icon">
                <?php if ($step == 2): ?>
                <i class="fa-solid fa-check"></i>
                <?php else: ?>
                <i class="fa-solid fa-envelope"></i>
                <?php endif; ?>
            </div>
            <h2><?= $step == 2 ? 'Email Terkirim!' : 'Lupa Password?' ?></h2>
            <p><?= $step == 2 ? 'Cek email Anda untuk melanjutkan' : 'Kami akan kirimkan link reset ke email Anda' ?>
            </p>
        </div>

        <div class="reset-body">
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= $error ?></span>
            </div>
            <?php endif; ?>

            <?php if ($success && $step == 2): ?>
            <div class="success-message">
                <div class="success-icon">
                    <i class="fa-solid fa-paper-plane"></i>
                </div>
                <h3>Link Berhasil Dikirim!</h3>
                <p><?= $success ?></p>

                <div style="margin: 15px 0;">
                    <p style="font-size: 12px; color: #666; margin-bottom: 8px;">
                        <i class="fa-solid fa-clock" style="color: #ff9800;"></i>
                        Link berlaku <strong><?= RESET_TOKEN_EXPIRY / 60 ?> menit</strong>
                    </p>
                </div>

                <div class="info-box" style="text-align: left;">
                    <strong><i class="fa-solid fa-info-circle"></i>Langkah Selanjutnya:</strong>
                    <ul>
                        <li>Buka inbox email Anda</li>
                        <li>Cari email dari "UMKM Wonosunyo"</li>
                        <li>Klik tombol "Reset Password"</li>
                        <li>Cek folder spam jika tidak ada</li>
                    </ul>
                </div>

                <a href="login.php" class="btn btn-primary">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Login</span>
                </a>

                <a href="forgot-password-email.php" class="btn btn-secondary">
                    <i class="fa-solid fa-rotate"></i>
                    <span>Kirim Ulang</span>
                </a>
            </div>
            <?php else: ?>

            <div class="info-box">
                <div><i class="fa-solid fa-info-circle"></i><strong>Cara Reset Password:</strong></div>
                <ul>
                    <li>Masukkan email terdaftar</li>
                    <li>Kami kirim link reset ke email</li>
                    <li>Klik link untuk reset password</li>
                    <li>Link berlaku <?= RESET_TOKEN_EXPIRY / 60 ?> menit</li>
                </ul>
            </div>

            <form method="post" onsubmit="return validateEmail()">
                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <div class="input-wrapper">
                        <input type="email" name="email" id="email" placeholder="nama@example.com"
                            value="<?= htmlspecialchars($email) ?>" autocomplete="email" required>
                        <i class="fa-solid fa-envelope input-icon"></i>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" name="request_reset">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Kirim Link Reset</span>
                </button>

                <a href="login.php" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Login</span>
                </a>
            </form>

            <div class="security-notes">
                <h4>
                    <i class="fa-solid fa-shield-halved"></i>
                    Catatan Keamanan
                </h4>
                <ul>
                    <li>Link reset hanya bisa digunakan sekali</li>
                    <li>Jangan bagikan link ke siapapun</li>
                    <li>Maksimal 3 permintaan per jam</li>
                </ul>
            </div>

            <?php endif; ?>
        </div>
    </div>

    <script>
    function validateEmail() {
        const email = document.getElementById('email').value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!email) {
            alert('Email wajib diisi!');
            return false;
        }
        if (!emailRegex.test(email)) {
            alert('Format email tidak valid!');
            return false;
        }
        return true;
    }
    </script>
</body>

</html>