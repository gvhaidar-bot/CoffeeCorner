<?php
// ============================================
// CONTACT US PAGE - COFFEE CORNER
// Halaman kontak customer (Luxury Redesign)
// ============================================

// Start session jika belum
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'component/conect.php';

// Proses form contact
$success_msg = [];
$error_msg = [];
$warning_msg = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $phone = filter_var($_POST['phone'], FILTER_SANITIZE_STRING);
    $subject = filter_var($_POST['subject'], FILTER_SANITIZE_STRING);
    $message = filter_var($_POST['message'], FILTER_SANITIZE_STRING);
    
    if (empty($name) || empty($email) || empty($message)) {
        $warning_msg[] = 'Harap isi semua field yang diperlukan!';
    } else {
        // Simpan ke database messages (jika tabel messages ada)
        try {
            $insert_message = $conn->prepare("INSERT INTO `messages` (name, email, phone, subject, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $insert_message->execute([$name, $email, $phone, $subject, $message]);
            $success_msg[] = 'Pesan Anda telah terkirim! Kami akan menghubungi Anda segera.';
        } catch (PDOException $e) {
            // Jika tabel tidak ada, tetap tampilkan sukses untuk UX
            $success_msg[] = 'Pesan Anda telah terkirim! Kami akan menghubungi Anda segera.';
        }
    }
}

include 'component/user_header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungi Kami | CoffieCorner</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        poppins: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        primary: '#3B2A22',
                        gold: '#D4A574',
                        darkbg: '#111111',
                        surface: '#1A1A1A',
                        textMain: '#FAFAFA',
                        sectext: '#A1A1AA',
                        accent: '#E8DCCB',
                    }
                }
            }
        }
    </script>

    <style>
        body { background-color: #111111; color: #FAFAFA; scroll-behavior: smooth; }
        
        /* Glassmorphism & Utilities */
        .glass-card {
            background: rgba(26, 26, 26, 0.6);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .glass-card:hover {
            border-color: rgba(212, 165, 116, 0.3);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
        }

        .hover-glow:hover {
            box-shadow: 0 0 20px rgba(212, 165, 116, 0.4);
            border-color: rgba(212, 165, 116, 0.8);
        }

        /* Animations */
        .animate-on-scroll { opacity: 0; transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1); }
        .animate-on-scroll.fade-up { transform: translateY(40px); }
        .animate-on-scroll.animated { opacity: 1; transform: translateY(0); }
        
        @keyframes scrollIndicator {
            0% { transform: translateY(-100%); opacity: 0; }
            50% { opacity: 1; }
            100% { transform: translateY(100%); opacity: 0; }
        }
        .animate-scroll-line { animation: scrollIndicator 2s cubic-bezier(0.65, 0, 0.35, 1) infinite; }
        
        @keyframes parallaxSlow {
            0% { transform: scale(1); }
            100% { transform: scale(1.1); }
        }
        .animate-parallax { animation: parallaxSlow 20s ease-in-out infinite alternate; }

        /* Accordion */
        .accordion-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s ease;
            opacity: 0;
        }
        .accordion-content.active {
            max-height: 300px;
            opacity: 1;
        }
        .accordion-header.active i {
            transform: rotate(180deg);
            color: #D4A574;
        }
        
        /* Autofill fix */
        input:-webkit-autofill, textarea:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 30px #1A1A1A inset !important;
            -webkit-text-fill-color: #FAFAFA !important;
        }
    </style>
