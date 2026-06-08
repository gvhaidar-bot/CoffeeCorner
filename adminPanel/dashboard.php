<?php
// ============================================
// DASHBOARD PAGE - COFFEE CORNER
// Halaman utama admin/seller
// ============================================

include '../component/conect.php';

// Cek login
if (!isset($_COOKIE["seller_id"])) {
    header('location: login.php');
    exit();
}

$seller_id = $_COOKIE['seller_id'];

// Ambil profil seller
$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

// ============================================
// DATA STATISTIK
// ============================================

// 1. Total Pesan Masuk
try {
    $select_message = $conn->prepare("SELECT COUNT(*) FROM `messages`");
    $select_message->execute();
    $total_messages = $select_message->fetchColumn();
} catch (PDOException $e) {
    $total_messages = 0;
}

// 2. Total Produk
$select_products = $conn->prepare("SELECT COUNT(*) FROM `products` WHERE seller_id = ?");
$select_products->execute([$seller_id]);
$total_products = $select_products->fetchColumn();

// 3. Produk Aktif
$select_active = $conn->prepare("SELECT COUNT(*) FROM `products` WHERE seller_id = ? AND status = 'active'");
$select_active->execute([$seller_id]);
$active_products = $select_active->fetchColumn();

// 4. Produk Nonaktif
$select_inactive = $conn->prepare("SELECT COUNT(*) FROM `products` WHERE seller_id = ? AND status = 'deactive'");
$select_inactive->execute([$seller_id]);
$inactive_products = $select_inactive->fetchColumn();

// 5. Total Pesanan
$select_orders = $conn->prepare("SELECT COUNT(*) FROM `orders` WHERE seller_id = ?");
$select_orders->execute([$seller_id]);
$total_orders = $select_orders->fetchColumn();

