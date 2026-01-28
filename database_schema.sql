-- ===================================================
-- DATABASE SCHEMA - PERPUSTAKAAN DIGITAL
-- ===================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS perpustakaan_db;
USE perpustakaan_db;

-- ===================================================
-- TABLE: users
-- Tabel untuk menyimpan data user (admin, petugas, anggota)
-- ===================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin', 'petugas', 'anggota') NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
);

-- ===================================================
-- TABLE: anggota
-- Tabel untuk menyimpan data anggota perpustakaan
-- ===================================================
CREATE TABLE anggota (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    no_anggota VARCHAR(20) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telepon VARCHAR(15),
    alamat TEXT,
    foto VARCHAR(255),
    tgl_daftar DATE NOT NULL,
    tgl_lahir DATE,
    jenis_kelamin ENUM('L', 'P'),
    status ENUM('Aktif', 'Non-Aktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_no_anggota (no_anggota),
    INDEX idx_status (status)
);

-- ===================================================
-- TABLE: kategori
-- Tabel untuk menyimpan kategori buku
-- ===================================================
CREATE TABLE kategori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(50) NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ===================================================
-- TABLE: rak
-- Tabel untuk menyimpan lokasi rak buku
-- ===================================================
CREATE TABLE rak (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_rak VARCHAR(10) UNIQUE NOT NULL,
    nama_rak VARCHAR(50) NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    kapasitas INT DEFAULT 0,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kode_rak (kode_rak)
);

-- ===================================================
-- TABLE: buku
-- Tabel untuk menyimpan data buku
-- ===================================================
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
    bahasa VARCHAR(20) DEFAULT 'Indonesia',
    jumlah_halaman INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
    FOREIGN KEY (rak_id) REFERENCES rak(id) ON DELETE SET NULL,
    INDEX idx_kode_buku (kode_buku),
    INDEX idx_judul (judul),
    INDEX idx_kategori (kategori_id)
);

-- ===================================================
-- TABLE: peminjaman
-- Tabel untuk menyimpan data peminjaman
-- ===================================================
CREATE TABLE peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_peminjaman VARCHAR(20) UNIQUE NOT NULL,
    anggota_id INT NOT NULL,
    tgl_pinjam DATE NOT NULL,
    tgl_kembali DATE NOT NULL,
    tgl_dikembalikan DATE,
    status ENUM('Dipinjam', 'Dikembalikan', 'Terlambat') DEFAULT 'Dipinjam',
    petugas_pinjam_id INT,
    petugas_kembali_id INT,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE CASCADE,
    FOREIGN KEY (petugas_pinjam_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (petugas_kembali_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_kode_peminjaman (kode_peminjaman),
    INDEX idx_status (status),
    INDEX idx_tgl_pinjam (tgl_pinjam)
);

-- ===================================================
-- TABLE: detail_peminjaman
-- Tabel untuk menyimpan detail buku yang dipinjam
-- ===================================================
CREATE TABLE detail_peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    peminjaman_id INT NOT NULL,
    buku_id INT NOT NULL,
    kondisi_pinjam ENUM('Baik', 'Rusak Ringan', 'Rusak Berat') DEFAULT 'Baik',
    kondisi_kembali ENUM('Baik', 'Rusak Ringan', 'Rusak Berat'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id) ON DELETE CASCADE,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE,
    INDEX idx_peminjaman (peminjaman_id),
    INDEX idx_buku (buku_id)
);

-- ===================================================
-- TABLE: pengembalian
-- Tabel untuk menyimpan data pengembalian
-- ===================================================
CREATE TABLE pengembalian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    peminjaman_id INT NOT NULL,
    tgl_pengembalian DATE NOT NULL,
    keterlambatan INT DEFAULT 0,
    denda DECIMAL(10,2) DEFAULT 0,
    petugas_id INT,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id) ON DELETE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_peminjaman (peminjaman_id),
    INDEX idx_tgl_pengembalian (tgl_pengembalian)
);

-- ===================================================
-- TABLE: denda
-- Tabel untuk menyimpan data denda
-- ===================================================
CREATE TABLE denda (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pengembalian_id INT NOT NULL,
    jumlah_denda DECIMAL(10,2) NOT NULL,
    status ENUM('Belum Lunas', 'Lunas') DEFAULT 'Belum Lunas',
    tgl_bayar DATE,
    metode_bayar VARCHAR(50),
    petugas_id INT,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pengembalian_id) REFERENCES pengembalian(id) ON DELETE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status)
);

-- ===================================================
-- TABLE: request_peminjaman
-- Tabel untuk menyimpan request peminjaman dari anggota
-- ===================================================
CREATE TABLE request_peminjaman (
    id INT PRIMARY KEY AUTO_INCREMENT,
    anggota_id INT NOT NULL,
    buku_id INT NOT NULL,
    tgl_request DATE NOT NULL,
    status ENUM('Pending', 'Disetujui', 'Ditolak') DEFAULT 'Pending',
    keterangan TEXT,
    petugas_id INT,
    tgl_diproses DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE CASCADE,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE CASCADE,
    FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status)
);

