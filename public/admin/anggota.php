<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/AnggotaModel.php';
require_once __DIR__ . '/../../models/UserModel.php';

Auth::checkRole(['admin', 'petugas']);

$pageTitle = 'Manajemen Anggota';
$userName  = Session::getUserName();
$userRole  = Session::getUserRole();

$anggotaModel = new AnggotaModel();
$userModel    = new UserModel();

// ── Flash message dari session (PRG pattern) ─────────────────
Session::start();
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Helper: simpan flash lalu redirect
function flashRedirect($type, $msg, $url = 'anggota.php') {
    $_SESSION["flash_$type"] = $msg;
    header("Location: $url");
    exit;
}

// ── HANDLE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── TAMBAH ──
    if ($action === 'tambah') {
        $nama        = trim($_POST['nama']        ?? '');
        $jk          = $_POST['jenis_kelamin']    ?? '';
        $tgl_lahir   = $_POST['tanggal_lahir']    ?? '';
        $id_pengenal = trim($_POST['id_pengenal'] ?? '');
        $jenis_id    = $_POST['jenis_id']         ?? 'KTP';
        $alamat      = trim($_POST['alamat']      ?? '');
        $no_hp       = trim($_POST['no_hp']       ?? '');
        $email       = trim($_POST['email']       ?? '');
        $username    = trim($_POST['username']    ?? '');
        $password    = $_POST['password']         ?? '';

        if (empty($nama) || empty($jk) || empty($tgl_lahir) || empty($id_pengenal) || empty($username) || empty($password)) {
            flashRedirect('error', 'Nama, jenis kelamin, tanggal lahir, ID pengenal, username, dan password wajib diisi.');
        } elseif ($userModel->isUsernameExists($username)) {
            flashRedirect('error', "Username <strong>$username</strong> sudah digunakan.");
        } else {
            $kodeUser = $userModel->generateKode();
            $userOk   = $userModel->create([
                'kode_user' => $kodeUser,
                'username'  => sanitize($username),
                'password'  => $password,
                'nama'      => sanitize($nama),
                'email'     => sanitize($email),
                'role_id'   => 3,
            ]);

            if ($userOk) {
                $newUser   = $userModel->getByUsername($username);
                $noAnggota = $anggotaModel->generateNoAnggota();
                $anggotaOk = $anggotaModel->create([
                    'user_id'        => $newUser['id'],
                    'no_anggota'     => $noAnggota,
                    'nama'           => sanitize($nama),
                    'jenis_kelamin'  => $jk,
                    'tanggal_lahir'  => $tgl_lahir,
                    'id_pengenal'    => sanitize($id_pengenal),
                    'jenis_id'       => $jenis_id,
                    'alamat'         => sanitize($alamat),
                    'no_hp'          => sanitize($no_hp),
                    'email'          => sanitize($email),
                    'tanggal_daftar' => date('Y-m-d'),
                ]);
                if ($anggotaOk) {
                    flashRedirect('success', "Anggota <strong>$nama</strong> berhasil didaftarkan dengan nomor <strong>$noAnggota</strong>.");
                } else {
                    flashRedirect('error', 'Gagal mendaftarkan anggota.');
                }
            } else {
                flashRedirect('error', 'Gagal membuat akun login untuk anggota.');
            }
        }

    // ── EDIT ──
    } elseif ($action === 'edit') {
        $id          = (int) ($_POST['id']        ?? 0);
        $nama        = trim($_POST['nama']        ?? '');
        $jk          = $_POST['jenis_kelamin']    ?? '';
        $tgl_lahir   = $_POST['tanggal_lahir']    ?? '';
        $id_pengenal = trim($_POST['id_pengenal'] ?? '');
        $jenis_id    = $_POST['jenis_id']         ?? 'KTP';
        $alamat      = trim($_POST['alamat']      ?? '');
        $no_hp       = trim($_POST['no_hp']       ?? '');
        $email       = trim($_POST['email']       ?? '');
        $status      = $_POST['status']           ?? 'Aktif';

        if (!$id || empty($nama) || empty($jk) || empty($tgl_lahir)) {
            flashRedirect('error', 'Data wajib tidak boleh kosong.');
        } else {
            $ok = $anggotaModel->update($id, [
                'nama'          => sanitize($nama),
                'jenis_kelamin' => $jk,
                'tanggal_lahir' => $tgl_lahir,
                'id_pengenal'   => sanitize($id_pengenal),
                'jenis_id'      => $jenis_id,
                'alamat'        => sanitize($alamat),
                'no_hp'         => sanitize($no_hp),
                'email'         => sanitize($email),
                'status'        => $status,
            ]);
            if ($ok) {
                flashRedirect('success', 'Data anggota berhasil diperbarui.');
            } else {
                flashRedirect('error', 'Gagal memperbarui data anggota.');
            }
        }

    // ── TOGGLE STATUS ──
    } elseif ($action === 'toggle_status') {
        $id        = (int) ($_POST['id']        ?? 0);
        $statusBaru= $_POST['status_baru']      ?? 'Non-Aktif';
        $ok        = $anggotaModel->update($id, [
            'nama'          => $_POST['nama_anggota'],
            'jenis_kelamin' => $_POST['jenis_kelamin'],
            'tanggal_lahir' => $_POST['tanggal_lahir'],
            'id_pengenal'   => $_POST['id_pengenal'],
            'jenis_id'      => $_POST['jenis_id'],
            'status'        => $statusBaru,
        ]);
        if ($ok) {
            flashRedirect('success', "Status anggota berhasil diubah menjadi <strong>$statusBaru</strong>.");
        } else {
            flashRedirect('error', 'Gagal mengubah status anggota.');
        }
    }
}

