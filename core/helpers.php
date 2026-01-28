<?php
/**
 * Helper Functions
 * Fungsi-fungsi utility untuk kebutuhan umum
 */

// Load config if not already loaded
if (!defined('PUBLIC_URL')) {
    require_once __DIR__ . '/../config/config.php';
}

function base_url($path = '') {
    return PUBLIC_URL . '/' . ltrim($path, '/');
}

function asset($path) {
    return PUBLIC_URL . '/' . ltrim($path, '/');
}

function redirect($url) {
    // If already absolute URL, use as is
    if (strpos($url, 'http') === 0) {
        header('Location: ' . $url);
        exit;
    }
    
    // If starts with /, it's absolute path from root
    if (strpos($url, '/') === 0) {
        header('Location: ' . $url);
        exit;
    }
    
    // Otherwise it's relative - add PUBLIC_URL
    $redirectUrl = rtrim(PUBLIC_URL, '/') . '/' . ltrim($url, '/');
    header('Location: ' . $redirectUrl);
    exit;
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($tanggal) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $split = explode('-', $tanggal);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

function generateKode($prefix, $number) {
    return $prefix . str_pad($number, 5, '0', STR_PAD_LEFT);
}
