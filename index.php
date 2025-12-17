<?php
/**
 * e-FASUM Sidoarjo
 * Halaman Utama - Dashboard & Peta Interaktif
 */

require_once 'config/database.php';

// Ambil statistik pengaduan
try {
    $pdo = getConnection();
    
    // Total pengaduan AKTIF (tidak termasuk yang dihapus)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE is_deleted = 0");
    $total = $stmt->fetch()['total'];
    
    // Belum ditangani (hanya yang aktif)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'belum' AND is_deleted = 0");
    $belum = $stmt->fetch()['total'];
    
    // Sudah diperbaiki (AKTIF + ARSIP)
    // Karena yang diarsip biasanya adalah yang sudah selesai
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'sudah'");
    $sudah = $stmt->fetch()['total'];
    
    // OPSIONAL: Hitung arsip terpisah
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE is_deleted = 1");
    $arsip = $stmt->fetch()['total'];
    
} catch (Exception $e) {
    $total = $belum = $sudah = $arsip = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>e-FASUM Sidoarjo | Pengaduan Fasilitas Umum</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <!-- Leaflet Locate CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet.locatecontrol@0.79.0/dist/L.Control.Locate.min.css" />
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateX(-50%) translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    }
</style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container-fluid">
            <!-- Logo & Brand -->
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="bi bi-building-gear me-2 fs-4"></i>
                <div>
                    <span class="fw-bold">e-FASUM</span>
                    <small class="d-block" style="font-size: 0.7rem; margin-top: -3px;">Sidoarjo</small>
                </div>
            </a>
            
            <!-- Navbar Toggle (Mobile) -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <!-- Navbar Menu -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="bi bi-map me-1"></i> Peta
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tabel.php">
                            <i class="bi bi-table me-1"></i> Data Pengaduan
                        </a>
                    </li>
                </ul>
                
                <!-- Login Button -->
                <div class="d-flex">
                    <a href="admin/login.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-person-lock me-1"></i> Login Admin
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <div class="main-container">

    <!-- LEGEND CONTROL - Pojok Kanan Atas -->
    <div class="legend-control" id="legendControl">
        <button class="legend-toggle" id="legendToggle" title="Legenda">
            <i class="bi bi-layers-fill"></i>
        </button>
        
        <div class="legend-dropdown" id="legendDropdown">
            <div class="legend-header">
                </i>Legenda
            </div>
            
            <div class="legend-body">
                <!-- Basemap -->
                <div class="legend-group">
                    <label class="legend-label">BASEMAP</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="basemap" id="basemapOSM" value="osm" checked>
                        <label class="form-check-label" for="basemapOSM"> 
                            </i> OpenStreetMap
                    </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="basemap" id="basemapSatellite" value="satellite">
                        <label class="form-check-label" for="basemapSatellite">
                            </i> Google Satellite
                        </label>
                    </div>
                </div>
                
                <hr class="my-2">
                
                <!-- Overlay Layers -->
                <div class="legend-group">
                    <label class="legend-label">OVERLAY</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="layerKecamatan" checked>
                        <label class="form-check-label" for="layerKecamatan">
                            </i> Batas Kecamatan
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="layerHeatmap">
                        <label class="form-check-label" for="layerHeatmap">
                            </i> Choropleth Map
                        </label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">
            <!-- Toggle Button (Mobile) -->
            <button class="sidebar-toggle d-lg-none" id="sidebarToggle">
                <i class="bi bi-chevron-left"></i>
            </button>
            
            <!-- Statistik -->
            <div class="sidebar-section">
                <h6 class="sidebar-title">
                    <i class="bi bi-bar-chart me-2"></i>Statistik
                </h6>
                <div class="stats-container">
                    <div class="stat-card stat-total">
                        <div class="stat-number"><?= $total ?></div>
                        <div class="stat-label">Total Laporan</div>
                    </div>
                    <div class="stat-card stat-pending">
                        <div class="stat-number"><?= $belum ?></div>
                        <div class="stat-label">Belum Ditangani</div>
                    </div>
                    <div class="stat-card stat-done">
                        <div class="stat-number"><?= $sudah ?></div>
                        <div class="stat-label">Sudah Diperbaiki</div>
                    </div>
                </div>
            </div>
            
            <!-- Filter Status -->
