<?php
// ============================================
// WISHLIST PAGE - COFFEE CORNER
// Halaman favorit / wishlist pelanggan (Luxury Redesign)
// ============================================
include 'component/conect.php';

// Cek apakah user sudah login
if (!isset($_COOKIE['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_COOKIE['user_id'];

// ============================================
// PROSES HAPUS DARI WISHLIST (HARUS SEBELUM HEADER)
// ============================================
if (isset($_POST['remove_wishlist'])) {
    $wishlist_id = $_POST['wishlist_id'];
    $delete_wishlist = $conn->prepare("DELETE FROM `wishlist` WHERE id = ? AND user_id = ?");
    $delete_wishlist->execute([$wishlist_id, $user_id]);
    
    header('Location: wishlist.php');
    exit();
}

// ============================================
// PROSES TAMBAH KE KERANJANG DARI WISHLIST (HARUS SEBELUM HEADER)
// ============================================
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = 1;
    $cart_id = unique_id();
    
    $check_cart = $conn->prepare("SELECT * FROM `cart` WHERE user_id = ? AND product_id = ?");
    $check_cart->execute([$user_id, $product_id]);
    
    if ($check_cart->rowCount() > 0) {
        $cart_item = $check_cart->fetch(PDO::FETCH_ASSOC);
        $new_qty = $cart_item['qty'] + $quantity;
        $update_cart = $conn->prepare("UPDATE `cart` SET qty = ? WHERE id = ?");
        $update_cart->execute([$new_qty, $cart_item['id']]);
    } else {
        $get_product = $conn->prepare("SELECT price FROM `products` WHERE id = ?");
        $get_product->execute([$product_id]);
        $product = $get_product->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            $insert_cart = $conn->prepare("INSERT INTO `cart` (id, user_id, product_id, price, qty) VALUES (?, ?, ?, ?, ?)");
            $insert_cart->execute([$cart_id, $user_id, $product_id, $product['price'], $quantity]);
        }
    }
    header('Location: wishlist.php');
    exit();
}

// ============================================
// PROSES HAPUS WISHLIST VIA AJAX
// ============================================
if (isset($_POST['ajax_remove'])) {
    $product_id = $_POST['product_id'];
    $delete_wishlist = $conn->prepare("DELETE FROM `wishlist` WHERE user_id = ? AND product_id = ?");
    $delete_wishlist->execute([$user_id, $product_id]);
    
    $count_wishlist = $conn->prepare("SELECT COUNT(*) as total FROM `wishlist` WHERE user_id = ?");
    $count_wishlist->execute([$user_id]);
    $remaining = $count_wishlist->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    echo json_encode(['success' => true, 'remaining' => $remaining]);
    exit();
}

include 'component/user_header.php';

// ============================================
// AMBIL DATA WISHLIST DARI DATABASE
// ============================================
$select_wishlist = $conn->prepare("
    SELECT w.*, p.name as product_name, p.price as product_price, 
           p.image as product_image, p.product_detail, p.stock 
    FROM `wishlist` w 
    LEFT JOIN `products` p ON w.product_id = p.id 
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$select_wishlist->execute([$user_id]);
$wishlist_items = $select_wishlist->fetchAll(PDO::FETCH_ASSOC);

// Statistik & Rekomendasi
$total_wishlist = count($wishlist_items);
$available_items = 0;
foreach ($wishlist_items as $item) { if ($item['stock'] > 0) $available_items++; }

$select_recommended = $conn->prepare("SELECT * FROM `products` WHERE status = 'active' ORDER BY RAND() LIMIT 4");
$select_recommended->execute();
$recommended_products = $select_recommended->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Tailwind CSS & Google Fonts -->
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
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
    body { background-color: #1A1A1A; color: #FAFAFA; }
    .reveal-up { opacity: 0; transform: translateY(40px); transition: all 1s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-active { opacity: 1; transform: translate(0) scale(1); }
    .glass-card { background: rgba(39, 39, 42, 0.6); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); }
</style>

<main class="flex-grow font-inter antialiased">
    <!-- HERO -->
    <section class="relative pt-32 pb-20 border-b border-white/5">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                 class="w-full h-full object-cover opacity-20 animate-parallax">
            <div class="absolute inset-0 bg-gradient-to-b from-roast/50 via-roast/80 to-roast"></div>
        </div>
        <div class="container mx-auto px-6 lg:px-12 relative z-10 text-center reveal-up">
            <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-6 border border-white/10">
                <i class="bx bxs-heart text-gold text-lg"></i>
                <span class="text-gold text-[10px] font-semibold tracking-[0.3em] uppercase">Personal Collection</span>
            </div>
            <h1 class="text-5xl md:text-6xl font-poppins font-bold text-white mb-6">My Favorite <span class="text-gold italic font-light">Coffee Collection</span></h1>
            <p class="text-beige font-light max-w-xl mx-auto opacity-80">Simpan dan kelola kopi favorit Anda untuk dinikmati kapan saja bersama CoffieCorner.</p>
        </div>
    </section>

    <!-- STATS -->
    <section class="py-12">
        <div class="container mx-auto px-6 lg:px-12 grid grid-cols-2 md:grid-cols-4 gap-6">
            <?php 
            $stats = [
                ['icon' => 'bx-heart', 'label' => 'Total Favorites', 'val' => $total_wishlist],
                ['icon' => 'bx-trending-up', 'label' => 'Best Seller Saved', 'val' => '0'],
                ['icon' => 'bx-star', 'label' => 'New Collection', 'val' => '0'],
                ['icon' => 'bx-check-double', 'label' => 'Ready To Order', 'val' => $available_items]
            ];
            foreach($stats as $stat): ?>
            <div class="glass-card rounded-[2rem] p-6 text-center reveal-up hover:border-gold/30 transition-all">
                <i class="bx <?= $stat['icon'] ?> text-gold text-2xl mb-3"></i>
                <h4 class="text-2xl font-bold text-white"><?= $stat['val'] ?></h4>
                <p class="text-[10px] uppercase tracking-widest text-beige opacity-70"><?= $stat['label'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- WISHLIST GRID -->
    <section class="py-12">
        <div class="container mx-auto px-6 lg:px-12">
            <?php if (count($wishlist_items) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                <?php foreach($wishlist_items as $item): ?>
                <div class="group bg-surface rounded-[2rem] overflow-hidden border border-white/5 hover:border-gold/30 transition-all duration-500 reveal-up wishlist-item">
                    <div class="relative aspect-[4/5] overflow-hidden">
                        <img src="uploaded_files/<?= htmlspecialchars($item['product_image']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <button onclick="removeFromWishlist('<?= $item['product_id']; ?>', this)" class="absolute top-4 right-4 w-10 h-10 bg-black/40 backdrop-blur-md rounded-full flex items-center justify-center text-white hover:bg-gold transition-colors">
                            <i class="bx bxs-heart text-xl"></i>
                        </button>
                    </div>
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-white mb-1"><?= htmlspecialchars($item['product_name']); ?></h3>
                        <p class="text-gold font-bold mb-4">Rp <?= number_format($item['product_price'], 0, ',', '.'); ?></p>
                        <form method="post">
                            <input type="hidden" name="product_id" value="<?= $item['product_id']; ?>">
                            <button type="submit" name="add_to_cart" class="w-full bg-gold hover:bg-cream text-espresso py-3 rounded-xl font-bold uppercase tracking-widest text-[10px] transition-all">Add to Cart</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- EMPTY STATE -->
            <div class="text-center py-32 glass-card rounded-[3rem] reveal-zoom">
                <div class="w-24 h-24 mx-auto bg-roast rounded-full flex items-center justify-center mb-8">
                    <i class="bx bx-heart text-4xl text-gold"></i>
                </div>
                <h3 class="text-3xl font-bold text-white mb-4">Your Wishlist Is Empty</h3>
                <a href="menu.php" class="bg-gold text-espresso px-8 py-3 rounded-full font-bold uppercase tracking-widest text-xs">Explore Menu</a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- CTA SECTION -->
    <section class="py-24 relative overflow-hidden border-t border-white/5">
        <div class="absolute inset-0 bg-gradient-to-r from-espresso to-roast"></div>
        <div class="container mx-auto px-6 text-center relative z-10">
            <h2 class="text-4xl font-bold text-white mb-6">Ready to Enjoy Your Favorites?</h2>
            <a href="menu.php" class="inline-block bg-gold text-espresso px-10 py-4 rounded-full font-bold uppercase tracking-widest text-xs hover:scale-105 transition-transform">Order Now</a>
        </div>
    </section>
</main>

<script>
    // Reveal Observer
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('reveal-active'); });
    });
    document.querySelectorAll('.reveal-up, .reveal-zoom').forEach(el => observer.observe(el));

    // Wishlist Removal Logic
    async function removeFromWishlist(productId, btn) {
        btn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i>';
        const res = await fetch('wishlist.php', { method: 'POST', body: new URLSearchParams({ ajax_remove: 1, product_id: productId }) });
        if (res.ok) location.reload();
    }
</script>

<?php include 'component/footer.php'; ?>