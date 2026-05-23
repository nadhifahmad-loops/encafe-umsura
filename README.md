# 📦 Tenant Dashboard System – UMKM Wonosunyo
## Panduan Instalasi & Penggunaan

---

## 🗂 STRUKTUR FILE

```
project-root/
│
├── database.sql                    ← Jalankan SQL ini dulu!
│
├── gabung-tenant.php               ← Form pendaftaran tenant (sudah ada)
├── proses-gabung-tenant.php        ← Proses daftar (sudah ada)
│
├── tenant/                         ← DASHBOARD TENANT (BARU)
│   ├── auth/
│   │   ├── login.php               ← Halaman login tenant
│   │   └── logout.php              ← Logout
│   ├── includes/
│   │   ├── header.php              ← Layout header + sidebar
│   │   └── footer.php              ← Layout footer
│   ├── aksi/
│   │   ├── simpan-produk.php       ← Simpan produk baru
│   │   ├── update-produk.php       ← Update produk
│   │   ├── update-stok.php         ← Update stok (AJAX)
│   │   ├── ajukan-produk.php       ← Ajukan draft ke admin (AJAX)
│   │   ├── hapus-produk.php        ← Hapus produk draft (AJAX)
│   │   ├── hapus-penjualan.php     ← Hapus history penjualan (AJAX)
│   │   └── hapus-notifikasi.php    ← Hapus notifikasi (AJAX)
│   ├── index.php                   ← Dashboard utama
│   ├── produk.php                  ← Kelola produk (list)
│   ├── tambah-produk.php           ← Form tambah produk
│   ├── edit-produk.php             ← Form edit produk
│   ├── penjualan.php               ← History penjualan + grafik
│   ├── catat-penjualan.php         ← Catat penjualan baru
│   ├── notifikasi.php              ← Semua notifikasi
│   └── profil.php                  ← Profil toko + ganti password
│
├── admin/tenant/                   ← MODUL ADMIN TENANT (UPDATE)
│   ├── index.php                   ← List tenant (gunakan file lama, update)
│   ├── approve.php                 ← ✅ GANTI dengan versi baru
│   ├── reject.php                  ← Tetap pakai file lama
│   └── review-produk.php           ← ✅ BARU – review produk tenant
│       └── aksi/
│           ├── approve-produk.php  ← Setujui produk
│           └── reject-produk.php   ← Tolak / tarik produk
│
└── assets/uploads/produk/          ← Folder upload foto (buat manual, chmod 755)
```

---

## ⚙️ LANGKAH INSTALASI

### 1. Import Database
```sql
-- Jalankan file database.sql di phpMyAdmin atau MySQL CLI
SOURCE /path/to/database.sql;
```

### 2. Buat Folder Upload
```bash
mkdir -p assets/uploads/produk
chmod 755 assets/uploads/produk
```

### 3. Ganti File Admin
- Ganti `admin/tenant/approve.php` dengan `tenant_admin/approve.php` (dari paket ini)
- Copy `tenant_admin/review-produk.php` ke `admin/tenant/review-produk.php`
- Copy `tenant_admin/aksi/` ke `admin/tenant/aksi/`

### 4. Copy Dashboard Tenant
- Copy folder `tenant/` ke root project

### 5. Tambahkan Link di Sidebar Admin
Tambahkan di sidebar admin:
```html
<a href="review-produk.php">Review Produk Tenant</a>
```

### 6. Sesuaikan Konfigurasi
Di `tenant_admin/approve.php`, ganti:
```php
$token = "TOKEN_FONNTE_ANDA"; // Token Fonnte
```

Di `tenant_admin/aksi/approve-produk.php` dan `reject-produk.php`, ganti juga token yang sama.

---

## 🔄 ALUR SISTEM

```
Tenant Daftar (gabung-tenant.php)
    ↓
Admin Review (admin/tenant/index.php)
    ↓ Setujui
Auto-Generate Username & Password
    ↓
Kirim WA via Fonnte (berisi link login + kredensial)
    ↓
Tenant Login (tenant/auth/login.php)
    ↓
Dashboard Tenant
    ├── Tambah Produk → Status: DRAFT
    ├── Ajukan ke Admin → Status: PENDING
    │       ↓
    │   Admin Review (admin/tenant/review-produk.php)
    │   ├── Setujui → Status: LIVE (tampil di website) + notif WA
    │   └── Tolak   → Status: DITOLAK + notif + catatan alasan
    │           ↓
    │       Tenant perbaiki → Ajukan lagi → PENDING
    ├── Catat Penjualan
    └── Lihat History + Grafik
```

---

## 📱 FITUR WHATSAPP (Fonnte)

1. **Approve Tenant** → WA berisi username, password, link login
2. **Approve Produk** → WA notif produk sudah live
3. **Reject Produk** → WA berisi alasan penolakan

Ganti token Fonnte di file:
- `tenant_admin/approve.php` (approve tenant)
- `tenant_admin/aksi/approve-produk.php` (approve produk)
- `tenant_admin/aksi/reject-produk.php` (reject produk)

---

## 🔐 KEAMANAN

- Session check di setiap halaman tenant
- Semua query menggunakan `prepare` / `real_escape_string`
- Password di-hash dengan `password_hash(PASSWORD_DEFAULT)`
- Tenant hanya bisa akses data milik sendiri
- Upload foto: validasi ekstensi + ukuran maks 2MB

---

## 📊 STATUS PRODUK

| Status   | Deskripsi                              |
|----------|----------------------------------------|
| Draft    | Baru dibuat, belum diajukan            |
| Pending  | Sudah diajukan, menunggu review admin  |
| Live     | Disetujui admin, tampil di website     |
| Ditolak  | Ditolak admin, bisa diperbaiki & ajukan ulang |
