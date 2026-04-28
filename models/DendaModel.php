<?php
/**
 * DendaModel
 * Model untuk mengelola data denda keterlambatan
 */

require_once __DIR__ . '/../config/database.php';

class DendaModel {
    private $db;
    private $table = 'denda';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll($filters = []) {
        $query = "
            SELECT d.*, 
                   pg.kode_pengembalian, pg.tanggal_pengembalian, pg.keterlambatan_hari,
                   p.kode_peminjaman,
                   a.nama as nama_anggota, a.no_anggota,
                   u.nama as nama_petugas
            FROM {$this->table} d
            JOIN pengembalian pg ON d.pengembalian_id = pg.id
            JOIN peminjaman p ON pg.peminjaman_id = p.id
            JOIN anggota a ON p.anggota_id = a.id
            LEFT JOIN users u ON d.petugas_id = u.id
            WHERE 1=1
        ";
        if (!empty($filters['status_bayar'])) {
            $query .= " AND d.status_bayar = :status_bayar";
        }
        if (!empty($filters['search'])) {
            $query .= " AND (a.nama LIKE :search OR a.no_anggota LIKE :search OR d.kode_denda LIKE :search)";
        }
        $query .= " ORDER BY d.id DESC";

        $stmt = $this->db->prepare($query);
        if (!empty($filters['status_bayar'])) $stmt->bindValue(':status_bayar', $filters['status_bayar']);
        if (!empty($filters['search']))       $stmt->bindValue(':search',       '%' . $filters['search'] . '%');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT d.*, pg.kode_pengembalian, pg.keterlambatan_hari,
                   a.nama as nama_anggota, a.no_anggota
            FROM {$this->table} d
            JOIN pengembalian pg ON d.pengembalian_id = pg.id
            JOIN peminjaman p ON pg.peminjaman_id = p.id
            JOIN anggota a ON p.anggota_id = a.id
            WHERE d.id = :id
        ");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function bayar($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET
                status_bayar  = 'Lunas',
                tanggal_bayar = :tgl_bayar,
                metode_bayar  = :metode,
                petugas_id    = :petugas_id,
                keterangan    = :keterangan
            WHERE id = :id
        ");
        $stmt->bindValue(':id',         $id);
        $stmt->bindValue(':tgl_bayar',  $data['tanggal_bayar'] ?? date('Y-m-d'));
        $stmt->bindValue(':metode',     $data['metode_bayar'] ?? 'Tunai');
        $stmt->bindValue(':petugas_id', $data['petugas_id']);
        $stmt->bindValue(':keterangan', $data['keterangan'] ?? null);
        return $stmt->execute();
    }

    public function bebaskan($id, $petugasId, $keterangan = null) {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET
                status_bayar  = 'Dibebaskan',
                tanggal_bayar = CURDATE(),
                petugas_id    = :petugas_id,
                keterangan    = :keterangan
            WHERE id = :id
        ");
        $stmt->bindValue(':id',         $id);
        $stmt->bindValue(':petugas_id', $petugasId);
        $stmt->bindValue(':keterangan', $keterangan);
        return $stmt->execute();
    }

    public function getDendaByAnggota($anggotaId) {
        $stmt = $this->db->prepare("
            SELECT d.*, pg.kode_pengembalian, pg.keterlambatan_hari
            FROM {$this->table} d
            JOIN pengembalian pg ON d.pengembalian_id = pg.id
            JOIN peminjaman p ON pg.peminjaman_id = p.id
            WHERE p.anggota_id = :anggota_id
            ORDER BY d.id DESC
        ");
        $stmt->bindValue(':anggota_id', $anggotaId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatistics() {
        $stmt = $this->db->query("
            SELECT 
                SUM(jumlah_denda) as total_denda,
                SUM(CASE WHEN status_bayar = 'Belum Lunas' THEN jumlah_denda ELSE 0 END) as belum_lunas,
                SUM(CASE WHEN status_bayar = 'Lunas'       THEN jumlah_denda ELSE 0 END) as sudah_lunas,
                COUNT(CASE WHEN status_bayar = 'Belum Lunas' THEN 1 END) as jumlah_belum_lunas
            FROM {$this->table}
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
