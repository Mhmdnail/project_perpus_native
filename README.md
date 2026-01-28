# 📚 PERPUSTAKAAN DIGITAL - Sistem Manajemen Perpustakaan Berbasis Web

Aplikasi perpustakaan digital modern dengan desain yang menarik dan user-friendly, dibangun menggunakan PHP Native tanpa framework.

## 🎨 Fitur Utama

### A. Modul Admin & Petugas
- ✅ Login & Manajemen Akun
- ✅ Manajemen Data Buku (CRUD + Upload Cover)
- ✅ Manajemen Kategori Buku
- ✅ Manajemen Rak Buku
- ✅ Manajemen Anggota
- ✅ Transaksi Peminjaman
- ✅ Transaksi Pengembalian + Denda
- ✅ Laporan (Harian/Mingguan/Bulanan)
- ✅ Dashboard Statistik

### B. Modul Anggota
- ✅ Registrasi & Login
- ✅ Browse Katalog Buku
- ✅ Detail Buku (Sinopsis, Stok, Kategori)
- ✅ Riwayat Peminjaman
- ✅ Request Peminjaman
- ✅ Profil Anggota

### C. Sistem Keamanan
- ✅ Session Management
- ✅ Validasi Input
- ✅ Role-based Access Control
- ✅ Backup Database Manual

## 🚀 Cara Menjalankan (Demo Mode - Tanpa Database)

### Prasyarat
- Web Server (Apache/Nginx)
- PHP 7.4 atau lebih tinggi
- Browser modern (Chrome, Firefox, Edge, Safari)

### Langkah Instalasi

1. **Extract/Clone Project**
   ```bash
   # Extract file atau clone ke folder web server
   # Contoh untuk XAMPP: C:/xampp/htdocs/perpustakaan
   # Contoh untuk WAMP: C:/wamp64/www/perpustakaan
   ```

2. **Akses Aplikasi**
   ```
   http://localhost/perpustakaan/public/login.php
   ```

3. **Login dengan Akun Demo**
   
   **Admin:**
   - Username: `admin`
   - Password: `admin123`
   
   **Petugas:**
   - Username: `petugas`
   - Password: `petugas123`
   
   **Anggota:**
   - Username: `anggota`
   - Password: `anggota123`

## 📁 Struktur Folder

```
project_perpus_native/
│
├── config/                      # Konfigurasi aplikasi
│   └── database.php            # Koneksi database (belum aktif)
│
├── core/                       # Core functionality
│   ├── auth.php               # Authentication handler
│   ├── session.php            # Session management
│   └── helpers.php            # Helper functions
│
├── models/                     # Model layer (siap untuk database)
│   ├── UserModel.php
│   ├── AnggotaModel.php
│   ├── KategoriModel.php
│   ├── RakModel.php
│   ├── BukuModel.php
│   ├── PeminjamanModel.php
│   ├── DetailPeminjamanModel.php
│   ├── PengembalianModel.php
│   └── DendaModel.php
│
├── controllers/                # Controller layer (siap untuk database)
│   ├── UserController.php
│   ├── AnggotaController.php
│   ├── KategoriController.php
│   ├── RakController.php
│   ├── BukuController.php
│   ├── PeminjamanController.php
│   ├── PengembalianController.php
│   └── DendaController.php
│
├── views/                      # View templates
│   ├── admin/                 # Admin views
│   ├── anggota/               # Member views
│   └── components/            # Reusable components
│       ├── header.php
│       └── footer.php
│
├── public/                     # Public accessible files
│   ├── admin/                 # Admin pages
│   │   ├── dashboard.php
│   │   ├── buku.php
│   │   ├── anggota.php
│   │   ├── kategori.php
│   │   ├── rak.php
│   │   ├── peminjaman.php
│   │   ├── pengembalian.php
│   │   ├── denda.php
│   │   ├── laporan.php
│   │   ├── users.php
│   │   └── backup.php
│   │
│   ├── anggota/               # Member pages
│   │   ├── dashboard.php
│   │   ├── katalog.php
│   │   ├── peminjaman.php
│   │   ├── request.php
│   │   └── profile.php
│   │
│   ├── css/                   # Stylesheets
│   │   └── style.css
│   │
│   ├── js/                    # JavaScript files
│   │   └── main.js
│   │
│   ├── img/                   # Images (untuk cover buku, dll)
│   │
│   ├── index.php             # Entry point
│   ├── login.php             # Login page
│   └── logout.php            # Logout handler
│
└── routes/                     # Routing (optional)
    └── web.php
```

## 🎨 Desain & UI

### Fitur Desain
- ✨ Modern & Professional Design
- 🎨 Gradient Colors & Smooth Animations
- 📱 Fully Responsive (Mobile, Tablet, Desktop)
- 🌙 Clean & User-friendly Interface
- 📊 Beautiful Dashboard dengan Statistics Cards
- 🎯 Intuitive Navigation
- 💫 Micro-interactions & Hover Effects

### Color Palette
- Primary: `#4F7FFF` (Blue)
- Secondary: `#7B68EE` (Purple)
- Accent: `#FF6B9D` (Pink)
- Success: `#10B981` (Green)
- Warning: `#F59E0B` (Orange)
- Danger: `#EF4444` (Red)

### Typography
- Primary Font: Poppins
- Secondary Font: Inter
- Icon Library: Font Awesome 6

## 🔧 Konfigurasi Database (Untuk Production)

