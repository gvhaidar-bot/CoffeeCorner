<?php
// Di awal login.php, tambahkan:
if (isset($_GET['registered'])) {
    echo '<script>
        swal({
            title: "Registrasi Berhasil!",
            text: "Akun Anda telah terdaftar. Silakan login.",
            icon: "success",
            button: "OK",
        });
    </script>';
}
?>

<?php
include '../component/conect.php';


if (isset($_POST['submit'])) {
    $email = $_POST['email'];
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    
    $pass = $_POST['password'];
    $pass = htmlspecialchars($pass);
    
    $select_seller = $conn->prepare("SELECT * FROM `sellers` WHERE email = ?");
    $select_seller->execute([$email]);
    
    if ($select_seller->rowCount() > 0) {
        $row = $select_seller->fetch(PDO::FETCH_ASSOC);
        
        if (password_verify($pass, $row['password'])) {
            setcookie('seller_id', $row['id'], [
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'domain' => '',
                'secure' => false,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            
            header('Location: dashboard.php');
            exit();
        } else {
            $error_msg[] = 'Password yang Anda masukkan salah!';
        }
    } else {
        $warning_msg[] = 'Email ' . $email . ' belum terdaftar! Silakan daftar terlebih dahulu.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Coffee Corner Admin</title>
    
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
    </script>
</head>
<body class="bg-coffee-900 font-sans antialiased">

    <div class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="max-w-md w-full bg-coffee-800 border border-coffee-700 rounded-2xl shadow-2xl p-8 relative overflow-hidden">
            
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-amber-hover"></div>
            
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-gradient-to-br from-amber-soft to-amber-hover rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i class="fas fa-mug-hot text-white text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-white">Selamat Datang</h2>
                <p class="text-krem-muted text-sm mt-1">Login untuk mengakses admin panel</p>
            </div>
            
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
                    class="w-full bg-gradient-to-r from-amber-soft to-amber-hover text-coffee-900 font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
                    <i class="fas fa-sign-in-alt mr-2"></i> Login Sekarang
                </button>
                
                <div class="flex justify-between text-sm mt-4">
                    <a href="forgot_password.php" class="text-krem-muted hover:text-amber-soft transition">
                        Lupa password?
                    </a>
                    <a href="register.php" class="text-amber-soft hover:text-amber-hover transition">
                        Belum punya akun? Daftar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
    
    <?php if (isset($warning_msg) && !empty($warning_msg)): ?>
    <script>
        swal({
            title: "Email Belum Terdaftar!",
            text: "<?php echo addslashes($warning_msg[0]); ?>",
            icon: "warning",
            button: "Daftar Sekarang",
        }).then((willRegister) => {
            if (willRegister) window.location.href = "register.php";
        });
    </script>
    <?php endif; ?>
    
    <?php if (isset($error_msg) && !empty($error_msg)): ?>
    <script>
        swal({
            title: "Password Salah!",
            text: "<?php echo addslashes($error_msg[0]); ?>",
            icon: "error",
            button: "Coba Lagi",
        });
    </script>
    <?php endif; ?>
    
    <?php include '../component/alert.php'; ?>
</body>
</html>