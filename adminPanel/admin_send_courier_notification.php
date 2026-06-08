<?php
// ============================================
// ADMIN SEND COURIER NOTIFICATION - COFFEE CORNER
// DIPERBAIKI: Mendukung pengiriman notifikasi berdasarkan order_group_id
// ============================================

header('Content-Type: application/json');
include '../component/conect.php';
session_start();

// Cek login admin
if (!isset($_COOKIE["seller_id"])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit();
}

$seller_id = $_COOKIE['seller_id'];
$input = json_decode(file_get_contents('php://input'), true);

$order_group_id = $input['order_id'] ?? '';
$courier_id = $input['courier_id'] ?? '';
$message_type = $input['message_type'] ?? 'info';
$custom_message = $input['custom_message'] ?? '';

if (empty($order_group_id) || empty($courier_id)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit();
}

// ============================================
// AMBIL DATA TRANSACTION GROUP (order_group_id)
// ============================================
$get_order_group = $conn->prepare("
    SELECT 
        o.order_group_id,
        MIN(o.id) as sample_order_id,
        MIN(o.date) as order_date,
        o.user_id,
        o.name as customer_name,
        o.number as customer_phone,
        o.email as customer_email,
        o.address,
        o.shipping_status,
        o.coupon_code,
        o.discount_amount,
        o.total_amount,
        pay.payment_method,
        pay.payment_status,
        SUM(o.qty) as total_items,
        SUM(o.price * o.qty) as total_price
    FROM orders o 
    LEFT JOIN payments pay ON o.order_group_id = pay.order_group_id
    WHERE o.order_group_id = ? AND o.seller_id = ?
    GROUP BY o.order_group_id
");
$get_order_group->execute([$order_group_id, $seller_id]);
$order_group = $get_order_group->fetch(PDO::FETCH_ASSOC);

if (!$order_group) {
    echo json_encode(['success' => false, 'message' => 'Transaksi tidak ditemukan']);
    exit();
}

// ============================================
// AMBIL SEMUA PRODUK DALAM TRANSACTION GROUP
// ============================================
$get_products = $conn->prepare("
    SELECT 
        o.product_id,
        o.price,
        SUM(o.qty) as qty,
        p.name as product_name,
        p.image as product_image
    FROM orders o
    LEFT JOIN products p ON o.product_id = p.id
    WHERE o.order_group_id = ? AND o.seller_id = ?
    GROUP BY o.product_id, o.price, p.name, p.image
");
$get_products->execute([$order_group_id, $seller_id]);
$products = $get_products->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// AMBIL DATA KURIR
// ============================================
$get_courier = $conn->prepare("SELECT * FROM couriers WHERE id = ?");
$get_courier->execute([$courier_id]);
$courier = $get_courier->fetch(PDO::FETCH_ASSOC);

if (!$courier) {
    echo json_encode(['success' => false, 'message' => 'Kurir tidak ditemukan']);
    exit();
}

// ============================================
// BUAT DAFTAR PRODUK UNTUK PESAN
// ============================================
$product_list = [];
foreach ($products as $product) {
    $product_list[] = "• {$product['product_name']} ({$product['qty']}x)";
}
$product_list_text = implode("\n", $product_list);
$product_list_short = implode(", ", array_map(function($p) {
    return $p['product_name'] . ' (' . $p['qty'] . 'x)';
}, $products));

// ============================================
// BUAT JUDUL DAN PESAN BERDASARKAN TIPE
// ============================================
$title = '';
$message_text = '';
$order_prefix = '#' . substr($order_group_id, 0, 8);

switch($message_type) {
    case 'pickup':
        $title = "📦 Pesanan Siap Diambil";
        $message_text = "Halo {$courier['name']},\n\nTransaksi {$order_prefix} sudah siap untuk diambil.\n\n📦 Detail Pesanan:\n{$product_list_text}\n\n📍 Alamat: {$order_group['address']}\n📱 Customer: {$order_group['customer_name']} - {$order_group['customer_phone']}\nTotal Item: {$order_group['total_items']}\n\nSilakan segera ambil pesanan untuk dikirim ke pelanggan.\n\nTerima kasih.";
        break;
    case 'delivery':
        $title = "🚚 Perintah Pengiriman";
        $message_text = "Halo {$courier['name']},\n\nSegera lakukan pengiriman untuk transaksi {$order_prefix}.\n\n📦 Detail Pesanan:\n{$product_list_text}\n📍 Alamat: {$order_group['address']}\n👤 Customer: {$order_group['customer_name']} - {$order_group['customer_phone']}\nTotal Item: {$order_group['total_items']}\n\nMohon segera proses pengiriman.";
        break;
    case 'urgent':
        $title = "⚠️ PENGIRIMAN PRIORITAS ⚠️";
        $message_text = "Halo {$courier['name']},\n\nTransaksi {$order_prefix} harus segera dikirim! Ini adalah pesanan PRIORITAS.\n\n📦 Detail:\n{$product_list_text}\n📍 Alamat: {$order_group['address']}\n👤 Customer: {$order_group['customer_name']} - {$order_group['customer_phone']}\n\nHarap segera proses pengiriman SEKARANG!";
        break;
    case 'custom':
        $title = "📋 Informasi Pengiriman";
        $message_text = "Halo {$courier['name']},\n\nBerikut informasi untuk transaksi {$order_prefix}:\n\n{$custom_message}\n\nTerima kasih.";
        break;
    default:
        $title = "ℹ️ Info Pengiriman";
        $message_text = "Halo {$courier['name']},\n\nAda informasi untuk transaksi {$order_prefix}.\n\n{$custom_message}\n\nTerima kasih.";
}

// ============================================
// SIMPAN KE TABEL COURIER_MESSAGES
// ============================================
$message_id = unique_id();
$insert_message = $conn->prepare("
    INSERT INTO courier_messages (id, order_id, courier_id, admin_id, message_type, title, message, status, created_at) 
    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
");
$insert_message->execute([$message_id, $order_group_id, $courier_id, $seller_id, $message_type, $title, $message_text]);

// ============================================
// UPDATE SEMUA ORDER DALAM GROUP DENGAN COURIER ID
// ============================================
$update_orders = $conn->prepare("
    UPDATE orders 
    SET courier_id = ?, 
        courier_notified = 1, 
        courier_notified_at = NOW()
    WHERE order_group_id = ? AND seller_id = ?
");
$update_orders->execute([$courier_id, $order_group_id, $seller_id]);

// ============================================
// TAMBAH KE HISTORY STATUS UNTUK SEMUA ORDER DALAM GROUP
// ============================================
$get_order_ids = $conn->prepare("SELECT id FROM orders WHERE order_group_id = ?");
$get_order_ids->execute([$order_group_id]);

while ($order_id_row = $get_order_ids->fetch(PDO::FETCH_ASSOC)) {
    $history_id = unique_id();
    $insert_history = $conn->prepare("
        INSERT INTO order_status_history (id, order_id, status, note, created_at) 
        VALUES (?, ?, 'processing', ?, NOW())
    ");
    $insert_history->execute([
        $history_id, 
        $order_id_row['id'], 
        "Notifikasi dikirim ke kurir: {$courier['name']} - {$title}"
    ]);
}

// ============================================
// RESPONSE JSON
// ============================================
echo json_encode([
    'success' => true, 
    'message' => 'Notifikasi berhasil dikirim ke kurir!',
    'courier_name' => $courier['name'],
    'courier_phone' => $courier['phone']
]);
?>