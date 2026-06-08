<?php
// ============================================
// ADMIN ORDER MANAGEMENT - COFFEE CORNER
// Menggabungkan pesanan berdasarkan order_group_id
// DIPERBAIKI TOTAL: Quantity produk dihitung dengan benar (tanpa duplikasi)
// ============================================

include '../component/conect.php';
session_start();

// Cek login seller
if (isset($_COOKIE["seller_id"])) {
    $seller_id = $_COOKIE['seller_id'];
} else {
    header('location: login.php');
    exit();
}

// Ambil data profil seller
$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

// ============================================
// PROSES UPDATE STATUS (UNTUK GROUP)
// ============================================
if (isset($_POST['update_order_status'])) {
    $order_group_id = $_POST['order_group_id'];
    $payment_status = $_POST['payment_status'] ?? null;
    $shipping_status = $_POST['shipping_status'] ?? null;
    $payment_method = $_POST['payment_method'] ?? null;
    
    // Update status di tabel payments untuk semua pesanan dalam group
    if ($payment_status !== null) {
        $update_payment = $conn->prepare("UPDATE `payments` SET payment_status = ? WHERE order_group_id = ?");
        $update_payment->execute([$payment_status, $order_group_id]);
        
        // Tambah ke history status untuk semua order dalam group
        $get_orders = $conn->prepare("SELECT id FROM `orders` WHERE order_group_id = ?");
        $get_orders->execute([$order_group_id]);
        while ($order = $get_orders->fetch(PDO::FETCH_ASSOC)) {
            $history_id = unique_id();
            $insert_history = $conn->prepare("INSERT INTO `order_status_history` (id, order_id, status, created_at) VALUES (?, ?, ?, NOW())");
            $insert_history->execute([$history_id, $order['id'], $payment_status]);
        }
        
        $_SESSION['success_msg'] = "Status pembayaran berhasil diubah!";
    }
    
    // Update status pengiriman di tabel orders untuk semua pesanan dalam group
    if ($shipping_status !== null) {
        $update_shipping = $conn->prepare("UPDATE `orders` SET shipping_status = ? WHERE order_group_id = ? AND seller_id = ?");
        $update_shipping->execute([$shipping_status, $order_group_id, $seller_id]);
        
        // Untuk COD, jika status pengiriman 'delivered', otomatis update payment_status menjadi 'paid'
        if ($payment_method == 'cash' && $shipping_status == 'delivered') {
            $update_payment_cod = $conn->prepare("UPDATE `payments` SET payment_status = 'paid' WHERE order_group_id = ?");
            $update_payment_cod->execute([$order_group_id]);
            
            $get_orders = $conn->prepare("SELECT id FROM `orders` WHERE order_group_id = ?");
            $get_orders->execute([$order_group_id]);
            while ($order = $get_orders->fetch(PDO::FETCH_ASSOC)) {
                $check_history = $conn->prepare("SELECT id FROM order_status_history WHERE order_id = ? AND status = 'paid'");
                $check_history->execute([$order['id']]);
                if ($check_history->rowCount() == 0) {
                    $history_id = unique_id();
                    $insert_history = $conn->prepare("INSERT INTO `order_status_history` (id, order_id, status, created_at) VALUES (?, ?, 'paid', NOW())");
                    $insert_history->execute([$history_id, $order['id']]);
                }
            }
        }
        
        // Tambah ke history status untuk pengiriman
        $get_orders = $conn->prepare("SELECT id FROM `orders` WHERE order_group_id = ?");
        $get_orders->execute([$order_group_id]);
        while ($order = $get_orders->fetch(PDO::FETCH_ASSOC)) {
            $history_id = unique_id();
            $insert_history = $conn->prepare("INSERT INTO `order_status_history` (id, order_id, status, created_at) VALUES (?, ?, ?, NOW())");
            $insert_history->execute([$history_id, $order['id'], $shipping_status]);
        }
        
        $_SESSION['success_msg'] = "Status pengiriman berhasil diubah!";
    }
    
    header('location: admin_order.php');
    exit();
}

