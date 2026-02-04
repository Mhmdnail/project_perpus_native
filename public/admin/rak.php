<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../rak_errors.log');

require_once __DIR__ . '/../../core/session.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../models/RakModel.php';

// Check authentication and role
Auth::checkRole(['admin', 'petugas']);

$pageTitle = 'Rak Buku';
$userName = Session::getUserName();
$userRole = Session::getUserRole();

// Initialize model
$rakModel = new RakModel();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'create':
                $data = [
                    'nama_rak' => sanitize($_POST['nama_rak']),
                    'lokasi' => sanitize($_POST['lokasi'] ?? ''),
                    'kapasitas' => (int)($_POST['kapasitas'] ?? 0),
                    'keterangan' => sanitize($_POST['keterangan'] ?? '')
                ];
                
                if (empty($data['nama_rak'])) {
                    echo json_encode(['success' => false, 'message' => 'Nama rak harus diisi!']);
                    exit;
                }
                
                if ($data['kapasitas'] <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Kapasitas harus lebih dari 0!']);
                    exit;
                }
                
                if ($rakModel->isNamaExists($data['nama_rak'])) {
                    echo json_encode(['success' => false, 'message' => 'Nama rak sudah ada!']);
                    exit;
                }
                
                $result = $rakModel->create($data);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Rak berhasil ditambahkan!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal menambahkan rak!']);
                }
                break;
                
            case 'update':
                $id = (int)$_POST['id'];
                $data = [
                    'nama_rak' => sanitize($_POST['nama_rak']),
                    'lokasi' => sanitize($_POST['lokasi'] ?? ''),
                    'kapasitas' => (int)($_POST['kapasitas'] ?? 0),
                    'keterangan' => sanitize($_POST['keterangan'] ?? '')
                ];
                
                if (empty($data['nama_rak'])) {
                    echo json_encode(['success' => false, 'message' => 'Nama rak harus diisi!']);
                    exit;
                }
                
                if ($data['kapasitas'] <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Kapasitas harus lebih dari 0!']);
                    exit;
                }
                
                if ($rakModel->isNamaExists($data['nama_rak'], $id)) {
                    echo json_encode(['success' => false, 'message' => 'Nama rak sudah ada!']);
                    exit;
                }
                
                $result = $rakModel->update($id, $data);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Rak berhasil diupdate!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal mengupdate rak!']);
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                $result = $rakModel->delete($id);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => 'Rak berhasil dihapus!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal menghapus rak! Rak mungkin sedang digunakan oleh buku.']);
                }
                break;
                
            case 'get':
                $id = (int)$_POST['id'];
                $rak = $rakModel->getById($id);
                
                if ($rak) {
                    echo json_encode(['success' => true, 'data' => $rak]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Rak tidak ditemukan!']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action!']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    
    exit;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Get data with pagination
$filters = [
    'search' => $search,
    'limit' => $perPage,
    'offset' => $offset,
    'sort' => 'id',
    'order' => 'DESC'
];

$rakList = $rakModel->getAll($filters);
$totalRak = $rakModel->count(['search' => $search]);
$totalPages = ceil($totalRak / $perPage);

// Get statistics
$stats = $rakModel->getStatistics();

include __DIR__ . '/../../views/components/header.php';
?>

<div class="content">
    <!-- Page Header -->
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 class="page-title">Rak Buku</h1>
                <p class="page-subtitle">Kelola rak untuk penyimpanan buku perpustakaan</p>
                <div class="breadcrumb">
                    <span class="breadcrumb-item">
                        <i class="fas fa-home"></i> Dashboard
                    </span>
                    <i class="fas fa-chevron-right" style="font-size: 0.7rem; color: var(--gray);"></i>
                    <span class="breadcrumb-item active">Rak Buku</span>
                </div>
            </div>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus-circle"></i> Tambah Rak
            </button>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-box-open"></i>
            </div>
            <div class="stat-details">
                <h3><?= $stats['total_rak'] ?? 0 ?></h3>
                <p>Total Rak</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="stat-details">
                <h3><?= number_format($stats['total_kapasitas'] ?? 0) ?></h3>
                <p>Total Kapasitas</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-details">
                <h3><?= number_format($stats['total_terisi'] ?? 0) ?></h3>
                <p>Buku Terisi</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div class="stat-details">
                <h3><?= number_format($stats['rata_rata_pengisian'] ?? 0, 1) ?>%</h3>
                <p>Rata-rata Pengisian</p>
            </div>
        </div>
    </div>
    
    <!-- Search & Filter -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <div class="card-body">
            <form method="GET" action="" style="display: flex; gap: 1rem; align-items: end;">
                <div class="form-group" style="flex: 1; margin: 0;">
                    <label class="form-label">Cari Rak</label>
                    <input type="text" name="search" class="form-input" placeholder="Cari nama rak, lokasi, atau keterangan..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Cari
                </button>
                <?php if ($search): ?>
                <a href="rak.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Reset
                </a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <!-- Rak Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-list"></i> Daftar Rak
                <?php if ($search): ?>
                    <span style="font-size: 0.9rem; color: var(--gray); font-weight: 400;">
                        - Hasil pencarian "<?= htmlspecialchars($search) ?>"
                    </span>
                <?php endif; ?>
            </h3>
            <span class="badge badge-info" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                <?= $totalRak ?> Rak
            </span>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($rakList)): ?>
            <div style="padding: 3rem; text-align: center; color: var(--gray);">
                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                <p>Tidak ada data rak</p>
                <?php if ($search): ?>
                <p style="font-size: 0.9rem;">Coba kata kunci pencarian yang berbeda</p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 100px;">Kode</th>
                            <th>Nama Rak</th>
                            <th>Lokasi</th>
                            <th style="width: 120px; text-align: center;">Kapasitas</th>
                            <th style="width: 120px; text-align: center;">Terisi</th>
                            <th style="width: 120px; text-align: center;">Status</th>
                            <th style="width: 150px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rakList as $index => $rak): 
                            $persentase = $rak['kapasitas'] > 0 ? ($rak['terisi'] / $rak['kapasitas'] * 100) : 0;
                            $sisa = $rak['kapasitas'] - $rak['terisi'];
                            
                            if ($persentase >= 90) {
                                $statusClass = 'danger';
                                $statusText = 'Penuh';
                            } elseif ($persentase >= 70) {
                                $statusClass = 'warning';
                                $statusText = 'Hampir Penuh';
                            } else {
                                $statusClass = 'success';
                                $statusText = 'Tersedia';
                            }
                        ?>
                        <tr>
                            <td><?= $offset + $index + 1 ?></td>
                            <td>
                                <span class="badge badge-info" style="font-size: 0.85rem;">
                                    <?= htmlspecialchars($rak['kode_rak']) ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <div style="width: 35px; height: 35px; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; color: var(--white); font-size: 0.9rem; font-weight: 600;">
                                        <i class="fas fa-box-open"></i>
                                    </div>
                                    <div>
                                        <strong><?= htmlspecialchars($rak['nama_rak']) ?></strong>
                                        <?php if ($rak['keterangan']): ?>
                                        <div style="font-size: 0.85rem; color: var(--gray);">
                                            <?= htmlspecialchars($rak['keterangan']) ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <i class="fas fa-map-marker-alt" style="color: var(--gray); margin-right: 0.5rem;"></i>
                                <?= htmlspecialchars($rak['lokasi'] ?: '-') ?>
                            </td>
                            <td style="text-align: center;">
                                <strong><?= number_format($rak['kapasitas']) ?></strong>
                            </td>
                            <td style="text-align: center;">
                                <span style="color: var(--primary-color); font-weight: 600;">
                                    <?= number_format($rak['terisi']) ?>
                                </span>
                                <div style="font-size: 0.8rem; color: var(--gray);">
                                    (<?= number_format($persentase, 1) ?>%)
                                </div>
                            </td>
                            <td style="text-align: center;">
                                <span class="badge badge-<?= $statusClass ?>">
                                    <?= $statusText ?>
                                </span>
                                <div style="font-size: 0.8rem; color: var(--gray); margin-top: 0.25rem;">
                                    Sisa: <?= number_format($sisa) ?>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group" style="justify-content: center;">
                                    <button class="btn btn-icon btn-sm btn-warning" 
                                            onclick="openEditModal(<?= $rak['id'] ?>)" 
                                            title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-icon btn-sm btn-danger" 
                                            onclick="deleteRak(<?= $rak['id'] ?>, '<?= htmlspecialchars($rak['nama_rak']) ?>')" 
                                            title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="card-body" style="border-top: 1px solid var(--border-color);">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div style="color: var(--gray); font-size: 0.9rem;">
                        Menampilkan <?= $offset + 1 ?> - <?= min($offset + $perPage, $totalRak) ?> dari <?= $totalRak ?> rak
                    </div>
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn btn-sm btn-secondary">
                            <i class="fas fa-chevron-left"></i> Prev
                        </a>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                        <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                           class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?>">
                            <?= $i ?>
                        </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn btn-sm btn-secondary">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL & SCRIPTS CONTINUED IN NEXT PART -->

