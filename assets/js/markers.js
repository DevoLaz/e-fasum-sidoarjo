/**
 * markers.js
 * Marker, popup, dan render
 */

// Load markers dari API
function loadMarkers() {
    fetch(CONFIG.API.PENGADUAN)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allData = data.data;
                renderMarkers(allData);
            }
        })
        .catch(error => console.error('Error loading markers:', error));
}

// Render markers
function renderMarkers(data) {
    if (!Array.isArray(data)) return;

    const statusFilters = getCheckedValues('.filter-status');
    const kategoriFilters = getCheckedValues('.filter-kategori');
    const tingkatFilters = getCheckedValues('.filter-tingkat');
    const showArsip = document.getElementById('filterArsip')?.checked || false;

    const dataAktif = data.filter(item => item.is_deleted != 1);
    const dataArsip = data.filter(item => item.is_deleted == 1);

    const filteredAktif = dataAktif.filter(item => {
        return statusFilters.includes(item.status) &&
               kategoriFilters.includes(item.kategori) &&
               tingkatFilters.includes(item.tingkat_kerusakan);
    });

    const filteredArsip = dataArsip.filter(item => {
        return kategoriFilters.includes(item.kategori) &&
               tingkatFilters.includes(item.tingkat_kerusakan);
    });

    // Clear & render aktif
    markersLayer.clearLayers();
    filteredAktif.forEach(item => {
        markersLayer.addLayer(createMarker(item));
    });

    // Clear & render arsip
    arsipMarkersLayer.clearLayers();
    if (showArsip) {
        filteredArsip.forEach(item => {
            arsipMarkersLayer.addLayer(createMarker(item));
        });
    }

    updateChoropleth();
    // Cek zoom level setelah render
    handleZoomChange();
}

// Create marker
function createMarker(item) {
    const isArsip = item.is_deleted == 1;
    
    let iconUrl = item.status === 'belum' 
        ? 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png'
        : 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png';
    
    if (isArsip) {
        iconUrl = 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-grey.png';
    }
    
    const customIcon = L.icon({
        iconUrl: iconUrl,
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });
    
    const marker = L.marker([item.latitude, item.longitude], { 
        icon: customIcon,
        opacity: isArsip ? 0.45 : 1
    });
    
    marker.bindPopup(createPopupContent(item), {
        maxWidth: 320,
        className: isArsip ? 'custom-popup popup-arsip' : 'custom-popup'
    });
    
    return marker;
}

// Create popup content
function createPopupContent(item) {
    const isArsip = item.is_deleted == 1;
    
    let statusClass, statusText, statusIcon;
    
    if (isArsip) {
        statusClass = 'status-arsip';
        statusText = 'Arsip - Sudah Diperbaiki';
        statusIcon = 'bi-archive';
    } else if (item.status === 'belum') {
        statusClass = 'status-belum';
        statusText = 'Belum Ditangani';
        statusIcon = 'bi-exclamation-circle';
    } else {
        statusClass = 'status-sudah';
        statusText = 'Sudah Diperbaiki';
        statusIcon = 'bi-check-circle';
    }
    
    const tingkatClass = item.tingkat_kerusakan;
    const tingkatText = item.tingkat_kerusakan.charAt(0).toUpperCase() + item.tingkat_kerusakan.slice(1);
    
    const kategoriText = formatKategori(item.kategori);
    const tanggalText = formatTanggal(item.tanggal_lapor);
    
    const fotoUrl = item.foto_laporan 
        ? `uploads/laporan/${item.foto_laporan}` 
        : 'assets/images/no-image.png';
    
    // Truncate description
    const deskripsiShort = item.deskripsi_kerusakan.length > 80 
        ? item.deskripsi_kerusakan.substring(0, 80) + '...' 
        : item.deskripsi_kerusakan;
    
    // Info tambahan untuk arsip
    let arsipInfo = '';
    if (isArsip && item.deleted_at) {
        arsipInfo = `
            <div class="popup-info-row popup-arsip-info">
                <i class="bi bi-calendar-x"></i>
                <span>Diarsipkan: ${formatTanggal(item.deleted_at)}</span>
            </div>
        `;
    }
    
    return `
        <div class="popup-container ${isArsip ? 'popup-container-arsip' : ''}">
            <div class="popup-header ${statusClass}">
                <i class="bi ${statusIcon}"></i>
                <div class="popup-header-text">
                    <h6>${statusText}</h6>
                    <small>${kategoriText}</small>
                </div>
            </div>
            <div class="popup-body">
                <img src="${fotoUrl}" alt="Foto Kerusakan" class="popup-image ${isArsip ? 'popup-image-arsip' : ''}" 
                     onclick="showDetail(${item.id})" onerror="this.src='assets/images/no-image.png'">
                <div class="popup-info">
                    <div class="popup-info-row">
                        <i class="bi bi-geo-alt-fill"></i>
                        <span>${item.alamat}</span>
                    </div>
                    <div class="popup-info-row">
                        <i class="bi bi-speedometer2"></i>
                        <span>Kerusakan: <span class="badge-tingkat ${tingkatClass}">${tingkatText}</span></span>
                    </div>
                    <div class="popup-info-row">
                        <i class="bi bi-calendar3"></i>
                        <span>${tanggalText}</span>
                    </div>
                    ${arsipInfo}
                    <div class="popup-info-row">
                        <i class="bi bi-chat-text"></i>
                        <span class="popup-description">${deskripsiShort}</span>
                    </div>
                </div>
            </div>
            <div class="popup-footer">
                <button class="btn btn-${isArsip ? 'secondary' : 'primary'} btn-sm popup-btn-detail" onclick="showDetail(${item.id})">
                    <i class="bi bi-eye me-1"></i>Lihat Detail
                </button>
            </div>
        </div>
    `;
}

