<?php
session_start();

// Proteksi Kasir
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    header("Location: ../auth/login.php");
    exit;
}

include '../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$user_id = $_SESSION['user_session']['id'];
$kasir_name = $_SESSION['user_session']['nama_lengkap'] ?? $_SESSION['user_session']['username'];
$today = date('Y-m-d');
$page = $_GET['page'] ?? 'dashboard';

// Cek Sesi Kasir
$qCheck = mysqli_query($conn, "SELECT * FROM kasir_session WHERE user_id = $user_id AND status = 'buka' ORDER BY tanggal_buka DESC LIMIT 1");
$sessionAktif = mysqli_fetch_assoc($qCheck);

// VALIDASI: Jika ada sesi terbuka dari hari sebelumnya, paksa tutup dulu
$harusTutupDulu = false;
if ($sessionAktif) {
    $tanggal_sesi = date('Y-m-d', strtotime($sessionAktif['tanggal_buka']));
    if ($tanggal_sesi < $today) {
        $harusTutupDulu = true;
    }
}

$isSessionActive = ($sessionAktif && !$harusTutupDulu) ? true : false;
$saldo_awal = $isSessionActive ? $sessionAktif['saldo_awal'] : 0;

// PERBAIKAN: Definisikan kembali variabel ini agar tidak error di dashboard.php
$waktu_buka_sesi = $sessionAktif ? $sessionAktif['tanggal_buka'] : date('Y-m-d H:i:s');

// =========================================================================
// QUERY PENJUALAN (BERDASARKAN WAKTU BUKA SESI)
// =========================================================================

