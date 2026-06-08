<?php
// ============================================
// AJAX UPDATE CART - COFFEE CORNER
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
$quantity = $input['quantity'] ?? 1;

if (empty($cart_id)) {
    echo json_encode(['success' => false, 'message' => 'Cart ID tidak ditemukan']);
    exit();
}

$user_id = $_COOKIE['user_id'];

// Validasi quantity minimal 1
if ($quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Quantity minimal 1']);
    exit();
}

// ========== PERBAIKAN: CEK STOK TERLEBIH DAHULU ==========
// Ambil data cart dan produk yang terkait
$get_cart = $conn->prepare("
    SELECT c.*, p.stock as product_stock, p.name as product_name 
    FROM `cart` c 
    LEFT JOIN `products` p ON c.product_id = p.id 
    WHERE c.id = ? AND c.user_id = ?
");
$get_cart->execute([$cart_id, $user_id]);
$cart = $get_cart->fetch(PDO::FETCH_ASSOC);

if (!$cart) {
    echo json_encode(['success' => false, 'message' => 'Item tidak ditemukan']);
    exit();
}

// Cek apakah stok mencukupi
if ($quantity > $cart['product_stock']) {
    echo json_encode([
        'success' => false, 
        'message' => 'Stok tidak mencukupi! Tersisa ' . $cart['product_stock'] . ' item.',
        'max_stock' => $cart['product_stock']
    ]);
    exit();
}

// Update quantity di database
$update_cart = $conn->prepare("UPDATE `cart` SET qty = ? WHERE id = ? AND user_id = ?");
$update_cart->execute([$quantity, $cart_id, $user_id]);

if ($update_cart->rowCount() > 0 || $update_cart->rowCount() == 0) {
    // Hitung total item di cart
    $count_cart = $conn->prepare("SELECT SUM(qty) as total FROM `cart` WHERE user_id = ?");
    $count_cart->execute([$user_id]);
    $cart_count = $count_cart->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    echo json_encode(['success' => true, 'cart_count' => (int)$cart_count]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal mengupdate quantity']);
}
?>