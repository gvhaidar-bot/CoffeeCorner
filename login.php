<?php
// ============================================
// LOGIN CUSTOMER - COFFEE CORNER
// REDESIGNED: Luxury Split Screen Experience
// ============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

if (isset($_POST['submit'])) {
    $email = $_POST['email'];
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    
    $pass = $_POST['password'];
    $pass = htmlspecialchars($pass);
    
    // Cek di tabel users (customer)
    $select_user = $conn->prepare("SELECT * FROM `users` WHERE email = ?");
    $select_user->execute([$email]);
    
    if ($select_user->rowCount() > 0) {
        $row = $select_user->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($pass, $row['password'])) {
            // Set cookie untuk customer
            setcookie('user_id', $row['user_id'], [
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'domain' => '',
                'secure' => false,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            
            // Redirect ke home
            header('Location: home.php');
            exit();
        } else {
            $error_msg[] = 'Password yang Anda masukkan salah!';
        }
    } else {
        $warning_msg[] = 'Email belum terdaftar! Silakan daftar terlebih dahulu.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome Back | Coffee Corner</title>
    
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
        @keyframes slideRight {
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .animate-fade-in { animation: fadeIn 0.6s ease-out forwards; }
        .animate-slide-up { animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .animate-slide-right { animation: slideRight 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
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
        
        .glass-card {
            background: rgba(26, 26, 26, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .gradient-border {
            background: linear-gradient(135deg, rgba(212, 165, 116, 0.2), rgba(212, 165, 116, 0.05));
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
        
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(212, 165, 116, 0.3); border-radius: 10px; }
    </style>
</head>
<body class="font-inter antialiased bg-roast overflow-hidden h-screen">

<div class="flex flex-col md:flex-row h-screen">
    
    <!-- ============================================ -->
    <!-- LEFT SECTION: BRANDING (60%) -->
    <!-- ============================================ -->
    <div class="hidden md:flex md:w-[60%] relative overflow-hidden">
        <!-- Background Image -->
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80" 
                 alt="Coffee Shop" 
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-br from-espresso/90 via-roast/70 to-roast/90"></div>
        </div>
        
        <!-- Decorative Elements -->
        <div class="absolute inset-0 pointer-events-none z-0">
            <div class="absolute top-20 left-10 w-64 h-64 rounded-full bg-gold/5 blur-3xl"></div>
            <div class="absolute bottom-20 right-10 w-80 h-80 rounded-full bg-gold/5 blur-3xl"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] rounded-full bg-gold/3 blur-3xl"></div>
        </div>
        
        <!-- Floating Coffee Beans Decoration -->
        <div class="absolute top-1/4 left-10 animate-float opacity-20">
            <i class='bx bx-coffee-bean text-6xl text-gold'></i>
        </div>
        <div class="absolute bottom-1/4 right-12 animate-float opacity-15" style="animation-delay: 2s;">
            <i class='bx bx-coffee-bean text-5xl text-gold'></i>
        </div>
        <div class="absolute top-2/3 left-1/4 animate-float opacity-10" style="animation-delay: 4s;">
            <i class='bx bx-coffee-togo text-7xl text-gold'></i>
        </div>
        
        <!-- Content -->
        <div class="relative z-10 flex flex-col justify-between h-full p-12 lg:p-16">
            <!-- Logo -->
            <div class="animate-slide-right">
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
                <div class="inline-flex items-center gap-2 glass-card rounded-full px-4 py-1.5 border border-white/10 animate-slide-right" style="transition-delay: 100ms;">
                    <span class="w-1.5 h-1.5 bg-gold rounded-full animate-pulse"></span>
                    <span class="text-gold text-[9px] font-semibold tracking-[0.2em] uppercase">Since 2026</span>
                </div>
                
                <h2 class="font-poppins font-bold text-4xl lg:text-5xl xl:text-6xl text-white leading-tight animate-slide-right" style="transition-delay: 200ms;">
                    Crafting Every Cup
                    <span class="italic text-transparent bg-clip-text bg-gradient-to-r from-gold to-beige">With Passion</span>
                </h2>
                
                <p class="text-beige/80 font-light text-base lg:text-lg max-w-md leading-relaxed animate-slide-right" style="transition-delay: 300ms;">
                    "Great coffee begins with great moments. Join us in celebrating the art of exceptional brewing."
                </p>
                
                <!-- Mini Stats -->
                <div class="flex gap-8 pt-6 animate-slide-right" style="transition-delay: 400ms;">
                    <div>
                        <p class="text-2xl font-poppins font-bold text-gold">500+</p>
                        <p class="text-[10px] text-white/40 uppercase tracking-wider">Happy Customers</p>
                    </div>
                    <div>
                        <p class="text-2xl font-poppins font-bold text-gold">30+</p>
                        <p class="text-[10px] text-white/40 uppercase tracking-wider">Premium Blends</p>
                    </div>
                    <div>
                        <p class="text-2xl font-poppins font-bold text-gold">4.9</p>
                        <p class="text-[10px] text-white/40 uppercase tracking-wider">Rating</p>
                    </div>
                </div>
            </div>
            
            <!-- Quote -->
            <div class="border-l-2 border-gold/50 pl-5 animate-slide-right" style="transition-delay: 500ms;">
                <p class="text-white/50 text-sm italic">"Where every sip tells a story of passion and perfection."</p>
            </div>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- RIGHT SECTION: LOGIN FORM (40%) -->
    <!-- ============================================ -->
    <div class="flex-1 md:w-[40%] flex items-center justify-center p-6 md:p-8 lg:p-12 overflow-y-auto bg-roast">
        <div class="w-full max-w-md">
            
            <!-- Logo for Mobile -->
            <div class="text-center mb-8 md:hidden">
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
                        <i class='bx bx-log-in text-gold text-xs'></i>
                        <span class="text-gold text-[9px] font-semibold tracking-[0.2em] uppercase">Secure Access</span>
                    </div>
                    <h2 class="font-poppins font-bold text-3xl text-white mb-2">Welcome Back</h2>
                    <p class="text-white/40 text-sm font-light">Masuk untuk melanjutkan pengalaman kopi premium Anda bersama CoffieCorner.</p>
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
                
                <!-- Login Form -->
                <form action="" method="post" class="space-y-5">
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
                    
                    <!-- Password Field -->
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-white/40 mb-2">Password</label>
                        <div class="relative">
                            <div class="absolute left-4 top-1/2 -translate-y-1/2 text-white/30">
                                <i class='bx bx-lock-alt text-lg'></i>
                            </div>
                            <input type="password" name="password" id="password" required 
                                class="form-input pr-12"
                                placeholder="Enter your password">
                            <button type="button" id="togglePassword" 
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-white/40 hover:text-gold transition-colors">
                                <i class='bx bx-show-alt text-xl'></i>
                            </button>
                        </div>
                        
                        <!-- Forgot Password Link -->
                        <div class="text-right mt-2">
                            <a href="forgot_password.php" class="text-xs text-white/40 hover:text-gold transition-colors duration-300 inline-flex items-center gap-1 group">
                                <span>Lupa Password?</span>
                                <i class='bx bx-right-arrow-alt text-xs group-hover:translate-x-0.5 transition-transform'></i>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Remember Me Checkbox -->
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2.5 cursor-pointer group">
                            <input type="checkbox" id="remember" class="checkbox-custom">
                            <span class="text-white/50 text-sm group-hover:text-white/70 transition-colors">Remember me</span>
                        </label>
                    </div>
                    
                    <!-- Login Button -->
                    <button type="submit" name="submit" 
                        class="w-full bg-gradient-to-r from-gold to-gold/80 hover:from-gold/90 hover:to-gold text-espresso font-poppins font-bold text-sm tracking-wide uppercase py-3.5 rounded-xl transition-all duration-300 shadow-lg shadow-gold/20 hover:shadow-xl hover:-translate-y-0.5 flex items-center justify-center gap-2 mt-6">
                        <i class='bx bx-log-in-circle text-lg'></i>
                        Sign In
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
                    
                    <!-- Register Redirect -->
                    <p class="text-center text-white/40 text-sm">
                        Don't have an account? 
                        <a href="register.php" class="text-gold hover:text-beige font-semibold transition-colors duration-300 inline-flex items-center gap-1 group">
                            Create Account
                            <i class='bx bx-arrow-right text-sm group-hover:translate-x-0.5 transition-transform'></i>
                        </a>
                    </p>
                </form>
                
                <!-- Trust Section -->
                <div class="mt-8 pt-6 border-t border-white/10">
                    <div class="flex justify-center gap-6">
                        <div class="flex items-center gap-2">
                            <i class='bx bx-shield-alt text-gold text-sm'></i>
                            <span class="text-[10px] text-white/30 uppercase tracking-wider">Secure Auth</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class='bx bx-coffee-togo text-gold text-sm'></i>
                            <span class="text-[10px] text-white/30 uppercase tracking-wider">Premium Exp</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class='bx bx-zap text-gold text-sm'></i>
                            <span class="text-[10px] text-white/30 uppercase tracking-wider">Fast Access</span>
                        </div>
                    </div>
                </div>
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
</script>

<?php include 'component/footer.php'; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
<?php include 'component/alert.php'; ?>
</body>
</html>