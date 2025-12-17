<?php
/**
 * Database Configuration
 * e-FASUM Sidoarjo
 */

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_efasum_sidoarjo');
define('DB_USER', 'root');
define('DB_PASS', '');  // Laragon default password kosong

// Konfigurasi Aplikasi
define('APP_NAME', 'e-FASUM Sidoarjo');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/efasum-sidoarjo');

// Konfigurasi Upload
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'webp']);

// Koneksi Database menggunakan PDO
function getConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
        
    } catch (PDOException $e) {
        // Jangan tampilkan error detail di production
        die("Koneksi database gagal. Silakan hubungi administrator.");
    }
}

// Fungsi untuk sanitasi input
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Fungsi untuk format tanggal Indonesia
function formatTanggal($datetime) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $date = new DateTime($datetime);
    $tgl = $date->format('d');
    $bln = $bulan[(int)$date->format('m')];
    $thn = $date->format('Y');
    $jam = $date->format('H:i');
    
    return "$tgl $bln $thn, $jam WIB";
}

// Fungsi untuk format kategori
function formatKategori($kategori) {
    $list = [
        'jalan_lalu_lintas' => 'Jalan & Lalu Lintas',
        'drainase_air' => 'Drainase & Air',
        'fasilitas_publik' => 'Fasilitas Publik',
        'lainnya' => 'Lainnya'
    ];
    
    return $list[$kategori] ?? $kategori;
}

// Fungsi untuk format tingkat kerusakan
function formatTingkat($tingkat) {
    $list = [
        'ringan' => ['label' => 'Ringan', 'color' => '#28a745'],
        'sedang' => ['label' => 'Sedang', 'color' => '#ffc107'],
        'berat' => ['label' => 'Berat', 'color' => '#dc3545']
    ];
    
    return $list[$tingkat] ?? ['label' => $tingkat, 'color' => '#6c757d'];
}

// Fungsi untuk format status
function formatStatus($status) {
    $list = [
        'belum' => ['label' => 'Belum Ditangani', 'color' => '#dc3545', 'bg' => '#f8d7da'],
        'sudah' => ['label' => 'Sudah Diperbaiki', 'color' => '#28a745', 'bg' => '#d4edda']
    ];
    
    return $list[$status] ?? ['label' => $status, 'color' => '#6c757d', 'bg' => '#e9ecef'];
}
?>

