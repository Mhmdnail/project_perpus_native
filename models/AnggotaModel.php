<?php
/**
 * AnggotaModel
 * Model untuk mengelola data anggota perpustakaan
 */

require_once __DIR__ . '/../config/database.php';

class AnggotaModel {
    private $db;
    private $table = 'anggota';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll($filters = []) {
        $query = "SELECT * FROM {$this->table} WHERE 1=1";
        if (!empty($filters['search'])) {
            $query .= " AND (nama LIKE :search OR no_anggota LIKE :search OR email LIKE :search OR no_hp LIKE :search)";
        }
        if (!empty($filters['status'])) {
            $query .= " AND status = :status";
        }
        $query .= " ORDER BY id DESC";

        $stmt = $this->db->prepare($query);
        if (!empty($filters['search'])) $stmt->bindValue(':search', '%' . $filters['search'] . '%');
        if (!empty($filters['status'])) $stmt->bindValue(':status', $filters['status']);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByNoAnggota($no) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE no_anggota = :no");
        $stmt->bindValue(':no', $no);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByUserId($userId) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE user_id = :user_id");
        $stmt->bindValue(':user_id', $userId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} 
                (user_id, no_anggota, nama, jenis_kelamin, tanggal_lahir, 
                 id_pengenal, jenis_id, alamat, no_hp, email, tanggal_daftar, status)
            VALUES 
                (:user_id, :no_anggota, :nama, :jenis_kelamin, :tanggal_lahir,
                 :id_pengenal, :jenis_id, :alamat, :no_hp, :email, :tanggal_daftar, 'Aktif')
        ");
        $stmt->bindValue(':user_id',       $data['user_id'] ?? null);
        $stmt->bindValue(':no_anggota',    $data['no_anggota']);
        $stmt->bindValue(':nama',          $data['nama']);
        $stmt->bindValue(':jenis_kelamin', $data['jenis_kelamin']);
        $stmt->bindValue(':tanggal_lahir', $data['tanggal_lahir']);
        $stmt->bindValue(':id_pengenal',   $data['id_pengenal']);
        $stmt->bindValue(':jenis_id',      $data['jenis_id'] ?? 'KTP');
        $stmt->bindValue(':alamat',        $data['alamat'] ?? null);
        $stmt->bindValue(':no_hp',         $data['no_hp'] ?? null);
        $stmt->bindValue(':email',         $data['email'] ?? null);
        $stmt->bindValue(':tanggal_daftar',$data['tanggal_daftar'] ?? date('Y-m-d'));
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET
                nama          = :nama,
                jenis_kelamin = :jenis_kelamin,
                tanggal_lahir = :tanggal_lahir,
                id_pengenal   = :id_pengenal,
                jenis_id      = :jenis_id,
                alamat        = :alamat,
                no_hp         = :no_hp,
                email         = :email,
                status        = :status
            WHERE id = :id
        ");
        $stmt->bindValue(':id',            $id);
        $stmt->bindValue(':nama',          $data['nama']);
        $stmt->bindValue(':jenis_kelamin', $data['jenis_kelamin']);
        $stmt->bindValue(':tanggal_lahir', $data['tanggal_lahir']);
        $stmt->bindValue(':id_pengenal',   $data['id_pengenal']);
        $stmt->bindValue(':jenis_id',      $data['jenis_id'] ?? 'KTP');
        $stmt->bindValue(':alamat',        $data['alamat'] ?? null);
        $stmt->bindValue(':no_hp',         $data['no_hp'] ?? null);
        $stmt->bindValue(':email',         $data['email'] ?? null);
        $stmt->bindValue(':status',        $data['status'] ?? 'Aktif');
        return $stmt->execute();
    }

    public function delete($id) {
        // Soft delete - ubah status jadi Non-Aktif
        $stmt = $this->db->prepare("UPDATE {$this->table} SET status = 'Non-Aktif' WHERE id = :id");
        $stmt->bindValue(':id', $id);
        return $stmt->execute();
    }

    public function generateNoAnggota() {
        $stmt = $this->db->query("SELECT no_anggota FROM {$this->table} ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        if (!$last) return 'AGT001';
        $num = (int) substr($last, 3) + 1;
        return 'AGT' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function getStatistics() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) as aktif,
                SUM(CASE WHEN status = 'Non-Aktif' THEN 1 ELSE 0 END) as nonaktif,
                SUM(CASE WHEN MONTH(tanggal_daftar) = MONTH(NOW()) 
                          AND YEAR(tanggal_daftar) = YEAR(NOW()) THEN 1 ELSE 0 END) as baru_bulan_ini
            FROM {$this->table}
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPeminjamanAktif($anggotaId) {
        $stmt = $this->db->prepare("
            SELECT p.*, GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku
            FROM peminjaman p
            JOIN detail_peminjaman dp ON p.id = dp.peminjaman_id
            JOIN buku b ON dp.buku_id = b.id
            WHERE p.anggota_id = :id AND p.status = 'Dipinjam'
            GROUP BY p.id
        ");
        $stmt->bindValue(':id', $anggotaId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
