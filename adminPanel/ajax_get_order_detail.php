<?php
// ============================================
// AJAX GET ORDER DETAIL - COFFEE CORNER
// Mendukung single order (by id) DAN group (by order_group_id)
// ============================================

header('Content-Type: application/json');

include '../component/conect.php';

// Cek parameter yang dikirim
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;
$order_group_id = isset($_GET['order_group_id']) ? $_GET['order_group_id'] : null;

if ($order_group_id) {
    // ===== MODE GROUP =====
    $query = "SELECT 
                o.order_group_id,
                MIN(o.id) as sample_order_id,
                MIN(o.date) as order_date,
                o.user_id,
                o.name,
                o.number,
                o.email,
                o.address,
                o.address_type,
                o.shipping_status,
                o.coupon_code,
                o.discount_amount,
                o.total_amount,
                pay.payment_status, 
                pay.payment_method, 
                pay.transaction_code,
                SUM(o.qty) as total_items
              FROM `orders` o 
              LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id
              WHERE o.order_group_id = ?
              GROUP BY o.order_group_id";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$order_group_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        // Ambil produk dalam group
        $get_products = $conn->prepare("
            SELECT 
                o.product_id,
                MIN(o.price) as price,
                SUM(o.qty) as qty,
                p.name as product_name, 
                p.image as product_image
            FROM `orders` o 
            LEFT JOIN `products` p ON o.product_id = p.id 
            WHERE o.order_group_id = ?
            GROUP BY o.product_id, p.name, p.image
        ");
        $get_products->execute([$order_group_id]);
        $order['products'] = $get_products->fetchAll(PDO::FETCH_ASSOC);
        
        // Ambil riwayat status
        $get_history = $conn->prepare("
            SELECT DISTINCT h.* 
            FROM `order_status_history` h
            JOIN `orders` o ON h.order_id = o.id
            WHERE o.order_group_id = ?
            ORDER BY h.created_at ASC
        ");
        $get_history->execute([$order_group_id]);
        $order['status_history'] = $get_history->fetchAll(PDO::FETCH_ASSOC);
    }
    
} elseif ($order_id) {
    // ===== MODE SINGLE ORDER (untuk keperluan lain) =====
    $get_order = $conn->prepare("
        SELECT o.*, pay.payment_status, pay.payment_method, pay.transaction_code
        FROM `orders` o
        LEFT JOIN `payments` pay ON o.id = pay.order_id
        WHERE o.id = ?
    ");
    $get_order->execute([$order_id]);
    $order = $get_order->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        // Ambil riwayat status
        $get_history = $conn->prepare("
            SELECT * FROM `order_status_history` 
            WHERE order_id = ? 
            ORDER BY created_at ASC
        ");
        $get_history->execute([$order_id]);
        $order['status_history'] = $get_history->fetchAll(PDO::FETCH_ASSOC);
    }
    
} else {
    echo json_encode(['error' => 'Parameter tidak valid. Gunakan order_id atau order_group_id']);
    exit();
}

if (!$order) {
    echo json_encode(['error' => 'Pesanan tidak ditemukan']);
    exit();
}

echo json_encode($order);
?>