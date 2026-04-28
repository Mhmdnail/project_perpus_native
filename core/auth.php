<?php
/**
 * Authentication Helper
 * Menangani proses login menggunakan database
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../config/database.php';

class Auth {

    private static function getConnection() {
        $database = new Database();
        return $database->connect();
    }

    /**
     * Login menggunakan username & password dari database
     */
    public static function login($username, $password) {
        $conn = self::getConnection();

        if (!$conn) {
            return false;
        }

        // Ambil user berdasarkan username yang aktif
        $stmt = $conn->prepare("
            SELECT u.id, u.username, u.password, u.nama, u.email, u.is_active,
                   r.kode_role as role
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.username = :username
              AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verifikasi password
        if ($user && password_verify($password, $user['password'])) {
            // Simpan data user ke session
            Session::set('user_id',   $user['id']);
            Session::set('username',  $user['username']);
            Session::set('user_name', $user['nama']);
            Session::set('role',      strtolower($user['role']));
            Session::set('email',     $user['email']);

            // Update last_login
            $update = $conn->prepare("
                UPDATE users SET last_login = NOW() WHERE id = :id
            ");
            $update->bindValue(':id', $user['id']);
            $update->execute();

            return true;
        }

        return false;
    }

    /**
     * Logout - hapus session
     */
    public static function logout() {
        Session::destroy();
        header('Location: /login.php');
        exit;
    }

    /**
     * Cek apakah sudah login, redirect ke login jika belum
     */
    public static function check() {
        Session::start();
        if (!Session::isLoggedIn()) {
            redirect('login.php');
        }
    }

    /**
     * Cek role user, redirect jika tidak diizinkan
     */
    public static function checkRole($allowedRoles = []) {
        self::check();

        $userRole = Session::getUserRole();
        if (!in_array($userRole, $allowedRoles)) {
            redirect('unauthorized.php');
        }
    }

    /**
     * Ambil data user yang sedang login dari database
     */
    public static function getCurrentUser() {
        $userId = Session::getUserId();
        if (!$userId) return null;

        $conn = self::getConnection();
        $stmt = $conn->prepare("
            SELECT u.id, u.username, u.nama, u.email, u.last_login,
                   r.kode_role as role, r.nama_role
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.id = :id
        ");
        $stmt->bindValue(':id', $userId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