<!-- Add/Edit Modal -->
<div id="rakModal" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="modal-header">
            <h3 id="modalTitle">Tambah Rak</h3>
            <span class="modal-close" onclick="closeModal()">&times;</span>
        </div>
        <form id="rakForm" onsubmit="return handleSubmit(event)">
            <div class="modal-body">
                <input type="hidden" id="rak_id" name="id">
                <input type="hidden" id="form_action" name="action" value="create">
                
                <div class="form-group">
                    <label class="form-label">Nama Rak <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="nama_rak" name="nama_rak" class="form-input" placeholder="Contoh: Rak A1, Rak Fiksi, dll" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Lokasi <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="lokasi" name="lokasi" class="form-input" placeholder="Contoh: Lantai 1 - Sebelah Kiri" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Kapasitas (Buku) <span style="color: var(--danger);">*</span></label>
                    <input type="number" id="kapasitas" name="kapasitas" class="form-input" placeholder="Contoh: 100" min="1" required>
                    <small style="color: var(--gray); font-size: 0.85rem; margin-top: 0.25rem; display: block;">
                        <i class="fas fa-info-circle"></i> Jumlah maksimal buku yang bisa ditampung
                    </small>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" class="form-input" rows="3" placeholder="Deskripsi rak (opsional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Alert Container -->
<div id="alertContainer" style="position: fixed; top: 80px; right: 20px; z-index: 9999; max-width: 400px;"></div>

<style>
/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    animation: fadeIn 0.3s ease;
}

