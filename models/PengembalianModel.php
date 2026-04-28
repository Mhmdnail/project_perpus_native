<?php
/**
 * PengembalianModel
 * Model untuk mengelola transaksi pengembalian buku + denda
 */

require_once __DIR__ . '/../config/database.php';

class PengembalianModel {
    private $db;
    private $table = 'pengembalian';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll($filters = []) {
        $query = "
            SELECT pg.*, 
                   p.kode_peminjaman, p.tanggal_pinjam, p.tanggal_kembali,
                   a.nama as nama_anggota, a.no_anggota,
                   u.nama as nama_petugas,
                   d.jumlah_denda, d.status_bayar
            FROM {$this->table} pg
            JOIN peminjaman p ON pg.peminjaman_id = p.id
            JOIN anggota a ON p.anggota_id = a.id
            LEFT JOIN users u ON pg.petugas_id = u.id
            LEFT JOIN denda d ON pg.id = d.pengembalian_id
            WHERE 1=1
        ";
        if (!empty($filters['search'])) {
            $query .= " AND (a.nama LIKE :search OR p.kode_peminjaman LIKE :search OR pg.kode_pengembalian LIKE :search)";
        }
        if (!empty($filters['tanggal_dari'])) {
            $query .= " AND pg.tanggal_pengembalian >= :tanggal_dari";
        }
        if (!empty($filters['tanggal_sampai'])) {
            $query .= " AND pg.tanggal_pengembalian <= :tanggal_sampai";
        }
        $query .= " ORDER BY pg.id DESC";

        $stmt = $this->db->prepare($query);
        if (!empty($filters['search']))         $stmt->bindValue(':search',         '%' . $filters['search'] . '%');
        if (!empty($filters['tanggal_dari']))   $stmt->bindValue(':tanggal_dari',   $filters['tanggal_dari']);
        if (!empty($filters['tanggal_sampai'])) $stmt->bindValue(':tanggal_sampai', $filters['tanggal_sampai']);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT pg.*, p.kode_peminjaman, p.tanggal_pinjam, p.tanggal_kembali,
                   a.nama as nama_anggota, a.no_anggota, a.no_hp,
                   d.jumlah_denda, d.status_bayar, d.id as denda_id
            FROM {$this->table} pg
            JOIN peminjaman p ON pg.peminjaman_id = p.id
            JOIN anggota a ON p.anggota_id = a.id
            LEFT JOIN denda d ON pg.id = d.pengembalian_id
            WHERE pg.id = :id
        ");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Proses pengembalian buku (dengan atau tanpa denda)
     */
    public function proses($data) {
        try {
            $this->db->beginTransaction();

            $dendaPerHari = defined('DENDA_PER_HARI') ? DENDA_PER_HARI : 1000;
            $tglKembaliSeharusnya = $data['tanggal_kembali_seharusnya'];
            $tglDikembalikan      = $data['tanggal_pengembalian'];

            $keterlambatan = max(0, (int) ((strtotime($tglDikembalikan) - strtotime($tglKembaliSeharusnya)) / 86400));
            $totalDenda    = $keterlambatan * $dendaPerHari;

            // Insert pengembalian
            $kode = $this->generateKode();
            $stmt = $this->db->prepare("
                INSERT INTO {$this->table} 
                    (kode_pengembalian, peminjaman_id, petugas_id, tanggal_pengembalian, 
                     keterlambatan_hari, denda_per_hari, total_denda, keterangan)
                VALUES (:kode, :peminjaman_id, :petugas_id, :tgl, :terlambat, :denda_per_hari, :total_denda, :ket)
            ");
            $stmt->bindValue(':kode',          $kode);
            $stmt->bindValue(':peminjaman_id', $data['peminjaman_id']);
            $stmt->bindValue(':petugas_id',    $data['petugas_id']);
            $stmt->bindValue(':tgl',           $tglDikembalikan);
            $stmt->bindValue(':terlambat',     $keterlambatan);
            $stmt->bindValue(':denda_per_hari',$dendaPerHari);
            $stmt->bindValue(':total_denda',   $totalDenda);
            $stmt->bindValue(':ket',           $data['keterangan'] ?? null);
            $stmt->execute();

            $pengembalianId = $this->db->lastInsertId();

            // Update kondisi buku yang dikembalikan
            if (!empty($data['kondisi_kembali'])) {
                foreach ($data['kondisi_kembali'] as $detailId => $kondisi) {
                    $this->db->prepare("
                        UPDATE detail_peminjaman SET kondisi_kembali = :kondisi, flag_status = 1 WHERE id = :id
                    ")->execute([':kondisi' => $kondisi, ':id' => $detailId]);
                }
            }

            // Update stok buku tersedia
            $this->db->prepare("
                UPDATE buku b
                JOIN detail_peminjaman dp ON b.id = dp.buku_id
                SET b.jumlah_tersedia = b.jumlah_tersedia + 1
                WHERE dp.peminjaman_id = :id
            ")->execute([':id' => $data['peminjaman_id']]);

            // Update status peminjaman
            $this->db->prepare("
                UPDATE peminjaman SET status = 'Dikembalikan', tanggal_dikembalikan = :tgl WHERE id = :id
            ")->execute([':tgl' => $tglDikembalikan, ':id' => $data['peminjaman_id']]);

            // Buat record denda jika ada keterlambatan
            if ($totalDenda > 0) {
                $kodeDenda = 'DND' . str_pad($pengembalianId, 5, '0', STR_PAD_LEFT);
                $this->db->prepare("
                    INSERT INTO denda (kode_denda, pengembalian_id, jumlah_denda, status_bayar, petugas_id)
                    VALUES (:kode, :pengembalian_id, :jumlah, 'Belum Lunas', :petugas_id)
                ")->execute([
                    ':kode'           => $kodeDenda,
                    ':pengembalian_id'=> $pengembalianId,
                    ':jumlah'         => $totalDenda,
                    ':petugas_id'     => $data['petugas_id'],
                ]);
            }

            $this->db->commit();
            return [
                'success'        => true,
                'pengembalian_id'=> $pengembalianId,
                'keterlambatan'  => $keterlambatan,
                'total_denda'    => $totalDenda,
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function generateKode() {
        $stmt = $this->db->query("SELECT kode_pengembalian FROM {$this->table} ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();
        if (!$last) return 'PG00001';
        $num = (int) substr($last, 2) + 1;
        return 'PG' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function getStatistics() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_pengembalian,
                SUM(total_denda) as total_denda_terkumpul,
                SUM(CASE WHEN DATE(tanggal_pengembalian) = CURDATE() THEN 1 ELSE 0 END) as hari_ini
            FROM {$this->table}
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
