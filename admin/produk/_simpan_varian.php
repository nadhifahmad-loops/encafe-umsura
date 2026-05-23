<?php
// ============================================================
// FILE: admin/produk/_simpan_varian.php
// ============================================================

// Pastikan $produk_id (dari tabel produk master) tersedia
if (!isset($produk_id) || $produk_id <= 0) return;

// Fallback: Jika $produk_tenant_id belum ditangkap dari file eksekusi utama, kita cari secara manual
if (!isset($produk_tenant_id) || $produk_tenant_id == 0) {
    $q_pt = mysqli_query($conn, "SELECT id FROM produk_tenant WHERE produk_id = $produk_id LIMIT 1");
    $produk_tenant_id = ($q_pt && mysqli_num_rows($q_pt) > 0) ? mysqli_fetch_assoc($q_pt)['id'] : 0;
}

$has_varian = 0;
// Cek apakah toggle varian diaktifkan dari form
$is_varian_active = isset($_POST['has_varian']) ? 1 : 0;

if ($is_varian_active && isset($_POST['varian_nama']) && !empty($_POST['varian_nama'])) {
    $varian_nama           = $_POST['varian_nama'] ?? [];
    $varian_id_list        = $_POST['varian_id'] ?? [];
    $varian_harga_asli     = $_POST['varian_harga_asli'] ?? [];
    $varian_harga_jual     = $_POST['varian_harga_jual'] ?? [];
    $varian_harga_reseller = $_POST['varian_harga_reseller'] ?? [];
    $varian_stok           = $_POST['varian_stok'] ?? [];

    // ID varian yang dikirim dari form (untuk deteksi yang dihapus saat edit)
    $submitted_ids = array_filter(array_map('intval', $varian_id_list));

    // Hapus varian master yang tidak ada di form lagi
    if (!empty($submitted_ids)) {
        $id_list_str = implode(',', $submitted_ids);
        mysqli_query($conn, "DELETE FROM produk_varian WHERE produk_id = $produk_id AND id NOT IN ($id_list_str)");
    } else {
        // Jika ini insert baru atau semua ID lama dihapus
        mysqli_query($conn, "DELETE FROM produk_varian WHERE produk_id = $produk_id");
        if ($produk_tenant_id > 0) {
            mysqli_query($conn, "DELETE FROM produk_tenant_varian WHERE produk_tenant_id = $produk_tenant_id");
        }
    }

    $active_varian_names = []; // Untuk melacak nama varian apa saja yang tersimpan

    foreach ($varian_nama as $i => $nama_var) {
        $nama_var = trim($nama_var);
        if ($nama_var === '') continue;

        $nama_esc  = mysqli_real_escape_string($conn, $nama_var);
        $active_varian_names[] = "'$nama_esc'";

        $h_asli    = max(0, (int)($varian_harga_asli[$i] ?? 0));
        $h_jual    = max(0, (int)($varian_harga_jual[$i] ?? $h_asli));
        $h_resell  = !empty($varian_harga_reseller[$i]) ? (int)$varian_harga_reseller[$i] : 'NULL';
        $stok      = max(0, (int)($varian_stok[$i] ?? 0));
        $vid       = (int)($varian_id_list[$i] ?? 0);

        // 1. SIMPAN KE TABEL MASTER (produk_varian)
        if ($vid > 0) {
            mysqli_query($conn, "UPDATE produk_varian SET
                nama_varian    = '$nama_esc',
                harga_asli     = $h_asli,
                harga_jual     = $h_jual,
                harga_reseller = " . ($h_resell === 'NULL' ? 'NULL' : $h_resell) . ",
                stok           = $stok
                WHERE id = $vid AND produk_id = $produk_id");
        } else {
            mysqli_query($conn, "INSERT INTO produk_varian
                (produk_id, nama_varian, harga_asli, harga_jual, harga_reseller, stok)
                VALUES
                ($produk_id, '$nama_esc', $h_asli, $h_jual,
                " . ($h_resell === 'NULL' ? 'NULL' : $h_resell) . ",
                $stok)");
        }

        // 2. SIMPAN KE TABEL TENANT (produk_tenant_varian)
        if ($produk_tenant_id > 0) {
            // Karena tabel tenant tidak mengirimkan ID Varian ke form (hanya pusat), 
            // kita lakukan pengecekan sinkronisasi berdasarkan Nama Varian
            $cek_tenant_varian = mysqli_query($conn, "SELECT id FROM produk_tenant_varian WHERE produk_tenant_id = $produk_tenant_id AND nama_varian = '$nama_esc'");
            
            if (mysqli_num_rows($cek_tenant_varian) > 0) {
                // Update jika sudah ada
                mysqli_query($conn, "UPDATE produk_tenant_varian SET
                    harga = $h_asli, 
                    stok = $stok
                    WHERE produk_tenant_id = $produk_tenant_id AND nama_varian = '$nama_esc'");
            } else {
                // Insert baru
                mysqli_query($conn, "INSERT INTO produk_tenant_varian 
                    (produk_tenant_id, nama_varian, harga, stok, is_aktif) 
                    VALUES 
                    ($produk_tenant_id, '$nama_esc', $h_asli, $stok, 1)");
            }
        }
        $has_varian = 1;
    }

    // Bersihkan varian di tabel tenant yang dihapus oleh admin
    if ($produk_tenant_id > 0 && !empty($active_varian_names)) {
        $names_str = implode(',', $active_varian_names);
        mysqli_query($conn, "DELETE FROM produk_tenant_varian WHERE produk_tenant_id = $produk_tenant_id AND nama_varian NOT IN ($names_str)");
    }

} else {
    // Jika toggle OFF, hapus semua varian di master & tenant
    mysqli_query($conn, "DELETE FROM produk_varian WHERE produk_id = $produk_id");
    if ($produk_tenant_id > 0) {
        mysqli_query($conn, "DELETE FROM produk_tenant_varian WHERE produk_tenant_id = $produk_tenant_id");
    }
}

// Update flag has_varian di tabel master (produk)
mysqli_query($conn, "UPDATE produk SET has_varian = $has_varian WHERE id = $produk_id");

// Update flag has_varian di tabel tenant (produk_tenant)
if ($produk_tenant_id > 0) {
    mysqli_query($conn, "UPDATE produk_tenant SET has_varian = $has_varian WHERE id = $produk_tenant_id");
}

// ============================================================
// 3. KIRIM NOTIFIKASI KE TENANT (Hanya jika proses tambah baru)
// ============================================================
// Memanfaatkan variabel $tenant_id dan $nama dari file utama (tambah produk)
// Mengecek ketiadaan parameter $_GET['id'] biasanya jadi indikator ini halaman Tambah, bukan Edit
if (isset($tenant_id) && isset($nama) && !isset($_GET['id'])) {
    
    $nama_produk_esc = mysqli_real_escape_string($conn, $nama);
    
    // Susun isi pesan
    $pesan_notif = "Produk baru: *" . $nama_produk_esc . "* telah ditambahkan ke etalase Anda oleh Admin.";
    if ($has_varian) {
        $jml_varian = count(array_filter(array_map('trim', $_POST['varian_nama'] ?? [])));
        $pesan_notif .= " (Termasuk " . $jml_varian . " varian).";
    }
    
    $query_notif = "INSERT INTO notifikasi_tenant (tenant_id, tipe, judul, pesan, is_read, tgl_dibuat) 
                    VALUES ($tenant_id, 'info', 'Etalase Produk Diperbarui', '$pesan_notif', 0, NOW())";
    
    mysqli_query($conn, $query_notif);
}
?>