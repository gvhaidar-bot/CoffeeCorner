<?php
// ============================================
// AJAX REMOVE WISHLIST - COFFEE CORNER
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

$input = json_decode(file_get_contents('php://input'), true);
$product_id = $input['product_id'] ?? '';

if (empty($product_id)) {
    echo json_encode(['success' => false, 'message' => 'Product ID tidak ditemukan']);
    exit();
}

$user_id = $_COOKIE['user_id'];

// Hapus dari wishlist
$delete_wishlist = $conn->prepare("DELETE FROM `wishlist` WHERE user_id = ? AND product_id = ?");
$delete_wishlist->execute([$user_id, $product_id]);

// Hitung sisa wishlist
$count_wishlist = $conn->prepare("SELECT COUNT(*) as total FROM `wishlist` WHERE user_id = ?");
$count_wishlist->execute([$user_id]);
$remaining = $count_wishlist->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

echo json_encode(['success' => true, 'remaining' => (int)$remaining]);
?>