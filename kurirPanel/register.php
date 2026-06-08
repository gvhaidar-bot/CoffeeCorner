<?php
// ============================================
// REGISTER COURIER - COFFEE CORNER
// Halaman registrasi untuk kurir
// ============================================

session_start();
include '../component/conect.php';

// Jika sudah login, redirect ke dashboard
if (isset($_COOKIE['courier_id'])) {
    header('Location: courier_dashboard.php');
    exit();
}

// Proses registrasi
if (isset($_POST['submit'])) {
    $id = unique_id();
    $name = trim($_POST['name']);
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $vehicle_type = $_POST['vehicle_type'];
    $vehicle_plate = strtoupper(trim($_POST['vehicle_plate']));
    $address = trim($_POST['address']);
    
    // Validasi
    $errors = [];
    
    if (empty($name)) $errors[] = "Nama lengkap wajib diisi";
    if (empty($email)) $errors[] = "Email wajib diisi";
    if (empty($phone)) $errors[] = "Nomor telepon wajib diisi";
    if (empty($password)) $errors[] = "Password wajib diisi";
    if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter";
    if ($password !== $confirm_password) $errors[] = "Konfirmasi password tidak sesuai";
    if (empty($vehicle_type)) $errors[] = "Pilih jenis kendaraan";
    
    // Cek email sudah terdaftar
    $check_email = $conn->prepare("SELECT id FROM `couriers` WHERE email = ?");
    $check_email->execute([$email]);
    if ($check_email->rowCount() > 0) {
        $errors[] = "Email sudah terdaftar!";
    }
    
    // Cek nomor telepon sudah terdaftar
    $check_phone = $conn->prepare("SELECT id FROM `couriers` WHERE phone = ?");
    $check_phone->execute([$phone]);
    if ($check_phone->rowCount() > 0) {
        $errors[] = "Nomor telepon sudah terdaftar!";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $insert = $conn->prepare("
            INSERT INTO `couriers` 
            (id, name, email, phone, password, vehicle_type, vehicle_plate, address, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
        ");
        
        if ($insert->execute([$id, $name, $email, $phone, $hashed_password, $vehicle_type, $vehicle_plate, $address])) {
            header('Location: login.php?registered=1');
            exit();
        } else {
            $error_msg = "Gagal mendaftar. Silakan coba lagi.";
        }
    } else {
        $error_msg = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Kurir | Coffee Corner</title>
    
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
            
            <div class="text-center mb-6">
                <div class="w-20 h-20 bg-gradient-to-br from-amber-soft to-emerald-500 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i class="fas fa-user-plus text-white text-3xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-white">Daftar Menjadi Kurir</h2>
                <p class="text-krem-muted text-sm mt-1">Bergabunglah dengan tim pengiriman Coffee Corner</p>
            </div>
            
            <form action="" method="post" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-1">
                        <i class="fas fa-user mr-1 text-amber-soft"></i> Nama Lengkap <span class="text-red-400">*</span>
                    </label>
                    <input type="text" name="name" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition-colors"
                        placeholder="Masukkan nama lengkap">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-1">
                        <i class="fas fa-envelope mr-1 text-amber-soft"></i> Email <span class="text-red-400">*</span>
                    </label>
                    <input type="email" name="email" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition-colors"
                        placeholder="contoh: kurir@coffeecorner.com">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-1">
                        <i class="fas fa-phone mr-1 text-amber-soft"></i> Nomor Telepon <span class="text-red-400">*</span>
                    </label>
                    <input type="tel" name="phone" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition-colors"
                        placeholder="081234567890">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-1">
                        <i class="fas fa-lock mr-1 text-amber-soft"></i> Password <span class="text-red-400">*</span>
                    </label>
                    <input type="password" name="password" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition-colors"
                        placeholder="Minimal 6 karakter">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-1">
                        <i class="fas fa-lock mr-1 text-amber-soft"></i> Konfirmasi Password <span class="text-red-400">*</span>
                    </label>
                    <input type="password" name="confirm_password" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition-colors"
                        placeholder="Ulangi password">
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-krem-muted mb-1">
                            <i class="fas fa-motorcycle mr-1 text-amber-soft"></i> Jenis Kendaraan
                        </label>
                        <select name="vehicle_type" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="motor">Motor</option>
                            <option value="mobil">Mobil</option>
                            <option value="bike">Sepeda</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-krem-muted mb-1">
                            <i class="fas fa-car mr-1 text-amber-soft"></i> Plat Nomor
                        </label>
                        <input type="text" name="vehicle_plate" 
                            class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft transition-colors uppercase"
                            placeholder="B 1234 ABC">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-1">
                        <i class="fas fa-map-marker-alt mr-1 text-amber-soft"></i> Alamat
                    </label>
                    <textarea name="address" rows="2" 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition-colors resize-none"
                        placeholder="Alamat lengkap"></textarea>
                </div>
                
                <div class="text-xs text-krem-muted text-center mt-2">
                    Dengan mendaftar, Anda menyetujui 
                    <a href="#" class="text-amber-soft">Syarat & Ketentuan</a> dan 
                    <a href="#" class="text-amber-soft">Kebijakan Privasi</a>
                </div>
                
                <button type="submit" name="submit" 
                    class="w-full bg-gradient-to-r from-amber-soft to-emerald-500 text-white font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5 mt-2">
                    <i class="fas fa-user-plus mr-2"></i> Daftar Sekarang
                </button>
                
                <div class="text-center">
                    <a href="login.php" class="text-krem-muted hover:text-amber-soft transition text-sm">
                        <i class="fas fa-arrow-left mr-1"></i> Sudah punya akun? Login
                    </a>
                </div>
            </form>
            
            <div class="mt-4 pt-4 border-t border-coffee-700 text-center">
                <a href="../index.php" class="text-krem-muted hover:text-amber-soft transition text-sm">
                    <i class="fas fa-home mr-1"></i> Kembali ke Halaman Utama
                </a>
            </div>
        </div>
    </div>

    <?php if (isset($error_msg)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Registrasi Gagal!',
            html: '<?= addslashes($error_msg); ?>',
            confirmButtonColor: '#d48c46',
            background: '#17110e',
            color: '#f4ede4'
        });
    </script>
    <?php endif; ?>
    
</body>
</html>