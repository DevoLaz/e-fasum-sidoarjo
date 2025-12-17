<?php
/**
 * API: Update Status Pengaduan
 * Mengubah status pengaduan (khusus admin)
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
    if (empty($_POST['id']) || empty($_POST['status'])) {
        throw new Exception('ID dan Status wajib diisi');
    }
    
    $id = intval($_POST['id']);
    $status = sanitize($_POST['status']);
    $catatan_admin = !empty($_POST['catatan_admin']) ? sanitize($_POST['catatan_admin']) : null;
    
    // Validasi status
    if (!in_array($status, ['belum', 'sudah'])) {
        throw new Exception('Status tidak valid');
    }
    
    // Jika status = sudah, wajib upload foto bukti perbaikan
    $fotoPerbaikan = null;
    
    if ($status === 'sudah') {
        if (!isset($_FILES['foto_perbaikan']) || $_FILES['foto_perbaikan']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Foto bukti perbaikan wajib diupload');
        }
        
        // Validasi tipe file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $fileType = $_FILES['foto_perbaikan']['type'];
        
        if (!in_array($fileType, $allowedTypes)) {
            throw new Exception('Format file tidak didukung. Gunakan JPG, PNG, atau WEBP');
        }
        
        // Validasi ukuran file (max 5MB)
        if ($_FILES['foto_perbaikan']['size'] > UPLOAD_MAX_SIZE) {
            throw new Exception('Ukuran file terlalu besar. Maksimal 5MB');
        }
        
        // Generate nama file unik
        $extension = pathinfo($_FILES['foto_perbaikan']['name'], PATHINFO_EXTENSION);
        $fileName = 'perbaikan_' . date('YmdHis') . '_' . uniqid() . '.' . $extension;
        
        // Path upload
        $uploadDir = '../uploads/bukti_perbaikan/';
        
        // Buat folder jika belum ada
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $uploadPath = $uploadDir . $fileName;
        
        // Upload file
        if (!move_uploaded_file($_FILES['foto_perbaikan']['tmp_name'], $uploadPath)) {
            throw new Exception('Gagal mengupload foto');
        }
        
        $fotoPerbaikan = $fileName;
    }
    
    // Update database
    if ($fotoPerbaikan) {
        $sql = "UPDATE pengaduan SET 
                    status = :status,
                    foto_perbaikan = :foto_perbaikan,
                    catatan_admin = :catatan_admin,
                    tanggal_update = NOW(),
                    validated_by = :admin_id
                WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':status' => $status,
            ':foto_perbaikan' => $fotoPerbaikan,
            ':catatan_admin' => $catatan_admin,
            ':admin_id' => $_SESSION['admin_id'],
            ':id' => $id
        ]);
    } else {
        $sql = "UPDATE pengaduan SET 
                    status = :status,
                    catatan_admin = :catatan_admin,
                    tanggal_update = NOW(),
                    validated_by = :admin_id
                WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':status' => $status,
            ':catatan_admin' => $catatan_admin,
            ':admin_id' => $_SESSION['admin_id'],
            ':id' => $id
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Status berhasil diperbarui'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>