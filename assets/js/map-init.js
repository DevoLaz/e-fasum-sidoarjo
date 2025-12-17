/**
 * map-init.js
 * Inisialisasi peta & layers
 */

// ========================================
// GLOBAL VARIABLES
// ========================================
let map;
let markersLayer;
let arsipMarkersLayer;
let wmsLayer;
let choroplethLayer;
let kecamatanGeoJSON = null;
let kecamatanLabelLayer;
let allData = [];

// INISIALISASI PETA
function initMap() {
    // Create Map
    map = L.map('map', {
        center: CONFIG.MAP_CENTER,
        zoom: CONFIG.MAP_ZOOM,
        zoomControl: false,
        maxBounds: CONFIG.MAX_VIEW_BOUNDS,
        maxBoundsViscosity: 0.8,
        minZoom: 8,
        maxZoom: 18,
        keyboard: false
    });


    // BASEMAPS
    // OpenStreetMap
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    });

    // Google Satellite
    const googleSatellite = L.tileLayer('https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', {
        attribution: '&copy; Google',
        maxZoom: 20
    });

    // Default basemap - OpenStreetMap
    osmLayer.addTo(map);

    // Simpan referensi basemap untuk custom control
    window.basemapLayers = {
        osm: osmLayer,
        satellite: googleSatellite
    };
    window.currentBasemap = 'osm';

    // WMS LAYER - Batas Kecamatan
    wmsLayer = L.tileLayer.wms(CONFIG.WMS_URL, {
        layers: CONFIG.WMS_LAYER,
        format: 'image/png',
        transparent: true,
        attribution: 'e-FASUM Sidoarjo',
        zIndex: 300
    }).addTo(map);

    // LAYER GROUPS
    kecamatanLabelLayer = L.featureGroup().addTo(map);
    arsipMarkersLayer = L.featureGroup().addTo(map);
    markersLayer = L.featureGroup().addTo(map);

    // CONTROLS
    // Zoom Control
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    
    // Locate Control (GPS)
    L.control.locate({ 
        position: 'bottomright',
        strings: { title: "Lokasi Saya" },
        locateOptions: { maxZoom: 16 }
    }).addTo(map);
    
    // Reset/Home Control
    addResetControl();
    
    // Fit to Sidoarjo
    map.fitBounds(CONFIG.SIDOARJO_BOUNDS);

    // ========================================
    // EVENTS
    // ========================================
    
    // Event: Zoom change - show/hide markers
    map.on('zoomend', function() {
        handleZoomChange();
    });
}

// SWITCH BASEMAP
function switchBasemap(type) {
    const layers = window.basemapLayers;
    
    // Hapus semua basemap dari map
    Object.values(layers).forEach(layer => {
        if (map.hasLayer(layer)) {
            map.removeLayer(layer);
        }
    });
    
    // Tambah basemap yang dipilih
    if (type === 'satellite') {
        layers.satellite.addTo(map);
    } else {
        layers.osm.addTo(map);
    }
    
    window.currentBasemap = type;
    
    // Pastikan overlay tetap di depan
    bringLayersToFront();
    
    console.log('Basemap switched to:', type);
}

// RESET CONTROL (Home Button)
function addResetControl() {
    const resetControl = L.control({ position: 'bottomright' });
    resetControl.onAdd = function() {
        const div = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-reset');
        div.innerHTML = `<a href="#" class="map-btn" title="Kembali ke Sidoarjo"><i class="bi bi-house-door-fill"></i></a>`;
        L.DomEvent.on(div, 'click', function(e) {
            L.DomEvent.stopPropagation(e);
            L.DomEvent.preventDefault(e);
            map.fitBounds(CONFIG.SIDOARJO_BOUNDS);
        });
        return div;
    };
    resetControl.addTo(map);
}


// BRING LAYERS TO FRONT
function bringLayersToFront() {
    try {
        if (wmsLayer && map.hasLayer(wmsLayer)) wmsLayer.bringToFront();
        if (choroplethLayer && map.hasLayer(choroplethLayer)) choroplethLayer.bringToFront();
        if (markersLayer && map.hasLayer(markersLayer)) markersLayer.bringToFront();
        if (arsipMarkersLayer && map.hasLayer(arsipMarkersLayer)) arsipMarkersLayer.bringToFront();
        if (kecamatanLabelLayer && map.hasLayer(kecamatanLabelLayer)) kecamatanLabelLayer.bringToFront();
    } catch (e) {
        console.warn('bringLayersToFront error:', e.message);
    }
}