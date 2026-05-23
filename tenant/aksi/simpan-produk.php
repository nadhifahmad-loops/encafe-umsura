<?php
// ============================================================
// FILE: tenant/aksi/simpan-produk.php  (VERSI BARU - support varian)
// Perubahan: menambah logika simpan varian produk_tenant
// ============================================================
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['tenant_session'])) {
    header("Location: ../auth/login.php"); exit;
}

$tid = $_SESSION['tenant_session']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama              = trim($_POST['nama_produk'] ?? '');
    $kategori          = (int)($_POST['kategori_id'] ?? 0);
    $satuan            = $_POST['satuan'] ?? 'pcs';
    $harga             = (float)($_POST['harga'] ?? 0);
    $stok              = (int)($_POST['stok'] ?? 0);
    $deskripsi_singkat = trim($_POST['deskripsi_singkat'] ?? '');
    $deskripsi_panjang = trim($_POST['deskripsi_panjang'] ?? '');
    $action            = $_POST['action'] ?? 'draft';
    $status            = in_array($action, ['draft', 'pending']) ? $action : 'draft';

    // ===== CEK APAKAH VARIAN DIAKTIFKAN =====
    $has_varian    = 0;
    $vt_nama_list  = $_POST['vt_nama']  ?? [];
    $vt_harga_list = $_POST['vt_harga'] ?? [];
    $vt_stok_list  = $_POST['vt_stok']  ?? [];
    $vt_id_list    = $_POST['vt_id']    ?? [];

    // Varian aktif jika ada minimal 1 baris nama yang tidak kosong
    $varianAktif = false;
    foreach ($vt_nama_list as $vn) {
        if (trim($vn) !== '') { $varianAktif = true; break; }
    }

    // Jika varian aktif, harga & stok utama dibebaskan (default 0)
    if ($varianAktif) {
        $harga = 0;
        $stok  = 0;
        $has_varian = 1;
    }

    // Validasi dasar
    if (empty($nama) || $kategori <= 0) {
        $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Nama dan Kategori wajib diisi!'];
        header("Location: ../tambah-produk.php"); exit;
    }
    if (!$varianAktif && $harga <= 0) {
        $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Harga wajib diisi (atau aktifkan Varian Produk)!'];
        header("Location: ../tambah-produk.php"); exit;
    }

    // Upload foto
    $upload_dir = '../../assets/img/produk/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $fotos = ['foto_utama' => NULL, 'foto_2' => NULL, 'foto_3' => NULL];
    foreach (['foto_utama', 'foto_2', 'foto_3'] as $field) {
        if (!empty($_FILES[$field]['name'])) {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif']) && $_FILES[$field]['size'] <= 2097152) {
                $fname = 'produk_' . time() . '_' . $tid . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $upload_dir . $fname)) {
                    $fotos[$field] = $fname;
                }
            }
        }
    }

    if (empty($fotos['foto_utama']) && $status === 'pending') {
        $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Foto Utama wajib ada untuk mengajukan produk.'];
        header("Location: ../tambah-produk.php"); exit;
    }

    // INSERT produk_tenant
    $stmt = $conn->prepare("INSERT INTO produk_tenant 
        (tenant_id, kategori_id, nama_produk, deskripsi_singkat, deskripsi_panjang,
         harga, stok, satuan, foto_utama, foto_2, foto_3, status, has_varian)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssdisssssi",
        $tid, $kategori, $nama, $deskripsi_singkat, $deskripsi_panjang,
        $harga, $stok, $satuan,
        $fotos['foto_utama'], $fotos['foto_2'], $fotos['foto_3'],
        $status, $has_varian);

    if ($stmt->execute()) {
        $produk_tenant_id = $conn->insert_id;

        // ===== SIMPAN VARIAN JIKA ADA =====
        if ($varianAktif && $produk_tenant_id > 0) {
            foreach ($vt_nama_list as $i => $vn) {
                $vn = trim($vn);
                if ($vn === '') continue;
                $vn_esc  = $conn->real_escape_string($vn);
                $vh      = max(0, (float)($vt_harga_list[$i] ?? 0));
                $vs      = max(0, (int)($vt_stok_list[$i] ?? 0));
                $conn->query("INSERT INTO produk_tenant_varian
                    (produk_tenant_id, nama_varian, harga, stok)
                    VALUES ($produk_tenant_id, '$vn_esc', $vh, $vs)");
            }
        }
        // ====================================

        if ($status === 'pending') {
            $conn->query("INSERT INTO notifikasi_tenant (tenant_id, judul, pesan, tipe)
                VALUES ($tid, 'Produk Diajukan', 'Produk \"$nama\" sedang ditinjau admin.', 'info')");

            $nama_toko    = $_SESSION['tenant_session']['nama_toko'] ?? 'Seorang Tenant';
            $judul_admin  = "Pengajuan Produk Baru";
            $pesan_admin  = "Tenant $nama_toko mengajukan produk baru: $nama.";
            $q_admin = $conn->query("SELECT id FROM admin LIMIT 1");
            if ($admin = $q_admin->fetch_assoc()) {
                $admin_id = $admin['id'];
                $stmt_admin = $conn->prepare("INSERT INTO notifikasi_admin (admin_id, judul, pesan, tipe) VALUES (?, ?, ?, 'info')");
                $stmt_admin->bind_param("iss", $admin_id, $judul_admin, $pesan_admin);
                $stmt_admin->execute();
            }
        }

        $_SESSION['tenant_alert'] = [
            'type' => 'success',
            'message' => $status === 'pending' ? 'Produk berhasil diajukan!' : 'Draft berhasil disimpan.'
        ];
        header("Location: ../produk.php"); exit;
    }
}
header("Location: ../tambah-produk.php"); exit;