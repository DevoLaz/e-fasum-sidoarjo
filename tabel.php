<?php
/**
 * Halaman Tabel Data Pengaduan
 * Menampilkan semua data pengaduan secara publik
 * Termasuk data arsip
 */

require_once 'config/database.php';

// Ambil data pengaduan
try {
    $pdo = getConnection();
    
    // Filter
    $status_filter = $_GET['status'] ?? 'all';
    $kategori_filter = $_GET['kategori'] ?? 'all';
    $show_arsip = isset($_GET['arsip']) && $_GET['arsip'] === '1';
    
    // Base query
    if ($show_arsip) {
        // Tampilkan hanya arsip
        $sql = "SELECT *, 1 as is_arsip FROM pengaduan WHERE is_deleted = 1";
    } else {
        // Tampilkan data aktif
        $sql = "SELECT *, 0 as is_arsip FROM pengaduan WHERE is_deleted = 0";
        
        // Filter status (hanya untuk data aktif)
        if ($status_filter === 'belum') {
            $sql .= " AND status = 'belum'";
        } elseif ($status_filter === 'sudah') {
            $sql .= " AND status = 'sudah'";
        }
    }
    
    $params = [];
    
    // Filter kategori
    if ($kategori_filter !== 'all') {
        $sql .= " AND kategori = :kategori";
        $params[':kategori'] = $kategori_filter;
    }
    
    $sql .= " ORDER BY tanggal_lapor DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pengaduanList = $stmt->fetchAll();
    
    // ========================================
    // STATISTIK
    // ========================================
    
    // Total laporan AKTIF
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE is_deleted = 0");
    $total = $stmt->fetch()['total'];
    
    // Belum ditangani (aktif saja)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'belum' AND is_deleted = 0");
    $belum = $stmt->fetch()['total'];
    
    // Sudah diperbaiki (aktif + arsip)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'sudah'");
    $sudah = $stmt->fetch()['total'];
    
    // Arsip
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE is_deleted = 1");
    $arsip = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    $pengaduanList = [];
    $total = $belum = $sudah = $arsip = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengaduan | e-FASUM Sidoarjo</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #0d6efd;
            --navbar-height: 56px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            padding-top: var(--navbar-height);
        }
        
        /* Navbar */
        .navbar {
            height: var(--navbar-height);
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
        }
        
        /* Navbar Toggler Styling */
.navbar-toggler {
    border: 2px solid rgba(255, 255, 255, 0.5);
    padding: 6px 10px;
    border-radius: var(--radius-sm);
    transition: all var(--transition-normal);
}

.navbar-toggler:focus {
    box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.25);
    outline: none;
}

.navbar-toggler:hover {
    border-color: rgba(255, 255, 255, 0.8);
    background: rgba(255, 255, 255, 0.1);
}

