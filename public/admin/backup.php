<?php
require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../config/database.php';

Auth::checkRole(["admin"]);

$userName = Session::getUserName();
$userRole = Session::getUserRole();

$pageTitle = 'Backup Database';

// ── HANDLE BACKUP ─────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'download') {
    $database = new Database();
    $db       = $database->connect();

    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $sql    = "-- Backup Perpustakaan Digital\n";
    $sql   .= "-- Tanggal: " . date('Y-m-d H:i:s') . "\n";
    $sql   .= "-- ====================================\n\n";
    $sql   .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        // Struktur tabel
        $create = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        $sql   .= "-- Tabel: $table\n";
        $sql   .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql   .= $create['Create Table'] . ";\n\n";

        // Data tabel
        $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $cols  = '`' . implode('`, `', array_keys($rows[0])) . '`';
            $sql  .= "INSERT INTO `$table` ($cols) VALUES\n";
            $vals  = [];
            foreach ($rows as $row) {
                $escaped = array_map(fn($v) => $v === null ? 'NULL' : "'" . addslashes($v) . "'", $row);
                $vals[]  = '(' . implode(', ', $escaped) . ')';
            }
            $sql .= implode(",\n", $vals) . ";\n\n";
        }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

    $filename = 'backup_perpustakaan_' . date('Ymd_His') . '.sql';
    header('Content-Type: application/octet-stream');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header('Content-Length: ' . strlen($sql));
    echo $sql;
    exit;
}

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <div class="page-header">
        <h1 class="page-title">Backup Database</h1>
        <p class="page-subtitle">Download backup data perpustakaan</p>
        <div class="breadcrumb">
            <span class="breadcrumb-item"><i class="fas fa-home"></i> Dashboard</span>
            <i class="fas fa-chevron-right" style="font-size:.7rem;color:var(--gray);"></i>
            <span class="breadcrumb-item active">Backup</span>
        </div>
    </div>

    <div class="card" style="max-width:560px;">
        <div class="card-body" style="text-align:center;padding:3rem 2rem;">
            <div style="font-size:4rem;color:var(--primary-color);margin-bottom:1rem;">
                <i class="fas fa-database"></i>
            </div>
            <h2 style="margin-bottom:.5rem;">Backup Database</h2>
            <p style="color:var(--gray);margin-bottom:2rem;">
                Download seluruh data perpustakaan sebagai file SQL.<br>
                Simpan file ini di tempat yang aman sebagai cadangan data.
            </p>
            <div style="background:var(--bg-light);border-radius:10px;padding:1rem;margin-bottom:2rem;text-align:left;font-size:.875rem;">
                <div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--border-color);">
                    <span style="color:var(--gray);">Database</span>
                    <span style="font-weight:600;"><?= defined('DB_NAME') ? DB_NAME : 'perpustakaan_db' ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--border-color);">
                    <span style="color:var(--gray);">Format</span>
                    <span style="font-weight:600;">SQL (MySQLDump)</span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:.3rem 0;">
                    <span style="color:var(--gray);">Tanggal</span>
                    <span style="font-weight:600;"><?= date('d F Y, H:i') ?></span>
                </div>
            </div>
            <a href="backup.php?action=download" class="btn btn-primary" style="font-size:1rem;padding:.75rem 2rem;">
                <i class="fas fa-download"></i> Download Backup Sekarang
            </a>
            <div style="margin-top:1rem;font-size:.8rem;color:var(--gray);">
                <i class="fas fa-info-circle"></i> Disarankan backup rutin minimal 1x seminggu
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
