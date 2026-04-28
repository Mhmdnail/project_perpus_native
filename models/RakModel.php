<?php
/**
 * RakModel
 * Model untuk mengelola data rak buku
 */

require_once __DIR__ . '/../config/database.php';

class RakModel {
    private $db;
    private $table = 'rak';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll() {
        $stmt = $this->db->query("
            SELECT *, 
                   ROUND((terisi / NULLIF(kapasitas,0)) * 100) as persen_terisi
            FROM {$this->table} 
            ORDER BY kode_rak ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByKode($kode) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE kode_rak = :kode");
        $stmt->bindValue(':kode', $kode);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (kode_rak, nama_rak, lokasi, kapasitas, keterangan)
            VALUES (:kode_rak, :nama_rak, :lokasi, :kapasitas, :keterangan)
        ");
        $stmt->bindValue(':kode_rak',    $data['kode_rak']);
        $stmt->bindValue(':nama_rak',    $data['nama_rak']);
        $stmt->bindValue(':lokasi',      $data['lokasi']);
        $stmt->bindValue(':kapasitas',   $data['kapasitas']);
        $stmt->bindValue(':keterangan',  $data['keterangan'] ?? null);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET
                nama_rak   = :nama_rak,
                lokasi     = :lokasi,
                kapasitas  = :kapasitas,
                keterangan = :keterangan
            WHERE id = :id
        ");
        $stmt->bindValue(':id',          $id);
        $stmt->bindValue(':nama_rak',    $data['nama_rak']);
        $stmt->bindValue(':lokasi',      $data['lokasi']);
        $stmt->bindValue(':kapasitas',   $data['kapasitas']);
        $stmt->bindValue(':keterangan',  $data['keterangan'] ?? null);
        return $stmt->execute();
    }

    public function delete($id) {
        // Cek apakah ada buku di rak ini
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM buku WHERE rak_id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            return ['error' => 'Rak masih memiliki buku, tidak bisa dihapus.'];
        }
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        $stmt->bindValue(':id', $id);
        return $stmt->execute();
    }

    public function generateKode() {
        $stmt = $this->db->query("
            SELECT kode_rak FROM {$this->table} 
            ORDER BY id DESC LIMIT 1
        ");
        $last = $stmt->fetchColumn();
        if (!$last) return 'R001';
        $num = (int) substr($last, 1) + 1;
        return 'R' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function getTotalStats() {
        $stmt = $this->db->query("
            SELECT COUNT(*) as total_rak,
                   SUM(kapasitas) as total_kapasitas,
                   SUM(terisi) as total_terisi
            FROM {$this->table}
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
