<?php
/**
 * Authentication Helper
 * Menangani proses login dan validasi akses
 */

require_once __DIR__ . '/session.php';

class Auth {
    
    // Dummy users untuk demo (akan diganti dengan database)
    private static $users = [
        [
            'id' => 1,
            'username' => 'admin',
            'password' => 'admin123', // Plain text untuk demo, production gunakan password_hash()
            'name' => 'Administrator',
            'role' => 'admin'
        ],
        [
            'id' => 2,
            'username' => 'petugas',
            'password' => 'petugas123',
            'name' => 'Petugas Perpustakaan',
            'role' => 'petugas'
        ],
        [
            'id' => 3,
            'username' => 'anggota',
            'password' => 'anggota123',
            'name' => 'Budi Santoso',
            'role' => 'anggota'
        ]
    ];
    
    public static function login($username, $password) {
        foreach (self::$users as $user) {
            if ($user['username'] === $username && $user['password'] === $password) {
                Session::set('user_id', $user['id']);
                Session::set('username', $user['username']);
                Session::set('user_name', $user['name']);
                Session::set('role', $user['role']);
                return true;
            }
        }
        return false;
    }
    
    public static function logout() {
        Session::destroy();
        header('Location: /login.php');
        exit;
    }
    
    public static function check() {
        if (!Session::isLoggedIn()) {
            header('Location: /login.php');
            exit;
        }
    }
    
    public static function checkRole($allowedRoles = []) {
        self::check();
        
        $userRole = Session::getUserRole();
        if (!in_array($userRole, $allowedRoles)) {
            header('Location: /unauthorized.php');
            exit;
        }
    }
}
