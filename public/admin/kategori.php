<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/KategoriModel.php';

Auth::checkRole(['admin', 'petugas']);

$pageTitle = 'Kategori Buku';
$userName  = Session::getUserName();
$userRole  = Session::getUserRole();
$model     = new KategoriModel();

// ── Flash message (PRG pattern) ───────────────────────────────
Session::start();
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function flashRedirect($type, $msg, $url = 'kategori.php') {
    $_SESSION["flash_$type"] = $msg;
    header("Location: $url");
    exit;
}

// ── HANDLE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $kode = trim($_POST['kode_kategori'] ?? '');
        $nama = trim($_POST['nama_kategori'] ?? '');
        $ket  = trim($_POST['keterangan']    ?? '');

        if (empty($kode) || empty($nama)) {
            flashRedirect('error', 'Kode dan nama kategori wajib diisi.');
        }
        $ok = $model->create([
            'kode_kategori' => sanitize($kode),
            'nama_kategori' => sanitize($nama),
            'keterangan'    => sanitize($ket),
        ]);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Kategori berhasil ditambahkan.' : 'Gagal menambahkan kategori.');

    } elseif ($action === 'edit') {
        $id   = (int) ($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        $ket  = trim($_POST['keterangan']    ?? '');

        if (!$id || empty($nama)) {
            flashRedirect('error', 'Nama kategori wajib diisi.');
        }
        $ok = $model->update($id, [
            'nama_kategori' => sanitize($nama),
            'keterangan'    => sanitize($ket),
        ]);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Kategori berhasil diperbarui.' : 'Gagal memperbarui kategori.');

    } elseif ($action === 'hapus') {
        $id     = (int) ($_POST['id'] ?? 0);
        $result = $model->delete($id);
        if (is_array($result) && isset($result['error'])) {
            flashRedirect('error', $result['error']);
        }
        flashRedirect($result ? 'success' : 'error',
            $result ? 'Kategori berhasil dihapus.' : 'Gagal menghapus kategori.');
    }
}

// ── DATA ─────────────────────────────────────────────────────
$search    = sanitize($_GET['search'] ?? '');
$kategoris = $model->getAll();

if ($search) {
    $kategoris = array_filter($kategoris, fn($k) =>
        stripos($k['nama_kategori'], $search) !== false ||
        stripos($k['kode_kategori'], $search) !== false
    );
}

$kodeBaru = $model->generateKode();

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1 class="page-title">Kategori Buku</h1>
                <p class="page-subtitle">Kelola kategori koleksi perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
                    <span class="breadcrumb-item active">Kategori Buku</span>
                </div>
            </div>
            <button class="btn btn-primary" onclick="openModal('modalTambah')">
                <i class="fas fa-plus-circle"></i> Tambah Kategori
            </button>
        </div>
    </div>

    <?php if ($success): ?>
    <div class="alert" style="background:rgba(16,185,129,.1);color:var(--success);padding:.85rem 1rem;border-radius:8px;margin-bottom:1.25rem;border-left:4px solid var(--success);">
        <i class="fas fa-check-circle"></i> <?= $success ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert" style="background:rgba(239,68,68,.1);color:var(--danger);padding:.85rem 1rem;border-radius:8px;margin-bottom:1.25rem;border-left:4px solid var(--danger);">
        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
    </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-body">
            <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;">
                <div class="form-group" style="margin:0;flex:1;">
                    <label class="form-label">Cari Kategori</label>
                    <input type="text" name="search" class="form-input"
                           placeholder="Cari nama atau kode kategori..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-search"></i> Cari</button>
                <?php if ($search): ?>
                <a href="kategori.php" class="btn btn-secondary"><i class="fas fa-times"></i> Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-tags"></i> Daftar Kategori (<?= count($kategoris) ?>)</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Kode</th>
                        <th>Nama Kategori</th>
                        <th>Keterangan</th>
                        <th style="text-align:center;">Jumlah Buku</th>
                        <th style="width:140px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($kategoris)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--gray);">
                        <i class="fas fa-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                        Belum ada data kategori
                    </td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($kategoris as $k): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($k['kode_kategori']) ?></strong></td>
                        <td><?= htmlspecialchars($k['nama_kategori']) ?></td>
                        <td style="color:var(--gray);font-size:.9rem;">
                            <?= $k['keterangan'] ? htmlspecialchars($k['keterangan']) : '-' ?>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge badge-info"><?= $k['jumlah_buku'] ?> buku</span>
                        </td>
                        <td>
                            <div class="btn-group" style="justify-content:center;">
                                <button class="btn btn-icon btn-sm btn-warning" title="Edit"
                                    onclick="openEdit(<?= htmlspecialchars(json_encode($k)) ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($k['jumlah_buku'] == 0): ?>
                                <button class="btn btn-icon btn-sm btn-danger" title="Hapus"
                                    onclick="openHapus(<?= $k['id'] ?>, '<?= htmlspecialchars($k['nama_kategori']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php else: ?>
                                <button class="btn btn-icon btn-sm btn-secondary" title="Tidak bisa dihapus" disabled>
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div id="modalTambah" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:100%;max-width:480px;margin:1rem;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-plus-circle"></i> Tambah Kategori</h3>
            <button onclick="closeModal('modalTambah')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="form-group">
                    <label class="form-label">Kode Kategori <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="kode_kategori" class="form-input" value="<?= $kodeBaru ?>" required>
                    <small style="color:var(--gray);">Kode unik, tidak bisa diubah setelah disimpan.</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Kategori <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama_kategori" class="form-input" required placeholder="Contoh: Teknologi">
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-input" rows="3" placeholder="Deskripsi singkat..."></textarea>
                </div>
                <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1rem;">
                    <button type="button" onclick="closeModal('modalTambah')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:100%;max-width:480px;margin:1rem;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-edit"></i> Edit Kategori</h3>
            <button onclick="closeModal('modalEdit')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="form-group">
                    <label class="form-label">Kode Kategori</label>
                    <input type="text" id="editKode" class="form-input" disabled style="background:var(--bg-light);">
                    <small style="color:var(--gray);">Kode tidak bisa diubah.</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Kategori <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama_kategori" id="editNama" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" id="editKet" class="form-input" rows="3"></textarea>
                </div>
                <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1rem;">
                    <button type="button" onclick="closeModal('modalEdit')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus -->
<div id="modalHapus" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:100%;max-width:400px;margin:1rem;text-align:center;">
        <div class="card-body" style="padding:2rem;">
            <div style="font-size:3rem;color:var(--danger);margin-bottom:1rem;"><i class="fas fa-exclamation-triangle"></i></div>
            <h3 style="margin-bottom:.5rem;">Hapus Kategori?</h3>
            <p style="color:var(--gray);margin-bottom:1.5rem;">
                Kategori <strong id="hapusNama"></strong> akan dihapus permanen.
            </p>
            <form method="POST">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" id="hapusId">
                <div style="display:flex;gap:.75rem;justify-content:center;">
                    <button type="button" onclick="closeModal('modalHapus')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function openEdit(data) {
    document.getElementById('editId').value   = data.id;
    document.getElementById('editKode').value = data.kode_kategori;
    document.getElementById('editNama').value = data.nama_kategori;
    document.getElementById('editKet').value  = data.keterangan ?? '';
    openModal('modalEdit');
}
function openHapus(id, nama) {
    document.getElementById('hapusId').value           = id;
    document.getElementById('hapusNama').textContent   = nama;
    openModal('modalHapus');
}
document.querySelectorAll('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
