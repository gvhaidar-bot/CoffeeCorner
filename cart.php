<?php
// ============================================
// CART PAGE - COFFEE CORNER
// Halaman keranjang belanja pelanggan
// REDESIGNED: Luxury Coffee E-Commerce Experience
// ============================================

// Cek apakah user sudah login
if (!isset($_COOKIE['user_id'])) {
    header('Location: login.php');
    exit();
}

include 'component/user_header.php';

$user_id = $_COOKIE['user_id'];

// ============================================
// PERBAIKAN: HAPUS PRODUK YANG STOK HABIS DARI KERANJANG
// ============================================

// Ambil semua produk di keranjang user
$select_cart = $conn->prepare("
    SELECT c.*, p.name as product_name, p.image as product_image, p.price as product_price, p.stock 
    FROM `cart` c 
    LEFT JOIN `products` p ON c.product_id = p.id 
    WHERE c.user_id = ?
    ORDER BY c.id DESC
");
$select_cart->execute([$user_id]);
$cart_raw = $select_cart->fetchAll(PDO::FETCH_ASSOC);

// Filter dan hapus produk yang stoknya habis
$cart_items = [];
$deleted_items = [];

foreach ($cart_raw as $item) {
    // Jika stok habis (<=0) atau produk tidak ditemukan
    if ($item['stock'] <= 0 || $item['product_name'] === null) {
        // Hapus dari database
        $delete_cart = $conn->prepare("DELETE FROM `cart` WHERE id = ? AND user_id = ?");
        $delete_cart->execute([$item['id'], $user_id]);
        $deleted_items[] = $item['product_name'] ?? 'Produk tidak tersedia';
    } else {
        // Jika stok kurang dari quantity yang diminta, sesuaikan quantity
        if ($item['qty'] > $item['stock']) {
            $new_qty = $item['stock'];
            $update_qty = $conn->prepare("UPDATE `cart` SET qty = ? WHERE id = ? AND user_id = ?");
            $update_qty->execute([$new_qty, $item['id'], $user_id]);
            $item['qty'] = $new_qty;
            $deleted_items[] = $item['product_name'] . " (jumlah disesuaikan menjadi " . $new_qty . ")";
        }
        $cart_items[] = $item;
    }
}

// Hitung statistik keranjang
$total_items = 0;
$total_price = 0;

foreach ($cart_items as $item) {
    $total_items += $item['qty'];
    $total_price += $item['price'] * $item['qty'];
}

// PERBAIKAN: Rekomendasi hanya produk dengan stok > 0
$select_recommended = $conn->prepare("
    SELECT * FROM `products` 
    WHERE status = 'active' AND stock > 0
    ORDER BY RAND() 
    LIMIT 4
");
$select_recommended->execute();
$recommended_products = $select_recommended->fetchAll(PDO::FETCH_ASSOC);

// Tampilkan pesan peringatan jika ada produk yang dihapus
$stock_warning = '';
if (!empty($deleted_items)) {
    $stock_warning = '
    <div class="container mx-auto px-6 lg:px-12 mt-6">
        <div class="bg-gold/10 border border-gold/30 text-gold px-6 py-4 rounded-2xl flex items-start sm:items-center justify-between shadow-sm animate-fade-in gap-4 backdrop-blur-sm">
            <div class="flex items-start sm:items-center gap-3">
                <i class="bx bx-info-circle text-xl mt-0.5 sm:mt-0"></i>
                <div class="text-sm font-medium leading-relaxed">
                    <strong>Pemberitahuan:</strong> 
                    ' . implode(', ', $deleted_items) . ' telah dihapus/disesuaikan dari keranjang karena perubahan ketersediaan stok.
                </div>
            </div>
            <button onclick="this.parentElement.remove()" class="text-gold hover:text-white transition-colors shrink-0">
                <i class="bx bx-x text-2xl"></i>
            </button>
        </div>
    </div>';
}
?>

<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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
    /* Premium Animations & Utilities */
    body { background-color: #111111; color: #FAFAFA; scroll-behavior: smooth; }
    
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.15); }
    }
    .animate-slow-zoom { animation: slowZoom 25s ease-in-out infinite alternate; }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeInScale {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
    
    .animate-fade-in { animation: fadeIn 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    .animate-fade-scale { animation: fadeInScale 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    
    /* Scroll Reveal Classes */
    .reveal-up { opacity: 0; transform: translateY(40px); transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-zoom { opacity: 0; transform: scale(0.95); transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-active { opacity: 1; transform: translate(0) scale(1); }

    /* Glassmorphism */
    .glass-card {
        background: rgba(26, 26, 26, 0.8);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
    .glass-card-premium {
        background: rgba(26, 26, 26, 0.6);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(212, 165, 116, 0.15);
    }
    
    /* Custom Scrollbar */
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    
    /* Product Card Hover Effects */
    .cart-item-card {
        transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .cart-item-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 25px 40px -15px rgba(0, 0, 0, 0.5);
        border-color: rgba(212, 165, 116, 0.3);
    }
    .cart-item-card:hover .product-img {
        transform: scale(1.08);
    }
    
    .product-img {
        transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
    }
    
    /* Quantity Button */
    .qty-btn {
        transition: all 0.2s ease;
    }
    .qty-btn:active {
        transform: scale(0.92);
    }
    
    /* Loading Animation */
    .btn-loading {
        opacity: 0.7;
        pointer-events: none;
    }
    .btn-loading i {
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    
    /* Recommended Card */
    .rec-card {
        transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .rec-card:hover {
        transform: translateY(-8px);
        border-color: rgba(212, 165, 116, 0.4);
        box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.4);
    }
    .rec-card:hover .rec-img {
        transform: scale(1.1);
    }
    .rec-img {
        transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1);
    }
</style>

<main class="flex-grow font-inter text-cream bg-roast overflow-hidden antialiased">
    
    <!-- ============================================ -->
    <!-- HERO SECTION WITH PARALLAX EFFECT -->
    <!-- ============================================ -->
    <section class="relative h-[60vh] min-h-[500px] flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1442512595331-e89e73853f31?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                 alt="Coffee Cart Hero" 
                 class="w-full h-full object-cover animate-slow-zoom opacity-40">
            <div class="absolute inset-0 bg-gradient-to-b from-roast/95 via-roast/70 to-roast"></div>
        </div>
        
        <!-- Decorative Coffee Elements -->
        <div class="absolute inset-0 pointer-events-none z-0">
            <div class="absolute top-20 left-10 w-32 h-32 rounded-full bg-gold/5 blur-3xl"></div>
            <div class="absolute bottom-20 right-10 w-40 h-40 rounded-full bg-gold/5 blur-3xl"></div>
        </div>
        
        <div class="relative z-10 container mx-auto px-6 lg:px-12 text-center">
            <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-8 border border-white/10 reveal-up">
                <i class="bx bx-shopping-bag text-gold text-sm"></i>
                <span class="text-gold text-[11px] font-semibold tracking-[0.2em] uppercase">Secure Checkout</span>
            </div>
            
            <h1 class="text-5xl sm:text-6xl lg:text-7xl font-poppins font-bold text-white mb-6 leading-tight tracking-tight reveal-up" style="transition-delay: 100ms;">
                Your <span class="italic text-transparent bg-clip-text bg-gradient-to-r from-gold to-beige">Coffee</span> Cart
            </h1>
            
            <p class="text-beige text-lg md:text-xl mb-10 max-w-2xl mx-auto font-light leading-relaxed reveal-up opacity-90" style="transition-delay: 200ms;">
                Tinjau pilihan kopi favorit Anda sebelum melanjutkan ke checkout.
            </p>
        </div>
        
        <!-- Scroll Indicator -->
        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex flex-col items-center gap-3 reveal-up" style="transition-delay: 400ms;">
            <span class="text-beige text-[9px] tracking-[0.3em] uppercase font-semibold">Scroll</span>
            <div class="w-[1px] h-12 bg-white/10 overflow-hidden relative">
                <div class="w-full h-full bg-gold absolute top-0 left-0 animate-[scrollIndicator_2s_cubic-bezier(0.65,0,0.35,1)_infinite]"></div>
            </div>
        </div>
    </section>
    
    <style>
        @keyframes scrollIndicator {
            0% { transform: translateY(-100%); opacity: 0; }
            50% { opacity: 1; }
            100% { transform: translateY(100%); opacity: 0; }
        }
    </style>
    
    <!-- Stock Warning Notification -->
    <?= $stock_warning; ?>
    
    <!-- ============================================ -->
    <!-- CART SUMMARY CARDS SECTION -->
    <!-- ============================================ -->
    <section class="relative -mt-16 z-20 pb-8">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 max-w-6xl mx-auto">
                <?php 
                $summary_items = [
                    ['icon' => 'bxs-coffee-togo', 'label' => 'Items In Cart', 'value' => count($cart_items), 'color' => 'from-gold/20 to-gold/5', 'icon_color' => 'text-gold'],
                    ['icon' => 'bxs-package', 'label' => 'Total Quantity', 'value' => $total_items, 'color' => 'from-espresso/50 to-espresso/20', 'icon_color' => 'text-gold'],
                    ['icon' => 'bxs-credit-card', 'label' => 'Estimated Total', 'value' => 'Rp ' . number_format($total_price, 0, ',', '.'), 'color' => 'from-gold/20 to-gold/5', 'icon_color' => 'text-gold'],
                    ['icon' => 'bxs-check-shield', 'label' => 'Ready To Checkout', 'value' => count($cart_items) > 0 ? 'Available' : 'Empty', 'color' => 'from-espresso/50 to-espresso/20', 'icon_color' => count($cart_items) > 0 ? 'text-green-500' : 'text-yellow-500']
                ];
                foreach($summary_items as $index => $item): 
                ?>
                <div class="glass-card-premium rounded-2xl p-5 border border-white/5 hover:border-gold/20 transition-all duration-500 hover:-translate-y-1 reveal-up group" style="transition-delay: <?= $index * 80 ?>ms;">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br <?= $item['color']; ?> flex items-center justify-center">
                            <i class="bx <?= $item['icon']; ?> text-xl <?= $item['icon_color']; ?>"></i>
                        </div>
                        <div>
                            <p class="text-white/40 text-[9px] tracking-widest uppercase font-semibold mb-1"><?= $item['label']; ?></p>
                            <p class="text-xl font-poppins font-semibold text-white"><?= $item['value']; ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- ============================================ -->
    <!-- MAIN CART CONTENT -->
    <!-- ============================================ -->
    <section class="py-12">
        <div class="container mx-auto px-6 lg:px-12 max-w-7xl">
            
            <?php if (count($cart_items) > 0): ?>
            <div class="flex flex-col lg:flex-row gap-10">
                
                <!-- LEFT COLUMN: PRODUCT LIST (70%) -->
                <div class="flex-1 lg:w-[70%] space-y-6">
                    <div class="flex items-center justify-between pb-4 border-b border-white/10">
                        <h2 class="text-xl font-poppins font-semibold text-white">Your Selection</h2>
                        <span class="text-sm font-medium text-white/40"><?= count($cart_items); ?> Products</span>
                    </div>

                    <div class="space-y-5">
                    <?php foreach($cart_items as $index => $item): 
                        $is_low_stock = ($item['stock'] <= 5);
                    ?>
                    <div class="cart-item-card bg-surface rounded-2xl border border-white/5 overflow-hidden reveal-up group" style="transition-delay: <?= $index * 50 ?>ms;">
                        <div class="p-5 sm:p-6">
                            <div class="flex flex-col sm:flex-row gap-6">
                                <!-- Product Image -->
                                <div class="flex-shrink-0 mx-auto sm:mx-0">
                                    <div class="w-32 h-32 sm:w-28 sm:h-28 rounded-xl overflow-hidden bg-roast border border-white/10">
                                        <img src="uploaded_files/<?= htmlspecialchars($item['product_image'] ?? 'default.png'); ?>" 
                                             alt="<?= htmlspecialchars($item['product_name']); ?>"
                                             class="product-img w-full h-full object-cover"
                                             onerror="this.src='https://placehold.co/400x400/1A1A1A/D4A574?text=Coffee'">
                                    </div>
                                </div>
                                
                                <!-- Product Details -->
                                <div class="flex-1 flex flex-col justify-center">
                                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-2 mb-3">
                                        <div>
                                            <h3 class="font-poppins font-semibold text-white text-xl sm:text-lg mb-1 group-hover:text-gold transition-colors">
                                                <?= htmlspecialchars($item['product_name'] ?? 'Produk tidak tersedia'); ?>
                                            </h3>
                                            <?php if ($is_low_stock): ?>
                                                <span class="inline-flex items-center gap-1 text-[10px] bg-gold/10 text-gold px-2.5 py-1 rounded-full font-medium tracking-wide mt-1">
                                                    <i class="bx bx-time text-xs"></i> Only <?= $item['stock']; ?> left
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-gold font-bold text-xl tracking-wide shrink-0">
                                            Rp <?= number_format($item['price'], 0, ',', '.'); ?>
                                        </span>
                                    </div>
                                    
                                    <!-- Quantity Controls & Actions -->
                                    <div class="flex flex-wrap items-center justify-between gap-4 mt-auto pt-4 border-t border-white/10">
                                        <div class="flex items-center gap-4">
                                            <div class="flex items-center bg-roast/50 border border-white/10 rounded-full p-1">
                                                <button onclick="updateQuantity('<?= $item['id']; ?>', 'decrease', <?= $item['stock']; ?>)" 
                                                        class="qty-btn w-8 h-8 rounded-full bg-surface text-white/70 hover:bg-gold hover:text-espresso border border-white/10 hover:border-gold transition-all duration-300 flex items-center justify-center">
                                                    <i class="bx bx-minus text-sm"></i>
                                                </button>
                                                <span id="qty-<?= $item['id']; ?>" class="w-10 text-center font-semibold text-white text-sm">
                                                    <?= $item['qty']; ?>
                                                </span>
                                                <button onclick="updateQuantity('<?= $item['id']; ?>', 'increase', <?= $item['stock']; ?>)" 
                                                        class="qty-btn w-8 h-8 rounded-full bg-surface text-white/70 hover:bg-gold hover:text-espresso border border-white/10 hover:border-gold transition-all duration-300 flex items-center justify-center">
                                                    <i class="bx bx-plus text-sm"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="flex items-center gap-6">
                                            <div class="text-right">
                                                <p class="text-[10px] uppercase tracking-widest text-white/40 font-semibold mb-0.5">Subtotal</p>
                                                <p class="text-white font-semibold text-lg" id="subtotal-<?= $item['id']; ?>">
                                                    Rp <?= number_format($item['price'] * $item['qty'], 0, ',', '.'); ?>
                                                </p>
                                            </div>
                                            <button onclick="removeFromCart('<?= $item['id']; ?>')" 
                                                    class="text-white/30 hover:text-red-500 transition-all duration-300 flex items-center justify-center p-2 rounded-full hover:bg-red-500/10"
                                                    title="Remove Product">
                                                <i class="bx bx-trash text-xl"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    </div>
                    
                    <!-- Back to Menu Link -->
                    <div class="pt-4">
                        <a href="menu.php" 
                           class="inline-flex items-center gap-2 text-white/40 hover:text-gold font-medium transition-all duration-300 text-sm group">
                            <i class="bx bx-left-arrow-alt text-lg group-hover:-translate-x-1 transition-transform"></i>
                            Continue Exploring Menu
                        </a>
                    </div>
                </div>
                
                <!-- RIGHT COLUMN: ORDER SUMMARY (30%) -->
                <div class="lg:w-[30%] shrink-0">
                    <div class="glass-card-premium rounded-3xl border border-gold/10 sticky top-28 animate-fade-scale overflow-hidden">
                        <!-- Gradient top bar -->
                        <div class="h-1 w-full bg-gradient-to-r from-gold/50 via-gold to-gold/50"></div>
                        
                        <div class="p-6">
                            <h3 class="text-2xl font-poppins font-semibold text-white mb-6">
                                Order Summary
                            </h3>
                            
                            <div class="space-y-4 pb-6 border-b border-white/10">
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-white/50">Products</span>
                                    <span id="summary-total-products" class="font-medium text-white"><?= count($cart_items); ?></span>
                                </div>
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-white/50">Total Quantity</span>
                                    <span id="summary-total-items" class="font-medium text-white"><?= $total_items; ?> items</span>
                                </div>
                                <div class="flex justify-between items-center text-sm pt-2">
                                    <span class="text-white/50">Subtotal</span>
                                    <span id="summary-subtotal" class="font-semibold text-gold text-lg tracking-wide">Rp <?= number_format($total_price, 0, ',', '.'); ?></span>
                                </div>
                                <div class="flex justify-between items-center text-sm bg-gold/5 p-3 rounded-xl border border-gold/10">
                                    <span class="text-white/50 flex items-center gap-1.5">
                                        <i class="bx bx-truck text-gold"></i>
                                        Delivery
                                    </span>
                                    <span id="summary-shipping" class="text-xs font-medium italic text-white/40">Calculated at checkout</span>
                                </div>
                            </div>
                            
                            <!-- Promo Code Section (Placeholder for future integration) -->
                            <div class="mt-6 mb-6">
                                <div class="flex gap-2">
                                    <input type="text" 
                                           placeholder="Promo code" 
                                           class="flex-1 bg-roast/50 border border-white/10 rounded-xl px-4 py-3 text-white/70 text-sm placeholder-white/30 focus:outline-none focus:border-gold/50 focus:ring-1 focus:ring-gold/50 transition-all">
                                    <button class="px-5 py-3 bg-gold/10 border border-gold/30 text-gold rounded-xl text-sm font-medium hover:bg-gold hover:text-espresso transition-all duration-300">
                                        Apply
                                    </button>
                                </div>
                                <p class="text-[10px] text-white/30 mt-2 flex items-center gap-1">
                                    <i class="bx bx-gift-card"></i>
                                    Enter promo code for exclusive discounts
                                </p>
                            </div>
                            
                            <!-- Total Payment (Focused) -->
                            <div class="flex justify-between items-end py-4 mb-4 border-t border-white/10 pt-6">
                                <div>
                                    <p class="text-[10px] uppercase tracking-widest font-bold text-white/40 mb-1">Total Payment</p>
                                    <span id="summary-total" class="text-4xl font-poppins font-bold text-gold">Rp <?= number_format($total_price, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                            
                            <!-- Checkout Button (Primary CTA) -->
                            <a href="checkout.php" 
                               class="w-full bg-gradient-to-r from-gold to-gold/80 hover:from-gold/90 hover:to-gold text-espresso font-poppins font-bold text-sm tracking-wide uppercase py-4 rounded-2xl transition-all duration-300 shadow-[0_8px_25px_rgba(212,165,116,0.3)] hover:shadow-[0_15px_35px_rgba(212,165,116,0.4)] hover:-translate-y-0.5 flex items-center justify-center gap-2 group">
                                Proceed To Checkout
                                <i class="bx bx-right-arrow-alt text-xl group-hover:translate-x-1 transition-transform"></i>
                            </a>
                            
                            <!-- Payment Methods -->
                            <div class="mt-6 text-center">
                                <div class="flex justify-center gap-3 text-white/30 text-xl">
                                    <i class="bx bxl-mastercard"></i>
                                    <i class="bx bxl-visa"></i>
                                    <i class="bx bx-wallet"></i>
                                    <i class="bx bxl-bitcoin"></i>
                                </div>
                                <p class="text-[10px] text-white/30 flex items-center justify-center gap-1 mt-3">
                                    <i class="bx bx-lock-alt"></i>
                                    Secure & Encrypted Transaction
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
            
            <?php else: ?>
            
            <!-- ============================================ -->
            <!-- EMPTY CART STATE - PREMIUM DESIGN -->
            <!-- ============================================ -->
            <div class="text-center py-20 bg-surface/30 rounded-3xl border border-white/5 max-w-3xl mx-auto animate-fade-scale px-6">
                <div class="relative w-32 h-32 mx-auto mb-8">
                    <div class="absolute inset-0 bg-gold/20 rounded-full blur-2xl animate-pulse"></div>
                    <div class="relative w-32 h-32 bg-gradient-to-br from-espresso to-surface rounded-full flex items-center justify-center border border-gold/20 shadow-2xl">
                        <i class="bx bx-shopping-bag text-5xl text-gold/70"></i>
                    </div>
                </div>
                <h3 class="text-3xl font-poppins font-semibold text-white mb-4">Your Cart Is Empty</h3>
                <p class="text-beige font-light mb-8 max-w-sm mx-auto opacity-80 leading-relaxed">
                    Temukan kopi favorit Anda dan mulai pengalaman terbaik bersama CoffieCorner.
                </p>
                <div class="flex flex-col sm:flex-row justify-center gap-4">
                    <a href="menu.php" 
                       class="inline-flex items-center gap-2 bg-gold hover:bg-cream text-espresso font-poppins font-semibold px-8 py-3.5 rounded-full transition-all duration-300 shadow-[0_5px_20px_rgba(212,165,116,0.3)]">
                        Explore Menu
                        <i class="bx bx-right-arrow-alt text-lg"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </section>
    
    <!-- ============================================ -->
    <!-- DELIVERY INFORMATION PREVIEW -->
    <!-- ============================================ -->
    <?php if (count($cart_items) > 0): ?>
    <section class="py-12">
        <div class="container mx-auto px-6 lg:px-12 max-w-6xl">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div class="glass-card-premium rounded-xl p-5 border border-white/5 flex items-center gap-4 reveal-up">
                    <div class="w-12 h-12 rounded-full bg-gold/10 flex items-center justify-center">
                        <i class="bx bx-coffee-togo text-gold text-xl"></i>
                    </div>
                    <div>
                        <h4 class="font-poppins font-semibold text-white text-sm">Freshly Brewed</h4>
                        <p class="text-white/40 text-xs">Made with premium beans</p>
                    </div>
                </div>
                <div class="glass-card-premium rounded-xl p-5 border border-white/5 flex items-center gap-4 reveal-up" style="transition-delay: 100ms;">
                    <div class="w-12 h-12 rounded-full bg-gold/10 flex items-center justify-center">
                        <i class="bx bx-tachometer text-gold text-xl"></i>
                    </div>
                    <div>
                        <h4 class="font-poppins font-semibold text-white text-sm">Fast Delivery</h4>
                        <p class="text-white/40 text-xs">Free shipping over Rp100k</p>
                    </div>
                </div>
                <div class="glass-card-premium rounded-xl p-5 border border-white/5 flex items-center gap-4 reveal-up" style="transition-delay: 200ms;">
                    <div class="w-12 h-12 rounded-full bg-gold/10 flex items-center justify-center">
                        <i class="bx bx-star text-gold text-xl"></i>
                    </div>
                    <div>
                        <h4 class="font-poppins font-semibold text-white text-sm">Premium Quality</h4>
                        <p class="text-white/40 text-xs">Satisfaction guaranteed</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- RECOMMENDED PRODUCTS SECTION -->
    <!-- ============================================ -->
    <?php if (count($recommended_products) > 0 && count($cart_items) > 0): ?>
    <section class="py-20 bg-surface/20">
        <div class="container mx-auto px-6 lg:px-12 max-w-7xl">
            <div class="flex flex-col sm:flex-row justify-between items-end mb-12 gap-4 reveal-up">
                <div>
                    <span class="text-gold text-[10px] font-bold tracking-[0.2em] uppercase block mb-2">You May Also Like</span>
                    <h2 class="text-3xl sm:text-4xl font-poppins font-bold text-white">
                        Perfect Pairings
                    </h2>
                </div>
                <p class="text-white/40 font-light text-sm max-w-xs sm:text-right">
                    Complete your coffee experience with these recommendations
                </p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8">
                <?php foreach($recommended_products as $index => $product): ?>
                <div class="rec-card glass-card rounded-2xl overflow-hidden border border-white/5 flex flex-col reveal-up" style="transition-delay: <?= $index * 100 ?>ms;">
                    <div class="relative aspect-[4/3] overflow-hidden bg-roast">
                        <img src="uploaded_files/<?= htmlspecialchars($product['image']); ?>" 
                             alt="<?= htmlspecialchars($product['name']); ?>"
                             class="rec-img w-full h-full object-cover opacity-90"
                             onerror="this.src='https://placehold.co/400x300/1A1A1A/D4A574?text=Coffee'">
                        <div class="absolute inset-0 bg-gradient-to-t from-surface via-transparent to-transparent opacity-60"></div>
                        
                        <?php if ($product['stock'] <= 5): ?>
                        <div class="absolute bottom-3 left-3 bg-gold/20 backdrop-blur-md text-gold border border-gold/30 text-[9px] font-bold tracking-wider px-2 py-1 rounded-full">
                            Only <?= $product['stock']; ?> left
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-5 flex flex-col flex-grow">
                        <h3 class="font-poppins font-semibold text-white text-base mb-1 truncate">
                            <?= htmlspecialchars($product['name']); ?>
                        </h3>
                        <p class="text-white/40 text-xs mb-3 line-clamp-2 font-light">
                            <?= htmlspecialchars(substr($product['product_detail'] ?? '', 0, 60)); ?>
                        </p>
                        <div class="flex items-center justify-between mt-auto pt-3 border-t border-white/10">
                            <span class="text-gold font-semibold tracking-wide">
                                Rp <?= number_format($product['price'], 0, ',', '.'); ?>
                            </span>
                            <button onclick="addToCart('<?= $product['id']; ?>')" 
                                    class="w-9 h-9 bg-gold/10 border border-gold/30 rounded-full flex items-center justify-center text-gold hover:bg-gold hover:text-espresso transition-all duration-300">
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
    
    <!-- ============================================ -->
    <!-- CTA CLOSING SECTION -->
    <!-- ============================================ -->
    <?php if (count($cart_items) > 0): ?>
    <section class="relative py-24 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-espresso via-roast to-roast z-0"></div>
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03] z-0"></div>
        
        <div class="container mx-auto px-6 lg:px-12 text-center relative z-10">
            <div class="max-w-3xl mx-auto glass-card-premium rounded-3xl p-12 border-gold/20">
                <i class="bx bxs-coffee-bean text-gold text-4xl mb-6 opacity-60"></i>
                <h2 class="text-4xl md:text-5xl font-poppins font-bold text-white mb-6">
                    One Step Away From <br><span class="italic text-gold">Your Perfect Cup</span>
                </h2>
                <p class="text-beige font-light mb-10 max-w-md mx-auto text-lg opacity-80">
                    Lanjutkan checkout dan nikmati pengalaman kopi premium dari CoffieCorner.
                </p>
                <a href="checkout.php" 
                   class="inline-flex items-center justify-center gap-2 bg-gold hover:bg-cream text-espresso font-poppins font-semibold uppercase tracking-widest px-12 py-5 rounded-full transition-all duration-300 hover:scale-105 shadow-[0_10px_30px_rgba(212,165,116,0.3)]">
                    Checkout Now
                    <i class="bx bx-right-arrow-alt text-xl"></i>
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- TOAST NOTIFICATIONS -->
    <!-- ============================================ -->
    <div id="cartToast" class="fixed bottom-8 right-8 glass-card-premium text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-4 z-50 transform translate-x-[150%] transition-transform duration-500 ease-out border border-gold/20">
        <div class="w-10 h-10 rounded-full bg-gold/20 flex items-center justify-center">
            <i class="bx bx-check text-gold text-xl"></i>
        </div>
        <span class="text-sm font-poppins font-medium tracking-wide">Added to cart successfully</span>
    </div>
    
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

        const revealElements = document.querySelectorAll('.reveal-up, .reveal-zoom');
        revealElements.forEach(el => observer.observe(el));
    });
    
    // ============================================
    // UPDATE QUANTITY (Increase/Decrease)
    // ============================================
    async function updateQuantity(cartId, action, maxStock) {
        const qtySpan = document.getElementById(`qty-${cartId}`);
        let currentQty = parseInt(qtySpan.innerText);
        
        if (action === 'increase') {
            if (currentQty >= maxStock) {
                alert(`⚠️ Stock insufficient! Maximum purchase is ${maxStock} items.`);
                return;
            }
            currentQty++;
        } else if (action === 'decrease') {
            if (currentQty > 1) {
                currentQty--;
            } else {
                if (confirm('Are you sure you want to remove this product from your cart?')) {
                    await removeFromCart(cartId);
                }
                return;
            }
        }
        
        // Loading state
        const minusBtn = document.querySelector(`button[onclick*="updateQuantity('${cartId}', 'decrease'"]`);
        const plusBtn = document.querySelector(`button[onclick*="updateQuantity('${cartId}', 'increase'"]`);
        if (minusBtn) {
            minusBtn.disabled = true;
            minusBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin text-sm"></i>';
        }
        if (plusBtn) {
            plusBtn.disabled = true;
            plusBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin text-sm"></i>';
        }
        
        try {
            const response = await fetch('ajax_update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    cart_id: cartId,
                    quantity: currentQty
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                qtySpan.innerText = currentQty;
                
                // Update subtotal
                const productCard = qtySpan.closest('.cart-item-card');
                const priceElement = productCard.querySelector('.text-gold.font-bold.text-xl');
                let price = 0;
                if (priceElement) {
                    const priceText = priceElement.innerText;
                    const priceMatch = priceText.match(/[\d.,]+/g);
                    if (priceMatch) {
                        price = parseInt(priceMatch[0].replace(/\./g, ''));
                    }
                }
                
                const newSubtotal = price * currentQty;
                const subtotalElement = document.getElementById(`subtotal-${cartId}`);
                if (subtotalElement) {
                    subtotalElement.innerText = 'Rp ' + newSubtotal.toLocaleString('id-ID');
                }
                
                updateSummary();
                
                if (data.cart_count !== undefined) {
                    updateCartCount(data.cart_count);
                }
            } else {
                alert(data.message || 'Failed to update quantity');
                location.reload();
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Connection error, please try again');
        } finally {
            if (minusBtn) {
                minusBtn.disabled = false;
                minusBtn.innerHTML = '<i class="bx bx-minus text-sm"></i>';
            }
            if (plusBtn) {
                plusBtn.disabled = false;
                plusBtn.innerHTML = '<i class="bx bx-plus text-sm"></i>';
            }
        }
    }
    
    // ============================================
    // REMOVE FROM CART
    // ============================================
    async function removeFromCart(cartId) {
        try {
            const response = await fetch('ajax_remove_from_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    cart_id: cartId
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                const productCard = document.querySelector(`[id^="qty-${cartId}"]`)?.closest('.cart-item-card');
                if (productCard) {
                    productCard.style.transition = 'all 0.4s ease';
                    productCard.style.opacity = '0';
                    productCard.style.transform = 'scale(0.95)';
                    
                    setTimeout(() => {
                        productCard.remove();
                        updateSummary();
                        
                        if (data.cart_count !== undefined) {
                            updateCartCount(data.cart_count);
                        }
                        
                        const remainingProducts = document.querySelectorAll('[id^="qty-"]').length;
                        if (remainingProducts === 0) {
                            document.body.style.opacity = '0';
                            document.body.style.transition = 'opacity 0.4s';
                            setTimeout(() => location.reload(), 400);
                        }
                    }, 400);
                }
            } else {
                alert(data.message || 'Failed to remove product');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred, please try again');
        }
    }
    
    // ============================================
    // ADD TO CART (Recommended Products)
    // ============================================
    async function addToCart(productId) {
        <?php if (!isset($_COOKIE['user_id'])): ?>
            window.location.href = 'login.php';
            return;
        <?php endif; ?>
        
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
                setTimeout(() => {
                    document.body.style.opacity = '0';
                    document.body.style.transition = 'opacity 0.4s';
                    setTimeout(() => location.reload(), 400);
                }, 800);
            } else {
                alert(data.message || 'Failed to add product');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred, please try again');
        }
    }
    
    // ============================================
    // UPDATE SUMMARY TOTALS
    // ============================================
    function updateSummary() {
        let totalItems = 0;
        let totalPrice = 0;
        
        const subtotals = document.querySelectorAll('[id^="subtotal-"]');
        subtotals.forEach(element => {
            const subtotalText = element.innerText;
            const subtotalMatch = subtotalText.match(/[\d.,]+/g);
            if (subtotalMatch) {
                const subtotal = parseInt(subtotalMatch[0].replace(/\./g, ''));
                totalPrice += subtotal;
            }
        });
        
        const quantities = document.querySelectorAll('[id^="qty-"]');
        quantities.forEach(element => {
            totalItems += parseInt(element.innerText);
        });
        
        const totalProducts = quantities.length;
        
        const summaryTotalProducts = document.getElementById('summary-total-products');
        const summaryTotalItems = document.getElementById('summary-total-items');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const summaryTotal = document.getElementById('summary-total');
        
        if (summaryTotalProducts) summaryTotalProducts.innerText = totalProducts;
        if (summaryTotalItems) summaryTotalItems.innerText = totalItems + ' items';
        if (summarySubtotal) summarySubtotal.innerText = 'Rp ' + totalPrice.toLocaleString('id-ID');
        if (summaryTotal) summaryTotal.innerText = 'Rp ' + totalPrice.toLocaleString('id-ID');
    }
    
    // ============================================
    // TOAST NOTIFICATIONS
    // ============================================
    function showToast() {
        let toast = document.getElementById('cartToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'cartToast';
            toast.className = 'fixed bottom-8 right-8 glass-card-premium text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-4 z-50 transform translate-x-[150%] transition-transform duration-500 ease-out border border-gold/20';
            toast.innerHTML = `
                <div class="w-10 h-10 rounded-full bg-gold/20 flex items-center justify-center">
                    <i class="bx bx-check text-gold text-xl"></i>
                </div>
                <span class="text-sm font-poppins font-medium tracking-wide">Added to cart successfully</span>
            `;
            document.body.appendChild(toast);
        }
        
        void toast.offsetWidth;
        
        toast.classList.remove('translate-x-[150%]');
        
        setTimeout(() => {
            toast.classList.add('translate-x-[150%]');
        }, 3000);
    }
    
    // ============================================
    // UPDATE CART COUNT IN HEADER
    // ============================================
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
</script>

<?php include 'component/footer.php'; ?>
</body>
</html>