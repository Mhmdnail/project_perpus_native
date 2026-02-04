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
    
    /**
     * Get all rak
     * @param array $filters - Optional filters (search, sort)
     * @return array
     */
    public function getAll($filters = []) {
        $query = "SELECT * FROM {$this->table} WHERE 1=1";
        
        // Search filter
        if (!empty($filters['search'])) {
            $query .= " AND (nama_rak LIKE :search OR kode_rak LIKE :search OR lokasi LIKE :search OR keterangan LIKE :search)";
        }
        
        // Sorting
        $sort = $filters['sort'] ?? 'id';
        $order = $filters['order'] ?? 'DESC';
        $query .= " ORDER BY {$sort} {$order}";
        
        // Pagination
        if (isset($filters['limit']) && isset($filters['offset'])) {
            $query .= " LIMIT :limit OFFSET :offset";
        }
        
        $stmt = $this->db->prepare($query);
        
        // Bind search parameter
        if (!empty($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            $stmt->bindValue(':search', $searchTerm);
        }
        
        // Bind pagination parameters
        if (isset($filters['limit']) && isset($filters['offset'])) {
            $stmt->bindValue(':limit', (int)$filters['limit'], PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$filters['offset'], PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Count total rak (for pagination)
     * @param array $filters
     * @return int
     */
    public function count($filters = []) {
        $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        
        if (!empty($filters['search'])) {
            $query .= " AND (nama_rak LIKE :search OR kode_rak LIKE :search OR lokasi LIKE :search OR keterangan LIKE :search)";
        }
        
        $stmt = $this->db->prepare($query);
        
        if (!empty($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            $stmt->bindValue(':search', $searchTerm);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total'];
    }
    
    /**
     * Get rak by ID
     * @param int $id
     * @return array|false
     */
    public function getById($id) {
        $query = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get rak by code
     * @param string $kode
     * @return array|false
     */
    public function getByKode($kode) {
        $query = "SELECT * FROM {$this->table} WHERE kode_rak = :kode";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':kode', $kode);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Generate new rak code
     * @return string
     */
    public function generateKode() {
        $query = "SELECT kode_rak FROM {$this->table} 
                  WHERE kode_rak LIKE 'R%' 
                  ORDER BY kode_rak DESC LIMIT 1";
        
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Extract number from last code (e.g., R010 -> 010)
            $lastNumber = (int)substr($result['kode_rak'], 1);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return 'R' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    }
    
    /**
     * Create new rak
     * @param array $data
     * @return bool|int - Returns last insert ID on success
     */
    public function create($data) {
        // Generate kode if not provided
        if (empty($data['kode_rak'])) {
            $data['kode_rak'] = $this->generateKode();
        }
        
        $query = "INSERT INTO {$this->table} 
                  (kode_rak, nama_rak, lokasi, kapasitas, keterangan)
                  VALUES 
                  (:kode_rak, :nama_rak, :lokasi, :kapasitas, :keterangan)";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->bindValue(':kode_rak', $data['kode_rak']);
        $stmt->bindValue(':nama_rak', $data['nama_rak']);
        $stmt->bindValue(':lokasi', $data['lokasi'] ?? null);
        $stmt->bindValue(':kapasitas', $data['kapasitas'] ?? 0, PDO::PARAM_INT);
        $stmt->bindValue(':keterangan', $data['keterangan'] ?? null);
        
        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update rak
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        $query = "UPDATE {$this->table} SET
                  nama_rak = :nama_rak,
                  lokasi = :lokasi,
                  kapasitas = :kapasitas,
                  keterangan = :keterangan,
                  updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':nama_rak', $data['nama_rak']);
        $stmt->bindValue(':lokasi', $data['lokasi'] ?? null);
        $stmt->bindValue(':kapasitas', $data['kapasitas'] ?? 0, PDO::PARAM_INT);
        $stmt->bindValue(':keterangan', $data['keterangan'] ?? null);
        
        return $stmt->execute();
    }
    
    /**
     * Delete rak
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        // Check if rak is being used by books
        $checkQuery = "SELECT COUNT(*) as total FROM buku WHERE rak_id = :id";
        $checkStmt = $this->db->prepare($checkQuery);
        $checkStmt->bindValue(':id', $id, PDO::PARAM_INT);
        $checkStmt->execute();
        $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            return false; // Cannot delete, rak is being used
        }
        
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Check if rak name already exists
     * @param string $nama
     * @param int $excludeId - ID to exclude from check (for update)
     * @return bool
     */
    public function isNamaExists($nama, $excludeId = null) {
        $query = "SELECT COUNT(*) as total FROM {$this->table} 
                  WHERE nama_rak = :nama";
        
        if ($excludeId) {
            $query .= " AND id != :id";
        }
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':nama', $nama);
        
        if ($excludeId) {
            $stmt->bindValue(':id', $excludeId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['total'] > 0;
    }
    
    /**
     * Get rak with book count
     * @return array
     */
    public function getAllWithBookCount() {
        $query = "SELECT r.*, 
                  r.terisi as jumlah_buku_actual,
                  COUNT(b.id) as jumlah_buku_count,
                  (r.kapasitas - r.terisi) as sisa_kapasitas,
                  ROUND((r.terisi / r.kapasitas * 100), 2) as persentase_terisi
                  FROM {$this->table} r
                  LEFT JOIN buku b ON r.id = b.rak_id
                  GROUP BY r.id
                  ORDER BY r.id DESC";
        
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get statistics
     * @return array
     */
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_rak,
                    SUM(kapasitas) as total_kapasitas,
                    SUM(terisi) as total_terisi,
                    SUM(kapasitas - terisi) as total_tersedia,
                    ROUND(AVG(terisi / kapasitas * 100), 2) as rata_rata_pengisian
                  FROM {$this->table}";
        
        $stmt = $this->db->query($query);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get rak with low capacity (almost full)
     * @param int $threshold - Percentage threshold (default 80%)
     * @return array
     */
    public function getLowCapacity($threshold = 80) {
        $query = "SELECT *,
                  ROUND((terisi / kapasitas * 100), 2) as persentase_terisi
                  FROM {$this->table}
                  WHERE (terisi / kapasitas * 100) >= :threshold
                  ORDER BY persentase_terisi DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':threshold', $threshold, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Update terisi count (called by trigger usually, but can be manual)
     * @param int $rakId
     * @return bool
     */
    public function updateTerisiCount($rakId) {
        $query = "UPDATE {$this->table} r
                  SET terisi = (
                      SELECT COUNT(*) FROM buku WHERE rak_id = :rak_id
                  )
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':rak_id', $rakId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $rakId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
}
