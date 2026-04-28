<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/UserModel.php';

Auth::checkRole(['admin']);

$pageTitle = 'Manajemen User';
$userName  = Session::getUserName();
$userRole  = Session::getUserRole();
$model     = new UserModel();

// ── Flash message (PRG) ───────────────────────────────────────
Session::start();
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function flashRedirect($type, $msg, $url = 'users.php') {
    $_SESSION["flash_$type"] = $msg;
    header("Location: $url");
    exit;
}

// ── HANDLE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $username = trim($_POST['username'] ?? '');
        $nama     = trim($_POST['nama']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = $_POST['password']      ?? '';
        $role_id  = (int)($_POST['role_id'] ?? 0);

        if (empty($username) || empty($nama) || empty($password) || !$role_id) {
            flashRedirect('error', 'Username, nama, password, dan role wajib diisi.');
        }
        if ($model->isUsernameExists($username)) {
            flashRedirect('error', "Username <strong>$username</strong> sudah digunakan.");
        }
        $ok = $model->create([
            'kode_user' => $model->generateKode(),
            'username'  => sanitize($username),
            'nama'      => sanitize($nama),
            'email'     => sanitize($email),
            'password'  => $password,
            'role_id'   => $role_id,
        ]);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? "User <strong>$nama</strong> berhasil ditambahkan." : 'Gagal menambahkan user.');

    } elseif ($action === 'edit') {
        $id       = (int)($_POST['id']      ?? 0);
        $nama     = trim($_POST['nama']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = $_POST['password']      ?? '';
        $role_id  = (int)($_POST['role_id'] ?? 0);
        $is_active= (int)($_POST['is_active']?? 1);

        if (!$id || empty($nama)) flashRedirect('error', 'Nama wajib diisi.');

        $ok = $model->update($id, [
            'nama'      => sanitize($nama),
            'email'     => sanitize($email),
            'password'  => $password,
            'role_id'   => $role_id,
            'is_active' => $is_active,
        ]);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Data user berhasil diperbarui.' : 'Gagal memperbarui user.');

    } elseif ($action === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        // Jangan hapus diri sendiri
        if ($id === (int)Session::getUserId()) {
            flashRedirect('error', 'Tidak bisa menghapus akun sendiri.');
        }
        $ok = $model->delete($id);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'User berhasil dinonaktifkan.' : 'Gagal menonaktifkan user.');
    }
}

// ── DATA ─────────────────────────────────────────────────────
$search  = sanitize($_GET['search']  ?? '');
$roleF   = sanitize($_GET['role_id'] ?? '');

$filters = [];
if ($search) $filters['search']  = $search;
if ($roleF)  $filters['role_id'] = $roleF;

