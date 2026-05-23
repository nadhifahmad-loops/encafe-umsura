<?php
session_start();
include '../config/database.php';

$error = '';
$success = '';

// Handle logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    setcookie('remember_username', '', time() - 3600, '/');
    setcookie('remember_token', '', time() - 3600, '/');
    header("Location: ../auth/login.php");
    exit;
}

// Check for password reset success message
if (isset($_GET['reset']) && $_GET['reset'] == 'success') {
    $success = "Password berhasil direset. Silakan login dengan password baru Anda.";
}

// Check for password upgraded message
if (isset($_GET['upgraded']) && $_GET['upgraded'] == '1') {
    $success = "Password Anda telah diupgrade ke sistem keamanan terbaru.";
}

// Auto-login if remember me cookie exists
if (!isset($_SESSION['user_session']) && isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_username'])) {
    $token = $_COOKIE['remember_token'];
    $username = $_COOKIE['remember_username'];
    
    $stmt = mysqli_prepare($conn, "SELECT id, username, role FROM admin WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if (md5($username . $row['id']) === $token) {
            $_SESSION['user_session'] = [
                'id' => $row['id'],
                'username' => $row['username'],
                'role' => $row['role']
            ];
            
            if ($row['role'] == 'admin') {
                header("Location: ../admin/dashboard.php");
            } elseif ($row['role'] == 'kasir') {
                header("Location: ../kasir/opening.php");
            }
            exit;
        }
    }
}

// Handle login
if (isset($_POST['login'])) {
    $u = trim($_POST['username']);
    $p = trim($_POST['password']);
    $remember = isset($_POST['remember']);

    if ($u == '' || $p == '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password, role FROM admin WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $u);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $is_password_correct = false;
            $needs_upgrade = false;
            
            // Try modern bcrypt first
            if (password_verify($p, $row['password'])) {
                $is_password_correct = true;
            } 
            // Fallback to MD5 for legacy passwords
            elseif (md5($p) == $row['password']) {
                $is_password_correct = true;
                $needs_upgrade = true;  // Flag for password upgrade
            }

            if ($is_password_correct) {
                // AUTO-UPGRADE: Convert MD5 to bcrypt
                if ($needs_upgrade) {
                    $new_hash = password_hash($p, PASSWORD_DEFAULT);
                    $update_stmt = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($update_stmt, "si", $new_hash, $row['id']);
                    
                    if (mysqli_stmt_execute($update_stmt)) {
                        // Log the upgrade (optional)
                        error_log("Password upgraded for user: " . $row['username'] . " (ID: " . $row['id'] . ")");
                        
                        // You can also insert to audit log table if exists
                        // $log_stmt = mysqli_prepare($conn, "INSERT INTO password_audit_log (user_id, action, ip_address) VALUES (?, 'auto_upgrade', ?)");
                        // $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                        // mysqli_stmt_bind_param($log_stmt, "is", $row['id'], $ip);
                        // mysqli_stmt_execute($log_stmt);
                    }
                }
                
                $_SESSION['user_session'] = [
                    'id' => $row['id'],
                    'username' => $row['username'],
                    'role' => $row['role']
                ];

                // Handle remember me
                if ($remember) {
                    $token = md5($row['username'] . $row['id']);
                    setcookie('remember_username', $row['username'], time() + (86400 * 30), '/');
                    setcookie('remember_token', $token, time() + (86400 * 30), '/');
                } else {
                    setcookie('remember_username', '', time() - 3600, '/');
                    setcookie('remember_token', '', time() - 3600, '/');
                }

                // Redirect based on role
                if ($row['role'] == 'admin') {
                    // Show upgrade notification on first login after upgrade
                    if ($needs_upgrade) {
                        header("Location: ../admin/dashboard.php?password_upgraded=1");
                    } else {
                        header("Location: ../admin/dashboard.php");
                    }
                } elseif ($row['role'] == 'kasir') {
                    if ($needs_upgrade) {
                        header("Location: ../kasir/opening.php?password_upgraded=1");
                    } else {
                        header("Location: ../kasir/opening.php");
                    }
                }
                exit;
            } else {
                $error = "Password yang Anda masukkan salah.";
            }
        } else {
            $error = "Username tidak ditemukan.";
        }
    }
}

