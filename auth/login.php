<?php
ini_set('session.gc_maxlifetime', 86400); // 1 hari
session_set_cookie_params(86400);
session_start();
include '../config/database.php';

$error = '';
$success = '';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    setcookie('remember_username', '', time() - 3600, '/');
    setcookie('remember_token', '', time() - 3600, '/');
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['reset']) && $_GET['reset'] == 'success') {
    $success = "Password berhasil direset. Silakan login dengan password baru Anda.";
}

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
            
            if (password_verify($p, $row['password'])) {
                $is_password_correct = true;
            } elseif (md5($p) == $row['password']) {
                $is_password_correct = true;
                $needs_upgrade = true;
            }

            if ($is_password_correct) {
                if ($needs_upgrade) {
                    $new_hash = password_hash($p, PASSWORD_DEFAULT);
                    $update_stmt = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($update_stmt, "si", $new_hash, $row['id']);
                    mysqli_stmt_execute($update_stmt);
                }
                
                $_SESSION['user_session'] = [
                    'id' => $row['id'],
                    'username' => $row['username'],
                    'role' => $row['role']
                ];

                if ($remember) {
                    $token = md5($row['username'] . $row['id']);
                    setcookie('remember_username', $row['username'], time() + (86400 * 30), '/');
                    setcookie('remember_token', $token, time() + (86400 * 30), '/');
                } else {
                    setcookie('remember_username', '', time() - 3600, '/');
                    setcookie('remember_token', '', time() - 3600, '/');
                }

                if ($row['role'] == 'admin') {
                    header("Location: ../admin/dashboard.php");
                } elseif ($row['role'] == 'kasir') {
                    header("Location: ../kasir/opening.php");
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

$remembered_username = isset($_COOKIE['remember_username']) ? $_COOKIE['remember_username'] : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Login Admin & Kasir - Encafe UMSURA</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    :root {
        --primary: #10b981;
        --primary-hover: #059669;
        --bg-light: #f8fafc;
        --text-dark: #0f172a;
        --text-muted: #64748b;
        --border-color: #e2e8f0;
        --surface: #ffffff;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background-color: var(--bg-light);
        color: var(--text-dark);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }

    /* Background Shapes */
    .bg-shape {
        position: absolute;
        border-radius: 50%;
        filter: blur(80px);
        opacity: 0.4;
        z-index: 0;
        pointer-events: none;
    }

    .shape-1 {
        top: -10%;
        left: -5%;
        width: 400px;
        height: 400px;
        background: #34d399;
    }

    .shape-2 {
        bottom: -15%;
        right: -10%;
        width: 500px;
        height: 500px;
        background: #10b981;
        opacity: 0.25;
    }

    .login-wrapper {
        width: 100%;
        max-width: 440px;
        padding: 24px;
        position: relative;
        z-index: 1;
    }

    /* Header Brand */
    .brand {
        text-align: center;
        margin-bottom: 32px;
    }

    .brand-icon {
        width: 64px;
        height: 64px;
        background: var(--surface);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.2);
        border: 1px solid var(--border-color);
        color: var(--primary);
        font-size: 28px;
    }

    .brand h1 {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.5px;
        margin-bottom: 6px;
    }

    .brand p {
        font-size: 15px;
        color: var(--text-muted);
    }

    /* Card Container */
    .card {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        border-radius: 24px;
        padding: 40px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.6);
    }

    /* Alerts */
    .alert {
        padding: 14px 16px;
        border-radius: 12px;
        font-size: 14px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 500;
    }

    .alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #ef4444;
    }

    .alert-success {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #10b981;
    }

    /* Forms */
    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .input-wrapper {
        position: relative;
    }

    .input-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 16px;
        pointer-events: none;
        transition: color 0.2s;
    }

    .input-wrapper input {
        width: 100%;
        padding: 14px 16px 14px 44px;
        border: 1.5px solid var(--border-color);
        border-radius: 12px;
        font-size: 15px;
        font-family: 'DM Sans', sans-serif;
        color: var(--text-dark);
        background: #f8fafc;
        transition: all 0.2s ease;
        outline: none;
    }

    .input-wrapper input:focus {
        border-color: var(--primary);
        background: var(--surface);
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
    }

    .input-wrapper input:focus+.input-icon {
        color: var(--primary);
    }

    .toggle-password {
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
        transition: color 0.2s;
    }

    .toggle-password:hover {
        color: var(--text-dark);
    }

    .form-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        font-size: 14px;
    }

    .remember-me {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }

    .remember-me input {
        width: 16px;
        height: 16px;
        accent-color: var(--primary);
        cursor: pointer;
    }

    .remember-me label {
        color: var(--text-muted);
        cursor: pointer;
    }

    .forgot-password {
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
    }

    .forgot-password:hover {
        text-decoration: underline;
    }

    /* Button */
    .login-btn {
        width: 100%;
        padding: 16px;
        background: var(--primary);
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 700;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);
    }

    .login-btn:hover {
        background: var(--primary-hover);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
    }

    /* Footer */
    .login-footer {
        text-align: center;
        margin-top: 32px;
        font-size: 13px;
        color: var(--text-muted);
    }

    .login-footer i {
        color: #ef4444;
    }

    @media (max-width: 480px) {
        .login-wrapper {
            padding: 16px;
        }

        .card {
            padding: 32px 24px;
        }

        .brand h1 {
            font-size: 22px;
        }
    }
    </style>
</head>

<body>

    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>

    <div class="login-wrapper">
        <div class="brand">
            <div class="brand-icon">
                <i class="fa-solid fa-store"></i>
            </div>
            <h1>Portal Admin & Kasir</h1>
            <p>ENCAFE UMSURA Management</p>
        </div>

        <div class="card">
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
                        <input type="text" name="username" id="username" placeholder="Masukkan username"
                            autocomplete="username" value="<?= htmlspecialchars($remembered_username) ?>" required>
                        <i class="fa-solid fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="password" id="password" placeholder="Masukkan password"
                            autocomplete="current-password" required>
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
                    <a href="forgot-password-email.php" class="forgot-password">Lupa Password?</a>
                </div>

                <button type="submit" class="login-btn" name="login">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk ke Dashboard</span>
                </button>
            </form>
        </div>

        <div class="login-footer">
            <p>Made with <i class="fa-solid fa-heart"></i> for ENCAFE UMSURA</p>
            <p>&copy; <?= date('Y') ?> All Rights Reserved</p>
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