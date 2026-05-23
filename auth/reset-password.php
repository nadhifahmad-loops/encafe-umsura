<?php
session_start();
include '../config/database.php';

$error = '';
$valid_token = false;
$user_data = null;
$token = isset($_GET['token']) ? trim($_GET['token']) : '';

if (!empty($token)) {
    $stmt = mysqli_prepare($conn, "
        SELECT pr.*, a.username, a.email 
        FROM password_resets pr
        JOIN admin a ON pr.user_id = a.id
        WHERE pr.token = ? AND pr.used = 0 AND pr.expires_at > NOW()
        LIMIT 1
    ");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        $valid_token = true;
        $user_data = $row;
    } else {
        $check_stmt = mysqli_prepare($conn, "SELECT used, expires_at FROM password_resets WHERE token = ? LIMIT 1");
        mysqli_stmt_bind_param($check_stmt, "s", $token);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if ($check_row = mysqli_fetch_assoc($check_result)) {
            if ($check_row['used'] == 1) {
                $error = "Link reset password ini sudah pernah digunakan.";
            } elseif (strtotime($check_row['expires_at']) < time()) {
                $error = "Link reset password telah kadaluarsa.";
            }
        } else {
            $error = "Link reset password tidak valid.";
        }
    }
} else {
    $error = "Token tidak ditemukan.";
}

