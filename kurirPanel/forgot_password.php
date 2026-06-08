<?php
session_start();
include '../component/conect.php';

$warning_msg = [];
$success_msg = [];
$reset_link = '';

if (isset($_POST['submit'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    $check_courier = $conn->prepare("SELECT id FROM `couriers` WHERE email = ?");
    $check_courier->execute([$email]);
    
    if ($check_courier->rowCount() > 0) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $update_token = $conn->prepare("UPDATE `couriers` SET reset_token = ?, reset_expires = ? WHERE email = ?");
        $update_token->execute([$token, $expires, $email]);
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $reset_link = $protocol . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/reset_password.php?token=' . $token;
        
        $success_msg[] = "Email reset tidak dapat dikirim karena konfigurasi server. [DEV MODE] Silakan gunakan link ini: " . $reset_link;
    } else {
        $success_msg[] = "Jika email terdaftar, link reset akan dikirim.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lupa Password | Kurir</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { coffee: { 900: '#0c0807', 800: '#17110e', 700: '#2a1f1a', 600: '#4a362e' }, krem: { DEFAULT: '#f4ede4', muted: '#b89a84' }, amber: { soft: '#d48c46', hover: '#e69c55' }, emerald: { 500: '#10b981', 600: '#059669' } } } } }
    </script>
</head>
<body class="bg-coffee-900 font-sans antialiased text-white">
    <div class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="max-w-md w-full bg-coffee-800 border border-coffee-700 rounded-2xl shadow-2xl p-8 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-emerald-500"></div>
            
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-gradient-to-br from-amber-soft to-emerald-500 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i class="fas fa-key text-white text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold">Lupa Password Kurir</h2>
                <p class="text-krem-muted text-sm mt-1">Masukkan email untuk mereset password</p>
            </div>
            
            <?php if (!empty($success_msg)): ?>
            <div class="bg-emerald-500/20 border border-emerald-500 text-emerald-400 p-4 rounded-xl text-sm mb-6 break-words">
                <?= htmlspecialchars($success_msg[0]); ?>
                <?php if ($reset_link): ?>
                <br><br>
                <a href="<?= htmlspecialchars($reset_link); ?>" class="font-bold underline text-white hover:text-emerald-500">Klik disini untuk mereset</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <form action="" method="post" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-envelope mr-2 text-amber-soft"></i> Email Terdaftar
                    </label>
                    <input type="email" name="email" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-colors"
                        placeholder="kurir@example.com">
                </div>
                
                <button type="submit" name="submit" 
                    class="w-full bg-gradient-to-r from-amber-soft to-emerald-500 text-white font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
                    Kirim Link Reset
                </button>
                
                <div class="text-center text-sm mt-4">
                    <a href="login.php" class="text-krem-muted hover:text-amber-soft transition">Kembali ke Login</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