// ============================================
// PROSES HAPUS PESANAN (GROUP)
// ============================================
if (isset($_GET['delete'])) {
    $order_group_id = $_GET['delete'];
    
    $get_orders = $conn->prepare("SELECT id FROM `orders` WHERE order_group_id = ? AND seller_id = ?");
    $get_orders->execute([$order_group_id, $seller_id]);
    
    while ($order = $get_orders->fetch(PDO::FETCH_ASSOC)) {
        $delete_history = $conn->prepare("DELETE FROM `order_status_history` WHERE order_id = ?");
        $delete_history->execute([$order['id']]);
        
        $delete_payment = $conn->prepare("DELETE FROM `payments` WHERE order_id = ?");
        $delete_payment->execute([$order['id']]);
    }
    
    $delete_order = $conn->prepare("DELETE FROM `orders` WHERE order_group_id = ? AND seller_id = ?");
    $delete_order->execute([$order_group_id, $seller_id]);
    
    $_SESSION['success_msg'] = "Pesanan berhasil dihapus!";
    header('location: admin_order.php');
    exit();
}

// ============================================
// AMBIL DATA PESANAN (GROUP BY order_group_id)
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$method_filter = isset($_GET['method']) ? trim($_GET['method']) : '';

$query = "SELECT 
            o.order_group_id,
            MIN(o.id) as sample_order_id,
            MIN(o.date) as order_date,
            o.user_id,
            o.name,
            o.number,
            o.email,
            o.address,
            o.shipping_status,
            o.coupon_code,
            o.discount_amount,
            o.total_amount,
            pay.payment_status, 
            pay.payment_method, 
            pay.transaction_code,
            SUM(o.qty) as total_items_db,
            SUM(o.price * o.qty) as subtotal_group
          FROM `orders` o 
          LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id
          WHERE o.seller_id = ? AND o.order_group_id IS NOT NULL";
$params = [$seller_id];

if (!empty($search)) {
    $query .= " AND (o.name LIKE ? OR o.email LIKE ? OR o.number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter) && $status_filter != 'all') {
    $query .= " AND pay.payment_status = ?";
    $params[] = $status_filter;
}

if (!empty($method_filter) && $method_filter != 'all') {
    $query .= " AND pay.payment_method = ?";
    $params[] = $method_filter;
}

$query .= " GROUP BY o.order_group_id
            ORDER BY order_date DESC";

$select_orders = $conn->prepare($query);
$select_orders->execute($params);