// Get remembered username
$remembered_username = isset($_COOKIE['remember_username']) ? $_COOKIE['remember_username'] : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Login Admin - UMKM Wonosunyo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
    * {
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
        margin: 0;
        min-height: 100vh;
        background: linear-gradient(135deg, #0a6b4e 0%, #0f8f68 50%, #14a67d 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        position: relative;
        overflow: hidden;
    }

    body::before,
    body::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        opacity: 0.1;
    }

    body::before {
        width: 400px;
        height: 400px;
        background: white;
        top: -200px;
        right: -100px;
        animation: float 6s ease-in-out infinite;
    }

    body::after {
        width: 300px;
        height: 300px;
        background: white;
        bottom: -150px;
        left: -75px;
        animation: float 8s ease-in-out infinite reverse;
    }

    @keyframes float {
        0%, 100% {
            transform: translateY(0) rotate(0deg);
        }
        50% {
            transform: translateY(-20px) rotate(5deg);
        }
    }

    .login-container {
        background: #fff;
        width: 100%;
        max-width: 440px;
        border-radius: 20px;
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        animation: slideUp 0.6s ease;
        position: relative;
        z-index: 1;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(40px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .login-header {
        background: linear-gradient(135deg, #0a6b4e, #0f8f68);
        padding: 40px 35px 35px;
        text-align: center;
        color: white;
    }

    .login-header .logo {
        width: 80px;
        height: 80px;
        background: white;
        border-radius: 50%;
        margin: 0 auto 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 36px;
        color: #0a6b4e;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
    }

    .login-header h2 {
        margin: 0 0 8px;
        font-size: 26px;
        font-weight: 600;
    }

    .login-header p {
        margin: 0;
        font-size: 14px;
        opacity: 0.95;
    }

    .login-body {
        padding: 40px 35px;
    }

    .alert {
        padding: 14px 18px;
        border-radius: 12px;
        font-size: 14px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideDown 0.4s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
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
        font-size: 18px;
    }

    .form-group {
        position: relative;
        margin-bottom: 24px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #333;
        font-size: 14px;
        font-weight: 500;
    }

    .input-wrapper {
        position: relative;
    }

    .input-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
        font-size: 16px;
        pointer-events: none;
        transition: color 0.3s;
    }

    .form-group input[type="text"],
    .form-group input[type="password"] {
        width: 100%;
        padding: 14px 50px 14px 46px;
        border-radius: 12px;
        border: 2px solid #e0e0e0;
        font-size: 15px;
        transition: all 0.3s;
        background: #fafafa;
    }

    .form-group input:focus {
        outline: none;
        border-color: #0a6b4e;
        background: white;
        box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
    }

    .form-group input:focus + .input-icon {
        color: #0a6b4e;
    }

    .toggle-password {
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        font-size: 18px;
        color: #999;
        transition: all 0.3s;
        padding: 5px;
    }

    .toggle-password:hover {
        color: #0a6b4e;
    }

    .form-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 28px;
        font-size: 14px;
    }

    .remember-me {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        user-select: none;
    }

    .remember-me input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: #0a6b4e;
    }

    .remember-me label {
        cursor: pointer;
        color: #555;
        margin: 0;
        font-weight: 400;
    }

    .forgot-password {
        color: #0a6b4e;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s;
    }

    .forgot-password:hover {
        color: #085c42;
        text-decoration: underline;
    }

    .login-btn {
        width: 100%;
        background: linear-gradient(135deg, #0a6b4e, #0f8f68);
        color: #fff;
        border: none;
        padding: 16px;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        box-shadow: 0 4px 12px rgba(10, 107, 78, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .login-btn:hover {
        background: linear-gradient(135deg, #085c42, #0a6b4e);
        box-shadow: 0 6px 16px rgba(10, 107, 78, 0.4);
        transform: translateY(-2px);
    }

    .login-btn:active {
        transform: translateY(0);
    }

    .login-footer {
        text-align: center;
        font-size: 13px;
        color: #999;
        margin-top: 30px;
        padding-top: 25px;
        border-top: 1px solid #e0e0e0;
    }

    .login-footer i {
        color: #e74c3c;
        font-size: 12px;
    }

    /* Security Badge */
    .security-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 20px;
        padding: 10px;
        background: #f0f9f7;
        border-radius: 8px;
        font-size: 12px;
        color: #0a6b4e;
    }

    .security-badge i {
        font-size: 14px;
    }

    @media (max-width: 480px) {
        .login-container {
            border-radius: 0;
        }

        .login-header {
            padding: 30px 25px 25px;
        }

        .login-body {
            padding: 30px 25px;
        }

        .form-options {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }
    }
    </style>
</head>

<body>

    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <i class="fa-solid fa-store"></i>
            </div>
            <h2>Selamat Datang</h2>
            <p>UMKM Wonosunyo Management System</p>
        </div>

        <div class="login-body">
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
            <?php endif; ?>

            <form method="post" onsubmit="return validateLogin()">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input type="text" name="username" id="username" 
                               placeholder="Masukkan username" 
                               autocomplete="username" 
                               value="<?= htmlspecialchars($remembered_username) ?>"
                               required>
                        <i class="fa-solid fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="password" id="password" 
                               placeholder="Masukkan password" 
                               autocomplete="current-password" 
                               required>
                        <i class="fa-solid fa-lock input-icon"></i>
                        <span class="toggle-password" onclick="togglePassword()">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="form-options">
                    <div class="remember-me">
                        <input type="checkbox" name="remember" id="remember" 
                               <?= $remembered_username ? 'checked' : '' ?>>
                        <label for="remember">Ingat saya</label>
                    </div>
                    <a href="forgot-password.php" class="forgot-password">Lupa Password?</a>
                </div>

                <button type="submit" class="login-btn" name="login">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk</span>
                </button>
            </form>

            <div class="security-badge">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Dilindungi dengan enkripsi tingkat enterprise</span>
            </div>

            <div class="login-footer">
                <p>Made with <i class="fa-solid fa-heart"></i> for UMKM Wonosunyo</p>
                <p>&copy; <?= date('Y') ?> All Rights Reserved</p>
            </div>
        </div>
    </div>

    <script>
    function validateLogin() {
        const u = document.getElementById('username').value.trim();
        const p = document.getElementById('password').value.trim();

        if (!u || !p) {
            alert('Username dan password wajib diisi!');
            return false;
        }
        return true;
    }

    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const icon = document.querySelector('.toggle-password i');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.className = 'fa-solid fa-eye-slash';
        } else {
            passwordInput.type = 'password';
            icon.className = 'fa-solid fa-eye';
        }
    }
    </script>

</body>

</html>
