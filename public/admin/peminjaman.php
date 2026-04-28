<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/PeminjamanModel.php';
require_once __DIR__ . '/../../models/AnggotaModel.php';
require_once __DIR__ . '/../../models/BukuModel.php';

Auth::checkRole(['admin', 'petugas']);

$pageTitle    = 'Peminjaman Buku';
$userName = Session::getUserName();
$userRole = Session::getUserRole();
$model        = new PeminjamanModel();
$anggotaModel = new AnggotaModel();
$bukuModel    = new BukuModel();

Session::start();
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function flashRedirect($type, $msg, $url = 'peminjaman.php') {
    $_SESSION["flash_$type"] = $msg;
    header("Location: $url");
    exit;
}

// ── HANDLE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $anggotaId = (int)($_POST['anggota_id'] ?? 0);
        $bukuIds   = $_POST['buku_ids'] ?? [];
        $tglPinjam = $_POST['tanggal_pinjam']  ?? date('Y-m-d');
        $durasi    = (int)($_POST['durasi_hari'] ?? 7);
        $ket       = trim($_POST['keterangan']  ?? '');

        if (!$anggotaId || empty($bukuIds)) {
            flashRedirect('error', 'Pilih anggota dan minimal 1 buku.');
        }

        $tglKembali = date('Y-m-d', strtotime("$tglPinjam +$durasi days"));
        $kode       = $model->generateKode();

        $result = $model->create([
            'kode_peminjaman' => $kode,
            'anggota_id'      => $anggotaId,
            'petugas_id'      => Session::getUserId(),
            'tanggal_pinjam'  => $tglPinjam,
            'tanggal_kembali' => $tglKembali,
            'keterangan'      => sanitize($ket),
        ], $bukuIds);

        if ($result) {
            flashRedirect('success', "Peminjaman <strong>$kode</strong> berhasil dicatat. Wajib kembali: <strong>" . formatTanggal($tglKembali) . "</strong>");
        } else {
            flashRedirect('error', 'Gagal mencatat peminjaman. Pastikan stok buku tersedia.');
        }

    } elseif ($action === 'batal') {
        $id = (int)($_POST['id'] ?? 0);
        $ok = $model->updateStatus($id, 'Dibatalkan');
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Peminjaman berhasil dibatalkan.' : 'Gagal membatalkan peminjaman.');
    }
}

// ── DATA ─────────────────────────────────────────────────────
$search    = sanitize($_GET['search'] ?? '');
$statusF   = sanitize($_GET['status'] ?? '');
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = 10;

$filters = [];
if ($search)  $filters['search'] = $search;
if ($statusF) $filters['status'] = $statusF;

$model->autoUpdateTerlambat();
$semuaData = $model->getAll($filters);
$total     = count($semuaData);
$totalPage = ceil($total / $perPage);
$dataList  = array_slice($semuaData, ($page-1)*$perPage, $perPage);
$stats     = $model->getStatistics();

