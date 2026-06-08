<?php
// ============================================
// CHECKOUT PAGE - COFFEE CORNER (REDESIGNED)
// Halaman checkout pesanan pelanggan dengan fitur kupon, gratis ongkir & QRIS
// REDESIGNED: Luxury Coffee E-Commerce Experience
// ============================================

// Cek apakah user sudah login
if (!isset($_COOKIE['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'component/conect.php';
session_start();

$user_id = $_COOKIE['user_id'];

// ============================================
// KONFIGURASI ONGKIR
// ============================================
$base_shipping_cost = 15000;
$free_shipping_minimum = 100000;

// ============================================
// FUNGSI VALIDASI KUPON
// ============================================
function validateCoupon($conn, $code, $user_id, $subtotal) {
    $today = date('Y-m-d');
    
    $query = "SELECT c.*, p.name as product_name 
              FROM coupons c 
              LEFT JOIN products p ON c.product_id = p.id 
              WHERE c.code = ? 
              AND c.status = 'active' 
              AND c.start_date <= ? 
              AND c.expired_at >= ?";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$code, $today, $today]);
    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$coupon) {
        return ['valid' => false, 'message' => 'Kupon tidak valid atau sudah kadaluarsa'];
    }
    
    if ($subtotal < $coupon['min_purchase']) {
        return ['valid' => false, 'message' => 'Minimal belanja Rp ' . number_format($coupon['min_purchase'], 0, ',', '.')];
    }
    
    if ($coupon['usage_limit'] && $coupon['used_count'] >= $coupon['usage_limit']) {
        return ['valid' => false, 'message' => 'Kuota kupon sudah habis'];
    }
    
    if ($coupon['user_limit']) {
        $check_user_usage = $conn->prepare("SELECT COUNT(*) FROM coupon_usage WHERE coupon_id = ? AND user_id = ?");
        $check_user_usage->execute([$coupon['id'], $user_id]);
        $user_used = $check_user_usage->fetchColumn();
        
        if ($user_used >= $coupon['user_limit']) {
            return ['valid' => false, 'message' => 'Anda sudah menggunakan kupon ini maksimal ' . $coupon['user_limit'] . ' kali'];
        }
    }
    
    $discount_amount = 0;
    if ($coupon['discount_type'] == 'percentage') {
        $discount_amount = $subtotal * $coupon['discount_value'] / 100;
        if ($coupon['max_discount'] && $discount_amount > $coupon['max_discount']) {
            $discount_amount = $coupon['max_discount'];
        }
    } else {
        $discount_amount = $coupon['discount_value'];
    }
    
    if ($discount_amount > $subtotal) {
        $discount_amount = $subtotal;
    }
    
    return [
        'valid' => true, 
        'message' => 'Kupon berhasil digunakan!',
        'coupon' => $coupon,
        'discount_amount' => $discount_amount
    ];
}

// ============================================
// PROSES APPLY KUPON (AJAX)
// ============================================
if (isset($_POST['apply_coupon']) && isset($_POST['coupon_code'])) {
    header('Content-Type: application/json');
    
    $coupon_code = strtoupper(trim($_POST['coupon_code']));
    
    $get_cart = $conn->prepare("SELECT SUM(c.price * c.qty) as subtotal FROM `cart` c WHERE c.user_id = ?");
    $get_cart->execute([$user_id]);
    $subtotal = $get_cart->fetchColumn() ?? 0;
    
    $result = validateCoupon($conn, $coupon_code, $user_id, $subtotal);
    
    if ($result['valid']) {
        $_SESSION['applied_coupon'] = [
            'code' => $coupon_code,
            'id' => $result['coupon']['id'],
            'discount_amount' => $result['discount_amount'],
            'type' => $result['coupon']['discount_type'],
            'value' => $result['coupon']['discount_value']
        ];
        
        echo json_encode([
            'success' => true,
            'message' => $result['message'],
            'discount_amount' => $result['discount_amount'],
            'subtotal' => $subtotal,
            'new_total' => $subtotal - $result['discount_amount']
        ]);
    } else {
        unset($_SESSION['applied_coupon']);
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }
    exit();
}

// ============================================
// PROSES REMOVE KUPON
// ============================================
if (isset($_POST['remove_coupon'])) {
    unset($_SESSION['applied_coupon']);
    header('Location: checkout.php');
    exit();
}

// ============================================
// FUNGSI KIRIM WHATSAPP FONNTE
// ============================================
function sendWhatsAppNotification($phone, $message, $token) {
    $phone = preg_replace('/^0/', '62', $phone);
    $phone = preg_replace('/^\+62/', '62', $phone);
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
      CURLOPT_URL => 'https://api.fonnte.com/send',
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_MAXREDIRS => 10,
      CURLOPT_TIMEOUT => 5,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
      CURLOPT_CUSTOMREQUEST => 'POST',
      CURLOPT_POSTFIELDS => array(
        'target' => $phone,
        'message' => $message,
      ),
      CURLOPT_HTTPHEADER => array(
        'Authorization: ' . $token
      ),
    ));
    $response = curl_exec($curl);
    curl_close($curl);
    return $response;
}

