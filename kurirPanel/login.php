<?php
// ============================================
// LOGIN COURIER - COFFEE CORNER
// Halaman login untuk kurir
// ============================================

session_start();
include '../component/conect.php';

// Jika sudah login, redirect ke dashboard
if (isset($_COOKIE['courier_id'])) {
    header('Location: courier_dashboard.php');
    exit();
}

// Proses login
if (isset($_POST['submit'])) {
    $email = $_POST['email'];
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    
    $pass = $_POST['password'];
    $pass = htmlspecialchars($pass);
    
    $select_courier = $conn->prepare("SELECT * FROM `couriers` WHERE email = ? AND status != 'inactive'");
    $select_courier->execute([$email]);
    
    if ($select_courier->rowCount() > 0) {
        $row = $select_courier->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($pass, $row['password'])) {
            // Set cookie untuk kurir
            setcookie('courier_id', $row['id'], [
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'domain' => '',
                'secure' => false,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            
            // Update last active
            $update_active = $conn->prepare("UPDATE `couriers` SET last_active_at = NOW(), status = 'active' WHERE id = ?");
            $update_active->execute([$row['id']]);
            
            header('Location: courier_dashboard.php');
            exit();
        } else {
            $error_msg = 'Password yang Anda masukkan salah!';
        }
    } else {
        $error_msg = 'Email ' . $email . ' belum terdaftar sebagai kurir!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Kurir | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        coffee: { 900: '#0c0807', 800: '#17110e', 700: '#2a1f1a', 600: '#4a362e' },
                        krem: { DEFAULT: '#f4ede4', muted: '#b89a84' },
                        amber: { soft: '#d48c46', hover: '#e69c55' },
                        emerald: { 500: '#10b981', 600: '#059669' }
                    }
                }
            }
        }
    </script>
    <style>
        .bg-pattern {
            background-image: radial-gradient(circle at 10% 20%, rgba(212, 140, 70, 0.05) 0%, transparent 50%);
        }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased bg-pattern">

    <div class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="max-w-md w-full bg-coffee-800 border border-coffee-700 rounded-2xl shadow-2xl p-8 relative overflow-hidden">
            
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-emerald-500"></div>
            
            <div class="text-center mb-8">
                <div class="w-20 h-20 bg-gradient-to-br from-amber-soft to-emerald-500 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i class="fas fa-truck-fast text-white text-3xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-white">Portal Kurir</h2>
                <p class="text-krem-muted text-sm mt-1">Login untuk mengelola pengiriman</p>
            </div>
            
            <?php if (isset($_GET['registered'])): ?>
            <div class="mb-4 p-3 bg-green-500/20 border border-green-500/30 rounded-xl text-green-400 text-sm text-center">
                <i class="fas fa-check-circle mr-2"></i> Registrasi berhasil! Silakan login.
            </div>
            <?php endif; ?>
            
            <form action="" method="post" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-envelope mr-2 text-amber-soft"></i> Email
                    </label>
                    <input type="email" name="email" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Masukkan email Anda">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-lock mr-2 text-amber-soft"></i> Password
                    </label>
                    <input type="password" name="password" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Masukkan password">
                </div>
                
                <button type="submit" name="submit" 
                    class="w-full bg-gradient-to-r from-amber-soft to-emerald-500 text-white font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
                    <i class="fas fa-sign-in-alt mr-2"></i> Login Sekarang
                </button>
                
                <div class="flex justify-between text-sm">
                    <a href="forgot_password.php" class="text-krem-muted hover:text-amber-soft transition">
                        Lupa password?
                    </a>
                    <a href="register.php" class="text-amber-soft hover:text-amber-hover transition">
                        Belum punya akun? Daftar
                    </a>
                </div>
            </form>
            
            <div class="mt-6 pt-6 border-t border-coffee-700 text-center">
                <a href="../index.php" class="text-krem-muted hover:text-amber-soft transition text-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Halaman Utama
                </a>
            </div>
        </div>
    </div>

    <?php if (isset($error_msg)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Login Gagal!',
            text: '<?= addslashes($error_msg); ?>',
            confirmButtonColor: '#d48c46',
            background: '#17110e',
            color: '#f4ede4'
        });
    </script>
    <?php endif; ?>
    
</body>
</html>