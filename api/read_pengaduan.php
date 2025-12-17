<?php
/**
 * API: Read Pengaduan
 * Mengambil semua data pengaduan untuk ditampilkan di peta
 * Termasuk data yang sudah dihapus (arsip) dengan flag is_deleted
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

try {
    $pdo = getConnection();
    
    // Query SEMUA pengaduan (termasuk yang dihapus)
    // Tambahkan is_deleted ke SELECT agar frontend tahu statusnya
    $sql = "SELECT 
                id,
                kategori,
                nama_pelapor,
                no_telepon,
                latitude,
                longitude,
                alamat,
                deskripsi_kerusakan,
                tingkat_kerusakan,
                foto_laporan,
                foto_perbaikan,
                status,
                tanggal_lapor,
                tanggal_update,
                catatan_admin,
                is_deleted,
                deleted_at
            FROM pengaduan 
            ORDER BY is_deleted ASC, tanggal_lapor DESC";
    
    $stmt = $pdo->query($sql);
    $data = $stmt->fetchAll();
    
    // Hitung statistik
    $total_aktif = 0;
    $total_arsip = 0;
    
    foreach ($data as $row) {
        if ($row['is_deleted'] == 1) {
            $total_arsip++;
        } else {
            $total_aktif++;
        }
    }
    
    echo json_encode([
        'success' => true,
        'count' => count($data),
        'count_aktif' => $total_aktif,
        'count_arsip' => $total_arsip,
        'data' => $data
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data pengaduan'
    ]);
}
?>