<?php
// ============================================
// USER HEADER - COFFEE CORNER
// Header untuk halaman customer/frontend (Premium Redesign)
// ============================================

// Pastikan session dimulai dengan aman
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user_id ada di cookie, dan sanitasi input (Best Practice Keamanan)
$user_id = '';
if (isset($_COOKIE['user_id'])) {
    $user_id = htmlspecialchars($_COOKIE['user_id'], ENT_QUOTES, 'UTF-8');
}

// Koneksi database (menggunakan include_once agar tidak terjadi re-declare error)
include_once 'conect.php';

// Inisialisasi variabel untuk menghindari "Undefined variable error" 
$total_wishlist_items = 0;
$total_cart_items = 0;
$fetch_profile = null;
$is_logged_in = false;

// Ambil data HANYA jika user terdeteksi
if (!empty($user_id)) {
    // Hitung jumlah wishlist
    $count_wishlist_item = $conn->prepare("SELECT * FROM `wishlist` WHERE user_id = ?");
    $count_wishlist_item->execute([$user_id]);
    $total_wishlist_items = $count_wishlist_item->rowCount();

    // Hitung jumlah cart
    $count_cart_item = $conn->prepare("SELECT * FROM `cart` WHERE user_id = ?");
    $count_cart_item->execute([$user_id]);
    $total_cart_items = $count_cart_item->rowCount();

    // Ambil data profil user untuk dropdown
    $select_profile = $conn->prepare("SELECT * FROM `users` WHERE user_id = ?");
    $select_profile->execute([$user_id]);
    if ($select_profile->rowCount() > 0) {
        $is_logged_in = true;
        $fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);
    }
}

