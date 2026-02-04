<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

// Check authentication and role
Auth::checkRole(['admin', 'petugas']);

$pageTitle = 'Dashboard';
$userName = Session::getUserName();
$userRole = Session::getUserRole();

// Dummy data untuk demo
$stats = [
    'total_buku' => 1247,
    'total_anggota' => 856,
    'peminjaman_aktif' => 143,
    'pengembalian_hari_ini' => 28
];

$recentTransactions = [
    ['id' => 'PJ001', 'anggota' => 'Ahmad Fauzi', 'buku' => 'Laskar Pelangi', 'tanggal' => '2026-01-28', 'status' => 'Dipinjam'],
    ['id' => 'PJ002', 'anggota' => 'Siti Nurhaliza', 'buku' => 'Bumi Manusia', 'tanggal' => '2026-01-28', 'status' => 'Dipinjam'],
    ['id' => 'PJ003', 'anggota' => 'Budi Santoso', 'buku' => 'Perahu Kertas', 'tanggal' => '2026-01-27', 'status' => 'Dikembalikan'],
    ['id' => 'PJ004', 'anggota' => 'Dewi Lestari', 'buku' => 'Negeri 5 Menara', 'tanggal' => '2026-01-27', 'status' => 'Dipinjam'],
    ['id' => 'PJ005', 'anggota' => 'Rudi Hartono', 'buku' => 'Ayat-Ayat Cinta', 'tanggal' => '2026-01-26', 'status' => 'Terlambat'],
];

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Selamat datang kembali, <?= $userName ?>! 👋</p>
        <div class="breadcrumb">
            <span class="breadcrumb-item active">
                <i class="fas fa-home"></i> Dashboard
            </span>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-details">
                <h3><?= number_format($stats['total_buku']) ?></h3>
                <p>Total Buku</p>
                <span class="stat-change up">
                    <i class="fas fa-arrow-up"></i> 12% dari bulan lalu
                </span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-details">
                <h3><?= number_format($stats['total_anggota']) ?></h3>
                <p>Total Anggota</p>
                <span class="stat-change up">
                    <i class="fas fa-arrow-up"></i> 8% dari bulan lalu
                </span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon pink">
                <i class="fas fa-hand-holding-heart"></i>
            </div>
            <div class="stat-details">
                <h3><?= $stats['peminjaman_aktif'] ?></h3>
                <p>Peminjaman Aktif</p>
                <span class="stat-change down">
                    <i class="fas fa-arrow-down"></i> 3% dari kemarin
                </span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-undo-alt"></i>
            </div>
            <div class="stat-details">
                <h3><?= $stats['pengembalian_hari_ini'] ?></h3>
                <p>Pengembalian Hari Ini</p>
                <span class="stat-change up">
                    <i class="fas fa-arrow-up"></i> 15% dari kemarin
                </span>
            </div>
        </div>
    </div>
    
    <!-- Main Content Grid -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
        <!-- Recent Transactions -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-history"></i> Transaksi Terbaru
                </h3>
                <a href="peminjaman.php" class="btn btn-sm btn-primary">
                    Lihat Semua <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Anggota</th>
                                <th>Buku</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTransactions as $transaction): ?>
                            <tr>
                                <td><strong><?= $transaction['id'] ?></strong></td>
                                <td><?= $transaction['anggota'] ?></td>
                                <td><?= $transaction['buku'] ?></td>
                                <td><?= formatTanggal($transaction['tanggal']) ?></td>
                                <td>
                                    <?php
                                    $badgeClass = 'badge-info';
                                    if ($transaction['status'] === 'Dikembalikan') {
                                        $badgeClass = 'badge-success';
                                    } elseif ($transaction['status'] === 'Terlambat') {
                                        $badgeClass = 'badge-danger';
                                    }
                                    ?>
                                    <span class="badge <?= $badgeClass ?>">
                                        <?= $transaction['status'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bolt"></i> Aksi Cepat
                </h3>
            </div>
            <div class="card-body">
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <a href="peminjaman.php?action=add" class="btn btn-primary" style="width: 100%; justify-content: center;">
                        <i class="fas fa-plus-circle"></i> Peminjaman Baru
                    </a>
                    <a href="pengembalian.php" class="btn btn-success" style="width: 100%; justify-content: center; background: var(--success);">
                        <i class="fas fa-check-circle"></i> Pengembalian
                    </a>
                    <a href="buku.php?action=add" class="btn btn-secondary" style="width: 100%; justify-content: center; background: var(--secondary-color);">
                        <i class="fas fa-book-medical"></i> Tambah Buku
                    </a>
                    <a href="anggota.php?action=add" class="btn btn-secondary" style="width: 100%; justify-content: center; background: var(--accent-color);">
                        <i class="fas fa-user-plus"></i> Tambah Anggota
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bottom Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
        <!-- Popular Books -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-fire"></i> Buku Populer
                </h3>
            </div>
            <div class="card-body">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php
                    $popularBooks = [
                        ['title' => 'Laskar Pelangi', 'author' => 'Andrea Hirata', 'borrows' => 45],
                        ['title' => 'Bumi Manusia', 'author' => 'Pramoedya Ananta Toer', 'borrows' => 38],
                        ['title' => 'Negeri 5 Menara', 'author' => 'Ahmad Fuadi', 'borrows' => 32],
                        ['title' => 'Ayat-Ayat Cinta', 'author' => 'Habiburrahman El Shirazy', 'borrows' => 28],
                    ];
                    
                    foreach ($popularBooks as $index => $book):
                    ?>
                    <div style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem; background: var(--bg-light); border-radius: var(--radius-sm);">
                        <div style="width: 35px; height: 35px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; color: var(--white); font-weight: 700;">
                            <?= $index + 1 ?>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="font-size: 0.95rem; font-weight: 600; margin-bottom: 0.2rem;"><?= $book['title'] ?></h4>
                            <p style="font-size: 0.8rem; color: var(--gray);"><?= $book['author'] ?></p>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 1.1rem; font-weight: 700; color: var(--primary-color);"><?= $book['borrows'] ?></div>
                            <div style="font-size: 0.75rem; color: var(--gray);">Peminjam</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Notifications -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bell"></i> Notifikasi
                </h3>
            </div>
            <div class="card-body">
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <div style="display: flex; gap: 1rem; padding: 0.75rem; background: rgba(239, 68, 68, 0.05); border-left: 3px solid var(--danger); border-radius: var(--radius-sm);">
                        <div style="color: var(--danger); font-size: 1.2rem;">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">15 Peminjaman Terlambat</h4>
                            <p style="font-size: 0.8rem; color: var(--gray);">Perlu tindakan segera</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; padding: 0.75rem; background: rgba(245, 158, 11, 0.05); border-left: 3px solid var(--warning); border-radius: var(--radius-sm);">
                        <div style="color: var(--warning); font-size: 1.2rem;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">23 Buku Mendekati Jatuh Tempo</h4>
                            <p style="font-size: 0.8rem; color: var(--gray);">Dalam 2 hari ke depan</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; padding: 0.75rem; background: rgba(59, 130, 246, 0.05); border-left: 3px solid var(--info); border-radius: var(--radius-sm);">
                        <div style="color: var(--info); font-size: 1.2rem;">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">5 Pendaftaran Anggota Baru</h4>
                            <p style="font-size: 0.8rem; color: var(--gray);">Menunggu verifikasi</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; padding: 0.75rem; background: rgba(16, 185, 129, 0.05); border-left: 3px solid var(--success); border-radius: var(--radius-sm);">
                        <div style="color: var(--success); font-size: 1.2rem;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">Database Backup Berhasil</h4>
                            <p style="font-size: 0.8rem; color: var(--gray);">2 jam yang lalu</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// QUICK FIX: Remove overlay/scroll issue
document.addEventListener('DOMContentLoaded', function() {
    // Force reset body overflow
    document.body.style.overflow = 'auto';
    document.body.style.overflowX = 'hidden';
    
    // Remove any modal backdrop
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.style.display = 'none';
    });
    
    // Fix sidebar on desktop
    const sidebar = document.querySelector('.sidebar');
    if (sidebar && window.innerWidth > 768) {
        sidebar.classList.remove('active');
    }
    
    console.log('✅ Dashboard overlay fixed');
});

// Close sidebar when clicking outside (mobile)
document.addEventListener('click', function(e) {
    const sidebar = document.querySelector('.sidebar');
    const toggle = document.querySelector('.header-toggle');
    
    if (sidebar && sidebar.classList.contains('active')) {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('active');
        }
    }
});
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
