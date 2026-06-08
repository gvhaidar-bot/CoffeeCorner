<?php
// ============================================
// AJAX REMOVE FROM CART - COFFEE CORNER
// ============================================

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'component/conect.php';

// Cek apakah user login
if (!isset($_COOKIE['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Harap login terlebih dahulu']);
    exit();
}

// Ambil data dari request
$input = json_decode(file_get_contents('php://input'), true);
$cart_id = $input['cart_id'] ?? '';

if (empty($cart_id)) {
    echo json_encode(['success' => false, 'message' => 'Cart ID tidak ditemukan']);
    exit();
}

$user_id = $_COOKIE['user_id'];

// Hapus dari database
$delete_cart = $conn->prepare("DELETE FROM `cart` WHERE id = ? AND user_id = ?");
$delete_cart->execute([$cart_id, $user_id]);

if ($delete_cart->rowCount() > 0) {
    // Hitung total item di cart
    $count_cart = $conn->prepare("SELECT SUM(qty) as total FROM `cart` WHERE user_id = ?");
    $count_cart->execute([$user_id]);
    $cart_count = $count_cart->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    echo json_encode(['success' => true, 'cart_count' => (int)$cart_count]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus produk']);
}
?>