// ============================================
// AMBIL PRODUK UNTUK SETIAP GROUP - AGREGASI DOUBLE (PHP + JS)
// ============================================
$order_groups = [];
while ($group = $select_orders->fetch(PDO::FETCH_ASSOC)) {
    // Ambil semua produk dalam group (tanpa GROUP BY untuk melihat data mentah)
    $get_products = $conn->prepare("
        SELECT 
            o.product_id,
            o.price,
            o.qty,
            p.name as product_name, 
            p.image as product_image
        FROM `orders` o 
        LEFT JOIN `products` p ON o.product_id = p.id 
        WHERE o.order_group_id = ? AND o.seller_id = ?
    ");
    $get_products->execute([$group['order_group_id'], $seller_id]);
    $raw_products = $get_products->fetchAll(PDO::FETCH_ASSOC);
    
    // ========== AGREGASI MANUAL DI PHP ==========
    // Gabungkan produk yang sama dengan menjumlahkan quantity
    $unique_products = [];
    foreach ($raw_products as $product) {
        $prod_id = $product['product_id'];
        if (isset($unique_products[$prod_id])) {
            // Jika produk sudah ada, TAMBAHKAN quantity
            $unique_products[$prod_id]['qty'] += (int)$product['qty'];
        } else {
            $unique_products[$prod_id] = [
                'product_id' => $product['product_id'],
                'price' => $product['price'],
                'qty' => (int)$product['qty'],
                'product_name' => $product['product_name'],
                'product_image' => $product['product_image']
            ];
        }
    }
    
    // Hitung ulang total items dari produk yang sudah di-unique
    $recalculated_total = 0;
    foreach ($unique_products as $prod) {
        $recalculated_total += $prod['qty'];
    }
    
    // Gunakan hasil rekalkulasi (lebih akurat dari database)
    $group['total_items'] = $recalculated_total;
    
    // Konversi ke array untuk dikirim ke view
    $products_for_view = array_values($unique_products);
    
    // Ambil riwayat status (unique)
    $get_history = $conn->prepare("
        SELECT DISTINCT h.* 
        FROM `order_status_history` h
        JOIN `orders` o ON h.order_id = o.id
        WHERE o.order_group_id = ?
        ORDER BY h.created_at ASC
    ");
    $get_history->execute([$group['order_group_id']]);
    $history = $get_history->fetchAll(PDO::FETCH_ASSOC);
    
    $group['products'] = $products_for_view;
    $group['status_history'] = $history;
    $order_groups[] = $group;
}

// ============================================
// DATA STATISTIK
// ============================================

$total_orders = $conn->prepare("SELECT COUNT(DISTINCT order_group_id) FROM `orders` WHERE seller_id = ?");
$total_orders->execute([$seller_id]);
$total_orders = $total_orders->fetchColumn();

$total_revenue = $conn->prepare("
    SELECT SUM(pay.amount) FROM `payments` pay 
    LEFT JOIN `orders` o ON pay.order_group_id = o.order_group_id 
    WHERE o.seller_id = ? AND (
        (pay.payment_method = 'qris' AND pay.payment_status = 'paid') OR
        (pay.payment_method = 'cash' AND o.shipping_status = 'delivered')
    )
");
$total_revenue->execute([$seller_id]);
$total_revenue = $total_revenue->fetchColumn() ?? 0;

$pending_qris = $conn->prepare("
    SELECT COUNT(DISTINCT o.order_group_id) FROM `payments` pay 
    LEFT JOIN `orders` o ON pay.order_group_id = o.order_group_id 
    WHERE o.seller_id = ? AND pay.payment_method = 'qris' AND pay.payment_status = 'pending'
");
$pending_qris->execute([$seller_id]);
$pending_qris = $pending_qris->fetchColumn();

$pending_cod = $conn->prepare("
    SELECT COUNT(DISTINCT o.order_group_id) FROM `orders` o 
    LEFT JOIN `payments` pay ON o.order_group_id = pay.order_group_id 
    WHERE o.seller_id = ? AND pay.payment_method = 'cash' AND o.shipping_status != 'delivered'
");
$pending_cod->execute([$seller_id]);
$pending_cod = $pending_cod->fetchColumn();

$pending_orders = $pending_qris + $pending_cod;

$completed_orders = $conn->prepare("
    SELECT COUNT(DISTINCT o.order_group_id) FROM `payments` pay 
    LEFT JOIN `orders` o ON pay.order_group_id = o.order_group_id 
    WHERE o.seller_id = ? AND (
        (pay.payment_method = 'qris' AND pay.payment_status = 'paid') OR
        (pay.payment_method = 'cash' AND o.shipping_status = 'delivered')
    )
");
$completed_orders->execute([$seller_id]);
$completed_orders = $completed_orders->fetchColumn();

$cancelled_orders = $conn->prepare("
    SELECT COUNT(DISTINCT o.order_group_id) FROM `payments` pay 
    LEFT JOIN `orders` o ON pay.order_group_id = o.order_group_id 
    WHERE o.seller_id = ? AND pay.payment_status = 'failed'
");
$cancelled_orders->execute([$seller_id]);
$cancelled_orders = $cancelled_orders->fetchColumn();

$shipping_orders = $conn->prepare("
    SELECT COUNT(DISTINCT order_group_id) FROM `orders` 
    WHERE seller_id = ? AND shipping_status = 'shipping'
");
$shipping_orders->execute([$seller_id]);
$shipping_orders = $shipping_orders->fetchColumn();

$success_msg = isset($_SESSION['success_msg']) ? [$_SESSION['success_msg']] : [];
$error_msg = isset($_SESSION['error_msg']) ? [$_SESSION['error_msg']] : [];
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        coffee: {
                            900: '#0c0807',
                            800: '#17110e',
                            700: '#2a1f1a',
                            600: '#4a362e',
                        },
                        krem: {
                            DEFAULT: '#f4ede4',
                            muted: '#b89a84'
                        },
                        amber: {
                            soft: '#d48c46',
                            hover: '#e69c55'
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        .notification-item { transition: all 0.2s ease; }
        .notification-item:hover { background: rgba(255, 255, 255, 0.03); }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="flex min-h-screen">
    
    <?php include '../component/admin_header.php'; ?>
    
    <main class="flex-1 lg:ml-72 overflow-y-auto">
        
        <header class="bg-coffee-800/80 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-white">Manajemen Pesanan</h2>
                    <p class="text-xs text-krem-muted">Kelola dan pantau semua pesanan pelanggan (dikelompokkan per transaksi)</p>
                </div>
                
                <div class="flex items-center gap-4">
                    <a href="dashboard.php" class="text-krem-muted hover:text-amber-soft transition">
                        <i class="fas fa-home text-xl"></i>
                    </a>
                    
                    <div class="flex items-center gap-3 cursor-pointer hover:bg-coffee-700 rounded-xl px-3 py-2 transition">
                        <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" class="w-9 h-9 rounded-full object-cover border-2 border-amber-soft" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Admin'); ?>&background=d48c46&color=fff'">
                        <div class="hidden sm:block">
                            <p class="text-sm font-semibold text-white"><?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?></p>
                            <p class="text-xs text-krem-muted">Penjual</p>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <?php if (!empty($success_msg)): ?>
                <?php foreach($success_msg as $msg): ?>
                    <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-4 py-3 rounded-xl flex items-center gap-3">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($msg); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if (!empty($error_msg)): ?>
                <?php foreach($error_msg as $msg): ?>
                    <div class="mb-4 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl flex items-center gap-3">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?= htmlspecialchars($msg); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Kartu Statistik -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 mb-8">
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-shopping-cart text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $total_orders ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Total Transaksi</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-chart-line text-xl text-emerald-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white">Rp <?= number_format($total_revenue, 0, ',', '.'); ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Total Pendapatan</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-yellow-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-xl text-yellow-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $pending_orders ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Menunggu Pembayaran</p>
                    <div class="text-xs text-krem-muted mt-1">
                        <?php if ($pending_qris > 0): ?>
                            <span class="text-purple-400">QRIS: <?= $pending_qris ?></span>
                        <?php endif; ?>
                        <?php if ($pending_cod > 0): ?>
                            <span class="text-blue-400 ml-2">COD: <?= $pending_cod ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-blue-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-truck text-xl text-blue-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $shipping_orders ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Dalam Pengiriman</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-green-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-check-circle text-xl text-green-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $completed_orders ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Pesanan Selesai</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-red-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-times-circle text-xl text-red-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $cancelled_orders ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Pesanan Gagal/Dibatalkan</p>
                </div>
            </div>
            
            <!-- Filter -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5 mb-6">
                <form action="" method="get" id="filterForm">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-krem-muted text-xs mb-1">Cari</label>
                            <input type="text" name="search" placeholder="Cari nama, email, atau telepon..." 
                                   value="<?= htmlspecialchars($search); ?>"
                                   class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft transition-colors">
                        </div>
                        
                        <div class="w-36">
                            <label class="block text-krem-muted text-xs mb-1">Status Pembayaran</label>
                            <select name="status" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                                <option value="">Semua Status</option>
                                <option value="pending" <?= $status_filter == 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                                <option value="paid" <?= $status_filter == 'paid' ? 'selected' : ''; ?>>Dibayar</option>
                                <option value="failed" <?= $status_filter == 'failed' ? 'selected' : ''; ?>>Gagal</option>
                            </select>
                        </div>
                        
                        <div class="w-36">
                            <label class="block text-krem-muted text-xs mb-1">Metode</label>
                            <select name="method" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                                <option value="">Semua Metode</option>
                                <option value="cash" <?= $method_filter == 'cash' ? 'selected' : ''; ?>>COD</option>
                                <option value="qris" <?= $method_filter == 'qris' ? 'selected' : ''; ?>>QRIS</option>
                            </select>
                        </div>
                        
                        <div class="flex gap-2">
                            <button type="submit" class="bg-amber-soft text-coffee-900 font-semibold px-5 py-2.5 rounded-xl hover:bg-amber-hover transition">
                                <i class="fas fa-search mr-2"></i> Filter
                            </button>
                            <a href="admin_order.php" class="bg-coffee-700 text-white font-semibold px-5 py-2.5 rounded-xl hover:bg-coffee-600 transition">
                                <i class="fas fa-sync-alt mr-2"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Tabel Pesanan -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-coffee-700/50 border-b border-coffee-700">
                            <tr class="text-left text-xs text-krem-muted uppercase tracking-wider">
                                <th class="px-4 py-4 font-medium">ID Transaksi</th>
                                <th class="px-4 py-4 font-medium">Pelanggan</th>
                                <th class="px-4 py-4 font-medium">Produk</th>
                                <th class="px-4 py-4 font-medium">Total</th>
                                <th class="px-4 py-4 font-medium">Metode</th>
                                <th class="px-4 py-4 font-medium">Tanggal</th>
                                <th class="px-4 py-4 font-medium">Status Bayar</th>
                                <th class="px-4 py-4 font-medium">Status Kirim</th>
                                <th class="px-4 py-4 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-coffee-700">
                            <?php if (count($order_groups) > 0): ?>
                                <?php foreach($order_groups as $group): 
                                    $payment_method = $group['payment_method'] ?? 'cash';
                                    $is_cod = ($payment_method == 'cash');
                                    $payment_status = $group['payment_status'];
                                    $shipping_status = $group['shipping_status'] ?? 'pending';
                                    
                                    if ($is_cod) {
                                        if ($shipping_status == 'delivered') {
                                            $payment_status_text = 'Lunas (COD)';
                                            $payment_status_class = 'bg-green-500/20 text-green-400';
                                            $payment_status_icon = 'fa-check-circle';
                                        } else {
                                            $payment_status_text = 'Belum Dibayar (COD)';
                                            $payment_status_class = 'bg-yellow-500/20 text-yellow-400';
                                            $payment_status_icon = 'fa-clock';
                                        }
                                    } else {
                                        if ($payment_status == 'paid') {
                                            $payment_status_text = 'Dibayar (QRIS)';
                                            $payment_status_class = 'bg-green-500/20 text-green-400';
                                            $payment_status_icon = 'fa-check-circle';
                                        } elseif ($payment_status == 'pending') {
                                            $payment_status_text = 'Menunggu Pembayaran QRIS';
                                            $payment_status_class = 'bg-yellow-500/20 text-yellow-400';
                                            $payment_status_icon = 'fa-clock';
                                        } else {
                                            $payment_status_text = 'Gagal';
                                            $payment_status_class = 'bg-red-500/20 text-red-400';
                                            $payment_status_icon = 'fa-times-circle';
                                        }
                                    }
                                    
                                    switch($shipping_status) {
                                        case 'pending':
                                            $shipping_text = 'Menunggu';
                                            $shipping_class = 'bg-gray-500/20 text-gray-400';
                                            $shipping_icon = 'fa-clock';
                                            break;
                                        case 'processing':
                                            $shipping_text = 'Diproses';
                                            $shipping_class = 'bg-blue-500/20 text-blue-400';
                                            $shipping_icon = 'fa-cog';
                                            break;
                                        case 'shipping':
                                            $shipping_text = 'Dikirim';
                                            $shipping_class = 'bg-purple-500/20 text-purple-400';
                                            $shipping_icon = 'fa-truck';
                                            break;
                                        case 'delivered':
                                            $shipping_text = 'Selesai';
                                            $shipping_class = 'bg-emerald-500/20 text-emerald-400';
                                            $shipping_icon = 'fa-home';
                                            break;
                                        default:
                                            $shipping_text = 'Menunggu';
                                            $shipping_class = 'bg-gray-500/20 text-gray-400';
                                            $shipping_icon = 'fa-clock';
                                    }
                                    
                                    // ========== BUAT DAFTAR PRODUK DENGAN QUANTITY YANG BENAR ==========
                                    $product_list = [];
                                    $total_items_check = 0;
                                    foreach($group['products'] as $product) {
                                        $qty = (int)$product['qty'];
                                        $product_list[] = $product['product_name'] . ' (' . $qty . 'x)';
                                        $total_items_check += $qty;
                                    }
                                    $display_total_items = $total_items_check;
                                    $product_display = implode(', ', array_slice($product_list, 0, 2));
                                    if (count($product_list) > 2) {
                                        $product_display .= ' +' . (count($product_list) - 2) . ' lainnya';
                                    }
                                ?>
                                <tr class="hover:bg-coffee-700/30 transition">
                                    <td class="px-4 py-4">
                                        <span class="text-white font-mono text-xs">#<?= substr($group['order_group_id'], 0, 10); ?></span>
                                        <p class="text-krem-muted text-xs mt-1"><?= $display_total_items; ?> item</p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-white font-medium text-sm"><?= htmlspecialchars($group['name']); ?></p>
                                        <p class="text-krem-muted text-xs"><?= htmlspecialchars($group['email']); ?></p>
                                        <p class="text-krem-muted text-xs"><?= htmlspecialchars($group['number']); ?></p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-white text-sm"><?= htmlspecialchars($product_display); ?></p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="text-amber-soft font-semibold text-sm">Rp <?= number_format($group['subtotal_group'], 0, ',', '.'); ?></span>
                                        <?php if ($group['discount_amount'] > 0): ?>
                                            <p class="text-green-400 text-xs">Diskon: Rp <?= number_format($group['discount_amount'], 0, ',', '.'); ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium <?= $is_cod ? 'bg-blue-500/20 text-blue-400' : 'bg-purple-500/20 text-purple-400'; ?>">
                                            <i class="fas <?= $is_cod ? 'fa-money-bill-wave' : 'fa-qrcode'; ?> text-xs"></i>
                                            <?= $is_cod ? 'COD' : 'QRIS'; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-krem-muted text-sm"><?= date('d/m/Y H:i', strtotime($group['order_date'])); ?></p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-medium <?= $payment_status_class; ?>">
                                            <i class="fas <?= $payment_status_icon; ?> text-xs"></i>
                                            <?= $payment_status_text; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-medium <?= $shipping_class; ?>">
                                            <i class="fas <?= $shipping_icon; ?> text-xs"></i>
                                            <?= $shipping_text; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <button onclick="openDetailModal('<?= $group['order_group_id']; ?>', '<?= $payment_method; ?>')" 
                                                    class="text-blue-400 hover:text-blue-300 transition text-xs px-2 py-1 rounded bg-blue-400/10">
                                                <i class="fas fa-eye"></i> Detail
                                            </button>
                                            <a href="?delete=<?= $group['order_group_id']; ?>" onclick="return confirm('Yakin ingin menghapus pesanan ini?')" 
                                               class="text-red-400 hover:text-red-300 transition text-xs px-2 py-1 rounded bg-red-400/10">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <i class="fas fa-inbox text-5xl text-coffee-600"></i>
                                            <p class="text-krem-muted">Belum ada pesanan</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </div>
    </main>
</div>

<!-- Modal Detail Pesanan -->
<div id="orderModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl max-w-2xl w-full max-h-[85vh] overflow-y-auto">
        <div class="sticky top-0 bg-coffee-800 border-b border-coffee-700 px-6 py-4 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-receipt text-amber-soft"></i>
                Detail Pesanan
            </h3>
            <button onclick="closeDetailModal()" class="text-krem-muted hover:text-white text-2xl">&times;</button>
        </div>
        <div class="p-6" id="modalContent"></div>
    </div>
</div>

<script>
    let currentPaymentMethod = null;
    
    async function openDetailModal(orderGroupId, paymentMethod) {
        currentPaymentMethod = paymentMethod;
        
        try {
            const response = await fetch(`ajax_get_order_detail.php?order_group_id=${orderGroupId}`);
            const data = await response.json();
            
            if (data.error) {
                alert(data.error);
                return;
            }
            
            const modalContent = document.getElementById('modalContent');
            const isCod = (paymentMethod == 'cash');
            
            // ========== PERBAIKAN UTAMA: Group produk berdasarkan product_id di JavaScript ==========
            const uniqueProducts = {};
            let subtotal = 0;
            let totalQty = 0;
            
            if (data.products && data.products.length > 0) {
                // Loop semua produk dan gabungkan yang sama
                data.products.forEach(product => {
                    const prodId = product.product_id;
                    const productQty = parseInt(product.qty) || 0;
                    const productPrice = parseInt(product.price) || 0;
                    
                    if (uniqueProducts[prodId]) {
                        // Jika produk sudah ada, TAMBAHKAN quantity
                        uniqueProducts[prodId].qty += productQty;
                    } else {
                        uniqueProducts[prodId] = {
                            product_id: prodId,
                            product_name: product.product_name,
                            product_image: product.product_image,
                            price: productPrice,
                            qty: productQty
                        };
                    }
                });
            }
            
            // Konversi ke array dan hitung ulang
            const groupedProducts = Object.values(uniqueProducts);
            let productsHtml = '';
            
            groupedProducts.forEach(product => {
                const productQty = product.qty;
                const productPrice = product.price;
                const productTotal = productQty * productPrice;
                subtotal += productTotal;
                totalQty += productQty;
                productsHtml += `
                    <div class="flex justify-between py-2 border-b border-coffee-700">
                        <div>
                            <p class="text-white text-sm">${escapeHtml(product.product_name)}</p>
                            <p class="text-krem-muted text-xs">${productQty} x Rp ${productPrice.toLocaleString('id-ID')}</p>
                        </div>
                        <span class="text-amber-soft text-sm">Rp ${productTotal.toLocaleString('id-ID')}</span>
                    </div>
                `;
            });
            
            // Gunakan totalQty yang sudah digroup (lebih akurat)
            const displayTotalItems = totalQty;
            
            // Build riwayat status (unique berdasarkan status dan tanggal)
            let historyHtml = '';
            if (data.status_history && data.status_history.length > 0) {
                // Filter history untuk menghindari duplikasi status yang sama
                const uniqueHistory = [];
                const historyMap = new Map();
                
                data.status_history.forEach(hist => {
                    const key = `${hist.status}_${new Date(hist.created_at).toDateString()}`;
                    if (!historyMap.has(key)) {
                        historyMap.set(key, true);
                        uniqueHistory.push(hist);
                    }
                });
                
                uniqueHistory.forEach(hist => {
                    let histLabel = '';
                    let histIcon = '';
                    let histColor = '';
                    switch(hist.status) {
                        case 'pending': histLabel = 'Menunggu Pembayaran'; histIcon = 'fa-clock'; histColor = 'text-yellow-400'; break;
                        case 'paid': histLabel = 'Pembayaran Dikonfirmasi'; histIcon = 'fa-check-circle'; histColor = 'text-green-400'; break;
                        case 'processing': histLabel = 'Pesanan Diproses'; histIcon = 'fa-cog'; histColor = 'text-blue-400'; break;
                        case 'shipping': histLabel = 'Dalam Pengiriman'; histIcon = 'fa-truck'; histColor = 'text-purple-400'; break;
                        case 'delivered': histLabel = 'Pesanan Selesai'; histIcon = 'fa-home'; histColor = 'text-emerald-400'; break;
                        case 'failed': histLabel = 'Pembayaran Gagal'; histIcon = 'fa-times-circle'; histColor = 'text-red-400'; break;
                        default: histLabel = hist.status; histIcon = 'fa-circle'; histColor = 'text-gray-400';
                    }
                    historyHtml += `
                        <div class="flex items-center gap-3 py-2 border-b border-coffee-700">
                            <div class="w-8 h-8 rounded-full bg-coffee-700 flex items-center justify-center">
                                <i class="fas ${histIcon} ${histColor} text-sm"></i>
                            </div>
                            <div>
                                <p class="text-white text-sm">${histLabel}</p>
                                <p class="text-krem-muted text-xs">${new Date(hist.created_at).toLocaleString('id-ID')}</p>
                            </div>
                        </div>
                    `;
                });
            } else {
                historyHtml = '<div class="text-center py-4"><p class="text-krem-muted">Belum ada riwayat status</p></div>';
            }
            
            const finalTotal = data.total_amount || subtotal;
            
            modalContent.innerHTML = `
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-coffee-900 rounded-lg p-3">
                            <p class="text-krem-muted text-xs mb-1">Pelanggan</p>
                            <p class="text-white font-medium text-sm">${escapeHtml(data.name)}</p>
                            <p class="text-krem-muted text-xs">${escapeHtml(data.email)}</p>
                            <p class="text-krem-muted text-xs">${escapeHtml(data.number)}</p>
                        </div>
                        <div class="bg-coffee-900 rounded-lg p-3">
                            <p class="text-krem-muted text-xs mb-1">Pesanan</p>
                            <p class="text-white text-xs">#${data.order_group_id.substring(0, 10)}</p>
                            <p class="text-krem-muted text-xs">${new Date(data.order_date).toLocaleString('id-ID')}</p>
                            <p class="text-krem-muted text-xs font-bold">${displayTotalItems} item</p>
                        </div>
                    </div>
                    
                    <div class="bg-coffee-900 rounded-lg p-3">
                        <p class="text-krem-muted text-xs mb-1">Alamat Pengiriman</p>
                        <p class="text-white text-sm">${escapeHtml(data.address)}</p>
                    </div>
                    
                    <div class="bg-coffee-900 rounded-lg p-3">
                        <p class="text-krem-muted text-xs mb-1">Detail Produk</p>
                        ${productsHtml}
                        <div class="flex justify-between pt-2 mt-2 border-t border-coffee-700">
                            <span class="text-krem-muted">Subtotal</span>
                            <span class="text-white">Rp ${subtotal.toLocaleString('id-ID')}</span>
                        </div>
                        ${data.discount_amount > 0 ? `
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Diskon</span>
                            <span class="text-green-400">- Rp ${parseInt(data.discount_amount).toLocaleString('id-ID')}</span>
                        </div>
                        ` : ''}
                        <div class="flex justify-between pt-2">
                            <span class="text-krem-muted font-bold">Total</span>
                            <span class="text-amber-soft font-bold">Rp ${finalTotal.toLocaleString('id-ID')}</span>
                        </div>
                    </div>
                    
                    <div class="bg-coffee-900 rounded-lg p-3">
                        <p class="text-krem-muted text-xs mb-1">Riwayat Status</p>
                        ${historyHtml}
                    </div>
                    
                    <form action="" method="post" class="space-y-3">
                        <input type="hidden" name="order_group_id" value="${data.order_group_id}">
                        <input type="hidden" name="payment_method" value="${paymentMethod}">
                        
                        <div>
                            <label class="text-krem-muted text-xs block mb-1">Status Pembayaran</label>
                            <select name="payment_status" class="w-full bg-coffee-900 border border-coffee-600 rounded-lg text-sm px-3 py-2 text-white">
                                ${!isCod ? `
                                    <option value="pending" ${data.payment_status == 'pending' ? 'selected' : ''}>Menunggu Pembayaran</option>
                                    <option value="paid" ${data.payment_status == 'paid' ? 'selected' : ''}>Dibayar</option>
                                    <option value="failed" ${data.payment_status == 'failed' ? 'selected' : ''}>Gagal</option>
                                ` : `
                                    <option value="pending" disabled>COD - Bayar saat diterima</option>
                                `}
                            </select>
                        </div>
                        
                        <div>
                            <label class="text-krem-muted text-xs block mb-1">Status Pengiriman</label>
                            <select name="shipping_status" class="w-full bg-coffee-900 border border-coffee-600 rounded-lg text-sm px-3 py-2 text-white">
                                <option value="pending" ${data.shipping_status == 'pending' ? 'selected' : ''}>Menunggu</option>
                                <option value="processing" ${data.shipping_status == 'processing' ? 'selected' : ''}>Diproses</option>
                                <option value="shipping" ${data.shipping_status == 'shipping' ? 'selected' : ''}>Dikirim</option>
                                <option value="delivered" ${data.shipping_status == 'delivered' ? 'selected' : ''}>Selesai</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="update_order_status" class="w-full bg-amber-soft text-coffee-900 font-semibold py-2 rounded-lg hover:bg-amber-hover transition">
                            Update Status
                        </button>
                    </form>
                    
                    <a href="?delete=${data.order_group_id}" onclick="return confirm('Yakin ingin menghapus pesanan ini?')" class="block w-full bg-red-500/20 text-red-400 text-center py-2 rounded-lg hover:bg-red-500/30 transition">
                        Hapus Pesanan
                    </a>
                </div>
            `;
            
            document.getElementById('orderModal').classList.remove('hidden');
            document.getElementById('orderModal').classList.add('flex');
            document.body.style.overflow = 'hidden';
            
        } catch (error) {
            console.error('Error:', error);
            alert('Gagal memuat detail pesanan');
        }
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    function closeDetailModal() {
        document.getElementById('orderModal').classList.add('hidden');
        document.getElementById('orderModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('orderModal');
        if (event.target === modal) {
            closeDetailModal();
        }
    }
</script>

<?php include '../component/alert.php'; ?>
</body>
</html>