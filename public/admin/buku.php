<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

Auth::checkRole(['admin', 'petugas']);

$pageTitle = 'Data Buku';
$userName = Session::getUserName();
$userRole = Session::getUserRole();

// Dummy data untuk demo
$books = [
    ['id' => 1, 'kode' => 'BK001', 'judul' => 'Laskar Pelangi', 'pengarang' => 'Andrea Hirata', 'penerbit' => 'Bentang Pustaka', 'tahun' => '2005', 'kategori' => 'Fiksi', 'stok' => 5, 'tersedia' => 3],
    ['id' => 2, 'kode' => 'BK002', 'judul' => 'Bumi Manusia', 'pengarang' => 'Pramoedya Ananta Toer', 'penerbit' => 'Hasta Mitra', 'tahun' => '1980', 'kategori' => 'Fiksi', 'stok' => 4, 'tersedia' => 2],
    ['id' => 3, 'kode' => 'BK003', 'judul' => 'Negeri 5 Menara', 'pengarang' => 'Ahmad Fuadi', 'penerbit' => 'Gramedia', 'tahun' => '2009', 'kategori' => 'Fiksi', 'stok' => 6, 'tersedia' => 4],
    ['id' => 4, 'kode' => 'BK004', 'judul' => 'Ayat-Ayat Cinta', 'pengarang' => 'Habiburrahman El Shirazy', 'penerbit' => 'Republika', 'tahun' => '2004', 'kategori' => 'Religius', 'stok' => 5, 'tersedia' => 5],
    ['id' => 5, 'kode' => 'BK005', 'judul' => 'Perahu Kertas', 'pengarang' => 'Dee Lestari', 'penerbit' => 'Bentang Pustaka', 'tahun' => '2009', 'kategori' => 'Fiksi', 'stok' => 4, 'tersedia' => 1],
    ['id' => 6, 'kode' => 'BK006', 'judul' => 'Filosofi Kopi', 'pengarang' => 'Dewi Lestari', 'penerbit' => 'Truedee Pustaka', 'tahun' => '2006', 'kategori' => 'Fiksi', 'stok' => 3, 'tersedia' => 2],
    ['id' => 7, 'kode' => 'BK007', 'judul' => 'Sang Pemimpi', 'pengarang' => 'Andrea Hirata', 'penerbit' => 'Bentang Pustaka', 'tahun' => '2006', 'kategori' => 'Fiksi', 'stok' => 5, 'tersedia' => 3],
    ['id' => 8, 'kode' => 'BK008', 'judul' => 'Ronggeng Dukuh Paruk', 'pengarang' => 'Ahmad Tohari', 'penerbit' => 'Gramedia', 'tahun' => '1982', 'kategori' => 'Fiksi', 'stok' => 3, 'tersedia' => 0],
];

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <!-- Page Header -->
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <h1 class="page-title">Data Buku</h1>
                <p class="page-subtitle">Kelola koleksi buku perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item">
                        <i class="fas fa-home"></i> Dashboard
                    </span>
                    <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: var(--gray);"></i>
                    <span class="breadcrumb-item active">Data Buku</span>
                </div>
            </div>
            <a href="#" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Tambah Buku
            </a>
        </div>
    </div>
    
    <!-- Filter & Search -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <div class="card-body">
            <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Cari Buku</label>
                    <input type="text" class="form-input" placeholder="Cari berdasarkan judul, pengarang, atau kode...">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Kategori</label>
                    <select class="form-input">
                        <option value="">Semua Kategori</option>
                        <option value="fiksi">Fiksi</option>
                        <option value="nonfiksi">Non-Fiksi</option>
                        <option value="referensi">Referensi</option>
                        <option value="religius">Religius</option>
                    </select>
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Status</label>
                    <select class="form-input">
                        <option value="">Semua Status</option>
                        <option value="tersedia">Tersedia</option>
                        <option value="dipinjam">Sedang Dipinjam</option>
                        <option value="habis">Stok Habis</option>
                    </select>
                </div>
                <button class="btn btn-secondary">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </div>
    </div>
    
    <!-- Books Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-book"></i> Daftar Buku (<?= count($books) ?>)
            </h3>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary">
                    <i class="fas fa-file-excel"></i> Export Excel
                </button>
                <button class="btn btn-sm btn-secondary">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </button>
            </div>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Kode</th>
                            <th>Judul Buku</th>
                            <th>Pengarang</th>
                            <th>Penerbit</th>
                            <th>Tahun</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Tersedia</th>
                            <th style="width: 150px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $index => $book): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><strong><?= $book['kode'] ?></strong></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <div style="width: 40px; height: 55px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 4px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                                        <i class="fas fa-book"></i>
                                    </div>
                                    <strong><?= $book['judul'] ?></strong>
                                </div>
                            </td>
                            <td><?= $book['pengarang'] ?></td>
                            <td><?= $book['penerbit'] ?></td>
                            <td><?= $book['tahun'] ?></td>
                            <td><span class="badge badge-info"><?= $book['kategori'] ?></span></td>
                            <td><strong><?= $book['stok'] ?></strong></td>
                            <td>
                                <?php if ($book['tersedia'] > 0): ?>
                                    <span style="color: var(--success); font-weight: 600;">
                                        <i class="fas fa-check-circle"></i> <?= $book['tersedia'] ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--danger); font-weight: 600;">
                                        <i class="fas fa-times-circle"></i> Habis
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group" style="justify-content: center;">
                                    <button class="btn btn-icon btn-sm btn-info" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-icon btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-icon btn-sm btn-danger" title="Hapus" onclick="return confirmDelete('Hapus buku ini?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-body" style="border-top: 1px solid var(--border-color);">
            <div style="display: flex; justify-content: between; align-items: center;">
                <div style="color: var(--gray); font-size: 0.9rem;">
                    Menampilkan 1 - <?= count($books) ?> dari <?= count($books) ?> data
                </div>
                <div style="display: flex; gap: 0.5rem;">
                    <button class="btn btn-sm btn-secondary" disabled>
                        <i class="fas fa-chevron-left"></i> Prev
                    </button>
                    <button class="btn btn-sm btn-primary">1</button>
                    <button class="btn btn-sm btn-secondary">2</button>
                    <button class="btn btn-sm btn-secondary">3</button>
                    <button class="btn btn-sm btn-secondary">
                        Next <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
