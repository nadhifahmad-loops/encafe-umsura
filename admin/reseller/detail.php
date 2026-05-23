<?php
session_start();
include '../../config/database.php';
include '../includes/header.php';
include '../includes/sidebar.php';

// Proteksi Admin (Opsional, pastikan auth sudah jalan)
if ($_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$id = (int)$_GET['id'];

// Ambil data tenant
$query = mysqli_query($conn, "SELECT * FROM tenant WHERE id = $id");
$t = mysqli_fetch_assoc($query);

if (!$t) {
    echo "<div class='content'><h3>Data tenant tidak ditemukan</h3><a href='index.php'>Kembali</a></div>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Detail Pendaftaran Tenant</title>
    <style>
        .card {
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,.05);
            border: 1px solid #eee;
        }
        .section-title {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
            margin-bottom: 20px;
            color: #1e3a8a; /* Biru Tenant */
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .row {
            display: grid;
            grid-template-columns: 200px 1fr;
            margin-bottom: 15px;
            font-size: 15px;
            line-height: 1.6;
        }
        .row label {
            font-weight: 600;
            color: #64748b;
        }
        .badge {
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .pending { background: #fef3c7; color: #92400e; }
        .disetujui { background: #dcfce7; color: #166534; }
        .ditolak { background: #fee2e2; color: #991b1b; }

        .image-container {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .image-box {
            flex: 1;
            min-width: 300px;
        }
        .image-box h4 {
            font-size: 14px;
            color: #475569;
            margin-bottom: 10px;
        }
        .image-box img {
            width: 100%;
            max-width: 400px;
            border-radius: 12px;
            border: 2px solid #f1f5f9;
            cursor: pointer;
            transition: 0.3s;
        }
        .image-box img:hover {
            transform: scale(1.02);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .action-bar {
            position: sticky;
            bottom: 20px;
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 -10px 20px rgba(0,0,0,0.05);
            display: flex;
            gap: 10px;
            border: 1px solid #eee;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-approve { background: #166534; color: #fff; }
        .btn-approve:hover { background: #14532d; }
        .btn-reject { background: #991b1b; color: #fff; }
        .btn-reject:hover { background: #7f1d1d; }
        .btn-back { background: #f1f5f9; color: #475569; }
        .btn-back:hover { background: #e2e8f0; }
    </style>
</head>
<body>

<div class="content">
    <h2>Detail Pendaftaran Tenant</h2>

    <div class="card">
        <h3 class="section-title"><i class="fas fa-user"></i> Informasi Pemilik</h3>
        <div class="row"><label>Nama Lengkap</label><span><?= htmlspecialchars($t['nama_pemilik']) ?></span></div>
        <div class="row"><label>Nomor WhatsApp</label><span><?= htmlspecialchars($t['nomor_wa']) ?></span></div>
        <div class="row"><label>Status Saat Ini</label>
            <span><span class="badge <?= $t['status'] ?>"><?= $t['status'] ?></span></span>
        </div>
    </div>

    <div class="card">
        <h3 class="section-title"><i class="fas fa-store"></i> Informasi Bisnis / UMKM</h3>
        <div class="row"><label>Nama Toko</label><strong><?= htmlspecialchars($t['nama_toko']) ?></strong></div>
        <div class="row"><label>Kategori</label><span><?= ucfirst($t['kategori_produk']) ?></span></div>
        <div class="row"><label>Alamat Usaha</label><span><?= htmlspecialchars($t['alamat_usaha']) ?></span></div>
        <div class="row"><label>Nomor NIB</label><span><?= $t['nib'] ? $t['nib'] : '-' ?></span></div>
        <div class="row"><label>Tanggal Daftar</label><span><?= date('d F Y, H:i', strtotime($t['tgl_daftar'])) ?></span></div>
    </div>

    <div class="card">
        <h3 class="section-title"><i class="fas fa-images"></i> Lampiran Dokumen</h3>
        <div class="image-container">
            <div class="image-box">
                <h4>Foto KTP Pemilik</h4>
                <a href="../assets/uploads/ktp_tenant/<?= $t['foto_ktp'] ?>" target="_blank">
                    <img src="../assets/uploads/ktp_tenant/<?= $t['foto_ktp'] ?>" alt="KTP">
                </a>
            </div>
            <div class="image-box">
                <h4>Foto Produk Unggulan</h4>
                <a href="../assets/uploads/produk_tenant/<?= $t['foto_produk'] ?>" target="_blank">
                    <img src="../assets/uploads/produk_tenant/<?= $t['foto_produk'] ?>" alt="Produk">
                </a>
            </div>
        </div>
    </div>

    <div class="action-bar">
        <a href="index.php" class="btn btn-back">Kembali</a>
        
        <?php if($t['status'] == 'pending'): ?>
            <a href="approve-tenant.php?id=<?= $t['id'] ?>" 
               class="btn btn-approve" 
               onclick="return confirm('Apakah Anda yakin ingin menyetujui UMKM ini?')">
               Setujui & Publikasikan
            </a>
            <a href="reject-tenant.php?id=<?= $t['id'] ?>" 
               class="btn btn-reject"
               onclick="return confirm('Tolak pendaftaran ini?')">
               Tolak Pendaftaran
            </a>
        <?php endif; ?>
    </div>
</div>

</body>
</html>