<div class="sidebar-section">
    <h6 class="sidebar-title d-flex justify-content-between align-items-center">
        <span><i class="bi bi-funnel me-2"></i>Filter Status</span>
        <!-- Toggle Master -->
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="toggleAllFilter" checked>
        </div>
    </h6>
    
    <div id="filterGroup">
        <div class="form-check">
            <input class="form-check-input filter-status" type="checkbox" value="belum" id="filterBelum" checked>
            <label class="form-check-label" for="filterBelum">
                <span class="badge bg-danger me-1">●</span> Belum Ditangani
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input filter-status" type="checkbox" value="sudah" id="filterSudah" checked>
            <label class="form-check-label" for="filterSudah">
                <span class="badge bg-success me-1">●</span> Sudah Diperbaiki
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input filter-arsip" type="checkbox" value="arsip" id="filterArsip">
            <label class="form-check-label" for="filterArsip">
                <span class="badge bg-secondary me-1" style="opacity: 0.5;">●</span> Arsip (dihapus)
            </label>
        </div>
    </div>
</div>
            
            <!-- Filter Kategori -->
<div class="sidebar-section">
    <h6 class="sidebar-title d-flex justify-content-between align-items-center">
        <span><i class="bi bi-tags me-2"></i>Filter Kategori</span>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="toggleKategori" checked>
        </div>
    </h6>
    <div id="filterKategoriGroup">
        <div class="form-check">
            <input class="form-check-input filter-kategori" type="checkbox" value="jalan_lalu_lintas" id="filterJalan" checked>
            <label class="form-check-label" for="filterJalan">
                <i class="bi bi-signpost-split me-1"></i> Jalan & Lalu Lintas
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input filter-kategori" type="checkbox" value="drainase_air" id="filterDrainase" checked>
            <label class="form-check-label" for="filterDrainase">
                <i class="bi bi-water me-1"></i> Drainase & Air
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input filter-kategori" type="checkbox" value="fasilitas_publik" id="filterFasum" checked>
            <label class="form-check-label" for="filterFasum">
                <i class="bi bi-buildings me-1"></i> Fasilitas Publik
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input filter-kategori" type="checkbox" value="lainnya" id="filterLainnya" checked>
            <label class="form-check-label" for="filterLainnya">
                <i class="bi bi-three-dots me-1"></i> Lainnya
            </label>
        </div>
    </div>
</div>

<!-- Filter Tingkat Kerusakan -->
<div class="sidebar-section">
    <h6 class="sidebar-title d-flex justify-content-between align-items-center">
        <span><i class="bi bi-thermometer-half me-2"></i>Tingkat Kerusakan</span>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="toggleKerusakan" checked>
        </div>
    </h6>
    <div id="filterKerusakanGroup">
        <div class="form-check">
            <input class="form-check-input filter-tingkat" type="checkbox" value="ringan" id="filterRingan" checked>
            <label class="form-check-label" for="filterRingan">
                <span class="badge-tingkat ringan me-1">Ringan</span>
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input filter-tingkat" type="checkbox" value="sedang" id="filterSedang" checked>
            <label class="form-check-label" for="filterSedang">
                <span class="badge-tingkat sedang me-1">Sedang</span>
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input filter-tingkat" type="checkbox" value="berat" id="filterBerat" checked>
            <label class="form-check-label" for="filterBerat">
                <span class="badge-tingkat berat me-1">Berat</span>
            </label>
        </div>
    </div>
