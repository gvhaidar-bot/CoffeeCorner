<?php
include '../component/conect.php';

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

// PERBAIKAN: Query produk menggunakan tabel 'products' bukan 'product'
$select_products = $conn->prepare("SELECT * FROM `products` WHERE seller_id = ?");
$select_products->execute([$seller_id]);
$total_products = $select_products->rowCount();

// Ambil total orders
$select_orders = $conn->prepare("SELECT * FROM `orders` WHERE seller_id = ?");
$select_orders->execute([$seller_id]);
$total_orders = $select_orders->rowCount();

// Format tanggal bergabung
$member_since = "2024";
if (!empty($fetch_profile['created_at'])) {
    $member_since = date('Y', strtotime($fetch_profile['created_at']));
    // Atau gunakan format lengkap: date('d M Y', strtotime($fetch_profile['created_at']));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Seller | Coffee Corner</title>
    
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
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="flex min-h-screen">
    
    <?php include '../component/admin_header.php'; ?>
    
    <main class="flex-1 lg:ml-72 overflow-y-auto">
        
        <!-- Top Navbar -->
        <header class="bg-coffee-800/80 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-white">Profil Saya</h2>
                    <p class="text-xs text-krem-muted">Kelola informasi akun penjual Anda</p>
                </div>
                
                <div class="flex items-center gap-4">
                    <button class="relative p-2 rounded-full hover:bg-coffee-700 transition">
                        <i class="fas fa-bell text-krem-muted text-xl"></i>
                    </button>
                    
                    <div class="flex items-center gap-3 cursor-pointer hover:bg-coffee-700 rounded-xl px-3 py-2 transition">
                        <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" class="w-9 h-9 rounded-full object-cover border-2 border-amber-soft" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Admin'); ?>&background=d48c46&color=fff'">
                        <div class="hidden sm:block">
                            <p class="text-sm font-semibold text-white"><?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?></p>
                            <p class="text-xs text-krem-muted">Seller</p>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Profile Content -->
        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <div class="max-w-5xl mx-auto">
                
                <!-- Profile Header Card -->
                <div class="bg-gradient-to-r from-coffee-800 to-coffee-900 border border-coffee-700 rounded-2xl overflow-hidden shadow-xl mb-8 relative">
                    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-amber-hover"></div>
                    
                    <div class="p-6 lg:p-8 flex flex-col md:flex-row items-center gap-6">
                        <!-- Profile Image -->
                        <div class="relative group">
                            <div class="w-28 h-28 lg:w-32 lg:h-32 rounded-2xl bg-gradient-to-br from-amber-soft to-amber-hover p-1">
                                <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" 
                                     class="w-full h-full rounded-xl object-cover" 
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Seller'); ?>&background=17110e&color=d48c46&size=128'">
                            </div>
                            <div class="absolute -bottom-2 -right-2 bg-coffee-800 rounded-full p-2 shadow-lg">
                                <i class="fas fa-camera text-amber-soft text-xs"></i>
                            </div>
                        </div>
                        
                        <!-- Profile Info -->
                        <div class="flex-1 text-center md:text-left">
                            <h1 class="text-2xl lg:text-3xl font-bold text-white mb-1"><?= htmlspecialchars($fetch_profile['name'] ?? 'Seller Name'); ?></h1>
                            <p class="text-krem-muted mb-3 flex items-center justify-center md:justify-start gap-2">
                                <i class="fas fa-envelope text-amber-soft text-xs"></i>
                                <?= htmlspecialchars($fetch_profile['email'] ?? 'seller@example.com'); ?>
                            </p>
                            <div class="flex flex-wrap gap-2 justify-center md:justify-start">
                                <span class="bg-amber-soft/10 text-amber-soft text-xs font-medium px-3 py-1 rounded-full">
                                    <i class="fas fa-store mr-1"></i> Seller Account
                                </span>
                                <span class="bg-coffee-700 text-krem-muted text-xs font-medium px-3 py-1 rounded-full">
                                    <i class="fas fa-calendar-alt mr-1"></i> 
                                    Member Since <?= $member_since; ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Edit Button -->
                        <a href="update.php" class="flex items-center gap-2 bg-amber-soft hover:bg-amber-hover text-coffee-900 font-semibold px-6 py-2.5 rounded-xl transition-all duration-300 shadow-lg">
                            <i class="fas fa-pen"></i>
                            <span>Edit Profil</span>
                        </a>
                    </div>
                </div>
                
                <!-- Stats Cards Row (sama seperti sebelumnya) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <!-- Total Products Card -->
                    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-6 hover:-translate-y-1 transition-all duration-300 group">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-amber-soft/10 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i class="fas fa-mug-hot text-2xl text-amber-soft"></i>
                            </div>
                            <div>
                                <p class="text-krem-muted text-sm">Total Produk</p>
                                <h3 class="text-3xl font-bold text-white"><?= $total_products ?></h3>
                            </div>
                        </div>
                        <div class="mt-4 pt-4 border-t border-coffee-700">
                            <a href="view_product.php" class="flex items-center gap-2 text-sm text-amber-soft hover:text-amber-hover transition">
                                <i class="fas fa-arrow-right"></i> Lihat Semua Produk
                            </a>
                        </div>
                    </div>
                    
                    <!-- Total Orders Card -->
                    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-6 hover:-translate-y-1 transition-all duration-300 group">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 bg-emerald-500/10 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i class="fas fa-shopping-bag text-2xl text-emerald-400"></i>
                            </div>
                            <div>
                                <p class="text-krem-muted text-sm">Total Pesanan</p>
                                <h3 class="text-3xl font-bold text-white"><?= $total_orders ?></h3>
                            </div>
                        </div>
                        <div class="mt-4 pt-4 border-t border-coffee-700">
                            <a href="admin_order.php" class="flex items-center gap-2 text-sm text-emerald-400 hover:text-emerald-300 transition">
                                <i class="fas fa-arrow-right"></i> Lihat Semua Pesanan
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Account Information Card -->
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-coffee-700 bg-coffee-800/50">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-info-circle text-amber-soft"></i>
                            <h3 class="font-semibold text-white">Informasi Akun</h3>
                        </div>
                        <p class="text-xs text-krem-muted mt-1">Detail informasi akun penjual Coffee Corner</p>
                    </div>
                    
                    <div class="p-6 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center py-3 border-b border-coffee-700">
                            <div class="sm:w-32 flex items-center gap-2 text-krem-muted">
                                <i class="fas fa-user w-4 text-amber-soft"></i>
                                <span>Nama Lengkap</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-white font-medium"><?= htmlspecialchars($fetch_profile['name'] ?? '-'); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center py-3 border-b border-coffee-700">
                            <div class="sm:w-32 flex items-center gap-2 text-krem-muted">
                                <i class="fas fa-envelope w-4 text-amber-soft"></i>
                                <span>Email</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-white font-medium"><?= htmlspecialchars($fetch_profile['email'] ?? '-'); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center py-3 border-b border-coffee-700">
                            <div class="sm:w-32 flex items-center gap-2 text-krem-muted">
                                <i class="fas fa-calendar-alt w-4 text-amber-soft"></i>
                                <span>Bergabung Sejak</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-white font-medium">
                                    <?php 
                                    if (!empty($fetch_profile['created_at'])) {
                                        echo date('d F Y', strtotime($fetch_profile['created_at']));
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center py-3 border-b border-coffee-700">
                            <div class="sm:w-32 flex items-center gap-2 text-krem-muted">
                                <i class="fas fa-id-badge w-4 text-amber-soft"></i>
                                <span>ID Seller</span>
                            </div>
                            <div class="flex-1">
                                <p class="text-white font-mono text-sm"><?= htmlspecialchars($seller_id); ?></p>
                            </div>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row sm:items-center py-3">
                            <div class="sm:w-32 flex items-center gap-2 text-krem-muted">
                                <i class="fas fa-store w-4 text-amber-soft"></i>
                                <span>Role</span>
                            </div>
                            <div class="flex-1">
                                <span class="bg-amber-soft/10 text-amber-soft text-xs font-medium px-3 py-1 rounded-full">Administrator</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-8">
                    <a href="update.php" class="flex items-center justify-center gap-3 bg-gradient-to-r from-amber-soft to-amber-hover text-coffee-900 font-semibold py-3 px-4 rounded-xl hover:shadow-lg transition-all duration-300">
                        <i class="fas fa-pen"></i>
                        <span>Edit Profil</span>
                    </a>
                    <a href="add_product.php" class="flex items-center justify-center gap-3 bg-coffee-700 border border-coffee-600 text-white font-semibold py-3 px-4 rounded-xl hover:bg-coffee-600 transition-all duration-300">
                        <i class="fas fa-plus-circle"></i>
                        <span>Tambah Produk Baru</span>
                    </a>
                </div>
                
            </div>
        </div>
    </main>
</div>

<?php include '../component/alert.php'; ?>
</body>
</html>