<?php
/**
 * Session Management
 * Mengelola session untuk authentication
 */

class Session {
    
    public static function start() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    public static function get($key) {
        self::start();
        return isset($_SESSION[$key]) ? $_SESSION[$key] : null;
    }
    
    public static function destroy() {
        self::start();
        session_destroy();
    }
    
    public static function isLoggedIn() {
        self::start();
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }
    
    public static function getUserRole() {
        return self::get('role');
    }
    
    public static function getUserId() {
        return self::get('user_id');
    }
    
    public static function getUserName() {
        return self::get('user_name');
    }
}
