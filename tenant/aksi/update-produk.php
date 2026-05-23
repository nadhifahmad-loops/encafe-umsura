<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['tenant_session']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../auth/login.php");
    exit;
}

$tid = $_SESSION['tenant_session']['id'];
$id  = (int)$_POST['id'];
$action = $_POST['action'] ?? 'save';

// 1. Cek produk milik tenant & ambil status + ID jembatan ke tabel produk
$q_prod = $conn->query("SELECT status, produk_id, has_varian, foto_utama, foto_2, foto_3 FROM produk_tenant WHERE id = $id AND tenant_id = $tid");

if ($q_prod->num_rows === 0) {
    $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Produk tidak ditemukan.'];
    header("Location: ../produk.php");
    exit;
}

$current_prod    = $q_prod->fetch_assoc();
$status          = $current_prod['status'];
$produk_id_kasir = $current_prod['produk_id']; // ID di tabel `produk` (null jika belum disetujui)

// Apakah detail bisa diedit (hanya draft atau ditolak)
$editable = in_array($status, ['draft', 'ditolak']);

// ============================================================
// PARSING INPUT VARIAN
// ============================================================
$vt_nama_list  = $_POST['vt_nama']  ?? [];
$vt_harga_list = $_POST['vt_harga'] ?? [];
$vt_stok_list  = $_POST['vt_stok']  ?? [];
$vt_id_list    = $_POST['vt_id']    ?? [];

$varianAktif = false;
foreach ($vt_nama_list as $vn) {
    if (trim($vn) !== '') { $varianAktif = true; break; }
}
$has_varian = $varianAktif ? 1 : 0;

// ============================================================
// HITUNG STOK & HARGA UTAMA
// ============================================================
$stok  = (int)$_POST['stok'];

// Jika varian aktif, harga & stok utama = 0
if ($varianAktif) {
    $stok  = 0;
}

