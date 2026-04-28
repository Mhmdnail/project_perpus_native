<?php
/**
 * UserModel
 * Model untuk mengelola data user (admin, petugas, anggota)
 */

require_once __DIR__ . '/../config/database.php';

class UserModel {
    private $db;
    private $table = 'users';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    public function getAll($filters = []) {
        $query = "
            SELECT u.*, r.kode_role as role, r.nama_role
            FROM {$this->table} u
            JOIN roles r ON u.role_id = r.id
            WHERE 1=1
        ";
        if (!empty($filters['role_id'])) {
            $query .= " AND u.role_id = :role_id";
        }
        if (!empty($filters['search'])) {
            $query .= " AND (u.username LIKE :search OR u.nama LIKE :search OR u.email LIKE :search)";
        }
        if (isset($filters['is_active'])) {
            $query .= " AND u.is_active = :is_active";
        }
        $query .= " ORDER BY u.id DESC";

        $stmt = $this->db->prepare($query);
        if (!empty($filters['role_id']))  $stmt->bindValue(':role_id',   $filters['role_id']);
        if (!empty($filters['search']))   $stmt->bindValue(':search',    '%' . $filters['search'] . '%');
        if (isset($filters['is_active'])) $stmt->bindValue(':is_active', $filters['is_active']);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT u.*, r.kode_role as role, r.nama_role
            FROM {$this->table} u
            JOIN roles r ON u.role_id = r.id
            WHERE u.id = :id
        ");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByUsername($username) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE username = :username");
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (kode_user, username, password, nama, email, role_id, is_active)
            VALUES (:kode_user, :username, :password, :nama, :email, :role_id, 1)
        ");
        $stmt->bindValue(':kode_user', $data['kode_user']);
        $stmt->bindValue(':username',  $data['username']);
        $stmt->bindValue(':password',  password_hash($data['password'], PASSWORD_DEFAULT));
        $stmt->bindValue(':nama',      $data['nama']);
        $stmt->bindValue(':email',     $data['email'] ?? null);
        $stmt->bindValue(':role_id',   $data['role_id']);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $query = "
            UPDATE {$this->table} SET
                nama      = :nama,
                email     = :email,
                role_id   = :role_id,
                is_active = :is_active
        ";
        if (!empty($data['password'])) {
            $query .= ", password = :password";
        }
        $query .= " WHERE id = :id";

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id',        $id);
        $stmt->bindValue(':nama',      $data['nama']);
        $stmt->bindValue(':email',     $data['email'] ?? null);
        $stmt->bindValue(':role_id',   $data['role_id']);
        $stmt->bindValue(':is_active', $data['is_active'] ?? 1);
        if (!empty($data['password'])) {
            $stmt->bindValue(':password', password_hash($data['password'], PASSWORD_DEFAULT));
        }
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET is_active = 0 WHERE id = :id");
        $stmt->bindValue(':id', $id);
        return $stmt->execute();
    }

    public function generateKode() {
        $stmt = $this->db->query("
            SELECT kode_user FROM {$this->table} ORDER BY id DESC LIMIT 1
        ");
        $last = $stmt->fetchColumn();
        if (!$last) return 'USR001';
        $num = (int) substr($last, 3) + 1;
        return 'USR' . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function getAllRoles() {
        $stmt = $this->db->query("SELECT * FROM roles ORDER BY level ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isUsernameExists($username, $excludeId = null) {
        $query = "SELECT COUNT(*) FROM {$this->table} WHERE username = :username";
        if ($excludeId) $query .= " AND id != :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':username', $username);
        if ($excludeId) $stmt->bindValue(':id', $excludeId);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }
}