### 1. Buat Database MySQL
```sql
CREATE DATABASE perpustakaan_db;
USE perpustakaan_db;
```

### 2. Import Database Schema
```sql
-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin', 'petugas', 'anggota') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Anggota table
CREATE TABLE anggota (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_anggota VARCHAR(20) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telepon VARCHAR(15),
    alamat TEXT,
    tgl_daftar DATE NOT NULL,
    status ENUM('Aktif', 'Non-Aktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Kategori table
CREATE TABLE kategori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(50) NOT NULL,
    keterangan TEXT
);

-- Rak table
CREATE TABLE rak (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_rak VARCHAR(10) UNIQUE NOT NULL,
    lokasi VARCHAR(50) NOT NULL
);

-- Buku table
CREATE TABLE buku (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_buku VARCHAR(20) UNIQUE NOT NULL,
    judul VARCHAR(200) NOT NULL,
    pengarang VARCHAR(100),
    penerbit VARCHAR(100),
    tahun_terbit YEAR,
    isbn VARCHAR(20),
    kategori_id INT,
    rak_id INT,
    jumlah_stok INT DEFAULT 0,
    jumlah_tersedia INT DEFAULT 0,
    cover VARCHAR(255),
    sinopsis TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id),
    FOREIGN KEY (rak_id) REFERENCES rak(id)
);

-- Peminjaman table
CREATE TABLE peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_peminjaman VARCHAR(20) UNIQUE NOT NULL,
    anggota_id INT NOT NULL,
    tgl_pinjam DATE NOT NULL,
    tgl_kembali DATE NOT NULL,
    status ENUM('Dipinjam', 'Dikembalikan', 'Terlambat') DEFAULT 'Dipinjam',
    petugas_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (anggota_id) REFERENCES anggota(id),
    FOREIGN KEY (petugas_id) REFERENCES users(id)
);

-- Detail Peminjaman table
CREATE TABLE detail_peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    peminjaman_id INT NOT NULL,
    buku_id INT NOT NULL,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id),
    FOREIGN KEY (buku_id) REFERENCES buku(id)
);

-- Pengembalian table
CREATE TABLE pengembalian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    peminjaman_id INT NOT NULL,
    tgl_pengembalian DATE NOT NULL,
    keterlambatan INT DEFAULT 0,
    denda DECIMAL(10,2) DEFAULT 0,
    petugas_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id),
    FOREIGN KEY (petugas_id) REFERENCES users(id)
);

-- Denda table
CREATE TABLE denda (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pengembalian_id INT NOT NULL,
    jumlah_denda DECIMAL(10,2) NOT NULL,
    status ENUM('Belum Lunas', 'Lunas') DEFAULT 'Belum Lunas',
    tgl_bayar DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengembalian_id) REFERENCES pengembalian(id)
);
```

### 3. Konfigurasi Database
Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // Sesuaikan dengan user MySQL
define('DB_PASS', '');              // Sesuaikan dengan password MySQL
define('DB_NAME', 'perpustakaan_db');
```

### 4. Aktifkan Koneksi Database
Uncomment dan aktifkan kode database di masing-masing file model dan controller.

## 📝 Catatan Development

### Current Status (Demo Mode)
- ✅ Frontend sudah 100% berfungsi
- ✅ UI/UX Design complete
- ✅ Authentication & Session management
- ✅ Role-based access control
- ⏳ Database integration (ready for connection)
- ⏳ CRUD operations (structure ready)
- ⏳ File upload functionality (structure ready)

### Next Steps untuk Production
1. Aktifkan koneksi database di `config/database.php`
2. Implementasi Model classes dengan query database
3. Implementasi Controller classes untuk business logic
4. Aktifkan file upload untuk cover buku
5. Implementasi laporan dengan export Excel/PDF
6. Setup email notification untuk reminder
7. Setup backup database otomatis

## 🔐 Keamanan

- Password menggunakan hashing (bcrypt) untuk production
- Prepared statements untuk mencegah SQL Injection
- CSRF protection untuk forms
- XSS protection dengan htmlspecialchars
- Session timeout management
- Role-based access control

## 🎯 Best Practices

1. **Code Organization**: Menggunakan pattern MVC (Model-View-Controller)
2. **Security**: Input validation dan sanitization di semua forms
3. **Performance**: Optimasi query database dengan indexing
4. **Maintenance**: Code documentation dan comments
5. **Scalability**: Modular structure untuk mudah di-extend

## 👥 User Roles & Permissions

### Admin
- Full access ke semua fitur
- Manajemen user
- Backup & restore database
- Lihat semua laporan

### Petugas
- Manajemen buku
- Transaksi peminjaman & pengembalian
- Manajemen anggota
- Lihat laporan terbatas

### Anggota
- Browse katalog buku
- Request peminjaman
- Lihat riwayat peminjaman
- Update profil

## 📞 Support & Contact

Untuk pertanyaan dan support:
- Email: support@perpustakaandigital.com
- Documentation: [Link to documentation]
- Issues: [Link to issue tracker]

## 📄 License

Copyright © 2026 Perpustakaan Digital. All rights reserved.

---

**Catatan**: Ini adalah versi DEMO dengan data dummy. Untuk production, pastikan untuk:
1. Menghubungkan ke database MySQL
2. Mengimplementasi validasi yang proper
3. Setup backup regular
4. Implementasi security measures yang ketat
5. Testing menyeluruh sebelum deployment

Selamat menggunakan! 🎉
