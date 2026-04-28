<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../config/database.php';

Auth::checkRole(["admin", "petugas"]);

$userName = Session::getUserName();
$userRole = Session::getUserRole();

$pageTitle = 'Laporan';
$database  = new Database();
$db        = $database->connect();

$bulan = $_GET['bulan'] ?? date('Y-m');
$jenis = $_GET['jenis'] ?? 'peminjaman';

// ── Data laporan berdasarkan jenis ────────────────────────────
$data = [];
$judulLaporan = '';

if ($jenis === 'peminjaman') {
    $judulLaporan = 'Laporan Peminjaman';
    $data = $db->prepare("
        SELECT p.kode_peminjaman, p.tanggal_pinjam, p.tanggal_kembali, p.status,
               a.nama as nama_anggota, a.no_anggota,
               GROUP_CONCAT(b.judul SEPARATOR ', ') as judul_buku,
               COUNT(dp.id) as jumlah_buku
        FROM peminjaman p
        JOIN anggota a ON p.anggota_id = a.id
        LEFT JOIN detail_peminjaman dp ON p.id = dp.peminjaman_id
        LEFT JOIN buku b ON dp.buku_id = b.id
        WHERE DATE_FORMAT(p.tanggal_pinjam, '%Y-%m') = :bulan
        GROUP BY p.id
        ORDER BY p.tanggal_pinjam DESC
    ");
    $data->execute([':bulan' => $bulan]);
    $data = $data->fetchAll(PDO::FETCH_ASSOC);

} elseif ($jenis === 'pengembalian') {
    $judulLaporan = 'Laporan Pengembalian';
    $data = $db->prepare("
        SELECT pg.kode_pengembalian, pg.tanggal_pengembalian, pg.keterlambatan_hari,
               pg.total_denda, p.kode_peminjaman,
               a.nama as nama_anggota, a.no_anggota
        FROM pengembalian pg
        JOIN peminjaman p ON pg.peminjaman_id = p.id
        JOIN anggota a ON p.anggota_id = a.id
        WHERE DATE_FORMAT(pg.tanggal_pengembalian, '%Y-%m') = :bulan
        ORDER BY pg.tanggal_pengembalian DESC
    ");
    $data->execute([':bulan' => $bulan]);
    $data = $data->fetchAll(PDO::FETCH_ASSOC);

} elseif ($jenis === 'denda') {
    $judulLaporan = 'Laporan Denda';
    $data = $db->prepare("
        SELECT d.kode_denda, d.jumlah_denda, d.status_bayar, d.tanggal_bayar, d.metode_bayar,
               a.nama as nama_anggota, a.no_anggota,
               pg.keterlambatan_hari
        FROM denda d
        JOIN pengembalian pg ON d.pengembalian_id = pg.id
        JOIN peminjaman p ON pg.peminjaman_id = p.id
        JOIN anggota a ON p.anggota_id = a.id
        WHERE DATE_FORMAT(pg.tanggal_pengembalian, '%Y-%m') = :bulan
        ORDER BY d.id DESC
    ");
    $data->execute([':bulan' => $bulan]);
    $data = $data->fetchAll(PDO::FETCH_ASSOC);

} elseif ($jenis === 'buku') {
    $judulLaporan = 'Laporan Koleksi Buku';
    $data = $db->query("
        SELECT b.kode_buku, b.judul, b.pengarang, b.penerbit, b.tahun_terbit,
               k.nama_kategori, b.jumlah_buku, b.jumlah_tersedia,
               COUNT(dp.id) as total_dipinjam
        FROM buku b
        LEFT JOIN kategori k ON b.kategori_id = k.id
        LEFT JOIN detail_peminjaman dp ON b.id = dp.buku_id
        GROUP BY b.id
        ORDER BY b.judul ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

// Summary
$summary = [];
if ($jenis === 'peminjaman') {
    $summary = [
        'Total'       => count($data),
        'Dipinjam'    => count(array_filter($data, fn($d) => $d['status']==='Dipinjam')),
        'Terlambat'   => count(array_filter($data, fn($d) => $d['status']==='Terlambat')),
        'Dikembalikan'=> count(array_filter($data, fn($d) => $d['status']==='Dikembalikan')),
    ];
} elseif ($jenis === 'denda') {
    $lunas = array_filter($data, fn($d) => $d['status_bayar']==='Lunas');
    $summary = [
        'Total Denda' => 'Rp '.number_format(array_sum(array_column($data,'jumlah_denda')),0,',','.'),
        'Lunas'       => 'Rp '.number_format(array_sum(array_column(array_values($lunas),'jumlah_denda')),0,',','.'),
        'Belum Lunas' => count(array_filter($data, fn($d) => $d['status_bayar']==='Belum Lunas')).' item',
    ];
}

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:start;">
            <div>
                <h1 class="page-title">Laporan</h1>
                <p class="page-subtitle">Cetak dan ekspor laporan perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
                    <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
                    <span class="breadcrumb-item active">Laporan</span>
                </div>
            </div>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <!-- Filter -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="card-body">
            <form method="GET" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Jenis Laporan</label>
                    <select name="jenis" class="form-input" onchange="this.form.submit()">
                        <option value="peminjaman"  <?= $jenis==='peminjaman' ?'selected':'' ?>>Peminjaman</option>
                        <option value="pengembalian"<?= $jenis==='pengembalian'?'selected':'' ?>>Pengembalian</option>
                        <option value="denda"       <?= $jenis==='denda'      ?'selected':'' ?>>Denda</option>
                        <option value="buku"        <?= $jenis==='buku'       ?'selected':'' ?>>Koleksi Buku</option>
                    </select>
                </div>
                <?php if ($jenis !== 'buku'): ?>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Bulan</label>
                    <input type="month" name="bulan" class="form-input" value="<?= $bulan ?>">
                </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-filter"></i> Tampilkan</button>
            </form>
        </div>
    </div>

    <!-- Summary -->
    <?php if (!empty($summary)): ?>
    <div style="display:flex;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <?php foreach ($summary as $label => $val): ?>
        <div class="card" style="flex:1;min-width:120px;">
            <div class="card-body" style="text-align:center;padding:1rem;">
                <div style="font-size:1.4rem;font-weight:700;color:var(--primary-color);"><?= $val ?></div>
                <div style="font-size:.8rem;color:var(--gray);"><?= $label ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Tabel Laporan -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-file-alt"></i> <?= $judulLaporan ?>
                <?= $jenis !== 'buku' ? '— '.date('F Y', strtotime($bulan.'-01')) : '' ?>
                <span style="font-weight:400;color:var(--gray);font-size:.9rem;">(<?= count($data) ?> data)</span>
            </h3>
        </div>
        <div class="card-body" style="padding:0;overflow-x:auto;">

        <?php if (empty($data)): ?>
            <div style="text-align:center;padding:3rem;color:var(--gray);">
                <i class="fas fa-file-excel" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
                Tidak ada data untuk periode ini
            </div>

        <?php elseif ($jenis === 'peminjaman'): ?>
            <table class="table">
                <thead><tr><th>#</th><th>Kode</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th></tr></thead>
                <tbody>
                <?php $no=1; foreach ($data as $d): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($d['kode_peminjaman']) ?></strong></td>
                    <td><?= htmlspecialchars($d['nama_anggota']) ?><br><small style="color:var(--gray)"><?= $d['no_anggota'] ?></small></td>
                    <td style="max-width:180px;font-size:.85rem;"><?= htmlspecialchars(mb_strimwidth($d['judul_buku']??'-',0,50,'...')) ?></td>
                    <td style="font-size:.85rem;"><?= formatTanggal($d['tanggal_pinjam']) ?></td>
                    <td style="font-size:.85rem;"><?= formatTanggal($d['tanggal_kembali']) ?></td>
                    <td><span class="badge <?= match($d['status']){'Dipinjam'=>'badge-info','Terlambat'=>'badge-danger','Dikembalikan'=>'badge-success',default=>'badge-secondary'} ?>"><?= $d['status'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        <?php elseif ($jenis === 'pengembalian'): ?>
            <table class="table">
                <thead><tr><th>#</th><th>Kode</th><th>Kode Pinjam</th><th>Anggota</th><th>Tgl Kembali</th><th>Terlambat</th><th>Denda</th></tr></thead>
                <tbody>
                <?php $no=1; foreach ($data as $d): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($d['kode_pengembalian']) ?></strong></td>
                    <td style="font-size:.85rem;"><?= htmlspecialchars($d['kode_peminjaman']) ?></td>
                    <td><?= htmlspecialchars($d['nama_anggota']) ?></td>
                    <td style="font-size:.85rem;"><?= formatTanggal($d['tanggal_pengembalian']) ?></td>
                    <td style="color:<?= $d['keterlambatan_hari']>0?'var(--danger)':'var(--success)' ?>;font-weight:600;">
                        <?= $d['keterlambatan_hari']>0 ? $d['keterlambatan_hari'].' hari' : 'Tepat waktu' ?>
                    </td>
                    <td style="font-weight:600;"><?= $d['total_denda']>0 ? 'Rp '.number_format($d['total_denda'],0,',','.') : '-' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        <?php elseif ($jenis === 'denda'): ?>
            <table class="table">
                <thead><tr><th>#</th><th>Kode Denda</th><th>Anggota</th><th>Terlambat</th><th>Jumlah</th><th>Status</th><th>Tgl Bayar</th><th>Metode</th></tr></thead>
                <tbody>
                <?php $no=1; foreach ($data as $d): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($d['kode_denda']) ?></strong></td>
                    <td><?= htmlspecialchars($d['nama_anggota']) ?></td>
                    <td style="color:var(--danger);font-weight:600;"><?= $d['keterlambatan_hari'] ?> hari</td>
                    <td style="font-weight:700;color:var(--danger);">Rp <?= number_format($d['jumlah_denda'],0,',','.') ?></td>
                    <td><span class="badge <?= $d['status_bayar']==='Lunas'?'badge-success':($d['status_bayar']==='Dibebaskan'?'badge-warning':'badge-danger') ?>"><?= $d['status_bayar'] ?></span></td>
                    <td style="font-size:.85rem;"><?= $d['tanggal_bayar'] ? formatTanggal($d['tanggal_bayar']) : '-' ?></td>
                    <td style="font-size:.85rem;"><?= $d['metode_bayar'] ?? '-' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

        <?php elseif ($jenis === 'buku'): ?>
            <table class="table">
                <thead><tr><th>#</th><th>Kode</th><th>Judul</th><th>Pengarang</th><th>Kategori</th><th>Stok</th><th>Tersedia</th><th>Dipinjam</th></tr></thead>
                <tbody>
                <?php $no=1; foreach ($data as $d): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td style="font-size:.82rem;"><?= htmlspecialchars($d['kode_buku']) ?></td>
                    <td style="max-width:200px;font-weight:500;"><?= htmlspecialchars($d['judul']) ?></td>
                    <td style="font-size:.85rem;color:var(--gray);"><?= htmlspecialchars($d['pengarang']) ?></td>
                    <td style="font-size:.85rem;"><?= htmlspecialchars($d['nama_kategori']??'-') ?></td>
                    <td style="text-align:center;"><?= $d['jumlah_buku'] ?></td>
                    <td style="text-align:center;color:<?= $d['jumlah_tersedia']>0?'var(--success)':'var(--danger)' ?>;font-weight:600;"><?= $d['jumlah_tersedia'] ?></td>
                    <td style="text-align:center;font-weight:600;color:var(--primary-color);"><?= $d['total_dipinjam'] ?>x</td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        </div>
    </div>
</div>

<style>
@media print {
    .sidebar, .topbar, .page-header .btn, .card:first-child { display: none !important; }
    .content { margin: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #ddd !important; }
}
</style>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
