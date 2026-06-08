<?php
// ============================================
// REGISTER CUSTOMER - COFFEE CORNER
// REDESIGNED: Premium Membership Experience
// ============================================

// Pastikan session dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Koneksi database
include 'component/conect.php';

// Cek jika sudah login, redirect ke home
if (isset($_COOKIE['user_id'])) {
    $check_cookie = $conn->prepare("SELECT user_id FROM `users` WHERE user_id = ?");
    $check_cookie->execute([$_COOKIE['user_id']]);
    if ($check_cookie->rowCount() > 0) {
        header('Location: home.php');
        exit();
    } else {
        setcookie('user_id', '', time() - 3600, '/');
    }
}

$upload_dir = 'uploaded_files/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Inisialisasi variabel
$warning_msg = [];
$error_msg = [];
$success_msg = [];

if (isset($_POST['submit'])) {
    $id = unique_id();
    $name = $_POST['name'];
    $name = filter_var($name, FILTER_SANITIZE_STRING);

    $email = $_POST['email'];
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
     
    $password = $_POST['password'];
    $cpass = $_POST['cpass'];

    $image = $_FILES['image']['name'] ?? '';
    $image = filter_var($image, FILTER_SANITIZE_STRING);

    if (!empty($image)) {
        $ext = pathinfo($image, PATHINFO_EXTENSION);
        $rename = unique_id() . '.' . $ext;
        $image_tmp_name = $_FILES['image']['tmp_name'];
        $image_folder = $upload_dir . $rename;
        $image_size = $_FILES['image']['size'];
    } else {
        $rename = '';
        $image_tmp_name = '';
        $image_folder = '';
        $image_size = 0;
    }

    // Cek email sudah terdaftar di tabel users (customer)
    $select_user = $conn->prepare("SELECT * FROM `users` WHERE email = ?");
    $select_user->execute([$email]);

    if ($select_user->rowCount() > 0) {
        $warning_msg[] = "Email sudah terdaftar! Silakan gunakan email lain.";
    } else {
        if ($password != $cpass) {
            $warning_msg[] = "Password tidak cocok!";
        } elseif (strlen($password) < 6) {
            $error_msg[] = "Password minimal 6 karakter!";
        } elseif ($image_size > 2000000) {
            $warning_msg[] = "Ukuran gambar terlalu besar! Maksimal 2MB.";
        } else {
            $hashed_password = password_hash($cpass, PASSWORD_DEFAULT);
            
            // Insert ke tabel users (bukan sellers)
            $insert_user = $conn->prepare("INSERT INTO `users` (user_id, name, email, password, image) VALUES (?, ?, ?, ?, ?)");
            $insert_user->execute([$id, $name, $email, $hashed_password, $rename]);

            if ($insert_user) {
                if (!empty($image)) {
                    if (move_uploaded_file($image_tmp_name, $image_folder)) {
                        $_SESSION['register_success'] = "Registrasi berhasil! Silakan login.";
                    } else {
                        $_SESSION['register_warning'] = "Gagal mengupload gambar, tapi akun sudah terdaftar.";
                    }
                } else {
                    $_SESSION['register_success'] = "Registrasi berhasil! Silakan login.";
                }
                
                // Redirect ke halaman login customer
                header('Location: login.php');
                exit();
            } else {
                $error_msg[] = "Registrasi gagal! Silakan coba lagi.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join The Coffee Experience | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.tailwindcss.com"></script>
    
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
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideLeft {
            from { opacity: 0; transform: translateX(30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        @keyframes glowPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(212, 165, 116, 0.4); }
            50% { box-shadow: 0 0 0 4px rgba(212, 165, 116, 0.15); }
        }
        
        .animate-fade-in { animation: fadeIn 0.6s ease-out forwards; }
        .animate-slide-up { animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .animate-slide-left { animation: slideLeft 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .animate-float { animation: float 6s ease-in-out infinite; }
        
        .form-input {
            width: 100%;
            padding: 1rem 1.25rem 1rem 2.75rem;
            background: #1A1A1A;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1rem;
            color: #FAFAFA;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }
        .form-input:focus {
            outline: none;
            border-color: #D4A574;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
            background: #1A1A1A;
        }
        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }
        
        .form-input-error {
            border-color: #EF4444;
        }
        .form-input-error:focus {
            border-color: #EF4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }
        
        .glass-card {
            background: rgba(26, 26, 26, 0.6);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .checkbox-custom {
            appearance: none;
            width: 18px;
            height: 18px;
            background: #1A1A1A;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }
        .checkbox-custom:checked {
            background: #D4A574;
            border-color: #D4A574;
        }
        .checkbox-custom:checked::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #111111;
            font-size: 11px;
            font-weight: bold;
        }
        .checkbox-custom:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(212, 165, 116, 0.3);
        }
        
        /* Password Strength Indicator */
        .strength-bar {
            height: 3px;
            border-radius: 3px;
            transition: all 0.3s ease;
        }
        .strength-weak { width: 33%; background: #EF4444; }
        .strength-medium { width: 66%; background: #F59E0B; }
        .strength-strong { width: 100%; background: #22C55E; }
        
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(212, 165, 116, 0.3); border-radius: 10px; }
    </style>
</head>
<body class="font-inter antialiased bg-roast overflow-hidden h-screen">

<div class="flex flex-col lg:flex-row h-screen">
    
    <!-- ============================================ -->
    <!-- LEFT SECTION: REGISTRATION FORM (50%) -->
    <!-- ============================================ -->
    <div class="flex-1 lg:w-[50%] flex items-center justify-center p-6 md:p-8 lg:p-12 overflow-y-auto bg-roast">
        <div class="w-full max-w-md">
            
            <!-- Logo for Mobile -->
            <div class="text-center mb-8 lg:hidden">
                <div class="w-14 h-14 rounded-2xl bg-gold/20 backdrop-blur-sm flex items-center justify-center border border-gold/30 mx-auto mb-3">
                    <i class='bx bx-coffee-togo text-gold text-2xl'></i>
                </div>
                <h1 class="font-poppins font-bold text-white text-xl">CoffieCorner</h1>
                <p class="text-gold text-[9px] font-semibold tracking-[0.2em] uppercase mt-1">Premium Coffee</p>
            </div>
            
            <!-- Form Card -->
            <div class="animate-slide-up">
                <!-- Welcome Header -->
                <div class="text-center mb-8">
                    <div class="inline-flex items-center gap-2 bg-gold/10 rounded-full px-4 py-1.5 mb-4 border border-gold/20">
                        <i class='bx bx-user-plus text-gold text-xs'></i>
                        <span class="text-gold text-[9px] font-semibold tracking-[0.2em] uppercase">Join The Experience</span>
                    </div>
                    <h2 class="font-poppins font-bold text-3xl text-white mb-2">Create Your Account</h2>
                    <p class="text-white/40 text-sm font-light">Mulai perjalanan kopi premium Anda bersama CoffieCorner.</p>
                </div>
                
                <!-- Alert Messages (DIPERTAHANKAN LOGIKANYA) -->
                <?php if (!empty($warning_msg)): ?>
                    <?php foreach($warning_msg as $msg): ?>
                        <div class="mb-4 bg-gold/10 border border-gold/30 text-gold px-5 py-4 rounded-xl flex items-center gap-3 animate-fade-in">
                            <i class='bx bx-info-circle text-xl'></i>
                            <span class="text-sm"><?= htmlspecialchars($msg); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if (!empty($error_msg)): ?>
                    <?php foreach($error_msg as $msg): ?>
                        <div class="mb-4 bg-red-500/10 border border-red-500/30 text-red-400 px-5 py-4 rounded-xl flex items-center gap-3 animate-fade-in">
                            <i class='bx bx-x-circle text-xl'></i>
                            <span class="text-sm"><?= htmlspecialchars($msg); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <!-- Registration Form -->
                <form action="" method="post" enctype="multipart/form-data" class="space-y-5">
                    
                    <!-- Full Name Field -->
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-white/40 mb-2">Full Name</label>
                        <div class="relative">
                            <div class="absolute left-4 top-1/2 -translate-y-1/2 text-white/30">
                                <i class='bx bx-user text-lg'></i>
                            </div>
                            <input type="text" name="name" required 
                                class="form-input"
                                placeholder="Your full name">
                        </div>
                    </div>
                    
                    <!-- Email Field -->
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-white/40 mb-2">Email Address</label>
                        <div class="relative">
                            <div class="absolute left-4 top-1/2 -translate-y-1/2 text-white/30">
                                <i class='bx bx-envelope text-lg'></i>
                            </div>
                            <input type="email" name="email" required 
                                class="form-input"
                                placeholder="hello@coffeecorner.com">
                        </div>
                    </div>
                    
                    <!-- Password Fields Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Password Field -->
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-white/40 mb-2">Password</label>
                            <div class="relative">
                                <div class="absolute left-4 top-1/2 -translate-y-1/2 text-white/30">
                                    <i class='bx bx-lock-alt text-lg'></i>
                                </div>
                                <input type="password" name="password" id="password" required 
                                    class="form-input pr-12"
                                    placeholder="Min. 6 chars">
                                <button type="button" id="togglePassword" 
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-white/40 hover:text-gold transition-colors">
                                    <i class='bx bx-show-alt text-xl'></i>
                                </button>
                            </div>
                            <!-- Password Strength Indicator -->
                            <div class="mt-2">
                                <div class="flex gap-1">
                                    <div id="strengthBar1" class="strength-bar flex-1 bg-white/10"></div>
                                    <div id="strengthBar2" class="strength-bar flex-1 bg-white/10"></div>
                                    <div id="strengthBar3" class="strength-bar flex-1 bg-white/10"></div>
                                </div>
                                <p id="strengthText" class="text-[9px] text-white/30 mt-1"></p>
                            </div>
                        </div>
                        
                        <!-- Confirm Password Field -->
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-white/40 mb-2">Confirm Password</label>
                            <div class="relative">
                                <div class="absolute left-4 top-1/2 -translate-y-1/2 text-white/30">
                                    <i class='bx bx-check-circle text-lg'></i>
                                </div>
                                <input type="password" name="cpass" id="cpass" required 
                                    class="form-input pr-12"
                                    placeholder="Confirm password">
                                <button type="button" id="toggleCpass" 
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-white/40 hover:text-gold transition-colors">
                                    <i class='bx bx-show-alt text-xl'></i>
                                </button>
                            </div>
                            <p id="passwordMatch" class="text-[9px] mt-1"></p>
                        </div>
                    </div>
                    
                    <!-- Profile Photo Field -->
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-white/40 mb-2">Profile Photo <span class="text-white/20 normal-case tracking-normal font-normal">(Optional)</span></label>
                        <div class="relative border-2 border-dashed border-white/10 rounded-2xl p-4 hover:border-gold/50 transition-all duration-300 cursor-pointer group">
                            <input type="file" name="image" id="fileInput" accept="image/*" 
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="text-center">
                                <div class="w-12 h-12 mx-auto rounded-full bg-gold/10 flex items-center justify-center mb-2 group-hover:bg-gold/20 transition-colors">
                                    <i class='bx bx-cloud-upload text-gold text-2xl'></i>
                                </div>
                                <p class="text-white/40 text-xs" id="fileName">Click or drag to upload photo</p>
                                <p class="text-white/20 text-[9px] mt-1">PNG, JPG, JPEG (Max. 2MB)</p>
                            </div>
                            <div id="imagePreview" class="hidden absolute inset-0 bg-surface/90 rounded-2xl flex items-center justify-center backdrop-blur-sm">
                                <img id="previewImg" src="" alt="Preview" class="w-16 h-16 rounded-full object-cover border-2 border-gold">
                                <button type="button" id="removeImage" class="absolute top-2 right-2 w-6 h-6 rounded-full bg-red-500/20 text-red-400 flex items-center justify-center hover:bg-red-500/30 transition-colors">
                                    <i class='bx bx-x text-sm'></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms & Conditions -->
                    <div class="flex items-center gap-3 pt-2">
                        <input type="checkbox" id="terms" class="checkbox-custom" required>
                        <label for="terms" class="text-white/40 text-xs cursor-pointer">
                            I agree to the <a href="#" class="text-gold hover:text-beige transition-colors">Terms & Conditions</a> and 
                            <a href="#" class="text-gold hover:text-beige transition-colors">Privacy Policy</a>.
                        </label>
                    </div>
                    
                    <!-- Register Button -->
                    <button type="submit" name="submit" 
                        class="w-full bg-gradient-to-r from-gold to-gold/80 hover:from-gold/90 hover:to-gold text-espresso font-poppins font-bold text-sm tracking-wide uppercase py-3.5 rounded-xl transition-all duration-300 shadow-lg shadow-gold/20 hover:shadow-xl hover:-translate-y-0.5 flex items-center justify-center gap-2 mt-6">
                        <i class='bx bx-user-plus text-lg'></i>
                        Create Account
                    </button>
                    
                    <!-- Divider -->
                    <div class="relative my-6">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-white/10"></div>
                        </div>
                        <div class="relative flex justify-center">
                            <span class="bg-roast px-4 text-[10px] font-bold uppercase tracking-wider text-white/30">OR</span>
                        </div>
                    </div>
                    
                    <!-- Login Redirect -->
                    <p class="text-center text-white/40 text-sm">
                        Already have an account? 
                        <a href="login.php" class="text-gold hover:text-beige font-semibold transition-colors duration-300 inline-flex items-center gap-1 group">
                            Sign In
                            <i class='bx bx-arrow-right text-sm group-hover:translate-x-0.5 transition-transform'></i>
                        </a>
                    </p>
                </form>
                
                <!-- Trust Indicators -->
                <div class="mt-8 pt-6 border-t border-white/10">
                    <div class="flex flex-wrap justify-center gap-4">
                        <div class="flex items-center gap-2">
                            <i class='bx bx-shield-alt text-gold text-sm'></i>
                            <span class="text-[9px] text-white/30 uppercase tracking-wider">Secure Registration</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class='bx bx-coffee-togo text-gold text-sm'></i>
                            <span class="text-[9px] text-white/30 uppercase tracking-wider">Premium Experience</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class='bx bx-zap text-gold text-sm'></i>
                            <span class="text-[9px] text-white/30 uppercase tracking-wider">Fast Setup</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class='bx bx-trending-up text-gold text-sm'></i>
                            <span class="text-[9px] text-white/30 uppercase tracking-wider">Track Orders</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- RIGHT SECTION: BRANDING & MEMBERSHIP (50%) -->
    <!-- ============================================ -->
    <div class="hidden lg:flex lg:w-[50%] relative overflow-hidden">
        <!-- Background Image -->
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1511920170033-f8396924c348?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                 alt="Coffee Community" 
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-br from-espresso/90 via-roast/70 to-roast/90"></div>
        </div>
        
        <!-- Decorative Elements -->
        <div class="absolute inset-0 pointer-events-none z-0">
            <div class="absolute top-20 right-10 w-64 h-64 rounded-full bg-gold/5 blur-3xl"></div>
            <div class="absolute bottom-20 left-10 w-80 h-80 rounded-full bg-gold/5 blur-3xl"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] rounded-full bg-gold/3 blur-3xl"></div>
        </div>
        
        <!-- Floating Coffee Beans -->
        <div class="absolute bottom-1/4 right-10 animate-float opacity-15">
            <i class='bx bx-coffee-bean text-6xl text-gold'></i>
        </div>
        <div class="absolute top-1/3 left-12 animate-float opacity-10" style="animation-delay: 2s;">
            <i class='bx bx-coffee-bean text-5xl text-gold'></i>
        </div>
        
        <!-- Content -->
        <div class="relative z-10 flex flex-col justify-between h-full p-12 lg:p-16">
            <!-- Logo -->
            <div class="animate-slide-left">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gold/20 backdrop-blur-sm flex items-center justify-center border border-gold/30">
                        <i class='bx bx-coffee-togo text-gold text-xl'></i>
                    </div>
                    <div>
                        <h1 class="font-poppins font-bold text-white text-xl tracking-wide">CoffieCorner</h1>
                        <p class="text-gold text-[10px] font-semibold tracking-[0.2em] uppercase">Premium Coffee</p>
                    </div>
                </div>
            </div>
            
            <!-- Main Branding Message -->
            <div class="space-y-6">
                <div class="inline-flex items-center gap-2 glass-card rounded-full px-4 py-1.5 border border-white/10 animate-slide-left" style="transition-delay: 100ms;">
                    <span class="w-1.5 h-1.5 bg-gold rounded-full animate-pulse"></span>
                    <span class="text-gold text-[9px] font-semibold tracking-[0.2em] uppercase">Join The Community</span>
                </div>
                
                <h2 class="font-poppins font-bold text-4xl lg:text-5xl text-white leading-tight animate-slide-left" style="transition-delay: 200ms;">
                    Join The <br>
                    <span class="italic text-transparent bg-clip-text bg-gradient-to-r from-gold to-beige">Coffee Experience</span>
                </h2>
                
                <p class="text-beige/70 font-light text-base leading-relaxed max-w-sm animate-slide-left" style="transition-delay: 300ms;">
                    Bergabunglah dengan komunitas pecinta kopi dan nikmati pengalaman terbaik bersama CoffieCorner.
                </p>
            </div>
            
            <!-- Membership Benefits Cards -->
            <div class="grid grid-cols-2 gap-4 animate-slide-left" style="transition-delay: 400ms;">
                <div class="glass-card rounded-2xl p-4 hover:border-gold/30 transition-all duration-300 hover:-translate-y-1">
                    <div class="w-8 h-8 rounded-lg bg-gold/10 flex items-center justify-center mb-3">
                        <i class='bx bx-heart text-gold text-sm'></i>
                    </div>
                    <h4 class="text-white text-sm font-semibold mb-1">Save Favorites</h4>
                    <p class="text-white/30 text-[10px]">Simpan minuman favorit Anda</p>
                </div>
                <div class="glass-card rounded-2xl p-4 hover:border-gold/30 transition-all duration-300 hover:-translate-y-1">
                    <div class="w-8 h-8 rounded-lg bg-gold/10 flex items-center justify-center mb-3">
                        <i class='bx bx-cart-alt text-gold text-sm'></i>
                    </div>
                    <h4 class="text-white text-sm font-semibold mb-1">Faster Checkout</h4>
                    <p class="text-white/30 text-[10px]">Proses checkout lebih cepat</p>
                </div>
                <div class="glass-card rounded-2xl p-4 hover:border-gold/30 transition-all duration-300 hover:-translate-y-1">
                    <div class="w-8 h-8 rounded-lg bg-gold/10 flex items-center justify-center mb-3">
                        <i class='bx bx-package text-gold text-sm'></i>
                    </div>
                    <h4 class="text-white text-sm font-semibold mb-1">Track Orders</h4>
                    <p class="text-white/30 text-[10px]">Lacak pesanan dengan mudah</p>
                </div>
                <div class="glass-card rounded-2xl p-4 hover:border-gold/30 transition-all duration-300 hover:-translate-y-1">
                    <div class="w-8 h-8 rounded-lg bg-gold/10 flex items-center justify-center mb-3">
                        <i class='bx bx-gift text-gold text-sm'></i>
                    </div>
                    <h4 class="text-white text-sm font-semibold mb-1">Exclusive Offers</h4>
                    <p class="text-white/30 text-[10px]">Penawaran eksklusif member</p>
                </div>
            </div>
            
            <!-- Quote -->
            <div class="border-l-2 border-gold/50 pl-5 animate-slide-left" style="transition-delay: 500ms;">
                <p class="text-white/40 text-sm italic">"Every cup tells a story. Start yours with us today."</p>
            </div>
        </div>
    </div>
    
</div>

<script>
    // ============================================
    // TOGGLE PASSWORD VISIBILITY
    // ============================================
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const toggleCpass = document.getElementById('toggleCpass');
    const cpassInput = document.getElementById('cpass');
    
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('bx-show-alt');
                icon.classList.toggle('bx-hide');
            }
        });
    }
    
    if (toggleCpass && cpassInput) {
        toggleCpass.addEventListener('click', function() {
            const type = cpassInput.getAttribute('type') === 'password' ? 'text' : 'password';
            cpassInput.setAttribute('type', type);
            const icon = this.querySelector('i');
            if (icon) {
                icon.classList.toggle('bx-show-alt');
                icon.classList.toggle('bx-hide');
            }
        });
    }
    
    // ============================================
    // PASSWORD STRENGTH INDICATOR
    // ============================================
    const strengthBar1 = document.getElementById('strengthBar1');
    const strengthBar2 = document.getElementById('strengthBar2');
    const strengthBar3 = document.getElementById('strengthBar3');
    const strengthText = document.getElementById('strengthText');
    
    function checkPasswordStrength(password) {
        let strength = 0;
        if (password.length >= 6) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/) && password.length >= 8) strength++;
        
        // Reset bars
        strengthBar1.className = 'strength-bar flex-1 bg-white/10';
        strengthBar2.className = 'strength-bar flex-1 bg-white/10';
        strengthBar3.className = 'strength-bar flex-1 bg-white/10';
        
        if (password.length === 0) {
            strengthText.textContent = '';
            return;
        }
        
        if (strength === 1) {
            strengthBar1.className = 'strength-bar flex-1 strength-weak';
            strengthText.textContent = 'Weak password';
            strengthText.className = 'text-[9px] text-red-400 mt-1';
        } else if (strength === 2) {
            strengthBar1.className = 'strength-bar flex-1 strength-weak';
            strengthBar2.className = 'strength-bar flex-1 strength-medium';
            strengthText.textContent = 'Medium password';
            strengthText.className = 'text-[9px] text-amber-400 mt-1';
        } else if (strength >= 3) {
            strengthBar1.className = 'strength-bar flex-1 strength-weak';
            strengthBar2.className = 'strength-bar flex-1 strength-medium';
            strengthBar3.className = 'strength-bar flex-1 strength-strong';
            strengthText.textContent = 'Strong password';
            strengthText.className = 'text-[9px] text-green-400 mt-1';
        }
    }
    
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });
    }
    
    // ============================================
    // PASSWORD MATCH CHECK
    // ============================================
    const passwordMatchText = document.getElementById('passwordMatch');
    
    function checkPasswordMatch() {
        if (!passwordInput || !cpassInput) return;
        
        const password = passwordInput.value;
        const cpass = cpassInput.value;
        
        if (cpass.length === 0) {
            passwordMatchText.textContent = '';
            return;
        }
        
        if (password === cpass) {
            passwordMatchText.textContent = '✓ Passwords match';
            passwordMatchText.className = 'text-[9px] text-green-400 mt-1';
        } else {
            passwordMatchText.textContent = '✗ Passwords do not match';
            passwordMatchText.className = 'text-[9px] text-red-400 mt-1';
        }
    }
    
    if (cpassInput) {
        cpassInput.addEventListener('input', checkPasswordMatch);
    }
    
    // ============================================
    // IMAGE UPLOAD PREVIEW
    // ============================================
    const fileInput = document.getElementById('fileInput');
    const fileName = document.getElementById('fileName');
    const imagePreview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    const removeImage = document.getElementById('removeImage');
    
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                fileName.textContent = file.name;
                const reader = new FileReader();
                reader.onload = function(event) {
                    previewImg.src = event.target.result;
                    imagePreview.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            } else {
                fileName.textContent = 'Click or drag to upload photo';
                imagePreview.classList.add('hidden');
            }
        });
    }
    
    if (removeImage) {
        removeImage.addEventListener('click', function() {
            fileInput.value = '';
            fileName.textContent = 'Click or drag to upload photo';
            imagePreview.classList.add('hidden');
        });
    }
    
    // ============================================
    // TERMS CHECKBOX VALIDATION
    // ============================================
    const registerForm = document.querySelector('form');
    const termsCheckbox = document.getElementById('terms');
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            if (termsCheckbox && !termsCheckbox.checked) {
                e.preventDefault();
                alert('Please agree to the Terms & Conditions and Privacy Policy.');
            }
        });
    }
</script>

<?php include 'component/footer.php'; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
<?php include 'component/alert.php'; ?>
</body>
</html>