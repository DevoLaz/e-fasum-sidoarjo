/**
 * app.js
 * Main entry point - Load semua module
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('e-FASUM Sidoarjo - Initializing...');
    
    // 1. Init map
    initMap();
    
    // 2. Load data
    loadMarkers();
    loadKecamatanGeoJSON();
    
    // 3. Init event listeners
    initEventListeners();

     // 4. Toast info saat load pertama kali
    setTimeout(() => {
        showToast('Selamat Datang', 'Zoom in untuk melihat marker laporan', 'primary');
    }, 1000);  // Delay 1 detik setelah load
    
    console.log('e-FASUM Sidoarjo - Ready!');
});