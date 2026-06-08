<?php
include '../component/conect.php';

$upload_dir = '../uploaded_files/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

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

    $select_seller = $conn->prepare("SELECT * FROM `sellers` WHERE email = ?");
    $select_seller->execute([$email]);

    if ($select_seller->rowCount() > 0) {
        $warning_msg[] = "Email sudah terdaftar";
    } else {
        if ($password != $cpass) {
            $warning_msg[] = "Password tidak cocok";
        } elseif (strlen($password) < 6) {
            $error_msg[] = "Password minimal 6 karakter";
        } elseif ($image_size > 2000000) {
            $warning_msg[] = "Ukuran gambar terlalu besar (maks 2MB)";
        } else {
            $hashed_password = password_hash($cpass, PASSWORD_DEFAULT);
            
            $insert_seller = $conn->prepare("INSERT INTO `sellers` (id, name, email, password, image) VALUES (?, ?, ?, ?, ?)");
            $insert_seller->execute([$id, $name, $email, $hashed_password, $rename]);

            if ($insert_seller) {
                if (!empty($image)) {
                    if (move_uploaded_file($image_tmp_name, $image_folder)) {
                        $_SESSION['register_success'] = true;
                    } else {
                        $_SESSION['register_warning'] = "Gagal mengupload gambar, tapi akun sudah terdaftar.";
                    }
                } else {
                    $_SESSION['register_success'] = true;
                }
                
                // Redirect ke halaman login
                header('Location: login.php');
                exit();
            } else {
                $error_msg[] = "Registrasi gagal";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Coffee Corner Admin</title>
    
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
                    <i class="fas fa-user-plus text-white text-2xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-white">Daftar Akun</h2>
                <p class="text-krem-muted text-sm mt-1">Bergabung sebagai penjual kopi</p>
            </div>
            
            <form action="" method="post" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-user mr-2 text-amber-soft"></i> Nama Lengkap
                    </label>
                    <input type="text" name="name" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Masukkan nama lengkap">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-envelope mr-2 text-amber-soft"></i> Email
                    </label>
                    <input type="email" name="email" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Masukkan email aktif">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-lock mr-2 text-amber-soft"></i> Password
                    </label>
                    <input type="password" name="password" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Minimal 6 karakter">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-lock mr-2 text-amber-soft"></i> Konfirmasi Password
                    </label>
                    <input type="password" name="cpass" required 
                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors"
                        placeholder="Ketik ulang password">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-krem-muted mb-2">
                        <i class="fas fa-image mr-2 text-amber-soft"></i> Foto Profil
                    </label>
                    <input type="file" name="image" accept="image/*" required 
                        class="w-full text-sm text-krem-muted file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-amber-soft/10 file:text-amber-soft hover:file:bg-amber-soft/20 file:cursor-pointer bg-coffee-900 border border-coffee-700 rounded-xl cursor-pointer">
                    <p class="text-xs text-coffee-600 mt-2">Format: JPG, PNG, GIF (Max 2MB)</p>
                </div>
                
                <button type="submit" name="submit" 
                    class="w-full bg-gradient-to-r from-amber-soft to-amber-hover text-coffee-900 font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5 mt-4">
                    <i class="fas fa-user-plus mr-2"></i> Daftar Sekarang
                </button>
                
                <p class="text-center text-krem-muted text-sm mt-4">
                    Sudah punya akun? 
                    <a href="login.php" class="text-amber-soft hover:text-amber-hover transition">Login sekarang</a>
                </p>
            </form>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
    <?php include '../component/alert.php'; ?>
</body>
</html>