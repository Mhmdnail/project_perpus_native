<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/helpers.php';
Session::start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - Perpustakaan Digital</title>
    <link rel="stylesheet" href="<?= PUBLIC_URL ?>/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; background: var(--bg-light); }
        .error-box { text-align: center; padding: 3rem 2rem; background: white; border-radius: 16px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); max-width: 420px; width: 90%; }
        .error-icon { font-size: 4rem; color: var(--danger); margin-bottom: 1rem; }
        .error-code { font-size: 5rem; font-weight: 700; color: var(--danger); line-height: 1; margin-bottom: 0.5rem; }
        .error-title { font-size: 1.4rem; font-weight: 600; color: var(--dark); margin-bottom: 0.75rem; }
        .error-desc { color: var(--gray); font-size: 0.95rem; margin-bottom: 2rem; line-height: 1.6; }
    </style>
</head>
<body>
    <div class="error-box">
        <div class="error-icon"><i class="fas fa-lock"></i></div>
        <div class="error-code">403</div>
        <div class="error-title">Akses Ditolak</div>
        <div class="error-desc">
            Kamu tidak memiliki izin untuk mengakses halaman ini.<br>
            Silakan login dengan akun yang sesuai.
        </div>

        <?php if (Session::isLoggedIn()): ?>
            <?php $role = Session::getUserRole(); ?>
            <?php
                if ($role === 'anggota') {
                    $dashUrl = PUBLIC_URL . '/anggota/dashboard.php';
                } else {
                    $dashUrl = PUBLIC_URL . '/admin/dashboard.php';
                }
            ?>
            <a href="<?= $dashUrl ?>" class="btn btn-primary" style="margin-right: 0.5rem;">
                <i class="fas fa-home"></i> Kembali ke Dashboard
            </a>
            <a href="<?= PUBLIC_URL ?>/logout.php" class="btn btn-secondary" style="margin-top: 0.75rem; display: inline-block;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        <?php else: ?>
            <a href="<?= PUBLIC_URL ?>/login.php" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        <?php endif; ?>

        <?php if (Session::isLoggedIn()): ?>
        <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #eee; font-size: 0.8rem; color: var(--gray);">
            Login sebagai: <strong><?= Session::getUserName() ?></strong>
            (<?= Session::getUserRole() ?>)
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
