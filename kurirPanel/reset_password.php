<?php
session_start();
include '../component/conect.php';

$token = isset($_GET['token']) ? $_GET['token'] : '';
if (empty($token)) {
    die("Token tidak valid.");
}

$success_msg = [];
$error_msg = [];

if (isset($_POST['submit'])) {
    $pass = htmlspecialchars($_POST['password']);
    $cpass = htmlspecialchars($_POST['cpassword']);
    
    if ($pass !== $cpass) {
        $error_msg[] = "Password tidak cocok!";
    } else {
        $check_token = $conn->prepare("SELECT id FROM `couriers` WHERE reset_token = ? AND reset_expires > NOW()");
        $check_token->execute([$token]);
        
        if ($check_token->rowCount() > 0) {
            $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);
            $update_pass = $conn->prepare("UPDATE `couriers` SET password = ?, reset_token = NULL, reset_expires = NULL WHERE reset_token = ?");
            $update_pass->execute([$hashed_pass, $token]);
            
            $success_msg[] = "Password berhasil diubah!";
        } else {
            $error_msg[] = "Token tidak valid atau sudah kadaluarsa.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | Kurir</title>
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
                    <i class="fas fa-lock text-white text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold">Reset Password Kurir</h2>
                <p class="text-krem-muted text-sm mt-1">Masukkan password baru Anda</p>
            </div>
            
            <?php if (!empty($success_msg)): ?>
            <div class="bg-green-500/20 border border-green-500 text-green-400 p-4 rounded-xl text-sm mb-6 text-center">
                <?= htmlspecialchars($success_msg[0]); ?><br><br>
                <a href="login.php" class="bg-green-600 text-white px-4 py-2 rounded font-bold hover:bg-green-700 transition-colors inline-block mt-2">Kembali ke Login</a>
            </div>
            <?php else: ?>
                <?php if (!empty($error_msg)): ?>
                <div class="bg-red-500/20 border border-red-500 text-red-400 p-4 rounded-xl text-sm mb-6">
                    <?= htmlspecialchars($error_msg[0]); ?>
                </div>
                <?php endif; ?>
                <form action="" method="post" class="space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-krem-muted mb-2">Password Baru</label>
                        <input type="password" name="password" required minlength="6"
                            class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-colors">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-krem-muted mb-2">Konfirmasi Password Baru</label>
                        <input type="password" name="cpassword" required minlength="6"
                            class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-colors">
                    </div>
                    
                    <button type="submit" name="submit" 
                        class="w-full bg-gradient-to-r from-amber-soft to-emerald-500 text-white font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
                        Reset Password
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
