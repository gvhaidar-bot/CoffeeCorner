<?php
// ============================================
// ORDERS PAGE - COFFEE CORNER (CUSTOMER SIDE)
// Halaman daftar pesanan - dengan grouping berdasarkan order_group_id
// DIPERBAIKI: Menampilkan item dengan qty yang benar
// ============================================

// Cek apakah user sudah login
if (!isset($_COOKIE['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'component/conect.php';

$user_id = $_COOKIE['user_id'];

// ============================================
// HAPUS FUNGSI unique_id() KARENA SUDAH ADA DI conect.php
// ============================================

// ============================================
// PROSES SEMBUNYIKAN PESANAN DARI HISTORI CUSTOMER (SOFT DELETE)
// ============================================
if (isset($_GET['hide_order'])) {
    $order_group_id = $_GET['hide_order'];
    
    $check_order = $conn->prepare("SELECT id FROM `orders` WHERE order_group_id = ? AND user_id = ?");
    $check_order->execute([$order_group_id, $user_id]);
    
    if ($check_order->rowCount() > 0) {
        $update = $conn->prepare("UPDATE `orders` SET is_hidden = 1 WHERE order_group_id = ? AND user_id = ?");
        $update->execute([$order_group_id, $user_id]);
        $success_message = "Pesanan disembunyikan dari histori!";
        header('Location: orders.php?hidden=1&message=' . urlencode($success_message));
        exit();
    } else {
        $error_message = "Pesanan tidak ditemukan!";
        header('Location: orders.php?error=1&message=' . urlencode($error_message));
        exit();
    }
}

// ============================================
// PROSES SEMBUNYIKAN SEMUA HISTORI (SOFT DELETE)
// ============================================
if (isset($_GET['hide_all']) && $_GET['hide_all'] == '1') {
    $update = $conn->prepare("
        UPDATE `orders` o 
        LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id 
        SET o.is_hidden = 1 
        WHERE o.user_id = ? AND (
            (pay.payment_method = 'cash' AND o.shipping_status = 'delivered') OR
            (pay.payment_method = 'qris' AND pay.payment_status = 'paid' AND o.shipping_status = 'delivered') OR
            pay.payment_status = 'failed'
        )
    ");
    $update->execute([$user_id]);
    
    header('Location: orders.php?hidden_all=1&message=' . urlencode('Semua histori pesanan disembunyikan!'));
    exit();
}

// ============================================
// PROSES TAMBAH RATING & KOMENTAR
// ============================================
$review_message = '';
$review_error = '';

if (isset($_POST['submit_review'])) {
    $product_id = $_POST['product_id'];
    $order_id = $_POST['order_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);
    
    if ($rating < 1 || $rating > 5) {
        $review_error = "Rating harus antara 1-5 bintang!";
    } elseif (empty($comment)) {
        $review_error = "Komentar tidak boleh kosong!";
    } else {
        $check_review = $conn->prepare("SELECT id FROM `reviews` WHERE user_id = ? AND product_id = ? AND order_id = ?");
        $check_review->execute([$user_id, $product_id, $order_id]);
        
        if ($check_review->rowCount() > 0) {
            $review_error = "Anda sudah memberikan review untuk produk ini!";
        } else {
            $review_id = unique_id(); // Fungsi dari conect.php
            $insert_review = $conn->prepare("
                INSERT INTO `reviews` (id, product_id, user_id, order_id, rating, comment, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            
            if ($insert_review->execute([$review_id, $product_id, $user_id, $order_id, $rating, $comment])) {
                $review_message = "Terima kasih! Review Anda telah dikirim dan akan ditampilkan setelah disetujui admin.";
            } else {
                $review_error = "Gagal mengirim review. Silakan coba lagi.";
            }
        }
    }
    
    session_start();
    if ($review_message) {
        $_SESSION['review_success'] = $review_message;
    }
    if ($review_error) {
        $_SESSION['review_error'] = $review_error;
    }
    header('Location: orders.php');
    exit();
}

// Mulai session untuk notifikasi
session_start();

// Ambil pesan dari session
$show_success = false;
$show_error = false;
$success_message = '';
$error_message = '';

if (isset($_GET['hidden']) || isset($_GET['hidden_all'])) {
    $show_success = true;
    $success_message = isset($_GET['message']) ? urldecode($_GET['message']) : 'Pesanan disembunyikan dari histori!';
}

if (isset($_GET['error'])) {
    $show_error = true;
    $error_message = isset($_GET['message']) ? urldecode($_GET['message']) : 'Terjadi kesalahan!';
}

if (isset($_SESSION['review_success'])) {
    $show_success = true;
    $success_message = $_SESSION['review_success'];
    unset($_SESSION['review_success']);
}

if (isset($_SESSION['review_error'])) {
    $show_error = true;
    $error_message = $_SESSION['review_error'];
    unset($_SESSION['review_error']);
}

// ============================================
// AMBIL DATA PESANAN (GROUP BY order_group_id)
// ============================================

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

$query = "SELECT 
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
            o.last_status_update,
            o.coupon_id,
            o.coupon_code,
            o.discount_amount,
            o.total_amount,
            o.subtotal,
            o.is_hidden,
            pay.payment_method,
            pay.payment_status,
            pay.transaction_code,
            pay.payment_date,
            pay.amount as payment_amount
          FROM `orders` o 
          LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id
          WHERE o.user_id = ? AND o.is_hidden = 0 AND o.order_group_id IS NOT NULL";

$params = [$user_id];

if ($status_filter != 'all') {
    $query .= " AND pay.payment_status = ?";
    $params[] = $status_filter;
}

$query .= " GROUP BY o.order_group_id
            ORDER BY order_date DESC";

$select_orders = $conn->prepare($query);
$select_orders->execute($params);
$order_groups = $select_orders->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// AMBIL PRODUK UNTUK SETIAP GROUP PESANAN
// DIPERBAIKI: GROUP BY product_id untuk menghindari duplikasi
// ============================================

$orders = [];
$status_history = [];

foreach ($order_groups as $group) {
    // DIPERBAIKI: Menggunakan GROUP BY product_id untuk menggabungkan item yang sama
    $get_products = $conn->prepare("
        SELECT 
            o.product_id,
            MIN(o.id) as order_id,
            MIN(o.price) as price,
            SUM(o.qty) as qty,
            p.name as product_name, 
            p.image as product_image,
            r.id as review_id, 
            r.rating as review_rating, 
            r.comment as review_comment, 
            r.status as review_status
        FROM `orders` o 
        LEFT JOIN `products` p ON o.product_id = p.id 
        LEFT JOIN `reviews` r ON o.id = r.order_id AND o.product_id = r.product_id AND r.user_id = ?
        WHERE o.user_id = ? AND o.order_group_id = ?
        GROUP BY o.product_id, p.name, p.image, r.id, r.rating, r.comment, r.status
        ORDER BY o.product_id
    ");
    $get_products->execute([$user_id, $user_id, $group['order_group_id']]);
    $products = $get_products->fetchAll(PDO::FETCH_ASSOC);
    
    // Ambil status history
    $get_history = $conn->prepare("
        SELECT DISTINCT h.* FROM `order_status_history` h
        JOIN `orders` o ON h.order_id = o.id
        WHERE o.order_group_id = ?
        ORDER BY h.created_at ASC
    ");
    $get_history->execute([$group['order_group_id']]);
    $history = $get_history->fetchAll(PDO::FETCH_ASSOC);
    $status_history[$group['order_group_id']] = $history;
    
    // Hitung total items dari group (dari query yang sudah di-group)
    $total_items = 0;
    $can_review_any = false;
    $reviews_exists = [];
    
    foreach ($products as $product) {
        $total_items += $product['qty'];
        if ($product['review_id']) {
            $reviews_exists[$product['product_id']] = true;
        }
        if ($group['payment_status'] == 'paid' && $group['shipping_status'] == 'delivered') {
            $can_review_any = true;
        }
    }
    
    $group['total_items'] = $total_items;
    $group['products'] = $products;
    $group['can_review'] = $can_review_any;
    $group['reviews_exists'] = $reviews_exists;
    $orders[] = $group;
}

// ============================================
// DATA STATISTIK (HANYA YANG TIDAK DIHIDDEN)
// ============================================

$total_orders = $conn->prepare("SELECT COUNT(DISTINCT order_group_id) FROM `orders` WHERE user_id = ? AND is_hidden = 0");
$total_orders->execute([$user_id]);
$total_orders = $total_orders->fetchColumn();

$pending_orders = $conn->prepare("
    SELECT COUNT(DISTINCT o.order_group_id) FROM `orders` o 
    LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id 
    WHERE o.user_id = ? AND pay.payment_status = 'pending' AND o.is_hidden = 0
");
$pending_orders->execute([$user_id]);
$pending_orders = $pending_orders->fetchColumn();

$completed_orders = $conn->prepare("
    SELECT COUNT(DISTINCT o.order_group_id) FROM `orders` o 
    LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id 
    WHERE o.user_id = ? AND pay.payment_status = 'paid' AND o.shipping_status = 'delivered' AND o.is_hidden = 0
");
$completed_orders->execute([$user_id]);
$completed_orders = $completed_orders->fetchColumn();

$hideable_count = $conn->prepare("
    SELECT COUNT(DISTINCT o.order_group_id) FROM `orders` o 
    LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id 
    WHERE o.user_id = ? AND o.is_hidden = 0 AND (
        (pay.payment_method = 'cash' AND o.shipping_status = 'delivered') OR
        (pay.payment_method = 'qris' AND pay.payment_status = 'paid' AND o.shipping_status = 'delivered') OR
        pay.payment_status = 'failed'
    )
");
$hideable_count->execute([$user_id]);
$hideable_count = $hideable_count->fetchColumn();

include 'component/user_header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | CoffieCorner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        poppins: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        primary: '#3B2A22',
                        gold: '#D4A574',
                        darkbg: '#111111',
                        surface: '#1A1A1A',
                        textMain: '#FAFAFA',
                        accent: '#E8DCCB',
                        success: '#22C55E',
                        warning: '#F59E0B',
                        danger: '#EF4444'
                    }
                }
            }
        }
    </script>
    
    <style>
        body { background-color: #111111; color: #FAFAFA; scroll-behavior: smooth; }
        
        /* Glassmorphism Utilities */
        .glass-card {
            background: rgba(26, 26, 26, 0.6);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .glass-card:hover {
            border-color: rgba(212, 165, 116, 0.3);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
        }

        .animate-on-scroll { opacity: 0; transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1); }
        .animate-on-scroll.fade-up { transform: translateY(40px); }
        .animate-on-scroll.zoom-in { transform: scale(0.97); }
        .animate-on-scroll.animated { opacity: 1; transform: translateY(0) scale(1); }
        
        @keyframes slide-up { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes fade-in { from { opacity: 0; } to { opacity: 1; } }
        
        .animate-slide-up { animation: slide-up 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
        .animate-fade-in { animation: fade-in 0.6s ease-out forwards; }
        
        .rating-star { cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .rating-star.active i { color: #D4A574; text-shadow: 0 0 10px rgba(212, 165, 116, 0.5); }
        .rating-star:hover { transform: scale(1.15) translateY(-2px); }
        
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #111111; }
        ::-webkit-scrollbar-thumb { background: #3B2A22; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #D4A574; }

        /* Timeline Pulse */
        .status-pulse { box-shadow: 0 0 0 0 rgba(212, 165, 116, 0.7); animation: pulse-gold 2s infinite; }
        @keyframes pulse-gold { 0% { box-shadow: 0 0 0 0 rgba(212, 165, 116, 0.7); } 70% { box-shadow: 0 0 0 10px rgba(212, 165, 116, 0); } 100% { box-shadow: 0 0 0 0 rgba(212, 165, 116, 0); } }
    </style>
</head>
<body class="font-sans antialiased bg-darkbg text-textMain min-h-screen flex flex-col">

<main class="flex-grow">
    
    <section class="relative pt-32 pb-24 overflow-hidden border-b border-white/5">
        <div class="absolute inset-0 z-0">
            <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-gold rounded-full blur-[120px] opacity-[0.15] -translate-y-1/2 translate-x-1/3 pointer-events-none"></div>
            <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-primary rounded-full blur-[100px] translate-y-1/2 -translate-x-1/2 opacity-[0.2] pointer-events-none"></div>
        </div>
        
        <div class="container mx-auto px-6 lg:px-12 relative z-10 text-center animate-slide-up">
            <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-6">
                <i class="bx bx-package text-gold text-lg"></i>
                <span class="text-gold text-xs font-semibold tracking-[0.2em] uppercase">Order Journey</span>
            </div>
            <h1 class="text-4xl md:text-5xl lg:text-6xl font-poppins font-bold text-white mb-6 tracking-tight">
                My <span class="italic text-transparent bg-clip-text bg-gradient-to-r from-gold to-[#E8DCCB] font-medium">Orders</span>
            </h1>
            <p class="text-accent font-light text-base md:text-lg max-w-lg mx-auto opacity-80 leading-relaxed">
                Lacak pesanan Anda secara real-time dan nikmati pengalaman kopi premium terbaik bersama CoffieCorner.
            </p>
        </div>
    </section>
    
    <section class="relative z-20 -mt-10 pb-12">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <?php 
                $stats = [
                    ['icon' => 'bx-layer', 'label' => 'Total Orders', 'value' => $total_orders, 'glow' => 'hover:border-white/30'],
                    ['icon' => 'bx-loader-circle', 'label' => 'Processing', 'value' => $pending_orders, 'glow' => 'hover:border-gold/50'],
                    ['icon' => 'bx-check-shield', 'label' => 'Completed', 'value' => $completed_orders, 'glow' => 'hover:border-success/50'],
                    ['icon' => 'bx-history', 'label' => 'History/Cancelled', 'value' => $hideable_count, 'glow' => 'hover:border-danger/50']
                ];
                foreach($stats as $index => $stat): ?>
                <div class="glass-card rounded-2xl p-6 transition-all duration-500 hover:-translate-y-2 animate-on-scroll fade-up flex flex-col items-center sm:items-start text-center sm:text-left <?= $stat['glow']; ?>" style="animation-delay: <?= $index * 0.1 ?>s">
                    <div class="w-12 h-12 rounded-full bg-surface border border-white/10 flex items-center justify-center mb-4 text-gold">
                        <i class="bx <?= $stat['icon']; ?> text-2xl drop-shadow-md"></i>
                    </div>
                    <div>
                        <p class="text-sectext text-[10px] tracking-widest uppercase font-semibold mb-1"><?= $stat['label']; ?></p>
                        <p class="text-3xl font-poppins font-bold text-white"><?= $stat['value']; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <?php if ($show_success && $success_message): ?>
    <div class="container mx-auto px-6 lg:px-12 mb-6">
        <div class="bg-success/10 border border-success/20 text-success px-6 py-4 rounded-xl flex items-center justify-between shadow-lg backdrop-blur-md animate-fade-in">
            <div class="flex items-center gap-3">
                <i class="bx bx-check-circle text-2xl"></i>
                <span class="font-medium text-sm"><?= htmlspecialchars($success_message); ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-success/70 hover:text-success transition-colors">
                <i class="bx bx-x text-xl"></i>
            </button>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if ($show_error && $error_message): ?>
    <div class="container mx-auto px-6 lg:px-12 mb-6">
        <div class="bg-danger/10 border border-danger/20 text-danger px-6 py-4 rounded-xl flex items-center justify-between shadow-lg backdrop-blur-md animate-fade-in">
            <div class="flex items-center gap-3">
                <i class="bx bx-error-circle text-2xl"></i>
                <span class="font-medium text-sm"><?= htmlspecialchars($error_message); ?></span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-danger/70 hover:text-danger transition-colors">
                <i class="bx bx-x text-xl"></i>
            </button>
        </div>
    </div>
    <?php endif; ?>
    
    <section class="py-4 bg-surface/80 backdrop-blur-xl border-y border-white/5 sticky top-[72px] z-40 transition-all duration-300">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="flex flex-wrap justify-between items-center gap-4">
                <div class="flex flex-wrap gap-2">
                    <?php 
                    $filters = [
                        ['slug' => 'all', 'name' => 'All Orders', 'icon' => 'bx-grid-alt'],
                        ['slug' => 'pending', 'name' => 'Processing', 'icon' => 'bx-loader-circle'],
                        ['slug' => 'paid', 'name' => 'Completed', 'icon' => 'bx-check-double']
                    ];
                    foreach($filters as $filter):
                        $is_active = $status_filter == $filter['slug'];
                    ?>
                    <a href="?status=<?= $filter['slug']; ?>" 
                       class="flex items-center gap-2 px-6 py-2.5 rounded-full text-xs font-semibold uppercase tracking-widest transition-all duration-300 border <?= $is_active ? 'bg-gold text-primary border-gold shadow-[0_0_15px_rgba(212,165,116,0.4)]' : 'bg-transparent text-sectext border-white/10 hover:bg-white/5 hover:text-gold hover:border-gold/30'; ?>">
                        <i class="bx <?= $filter['icon']; ?> text-sm"></i>
                        <span><?= $filter['name']; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($hideable_count > 0): ?>
                <button onclick="hideAllHistory()" 
                        class="flex items-center gap-2 px-6 py-2.5 glass-card text-danger hover:bg-danger/10 hover:border-danger/50 rounded-full text-xs font-semibold uppercase tracking-widest transition-all duration-300">
                    <i class="bx bx-trash"></i>
                    Clear History (<?= $hideable_count ?>)
                </button>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <section class="py-16">
        <div class="container mx-auto px-6 lg:px-12">
            
            <?php if (count($orders) > 0): ?>
            <div class="space-y-8 max-w-5xl mx-auto">
                <?php foreach($orders as $index => $order): 
                    $payment_method = $order['payment_method'] ?? 'cash';
                    $payment_status = $order['payment_status'];
                    $shipping_status = $order['shipping_status'] ?? 'pending';
                    $is_cod = ($payment_method == 'cash');
                    $total_group_price = $order['total_amount'] ?? $order['subtotal'] ?? 0;
                    
                    $can_hide = false;
                    if ($is_cod) {
                        if ($shipping_status == 'delivered') $can_hide = true;
                    } else {
                        if ($payment_status == 'paid' && $shipping_status == 'delivered') $can_hide = true;
                        elseif ($payment_status == 'failed') $can_hide = true;
                    }
                    
                    // LUXURY STATUS DESIGN
                    if ($is_cod) {
                        if ($shipping_status == 'delivered') {
                            $status_text_display = 'Completed';
                            $status_class_display = 'bg-success/10 text-success border-success/30';
                            $status_icon_display = 'bx-check-shield';
                        } elseif ($shipping_status == 'shipping') {
                            $status_text_display = 'Delivering';
                            $status_class_display = 'bg-gold/10 text-gold border-gold/30';
                            $status_icon_display = 'bx-cycling';
                        } elseif ($shipping_status == 'processing') {
                            $status_text_display = 'Preparing Coffee';
                            $status_class_display = 'bg-warning/10 text-warning border-warning/30';
                            $status_icon_display = 'bx-coffee-togo';
                        } else {
                            $status_text_display = 'Awaiting Confirmation';
                            $status_class_display = 'bg-white/5 text-sectext border-white/10';
                            $status_icon_display = 'bx-time-five';
                        }
                    } else {
                        if ($payment_status == 'paid') {
                            if ($shipping_status == 'delivered') {
                                $status_text_display = 'Completed';
                                $status_class_display = 'bg-success/10 text-success border-success/30';
                                $status_icon_display = 'bx-check-double';
                            } elseif ($shipping_status == 'shipping') {
                                $status_text_display = 'Delivering';
                                $status_class_display = 'bg-gold/10 text-gold border-gold/30';
                                $status_icon_display = 'bx-cycling';
                            } elseif ($shipping_status == 'processing') {
                                $status_text_display = 'Preparing Coffee';
                                $status_class_display = 'bg-warning/10 text-warning border-warning/30';
                                $status_icon_display = 'bx-coffee-togo';
                            } else {
                                $status_text_display = 'Order Received';
                                $status_class_display = 'bg-success/10 text-success border-success/30';
                                $status_icon_display = 'bx-wallet';
                            }
                        } elseif ($payment_status == 'failed') {
                            $status_text_display = 'Cancelled';
                            $status_class_display = 'bg-danger/10 text-danger border-danger/30';
                            $status_icon_display = 'bx-x-circle';
                        } else {
                            $status_text_display = 'Awaiting Payment';
                            $status_class_display = 'bg-white/5 text-sectext border-white/10';
                            $status_icon_display = 'bx-qr-scan';
                        }
                    }
                ?>
                <div class="glass-card rounded-[2rem] overflow-hidden transition-all duration-500 animate-on-scroll fade-up flex flex-col" style="animation-delay: <?= $index * 0.1; ?>s">
                    
                    <div class="bg-surface/50 px-6 sm:px-8 py-5 flex flex-wrap justify-between items-center gap-4 border-b border-white/5">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-full bg-darkbg border border-white/10 flex items-center justify-center shrink-0 shadow-inner">
                                <i class="bx bx-receipt text-gold text-2xl"></i>
                            </div>
                            <div>
                                <p class="text-sectext text-[10px] font-semibold tracking-[0.2em] uppercase mb-1">Order ID</p>
                                <p class="text-white font-mono font-medium text-base tracking-wide">#<?= substr($order['order_group_id'], 0, 10); ?></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-sectext text-sm hidden sm:inline-flex items-center gap-2">
                                <i class="bx bx-calendar-alt text-gold"></i>
                                <?= date('d M Y, H:i', strtotime($order['order_date'])); ?>
                            </span>
                            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest border <?= $status_class_display; ?>">
                                <i class="bx <?= $status_icon_display; ?> text-sm"></i>
                                <?= $status_text_display; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="p-6 sm:p-8">
                        <div class="space-y-6 mb-8">
                            <?php foreach($order['products'] as $product): ?>
                            <div class="group flex flex-col sm:flex-row gap-6 pb-6 border-b border-white/5 last:border-0 last:pb-0">
                                <div class="flex-shrink-0 mx-auto sm:mx-0">
                                    <div class="w-24 h-24 rounded-2xl overflow-hidden bg-darkbg border border-white/10 relative">
                                        <img src="uploaded_files/<?= htmlspecialchars($product['product_image'] ?? 'default.png'); ?>" 
                                             alt="<?= htmlspecialchars($product['product_name']); ?>"
                                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-in-out opacity-80 group-hover:opacity-100"
                                             onerror="this.src='https://placehold.co/400x400/111111/D4A574?text=Coffee'">
                                    </div>
                                </div>
                                
                                <div class="flex-1 flex flex-col justify-center">
                                    <div class="flex justify-between items-start mb-2">
                                        <h3 class="font-poppins font-semibold text-white text-lg group-hover:text-gold transition-colors">
                                            <?= htmlspecialchars($product['product_name'] ?? 'Produk tidak tersedia'); ?>
                                        </h3>
                                        <span class="text-white font-medium whitespace-nowrap">
                                            Rp <?= number_format($product['price'] * $product['qty'], 0, ',', '.'); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-sectext font-light mt-2">
                                        <div class="flex items-center gap-2">
                                            <i class="bx bx-purchase-tag-alt text-gold/70"></i>
                                            <span>Rp <?= number_format($product['price'], 0, ',', '.'); ?> / item</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <i class="bx bx-layer text-gold/70"></i>
                                            <span>Qty: <?= $product['qty']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="flex justify-end pt-6 border-t border-white/5">
                            <div class="text-right">
                                <p class="text-sectext text-xs uppercase tracking-widest mb-1">Total Payment</p>
                                <p class="text-3xl font-poppins font-bold text-gold">
                                    Rp <?= number_format($total_group_price, 0, ',', '.'); ?>
                                </p>
                                <?php if ($order['discount_amount'] > 0): ?>
                                <p class="text-success text-xs mt-1">Discount: -Rp <?= number_format($order['discount_amount'], 0, ',', '.'); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="pt-8 mt-6 border-t border-white/5">
                            <div class="relative max-w-3xl mx-auto">
                                <div class="flex items-center justify-between mb-4 relative z-10">
                                    <?php
                                    if ($is_cod) {
                                        $steps = [
                                            'pending' => ['label' => 'Order Received', 'icon' => 'bx-receipt'],
                                            'processing' => ['label' => 'Preparing Coffee', 'icon' => 'bx-coffee-togo'],
                                            'shipping' => ['label' => 'Out for Delivery', 'icon' => 'bx-package'],
                                            'delivered' => ['label' => 'Completed', 'icon' => 'bx-check-shield']
                                        ];
                                        $current_step = 'pending';
                                        if ($shipping_status == 'processing') $current_step = 'processing';
                                        elseif ($shipping_status == 'shipping') $current_step = 'shipping';
                                        elseif ($shipping_status == 'delivered') $current_step = 'delivered';
                                    } else {
                                        $steps = [
                                            'paid' => ['label' => 'Payment Confirmed', 'icon' => 'bx-wallet'],
                                            'processing' => ['label' => 'Preparing Coffee', 'icon' => 'bx-coffee-togo'],
                                            'shipping' => ['label' => 'Out for Delivery', 'icon' => 'bx-package'],
                                            'delivered' => ['label' => 'Completed', 'icon' => 'bx-check-shield']
                                        ];
                                        $current_step = 'paid';
                                        if ($payment_status == 'paid') {
                                            if ($shipping_status == 'processing') $current_step = 'processing';
                                            elseif ($shipping_status == 'shipping') $current_step = 'shipping';
                                            elseif ($shipping_status == 'delivered') $current_step = 'delivered';
                                        }
                                    }
                                    
                                    // Handle Failed Status visually in timeline
                                    if($payment_status == 'failed') {
                                        $steps = [
                                            'failed' => ['label' => 'Order Cancelled', 'icon' => 'bx-x-circle']
                                        ];
                                        $current_step = 'failed';
                                    }
                                    
                                    $step_index = 0;
                                    $total_steps = count($steps);
                                    $found_current = false;
                                    
                                    foreach($steps as $key => $step):
                                        $is_completed = false;
                                        $is_current = false;
                                        
                                        if (!$found_current) {
                                            if ($key == $current_step) {
                                                $is_completed = true;
                                                $is_current = true;
                                                $found_current = true;
                                            } else {
                                                $is_completed = true;
                                            }
                                        }
                                        
                                        $step_index++;
                                        $is_last = ($step_index == $total_steps);
                                        
                                        // Colors logic
                                        $bg_color = $is_completed ? 'bg-gold' : 'bg-surface';
                                        $border_color = $is_completed ? 'border-gold' : 'border-white/10';
                                        $icon_color = $is_completed ? 'text-primary' : 'text-sectext';
                                        if($payment_status == 'failed') {
                                            $bg_color = 'bg-danger'; $border_color = 'border-danger'; $icon_color = 'text-white';
                                        }
                                    ?>
                                    <div class="flex-1 text-center relative group">
                                        <?php if (!$is_last && $payment_status != 'failed'): ?>
                                        <div class="absolute top-6 left-1/2 w-full h-[2px] <?= $is_completed && !$is_current ? 'bg-gold' : 'bg-white/10'; ?> transition-colors duration-500 -z-10"></div>
                                        <?php endif; ?>
                                        
                                        <div class="relative z-10 inline-block px-2">
                                            <div class="w-12 h-12 mx-auto rounded-full flex items-center justify-center border-2 transition-all duration-500 <?= $border_color ?> <?= $bg_color ?> <?= $icon_color ?> <?= $is_current ? 'status-pulse scale-110 shadow-lg' : ''; ?>">
                                                <i class="bx <?= $step['icon']; ?> text-xl"></i>
                                            </div>
                                            <p class="text-[9px] font-bold uppercase tracking-widest mt-4 transition-colors duration-300 <?= $is_completed ? 'text-white' : 'text-sectext'; ?>">
                                                <?= $step['label']; ?>
                                            </p>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <?php if($payment_status != 'failed' && $shipping_status != 'delivered'): ?>
                                <div class="text-center mt-6 mb-2">
                                    <div class="inline-flex items-center gap-2 bg-surface border border-white/5 px-4 py-2 rounded-full text-xs font-light text-accent">
                                        <i class="bx bx-time-five animate-spin-slow"></i>
                                        Estimated Ready: <span class="font-medium text-gold">15 - 20 Mins</span>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <div class="text-center mt-6">
                                    <button type="button" onclick="document.getElementById('history-<?= $order['order_group_id']; ?>').classList.toggle('hidden')" class="text-gold hover:text-white text-xs font-semibold uppercase tracking-widest flex items-center justify-center gap-2 mx-auto transition-colors focus:outline-none">
                                        <span>Show Tracking Details</span>
                                        <i class="bx bx-chevron-down text-lg"></i>
                                    </button>
                                </div>

                                <div id="history-<?= $order['order_group_id']; ?>" class="hidden mt-6 pt-6 border-t border-white/5 space-y-5 max-w-lg mx-auto">
                                    <?php if (count($status_history[$order['order_group_id']] ?? []) > 0): ?>
                                        <?php foreach($status_history[$order['order_group_id']] as $hist):
                                            $hist_label = ''; $hist_icon = ''; $hist_color = '';
                                            switch($hist['status']) {
                                                case 'pending': $hist_label = 'Order Received'; $hist_icon = 'bx-receipt'; $hist_color = 'text-sectext'; break;
                                                case 'paid': $hist_label = 'Payment Verified'; $hist_icon = 'bx-check-shield'; $hist_color = 'text-gold'; break;
                                                case 'processing': $hist_label = 'Preparing Coffee'; $hist_icon = 'bx-coffee'; $hist_color = 'text-warning'; break;
                                                case 'shipping': $hist_label = 'Out for Delivery'; $hist_icon = 'bx-package'; $hist_color = 'text-gold'; break;
                                                case 'delivered': $hist_label = 'Order Completed'; $hist_icon = 'bx-check-double'; $hist_color = 'text-success'; break;
                                                case 'failed': $hist_label = 'Payment Failed'; $hist_icon = 'bx-x-circle'; $hist_color = 'text-danger'; break;
                                                default: $hist_label = ucfirst($hist['status']); $hist_icon = 'bx-circle'; $hist_color = 'text-sectext';
                                            }
                                        ?>
                                        <div class="flex items-start gap-4">
                                            <div class="w-10 h-10 rounded-full bg-surface border border-white/5 flex items-center justify-center shrink-0 mt-0.5">
                                                <i class="bx <?= $hist_icon; ?> <?= $hist_color; ?> text-lg"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium text-white"><?= $hist_label; ?></p>
                                                <p class="text-xs text-sectext mt-1 font-mono"><?= date('d M Y, H:i', strtotime($hist['created_at'])); ?></p>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="flex items-start gap-4">
                                            <div class="w-10 h-10 rounded-full bg-surface border border-white/5 flex items-center justify-center shrink-0 mt-0.5">
                                                <i class="bx bx-receipt text-sectext text-lg"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium text-white">Order Received</p>
                                                <p class="text-xs text-sectext mt-1 font-mono"><?= date('d M Y, H:i', strtotime($order['order_date'])); ?></p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-8 pt-8 border-t border-white/5">
                            <?php 
                            $has_any_review = false;
                            foreach($order['products'] as $product):
                                $can_review_product = ($order['payment_status'] == 'paid' && $order['shipping_status'] == 'delivered' && !$product['review_id']);
                                $has_review = ($product['review_id']);
                                if ($has_review) $has_any_review = true;
                            ?>
                                <?php if ($can_review_product || $has_review): ?>
                                <div class="mb-6 last:mb-0">
                                    <?php if ($has_review): ?>
                                        <div class="bg-surface/60 rounded-2xl p-6 border border-white/5 relative">
                                            <div class="absolute top-4 right-4 text-[10px] font-bold uppercase tracking-widest text-success border border-success/30 bg-success/10 px-3 py-1 rounded-full flex items-center gap-1">
                                                <i class="bx bx-badge-check text-sm"></i> Verified
                                            </div>
                                            <div class="flex items-center gap-4 mb-4">
                                                <img src="uploaded_files/<?= htmlspecialchars($product['product_image'] ?? 'default.png'); ?>" 
                                                     class="w-12 h-12 rounded-xl object-cover border border-white/10"
                                                     onerror="this.src='https://placehold.co/400x400/111111/D4A574?text=Coffee'">
                                                <div>
                                                    <span class="font-poppins font-medium text-white text-base">
                                                        <?= htmlspecialchars($product['product_name']); ?>
                                                    </span>
                                                    <div class="flex gap-1 mt-1">
                                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                                            <i class="bx <?= $i <= $product['review_rating'] ? 'bxs-star text-gold' : 'bx-star text-sectext'; ?> text-sm"></i>
                                                        <?php endfor; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <p class="text-accent font-light italic leading-relaxed text-sm bg-darkbg/50 p-4 rounded-xl">"<?= htmlspecialchars($product['review_comment']); ?>"</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="glass-card border-gold/20 rounded-2xl p-6 relative overflow-hidden">
                                            <div class="absolute top-0 right-0 w-32 h-32 bg-gold/5 rounded-bl-full -z-0 pointer-events-none"></div>
                                            <div class="relative z-10">
                                                <div class="flex items-center gap-4 mb-5">
                                                    <img src="uploaded_files/<?= htmlspecialchars($product['product_image'] ?? 'default.png'); ?>" 
                                                         class="w-12 h-12 rounded-xl object-cover border border-white/10"
                                                         onerror="this.src='https://placehold.co/400x400/111111/D4A574?text=Coffee'">
                                                    <div>
                                                        <h4 class="text-xs font-bold uppercase tracking-widest text-gold mb-1">Share Experience</h4>
                                                        <span class="font-poppins font-medium text-white text-sm">
                                                            <?= htmlspecialchars($product['product_name']); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                
                                                <form action="" method="post" class="space-y-4">
                                                    <input type="hidden" name="product_id" value="<?= $product['product_id']; ?>">
                                                    <input type="hidden" name="order_id" value="<?= $product['order_id']; ?>">
                                                    
                                                    <div class="flex flex-col sm:flex-row gap-5">
                                                        <div class="sm:w-1/3">
                                                            <label class="block text-[10px] font-bold tracking-widest uppercase text-sectext mb-2">Rating</label>
                                                            <div class="flex gap-1 rating-stars bg-darkbg p-3 rounded-xl border border-white/5 inline-flex shadow-inner" data-product-id="<?= $product['product_id']; ?>">
                                                                <?php for($i = 1; $i <= 5; $i++): ?>
                                                                <button type="button" class="rating-star text-2xl text-sectext transition-colors focus:outline-none" data-value="<?= $i; ?>" data-product="<?= $product['product_id']; ?>">
                                                                    <i class="bx bx-star"></i>
                                                                </button>
                                                                <?php endfor; ?>
                                                            </div>
                                                            <input type="hidden" name="rating" id="rating_value_<?= $product['product_id']; ?>" required>
                                                        </div>
                                                        
                                                        <div class="sm:w-2/3">
                                                            <label class="block text-[10px] font-bold tracking-widest uppercase text-sectext mb-2">Your Review</label>
                                                            <textarea name="comment" rows="2" class="w-full px-4 py-3 bg-darkbg border border-white/5 rounded-xl focus:outline-none focus:border-gold/50 text-sm resize-none transition-colors font-light text-white placeholder-sectext/50 shadow-inner" placeholder="How was your coffee?" required></textarea>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="flex justify-end pt-2">
                                                        <button type="submit" name="submit_review" class="bg-gold hover:bg-cream text-primary font-poppins font-semibold uppercase tracking-widest text-xs px-8 py-3 rounded-full transition-all duration-300 shadow-[0_5px_15px_rgba(212,165,116,0.2)] hover:shadow-[0_5px_15px_rgba(250,250,250,0.3)]">
                                                            Submit Review
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            
                            <?php if (!$has_any_review && ($order['payment_status'] == 'paid' && $order['shipping_status'] == 'delivered')): ?>
                            <p class="text-center text-sectext font-light text-sm py-2">
                                <i class="bx bx-coffee-togo mr-2 text-gold"></i> Enjoyed your coffee? Don't forget to review!
                            </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex flex-wrap items-center justify-between gap-4 pt-8 mt-4 border-t border-white/5">
                            <div class="flex gap-3 w-full sm:w-auto">
                                <button onclick="showOrderDetail('<?= $order['order_group_id']; ?>')" 
                                        class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-6 py-3 bg-transparent border border-white/20 text-white rounded-full hover:bg-white/5 hover:border-gold hover:text-gold transition-all duration-300 text-xs font-semibold uppercase tracking-widest">
                                    <i class="bx bx-list-ul text-lg"></i>
                                    View Details
                                </button>
                                <a href="add_group_to_cart.php?group_id=<?= $order['order_group_id']; ?>" 
                                   class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-6 py-3 bg-surface border border-gold/50 text-gold rounded-full hover:bg-gold hover:text-primary transition-all duration-300 text-xs font-semibold uppercase tracking-widest shadow-[0_0_15px_rgba(212,165,116,0.1)]">
                                    <i class="bx bx-refresh text-lg"></i>
                                    Reorder (<?= $order['total_items']; ?>)
                                </a>
                            </div>
                            
                            <?php if ($can_hide): ?>
                            <button onclick="hideOrder('<?= $order['order_group_id']; ?>', '<?= addslashes($order['total_items']); ?> item')" 
                                    class="w-full sm:w-auto flex items-center justify-center gap-2 px-4 py-3 text-sectext hover:text-danger transition-colors duration-300 text-xs font-semibold uppercase tracking-widest">
                                <i class="bx bx-hide text-lg"></i>
                                Hide Order
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php else: ?>
            <div class="text-center py-24 max-w-2xl mx-auto glass-card rounded-[3rem] border border-white/5 shadow-2xl animate-on-scroll fade-up px-6 md:px-12 relative overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-t from-gold/5 to-transparent pointer-events-none"></div>
                <div class="w-28 h-28 mx-auto bg-darkbg rounded-full flex items-center justify-center mb-8 border border-white/10 shadow-inner">
                    <i class="bx bx-coffee text-5xl text-gold opacity-50"></i>
                </div>
                <h3 class="text-3xl font-poppins font-semibold text-white mb-4">No Orders Found</h3>
                <p class="text-sectext mb-10 font-light leading-relaxed max-w-md mx-auto">
                    You haven't placed any orders yet. Explore our artisan menu and find your perfect brew today.
                </p>
                <a href="menu.php" 
                   class="inline-flex items-center gap-3 bg-gold hover:bg-cream text-primary font-poppins font-semibold uppercase tracking-widest text-sm px-10 py-4 rounded-full transition-all duration-300 shadow-[0_10px_30px_rgba(212,165,116,0.2)] hover:-translate-y-1">
                    Explore Menu
                    <i class="bx bx-right-arrow-alt text-xl"></i>
                </a>
            </div>
            <?php endif; ?>
            
        </div>
    </section>
    
</main>

<div id="orderModal" class="fixed inset-0 bg-black/80 backdrop-blur-md z-[100] hidden items-center justify-center p-4 sm:p-6 transition-opacity duration-300 opacity-0">
    <div class="bg-darkbg rounded-[2rem] max-w-3xl w-full max-h-[90vh] overflow-hidden flex flex-col shadow-[0_30px_60px_rgba(0,0,0,0.8)] border border-white/10 transform scale-95 transition-transform duration-300" id="modalContainer">
        
        <div class="px-8 py-6 bg-surface border-b border-white/5 flex justify-between items-center shrink-0">
            <div>
                <p class="text-[10px] font-bold tracking-widest uppercase text-gold mb-1">Receipt / Invoice</p>
                <h3 class="text-2xl font-poppins font-semibold text-white">Order Details</h3>
            </div>
            <button onclick="closeOrderModal()" class="w-10 h-10 rounded-full bg-white/5 hover:bg-danger/20 flex items-center justify-center text-sectext hover:text-danger transition-colors">
                <i class="bx bx-x text-2xl"></i>
            </button>
        </div>
        
        <div class="p-8 overflow-y-auto bg-darkbg flex-1 no-scrollbar" id="modalContent">
        </div>
    </div>
</div>

<script>
    // Scroll Reveal Setup
    function checkScroll() {
        const elements = document.querySelectorAll('.animate-on-scroll');
        elements.forEach(element => {
            const elementTop = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            if (elementTop < windowHeight - 100) {
                element.classList.add('animated');
            }
        });
    }
    
    window.addEventListener('load', checkScroll);
    window.addEventListener('scroll', checkScroll);
    
    // Hide Order (Premium SweetAlert styling)
    function hideOrder(orderGroupId, itemCount) {
        Swal.fire({
            title: '<span class="font-poppins font-bold text-2xl text-white">Hide Order?</span>',
            html: `<p class="text-sectext text-sm font-light mt-2">Anda akan menyembunyikan pesanan dengan <strong>${itemCount}</strong> dari tampilan. Data ini tetap aman di sistem kami.</p>`,
            icon: 'question',
            iconColor: '#D4A574',
            showCancelButton: true,
            confirmButtonColor: '#D4A574',
            cancelButtonColor: '#1A1A1A',
            confirmButtonText: '<span class="text-primary font-semibold">Sembunyikan</span>',
            cancelButtonText: '<span class="text-white">Batal</span>',
            background: '#111111',
            customClass: {
                popup: 'rounded-[2rem] border border-white/10 shadow-[0_20px_50px_rgba(0,0,0,0.5)]',
                confirmButton: 'px-8 py-3 rounded-full text-sm font-poppins tracking-wider uppercase',
                cancelButton: 'px-8 py-3 rounded-full text-sm font-poppins tracking-wider uppercase border border-white/10'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `orders.php?hide_order=${orderGroupId}`;
            }
        });
    }
    
    // Hide All History (Premium SweetAlert styling)
    function hideAllHistory() {
        Swal.fire({
            title: '<span class="font-poppins font-bold text-2xl text-white">Clear History?</span>',
            html: `<p class="text-sectext text-sm font-light mt-2">Semua pesanan yang telah selesai akan disembunyikan dari layar ini untuk menjaga privasi Anda.</p>`,
            icon: 'warning',
            iconColor: '#EF4444',
            showCancelButton: true,
            confirmButtonColor: '#EF4444',
            cancelButtonColor: '#1A1A1A',
            confirmButtonText: '<span class="text-white font-semibold">Clear All</span>',
            cancelButtonText: '<span class="text-white">Cancel</span>',
            background: '#111111',
            customClass: {
                popup: 'rounded-[2rem] border border-white/10 shadow-[0_20px_50px_rgba(0,0,0,0.5)]',
                confirmButton: 'px-8 py-3 rounded-full text-sm font-poppins tracking-wider uppercase',
                cancelButton: 'px-8 py-3 rounded-full text-sm font-poppins tracking-wider uppercase border border-white/10'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'orders.php?hide_all=1';
            }
        });
    }
    
    // Interactive Rating Stars
    document.querySelectorAll('.rating-stars').forEach(container => {
        const stars = container.querySelectorAll('.rating-star');
        const productId = container.dataset.productId;
        const ratingInput = document.getElementById(`rating_value_${productId}`);
        
        stars.forEach((star, index) => {
            star.addEventListener('click', () => {
                const value = parseInt(star.dataset.value);
                if (ratingInput) ratingInput.value = value;
                
                stars.forEach((s, i) => {
                    const icon = s.querySelector('i');
                    if (i < value) {
                        icon.classList.remove('bx-star');
                        icon.classList.add('bxs-star', 'text-gold');
                        s.classList.add('active');
                    } else {
                        icon.classList.remove('bxs-star', 'text-gold');
                        icon.classList.add('bx-star');
                        s.classList.remove('active');
                    }
                });
            });
        });
    });
    
    // Detail Modal AJAX (Modified for Dark Premium Theme)
    async function showOrderDetail(orderGroupId) {
        try {
            const response = await fetch(`ajax_get_order_detail.php?order_group_id=${orderGroupId}`);
            const data = await response.json();
            
            let productsHtml = '';
            let subtotal = 0;
            
            // Group produk berdasarkan product_id untuk detail modal
            const groupedProducts = {};
            data.products.forEach(product => {
                const prodId = product.product_id;
                if (!groupedProducts[prodId]) {
                    groupedProducts[prodId] = {
                        product_name: product.product_name,
                        product_image: product.product_image,
                        price: product.price,
                        qty: 0,
                        total_price: 0
                    };
                }
                groupedProducts[prodId].qty += parseInt(product.qty);
                groupedProducts[prodId].total_price += parseFloat(product.price) * parseInt(product.qty);
                subtotal += parseFloat(product.price) * parseInt(product.qty);
            });
            
            for (const prodId in groupedProducts) {
                const product = groupedProducts[prodId];
                productsHtml += `
                    <div class="flex gap-4 pb-4 border-b border-white/5 last:border-0">
                        <img src="uploaded_files/${product.product_image || 'default.png'}" class="w-16 h-16 rounded-xl object-cover border border-white/10" onerror="this.src='https://placehold.co/400x400/111111/D4A574?text=Coffee'">
                        <div class="flex-1 flex flex-col justify-center">
                            <h4 class="font-poppins font-medium text-white text-lg">${product.product_name}</h4>
                            <div class="flex justify-between items-center text-sm mt-1">
                                <span class="text-sectext font-light">${product.qty}x Rp ${parseInt(product.price).toLocaleString('id-ID')}</span>
                                <span class="font-medium text-gold">Rp ${product.total_price.toLocaleString('id-ID')}</span>
                            </div>
                        </div>
                    </div>
                `;
            }
            
            const finalTotal = data.total_amount || subtotal;
            
            // INJECTED HTML DENGAN TEMA DARK LUXURY
            document.getElementById('modalContent').innerHTML = `
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-surface p-5 rounded-2xl border border-white/5">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-sectext mb-1.5">Date</p>
                            <p class="text-white font-medium text-sm">${new Date(data.order_date).toLocaleDateString('id-ID', {day:'numeric', month:'long', year:'numeric'})}</p>
                        </div>
                        <div class="bg-surface p-5 rounded-2xl border border-white/5">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-sectext mb-1.5">Total Items</p>
                            <p class="text-white font-medium text-sm">${data.total_items} Products</p>
                        </div>
                    </div>
                    
                    <div class="bg-surface rounded-2xl border border-white/5 overflow-hidden">
                        <div class="px-6 py-4 bg-white/5 border-b border-white/5">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gold">Purchase Details</p>
                        </div>
                        <div class="p-6 space-y-4">
                            ${productsHtml}
                        </div>
                        <div class="px-6 py-5 bg-white/5 border-t border-white/5 flex justify-between items-center">
                            <span class="font-semibold text-white uppercase tracking-wider text-xs">Total Payment</span>
                            <span class="text-gold font-poppins font-bold text-xl">Rp ${finalTotal.toLocaleString('id-ID')}</span>
                        </div>
                    </div>
                    
                    <div class="bg-surface rounded-2xl border border-white/5 overflow-hidden">
                        <div class="px-6 py-4 bg-white/5 border-b border-white/5">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gold">Delivery Destination</p>
                        </div>
                        <div class="p-6">
                            <div class="flex items-start gap-4">
                                <i class="bx bx-map text-gold text-2xl"></i>
                                <p class="text-sectext text-sm font-light leading-relaxed">${data.address}</p>
                            </div>
                            <div class="flex items-center gap-4 mt-4 pt-4 border-t border-white/5">
                                <i class="bx bx-user text-gold text-2xl"></i>
                                <p class="text-white text-sm font-medium">${data.name} <span class="text-sectext font-light ml-2">| ${data.number}</span></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-surface rounded-2xl border border-white/5 overflow-hidden">
                        <div class="px-6 py-4 bg-white/5 border-b border-white/5">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-gold">Payment Method</p>
                        </div>
                        <div class="p-6">
                            <div class="flex items-center gap-4">
                                <i class="bx bx-credit-card text-gold text-2xl"></i>
                                <p class="text-white text-sm font-medium">${data.payment_method == 'cash' ? 'Cash on Delivery (COD)' : 'QRIS Digital Payment'}</p>
                            </div>
                            ${data.coupon_code ? `
                            <div class="flex items-center gap-4 mt-4 pt-4 border-t border-white/5">
                                <i class="bx bx-tag text-success text-2xl"></i>
                                <p class="text-white text-sm">Promo: <span class="font-mono bg-white/10 px-2 py-0.5 rounded text-success">${data.coupon_code}</span> <span class="text-sectext font-light ml-2">(-Rp ${parseInt(data.discount_amount || 0).toLocaleString('id-ID')})</span></p>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                </div>
            `;
            
            const modal = document.getElementById('orderModal');
            const container = document.getElementById('modalContainer');
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                container.classList.remove('scale-95', 'translate-y-4');
            }, 10);
            
        } catch (error) {
            console.error('Error:', error);
            Swal.fire({
                title: 'Error',
                text: 'Gagal memuat detail pesanan',
                icon: 'error',
                background: '#111111',
                color: '#FAFAFA'
            });
        }
    }
    
    function closeOrderModal() {
        const modal = document.getElementById('orderModal');
        const container = document.getElementById('modalContainer');
        
        modal.classList.add('opacity-0');
        container.classList.add('scale-95', 'translate-y-4');
        
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }, 300);
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('orderModal');
        if (event.target === modal) {
            closeOrderModal();
        }
    }
</script>

<?php include 'component/footer.php'; ?>