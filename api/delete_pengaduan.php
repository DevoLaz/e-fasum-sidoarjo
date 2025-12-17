<?php
/**
 * API: Delete Pengaduan (Soft Delete)
 * Menghapus pengaduan dari peta (khusus admin)
 * Data tetap tersimpan di database untuk riwayat
 */

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Silakan login terlebih dahulu.'
    ]);
    exit;
}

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
    
    // Validasi input
    if (empty($_POST['id'])) {
        throw new Exception('ID pengaduan wajib diisi');
    }
    
    $id = intval($_POST['id']);
    
    // Cek apakah pengaduan ada dan statusnya sudah "sudah"
    $stmt = $pdo->prepare("SELECT status, foto_perbaikan FROM pengaduan WHERE id = ?");
    $stmt->execute([$id]);
    $pengaduan = $stmt->fetch();
    
    if (!$pengaduan) {
        throw new Exception('Pengaduan tidak ditemukan');
    }
    
    if ($pengaduan['status'] !== 'sudah') {
        throw new Exception('Hanya pengaduan dengan status "Sudah Diperbaiki" yang dapat dihapus dari peta');
    }
    
    if (empty($pengaduan['foto_perbaikan'])) {
        throw new Exception('Pengaduan belum memiliki foto bukti perbaikan');
    }
    
    // Soft delete (is_deleted = 1)
    $sql = "UPDATE pengaduan SET 
                is_deleted = 1,
                deleted_at = NOW(),
                validated_by = :admin_id
            WHERE id = :id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':admin_id' => $_SESSION['admin_id'],
        ':id' => $id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Pengaduan berhasil dihapus dari peta. Riwayat tetap tersimpan di database.'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>