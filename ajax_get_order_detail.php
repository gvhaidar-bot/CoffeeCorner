<?php
// ============================================
// AJAX GET ORDER DETAIL - COFFEE CORNER
// Mengambil detail pesanan berdasarkan order_group_id
// ============================================

include 'component/conect.php';

$order_group_id = $_GET['order_group_id'] ?? '';

if (empty($order_group_id)) {
    echo json_encode(['error' => 'No order group ID provided']);
    exit();
}

// Ambil data group (informasi utama pesanan)
$get_group = $conn->prepare("
    SELECT 
        o.order_group_id,
        MIN(o.date) as order_date,
        o.user_id,
        o.name,
        o.number,
        o.email,
        o.address,
        o.address_type,
        o.method,
        o.shipping_status,
        o.coupon_code,
        o.discount_amount,
        o.total_amount,
        o.subtotal,
        pay.payment_method,
        pay.payment_status,
        pay.transaction_code,
        pay.payment_date
    FROM `orders` o
    LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id
    WHERE o.order_group_id = ? AND o.is_hidden = 0
    GROUP BY o.order_group_id
    LIMIT 1
");
$get_group->execute([$order_group_id]);
$group = $get_group->fetch(PDO::FETCH_ASSOC);

if (!$group) {
    echo json_encode(['error' => 'Order not found']);
    exit();
}

// Ambil semua produk dalam group
$get_products = $conn->prepare("
    SELECT 
        o.id as order_id,
        o.product_id,
        o.price,
        o.qty,
        o.date,
        o.shipping_status,
        p.name as product_name,
        p.image as product_image
    FROM `orders` o
    LEFT JOIN `products` p ON o.product_id = p.id
    WHERE o.order_group_id = ?
    ORDER BY o.date ASC
");
$get_products->execute([$order_group_id]);
$products = $get_products->fetchAll(PDO::FETCH_ASSOC);

// ========== PERBAIKAN: Hitung total qty (bukan jumlah baris) ==========
$total_qty = 0;
$subtotal_amount = 0;

foreach ($products as $product) {
    $total_qty += $product['qty'];
    $subtotal_amount += $product['price'] * $product['qty'];
}

// Group produk yang sama (untuk tampilan yang lebih rapi)
$grouped_products = [];
foreach ($products as $product) {
    $prod_id = $product['product_id'];
    if (!isset($grouped_products[$prod_id])) {
        $grouped_products[$prod_id] = [
            'product_id' => $product['product_id'],
            'product_name' => $product['product_name'],
            'product_image' => $product['product_image'],
            'price' => $product['price'],
            'total_qty' => 0,
            'total_price' => 0,
            'order_id' => $product['order_id']
        ];
    }
    $grouped_products[$prod_id]['total_qty'] += $product['qty'];
    $grouped_products[$prod_id]['total_price'] += $product['price'] * $product['qty'];
}

// Konversi kembali ke array untuk response
$final_products = array_values($grouped_products);

// Gunakan total_amount dari database jika ada,否则 hitung manual
$final_total = $group['total_amount'] ?? $subtotal_amount;

echo json_encode([
    'success' => true,
    'order_group_id' => $group['order_group_id'],
    'order_date' => $group['order_date'],
    'name' => $group['name'],
    'number' => $group['number'],
    'email' => $group['email'],
    'address' => $group['address'],
    'address_type' => $group['address_type'],
    'payment_method' => $group['payment_method'],
    'payment_status' => $group['payment_status'],
    'shipping_status' => $group['shipping_status'],
    'transaction_code' => $group['transaction_code'],
    'payment_date' => $group['payment_date'],
    'total_amount' => $final_total,
    'discount_amount' => $group['discount_amount'] ?? 0,
    'coupon_code' => $group['coupon_code'],
    'subtotal' => $subtotal_amount,
    'total_items' => $total_qty,           // <-- PERBAIKAN: total qty, bukan jumlah baris
    'total_products' => count($products),   // jumlah jenis produk
    'products' => $final_products           // produk yang sudah digroup
]);
?>