// ── DATA ─────────────────────────────────────────────────────
$search  = sanitize($_GET['search'] ?? '');
$statusF = sanitize($_GET['status'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$filters = [];
if ($search)  $filters['search'] = $search;
if ($statusF) $filters['status'] = $statusF;

$semuaAnggota = $anggotaModel->getAll($filters);
$total        = count($semuaAnggota);
$totalPage    = ceil($total / $perPage);
$anggotaList  = array_slice($semuaAnggota, ($page - 1) * $perPage, $perPage);
$stats        = $anggotaModel->getStatistics();

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">

    <!-- Page Header -->
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1 class="page-title">Manajemen Anggota</h1>
                <p class="page-subtitle">Kelola data anggota perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
                    <span class="breadcrumb-item active">Anggota</span>
                </div>
            </div>
            <button class="btn btn-primary" onclick="openModal('modalTambah')">
                <i class="fas fa-user-plus"></i> Tambah Anggota
            </button>
        </div>
    </div>

    <!-- Alert -->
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
            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
            <div class="stat-details"><h3><?= $stats['total'] ?></h3><p>Total Anggota</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
            <div class="stat-details"><h3><?= $stats['aktif'] ?></h3><p>Anggota Aktif</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon pink"><i class="fas fa-user-times"></i></div>
            <div class="stat-details"><h3><?= $stats['nonaktif'] ?></h3><p>Non-Aktif</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-user-plus"></i></div>
            <div class="stat-details"><h3><?= $stats['baru_bulan_ini'] ?></h3><p>Daftar Bulan Ini</p></div>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-body">
            <form method="GET" style="display:grid;grid-template-columns:2fr 1fr auto auto;gap:1rem;align-items:flex-end;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Cari Anggota</label>
                    <input type="text" name="search" class="form-input"
                           placeholder="Nama, nomor anggota, email, no HP..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-input">
                        <option value="">Semua Status</option>
                        <option value="Aktif"     <?= $statusF === 'Aktif'     ? 'selected' : '' ?>>Aktif</option>
                        <option value="Non-Aktif" <?= $statusF === 'Non-Aktif' ? 'selected' : '' ?>>Non-Aktif</option>
                        <option value="Suspend"   <?= $statusF === 'Suspend'   ? 'selected' : '' ?>>Suspend</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if ($search || $statusF): ?>
                <a href="anggota.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Reset
                </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-users"></i> Daftar Anggota
                <span style="font-weight:400;color:var(--gray);font-size:.9rem;">
                    (<?= $total ?> data<?= $search ? ", filter: \"$search\"" : '' ?>)
                </span>
            </h3>
            <button class="btn btn-sm btn-secondary" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak
            </button>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width:50px;">#</th>
                            <th>No. Anggota</th>
                            <th>Nama & Kontak</th>
                            <th>Identitas</th>
                            <th>Alamat</th>
                            <th>Tgl Daftar</th>
                            <th style="text-align:center;">Status</th>
                            <th style="width:120px;text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($anggotaList)): ?>
                        <tr><td colspan="8" style="text-align:center;padding:3rem;color:var(--gray);">
                            <i class="fas fa-search" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                            Tidak ada data yang ditemukan
                        </td></tr>
                    <?php else: ?>
                        <?php $no = ($page - 1) * $perPage + 1; foreach ($anggotaList as $a): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($a['no_anggota']) ?></strong></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:.75rem;">
                                    <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary-color),var(--secondary-color));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.95rem;flex-shrink:0;">
                                        <?= strtoupper(mb_substr($a['nama'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div style="font-weight:600;"><?= htmlspecialchars($a['nama']) ?></div>
                                        <div style="font-size:.8rem;color:var(--gray);">
                                            <?= $a['no_hp'] ? '<i class="fas fa-phone" style="margin-right:3px;"></i>' . htmlspecialchars($a['no_hp']) : '' ?>
                                            <?= $a['email'] ? ' &nbsp;<i class="fas fa-envelope" style="margin-right:3px;"></i>' . htmlspecialchars($a['email']) : '' ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-size:.85rem;">
                                <div><?= htmlspecialchars($a['jenis_id']) ?>: <?= htmlspecialchars($a['id_pengenal']) ?></div>
                                <div style="color:var(--gray);">
                                    <?= $a['jenis_kelamin'] === 'L' ? '♂ Laki-laki' : '♀ Perempuan' ?>
                                    &nbsp;·&nbsp; <?= formatTanggal($a['tanggal_lahir']) ?>
                                </div>
                            </td>
                            <td style="font-size:.85rem;color:var(--gray);max-width:160px;">
                                <?= $a['alamat'] ? htmlspecialchars(mb_strimwidth($a['alamat'], 0, 50, '...')) : '-' ?>
                            </td>
                            <td style="font-size:.85rem;"><?= formatTanggal($a['tanggal_daftar']) ?></td>
                            <td style="text-align:center;">
                                <?php
                                $badgeColor = match($a['status']) {
                                    'Aktif'     => 'badge-success',
                                    'Non-Aktif' => 'badge-danger',
                                    default     => 'badge-warning',
                                };
                                ?>
                                <span class="badge <?= $badgeColor ?>"><?= $a['status'] ?></span>
                            </td>
                            <td>
                                <div class="btn-group" style="justify-content:center;">
                                    <button class="btn btn-icon btn-sm btn-info" title="Detail"
                                        onclick="openDetail(<?= htmlspecialchars(json_encode($a)) ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-icon btn-sm btn-warning" title="Edit"
                                        onclick="openEdit(<?= htmlspecialchars(json_encode($a)) ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($a['status'] === 'Aktif'): ?>
                                    <button class="btn btn-icon btn-sm btn-danger" title="Nonaktifkan"
                                        onclick="openToggle(<?= htmlspecialchars(json_encode($a)) ?>, 'Non-Aktif')">
                                        <i class="fas fa-user-slash"></i>
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-icon btn-sm btn-success" title="Aktifkan"
                                        onclick="openToggle(<?= htmlspecialchars(json_encode($a)) ?>, 'Aktif')"
                                        style="background:var(--success);">
                                        <i class="fas fa-user-check"></i>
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

        <!-- Pagination -->
        <?php if ($totalPage > 1): ?>
        <div class="card-body" style="border-top:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <div style="color:var(--gray);font-size:.9rem;">
                Menampilkan <?= min(($page-1)*$perPage+1, $total) ?>–<?= min($page*$perPage, $total) ?> dari <?= $total ?> data
            </div>
            <div style="display:flex;gap:.4rem;">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusF) ?>"
                   class="btn btn-sm btn-secondary"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>
                <?php for ($i = max(1,$page-2); $i <= min($totalPage,$page+2); $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusF) ?>"
                   class="btn btn-sm <?= $i===$page ? 'btn-primary' : 'btn-secondary' ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPage): ?>
                <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($statusF) ?>"
                   class="btn btn-sm btn-secondary"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ═══════════ MODAL TAMBAH ═══════════ -->
<div id="modalTambah" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;overflow-y:auto;padding:1rem;">
    <div class="card" style="width:100%;max-width:640px;margin:auto;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-user-plus"></i> Tambah Anggota Baru</h3>
            <button onclick="closeModal('modalTambah')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div style="background:var(--bg-light);border-radius:8px;padding:1rem;margin-bottom:1.25rem;">
                    <div style="font-size:.8rem;font-weight:600;color:var(--gray);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.75rem;">
                        <i class="fas fa-id-card"></i> Data Pribadi
                    </div>
                    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1rem;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Nama Lengkap <span style="color:var(--danger)">*</span></label>
                            <input type="text" name="nama" class="form-input" required placeholder="Nama sesuai identitas">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Jenis Kelamin <span style="color:var(--danger)">*</span></label>
                            <select name="jenis_kelamin" class="form-input" required>
                                <option value="">Pilih...</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-top:1rem;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Tanggal Lahir <span style="color:var(--danger)">*</span></label>
                            <input type="date" name="tanggal_lahir" class="form-input" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">No. HP</label>
                            <input type="text" name="no_hp" class="form-input" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:1rem;margin-bottom:0;">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" placeholder="email@contoh.com">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 2fr;gap:1rem;margin-top:1rem;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Jenis ID <span style="color:var(--danger)">*</span></label>
                            <select name="jenis_id" class="form-input">
                                <option value="KTP">KTP</option>
                                <option value="SIM">SIM</option>
                                <option value="Passport">Passport</option>
                                <option value="KTM">KTM</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Nomor Identitas <span style="color:var(--danger)">*</span></label>
                            <input type="text" name="id_pengenal" class="form-input" required placeholder="Nomor KTP / SIM / Passport">
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:1rem;margin-bottom:0;">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-input" rows="2" placeholder="Alamat lengkap..."></textarea>
                    </div>
                </div>
                <div style="background:var(--bg-light);border-radius:8px;padding:1rem;">
                    <div style="font-size:.8rem;font-weight:600;color:var(--gray);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.75rem;">
                        <i class="fas fa-lock"></i> Akun Login
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Username <span style="color:var(--danger)">*</span></label>
                            <input type="text" name="username" class="form-input" required placeholder="Username untuk login">
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label class="form-label">Password <span style="color:var(--danger)">*</span></label>
                            <input type="password" name="password" class="form-input" required placeholder="Min. 6 karakter">
                        </div>
                    </div>
                </div>
                <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1.25rem;">
                    <button type="button" onclick="closeModal('modalTambah')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Daftarkan Anggota</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════ MODAL DETAIL ═══════════ -->
<div id="modalDetail" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:520px;margin:auto;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-id-card"></i> Detail Anggota</h3>
            <button onclick="closeModal('modalDetail')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body" id="detailBody" style="display:grid;gap:.6rem;font-size:.9rem;"></div>
    </div>
</div>

<!-- ═══════════ MODAL EDIT ═══════════ -->
<div id="modalEdit" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;overflow-y:auto;padding:1rem;">
    <div class="card" style="width:100%;max-width:580px;margin:auto;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-edit"></i> Edit Anggota</h3>
            <button onclick="closeModal('modalEdit')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="eId">
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="nama" id="eNama" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis Kelamin <span style="color:var(--danger)">*</span></label>
                        <select name="jenis_kelamin" id="eJK" class="form-input" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Tanggal Lahir <span style="color:var(--danger)">*</span></label>
                        <input type="date" name="tanggal_lahir" id="eTglLahir" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" id="eNoHp" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="eEmail" class="form-input">
                </div>
                <div style="display:grid;grid-template-columns:1fr 2fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Jenis ID</label>
                        <select name="jenis_id" id="eJenisId" class="form-input">
                            <option value="KTP">KTP</option>
                            <option value="SIM">SIM</option>
                            <option value="Passport">Passport</option>
                            <option value="KTM">KTM</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nomor Identitas</label>
                        <input type="text" name="id_pengenal" id="eIdPengenal" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" id="eAlamat" class="form-input" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="eStatus" class="form-input">
                        <option value="Aktif">Aktif</option>
                        <option value="Non-Aktif">Non-Aktif</option>
                        <option value="Suspend">Suspend</option>
                    </select>
                </div>
                <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1rem;">
                    <button type="button" onclick="closeModal('modalEdit')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════ MODAL TOGGLE STATUS ═══════════ -->
<div id="modalToggle" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:400px;margin:auto;text-align:center;">
        <div class="card-body" style="padding:2rem;">
            <div id="toggleIcon" style="font-size:3rem;margin-bottom:1rem;"></div>
            <h3 id="toggleJudul" style="margin-bottom:.5rem;"></h3>
            <p id="togglePesan" style="color:var(--gray);margin-bottom:1.5rem;"></p>
            <form method="POST">
                <input type="hidden" name="action"        value="toggle_status">
                <input type="hidden" name="id"            id="tId">
                <input type="hidden" name="status_baru"   id="tStatusBaru">
                <input type="hidden" name="nama_anggota"  id="tNama">
                <input type="hidden" name="jenis_kelamin" id="tJK">
                <input type="hidden" name="tanggal_lahir" id="tTglLahir">
                <input type="hidden" name="id_pengenal"   id="tIdPengenal">
                <input type="hidden" name="jenis_id"      id="tJenisId">
                <div style="display:flex;gap:.75rem;justify-content:center;">
                    <button type="button" onclick="closeModal('modalToggle')" class="btn btn-secondary">Batal</button>
                    <button type="submit" id="tBtn" class="btn btn-danger">Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

function openDetail(a) {
    const row = (label, val) => val
        ? `<div style="display:grid;grid-template-columns:140px 1fr;gap:.5rem;padding:.5rem 0;border-bottom:1px solid var(--border-color);">
               <span style="color:var(--gray);font-size:.85rem;">${label}</span>
               <span style="font-weight:500;">${val}</span>
           </div>` : '';
    document.getElementById('detailBody').innerHTML =
        row('No. Anggota',   a.no_anggota) +
        row('Nama',          a.nama) +
        row('Jenis Kelamin', a.jenis_kelamin === 'L' ? '♂ Laki-laki' : '♀ Perempuan') +
        row('Tanggal Lahir', a.tanggal_lahir) +
        row(a.jenis_id,      a.id_pengenal) +
        row('No. HP',        a.no_hp) +
        row('Email',         a.email) +
        row('Alamat',        a.alamat) +
        row('Tgl Daftar',    a.tanggal_daftar) +
        row('Status',        a.status);
    openModal('modalDetail');
}

function openEdit(a) {
    document.getElementById('eId').value         = a.id;
    document.getElementById('eNama').value       = a.nama;
    document.getElementById('eJK').value         = a.jenis_kelamin;
    document.getElementById('eTglLahir').value   = a.tanggal_lahir;
    document.getElementById('eNoHp').value       = a.no_hp    ?? '';
    document.getElementById('eEmail').value      = a.email    ?? '';
    document.getElementById('eJenisId').value    = a.jenis_id ?? 'KTP';
    document.getElementById('eIdPengenal').value = a.id_pengenal ?? '';
    document.getElementById('eAlamat').value     = a.alamat   ?? '';
    document.getElementById('eStatus').value     = a.status;
    openModal('modalEdit');
}

function openToggle(a, statusBaru) {
    const nonaktif = statusBaru === 'Non-Aktif';
    document.getElementById('tId').value         = a.id;
    document.getElementById('tStatusBaru').value = statusBaru;
    document.getElementById('tNama').value        = a.nama;
    document.getElementById('tJK').value          = a.jenis_kelamin;
    document.getElementById('tTglLahir').value    = a.tanggal_lahir;
    document.getElementById('tIdPengenal').value  = a.id_pengenal;
    document.getElementById('tJenisId').value     = a.jenis_id;
    document.getElementById('toggleIcon').innerHTML = nonaktif
        ? '<i class="fas fa-user-slash" style="color:var(--danger)"></i>'
        : '<i class="fas fa-user-check" style="color:var(--success)"></i>';
    document.getElementById('toggleJudul').textContent = nonaktif ? 'Nonaktifkan Anggota?' : 'Aktifkan Anggota?';
    document.getElementById('togglePesan').innerHTML   = nonaktif
        ? `Anggota <strong>${a.nama}</strong> tidak bisa login dan meminjam buku.`
        : `Anggota <strong>${a.nama}</strong> dapat kembali menggunakan layanan perpustakaan.`;
    const btn = document.getElementById('tBtn');
    btn.className        = nonaktif ? 'btn btn-danger' : 'btn btn-success';
    btn.style.background = nonaktif ? '' : 'var(--success)';
    btn.textContent      = nonaktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan';
    openModal('modalToggle');
}

document.querySelectorAll('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
