<?php
session_start();
include '../../config/database.php';
require_once '../includes/log_activity.php';

// Cek session admin
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

$admin_id = getAdminId($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_produk_tenant'])) {
    $id_pt = (int)$_POST['id_produk_tenant'];
    
    // 1. AMBIL DATA DARI PRODUK TENANT
    $q_pt = $conn->query("
        SELECT pt.*, t.nama_toko 
        FROM produk_tenant pt 
        JOIN tenant t ON pt.tenant_id = t.id 
        WHERE pt.id = $id_pt AND pt.status = 'pending'
    ");
    
    if ($q_pt->num_rows > 0) {
        $data_pt = $q_pt->fetch_assoc();
        
        $tenant_id = $data_pt['tenant_id'];
        
        // 2. LOGIKA PERHITUNGAN POTONGAN 10% (harga produk utama)
        $harga_jual_konsumen = $data_pt['harga'];
        $margin_admin        = $harga_jual_konsumen * 0.10;
        $harga_asli_tenant   = $harga_jual_konsumen - $margin_admin;

        $nama_produk       = $conn->real_escape_string($data_pt['nama_produk']);
        $deskripsi_singkat = $conn->real_escape_string($data_pt['deskripsi_singkat']); 
        $deskripsi_panjang = $conn->real_escape_string($data_pt['deskripsi_panjang']); 
        $stok              = $data_pt['stok'];
        $kategori_id       = $data_pt['kategori_id'] ? $data_pt['kategori_id'] : 'NULL';
        $foto              = $data_pt['foto_utama'] ? "'".$conn->real_escape_string($data_pt['foto_utama'])."'" : "NULL";
        $has_varian_raw    = (int)($data_pt['has_varian'] ?? 0);
        
        // Gabungkan foto_2 dan foto_3 jika ada
        $foto_lain_arr = [];
        if(!empty($data_pt['foto_2'])) $foto_lain_arr[] = $data_pt['foto_2'];
        if(!empty($data_pt['foto_3'])) $foto_lain_arr[] = $data_pt['foto_3'];
        $foto_lain_json = empty($foto_lain_arr) ? "NULL" : "'" . $conn->real_escape_string(json_encode($foto_lain_arr)) . "'";

        $conn->begin_transaction();

        try {
            // 3. INSERT KE TABEL `produk` — has_varian diset sementara 0, diupdate setelah varian dicopek
            $insert_produk = "INSERT INTO produk (
                tenant_id, nama_produk, deskripsi_singkat, deskripsi_panjang, harga_asli, margin_admin, 
                harga_jual, foto, foto_lain, is_aktif, stok, margin_type, margin_value, kategori_id, has_varian, created_at
            ) VALUES (
                $tenant_id, '$nama_produk', '$deskripsi_singkat', '$deskripsi_panjang',
                $harga_asli_tenant, $margin_admin, $harga_jual_konsumen,
                $foto, $foto_lain_json, 1, $stok, 'rupiah', $margin_admin, $kategori_id, 0, NOW()
            )";
            
            if (!$conn->query($insert_produk)) {
                throw new Exception("Gagal simpan ke tabel produk: " . $conn->error);
            }
            
            $id_produk_baru = $conn->insert_id;

            // ============================================================
            // 4a. SALIN VARIAN: produk_tenant_varian  →  produk_varian
            // ============================================================
            $has_varian_final = 0;
            if ($has_varian_raw) {
                $q_ptv = $conn->query("
                    SELECT * FROM produk_tenant_varian 
                    WHERE produk_tenant_id = $id_pt AND is_aktif = 1 
                    ORDER BY id ASC
                ");
                if ($q_ptv && $q_ptv->num_rows > 0) {
                    while ($ptv = $q_ptv->fetch_assoc()) {
                        // Tenant set harga jual konsumen → kita turunkan margin 10%
                        $harga_jual_varian  = (float)$ptv['harga'];
                        $harga_asli_varian  = $harga_jual_varian * 0.90; // 90% untuk tenant
                        $stok_varian        = (int)$ptv['stok'];
                        $nama_varian_esc    = $conn->real_escape_string($ptv['nama_varian']);

                        if (!$conn->query("INSERT INTO produk_varian 
                            (produk_id, nama_varian, harga_asli, harga_jual, stok, is_aktif)
                            VALUES ($id_produk_baru, '$nama_varian_esc', $harga_asli_varian, $harga_jual_varian, $stok_varian, 1)"))
                        {
                            throw new Exception("Gagal simpan varian: " . $conn->error);
                        }
                    }
                    $has_varian_final = 1;
                }
            }

            // 4b. UPDATE FLAG has_varian DI TABEL produk
            $conn->query("UPDATE produk SET has_varian = $has_varian_final WHERE id = $id_produk_baru");

            // 4c. UPDATE TABEL `produk_tenant` → LIVE, catat produk_id jembatan
            $conn->query("UPDATE produk_tenant SET status = 'live', produk_id = $id_produk_baru, tgl_approved = NOW() WHERE id = $id_pt");

            // 5. KIRIM NOTIFIKASI KE TENANT
            $pesan_notif = $conn->real_escape_string("Selamat! Produk Anda '$nama_produk' telah disetujui dan sekarang tayang di website.");
            $conn->query("INSERT INTO notifikasi_tenant (tenant_id, tipe, judul, pesan, tgl_dibuat) VALUES ($tenant_id, 'success', 'Produk Disetujui', '$pesan_notif', NOW())");

            $conn->commit();
            logActivity($conn, $admin_id, 'Approve Produk', "Produk '{$data_pt['nama_produk']}' dari tenant '{$data_pt['nama_toko']}' disetujui (produk_tenant ID: $id_pt).", 'produk', $id_produk_baru, 'success');
            $_SESSION['alert'] = ['type' => 'success', 'message' => 'Produk berhasil disetujui!'];
            
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['alert'] = ['type' => 'error', 'message' => 'Gagal: ' . $e->getMessage()];
        }
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Produk tidak ditemukan atau sudah diproses.'];
    }

    header("Location: verifikasi.php");
    exit;
}
?>
