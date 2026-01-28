<?php
/**
 * Application Configuration
 * Konfigurasi umum aplikasi
 */

// MANUAL OVERRIDE (uncomment jika auto-detect tidak bekerja)
// define('BASE_URL', 'http://localhost/project_perpus_native');
// define('PUBLIC_URL', BASE_URL . '/public');

// Detect base URL automatically (jika manual override tidak di-set)
if (!defined('BASE_URL')) {
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];

// Get the directory name from the script path
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));

// Normalize path - remove /public/admin, /public/anggota, or just /admin, /anggota
$scriptDir = preg_replace('#/public/(admin|anggota).*#', '/public', $scriptDir);
$scriptDir = preg_replace('#/(admin|anggota).*#', '', $scriptDir);

// If already ends with /public, use as is. Otherwise add /public
if (substr($scriptDir, -7) === '/public') {
    define('PUBLIC_URL', $protocol . $host . $scriptDir);
    $baseDir = dirname($scriptDir);
    define('BASE_URL', $protocol . $host . $baseDir);
} else {
    define('BASE_URL', $protocol . $host . $scriptDir);
    define('PUBLIC_URL', BASE_URL . '/public');
}
}

// Application settings
define('APP_NAME', 'Perpustakaan Digital');
define('APP_VERSION', '1.0.0');

// File upload settings
define('UPLOAD_PATH', __DIR__ . '/../public/img/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Denda settings
define('DENDA_PER_HARI', 1000);
define('MAX_PEMINJAMAN', 3);
define('LAMA_PEMINJAMAN_HARI', 14);
