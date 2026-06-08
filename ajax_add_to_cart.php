<?php
// ============================================
// AJAX ADD TO CART - COFFEE CORNER
// ============================================

header('Content-Type: application/json');
include 'component/conect.php';
session_start();

// Cek login
if (!isset($_COOKIE['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit();
}

$user_id = $_COOKIE['user_id'];
$input = json_decode(file_get_contents('php://input'), true);
$product_id = $input['product_id'] ?? '';
$quantity = (int)($input['quantity'] ?? 1);

if (empty($product_id)) {
    echo json_encode(['success' => false, 'message' => 'Product ID tidak ditemukan']);
    exit();
}

// CEK PRODUK
$check_product = $conn->prepare("SELECT id, name, price, stock, status FROM `products` WHERE id = ?");
$check_product->execute([$product_id]);
$product = $check_product->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
    exit();
}

if ($product['status'] != 'active') {
    echo json_encode(['success' => false, 'message' => 'Produk tidak tersedia']);
    exit();
}

if ($product['stock'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Stok produk habis!']);
    exit();
}

if ($product['stock'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi! Tersisa ' . $product['stock'] . ' item.']);
    exit();
}

// CEK KERANJANG
$check_cart = $conn->prepare("SELECT id, qty, price FROM `cart` WHERE user_id = ? AND product_id = ?");
$check_cart->execute([$user_id, $product_id]);
$cart_item = $check_cart->fetch(PDO::FETCH_ASSOC);

if ($cart_item) {
    $new_qty = $cart_item['qty'] + $quantity;
    
    if ($new_qty > $product['stock']) {
        echo json_encode(['success' => false, 'message' => 'Total pesanan melebihi stok! Tersisa ' . $product['stock'] . ' item.']);
        exit();
    }
    
    // Update quantity saja, harga tetap menggunakan harga dari tabel cart (sudah benar)
    $update_cart = $conn->prepare("UPDATE `cart` SET qty = ? WHERE id = ?");
    $update_cart->execute([$new_qty, $cart_item['id']]);
} else {
    $cart_id = unique_id();
    // INSERT dengan harga dari tabel products
    $insert_cart = $conn->prepare("INSERT INTO `cart` (id, user_id, product_id, price, qty) VALUES (?, ?, ?, ?, ?)");
    $insert_cart->execute([$cart_id, $user_id, $product_id, $product['price'], $quantity]);
}

// Hitung total item di keranjang
$count_cart = $conn->prepare("SELECT SUM(qty) FROM `cart` WHERE user_id = ?");
$count_cart->execute([$user_id]);
$cart_count = (int)($count_cart->fetchColumn() ?? 0);

echo json_encode([
    'success' => true, 
    'message' => 'Produk berhasil ditambahkan ke keranjang!',
    'cart_count' => $cart_count
]);
?>