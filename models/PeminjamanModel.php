<?php
/**
 * PeminjamanModel
 * Model untuk mengelola transaksi peminjaman buku
 */

require_once __DIR__ . '/../config/database.php';

class PeminjamanModel {
    private $db;
    private $table = 'peminjaman';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll($filters = []) {
        $query = "
            SELECT p.*, 
                   a.nama as nama_anggota, a.no_anggota,
                   u.nama as nama_petugas,
                   GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku,
                   COUNT(dp.id) as jumlah_buku,
                   DATEDIFF(CURDATE(), p.tanggal_kembali) as hari_terlambat
            FROM {$this->table} p
            JOIN anggota a ON p.anggota_id = a.id
            LEFT JOIN users u ON p.petugas_pinjam_id = u.id
            LEFT JOIN detail_peminjaman dp ON p.id = dp.peminjaman_id
            LEFT JOIN buku b ON dp.buku_id = b.id
            WHERE 1=1
        ";
        if (!empty($filters['status'])) {
            $query .= " AND p.status = :status";
        }
        if (!empty($filters['search'])) {
            $query .= " AND (a.nama LIKE :search OR a.no_anggota LIKE :search OR p.kode_peminjaman LIKE :search)";
        }
        if (!empty($filters['anggota_id'])) {
            $query .= " AND p.anggota_id = :anggota_id";
        }
        if (!empty($filters['tanggal_dari'])) {
            $query .= " AND p.tanggal_pinjam >= :tanggal_dari";
        }
        if (!empty($filters['tanggal_sampai'])) {
            $query .= " AND p.tanggal_pinjam <= :tanggal_sampai";
        }
        $query .= " GROUP BY p.id ORDER BY p.id DESC";

        $stmt = $this->db->prepare($query);
        if (!empty($filters['status']))        $stmt->bindValue(':status',        $filters['status']);
        if (!empty($filters['search']))        $stmt->bindValue(':search',        '%' . $filters['search'] . '%');
        if (!empty($filters['anggota_id']))    $stmt->bindValue(':anggota_id',    $filters['anggota_id']);
        if (!empty($filters['tanggal_dari']))  $stmt->bindValue(':tanggal_dari',  $filters['tanggal_dari']);
        if (!empty($filters['tanggal_sampai']))$stmt->bindValue(':tanggal_sampai',$filters['tanggal_sampai']);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT p.*, 
                   a.nama as nama_anggota, a.no_anggota, a.no_hp,
                   u.nama as nama_petugas
            FROM {$this->table} p
            JOIN anggota a ON p.anggota_id = a.id
            LEFT JOIN users u ON p.petugas_pinjam_id = u.id
            WHERE p.id = :id
        ");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getDetailByPeminjamanId($peminjamanId) {
        $stmt = $this->db->prepare("
            SELECT dp.*, b.judul, b.kode_buku, b.pengarang, b.cover
            FROM detail_peminjaman dp
            JOIN buku b ON dp.buku_id = b.id
            WHERE dp.peminjaman_id = :id
        ");
        $stmt->bindValue(':id', $peminjamanId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data, $bukuIds = []) {
        try {
            $this->db->beginTransaction();

            // Insert peminjaman
            $stmt = $this->db->prepare("
                INSERT INTO {$this->table} 
                    (kode_peminjaman, anggota_id, petugas_pinjam_id, tanggal_pinjam, tanggal_kembali, status, keterangan)
                VALUES 
                    (:kode, :anggota_id, :petugas_id, :tgl_pinjam, :tgl_kembali, 'Dipinjam', :keterangan)
            ");
            $stmt->bindValue(':kode',        $data['kode_peminjaman']);
            $stmt->bindValue(':anggota_id',  $data['anggota_id']);
            $stmt->bindValue(':petugas_id',  $data['petugas_id']);
            $stmt->bindValue(':tgl_pinjam',  $data['tanggal_pinjam']);
            $stmt->bindValue(':tgl_kembali', $data['tanggal_kembali']);
            $stmt->bindValue(':keterangan',  $data['keterangan'] ?? null);
            $stmt->execute();

            $peminjamanId = $this->db->lastInsertId();

            // Insert detail untuk setiap buku
            foreach ($bukuIds as $i => $bukuId) {
                $kodeDetail = 'DTL' . str_pad($peminjamanId, 3, '0', STR_PAD_LEFT) . str_pad($i+1, 2, '0', STR_PAD_LEFT);
                $stmtDetail = $this->db->prepare("
                    INSERT INTO detail_peminjaman (kode_detail, peminjaman_id, buku_id, kondisi_pinjam, flag_status)
                    VALUES (:kode_detail, :peminjaman_id, :buku_id, 'Baik', 0)
                ");
                $stmtDetail->bindValue(':kode_detail',   $kodeDetail);
                $stmtDetail->bindValue(':peminjaman_id', $peminjamanId);
                $stmtDetail->bindValue(':buku_id',       $bukuId);
                $stmtDetail->execute();

                // Kurangi stok tersedia
                $this->db->prepare("
                    UPDATE buku SET jumlah_tersedia = jumlah_tersedia - 1 WHERE id = :id AND jumlah_tersedia > 0
                ")->execute([':id' => $bukuId]);
            }

            $this->db->commit();
            return $peminjamanId;

        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function updateStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET status = :status WHERE id = :id");
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $id);
        return $stmt->execute();
    }

    public function generateKode() {
        $stmt = $this->db->query("SELECT kode_peminjaman FROM {$this->table} ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        if (!$last) return 'PJ00001';
        $num = (int) substr($last, 2) + 1;
        return 'PJ' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function autoUpdateTerlambat() {
        return $this->db->exec("
            UPDATE {$this->table} SET status = 'Terlambat'
            WHERE status = 'Dipinjam' AND tanggal_kembali < CURDATE()
        ");
    }

    public function getStatistics() {
        $this->autoUpdateTerlambat();
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Dipinjam'    THEN 1 ELSE 0 END) as dipinjam,
                SUM(CASE WHEN status = 'Terlambat'   THEN 1 ELSE 0 END) as terlambat,
                SUM(CASE WHEN status = 'Dikembalikan'THEN 1 ELSE 0 END) as dikembalikan,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as hari_ini
            FROM {$this->table}
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