/* Custom Hamburger Icon */
.navbar-toggler-icon {
    background-image: none !important;
    position: relative;
    width: 24px;
    height: 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.navbar-toggler-icon::before,
.navbar-toggler-icon::after,
.navbar-toggler-icon span {
    content: '';
    display: block;
    width: 100%;
    height: 3px;
    background-color: #ffffff;
    border-radius: 2px;
    transition: all 0.3s ease;
}

.navbar-toggler-icon::before {
    position: absolute;
    top: 0;
}

.navbar-toggler-icon::after {
    position: absolute;
    bottom: 0;
}

.navbar-toggler-icon span {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
}

/* Animated Hamburger - When Open */
.navbar-toggler[aria-expanded="true"] {
    border-color: rgba(255, 255, 255, 0.8);
    background: rgba(255, 255, 255, 0.15);
}

.navbar-toggler[aria-expanded="true"] .navbar-toggler-icon::before {
    top: 50%;
    transform: translateY(-50%) rotate(45deg);
}

.navbar-toggler[aria-expanded="true"] .navbar-toggler-icon::after {
    bottom: 50%;
    transform: translateY(50%) rotate(-45deg);
}

.navbar-toggler[aria-expanded="true"] .navbar-toggler-icon span {
    opacity: 0;
    transform: translateY(-50%) scaleX(0);
}

/* Navbar Collapse Menu (Mobile) */
.navbar-collapse {
    background: var(--primary-color);
}

@media (max-width: 991.98px) {
    .navbar-collapse {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
        padding: 15px 20px;
        border-radius: 0 0 var(--radius-lg) var(--radius-lg);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .navbar-nav {
        gap: 5px;
    }
    
    .navbar-nav .nav-link {
        padding: 10px 15px;
        border-radius: var(--radius-sm);
        transition: all var(--transition-fast);
    }
    
    .navbar-nav .nav-link:hover,
    .navbar-nav .nav-link.active {
        background: rgba(255, 255, 255, 0.15);
    }
    
    .navbar-collapse .d-flex {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid rgba(255, 255, 255, 0.15);
    }
    
    .navbar-collapse .btn-outline-light {
        width: 100%;
        justify-content: center;
    }
}
        
        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 25px 20px;
        }
        
        /* Page Header */
        .page-header {
            margin-bottom: 25px;
        }
        
        .page-header h4 {
            font-weight: 700;
            color: #1a252f;
            margin: 0;
        }
        
        .page-header p {
            color: #6c757d;
            margin: 5px 0 0;
        }
        
        /* Stats Cards - 4 kolom */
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
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-card .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-card .stat-info .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a252f;
            line-height: 1;
        }
        
        .stat-card .stat-info .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 3px;
        }
        
        .stat-card.total .stat-icon { background: #e8f4fd; color: #0d6efd; }
        .stat-card.pending .stat-icon { background: #ffeaea; color: #dc3545; }
        .stat-card.done .stat-icon { background: #e8f8ef; color: #28a745; }
        .stat-card.arsip .stat-icon { background: #f1f3f4; color: #6c757d; }
        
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
        
        /* Filter Buttons */
        .filter-buttons .btn {
            border-radius: 20px;
            padding: 6px 16px;
            font-size: 0.9rem;
        }
        
        /* Table */
        .table th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        /* Row Arsip */
        .table tbody tr.row-arsip {
            opacity: 0.65;
            background-color: #f8f9fa;
        }
        
        .table tbody tr.row-arsip:hover {
            opacity: 0.85;
        }
        
        /* Thumbnail */
        .img-thumbnail-sm {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .img-thumbnail-sm:hover {
            transform: scale(1.1);
        }
        
        /* Badge */
        .badge-tingkat {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-tingkat.ringan { background: #d4edda; color: #155724; }
        .badge-tingkat.sedang { background: #fff3cd; color: #856404; }
        .badge-tingkat.berat { background: #f8d7da; color: #721c24; }
        
        .badge-kategori {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
            background: #e9ecef;
            color: #495057;
        }
        
        /* Detail Section */
        .detail-section {
            margin-bottom: 20px;
        }
        
        .detail-section-title {
            font-size: 0.85rem;
            font-weight: 600;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #eee;
        }
        
        .foto-compare {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .foto-compare img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #dee2e6;
            cursor: pointer;
        }
        
        .foto-compare p {
            text-align: center;
            margin-top: 8px;
            color: #6c757d;
            font-size: 0.85rem;
        }
        
        /* Responsive */
        @media (max-width: 991.98px) {
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 767.98px) {
            .stats-row {
                grid-template-columns: 1fr;
            }
            
            .content-card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filter-buttons {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }
            
            .filter-buttons .btn {
                flex: 1;
                min-width: 80px;
            }
            
            .foto-compare {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="bi bi-building-gear me-2 fs-4"></i>
                <div>
                    <span class="fw-bold">e-FASUM</span>
                    <small class="d-block" style="font-size: 0.7rem; margin-top: -3px;">Sidoarjo</small>
                </div>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-map me-1"></i> Peta
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="tabel.php">
                            <i class="bi bi-table me-1"></i> Data Pengaduan
                        </a>
                    </li>
                </ul>
                
                <div class="d-flex">
                    <a href="admin/login.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-person-lock me-1"></i> Login Admin
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTAINER -->
    <div class="main-container">
        <!-- Page Header -->
        <div class="page-header">
            <h4></i>Data Pengaduan Fasilitas Umum</h4>
            <p>Daftar seluruh laporan pengaduan fasilitas umum di Kabupaten Sidoarjo</p>
        </div>
        
        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-card total">
                <div class="stat-icon">
                    <i class="bi bi-inbox"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?= $total ?></div>
                    <div class="stat-label">Laporan Aktif</div>
                </div>
            </div>
            <div class="stat-card pending">
                <div class="stat-icon">
                    <i class="bi bi-exclamation-circle"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?= $belum ?></div>
                    <div class="stat-label">Belum Ditangani</div>
                </div>
            </div>
            <div class="stat-card done">
                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?= $sudah ?></div>
                    <div class="stat-label">Sudah Diperbaiki</div>
                </div>
            </div>
            <div class="stat-card arsip">
                <div class="stat-icon">
                    <i class="bi bi-archive"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-number"><?= $arsip ?></div>
                    <div class="stat-label">Diarsipkan</div>
                </div>
            </div>
        </div>

                <!-- Data Table Card -->
        <div class="content-card">
            <div class="content-card-header">
                <h5><i class="bi bi-list-ul me-2"></i>Daftar Laporan</h5>
                
                <div class="d-flex gap-2 flex-wrap">
                    <!-- Filter Status -->
                    <div class="filter-buttons btn-group">
                        <a href="tabel.php" class="btn btn-<?= !$show_arsip && $status_filter === 'all' ? 'primary' : 'outline-primary' ?> btn-sm">
                            Semua
                        </a>
                        <a href="?status=belum" class="btn btn-<?= !$show_arsip && $status_filter === 'belum' ? 'danger' : 'outline-danger' ?> btn-sm">
                            Belum
                        </a>
                        <a href="?status=sudah" class="btn btn-<?= !$show_arsip && $status_filter === 'sudah' ? 'success' : 'outline-success' ?> btn-sm">
                            Sudah
                        </a>
                        <a href="?arsip=1" class="btn btn-<?= $show_arsip ? 'secondary' : 'outline-secondary' ?> btn-sm">
                            <i class="bi bi-archive me-1"></i>Arsip
                        </a>
                    </div>
                    
                    <!-- Filter Kategori -->
                    <select class="form-select form-select-sm" style="width: auto;" onchange="filterKategori(this.value)">
                        <option value="all" <?= $kategori_filter === 'all' ? 'selected' : '' ?>>Semua Kategori</option>
                        <option value="jalan_lalu_lintas" <?= $kategori_filter === 'jalan_lalu_lintas' ? 'selected' : '' ?>>Jalan & Lalu Lintas</option>
                        <option value="drainase_air" <?= $kategori_filter === 'drainase_air' ? 'selected' : '' ?>>Drainase & Air</option>
                        <option value="fasilitas_publik" <?= $kategori_filter === 'fasilitas_publik' ? 'selected' : '' ?>>Fasilitas Publik</option>
                        <option value="lainnya" <?= $kategori_filter === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
                    </select>
                </div>
            </div>
            
            <div class="content-card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Foto</th>
                                <th>Kategori</th>
                                <th>Alamat</th>
                                <th>Tingkat</th>
                                <th>Tanggal Lapor</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($pengaduanList as $item): ?>
                            <tr class="<?= $item['is_arsip'] == 1 ? 'row-arsip' : '' ?>">
                                <td><?= $no++ ?></td>
                                <td>
                                    <img src="uploads/laporan/<?= htmlspecialchars($item['foto_laporan']) ?>" 
                                         class="img-thumbnail-sm" 
                                         alt="Foto"
                                         onclick="showImage(this.src)"
                                         onerror="this.src='assets/images/no-image.png'"
                                         style="<?= $item['is_arsip'] == 1 ? 'filter: grayscale(50%); opacity: 0.8;' : '' ?>">
                                </td>
                                <td>
                                    <?php
                                    $kategoriLabel = [
                                        'jalan_lalu_lintas' => 'Jalan & Lalu Lintas',
                                        'drainase_air' => 'Drainase & Air',
                                        'fasilitas_publik' => 'Fasilitas Publik',
                                        'lainnya' => 'Lainnya'
                                    ];
                                    ?>
                                    <span class="badge-kategori"><?= $kategoriLabel[$item['kategori']] ?? $item['kategori'] ?></span>
                                </td>
                                <td style="max-width: 250px;">
                                    <div class="text-truncate" title="<?= htmlspecialchars($item['alamat']) ?>">
                                        <?= htmlspecialchars($item['alamat']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-tingkat <?= $item['tingkat_kerusakan'] ?>">
                                        <?= ucfirst($item['tingkat_kerusakan']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= date('d M Y', strtotime($item['tanggal_lapor'])) ?></small><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($item['tanggal_lapor'])) ?> WIB</small>
                                </td>
                                <td>
                                    <?php if ($item['is_arsip'] == 1): ?>
                                        <span class="badge bg-secondary">
                                            <i class="bi bi-archive me-1"></i>Arsip
                                        </span>
                                    <?php elseif ($item['status'] === 'belum'): ?>
                                        <span class="badge bg-danger">Belum Ditangani</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Sudah Diperbaiki</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-info btn-sm" onclick="showDetail(<?= $item['id'] ?>)">
                                        <i class="bi bi-eye"></i> Detail
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (empty($pengaduanList)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                    <h5 class="mt-3 text-muted">Belum Ada Data</h5>
                    <p class="text-muted">
                        <?= $show_arsip ? 'Belum ada laporan yang diarsipkan' : 'Belum ada laporan pengaduan yang masuk' ?>
                    </p>
                    <?php if (!$show_arsip): ?>
                    <a href="index.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Buat Laporan
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- MODAL: Detail Laporan -->
    <div class="modal fade" id="modalDetail" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Detail Laporan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalDetailContent">
                    <!-- Content loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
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
                <div class="modal-body text-center p-0">
                    <img src="" id="modalImageSrc" class="img-fluid" alt="Foto" style="max-height: 80vh;">
                </div>
            </div>
        </div>
    </div>
        <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    
    <script>
        // Data pengaduan dari PHP
        const pengaduanData = <?= json_encode($pengaduanList) ?>;
        
        // Initialize DataTable
        $(document).ready(function() {
            $('#dataTable').DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'
                },
                order: [[5, 'desc']], // Sort by tanggal
                pageLength: 10,
                responsive: true
            });
        });
        
        // Filter Kategori
        function filterKategori(value) {
            const currentUrl = new URL(window.location.href);
            if (value === 'all') {
                currentUrl.searchParams.delete('kategori');
            } else {
                currentUrl.searchParams.set('kategori', value);
            }
            window.location.href = currentUrl.toString();
        }
        
        // Show Image Modal
        function showImage(src) {
            document.getElementById('modalImageSrc').src = src;
            new bootstrap.Modal(document.getElementById('modalImage')).show();
        }
        
        // Show Detail Modal
function showDetail(id) {
    const item = pengaduanData.find(p => p.id == id);
    if (!item) return;
    
    // Handle status badge (termasuk arsip)
    let statusBadge;
    if (item.is_arsip == 1 || item.is_deleted == 1) {
        statusBadge = '<span class="badge bg-secondary"><i class="bi bi-archive me-1"></i>Diarsipkan</span>';
    } else if (item.status === 'belum') {
        statusBadge = '<span class="badge bg-danger">Belum Ditangani</span>';
    } else {
        statusBadge = '<span class="badge bg-success">Sudah Diperbaiki</span>';
    }
    
    const fotoLaporan = item.foto_laporan 
        ? `uploads/laporan/${item.foto_laporan}` 
        : 'assets/images/no-image.png';
    
    // Cek apakah ada foto perbaikan
    const hasFotoPerbaikan = item.foto_perbaikan && item.foto_perbaikan.trim() !== '';
    const fotoPerbaikan = hasFotoPerbaikan
        ? `uploads/bukti_perbaikan/${item.foto_perbaikan}` 
        : null;
    
    const kategoriLabel = {
        'jalan_lalu_lintas': 'Jalan & Lalu Lintas',
        'drainase_air': 'Drainase & Air',
        'fasilitas_publik': 'Fasilitas Publik',
        'lainnya': 'Lainnya'
    };
    
    const formatTanggal = (datetime) => {
        if (!datetime) return '-';
        const date = new Date(datetime);
        const options = { 
            day: 'numeric', 
            month: 'long', 
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('id-ID', options) + ' WIB';
    };
    
    // Style untuk foto arsip
    const fotoStyle = (item.is_arsip == 1 || item.is_deleted == 1) 
        ? 'filter: grayscale(30%); opacity: 0.85;' 
        : '';
    
    let content = `
        <!-- Foto Section -->
        <div class="detail-section">
            <div class="detail-section-title"><i class="bi bi-images me-1"></i> Dokumentasi Foto</div>
            <div class="foto-compare">
                <!-- Foto Kerusakan -->
                <div>
                    <img src="${fotoLaporan}" onclick="showImage(this.src)" onerror="this.src='assets/images/no-image.png'" style="${fotoStyle}">
                    <p><i class="bi bi-camera me-1"></i>Foto Kerusakan</p>
                </div>
                
                <!-- Foto Perbaikan atau Placeholder -->
                <div>
                    ${hasFotoPerbaikan ? `
                        <img src="${fotoPerbaikan}" onclick="showImage(this.src)" onerror="this.src='assets/images/no-image.png'" style="${fotoStyle}">
                        <p><i class="bi bi-camera-fill me-1"></i>Foto Setelah Perbaikan</p>
                    ` : `
                        <div style="
                            width: 100%;
                            height: 180px;
                            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
                            border: 2px dashed #dee2e6;
                            border-radius: 10px;
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            justify-content: center;
                            color: #6c757d;
                            padding: 15px;
                        ">
                            <i class="bi bi-image" style="font-size: 3rem; opacity: 0.3; margin-bottom: 10px;"></i>
                            <strong style="font-size: 1rem; margin-bottom: 5px;">Belum Ada Foto</strong>
                            <small style="font-size: 0.85rem; opacity: 0.7;">Menunggu perbaikan</small>
                        </div>
                        <p style="text-align: center; margin-top: 8px; color: #6c757d; font-size: 0.85rem;">
                            <i class="bi bi-clock-history me-1"></i>Belum Diperbaiki
                        </p>
                    `}
                </div>
            </div>
        </div>
        
        <!-- Info Section -->
        <div class="detail-section">
            <div class="detail-section-title"><i class="bi bi-info-circle me-1"></i> Informasi Laporan</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded">
                        <small class="text-muted d-block">Status</small>
                        <strong>${statusBadge}</strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded">
                        <small class="text-muted d-block">Kategori</small>
                        <strong>${kategoriLabel[item.kategori] || item.kategori}</strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded">
                        <small class="text-muted d-block">Tingkat Kerusakan</small>
                        <span class="badge-tingkat ${item.tingkat_kerusakan}">${item.tingkat_kerusakan.charAt(0).toUpperCase() + item.tingkat_kerusakan.slice(1)}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded">
                        <small class="text-muted d-block">Tanggal Lapor</small>
                        <strong>${formatTanggal(item.tanggal_lapor)}</strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded">
                        <small class="text-muted d-block">Pelapor</small>
                        <strong>${item.nama_pelapor || 'Anonim'}</strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded">
                        <small class="text-muted d-block">Koordinat</small>
                        <strong>${item.latitude}, ${item.longitude}</strong>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Alamat Section -->
        <div class="detail-section">
            <div class="detail-section-title"><i class="bi bi-geo-alt me-1"></i> Alamat Lokasi</div>
            <div class="bg-light p-3 rounded">
                ${item.alamat}
            </div>
        </div>
        
        <!-- Deskripsi Section -->
        <div class="detail-section">
            <div class="detail-section-title"><i class="bi bi-chat-text me-1"></i> Deskripsi Kerusakan</div>
            <div class="bg-light p-3 rounded">
                ${item.deskripsi_kerusakan}
            </div>
        </div>
        
        ${item.catatan_admin ? `
        <!-- Catatan Admin Section -->
        <div class="detail-section">
            <div class="detail-section-title"><i class="bi bi-clipboard-check me-1"></i> Catatan Admin</div>
            <div class="bg-light p-3 rounded">
                ${item.catatan_admin}
            </div>
        </div>
        ` : ''}
        
        ${(item.is_arsip == 1 || item.is_deleted == 1) && item.deleted_at ? `
        <!-- Info Arsip -->
        <div class="alert alert-secondary mb-0">
            <i class="bi bi-archive me-1"></i>
            Laporan ini diarsipkan pada: <strong>${formatTanggal(item.deleted_at)}</strong>
        </div>
        ` : ''}
        
        ${item.tanggal_update && (item.is_arsip != 1 && item.is_deleted != 1) ? `
        <!-- Update Info -->
        <div class="alert alert-success mb-0">
            <i class="bi bi-check-circle me-1"></i>
            Terakhir diupdate: <strong>${formatTanggal(item.tanggal_update)}</strong>
        </div>
        ` : ''}
    `;
    
    document.getElementById('modalDetailContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('modalDetail')).show();
}
    </script>
</body>
</html>