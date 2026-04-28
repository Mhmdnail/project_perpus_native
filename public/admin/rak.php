<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/RakModel.php';

Auth::checkRole(['admin', 'petugas']);

$pageTitle = 'Rak Buku';
$userName  = Session::getUserName();
$userRole  = Session::getUserRole();
$model     = new RakModel();

// ── Flash message (PRG pattern) ───────────────────────────────
Session::start();
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function flashRedirect($type, $msg, $url = 'rak.php') {
    $_SESSION["flash_$type"] = $msg;
    header("Location: $url");
    exit;
}

// ── HANDLE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $kode      = trim($_POST['kode_rak']   ?? '');
        $nama      = trim($_POST['nama_rak']   ?? '');
        $lokasi    = trim($_POST['lokasi']     ?? '');
        $kapasitas = (int) ($_POST['kapasitas'] ?? 0);
        $ket       = trim($_POST['keterangan'] ?? '');

        if (empty($kode) || empty($nama) || empty($lokasi)) {
            flashRedirect('error', 'Kode, nama, dan lokasi rak wajib diisi.');
        }
        $ok = $model->create([
            'kode_rak'   => sanitize($kode),
            'nama_rak'   => sanitize($nama),
            'lokasi'     => sanitize($lokasi),
            'kapasitas'  => $kapasitas,
            'keterangan' => sanitize($ket),
        ]);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Rak berhasil ditambahkan.' : 'Gagal menambahkan rak.');

    } elseif ($action === 'edit') {
        $id        = (int) ($_POST['id']        ?? 0);
        $nama      = trim($_POST['nama_rak']    ?? '');
        $lokasi    = trim($_POST['lokasi']      ?? '');
        $kapasitas = (int) ($_POST['kapasitas'] ?? 0);
        $ket       = trim($_POST['keterangan']  ?? '');

        if (!$id || empty($nama) || empty($lokasi)) {
            flashRedirect('error', 'Nama dan lokasi rak wajib diisi.');
        }
        $ok = $model->update($id, [
            'nama_rak'   => sanitize($nama),
            'lokasi'     => sanitize($lokasi),
            'kapasitas'  => $kapasitas,
            'keterangan' => sanitize($ket),
        ]);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Rak berhasil diperbarui.' : 'Gagal memperbarui rak.');

    } elseif ($action === 'hapus') {
        $id     = (int) ($_POST['id'] ?? 0);
        $result = $model->delete($id);
        if (is_array($result) && isset($result['error'])) {
            flashRedirect('error', $result['error']);
        }
        flashRedirect($result ? 'success' : 'error',
            $result ? 'Rak berhasil dihapus.' : 'Gagal menghapus rak.');
    }
}