// Mendapatkan nama halaman saat ini untuk indikator Active Menu
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coffee Corner - Premium Roastery</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        poppins: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        espresso: '#3B2A22',
                        gold: '#D4A574',
                        roast: '#1A1A1A',
                        cream: '#FAFAFA',
                        beige: '#E8DCCB',
                    }
                }
            }
        }
    </script>
    
    <style>
        /* Custom Scrollbar Premium */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #1A1A1A; }
        ::-webkit-scrollbar-thumb { background: #3B2A22; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #D4A574; }
        
        /* Smooth Glow Transition */
        .hover-glow:hover {
            text-shadow: 0 0 15px rgba(212, 165, 116, 0.4);
        }
    </style>
</head>
<body class="bg-roast antialiased text-cream selection:bg-gold selection:text-roast">

<header id="mainHeader" class="fixed top-0 inset-x-0 z-50 w-full transition-all duration-500 bg-transparent py-2">
    <nav class="max-w-7xl mx-auto px-6 lg:px-12">
        <div class="flex items-center justify-between h-20">
            
            <a href="home.php" class="flex items-center gap-3 group transition-transform duration-300 hover:scale-105 z-50">
                <div class="w-10 h-10 bg-transparent border border-white/20 rounded-xl flex items-center justify-center shadow-[0_0_15px_rgba(212,165,116,0)] group-hover:shadow-[0_0_15px_rgba(212,165,116,0.3)] group-hover:border-gold/50 transition-all duration-500 backdrop-blur-sm">
                    <i class='bx bxs-coffee-bean text-2xl text-cream group-hover:text-gold transition-colors duration-500'></i>
                </div>
                <div class="flex flex-col">
                    <h1 class="text-cream text-xl lg:text-2xl font-poppins font-bold tracking-tight leading-none group-hover:text-gold transition-colors duration-500 hover-glow">
                        Coffie<span class="font-light italic text-beige">Corner</span>
                    </h1>
                </div>
            </a>
            
            <div class="hidden lg:flex items-center gap-10">
                <?php
                $nav_items = [
                    'home.php' => 'Beranda',
                    'about-us.php' => 'Tentang Kami',
                    'menu.php' => 'Menu',
                    'orders.php' => 'Pesanan',
                    'contact_us.php' => 'Kontak'
                ];
                
                foreach ($nav_items as $url => $label):
                    $is_active = ($current_page == $url);
                ?>
                <a href="<?= $url; ?>" 
                   class="relative group font-inter text-[13px] font-medium tracking-[0.15em] uppercase transition-colors duration-300 <?= $is_active ? 'text-gold' : 'text-cream hover:text-gold' ?>">
                    <?= $label; ?>
                    <span class="absolute -bottom-2 left-0 h-[2px] bg-gradient-to-r from-gold to-[#E8DCCB] transition-all duration-300 ease-out <?= $is_active ? 'w-full opacity-100' : 'w-0 opacity-0 group-hover:w-full group-hover:opacity-100' ?>"></span>
                </a>
                <?php endforeach; ?>
            </div>
            
            <div class="flex items-center gap-5 lg:gap-7 z-50">
                
                <div class="relative hidden sm:flex items-center group">
                    <form action="search_product.php" method="post" class="relative flex items-center justify-end">
                        <input type="text" name="search_product" placeholder="Cari kopi..." maxlength="100" required 
                               class="w-0 group-hover:w-56 lg:group-hover:w-64 bg-transparent border-b border-transparent group-hover:border-gold/50 py-1.5 pl-8 pr-2 text-cream placeholder-transparent group-hover:placeholder-gray-400 focus:outline-none focus:border-gold transition-all duration-500 cursor-pointer focus:cursor-text text-sm opacity-0 group-hover:opacity-100 focus:w-56 lg:focus:w-64 focus:opacity-100 font-light">
                        <button type="submit" class="absolute right-0 top-1/2 -translate-y-1/2 text-cream group-hover:text-gold transition-colors duration-300 pointer-events-none group-hover:pointer-events-auto hover:scale-110 flex items-center justify-center w-8 h-8 group-hover:right-auto group-hover:left-0">
                            <i class="bx bx-search text-2xl drop-shadow-md"></i>
                        </button>
                    </form>
                </div>
                
                <a href="wishlist.php" class="relative text-cream hover:text-gold transition-all duration-300 hover:scale-110 hover:drop-shadow-[0_0_8px_rgba(212,165,116,0.5)]">
                    <i class="bx bx-heart text-2xl drop-shadow-md"></i>
                    <?php if ($total_wishlist_items > 0): ?>
                    <span class="absolute -top-1.5 -right-2 bg-gold text-espresso text-[10px] font-bold h-4 w-4 rounded-full flex items-center justify-center shadow-[0_0_10px_rgba(212,165,116,0.5)]">
                        <?= $total_wishlist_items ?>
                    </span>
                    <?php endif; ?>
                </a>
                
                <a href="cart.php" class="relative text-cream hover:text-gold transition-all duration-300 hover:scale-110 hover:drop-shadow-[0_0_8px_rgba(212,165,116,0.5)]">
                    <i class="bx bx-shopping-bag text-2xl drop-shadow-md"></i>
                    <?php if ($total_cart_items > 0): ?>
                    <span class="absolute -top-1.5 -right-2 bg-cream text-espresso text-[10px] font-bold h-4 w-4 rounded-full flex items-center justify-center shadow-[0_0_10px_rgba(250,250,250,0.3)]">
                        <?= $total_cart_items ?>
                    </span>
                    <?php endif; ?>
                </a>

                <div class="hidden sm:block h-5 w-px bg-white/20"></div>
                
                <div class="relative hidden sm:block">
                    <button id="userDropdownBtn" class="flex items-center gap-2 hover:scale-105 transition-transform duration-300 focus:outline-none">
                        <?php if ($is_logged_in && $fetch_profile && !empty($fetch_profile['image'])): ?>
                            <img src="../uploaded_files/<?= htmlspecialchars($fetch_profile['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="Profile" class="w-9 h-9 rounded-full object-cover border border-white/20 shadow-[0_0_10px_rgba(0,0,0,0.5)] hover:border-gold transition-colors">
                        <?php else: ?>
                            <div class="w-9 h-9 rounded-full bg-white/10 backdrop-blur-sm border border-white/20 flex items-center justify-center hover:border-gold transition-colors shadow-[0_0_10px_rgba(0,0,0,0.5)]">
                                <i class="bx bx-user text-lg text-cream"></i>
                            </div>
                        <?php endif; ?>
                    </button>
                    
                    <div id="userDropdown" class="absolute right-0 mt-6 w-72 bg-black/60 backdrop-blur-2xl border border-white/10 rounded-[1.5rem] shadow-[0_20px_40px_rgba(0,0,0,0.5)] opacity-0 invisible translate-y-4 transition-all duration-400 z-50 overflow-hidden">
                        
                        <?php if ($is_logged_in && $fetch_profile): ?>
                            <div class="p-6 border-b border-white/5 text-center relative overflow-hidden">
                                <div class="absolute inset-0 bg-gradient-to-br from-gold/10 to-transparent"></div>
                                <h3 class="relative text-white font-poppins font-semibold text-lg truncate tracking-wide"><?= htmlspecialchars($fetch_profile['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p class="relative text-beige font-light text-xs truncate mt-1 opacity-80"><?= htmlspecialchars($fetch_profile['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div class="p-3">
                                <a href="profile.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-cream hover:bg-white/5 hover:text-gold rounded-xl transition-colors duration-300">
                                    <i class="bx bx-user-circle text-xl"></i> Profil Saya
                                </a>
                                <a href="orders.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-cream hover:bg-white/5 hover:text-gold rounded-xl transition-colors duration-300">
                                    <i class="bx bx-receipt text-xl"></i> Pesanan
                                </a>
                                <div class="h-px bg-white/5 my-2"></div>
                                <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?')" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-red-400 hover:bg-red-500/10 hover:text-red-300 rounded-xl transition-colors duration-300">
                                    <i class="bx bx-log-out text-xl"></i> Keluar
                                </a>
                            </div>

                        <?php else: ?>
                            <div class="p-8 text-center">
                                <div class="w-16 h-16 bg-gradient-to-tr from-gold/20 to-transparent border border-gold/30 rounded-full flex items-center justify-center mx-auto mb-4 text-gold shadow-[0_0_20px_rgba(212,165,116,0.15)]">
                                    <i class="bx bx-coffee-togo text-3xl"></i>
                                </div>
                                <h3 class="text-white font-poppins font-semibold text-lg mb-2">Halo, Penikmat Kopi</h3>
                                <p class="text-beige font-light text-xs mb-6 opacity-70">Masuk untuk menyimpan kopi favorit Anda dan mendapatkan penawaran eksklusif.</p>
                                
                                <div class="flex flex-col gap-3">
                                    <a href="login.php" class="w-full flex items-center justify-center gap-2 bg-gold text-espresso font-semibold tracking-widest uppercase text-xs py-3.5 rounded-xl hover:bg-cream transition-all duration-300 shadow-[0_5px_15px_rgba(212,165,116,0.2)] hover:shadow-[0_5px_15px_rgba(250,250,250,0.3)]">
                                        <i class="bx bx-log-in-circle text-lg"></i> Sign In
                                    </a>
                                    <a href="register.php" class="w-full text-beige text-xs hover:text-gold transition-colors duration-300 mt-2 font-medium">
                                        Belum punya akun? <span class="underline underline-offset-4">Register</span>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <button id="mobileMenuBtn" class="lg:hidden text-cream hover:text-gold transition-transform duration-300 focus:outline-none active:scale-95 drop-shadow-md">
                    <i class="bx bx-menu-alt-right text-3xl"></i>
                </button>
            </div>
        </div>
    </nav>
</header>

<div id="mobileMenuOverlay" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 opacity-0 invisible transition-all duration-500 lg:hidden"></div>

<div id="mobileMenu" class="fixed inset-y-0 right-0 w-80 max-w-[80vw] bg-black/80 backdrop-blur-2xl border-l border-white/10 z-50 transform translate-x-full transition-transform duration-500 flex flex-col lg:hidden shadow-[-20px_0_40px_rgba(0,0,0,0.5)]">
    
    <div class="flex items-center justify-between px-6 py-6 border-b border-white/10">
        <h2 class="text-white font-poppins font-semibold text-lg tracking-wider">Menu</h2>
        <button id="closeMobileBtn" class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-cream hover:text-gold hover:bg-white/10 transition-colors">
            <i class="bx bx-x text-2xl"></i>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto px-6 py-8 flex flex-col space-y-2 no-scrollbar">
        
        <form action="search_product.php" method="post" class="relative mb-6">
            <input type="text" name="search_product" placeholder="Cari kopi..." maxlength="100" required 
                   class="w-full bg-white/5 border border-white/10 rounded-xl py-3 pl-12 pr-4 text-white placeholder-gray-400 focus:outline-none focus:bg-white/10 focus:border-gold/50 transition-all duration-300 text-sm font-light">
            <button type="submit" class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gold transition-colors">
                <i class="bx bx-search text-xl"></i>
            </button>
        </form>
        
        <?php foreach ($nav_items as $url => $label): ?>
            <a href="<?= $url; ?>" class="flex items-center py-3.5 px-4 rounded-xl text-sm font-medium tracking-widest uppercase transition-all duration-300 <?= ($current_page == $url) ? 'bg-gold/10 text-gold border border-gold/20' : 'text-cream hover:bg-white/5 hover:text-gold' ?>">
                <?= $label; ?>
            </a>
        <?php endforeach; ?>
        
        <div class="h-px bg-white/10 my-6"></div>
        
        <?php if($is_logged_in): ?>
            <h3 class="text-xs font-semibold tracking-[0.2em] uppercase text-gray-500 mb-3 px-4">Akun Saya</h3>
            <a href="profile.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-cream hover:bg-white/5 hover:text-gold transition-colors">
                <i class='bx bx-user-circle text-xl'></i> Profil Saya
            </a>
            <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?')" class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium text-red-400 hover:bg-red-500/10 transition-colors mt-2">
                <i class='bx bx-log-out text-xl'></i> Keluar
            </a>
        <?php else: ?>
            <div class="mt-auto pt-6">
                <a href="login.php" class="flex items-center justify-center gap-2 w-full bg-gold text-espresso py-4 rounded-xl font-semibold tracking-widest uppercase text-xs shadow-[0_5px_20px_rgba(212,165,116,0.2)] active:scale-95 transition-transform">
                    <i class='bx bx-log-in-circle text-lg'></i> Sign In
                </a>
                <p class="text-center text-xs text-gray-400 mt-4 font-light">
                    Belum punya akun? <a href="register.php" class="text-gold hover:underline underline-offset-4">Register</a>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        
        // 1. Premium Sticky Navbar Effect on Scroll
        const header = document.getElementById("mainHeader");
        window.addEventListener("scroll", () => {
            if (window.scrollY > 30) {
                header.classList.add("bg-[rgba(0,0,0,0.6)]", "backdrop-blur-xl", "shadow-[0_10px_30px_rgba(0,0,0,0.3)]", "border-b", "border-white/5");
                header.classList.remove("bg-transparent", "py-2");
            } else {
                header.classList.remove("bg-[rgba(0,0,0,0.6)]", "backdrop-blur-xl", "shadow-[0_10px_30px_rgba(0,0,0,0.3)]", "border-b", "border-white/5");
                header.classList.add("bg-transparent", "py-2");
            }
        });

        // 2. Mobile Menu Logic (Full Height Drawer from Right)
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const closeMobileBtn = document.getElementById('closeMobileBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        const overlay = document.getElementById('mobileMenuOverlay');
        let isMobileMenuOpen = false;
        
        const toggleMobileMenu = (e) => {
            if(e) e.stopPropagation();
            isMobileMenuOpen = !isMobileMenuOpen;
            
            if (isMobileMenuOpen) {
                mobileMenu.classList.remove("translate-x-full");
                mobileMenu.classList.add("translate-x-0");
                overlay.classList.remove("opacity-0", "invisible");
                overlay.classList.add("opacity-100", "visible");
                document.body.style.overflow = 'hidden'; // Prevent background scrolling
            } else {
                mobileMenu.classList.remove("translate-x-0");
                mobileMenu.classList.add("translate-x-full");
                overlay.classList.remove("opacity-100", "visible");
                overlay.classList.add("opacity-0", "invisible");
                document.body.style.overflow = '';
            }
        };

        if (mobileMenuBtn && mobileMenu && closeMobileBtn) {
            mobileMenuBtn.addEventListener('click', toggleMobileMenu);
            closeMobileBtn.addEventListener('click', toggleMobileMenu);
            overlay.addEventListener('click', toggleMobileMenu);
        }
        
        // 3. Dropdown Profile Desktop (Premium Fade & Slide)
        const userDropdownBtn = document.getElementById('userDropdownBtn');
        const userDropdown = document.getElementById('userDropdown');
        
        if (userDropdownBtn && userDropdown) {
            userDropdownBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isVisible = !userDropdown.classList.contains('opacity-0');
                
                if (isVisible) {
                    userDropdown.classList.add('opacity-0', 'invisible', 'translate-y-4');
                    userDropdown.classList.remove('opacity-100', 'visible', 'translate-y-0');
                } else {
                    userDropdown.classList.remove('opacity-0', 'invisible', 'translate-y-4');
                    userDropdown.classList.add('opacity-100', 'visible', 'translate-y-0');
                }
            });
            
            // Close dropdown if clicked outside
            document.addEventListener('click', (e) => {
                if (!userDropdownBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                    userDropdown.classList.add('opacity-0', 'invisible', 'translate-y-4');
                    userDropdown.classList.remove('opacity-100', 'visible', 'translate-y-0');
                }
            });
        }
    });
    
    // ============================================ //
    // FUNGSI GLOBAL UNTUK UPDATE CART & WISHLIST   //
    // ============================================ //
    
    // Fungsi ini dipertahankan persis sesuai aslinya untuk kompatibilitas fungsionalitas AJAX cart/wishlist
    window.updateCartCount = function(count) {
        const cartBadge = document.querySelector('a[href="cart.php"] span.absolute');
        if (cartBadge) {
            if (count > 0) {
                cartBadge.textContent = count;
                cartBadge.classList.remove('hidden');
            } else {
                cartBadge.textContent = '0';
                cartBadge.classList.add('hidden');
            }
        }
    }
    
    window.updateWishlistCount = function(count) {
        const wishlistBadge = document.querySelector('a[href="wishlist.php"] span.absolute');
        if (wishlistBadge) {
            if (count > 0) {
                wishlistBadge.textContent = count;
                wishlistBadge.classList.remove('hidden');
            } else {
                wishlistBadge.textContent = '0';
                wishlistBadge.classList.add('hidden');
            }
        }
    }
</script>

</body>
</html>