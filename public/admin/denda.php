<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/DendaModel.php';

Auth::checkRole(["admin", "petugas"]);

$userName = Session::getUserName();
$userRole = Session::getUserRole();

$pageTitle = 'Manajemen Denda';
$model     = new DendaModel();

Session::start();
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function flashRedirect($type, $msg, $url = 'denda.php') {
    $_SESSION["flash_$type"] = $msg;
    header("Location: $url");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'bayar') {
        $id  = (int)($_POST['id'] ?? 0);
        $ok  = $model->bayar($id, [
            'tanggal_bayar' => $_POST['tanggal_bayar'] ?? date('Y-m-d'),
            'metode_bayar'  => $_POST['metode_bayar']  ?? 'Tunai',
            'petugas_id'    => Session::getUserId(),
            'keterangan'    => sanitize($_POST['keterangan'] ?? ''),
        ]);
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Denda berhasil dibayar / dilunasi.' : 'Gagal memproses pembayaran.');

    } elseif ($action === 'bebaskan') {
        $id  = (int)($_POST['id'] ?? 0);
        $ok  = $model->bebaskan($id, Session::getUserId(), sanitize($_POST['keterangan'] ?? ''));
        flashRedirect($ok ? 'success' : 'error',
            $ok ? 'Denda berhasil dibebaskan.' : 'Gagal membebaskan denda.');
    }
}