// ── DATA ─────────────────────────────────────────────────────
$raks     = $model->getAll();
$stats    = $model->getTotalStats();
$kodeBaru = $model->generateKode();

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1 class="page-title">Rak Buku</h1>
                <p class="page-subtitle">Kelola lokasi penyimpanan buku</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
                    <span class="breadcrumb-item active">Rak Buku</span>
                </div>
            </div>
            <button class="btn btn-primary" onclick="openModal('modalTambah')">
                <i class="fas fa-plus-circle"></i> Tambah Rak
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

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom:1.5rem;">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-box-open"></i></div>
            <div class="stat-details"><h3><?= $stats['total_rak'] ?? 0 ?></h3><p>Total Rak</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-layer-group"></i></div>
            <div class="stat-details"><h3><?= $stats['total_kapasitas'] ?? 0 ?></h3><p>Total Kapasitas</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon pink"><i class="fas fa-book"></i></div>
            <div class="stat-details"><h3><?= $stats['total_terisi'] ?? 0 ?></h3><p>Total Terisi</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-percentage"></i></div>
            <div class="stat-details">
                <h3><?= ($stats['total_kapasitas'] ?? 0) > 0
                    ? round(($stats['total_terisi'] / $stats['total_kapasitas']) * 100) : 0 ?>%</h3>
                <p>Kepadatan</p>
            </div>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-box-open"></i> Daftar Rak (<?= count($raks) ?>)</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Kode Rak</th>
                        <th>Nama Rak</th>
                        <th>Lokasi</th>
                        <th style="text-align:center;">Kapasitas</th>
                        <th style="text-align:center;">Terisi</th>
                        <th style="text-align:center;">Kepadatan</th>
                        <th style="width:140px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($raks)): ?>
                    <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--gray);">
                        <i class="fas fa-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                        Belum ada data rak
                    </td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($raks as $r): ?>
                    <?php
                        $persen = $r['kapasitas'] > 0 ? round(($r['terisi'] / $r['kapasitas']) * 100) : 0;
                        $warna  = $persen >= 90 ? 'var(--danger)' : ($persen >= 70 ? 'var(--warning)' : 'var(--success)');
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($r['kode_rak']) ?></strong></td>
                        <td><?= htmlspecialchars($r['nama_rak']) ?></td>
                        <td style="color:var(--gray);"><?= htmlspecialchars($r['lokasi']) ?></td>
                        <td style="text-align:center;"><?= $r['kapasitas'] ?></td>
                        <td style="text-align:center;"><?= $r['terisi'] ?></td>
                        <td style="text-align:center;">
                            <div style="display:flex;align-items:center;gap:.5rem;justify-content:center;">
                                <div style="flex:1;height:8px;background:var(--bg-light);border-radius:4px;overflow:hidden;min-width:60px;">
                                    <div style="height:100%;width:<?= $persen ?>%;background:<?= $warna ?>;border-radius:4px;"></div>
                                </div>
                                <span style="font-size:.8rem;font-weight:600;color:<?= $warna ?>;min-width:32px;"><?= $persen ?>%</span>
                            </div>
                        </td>
                        <td>
                            <div class="btn-group" style="justify-content:center;">
                                <button class="btn btn-icon btn-sm btn-warning" title="Edit"
                                    onclick="openEdit(<?= htmlspecialchars(json_encode($r)) ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($r['terisi'] == 0): ?>
                                <button class="btn btn-icon btn-sm btn-danger" title="Hapus"
                                    onclick="openHapus(<?= $r['id'] ?>, '<?= htmlspecialchars($r['nama_rak']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php else: ?>
                                <button class="btn btn-icon btn-sm btn-secondary" title="Rak masih berisi buku" disabled>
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
    <div class="card" style="width:100%;max-width:500px;margin:1rem;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-plus-circle"></i> Tambah Rak</h3>
            <button onclick="closeModal('modalTambah')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Kode Rak <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="kode_rak" class="form-input" value="<?= $kodeBaru ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kapasitas <span style="color:var(--danger)">*</span></label>
                        <input type="number" name="kapasitas" class="form-input" min="1" value="100" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Rak <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama_rak" class="form-input" required placeholder="Contoh: Rak C1">
                </div>
                <div class="form-group">
                    <label class="form-label">Lokasi <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="lokasi" class="form-input" required placeholder="Contoh: Lantai 2 - Sayap Kiri">
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-input" rows="2"></textarea>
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
    <div class="card" style="width:100%;max-width:500px;margin:1rem;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-edit"></i> Edit Rak</h3>
            <button onclick="closeModal('modalEdit')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Kode Rak</label>
                        <input type="text" id="editKode" class="form-input" disabled style="background:var(--bg-light);">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kapasitas</label>
                        <input type="number" name="kapasitas" id="editKapasitas" class="form-input" min="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Rak <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama_rak" id="editNama" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Lokasi <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="lokasi" id="editLokasi" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" id="editKet" class="form-input" rows="2"></textarea>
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
            <h3 style="margin-bottom:.5rem;">Hapus Rak?</h3>
            <p style="color:var(--gray);margin-bottom:1.5rem;">Rak <strong id="hapusNama"></strong> akan dihapus permanen.</p>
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
    document.getElementById('editId').value        = data.id;
    document.getElementById('editKode').value      = data.kode_rak;
    document.getElementById('editNama').value      = data.nama_rak;
    document.getElementById('editLokasi').value    = data.lokasi;
    document.getElementById('editKapasitas').value = data.kapasitas;
    document.getElementById('editKet').value       = data.keterangan ?? '';
    openModal('modalEdit');
}
function openHapus(id, nama) {
    document.getElementById('hapusId').value         = id;
    document.getElementById('hapusNama').textContent = nama;
    openModal('modalHapus');
}
document.querySelectorAll('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
