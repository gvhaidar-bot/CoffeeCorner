<?php
// ============================================
// LOGOUT CUSTOMER - COFFEE CORNER
// ============================================

// Mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hapus semua session
session_unset();
session_destroy();

// Hapus cookie user_id
if (isset($_COOKIE['user_id'])) {
    setcookie('user_id', '', [
        'expires' => time() - 3600, // 1 jam yang lalu (expired)
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Redirect ke halaman login customer
header('Location: login.php');
exit();
?>