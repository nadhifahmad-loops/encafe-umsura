<?php
include '../config/database.php';
$username = $_SESSION['user_session']['username'] ?? 'Kasir';
$email = 'Administrator';

if ($username) {
    $username_safe = mysqli_real_escape_string($conn, $username);
    $q = mysqli_query($conn, "SELECT email FROM admin WHERE username='$username_safe' LIMIT 1");

    if ($data = mysqli_fetch_assoc($q)) {
        $email = $data['email'];
    }
}
$initial = strtoupper(substr($username, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>POS ENCAFE - Kasir</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    :root {
        --brand-green: #0a6b4e;
        --text-main: #1e293b;
        --sidebar-width: 240px;
        --header-height: 65px;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background-color: #f8fafc;
    }

    /* Header */
    .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 30px;
        height: var(--header-height);
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid #e2e8f0;
        position: fixed;
        top: 0;
        right: 0;
        left: var(--sidebar-width);
        z-index: 998;
        transition: all 0.3s ease;
    }

    .page-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .page-title {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-main);
        text-transform: capitalize;
    }

    .status-dot {
        width: 8px;
        height: 8px;
        background: #22c55e;
        border-radius: 50%;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
        animation: pulse 2s infinite;
    }

    @keyframes pulse {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.5;
        }
    }

    /* Profile Section */
    .profile {
        position: relative;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 5px 10px;
        border-radius: 10px;
        transition: 0.2s;
    }

    .profile:hover {
        background: #f1f5f9;
    }

    .profile-info {
        text-align: left;
        line-height: 1.3;
    }

    .profile-name {
        font-size: 13px;
        font-weight: 700;
        color: var(--text-main);
        display: block;
    }

    .profile-role {
        font-size: 10px;
        color: #64748b;
        font-weight: 500;
    }

    .avatar {
        width: 34px;
        height: 34px;
        background: var(--brand-green);
        color: white;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
    }

    /* Dropdown */
    .profile-dropdown {
        position: absolute;
        top: 55px;
        right: 0;
        width: 200px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        border: 1px solid #e2e8f0;
        padding: 8px;
        opacity: 0;
        transform: translateY(10px);
        pointer-events: none;
        transition: all 0.2s;
        z-index: 999;
    }

    .profile.open .profile-dropdown {
        opacity: 1;
        transform: translateY(0);
        pointer-events: auto;
    }

    .dropdown-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        color: #475569;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        border-radius: 8px;
        transition: 0.2s;
    }

    .dropdown-link:hover {
        background: #f1f5f9;
        color: var(--brand-green);
    }

    .dropdown-link.logout {
        color: #e11d48;
        border-top: 1px solid #f1f5f9;
        margin-top: 5px;
    }

    .dropdown-link.logout:hover {
        background: #fef2f2;
        color: #dc2626;
    }

    /* Content Area */
    .content {
        margin-top: var(--header-height);
        margin-left: var(--sidebar-width);
        padding: 30px;
        min-height: calc(100vh - var(--header-height));
        transition: all 0.3s ease;
    }

    /* Modal Styles */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.3s ease;
    }

    .modal-overlay.show {
        opacity: 1;
        pointer-events: auto;
    }

    .modal {
        background: white;
        padding: 35px;
        border-radius: 24px;
        max-width: 500px;
        width: 90%;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }

    .modal-overlay.show .modal {
        transform: scale(1);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .admin-header {
            left: 70px;
            padding: 0 15px;
        }

        .content {
            margin-left: 70px;
            padding: 20px 15px;
        }

        .profile-info {
            display: none;
        }
    }
    </style>
</head>

<body>
    <header class="admin-header">
        <div class="page-info">
            <div class="status-dot"></div>
            <span class="page-title"><?= htmlspecialchars(ucfirst($page)) ?></span>
        </div>

        <div class="profile" id="profileToggle">
            <div class="avatar"><?= $initial ?></div>
            <div class="profile-info">
                <span class="profile-name"><?= htmlspecialchars($username) ?></span>
                <span class="profile-role"><?= htmlspecialchars($email) ?></span>
            </div>
            <i class="fas fa-chevron-down" style="font-size: 10px; color: #94a3b8;"></i>

            <div class="profile-dropdown">
                <a href="opening.php?page=password" class="dropdown-link">
                    <i class="fas fa-shield-alt"></i> Keamanan
                </a>
                <a href="javascript:void(0)" onclick="confirmLogout()" class="dropdown-link logout">
                    <i class="fas fa-power-off"></i> Logout
                </a>
            </div>
        </div>
    </header>

    <script>
    // Toggle Dropdown Profile
    const profile = document.getElementById('profileToggle');
    profile.addEventListener('click', (e) => {
        e.stopPropagation();
        profile.classList.toggle('open');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', () => {
        profile.classList.remove('open');
    });

    // Confirm Logout
    function confirmLogout() {
        Swal.fire({
            title: 'Logout?',
            text: 'Akhiri sesi kasir Anda?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '../auth/logout.php';
            }
        });
    }
    </script>
</body>

</html>