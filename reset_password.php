<?php
include 'component/conect.php';

$success_msg = [];
$warning_msg = [];
$error_msg = [];

// Validasi token
$token = isset($_GET['token']) ? $_GET['token'] : '';
$is_valid = false;
$user_id = null;

if (!empty($token)) {
    // Cek token di database
    $check_token = $conn->prepare("SELECT user_id, reset_expires FROM `users` WHERE reset_token = ?");
    $check_token->execute([$token]);
    
    if ($check_token->rowCount() > 0) {
        $reset_data = $check_token->fetch(PDO::FETCH_ASSOC);
        $expires = strtotime($reset_data['reset_expires']);
        $now = time();
        
        if ($now < $expires) {
            $is_valid = true;
            $user_id = $reset_data['user_id'];
        } else {
            $error_msg[] = 'Token sudah kadaluarsa. Silakan request reset password baru.';
            // Hapus token yang kadaluarsa
            $clear_token = $conn->prepare("UPDATE `users` SET reset_token = NULL, reset_expires = NULL WHERE reset_token = ?");
            $clear_token->execute([$token]);
        }
    } else {
        $error_msg[] = 'Token tidak valid. Silakan request reset password baru.';
    }
}

// Proses reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password']) && $is_valid && $user_id) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (strlen($password) < 6) {
        $warning_msg[] = 'Password minimal 6 karakter!';
    } elseif ($password !== $confirm_password) {
        $warning_msg[] = 'Password dan konfirmasi password tidak cocok!';
    } else {
        // Hash password baru
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update password dan hapus token
        $update_password = $conn->prepare("UPDATE `users` SET password = ?, reset_token = NULL, reset_expires = NULL WHERE user_id = ?");
        $update_password->execute([$hashed_password, $user_id]);
        
        $success_msg[] = 'Password berhasil direset! Silakan login dengan password baru Anda.';
        
        // Redirect ke login setelah 2 detik
        echo '<script>
            setTimeout(function() {
                window.location.href = "login.php";
            }, 2000);
        </script>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        coffee: { 900: '#0c0807', 800: '#17110e', 700: '#2a1f1a', 600: '#4a362e' },
                        krem: { DEFAULT: '#f4ede4', muted: '#b89a84' },
                        amber: { soft: '#d48c46', hover: '#e69c55' }
                    }
                }
            }
        }
        
        function validatePassword() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const submitBtn = document.getElementById('submitBtn');
            
            if (password.length >= 6 && password === confirm) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            } else {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }
        }
    </script>
</head>
<body class="bg-coffee-900 font-sans antialiased">

    <div class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="max-w-md w-full bg-coffee-800 border border-coffee-700 rounded-2xl shadow-2xl p-8 relative overflow-hidden">
            
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-amber-hover"></div>
            
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-gradient-to-br from-amber-soft to-amber-hover rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i class="fas fa-lock text-white text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-white">Reset Password</h2>
                <p class="text-krem-muted text-sm mt-1">Buat password baru untuk akun Anda</p>
            </div>
            
            <?php if ($is_valid): ?>
            <form action="" method="post" class="space-y-5" oninput="validatePassword()">
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-key mr-2 text-amber-soft"></i> Password Baru
                    </label>
                    <input type="password" name="password" id="password" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Minimal 6 karakter">
                    <p class="text-xs text-krem-muted mt-1">* Password minimal 6 karakter</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-check-circle mr-2 text-amber-soft"></i> Konfirmasi Password
                    </label>
                    <input type="password" name="confirm_password" id="confirm_password" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Ulangi password baru">
                </div>
                
                <button type="submit" name="reset_password" id="submitBtn" disabled
                    class="w-full bg-gradient-to-r from-amber-soft to-amber-hover text-coffee-900 font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 opacity-50 cursor-not-allowed">
                    <i class="fas fa-save mr-2"></i> Simpan Password Baru
                </button>
            </form>
            <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-exclamation-triangle text-6xl text-amber-soft mb-4"></i>
                    <p class="text-krem-muted"><?php echo !empty($error_msg) ? $error_msg[0] : 'Token tidak valid atau sudah kadaluarsa.'; ?></p>
                    <a href="forgot_password.php" class="inline-block mt-6 text-amber-soft hover:text-amber-hover transition">
                        <i class="fas fa-arrow-left mr-1"></i> Request Reset Password Baru
                    </a>
                </div>
            <?php endif; ?>
            
            <div class="text-center mt-6">
                <p class="text-krem-muted text-sm">
                    <a href="login.php" class="text-amber-soft hover:text-amber-hover transition">
                        <i class="fas fa-sign-in-alt mr-1"></i> Kembali ke Login
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
    
    <?php if (!empty($success_msg)): ?>
    <script>
        swal({
            title: "Berhasil!",
            text: "<?php echo addslashes($success_msg[0]); ?>",
            icon: "success",
            button: "OK",
        });
    </script>
    <?php endif; ?>
    
    <?php if (!empty($warning_msg)): ?>
    <script>
        swal({
            title: "Peringatan!",
            text: "<?php echo addslashes($warning_msg[0]); ?>",
            icon: "warning",
            button: "OK",
        });
    </script>
    <?php endif; ?>
    
    <?php if (!empty($error_msg) && !$is_valid): ?>
    <script>
        swal({
            title: "Error!",
            text: "<?php echo addslashes($error_msg[0]); ?>",
            icon: "error",
            button: "OK",
        });
    </script>
    <?php endif; ?>
    
    <?php include 'component/alert.php'; ?>
</body>
</html>