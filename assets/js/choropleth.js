/**
 * choropleth.js
 * Heatmap/Choropleth per kecamatan
 * Menggunakan Natural Breaks (Jenks) Classification
 */

// Load GeoJSON kecamatan dari proxy WFS
function loadKecamatanGeoJSON() {
    if (kecamatanGeoJSON) {
        createKecamatanLabels();
        return;
    }

    fetch(CONFIG.API.PROXY_WFS)
        .then(res => res.json())
        .then(data => {
            kecamatanGeoJSON = data;
            console.log('Kecamatan GeoJSON loaded:', data.features.length, 'features');
            createKecamatanLabels();
            updateChoropleth();
        })
        .catch(error => {
            console.error('Gagal load kecamatan GeoJSON:', error);
        });
}

// Buat label nama kecamatan
function createKecamatanLabels() {
    if (!kecamatanGeoJSON || !kecamatanGeoJSON.features) return;

    kecamatanLabelLayer.clearLayers();

    kecamatanGeoJSON.features.forEach(feature => {
        const name = feature.properties.WADMKC;
        if (!name) return;

        let pos;

        // 1) Override manual
        if (CONFIG.KECAMATAN_LABEL_OVERRIDES && CONFIG.KECAMATAN_LABEL_OVERRIDES[name]) {
            pos = CONFIG.KECAMATAN_LABEL_OVERRIDES[name];
        } else {
            // 2) Hitung centroid
            const geom = feature.geometry;
            let coords = null;

            if (geom.type === 'Polygon') {
                coords = geom.coordinates[0];
            } else if (geom.type === 'MultiPolygon') {
                coords = geom.coordinates[0][0];
            }

            if (coords && coords.length > 2) {
                let area = 0, cx = 0, cy = 0;
                for (let i = 0, j = coords.length - 1; i < coords.length; j = i++) {
                    const x1 = coords[j][0], y1 = coords[j][1];
                    const x2 = coords[i][0], y2 = coords[i][1];
                    const f = x1 * y2 - x2 * y1;
                    area += f;
                    cx += (x1 + x2) * f;
                    cy += (y1 + y2) * f;
                }
                area *= 0.5;
                if (area !== 0) {
                    cx = cx / (6 * area);
                    cy = cy / (6 * area);
                    pos = { lat: cy, lng: cx };
                }
            }

            // 3) Fallback
            if (!pos) {
                const tmpLayer = L.geoJSON(feature);
                const center = tmpLayer.getBounds().getCenter();
                pos = { lat: center.lat, lng: center.lng };
            }
        }

        const label = L.tooltip({
            permanent: true,
            direction: 'center',
            className: 'kecamatan-label'
        })
            .setContent(name)
            .setLatLng([pos.lat, pos.lng]);

        kecamatanLabelLayer.addLayer(label);
    });

    if (map && map.hasLayer(kecamatanLabelLayer)) {
        try {
            kecamatanLabelLayer.bringToFront();
        } catch (e) {
            map.removeLayer(kecamatanLabelLayer);
            map.addLayer(kecamatanLabelLayer);
        }
    }
}

// Hitung statistik per kecamatan
function computeStatsPerKecamatan() {
    const stats = {};

    if (!kecamatanGeoJSON || !kecamatanGeoJSON.features) return stats;

    // Inisialisasi
    kecamatanGeoJSON.features.forEach(f => {
        const name = f.properties.WADMKC;
        stats[name] = { total: 0, belum: 0, sudah: 0 };
    });

    // Hitung dari allData (hanya yang AKTIF, bukan arsip)
    allData.forEach(item => {
        if (item.is_deleted == 1) return; // Skip arsip
        
        const lat = parseFloat(item.latitude);
        const lng = parseFloat(item.longitude);

        for (const f of kecamatanGeoJSON.features) {
            const geom = f.geometry;
            let inside = false;

            if (geom.type === 'Polygon') {
                inside = pointInPolygon(lat, lng, geom.coordinates[0]);
            } else if (geom.type === 'MultiPolygon') {
                for (const poly of geom.coordinates) {
                    if (pointInPolygon(lat, lng, poly[0])) {
                        inside = true;
                        break;
                    }
                }
            }

            if (inside) {
                const name = f.properties.WADMKC;
                const s = stats[name] || (stats[name] = { total: 0, belum: 0, sudah: 0 });

                s.total++;
                if (item.status === 'belum') s.belum++;
                else if (item.status === 'sudah') s.sudah++;

                break;
            }
        }
    });

    return stats;
}

