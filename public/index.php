<?php
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/helpers.php';

Session::start();

// Redirect ke dashboard jika sudah login
if (Session::isLoggedIn()) {
    $role = Session::getUserRole();
    if ($role === 'admin' || $role === 'petugas') {
        redirect('admin/dashboard.php');
    } else {
        redirect('anggota/dashboard.php');
    }
} else {
    // Redirect ke login jika belum login
    redirect('login.php');
}
