<?php
session_start();
include '../../config/database.php';

// Redirect jika sudah login
if (isset($_SESSION['tenant_session'])) {
    header("Location: " . BASE_URL . "tenant/index.php");
    exit;
}

$error = '';

// Membaca cookie jika ada untuk fitur "Ingat Saya"
$saved_username = isset($_COOKIE['tenant_username']) ? $_COOKIE['tenant_username'] : '';
$is_remembered = isset($_COOKIE['tenant_username']) ? 'checked' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $remember = isset($_POST['remember']); // Mengecek apakah checkbox dicentang

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("
            SELECT ta.*, t.nama_toko, t.nama_pemilik, t.nomor_wa, t.status as status_tenant
            FROM tenant_akun ta
            JOIN tenant t ON t.id = ta.tenant_id
            WHERE ta.username = ? AND ta.is_active = 1
        ");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $akun = $result->fetch_assoc();

        if ($akun && password_verify($password, $akun['password'])) {
            if ($akun['status_tenant'] !== 'disetujui') {
                $error = 'Akun tenant belum disetujui oleh admin.';
            } else {
                
                // === LOGIKA INGAT SAYA (COOKIE) ===
                if ($remember) {
                    // Simpan cookie selama 30 hari (86400 detik * 30)
                    setcookie('tenant_username', $username, time() + (86400 * 30), "/");
                } else {
                    // Hapus cookie jika tidak dicentang
                    setcookie('tenant_username', '', time() - 3600, "/");
                }

                $_SESSION['tenant_session'] = [
                    'id'          => $akun['tenant_id'],
                    'akun_id'     => $akun['id'],
                    'username'    => $akun['username'],
                    'nama_toko'   => $akun['nama_toko'],
                    'nama_pemilik'=> $akun['nama_pemilik'],
                    'nomor_wa'    => $akun['nomor_wa'],
                ];
                // Update last login
                $conn->query("UPDATE tenant_akun SET last_login = NOW() WHERE id = {$akun['id']}");
                header("Location: " . BASE_URL . "tenant/index.php");
                exit;
            }
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Tenant – ENCAFE UMSURA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    :root {
        --primary: #10b981;
        --primary-hover: #059669;
        --primary-light: #d1fae5;
        --bg-body: #f1f5f9;
        --bg-card: #ffffff;
        --text-main: #0f172a;
        --text-muted: #64748b;
        --border-color: #e2e8f0;
        --error-bg: #fef2f2;
        --error-text: #ef4444;
        --error-border: #fecaca;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: 'DM Sans', sans-serif;
        background-color: var(--bg-body);
        color: var(--text-main);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }

    /* --- BACKGROUND DECORATION --- */
    .bg-shape {
        position: absolute;
        border-radius: 50%;
        filter: blur(90px);
        opacity: 0.5;
        z-index: 0;
        pointer-events: none;
    }

    .shape-1 {
        top: -10%;
        left: -10%;
        width: 500px;
        height: 500px;
        background-color: #34d399;
    }

    .shape-2 {
        bottom: -15%;
        right: -5%;
        width: 600px;
        height: 600px;
        background-color: #10b981;
        opacity: 0.2;
    }

    /* --- MAIN WRAPPER --- */
    .login-wrapper {
        width: 100%;
        max-width: 420px;
        padding: 20px;
        position: relative;
        z-index: 1;
    }

    /* --- HEADER / BRANDING --- */
    .brand-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .brand-icon {
        width: 64px;
        height: 64px;
        background-color: var(--bg-card);
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.15);
        border: 1px solid var(--border-color);
    }

    .brand-icon svg {
        width: 32px;
        height: 32px;
        fill: none;
        stroke: var(--primary);
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .brand-header h1 {
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -0.5px;
        margin-bottom: 4px;
    }

    .brand-header p {
        font-size: 14px;
        color: var(--text-muted);
        font-weight: 500;
    }

    /* --- CARD --- */
    .login-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 24px;
        padding: 36px 32px;
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.8);
        margin-bottom: 24px;
    }

    .login-card h2 {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 8px;
        text-align: center;
    }

    .login-card .subtitle {
        font-size: 14px;
        color: var(--text-muted);
        text-align: center;
        margin-bottom: 28px;
    }

    /* --- ERROR ALERT --- */
    .alert-error {
        background-color: var(--error-bg);
        border: 1px solid var(--error-border);
        color: var(--error-text);
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 24px;
    }

    .alert-error svg {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
    }

    /* --- FORM FIELDS --- */
    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
        color: var(--text-main);
    }

    .input-wrapper {
        position: relative;
    }

    .input-wrapper svg.icon-left {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        width: 18px;
        height: 18px;
        color: #94a3b8;
        pointer-events: none;
        transition: color 0.2s;
    }

    .input-wrapper input {
        width: 100%;
        padding: 14px 16px 14px 44px;
        background-color: #f8fafc;
        border: 1.5px solid var(--border-color);
        border-radius: 12px;
        font-family: inherit;
        font-size: 14px;
        color: var(--text-main);
        transition: all 0.2s ease;
        outline: none;
    }

    .input-wrapper input::placeholder {
        color: #94a3b8;
    }

    .input-wrapper input:focus {
        background-color: var(--bg-card);
        border-color: var(--primary);
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
    }

    .input-wrapper input:focus+svg.icon-left {
        color: var(--primary);
    }

    /* Eye Toggle Button */
    .btn-toggle-pass {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: color 0.2s;
    }

    .btn-toggle-pass:hover {
        color: var(--text-main);
    }

    .btn-toggle-pass svg {
        width: 18px;
        height: 18px;
    }

    /* --- FORM OPTIONS (REMEMBER ME) --- */
    .form-options {
        display: flex;
        align-items: center;
        margin-bottom: 24px;
        margin-top: -8px;
        /* Menarik sedikit ke atas agar lebih rapat dengan input password */
    }

    .remember-me {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        font-size: 13.5px;
        color: var(--text-muted);
        font-weight: 500;
        user-select: none;
    }

    .remember-me input[type="checkbox"] {
        width: 16px;
        height: 16px;
        accent-color: var(--primary);
        cursor: pointer;
        border-radius: 4px;
    }

    /* --- SUBMIT BUTTON --- */
    .btn-submit {
        width: 100%;
        padding: 14px;
        background-color: var(--primary);
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-size: 15px;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
    }

    .btn-submit:hover {
        background-color: var(--primary-hover);
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.35);
    }

    .btn-submit:active {
        transform: translateY(0);
    }

    /* --- FOOTER --- */
    .footer-link {
        text-align: center;
        font-size: 14px;
        color: var(--text-muted);
        font-weight: 500;
    }

    .footer-link a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 700;
        margin-left: 4px;
        transition: color 0.2s;
    }

    .footer-link a:hover {
        color: var(--primary-hover);
        text-decoration: underline;
    }

    /* --- RESPONSIVE --- */
    @media (max-width: 480px) {
        .login-card {
            padding: 30px 24px;
        }

        .brand-header h1 {
            font-size: 22px;
        }
    }
    </style>
</head>

<body>

    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>

    <div class="login-wrapper">

        <div class="brand-header">
            <div class="brand-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
            </div>
            <h1>ENCAFE UMSURA</h1>
            <p>Portal Tenant & Mitra Usaha</p>
        </div>

        <div class="login-card">
            <h2>Masuk ke Dashboard</h2>
            <p class="subtitle">Gunakan username & password yang diberikan admin</p>

            <?php if ($error): ?>
            <div class="alert-error">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" autocomplete="on" name="loginForm">

                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <svg class="icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <input type="hidden" name="login" value="true">
                        <input type="text" id="username" name="username" placeholder="Masukkan username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="username" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <svg class="icon-left" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>

                        <input type="password" id="password" name="password" placeholder="Masukkan password"
                            autocomplete="current-password" required>

                        <button type="button" class="btn-toggle-pass" id="togglePassword" aria-label="Lihat Password">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" id="eyeIcon">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Masuk ke Dashboard</button>

            </form>
        </div>

        <p class="footer-link">Belum punya akun?<a href="../../gabung-tenant.php">Daftar sebagai Tenant</a></p>

    </div>

    <script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);

        if (type === 'text') {
            eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
        } else {
            eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
        }
    });
    </script>
</body>

</html>