// ========================================
// NATURAL BREAKS (JENKS) CLASSIFICATION
// ========================================
function calculateJenksBreaks(data, numClasses) {
    // Filter data > 0 untuk klasifikasi
    const validData = data.filter(d => d > 0);
    
    if (validData.length === 0) {
        return null; // Tidak ada data
    }
    
    if (validData.length <= numClasses) {
        // Data terlalu sedikit, gunakan nilai unik sebagai breaks
        const unique = [...new Set(validData)].sort((a, b) => a - b);
        return [0, ...unique];
    }
    
    // Gunakan simple-statistics library
    try {
        const breaks = ss.jenks(validData, numClasses);
        console.log('Jenks breaks calculated:', breaks);
        return breaks;
    } catch (e) {
        console.warn('Jenks calculation failed, fallback to quantile:', e);
        return calculateQuantileBreaks(validData, numClasses);
    }
}

// Fallback: Quantile breaks
function calculateQuantileBreaks(data, numClasses) {
    const sorted = [...data].sort((a, b) => a - b);
    const breaks = [0];
    
    for (let i = 1; i <= numClasses; i++) {
        const idx = Math.floor((i / numClasses) * sorted.length) - 1;
        breaks.push(sorted[Math.max(0, idx)]);
    }
    
    return [...new Set(breaks)]; // Remove duplicates
}

// Tentukan kelas berdasarkan nilai dan breaks
function getClassIndex(value, breaks) {
    if (value === 0) return -1; // Transparan
    
    for (let i = 1; i < breaks.length; i++) {
        if (value <= breaks[i]) {
            return i - 1;
        }
    }
    return breaks.length - 2; // Kelas tertinggi
}