$search   = sanitize($_GET['search'] ?? '');
$statusF  = sanitize($_GET['status'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;

$filters = [];
if ($search)  $filters['search']      = $search;
if ($statusF) $filters['status_bayar']= $statusF;

$semuaData = $model->getAll($filters);
$total     = count($semuaData);
$totalPage = ceil($total / $perPage);
$dataList  = array_slice($semuaData, ($page-1)*$perPage, $perPage);
$stats     = $model->getStatistics();

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <h1 class="page-title">Manajemen Denda</h1>
        <p class="page-subtitle">Kelola denda keterlambatan pengembalian buku</p>
        <div class="breadcrumb">
            <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
            <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
            <span class="breadcrumb-item active">Denda</span>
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
            <div class="stat-icon pink"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-details">
                <h3>Rp <?= number_format($stats['total_denda'] ?? 0, 0, ',', '.') ?></h3>
                <p>Total Denda</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stat-details">
                <h3>Rp <?= number_format($stats['sudah_lunas'] ?? 0, 0, ',', '.') ?></h3>
                <p>Sudah Lunas</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-exclamation-circle"></i></div>
            <div class="stat-details">
                <h3>Rp <?= number_format($stats['belum_lunas'] ?? 0, 0, ',', '.') ?></h3>
                <p>Belum Lunas</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-user-clock"></i></div>
            <div class="stat-details">
                <h3><?= $stats['jumlah_belum_lunas'] ?? 0 ?></h3>
                <p>Anggota Belum Bayar</p>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-body">
            <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="margin:0;flex:1;min-width:200px;">
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-input"
                           placeholder="Nama anggota, kode denda..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-input">
                        <option value="">Semua</option>
                        <option value="Belum Lunas" <?= $statusF==='Belum Lunas'?'selected':'' ?>>Belum Lunas</option>
                        <option value="Lunas"       <?= $statusF==='Lunas'      ?'selected':'' ?>>Lunas</option>
                        <option value="Dibebaskan"  <?= $statusF==='Dibebaskan' ?'selected':'' ?>>Dibebaskan</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Filter</button>
                <?php if ($search || $statusF): ?>
                <a href="denda.php" class="btn btn-secondary"><i class="fas fa-times"></i> Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list-alt"></i> Data Denda (<?= $total ?>)</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Denda</th>
                        <th>Anggota</th>
                        <th>Terlambat</th>
                        <th style="text-align:right;">Jumlah Denda</th>
                        <th style="text-align:center;">Status</th>
                        <th>Tgl Bayar</th>
                        <th style="width:130px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataList)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:3rem;color:var(--gray);">
                        <i class="fas fa-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                        Tidak ada data denda
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($dataList as $d): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($d['kode_denda']) ?></strong></td>
                        <td>
                            <div style="font-weight:600;"><?= htmlspecialchars($d['nama_anggota']) ?></div>
                            <div style="font-size:.78rem;color:var(--gray);"><?= $d['no_anggota'] ?></div>
                        </td>
                        <td style="color:var(--danger);font-weight:600;"><?= $d['keterlambatan_hari'] ?> hari</td>
                        <td style="text-align:right;font-weight:700;color:var(--danger);">
                            Rp <?= number_format($d['jumlah_denda'], 0, ',', '.') ?>
                        </td>
                        <td style="text-align:center;">
                            <?php
                            $sc = match($d['status_bayar']) {
                                'Lunas'      => 'badge-success',
                                'Dibebaskan' => 'badge-warning',
                                default      => 'badge-danger',
                            };
                            ?>
                            <span class="badge <?= $sc ?>"><?= $d['status_bayar'] ?></span>
                        </td>
                        <td style="font-size:.875rem;">
                            <?= $d['tanggal_bayar'] ? formatTanggal($d['tanggal_bayar']) : '-' ?>
                        </td>
                        <td>
                            <?php if ($d['status_bayar'] === 'Belum Lunas'): ?>
                            <div class="btn-group" style="justify-content:center;">
                                <button class="btn btn-sm btn-success" style="background:var(--success);"
                                    onclick="openBayar(<?= htmlspecialchars(json_encode($d)) ?>)">
                                    <i class="fas fa-money-bill-wave"></i> Bayar
                                </button>
                                <button class="btn btn-sm btn-warning"
                                    onclick="openBebaskan(<?= $d['id'] ?>, '<?= htmlspecialchars($d['nama_anggota']) ?>')">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </div>
                            <?php else: ?>
                            <div style="text-align:center;color:var(--gray);font-size:.82rem;">
                                <?= $d['status_bayar'] === 'Lunas' ? 'Lunas via '.($d['metode_bayar']??'-') : 'Dibebaskan' ?>
                            </div>
                            <?php endif; ?>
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
                <?= min(($page-1)*$perPage+1,$total) ?>–<?= min($page*$perPage,$total) ?> dari <?= $total ?>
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

<!-- Modal Bayar -->
<div id="modalBayar" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:420px;margin:auto;">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-money-bill-wave"></i> Bayar Denda</h3>
            <button onclick="closeModal('modalBayar')" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--gray);"><i class="fas fa-times"></i></button>
        </div>
        <div class="card-body">
            <div id="bayarInfo" style="padding:.75rem;background:var(--bg-light);border-radius:8px;margin-bottom:1rem;font-size:.9rem;"></div>
            <form method="POST">
                <input type="hidden" name="action" value="bayar">
                <input type="hidden" name="id" id="bayarId">
                <div class="form-group">
                    <label class="form-label">Tanggal Bayar</label>
                    <input type="date" name="tanggal_bayar" class="form-input" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Metode Pembayaran</label>
                    <select name="metode_bayar" class="form-input">
                        <option value="Tunai">Tunai</option>
                        <option value="Transfer">Transfer Bank</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" class="form-input" placeholder="Opsional">
                </div>
                <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1rem;">
                    <button type="button" onclick="closeModal('modalBayar')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-success" style="background:var(--success);"><i class="fas fa-check"></i> Konfirmasi Lunas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Bebaskan -->
<div id="modalBebaskan" class="modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;padding:1rem;">
    <div class="card" style="width:100%;max-width:400px;margin:auto;text-align:center;">
        <div class="card-body" style="padding:2rem;">
            <div style="font-size:3rem;color:var(--warning);margin-bottom:1rem;"><i class="fas fa-heart"></i></div>
            <h3 style="margin-bottom:.5rem;">Bebaskan Denda?</h3>
            <p style="color:var(--gray);margin-bottom:1rem;">Denda anggota <strong id="bebaskanNama"></strong> akan dibebaskan.</p>
            <form method="POST">
                <input type="hidden" name="action" value="bebaskan">
                <input type="hidden" name="id" id="bebaskanId">
                <div class="form-group" style="text-align:left;">
                    <label class="form-label">Alasan Pembebasan</label>
                    <input type="text" name="keterangan" class="form-input" placeholder="Alasan membebaskan denda..." required>
                </div>
                <div style="display:flex;gap:.75rem;justify-content:center;margin-top:1rem;">
                    <button type="button" onclick="closeModal('modalBebaskan')" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-heart"></i> Bebaskan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
function openBayar(d) {
    document.getElementById('bayarId').value = d.id;
    document.getElementById('bayarInfo').innerHTML =
        `<strong>${d.nama_anggota}</strong> · Terlambat ${d.keterlambatan_hari} hari<br>
         <span style="font-size:1.1rem;font-weight:700;color:var(--danger);">Rp ${Number(d.jumlah_denda).toLocaleString('id-ID')}</span>`;
    openModal('modalBayar');
}
function openBebaskan(id, nama) {
    document.getElementById('bebaskanId').value         = id;
    document.getElementById('bebaskanNama').textContent = nama;
    openModal('modalBebaskan');
}
document.querySelectorAll('.modal').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