-- ===================================================
-- TABLE: log_aktivitas
-- Tabel untuk menyimpan log aktivitas user
-- ===================================================
CREATE TABLE log_aktivitas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    aktivitas VARCHAR(255) NOT NULL,
    keterangan TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_created_at (created_at)
);

-- ===================================================
-- INITIAL DATA
-- Data awal untuk testing
-- ===================================================

-- Insert default admin
INSERT INTO users (username, password, nama, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@perpustakaan.com', 'admin'),
('petugas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Petugas Perpustakaan', 'petugas@perpustakaan.com', 'petugas');

-- Insert default categories
INSERT INTO kategori (nama_kategori, keterangan) VALUES
('Fiksi', 'Buku cerita fiksi'),
('Non-Fiksi', 'Buku fakta dan pengetahuan'),
('Referensi', 'Buku referensi dan ensiklopedia'),
('Majalah', 'Majalah dan tabloid'),
('Komik', 'Buku komik'),
('Religius', 'Buku keagamaan'),
('Sains', 'Buku sains dan teknologi'),
('Sejarah', 'Buku sejarah');

-- Insert default rak
INSERT INTO rak (kode_rak, nama_rak, lokasi, kapasitas) VALUES
('R001', 'Rak A1', 'Lantai 1 - Sebelah Kiri', 100),
('R002', 'Rak A2', 'Lantai 1 - Tengah', 100),
('R003', 'Rak A3', 'Lantai 1 - Sebelah Kanan', 100),
('R004', 'Rak B1', 'Lantai 2 - Sebelah Kiri', 100),
('R005', 'Rak B2', 'Lantai 2 - Tengah', 100);

-- ===================================================
-- VIEWS
-- Views untuk kemudahan query
-- ===================================================

-- View untuk statistik peminjaman
CREATE VIEW view_statistik_peminjaman AS
SELECT 
    DATE_FORMAT(tgl_pinjam, '%Y-%m') as bulan,
    COUNT(*) as total_peminjaman,
    SUM(CASE WHEN status = 'Dipinjam' THEN 1 ELSE 0 END) as sedang_dipinjam,
    SUM(CASE WHEN status = 'Dikembalikan' THEN 1 ELSE 0 END) as sudah_dikembalikan,
    SUM(CASE WHEN status = 'Terlambat' THEN 1 ELSE 0 END) as terlambat
FROM peminjaman
GROUP BY DATE_FORMAT(tgl_pinjam, '%Y-%m')
ORDER BY bulan DESC;

-- View untuk buku populer
CREATE VIEW view_buku_populer AS
SELECT 
    b.id,
    b.kode_buku,
    b.judul,
    b.pengarang,
    k.nama_kategori,
    COUNT(dp.id) as jumlah_dipinjam
FROM buku b
LEFT JOIN detail_peminjaman dp ON b.id = dp.buku_id
LEFT JOIN kategori k ON b.kategori_id = k.id
GROUP BY b.id
ORDER BY jumlah_dipinjam DESC
LIMIT 10;

-- ===================================================
-- STORED PROCEDURES
-- ===================================================

DELIMITER //

-- Procedure untuk auto update status peminjaman terlambat
CREATE PROCEDURE update_status_terlambat()
BEGIN
    UPDATE peminjaman 
    SET status = 'Terlambat'
    WHERE status = 'Dipinjam' 
    AND tgl_kembali < CURDATE();
END //

-- Procedure untuk hitung denda
CREATE PROCEDURE hitung_denda(
    IN p_peminjaman_id INT,
    OUT p_total_denda DECIMAL(10,2)
)
BEGIN
    DECLARE v_keterlambatan INT;
    DECLARE v_denda_per_hari DECIMAL(10,2) DEFAULT 1000;
    
    SELECT DATEDIFF(CURDATE(), tgl_kembali) INTO v_keterlambatan
    FROM peminjaman
    WHERE id = p_peminjaman_id;
    
    IF v_keterlambatan > 0 THEN
        SET p_total_denda = v_keterlambatan * v_denda_per_hari;
    ELSE
        SET p_total_denda = 0;
    END IF;
END //

DELIMITER ;

-- ===================================================
-- TRIGGERS
-- ===================================================

DELIMITER //

-- Trigger untuk update jumlah tersedia buku saat peminjaman
CREATE TRIGGER after_insert_detail_peminjaman
AFTER INSERT ON detail_peminjaman
FOR EACH ROW
BEGIN
    UPDATE buku 
    SET jumlah_tersedia = jumlah_tersedia - 1
    WHERE id = NEW.buku_id;
END //

-- Trigger untuk update jumlah tersedia buku saat pengembalian
CREATE TRIGGER after_update_peminjaman_status
AFTER UPDATE ON peminjaman
FOR EACH ROW
BEGIN
    IF NEW.status = 'Dikembalikan' AND OLD.status != 'Dikembalikan' THEN
        UPDATE buku b
        INNER JOIN detail_peminjaman dp ON b.id = dp.buku_id
        SET b.jumlah_tersedia = b.jumlah_tersedia + 1
        WHERE dp.peminjaman_id = NEW.id;
    END IF;
END //

DELIMITER ;

-- ===================================================
-- END OF SCHEMA
-- ===================================================