</div>

            <!-- Tombol Lapor -->
            <div class="sidebar-section mt-auto">
                <button class="btn btn-danger w-100 btn-lapor" data-bs-toggle="modal" data-bs-target="#modalLapor">
                    <i class="bi bi-plus-circle me-2"></i>Buat Laporan Baru
                </button>
            </div>
        </aside>

        <!-- MAP CONTAINER -->
        <main class="map-wrapper">
            <div id="map"></div>
        </main>
    </div>

    <!-- MODAL: Form Laporan Baru -->
    <div class="modal fade" id="modalLapor" tabindex="-1" aria-labelledby="modalLaporLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalLaporLabel">
                        <i class="bi bi-plus-circle me-2"></i>Buat Laporan Pengaduan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="formLapor" enctype="multipart/form-data">
                        <div class="row">
                            <!-- Kolom Kiri -->
                            <div class="col-md-6">
                                <!-- Kategori -->
                                <div class="mb-3">
                                    <label for="kategori" class="form-label">Kategori <span class="text-danger">*</span></label>
                                    <select class="form-select" id="kategori" name="kategori" required>
                                        <option value="">-- Pilih Kategori --</option>
                                        <option value="jalan_lalu_lintas">Jalan & Lalu Lintas</option>
                                        <option value="drainase_air">Drainase & Air</option>
                                        <option value="fasilitas_publik">Fasilitas Publik</option>
                                        <option value="lainnya">Lainnya</option>
                                    </select>
                                </div>
                                
                                <!-- Nama Pelapor -->
                                <div class="mb-3">
                                    <label for="nama_pelapor" class="form-label">Nama Pelapor <small class="text-muted">(opsional)</small></label>
                                    <input type="text" class="form-control" id="nama_pelapor" name="nama_pelapor" placeholder="Kosongkan jika ingin anonim">
                                </div>
                                
                                <!-- No Telepon -->
                                <div class="mb-3">
                                    <label for="no_telepon" class="form-label">No. Telepon <small class="text-muted">(opsional)</small></label>
                                    <input type="tel" class="form-control" id="no_telepon" name="no_telepon" placeholder="08xxxxxxxxxx" inputmode="numeric" pattern="[0-9]*" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                </div>
                                
                                <!-- Tingkat Kerusakan -->
                                <div class="mb-3">
                                    <label class="form-label">Tingkat Kerusakan <span class="text-danger">*</span></label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="tingkat_kerusakan" id="tingkatRingan" value="ringan" required>
                                            <label class="form-check-label text-success" for="tingkatRingan">
                                                <i class="bi bi-circle-fill me-1"></i>Ringan
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="tingkat_kerusakan" id="tingkatSedang" value="sedang">
                                            <label class="form-check-label text-warning" for="tingkatSedang">
                                                <i class="bi bi-circle-fill me-1"></i>Sedang
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="tingkat_kerusakan" id="tingkatBerat" value="berat">
                                            <label class="form-check-label text-danger" for="tingkatBerat">
                                                <i class="bi bi-circle-fill me-1"></i>Berat
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Upload Foto -->
                                <div class="mb-3">
                                    <label for="foto_laporan" class="form-label">Foto Kerusakan <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control" id="foto_laporan" name="foto_laporan" accept="image/*" required>
                                    <small class="text-muted">Format: JPG, PNG, WEBP. Maks: 5MB</small>
                                    <div id="previewFoto" class="mt-2"></div>
                                </div>
                            </div>
                            
                            <!-- Kolom Kanan -->
                            <div class="col-md-6">
                                <!-- Lokasi -->
                                <div class="mb-3">
                                    <label class="form-label">Lokasi <span class="text-danger">*</span></label>
                                    <div class="input-group mb-2">
                                        <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                        <input type="text" class="form-control" id="latitude" name="latitude" placeholder="Latitude" required readonly>
                                        <input type="text" class="form-control" id="longitude" name="longitude" placeholder="Longitude" required readonly>
                                    </div>
                                   <div class="d-flex gap-2 mb-2">
    <button type="button" class="btn btn-outline-primary btn-sm flex-fill" id="btnGPS" onclick="ambilGPS(this)">
        <i class="bi bi-crosshair me-1"></i>Ambil dari GPS
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" id="btnPilihPeta" onclick="bukaMiniMap()">
        <i class="bi bi-hand-index me-1"></i>Pilih di Peta
    </button>
</div>
                                    <!-- Mini Map untuk pilih lokasi -->
                                    <div id="miniMap" style="height: 150px; border-radius: 8px; display: none;"></div>
                                </div>
                                
                                <!-- Alamat -->
                                <div class="mb-3">
                                    <label for="alamat" class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="alamat" name="alamat" rows="2" placeholder="Jl. Contoh No. 123, Kecamatan..." required></textarea>
                                </div>
                                
                                <!-- Deskripsi -->
                                <div class="mb-3">
                                    <label for="deskripsi_kerusakan" class="form-label">Deskripsi Kerusakan <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="deskripsi_kerusakan" name="deskripsi_kerusakan" rows="4" placeholder="Jelaskan kondisi kerusakan secara detail..." required></textarea>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Batal
                    </button>
                    <button type="submit" form="formLapor" class="btn btn-danger">
                        <i class="bi bi-send me-1"></i>Kirim Laporan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: Detail Laporan -->
    <div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="modalDetailLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalDetailLabel">
                        <i class="bi bi-info-circle me-2"></i>Detail Laporan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalDetailContent">
                    <!-- Content akan diisi via JavaScript -->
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

    <!-- TOAST Notification -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="toastNotif" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i class="bi bi-bell me-2"></i>
                <strong class="me-auto" id="toastTitle">Notifikasi</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="toastMessage">
                Pesan notifikasi
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet.locatecontrol@0.79.0/dist/L.Control.Locate.min.js"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script src="https://unpkg.com/simple-statistics@7.8.3/dist/simple-statistics.min.js"></script>
    
    <!-- Custom JavaScript -->
<script src="assets/js/config.js"></script>
<script src="assets/js/utils.js"></script>
<script src="assets/js/map-init.js"></script>
<script src="assets/js/markers.js"></script>
<script src="assets/js/choropleth.js"></script>
<script src="assets/js/filters.js"></script>
<script src="assets/js/form-lapor.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>