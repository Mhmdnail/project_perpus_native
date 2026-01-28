<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

Auth::checkRole(['anggota']);

$pageTitle = 'Dashboard Anggota';
$userName = Session::getUserName();
$userRole = Session::getUserRole();

// Dummy data untuk demo
$stats = [
    'sedang_dipinjam' => 3,
    'riwayat_total' => 25,
    'denda_aktif' => 0,
    'wishlist' => 5
];

$currentBorrows = [
    ['id' => 'PJ001', 'buku' => 'Laskar Pelangi', 'tgl_pinjam' => '2026-01-20', 'tgl_kembali' => '2026-02-03', 'status' => 'normal'],
    ['id' => 'PJ015', 'buku' => 'Negeri 5 Menara', 'tgl_pinjam' => '2026-01-22', 'tgl_kembali' => '2026-02-05', 'status' => 'normal'],
    ['id' => 'PJ023', 'buku' => 'Bumi Manusia', 'tgl_pinjam' => '2026-01-25', 'tgl_kembali' => '2026-02-08', 'status' => 'normal'],
];

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Dashboard Anggota</h1>
        <p class="page-subtitle">Selamat datang, <?= $userName ?>! 📚</p>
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
                <i class="fas fa-bookmark"></i>
            </div>
            <div class="stat-details">
                <h3><?= $stats['sedang_dipinjam'] ?></h3>
                <p>Sedang Dipinjam</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-history"></i>
            </div>
            <div class="stat-details">
                <h3><?= $stats['riwayat_total'] ?></h3>
                <p>Total Peminjaman</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon pink">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-details">
                <h3><?= formatRupiah($stats['denda_aktif']) ?></h3>
                <p>Denda Aktif</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-heart"></i>
            </div>
            <div class="stat-details">
                <h3><?= $stats['wishlist'] ?></h3>
                <p>Wishlist</p>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
        <!-- Current Borrows -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-book-reader"></i> Buku yang Sedang Dipinjam
                </h3>
            </div>
            <div class="card-body">
                <?php if (empty($currentBorrows)): ?>
                <div style="text-align: center; padding: 3rem; color: var(--gray);">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                    <p>Anda belum meminjam buku apapun</p>
                    <a href="katalog.php" class="btn btn-primary" style="margin-top: 1rem;">
                        <i class="fas fa-search"></i> Jelajahi Katalog
                    </a>
                </div>
                <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach ($currentBorrows as $borrow): 
                        $tglPinjam = new DateTime($borrow['tgl_pinjam']);
                        $tglKembali = new DateTime($borrow['tgl_kembali']);
                        $today = new DateTime();
                        $sisaHari = $today->diff($tglKembali)->days;
                        $statusClass = $sisaHari <= 3 ? 'warning' : 'success';
                    ?>
                    <div style="padding: 1.25rem; background: var(--bg-light); border-radius: var(--radius-md); border-left: 4px solid var(--primary-color);">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.75rem;">
                            <div>
                                <h4 style="font-size: 1.1rem; font-weight: 600; color: var(--dark); margin-bottom: 0.25rem;">
                                    <?= $borrow['buku'] ?>
                                </h4>
                                <p style="font-size: 0.85rem; color: var(--gray);">
                                    Kode Peminjaman: <strong><?= $borrow['id'] ?></strong>
                                </p>
                            </div>
                            <span class="badge badge-<?= $statusClass ?>">
                                <?= $sisaHari ?> Hari Lagi
                            </span>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-size: 0.85rem; color: var(--gray);">
                            <div>
                                <i class="fas fa-calendar-alt"></i> Dipinjam: <strong><?= formatTanggal($borrow['tgl_pinjam']) ?></strong>
                            </div>
                            <div>
                                <i class="fas fa-calendar-check"></i> Jatuh Tempo: <strong><?= formatTanggal($borrow['tgl_kembali']) ?></strong>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">
                            <button class="btn btn-sm btn-primary">
                                <i class="fas fa-redo"></i> Perpanjang
                            </button>
                            <button class="btn btn-sm btn-secondary" style="margin-left: 0.5rem;">
                                <i class="fas fa-info-circle"></i> Detail
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions & Info -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-bolt"></i> Aksi Cepat
                    </h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <a href="katalog.php" class="btn btn-primary" style="width: 100%; justify-content: center;">
                            <i class="fas fa-search"></i> Cari Buku
                        </a>
                        <a href="request.php" class="btn btn-secondary" style="width: 100%; justify-content: center; background: var(--secondary-color);">
                            <i class="fas fa-paper-plane"></i> Request Peminjaman
                        </a>
                        <a href="peminjaman.php" class="btn btn-secondary" style="width: 100%; justify-content: center; background: var(--accent-color);">
                            <i class="fas fa-history"></i> Riwayat Peminjaman
                        </a>
                        <a href="profile.php" class="btn btn-secondary" style="width: 100%; justify-content: center; background: var(--gray);">
                            <i class="fas fa-user"></i> Edit Profil
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Library Rules -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle"></i> Informasi Penting
                    </h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 1rem; font-size: 0.85rem;">
                        <div style="display: flex; gap: 0.75rem;">
                            <i class="fas fa-clock" style="color: var(--primary-color); font-size: 1.1rem;"></i>
                            <div>
                                <strong>Lama Peminjaman:</strong><br>
                                14 hari untuk buku biasa<br>
                                7 hari untuk buku referensi
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.75rem;">
                            <i class="fas fa-money-bill-wave" style="color: var(--warning); font-size: 1.1rem;"></i>
                            <div>
                                <strong>Denda Keterlambatan:</strong><br>
                                Rp 1.000 per hari per buku
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.75rem;">
                            <i class="fas fa-book" style="color: var(--success); font-size: 1.1rem;"></i>
                            <div>
                                <strong>Maksimal Peminjaman:</strong><br>
                                3 buku dalam waktu bersamaan
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recommended Books -->
    <div class="card" style="margin-top: 1.5rem;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-star"></i> Rekomendasi Buku Untuk Anda
            </h3>
            <a href="katalog.php" class="btn btn-sm btn-primary">
                Lihat Semua <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1.5rem;">
                <?php
                $recommendations = [
                    ['judul' => 'Perahu Kertas', 'pengarang' => 'Dee Lestari', 'cover' => '#667eea'],
                    ['judul' => 'Sang Pemimpi', 'pengarang' => 'Andrea Hirata', 'cover' => '#764ba2'],
                    ['judul' => 'Filosofi Kopi', 'pengarang' => 'Dewi Lestari', 'cover' => '#f093fb'],
                    ['judul' => 'Edensor', 'pengarang' => 'Andrea Hirata', 'cover' => '#4facfe'],
                ];
                
                foreach ($recommendations as $book):
                ?>
                <div style="cursor: pointer; transition: var(--transition);" onmouseover="this.style.transform='translateY(-8px)'" onmouseout="this.style.transform='translateY(0)'">
                    <div style="height: 250px; background: linear-gradient(135deg, <?= $book['cover'] ?>, <?= $book['cover'] ?>dd); border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; margin-bottom: 0.75rem; box-shadow: var(--shadow-md);">
                        <i class="fas fa-book"></i>
                    </div>
                    <h4 style="font-size: 0.95rem; font-weight: 600; margin-bottom: 0.25rem;"><?= $book['judul'] ?></h4>
                    <p style="font-size: 0.8rem; color: var(--gray);"><?= $book['pengarang'] ?></p>
                    <button class="btn btn-sm btn-primary" style="width: 100%; margin-top: 0.5rem;">
                        <i class="fas fa-info-circle"></i> Detail
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