$users = $model->getAll($filters);
$roles = $model->getAllRoles();

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1 class="page-title">Manajemen User</h1>
                <p class="page-subtitle">Kelola akun pengguna sistem perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
                    <span class="breadcrumb-item active">Manajemen User</span>
                </div>
            </div>
            <button class="btn btn-primary" onclick="openModal('modalTambah')">
                <i class="fas fa-user-plus"></i> Tambah User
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

    <!-- Filter -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-body">
            <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="margin:0;flex:1;min-width:200px;">
                    <label class="form-label">Cari User</label>
                    <input type="text" name="search" class="form-input"
                           placeholder="Nama, username, email..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Role</label>
                    <select name="role_id" class="form-input">
                        <option value="">Semua Role</option>
                        <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $roleF == $r['id'] ? 'selected':'' ?>>
                            <?= htmlspecialchars($r['nama_role']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-search"></i> Cari</button>
                <?php if ($search || $roleF): ?>
                <a href="users.php" class="btn btn-secondary"><i class="fas fa-times"></i> Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-users-cog"></i> Daftar User (<?= count($users) ?>)</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Kode</th>
                        <th>Nama & Username</th>
                        <th>Email</th>
                        <th style="text-align:center;">Role</th>
                        <th>Last Login</th>
                        <th style="text-align:center;">Status</th>
                        <th style="width:120px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--gray);">
                        <i class="fas fa-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                        Tidak ada data user
                    </td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($users as $u): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td style="font-size:.82rem;color:var(--gray);"><?= htmlspecialchars($u['kode_user'] ?? '-') ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:.6rem;">
                                <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--primary-color),var(--secondary-color));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.85rem;flex-shrink:0;">
                                    <?= strtoupper(mb_substr($u['nama'],0,1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;"><?= htmlspecialchars($u['nama']) ?></div>
                                    <div style="font-size:.8rem;color:var(--gray);">@<?= htmlspecialchars($u['username']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:.875rem;"><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                        <td style="text-align:center;">
                            <?php
                            $roleColor = match($u['role'] ?? '') {
                                'admin'   => 'badge-danger',
                                'petugas' => 'badge-warning',
                                default   => 'badge-info',
                            };
                            ?>
                            <span class="badge <?= $roleColor ?>"><?= htmlspecialchars($u['nama_role'] ?? $u['role']) ?></span>
                        </td>
                        <td style="font-size:.82rem;color:var(--gray);">
                            <?= $u['last_login'] ? formatTanggal($u['last_login']) : 'Belum pernah' ?>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge <?= $u['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $u['is_active'] ? 'Aktif' : 'Non-Aktif' ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group" style="justify-content:center;">
                                <button class="btn btn-icon btn-sm btn-warning" title="Edit"
                                    onclick="openEdit(<?= htmlspecialchars(json_encode($u)) ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($u['id'] != Session::getUserId()): ?>
                                <button class="btn btn-icon btn-sm btn-danger" title="Nonaktifkan"
                                    onclick="openHapus(<?= $u['id'] ?>, '<?= htmlspecialchars($u['nama']) ?>')">
                                    <i class="fas fa-user-slash"></i>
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
<div id="modalTambah" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:480px;margin:auto;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-user-plus"></i> Tambah User</h3>
            <button onclick="closeModal('modalTambah')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama" class="form-input" required placeholder="Nama lengkap">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Username <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="username" class="form-input" required placeholder="Username unik">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Role <span style="color:var(--danger)">*</span></label>
                        <select name="role_id" class="form-input" required>
                            <option value="">Pilih Role...</option>
                            <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nama_role']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" placeholder="email@contoh.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Password <span style="color:var(--danger)">*</span></label>
                    <input type="password" name="password" class="form-input" required placeholder="Min. 6 karakter">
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
<div id="modalEdit" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:480px;margin:auto;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-edit"></i> Edit User</h3>
            <button onclick="closeModal('modalEdit')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="eId">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" id="eUsername" class="form-input" disabled style="background:var(--bg-light);">
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nama" id="eNama" class="form-input" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <select name="role_id" id="eRoleId" class="form-input">
                            <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nama_role']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="is_active" id="eIsActive" class="form-input">
                            <option value="1">Aktif</option>
                            <option value="0">Non-Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="eEmail" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label">Password Baru <small style="color:var(--gray);">(kosongkan jika tidak diubah)</small></label>
                    <input type="password" name="password" class="form-input" placeholder="Isi jika ingin ganti password">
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
<div id="modalHapus" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:400px;margin:auto;text-align:center;">
        <div class="card-body" style="padding:2rem;">
            <div style="font-size:3rem;color:var(--warning);margin-bottom:1rem;"><i class="fas fa-user-slash"></i></div>
            <h3 style="margin-bottom:.5rem;">Nonaktifkan User?</h3>
            <p style="color:var(--gray);margin-bottom:1.5rem;">
                User <strong id="hapusNama"></strong> tidak akan bisa login ke sistem.
            </p>
            <form method="POST">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" id="hapusId">
                <div style="display:flex;gap:.75rem;justify-content:center;">
                    <button type="button" onclick="closeModal('modalHapus')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-user-slash"></i> Ya, Nonaktifkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function openEdit(u) {
    document.getElementById('eId').value       = u.id;
    document.getElementById('eUsername').value = u.username;
    document.getElementById('eNama').value     = u.nama;
    document.getElementById('eEmail').value    = u.email    ?? '';
    document.getElementById('eRoleId').value   = u.role_id  ?? '';
    document.getElementById('eIsActive').value = u.is_active ?? 1;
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
