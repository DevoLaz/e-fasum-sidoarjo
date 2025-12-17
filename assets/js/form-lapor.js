/**
 * Form Lapor - Mini Map & Validasi Lokasi
 * Validasi menggunakan polygon dari GeoServer
 * Notifikasi menggunakan showToast() dari map.js
 */

(function() {
    'use strict';
    
    console.log('[Form] ========== LOADING form-lapor.js ==========');
    
    // ========================================
    // VARIABEL
    // ========================================
    let formMiniMap = null;
    let formMiniMapMarker = null;
    let sidoarjoPolygon = null;
    
    // Bounding box untuk VIEW (bukan validasi)
    const VIEW_BOUNDS = {
        south: -7.58,
        north: -7.33,
        west: 112.58,
        east: 112.88
    };
    
    // ========================================
    // LOAD POLYGON DARI GEOSERVER
    // ========================================
    function loadPolygon() {
        if (typeof kecamatanGeoJSON !== 'undefined' && kecamatanGeoJSON && kecamatanGeoJSON.features) {
            sidoarjoPolygon = kecamatanGeoJSON;
            console.log('[Form] ✓ Polygon dari map.js:', sidoarjoPolygon.features.length, 'kecamatan');
            return;
        }
        
        fetch('api/proxy_wfs.php')
            .then(res => res.json())
            .then(data => {
                sidoarjoPolygon = data;
                console.log('[Form] ✓ Polygon dari API:', data.features.length, 'kecamatan');
            })
            .catch(err => {
                console.error('[Form] ✗ Gagal load polygon:', err);
            });
    }
    
    // ========================================
    // CEK TITIK DALAM POLYGON (Ray Casting)
    // ========================================
    function pointInPolygon(lat, lng, polygon) {
        let inside = false;
        const x = lng, y = lat;
        
        for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
            const xi = polygon[i][0], yi = polygon[i][1];
            const xj = polygon[j][0], yj = polygon[j][1];
            
            if (((yi > y) !== (yj > y)) && (x < (xj - xi) * (y - yi) / (yj - yi) + xi)) {
                inside = !inside;
            }
        }
        return inside;
    }
    
    // ========================================
    // VALIDASI LOKASI (POLYGON)
    // ========================================
    function isValidLocation(lat, lng) {
        console.log('[Form] Validasi:', lat, lng);
        
        const polygonData = sidoarjoPolygon || 
                            (typeof kecamatanGeoJSON !== 'undefined' ? kecamatanGeoJSON : null);
        
        if (!polygonData || !polygonData.features) {
            console.warn('[Form] Polygon belum ada, fallback ke bounding box');
            return lat >= VIEW_BOUNDS.south && lat <= VIEW_BOUNDS.north &&
                   lng >= VIEW_BOUNDS.west && lng <= VIEW_BOUNDS.east;
        }
        
        for (const feature of polygonData.features) {
            const geometry = feature.geometry;
            const kecamatan = feature.properties.WADMKC || 'Unknown';
            
            if (geometry.type === 'Polygon') {
                if (pointInPolygon(lat, lng, geometry.coordinates[0])) {
                    console.log('[Form] ✓ Dalam kecamatan:', kecamatan);
                    return true;
                }
            } else if (geometry.type === 'MultiPolygon') {
                for (const poly of geometry.coordinates) {
                    if (pointInPolygon(lat, lng, poly[0])) {
                        console.log('[Form] ✓ Dalam kecamatan:', kecamatan);
                        return true;
                    }
                }
            }
        }
        
        console.log('[Form] ✗ Di luar Sidoarjo');
        return false;
    }
    
// ========================================
// AMBIL GPS
// ========================================
window.ambilGPS = function(btn) {
    console.log('[Form] ===== ambilGPS() =====');
    
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Mencari...';
    
    if (!navigator.geolocation) {
        btn.disabled = false;
        btn.innerHTML = originalText;
        showToast('Error', 'Browser tidak mendukung GPS', 'danger');
        return;
    }
    
    navigator.geolocation.getCurrentPosition(
        function(pos) {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            
            console.log('[Form] GPS:', lat, lng);
            
            // Reset button dulu
            btn.disabled = false;
            btn.innerHTML = originalText;
            
            // Validasi
            const isValid = isValidLocation(lat, lng);
            
            if (!isValid) {
                // DITOLAK - tidak isi koordinat, langsung return
                showToast('Lokasi Ditolak', 'Lokasi Anda berada di luar wilayah Kabupaten Sidoarjo', 'danger');
                return;
            }
            
            // VALID - baru isi koordinat
            document.getElementById('latitude').value = lat.toFixed(8);
            document.getElementById('longitude').value = lng.toFixed(8);
            
            // Update marker
            if (formMiniMap) {
                const latlng = L.latLng(lat, lng);
                if (formMiniMapMarker) {
                    formMiniMapMarker.setLatLng(latlng);
                } else {
                    formMiniMapMarker = L.marker(latlng, { draggable: true }).addTo(formMiniMap);
                    setupMarkerDrag();
                }
                formMiniMap.setView(latlng, 15);
            }
            
            showToast('Sukses', 'Lokasi GPS berhasil diambil', 'success');
        },
        function(err) {
            btn.disabled = false;
            btn.innerHTML = originalText;
            
            let pesan = 'Gagal mendapatkan lokasi';
            switch(err.code) {
                case err.PERMISSION_DENIED:
                    pesan = 'Izin lokasi ditolak oleh browser';
                    break;
                case err.POSITION_UNAVAILABLE:
                    pesan = 'Informasi lokasi tidak tersedia';
                    break;
                case err.TIMEOUT:
                    pesan = 'Waktu permintaan habis, coba lagi';
                    break;
            }
            showToast('Gagal GPS', pesan, 'danger');
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
    );
};
    
    // ========================================
    // SETUP MARKER DRAG
    // ========================================
    function setupMarkerDrag() {
        if (!formMiniMapMarker) return;
        
        formMiniMapMarker.on('dragend', function(ev) {
            const pos = ev.target.getLatLng();
            console.log('[Form] Marker drag:', pos.lat.toFixed(5), pos.lng.toFixed(5));
            
            if (!isValidLocation(pos.lat, pos.lng)) {
                showToast('Lokasi Ditolak', 'Lokasi di luar wilayah Sidoarjo', 'danger');
                
                // Reset ke posisi lama
                const oldLat = parseFloat(document.getElementById('latitude').value);
                const oldLng = parseFloat(document.getElementById('longitude').value);
                if (!isNaN(oldLat) && !isNaN(oldLng)) {
                    formMiniMapMarker.setLatLng([oldLat, oldLng]);
                }
                return;
            }
            
            document.getElementById('latitude').value = pos.lat.toFixed(8);
            document.getElementById('longitude').value = pos.lng.toFixed(8);
            showToast('Sukses', 'Lokasi diperbarui', 'success');
        });
    }
    
    // ========================================
    // BUKA MINI MAP
    // ========================================
    window.bukaMiniMap = function() {
        console.log('[Form] ===== bukaMiniMap() =====');
        
        const container = document.getElementById('miniMap');
        if (!container) {
            console.error('[Form] #miniMap tidak ditemukan');
            return;
        }
        
        // Toggle
        if (container.style.display === 'block') {
            container.style.display = 'none';
            return;
        }
        
        // Tampilkan
        container.style.display = 'block';
        container.style.height = '250px';
        container.style.width = '100%';
        container.style.borderRadius = '8px';
        container.style.border = '1px solid #dee2e6';
        container.style.marginTop = '10px';
        
        if (!formMiniMap) {
            setTimeout(() => initMiniMap(container), 100);
        } else {
            setTimeout(() => formMiniMap.invalidateSize(), 100);
        }
    };
    
    // ========================================
    // INIT MINI MAP
    // ========================================
    function initMiniMap(container) {
        console.log('[Form] Init mini map...');
        
        // Bounds untuk navigasi (lebih luas dari Sidoarjo)
        const maxBounds = L.latLngBounds(
            [VIEW_BOUNDS.south - 0.15, VIEW_BOUNDS.west - 0.15],
            [VIEW_BOUNDS.north + 0.15, VIEW_BOUNDS.east + 0.15]
        );
        
        const viewBounds = L.latLngBounds(
            [VIEW_BOUNDS.south, VIEW_BOUNDS.west],
            [VIEW_BOUNDS.north, VIEW_BOUNDS.east]
        );
        
        formMiniMap = L.map(container, {
            center: [-7.45, 112.72],
            zoom: 11,
            minZoom: 9,
            maxZoom: 18,
            maxBounds: maxBounds,
            maxBoundsViscosity: 0.8,
            zoomControl: true,
            attributionControl: false
        });
        
        // Basemap
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(formMiniMap);
        
        // WMS batas kecamatan
        try {
            L.tileLayer.wms('http://localhost:8085/geoserver/sidoarjo/wms', {
                layers: 'sidoarjo:ADMINISTRASIKEC_25K',
                format: 'image/png',
                transparent: true,
                opacity: 0.8
            }).addTo(formMiniMap);
        } catch(e) {
            console.warn('[Form] WMS error:', e);
        }
        
        formMiniMap.fitBounds(viewBounds, { padding: [20, 20] });
        
        // Event klik
        formMiniMap.on('click', function(e) {
            const lat = e.latlng.lat;
            const lng = e.latlng.lng;
            
            console.log('[Form] Klik:', lat.toFixed(5), lng.toFixed(5));
            
            if (!isValidLocation(lat, lng)) {
                showToast('Lokasi Ditolak', 'Pilih lokasi di dalam wilayah Kabupaten Sidoarjo', 'danger');
                return;
            }
            
            document.getElementById('latitude').value = lat.toFixed(8);
            document.getElementById('longitude').value = lng.toFixed(8);
            
            if (formMiniMapMarker) {
                formMiniMapMarker.setLatLng(e.latlng);
            } else {
                formMiniMapMarker = L.marker(e.latlng, { draggable: true }).addTo(formMiniMap);
                setupMarkerDrag();
            }
            
            showToast('Sukses', 'Lokasi berhasil dipilih', 'success');
        });
        
        setTimeout(() => {
            formMiniMap.invalidateSize();
            console.log('[Form] ✓ Mini map siap!');
        }, 200);
    }
    
    // ========================================
    // RESET SAAT MODAL TUTUP
    // ========================================
    document.addEventListener('DOMContentLoaded', function() {
        loadPolygon();
        
        const modal = document.getElementById('modalLapor');
        if (modal) {
            modal.addEventListener('hidden.bs.modal', function() {
                const container = document.getElementById('miniMap');
                if (container) container.style.display = 'none';
                
                if (formMiniMapMarker && formMiniMap) {
                    formMiniMap.removeLayer(formMiniMapMarker);
                    formMiniMapMarker = null;
                }
            });
            
            modal.addEventListener('shown.bs.modal', function() {
                if (!sidoarjoPolygon) loadPolygon();
            });
        }
    });
    
    console.log('[Form] ========== form-lapor.js LOADED ==========');
    
})();