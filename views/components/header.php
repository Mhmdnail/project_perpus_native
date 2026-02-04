<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Dashboard' ?> - Perpustakaan Digital</title>
    <link rel="stylesheet" href="<?= base_url('css/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="sidebar-title">
                    <h3>Perpustakaan</h3>
                    <p>Digital Library</p>
                </div>
            </div>
            
            <nav class="sidebar-menu">
                <?php if ($userRole === 'admin' || $userRole === 'petugas'): ?>
                <!-- Admin & Petugas Menu -->
                <div class="menu-section">
                    <div class="menu-section-title">Menu Utama</div>
                    <a href="<?= base_url('admin/dashboard.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-section-title">Master Data</div>
                    <a href="<?= base_url('admin/buku.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-book"></i>
                        <span>Data Buku</span>
                    </a>
                    <a href="<?= base_url('admin/kategori.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-tags"></i>
                        <span>Kategori Buku</span>
                    </a>
                    <a href="<?= base_url('admin/rak.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-box-open"></i>
                        <span>Rak Buku</span>
                    </a>
                    <a href="<?= base_url('admin/anggota.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-users"></i>
                        <span>Data Anggota</span>
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-section-title">Transaksi</div>
                    <a href="<?= base_url('admin/peminjaman.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-hand-holding-heart"></i>
                        <span>Peminjaman</span>
                    </a>
                    <a href="<?= base_url('admin/pengembalian.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-undo-alt"></i>
                        <span>Pengembalian</span>
                    </a>
                    <a href="<?= base_url('admin/denda.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-money-bill-wave"></i>
                        <span>Denda</span>
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-section-title">Laporan</div>
                    <a href="<?= base_url('admin/laporan.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-chart-line"></i>
                        <span>Laporan</span>
                    </a>
                </div>
                
                <?php if ($userRole === 'admin'): ?>
                <div class="menu-section">
                    <div class="menu-section-title">Sistem</div>
                    <a href="<?= base_url('admin/users.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-user-cog"></i>
                        <span>Manajemen User</span>
                    </a>
                    <a href="<?= base_url('admin/backup.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-database"></i>
                        <span>Backup Database</span>
                    </a>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <!-- Anggota Menu -->
                <div class="menu-section">
                    <div class="menu-section-title">Menu Utama</div>
                    <a href="<?= base_url('anggota/dashboard.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?= base_url('anggota/katalog.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-book-open"></i>
                        <span>Katalog Buku</span>
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-section-title">Aktivitas Saya</div>
                    <a href="<?= base_url('anggota/peminjaman.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-bookmark"></i>
                        <span>Riwayat Peminjaman</span>
                    </a>
                    <a href="<?= base_url('anggota/request.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-paper-plane"></i>
                        <span>Request Peminjaman</span>
                    </a>
                </div>
                
                <div class="menu-section">
                    <div class="menu-section-title">Akun</div>
                    <a href="<?= base_url('anggota/profile.php') ?>" class="menu-item">
                        <i class="menu-icon fas fa-user"></i>
                        <span>Profil Saya</span>
                    </a>
                </div>
                <?php endif; ?>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <i class="fas fa-bars header-toggle"></i>
                    <div class="header-search">
                        <i class="fas fa-search header-search-icon"></i>
                        <input type="text" placeholder="Cari buku, anggota, atau transaksi...">
                    </div>
                </div>
                
                <div class="header-right">
                    <i class="fas fa-bell header-icon">
                        <span class="notification-badge">3</span>
                    </i>
                    <i class="fas fa-envelope header-icon">
                        <span class="notification-badge">5</span>
                    </i>
                    
                    <div class="user-menu">
                        <div class="user-avatar">
                            <?= strtoupper(substr($userName, 0, 1)) ?>
                        </div>
                        <div class="user-info">
                            <h4><?= $userName ?></h4>
                            <p><?= ucfirst($userRole) ?></p>
                        </div>
                        <i class="fas fa-chevron-down" style="color: var(--gray); font-size: 0.8rem;"></i>
                    </div>
                    
                    <a href="<?= base_url('logout.php') ?>" class="btn btn-sm btn-danger" style="margin-left: 0.5rem;" onclick="handleLogout(event)">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>
            
            <script>
            // CRITICAL FIX: Cleanup before logout
            function handleLogout(event) {
                // Reset overflow immediately
                document.body.style.overflow = 'auto';
                document.body.style.overflowX = 'hidden';
                document.body.style.overflowY = 'auto';
                
                // Remove modal attributes
                document.body.removeAttribute('data-modal-open');
                
                // Hide all modals
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.style.display = 'none';
                });
                
                // Clear any stored states
                try {
                    localStorage.removeItem('modalOpen');
                    sessionStorage.removeItem('modalOpen');
                } catch(e) {}
                
                console.log('✅ Pre-logout cleanup complete');
                
                // Allow default link behavior (redirect to logout.php)
                return true;
            }
            </script>