// ========================================
// UPDATE CHOROPLETH
// ========================================
function updateChoropleth() {
    const chk = document.getElementById('layerHeatmap');
    if (!chk) return;

    if (!Array.isArray(allData) || allData.length === 0) return;
    if (!kecamatanGeoJSON || !kecamatanGeoJSON.features) return;

    // Checkbox dimatikan
    if (!chk.checked) {
        if (choroplethLayer && map.hasLayer(choroplethLayer)) {
            map.removeLayer(choroplethLayer);
        }
        return;
    }

    const stats = computeStatsPerKecamatan();

    // Ambil semua nilai "belum" untuk klasifikasi
    const belumValues = Object.values(stats).map(s => s.belum);
    const totalBelum = belumValues.reduce((a, b) => a + b, 0);
    
    console.log('Choropleth data:', { belumValues, totalBelum });

    // Jika tidak ada laporan "belum"
    if (totalBelum === 0) {
        if (choroplethLayer && map.hasLayer(choroplethLayer)) {
            map.removeLayer(choroplethLayer);
        }
        return;
    }

    // Hapus layer lama
    if (choroplethLayer && map.hasLayer(choroplethLayer)) {
        map.removeLayer(choroplethLayer);
    }

    // Hitung Jenks breaks (4 kelas)
    const numClasses = 4;
    const breaks = calculateJenksBreaks(belumValues, numClasses);
    
    console.log('Classification breaks:', breaks);

    // Warna untuk setiap kelas (Hijau → Kuning → Oren → Merah)
    const colors = [
        { color: '#22c55e', opacity: 0.45 },  // Hijau (Kelas 1 - Sedikit)
        { color: '#eab308', opacity: 0.50 },  // Kuning (Kelas 2)
        { color: '#f97316', opacity: 0.55 },  // Oren (Kelas 3)
        { color: '#ef4444', opacity: 0.60 }   // Merah (Kelas 4 - Banyak)
    ];

    // Fungsi untuk mendapatkan warna berdasarkan nilai
    function getColorStyle(belumCount, totalCount) {
        // Tidak ada laporan
        if (totalCount === 0 || belumCount === 0) {
            // Jika ada laporan tapi semua sudah selesai
            if (totalCount > 0 && belumCount === 0) {
                return { fillColor: '#86efac', fillOpacity: 0.35 }; // Hijau muda
            }
            return { fillColor: 'transparent', fillOpacity: 0 };
        }

        // Jika breaks tidak valid, gunakan warna default
        if (!breaks || breaks.length < 2) {
            return { fillColor: '#22c55e', fillOpacity: 0.45 };
        }

        // Tentukan kelas
        const classIdx = getClassIndex(belumCount, breaks);
        
        if (classIdx < 0) {
            return { fillColor: 'transparent', fillOpacity: 0 };
        }

        const colorInfo = colors[Math.min(classIdx, colors.length - 1)];
        return { 
            fillColor: colorInfo.color, 
            fillOpacity: colorInfo.opacity 
        };
    }

    // Buat layer choropleth
    choroplethLayer = L.geoJSON(kecamatanGeoJSON, {
        style: function (feature) {
            const name = feature.properties.WADMKC;
            const s = stats[name] || { total: 0, belum: 0, sudah: 0 };
            const colorStyle = getColorStyle(s.belum, s.total);

            return {
                stroke: false,
                fillColor: colorStyle.fillColor,
                fillOpacity: colorStyle.fillOpacity
            };
        },
        onEachFeature: function (feature, layer) {
            const name = feature.properties.WADMKC;
            const s = stats[name] || { total: 0, belum: 0, sudah: 0 };
            const persen = s.total > 0 ? Math.round((s.sudah / s.total) * 100) : 0;

            // Tentukan label kelas
            let kelasLabel = 'Tidak ada laporan';
            if (s.belum > 0 && breaks && breaks.length >= 2) {
                const classIdx = getClassIndex(s.belum, breaks);
                const kelasNames = ['Rendah', 'Sedang', 'Tinggi', 'Kritis'];
                kelasLabel = kelasNames[Math.min(classIdx, kelasNames.length - 1)] || 'Rendah';
            } else if (s.total > 0 && s.belum === 0) {
                kelasLabel = 'Semua selesai ✓';
            }

            layer.bindTooltip(
                `<strong>${name}</strong><br>` +
                `<hr style="margin: 5px 0; border-color: #ddd;">` +
                `Kategori: <strong>${kelasLabel}</strong><br>` +
                `Total Laporan: ${s.total}<br>` +
                `Belum: <span style="color:#dc2626; font-weight:600;">${s.belum}</span><br>` +
                `Sudah: <span style="color:#16a34a; font-weight:600;">${s.sudah}</span><br>` +
                `Progress: ${persen}%`,
                {
                    direction: 'top',
                    permanent: false,
                    opacity: 0.95,
                    className: 'kecamatan-tooltip'
                }
            );
        }
    }).addTo(map);

    // Log info klasifikasi
    console.log('Choropleth updated with Jenks classification');
    if (breaks) {
        console.log(`Kelas: Rendah (${breaks[0]}-${breaks[1]}), Sedang (${breaks[1]}-${breaks[2]}), Tinggi (${breaks[2]}-${breaks[3]}), Kritis (${breaks[3]}+)`);
    }

    // Bawa layers ke urutan benar
    setTimeout(() => bringLayersToFront(), 50);
}