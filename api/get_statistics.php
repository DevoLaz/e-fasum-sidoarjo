<?php
/**
 * API: Get Statistics
 * Mengambil statistik pengaduan
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

try {
    $pdo = getConnection();
    
    // Total pengaduan
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE is_deleted = 0");
    $total = $stmt->fetch()['total'];
    
    // Belum ditangani
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'belum' AND is_deleted = 0");
    $belum = $stmt->fetch()['total'];
    
    // Sudah diperbaiki
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pengaduan WHERE status = 'sudah' AND is_deleted = 0");
    $sudah = $stmt->fetch()['total'];
    
    // Statistik per kategori
    $stmt = $pdo->query("
        SELECT kategori, COUNT(*) as total 
        FROM pengaduan 
        WHERE is_deleted = 0 
        GROUP BY kategori
    ");
    $perKategori = $stmt->fetchAll();
    
    // Statistik per tingkat kerusakan
    $stmt = $pdo->query("
        SELECT tingkat_kerusakan, COUNT(*) as total 
        FROM pengaduan 
        WHERE is_deleted = 0 
        GROUP BY tingkat_kerusakan
    ");
    $perTingkat = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'total' => (int)$total,
        'belum' => (int)$belum,
        'sudah' => (int)$sudah,
        'per_kategori' => $perKategori,
        'per_tingkat' => $perTingkat
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil statistik'
    ]);
}
?>