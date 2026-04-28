<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/PengembalianModel.php';
require_once __DIR__ . '/../../models/PeminjamanModel.php';

Auth::checkRole(["admin", "petugas"]);

$userName = Session::getUserName();
$userRole = Session::getUserRole();

$pageTitle       = 'Pengembalian Buku';
$model           = new PengembalianModel();
$peminjamanModel = new PeminjamanModel();

Session::start();
$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

function flashRedirect($type, $msg, $url = 'pengembalian.php') {
    $_SESSION["flash_$type"] = $msg;
    header("Location: $url");
    exit;
}

// ── HANDLE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'proses') {
        $peminjamanId       = (int)($_POST['peminjaman_id']          ?? 0);
        $tglPengembalian    = $_POST['tanggal_pengembalian']         ?? date('Y-m-d');
        $tglKembaliSeharusnya = $_POST['tanggal_kembali_seharusnya'] ?? '';
        $kondisiKembali     = $_POST['kondisi_kembali']              ?? [];
        $ket                = trim($_POST['keterangan']              ?? '');

        if (!$peminjamanId) flashRedirect('error', 'ID peminjaman tidak valid.');

        $result = $model->proses([
            'peminjaman_id'             => $peminjamanId,
            'petugas_id'                => Session::getUserId(),
            'tanggal_pengembalian'      => $tglPengembalian,
            'tanggal_kembali_seharusnya'=> $tglKembaliSeharusnya,
            'kondisi_kembali'           => $kondisiKembali,
            'keterangan'                => sanitize($ket),
        ]);

        if ($result['success']) {
            $msg = 'Pengembalian berhasil dicatat.';
            if ($result['total_denda'] > 0) {
                $msg .= " Terlambat <strong>{$result['keterlambatan']} hari</strong>."
                      . " Denda: <strong>Rp " . number_format($result['total_denda'],0,',','.') . "</strong>";
            }
            flashRedirect('success', $msg);
        } else {
            flashRedirect('error', 'Gagal memproses pengembalian: ' . ($result['error'] ?? ''));
        }
    }
}

