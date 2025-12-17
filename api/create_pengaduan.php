<?php
/**
 * API: Create Pengaduan
 * Menyimpan laporan pengaduan baru
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

// Hanya terima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

try {
    $pdo = getConnection();
    
    // Validasi input wajib
    $requiredFields = ['kategori', 'latitude', 'longitude', 'alamat', 'deskripsi_kerusakan', 'tingkat_kerusakan'];
    
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Field '$field' wajib diisi");
        }
    }
    
    // Validasi file foto
    if (!isset($_FILES['foto_laporan']) || $_FILES['foto_laporan']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Foto kerusakan wajib diupload');
    }
    
    // Validasi tipe file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $fileType = $_FILES['foto_laporan']['type'];
    
    if (!in_array($fileType, $allowedTypes)) {
        throw new Exception('Format file tidak didukung. Gunakan JPG, PNG, atau WEBP');
    }
    
    // Validasi ukuran file (max 5MB)
    if ($_FILES['foto_laporan']['size'] > UPLOAD_MAX_SIZE) {
        throw new Exception('Ukuran file terlalu besar. Maksimal 5MB');
    }
    
    // Generate nama file unik
    $extension = pathinfo($_FILES['foto_laporan']['name'], PATHINFO_EXTENSION);
    $fileName = 'laporan_' . date('YmdHis') . '_' . uniqid() . '.' . $extension;
    
    // Path upload
    $uploadDir = '../uploads/laporan/';
    
    // Buat folder jika belum ada
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $uploadPath = $uploadDir . $fileName;
    
    // Upload file
    if (!move_uploaded_file($_FILES['foto_laporan']['tmp_name'], $uploadPath)) {
        throw new Exception('Gagal mengupload foto');
    }
    
    // Sanitasi input
    $kategori = sanitize($_POST['kategori']);
    $nama_pelapor = !empty($_POST['nama_pelapor']) ? sanitize($_POST['nama_pelapor']) : 'Anonim';
    $no_telepon = !empty($_POST['no_telepon']) ? sanitize($_POST['no_telepon']) : null;
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    $alamat = sanitize($_POST['alamat']);
    $deskripsi_kerusakan = sanitize($_POST['deskripsi_kerusakan']);
    $tingkat_kerusakan = sanitize($_POST['tingkat_kerusakan']);
    
    // Validasi enum values
    $validKategori = ['jalan_lalu_lintas', 'drainase_air', 'fasilitas_publik', 'lainnya'];
    $validTingkat = ['ringan', 'sedang', 'berat'];
    
    if (!in_array($kategori, $validKategori)) {
        throw new Exception('Kategori tidak valid');
    }
    
    if (!in_array($tingkat_kerusakan, $validTingkat)) {
        throw new Exception('Tingkat kerusakan tidak valid');
    }
    
    // Validasi koordinat menggunakan data GeoServer
function isInsideSidoarjo($lat, $lng) {
    // Ambil data polygon dari GeoServer
    $wfsUrl = 'http://localhost:8085/geoserver/sidoarjo/wfs?' .
              'service=WFS&version=1.0.0&request=GetFeature&' .
              'typeName=sidoarjo:ADMINISTRASIKEC_25K&outputFormat=application/json';
    
    $response = @file_get_contents($wfsUrl);
    
    if ($response === false) {
        // Jika GeoServer tidak bisa diakses, gunakan bounding box sebagai fallback
        // Bounding box yang lebih lebar
        return ($lat >= -7.70 && $lat <= -7.20 && $lng >= 112.40 && $lng <= 113.00);
    }
    
    $data = json_decode($response, true);
    
    if (!$data || !isset($data['features'])) {
        return ($lat >= -7.70 && $lat <= -7.20 && $lng >= 112.40 && $lng <= 113.00);
    }
    
    // Cek apakah titik di dalam salah satu polygon
    foreach ($data['features'] as $feature) {
        $geometry = $feature['geometry'];
        
        if ($geometry['type'] === 'Polygon') {
            if (pointInPolygon($lat, $lng, $geometry['coordinates'][0])) {
                return true;
            }
        } elseif ($geometry['type'] === 'MultiPolygon') {
            foreach ($geometry['coordinates'] as $poly) {
                if (pointInPolygon($lat, $lng, $poly[0])) {
                    return true;
                }
            }
        }
    }
    
    return false;
}

// Fungsi Ray Casting untuk cek titik di dalam polygon
function pointInPolygon($lat, $lng, $polygon) {
    $inside = false;
    $n = count($polygon);
    
    for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
        $xi = $polygon[$i][0];
        $yi = $polygon[$i][1];
        $xj = $polygon[$j][0];
        $yj = $polygon[$j][1];
        
        if ((($yi > $lat) !== ($yj > $lat)) && 
            ($lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi)) {
            $inside = !$inside;
        }
    }
    
    return $inside;
}

// Validasi koordinat
if (!isInsideSidoarjo($latitude, $longitude)) {
    throw new Exception('Koordinat di luar wilayah Kabupaten Sidoarjo');
}
    
    // Insert ke database
    $sql = "INSERT INTO pengaduan (
                kategori,
                nama_pelapor,
                no_telepon,
                latitude,
                longitude,
                alamat,
                deskripsi_kerusakan,
                tingkat_kerusakan,
                foto_laporan,
                status,
                tanggal_lapor
            ) VALUES (
                :kategori,
                :nama_pelapor,
                :no_telepon,
                :latitude,
                :longitude,
                :alamat,
                :deskripsi_kerusakan,
                :tingkat_kerusakan,
                :foto_laporan,
                'belum',
                NOW()
            )";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':kategori' => $kategori,
        ':nama_pelapor' => $nama_pelapor,
        ':no_telepon' => $no_telepon,
        ':latitude' => $latitude,
        ':longitude' => $longitude,
        ':alamat' => $alamat,
        ':deskripsi_kerusakan' => $deskripsi_kerusakan,
        ':tingkat_kerusakan' => $tingkat_kerusakan,
        ':foto_laporan' => $fileName
    ]);
    
    $insertId = $pdo->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Laporan berhasil dikirim',
        'id' => $insertId
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>