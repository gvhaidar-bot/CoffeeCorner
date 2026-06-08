<?php
// ============================================
// HOME PAGE - COFFEE CORNER
// Landing page premium untuk coffee shop (Dark Mode Redesign)
// ============================================

include 'component/user_header.php';

// ============================================
// AMBIL PRODUK DARI DATABASE
// ============================================

// Ambil produk terbaru (limit 4 untuk featured)
$select_featured = $conn->prepare("SELECT * FROM `products` WHERE status = 'active' ORDER BY id DESC LIMIT 4");
$select_featured->execute();
$featured_products = $select_featured->fetchAll(PDO::FETCH_ASSOC);

// Ambil semua produk aktif (untuk menu section)
$select_all_products = $conn->prepare("SELECT * FROM `products` WHERE status = 'active' ORDER BY id DESC LIMIT 8");
$select_all_products->execute();
$all_products = $select_all_products->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Tailwind CSS & Google Fonts Configuration -->
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    espresso: '#3B2A22',
                    gold: '#D4A574',
                    cream: '#F8F4EE',
                    roast: '#1A1A1A',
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
    body { background-color: #1A1A1A; color: #F8F4EE; }
    
    @keyframes slowZoom {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    .animate-slow-zoom { animation: slowZoom 20s ease-in-out infinite; }
    
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }
    .animate-float { animation: float 4s ease-in-out infinite; }

    /* Auto-slide Testimonials */
    @keyframes slideLeft {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }
    .animate-slide-track {
        display: flex;
        width: 200%;
        animation: slideLeft 20s linear infinite;
    }
    .animate-slide-track:hover { animation-play-state: paused; }

    /* Scroll Reveal */
    .reveal-up { opacity: 0; transform: translateY(30px); transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-left { opacity: 0; transform: translateX(-30px); transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-zoom { opacity: 0; transform: scale(0.95); transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-active { opacity: 1; transform: translate(0) scale(1); }

    /* Glassmorphism Classes */
    .glass-card {
        background: rgba(255, 255, 255, 0.03);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
</style>

<main class="flex-grow font-inter text-cream bg-roast w-full overflow-hidden">
    
    <!-- HERO SECTION -->
    <section class="relative h-screen min-h-[700px] flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1497935586351-b67a49e012bf?ixlib=rb-4.0.3&auto=format&fit=crop&w=2071&q=80" 
                 alt="Premium Coffee Shop" 
                 class="w-full h-full object-cover animate-slow-zoom opacity-50">
            <div class="absolute inset-0 bg-gradient-to-b from-roast/80 via-roast/60 to-roast"></div>
        </div>
        
        <div class="relative z-10 container mx-auto px-6 lg:px-12 text-center mt-16">
            <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-8 reveal-up">
                <span class="w-2 h-2 bg-gold rounded-full animate-pulse shadow-[0_0_10px_rgba(212,165,116,0.8)]"></span>
                <span class="text-gold text-[10px] sm:text-xs font-semibold tracking-[0.3em] uppercase">Est. 2026 • Premium Quality</span>
            </div>
            
            <h1 class="text-5xl sm:text-6xl lg:text-8xl font-poppins font-bold text-white leading-tight mb-6 tracking-tighter reveal-up" style="transition-delay: 100ms;">
                The Art of <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-gold to-[#E2C299] italic font-medium">Fine Coffee.</span>
            </h1>
            
            <p class="text-beige text-lg sm:text-xl mb-12 leading-relaxed max-w-2xl mx-auto font-light reveal-up" style="transition-delay: 200ms;">
                Menyajikan simfoni rasa dalam setiap cangkir. Dirancang secara eksklusif untuk Anda yang mengapresiasi kopi dengan kualitas tanpa kompromi.
            </p>
            
            <div class="flex flex-col sm:flex-row justify-center gap-6 reveal-up" style="transition-delay: 300ms;">
                <a href="#order" 
                   class="inline-flex items-center justify-center gap-3 bg-gold hover:bg-cream text-espresso font-poppins font-semibold tracking-wide uppercase px-10 py-4 rounded-full transition-all duration-500 hover:scale-105 hover:shadow-[0_0_30px_rgba(212,165,116,0.3)]">
                    Order Now
                </a>
                <a href="#menu" 
                   class="inline-flex items-center justify-center gap-3 bg-transparent text-white font-poppins font-semibold tracking-wide uppercase px-10 py-4 rounded-full transition-all duration-500 border border-white/20 hover:border-gold hover:text-gold hover:bg-gold/10">
                    Explore Menu
                </a>
            </div>
        </div>

        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex flex-col items-center gap-2 reveal-up" style="transition-delay: 500ms;">
            <span class="text-beige text-[10px] tracking-[0.2em] uppercase">Scroll</span>
            <div class="w-[1px] h-12 bg-gradient-to-b from-gold to-transparent animate-float"></div>
        </div>
    </section>
    
    <!-- FEATURED PRODUCTS (Best Seller Section) -->
    <section id="menu" class="py-32 bg-roast relative">
        <div class="absolute top-0 right-0 w-96 h-96 bg-espresso rounded-full blur-[120px] opacity-40 pointer-events-none"></div>
        <div class="container mx-auto px-6 lg:px-12 relative z-10">
            <div class="flex flex-col md:flex-row justify-between items-end mb-16 reveal-up gap-6 border-b border-white/10 pb-6">
                <div>
                    <h2 class="text-4xl md:text-5xl font-poppins font-semibold text-white tracking-tight mb-2">
                        Signature <span class="text-gold font-light italic">Selection</span>
                    </h2>
                    <p class="text-beige font-light">Koleksi mahakarya barista kami.</p>
                </div>
                <a href="menu.php" class="text-gold text-sm font-semibold uppercase tracking-widest hover:text-white transition-colors duration-300 group flex items-center gap-2">
                    View Full Menu <i class="fas fa-arrow-right transform group-hover:translate-x-2 transition-transform"></i>
                </a>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <?php if (count($featured_products) > 0): ?>
                    <?php 
                    $delay = 100;
                    foreach($featured_products as $product): ?>
                    <div class="reveal-up glass-card rounded-[2rem] p-4 group hover:-translate-y-3 transition-all duration-500 hover:shadow-[0_20px_40px_rgba(0,0,0,0.5)] hover:border-gold/30 flex flex-col h-full" style="transition-delay: <?= $delay ?>ms;">
                        <div class="relative h-72 w-full rounded-[1.5rem] overflow-hidden bg-espresso mb-6">
                            <img src="uploaded_files/<?= htmlspecialchars($product['image']); ?>" 
                                 alt="<?= htmlspecialchars($product['name']); ?>" 
                                 class="w-full h-full object-cover opacity-80 group-hover:opacity-100 group-hover:scale-110 transition-all duration-700 ease-out"
                                 onerror="this.src='https://placehold.co/600x800?text=Premium+Coffee'">
                            
                            <div class="absolute inset-0 bg-gradient-to-t from-roast via-roast/20 to-transparent opacity-80"></div>
                            
                            <?php if ($product['stock'] > 0): ?>
                                <div class="absolute top-4 left-4 bg-roast/80 backdrop-blur-md border border-white/10 text-gold text-[10px] font-bold px-3 py-1.5 rounded-full tracking-widest uppercase">
                                    Available
                                </div>
                            <?php else: ?>
                                <div class="absolute top-4 left-4 bg-red-900/80 backdrop-blur-md border border-red-500/20 text-white text-[10px] font-bold px-3 py-1.5 rounded-full tracking-widest uppercase">
                                    Sold Out
                                </div>
                            <?php endif; ?>
                            
                            <div class="absolute bottom-4 right-4 bg-roast/80 backdrop-blur-md px-3 py-1 rounded-full border border-white/10 flex items-center gap-1">
                                <i class="fas fa-star text-gold text-[10px]"></i>
                                <span class="text-white text-xs font-medium">4.9</span>
                            </div>
                        </div>
                        
                        <div class="px-2 flex flex-col flex-grow">
                            <h3 class="text-xl font-poppins font-medium text-white mb-2 group-hover:text-gold transition-colors"><?= htmlspecialchars($product['name']); ?></h3>
                            <p class="text-beige text-sm mb-6 line-clamp-2 font-light flex-grow opacity-70">
                                <?= htmlspecialchars(substr($product['product_detail'], 0, 80)); ?>...
                            </p>
                            <div class="flex items-center justify-between mt-auto">
                                <span class="text-xl font-poppins font-semibold text-white">Rp <?= number_format($product['price'], 0, ',', '.'); ?></span>
                                <button onclick="addToCart('<?= $product['id']; ?>', '<?= $product['price']; ?>', this, <?= $product['stock']; ?>)" class="add-to-cart-btn w-10 h-10 rounded-full bg-espresso border border-white/10 flex items-center justify-center text-gold hover:bg-gold hover:text-roast transition-all duration-300">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php 
                    $delay += 100;
                    endforeach; ?>
                <?php else: ?>
                    <div class="col-span-4 text-center py-20 reveal-up glass-card rounded-[2rem]">
                        <p class="text-beige font-light">Belum ada produk tersedia</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- ABOUT SECTION (Split Layout) -->
    <section class="py-32 bg-espresso relative overflow-hidden">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 lg:gap-24 items-center">
                <div class="relative reveal-left group">
                    <div class="absolute -inset-4 bg-gold/10 rounded-[3rem] transform -rotate-3 group-hover:rotate-0 transition-transform duration-700"></div>
                    <img src="https://images.unsplash.com/photo-1554118811-1e0d58224f24?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" 
                         alt="Coffee Crafting" 
                         class="relative w-full h-[600px] object-cover rounded-[2.5rem] shadow-2xl shadow-black/50 grayscale-[20%] group-hover:grayscale-0 transition-all duration-700">
                    
                    <div class="absolute -bottom-8 -right-8 glass-card p-6 rounded-3xl hidden md:block animate-float">
                        <h4 class="text-3xl font-poppins font-bold text-white mb-1">10k+</h4>
                        <p class="text-gold text-xs uppercase tracking-widest font-semibold">Happy Customers</p>
                    </div>
                </div>
                
                <div class="reveal-up lg:pl-10">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-12 h-[1px] bg-gold"></div>
                        <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase">Since 2026</span>
                    </div>
                    <h2 class="text-4xl sm:text-5xl lg:text-6xl font-poppins font-bold text-white tracking-tight mb-8 leading-tight">
                        Redefining <br>
                        <span class="italic font-light text-beige">Coffee Culture.</span>
                    </h2>
                    <p class="text-beige text-lg leading-relaxed mb-10 font-light opacity-90">
                        CoffieCorner lahir dari dedikasi mendalam terhadap seni menyeduh kopi. Kami memilih biji kopi kualitas premium secara selektif, memanggangnya dengan profil yang tepat, dan mengekstraksi rasa terbaik untuk Anda.
                    </p>
                    
                    <div class="grid grid-cols-2 gap-8 mb-12">
                        <div>
                            <div class="w-12 h-12 rounded-full glass-card flex items-center justify-center text-gold mb-4 text-xl">
                                <i class="bx bxs-coffee-bean"></i>
                            </div>
                            <h4 class="text-white font-poppins font-medium mb-2">Premium Beans</h4>
                            <p class="text-beige text-sm font-light opacity-70">100% Arabica pilihan dari ladang terbaik.</p>
                        </div>
                        <div>
                            <div class="w-12 h-12 rounded-full glass-card flex items-center justify-center text-gold mb-4 text-xl">
                                <i class="bx bxs-flask"></i>
                            </div>
                            <h4 class="text-white font-poppins font-medium mb-2">Expert Brewing</h4>
                            <p class="text-beige text-sm font-light opacity-70">Teknik presisi oleh barista bersertifikat.</p>
                        </div>
                    </div>
                    
                    <a href="about.php" class="inline-block px-8 py-4 border border-white/20 text-white font-poppins text-sm uppercase tracking-widest rounded-full hover:bg-white hover:text-roast transition-colors duration-300">
                        Our Full Story
                    </a>
                </div>
            </div>
        </div>
    </section>
    
    <!-- ALL PRODUCTS (Menu Preview) -->
    <section class="py-32 bg-roast">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="text-center max-w-3xl mx-auto mb-20 reveal-up">
                <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase mb-4 block">Our Collection</span>
                <h2 class="text-4xl md:text-5xl font-poppins font-semibold text-white tracking-tight mb-6">
                    Discover Our Menu
                </h2>
            </div>
            
            <?php if (count($all_products) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php 
                $delayAll = 100;
                foreach($all_products as $product): ?>
                <div class="reveal-up group" style="transition-delay: <?= $delayAll ?>ms;">
                    <div class="bg-transparent border border-white/5 rounded-[2rem] overflow-hidden hover:border-gold/30 transition-colors duration-500 hover:bg-white/[0.02]">
                        <div class="relative h-60 overflow-hidden bg-espresso/50 p-6 flex justify-center items-center">
                            <img src="uploaded_files/<?= htmlspecialchars($product['image']); ?>" 
                                 alt="<?= htmlspecialchars($product['name']); ?>" 
                                 class="w-40 h-40 object-cover rounded-full shadow-2xl shadow-black group-hover:scale-110 transition-transform duration-700 ease-out"
                                 onerror="this.src='https://placehold.co/400x400?text=Coffee'">
                        </div>
                        <div class="p-6 text-center border-t border-white/5">
                            <h3 class="text-lg font-poppins font-medium text-white mb-2 group-hover:text-gold transition-colors"><?= htmlspecialchars($product['name']); ?></h3>
                            <p class="text-gold font-semibold mb-6">Rp <?= number_format($product['price'], 0, ',', '.'); ?></p>
                            
                            <button onclick="addToCart('<?= $product['id']; ?>', '<?= $product['price']; ?>', this, <?= $product['stock']; ?>)" 
                               class="add-to-cart-btn inline-block w-full py-3 rounded-full text-xs font-bold uppercase tracking-widest bg-white/5 text-white hover:bg-gold hover:text-roast transition-colors duration-300">
                                Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
                <?php 
                $delayAll += 100;
                if($delayAll > 400) $delayAll = 100; 
                endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-20 reveal-up glass-card rounded-[2rem]">
                <p class="text-beige font-light">Menu sedang diperbarui.</p>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- GALLERY (Masonry Concept) -->
    <section class="py-10 bg-roast overflow-hidden reveal-up">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="col-span-2 md:col-span-2 row-span-2 h-64 md:h-[500px] rounded-3xl overflow-hidden group">
                    <img src="https://images.unsplash.com/photo-1442512595331-e89e73853f31?auto=format&fit=crop&w=800&q=80" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-70 group-hover:opacity-100">
                </div>
                <div class="h-32 md:h-[240px] rounded-3xl overflow-hidden group">
                    <img src="https://images.unsplash.com/photo-1514432324607-a2ce7beea848?auto=format&fit=crop&w=500&q=80" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-70 group-hover:opacity-100">
                </div>
                <div class="h-32 md:h-[240px] rounded-3xl overflow-hidden group">
                    <img src="https://images.unsplash.com/photo-1495474472201-41164c483a91?auto=format&fit=crop&w=500&q=80" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-70 group-hover:opacity-100">
                </div>
                <div class="col-span-2 h-32 md:h-[244px] mt-0 md:mt-4 rounded-3xl overflow-hidden group">
                    <img src="https://images.unsplash.com/photo-1600093463592-8e36ae95ef56?auto=format&fit=crop&w=800&q=80" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-70 group-hover:opacity-100">
                </div>
            </div>
        </div>
    </section>
    
    <!-- TESTIMONIALS SECTION -->
    <section class="py-32 bg-espresso relative overflow-hidden">
        <div class="container mx-auto px-6 lg:px-12 text-center mb-16 reveal-up">
            <h2 class="text-4xl font-poppins font-semibold text-white">Words of <span class="italic text-gold font-light">Appreciation</span></h2>
        </div>
        
        <!-- Marquee / Auto-slide effect -->
        <div class="relative w-full overflow-hidden reveal-up">
            <div class="animate-slide-track gap-8 px-4">
                <?php 
                // Menggandakan array untuk efek infinite loop yang mulus
                $testimonials = [
                    ['name' => 'Michael T.', 'text' => 'Kualitas espresso yang luar biasa. Sangat terasa perbedaannya dibandingkan kedai kopi lainnya. Suasana premium langsung terasa dari seduhan pertama.'],
                    ['name' => 'Sarah J.', 'text' => 'Pemesanan sangat mudah, packaging elegan, dan yang terpenting: kopinya sempurna. Recommended untuk para penikmat kopi sejati.'],
                    ['name' => 'David W.', 'text' => 'Desain brand yang sangat mewah berbanding lurus dengan kualitas biji kopi yang disajikan. CoffieCorner is truly next level.'],
                    ['name' => 'Michael T.', 'text' => 'Kualitas espresso yang luar biasa. Sangat terasa perbedaannya dibandingkan kedai kopi lainnya. Suasana premium langsung terasa dari seduhan pertama.'],
                    ['name' => 'Sarah J.', 'text' => 'Pemesanan sangat mudah, packaging elegan, dan yang terpenting: kopinya sempurna. Recommended untuk para penikmat kopi sejati.']
                ];
                foreach($testimonials as $testi): ?>
                <div class="w-80 md:w-96 flex-shrink-0 glass-card p-8 rounded-3xl">
                    <div class="flex gap-1 text-gold mb-6 text-sm">
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                    </div>
                    <p class="text-beige font-light italic leading-relaxed mb-6">"<?= $testi['text']; ?>"</p>
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full bg-gold/20 flex items-center justify-center border border-gold/50">
                            <span class="text-white font-poppins font-medium"><?= substr($testi['name'], 0, 1); ?></span>
                        </div>
                        <h4 class="text-white font-poppins font-medium text-sm"><?= $testi['name']; ?></h4>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <?php if (!isset($_COOKIE['user_id'])): ?>
    <!-- CTA SECTION -->
    <section class="py-32 bg-gradient-to-br from-roast via-espresso to-roast relative border-t border-white/5">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="max-w-4xl mx-auto glass-card rounded-[3rem] p-12 md:p-20 text-center reveal-zoom relative overflow-hidden">
                <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-5"></div>
                
                <h2 class="relative z-10 text-4xl md:text-6xl font-poppins font-bold text-white mb-6">
                    Ready to elevate your <br><span class="text-gold italic font-light">coffee experience?</span>
                </h2>
                <p class="relative z-10 text-beige mb-10 text-lg max-w-xl mx-auto font-light">
                    Jadilah bagian dari komunitas kami dan dapatkan akses prioritas untuk biji kopi *limited edition* serta penawaran eksklusif.
                </p>
                <div class="relative z-10">
                    <a href="register.php" class="inline-block px-10 py-5 bg-gold text-espresso font-poppins font-semibold uppercase tracking-widest rounded-full hover:bg-white transition-colors duration-300 shadow-[0_10px_30px_rgba(212,165,116,0.3)]">
                        Join The Club
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
</main>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        // --- 1. Reveal Animations on Scroll ---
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

        const revealElements = document.querySelectorAll('.reveal-up, .reveal-left, .reveal-right, .reveal-zoom');
        revealElements.forEach(el => observer.observe(el));

        // --- 2. Transparent to Solid Sticky Navbar Hack ---
        // Karena include navbar tidak diubah, kita manipulasi styling header/nav dari luar.
        const header = document.querySelector('header') || document.querySelector('nav');
        if (header) {
            // Setup awal (Transparan)
            header.style.position = 'fixed';
            header.style.top = '0';
            header.style.width = '100%';
            header.style.zIndex = '50';
            header.style.transition = 'all 0.5s ease';
            header.style.backgroundColor = 'transparent';
            header.style.backdropFilter = 'blur(0px)';
            header.style.borderBottom = '1px solid transparent';
            
            // Ubah teks navbar default menjadi putih jika ada
            const links = header.querySelectorAll('a, span, div');
            links.forEach(link => { link.style.color = '#F8F4EE'; });

            window.addEventListener('scroll', () => {
                if (window.scrollY > 50) {
                    // Solid / Glassmorphism saat scroll
                    header.style.backgroundColor = 'rgba(26, 26, 26, 0.9)'; // Warna #1A1A1A dengan opacity
                    header.style.backdropFilter = 'blur(12px)';
                    header.style.borderBottom = '1px solid rgba(255, 255, 255, 0.05)';
                } else {
                    // Kembali transparan di atas
                    header.style.backgroundColor = 'transparent';
                    header.style.backdropFilter = 'blur(0px)';
                    header.style.borderBottom = '1px solid transparent';
                }
            });
        }
    });

    // Add to Cart Function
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
        buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin text-xl"></i>'; 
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
                
                buttonElement.innerHTML = '<i class="fas fa-check text-xl"></i>';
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
        if (toast) {
            toast.classList.remove('translate-x-[150%]');
            setTimeout(() => {
                toast.classList.add('translate-x-[150%]');
            }, 3000);
        }
    }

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

<div id="cartToast" class="fixed bottom-8 right-8 bg-[#27272A]/90 backdrop-blur-xl text-white px-6 py-4 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.5)] flex items-center gap-4 z-50 transform translate-x-[150%] transition-transform duration-500 ease-out border border-white/10">
    <div class="w-10 h-10 rounded-full bg-[#D4A574]/20 flex items-center justify-center border border-[#D4A574]/30">
        <i class="fas fa-check text-[#D4A574] text-xl"></i>
    </div>
    <span class="text-sm font-poppins font-medium tracking-wide">Ditambahkan ke keranjang</span>
</div>

<style>
    .btn-loading { opacity: 0.8; pointer-events: none; }
</style>

<?php include 'component/footer.php'; ?>