// Data untuk form tambah
$anggotaList = $anggotaModel->getAll(['status' => 'Aktif']);
$bukuList    = $bukuModel->getAll(['tersedia' => true]);

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1 class="page-title">Peminjaman Buku</h1>
                <p class="page-subtitle">Kelola transaksi peminjaman buku perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
                    <span class="breadcrumb-item active">Peminjaman</span>
                </div>
            </div>
            <button class="btn btn-primary" onclick="openModal('modalTambah')">
                <i class="fas fa-plus-circle"></i> Peminjaman Baru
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
            <div class="stat-icon blue"><i class="fas fa-book-open"></i></div>
            <div class="stat-details"><h3><?= $stats['dipinjam'] ?? 0 ?></h3><p>Sedang Dipinjam</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon pink"><i class="fas fa-exclamation-circle"></i></div>
            <div class="stat-details"><h3><?= $stats['terlambat'] ?? 0 ?></h3><p>Terlambat</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stat-details"><h3><?= $stats['dikembalikan'] ?? 0 ?></h3><p>Sudah Dikembalikan</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-details"><h3><?= $stats['hari_ini'] ?? 0 ?></h3><p>Dipinjam Hari Ini</p></div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-body">
            <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="margin:0;flex:1;min-width:200px;">
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-input"
                           placeholder="Kode, nama anggota, no anggota..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-input">
                        <option value="">Semua</option>
                        <option value="Dipinjam"    <?= $statusF==='Dipinjam'    ?'selected':'' ?>>Dipinjam</option>
                        <option value="Terlambat"   <?= $statusF==='Terlambat'   ?'selected':'' ?>>Terlambat</option>
                        <option value="Dikembalikan"<?= $statusF==='Dikembalikan'?'selected':'' ?>>Dikembalikan</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
                <?php if ($search || $statusF): ?>
                <a href="peminjaman.php" class="btn btn-secondary"><i class="fas fa-times"></i> Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> Data Peminjaman (<?= $total ?>)</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Anggota</th>
                        <th>Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th style="text-align:center;">Status</th>
                        <th style="width:100px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataList)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:3rem;color:var(--gray);">
                        <i class="fas fa-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                        Tidak ada data peminjaman
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($dataList as $p): ?>
                    <?php
                    $sc = match($p['status']) {
                        'Dipinjam'    => 'badge-info',
                        'Terlambat'   => 'badge-danger',
                        'Dikembalikan'=> 'badge-success',
                        default       => 'badge-secondary',
                    };
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($p['kode_peminjaman']) ?></strong></td>
                        <td>
                            <div style="font-weight:600;"><?= htmlspecialchars($p['nama_anggota']) ?></div>
                            <div style="font-size:.78rem;color:var(--gray);"><?= $p['no_anggota'] ?></div>
                        </td>
                        <td style="max-width:180px;">
                            <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                                 title="<?= htmlspecialchars($p['judul_buku'] ?? '') ?>">
                                <?= htmlspecialchars(mb_strimwidth($p['judul_buku'] ?? '-', 0, 35, '...')) ?>
                            </div>
                            <div style="font-size:.75rem;color:var(--gray);"><?= $p['jumlah_buku'] ?> buku</div>
                        </td>
                        <td style="font-size:.875rem;"><?= formatTanggal($p['tanggal_pinjam']) ?></td>
                        <td style="font-size:.875rem;">
                            <?= formatTanggal($p['tanggal_kembali']) ?>
                            <?php if ($p['hari_terlambat'] > 0 && $p['status'] !== 'Dikembalikan'): ?>
                            <div style="font-size:.75rem;color:var(--danger);font-weight:600;">
                                +<?= $p['hari_terlambat'] ?> hari
                            </div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;">
                            <span class="badge <?= $sc ?>"><?= strtoupper($p['status']) ?></span>
                        </td>
                        <td>
                            <div class="btn-group" style="justify-content:center;">
                                <a href="pengembalian.php?peminjaman_id=<?= $p['id'] ?>"
                                   class="btn btn-icon btn-sm btn-success" title="Proses Pengembalian"
                                   <?= in_array($p['status'],['Dikembalikan','Dibatalkan']) ? 'style="opacity:.4;pointer-events:none;"' : '' ?>>
                                    <i class="fas fa-undo-alt"></i>
                                </a>
                                <?php if ($p['status'] === 'Dipinjam'): ?>
                                <button class="btn btn-icon btn-sm btn-danger" title="Batalkan"
                                    onclick="batalkan(<?= $p['id'] ?>, '<?= htmlspecialchars($p['kode_peminjaman']) ?>')">
                                    <i class="fas fa-ban"></i>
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
        <?php if ($totalPage > 1): ?>
        <div class="card-body" style="border-top:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <div style="color:var(--gray);font-size:.9rem;">
                Menampilkan <?= min(($page-1)*$perPage+1,$total) ?>–<?= min($page*$perPage,$total) ?> dari <?= $total ?>
            </div>
            <div style="display:flex;gap:.4rem;">
                <?php if ($page>1): ?><a href="?page=<?=$page-1?>&search=<?=urlencode($search)?>&status=<?=urlencode($statusF)?>" class="btn btn-sm btn-secondary"><i class="fas fa-chevron-left"></i></a><?php endif; ?>
                <?php for($i=max(1,$page-2);$i<=min($totalPage,$page+2);$i++): ?>
                <a href="?page=<?=$i?>&search=<?=urlencode($search)?>&status=<?=urlencode($statusF)?>" class="btn btn-sm <?=$i===$page?'btn-primary':'btn-secondary'?>"><?=$i?></a>
                <?php endfor; ?>
                <?php if ($page<$totalPage): ?><a href="?page=<?=$page+1?>&search=<?=urlencode($search)?>&status=<?=urlencode($statusF)?>" class="btn btn-sm btn-secondary"><i class="fas fa-chevron-right"></i></a><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah Peminjaman -->
