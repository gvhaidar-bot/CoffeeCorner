<?php
// ============================================
// FOOTER - COFFEE CORNER
// Footer untuk halaman customer/frontend (Luxury Redesign)
// ============================================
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
                    darkbg: '#111111',
                    surface: '#1A1A1A',
                    cream: '#FAFAFA',
                    sectext: '#A1A1AA',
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
    html { scroll-behavior: smooth; }
    body { display: flex; flex-direction: column; min-height: 100vh; }
    main { flex: 1; }

    .hover-glow:hover {
        box-shadow: 0 0 20px rgba(212, 165, 116, 0.4);
        border-color: rgba(212, 165, 116, 0.8);
    }
    
    .text-glow:hover {
        text-shadow: 0 0 15px rgba(212, 165, 116, 0.6);
    }

    .reveal-up {
        opacity: 0;
        transform: translateY(30px);
        transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .reveal-active {
        opacity: 1;
        transform: translateY(0);
    }
</style>

<footer class="relative bg-darkbg font-inter mt-auto overflow-hidden border-t border-white/5">
    
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[800px] h-[400px] bg-gold opacity-[0.03] blur-[150px] pointer-events-none z-0"></div>
    <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.02] pointer-events-none z-0"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-6 lg:px-12 pt-20 pb-10">
        
        <div class="bg-surface/50 backdrop-blur-xl border border-white/10 rounded-[2.5rem] p-8 md:p-12 mb-20 flex flex-col md:flex-row items-center justify-between gap-10 reveal-up shadow-[0_20px_40px_rgba(0,0,0,0.4)]">
            <div class="max-w-xl text-center md:text-left">
                <div class="inline-flex items-center gap-2 mb-3">
                    <span class="w-2 h-2 rounded-full bg-gold animate-pulse"></span>
                    <span class="text-gold text-[10px] font-bold tracking-[0.2em] uppercase">Newsletter</span>
                </div>
                <h3 class="text-3xl lg:text-4xl font-poppins font-semibold text-cream mb-3 tracking-tight">
                    Stay Connected With <span class="italic font-light text-gold">CoffieCorner</span>
                </h3>
                <p class="text-sectext font-light">Dapatkan informasi menu terbaru, acara eksklusif, dan promo spesial langsung di kotak masuk Anda.</p>
            </div>
            <div class="w-full md:w-auto flex-shrink-0">
                <form class="relative group flex items-center w-full md:w-[400px]">
                    <input type="email" placeholder="Alamat email Anda..." required
                           class="w-full bg-darkbg/80 border border-white/10 rounded-full py-4 pl-6 pr-36 text-cream placeholder-sectext/60 focus:outline-none focus:border-gold/50 focus:bg-surface transition-all duration-500 font-light text-sm shadow-inner">
                    <button type="submit" 
                            class="absolute right-2 top-1/2 -translate-y-1/2 bg-gold hover:bg-cream text-espresso font-poppins font-semibold uppercase tracking-widest px-6 py-2.5 rounded-full transition-all duration-300 text-xs shadow-[0_5px_15px_rgba(212,165,116,0.2)] hover:shadow-[0_5px_15px_rgba(250,250,250,0.3)]">
                        Subscribe
                    </button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 lg:gap-8 mb-16">
            
            <div class="reveal-up" style="transition-delay: 100ms;">
                <a href="home.php" class="inline-flex items-center gap-3 group mb-6 transition-transform duration-300 hover:scale-105">
                    <div class="w-12 h-12 bg-surface border border-white/10 rounded-xl flex items-center justify-center shadow-lg group-hover:border-gold/50 group-hover:shadow-[0_0_15px_rgba(212,165,116,0.3)] transition-all duration-500">
                        <i class="bx bxs-coffee-bean text-2xl text-gold group-hover:scale-110 transition-transform"></i>
                    </div>
                    <div class="flex flex-col">
                        <h2 class="text-cream text-2xl font-poppins font-bold tracking-tight leading-none group-hover:text-gold transition-colors text-glow">
                            Coffie<span class="font-light italic text-beige">Corner</span>
                        </h2>
                    </div>
                </a>
                <p class="text-sectext text-sm font-light leading-relaxed pr-4 mb-6">
                    Crafting exceptional coffee experiences since 2026. Tempat yang sempurna untuk menikmati simfoni rasa dalam setiap cangkir kopi premium Anda.
                </p>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-[1px] bg-gold/50"></div>
                    <span class="text-gold text-xs tracking-widest uppercase font-semibold">Premium Roastery</span>
                </div>
            </div>

            <div class="reveal-up" style="transition-delay: 200ms;">
                <h3 class="text-cream font-poppins font-semibold text-lg mb-6 tracking-wide">Quick Links</h3>
                <ul class="space-y-4">
                    <?php 
                    $footer_links = [
                        'home.php' => 'Beranda',
                        'about-us.php' => 'Tentang Kami',
                        'menu.php' => 'Menu Produk',
                        'orders.php' => 'Pesanan',
                        'contact_us.php' => 'Kontak'
                    ];
                    foreach($footer_links as $url => $label): ?>
                    <li>
                        <a href="<?= $url; ?>" class="relative group text-sectext hover:text-gold transition-colors duration-300 text-sm font-light inline-block">
                            <?= $label; ?>
                            <span class="absolute -bottom-1 left-0 w-0 h-[1px] bg-gold transition-all duration-300 group-hover:w-full"></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="reveal-up" style="transition-delay: 300ms;">
                <h3 class="text-cream font-poppins font-semibold text-lg mb-6 tracking-wide">Contact Us</h3>
                <ul class="space-y-5">
                    <li class="flex items-start gap-4">
                        <div class="w-8 h-8 rounded-full bg-surface border border-white/5 flex items-center justify-center shrink-0 text-gold shadow-sm mt-0.5">
                            <i class="bx bx-map text-sm"></i>
                        </div>
                        <span class="text-sectext text-sm font-light leading-relaxed">
                            Jl. Kopi No. 123, Jakarta Selatan<br>
                            Indonesia 12345
                        </span>
                    </li>
                    <li class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-full bg-surface border border-white/5 flex items-center justify-center shrink-0 text-gold shadow-sm">
                            <i class="bx bx-envelope text-sm"></i>
                        </div>
                        <a href="mailto:info@coffeecorner.com" class="text-sectext hover:text-gold transition-colors duration-300 text-sm font-light">
                            info@coffeecorner.com
                        </a>
                    </li>
                    <li class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-full bg-surface border border-white/5 flex items-center justify-center shrink-0 text-gold shadow-sm">
                            <i class="bx bx-phone text-sm"></i>
                        </div>
                        <a href="tel:+62123456789" class="text-sectext hover:text-gold transition-colors duration-300 text-sm font-light">
                            +62 123 4567 890
                        </a>
                    </li>
                </ul>
            </div>

            <div class="reveal-up" style="transition-delay: 400ms;">
                <h3 class="text-cream font-poppins font-semibold text-lg mb-6 tracking-wide">Opening Hours</h3>
                <ul class="space-y-3 mb-8">
                    <li class="flex justify-between items-center text-sm font-light border-b border-white/5 pb-2">
                        <span class="text-sectext">Senin – Jumat</span>
                        <span class="text-gold">08:00 - 22:00</span>
                    </li>
                    <li class="flex justify-between items-center text-sm font-light border-b border-white/5 pb-2">
                        <span class="text-sectext">Sabtu – Minggu</span>
                        <span class="text-gold">09:00 - 23:00</span>
                    </li>
                </ul>
                
                <h3 class="text-cream font-poppins font-semibold text-sm mb-4 tracking-wide uppercase text-[10px]">Follow Our Journey</h3>
                <div class="flex gap-3">
                    <a href="https://instagram.com" target="_blank" 
                       class="w-10 h-10 bg-surface border border-white/10 rounded-full flex items-center justify-center text-sectext hover:text-espresso hover:bg-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                        <i class="bx bxl-instagram text-lg"></i>
                    </a>
                    <a href="https://facebook.com" target="_blank" 
                       class="w-10 h-10 bg-surface border border-white/10 rounded-full flex items-center justify-center text-sectext hover:text-espresso hover:bg-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                        <i class="bx bxl-facebook text-lg"></i>
                    </a>
                    <a href="https://tiktok.com" target="_blank" 
                       class="w-10 h-10 bg-surface border border-white/10 rounded-full flex items-center justify-center text-sectext hover:text-espresso hover:bg-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                        <i class="bx bxl-tiktok text-lg"></i>
                    </a>
                    <a href="https://wa.me/62123456789" target="_blank" 
                       class="w-10 h-10 bg-surface border border-white/10 rounded-full flex items-center justify-center text-sectext hover:text-espresso hover:bg-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                        <i class="bx bxl-whatsapp text-lg"></i>
                    </a>
                </div>
            </div>

        </div>

        <div class="w-full h-[1px] bg-gradient-to-r from-transparent via-gold/30 to-transparent mb-8 reveal-up"></div>

        <div class="flex flex-col md:flex-row justify-between items-center gap-4 reveal-up">
            <p class="text-sectext text-xs font-light tracking-wide text-center md:text-left">
                &copy; <?= date('Y'); ?> <span class="text-cream font-medium">CoffieCorner</span>. All Rights Reserved.
            </p>
            
            <div class="flex flex-wrap justify-center gap-6">
                <a href="#" class="text-sectext hover:text-gold text-xs font-light transition-colors duration-300">Privacy Policy</a>
                <a href="#" class="text-sectext hover:text-gold text-xs font-light transition-colors duration-300">Terms of Service</a>
            </div>

            <p class="text-sectext text-xs font-light tracking-wide text-center md:text-right flex items-center gap-1.5">
                Developed with <i class="bx bxs-heart text-gold text-sm animate-pulse"></i> and coffee.
            </p>
        </div>
        
    </div>

    <div class="fixed bottom-8 right-8 z-50">
        <button id="backToTop" class="bg-surface/80 backdrop-blur-md border border-white/10 hover:border-gold hover:bg-gold w-12 h-12 rounded-full flex items-center justify-center text-gold hover:text-espresso transition-all duration-500 hover:scale-110 shadow-[0_10px_30px_rgba(0,0,0,0.5)] group">
            <i class="bx bx-up-arrow-alt text-2xl group-hover:-translate-y-1 transition-transform duration-300"></i>
        </button>
    </div>
</footer>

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

        const revealElements = document.querySelectorAll('.reveal-up');
        revealElements.forEach(el => observer.observe(el));

        // --- Back to Top Button Logic ---
        const backToTopBtn = document.getElementById('backToTop');
        
        if (backToTopBtn) {
            // Initial styling for hidden state
            backToTopBtn.style.opacity = '0';
            backToTopBtn.style.visibility = 'hidden';
            backToTopBtn.style.transform = 'translateY(20px)';
            backToTopBtn.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';

            window.addEventListener('scroll', () => {
                if (window.scrollY > 400) {
                    backToTopBtn.style.opacity = '1';
                    backToTopBtn.style.visibility = 'visible';
                    backToTopBtn.style.transform = 'translateY(0) scale(1)';
                } else {
                    backToTopBtn.style.opacity = '0';
                    backToTopBtn.style.visibility = 'hidden';
                    backToTopBtn.style.transform = 'translateY(20px) scale(0.9)';
                }
            });
            
            backToTopBtn.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
        }
    });
</script>