// 1. Hitung Penjualan sejak sesi dibuka
$qPenjualan = mysqli_query($conn, "
    SELECT COALESCE(SUM(total_harga), 0) as total 
    FROM transaksi 
    WHERE (kasir_id = '$user_id' OR kasir_id IS NULL OR kasir_id = 0)
    AND tanggal >= '$waktu_buka_sesi' 
    AND status = 'paid'
");
$resultPenjualan = mysqli_fetch_assoc($qPenjualan);
$total_penjualan = $resultPenjualan['total'];

// Rumus Saldo Akhir Sistem (Tanpa Kas Manual Masuk/Keluar)
$saldo_akhir_sistem = $saldo_awal + $total_penjualan;

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content">
    <?php 
    switch ($page) {
        case 'pelanggan':
            include 'konten/pelanggan.php';
            break;
        case 'laporan':
            include 'konten/laporan.php';
            break;
        case 'password':
            include 'konten/password.php';
            break;
        case 'riwayat':
            include 'konten/riwayat.php';
            break;
        default:
            include 'konten/dashboard.php';
            break;
    }
    ?>
</div>

<?php include 'konten/modals.php'; ?>

<script>
// ===========================================
// JAVASCRIPT UNTUK opening.php (FIXED & UX IMPROVED)
// ===========================================

const harusTutupDulu = <?= $harusTutupDulu ? 'true' : 'false'; ?>;
const isSessionActive = <?= $isSessionActive ? 'true' : 'false'; ?>;
const sessionAktifData = <?= $sessionAktif ? json_encode([
    'tanggal_buka' => $sessionAktif['tanggal_buka'],
    'saldo_awal' => $sessionAktif['saldo_awal']
]) : 'null'; ?>;

// Fungsi Tampilkan Modal Tutup Kasir
function showCloseModal() {
    document.getElementById('modalTutupKasir').classList.add('show');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
    const form = document.querySelector(`#${id} form`);
    if (form) form.reset();
}

// Hitung Selisih Uang Saat Tutup Kasir
function calculateSelisih() {
    const fisik = parseInt(document.getElementById('totalUangFisik').value) || 0;
    const sistem = <?= $saldo_akhir_sistem ?>;
    const selisih = fisik - sistem;

    const box = document.getElementById('boxSelisih');
    const text = document.getElementById('textSelisih');
    const alasan = document.getElementById('alasanSelisih');

    if (fisik > 0) {
        box.style.display = 'block';
        if (selisih === 0) {
            box.style.background = '#ecfdf5';
            text.style.color = '#059669';
            text.innerHTML = '<i class="fas fa-check-circle"></i> Saldo Sesuai (Balance)';
            alasan.style.display = 'none';
            alasan.required = false;
        } else {
            box.style.background = '#fff7ed';
            text.style.color = '#ea580c';
            text.innerHTML =
                `<i class="fas fa-exclamation-triangle"></i> Selisih: Rp ${new Intl.NumberFormat('id-ID').format(Math.abs(selisih))} ${selisih > 0 ? '(Uang Lebih)' : '(Uang Kurang)'}`;
            alasan.style.display = 'block';
            alasan.required = true;
        }
    } else {
        box.style.display = 'none';
    }
}

// AJAX: Submit Tutup Kasir
async function submitClosing(e) {
    e.preventDefault();
    const fisik = parseInt(document.getElementById('totalUangFisik').value);
    const sistem = <?= $saldo_akhir_sistem ?>;
    const selisih = fisik - sistem;
    const alasan = document.getElementById('alasanSelisih').value;

    if (selisih !== 0 && !alasan) return Swal.fire('Perhatian', 'Harap isi alasan untuk selisih kas', 'warning');

    const result = await Swal.fire({
        title: 'Konfirmasi Tutup Kasir',
        html: `
            <div style="text-align: left; background: #f8fafc; padding: 15px; border-radius: 8px; font-size: 14px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><span>Saldo Sistem:</span> <strong>Rp ${sistem.toLocaleString('id-ID')}</strong></div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;"><span>Uang Fisik:</span> <strong>Rp ${fisik.toLocaleString('id-ID')}</strong></div>
                <hr style="border-color: #e2e8f0; margin: 10px 0;">
                <div style="display: flex; justify-content: space-between;">
                    <span>Status:</span> 
                    <strong style="color:${selisih === 0 ? '#059669' : '#dc2626'}">
                        ${selisih === 0 ? 'Sesuai' : `Selisih Rp ${Math.abs(selisih).toLocaleString('id-ID')}`}
                    </strong>
                </div>
            </div>
            <p style="font-size: 13px; color: #64748b; margin-top: 15px;">Pastikan uang fisik sudah dihitung dengan benar sebelum menutup sesi.</p>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Tutup Kasir',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0a6b4e'
    });

    if (result.isConfirmed) {
        Swal.fire({
            title: 'Menyimpan Data...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        const formData = new FormData();
        formData.append('total_fisik', fisik);
        formData.append('selisih', selisih);
        formData.append('alasan_selisih', alasan);

        try {
            const response = await fetch('ajax/kasir_close.php', {
                method: 'POST',
                body: formData
            });
            const res = await response.json();
            if (res.success) {
                Swal.fire('Ditutup!', 'Sesi kasir berhasil diakhiri.', 'success').then(() => location.reload());
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Gagal memproses data server.', 'error');
        }
    }
}

// LOGIKA UTAMA: Handle Mode Kasir (Buka Sesi Baru / Paksa Tutup Sesi Lama)
async function handleModeKasir() {
    // 1. Jika sesi hari ini sudah aktif, cukup refresh agar view terupdate
    if (isSessionActive) {
        window.location.href = 'transaksi.php';
        return;
    }

    // 2. Jika ada sesi kemarin yang belum ditutup (FORCE CLOSE UI)
    if (harusTutupDulu && sessionAktifData) {
        const tglBuka = new Date(sessionAktifData.tanggal_buka).toLocaleDateString('id-ID', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

        const result = await Swal.fire({
            icon: 'error',
            title: 'Akses Diblokir!',
            html: `
                <div style="text-align: left; padding: 15px; background: #fef2f2; border: 1px solid #f87171; border-radius: 8px; margin-top: 10px;">
                    <p style="margin: 0 0 10px 0; font-weight: bold; color: #b91c1c;">
                        Anda belum menutup kasir dari hari sebelumnya:
                    </p>
                    <ul style="margin: 0; padding-left: 20px; color: #7f1d1d; font-size: 14px;">
                        <li>Tanggal: <strong>${tglBuka}</strong></li>
                        <li>Modal Awal: <strong>Rp ${parseInt(sessionAktifData.saldo_awal).toLocaleString('id-ID')}</strong></li>
                    </ul>
                </div>
                <p style="font-size: 13px; color: #64748b; margin-top: 15px;">Sistem mengunci menu lain sampai Anda menyelesaikan rekap sesi tersebut.</p>
            `,
            confirmButtonText: 'Buka Form Tutup Kasir',
            confirmButtonColor: '#dc2626',
            allowOutsideClick: false,
            allowEscapeKey: false
        });

        if (result.isConfirmed) showCloseModal();
        return;
    }

    // 3. Jika benar-benar bersih, Buka Sesi Baru
    const {
        value: saldoAwal
    } = await Swal.fire({
        title: 'Buka Kasir Hari Ini',
        html: `<p style="color: #64748b; font-size: 14px; margin-bottom: 10px;">Masukkan uang pecahan (modal awal) di laci kasir saat ini.</p>`,
        input: 'number',
        inputAttributes: {
            min: 0,
            step: 1000,
            placeholder: 'Rp 0'
        },
        inputValue: 0,
        showCancelButton: true,
        confirmButtonText: 'Mulai Shift',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0a6b4e',
        inputValidator: (value) => {
            if (value === "" || parseFloat(value) < 0) return 'Nominal modal awal tidak valid!';
        }
    });

    if (saldoAwal !== undefined) {
        Swal.fire({
            title: 'Membuka Kasir...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        try {
            const formData = new FormData();
            formData.append('saldo_awal', saldoAwal);
            const response = await fetch('ajax/kasir_open.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Shift Dimulai!',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => window.location.href = 'opening.php');
            } else {
                Swal.fire('Gagal', result.message, 'error');
            }
        } catch (error) {
            Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
        }
    }
}

// AUTO-TRIGGER saat halaman dimuat
document.addEventListener('DOMContentLoaded', function() {
    // Jika ada sesi gantung, paksa kasir berurusan dengan modal peringatan (bukan cuma toast)
    if (harusTutupDulu && sessionAktifData) {
        handleModeKasir();
    }
});
</script>
</body>

</html>