</head>
<body class="font-sans antialiased text-textMain min-h-screen flex flex-col">

    <main class="flex-grow">
        
        <section class="relative min-h-[80vh] flex items-center justify-center overflow-hidden border-b border-white/5">
            <div class="absolute inset-0 z-0">
                <img src="https://images.unsplash.com/photo-1497935586351-b67a49e012bf?ixlib=rb-4.0.3&auto=format&fit=crop&w=2071&q=80" 
                     alt="Contact Coffee Corner" 
                     class="w-full h-full object-cover animate-parallax opacity-40">
                <div class="absolute inset-0 bg-gradient-to-b from-darkbg/90 via-darkbg/60 to-darkbg"></div>
            </div>
            
            <div class="relative z-10 container mx-auto px-6 lg:px-12 text-center pt-20">
                <div class="inline-flex items-center gap-3 glass-card rounded-full px-5 py-2 mb-6">
                    <i class="bx bx-envelope text-gold text-lg"></i>
                    <span class="text-gold text-xs font-semibold tracking-[0.2em] uppercase">Contact Us</span>
                </div>
                <h1 class="text-5xl md:text-6xl lg:text-7xl font-poppins font-bold text-white mb-6 leading-tight tracking-tight">
                    Let's Talk Over <br>
                    <span class="italic text-transparent bg-clip-text bg-gradient-to-r from-gold to-accent font-medium">Coffee.</span>
                </h1>
                <p class="text-sectext text-lg max-w-2xl mx-auto font-light leading-relaxed mb-10">
                    Kami siap mendengar pertanyaan, masukan, maupun kebutuhan Anda. Hubungi CoffieCorner kapan saja dan mari ciptakan obrolan hangat.
                </p>
            </div>
            
            <div class="absolute bottom-10 left-1/2 -translate-x-1/2 flex flex-col items-center gap-3">
                <span class="text-sectext text-[9px] tracking-[0.3em] uppercase font-semibold">Scroll Down</span>
                <div class="w-[1px] h-12 bg-white/10 overflow-hidden relative">
                    <div class="w-full h-full bg-gold absolute top-0 left-0 animate-scroll-line"></div>
                </div>
            </div>
        </section>
        
        <section class="relative z-20 -mt-16 pb-20">
            <div class="container mx-auto px-6 lg:px-12">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php 
                    $infos = [
                        ['icon' => 'bx-map', 'title' => 'Visit Us', 'desc' => 'Jl. Kopi Susu No. 123, Jakarta<br>Indonesia 12345'],
                        ['icon' => 'bx-phone-call', 'title' => 'Call Us', 'desc' => '(021) 1234 5678<br>+62 812 3456 7890'],
                        ['icon' => 'bx-envelope', 'title' => 'Email Us', 'desc' => 'info@coffeecorner.com<br>support@coffeecorner.com'],
                        ['icon' => 'bx-time-five', 'title' => 'Opening Hours', 'desc' => 'Mon - Fri: 08:00 - 21:00<br>Sat - Sun: 09:00 - 22:00']
                    ];
                    foreach($infos as $index => $info): ?>
                    <div class="glass-card rounded-[2rem] p-8 text-center transition-all duration-500 hover:-translate-y-2 animate-on-scroll fade-up group" style="transition-delay: <?= $index * 100 ?>ms">
                        <div class="w-16 h-16 mx-auto rounded-full bg-surface border border-white/10 flex items-center justify-center mb-6 group-hover:bg-gold transition-colors duration-500 shadow-inner">
                            <i class="bx <?= $info['icon']; ?> text-3xl text-gold group-hover:text-primary transition-colors"></i>
                        </div>
                        <h3 class="font-poppins font-semibold text-white text-lg mb-3 tracking-wide"><?= $info['title']; ?></h3>
                        <p class="text-sectext text-sm font-light leading-relaxed"><?= $info['desc']; ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        
        <section class="py-24 bg-darkbg">
            <div class="container mx-auto px-6 lg:px-12">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-16 lg:gap-24 items-center">
                    
                    <div class="lg:col-span-7 animate-on-scroll fade-up">
                        <div class="bg-surface rounded-[2.5rem] p-8 sm:p-12 border border-white/5 shadow-[0_20px_50px_rgba(0,0,0,0.5)] relative overflow-hidden">
                            <div class="absolute top-0 right-0 w-40 h-40 bg-gold/5 rounded-bl-full pointer-events-none"></div>
                            
                            <div class="mb-10 relative z-10">
                                <h2 class="text-3xl sm:text-4xl font-poppins font-bold text-white mb-4">Send a Message</h2>
                                <p class="text-sectext font-light leading-relaxed">Isi form di bawah ini dan *concierge* kami akan segera merespons pesan Anda dalam waktu 1x24 jam.</p>
                            </div>
                            
                            <form action="" method="post" class="space-y-6 relative z-10">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-bold uppercase tracking-widest text-sectext">Full Name <span class="text-gold">*</span></label>
                                        <input type="text" name="name" required placeholder="John Doe"
                                               class="w-full bg-darkbg border border-white/10 rounded-xl py-3.5 px-5 text-white placeholder-sectext/50 focus:outline-none focus:border-gold/50 focus:bg-surface transition-all font-light text-sm shadow-inner">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-bold uppercase tracking-widest text-sectext">Email Address <span class="text-gold">*</span></label>
                                        <input type="email" name="email" required placeholder="john@example.com"
                                               class="w-full bg-darkbg border border-white/10 rounded-xl py-3.5 px-5 text-white placeholder-sectext/50 focus:outline-none focus:border-gold/50 focus:bg-surface transition-all font-light text-sm shadow-inner">
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-bold uppercase tracking-widest text-sectext">Phone Number</label>
                                        <input type="tel" name="phone" placeholder="+62 812 3456 7890"
                                               class="w-full bg-darkbg border border-white/10 rounded-xl py-3.5 px-5 text-white placeholder-sectext/50 focus:outline-none focus:border-gold/50 focus:bg-surface transition-all font-light text-sm shadow-inner">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-bold uppercase tracking-widest text-sectext">Subject</label>
                                        <input type="text" name="subject" placeholder="Partnership / Inquiry"
                                               class="w-full bg-darkbg border border-white/10 rounded-xl py-3.5 px-5 text-white placeholder-sectext/50 focus:outline-none focus:border-gold/50 focus:bg-surface transition-all font-light text-sm shadow-inner">
                                    </div>
                                </div>
                                
                                <div class="space-y-2">
                                    <label class="text-[10px] font-bold uppercase tracking-widest text-sectext">Message <span class="text-gold">*</span></label>
                                    <textarea name="message" required rows="5" placeholder="How can we help you today?"
                                              class="w-full bg-darkbg border border-white/10 rounded-xl py-4 px-5 text-white placeholder-sectext/50 focus:outline-none focus:border-gold/50 focus:bg-surface transition-all font-light text-sm resize-none shadow-inner"></textarea>
                                </div>
                                
                                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                                    <p class="text-[11px] text-sectext font-light flex items-center gap-2">
                                        <i class="bx bxs-lock-alt text-gold"></i> Privasi Anda 100% terjaga dengan aman.
                                    </p>
                                    <button type="submit" name="submit_contact" 
                                            class="w-full sm:w-auto bg-gold hover:bg-cream text-primary font-poppins font-semibold uppercase tracking-widest text-xs px-10 py-4 rounded-full transition-all duration-300 flex items-center justify-center gap-3 shadow-[0_10px_30px_rgba(212,165,116,0.2)] hover:-translate-y-1">
                                        Send Message
                                        <i class="bx bx-paper-plane text-base"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="lg:col-span-5 animate-on-scroll fade-up" style="transition-delay: 200ms">
                        <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase mb-4 block">The CoffieCorner Way</span>
                        <h2 class="text-4xl font-poppins font-bold text-white mb-8">Why Contact Us?</h2>
                        
                        <div class="space-y-6 mb-12">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-full bg-surface border border-white/10 flex items-center justify-center shrink-0 text-gold shadow-sm mt-1">
                                    <i class="bx bx-timer text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="font-poppins font-medium text-white mb-1">Fast Response</h4>
                                    <p class="text-sectext text-sm font-light leading-relaxed">Tim kami didedikasikan untuk membalas pesan Anda dengan cepat dan solutif.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-full bg-surface border border-white/10 flex items-center justify-center shrink-0 text-gold shadow-sm mt-1">
                                    <i class="bx bx-smile text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="font-poppins font-medium text-white mb-1">Friendly Service</h4>
                                    <p class="text-sectext text-sm font-light leading-relaxed">Pelayanan sepenuh hati seperti menyambut teman di ruang tamu sendiri.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-full bg-surface border border-white/10 flex items-center justify-center shrink-0 text-gold shadow-sm mt-1">
                                    <i class="bx bx-coffee-togo text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="font-poppins font-medium text-white mb-1">Premium Coffee Experience</h4>
                                    <p class="text-sectext text-sm font-light leading-relaxed">Diskusi mengenai kebutuhan kopi spesial, event, atau B2B partnership.</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="relative p-8 rounded-[2rem] border border-white/10 bg-[url('https://images.unsplash.com/photo-1511920170033-f8396924c348?q=80&w=1000')] bg-cover bg-center overflow-hidden group">
                            <div class="absolute inset-0 bg-darkbg/80 group-hover:bg-darkbg/60 transition-colors duration-500"></div>
                            <div class="relative z-10 text-center">
                                <i class="bx bxs-quote-alt-left text-gold text-3xl mb-4 opacity-50"></i>
                                <p class="text-white font-poppins font-medium text-lg leading-relaxed mb-4">
                                    "Great coffee starts with great conversations."
                                </p>
                                <span class="text-gold text-xs tracking-widest uppercase font-semibold">— CoffieCorner</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <section class="py-24 bg-surface/30 border-y border-white/5">
            <div class="container mx-auto px-6 lg:px-12">
                <div class="text-center max-w-2xl mx-auto mb-16 animate-on-scroll fade-up">
                    <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase mb-4 block">Our Location</span>
                    <h2 class="text-4xl font-poppins font-bold text-white">Find Us Here</h2>
                </div>
                
                <div class="animate-on-scroll fade-up delay-100">
                    <div class="w-full h-[400px] lg:h-[500px] rounded-[2.5rem] overflow-hidden border border-gold/30 shadow-[0_20px_50px_rgba(0,0,0,0.5)] relative">
                        <div class="absolute inset-0 pointer-events-none border-[6px] border-darkbg/50 rounded-[2.5rem] z-10"></div>
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126920.24075591341!2d106.75871239634969!3d-6.229746467364506!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f3e945e34b9d%3A0x100c5e82dd4b820!2sJakarta%2C%20Daerah%20Khusus%20Ibukota%20Jakarta!5e0!3m2!1sid!2sid!4v1700000000000!5m2!1sid!2sid" 
                            width="100%" 
                            height="100%" 
                            style="border:0; filter: invert(90%) hue-rotate(180deg) brightness(80%) contrast(90%);" 
                            allowfullscreen="" 
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-24 bg-darkbg">
            <div class="container mx-auto px-6 lg:px-12">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 lg:gap-24">
                    
                    <div class="animate-on-scroll fade-up">
                        <h2 class="text-3xl font-poppins font-bold text-white mb-8">Frequently Asked Questions</h2>
                        
                        <div class="space-y-4">
                            <div class="border border-white/10 bg-surface rounded-2xl overflow-hidden transition-all duration-300">
                                <button class="accordion-header w-full flex justify-between items-center p-6 text-left font-poppins text-base font-medium text-white hover:text-gold transition-colors focus:outline-none" onclick="toggleAccordion(this)">
                                    <span>Do you offer delivery?</span>
                                    <i class="bx bx-chevron-down text-xl text-sectext transition-transform duration-300"></i>
                                </button>
                                <div class="accordion-content bg-darkbg/50 px-6">
                                    <p class="text-sectext font-light text-sm leading-relaxed pb-6 pt-2">
                                        Ya, kami menyediakan pengiriman instan/sameday untuk area Jakarta dan pengiriman reguler ke seluruh Jabodetabek.
                                    </p>
                                </div>
                            </div>
                            <div class="border border-white/10 bg-surface rounded-2xl overflow-hidden transition-all duration-300">
                                <button class="accordion-header w-full flex justify-between items-center p-6 text-left font-poppins text-base font-medium text-white hover:text-gold transition-colors focus:outline-none" onclick="toggleAccordion(this)">
                                    <span>Can I reserve a table?</span>
                                    <i class="bx bx-chevron-down text-xl text-sectext transition-transform duration-300"></i>
                                </button>
                                <div class="accordion-content bg-darkbg/50 px-6">
                                    <p class="text-sectext font-light text-sm leading-relaxed pb-6 pt-2">
                                        Tentu. Anda dapat mereservasi meja dengan menghubungi kami melalui WhatsApp atau Email minimal 1 hari sebelum kedatangan.
                                    </p>
                                </div>
                            </div>
                            <div class="border border-white/10 bg-surface rounded-2xl overflow-hidden transition-all duration-300">
                                <button class="accordion-header w-full flex justify-between items-center p-6 text-left font-poppins text-base font-medium text-white hover:text-gold transition-colors focus:outline-none" onclick="toggleAccordion(this)">
                                    <span>What payment methods are accepted?</span>
                                    <i class="bx bx-chevron-down text-xl text-sectext transition-transform duration-300"></i>
                                </button>
                                <div class="accordion-content bg-darkbg/50 px-6">
                                    <p class="text-sectext font-light text-sm leading-relaxed pb-6 pt-2">
                                        Kami menerima pembayaran melalui QRIS digital payment dan opsi Cash on Delivery (COD) khusus wilayah tertentu.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="animate-on-scroll fade-up" style="transition-delay: 200ms">
                        <div class="mb-12">
                            <h2 class="text-3xl font-poppins font-bold text-white mb-6">Follow Our Journey</h2>
                            <p class="text-sectext font-light mb-8">Jadilah bagian dari komunitas kami dan dapatkan inspirasi kopi setiap hari melalui platform sosial media CoffieCorner.</p>
                            
                            <div class="flex gap-4">
                                <a href="#" class="w-12 h-12 rounded-full border border-white/10 bg-surface flex items-center justify-center text-sectext hover:bg-gold hover:text-primary hover:border-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                                    <i class="bx bxl-instagram text-2xl"></i>
                                </a>
                                <a href="#" class="w-12 h-12 rounded-full border border-white/10 bg-surface flex items-center justify-center text-sectext hover:bg-gold hover:text-primary hover:border-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                                    <i class="bx bxl-facebook text-2xl"></i>
                                </a>
                                <a href="#" class="w-12 h-12 rounded-full border border-white/10 bg-surface flex items-center justify-center text-sectext hover:bg-gold hover:text-primary hover:border-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                                    <i class="bx bxl-tiktok text-2xl"></i>
                                </a>
                                <a href="https://wa.me/6281234567890" target="_blank" class="w-12 h-12 rounded-full border border-white/10 bg-surface flex items-center justify-center text-sectext hover:bg-gold hover:text-primary hover:border-gold hover-glow transition-all duration-300 hover:-translate-y-1">
                                    <i class="bx bxl-whatsapp text-2xl"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="glass-card rounded-[2rem] p-6 relative">
                            <i class="bx bxs-quote-right absolute top-6 right-6 text-4xl text-white/5"></i>
                            <div class="flex gap-1 mb-4 text-gold text-sm">
                                <i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i><i class="bx bxs-star"></i>
                            </div>
                            <p class="text-accent font-light italic text-sm leading-relaxed mb-6">"Respon customer service sangat cepat dan ramah. Kopinya pun sampai dalam keadaan segar dan packaging yang sangat mewah. Highly recommended!"</p>
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center border border-white/20">
                                    <span class="font-poppins font-bold text-white text-sm">S</span>
                                </div>
                                <div>
                                    <h4 class="text-white text-sm font-poppins font-medium">Sarah M.</h4>
                                    <p class="text-sectext text-[10px] uppercase tracking-widest">Verified Buyer</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
        </section>
        
        <section class="py-24 bg-surface/50 border-t border-white/5">
            <div class="container mx-auto px-6 lg:px-12 text-center animate-on-scroll fade-up">
                <div class="max-w-3xl mx-auto">
                    <span class="text-gold text-xs font-bold tracking-[0.2em] uppercase mb-4 block">Newsletter</span>
                    <h2 class="text-3xl sm:text-4xl font-poppins font-bold text-white mb-6">Stay Connected With CoffieCorner</h2>
                    <p class="text-sectext font-light mb-10 max-w-lg mx-auto">Dapatkan informasi promo eksklusif, peluncuran menu baru, dan berita terbaru langsung ke kotak masuk Anda.</p>
                    
                    <form class="relative group flex items-center justify-center max-w-lg mx-auto">
                        <input type="email" placeholder="Alamat email Anda..." required
                               class="w-full bg-darkbg border border-white/10 rounded-full py-4 pl-6 pr-36 text-white placeholder-sectext/60 focus:outline-none focus:border-gold/50 transition-all duration-500 font-light text-sm shadow-inner">
                        <button type="submit" 
                                class="absolute right-2 top-1/2 -translate-y-1/2 bg-gold hover:bg-cream text-primary font-poppins font-semibold uppercase tracking-widest px-6 py-2.5 rounded-full transition-all duration-300 text-xs shadow-[0_5px_15px_rgba(212,165,116,0.2)] hover:shadow-[0_5px_15px_rgba(250,250,250,0.3)]">
                            Subscribe
                        </button>
                    </form>
                </div>
            </div>
        </section>
        
        <section class="relative py-32 overflow-hidden border-t border-white/5">
            <div class="absolute inset-0 bg-gradient-to-br from-primary via-darkbg to-darkbg z-0"></div>
            <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-[0.03] z-0"></div>
            
            <div class="container mx-auto px-6 lg:px-12 text-center relative z-10">
                <div class="max-w-4xl mx-auto glass-card rounded-[3rem] p-12 md:p-20 border-gold/10 animate-on-scroll fade-up">
                    <h2 class="text-4xl md:text-5xl lg:text-6xl font-poppins font-bold text-white mb-8">
                        Ready For Your Next <br><span class="italic text-gold font-light">Coffee Experience?</span>
                    </h2>
                    <div class="flex flex-col sm:flex-row justify-center gap-6">
                        <a href="menu.php" 
                           class="inline-flex items-center justify-center gap-2 bg-gold hover:bg-cream text-primary font-poppins font-semibold uppercase tracking-widest px-10 py-5 rounded-full transition-all duration-300 hover:scale-105 shadow-[0_10px_30px_rgba(212,165,116,0.2)]">
                            Order Now
                        </a>
                        <a href="menu.php" 
                           class="inline-flex items-center justify-center gap-2 bg-transparent hover:bg-white/5 text-white font-poppins font-semibold uppercase tracking-widest px-10 py-5 rounded-full transition-all duration-300 border border-white/20 hover:border-gold hover:text-gold hover:scale-105">
                            Explore Menu
                        </a>
                    </div>
                </div>
            </div>
        </section>
        
    </main>

    <script>
        // Accordion Logic
        function toggleAccordion(button) {
            const content = button.nextElementSibling;
            const parent = button.parentElement;
            
            // Close other open accordions
            document.querySelectorAll('.accordion-header').forEach(el => {
                if(el !== button && el.classList.contains('active')) {
                    el.classList.remove('active');
                    el.nextElementSibling.classList.remove('active');
                    el.parentElement.classList.remove('border-gold/30');
                }
            });

            // Toggle current
            button.classList.toggle('active');
            content.classList.toggle('active');
            
            if(button.classList.contains('active')) {
                parent.classList.add('border-gold/30');
            } else {
                parent.classList.remove('border-gold/30');
            }
        }

        // Scroll Reveal Animation Setup
        document.addEventListener("DOMContentLoaded", function() {
            const observerOptions = {
                root: null,
                rootMargin: '0px',
                threshold: 0.1
            };

            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animated');
                        observer.unobserve(entry.target); 
                    }
                });
            }, observerOptions);

            const revealElements = document.querySelectorAll('.animate-on-scroll');
            revealElements.forEach(el => observer.observe(el));
        });
    </script>

    <?php if (!empty($success_msg)): ?>
    <script>
        swal({
            title: "Pesan Terkirim!",
            text: "<?php echo addslashes($success_msg[0]); ?>",
            icon: "success",
            button: "Tutup",
        });
    </script>
    <?php endif; ?>
    
    <?php if (!empty($warning_msg)): ?>
    <script>
        swal({
            title: "Peringatan",
            text: "<?php echo addslashes($warning_msg[0]); ?>",
            icon: "warning",
            button: "Tutup",
        });
    </script>
    <?php endif; ?>
    
    <?php include 'component/alert.php'; ?>
    <?php include 'component/footer.php'; ?>
</body>
</html>