/**
 * config.js
 * Konfigurasi global untuk e-FASUM Sidoarjo
 */

const CONFIG = {

    MARKER_MIN_ZOOM: 13,  // Marker muncul mulai zoom 13+
    
    // Map Center (Sidoarjo)
    MAP_CENTER: [-7.4569, 112.6650],
    MAP_ZOOM: 11,
    
    // Bounding Box Sidoarjo
    SIDOARJO_BOUNDS: [
        [-7.58, 112.58],
        [-7.33, 112.88]
    ],
    
    // Max View Bounds (navigasi lebih luas)
    MAX_VIEW_BOUNDS: [
        [-8.50, 111.00],
        [-6.50, 114.50]
    ],
    
    // WMS Configuration
    WMS_URL: 'http://localhost:8085/geoserver/sidoarjo/wms',
    WMS_LAYER: 'sidoarjo:ADMINISTRASIKEC_25K',
    
    // API Endpoints
    API: {
        PENGADUAN: 'api/read_pengaduan.php',
        CREATE: 'api/create_pengaduan.php',
        STATISTICS: 'api/get_statistics.php',
        PROXY_WFS: 'api/proxy_wfs.php'
    },
    
    // Override posisi label kecamatan
    KECAMATAN_LABEL_OVERRIDES: {
        'BALONGBENDO': { lat: -7.41728271, lng: 112.53364563 },
        'JABON': { lat: -7.53952575, lng: 112.80644325 }
    }
};