// ============================================
// PROSES PEMBUATAN PESANAN VIA AJAX
// ============================================
if (isset($_POST['process_order']) && $_POST['process_order'] == '1') {
    header('Content-Type: application/json');
    
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $postal_code = trim($_POST['postal_code']);
    $notes = trim($_POST['notes']);
    $payment_method = $_POST['payment_method'] ?? '';
    
    $errors = [];
    if (empty($name)) $errors[] = "Nama lengkap wajib diisi";
    if (empty($phone)) $errors[] = "Nomor telepon wajib diisi";
    if (empty($email)) $errors[] = "Email wajib diisi";
    if (empty($address)) $errors[] = "Alamat wajib diisi";
    if (empty($city)) $errors[] = "Kota wajib diisi";
    if (empty($postal_code)) $errors[] = "Kode pos wajib diisi";
    if (empty($payment_method)) $errors[] = "Pilih metode pembayaran";
    
    $payment_proof_filename = NULL;
    if ($payment_method == 'qris') {
        if (!isset($_POST['qris_confirmed']) || $_POST['qris_confirmed'] != '1') {
            $errors[] = "Silakan konfirmasi pembayaran QRIS terlebih dahulu!";
        }
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Bukti pembayaran wajib diunggah untuk metode QRIS/E-Wallet!";
        } else {
            $file = $_FILES['payment_proof'];
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $payment_proof_filename = unique_id() . '.' . $ext;
            if(!move_uploaded_file($file['tmp_name'], 'uploaded_files/' . $payment_proof_filename)) {
                $errors[] = "Gagal mengunggah bukti pembayaran.";
            }
        }
    }
    
    if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(", ", $errors)]);
        exit();
    }
    
    $get_cart = $conn->prepare("
        SELECT c.*, p.name as product_name, p.price as product_price, p.seller_id, p.stock
        FROM `cart` c 
        LEFT JOIN `products` p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $get_cart->execute([$user_id]);
    $cart_items = $get_cart->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($cart_items) == 0) {
        echo json_encode(['success' => false, 'message' => 'Keranjang belanja kosong!']);
        exit();
    }
    
    // Cek stok sebelum checkout
    $stock_issues = [];
    foreach ($cart_items as $item) {
        if ($item['stock'] < $item['qty']) {
            $stock_issues[] = $item['product_name'] . " (stok tersedia: " . $item['stock'] . ")";
        }
    }
    
    if (!empty($stock_issues)) {
        echo json_encode(['success' => false, 'message' => 'Stok tidak mencukupi untuk: ' . implode(", ", $stock_issues)]);
        exit();
    }
    
    $subtotal = 0;
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['qty'];
    }
    
    $is_free_shipping = ($subtotal >= $free_shipping_minimum);
    $shipping_cost = $is_free_shipping ? 0 : $base_shipping_cost;
    
    $discount_amount = 0;
    $coupon_id = null;
    $applied_coupon_code = null;
    if (isset($_SESSION['applied_coupon'])) {
        $discount_amount = $_SESSION['applied_coupon']['discount_amount'];
        $coupon_id = $_SESSION['applied_coupon']['id'];
        $applied_coupon_code = $_SESSION['applied_coupon']['code'];
    }
    
    $total = $subtotal + $shipping_cost - $discount_amount;
    $full_address = $address . ", " . $city . ", " . $postal_code;
    $address_type = 'home';
    $date = date('Y-m-d');
    
    $order_group_id = unique_id();
    
    $conn->beginTransaction();
    
    try {
        $grouped_items = [];
        foreach ($cart_items as $item) {
            $prod_id = $item['product_id'];
            if (!isset($grouped_items[$prod_id])) {
                $grouped_items[$prod_id] = [
                    'product_id' => $item['product_id'],
                    'seller_id' => $item['seller_id'],
                    'price' => $item['price'],
                    'qty' => 0,
                    'stock' => $item['stock'],
                    'product_name' => $item['product_name']
                ];
            }
            $grouped_items[$prod_id]['qty'] += $item['qty'];
        }
        
        $coupon_logged = false;
        $orders_created = 0;
        
        foreach ($grouped_items as $item) {
            $order_id = unique_id();
            
            $insert_order = $conn->prepare("
                INSERT INTO `orders` 
                (id, user_id, seller_id, name, number, email, address, address_type, 
                 method, payment_proof, product_id, price, qty, date, subtotal, discount_amount, total_amount, 
                 order_group_id, coupon_code, shipping_status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            $item_total = $item['price'] * $item['qty'];
            if ($discount_amount > 0 && $subtotal > 0) {
                $item_discount = ($item_total / $subtotal) * $discount_amount;
                $item_final_amount = $item_total - $item_discount;
            } else {
                $item_final_amount = $item_total;
            }
            
            $insert_order->execute([
                $order_id, 
                $user_id, 
                $item['seller_id'], 
                $name, 
                $phone, 
                $email,
                $full_address, 
                $address_type, 
                $payment_method, 
                $payment_proof_filename,
                $item['product_id'],
                $item['price'], 
                $item['qty'], 
                $date, 
                $subtotal, 
                $discount_amount, 
                $total,
                $order_group_id, 
                $applied_coupon_code
            ]);
            
            $payment_id = unique_id();
            $transaction_code = 'TRX' . date('Ymd') . rand(1000, 9999);
            
            if ($payment_method == 'qris') {
                $payment_status = 'paid';
            } else {
                $payment_status = 'pending';
            }
            
            $insert_payment = $conn->prepare("
                INSERT INTO `payments` 
                (id, order_id, user_id, payment_method, amount, payment_status, transaction_code, coupon_id, order_group_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $insert_payment->execute([
                $payment_id, 
                $order_id, 
                $user_id, 
                $payment_method, 
                $item_final_amount, 
                $payment_status, 
                $transaction_code, 
                $coupon_id, 
                $order_group_id
            ]);
            
            $update_stock = $conn->prepare("UPDATE `products` SET stock = stock - ? WHERE id = ?");
            $update_stock->execute([$item['qty'], $item['product_id']]);
            
            $check_stock = $conn->prepare("SELECT stock FROM `products` WHERE id = ?");
            $check_stock->execute([$item['product_id']]);
            $current_stock = $check_stock->fetchColumn();
            
            if ($current_stock <= 0) {
                $deactivate_product = $conn->prepare("UPDATE `products` SET status = 'inactive' WHERE id = ?");
                $deactivate_product->execute([$item['product_id']]);
            }
            
            $history_id = unique_id();
            $insert_history = $conn->prepare("
                INSERT INTO `order_status_history` (id, order_id, status, created_at) 
                VALUES (?, ?, 'pending', NOW())
            ");
            $insert_history->execute([$history_id, $order_id]);
            
            if ($coupon_id && !$coupon_logged) {
                $usage_id = unique_id();
                $insert_usage = $conn->prepare("
                    INSERT INTO `coupon_usage` (id, coupon_id, user_id, order_id, discount_amount) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insert_usage->execute([$usage_id, $coupon_id, $user_id, $order_id, $discount_amount]);
                
                $update_used = $conn->prepare("UPDATE `coupons` SET used_count = used_count + 1 WHERE id = ?");
                $update_used->execute([$coupon_id]);
                
                $coupon_logged = true;
            }
            
            $orders_created++;
        }
        
        $delete_cart = $conn->prepare("DELETE FROM `cart` WHERE user_id = ?");
        $delete_cart->execute([$user_id]);
        
        unset($_SESSION['applied_coupon']);
        
        $conn->commit();
        
        if ($payment_method == 'qris') {
            $wa_token = 'tA1PKHe9XpzBcAeoSNy4';
            $wa_msg = "Halo *$name*,\n\nPesanan Anda dengan metode pembayaran QRIS/E-Wallet telah kami terima dan *Sedang Diproses*.\n\nTotal Pembayaran: *Rp " . number_format($total, 0, ',', '.') . "*\n\nTerima kasih telah berbelanja di *CoffieCorner*!";
            sendWhatsAppNotification($phone, $wa_msg, $wa_token);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => $orders_created . ' pesanan berhasil dibuat!',
            'redirect' => 'orders.php?success=1'
        ]);
        
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
    }
    exit();
}

include 'component/user_header.php';

$select_cart = $conn->prepare("
    SELECT c.*, p.name as product_name, p.image as product_image, p.price as product_price, p.stock 
    FROM `cart` c 
    LEFT JOIN `products` p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$select_cart->execute([$user_id]);
$cart_items = $select_cart->fetchAll(PDO::FETCH_ASSOC);

$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['qty'];
}

$is_free_shipping = ($subtotal >= $free_shipping_minimum);
$shipping_cost = $is_free_shipping ? 0 : $base_shipping_cost;

$discount = 0;
$applied_coupon_code = null;

if (isset($_SESSION['applied_coupon'])) {
    $discount = $_SESSION['applied_coupon']['discount_amount'];
    $applied_coupon_code = $_SESSION['applied_coupon']['code'];
}
$total = $subtotal + $shipping_cost - $discount;

$cart_empty = count($cart_items) == 0;

$get_user = $conn->prepare("SELECT * FROM `users` WHERE user_id = ?");
$get_user->execute([$user_id]);
$user_data = $get_user->fetch(PDO::FETCH_ASSOC);

$available_coupons = $conn->prepare("
    SELECT c.*, p.name as product_name,
           CASE 
               WHEN c.discount_type = 'percentage' THEN CONCAT(c.discount_value, '%')
               ELSE CONCAT('Rp ', FORMAT(c.discount_value, 0))
           END as discount_text
    FROM coupons c
    LEFT JOIN products p ON c.product_id = p.id
    WHERE c.status = 'active' 
    AND c.start_date <= CURDATE() 
    AND c.expired_at >= CURDATE()
    AND (c.usage_limit IS NULL OR c.used_count < c.usage_limit)
    ORDER BY c.discount_value DESC
    LIMIT 5
");
$available_coupons->execute();
$coupon_list = $available_coupons->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        espresso: '#3B2A22',
                        gold: '#D4A574',
                        roast: '#111111',
                        surface: '#1A1A1A',
                        cream: '#FAFAFA',
                        beige: '#E8DCCB',
                    },
                    fontFamily: {
                        poppins: ['Poppins', 'sans-serif'],
                        inter: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    
    <style>
        body { background-color: #111111; color: #FAFAFA; scroll-behavior: smooth; }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes slideInRight {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes glowPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(212, 165, 116, 0.4); }
            50% { box-shadow: 0 0 0 4px rgba(212, 165, 116, 0.2); }
        }
        
        .animate-fade-in { animation: fadeIn 0.6s ease-out forwards; }
        .animate-fade-scale { animation: fadeInScale 0.5s ease-out forwards; }
        .animate-slide-left { animation: slideInLeft 0.5s ease-out forwards; }
        .animate-slide-right { animation: slideInRight 0.5s ease-out forwards; }
        
        .reveal-up { opacity: 0; transform: translateY(30px); transition: all 0.7s cubic-bezier(0.16, 1, 0.3, 1); }
        .reveal-active { opacity: 1; transform: translateY(0); }
        
        .glass-card {
            background: rgba(26, 26, 26, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .form-input {
            width: 100%;
            padding: 1rem 1.25rem;
            background: #1A1A1A;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            color: #FAFAFA;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }
        .form-input:focus {
            outline: none;
            border-color: #D4A574;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
            background: #1A1A1A;
        }
        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }
        .form-label {
            display: block;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.4);
            margin-bottom: 0.5rem;
        }
        
        .payment-option, .delivery-option {
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .payment-option.selected, .delivery-option.selected {
            border-color: #D4A574;
            background: rgba(212, 165, 116, 0.05);
            box-shadow: 0 4px 20px rgba(212, 165, 116, 0.1);
        }
        
        .ewallet-option {
            transition: all 0.3s ease;
        }
        .ewallet-option.selected {
            border-color: #D4A574 !important;
            background: rgba(212, 165, 116, 0.1) !important;
            transform: translateY(-2px);
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(17, 17, 17, 0.95);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 2px solid rgba(212, 165, 116, 0.2);
            border-top-color: #D4A574;
            border-radius: 50%;
            animation: spin 0.8s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .step-active {
            border-color: #D4A574;
            background: #D4A574;
            color: #111111;
            box-shadow: 0 0 0 4px rgba(212, 165, 116, 0.2);
        }
        .step-completed {
            background: #D4A574;
            color: #111111;
        }
        .step-pending {
            background: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.3);
        }
        
        .progress-line-active {
            background: linear-gradient(90deg, #D4A574, #D4A574);
        }
        
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(212, 165, 116, 0.3); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(212, 165, 116, 0.5); }
    </style>
</head>
<body class="font-inter antialiased flex flex-col min-h-screen bg-roast">

<main class="flex-grow">
    
    <!-- ============================================ -->
    <!-- HERO SECTION -->
    <!-- ============================================ -->
    <section class="relative h-[45vh] min-h-[400px] flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                 alt="Coffee Checkout" 
                 class="w-full h-full object-cover opacity-30">
            <div class="absolute inset-0 bg-gradient-to-b from-roast/95 via-roast/80 to-roast"></div>
        </div>
        
        <div class="absolute inset-0 pointer-events-none z-0">
            <div class="absolute top-20 left-10 w-40 h-40 rounded-full bg-gold/5 blur-3xl"></div>
            <div class="absolute bottom-20 right-10 w-48 h-48 rounded-full bg-gold/5 blur-3xl"></div>
        </div>
        
        <div class="relative z-10 container mx-auto px-6 lg:px-12 text-center">
            <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-6 border border-white/10 reveal-up">
                <i class="bx bx-lock-alt text-gold text-sm"></i>
                <span class="text-gold text-[10px] font-semibold tracking-[0.2em] uppercase">Secure Checkout</span>
            </div>
            
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-poppins font-bold text-white mb-4 leading-tight tracking-tight reveal-up" style="transition-delay: 100ms;">
                Secure <span class="italic text-transparent bg-clip-text bg-gradient-to-r from-gold to-beige">Checkout</span>
            </h1>
            
            <p class="text-beige text-base md:text-lg mb-8 max-w-xl mx-auto font-light leading-relaxed reveal-up opacity-80" style="transition-delay: 200ms;">
                Selesaikan pesanan Anda dan nikmati pengalaman kopi premium dari CoffieCorner.
            </p>
        </div>
    </section>
    
    <!-- ============================================ -->
    <!-- CHECKOUT PROGRESS INDICATOR -->
    <!-- ============================================ -->
    <section class="py-8 border-b border-white/5 bg-roast/50 sticky top-[72px] z-40 backdrop-blur-xl">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="max-w-2xl mx-auto">
                <div class="flex items-center justify-between relative">
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-full h-[2px] bg-white/10 -z-10"></div>
                    <div class="absolute left-0 top-1/2 -translate-y-1/2 w-2/3 h-[2px] bg-gradient-to-r from-gold to-gold/50 -z-10 transition-all duration-500"></div>
                    
                    <div class="flex flex-col items-center gap-2 bg-roast px-2">
                        <div class="w-10 h-10 rounded-full bg-gold text-espresso flex items-center justify-center text-sm shadow-lg shadow-gold/20">
                            <i class="bx bx-check text-lg"></i>
                        </div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gold">Cart</p>
                    </div>
                    <div class="flex flex-col items-center gap-2 bg-roast px-2">
                        <div class="w-10 h-10 rounded-full bg-gold text-espresso flex items-center justify-center text-sm shadow-lg shadow-gold/20 ring-4 ring-gold/30">
                            <i class="bx bx-clipboard text-lg"></i>
                        </div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gold">Checkout</p>
                    </div>
                    <div class="flex flex-col items-center gap-2 bg-roast px-2">
                        <div class="w-10 h-10 rounded-full border-2 border-white/20 bg-surface/50 text-white/40 flex items-center justify-center text-sm">
                            <i class="bx bx-check-double text-lg"></i>
                        </div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/40">Confirmation</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- ============================================ -->
    <!-- FREE SHIPPING NOTIFICATION -->
    <!-- ============================================ -->
    <?php if (!$cart_empty): ?>
    <div class="container mx-auto px-6 lg:px-12 mt-6 animate-fade-in">
        <?php if ($is_free_shipping): ?>
            <div class="bg-gold/10 border border-gold/30 text-gold px-6 py-4 rounded-2xl flex items-center gap-4 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-full bg-gold/20 flex items-center justify-center shrink-0">
                    <i class="bx bx-truck text-xl text-gold"></i>
                </div>
                <div class="text-sm">
                    <span class="font-bold tracking-wide">✨ Privilege Unlocked!</span> You are eligible for <span class="font-bold underline decoration-2 underline-offset-2">Free Delivery</span>.
                </div>
            </div>
        <?php else: ?>
            <div class="bg-gold/5 border border-gold/15 text-beige px-6 py-4 rounded-2xl flex items-center gap-4 backdrop-blur-sm">
                <div class="w-10 h-10 rounded-full bg-gold/10 flex items-center justify-center shrink-0">
                    <i class="bx bx-info-circle text-xl text-gold"></i>
                </div>
                <div class="text-sm">
                    Add <span class="font-bold text-gold">Rp <?= number_format($free_shipping_minimum - $subtotal, 0, ',', '.'); ?></span> more to enjoy <span class="font-bold">Free Delivery</span>.
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- MAIN CHECKOUT CONTENT -->
    <!-- ============================================ -->
    <?php if (!$cart_empty): ?>
    
    <section class="py-12 pb-24">
        <div class="container mx-auto px-6 lg:px-12 max-w-7xl">
            <div class="flex flex-col lg:flex-row gap-8">
                
                <!-- LEFT COLUMN: CHECKOUT FORM (65%) -->
                <div class="flex-1 lg:w-[65%] space-y-6">
                    
                    <!-- Customer Information Section -->
                    <div class="bg-surface rounded-3xl border border-white/10 overflow-hidden reveal-up">
                        <div class="px-8 py-5 border-b border-white/10 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gold/10 flex items-center justify-center">
                                <i class="bx bx-user text-gold"></i>
                            </div>
                            <h3 class="font-poppins font-semibold text-white text-lg">Customer Information</h3>
                        </div>
                        <div class="p-8">
                            <div class="space-y-5">
                                <div>
                                    <label class="form-label" for="name">Full Name <span class="text-gold">*</span></label>
                                    <input type="text" name="name" id="name" required 
                                           value="<?= htmlspecialchars($user_data['name'] ?? ''); ?>"
                                           class="form-input" placeholder="Enter your full name">
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div>
                                        <label class="form-label" for="phone">Phone Number <span class="text-gold">*</span></label>
                                        <input type="tel" name="phone" id="phone" required 
                                               value="<?= htmlspecialchars($user_data['phone'] ?? ''); ?>"
                                               class="form-input" placeholder="08123456789">
                                    </div>
                                    <div>
                                        <label class="form-label" for="email">Email Address <span class="text-gold">*</span></label>
                                        <input type="email" name="email" id="email" required 
                                               value="<?= htmlspecialchars($user_data['email'] ?? ''); ?>"
                                               class="form-input" placeholder="hello@coffeecorner.com">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Delivery Information Section -->
                    <div class="bg-surface rounded-3xl border border-white/10 overflow-hidden reveal-up" style="transition-delay: 100ms;">
                        <div class="px-8 py-5 border-b border-white/10 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gold/10 flex items-center justify-center">
                                <i class="bx bx-map-pin text-gold"></i>
                            </div>
                            <h3 class="font-poppins font-semibold text-white text-lg">Delivery Information</h3>
                        </div>
                        <div class="p-8">
                            <div class="space-y-5">
                                <div>
                                    <label class="form-label" for="address">Complete Address <span class="text-gold">*</span></label>
                                    <textarea name="address" id="address" required rows="3" 
                                              class="form-input resize-none" placeholder="Street name, building, house number..."><?= htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div>
                                        <label class="form-label" for="city">City <span class="text-gold">*</span></label>
                                        <input type="text" name="city" id="city" required 
                                               class="form-input" placeholder="Your city">
                                    </div>
                                    <div>
                                        <label class="form-label" for="postal_code">Postal Code <span class="text-gold">*</span></label>
                                        <input type="text" name="postal_code" id="postal_code" required 
                                               class="form-input" placeholder="Postal code">
                                    </div>
                                </div>
                                
                                <div>
                                    <label class="form-label" for="notes">Order Notes <span class="text-white/30 normal-case tracking-normal font-normal ml-1">(Optional)</span></label>
                                    <textarea name="notes" id="notes" rows="2" 
                                              class="form-input resize-none" 
                                              placeholder="Any special instructions for the barista?"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Method Section -->
                    <div class="bg-surface rounded-3xl border border-white/10 overflow-hidden reveal-up" style="transition-delay: 200ms;">
                        <div class="px-8 py-5 border-b border-white/10 flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-gold/10 flex items-center justify-center">
                                <i class="bx bx-credit-card text-gold"></i>
                            </div>
                            <h3 class="font-poppins font-semibold text-white text-lg">Payment Method</h3>
                        </div>
                        <div class="p-8">
                            <input type="hidden" id="paymentMethodInput" value="">
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <!-- Cash on Delivery Option -->
                                <div id="cashOption" class="payment-option border border-white/10 rounded-2xl p-6 cursor-pointer transition-all duration-300 hover:border-gold group" onclick="selectPayment('cash')">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="w-14 h-14 bg-gold/10 rounded-2xl flex items-center justify-center group-hover:bg-gold/20 transition-colors">
                                            <i class="bx bx-money text-2xl text-gold"></i>
                                        </div>
                                        <div class="w-5 h-5 rounded-full border-2 border-white/30 flex items-center justify-center">
                                            <div id="cashRadio" class="w-2.5 h-2.5 rounded-full bg-gold opacity-0 transition-opacity duration-300"></div>
                                        </div>
                                    </div>
                                    <h4 class="font-poppins font-semibold text-white mb-1">Cash on Delivery</h4>
                                    <p class="text-white/40 text-xs leading-relaxed">Pay directly to the courier when your order arrives</p>
                                </div>
                                
                                <!-- QRIS / E-Wallet Option -->
                                <div id="qrisOption" class="payment-option border border-white/10 rounded-2xl p-6 cursor-pointer transition-all duration-300 hover:border-gold group" onclick="selectPayment('qris')">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="w-14 h-14 bg-gold/10 rounded-2xl flex items-center justify-center group-hover:bg-gold/20 transition-colors">
                                            <i class="bx bx-qr-scan text-2xl text-gold"></i>
                                        </div>
                                        <div class="w-5 h-5 rounded-full border-2 border-white/30 flex items-center justify-center">
                                            <div id="qrisRadio" class="w-2.5 h-2.5 rounded-full bg-gold opacity-0 transition-opacity duration-300"></div>
                                        </div>
                                    </div>
                                    <h4 class="font-poppins font-semibold text-white mb-1">QRIS / E-Wallet</h4>
                                    <p class="text-white/40 text-xs leading-relaxed">Instant payment via GoPay, OVO, Dana, or ShopeePay</p>
                                </div>
                            </div>
                            
                            <!-- QRIS Details (shown when QRIS selected) -->
                            <div id="qrisDetails" class="hidden mt-6 pt-6 border-t border-white/10">
                                <div class="bg-roast/50 p-6 rounded-2xl border border-gold/20">
                                    <div class="text-center">
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-gold mb-4">Scan QR Code Below</p>
                                        <div class="w-48 h-48 mx-auto bg-white rounded-2xl border border-gold/30 p-2 shadow-lg mb-6">
                                            <img src="image/qris.jpeg" alt="QRIS Code" 
                                                 class="w-full h-full object-cover rounded-xl"
                                                 onerror="this.src='https://placehold.co/400x400/ffffff/D4A574?text=QRIS'">
                                        </div>
                                        
                                        <p class="text-xs font-medium text-white/60 mb-4">Select your payment platform:</p>
                                        <div class="flex flex-wrap justify-center gap-3">
                                            <div class="ewallet-option w-20 py-3 bg-surface rounded-xl border border-white/10 cursor-pointer transition-all duration-300 hover:border-gold text-center group" data-ewallet="dana" onclick="selectEwallet('dana')">
                                                <i class="bx bx-donate-heart text-2xl text-white/50 group-hover:text-gold transition-colors"></i>
                                                <p class="text-[9px] font-bold text-white/50 mt-1 uppercase">Dana</p>
                                            </div>
                                            <div class="ewallet-option w-20 py-3 bg-surface rounded-xl border border-white/10 cursor-pointer transition-all duration-300 hover:border-gold text-center group" data-ewallet="gopay" onclick="selectEwallet('gopay')">
                                                <i class="bx bx-wallet text-2xl text-white/50 group-hover:text-gold transition-colors"></i>
                                                <p class="text-[9px] font-bold text-white/50 mt-1 uppercase">GoPay</p>
                                            </div>
                                            <div class="ewallet-option w-20 py-3 bg-surface rounded-xl border border-white/10 cursor-pointer transition-all duration-300 hover:border-gold text-center group" data-ewallet="ovo" onclick="selectEwallet('ovo')">
                                                <i class="bx bx-mobile-alt text-2xl text-white/50 group-hover:text-gold transition-colors"></i>
                                                <p class="text-[9px] font-bold text-white/50 mt-1 uppercase">OVO</p>
                                            </div>
                                            <div class="ewallet-option w-20 py-3 bg-surface rounded-xl border border-white/10 cursor-pointer transition-all duration-300 hover:border-gold text-center group" data-ewallet="shopeepay" onclick="selectEwallet('shopeepay')">
                                                <i class="bx bx-shopping-bag text-2xl text-white/50 group-hover:text-gold transition-colors"></i>
                                                <p class="text-[9px] font-bold text-white/50 mt-1 uppercase">Shopee</p>
                                            </div>
                                        </div>
                                        
                                        <div id="paymentProofContainer" class="hidden mt-6 text-left border-t border-white/10 pt-6">
                                            <label class="form-label mb-2 block" style="text-transform:none;" for="paymentProof">Upload Payment Proof (Receipt) <span class="text-gold">*</span></label>
                                            <input type="file" id="paymentProof" accept="image/*" class="w-full bg-surface border border-white/10 rounded-xl px-4 py-3 text-sm text-white/70 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-gold/10 file:text-gold hover:file:bg-gold/20 transition-all cursor-pointer focus:outline-none focus:border-gold/50">
                                        </div>
                                        
                                        <div id="paymentStatus" class="hidden mt-6"></div>
                                        
                                        <button type="button" id="confirmPaymentBtn" onclick="confirmQRISPayment()" 
                                                class="hidden w-full mt-6 bg-gold hover:bg-beige text-espresso font-poppins font-semibold py-3.5 rounded-xl transition-all duration-300 text-sm tracking-wide shadow-lg shadow-gold/20">
                                            Confirm QRIS Payment
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Review Preview -->
                    <div class="bg-gold/5 rounded-3xl border border-gold/20 p-6 reveal-up" style="transition-delay: 250ms;">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-8 h-8 rounded-full bg-gold/20 flex items-center justify-center">
                                <i class="bx bx-check-shield text-gold"></i>
                            </div>
                            <h4 class="font-poppins font-semibold text-white text-sm">Review Your Order</h4>
                        </div>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-white/50">Customer:</span>
                                <span class="text-white font-medium" id="reviewName"><?= htmlspecialchars($user_data['name'] ?? ''); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-white/50">Delivery to:</span>
                                <span class="text-white/80 text-right" id="reviewAddress">—</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-white/50">Payment:</span>
                                <span class="text-gold font-medium" id="reviewPayment">—</span>
                            </div>
                            <div class="border-t border-white/10 pt-2 mt-2 flex justify-between">
                                <span class="text-white/50">Total:</span>
                                <span class="text-gold font-bold text-lg" id="reviewTotal">Rp <?= number_format($total, 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
                <!-- RIGHT COLUMN: ORDER SUMMARY (35%) -->
                <div class="lg:w-[35%] shrink-0">
                    <div class="sticky top-28 space-y-6">
                        
                        <!-- Order Summary Card -->
                        <div class="bg-surface rounded-3xl border border-gold/20 overflow-hidden animate-fade-scale">
                            <div class="h-1 w-full bg-gradient-to-r from-gold/50 via-gold to-gold/50"></div>
                            
                            <div class="p-6">
                                <h3 class="font-poppins font-semibold text-white text-xl mb-5">Order Summary</h3>
                                
                                <!-- Order Items -->
                                <div class="max-h-64 overflow-y-auto pr-2 space-y-4 mb-6">
                                    <?php 
                                    $display_items = [];
                                    foreach($cart_items as $item) {
                                        $prod_id = $item['product_id'];
                                        if (!isset($display_items[$prod_id])) {
                                            $display_items[$prod_id] = [
                                                'name' => $item['product_name'],
                                                'image' => $item['product_image'],
                                                'price' => $item['price'],
                                                'qty' => 0
                                            ];
                                        }
                                        $display_items[$prod_id]['qty'] += $item['qty'];
                                    }
                                    
                                    foreach($display_items as $item): 
                                    ?>
                                    <div class="flex gap-4 group">
                                        <div class="w-14 h-14 rounded-xl overflow-hidden bg-roast border border-white/10 shrink-0">
                                            <img src="uploaded_files/<?= htmlspecialchars($item['image'] ?? 'default.png'); ?>" 
                                                 alt="<?= htmlspecialchars($item['name']); ?>"
                                                 class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                                                 onerror="this.src='https://placehold.co/400x400/1A1A1A/D4A574?text=Coffee'">
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-poppins font-medium text-white text-sm truncate"><?= htmlspecialchars($item['name']); ?></h4>
                                            <p class="text-white/40 text-xs mt-0.5"><?= $item['qty']; ?>x &bull; Rp <?= number_format($item['price'], 0, ',', '.'); ?></p>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <p class="font-semibold text-white text-sm">Rp <?= number_format($item['price'] * $item['qty'], 0, ',', '.'); ?></p>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- Coupon Section -->
                                <div class="py-4 border-t border-white/10">
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-white/40 mb-3">Promo Code</p>
                                    
                                    <?php if ($applied_coupon_code): ?>
                                        <div class="bg-gold/10 border border-gold/30 rounded-xl p-4 flex justify-between items-center">
                                            <div>
                                                <div class="flex items-center gap-1.5 text-gold mb-0.5">
                                                    <i class="bx bx-check-shield text-sm"></i>
                                                    <span class="text-xs font-bold uppercase tracking-wider">Coupon Applied</span>
                                                </div>
                                                <p class="font-mono font-medium text-white text-sm"><?= htmlspecialchars($applied_coupon_code); ?></p>
                                                <p class="text-gold text-xs mt-0.5">- Rp <?= number_format($discount, 0, ',', '.'); ?></p>
                                            </div>
                                            <form method="post" style="margin: 0;">
                                                <button type="submit" name="remove_coupon" 
                                                        class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-white/40 hover:text-red-500 hover:border-red-500/30 transition-colors">
                                                    <i class="bx bx-x text-lg"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <div class="flex gap-2">
                                            <input type="text" id="couponCode" placeholder="Enter code" 
                                                   class="flex-1 px-4 py-3 bg-roast border border-white/10 rounded-xl focus:outline-none focus:border-gold/50 text-white text-sm font-mono uppercase transition-colors">
                                            <button type="button" onclick="applyCoupon()" 
                                                    class="px-5 py-3 bg-white/5 border border-white/10 hover:border-gold text-white/70 hover:text-gold font-semibold text-sm rounded-xl transition-all duration-300">
                                                Apply
                                            </button>
                                        </div>
                                        <div id="couponMessage" class="text-xs hidden mt-2"></div>
                                        
                                        <?php if (count($coupon_list) > 0): ?>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <?php foreach($coupon_list as $coupon): ?>
                                                <button type="button" onclick="document.getElementById('couponCode').value='<?= $coupon['code']; ?>'; applyCoupon();" 
                                                        class="inline-flex items-center gap-1 bg-white/5 hover:bg-white/10 border border-white/10 rounded-lg px-2.5 py-1.5 text-[10px] transition-all duration-300 group">
                                                    <i class="bx bx-tag-alt text-gold text-xs group-hover:-rotate-12 transition-transform"></i>
                                                    <span class="text-white font-mono font-bold"><?= htmlspecialchars($coupon['code']); ?></span>
                                                    <span class="text-gold">(<?= $coupon['discount_text']; ?>)</span>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Price Breakdown -->
                                <div class="py-4 border-t border-white/10 space-y-3">
                                    <div class="flex justify-between items-center text-sm">
                                        <span class="text-white/50">Subtotal</span>
                                        <span id="subtotalDisplay" class="font-medium text-white">Rp <?= number_format($subtotal, 0, ',', '.'); ?></span>
                                    </div>
                                    <div class="flex justify-between items-center text-sm">
                                        <span class="text-white/50">Delivery Fee</span>
                                        <span id="shippingDisplay" class="font-medium <?= $is_free_shipping ? 'text-gold' : 'text-white' ?>">
                                            <?php if ($is_free_shipping): ?>
                                                <span class="line-through text-white/30 mr-1.5 font-normal text-xs">Rp <?= number_format($base_shipping_cost, 0, ',', '.'); ?></span>
                                                Free
                                            <?php else: ?>
                                                Rp <?= number_format($shipping_cost, 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    
                                    <div class="flex justify-between items-center text-sm" id="discountRow" <?= $discount > 0 ? '' : 'style="display: none;"'; ?>>
                                        <span class="text-white/50">Discount</span>
                                        <span class="font-medium text-gold">- Rp <?= number_format($discount, 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                                
                                <!-- Grand Total -->
                                <div class="py-5 border-t border-white/10">
                                    <div class="flex justify-between items-end">
                                        <span class="text-[10px] uppercase font-bold tracking-widest text-white/40">Grand Total</span>
                                        <span id="totalDisplay" class="text-3xl font-poppins font-bold text-gold">Rp <?= number_format($total, 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                                
                                <!-- Place Order Button -->
                                <button type="button" id="codOrderBtn" onclick="processOrder('cash', false)" 
                                        class="hidden w-full bg-gold hover:bg-beige text-espresso font-poppins font-bold text-sm tracking-wide uppercase py-4 rounded-xl transition-all duration-300 shadow-lg shadow-gold/30 hover:shadow-xl hover:-translate-y-0.5 flex items-center justify-center gap-2">
                                    <i class="bx bx-lock-alt text-lg"></i>
                                    Place Order
                                </button>
                            </div>
                        </div>
                        
                        <!-- Trust Badges -->
                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-surface/50 rounded-xl p-3 text-center border border-white/5">
                                <i class="bx bx-shield-alt text-gold text-xl mb-1 block"></i>
                                <p class="text-[9px] font-medium text-white/60 uppercase tracking-wide">Secure Payment</p>
                            </div>
                            <div class="bg-surface/50 rounded-xl p-3 text-center border border-white/5">
                                <i class="bx bx-coffee-togo text-gold text-xl mb-1 block"></i>
                                <p class="text-[9px] font-medium text-white/60 uppercase tracking-wide">Premium Quality</p>
                            </div>
                            <div class="bg-surface/50 rounded-xl p-3 text-center border border-white/5">
                                <i class="bx bx-truck text-gold text-xl mb-1 block"></i>
                                <p class="text-[9px] font-medium text-white/60 uppercase tracking-wide">Fast Delivery</p>
                            </div>
                            <div class="bg-surface/50 rounded-xl p-3 text-center border border-white/5">
                                <i class="bx bx-check-circle text-gold text-xl mb-1 block"></i>
                                <p class="text-[9px] font-medium text-white/60 uppercase tracking-wide">Satisfaction</p>
                            </div>
                        </div>
                        
                        <!-- Payment Methods Icons -->
                        <div class="flex justify-center gap-4 text-white/30 text-xl">
                            <i class="bx bx-money"></i>
                            <i class="bx bx-qr-scan"></i>
                            <i class="bx bx-lock-alt"></i>
                        </div>
                        
                    </div>
                </div>
                
            </div>
        </div>
    </section>
    
    <?php else: ?>
    
    <!-- ============================================ -->
    <!-- EMPTY CHECKOUT STATE -->
    <!-- ============================================ -->
    <section class="py-24">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="max-w-md mx-auto bg-surface/30 rounded-3xl border border-white/5 p-10 text-center animate-fade-scale">
                <div class="relative w-32 h-32 mx-auto mb-6">
                    <div class="absolute inset-0 bg-gold/20 rounded-full blur-2xl animate-pulse"></div>
                    <div class="relative w-32 h-32 bg-gradient-to-br from-espresso to-surface rounded-full flex items-center justify-center border border-gold/20">
                        <i class="bx bx-shopping-bag text-5xl text-gold/50"></i>
                    </div>
                </div>
                <h3 class="text-2xl font-poppins font-semibold text-white mb-3">No Items Ready For Checkout</h3>
                <p class="text-white/50 font-light mb-8 text-sm">Please add your favorite coffee products to the cart first.</p>
                <a href="menu.php" class="inline-flex items-center gap-2 bg-gold hover:bg-beige text-espresso font-poppins font-semibold px-8 py-3.5 rounded-full transition-all duration-300 shadow-lg shadow-gold/20">
                    Explore Menu
                    <i class="bx bx-right-arrow-alt text-lg"></i>
                </a>
            </div>
        </div>
    </section>
    
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- CTA CLOSING SECTION -->
    <!-- ============================================ -->
    <?php if (!$cart_empty): ?>
    <section class="relative py-20 overflow-hidden border-t border-white/5 mt-8">
        <div class="absolute inset-0 bg-gradient-to-br from-espresso via-roast to-roast z-0"></div>
        
        <div class="container mx-auto px-6 lg:px-12 text-center relative z-10">
            <div class="max-w-2xl mx-auto">
                <i class="bx bx-coffee-bean text-gold text-3xl mb-4 opacity-60"></i>
                <h2 class="text-2xl md:text-3xl font-poppins font-bold text-white mb-3">
                    One Step Away From <span class="italic text-gold">Your Perfect Cup</span>
                </h2>
                <p class="text-white/50 font-light text-sm max-w-md mx-auto">
                    Complete your order and experience the finest coffee from CoffieCorner.
                </p>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
</main>

<script>
    // ============================================
    // SCROLL REVEAL ANIMATION
    // ============================================
    document.addEventListener("DOMContentLoaded", function() {
        const observerOptions = {
            root: null,
            rootMargin: '0px',
            threshold: 0.1
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('reveal-active');
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);
        
        const revealElements = document.querySelectorAll('.reveal-up');
        revealElements.forEach(el => observer.observe(el));
        
        // Live review update listeners
        const nameInput = document.getElementById('name');
        const addressInput = document.getElementById('address');
        const cityInput = document.getElementById('city');
        
        function updateReview() {
            const reviewName = document.getElementById('reviewName');
            const reviewAddress = document.getElementById('reviewAddress');
            if (reviewName && nameInput) reviewName.textContent = nameInput.value || '—';
            if (reviewAddress && addressInput && cityInput) {
                const fullAddress = [addressInput.value, cityInput.value].filter(Boolean).join(', ');
                reviewAddress.textContent = fullAddress || '—';
            }
        }
        
        if (nameInput) nameInput.addEventListener('input', updateReview);
        if (addressInput) addressInput.addEventListener('input', updateReview);
        if (cityInput) cityInput.addEventListener('input', updateReview);
    });
    
    // ============================================
    // PAYMENT SELECTION
    // ============================================
    let selectedPaymentMethod = null;
    let selectedEwalletValue = null;
    let isQrisConfirmed = false;
    let isProcessing = false;
    
    function selectPayment(method) {
        const cashOption = document.getElementById('cashOption');
        const qrisOption = document.getElementById('qrisOption');
        const cashRadio = document.getElementById('cashRadio');
        const qrisRadio = document.getElementById('qrisRadio');
        const qrisDetails = document.getElementById('qrisDetails');
        const codOrderBtn = document.getElementById('codOrderBtn');
        const reviewPayment = document.getElementById('reviewPayment');
        
        if (method === 'cash') {
            selectedPaymentMethod = 'cash';
            cashOption.classList.add('selected');
            qrisOption.classList.remove('selected');
            cashRadio.style.opacity = '1';
            qrisRadio.style.opacity = '0';
            qrisDetails.classList.add('hidden');
            codOrderBtn.classList.remove('hidden');
            if (reviewPayment) reviewPayment.textContent = 'Cash on Delivery';
            resetEwalletSelection();
        } else if (method === 'qris') {
            selectedPaymentMethod = 'qris';
            qrisOption.classList.add('selected');
            cashOption.classList.remove('selected');
            qrisRadio.style.opacity = '1';
            cashRadio.style.opacity = '0';
            qrisDetails.classList.remove('hidden');
            qrisDetails.classList.add('animate-fade-in');
            codOrderBtn.classList.add('hidden');
            if (reviewPayment) reviewPayment.textContent = 'QRIS / E-Wallet';
        }
    }
    
    function selectEwallet(ewallet) {
        const allOptions = document.querySelectorAll('.ewallet-option');
        allOptions.forEach(option => option.classList.remove('selected'));
        
        const selectedOption = document.querySelector(`.ewallet-option[data-ewallet="${ewallet}"]`);
        if (selectedOption) selectedOption.classList.add('selected');
        
        selectedEwalletValue = ewallet;
        
        const confirmBtn = document.getElementById('confirmPaymentBtn');
        confirmBtn.classList.remove('hidden');
        
        let ewalletName = '';
        switch(ewallet) {
            case 'dana': ewalletName = 'Dana'; break;
            case 'gopay': ewalletName = 'GoPay'; break;
            case 'ovo': ewalletName = 'OVO'; break;
            case 'shopeepay': ewalletName = 'ShopeePay'; break;
        }
        
        const statusDiv = document.getElementById('paymentStatus');
        statusDiv.innerHTML = `<div class="bg-gold/10 border border-gold/30 text-gold p-4 rounded-xl flex items-center gap-3 text-sm shadow-sm"><i class="bx bx-check-shield text-xl"></i> <strong>${ewalletName}</strong> selected. Please upload your payment receipt below to proceed.</div>`;
        statusDiv.classList.remove('hidden');
        
        const proofContainer = document.getElementById('paymentProofContainer');
        if (proofContainer) proofContainer.classList.remove('hidden');
    }
    
    function resetEwalletSelection() {
        const allOptions = document.querySelectorAll('.ewallet-option');
        allOptions.forEach(option => option.classList.remove('selected'));
        selectedEwalletValue = null;
        isQrisConfirmed = false;
        document.getElementById('confirmPaymentBtn').classList.add('hidden');
        document.getElementById('paymentStatus').classList.add('hidden');
        const proofContainer = document.getElementById('paymentProofContainer');
        if (proofContainer) proofContainer.classList.add('hidden');
    }
    
    function confirmQRISPayment() {
        if (!selectedEwalletValue) {
            alert('Please select a payment platform first!');
            return;
        }
        
        const fileInput = document.getElementById('paymentProof');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert('Please upload your payment proof (receipt) first!');
            return;
        }
        
        let ewalletName = '';
        switch(selectedEwalletValue) {
            case 'dana': ewalletName = 'Dana'; break;
            case 'gopay': ewalletName = 'GoPay'; break;
            case 'ovo': ewalletName = 'OVO'; break;
            case 'shopeepay': ewalletName = 'ShopeePay'; break;
        }
        
        const confirmBtn = document.getElementById('confirmPaymentBtn');
        const originalHtml = confirmBtn.innerHTML;
        confirmBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Processing...';
        confirmBtn.disabled = true;
        
        setTimeout(() => {
            const statusDiv = document.getElementById('paymentStatus');
            statusDiv.innerHTML = `<div class="bg-green-500/10 border border-green-500/30 text-green-500 p-4 rounded-xl flex items-start gap-3 text-sm shadow-sm"><i class="bx bx-check-circle text-xl mt-0.5"></i><div><strong class="block mb-1">Payment Verified!</strong> Payment via ${ewalletName} successful.<br>Processing your order...</div></div>`;
            
            confirmBtn.innerHTML = '<i class="bx bx-check-double"></i> Verified';
            confirmBtn.classList.remove('bg-gold', 'hover:bg-beige');
            confirmBtn.classList.add('bg-green-600', 'hover:bg-green-700', 'shadow-none');
            
            isQrisConfirmed = true;
            processOrder('qris', true);
        }, 2000);
    }
    
    // ============================================
    // PROCESS ORDER
    // ============================================
    async function processOrder(paymentMethod, qrisConfirmed = false) {
        if (isProcessing) return;
        
        if (paymentMethod === 'qris' && !qrisConfirmed) {
            alert('Please confirm QRIS payment first!');
            return;
        }
        
        // Validate form
        const name = document.getElementById('name').value.trim();
        const phone = document.getElementById('phone').value.trim();
        const email = document.getElementById('email').value.trim();
        const address = document.getElementById('address').value.trim();
        const city = document.getElementById('city').value.trim();
        const postalCode = document.getElementById('postal_code').value.trim();
        
        if (!name || !phone || !email || !address || !city || !postalCode) {
            alert('Please fill in all required fields!');
            return;
        }
        
        if (!selectedPaymentMethod) {
            alert('Please select a payment method!');
            return;
        }
        
        isProcessing = true;
        
        const loadingOverlay = document.createElement('div');
        loadingOverlay.className = 'loading-overlay';
        loadingOverlay.innerHTML = '<div class="loading-spinner mb-4"></div><div class="text-white text-sm tracking-widest uppercase font-bold text-center">Processing Order<br><span class="text-[10px] text-white/40 font-normal normal-case">Please wait a moment...</span></div>';
        document.body.appendChild(loadingOverlay);
        
        const submitBtn = document.getElementById('codOrderBtn');
        if (submitBtn) submitBtn.disabled = true;
        
        const formData = new FormData();
        formData.append('process_order', '1');
        formData.append('payment_method', paymentMethod);
        formData.append('name', name);
        formData.append('phone', phone);
        formData.append('email', email);
        formData.append('address', address);
        formData.append('city', city);
        formData.append('postal_code', postalCode);
        formData.append('notes', document.getElementById('notes')?.value || '');
        
        if (paymentMethod === 'qris' && qrisConfirmed) {
            formData.append('qris_confirmed', '1');
            const fileInput = document.getElementById('paymentProof');
            if (fileInput && fileInput.files && fileInput.files.length > 0) {
                formData.append('payment_proof', fileInput.files[0]);
            }
        }
        
        try {
            const response = await fetch('checkout.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                alert('Failed: ' + data.message);
                loadingOverlay.remove();
                isProcessing = false;
                if (submitBtn) submitBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Connection error, please try again');
            loadingOverlay.remove();
            isProcessing = false;
            if (submitBtn) submitBtn.disabled = false;
        }
    }
    
    // ============================================
    // APPLY COUPON
    // ============================================
    async function applyCoupon() {
        const couponCode = document.getElementById('couponCode').value.trim();
        if (!couponCode) {
            alert('Please enter a coupon code!');
            return;
        }
        
        const applyBtn = event.currentTarget;
        const originalHtml = applyBtn.innerHTML;
        applyBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
        applyBtn.disabled = true;
        
        try {
            const formData = new FormData();
            formData.append('apply_coupon', '1');
            formData.append('coupon_code', couponCode);
            
            const response = await fetch('checkout.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                document.body.style.opacity = '0';
                document.body.style.transition = 'opacity 0.4s ease';
                setTimeout(() => window.location.reload(), 400);
            } else {
                alert(data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Connection error, please try again');
        } finally {
            applyBtn.innerHTML = originalHtml;
            applyBtn.disabled = false;
        }
    }
</script>

<?php include 'component/footer.php'; ?>
</body>
</html>