if (isset($_POST['reset_password']) && $valid_token) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = "Semua field wajib diisi.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Password tidak cocok.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif (!preg_match('/[a-zA-Z]/', $new_password)) {
        $error = "Password harus mengandung huruf.";
    } elseif (!preg_match('/[0-9]/', $new_password)) {
        $error = "Password harus mengandung angka.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($update_stmt, "si", $hashed_password, $user_data['user_id']);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $mark_used_stmt = mysqli_prepare($conn, "UPDATE password_resets SET used = 1, used_at = NOW() WHERE token = ?");
            mysqli_stmt_bind_param($mark_used_stmt, "s", $token);
            mysqli_stmt_execute($mark_used_stmt);
            
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            $log_stmt = mysqli_prepare($conn, "INSERT INTO password_audit_log (user_id, action, email, ip_address, user_agent) VALUES (?, 'reset_completed', ?, ?, ?)");
            mysqli_stmt_bind_param($log_stmt, "isss", $user_data['user_id'], $user_data['email'], $ip_address, $user_agent);
            mysqli_stmt_execute($log_stmt);
            
            header("Location: login.php?reset=success");
            exit;
        } else {
            $error = "Terjadi kesalahan. Silakan coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Reset Password - UMKM Wonosunyo</title>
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
        max-width: 480px;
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

    .alert i {
        font-size: 14px;
        margin-top: 1px;
        flex-shrink: 0;
    }

    .user-info-box {
        background: #f8f9fa;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        border: 2px solid #e0e0e0;
    }

    .user-info-box .avatar {
        width: 42px;
        height: 42px;
        background: linear-gradient(135deg, #0a6b4e, #0f8f68);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 17px;
        font-weight: 600;
        flex-shrink: 0;
    }

    .user-info-box .info {
        flex: 1;
        min-width: 0;
    }

    .user-info-box .info .name {
        font-weight: 600;
        color: #333;
        margin-bottom: 2px;
        font-size: 13px;
    }

    .user-info-box .info .email {
        font-size: 11px;
        color: #666;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .form-group {
        margin-bottom: 14px;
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

    .toggle-password {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        font-size: 15px;
        color: #999;
        padding: 5px;
    }

    .password-strength-container {
        margin-top: 8px;
        display: none;
    }

    .strength-bar {
        height: 4px;
        background: #e0e0e0;
        border-radius: 2px;
        overflow: hidden;
        margin-bottom: 5px;
    }

    .strength-bar-fill {
        height: 100%;
        width: 0%;
        transition: all 0.3s ease;
    }

    .strength-bar-fill.weak {
        width: 33%;
        background: #f44336;
    }

    .strength-bar-fill.medium {
        width: 66%;
        background: #ff9800;
    }

    .strength-bar-fill.strong {
        width: 100%;
        background: #4caf50;
    }

    .strength-text {
        font-size: 11px;
        font-weight: 600;
        text-align: right;
    }

    .strength-text.weak {
        color: #f44336;
    }

    .strength-text.medium {
        color: #ff9800;
    }

    .strength-text.strong {
        color: #4caf50;
    }

    .password-requirements {
        margin-top: 8px;
        padding: 8px;
        background: #f9f9f9;
        border-radius: 6px;
        border: 1px solid #e0e0e0;
    }

    .requirement-title {
        font-size: 11px;
        font-weight: 600;
        color: #555;
        margin-bottom: 5px;
    }

    .password-requirements ul {
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .requirement-item {
        font-size: 11px;
        color: #666;
        margin: 4px 0;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .requirement-item.valid {
        color: #4caf50;
    }

    .requirement-item .req-icon {
        font-size: 12px;
        color: #f44336;
    }

    .requirement-item.valid .req-icon {
        color: #4caf50;
    }

    .requirement-item.valid .req-icon::before {
        content: '\f058';
    }

    .password-match {
        margin-top: 6px;
        font-size: 11px;
        font-weight: 600;
        padding: 7px 9px;
        border-radius: 6px;
        display: none;
    }

    .password-match.match {
        background: #e8f5e9;
        color: #2e7d32;
        display: block;
    }

    .password-match.no-match {
        background: #ffebee;
        color: #c62828;
        display: block;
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

    .btn-primary:hover:not(:disabled) {
        background: linear-gradient(135deg, #085c42, #0a6b4e);
        transform: translateY(-1px);
    }

    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .btn-secondary {
        background: white;
        color: #0a6b4e;
        border: 2px solid #0a6b4e;
        margin-top: 8px;
    }

    .reset-container::-webkit-scrollbar,
    .reset-body::-webkit-scrollbar {
        width: 5px;
    }

    .reset-container::-webkit-scrollbar-thumb,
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
                <i class="fa-solid fa-key"></i>
            </div>
            <h2>Buat Password Baru</h2>
            <p>Masukkan password baru untuk akun Anda</p>
        </div>

        <div class="reset-body">
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    <strong><?= htmlspecialchars($error) ?></strong>
                    <?php if (strpos($error, 'kadaluarsa') !== false || strpos($error, 'digunakan') !== false): ?>
                    <div style="margin-top: 6px; font-size: 11px;">
                        <a href="forgot-password-email.php" style="color: #c00; text-decoration: underline;">
                            Request link reset baru
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <a href="login.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Login</span>
            </a>

            <?php elseif ($valid_token): ?>

            <div class="user-info-box">
                <div class="avatar">
                    <?= strtoupper(substr($user_data['username'], 0, 1)) ?>
                </div>
                <div class="info">
                    <div class="name"><?= htmlspecialchars($user_data['username']) ?></div>
                    <div class="email"><?= htmlspecialchars($user_data['email']) ?></div>
                </div>
            </div>

            <form method="post" onsubmit="return validatePassword()">
                <div class="form-group">
                    <label for="new_password">Password Baru</label>
                    <div class="input-wrapper">
                        <input type="password" name="new_password" id="new_password"
                            placeholder="Masukkan password baru" oninput="checkPasswordStrength()" required>
                        <i class="fa-solid fa-lock input-icon"></i>
                        <span class="toggle-password" onclick="togglePassword('new_password', this)">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>

                    <div class="password-strength-container" id="strengthContainer">
                        <div class="strength-bar">
                            <div class="strength-bar-fill" id="strengthBar"></div>
                        </div>
                        <div class="strength-text" id="strengthText"></div>
                    </div>

                    <div class="password-requirements">
                        <div class="requirement-title">Password harus memenuhi:</div>
                        <ul>
                            <li id="req-length" class="requirement-item">
                                <i class="fa-solid fa-circle-xmark req-icon"></i>
                                <span>Minimal 6 karakter</span>
                            </li>
                            <li id="req-letter" class="requirement-item">
                                <i class="fa-solid fa-circle-xmark req-icon"></i>
                                <span>Mengandung huruf</span>
                            </li>
                            <li id="req-number" class="requirement-item">
                                <i class="fa-solid fa-circle-xmark req-icon"></i>
                                <span>Mengandung angka</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="confirm_password" id="confirm_password"
                            placeholder="Masukkan kembali password baru" oninput="checkPasswordMatch()" required>
                        <i class="fa-solid fa-lock input-icon"></i>
                        <span class="toggle-password" onclick="togglePassword('confirm_password', this)">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>
                    <div class="password-match" id="matchIndicator"></div>
                </div>

                <button type="submit" class="btn btn-primary" name="reset_password" id="submitBtn" disabled>
                    <i class="fa-solid fa-check"></i>
                    <span>Reset Password</span>
                </button>
            </form>

            <?php endif; ?>
        </div>
    </div>

    <script>
    function togglePassword(inputId, icon) {
        const passwordInput = document.getElementById(inputId);
        const iconElement = icon.querySelector('i');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            iconElement.className = 'fa-solid fa-eye-slash';
        } else {
            passwordInput.type = 'password';
            iconElement.className = 'fa-solid fa-eye';
        }
    }

    function checkPasswordStrength() {
        const password = document.getElementById('new_password').value;
        const strengthContainer = document.getElementById('strengthContainer');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const reqLength = document.getElementById('req-length');
        const reqLetter = document.getElementById('req-letter');
        const reqNumber = document.getElementById('req-number');

        if (password.length > 0) {
            strengthContainer.style.display = 'block';
        } else {
            strengthContainer.style.display = 'none';
            updateSubmitButton();
            return;
        }

        let score = 0;
        if (password.length >= 6) {
            reqLength.classList.add('valid');
            score += 1;
        } else {
            reqLength.classList.remove('valid');
        }
        if (/[a-zA-Z]/.test(password)) {
            reqLetter.classList.add('valid');
            score += 1;
        } else {
            reqLetter.classList.remove('valid');
        }
        if (/[0-9]/.test(password)) {
            reqNumber.classList.add('valid');
            score += 1;
        } else {
            reqNumber.classList.remove('valid');
        }

        if (password.length >= 8) score += 1;
        if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) score += 1;
        if (password.length >= 12) score += 1;

        let strength = 'weak',
            strengthLabel = 'Lemah';
        if (score >= 5) {
            strength = 'strong';
            strengthLabel = 'Kuat';
        } else if (score >= 3) {
            strength = 'medium';
            strengthLabel = 'Sedang';
        }

        strengthBar.className = 'strength-bar-fill ' + strength;
        strengthText.className = 'strength-text ' + strength;
        strengthText.textContent = strengthLabel;

        updateSubmitButton();
        if (document.getElementById('confirm_password').value) {
            checkPasswordMatch();
        }
    }

    function checkPasswordMatch() {
        const password = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const matchIndicator = document.getElementById('matchIndicator');

        if (confirmPassword.length === 0) {
            matchIndicator.style.display = 'none';
            updateSubmitButton();
            return;
        }

        if (password === confirmPassword && password.length > 0) {
            matchIndicator.className = 'password-match match';
            matchIndicator.innerHTML = '<i class="fa-solid fa-circle-check"></i> Password cocok';
        } else {
            matchIndicator.className = 'password-match no-match';
            matchIndicator.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Password tidak cocok';
        }
        updateSubmitButton();
    }

    function updateSubmitButton() {
        const submitBtn = document.getElementById('submitBtn');
        const password = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const hasLength = password.length >= 6;
        const hasLetter = /[a-zA-Z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const matches = password === confirmPassword && password.length > 0;
        submitBtn.disabled = !(hasLength && hasLetter && hasNumber && matches);
    }

    function validatePassword() {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        if (newPassword.length < 6) {
            alert('Password minimal 6 karakter!');
            return false;
        }
        if (!/[a-zA-Z]/.test(newPassword)) {
            alert('Password harus mengandung huruf!');
            return false;
        }
        if (!/[0-9]/.test(newPassword)) {
            alert('Password harus mengandung angka!');
            return false;
        }
        if (newPassword !== confirmPassword) {
            alert('Password tidak cocok!');
            return false;
        }
        return true;
    }
    </script>
</body>

</html>