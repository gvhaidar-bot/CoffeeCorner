<?php
// Pastikan $seller_id sudah didefinisikan
if (!isset($seller_id)) {
    if (isset($_COOKIE["seller_id"])) {
        $seller_id = $_COOKIE['seller_id'];
    } else {
        $seller_id = '';
    }
}

$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);
$is_logged_in = $select_profile->rowCount() > 0;

// ============================================
// AMBIL JUMLAH NOTIFIKASI UNTUK BADGE
// ============================================
$pending_orders_count = 0;
$pending_reviews_count = 0;
$active_coupons_count = 0;
$pending_courier_count = 0;

try {
    // Pesanan pending
    $stmt_pending = $conn->prepare("
        SELECT COUNT(*) FROM `payments` p 
        LEFT JOIN `orders` o ON p.order_id = o.id 
        WHERE o.seller_id = ? AND p.payment_status = 'pending'
    ");
    $stmt_pending->execute([$seller_id]);
    $pending_orders_count = $stmt_pending->fetchColumn();
} catch (PDOException $e) {}

try {
    // Review pending
    $stmt_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews` WHERE status = 'pending'");
    $stmt_reviews->execute();
    $pending_reviews_count = $stmt_reviews->fetchColumn();
} catch (PDOException $e) {}

try {
    // Kupon aktif
    $stmt_coupons = $conn->prepare("SELECT COUNT(*) FROM `coupons` WHERE status = 'active' AND expired_at >= CURDATE()");
    $stmt_coupons->execute();
    $active_coupons_count = $stmt_coupons->fetchColumn();
} catch (PDOException $e) {}

try {
    // Notifikasi kurir pending
    $stmt_courier = $conn->prepare("SELECT COUNT(*) FROM `courier_messages` WHERE admin_id = ? AND status = 'pending'");
    $stmt_courier->execute([$seller_id]);
    $pending_courier_count = $stmt_courier->fetchColumn();
} catch (PDOException $e) {}
?>

<div id="sidebar-backdrop" class="fixed inset-0 bg-black/60 z-40 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

<aside id="sidebar-container" class="fixed inset-y-0 left-0 z-50 w-72 bg-[#17110e] border-r border-[#2a1f1a] transform -translate-x-full lg:translate-x-0 lg:static lg:flex flex-col transition-transform duration-300 ease-in-out shrink-0">
    
    <div class="h-20 flex items-center px-8 border-b border-[#2a1f1a]">
        <div class="w-10 h-10 bg-[#d48c46]/10 border border-[#d48c46]/30 rounded-xl flex items-center justify-center mr-4">
            <i class="fas fa-mug-hot text-[#d48c46] text-lg"></i>
        </div>
        <div>
            <h1 class="text-white text-lg font-bold tracking-wider">COFFEE<span class="text-[#d48c46]">CORNER</span></h1>
        </div>
        <button id="close-sidebar-btn" class="lg:hidden ml-auto text-[#b89a84] hover:text-[#d48c46] focus:outline-none transition-colors">
            <i class="fas fa-times text-xl"></i>
        </button>
    </div>

    <?php if ($is_logged_in): ?>
    <div class="px-6 py-6 border-b border-[#2a1f1a]">
        <div class="flex items-center gap-4 mb-4">
            <img src="../uploaded_files/<?= $fetch_profile['image']; ?>" class="w-12 h-12 rounded-xl object-cover border border-[#2a1f1a]" alt="Profile" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name']); ?>&background=2a1f1a&color=d48c46'">
            <div class="overflow-hidden">
                <p class="text-white font-semibold truncate text-sm"><?= htmlspecialchars($fetch_profile['name']); ?></p>
                <p class="text-[#b89a84] text-xs">Administrator</p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="profile.php" class="flex-1 text-center py-2 bg-[#2a1f1a] hover:bg-[#4a362e] text-[#f4ede4] text-xs font-medium rounded-lg transition-colors">Profil</a>
            <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')" class="flex-1 text-center py-2 bg-red-500/10 hover:bg-red-500/20 text-red-400 text-xs font-medium rounded-lg transition-colors">Logout</a>
        </div>
    </div>
    <?php endif; ?>
    
    <nav class="flex-1 px-4 py-6 overflow-y-auto">
        <p class="text-[#b89a84] text-xs uppercase tracking-wider px-4 mb-4 font-semibold">Main Menu</p>
        <ul class="space-y-2">
            <!-- Dashboard -->
            <li>
                <a href="dashboard.php" class="flex items-center gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <i class="fas fa-chart-line w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                    <span class="font-medium text-sm">Dashboard</span>
                </a>
            </li>
            
            <!-- Ulasan / Review -->
            <li>
                <a href="admin_reviews.php" class="flex items-center justify-between gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <div class="flex items-center gap-4">
                        <i class="fas fa-star w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Ulasan</span>
                    </div>
                    <?php if ($pending_reviews_count > 0): ?>
                        <span class="bg-yellow-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $pending_reviews_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Pesanan -->
            <li>
                <a href="admin_order.php" class="flex items-center justify-between gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <div class="flex items-center gap-4">
                        <i class="fas fa-shopping-cart w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Pesanan</span>
                    </div>
                    <?php if ($pending_orders_count > 0): ?>
                        <span class="bg-yellow-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $pending_orders_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Produk (dengan submenu) -->
            <li>
                <a href="view_product.php" class="flex items-center gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <i class="fas fa-box w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                    <span class="font-medium text-sm">Produk</span>
                </a>
            </li>
            
            <!-- Pesan Kurir -->
            <li>
                <a href="message.php" class="flex items-center justify-between gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <div class="flex items-center gap-4">
                        <i class="fas fa-paper-plane w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Pesan Kurir</span>
                    </div>
                    <?php if ($pending_courier_count > 0): ?>
                        <span class="bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $pending_courier_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Kupon -->
            <li>
                <a href="admin_coupons.php" class="flex items-center justify-between gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <div class="flex items-center gap-4">
                        <i class="fas fa-ticket-alt w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Kupon</span>
                    </div>
                    <?php if ($active_coupons_count > 0): ?>
                        <span class="bg-green-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $active_coupons_count ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Pengguna / User Accounts -->
            <li>
                <a href="user_accounts.php" class="flex items-center gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <i class="fas fa-users w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                    <span class="font-medium text-sm">Pengguna</span>
                </a>
            </li>
            
            <!-- Penjual / Sellers -->
            <li>
                <a href="view_sellers.php" class="flex items-center gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <i class="fas fa-store w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                    <span class="font-medium text-sm">Penjual</span>
                </a>
            </li>
            
            <!-- Pengaturan / Settings -->
            <li>
                <a href="profile.php" class="flex items-center gap-4 px-4 py-3 text-[#b89a84] hover:text-white hover:bg-[#2a1f1a] rounded-xl transition-all group">
                    <i class="fas fa-cog w-5 text-center group-hover:text-[#d48c46] group-hover:scale-110 transition-transform"></i>
                    <span class="font-medium text-sm">Pengaturan</span>
                </a>
            </li>
        </ul>
    </nav>
    
</aside>

<header class="fixed top-0 left-0 lg:left-72 right-0 h-20 bg-[#17110e]/80 backdrop-blur-md border-b border-[#2a1f1a] flex items-center justify-between px-6 lg:px-10 z-30">
    
    <div class="flex items-center gap-4">
        <button id="mobileMenuBtn" class="lg:hidden text-[#b89a84] hover:text-[#d48c46] transition-colors focus:outline-none p-2 -ml-2 rounded-lg hover:bg-[#2a1f1a]">
            <i class="fas fa-bars text-xl"></i>
        </button>
        <div class="hidden sm:block">
            <h2 class="text-white text-lg font-bold">Workspace Panel</h2>
        </div>
    </div>

    <div class="flex items-center gap-4 relative">
        <div id="user-btn" class="flex items-center gap-3 cursor-pointer group px-2 py-1 rounded-xl hover:bg-[#2a1f1a] transition-colors">
            <div class="text-right hidden md:block">
                <p class="text-sm font-semibold text-white group-hover:text-[#d48c46] transition-colors"><?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?></p>
            </div>
            <div class="w-10 h-10 rounded-xl overflow-hidden border border-[#4a362e] group-hover:border-[#d48c46] bg-[#2a1f1a] flex items-center justify-center transition-colors">
                <?php if ($is_logged_in): ?>
                    <img src="../uploaded_files/<?= $fetch_profile['image']; ?>" alt="User" class="w-full h-full object-cover">
                <?php else: ?>
                    <i class="fas fa-user text-[#d48c46]"></i>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($is_logged_in): ?>
        <div id="profile-dropdown" class="hidden absolute top-14 right-0 w-64 bg-[#17110e] border border-[#2a1f1a] rounded-2xl shadow-2xl py-4 z-50 origin-top-right transition-all">
            <div class="px-6 pb-4 border-b border-[#2a1f1a] text-center">
                <img src="../uploaded_files/<?= $fetch_profile['image']; ?>" class="w-16 h-16 rounded-full object-cover border-2 border-[#d48c46] mx-auto mb-3 shadow-lg" alt="Profile">
                <p class="text-white font-bold truncate text-lg"><?= htmlspecialchars($fetch_profile['name']); ?></p>
                <p class="text-[#b89a84] text-xs mt-1">Admin Coffee Corner</p>
            </div>
            <div class="px-4 pt-4 space-y-2">
                <a href="profile.php" class="flex items-center gap-3 w-full px-4 py-2.5 text-[#f4ede4] hover:bg-[#2a1f1a] hover:text-[#d48c46] rounded-xl transition-colors font-medium text-sm">
                    <i class="fas fa-user-cog w-5 text-center"></i> Pengaturan Profil
                </a>
                <a href="../component/admin_logout.php" onclick="return confirm('Yakin ingin keluar?')" class="flex items-center gap-3 w-full px-4 py-2.5 text-red-400 hover:bg-red-500/10 rounded-xl transition-colors font-medium text-sm">
                    <i class="fas fa-sign-out-alt w-5 text-center"></i> Logout
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</header>

<div class="h-20 w-full shrink-0 lg:hidden hidden"></div>

<script>
    // Inisialisasi Elemen DOM
    const userBtn = document.getElementById('user-btn');
    const profileDropdown = document.getElementById('profile-dropdown');
    
    const toggleBtn = document.getElementById('mobileMenuBtn');
    const sidebarContainer = document.getElementById('sidebar-container');
    const sidebarBackdrop = document.getElementById('sidebar-backdrop');
    const closeSidebarBtn = document.getElementById('close-sidebar-btn');

    // 1. Logika Toggle Dropdown Profile Navbar
    if (userBtn && profileDropdown) {
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation(); // Mencegah klik menyebar ke dokumen
            profileDropdown.classList.toggle('hidden');
        });
        
        // Tutup dropdown jika klik di luar area profil
        document.addEventListener('click', (e) => {
            if (!userBtn.contains(e.target) && !profileDropdown.contains(e.target)) {
                profileDropdown.classList.add('hidden');
            }
        });
    }

    // 2. Logika Toggle Sidebar Responsive (Mobile)
    function toggleSidebar() {
        if(sidebarContainer) sidebarContainer.classList.toggle('-translate-x-full');
        if(sidebarBackdrop) sidebarBackdrop.classList.toggle('hidden');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', toggleSidebar);
    if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', toggleSidebar);
</script>