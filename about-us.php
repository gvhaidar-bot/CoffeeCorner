<?php
// ============================================
// ABOUT US PAGE - COFFEE CORNER
// Halaman tentang kami coffee shop premium (Luxury Redesign)
// ============================================

include 'component/user_header.php';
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
    body { background-color: #1A1A1A; color: #FAFAFA; }
    
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.15); }
    }
    .animate-slow-zoom { animation: slowZoom 25s ease-in-out infinite alternate; }

    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }
    .animate-float { animation: float 6s ease-in-out infinite; }

    /* Scroll Indicator */
    @keyframes scrollIndicator {
        0% { transform: translateY(-100%); opacity: 0; }
        50% { opacity: 1; }
        100% { transform: translateY(100%); opacity: 0; }
    }
    .animate-scroll-line { animation: scrollIndicator 2s cubic-bezier(0.65, 0, 0.35, 1) infinite; }

    /* Scroll Reveal Classes */
    .reveal-up { opacity: 0; transform: translateY(40px); transition: all 1s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-left { opacity: 0; transform: translateX(-40px); transition: all 1s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-right { opacity: 0; transform: translateX(40px); transition: all 1s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-zoom { opacity: 0; transform: scale(0.95); transition: all 1s cubic-bezier(0.16, 1, 0.3, 1); }
    .reveal-active { opacity: 1; transform: translate(0) scale(1); }

    /* Glassmorphism */
    .glass-card {
        background: rgba(39, 39, 42, 0.4);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
</style>

<main class="flex-grow font-inter text-cream bg-roast overflow-hidden antialiased">
    
    <section class="relative h-screen min-h-[700px] flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                 alt="Coffee Hero" 
                 class="w-full h-full object-cover animate-slow-zoom opacity-60">
            <div class="absolute inset-0 bg-gradient-to-b from-roast/90 via-roast/60 to-roast"></div>
        </div>
        
        <div class="relative z-10 container mx-auto px-6 lg:px-12 text-center mt-20">
            <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-8 reveal-up">
                <span class="w-1.5 h-1.5 bg-gold rounded-full animate-pulse shadow-[0_0_8px_rgba(212,165,116,0.8)]"></span>
                <span class="text-gold text-[11px] font-semibold tracking-[0.3em] uppercase">Est. 2026</span>
            </div>
            
            <h1 class="text-5xl sm:text-6xl lg:text-7xl font-poppins font-bold text-white mb-6 leading-tight tracking-tight reveal-up" style="transition-delay: 100ms;">
                Every Cup <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-gold to-[#E8DCCB] italic font-medium">Tells A Story.</span>
            </h1>
            
            <p class="text-beige text-lg sm:text-xl font-light mb-12 max-w-2xl mx-auto leading-relaxed reveal-up opacity-90" style="transition-delay: 200ms;">
                CoffieCorner hadir untuk menghadirkan pengalaman kopi berkualitas dengan cita rasa terbaik dan suasana yang nyaman bagi setiap pecinta kopi.
            </p>
            
            <div class="flex flex-col sm:flex-row justify-center gap-5 reveal-up" style="transition-delay: 300ms;">
                <a href="menu.php" 
                   class="inline-flex items-center justify-center gap-3 bg-gold hover:bg-cream text-espresso font-poppins font-semibold uppercase tracking-widest px-8 py-4 rounded-full transition-all duration-500 hover:-translate-y-1 hover:shadow-[0_10px_20px_rgba(212,165,116,0.2)]">
                    Explore Menu
                </a>
                <a href="contact_us.php" 
                   class="inline-flex items-center justify-center gap-3 bg-transparent hover:bg-white/5 text-white font-poppins font-semibold uppercase tracking-widest px-8 py-4 rounded-full transition-all duration-500 border border-white/20 hover:border-gold hover:text-gold hover:-translate-y-1">
                    Visit Our Store
                </a>
            </div>
        </div>
        
        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex flex-col items-center gap-3 reveal-up" style="transition-delay: 500ms;">
            <span class="text-beige text-[9px] tracking-[0.3em] uppercase font-semibold">Scroll Down</span>
            <div class="w-[1px] h-12 bg-white/10 overflow-hidden relative">
                <div class="w-full h-full bg-gold absolute top-0 left-0 animate-scroll-line"></div>
            </div>
        </div>
    </section>
    
    <section class="py-32 bg-roast relative">
        <div class="absolute top-0 left-0 w-96 h-96 bg-espresso rounded-full blur-[150px] opacity-20 pointer-events-none"></div>
        <div class="container mx-auto px-6 lg:px-12 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 lg:gap-24 items-center">
                <div class="relative rounded-[2.5rem] overflow-hidden group reveal-left">
                    <img src="https://images.unsplash.com/photo-1554118811-1e0d58224f24?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" 
                         alt="Coffee Shop Interior" 
                         class="w-full h-[650px] object-cover group-hover:scale-105 transition-transform duration-1000 ease-out grayscale-[20%] group-hover:grayscale-0">
                    <div class="absolute inset-0 bg-gradient-to-t from-roast/80 via-transparent to-transparent"></div>
                    
                    <div class="absolute bottom-10 left-10 glass-card px-6 py-4 rounded-2xl animate-float">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-gold/20 rounded-full flex items-center justify-center text-gold border border-gold/30">
                                <i class="bx bx-map text-xl"></i>
                            </div>
                            <div>
                                <p class="text-white font-poppins font-semibold text-sm">South Tangerang</p>
                                <p class="text-beige text-xs tracking-widest uppercase">Banten, Indonesia</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="reveal-right lg:pr-12">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-12 h-[1px] bg-gold"></div>
                        <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase">The Origin</span>
                    </div>
                    <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white mb-8 leading-tight">
                        Kisah di Balik <br><span class="italic font-light text-beige">Secangkir Kopi</span>
                    </h2>
                    
                    <div class="space-y-6 text-beige font-light leading-relaxed text-lg opacity-80 mb-10">
                        <p>
                            Coffee Corner lahir dari kecintaan yang mendalam terhadap kopi dan keinginan untuk 
                            menyajikan pengalaman kopi terbaik bagi masyarakat Indonesia.
                        </p>
                        <p>
                            Dimulai dari sebuah kedai kecil di tahun 2026, kami terus berkembang dengan 
                            mempertahankan komitmen pada kualitas, menggunakan biji kopi pilihan dari petani lokal, 
                            dan menyajikannya dengan penuh dedikasi.
                        </p>
                        <p>
                            Filosofi kami sederhana: <span class="text-gold font-medium">setiap cangkir harus sempurna</span>. 
                            Dari pemilihan biji hingga penyajian akhir, kami memastikan setiap detail diperhatikan.
                        </p>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-8 pt-8 border-t border-white/10">
                        <div class="flex items-start gap-4">
                            <i class="bx bx-check text-gold text-2xl mt-1"></i>
                            <div>
                                <h4 class="text-white font-poppins font-medium mb-1">100% Arabica</h4>
                                <p class="text-beige text-xs font-light opacity-70">Premium Beans</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <i class="bx bx-check text-gold text-2xl mt-1"></i>
                            <div>
                                <h4 class="text-white font-poppins font-medium mb-1">Fresh Roasted</h4>
                                <p class="text-beige text-xs font-light opacity-70">Artisan Profile</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <section class="py-32 bg-surface/30">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="text-center max-w-3xl mx-auto mb-20 reveal-up">
                <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase block mb-4">Our Purpose</span>
                <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white mb-6">Apa yang Kami Perjuangkan</h2>
                <p class="text-beige font-light opacity-80 text-lg">Kami berkomitmen untuk memberikan yang terbaik dalam setiap aspek, menghadirkan standar baru dalam budaya ngopi.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php 
                // Using existing array
                $missions = [
                    ['icon' => 'bxs-badge-check', 'title' => 'Quality First', 'desc' => 'Mengutamakan kualitas dalam setiap proses tanpa kompromi.'],
                    ['icon' => 'bxs-smile', 'title' => 'Customer Focus', 'desc' => 'Kepuasan dan pengalaman pelanggan adalah prioritas utama kami.'],
                    ['icon' => 'bxs-leaf', 'title' => 'Sustainability', 'desc' => 'Mendukung kopi berkelanjutan dan ramah lingkungan.'],
                    ['icon' => 'bxs-bulb', 'title' => 'Innovation', 'desc' => 'Terus berinovasi dalam menyajikan rasa yang berkesan.']
                ];
                foreach($missions as $index => $mission): ?>
                <div class="glass-card rounded-[2rem] p-8 group hover:-translate-y-3 transition-all duration-500 hover:border-gold/30 reveal-up" style="transition-delay: <?= $index * 100; ?>ms">
                    <div class="w-14 h-14 bg-roast rounded-2xl border border-white/5 flex items-center justify-center mb-8 group-hover:bg-gold transition-colors duration-500">
                        <i class="bx <?= $mission['icon']; ?> text-gold text-2xl group-hover:text-espresso transition-colors duration-500"></i>
                    </div>
                    <h3 class="text-xl font-poppins font-semibold text-white mb-4 group-hover:text-gold transition-colors"><?= $mission['title']; ?></h3>
                    <p class="text-beige text-sm font-light leading-relaxed opacity-70"><?= $mission['desc']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <section class="py-32 bg-roast">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="text-center max-w-2xl mx-auto mb-24 reveal-up">
                <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase block mb-4">The Differences</span>
                <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white mb-6">Kenapa Coffee Corner?</h2>
                <p class="text-beige font-light opacity-80">Lebih dari sekedar kopi, kami menawarkan pengalaman rasa yang autentik dan tak terlupakan.</p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-12">
                <?php 
                // Using existing array
                $features = [
                    ['icon' => 'bxs-coffee-bean', 'title' => 'Premium Beans', 'desc' => 'Biji kopi berkualitas tinggi dari petani terbaik dunia.'],
                    ['icon' => 'bxs-hot', 'title' => 'Freshly Roasted', 'desc' => 'Dipanggang fresh setiap hari untuk rasa terbaik.'],
                    ['icon' => 'bxs-package', 'title' => 'Fast Delivery', 'desc' => 'Pengiriman cepat dan aman ke seluruh Indonesia.'],
                    ['icon' => 'bxs-star', 'title' => 'Best Experience', 'desc' => 'Pelayanan berkelas untuk kepuasan pelanggan.']
                ];
                foreach($features as $index => $feature): ?>
                <div class="text-center group reveal-up" style="transition-delay: <?= $index * 100; ?>ms">
                    <div class="w-24 h-24 mx-auto rounded-full glass-card flex items-center justify-center mb-8 relative overflow-hidden group-hover:border-gold/50 transition-colors duration-500">
                        <div class="absolute inset-0 bg-gradient-to-tr from-gold/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                        <i class="bx <?= $feature['icon']; ?> text-gold text-4xl relative z-10 group-hover:scale-110 transition-transform duration-500"></i>
                    </div>
                    <h3 class="text-xl font-poppins font-medium text-white mb-3"><?= $feature['title']; ?></h3>
                    <p class="text-beige text-sm font-light opacity-70 leading-relaxed px-4"><?= $feature['desc']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="py-32 relative flex items-center justify-center overflow-hidden">
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80" 
                 alt="Coffee Philosophy" 
                 class="w-full h-full object-cover opacity-40 grayscale-[30%]">
            <div class="absolute inset-0 bg-gradient-to-r from-espresso/90 via-roast/80 to-espresso/90"></div>
        </div>
        <div class="relative z-10 text-center px-6 max-w-4xl mx-auto reveal-zoom">
            <i class="bx bxs-quote-left text-gold text-5xl mb-6 opacity-50"></i>
            <h2 class="text-4xl md:text-5xl lg:text-6xl font-poppins font-medium text-white leading-tight mb-8">
                Coffee is not just a drink, <br>
                <span class="text-gold italic font-light">it's an experience.</span>
            </h2>
            <div class="w-24 h-[1px] bg-gold/50 mx-auto"></div>
        </div>
    </section>
    
    <section class="py-32 bg-surface/30">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="text-center max-w-2xl mx-auto mb-24 reveal-up">
                <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase block mb-4">The Process</span>
                <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white mb-6">Perjalanan Kopi Kami</h2>
                <p class="text-beige font-light opacity-80">Proses panjang dari hulu ke hilir untuk secangkir kesempurnaan.</p>
            </div>
            
            <div class="max-w-5xl mx-auto relative">
                <div class="absolute left-1/2 transform -translate-x-1/2 w-[1px] h-full bg-white/10 hidden md:block"></div>
                
                <?php 
                // Using existing array
                $journeys = [
                    ['title' => 'Pemilihan Biji', 'desc' => 'Kami hanya memilih biji kopi terbaik dari petani lokal dan internasional', 'icon' => 'bxs-seedling', 'step' => '01'],
                    ['title' => 'Proses Roasting', 'desc' => 'Dipanggang dengan profil sempurna untuk cita rasa optimal', 'icon' => 'bxs-hot', 'step' => '02'],
                    ['title' => 'Penyeduhan', 'desc' => 'Diekstraksi oleh barista profesional dengan presisi tingkat tinggi', 'icon' => 'bx-coffee-togo', 'step' => '03'],
                    ['title' => 'Sampai ke Pelanggan', 'desc' => 'Disajikan dengan elegan untuk pengalaman ngopi terbaik', 'icon' => 'bxs-heart', 'step' => '04']
                ];
                foreach($journeys as $index => $journey): 
                    $isEven = $index % 2 == 0;
                ?>
                <div class="relative mb-16 <?= $isEven ? 'md:pr-[50%]' : 'md:pl-[50%] md:text-right'; ?> reveal-up group">
                    <div class="glass-card rounded-[2rem] p-8 relative hover:border-gold/40 transition-colors duration-500 <?= $isEven ? 'md:mr-10' : 'md:ml-10'; ?>">
                        <div class="absolute top-1/2 -translate-y-1/2 <?= $isEven ? 'md:-right-[52px]' : 'md:-left-[52px]'; ?> hidden md:flex items-center justify-center w-10 h-10">
                            <div class="w-4 h-4 bg-roast border-2 border-gold rounded-full group-hover:bg-gold group-hover:scale-150 transition-all duration-300 shadow-[0_0_15px_rgba(212,165,116,0)] group-hover:shadow-[0_0_15px_rgba(212,165,116,0.5)]"></div>
                        </div>
                        
                        <div class="flex items-center gap-6 mb-4 <?= $isEven ? '' : 'md:flex-row-reverse'; ?>">
                            <span class="text-transparent bg-clip-text bg-gradient-to-b from-white/10 to-transparent font-poppins text-6xl font-bold tracking-tighter"><?= $journey['step']; ?></span>
                            <div>
                                <h3 class="text-2xl font-poppins font-semibold text-white mb-1"><?= $journey['title']; ?></h3>
                            </div>
                        </div>
                        <p class="text-beige font-light opacity-70 leading-relaxed"><?= $journey['desc']; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <section class="py-24 bg-espresso/50 border-y border-white/5">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-12">
                <?php 
                // Using existing array
                $stats = [
                    ['value' => '10000+', 'label' => 'Pelanggan Puas', 'icon' => 'bx-user'],
                    ['value' => '50+', 'label' => 'Varian Produk', 'icon' => 'bx-coffee'],
                    ['value' => '5+', 'label' => 'Tahun Pengalaman', 'icon' => 'bx-calendar'],
                    ['value' => '100%', 'label' => 'Kopi Berkualitas', 'icon' => 'bx-check-shield']
                ];
                foreach($stats as $index => $stat): ?>
                <div class="text-center reveal-up" style="transition-delay: <?= $index * 100; ?>ms">
                    <div class="flex items-center justify-center text-gold mb-4 text-3xl opacity-50">
                        <i class="bx <?= $stat['icon']; ?>"></i>
                    </div>
                    <h3 class="text-4xl md:text-5xl lg:text-6xl font-poppins font-bold text-white mb-2 counter tracking-tight" data-target="<?= str_replace('+', '', $stat['value']); ?>">
                        <?= $stat['value']; ?>
                    </h3>
                    <p class="text-beige text-xs tracking-[0.2em] uppercase font-medium opacity-80"><?= $stat['label']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <section class="py-32 bg-roast">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="text-center max-w-2xl mx-auto mb-20 reveal-up">
                <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase block mb-4">The Artisans</span>
                <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white mb-6">Di Balik Setiap Cangkir</h2>
                <p class="text-beige font-light opacity-80">Berkenalan dengan para ahli yang berdedikasi menciptakan kesempurnaan rasa.</p>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <?php 
                // Using existing array
                $teams = [
                    ['name' => 'Ahmad R.', 'role' => 'Head Barista', 'image' => 'https://images.unsplash.com/photo-1511367461989-f85a21fda167?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80', 'desc' => 'Pakar kopi dengan 10 tahun pengalaman.'],
                    ['name' => 'Sarah M.', 'role' => 'Master Roaster', 'image' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80', 'desc' => 'Ahli dalam profiling roasting kopi.'],
                    ['name' => 'Budi S.', 'role' => 'Store Manager', 'image' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80', 'desc' => 'Memastikan kualitas operasional prima.'],
                    ['name' => 'Dewi K.', 'role' => 'Quality Control', 'image' => 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80', 'desc' => 'Menjaga konsistensi rasa setiap seduhan.']
                ];
                foreach($teams as $index => $team): ?>
                <div class="glass-card rounded-[2rem] p-6 text-center group hover:-translate-y-2 transition-all duration-500 reveal-up" style="transition-delay: <?= $index * 100; ?>ms">
                    <div class="w-32 h-32 mx-auto rounded-full overflow-hidden mb-6 border-2 border-white/10 group-hover:border-gold transition-colors duration-500">
                        <img src="<?= $team['image']; ?>" 
                             alt="<?= $team['name']; ?>" 
                             class="w-full h-full object-cover grayscale group-hover:grayscale-0 group-hover:scale-110 transition-all duration-700">
                    </div>
                    <h3 class="text-xl font-poppins font-medium text-white mb-1 group-hover:text-gold transition-colors"><?= $team['name']; ?></h3>
                    <p class="text-gold text-xs font-semibold tracking-widest uppercase mb-4"><?= $team['role']; ?></p>
                    <p class="text-beige text-sm font-light opacity-70 leading-relaxed"><?= $team['desc']; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <section class="py-20 bg-surface/30">
        <div class="container mx-auto px-6 lg:px-12 mb-16 text-center reveal-up">
             <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase block mb-4">Gallery</span>
             <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white">Momen Kebahagiaan</h2>
        </div>
        
        <div class="container mx-auto px-6 lg:px-12">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                <?php 
                // Using existing array with Masonry adaptation
                $galleries = [
                    'https://images.unsplash.com/photo-1447933601403-0c6688de566e?w=800&q=80',
                    'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=800&q=80',
                    'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=800&q=80',
                    'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=800&q=80'
                ];
                foreach($galleries as $index => $gallery): 
                    // Dynamic classes to create faux masonry look
                    $spanClass = ($index == 0 || $index == 3) ? 'col-span-2 row-span-2 h-64 md:h-96' : 'col-span-2 md:col-span-2 h-48 md:h-64';
                ?>
                <div class="relative overflow-hidden rounded-[2rem] group cursor-pointer reveal-zoom <?= $spanClass; ?>" style="transition-delay: <?= $index * 100; ?>ms">
                    <img src="<?= $gallery; ?>" 
                         alt="Gallery" 
                         class="w-full h-full object-cover grayscale-[30%] group-hover:grayscale-0 group-hover:scale-110 transition-all duration-700 ease-out opacity-80 group-hover:opacity-100">
                    <div class="absolute inset-0 bg-roast/0 group-hover:bg-roast/40 transition-all duration-500 flex items-center justify-center opacity-0 group-hover:opacity-100 backdrop-blur-sm">
                        <div class="w-14 h-14 rounded-full border border-white/50 flex items-center justify-center text-white/80 group-hover:text-gold group-hover:border-gold transition-colors duration-300">
                            <i class="bx bx-zoom-in text-2xl"></i>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <section class="py-32 bg-roast">
        <div class="container mx-auto px-6 lg:px-12">
            <div class="text-center max-w-2xl mx-auto mb-20 reveal-up">
                <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase block mb-4">Testimonial</span>
                <h2 class="text-4xl lg:text-5xl font-poppins font-bold text-white mb-6">Apa Kata Mereka?</h2>
                <p class="text-beige font-light opacity-80">Cerita dari para penikmat kopi yang telah menjadi bagian dari perjalanan kami.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php 
                // Using existing array
                $testimonials = [
                    ['name' => 'Ahmad R.', 'role' => 'Coffee Enthusiast', 'comment' => 'Kopi terbaik yang pernah saya coba! Rasa dan aromanya sangat khas. Pelayanan juga ramah dan cepat.', 'rating' => 5, 'image' => 'https://randomuser.me/api/portraits/men/11.jpg'],
                    ['name' => 'Siti N.', 'role' => 'Regular Customer', 'comment' => 'Tempat yang nyaman, kopi enak, dan baristanya profesional. Sangat recommended untuk pecinta kopi.', 'rating' => 5, 'image' => 'https://randomuser.me/api/portraits/women/12.jpg'],
                    ['name' => 'Budi W.', 'role' => 'First Time Buyer', 'comment' => 'Pengalaman memesan kopi online yang menyenangkan. Pengiriman cepat dan kualitas terjaga. Akan order lagi!', 'rating' => 5, 'image' => 'https://randomuser.me/api/portraits/men/13.jpg']
                ];
                foreach($testimonials as $index => $testi): ?>
                <div class="glass-card rounded-[2rem] p-8 relative hover:-translate-y-2 transition-transform duration-500 reveal-up" style="transition-delay: <?= $index * 100; ?>ms">
                    <i class="bx bxs-quote-right absolute top-8 right-8 text-6xl text-white/5 z-0"></i>
                    
                    <div class="relative z-10">
                        <div class="flex gap-1 mb-6 text-gold text-sm">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="bx <?= $i <= $testi['rating'] ? 'bxs-star' : 'bx-star text-white/20'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-beige font-light italic leading-relaxed mb-8 opacity-90">"<?= $testi['comment']; ?>"</p>
                        
                        <div class="flex items-center gap-4 pt-6 border-t border-white/5">
                            <img src="<?= $testi['image']; ?>" alt="<?= $testi['name']; ?>" class="w-12 h-12 rounded-full object-cover grayscale border border-white/10">
                            <div>
                                <h4 class="font-poppins font-medium text-white text-sm"><?= $testi['name']; ?></h4>
                                <p class="text-gold text-[10px] tracking-widest uppercase mt-1 font-semibold"><?= $testi['role']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <section class="py-32 relative overflow-hidden border-t border-white/5">
        <div class="absolute inset-0 bg-gradient-to-br from-espresso via-roast to-roast z-0"></div>
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03] z-0"></div>
        
        <div class="container mx-auto px-6 lg:px-12 text-center relative z-10">
            <div class="max-w-4xl mx-auto glass-card rounded-[3rem] p-12 md:p-20 reveal-zoom border-gold/10">
                <div class="w-16 h-16 mx-auto bg-gold/10 rounded-full flex items-center justify-center mb-8">
                    <i class="bx bx-coffee-togo text-gold text-3xl"></i>
                </div>
                <h2 class="text-4xl md:text-5xl lg:text-6xl font-poppins font-bold text-white mb-6">
                    Ready To Experience <br><span class="italic text-gold font-light">The Perfect Cup?</span>
                </h2>
                <p class="text-beige font-light mb-12 max-w-xl mx-auto text-lg opacity-80">
                    Kunjungi kedai kami untuk menikmati seduhan langsung, atau pesan varian favorit Anda untuk dinikmati di rumah.
                </p>
                <div class="flex flex-col sm:flex-row justify-center gap-6">
                    <a href="menu.php" 
                       class="inline-flex items-center justify-center gap-2 bg-gold hover:bg-cream text-espresso font-poppins font-semibold uppercase tracking-widest px-10 py-5 rounded-full transition-all duration-300 hover:scale-105 shadow-[0_10px_30px_rgba(212,165,116,0.2)]">
                        Explore Menu
                        <i class="bx bx-right-arrow-alt text-xl"></i>
                    </a>
                    <a href="contact_us.php" 
                       class="inline-flex items-center justify-center gap-2 bg-transparent hover:bg-white/5 text-white font-poppins font-semibold uppercase tracking-widest px-10 py-5 rounded-full transition-all duration-300 border border-white/20 hover:border-gold hover:text-gold hover:scale-105">
                        Visit Our Store
                    </a>
                </div>
            </div>
        </div>
    </section>
    
</main>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        // --- Scroll Reveal Animation ---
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

        // --- Counter Animation ---
        const speed = 200; // Slower, premium feel
        const counters = document.querySelectorAll('.counter');
        
        const counterObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const counter = entry.target;
                    const updateCount = () => {
                        const target = parseInt(counter.getAttribute('data-target'));
                        const count = parseInt(counter.innerText.replace(/[^0-9]/g, ''));
                        const increment = Math.max(target / speed, 1);
                        
                        if (count < target) {
                            counter.innerText = Math.ceil(count + increment) + (counter.getAttribute('data-target').includes('+') || counter.innerText.includes('+') ? '+' : (counter.innerText.includes('%') ? '%' : ''));
                            setTimeout(updateCount, 20);
                        } else {
                            counter.innerText = counter.getAttribute('data-target') + (counter.parentElement.innerText.includes('Kualitas') ? '%' : '+');
                        }
                    };
                    updateCount();
                    observer.unobserve(counter);
                }
            });
        }, { threshold: 0.5 });
        
        counters.forEach(counter => counterObserver.observe(counter));
    });
</script>

<?php include 'component/footer.php'; ?>