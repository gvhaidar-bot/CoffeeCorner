<?php
// ============================================
// LOGOUT COURIER - COFFEE CORNER
// ============================================

session_start();

// Hapus cookie
setcookie('courier_id', '', time() - 3600, '/');

// Hapus session
session_destroy();

// Redirect ke login
header('Location: login.php');
exit();
?>