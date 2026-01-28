<?php
/**
 * BukuModel
 * Model untuk mengelola data buku
 */

require_once __DIR__ . '/../config/database.php';

class BukuModel {
    private $db;
    private $table = 'buku';
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }
    
    /**
     * Get all books
     * @param array $filters - Optional filters
     * @return array
     */
    public function getAll($filters = []) {
        $query = "SELECT b.*, k.nama_kategori, r.nama_rak, r.lokasi 
                  FROM {$this->table} b
                  LEFT JOIN kategori k ON b.kategori_id = k.id
                  LEFT JOIN rak r ON b.rak_id = r.id
                  WHERE 1=1";
        
        // Apply filters
        if (!empty($filters['kategori_id'])) {
            $query .= " AND b.kategori_id = :kategori_id";
        }
        
        if (!empty($filters['search'])) {
            $query .= " AND (b.judul LIKE :search 
                       OR b.pengarang LIKE :search 
                       OR b.kode_buku LIKE :search)";
        }
        
        if (isset($filters['status'])) {
            if ($filters['status'] === 'tersedia') {
                $query .= " AND b.jumlah_tersedia > 0";
            } elseif ($filters['status'] === 'habis') {
                $query .= " AND b.jumlah_tersedia = 0";
            }
        }
        
        $query .= " ORDER BY b.id DESC";
        
        $stmt = $this->db->prepare($query);
        
        // Bind parameters
        if (!empty($filters['kategori_id'])) {
            $stmt->bindValue(':kategori_id', $filters['kategori_id']);
        }
        
        if (!empty($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            $stmt->bindValue(':search', $searchTerm);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get book by ID
     * @param int $id
     * @return array|false
     */
    public function getById($id) {
        $query = "SELECT b.*, k.nama_kategori, r.nama_rak, r.lokasi, r.kode_rak
                  FROM {$this->table} b
                  LEFT JOIN kategori k ON b.kategori_id = k.id
                  LEFT JOIN rak r ON b.rak_id = r.id
                  WHERE b.id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get book by code
     * @param string $kode
     * @return array|false
     */
    public function getByKode($kode) {
        $query = "SELECT * FROM {$this->table} WHERE kode_buku = :kode";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':kode', $kode);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create new book
     * @param array $data
     * @return bool
     */
    public function create($data) {
        $query = "INSERT INTO {$this->table} 
                  (kode_buku, judul, pengarang, penerbit, tahun_terbit, isbn, 
                   kategori_id, rak_id, jumlah_stok, jumlah_tersedia, cover, sinopsis)
                  VALUES 
                  (:kode_buku, :judul, :pengarang, :penerbit, :tahun_terbit, :isbn,
                   :kategori_id, :rak_id, :jumlah_stok, :jumlah_tersedia, :cover, :sinopsis)";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->bindValue(':kode_buku', $data['kode_buku']);
        $stmt->bindValue(':judul', $data['judul']);
        $stmt->bindValue(':pengarang', $data['pengarang']);
        $stmt->bindValue(':penerbit', $data['penerbit']);
        $stmt->bindValue(':tahun_terbit', $data['tahun_terbit']);
        $stmt->bindValue(':isbn', $data['isbn']);
        $stmt->bindValue(':kategori_id', $data['kategori_id']);
        $stmt->bindValue(':rak_id', $data['rak_id']);
        $stmt->bindValue(':jumlah_stok', $data['jumlah_stok']);
        $stmt->bindValue(':jumlah_tersedia', $data['jumlah_tersedia']);
        $stmt->bindValue(':cover', $data['cover']);
        $stmt->bindValue(':sinopsis', $data['sinopsis']);
        
        return $stmt->execute();
    }
    
    /**
     * Update book
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function update($id, $data) {
        $query = "UPDATE {$this->table} SET
                  judul = :judul,
                  pengarang = :pengarang,
                  penerbit = :penerbit,
                  tahun_terbit = :tahun_terbit,
                  isbn = :isbn,
                  kategori_id = :kategori_id,
                  rak_id = :rak_id,
                  jumlah_stok = :jumlah_stok,
                  sinopsis = :sinopsis";
        
        if (isset($data['cover'])) {
            $query .= ", cover = :cover";
        }
        
        $query .= " WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        
        $stmt->bindValue(':id', $id);
        $stmt->bindValue(':judul', $data['judul']);
        $stmt->bindValue(':pengarang', $data['pengarang']);
        $stmt->bindValue(':penerbit', $data['penerbit']);
        $stmt->bindValue(':tahun_terbit', $data['tahun_terbit']);
        $stmt->bindValue(':isbn', $data['isbn']);
        $stmt->bindValue(':kategori_id', $data['kategori_id']);
        $stmt->bindValue(':rak_id', $data['rak_id']);
        $stmt->bindValue(':jumlah_stok', $data['jumlah_stok']);
        $stmt->bindValue(':sinopsis', $data['sinopsis']);
        
        if (isset($data['cover'])) {
            $stmt->bindValue(':cover', $data['cover']);
        }
        
        return $stmt->execute();
    }
    
    /**
     * Delete book
     * @param int $id
     * @return bool
     */
    public function delete($id) {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id);
        
        return $stmt->execute();
    }
    
    /**
     * Update stock availability
     * @param int $id
     * @param string $action - 'increase' or 'decrease'
     * @return bool
     */
    public function updateStockAvailability($id, $action = 'decrease') {
        $operator = ($action === 'increase') ? '+' : '-';
        
        $query = "UPDATE {$this->table} 
                  SET jumlah_tersedia = jumlah_tersedia {$operator} 1
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id);
        
        return $stmt->execute();
    }
    
    /**
     * Get statistics
     * @return array
     */
    public function getStatistics() {
        $query = "SELECT 
                    COUNT(*) as total_buku,
                    SUM(jumlah_stok) as total_stok,
                    SUM(jumlah_tersedia) as total_tersedia,
                    SUM(jumlah_stok - jumlah_tersedia) as sedang_dipinjam
                  FROM {$this->table}";
        
        $stmt = $this->db->query($query);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get popular books
     * @param int $limit
     * @return array
     */
    public function getPopularBooks($limit = 10) {
        $query = "SELECT * FROM view_buku_populer LIMIT :limit";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
