/**
 * filters.js
 * Event listeners dan filter controls
 */

// Inisialisasi semua event listeners
function initEventListeners() {
    // Sidebar Toggle (Mobile)
    initSidebarToggle();
    
    // Filter checkboxes
    initFilterListeners();
    
    // Layer toggles
    initLayerListeners();
    
    // Form submit
    initFormListeners();

    // Legend toggle (dropdown)
    initLegendToggle();
}

// Sidebar toggle untuk mobile
function initSidebarToggle() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
        });
    }
}

// Filter checkboxes
function initFilterListeners() {
    // Filter Status
    document.querySelectorAll('.filter-status').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            renderMarkers(allData);
        });
    });

    
    // Filter Kategori
    document.querySelectorAll('.filter-kategori').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            renderMarkers(allData);
        });
    });

    // Filter Tingkat Kerusakan
    document.querySelectorAll('.filter-tingkat').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            renderMarkers(allData);
        });
    });

    // Filter Arsip
    const filterArsip = document.getElementById('filterArsip');
    if (filterArsip) {
        filterArsip.addEventListener('change', function() {
            renderMarkers(allData);
        });
    }

    // Setup semua toggle sekaligus
const filterToggles = [
    { toggle: 'toggleAllFilter', group: 'filterGroup' },
    { toggle: 'toggleKategori', group: 'filterKategoriGroup' },
    { toggle: 'toggleKerusakan', group: 'filterKerusakanGroup' }
];

filterToggles.forEach(({ toggle, group }) => {
    document.getElementById(toggle).addEventListener('change', function() {
        const filterGroup = document.getElementById(group);
        const allCheckboxes = filterGroup.querySelectorAll('input[type="checkbox"]');
        
        allCheckboxes.forEach(cb => cb.checked = this.checked);
        renderMarkers(allData);
    });
});
}

// LAYER & BASEMAP LISTENERS
function initLayerListeners() {
    
    // ========================================
    // BASEMAP RADIO BUTTONS
    // ========================================
    const basemapOSM = document.getElementById('basemapOSM');
    const basemapSatellite = document.getElementById('basemapSatellite');
    
    if (basemapOSM) {
        basemapOSM.addEventListener('change', function() {
            if (this.checked) {
                switchBasemap('osm');
            }
        });
    }
    
    if (basemapSatellite) {
        basemapSatellite.addEventListener('change', function() {
            if (this.checked) {
                switchBasemap('satellite');
            }
        });
    }
    
    // ========================================
    // OVERLAY LAYERS
    // ========================================
    
    // Batas Kecamatan (WMS)
    const layerKecamatan = document.getElementById('layerKecamatan');
    if (layerKecamatan) {
        layerKecamatan.addEventListener('change', function() {
            if (this.checked) {
                map.addLayer(wmsLayer);
            } else {
                map.removeLayer(wmsLayer);
            }
            // Pastikan layer order benar
            bringLayersToFront();
        });
    }
    
    // Choropleth Map
    const layerHeatmap = document.getElementById('layerHeatmap');
    if (layerHeatmap) {
        layerHeatmap.addEventListener('change', function() {
            updateChoropleth();
        });
    }
}

// Form listeners
function initFormListeners() {
    // Form Submit
    const formLapor = document.getElementById('formLapor');
    if (formLapor) {
        formLapor.addEventListener('submit', function(e) {
            e.preventDefault();
            submitLaporan();
        });
    }
    
    // Preview Foto
    const fotoLaporan = document.getElementById('foto_laporan');
    if (fotoLaporan) {
        fotoLaporan.addEventListener('change', function(e) {
            previewImage(e.target);
        });
    }
}

// Preview image sebelum upload
function previewImage(input) {
    const preview = document.getElementById('previewFoto');
    if (!preview) return;
    
    preview.innerHTML = '';
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'max-width: 100%; max-height: 150px; border-radius: 8px; margin-top: 10px;';
            preview.appendChild(img);
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Submit laporan
function submitLaporan() {
    const form = document.getElementById('formLapor');
    const formData = new FormData(form);
    
    // Cari tombol submit
    let submitBtn = form.querySelector('button[type="submit"]');
    if (!submitBtn) {
        submitBtn = document.querySelector('button[form="formLapor"]');
    }
    
    // Validate koordinat
    if (!formData.get('latitude') || !formData.get('longitude')) {
        showToast('Error', 'Silakan pilih lokasi terlebih dahulu', 'danger');
        return;
    }
    
    // Disable button
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Mengirim...';
    }
    
    fetch(CONFIG.API.CREATE, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Enable button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan';
        }
        
        if (data.success) {
            showToast('Sukses', 'Laporan berhasil dikirim!', 'success');
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalLapor'));
            if (modal) modal.hide();
            
            // Reset form
            form.reset();
            
            // Reset preview
            const previewFoto = document.getElementById('previewFoto');
            if (previewFoto) previewFoto.innerHTML = '';
            
            // Reset mini map
            const miniMapDiv = document.getElementById('miniMap');
            if (miniMapDiv) miniMapDiv.style.display = 'none';
            
            // Reload markers
            loadMarkers();
            
            // Update statistics
            updateStatistics();
            
        } else {
            showToast('Error', data.message || 'Gagal mengirim laporan', 'danger');
        }
    })
    .catch(error => {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-send me-1"></i>Kirim Laporan';
        }
        showToast('Error', 'Terjadi kesalahan: ' + error.message, 'danger');
    });
}

// Update statistics di sidebar
function updateStatistics() {
    fetch(CONFIG.API.STATISTICS)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const totalEl = document.querySelector('.stat-total .stat-number');
                const pendingEl = document.querySelector('.stat-pending .stat-number');
                const doneEl = document.querySelector('.stat-done .stat-number');
                
                if (totalEl) totalEl.textContent = data.total;
                if (pendingEl) pendingEl.textContent = data.belum;
                if (doneEl) doneEl.textContent = data.sudah;
            }
        })
        .catch(error => console.error('Error updating statistics:', error));
}

// LEGEND TOGGLE (Dropdown)
function initLegendToggle() {
    const toggleBtn = document.getElementById('legendToggle');
    const dropdown = document.getElementById('legendDropdown');
    
    if (!toggleBtn || !dropdown) return;
    
    // Toggle dropdown saat button diklik
    toggleBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        toggleBtn.classList.toggle('active');
        dropdown.classList.toggle('show');
    });
    
    // Tutup dropdown saat klik di luar
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.legend-control')) {
            toggleBtn.classList.remove('active');
            dropdown.classList.remove('show');
        }
    });
    
    // Jangan tutup dropdown saat klik di dalam dropdown
    dropdown.addEventListener('click', function(e) {
        e.stopPropagation();
    });
}