// ============================================================
// A. JIKA DRAFT / DITOLAK → UPDATE SEMUA DATA + VARIAN
// ============================================================
if ($editable) {
    $nama_produk       = $conn->real_escape_string($_POST['nama_produk']);
    $kategori_id       = (int)$_POST['kategori_id'];
    $satuan            = $conn->real_escape_string($_POST['satuan']);
    $harga             = $varianAktif ? 0 : (int)$_POST['harga'];
    $deskripsi_singkat = $conn->real_escape_string($_POST['deskripsi_singkat']);
    $deskripsi_panjang = $conn->real_escape_string($_POST['deskripsi_panjang']);

    // Upload foto
    $upload_dir = '../../../assets/img/produk/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $update_foto_sql = "";
    foreach (['foto_utama', 'foto_2', 'foto_3'] as $f) {
        if (isset($_FILES[$f]) && $_FILES[$f]['error'] === UPLOAD_ERR_OK) {
            $ext      = strtolower(pathinfo($_FILES[$f]['name'], PATHINFO_EXTENSION));
            $new_name = 'tenant_' . $tid . '_' . time() . '_' . rand(100,999) . '_' . $f . '.' . $ext;
            if (move_uploaded_file($_FILES[$f]['tmp_name'], $upload_dir . $new_name)) {
                if (!empty($current_prod[$f]) && file_exists($upload_dir . $current_prod[$f])) {
                    unlink($upload_dir . $current_prod[$f]);
                }
                $update_foto_sql .= ", $f = '$new_name'";
            }
        }
    }

    $sql = "UPDATE produk_tenant SET 
            nama_produk = '$nama_produk', 
            kategori_id = $kategori_id, 
            satuan = '$satuan', 
            harga = $harga, 
            stok = $stok,
            has_varian = $has_varian,
            deskripsi_singkat = '$deskripsi_singkat', 
            deskripsi_panjang = '$deskripsi_panjang' 
            $update_foto_sql 
            WHERE id = $id AND tenant_id = $tid";

    if ($conn->query($sql)) {

        // ============================================================
        // SIMPAN / UPDATE produk_tenant_varian
        // ============================================================
        // Kumpulkan ID varian yang dikirim (untuk deteksi yang dihapus)
        $submitted_vt_ids = array_filter(array_map('intval', $vt_id_list));

        if ($varianAktif) {
            // Hapus varian yang sudah tidak ada di form
            if (!empty($submitted_vt_ids)) {
                $ids_str = implode(',', $submitted_vt_ids);
                $conn->query("DELETE FROM produk_tenant_varian WHERE produk_tenant_id = $id AND id NOT IN ($ids_str)");
            } else {
                // Fresh — hapus semua lalu insert ulang
                $conn->query("DELETE FROM produk_tenant_varian WHERE produk_tenant_id = $id");
            }

            foreach ($vt_nama_list as $i => $vn) {
                $vn = trim($vn);
                if ($vn === '') continue;
                $vn_esc  = $conn->real_escape_string($vn);
                $vh      = max(0, (float)($vt_harga_list[$i] ?? 0));
                $vs      = max(0, (int)($vt_stok_list[$i] ?? 0));
                $vid     = (int)($vt_id_list[$i] ?? 0);

                if ($vid > 0) {
                    $conn->query("UPDATE produk_tenant_varian SET
                        nama_varian = '$vn_esc', harga = $vh, stok = $vs
                        WHERE id = $vid AND produk_tenant_id = $id");
                } else {
                    $conn->query("INSERT INTO produk_tenant_varian (produk_tenant_id, nama_varian, harga, stok)
                        VALUES ($id, '$vn_esc', $vh, $vs)");
                }
            }
        } else {
            // Varian dinonaktifkan → hapus semua varian tenant
            $conn->query("DELETE FROM produk_tenant_varian WHERE produk_tenant_id = $id");
        }

        // Jika tombol "Ajukan ke Admin" ditekan
        if ($action === 'pending') {
            $conn->query("UPDATE produk_tenant SET status = 'pending' WHERE id = $id AND tenant_id = $tid");
            $nama_esc = $conn->real_escape_string($_POST['nama_produk']);
            $conn->query("INSERT INTO notifikasi_tenant (tenant_id, judul, pesan, tipe) 
                VALUES ($tid, 'Produk Diajukan', 'Produk \"$nama_esc\" sedang ditinjau oleh Admin.', 'info')");
            $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Produk disimpan dan berhasil diajukan ke Admin.'];
            header("Location: ../produk.php");
            exit;
        }

        $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Data produk berhasil diperbarui.'];
    } else {
        $_SESSION['tenant_alert'] = ['type' => 'error', 'message' => 'Gagal memperbarui produk: ' . $conn->error];
    }

// ============================================================
// B. JIKA LIVE / PENDING → HANYA UPDATE STOK
// ============================================================
} else {

    if ($has_varian) {
        // Update stok per-varian di produk_tenant_varian
        foreach ($vt_nama_list as $i => $vn) {
            if (trim($vn) === '') continue;
            $vid = (int)($vt_id_list[$i] ?? 0);
            $vs  = max(0, (int)($vt_stok_list[$i] ?? 0));

            if ($vid > 0) {
                $conn->query("UPDATE produk_tenant_varian SET stok = $vs WHERE id = $vid AND produk_tenant_id = $id");

                // Sinkronisasi stok ke produk_varian jika sudah live
                if ($status === 'live' && !empty($produk_id_kasir)) {
                    // Cari varian di produk_varian berdasarkan nama (mapping via nama_varian)
                    $vn_esc = $conn->real_escape_string(trim($vn));
                    $conn->query("UPDATE produk_varian SET stok = $vs 
                        WHERE produk_id = $produk_id_kasir AND nama_varian = '$vn_esc'");
                }
            }
        }

        $conn->query("UPDATE produk_tenant SET stok = 0, has_varian = 1 WHERE id = $id AND tenant_id = $tid");
        $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Stok varian berhasil diperbarui.'];

    } else {
        // Produk tanpa varian — update stok utama saja
        $conn->query("UPDATE produk_tenant SET stok = $stok WHERE id = $id AND tenant_id = $tid");

        // Sinkronisasi stok ke tabel produk (kasir)
        if ($status === 'live' && !empty($produk_id_kasir)) {
            $conn->query("UPDATE produk SET stok = $stok WHERE id = $produk_id_kasir AND tenant_id = $tid");
        }

        $_SESSION['tenant_alert'] = ['type' => 'success', 'message' => 'Stok berhasil diperbarui.'];
    }
}

header("Location: ../edit.php?id=$id");
exit;
?>
