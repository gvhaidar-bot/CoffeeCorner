<?php
// ============================================
// AJAX ADD TO WISHLIST - COFFEE CORNER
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
$product_id = $input['product_id'] ?? '';

if (empty($product_id)) {
    echo json_encode(['success' => false, 'message' => 'Product ID tidak ditemukan']);
    exit();
}

$user_id = $_COOKIE['user_id'];
$wishlist_id = unique_id();

// Cek apakah produk sudah ada di wishlist
$check_wishlist = $conn->prepare("SELECT * FROM `wishlist` WHERE user_id = ? AND product_id = ?");
$check_wishlist->execute([$user_id, $product_id]);

if ($check_wishlist->rowCount() > 0) {
    // Jika sudah ada, hapus dari wishlist
    $delete_wishlist = $conn->prepare("DELETE FROM `wishlist` WHERE user_id = ? AND product_id = ?");
    $delete_wishlist->execute([$user_id, $product_id]);
    $action = 'removed';
} else {
    // Jika belum ada, tambahkan ke wishlist
    $insert_wishlist = $conn->prepare("INSERT INTO `wishlist` (id, user_id, product_id) VALUES (?, ?, ?)");
    $insert_wishlist->execute([$wishlist_id, $user_id, $product_id]);
    $action = 'added';
}

// Hitung total wishlist user
$count_wishlist = $conn->prepare("SELECT COUNT(*) as total FROM `wishlist` WHERE user_id = ?");
$count_wishlist->execute([$user_id]);
$wishlist_count = $count_wishlist->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

echo json_encode([
    'success' => true, 
    'action' => $action,
    'wishlist_count' => (int)$wishlist_count
]);
?>