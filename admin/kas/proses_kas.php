<?php
session_start();
include '../../config/database.php';
require_once '../includes/log_activity.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis         = mysqli_real_escape_string($conn, $_POST['jenis']); // 'masuk' atau 'keluar'
    $jumlah        = (int)$_POST['jumlah'];
    $keterangan    = mysqli_real_escape_string($conn, trim($_POST['keterangan']));
    // Tangkap kategori dari form (opsional, jika tidak ada set NULL)
    $kategori      = !empty($_POST['kategori']) ? "'" . mysqli_real_escape_string($conn, $_POST['kategori']) . "'" : "NULL";
    $tanggal_input = $_POST['tanggal_input'] ?? '';
    $kasir_id      = $_SESSION['user_session']['id'] ?? null;

    // Validasi
    if (empty($jenis) || !in_array($jenis, ['masuk', 'keluar'])) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Jenis kas tidak valid.'];
        header("Location: index.php");
        exit;
    }

    if ($jumlah <= 0) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Jumlah harus lebih besar dari Rp 0.'];
        header("Location: index.php");
        exit;
    }

    if (empty($keterangan)) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Keterangan tidak boleh kosong.'];
        header("Location: index.php");
        exit;
    }

    // Format Tanggal
    $tanggal_sql = !empty($tanggal_input) ? "'" . mysqli_real_escape_string($conn, $tanggal_input) . "'" : "NOW()";

    // Handle Upload Foto
    $foto_name = "NULL";
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../assets/img/kas/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $new_file_name  = 'kas_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
        $target_file    = $upload_dir . $new_file_name;

        $allowed_types = ['jpg', 'jpeg', 'png', 'webp', 'jfif'];
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                $foto_name = "'" . mysqli_real_escape_string($conn, $new_file_name) . "'";
            }
        } else {
            $_SESSION['alert'] = ['type' => 'error', 'message' => 'Format foto tidak didukung (Gunakan JPG/PNG/WEBP/JFIF).'];
            header("Location: index.php");
            exit;
        }
    }

    $sumber_val = 'manual';
    if (!empty($_POST['kategori']) && $_POST['kategori'] === 'pencairan_dana') {
        $sumber_val = 'pencairan';
    }

    $kasir_val = $kasir_id ? (int)$kasir_id : 'NULL';
    
    // Query INSERT sekarang memasukkan nilai kategori
    $query = "INSERT INTO kas (kasir_id, jenis, sumber, jumlah, keterangan, kategori, tanggal, foto)
              VALUES ($kasir_val, '$jenis', 'manual', $jumlah, '$keterangan', $kategori, $tanggal_sql, $foto_name)";

    if (mysqli_query($conn, $query)) {
        $jenis_text = ($jenis === 'masuk') ? 'Kas Masuk' : 'Kas Keluar';
        $_SESSION['alert'] = [
            'type' => 'success',
            'message' => $jenis_text . ' Rp ' . number_format($jumlah, 0, ',', '.') . ' berhasil disimpan.'
        ];
        // Catat log hanya jika yang input adalah admin (role='admin')
        if (isset($_SESSION['user_session']['role']) && $_SESSION['user_session']['role'] === 'admin') {
            $admin_id_kas = getAdminId($conn);
            logActivity($conn, $admin_id_kas, "Input $jenis_text",
                "Nominal: Rp " . number_format($jumlah, 0, ',', '.') . ". Keterangan: $keterangan.",
                'kas', null, $jenis === 'masuk' ? 'success' : 'warning');
        }
    } else {
        $_SESSION['alert'] = [
            'type' => 'error',
            'message' => 'Gagal menyimpan: ' . mysqli_error($conn)
        ];
    }

    header("Location: index.php");
    exit;
}