<?php
// ============================================
// MENU PAGE - COFFEE CORNER
// Halaman menu kopi premium dengan validasi stok (Luxury Redesign)
// ============================================

include 'component/user_header.php';

// ============================================
// CEK LOGIN UNTUK TAMBAH KE KERANJANG
// ============================================
$user_id = '';
if (isset($_COOKIE['user_id'])) {
    $user_id = $_COOKIE['user_id'];
}

// ============================================
// AMBIL PRODUK DARI DATABASE
// ============================================

// Search filter
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Hanya tampilkan produk dengan status active DAN stock > 0
$query = "SELECT p.*, c.name as category_name, c.slug as category_slug 
          FROM `products` p 
          LEFT JOIN `categories` c ON p.category_id = c.category_id 
          WHERE p.status = 'active' AND p.stock > 0";
$params = [];

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.product_detail LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY p.id DESC";

$select_filtered = $conn->prepare($query);
$select_filtered->execute($params);
$filtered_products = $select_filtered->fetchAll(PDO::FETCH_ASSOC);

// Best seller hanya dari produk yang stoknya > 0
$select_best_seller = $conn->prepare("
    SELECT p.*, c.name as category_name, SUM(o.qty) as total_sold 
    FROM `products` p 
    LEFT JOIN `orders` o ON p.id = o.product_id 
    LEFT JOIN `categories` c ON p.category_id = c.category_id
    WHERE p.status = 'active' AND p.stock > 0 
    GROUP BY p.id 
    ORDER BY total_sold DESC 
    LIMIT 4
");
$select_best_seller->execute();
$best_seller_products = $select_best_seller->fetchAll(PDO::FETCH_ASSOC);

// Ambil wishlist user
$user_wishlist = [];
if (!empty($user_id)) {
    $get_wishlist = $conn->prepare("SELECT product_id FROM `wishlist` WHERE user_id = ?");
    $get_wishlist->execute([$user_id]);
    $user_wishlist = $get_wishlist->fetchAll(PDO::FETCH_COLUMN);
}
?>

<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    espresso: '#3B2A22',
                    gold: '#D4A574',
                    roast: '#1A1A1A',
                    surface: '#27272A',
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
    /* Premium Animations & Utilities */
    body { background-color: #1A1A1A; color: #FAFAFA; scroll-behavior: smooth; }
    
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.15); }
    }
    .animate-slow-zoom { animation: slowZoom 25s ease-in-out infinite alternate; }

    @keyframes scrollIndicator {
        0% { transform: translateY(-100%); opacity: 0; }
        50% { opacity: 1; }
        100% { transform: translateY(100%); opacity: 0; }
    }
    .animate-scroll-line { animation: scrollIndicator 2s cubic-bezier(0.65, 0, 0.35, 1) infinite; }

    /* Scroll Reveal Classes */
    .reveal-up { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-zoom { opacity: 0; transform: scale(0.95); transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-active { opacity: 1; transform: translate(0) scale(1); }

    /* Glassmorphism & Custom Hide Scrollbar */
    .glass-card {
        background: rgba(39, 39, 42, 0.6);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    
    /* Hover Card Button Reveal */
    .product-card .card-actions {
        opacity: 0;
        transform: translateY(15px);
        transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .product-card:hover .card-actions {
        opacity: 1;
        transform: translateY(0);
    }
</style>

<main class="flex-grow font-inter text-cream bg-roast overflow-hidden antialiased">
    
    <section class="relative h-screen min-h-[600px] flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                 alt="Coffee Menu Hero" 
                 class="w-full h-full object-cover animate-slow-zoom opacity-50">
            <div class="absolute inset-0 bg-gradient-to-b from-roast/90 via-roast/60 to-roast"></div>
        </div>
        
        <div class="relative z-10 container mx-auto px-6 lg:px-12 text-center mt-20">
            <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-8 border border-white/10 reveal-up">
                <span class="w-1.5 h-1.5 bg-gold rounded-full animate-pulse shadow-[0_0_8px_rgba(212,165,116,0.8)]"></span>
                <span class="text-gold text-[11px] font-semibold tracking-[0.2em] uppercase">Artisan Selection</span>
            </div>
            
            <h1 class="text-5xl sm:text-6xl lg:text-8xl font-poppins font-bold text-white mb-6 leading-tight tracking-tight reveal-up" style="transition-delay: 100ms;">
                Explore Our <br>
                <span class="italic text-transparent bg-clip-text bg-gradient-to-r from-gold to-beige font-medium">Signature Coffee.</span>
            </h1>
            
            <p class="text-beige text-lg md:text-xl mb-10 max-w-2xl mx-auto font-light leading-relaxed reveal-up opacity-90" style="transition-delay: 200ms;">
                Temukan berbagai pilihan kopi terbaik yang diracik dengan bahan berkualitas dan cita rasa istimewa. Mahakarya dalam setiap seduhan.
            </p>
        </div>

        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex flex-col items-center gap-3 reveal-up" style="transition-delay: 400ms;">
            <span class="text-beige text-[9px] tracking-[0.3em] uppercase font-semibold">Discover</span>
            <div class="w-[1px] h-12 bg-white/10 overflow-hidden relative">
                <div class="w-full h-full bg-gold absolute top-0 left-0 animate-scroll-line"></div>
            </div>
        </div>
    </section>
    
    <section class="py-10 bg-roast border-b border-white/5 sticky top-[72px] z-40 backdrop-blur-xl bg-roast/80">
        <div class="container mx-auto px-6 lg:px-12">
            
            <div class="max-w-4xl mx-auto mb-8 reveal-up">
                <form action="" method="get" class="relative group shadow-2xl">
                    <div class="absolute inset-y-0 left-6 flex items-center pointer-events-none">
                        <i class="bx bx-search text-white/40 text-xl group-focus-within:text-gold transition-colors duration-300"></i>
                    </div>
                    <input type="text" name="search" placeholder="Cari varian kopi atau metode seduh..." 
                           value="<?= htmlspecialchars($search); ?>"
                           class="w-full bg-surface border border-white/10 rounded-full py-4 pl-14 pr-36 text-cream placeholder-white/40 focus:outline-none focus:border-gold/50 focus:bg-surface/80 transition-all duration-300 text-sm md:text-base font-light shadow-inner">
                    <button type="submit" 
                            class="absolute right-2 top-1/2 -translate-y-1/2 bg-gold hover:bg-cream text-espresso font-poppins font-semibold uppercase tracking-widest px-8 py-2.5 rounded-full transition-all duration-300 text-xs shadow-[0_5px_15px_rgba(212,165,116,0.2)]">
                        Search
                    </button>
                </form>
            </div>

            <div class="flex overflow-x-auto gap-3 pb-4 no-scrollbar max-w-4xl mx-auto reveal-up" style="transition-delay: 100ms;">
                <a href="menu.php" class="shrink-0 px-6 py-2.5 rounded-full bg-gold text-espresso font-poppins text-xs font-semibold uppercase tracking-widest transition-all">All Menu</a>
                <a href="#" class="shrink-0 px-6 py-2.5 rounded-full border border-white/10 text-beige font-poppins text-xs font-medium uppercase tracking-widest hover:border-gold hover:text-gold transition-all">Espresso</a>
                <a href="#" class="shrink-0 px-6 py-2.5 rounded-full border border-white/10 text-beige font-poppins text-xs font-medium uppercase tracking-widest hover:border-gold hover:text-gold transition-all">Latte</a>
                <a href="#" class="shrink-0 px-6 py-2.5 rounded-full border border-white/10 text-beige font-poppins text-xs font-medium uppercase tracking-widest hover:border-gold hover:text-gold transition-all">Cappuccino</a>
                <a href="#" class="shrink-0 px-6 py-2.5 rounded-full border border-white/10 text-beige font-poppins text-xs font-medium uppercase tracking-widest hover:border-gold hover:text-gold transition-all">Mocha</a>
                <a href="#" class="shrink-0 px-6 py-2.5 rounded-full border border-white/10 text-beige font-poppins text-xs font-medium uppercase tracking-widest hover:border-gold hover:text-gold transition-all">Non Coffee</a>
            </div>
        </div>
    </section>

    <?php if (count($best_seller_products) > 0 && empty($search)): ?>
    <section class="py-24 bg-surface/30 relative">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="flex flex-col md:flex-row justify-between items-end mb-16 gap-6 reveal-up">
                <div class="max-w-lg">
                    <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase mb-4 block">Top Picks</span>
                    <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white">
                        Best Sellers
                    </h2>
                </div>
                <p class="text-beige font-light max-w-sm opacity-80 md:text-right">
                    Koleksi teratas yang paling diminati oleh para penikmat kopi sejati.
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <?php foreach($best_seller_products as $index => $product): 
                    $stock = $product['stock'];
                    $is_last_stock = ($stock == 1);
                ?>
                <div class="glass-card rounded-[2rem] overflow-hidden group hover:-translate-y-3 transition-all duration-500 hover:border-gold/40 hover:shadow-[0_20px_40px_rgba(0,0,0,0.5)] flex flex-col reveal-up" style="transition-delay: <?= $index * 100 ?>ms;">
                    <div class="relative h-64 overflow-hidden bg-espresso/50">
                        <img src="uploaded_files/<?= htmlspecialchars($product['image']); ?>" 
                             alt="<?= htmlspecialchars($product['name']); ?>" 
                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out opacity-90 group-hover:opacity-100"
                             onerror="this.src='https://placehold.co/600x800/27272A/D4A574?text=Coffee'">
                        <div class="absolute inset-0 bg-gradient-to-t from-roast/90 via-transparent to-transparent opacity-80"></div>
                        
                        <div class="absolute top-4 left-4 bg-gold text-espresso text-[10px] font-bold tracking-widest uppercase px-3 py-1.5 rounded-full shadow-[0_5px_15px_rgba(212,165,116,0.3)]">
                            #<?= $index + 1 ?> Popular
                        </div>
                    </div>
                    
                    <div class="p-6 flex flex-col flex-grow relative z-10 -mt-6">
                        <h3 class="font-poppins font-semibold text-white text-xl mb-1 truncate group-hover:text-gold transition-colors">
                            <?= htmlspecialchars($product['name']); ?>
                        </h3>
                        <div class="flex items-center gap-1 mb-4 text-gold text-xs">
                            <i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star-half"></i>
                            <span class="text-white/50 ml-1">(<?= rand(120, 500) ?>)</span>
                        </div>
                        
                        <div class="flex items-center justify-between mt-auto pt-4 border-t border-white/10">
                            <span class="text-gold font-semibold text-lg">
                                Rp <?= number_format($product['price'], 0, ',', '.'); ?>
                            </span>
                            <button onclick="addToCart('<?= $product['id']; ?>', '<?= $product['price']; ?>', this, <?= $stock; ?>)" 
                                    class="add-to-cart-btn w-10 h-10 bg-white/5 border border-white/20 rounded-full flex items-center justify-center text-white hover:bg-gold hover:border-gold hover:text-espresso transition-all duration-300 shadow-lg"
                                    title="Add to Cart">
                                <i class="bx bx-plus text-xl"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <section id="menu-section" class="py-32 bg-roast">
        <div class="container mx-auto px-6 lg:px-12">
            
            <?php if (count($filtered_products) > 0): ?>
            <div class="flex flex-col items-center text-center max-w-2xl mx-auto mb-20 reveal-up">
                <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase mb-4">Complete Collection</span>
                <h2 class="text-4xl md:text-5xl font-poppins font-bold text-white mb-6">
                    <?= !empty($search) ? 'Search Results' : 'Our Menu' ?>
                </h2>
                <div class="w-12 h-[2px] bg-gold mb-6"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8 lg:gap-10">
                <?php foreach($filtered_products as $index => $product): 
                    $is_in_wishlist = in_array($product['id'], $user_wishlist);
                    $stock = $product['stock'];
                    $is_last_stock = ($stock == 1);
                    $is_low_stock = ($stock <= 5 && $stock > 1);
                    
                    // Mock Badge logic for UI Premium feel
                    $badges = ['New', 'Limited', 'Signature'];
                    $badge = (!empty($search)) ? '' : (($index % 4 == 0) ? $badges[array_rand($badges)] : '');
                ?>
                <div class="product-card group bg-surface rounded-[2rem] overflow-hidden shadow-lg hover:shadow-[0_20px_50px_rgba(0,0,0,0.6)] transition-all duration-500 hover:-translate-y-2 border border-white/5 flex flex-col reveal-zoom">
                    
                    <div class="relative aspect-[4/5] overflow-hidden bg-espresso/30">
                        <img src="uploaded_files/<?= htmlspecialchars($product['image']); ?>" 
                             alt="<?= htmlspecialchars($product['name']); ?>" 
                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 ease-out opacity-80 group-hover:opacity-100"
                             onerror="this.src='https://placehold.co/600x800/1A1A1A/D4A574?text=Coffee'">
                        
                        <div class="absolute inset-0 bg-gradient-to-t from-roast via-roast/40 to-transparent opacity-60 group-hover:opacity-90 transition-opacity duration-500"></div>
                        
                        <div class="absolute top-5 right-5 z-20">
                            <button onclick="toggleWishlist('<?= $product['id']; ?>', this)" 
                                    class="w-10 h-10 bg-black/40 backdrop-blur-md rounded-full flex items-center justify-center border border-white/10 transition-all duration-300 hover:bg-white/20 hover:scale-110">
                                <i class="bx <?= $is_in_wishlist ? 'bxs-heart text-red-500' : 'bx-heart text-white'; ?> text-xl transition-colors drop-shadow-md"></i>
                            </button>
                        </div>
                        
                        <div class="absolute top-5 left-5 z-20 flex flex-col gap-2">
                            <?php if (!empty($product['category_name'])): ?>
                                <div class="bg-black/40 backdrop-blur-md border border-white/10 text-white text-[9px] font-bold tracking-widest uppercase px-3 py-1.5 rounded-full w-max">
                                    <?= htmlspecialchars($product['category_name']); ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($badge): ?>
                                <div class="bg-gold/90 backdrop-blur-md text-espresso text-[9px] font-bold tracking-widest uppercase px-3 py-1.5 rounded-full w-max shadow-md">
                                    <?= $badge ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="absolute bottom-24 left-5 z-20">
                            <?php if ($is_last_stock): ?>
                                <div class="bg-red-500/20 backdrop-blur-md text-red-400 border border-red-500/30 text-[10px] font-semibold tracking-wider uppercase px-3 py-1 rounded-full flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-pulse"></span>
                                    Only 1 Left
                                </div>
                            <?php elseif ($is_low_stock): ?>
                                <div class="bg-gold/20 backdrop-blur-md text-gold border border-gold/30 text-[10px] font-semibold tracking-wider uppercase px-3 py-1 rounded-full flex items-center gap-1.5">
                                    Stock: <?= $stock; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-actions absolute bottom-6 left-5 right-5 z-20 flex gap-3">
                            <a href="product-detail.php?id=<?= $product['id']; ?>" 
                               class="flex-1 bg-white/10 backdrop-blur-md border border-white/20 text-white font-poppins font-medium py-3 rounded-xl text-center hover:bg-white/20 transition-colors text-xs uppercase tracking-widest">
                                View
                            </a>
                            <button onclick="addToCart('<?= $product['id']; ?>', '<?= $product['price']; ?>', this, <?= $stock; ?>)" 
                                    class="add-to-cart-btn flex-1 bg-gold hover:bg-cream text-espresso font-poppins font-semibold py-3 rounded-xl transition-colors text-xs uppercase tracking-widest flex items-center justify-center shadow-[0_5px_15px_rgba(212,165,116,0.3)]"
                                    data-product-id="<?= $product['id']; ?>">
                                Add to Cart
                            </button>
                        </div>
                    </div>
                    
                    <div class="p-6 flex flex-col flex-grow relative z-10">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="text-xl font-poppins font-semibold text-white group-hover:text-gold transition-colors truncate pr-4">
                                <?= htmlspecialchars($product['name']); ?>
                            </h3>
                            <div class="flex items-center text-gold text-[10px] pt-1">
                                <i class="bx bxs-star"></i><span class="ml-1 font-semibold">4.9</span>
                            </div>
                        </div>
                        
                        <p class="text-beige/60 text-sm mb-4 line-clamp-2 font-light flex-grow leading-relaxed">
                            <?= htmlspecialchars($product['product_detail']); ?>
                        </p>
                        
                        <div class="mt-auto pt-4 border-t border-white/5">
                            <span class="text-white font-poppins font-medium text-lg tracking-wide">
                                Rp <?= number_format($product['price'], 0, ',', '.'); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php else: ?>
            <div class="text-center py-32 bg-surface/30 rounded-[3rem] border border-white/5 max-w-3xl mx-auto reveal-up">
                <div class="w-24 h-24 mx-auto bg-roast rounded-full flex items-center justify-center mb-8 border border-white/10 shadow-inner">
                    <i class="bx bx-coffee-togo text-5xl text-gold opacity-50"></i>
                </div>
                <h3 class="text-3xl font-poppins font-semibold text-white mb-4">No Brews Found</h3>
                <p class="text-beige font-light mb-8 max-w-md mx-auto opacity-80">Maaf, kami tidak dapat menemukan produk yang sesuai dengan pencarian Anda saat ini. Silakan coba kata kunci lain.</p>
                <a href="menu.php" class="inline-block bg-white/5 border border-white/10 text-white hover:text-gold hover:border-gold font-poppins text-sm uppercase tracking-widest px-8 py-3.5 rounded-full transition-all duration-300">
                    Reset Filter
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>
    
    <section class="relative py-32 overflow-hidden border-t border-white/5">
        <div class="absolute inset-0 bg-gradient-to-br from-espresso via-roast to-roast z-0"></div>
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03] z-0"></div>
        
        <div class="container mx-auto px-6 lg:px-12 text-center relative z-10">
            <div class="max-w-4xl mx-auto glass-card rounded-[3rem] p-12 md:p-20 reveal-zoom border-gold/10">
                <i class="bx bxs-quote-left text-gold text-4xl mb-6 opacity-40"></i>
                <h2 class="text-4xl md:text-5xl lg:text-6xl font-poppins font-bold text-white mb-6">
                    Ready For Your <br><span class="italic text-gold font-light">Perfect Cup?</span>
                </h2>
                <p class="text-beige font-light mb-12 max-w-xl mx-auto text-lg opacity-80">
                    Nikmati pengalaman kopi terbaik bersama CoffieCorner. Setiap tetes adalah mahakarya yang siap menyempurnakan hari Anda.
                </p>
                <div class="flex flex-col sm:flex-row justify-center gap-6">
                    <a href="#menu-section" 
                       class="inline-flex items-center justify-center gap-2 bg-gold hover:bg-cream text-espresso font-poppins font-semibold uppercase tracking-widest px-10 py-5 rounded-full transition-all duration-300 hover:scale-105 shadow-[0_10px_30px_rgba(212,165,116,0.2)]">
                        Order Now
                    </a>
                    <a href="contact_us.php" 
                       class="inline-flex items-center justify-center gap-2 bg-transparent hover:bg-white/5 text-white font-poppins font-semibold uppercase tracking-widest px-10 py-5 rounded-full transition-all duration-300 border border-white/20 hover:border-gold hover:text-gold hover:scale-105">
                        Contact Us
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <div id="cartToast" class="fixed bottom-8 right-8 bg-surface/90 backdrop-blur-xl text-white px-6 py-4 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.5)] flex items-center gap-4 z-50 transform translate-x-[150%] transition-transform duration-500 ease-out border border-white/10">
        <div class="w-10 h-10 rounded-full bg-gold/20 flex items-center justify-center border border-gold/30">
            <i class="bx bx-check text-gold text-xl"></i>
        </div>
        <span class="text-sm font-poppins font-medium tracking-wide">Ditambahkan ke keranjang</span>
    </div>
    
    <div id="wishlistToast" class="fixed bottom-8 right-8 px-6 py-4 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.5)] flex items-center gap-4 z-50 transform translate-x-[150%] transition-transform duration-500 ease-out border backdrop-blur-xl"></div>
    
</main>

<style>
    /* Utility for Cart Loading Button Spin */
    .btn-loading {
        opacity: 0.8;
        pointer-events: none;
    }
    .btn-loading i {
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
</style>

<script>
    // Reveal Animation Setup
    document.addEventListener("DOMContentLoaded", function() {
        const observerOptions = {
            root: null,
            rootMargin: '0px',
            threshold: 0.1
        };

        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('reveal-active');
                    observer.unobserve(entry.target); 
                }
            });
        }, observerOptions);

        const revealElements = document.querySelectorAll('.reveal-up, .reveal-zoom');
        revealElements.forEach(el => observer.observe(el));
    });
    
    // Toggle Wishlist (PHP Logic Integration Maintained)
    async function toggleWishlist(productId, buttonElement) {
        <?php if (!isset($_COOKIE['user_id'])): ?>
            window.location.href = 'login.php';
            return;
        <?php endif; ?>
        
        const icon = buttonElement.querySelector('i');
        const originalClass = icon.className;
        
        icon.className = 'bx bx-loader-alt bx-spin text-xl text-white';
        buttonElement.disabled = true;
        
        try {
            const response = await fetch('ajax_add_to_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ product_id: productId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                if (data.action === 'added') {
                    icon.className = 'bx bxs-heart text-red-500 text-xl transition-colors drop-shadow-md';
                    showWishlistToast('Disimpan ke wishlist', 'success');
                } else {
                    icon.className = 'bx bx-heart text-white text-xl transition-colors drop-shadow-md';
                    showWishlistToast('Dihapus dari wishlist', 'info');
                }
                updateWishlistCount(data.wishlist_count);
            } else {
                icon.className = originalClass;
                showWishlistToast(data.message || 'Gagal, silakan coba lagi', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            icon.className = originalClass;
            showWishlistToast('Terjadi kesalahan, silakan coba lagi', 'error');
        } finally {
            buttonElement.disabled = false;
        }
    }
    
    // Add to Cart Function (PHP Logic Integration Maintained)
    async function addToCart(productId, price, buttonElement, currentStock) {
        <?php if (!isset($_COOKIE['user_id'])): ?>
            window.location.href = 'login.php';
            return;
        <?php endif; ?>
        
        if (buttonElement.disabled) return;
        
        if (currentStock === 1) {
            const confirmAdd = confirm(`⚠️ PERHATIAN! Stok produk ini hanya tersisa 1 item.\n\nApakah Anda yakin ingin memesan sekarang?`);
            if (!confirmAdd) return;
        }
        
        const originalText = buttonElement.innerHTML;
        buttonElement.innerHTML = '<i class="bx bx-loader-alt bx-spin text-xl"></i>'; 
        buttonElement.disabled = true;
        buttonElement.classList.add('btn-loading');
        
        try {
            const response = await fetch('ajax_add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: 1
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                showToast();
                updateCartCount(data.cart_count);
                
                buttonElement.innerHTML = '<i class="bx bx-check text-xl"></i>';
                setTimeout(() => {
                    buttonElement.innerHTML = originalText;
                    buttonElement.disabled = false;
                    buttonElement.classList.remove('btn-loading');
                }, 2000);
            } else {
                if (data.message.includes('habis') || data.message.includes('stok')) {
                    alert('⚠️ ' + data.message + ' Halaman akan dimuat ulang.');
                    location.reload();
                } else {
                    alert('Gagal: ' + data.message);
                }
                buttonElement.innerHTML = originalText;
                buttonElement.disabled = false;
                buttonElement.classList.remove('btn-loading');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Terjadi kesalahan, silakan coba lagi');
            buttonElement.innerHTML = originalText;
            buttonElement.disabled = false;
            buttonElement.classList.remove('btn-loading');
        }
    }
    
    // Show Toast Notifications
    function showToast() {
        const toast = document.getElementById('cartToast');
        toast.classList.remove('translate-x-[150%]');
        
        setTimeout(() => {
            toast.classList.add('translate-x-[150%]');
        }, 3000);
    }
    
    // Show Wishlist Toast (Refined for Dark Luxury)
    function showWishlistToast(message, type) {
        const toast = document.getElementById('wishlistToast');
        
        let bgClass, iconClass, iconBg;
        if (type === 'success') {
            bgClass = 'bg-surface/90 text-white border-white/10';
            iconClass = 'bx-heart text-gold';
            iconBg = 'bg-gold/20 border border-gold/30';
        } else if (type === 'error') {
            bgClass = 'bg-red-900/90 text-white border-red-500/50';
            iconClass = 'bx-x text-white';
            iconBg = 'bg-red-500/50';
        } else {
            bgClass = 'bg-surface/90 text-white border-white/10';
            iconClass = 'bx-info-circle text-white/70';
            iconBg = 'bg-white/10';
        }
        
        toast.className = `fixed bottom-8 right-8 ${bgClass} px-6 py-4 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.5)] flex items-center gap-4 z-50 transform translate-x-[150%] transition-transform duration-500 ease-out border backdrop-blur-xl`;
        
        toast.innerHTML = `
            <div class="w-10 h-10 rounded-full ${iconBg} flex items-center justify-center shrink-0">
                <i class="bx ${iconClass} text-xl"></i>
            </div>
            <span class="text-sm font-poppins font-medium tracking-wide">${message}</span>
        `;
        
        void toast.offsetWidth; // Force reflow
        
        toast.classList.remove('translate-x-[150%]');
        setTimeout(() => { toast.classList.add('translate-x-[150%]'); }, 3000);
    }
    
    // Update Badge Counts
    function updateCartCount(count) {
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
    
    function updateWishlistCount(count) {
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

<?php include 'component/footer.php'; ?>