// 6. Pesanan Pending (dari payments)
$select_pending = $conn->prepare("
    SELECT COUNT(*) FROM `payments` p 
    LEFT JOIN `orders` o ON p.order_id = o.id 
    WHERE o.seller_id = ? AND p.payment_status = 'pending'
");
$select_pending->execute([$seller_id]);
$pending_orders = $select_pending->fetchColumn();

// 7. Pesanan Selesai (paid)
$select_completed = $conn->prepare("
    SELECT COUNT(*) FROM `payments` p 
    LEFT JOIN `orders` o ON p.order_id = o.id 
    WHERE o.seller_id = ? AND p.payment_status = 'paid'
");
$select_completed->execute([$seller_id]);
$completed_orders = $select_completed->fetchColumn();

// 8. Total Pendapatan
$select_revenue = $conn->prepare("
    SELECT SUM(p.amount) FROM `payments` p 
    LEFT JOIN `orders` o ON p.order_id = o.id 
    WHERE o.seller_id = ? AND p.payment_status = 'paid'
");
$select_revenue->execute([$seller_id]);
$total_revenue = $select_revenue->fetchColumn() ?? 0;

// 9. Total Pengguna
$select_users = $conn->prepare("SELECT COUNT(*) FROM `users`");
$select_users->execute();
$total_users = $select_users->fetchColumn();

// 10. Total Penjual
$select_sellers = $conn->prepare("SELECT COUNT(*) FROM `sellers`");
$select_sellers->execute();
$total_sellers = $select_sellers->fetchColumn();

// 11. Total Review
$select_total_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews`");
$select_total_reviews->execute();
$total_reviews_count = $select_total_reviews->fetchColumn();

// 12. Review Pending
$select_pending_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews` WHERE status = 'pending'");
$select_pending_reviews->execute();
$pending_reviews_count = $select_pending_reviews->fetchColumn();

// 13. Review Approved
$select_approved_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews` WHERE status = 'approved'");
$select_approved_reviews->execute();
$approved_reviews_count = $select_approved_reviews->fetchColumn();

// 14. Rata-rata Rating
$select_avg_rating = $conn->prepare("SELECT AVG(rating) FROM `reviews` WHERE status = 'approved'");
$select_avg_rating->execute();
$avg_rating = round($select_avg_rating->fetchColumn() ?? 0, 1);

// 15. Total Kupon Aktif
try {
    $select_active_coupons = $conn->prepare("SELECT COUNT(*) FROM `coupons` WHERE status = 'active' AND expired_at >= CURDATE()");
    $select_active_coupons->execute();
    $active_coupons_count = $select_active_coupons->fetchColumn();
} catch (PDOException $e) {
    $active_coupons_count = 0;
}

// 16. Kupon Khusus Produk
try {
    $select_product_coupons = $conn->prepare("SELECT COUNT(*) FROM `coupons` WHERE applicable_to = 'specific_product' AND status = 'active'");
    $select_product_coupons->execute();
    $product_coupons_count = $select_product_coupons->fetchColumn();
} catch (PDOException $e) {
    $product_coupons_count = 0;
}

// 17. Total Diskon dari Kupon
try {
    $select_total_discount = $conn->prepare("SELECT COALESCE(SUM(discount_amount), 0) FROM `coupon_usage`");
    $select_total_discount->execute();
    $total_coupon_discount = $select_total_discount->fetchColumn();
} catch (PDOException $e) {
    $total_coupon_discount = 0;
}

// 18. Total Kurir
try {
    $select_couriers = $conn->prepare("SELECT COUNT(*) FROM `couriers`");
    $select_couriers->execute();
    $total_couriers = $select_couriers->fetchColumn();
} catch (PDOException $e) {
    $total_couriers = 0;
}

// 19. Pesan Kurir pending
try {
    $select_pending_notifications = $conn->prepare("
        SELECT COUNT(*) FROM `courier_messages` 
        WHERE admin_id = ? AND status = 'pending'
    ");
    $select_pending_notifications->execute([$seller_id]);
    $pending_notifications = $select_pending_notifications->fetchColumn();
} catch (PDOException $e) {
    $pending_notifications = 0;
}

// 20. Ambil 5 pesanan terbaru
$get_recent_orders = $conn->prepare("
    SELECT o.*, p.name as product_name, pay.payment_status
    FROM `orders` o
    LEFT JOIN `products` p ON o.product_id = p.id
    LEFT JOIN `payments` pay ON o.id = pay.order_id
    WHERE o.seller_id = ?
    ORDER BY o.date DESC, o.id DESC
    LIMIT 5
");
$get_recent_orders->execute([$seller_id]);
$recent_orders = $get_recent_orders->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Coffee Corner Admin</title>
    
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
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #0c0807; }
        ::-webkit-scrollbar-thumb { background: #2a1f1a; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #d48c46; }
        
        .stat-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.3);
        }
        .quick-action-card {
            transition: all 0.2s ease;
        }
        .quick-action-card:hover {
            transform: translateY(-2px);
            background: #2a1f1a;
        }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased overflow-hidden selection:bg-amber-soft selection:text-coffee-900">

<div class="flex h-screen w-full">
    
    <!-- SIDEBAR -->
    <?php include '../component/admin_header.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="flex-1 overflow-y-auto pt-24 px-6 pb-6 lg:pt-28 lg:px-10 lg:pb-10">
        
        <!-- Welcome Banner -->
        <div class="bg-gradient-to-r from-coffee-800 to-coffee-900 border border-coffee-700 rounded-2xl p-8 mb-6 relative overflow-hidden shadow-lg">
            <div class="relative z-10">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-8 h-8 bg-amber-soft/20 rounded-full flex items-center justify-center">
                        <i class="fas fa-seedling text-amber-soft text-sm"></i>
                    </div>
                    <span class="text-amber-soft text-sm font-semibold tracking-wider">PREMIUM DASHBOARD</span>
                </div>
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2">
                    Selamat Datang, <?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?>! 👋
                </h1>
                <p class="text-krem-muted max-w-xl text-sm">
                    Kelola menu kopi, pesanan, dan pelanggan Anda dengan mudah melalui panel admin bernuansa elegan ini.
                </p>
            </div>
            <div class="absolute -right-10 -bottom-10 opacity-10">
                <i class="fas fa-coffee text-9xl text-white"></i>
            </div>
        </div>

        <!-- Quick Actions Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 mb-8">
            <a href="admin_reviews.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-star text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Ulasan</span>
                <?php if ($pending_reviews_count > 0): ?>
                    <span class="absolute mt-1 ml-1 w-2 h-2 bg-yellow-400 rounded-full"></span>
                <?php endif; ?>
            </a>
            <a href="admin_order.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-shopping-cart text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Pesanan</span>
            </a>
            <a href="admin_product.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-box text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Produk</span>
            </a>
            <a href="message.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-paper-plane text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Pesan Kurir</span>
                <?php if ($pending_notifications > 0): ?>
                    <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 rounded-full text-[10px] text-white flex items-center justify-center"><?= $pending_notifications ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_coupons.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-ticket-alt text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Kupon</span>
                <?php if ($active_coupons_count > 0): ?>
                    <span class="absolute -top-1 -right-1 w-4 h-4 bg-green-500 rounded-full text-[10px] text-white flex items-center justify-center"><?= $active_coupons_count ?></span>
                <?php endif; ?>
            </a>
            <a href="user_accounts.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-users text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Pengguna</span>
            </a>
            <a href="view_sellers.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-store text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Penjual</span>
            </a>
            <a href="profile.php" class="quick-action-card bg-coffee-800/50 border border-coffee-700 rounded-xl p-3 text-center hover:bg-coffee-800 transition group">
                <i class="fas fa-cog text-amber-soft text-xl mb-1 block group-hover:scale-110 transition"></i>
                <span class="text-krem-muted text-xs">Pengaturan</span>
            </a>
        </div>
        
        <!-- Stats Cards - SEMUA BISA DIKLIK DAN MENGARAH KE HALAMAN DENGAN FILTER -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 mb-8">
            
            <!-- Card: Total Pesanan -->
            <a href="admin_order.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-xl text-amber-soft"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $total_orders ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Total Pesanan
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Pendapatan -->
            <div class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-chart-line text-xl text-emerald-400"></i>
                    </div>
                    <span class="text-2xl font-bold text-white">Rp <?= number_format($total_revenue, 0, ',', '.'); ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3">Total Pendapatan</p>
            </div>
            
            <!-- Card: Total Produk -->
            <a href="admin_product.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-box text-xl text-amber-soft"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $total_products ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Total Produk
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Ulasan Pelanggan -->
            <a href="admin_reviews.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-star text-xl text-amber-soft"></i>
                    </div>
                    <div class="text-right">
                        <span class="text-3xl font-bold text-white"><?= $total_reviews_count ?></span>
                        <?php if ($pending_reviews_count > 0): ?>
                            <div class="text-xs text-yellow-400 mt-1">+<?= $pending_reviews_count ?> pending</div>
                        <?php endif; ?>
                    </div>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Ulasan Pelanggan
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
                <?php if ($avg_rating > 0): ?>
                    <div class="mt-2 flex items-center gap-1">
                        <div class="flex items-center gap-0.5">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?= $i <= round($avg_rating) ? 'text-amber-400' : 'text-coffee-600'; ?> text-xs"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="text-krem-muted text-xs">(<?= $avg_rating ?>)</span>
                    </div>
                <?php endif; ?>
            </a>
            
            <!-- Card: Total Pengguna -->
            <a href="user_accounts.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-users text-xl text-amber-soft"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $total_users ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Total Pengguna
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Pesanan Pending -->
            <a href="admin_order.php?status=pending" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-yellow-500/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-clock text-xl text-yellow-400"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $pending_orders ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Menunggu Pembayaran
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Pesanan Selesai -->
            <a href="admin_order.php?status=paid" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-green-500/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-check-circle text-xl text-green-400"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $completed_orders ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Pesanan Selesai
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Produk Aktif -->
            <a href="admin_product.php?status=active" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-check-circle text-xl text-emerald-400"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $active_products ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Produk Aktif
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Produk Nonaktif -->
            <a href="admin_product.php?status=inactive" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-red-500/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-times-circle text-xl text-red-400"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $inactive_products ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Produk Nonaktif
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Akun Penjual -->
            <a href="view_sellers.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-store text-xl text-amber-soft"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $total_sellers ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Akun Penjual
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Kupon & Promo -->
            <a href="admin_coupons.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-ticket-alt text-xl text-amber-soft"></i>
                    </div>
                    <div class="text-right">
                        <span class="text-3xl font-bold text-white"><?= $active_coupons_count ?></span>
                        <?php if ($product_coupons_count > 0): ?>
                            <div class="text-xs text-blue-400 mt-1"><?= $product_coupons_count ?> khusus produk</div>
                        <?php endif; ?>
                    </div>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Kupon & Promo Aktif
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
                <?php if ($total_coupon_discount > 0): ?>
                    <div class="mt-2">
                        <span class="text-emerald-400 text-xs">Total diskon: Rp <?= number_format($total_coupon_discount, 0, ',', '.'); ?></span>
                    </div>
                <?php endif; ?>
            </a>
            
            <!-- Card: Kurir -->
            <a href="message.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-truck text-xl text-amber-soft"></i>
                    </div>
                    <div class="text-right">
                        <span class="text-3xl font-bold text-white"><?= $total_couriers ?></span>
                        <?php if ($pending_notifications > 0): ?>
                            <div class="text-xs text-red-400 mt-1"><?= $pending_notifications ?> menunggu respon</div>
                        <?php endif; ?>
                    </div>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Manajemen Kurir
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            
            <!-- Card: Pesan Masuk -->
            <?php if ($total_messages > 0): ?>
            <a href="messages.php" class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5 hover:border-amber-soft/50 transition-all block">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-envelope text-xl text-amber-soft"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $total_messages ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3 flex items-center gap-1">
                    Pesan Masuk
                    <i class="fas fa-arrow-right text-xs opacity-0 group-hover:opacity-100 transition"></i>
                </p>
            </a>
            <?php endif; ?>
            
        </div>
        
        <!-- Two Column Layout untuk Recent Orders & Rating Summary -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            
            <!-- Recent Orders Table (2/3 width) -->
            <div class="lg:col-span-2 bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-coffee-700 bg-coffee-800/50 flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <h3 class="font-semibold text-white flex items-center gap-2">
                            <i class="fas fa-clock text-amber-soft"></i>
                            Pesanan Terbaru
                        </h3>
                        <p class="text-krem-muted text-xs mt-0.5">5 pesanan terakhir</p>
                    </div>
                    <a href="admin_order.php" class="text-amber-soft text-sm hover:text-amber-hover transition">Lihat Semua →</a>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-coffee-700/30">
                            <tr class="text-left text-xs text-krem-muted uppercase tracking-wider">
                                <th class="px-4 py-3 font-medium">Order ID</th>
                                <th class="px-4 py-3 font-medium">Pelanggan</th>
                                <th class="px-4 py-3 font-medium">Produk</th>
                                <th class="px-4 py-3 font-medium">Total</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-coffee-700">
                            <?php if (count($recent_orders) > 0): ?>
                                <?php foreach($recent_orders as $order): 
                                    $status_color = '';
                                    $status_text = '';
                                    $status_link = '';
                                    switch($order['payment_status']) {
                                        case 'pending':
                                            $status_color = 'bg-yellow-500/20 text-yellow-400';
                                            $status_text = 'Menunggu';
                                            $status_link = 'admin_order.php?status=pending';
                                            break;
                                        case 'paid':
                                            $status_color = 'bg-green-500/20 text-green-400';
                                            $status_text = 'Dibayar';
                                            $status_link = 'admin_order.php?status=paid';
                                            break;
                                        case 'failed':
                                            $status_color = 'bg-red-500/20 text-red-400';
                                            $status_text = 'Gagal';
                                            $status_link = 'admin_order.php?status=failed';
                                            break;
                                        default:
                                            $status_color = 'bg-coffee-600 text-krem-muted';
                                            $status_text = $order['payment_status'];
                                            $status_link = 'admin_order.php';
                                    }
                                ?>
                                <tr class="hover:bg-coffee-700/30 transition">
                                    <td class="px-4 py-3">
                                        <span class="text-white font-mono text-xs">#<?= substr($order['id'], 0, 8); ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="text-white text-sm"><?= htmlspecialchars($order['name']); ?></p>
                                        <p class="text-krem-muted text-xs"><?= htmlspecialchars($order['email']); ?></p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="text-krem-muted text-sm"><?= htmlspecialchars(substr($order['product_name'] ?? $order['product_id'], 0, 20)); ?></p>
                                        <p class="text-krem-muted text-xs">Qty: <?= $order['qty']; ?></p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-amber-soft font-semibold text-sm">Rp <?= number_format($order['price'] * $order['qty'], 0, ',', '.'); ?></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="<?= $status_link; ?>" class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium <?= $status_color; ?> hover:opacity-80 transition">
                                            <?= $status_text; ?>
                                        </a>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="text-krem-muted text-xs"><?= date('d/m/Y', strtotime($order['date'])); ?></p>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center">
                                        <i class="fas fa-inbox text-4xl text-coffee-600 mb-2"></i>
                                        <p class="text-krem-muted">Belum ada pesanan</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Rating Summary Card (1/3 width) -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-coffee-700 bg-coffee-800/50">
                    <h3 class="font-semibold text-white flex items-center gap-2">
                        <i class="fas fa-chart-simple text-amber-soft"></i>
                        Ringkasan Rating
                    </h3>
                    <p class="text-krem-muted text-xs mt-0.5">Distribusi rating pelanggan</p>
                </div>
                <div class="p-6">
                    <!-- Average Rating -->
                    <div class="text-center mb-6">
                        <div class="text-5xl font-bold text-white"><?= $avg_rating ?></div>
                        <div class="flex items-center justify-center gap-1 mt-2">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?= $i <= round($avg_rating) ? 'text-amber-400' : 'text-coffee-600'; ?> text-lg"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-krem-muted text-xs mt-2">Dari <?= $approved_reviews_count ?> ulasan</p>
                    </div>
                    
                    <div class="mt-6">
                        <a href="admin_reviews.php?status=pending" class="block w-full text-center bg-amber-soft/10 border border-amber-soft/30 text-amber-soft font-medium py-2 rounded-xl hover:bg-amber-soft/20 transition mb-2">
                            <i class="fas fa-clock mr-1"></i> Review Pending (<?= $pending_reviews_count ?>)
                        </a>
                        <a href="admin_reviews.php" class="block w-full text-center bg-amber-soft text-coffee-900 font-semibold py-2 rounded-xl hover:bg-amber-hover transition">
                            Kelola Semua Ulasan
                            <i class="fas fa-arrow-right ml-2 text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
    </main>
</div>

<?php include '../component/alert.php'; ?>
</body>
</html>