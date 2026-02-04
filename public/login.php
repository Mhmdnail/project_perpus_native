<?php
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Session::start();

// Redirect if already logged in
if (Session::isLoggedIn()) {
    $role = Session::getUserRole();
    if ($role === 'admin' || $role === 'petugas') {
        redirect('admin/dashboard.php');
    } else {
        redirect('anggota/dashboard.php');
    }
}

// Handle login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (Auth::login($username, $password)) {
        $role = Session::getUserRole();
        if ($role === 'admin' || $role === 'petugas') {
            redirect('admin/dashboard.php');
        } else {
            redirect('anggota/dashboard.php');
        }
    } else {
        $error = 'Username atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Perpustakaan Digital</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Left Side - Branding -->
            <div class="login-side">
                <div class="login-logo">
                    <i class="fas fa-book-open"></i>
                </div>
                <h2>Perpustakaan Digital</h2>
                <p>Sistem Manajemen Perpustakaan Modern & Terintegrasi</p>
            </div>
            
            <!-- Right Side - Login Form -->
            <div class="login-form-wrapper">
                <div class="login-form-header">
                    <h3>Selamat Datang!</h3>
                    <p>Silakan login untuk melanjutkan</p>
                </div>
                
                <?php if ($error): ?>
                <div class="alert alert-danger" style="padding: 0.75rem; margin-bottom: 1rem; background: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 6px; font-size: 0.9rem;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-input" placeholder="Masukkan username" required autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="Masukkan password" required>
                    </div>
                    
                    <div class="form-checkbox">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Ingat Saya</label>
                        <a href="#" class="forgot-password">Lupa Password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color); text-align: center;">
                    <p style="font-size: 0.85rem; color: var(--gray); margin-bottom: 1rem;">
                        Demo Login Credentials:
                    </p>
                    <div style="display: grid; gap: 0.5rem; font-size: 0.8rem; color: var(--gray);">
                        <div><strong>Admin:</strong> admin / admin123</div>
                        <div><strong>Petugas:</strong> petugas / petugas123</div>
                        <div><strong>Anggota:</strong> anggota / anggota123</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // CRITICAL FIX: Reset overflow on login page load
    // This prevents stuck overflow from previous session
    document.addEventListener('DOMContentLoaded', function() {
        // Force reset body overflow
        document.body.style.overflow = 'auto';
        document.body.style.overflowX = 'hidden';
        document.body.style.overflowY = 'auto';
        
        // Remove any lingering modal attributes
        document.body.removeAttribute('data-modal-open');
        
        // Hide any modal backdrops
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            modal.style.display = 'none';
        });
        
        console.log('✅ Login page - Overflow reset');
    });
    
    // Additional safety check after small delay
    setTimeout(function() {
        if (document.body.style.overflow !== 'auto') {
            document.body.style.overflow = 'auto';
            console.log('✅ Delayed overflow reset applied');
        }
    }, 100);
    </script>
</body>
</html>
