<?php
/**
 * Admin Dashboard
 * Halaman validasi dan manajemen pengaduan
 */

require_once 'auth.php';
requireLogin();

$admin = getAdminInfo();

// Ambil data pengaduan
try {
    $pdo = getConnection();
    
    // Filter
    $status_filter = $_GET['status'] ?? 'all';
    $kategori_filter = $_GET['kategori'] ?? 'all';
    $search = $_GET['search'] ?? '';
    
    // Base query
    $sql = "SELECT * FROM pengaduan WHERE 1=1";
    $params = [];
    
    // Filter status
    if ($status_filter === 'belum') {
        $sql .= " AND status = 'belum' AND is_deleted = 0";
    } elseif ($status_filter === 'sudah') {
        $sql .= " AND status = 'sudah' AND is_deleted = 0";
    } elseif ($status_filter === 'arsip') {
        $sql .= " AND is_deleted = 1";
    } else {
        $sql .= " AND is_deleted = 0";
    }
    
    // Filter kategori
    if ($kategori_filter !== 'all') {
        $sql .= " AND kategori = :kategori";
        $params[':kategori'] = $kategori_filter;
    }
    
    // Search
    if (!empty($search)) {
        $sql .= " AND (alamat LIKE :search OR deskripsi_kerusakan LIKE :search2 OR nama_pelapor LIKE :search3)";
        $params[':search'] = "%$search%";
        $params[':search2'] = "%$search%";
        $params[':search3'] = "%$search%";
    }
    
    $sql .= " ORDER BY tanggal_lapor DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pengaduanList = $stmt->fetchAll();
    
    // Statistik
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE is_deleted = 0");
    $totalPengaduan = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'belum' AND is_deleted = 0");
    $belumDitangani = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'sudah' AND is_deleted = 0");
    $sudahDiperbaiki = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE is_deleted = 1");
    $arsip = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    $pengaduanList = [];
    $totalPengaduan = $belumDitangani = $sudahDiperbaiki = $arsip = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | e-FASUM Sidoarjo</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #667eea;
            --sidebar-width: 260px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
        }
        
        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, #1a252f 0%, #2c3e50 100%) !important;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 56px;
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - 56px);
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            z-index: 100;
            overflow-y: auto;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: #555;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #f8f9fa;
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .sidebar-menu a i {
            margin-right: 12px;
            font-size: 1.1rem;
        }
        
        .sidebar-menu .badge {
            margin-left: auto;
        }
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 25px;
            min-height: calc(100vh - 56px);
        }
        
        /* Stats Cards */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-card .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .stat-card .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a252f;
        }
        
        .stat-card .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .stat-card.total .stat-icon { background: #e8f4fd; color: #0d6efd; }
        .stat-card.pending .stat-icon { background: #ffeaea; color: #dc3545; }
        .stat-card.done .stat-icon { background: #e8f8ef; color: #28a745; }
        .stat-card.archive .stat-icon { background: #f0f0f0; color: #6c757d; }
        
        /* Content Card */
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        
        .content-card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .content-card-header h5 {
            margin: 0;
            font-weight: 600;
            color: #1a252f;
        }
        
        .content-card-body {
            padding: 20px;
        }
        
        /* Table */
        .table th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        /* Badge */
        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        
        .badge-tingkat {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
        }
        
        .badge-tingkat.ringan { background: #d4edda; color: #155724; }
        .badge-tingkat.sedang { background: #fff3cd; color: #856404; }
        .badge-tingkat.berat { background: #f8d7da; color: #721c24; }
        
        /* Thumbnail */
        .img-thumbnail-sm {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .img-thumbnail-sm:hover {
            transform: scale(1.1);
        }
        
        /* Action Buttons */
        .btn-action {
            padding: 5px 10px;
            font-size: 0.85rem;
            border-radius: 6px;
        }
        
        /* Modal */
        .modal-header {
            border-bottom: none;
        }
        
        .modal-footer {
            border-top: 1px solid #eee;
        }
        
        .foto-compare {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .foto-compare img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #dee2e6;
        }
        
        .foto-compare p {
            text-align: center;
            margin-top: 8px;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        /* Responsive */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 575.98px) {
            .stats-row {
                grid-template-columns: 1fr;
            }
            
            .foto-compare {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container-fluid">
            <button class="btn btn-link text-white d-lg-none me-2" id="sidebarToggle">
                <i class="bi bi-list fs-4"></i>
            </button>
            
            <a class="navbar-brand d-flex align-items-center" href="dashboard.php">
                <i class="bi bi-building-gear me-2"></i>
                <span class="fw-bold">e-FASUM</span>
                <span class="badge bg-light text-dark ms-2">Admin</span>
            </a>
            
            <div class="dropdown">
                <button class="btn btn-link text-white dropdown-toggle text-decoration-none" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= htmlspecialchars($admin['nama']) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="../index.php" target="_blank"><i class="bi bi-map me-2"></i>Lihat Peta</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-menu">
            <a href="dashboard.php" class="<?= $status_filter === 'all' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i>
                Semua Laporan
                <span class="badge bg-primary"><?= $totalPengaduan ?></span>
            </a>
            <a href="?status=belum" class="<?= $status_filter === 'belum' ? 'active' : '' ?>">
                <i class="bi bi-exclamation-circle"></i>
                Belum Ditangani
                <span class="badge bg-danger"><?= $belumDitangani ?></span>
            </a>
            <a href="?status=sudah" class="<?= $status_filter === 'sudah' ? 'active' : '' ?>">
                <i class="bi bi-check-circle"></i>
                Sudah Diperbaiki
                <span class="badge bg-success"><?= $sudahDiperbaiki ?></span>
            </a>
            <a href="?status=arsip" class="<?= $status_filter === 'arsip' ? 'active' : '' ?>">
                <i class="bi bi-archive"></i>
                Arsip (Dihapus)
                <span class="badge bg-secondary"><?= $arsip ?></span>
            </a>
            <hr class="mx-3">
            <a href="../index.php" target="_blank">
                <i class="bi bi-map"></i>
                Lihat Peta Publik
            </a>
        </div>
    </aside>
    
    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-card total">
                <div class="stat-icon">
                    <i class="bi bi-inbox"></i>
                </div>
                <div class="stat-number"><?= $totalPengaduan ?></div>
                <div class="stat-label">Total Laporan</div>
            </div>
            <div class="stat-card pending">
                <div class="stat-icon">
                    <i class="bi bi-exclamation-circle"></i>
                </div>
                <div class="stat-number"><?= $belumDitangani ?></div>
                <div class="stat-label">Belum Ditangani</div>
            </div>
            <div class="stat-card done">
                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-number"><?= $sudahDiperbaiki ?></div>
                <div class="stat-label">Sudah Diperbaiki</div>
            </div>
            <div class="stat-card archive">
                <div class="stat-icon">
                    <i class="bi bi-archive"></i>
                </div>
                <div class="stat-number"><?= $arsip ?></div>
                <div class="stat-label">Diarsipkan</div>
            </div>
        </div>
        
        <!-- Data Table -->
        <div class="content-card">
            <div class="content-card-header">
                <h5>
                    <i class="bi bi-table me-2"></i>
                    <?php
                    if ($status_filter === 'belum') echo 'Laporan Belum Ditangani';
                    elseif ($status_filter === 'sudah') echo 'Laporan Sudah Diperbaiki';
                    elseif ($status_filter === 'arsip') echo 'Arsip Laporan';
                    else echo 'Semua Laporan';
                    ?>
                </h5>
                
                <form class="d-flex gap-2" method="GET">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                    <select name="kategori" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all">Semua Kategori</option>
                        <option value="jalan_lalu_lintas" <?= $kategori_filter === 'jalan_lalu_lintas' ? 'selected' : '' ?>>Jalan & Lalu Lintas</option>
                        <option value="drainase_air" <?= $kategori_filter === 'drainase_air' ? 'selected' : '' ?>>Drainase & Air</option>
                        <option value="fasilitas_publik" <?= $kategori_filter === 'fasilitas_publik' ? 'selected' : '' ?>>Fasilitas Publik</option>
                        <option value="lainnya" <?= $kategori_filter === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
                    </select>
                </form>
            </div>
            
            <div class="content-card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="dataTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Foto</th>
                                <th>Kategori</th>
                                <th>Alamat</th>
                                <th>Tingkat</th>
                                <th>Pelapor</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pengaduanList as $item): ?>
                            <tr>
                                <td><strong>#<?= $item['id'] ?></strong></td>
                                <td>
                                    <img src="../uploads/laporan/<?= htmlspecialchars($item['foto_laporan']) ?>" 
                                         class="img-thumbnail-sm" 
                                         alt="Foto"
                                         onclick="showImage(this.src)"
                                         onerror="this.src='../assets/images/no-image.png'">
                                </td>
                                <td>
                                    <?php
                                    $kategoriLabel = [
                                        'jalan_lalu_lintas' => '<i class="bi bi-signpost-split text-primary"></i> Jalan',
                                        'drainase_air' => '<i class="bi bi-water text-info"></i> Drainase',
                                        'fasilitas_publik' => '<i class="bi bi-buildings text-success"></i> Fasum',
                                        'lainnya' => '<i class="bi bi-three-dots text-secondary"></i> Lainnya'
                                    ];
                                    echo $kategoriLabel[$item['kategori']] ?? $item['kategori'];
                                    ?>
                                </td>
                                <td style="max-width: 200px;">
                                    <small class="text-truncate d-block"><?= htmlspecialchars($item['alamat']) ?></small>
                                </td>
                                <td>
                                    <span class="badge-tingkat <?= $item['tingkat_kerusakan'] ?>">
                                        <?= ucfirst($item['tingkat_kerusakan']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($item['nama_pelapor'] ?: 'Anonim') ?></small>
                                </td>
                                <td>
                                    <small><?= date('d/m/Y H:i', strtotime($item['tanggal_lapor'])) ?></small>
                                </td>
                                <td>
                                    <?php if ($item['is_deleted']): ?>
                                        <span class="badge bg-secondary">Diarsipkan</span>
                                    <?php elseif ($item['status'] === 'belum'): ?>
                                        <span class="badge bg-danger">Belum</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Sudah</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-info btn-action" onclick="showDetail(<?= $item['id'] ?>)" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        
                                        <?php if (!$item['is_deleted']): ?>
                                            <?php if ($item['status'] === 'belum'): ?>
                                                <button class="btn btn-success btn-action" onclick="showUpdateModal(<?= $item['id'] ?>)" title="Update Status">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-danger btn-action" onclick="confirmDelete(<?= $item['id'] ?>)" title="Arsipkan">
                                                    <i class="bi bi-archive"></i>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    
    <!-- MODAL: Detail -->
    <div class="modal fade" id="modalDetail" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Detail Laporan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalDetailContent">
                    <!-- Content loaded via AJAX -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MODAL: Update Status -->
    <div class="modal fade" id="modalUpdate" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Update Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formUpdate" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="updateId">
                        <input type="hidden" name="status" value="sudah">
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Untuk mengubah status menjadi "Sudah Diperbaiki", wajib upload foto bukti perbaikan.
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Foto Bukti Perbaikan <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" name="foto_perbaikan" accept="image/*" required>
                            <small class="text-muted">Format: JPG, PNG, WEBP. Maks: 5MB</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Catatan Admin</label>
                            <textarea class="form-control" name="catatan_admin" rows="3" placeholder="Catatan tambahan (opsional)"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-lg me-1"></i>Konfirmasi Perbaikan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- MODAL: Image Viewer -->
    <div class="modal fade" id="modalImage" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Lihat Foto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="" id="modalImageSrc" class="img-fluid rounded" alt="Foto">
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Data pengaduan (untuk detail)
        const pengaduanData = <?= json_encode($pengaduanList) ?>;
        
        // Initialize DataTable
        $(document).ready(function() {
            $('#dataTable').DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'
                },
                order: [[0, 'desc']],
                pageLength: 10
            });
        });
        
        // Sidebar Toggle (Mobile)
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
        
        // Show Image Modal
        function showImage(src) {
            document.getElementById('modalImageSrc').src = src;
            new bootstrap.Modal(document.getElementById('modalImage')).show();
        }
        
        // Show Detail Modal
        function showDetail(id) {
            const item = pengaduanData.find(p => p.id == id);
            if (!item) return;
            
            const statusBadge = item.status === 'belum' 
                ? '<span class="badge bg-danger">Belum Ditangani</span>' 
                : '<span class="badge bg-success">Sudah Diperbaiki</span>';
            
            const fotoLaporan = item.foto_laporan 
                ? `../uploads/laporan/${item.foto_laporan}` 
                : '../assets/images/no-image.png';
            
            const fotoPerbaikan = item.foto_perbaikan 
                ? `../uploads/bukti_perbaikan/${item.foto_perbaikan}` 
                : '../assets/images/no-image.png';
            
            const kategoriLabel = {
                'jalan_lalu_lintas': 'Jalan & Lalu Lintas',
                'drainase_air': 'Drainase & Air',
                'fasilitas_publik': 'Fasilitas Publik',
                'lainnya': 'Lainnya'
            };
            
            let content = `
                <div class="foto-compare mb-4">
                    <div>
                        <img src="${fotoLaporan}" onclick="showImage(this.src)" onerror="this.src='../assets/images/no-image.png'">
                        <p><i class="bi bi-camera me-1"></i>Foto Kerusakan</p>
                    </div>
                    <div>
                        <img src="${fotoPerbaikan}" onclick="showImage(this.src)" onerror="this.src='../assets/images/no-image.png'">
                        <p><i class="bi bi-camera-fill me-1"></i>Foto Perbaikan</p>
                    </div>
                </div>
                
                <table class="table table-bordered">
                    <tr>
                        <th width="150">ID Laporan</th>
                        <td>#${item.id}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>${statusBadge}</td>
                    </tr>
                    <tr>
                        <th>Kategori</th>
                        <td>${kategoriLabel[item.kategori] || item.kategori}</td>
                    </tr>
                    <tr>
                        <th>Tingkat Kerusakan</th>
                        <td><span class="badge-tingkat ${item.tingkat_kerusakan}">${item.tingkat_kerusakan.charAt(0).toUpperCase() + item.tingkat_kerusakan.slice(1)}</span></td>
                    </tr>
                    <tr>
                        <th>Alamat</th>
                        <td>${item.alamat}</td>
                    </tr>
                    <tr>
                        <th>Koordinat</th>
                        <td>${item.latitude}, ${item.longitude}</td>
                    </tr>
                    <tr>
                        <th>Deskripsi</th>
                        <td>${item.deskripsi_kerusakan}</td>
                    </tr>
                    <tr>
                        <th>Pelapor</th>
                        <td>${item.nama_pelapor || 'Anonim'}</td>
                    </tr>
                    <tr>
                        <th>No. Telepon</th>
                        <td>${item.no_telepon || '-'}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Lapor</th>
                        <td>${new Date(item.tanggal_lapor).toLocaleString('id-ID')}</td>
                    </tr>
                    <tr>
                        <th>Terakhir Update</th>
                        <td>${item.tanggal_update ? new Date(item.tanggal_update).toLocaleString('id-ID') : '-'}</td>
                    </tr>
                    ${item.catatan_admin ? `
                    <tr>
                        <th>Catatan Admin</th>
                        <td>${item.catatan_admin}</td>
                    </tr>
                    ` : ''}
                </table>
            `;
            
            document.getElementById('modalDetailContent').innerHTML = content;
            new bootstrap.Modal(document.getElementById('modalDetail')).show();
        }
        
        // Show Update Modal
        function showUpdateModal(id) {
            document.getElementById('updateId').value = id;
            document.getElementById('formUpdate').reset();
            new bootstrap.Modal(document.getElementById('modalUpdate')).show();
        }
        
        // Form Update Submit
        document.getElementById('formUpdate').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const btn = this.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Memproses...';
            
            fetch('../api/update_status.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Status berhasil diperbarui!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Konfirmasi Perbaikan';
                }
            })
            .catch(err => {
                alert('Terjadi kesalahan: ' + err.message);
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Konfirmasi Perbaikan';
            });
        });
        
        // Confirm Delete
        function confirmDelete(id) {
            if (confirm('Apakah Anda yakin ingin mengarsipkan laporan ini?\nLaporan akan dihapus dari peta tetapi tetap tersimpan di database.')) {
                const formData = new FormData();
                formData.append('id', id);
                
                fetch('../api/delete_pengaduan.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Laporan berhasil diarsipkan!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(err => {
                    alert('Terjadi kesalahan: ' + err.message);
                });
            }
        }
    </script>
</body>
</html>