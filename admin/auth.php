<?php
/**
 * Auth Helper
 * Fungsi-fungsi untuk autentikasi admin
 */

session_start();

require_once __DIR__ . '/../config/database.php';

/**
 * Cek apakah admin sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Redirect jika belum login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Redirect jika sudah login
 */
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Login admin
 */
function loginAdmin($username, $password) {
    try {
        $pdo = getConnection();
        
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            // Set session
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_nama'] = $admin['nama_lengkap'];
            
            // Update last login
            $stmt = $pdo->prepare("UPDATE admin SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$admin['id']]);
            
            return true;
        }
        
        return false;
        
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Logout admin
 */
function logoutAdmin() {
    $_SESSION = [];
    session_destroy();
}

/**
 * Get admin info
 */
function getAdminInfo() {
    if (!isLoggedIn()) return null;
    
    return [
        'id' => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'],
        'nama' => $_SESSION['admin_nama']
    ];
}
?>