// ── DATA ─────────────────────────────────────────────────────
$search   = sanitize($_GET['search'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;

$filters = [];
if ($search) $filters['search'] = $search;

$semuaData = $model->getAll($filters);
$total     = count($semuaData);
$totalPage = ceil($total / $perPage);
$dataList  = array_slice($semuaData, ($page-1)*$perPage, $perPage);
$stats     = $model->getStatistics();

// Kalau dari halaman peminjaman langsung ke form
$peminjamanId    = (int)($_GET['peminjaman_id'] ?? 0);
$peminjamanData  = null;
$detailPeminjaman= [];
if ($peminjamanId) {
    $peminjamanData   = $peminjamanModel->getById($peminjamanId);
    $detailPeminjaman = $peminjamanModel->getDetailByPeminjamanId($peminjamanId);
}

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1 class="page-title">Pengembalian Buku</h1>
                <p class="page-subtitle">Proses pengembalian dan perhitungan denda</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
                    <span class="breadcrumb-item active">Pengembalian</span>
                </div>
            </div>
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

    <!-- Form proses pengembalian (jika dari link peminjaman) -->
    <?php if ($peminjamanData && in_array($peminjamanData['status'], ['Dipinjam','Terlambat'])): ?>
    <div class="card" style="margin-bottom:1.5rem;border:2px solid var(--primary-color);">
        <div class="card-header" style="background:rgba(59,130,246,.05);">
            <h3 class="card-title" style="color:var(--primary-color);">
                <i class="fas fa-undo-alt"></i> Proses Pengembalian: <?= htmlspecialchars($peminjamanData['kode_peminjaman']) ?>
            </h3>
            <a href="pengembalian.php" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i> Tutup</a>
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.25rem;padding:1rem;background:var(--bg-light);border-radius:8px;">
                <div>
                    <div style="font-size:.8rem;color:var(--gray);">Anggota</div>
                    <div style="font-weight:600;"><?= htmlspecialchars($peminjamanData['nama_anggota']) ?> (<?= $peminjamanData['no_anggota'] ?>)</div>
                </div>
                <div>
                    <div style="font-size:.8rem;color:var(--gray);">Wajib Kembali</div>
                    <div style="font-weight:600;color:<?= strtotime($peminjamanData['tanggal_kembali']) < time() ? 'var(--danger)' : 'var(--success)' ?>;">
                        <?= formatTanggal($peminjamanData['tanggal_kembali']) ?>
                        <?php $terlambat = max(0, (int)((time() - strtotime($peminjamanData['tanggal_kembali']))/86400)); ?>
                        <?php if ($terlambat > 0): ?>
                        <span style="font-size:.8rem;"> (+<?= $terlambat ?> hari terlambat)</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <form method="POST">
                <input type="hidden" name="action"                     value="proses">
                <input type="hidden" name="peminjaman_id"              value="<?= $peminjamanData['id'] ?>">
                <input type="hidden" name="tanggal_kembali_seharusnya" value="<?= $peminjamanData['tanggal_kembali'] ?>">

                <div class="form-group">
                    <label class="form-label">Tanggal Dikembalikan</label>
                    <input type="date" name="tanggal_pengembalian" class="form-input" value="<?= date('Y-m-d') ?>" required
                           onchange="hitungDenda(this.value, '<?= $peminjamanData['tanggal_kembali'] ?>')">
                </div>

                <?php if (!empty($detailPeminjaman)): ?>
                <div class="form-group">
                    <label class="form-label">Kondisi Buku yang Dikembalikan</label>
                    <?php foreach ($detailPeminjaman as $d): ?>
                    <div style="display:flex;align-items:center;gap:1rem;padding:.6rem;background:var(--bg-light);border-radius:8px;margin-bottom:.5rem;">
                        <span style="flex:1;font-size:.875rem;font-weight:500;"><?= htmlspecialchars($d['judul']) ?></span>
                        <select name="kondisi_kembali[<?= $d['id'] ?>]" class="form-input" style="width:140px;">
                            <option value="Baik">Baik</option>
                            <option value="Rusak Ringan">Rusak Ringan</option>
                            <option value="Rusak Berat">Rusak Berat</option>
                            <option value="Hilang">Hilang</option>
                        </select>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div id="dendaInfo" style="display:none;padding:1rem;background:rgba(245,158,11,.1);border-radius:8px;border-left:4px solid var(--warning);margin-bottom:1rem;">
                    <div style="font-weight:600;color:var(--warning);"><i class="fas fa-exclamation-triangle"></i> Denda Keterlambatan</div>
                    <div id="dendaDetail" style="margin-top:.5rem;font-size:.9rem;"></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-input" rows="2" placeholder="Catatan kondisi buku, dll..."></textarea>
                </div>

                <div style="display:flex;gap:.75rem;justify-content:flex-end;">
                    <a href="pengembalian.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-success" style="background:var(--success);">
                        <i class="fas fa-check"></i> Konfirmasi Pengembalian
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php elseif ($peminjamanId && !$peminjamanData): ?>
    <div class="alert" style="background:rgba(239,68,68,.1);color:var(--danger);padding:.85rem 1rem;border-radius:8px;margin-bottom:1.25rem;border-left:4px solid var(--danger);">
        <i class="fas fa-exclamation-circle"></i> Data peminjaman tidak ditemukan.
    </div>
    <?php elseif ($peminjamanData): ?>
    <div class="alert" style="background:rgba(16,185,129,.1);color:var(--success);padding:.85rem 1rem;border-radius:8px;margin-bottom:1.25rem;border-left:4px solid var(--success);">
        <i class="fas fa-info-circle"></i> Peminjaman ini sudah dikembalikan.
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom:1.5rem;">
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-undo-alt"></i></div>
            <div class="stat-details"><h3><?= number_format($stats['total_pengembalian'] ?? 0) ?></h3><p>Total Pengembalian</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-details"><h3><?= $stats['hari_ini'] ?? 0 ?></h3><p>Kembali Hari Ini</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon pink"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-details">
                <h3>Rp <?= number_format($stats['total_denda_terkumpul'] ?? 0, 0, ',', '.') ?></h3>
                <p>Total Denda Terkumpul</p>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-history"></i> Riwayat Pengembalian (<?= $total ?>)</h3>
            <form method="GET" style="display:flex;gap:.5rem;">
                <input type="text" name="search" class="form-input" style="width:220px;"
                       placeholder="Cari kode / nama..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-sm btn-secondary"><i class="fas fa-search"></i></button>
                <?php if ($search): ?><a href="pengembalian.php" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i></a><?php endif; ?>
            </form>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode Pengembalian</th>
                        <th>Kode Pinjam</th>
                        <th>Anggota</th>
                        <th>Tgl Kembali</th>
                        <th style="text-align:center;">Terlambat</th>
                        <th style="text-align:right;">Denda</th>
                        <th style="text-align:center;">Status Denda</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($dataList)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:3rem;color:var(--gray);">
                        <i class="fas fa-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                        Belum ada riwayat pengembalian
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($dataList as $pg): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($pg['kode_pengembalian']) ?></strong></td>
                        <td style="font-size:.85rem;"><?= htmlspecialchars($pg['kode_peminjaman']) ?></td>
                        <td>
                            <div style="font-weight:600;"><?= htmlspecialchars($pg['nama_anggota']) ?></div>
                            <div style="font-size:.78rem;color:var(--gray);"><?= $pg['no_anggota'] ?></div>
                        </td>
                        <td style="font-size:.875rem;"><?= formatTanggal($pg['tanggal_pengembalian']) ?></td>
                        <td style="text-align:center;">
                            <?php if ($pg['keterlambatan_hari'] > 0): ?>
                            <span style="color:var(--danger);font-weight:600;"><?= $pg['keterlambatan_hari'] ?> hari</span>
                            <?php else: ?>
                            <span style="color:var(--success);">Tepat waktu</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;font-weight:600;">
                            <?= $pg['jumlah_denda'] > 0 ? 'Rp '.number_format($pg['jumlah_denda'],0,',','.') : '-' ?>
                        </td>
                        <td style="text-align:center;">
                            <?php if ($pg['jumlah_denda'] > 0): ?>
                            <span class="badge <?= $pg['status_bayar']==='Lunas' ? 'badge-success' : 'badge-danger' ?>">
                                <?= $pg['status_bayar'] ?? 'Belum Lunas' ?>
                            </span>
                            <?php else: ?>
                            <span class="badge badge-success">Tidak Ada Denda</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function hitungDenda(tglDikembalikan, tglSeharusnya) {
    const dendaPerHari = 1000;
    const t1 = new Date(tglSeharusnya);
    const t2 = new Date(tglDikembalikan);
    const selisih = Math.max(0, Math.floor((t2 - t1) / 86400000));
    const total = selisih * dendaPerHari;
    const info = document.getElementById('dendaInfo');
    const detail = document.getElementById('dendaDetail');
    if (selisih > 0) {
        info.style.display = 'block';
        detail.innerHTML = `Terlambat <strong>${selisih} hari</strong> × Rp ${dendaPerHari.toLocaleString('id-ID')}/hari = <strong style="font-size:1.1rem;">Rp ${total.toLocaleString('id-ID')}</strong>`;
    } else {
        info.style.display = 'none';
    }
}
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