// Show detail modal
function showDetail(id) {
    const item = allData.find(d => d.id == id);
    if (!item) return;
    
    const isArsip = item.is_deleted == 1;
    
    let statusClass, statusText, statusBadgeClass;
    
    if (isArsip) {
        statusClass = 'status-arsip';
        statusText = 'Arsip - Sudah Diperbaiki';
        statusBadgeClass = 'bg-secondary';
    } else if (item.status === 'belum') {
        statusClass = 'status-belum';
        statusText = 'Belum Ditangani';
        statusBadgeClass = 'bg-danger';
    } else {
        statusClass = 'status-sudah';
        statusText = 'Sudah Diperbaiki';
        statusBadgeClass = 'bg-success';
    }
    
    const tingkatText = item.tingkat_kerusakan.charAt(0).toUpperCase() + item.tingkat_kerusakan.slice(1);
    const kategoriText = formatKategori(item.kategori);
    const tanggalLapor = formatTanggal(item.tanggal_lapor);
    const tanggalUpdate = item.tanggal_update ? formatTanggal(item.tanggal_update) : '-';
    const tanggalHapus = item.deleted_at ? formatTanggal(item.deleted_at) : '-';
    
    const fotoLaporan = item.foto_laporan 
        ? `uploads/laporan/${item.foto_laporan}` 
        : 'assets/images/no-image.png';
    
    // Cek apakah ada foto perbaikan
    const hasFotoPerbaikan = item.foto_perbaikan && item.foto_perbaikan.trim() !== '';
    const fotoPerbaikan = hasFotoPerbaikan
        ? `uploads/bukti_perbaikan/${item.foto_perbaikan}` 
        : null;
    
    const namaPelapor = item.nama_pelapor || 'Anonim';
    const noTelepon = item.no_telepon || '-';
    
    // Info arsip tambahan
    const arsipSection = isArsip ? `
        <div class="detail-section">
            <div class="detail-section-title">
                <i class="bi bi-archive me-2"></i>Informasi Arsip
            </div>
            <div class="alert alert-secondary">
                <i class="bi bi-info-circle me-2"></i>
                Laporan ini telah diarsipkan pada <strong>${tanggalHapus}</strong> 
                setelah perbaikan selesai dilakukan.
            </div>
        </div>
    ` : '';
    
    const content = `
        ${arsipSection}
        
        <div class="detail-section">
            <div class="detail-section-title">Foto Dokumentasi</div>
            <div class="detail-images">
                <!-- Foto Kerusakan -->
                <div class="detail-image-container ${isArsip ? 'detail-image-arsip' : ''}">
                    <img src="${fotoLaporan}" alt="Foto Laporan" onclick="showImage(this.src)"
                         onerror="this.src='assets/images/no-image.png'">
                    <p><i class="bi bi-camera me-1"></i>Foto Kerusakan</p>
                </div>
                
                <!-- Foto Perbaikan atau Placeholder -->
                <div class="detail-image-container ${isArsip ? 'detail-image-arsip' : ''}">
                    ${hasFotoPerbaikan ? `
                        <img src="${fotoPerbaikan}" alt="Foto Perbaikan" onclick="showImage(this.src)"
                             onerror="this.src='assets/images/no-image.png'">
                        <p><i class="bi bi-camera-fill me-1"></i>Foto Setelah Perbaikan</p>
                    ` : `
                        <div style="
                            width: 100%;
                            height: 100%;
                            min-height: 200px;
                            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
                            border: 2px dashed #dee2e6;
                            border-radius: 10px;
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            justify-content: center;
                            color: #6c757d;
                            padding: 20px;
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
        
        <div class="detail-section">
            <div class="detail-section-title">Informasi Laporan</div>
            <div class="detail-info-grid">
                <div class="detail-info-item">
                    <label>Status</label>
                    <span><span class="badge ${statusBadgeClass}">${statusText}</span></span>
                </div>
                <div class="detail-info-item">
                    <label>Kategori</label>
                    <span>${kategoriText}</span>
                </div>
                <div class="detail-info-item">
                    <label>Tingkat Kerusakan</label>
                    <span class="badge-tingkat ${item.tingkat_kerusakan}">${tingkatText}</span>
                </div>
                <div class="detail-info-item">
                    <label>Tanggal Lapor</label>
                    <span>${tanggalLapor}</span>
                </div>
                <div class="detail-info-item">
                    <label>Pelapor</label>
                    <span>${namaPelapor}</span>
                </div>
                <div class="detail-info-item">
                    <label>No. Telepon</label>
                    <span>${noTelepon}</span>
                </div>
                <div class="detail-info-item">
                    <label>Koordinat</label>
                    <span>${item.latitude}, ${item.longitude}</span>
                </div>
                <div class="detail-info-item">
                    <label>Terakhir Update</label>
                    <span>${tanggalUpdate}</span>
                </div>
            </div>
        </div>
        
        <div class="detail-section">
            <div class="detail-section-title">Lokasi</div>
            <div class="detail-info-item">
                <label>Alamat</label>
                <span>${item.alamat}</span>
            </div>
        </div>
        
        <div class="detail-section">
            <div class="detail-section-title">Deskripsi Kerusakan</div>
            <div class="detail-description">
                ${item.deskripsi_kerusakan}
            </div>
        </div>
        
        ${item.catatan_admin ? `
        <div class="detail-section">
            <div class="detail-section-title">Catatan Admin</div>
            <div class="detail-description">
                ${item.catatan_admin}
            </div>
        </div>
        ` : ''}
    `;
    
    document.getElementById('modalDetailContent').innerHTML = content;
    
    const modal = new bootstrap.Modal(document.getElementById('modalDetail'));
    modal.show();
}

// HANDLE ZOOM CHANGE - Show/Hide Markers
let zoomToastShown = false;  // Flag biar toast tidak spam

function handleZoomChange() {
    const currentZoom = map.getZoom();
    const minZoom = CONFIG.MARKER_MIN_ZOOM || 13;
    
    if (currentZoom >= minZoom) {
        // Zoom dekat - tampilkan marker
        if (!map.hasLayer(markersLayer)) {
            map.addLayer(markersLayer);
        }
        if (!map.hasLayer(arsipMarkersLayer)) {
            map.addLayer(arsipMarkersLayer);
        }
        // Reset flag saat sudah zoom in
        zoomToastShown = false;
    } else {
        // Zoom jauh - sembunyikan marker
        if (map.hasLayer(markersLayer)) {
            map.removeLayer(markersLayer);
        }
        if (map.hasLayer(arsipMarkersLayer)) {
            map.removeLayer(arsipMarkersLayer);
        }
    }
}