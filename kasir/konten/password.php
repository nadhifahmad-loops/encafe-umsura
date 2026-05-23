<style>
.security-container {
    max-width: 600px;
    margin: 0 auto;
}

.security-header {
    background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    color: white;
    padding: 32px;
    border-radius: 20px;
    text-align: center;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px -5px rgba(30, 41, 59, 0.3);
}

.security-icon {
    width: 70px;
    height: 70px;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    margin-bottom: 16px;
    backdrop-filter: blur(10px);
}

.form-card {
    background: white;
    padding: 35px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.form-group {
    margin-bottom: 24px;
}

.form-label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    margin-bottom: 10px;
    letter-spacing: 0.5px;
}

.form-label .required {
    color: #dc2626;
    margin-left: 4px;
}

.input-wrapper {
    position: relative;
}

.form-input {
    width: 100%;
    padding: 15px 50px 15px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.2s;
    background: #f8fafc;
}

.form-input:focus {
    outline: none;
    border-color: #0a6b4e;
    background: white;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

.toggle-password {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    padding: 8px;
    transition: 0.2s;
}

.toggle-password:hover {
    color: #0a6b4e;
}

.password-requirements {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 12px;
    padding: 16px;
    margin-top: 24px;
}

.requirement-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    font-size: 13px;
    color: #475569;
}

.requirement-item i {
    width: 20px;
    color: #94a3b8;
}

.requirement-item.valid i {
    color: #059669;
}

.btn-submit {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #0a6b4e 0%, #16a34a 100%);
    color: white;
    border: none;
    border-radius: 14px;
    font-weight: 800;
    font-size: 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s;
    box-shadow: 0 8px 20px -6px rgba(10, 107, 78, 0.4);
    margin-top: 28px;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px -8px rgba(10, 107, 78, 0.5);
}

.btn-submit:disabled {
    background: #e2e8f0;
    color: #94a3b8;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.alert {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    font-weight: 600;
}

.alert-info {
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
}

.alert-warning {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
}
</style>

<div class="security-container">
    <div class="security-header">
        <div class="security-icon">
            <i class="fas fa-shield-alt"></i>
        </div>
        <h2 style="margin: 0 0 8px 0; font-size: 24px; font-weight: 800;">Keamanan Akun</h2>
        <p style="margin: 0; opacity: 0.9; font-size: 14px;">Kelola password untuk melindungi akun Anda</p>
    </div>

    <div class="alert alert-info">
        <i class="fas fa-info-circle" style="font-size: 18px;"></i>
        <span>Gunakan kombinasi huruf dan angka agar password lebih kuat.</span>
    </div>

    <div class="form-card">
        <form id="formChangePassword" onsubmit="handleChangePassword(event)">
            <div class="form-group">
                <label class="form-label">Password Lama <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" name="password_lama" id="passwordLama" class="form-input"
                        placeholder="Masukkan password saat ini" required>
                    <button type="button" class="toggle-password" onclick="togglePassword('passwordLama')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Password Baru <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="passwordBaru" name="password_baru" class="form-input"
                        placeholder="Buat password baru" required oninput="checkPasswordStrength()">
                    <button type="button" class="toggle-password" onclick="togglePassword('passwordBaru')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Konfirmasi Password Baru <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="passwordKonfirmasi" name="password_konfirmasi" class="form-input"
                        placeholder="Ketik ulang password baru" required oninput="checkPasswordMatch()">
                    <button type="button" class="toggle-password" onclick="togglePassword('passwordKonfirmasi')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div id="matchMessage" style="margin-top: 8px; font-size: 13px; font-weight: 700;"></div>
            </div>

            <button type="submit" class="btn-submit" id="btnSubmit" disabled>
                <i class="fas fa-lock"></i>
                <span>Update Password</span>
            </button>
        </form>
    </div>
</div>

<script>
// 1. Fungsi untuk melihat/sembunyikan password
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const btn = input.nextElementSibling.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        btn.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        btn.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// 2. Fungsi validasi kekuatan password
function checkPasswordStrength() {
    const pass = document.getElementById('passwordBaru').value;
    const btn = document.getElementById('btnSubmit');

    // Aktifkan pengecekan kecocokan juga saat password baru diketik
    checkPasswordMatch();
}

// 3. Fungsi validasi kecocokan password (PENTING: Ini yang mengaktifkan tombol)
function checkPasswordMatch() {
    const passBaru = document.getElementById('passwordBaru').value;
    const konfirmasi = document.getElementById('passwordKonfirmasi').value;
    const msg = document.getElementById('matchMessage');
    const btn = document.getElementById('btnSubmit');

    if (konfirmasi === "") {
        msg.textContent = "";
        btn.disabled = true;
        return;
    }

    if (passBaru === konfirmasi) {
        msg.textContent = "✓ Password cocok";
        msg.style.color = "#059669";
        // Tombol hanya aktif jika panjang password minimal 6 karakter
        btn.disabled = passBaru.length < 6;
    } else {
        msg.textContent = "× Password tidak cocok";
        msg.style.color = "#dc2626";
        btn.disabled = true;
    }
}

// 4. Fungsi kirim data ke server
async function handleChangePassword(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const passLama = formData.get('password_lama');
    const passBaru = formData.get('password_baru');

    if (passLama === passBaru) {
        Swal.fire('Perhatian', 'Password baru tidak boleh sama dengan password lama', 'warning');
        return;
    }

    const result = await Swal.fire({
        title: 'Konfirmasi',
        text: 'Apakah Anda yakin ingin mengubah password?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Ubah',
        confirmButtonColor: '#0a6b4e',
        cancelButtonText: 'Batal'
    });

    if (!result.isConfirmed) return;

    try {
        const response = await fetch('ajax/change_password.php', {
            method: 'POST',
            body: formData
        });

        const res = await response.json(); // ← langsung .json(), hapus .text() debug

        if (res.success) {
            Swal.fire('Berhasil!', res.message, 'success').then(() => {
                e.target.reset();
                window.location.reload();
            });
        } else {
            Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
        }
    } catch (err) {
        console.error(err);
        Swal.fire('Error', 'Gagal menghubungi server.', 'error');
    }
}
</script>