<?php
session_start();
include '../../config/database.php';
$page = "Tambah Tenant";

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    // Tangkap data dari form
    $nama_toko    = mysqli_real_escape_string($conn, $_POST['nama_toko']);
    $nama_pemilik = mysqli_real_escape_string($conn, $_POST['nama_pemilik']);
    $alamat_usaha = mysqli_real_escape_string($conn, $_POST['alamat_usaha']);
    $nomor_wa     = mysqli_real_escape_string($conn, $_POST['nomor_wa']);
    $is_aktif     = isset($_POST['is_aktif']) ? 1 : 0;
    
    // Karena ditambah manual oleh admin, status langsung disetujui
    $status       = 'disetujui';

    // Tangkap latitude dan longitude dari peta
    $lat = isset($_POST['lat']) && $_POST['lat'] != '' ? (float)$_POST['lat'] : 'NULL';
    $lng = isset($_POST['lng']) && $_POST['lng'] != '' ? (float)$_POST['lng'] : 'NULL';

    if($nama_toko == '' || $nama_pemilik == ''){
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Nama Toko dan Nama Pemilik wajib diisi'];
        header('Location: tambah-tenant.php');
        exit;
    } else {
        // Susun value lat dan lng agar tidak pakai kutip jika NULL
        $lat_val = $lat !== 'NULL' ? "'$lat'" : "NULL";
        $lng_val = $lng !== 'NULL' ? "'$lng'" : "NULL";

        $query = "INSERT INTO tenant (nama_toko, nama_pemilik, alamat_usaha, nomor_wa, is_aktif, status, latitude, longitude) 
                  VALUES ('$nama_toko', '$nama_pemilik', '$alamat_usaha', '$nomor_wa', '$is_aktif', '$status', $lat_val, $lng_val)";

        if(mysqli_query($conn, $query)){
            $_SESSION['alert'] = ['type' => 'success', 'message' => 'Tenant berhasil ditambahkan secara manual'];
            header('Location: daftar-tenant.php'); // Arahkan ke halaman daftar tenant
            exit;
        } else {
            $_SESSION['alert'] = ['type' => 'error', 'message' => 'Gagal menambahkan Tenant: ' . mysqli_error($conn)];
            header('Location: tambah-tenant.php');
            exit;
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Tambahkan FontAwesome & Leaflet CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

<!-- Tangkap Session Alert jika ada error validasi -->
<?php if(isset($_SESSION['alert'])): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: '<?= $_SESSION['alert']['type'] ?>',
        title: '<?= $_SESSION['alert']['message'] ?>',
        showConfirmButton: false,
        timer: 3000
    });
});
</script>
<?php unset($_SESSION['alert']); endif; ?>

<div class="content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Tambah Tenant Baru</h2>

        <!-- Bungkus Tombol Kembali & Simpan agar berjajar rapi -->
        <div style="display: flex; gap: 10px; align-items: center;">
            <a href="daftar-tenant.php"
                style="background: #f1f5f9; color: #475569; padding: 12px 20px; border: 1px solid #cbd5e1; border-radius: 8px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <button type="submit" class="btn-primary" form="contentForm" id="btnSubmit"
                style="background: #0a6b4e; color: #fff; padding: 12px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-save"></i> Simpan Tenant
            </button>
        </div>
    </div>

    <form method="post" id="contentForm"
        style="background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">

        <div style="display: flex; gap: 20px; margin-bottom: 15px;">
            <div style="flex: 1;">
                <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Nama Toko / Tenant
                    *</label>
                <input type="text" name="nama_toko" placeholder="Contoh: Keripik Betro Jaya" required
                    style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;">
            </div>
            <div style="flex: 1;">
                <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Nama Pemilik *</label>
                <input type="text" name="nama_pemilik" placeholder="Nama Lengkap Pemilik" required
                    style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;">
            </div>
        </div>

        <div style="display: flex; gap: 20px; margin-bottom: 15px;">
            <div style="flex: 1;">
                <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Nomor WhatsApp</label>
                <input type="number" name="nomor_wa" placeholder="Contoh: 081234567890"
                    style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;">
            </div>
            <div style="flex: 1; padding: 12px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Status
                    Operasional</label>
                <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-size:14px;">
                    <input type="checkbox" name="is_aktif" checked style="width: 18px; height: 18px;">
                    Langsung Aktifkan Toko Ini
                </label>
            </div>
        </div>

        <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Alamat Usaha & Peta
            Lokasi</label>
        <textarea name="alamat_usaha" id="alamat" rows="3"
            placeholder="Ketik alamat lengkap untuk mencari titik di peta..." onkeyup="cariAlamat()"
            style="width:100%; padding:12px; border:1px solid #ddd; border-radius:8px; margin-bottom: 15px;"></textarea>

        <!-- Area Maps -->
        <div style="position: relative; margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <span style="font-size: 13px; color: #64748b;"><i class="fas fa-info-circle"></i> Geser pin merah atau
                    ketik alamat di atas untuk menentukan lokasi.</span>
                <button type="button" onclick="getLocation()"
                    style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                    <i class="fas fa-location-crosshairs"></i> Gunakan Lokasi Saya
                </button>
            </div>
            <!-- Z-index diset agar maps tidak menutupi elemen lain -->
            <div id="map" style="height:350px; border-radius: 8px; border: 1px solid #ddd; z-index: 1;"></div>
        </div>

        <!-- Hidden input untuk menyimpan Lat & Lng -->
        <input type="hidden" name="lat" id="lat">
        <input type="hidden" name="lng" id="lng">

    </form>
