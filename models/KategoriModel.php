<?php
/**
 * KategoriModel
 * Model untuk mengelola data kategori buku
 */

require_once __DIR__ . '/../config/database.php';

class KategoriModel {
    private $db;
    private $table = 'kategori';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll() {
        $stmt = $this->db->query("
            SELECT k.*, COUNT(b.id) as jumlah_buku
            FROM {$this->table} k
            LEFT JOIN buku b ON k.id = b.kategori_id
            GROUP BY k.id
            ORDER BY k.nama_kategori ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (kode_kategori, nama_kategori, keterangan)
            VALUES (:kode_kategori, :nama_kategori, :keterangan)
        ");
        $stmt->bindValue(':kode_kategori', $data['kode_kategori']);
        $stmt->bindValue(':nama_kategori', $data['nama_kategori']);
        $stmt->bindValue(':keterangan',    $data['keterangan'] ?? null);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET
                nama_kategori = :nama_kategori,
                keterangan    = :keterangan
            WHERE id = :id
        ");
        $stmt->bindValue(':id',            $id);
        $stmt->bindValue(':nama_kategori', $data['nama_kategori']);
        $stmt->bindValue(':keterangan',    $data['keterangan'] ?? null);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM buku WHERE kategori_id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            return ['error' => 'Kategori masih digunakan oleh buku, tidak bisa dihapus.'];
        }
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        $stmt->bindValue(':id', $id);
        return $stmt->execute();
    }

    public function generateKode() {
        $stmt = $this->db->query("
            SELECT kode_kategori FROM {$this->table} 
            ORDER BY id DESC LIMIT 1
        ");
        $last = $stmt->fetchColumn();
        if (!$last) return 'KT001';
        $num = (int) substr($last, 2) + 1;
        return 'KT' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    // Untuk dropdown di form buku
    public function getAllForSelect() {
        $stmt = $this->db->query("
            SELECT id, nama_kategori FROM {$this->table} ORDER BY nama_kategori ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
