-- ===================================================
-- OPTIMIZED DATABASE SCHEMA - PERPUSTAKAAN DIGITAL
-- Menggabungkan kelebihan dari kedua versi database
-- ===================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS perpustakaan_db;
USE perpustakaan_db;

-- ===================================================
-- TABLE: roles
-- Tabel untuk role management (dari database lama)
-- ===================================================
CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_role VARCHAR(15) UNIQUE NOT NULL,
    nama_role VARCHAR(50) NOT NULL,
    deskripsi VARCHAR(150) DEFAULT NULL,
    level INT NOT NULL DEFAULT 3 COMMENT '1=Admin, 2=Petugas, 3=Anggota',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_nama_role (nama_role),
    INDEX idx_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: users
-- Tabel untuk menyimpan data user (admin, petugas, anggota)
-- ===================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_user VARCHAR(15) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role_id INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON UPDATE CASCADE,
    INDEX idx_username (username),
    INDEX idx_role (role_id),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: anggota
-- Tabel untuk menyimpan data anggota perpustakaan
-- ===================================================
CREATE TABLE anggota (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    no_anggota VARCHAR(20) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tanggal_lahir DATE NOT NULL,
    id_pengenal VARCHAR(30) NOT NULL COMMENT 'NIK/KTP/SIM/Passport',
    jenis_id VARCHAR(30) NOT NULL DEFAULT 'KTP',
    alamat TEXT,
    no_hp VARCHAR(20),
    email VARCHAR(100),
    foto VARCHAR(255),
    tanggal_daftar DATE NOT NULL,
    status ENUM('Aktif', 'Non-Aktif', 'Suspend') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_no_anggota (no_anggota),
    INDEX idx_status (status),
    INDEX idx_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: kategori
-- Tabel untuk menyimpan kategori buku
-- ===================================================
CREATE TABLE kategori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_kategori VARCHAR(15) UNIQUE NOT NULL,
    nama_kategori VARCHAR(100) NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kode (kode_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: rak
-- Tabel untuk menyimpan lokasi rak buku
-- ===================================================
CREATE TABLE rak (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_rak VARCHAR(15) UNIQUE NOT NULL,
    nama_rak VARCHAR(50) NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    kapasitas INT DEFAULT 0,
    terisi INT DEFAULT 0,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kode_rak (kode_rak)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: buku
-- Tabel untuk menyimpan data buku
-- ===================================================
CREATE TABLE buku (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_buku VARCHAR(20) UNIQUE NOT NULL,
    judul VARCHAR(200) NOT NULL,
    pengarang VARCHAR(150),
    penerbit VARCHAR(150),
    tahun_terbit YEAR,
    isbn VARCHAR(20),
    kategori_id INT,
    rak_id INT,
    jumlah_stok INT DEFAULT 0,
    jumlah_tersedia INT DEFAULT 0,
    cover VARCHAR(255),
    sinopsis TEXT,
    bahasa VARCHAR(20) DEFAULT 'Indonesia',
    jumlah_halaman INT,
    kondisi ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') DEFAULT 'Baik',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (rak_id) REFERENCES rak(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_kode_buku (kode_buku),
    INDEX idx_judul (judul),
    INDEX idx_kategori (kategori_id),
    INDEX idx_rak (rak_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: peminjaman
-- Tabel untuk menyimpan data peminjaman
-- ===================================================
CREATE TABLE peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_peminjaman VARCHAR(20) UNIQUE NOT NULL,
    anggota_id INT NOT NULL,
    petugas_pinjam_id INT,
    petugas_kembali_id INT,
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali DATE NOT NULL,
    tanggal_dikembalikan DATE NULL,
    status ENUM('Dipinjam', 'Dikembalikan', 'Terlambat', 'Hilang') DEFAULT 'Dipinjam',
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (petugas_pinjam_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (petugas_kembali_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_kode_peminjaman (kode_peminjaman),
    INDEX idx_status (status),
    INDEX idx_tgl_pinjam (tanggal_pinjam),
    INDEX idx_anggota (anggota_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: detail_peminjaman
-- Tabel untuk menyimpan detail buku yang dipinjam
-- ===================================================
CREATE TABLE detail_peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_detail VARCHAR(20) UNIQUE NOT NULL,
    peminjaman_id INT NOT NULL,
    buku_id INT NOT NULL,
    jumlah INT DEFAULT 1,
    kondisi_pinjam ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') DEFAULT 'Baik',
    kondisi_kembali ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') NULL,
    flag_status TINYINT(1) DEFAULT 0 COMMENT '0=Dipinjam, 1=Dikembalikan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON UPDATE CASCADE,
    INDEX idx_peminjaman (peminjaman_id),
    INDEX idx_buku (buku_id),
    INDEX idx_flag (flag_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: pengembalian
-- Tabel untuk menyimpan data pengembalian
-- ===================================================
CREATE TABLE pengembalian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_pengembalian VARCHAR(20) UNIQUE NOT NULL,
    peminjaman_id INT NOT NULL,
    petugas_id INT,
    tanggal_pengembalian DATE NOT NULL,
    keterlambatan_hari INT DEFAULT 0,
    denda_per_hari DECIMAL(10,2) DEFAULT 1000,
    total_denda DECIMAL(10,2) DEFAULT 0,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_peminjaman (peminjaman_id),
    INDEX idx_tgl_pengembalian (tanggal_pengembalian)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: denda
-- Tabel untuk menyimpan data pembayaran denda
-- ===================================================
CREATE TABLE denda (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_denda VARCHAR(20) UNIQUE NOT NULL,
    pengembalian_id INT NOT NULL,
    jumlah_denda DECIMAL(10,2) NOT NULL,
    status_bayar ENUM('Belum Lunas', 'Lunas', 'Dibebaskan') DEFAULT 'Belum Lunas',
    tanggal_bayar DATE NULL,
    metode_bayar VARCHAR(50),
    petugas_id INT,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pengembalian_id) REFERENCES pengembalian(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_status (status_bayar),
    INDEX idx_pengembalian (pengembalian_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: request_peminjaman
-- Tabel untuk request peminjaman dari anggota
-- ===================================================
CREATE TABLE request_peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_request VARCHAR(20) UNIQUE NOT NULL,
    anggota_id INT NOT NULL,
    buku_id INT NOT NULL,
    tanggal_request DATE NOT NULL,
    jumlah INT DEFAULT 1,
    status ENUM('Pending', 'Disetujui', 'Ditolak', 'Dibatalkan') DEFAULT 'Pending',
    alasan_tolak TEXT NULL,
    petugas_id INT NULL,
    tanggal_diproses DATE NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON UPDATE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_status (status),
    INDEX idx_anggota (anggota_id),
    INDEX idx_buku (buku_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: log_aktivitas
-- Tabel untuk menyimpan log aktivitas user
-- ===================================================
CREATE TABLE log_aktivitas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_log VARCHAR(20) UNIQUE NOT NULL,
    user_id INT,
    aktivitas VARCHAR(255) NOT NULL,
    modul VARCHAR(50) COMMENT 'buku, peminjaman, pengembalian, dll',
    keterangan TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_modul (modul),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- TABLE: setting_app
-- Tabel untuk konfigurasi aplikasi (dari database lama)
-- ===================================================
CREATE TABLE setting_app (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_perpustakaan VARCHAR(200) NOT NULL,
    alamat TEXT,
    telepon VARCHAR(20),
    email VARCHAR(100),
    logo VARCHAR(255),
    favicon VARCHAR(255),
    denda_per_hari DECIMAL(10,2) DEFAULT 1000,
    max_peminjaman INT DEFAULT 3,
    lama_peminjaman_hari INT DEFAULT 14,
    jam_buka TIME,
    jam_tutup TIME,
    hari_libur VARCHAR(100) COMMENT 'Contoh: Minggu,Tanggal Merah',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================
-- INITIAL DATA
-- Data awal untuk testing
-- ===================================================

-- Insert default roles
INSERT INTO roles (kode_role, nama_role, deskripsi, level) VALUES
('RL001', 'Admin', 'Administrator dengan akses penuh', 1),
('RL002', 'Petugas', 'Petugas perpustakaan', 2),
('RL003', 'Anggota', 'Anggota perpustakaan', 3);

-- Insert default users (password: admin123)
INSERT INTO users (kode_user, username, password, nama, email, role_id) VALUES
('USR001', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@perpustakaan.com', 1),
('USR002', 'petugas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Petugas Perpustakaan', 'petugas@perpustakaan.com', 2),
('USR003', 'anggota', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Santoso', 'anggota@perpustakaan.com', 3);

-- Insert anggota untuk user anggota
INSERT INTO anggota (user_id, no_anggota, nama, jenis_kelamin, tanggal_lahir, id_pengenal, jenis_id, alamat, no_hp, email, tanggal_daftar, status) VALUES
(3, 'AGT001', 'Budi Santoso', 'L', '1995-05-15', '3201011505950001', 'KTP', 'Jl. Merdeka No. 123, Jakarta', '081234567890', 'budi@email.com', '2026-01-01', 'Aktif');

-- Insert default categories
INSERT INTO kategori (kode_kategori, nama_kategori, keterangan) VALUES
('KT001', 'Fiksi', 'Buku cerita fiksi'),
('KT002', 'Non-Fiksi', 'Buku fakta dan pengetahuan'),
('KT003', 'Referensi', 'Buku referensi dan ensiklopedia'),
('KT004', 'Majalah', 'Majalah dan tabloid'),
('KT005', 'Komik', 'Buku komik'),
('KT006', 'Religius', 'Buku keagamaan'),
('KT007', 'Sains', 'Buku sains dan teknologi'),
('KT008', 'Sejarah', 'Buku sejarah'),
('KT009', 'Biografi', 'Buku biografi dan memoar'),
('KT010', 'Anak-anak', 'Buku untuk anak-anak');

-- Insert default rak
INSERT INTO rak (kode_rak, nama_rak, lokasi, kapasitas) VALUES
('R001', 'Rak A1', 'Lantai 1 - Sebelah Kiri', 100),
('R002', 'Rak A2', 'Lantai 1 - Tengah', 100),
('R003', 'Rak A3', 'Lantai 1 - Sebelah Kanan', 100),
('R004', 'Rak B1', 'Lantai 2 - Sebelah Kiri', 100),
('R005', 'Rak B2', 'Lantai 2 - Tengah', 100),
('R006', 'Rak B3', 'Lantai 2 - Sebelah Kanan', 100);

-- Insert sample books
INSERT INTO buku (kode_buku, judul, pengarang, penerbit, tahun_terbit, isbn, kategori_id, rak_id, jumlah_stok, jumlah_tersedia, sinopsis, bahasa, jumlah_halaman) VALUES
('BK001', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, '978-979-3062-79-2', 1, 1, 5, 5, 'Novel tentang kehidupan 10 anak Belitung yang penuh dengan kesederhanaan dan kegigihan dalam menempuh pendidikan.', 'Indonesia', 534),
('BK002', 'Bumi Manusia', 'Pramoedya Ananta Toer', 'Hasta Mitra', 1980, '978-979-8991-28-7', 1, 1, 4, 4, 'Novel pertama dari Tetralogi Buru yang mengisahkan perjalanan Minke, seorang pribumi yang mendapat pendidikan Eropa.', 'Indonesia', 535),
('BK003', 'Negeri 5 Menara', 'Ahmad Fuadi', 'Gramedia Pustaka Utama', 2009, '978-979-22-4280-5', 1, 2, 6, 6, 'Novel tentang kehidupan 6 santri dari berbagai daerah di Indonesia di Pondok Modern Gontor.', 'Indonesia', 424),
('BK004', 'Ayat-Ayat Cinta', 'Habiburrahman El Shirazy', 'Republika', 2004, '978-979-1150-80-8', 6, 3, 5, 5, 'Novel berlatar Kairo, Mesir tentang perjalanan cinta seorang mahasiswa Indonesia.', 'Indonesia', 419),
('BK005', 'Perahu Kertas', 'Dee Lestari', 'Bentang Pustaka', 2009, '978-979-062-239-4', 1, 2, 4, 4, 'Novel tentang perjalanan dua anak muda dalam menggapai impian mereka.', 'Indonesia', 456);

-- Insert default setting
INSERT INTO setting_app (nama_perpustakaan, alamat, telepon, email, denda_per_hari, max_peminjaman, lama_peminjaman_hari, jam_buka, jam_tutup, hari_libur) VALUES
('Perpustakaan Digital', 'Jl. Pendidikan No. 1, Jakarta', '021-12345678', 'info@perpustakaan.com', 1000, 3, 14, '08:00:00', '17:00:00', 'Minggu,Tanggal Merah');

-- ===================================================
-- VIEWS
-- Views untuk kemudahan query dan reporting
-- ===================================================

-- View untuk statistik peminjaman
CREATE VIEW view_statistik_peminjaman AS
SELECT 
    DATE_FORMAT(tanggal_pinjam, '%Y-%m') as bulan,
    COUNT(*) as total_peminjaman,
    SUM(CASE WHEN status = 'Dipinjam' THEN 1 ELSE 0 END) as sedang_dipinjam,
    SUM(CASE WHEN status = 'Dikembalikan' THEN 1 ELSE 0 END) as sudah_dikembalikan,
    SUM(CASE WHEN status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat,
    SUM(CASE WHEN status = 'Hilang' THEN 1 ELSE 0 END) as hilang
FROM peminjaman
GROUP BY DATE_FORMAT(tanggal_pinjam, '%Y-%m')
ORDER BY bulan DESC;

-- View untuk buku populer
CREATE VIEW view_buku_populer AS
SELECT 
    b.id,
    b.kode_buku,
    b.judul,
    b.pengarang,
    k.nama_kategori,
    COUNT(dp.id) as jumlah_dipinjam,
    b.jumlah_stok,
    b.jumlah_tersedia
FROM buku b
LEFT JOIN detail_peminjaman dp ON b.id = dp.buku_id
LEFT JOIN kategori k ON b.kategori_id = k.id
GROUP BY b.id, b.kode_buku, b.judul, b.pengarang, k.nama_kategori, b.jumlah_stok, b.jumlah_tersedia
ORDER BY jumlah_dipinjam DESC
LIMIT 10;

-- View untuk anggota aktif dengan detail
CREATE VIEW view_anggota_aktif AS
SELECT 
    a.no_anggota,
    a.nama,
    a.email,
    a.no_hp,
    a.status,
    COUNT(p.id) as total_peminjaman,
    SUM(CASE WHEN p.status = 'Dipinjam' THEN 1 ELSE 0 END) as sedang_pinjam,
    COALESCE(SUM(d.jumlah_denda), 0) as total_denda
FROM anggota a
LEFT JOIN peminjaman p ON a.id = p.anggota_id
LEFT JOIN pengembalian pg ON p.id = pg.peminjaman_id
LEFT JOIN denda d ON pg.id = d.pengembalian_id AND d.status_bayar != 'Lunas'
WHERE a.status = 'Aktif'
GROUP BY a.id, a.no_anggota, a.nama, a.email, a.no_hp, a.status;

-- View untuk peminjaman terlambat
CREATE VIEW view_peminjaman_terlambat AS
SELECT 
    p.kode_peminjaman,
    a.no_anggota,
    a.nama as nama_anggota,
    a.no_hp,
    p.tanggal_pinjam,
    p.tanggal_kembali,
    DATEDIFF(CURDATE(), p.tanggal_kembali) as hari_terlambat,
    GROUP_CONCAT(b.judul SEPARATOR ', ') as buku_dipinjam,
    DATEDIFF(CURDATE(), p.tanggal_kembali) * 1000 as estimasi_denda
FROM peminjaman p
JOIN anggota a ON p.anggota_id = a.id
JOIN detail_peminjaman dp ON p.id = dp.peminjaman_id
JOIN buku b ON dp.buku_id = b.id
WHERE p.status IN ('Dipinjam', 'Terlambat')
AND p.tanggal_kembali < CURDATE()
GROUP BY p.id, p.kode_peminjaman, a.no_anggota, a.nama, a.no_hp, p.tanggal_pinjam, p.tanggal_kembali;

-- View untuk laporan keuangan denda
CREATE VIEW view_laporan_denda AS
SELECT 
    DATE_FORMAT(d.tanggal_bayar, '%Y-%m') as bulan,
    COUNT(*) as jumlah_transaksi,
    SUM(d.jumlah_denda) as total_denda,
    SUM(CASE WHEN d.status_bayar = 'Lunas' THEN d.jumlah_denda ELSE 0 END) as total_lunas,
    SUM(CASE WHEN d.status_bayar = 'Belum Lunas' THEN d.jumlah_denda ELSE 0 END) as total_belum_lunas
FROM denda d
GROUP BY DATE_FORMAT(d.tanggal_bayar, '%Y-%m')
ORDER BY bulan DESC;

-- ===================================================
-- STORED PROCEDURES
-- ===================================================

DELIMITER //

-- Procedure untuk auto update status peminjaman terlambat
CREATE PROCEDURE sp_update_status_terlambat()
BEGIN
    UPDATE peminjaman 
    SET status = 'Terlambat',
        updated_at = NOW()
    WHERE status = 'Dipinjam' 
    AND tanggal_kembali < CURDATE();
    
    SELECT ROW_COUNT() as updated_rows;
END //

-- Procedure untuk hitung denda
CREATE PROCEDURE sp_hitung_denda(
    IN p_peminjaman_id INT,
    OUT p_keterlambatan INT,
    OUT p_total_denda DECIMAL(10,2)
)
BEGIN
    DECLARE v_tanggal_kembali DATE;
    DECLARE v_denda_per_hari DECIMAL(10,2);
    
    -- Get tanggal kembali dari peminjaman
    SELECT tanggal_kembali INTO v_tanggal_kembali
    FROM peminjaman
    WHERE id = p_peminjaman_id;
    
    -- Get denda per hari dari setting
    SELECT denda_per_hari INTO v_denda_per_hari
    FROM setting_app
    LIMIT 1;
    
    -- Hitung keterlambatan
    SET p_keterlambatan = DATEDIFF(CURDATE(), v_tanggal_kembali);
    
    -- Hitung total denda
    IF p_keterlambatan > 0 THEN
        SET p_total_denda = p_keterlambatan * v_denda_per_hari;
    ELSE
        SET p_keterlambatan = 0;
        SET p_total_denda = 0;
    END IF;
END //

-- Procedure untuk generate kode otomatis
CREATE PROCEDURE sp_generate_kode(
    IN p_prefix VARCHAR(10),
    IN p_table_name VARCHAR(50),
    IN p_column_name VARCHAR(50),
    OUT p_new_code VARCHAR(20)
)
BEGIN
    DECLARE v_last_number INT;
    DECLARE v_query TEXT;
    
    -- Get last number from table
    SET @v_query = CONCAT(
        'SELECT COALESCE(MAX(CAST(SUBSTRING(', p_column_name, ', LENGTH("', p_prefix, '") + 1) AS UNSIGNED)), 0) INTO @v_last_number FROM ', p_table_name, ' WHERE ', p_column_name, ' LIKE "', p_prefix, '%"'
    );
    
    PREPARE stmt FROM @v_query;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
    
    SET v_last_number = @v_last_number + 1;
    SET p_new_code = CONCAT(p_prefix, LPAD(v_last_number, 3, '0'));
END //

-- Procedure untuk cek ketersediaan buku
CREATE PROCEDURE sp_cek_ketersediaan_buku(
    IN p_buku_id INT,
    OUT p_tersedia INT,
    OUT p_status VARCHAR(50)
)
BEGIN
    SELECT jumlah_tersedia INTO p_tersedia
    FROM buku
    WHERE id = p_buku_id;
    
    IF p_tersedia > 0 THEN
        SET p_status = 'Tersedia';
    ELSE
        SET p_status = 'Tidak Tersedia';
    END IF;
END //

-- Procedure untuk proses peminjaman
CREATE PROCEDURE sp_proses_peminjaman(
    IN p_kode_peminjaman VARCHAR(20),
    IN p_anggota_id INT,
    IN p_petugas_id INT,
    IN p_tanggal_pinjam DATE,
    IN p_tanggal_kembali DATE,
    IN p_buku_ids TEXT, -- Format: '1,2,3'
    OUT p_status VARCHAR(100),
    OUT p_peminjaman_id INT
)
BEGIN
    DECLARE v_max_peminjaman INT;
    DECLARE v_current_peminjaman INT;
    DECLARE v_buku_id INT;
    DECLARE v_tersedia INT;
    DECLARE v_done INT DEFAULT 0;
    DECLARE v_idx INT DEFAULT 0;
    DECLARE v_count INT;
    
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_status = 'ERROR: Terjadi kesalahan sistem';
        SET p_peminjaman_id = NULL;
    END;
    
    START TRANSACTION;
    
    -- Check max peminjaman
    SELECT max_peminjaman INTO v_max_peminjaman FROM setting_app LIMIT 1;
    
    SELECT COUNT(*) INTO v_current_peminjaman
    FROM peminjaman
    WHERE anggota_id = p_anggota_id AND status = 'Dipinjam';
    
    -- Hitung jumlah buku yang akan dipinjam
    SET v_count = (LENGTH(p_buku_ids) - LENGTH(REPLACE(p_buku_ids, ',', '')) + 1);
    
    IF (v_current_peminjaman + v_count) > v_max_peminjaman THEN
        SET p_status = CONCAT('ERROR: Maksimal peminjaman adalah ', v_max_peminjaman, ' buku');
        ROLLBACK;
    ELSE
        -- Insert peminjaman
        INSERT INTO peminjaman (kode_peminjaman, anggota_id, petugas_pinjam_id, tanggal_pinjam, tanggal_kembali, status)
        VALUES (p_kode_peminjaman, p_anggota_id, p_petugas_id, p_tanggal_pinjam, p_tanggal_kembali, 'Dipinjam');
        
        SET p_peminjaman_id = LAST_INSERT_ID();
        
        -- Insert detail peminjaman untuk setiap buku
        SET v_idx = 1;
        WHILE v_idx <= v_count DO
            SET v_buku_id = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(p_buku_ids, ',', v_idx), ',', -1) AS UNSIGNED);
            
            -- Check ketersediaan
            SELECT jumlah_tersedia INTO v_tersedia FROM buku WHERE id = v_buku_id;
            
            IF v_tersedia > 0 THEN
                -- Generate kode detail
                INSERT INTO detail_peminjaman (kode_detail, peminjaman_id, buku_id, jumlah, kondisi_pinjam, flag_status)
                VALUES (CONCAT('DTL', LPAD(p_peminjaman_id, 3, '0'), LPAD(v_idx, 2, '0')), p_peminjaman_id, v_buku_id, 1, 'Baik', 0);
                
                -- Update stok buku
                UPDATE buku SET jumlah_tersedia = jumlah_tersedia - 1 WHERE id = v_buku_id;
            ELSE
                SET p_status = CONCAT('ERROR: Buku ID ', v_buku_id, ' tidak tersedia');
                ROLLBACK;
                LEAVE;
            END IF;
            
            SET v_idx = v_idx + 1;
        END WHILE;
        
        IF v_idx > v_count THEN
            SET p_status = 'SUCCESS: Peminjaman berhasil diproses';
            COMMIT;
        END IF;
    END IF;
END //

DELIMITER ;

-- ===================================================
-- TRIGGERS
-- ===================================================

DELIMITER //

-- Trigger untuk auto generate kode user
CREATE TRIGGER before_insert_users
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
    DECLARE v_last_number INT;
    
    IF NEW.kode_user IS NULL OR NEW.kode_user = '' THEN
        SELECT COALESCE(MAX(CAST(SUBSTRING(kode_user, 4) AS UNSIGNED)), 0) INTO v_last_number
        FROM users
        WHERE kode_user LIKE 'USR%';
        
        SET NEW.kode_user = CONCAT('USR', LPAD(v_last_number + 1, 3, '0'));
    END IF;
END //

-- Trigger untuk auto generate no anggota
CREATE TRIGGER before_insert_anggota
BEFORE INSERT ON anggota
FOR EACH ROW
BEGIN
    DECLARE v_last_number INT;
    
    IF NEW.no_anggota IS NULL OR NEW.no_anggota = '' THEN
        SELECT COALESCE(MAX(CAST(SUBSTRING(no_anggota, 4) AS UNSIGNED)), 0) INTO v_last_number
        FROM anggota
        WHERE no_anggota LIKE 'AGT%';
        
        SET NEW.no_anggota = CONCAT('AGT', LPAD(v_last_number + 1, 3, '0'));
    END IF;
END //

-- Trigger untuk update terisi pada rak saat buku ditambah
CREATE TRIGGER after_insert_buku
AFTER INSERT ON buku
FOR EACH ROW
BEGIN
    IF NEW.rak_id IS NOT NULL THEN
        UPDATE rak 
        SET terisi = terisi + NEW.jumlah_stok
        WHERE id = NEW.rak_id;
    END IF;
END //

-- Trigger untuk update terisi pada rak saat buku diupdate
CREATE TRIGGER after_update_buku
AFTER UPDATE ON buku
FOR EACH ROW
BEGIN
    IF OLD.rak_id != NEW.rak_id THEN
        -- Kurangi dari rak lama
        IF OLD.rak_id IS NOT NULL THEN
            UPDATE rak SET terisi = terisi - OLD.jumlah_stok WHERE id = OLD.rak_id;
        END IF;
        
        -- Tambah ke rak baru
        IF NEW.rak_id IS NOT NULL THEN
            UPDATE rak SET terisi = terisi + NEW.jumlah_stok WHERE id = NEW.rak_id;
        END IF;
    ELSEIF OLD.jumlah_stok != NEW.jumlah_stok THEN
        -- Update jumlah terisi jika stok berubah
        IF NEW.rak_id IS NOT NULL THEN
            UPDATE rak 
            SET terisi = terisi + (NEW.jumlah_stok - OLD.jumlah_stok)
            WHERE id = NEW.rak_id;
        END IF;
    END IF;
END //

-- Trigger untuk log aktivitas saat login
CREATE TRIGGER after_update_users_login
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF NEW.last_login != OLD.last_login THEN
        INSERT INTO log_aktivitas (kode_log, user_id, aktivitas, modul, keterangan)
        VALUES (
            CONCAT('LOG', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s')),
            NEW.id,
            'Login',
            'Authentication',
            CONCAT('User ', NEW.username, ' berhasil login')
        );
    END IF;
END //

DELIMITER ;

-- ===================================================
-- INDEXES FOR PERFORMANCE
-- ===================================================

-- Additional indexes untuk optimasi query
ALTER TABLE peminjaman ADD INDEX idx_tanggal (tanggal_pinjam, tanggal_kembali);
ALTER TABLE buku ADD INDEX idx_tersedia (jumlah_tersedia);
ALTER TABLE denda ADD INDEX idx_status_tgl (status_bayar, tanggal_bayar);

-- ===================================================
-- END OF OPTIMIZED SCHEMA
-- ===================================================