.modal-content {
    background-color: var(--white);
    margin: 5% auto;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-xl);
    max-width: 600px;
    animation: slideDown 0.3s ease;
}

.modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.3rem;
    color: var(--dark);
}

.modal-close {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--gray);
    cursor: pointer;
    transition: var(--transition);
}

.modal-close:hover {
    color: var(--danger);
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    padding: 1.5rem;
    border-top: 1px solid var(--border-color);
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
}

/* Alert Styles */
.alert {
    padding: 1rem 1.25rem;
    border-radius: var(--radius-sm);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    animation: slideInRight 0.3s ease;
    box-shadow: var(--shadow-md);
}

.alert-success {
    background-color: rgba(16, 185, 129, 0.1);
    border-left: 4px solid var(--success);
    color: var(--success);
}

.alert-error {
    background-color: rgba(239, 68, 68, 0.1);
    border-left: 4px solid var(--danger);
    color: var(--danger);
}

.alert i {
    font-size: 1.2rem;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .modal-content {
        margin: 10% 1rem;
        max-width: 100%;
    }
    
    #alertContainer {
        left: 20px;
        right: 20px;
        max-width: 100%;
    }
}
</style>

<script>
// Open Add Modal
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Rak';
    document.getElementById('form_action').value = 'create';
    document.getElementById('rakForm').reset();
    document.getElementById('rak_id').value = '';
    document.getElementById('rakModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

// Open Edit Modal
function openEditModal(id) {
    document.getElementById('modalTitle').textContent = 'Edit Rak';
    document.getElementById('form_action').value = 'update';
    
    // Fetch data
    const formData = new FormData();
    formData.append('ajax', '1');
    formData.append('action', 'get');
    formData.append('id', id);
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('rak_id').value = data.data.id;
            document.getElementById('nama_rak').value = data.data.nama_rak;
            document.getElementById('lokasi').value = data.data.lokasi || '';
            document.getElementById('kapasitas').value = data.data.kapasitas || 0;
            document.getElementById('keterangan').value = data.data.keterangan || '';
            document.getElementById('rakModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        } else {
            showAlert(data.message, 'error');
        }
    })
    .catch(error => {
        showAlert('Terjadi kesalahan saat mengambil data!', 'error');
    });
}

// Close Modal
function closeModal() {
    document.getElementById('rakModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('rakForm').reset();
}

// Handle Form Submit
function handleSubmit(event) {
    event.preventDefault();
    
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    submitBtn.disabled = true;
    
    const formData = new FormData(event.target);
    formData.append('ajax', '1');
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            closeModal();
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showAlert(data.message, 'error');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        showAlert('Terjadi kesalahan! Silakan coba lagi.', 'error');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
    
    return false;
}

// Delete Rak
function deleteRak(id, nama) {
    if (confirm(`Apakah Anda yakin ingin menghapus rak "${nama}"?\n\nPerhatian: Rak yang sedang digunakan oleh buku tidak dapat dihapus.`)) {
        const formData = new FormData();
        formData.append('ajax', '1');
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            showAlert(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            }
        })
        .catch(error => {
            showAlert('Terjadi kesalahan saat menghapus!', 'error');
        });
    }
}

// Show Alert
function showAlert(message, type) {
    const alertContainer = document.getElementById('alertContainer');
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    
    const icon = type === 'success' ? 'check-circle' : 'exclamation-circle';
    alertDiv.innerHTML = `
        <i class="fas fa-${icon}"></i>
        <span>${message}</span>
    `;
    
    alertContainer.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            alertDiv.remove();
        }, 300);
    }, 5000);
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('rakModal');
    if (event.target === modal) {
        closeModal();
    }
}

// Keyboard shortcuts
document.addEventListener('keydown', function(event) {
    // ESC to close modal
    if (event.key === 'Escape') {
        closeModal();
    }
});
</script>

<?php include __DIR__ . '/../../views/components/footer.php'; ?>
