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
    
    /**
     * Get all categories
     * @param array $filters - Optional filters (search, sort)
     * @return array
     */
    public function getAll($filters = []) {
        $query = "SELECT * FROM {$this->table} WHERE 1=1";
        
        // Search filter
        if (!empty($filters['search'])) {
            $query .= " AND (nama_kategori LIKE :search OR kode_kategori LIKE :search OR keterangan LIKE :search)";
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
     * Count total categories (for pagination)
     * @param array $filters
     * @return int
     */
    public function count($filters = []) {
        $query = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";
        
        if (!empty($filters['search'])) {
            $query .= " AND (nama_kategori LIKE :search OR kode_kategori LIKE :search OR keterangan LIKE :search)";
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
     * Get category by ID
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
     * Get category by code
     * @param string $kode
     * @return array|false
     */
    public function getByKode($kode) {
        $query = "SELECT * FROM {$this->table} WHERE kode_kategori = :kode";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':kode', $kode);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Generate new category code
     * @return string
     */
    public function generateKode() {
        $query = "SELECT kode_kategori FROM {$this->table} 
                  WHERE kode_kategori LIKE 'KT%' 
                  ORDER BY kode_kategori DESC LIMIT 1";
        
        $stmt = $this->db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Extract number from last code (e.g., KT010 -> 010)
            $lastNumber = (int)substr($result['kode_kategori'], 2);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return 'KT' . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    }
    
    /**
     * Create new category
     * @param array $data
     * @return bool|int - Returns last insert ID on success
     */
    public function create($data) {
        // Generate kode if not provided
        if (empty($data['kode_kategori'])) {
            $data['kode_kategori'] = $this->generateKode();
        }
        
        $query = "INSERT INTO {$this->table} 
                  (kode_kategori, nama_kategori, keterangan)
                  VALUES 
                  (:kode_kategori, :nama_kategori, :keterangan)";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->bindValue(':kode_kategori', $data['kode_kategori']);
        $stmt->bindValue(':nama_kategori', $data['nama_kategori']);
        $stmt->bindValue(':keterangan', $data['keterangan'] ?? null);
        
        if ($stmt->execute()) {
            return $this->db->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update category
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        $query = "UPDATE {$this->table} SET
                  nama_kategori = :nama_kategori,
                  keterangan = :keterangan,
                  updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':nama_kategori', $data['nama_kategori']);
        $stmt->bindValue(':keterangan', $data['keterangan'] ?? null);
        
        return $stmt->execute();
    }
    
    /**
     * Delete category
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        // Check if category is being used by books
        $checkQuery = "SELECT COUNT(*) as total FROM buku WHERE kategori_id = :id";
        $checkStmt = $this->db->prepare($checkQuery);
        $checkStmt->bindValue(':id', $id, PDO::PARAM_INT);
        $checkStmt->execute();
        $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            return false; // Cannot delete, category is being used
        }
        
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Check if category name already exists
     * @param string $nama
     * @param int $excludeId - ID to exclude from check (for update)
     * @return bool
     */
    public function isNamaExists($nama, $excludeId = null) {
        $query = "SELECT COUNT(*) as total FROM {$this->table} 
                  WHERE nama_kategori = :nama";
        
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
     * Get category with book count
     * @return array
     */
    public function getAllWithBookCount() {
        $query = "SELECT k.*, COUNT(b.id) as jumlah_buku
                  FROM {$this->table} k
                  LEFT JOIN buku b ON k.id = b.kategori_id
                  GROUP BY k.id
                  ORDER BY k.id DESC";
        
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get statistics
     * @return array
     */
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_kategori,
                    COUNT(DISTINCT b.id) as total_buku_berkategori
                  FROM {$this->table} k
                  LEFT JOIN buku b ON k.id = b.kategori_id";
        
        $stmt = $this->db->query($query);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