<div id="modalTambah" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;overflow-y:auto;padding:1rem;">
    <div class="card" style="width:100%;max-width:620px;margin:auto;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-plus-circle"></i> Peminjaman Baru</h3>
            <button onclick="closeModal('modalTambah')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="tambah">

                <div class="form-group">
                    <label class="form-label">Anggota <span style="color:var(--danger)">*</span></label>
                    <select name="anggota_id" class="form-input" required>
                        <option value="">-- Pilih Anggota --</option>
                        <?php foreach ($anggotaList as $a): ?>
                        <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['no_anggota'].' - '.$a['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Buku yang Dipinjam <span style="color:var(--danger)">*</span></label>
                    <div style="border:1px solid var(--border-color);border-radius:8px;max-height:200px;overflow-y:auto;padding:.5rem;">
                        <?php if (empty($bukuList)): ?>
                        <div style="text-align:center;padding:1rem;color:var(--gray);">Tidak ada buku tersedia</div>
                        <?php else: ?>
                        <?php foreach ($bukuList as $b): ?>
                        <label style="display:flex;align-items:center;gap:.6rem;padding:.4rem .5rem;cursor:pointer;border-radius:6px;" onmouseover="this.style.background='var(--bg-light)'" onmouseout="this.style.background=''">
                            <input type="checkbox" name="buku_ids[]" value="<?= $b['id'] ?>" style="width:16px;height:16px;">
                            <span style="flex:1;font-size:.875rem;"><?= htmlspecialchars($b['judul']) ?></span>
                            <span style="font-size:.78rem;color:var(--success);font-weight:600;"><?= $b['jumlah_tersedia'] ?> tersedia</span>
                        </label>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Tanggal Pinjam</label>
                        <input type="date" name="tanggal_pinjam" class="form-input" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Durasi (hari)</label>
                        <select name="durasi_hari" class="form-input">
                            <option value="7">7 hari (1 minggu)</option>
                            <option value="14" selected>14 hari (2 minggu)</option>
                            <option value="21">21 hari (3 minggu)</option>
                            <option value="30">30 hari (1 bulan)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-input" rows="2" placeholder="Catatan tambahan..."></textarea>
                </div>

                <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1rem;">
                    <button type="button" onclick="closeModal('modalTambah')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Catat Peminjaman</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Batal -->
<div id="modalBatal" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:400px;margin:auto;text-align:center;">
        <div class="card-body" style="padding:2rem;">
            <div style="font-size:3rem;color:var(--danger);margin-bottom:1rem;"><i class="fas fa-ban"></i></div>
            <h3 style="margin-bottom:.5rem;">Batalkan Peminjaman?</h3>
            <p style="color:var(--gray);margin-bottom:1.5rem;">Kode: <strong id="batalKode"></strong><br>Stok buku akan dikembalikan.</p>
            <form method="POST">
                <input type="hidden" name="action" value="batal">
                <input type="hidden" name="id" id="batalId">
                <div style="display:flex;gap:.75rem;justify-content:center;">
                    <button type="button" onclick="closeModal('modalBatal')" class="btn btn-secondary">Tidak</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-ban"></i> Ya, Batalkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function batalkan(id, kode) {
    document.getElementById('batalId').value         = id;
    document.getElementById('batalKode').textContent = kode;
    openModal('modalBatal');
}
document.querySelectorAll('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
