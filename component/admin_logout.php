<?php
// ============================================
// ADMIN LOGOUT - COFFEE CORNER
// ============================================
// Menghapus cookie seller_id dan mengarahkan ke halaman login
// ============================================

// Hapus cookie seller_id
if (isset($_COOKIE['seller_id'])) {
    setcookie('seller_id', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Redirect ke halaman login (di folder adminPanel)
header('Location: ../adminPanel/login.php');
exit();
?>