</div>

<!-- Tambahkan JS SweetAlert & Leaflet -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
// Mencegah multiple klik tombol simpan
document.getElementById("contentForm").addEventListener("submit", function() {
    const btn = document.getElementById("btnSubmit");
    btn.innerHTML = "<i class='fas fa-spinner fa-spin'></i> Menyimpan...";
    btn.disabled = true;
});

// === LOGIKA PETA (LEAFLET.JS) ===

// Titik default (Bisa disesuaikan dengan koordinat tengah kotamu / kampus)
var initLat = -7.2575;
var initLng = 112.7521;

// Inisialisasi Peta
var map = L.map('map').setView([initLat, initLng], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

// Tambahkan Marker yang bisa di drag
var marker = L.marker([initLat, initLng], {
    draggable: true
}).addTo(map);

// Set value hidden input ke titik default pada awalnya
document.getElementById('lat').value = initLat;
document.getElementById('lng').value = initLng;

// Update koordinat saat marker digeser
marker.on('dragend', function(e) {
    var position = marker.getLatLng();
    document.getElementById('lat').value = position.lat;
    document.getElementById('lng').value = position.lng;
    updateAlamat(position.lat, position.lng);
});

// Update koordinat saat peta diklik
map.on('click', function(e) {
    marker.setLatLng(e.latlng);
    document.getElementById('lat').value = e.latlng.lat;
    document.getElementById('lng').value = e.latlng.lng;
    updateAlamat(e.latlng.lat, e.latlng.lng);
});

// Fungsi mengubah koordinat menjadi teks alamat (Reverse Geocoding)
let delayReverse;

function updateAlamat(lat, lng) {
    clearTimeout(delayReverse);
    delayReverse = setTimeout(() => {
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
            .then(response => response.json())
            .then(data => {
                if (data && data.display_name) {
                    // Hanya update alamat jika kolom textarea kosong, agar ketikan manual admin tidak tertimpa
                    let textarea = document.getElementById('alamat');
                    if (textarea.value === '') {
                        textarea.value = data.display_name;
                    }
                }
            })
            .catch(err => console.log(err));
    }, 500);
}

// Fungsi mendeteksi lokasi perangkat saat ini
function getLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            var lat = position.coords.latitude;
            var lng = position.coords.longitude;

            map.setView([lat, lng], 16);
            marker.setLatLng([lat, lng]);

            document.getElementById('lat').value = lat;
            document.getElementById('lng').value = lng;

            // Paksa update textarea jika pakai GPS
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.display_name) {
                        document.getElementById('alamat').value = data.display_name;
                    }
                });
        }, function(error) {
            alert("Gagal mengambil lokasi. Pastikan izin lokasi diaktifkan pada browser Anda.");
        });
    } else {
        alert("Browser tidak mendukung fitur lokasi.");
    }
}

// Fungsi mencari koordinat berdasarkan ketikan di form alamat
let delayTimer;

function cariAlamat() {
    clearTimeout(delayTimer);
    delayTimer = setTimeout(function() {
        let query = document.getElementById('alamat').value;
        if (query.length < 5) return;

        fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${query}`)
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    let lat = data[0].lat;
                    let lon = data[0].lon;

                    map.setView([lat, lon], 16);
                    marker.setLatLng([lat, lon]);

                    document.getElementById('lat').value = lat;
                    document.getElementById('lng').value = lon;
                }
            })
            .catch(err => console.log(err));
    }, 800);
}
</script>