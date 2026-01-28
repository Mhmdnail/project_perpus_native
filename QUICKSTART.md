# 🚀 QUICK START GUIDE - Perpustakaan Digital

## Instalasi Cepat

### 1. Extract Project
Extract folder `project_perpus_native` ke dalam folder web server Anda:
- **XAMPP**: `C:/xampp/htdocs/perpustakaan`
- **WAMP**: `C:/wamp64/www/perpustakaan`
- **LAMP**: `/var/www/html/perpustakaan`

### 2. Buka Browser
Akses aplikasi melalui browser:
```
http://localhost/perpustakaan/public/login.php
```

### 3. Login dengan Akun Demo

#### Admin Access
- **Username**: `admin`
- **Password**: `admin123`
- **Akses**: Full control semua fitur

#### Petugas Access
- **Username**: `petugas`
- **Password**: `petugas123`
- **Akses**: Manajemen buku, transaksi, anggota

#### Anggota Access
- **Username**: `anggota`
- **Password**: `anggota123`
- **Akses**: Browse katalog, peminjaman

## 📱 Fitur Yang Sudah Berfungsi (Demo Mode)

### ✅ Frontend (100% Siap)
- [x] Login page dengan desain modern
- [x] Dashboard Admin dengan statistik
- [x] Dashboard Anggota
- [x] Halaman manajemen buku
- [x] Halaman manajemen anggota
- [x] Sidebar navigation
- [x] Responsive design
- [x] Interactive UI elements

### ⏳ Backend (Struktur Siap, Menunggu Database)
- [ ] CRUD operations (struktur sudah siap)
- [ ] Database connection (tinggal aktifkan)
- [ ] File upload (struktur sudah siap)
- [ ] Report generation (struktur sudah siap)

## 🔧 Aktivasi Database (Untuk Production)

### Step 1: Buat Database
1. Buka phpMyAdmin: `http://localhost/phpmyadmin`
2. Klik "New" untuk membuat database baru
3. Nama database: `perpustakaan_db`
4. Collation: `utf8mb4_general_ci`
5. Klik "Create"

### Step 2: Import Schema
1. Pilih database `perpustakaan_db` yang baru dibuat
2. Klik tab "Import"
3. Pilih file `database_schema.sql` dari project folder
4. Klik "Go"
5. Tunggu sampai selesai

### Step 3: Konfigurasi Koneksi
Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Sesuaikan dengan MySQL user Anda
define('DB_PASS', '');            // Sesuaikan dengan MySQL password Anda
define('DB_NAME', 'perpustakaan_db');
```

### Step 4: Update Password
Default password di database sudah di-hash. Untuk login pertama kali, buat password baru:
```php
// Jalankan ini di PHP atau buat file test.php
echo password_hash('admin123', PASSWORD_DEFAULT);
```
Copy hasil hash dan update di database.

## 📊 Menu & Fitur

### Menu Admin
```
Dashboard
├── Statistik perpustakaan
├── Transaksi terbaru
├── Buku populer
└── Notifikasi

Master Data
├── Data Buku (CRUD)
├── Kategori Buku (CRUD)
├── Rak Buku (CRUD)
└── Data Anggota (CRUD)

Transaksi
├── Peminjaman Buku
├── Pengembalian Buku
└── Denda

Laporan
├── Laporan Harian
├── Laporan Mingguan
└── Laporan Bulanan

Sistem (Admin Only)
├── Manajemen User
└── Backup Database
```

### Menu Anggota
```
Dashboard
├── Buku yang sedang dipinjam
├── Statistik peminjaman
└── Rekomendasi buku

Katalog Buku
├── Browse semua buku
├── Filter by kategori
└── Search buku

Aktivitas
├── Riwayat Peminjaman
├── Request Peminjaman
└── Edit Profil
```

## 🎨 Customization

### Mengubah Warna Tema
Edit file `public/css/style.css` bagian `:root`:
```css
:root {
    --primary-color: #4F7FFF;      /* Warna utama */
    --secondary-color: #7B68EE;    /* Warna sekunder */
    --accent-color: #FF6B9D;       /* Warna aksen */
    /* ... dst */
}
```

### Menambah User Baru
Untuk menambah user demo (sebelum database aktif), edit file `core/auth.php`:
```php
private static $users = [
    [
        'id' => 4,
        'username' => 'user_baru',
        'password' => 'password123',
        'name' => 'Nama User',
        'role' => 'anggota'
    ]
];
```

## ⚠️ Troubleshooting

### Login Tidak Berfungsi
- Pastikan session sudah aktif
- Check browser cookies tidak diblock
- Clear browser cache

### CSS Tidak Muncul
- Check path file CSS di header
- Pastikan folder `public/css/` ada
- Clear browser cache

### Halaman Blank
- Check PHP error log
- Enable error display: `error_reporting(E_ALL);`
- Check file permissions

### Database Error
- Pastikan MySQL service running
- Check koneksi database di config
- Verifikasi username & password MySQL

## 📞 Support

Jika ada pertanyaan atau masalah:
1. Baca README.md untuk dokumentasi lengkap
2. Check troubleshooting section
3. Review komentar di source code
4. Contact developer

## 🔐 Security Checklist (Production)

- [ ] Ubah password default
- [ ] Enable HTTPS
- [ ] Set proper file permissions
- [ ] Enable error logging
- [ ] Disable error display
- [ ] Configure backup schedule
- [ ] Enable CSRF protection
- [ ] Update security headers
- [ ] Test all input validation
- [ ] Review user permissions

## 📈 Next Steps

1. **Test Frontend**: Coba semua halaman dan interaksi
2. **Setup Database**: Import schema dan test koneksi
3. **Implement CRUD**: Aktifkan operasi database
4. **Upload Feature**: Implementasi upload cover buku
5. **Reporting**: Buat laporan dengan export Excel/PDF
6. **Email Notification**: Setup reminder otomatis
7. **Production Deploy**: Deploy ke server production

---

**Selamat Mencoba!** 🎉

Aplikasi ini dibuat dengan ❤️ untuk memudahkan pengelolaan perpustakaan modern.
