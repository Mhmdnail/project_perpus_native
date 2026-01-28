<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

Auth::checkRole(['admin', 'petugas']);

$pageTitle = 'Data Anggota';
$userName = Session::getUserName();
$userRole = Session::getUserRole();

// Dummy data
$members = [
    ['id' => 1, 'no_anggota' => 'AGT001', 'nama' => 'Ahmad Fauzi', 'email' => 'ahmad@email.com', 'telepon' => '081234567890', 'alamat' => 'Jakarta', 'tgl_daftar' => '2025-01-15', 'status' => 'Aktif'],
    ['id' => 2, 'no_anggota' => 'AGT002', 'nama' => 'Siti Nurhaliza', 'email' => 'siti@email.com', 'telepon' => '081234567891', 'alamat' => 'Bandung', 'tgl_daftar' => '2025-01-18', 'status' => 'Aktif'],
    ['id' => 3, 'no_anggota' => 'AGT003', 'nama' => 'Budi Santoso', 'email' => 'budi@email.com', 'telepon' => '081234567892', 'alamat' => 'Surabaya', 'tgl_daftar' => '2025-01-20', 'status' => 'Aktif'],
    ['id' => 4, 'no_anggota' => 'AGT004', 'nama' => 'Dewi Lestari', 'email' => 'dewi@email.com', 'telepon' => '081234567893', 'alamat' => 'Yogyakarta', 'tgl_daftar' => '2025-01-22', 'status' => 'Aktif'],
    ['id' => 5, 'no_anggota' => 'AGT005', 'nama' => 'Rudi Hartono', 'email' => 'rudi@email.com', 'telepon' => '081234567894', 'alamat' => 'Semarang', 'tgl_daftar' => '2025-01-25', 'status' => 'Non-Aktif'],
];

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: start;">
            <div>
                <h1 class="page-title">Data Anggota</h1>
                <p class="page-subtitle">Kelola data anggota perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: var(--gray);"></i>
                    <span class="breadcrumb-item active">Data Anggota</span>
                </div>
            </div>
            <a href="#" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Tambah Anggota
            </a>
        </div>
    </div>
    
    <div class="card" style="margin-bottom: 1.5rem;">
        <div class="card-body">
            <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 1rem; align-items: end;">
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Cari Anggota</label>
                    <input type="text" class="form-input" placeholder="Cari berdasarkan nama, email, atau nomor anggota...">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Status</label>
                    <select class="form-input">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Non-Aktif</option>
                    </select>
                </div>
                <button class="btn btn-secondary">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-users"></i> Daftar Anggota (<?= count($members) ?>)
            </h3>
            <div class="btn-group">
                <button class="btn btn-sm btn-secondary">
                    <i class="fas fa-file-excel"></i> Export Excel
                </button>
                <button class="btn btn-sm btn-secondary">
                    <i class="fas fa-print"></i> Cetak Kartu
                </button>
            </div>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No. Anggota</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Alamat</th>
                            <th>Tgl Daftar</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $index => $member): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><strong><?= $member['no_anggota'] ?></strong></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <div style="width: 35px; height: 35px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 0.9rem;">
                                        <?= strtoupper(substr($member['nama'], 0, 1)) ?>
                                    </div>
                                    <strong><?= $member['nama'] ?></strong>
                                </div>
                            </td>
                            <td><?= $member['email'] ?></td>
                            <td><?= $member['telepon'] ?></td>
                            <td><?= $member['alamat'] ?></td>
                            <td><?= formatTanggal($member['tgl_daftar']) ?></td>
                            <td>
                                <span class="badge <?= $member['status'] === 'Aktif' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $member['status'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group" style="justify-content: center;">
                                    <button class="btn btn-icon btn-sm btn-info" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-icon btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-icon btn-sm btn-danger" title="Hapus" onclick="return confirmDelete()">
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
    </div>
</div>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
