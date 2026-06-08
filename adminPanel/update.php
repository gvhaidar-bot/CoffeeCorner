<?php
include '../component/conect.php';

if (isset($_COOKIE["seller_id"])) {
    $seller_id = $_COOKIE['seller_id'];
} else {
    header('location: login.php');
    exit();
}

// Ambil data profil seller saat ini
$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

// ============================================
// PROSES UPDATE NAMA
// ============================================
if (isset($_POST['update_name'])) {
    $new_name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    
    if (empty($new_name)) {
        $error_msg[] = "Nama tidak boleh kosong!";
    } else {
        $update_name = $conn->prepare("UPDATE `sellers` SET name = ? WHERE id = ?");
        $update_name->execute([$new_name, $seller_id]);
        $success_msg[] = "Nama berhasil diupdate!";
        
        // Refresh data
        $select_profile->execute([$seller_id]);
        $fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);
    }
}

// ============================================
// PROSES UPDATE EMAIL
// ============================================
if (isset($_POST['update_email'])) {
    $new_email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    if (empty($new_email)) {
        $error_msg[] = "Email tidak boleh kosong!";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_msg[] = "Format email tidak valid!";
    } else {
        // Cek email duplikat
        $check_email = $conn->prepare("SELECT id FROM `sellers` WHERE email = ? AND id != ?");
        $check_email->execute([$new_email, $seller_id]);
        
        if ($check_email->rowCount() > 0) {
            $error_msg[] = "Email sudah digunakan oleh akun lain!";
        } else {
            $update_email = $conn->prepare("UPDATE `sellers` SET email = ? WHERE id = ?");
            $update_email->execute([$new_email, $seller_id]);
            $success_msg[] = "Email berhasil diupdate!";
            
            // Refresh data
            $select_profile->execute([$seller_id]);
            $fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);
        }
    }
}

// ============================================
// PROSES UPDATE PASSWORD
// ============================================
if (isset($_POST['update_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $error_msg[] = "Semua field password harus diisi!";
    } elseif (strlen($new_password) < 6) {
        $error_msg[] = "Password baru minimal 6 karakter!";
    } elseif ($new_password != $confirm_password) {
        $error_msg[] = "Konfirmasi password tidak cocok!";
    } else {
        // Verifikasi password lama
        if (password_verify($old_password, $fetch_profile['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_password = $conn->prepare("UPDATE `sellers` SET password = ? WHERE id = ?");
            $update_password->execute([$hashed_password, $seller_id]);
            $success_msg[] = "Password berhasil diubah!";
        } else {
            $error_msg[] = "Password lama salah!";
        }
    }
}

// ============================================
// PROSES UPDATE FOTO PROFIL
// ============================================
if (isset($_POST['update_photo'])) {
    $upload_dir = '../uploaded_files/';
    
    // Buat folder jika belum ada
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $image = $_FILES['profile_image']['name'];
    $image_tmp_name = $_FILES['profile_image']['tmp_name'];
    $image_size = $_FILES['profile_image']['size'];
    $image_error = $_FILES['profile_image']['error'];
    
    // Validasi file
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    $image_ext = strtolower(pathinfo($image, PATHINFO_EXTENSION));
    
    if ($image_error == 0) {
        if (empty($image)) {
            $error_msg[] = "Silakan pilih gambar!";
        } elseif (!in_array($image_ext, $allowed_extensions)) {
            $error_msg[] = "Format file tidak didukung! Gunakan JPG, JPEG, PNG, atau WEBP.";
        } elseif ($image_size > 2000000) {
            $error_msg[] = "Ukuran gambar terlalu besar! Maksimal 2MB.";
        } else {
            // Hapus gambar lama
            if (!empty($fetch_profile['image']) && file_exists($upload_dir . $fetch_profile['image'])) {
                unlink($upload_dir . $fetch_profile['image']);
            }
            
            // Buat nama file unik
            $new_image_name = unique_id() . '.' . $image_ext;
            $image_path = $upload_dir . $new_image_name;
            
            if (move_uploaded_file($image_tmp_name, $image_path)) {
                $update_image = $conn->prepare("UPDATE `sellers` SET image = ? WHERE id = ?");
                $update_image->execute([$new_image_name, $seller_id]);
                $success_msg[] = "Foto profil berhasil diupdate!";
                
                // Refresh data
                $select_profile->execute([$seller_id]);
                $fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);
            } else {
                $error_msg[] = "Gagal mengupload gambar!";
            }
        }
    } else {
        $error_msg[] = "Terjadi kesalahan saat upload file!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Profile | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        coffee: {
                            900: '#0c0807',
                            800: '#17110e',
                            700: '#2a1f1a',
                            600: '#4a362e',
                        },
                        krem: {
                            DEFAULT: '#f4ede4',
                            muted: '#b89a84'
                        },
                        amber: {
                            soft: '#d48c46',
                            hover: '#e69c55'
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        .form-input:focus {
            outline: none;
            border-color: #d48c46;
            box-shadow: 0 0 0 3px rgba(212, 140, 70, 0.1);
        }
        
        /* Alert fade animation */
        .alert-enter {
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="flex min-h-screen">
    
    <?php include '../component/admin_header.php'; ?>
    
    <main class="flex-1 lg:ml-72 overflow-y-auto">
        
        <!-- Top Navbar -->
        <header class="bg-coffee-800/80 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-white">Pengaturan Profil</h2>
                    <p class="text-xs text-krem-muted">Kelola informasi akun penjual Anda</p>
                </div>
                
                <div class="flex items-center gap-4">
                    <a href="dashboard.php" class="text-krem-muted hover:text-amber-soft transition">
                        <i class="fas fa-home text-xl"></i>
                    </a>
                    
                    <div class="flex items-center gap-3 cursor-pointer hover:bg-coffee-700 rounded-xl px-3 py-2 transition">
                        <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" class="w-9 h-9 rounded-full object-cover border-2 border-amber-soft" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Admin'); ?>&background=d48c46&color=fff'">
                        <div class="hidden sm:block">
                            <p class="text-sm font-semibold text-white"><?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?></p>
                            <p class="text-xs text-krem-muted">Seller</p>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Profile Content -->
        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <div class="max-w-6xl mx-auto">
                
                <!-- Alert Messages -->
                <?php if (!empty($success_msg)): ?>
                    <?php foreach($success_msg as $msg): ?>
                        <div class="alert-enter mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-4 py-3 rounded-xl flex items-center gap-3">
                            <i class="fas fa-check-circle"></i>
                            <span><?= htmlspecialchars($msg); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if (!empty($error_msg)): ?>
                    <?php foreach($error_msg as $msg): ?>
                        <div class="alert-enter mb-4 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl flex items-center gap-3">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span><?= htmlspecialchars($msg); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- ============================================ -->
                    <!-- COLUMN 1: PROFILE CARD & UPLOAD PHOTO        -->
                    <!-- ============================================ -->
                    <div class="lg:col-span-1 space-y-6">
                        
                        <!-- Profile Card -->
                        <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-amber-hover"></div>
                            
                            <div class="p-6 text-center">
                                <div class="relative inline-block">
                                    <div class="w-28 h-28 rounded-2xl bg-gradient-to-br from-amber-soft to-amber-hover p-1 mx-auto">
                                        <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" 
                                             class="w-full h-full rounded-xl object-cover"
                                             id="profilePreview"
                                             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Seller'); ?>&background=17110e&color=d48c46&size=112'">
                                    </div>
                                </div>
                                
                                <h3 class="text-xl font-bold text-white mt-4"><?= htmlspecialchars($fetch_profile['name'] ?? 'Seller Name'); ?></h3>
                                <p class="text-krem-muted text-sm mt-1"><?= htmlspecialchars($fetch_profile['email'] ?? 'seller@example.com'); ?></p>
                                <div class="mt-3 flex justify-center gap-2">
                                    <span class="bg-amber-soft/10 text-amber-soft text-xs font-medium px-3 py-1 rounded-full">
                                        <i class="fas fa-store mr-1"></i> Seller Account
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Upload Photo Card -->
                        <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-6">
                            <div class="flex items-center gap-2 mb-4">
                                <i class="fas fa-camera text-amber-soft"></i>
                                <h3 class="font-semibold text-white">Update Foto Profil</h3>
                            </div>
                            
                            <form action="" method="post" enctype="multipart/form-data" class="space-y-4">
                                <div>
                                    <input type="file" name="profile_image" id="profileImageInput" accept="image/jpg,image/jpeg,image/png,image/webp" 
                                           class="w-full text-sm text-krem-muted file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-amber-soft/10 file:text-amber-soft hover:file:bg-amber-soft/20 file:cursor-pointer bg-coffee-900 border border-coffee-700 rounded-xl cursor-pointer">
                                    <p class="text-xs text-coffee-600 mt-2">Format: JPG, PNG, WEBP (Max 2MB)</p>
                                </div>
                                
                                <button type="submit" name="update_photo" 
                                        class="w-full bg-amber-soft/10 text-amber-soft font-semibold py-2 rounded-xl hover:bg-amber-soft/20 transition-all duration-300">
                                    <i class="fas fa-upload mr-2"></i> Upload Foto
                                </button>
                            </form>
                        </div>
                        
                    </div>
                    
                    <!-- ============================================ -->
                    <!-- COLUMN 2: ACCOUNT SETTINGS                    -->
                    <!-- ============================================ -->
                    <div class="lg:col-span-2 space-y-6">
                        
                        <!-- Update Name Card -->
                        <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                            <div class="px-6 py-4 border-b border-coffee-700 bg-coffee-800/50">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-user text-amber-soft"></i>
                                    <h3 class="font-semibold text-white">Informasi Dasar</h3>
                                </div>
                                <p class="text-xs text-krem-muted mt-1">Update nama dan email akun Anda</p>
                            </div>
                            
                            <div class="p-6 space-y-5">
                                <!-- Update Name Form -->
                                <form action="" method="post" class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-krem-muted mb-2">
                                            <i class="fas fa-tag mr-1 text-amber-soft"></i> Nama Lengkap
                                        </label>
                                        <input type="text" name="name" value="<?= htmlspecialchars($fetch_profile['name'] ?? ''); ?>" 
                                               class="form-input w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:border-amber-soft transition-colors"
                                               placeholder="Masukkan nama lengkap">
                                        <button type="submit" name="update_name" 
                                                class="mt-3 bg-amber-soft text-coffee-900 font-semibold px-5 py-2 rounded-lg hover:bg-amber-hover transition-all duration-300 text-sm">
                                            <i class="fas fa-save mr-1"></i> Simpan Nama
                                        </button>
                                    </div>
                                </form>
                                
                                <!-- Update Email Form -->
                                <form action="" method="post" class="space-y-4 pt-4 border-t border-coffee-700">
                                    <div>
                                        <label class="block text-sm font-medium text-krem-muted mb-2">
                                            <i class="fas fa-envelope mr-1 text-amber-soft"></i> Email
                                        </label>
                                        <input type="email" name="email" value="<?= htmlspecialchars($fetch_profile['email'] ?? ''); ?>" 
                                               class="form-input w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:border-amber-soft transition-colors"
                                               placeholder="Masukkan email aktif">
                                        <button type="submit" name="update_email" 
                                                class="mt-3 bg-amber-soft text-coffee-900 font-semibold px-5 py-2 rounded-lg hover:bg-amber-hover transition-all duration-300 text-sm">
                                            <i class="fas fa-save mr-1"></i> Simpan Email
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Change Password Card -->
                        <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                            <div class="px-6 py-4 border-b border-coffee-700 bg-coffee-800/50">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-lock text-amber-soft"></i>
                                    <h3 class="font-semibold text-white">Keamanan Akun</h3>
                                </div>
                                <p class="text-xs text-krem-muted mt-1">Ganti password untuk menjaga keamanan akun</p>
                            </div>
                            
                            <div class="p-6">
                                <form action="" method="post" class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-krem-muted mb-2">
                                            Password Lama
                                        </label>
                                        <input type="password" name="old_password" 
                                               class="form-input w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:border-amber-soft transition-colors"
                                               placeholder="Masukkan password lama">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-krem-muted mb-2">
                                            Password Baru
                                        </label>
                                        <input type="password" name="new_password" 
                                               class="form-input w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:border-amber-soft transition-colors"
                                               placeholder="Minimal 6 karakter">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-krem-muted mb-2">
                                            Konfirmasi Password Baru
                                        </label>
                                        <input type="password" name="confirm_password" 
                                               class="form-input w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:border-amber-soft transition-colors"
                                               placeholder="Ketik ulang password baru">
                                    </div>
                                    
                                    <button type="submit" name="update_password" 
                                            class="w-full bg-gradient-to-r from-amber-soft to-amber-hover text-coffee-900 font-bold py-3 rounded-xl hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
                                        <i class="fas fa-key mr-2"></i> Update Password
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Account Info Card -->
                        <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-6">
                            <div class="flex items-center gap-2 mb-4">
                                <i class="fas fa-info-circle text-amber-soft"></i>
                                <h3 class="font-semibold text-white">Informasi Akun</h3>
                            </div>
                            
                            <div class="space-y-3 text-sm">
                                <div class="flex justify-between py-2 border-b border-coffee-700">
                                    <span class="text-krem-muted">ID Seller</span>
                                    <span class="text-white font-mono"><?= htmlspecialchars($seller_id); ?></span>
                                </div>
                                <div class="flex justify-between py-2 border-b border-coffee-700">
                                    <span class="text-krem-muted">Role</span>
                                    <span class="text-amber-soft">Administrator</span>
                                </div>
                                <div class="flex justify-between py-2">
                                    <span class="text-krem-muted">Status</span>
                                    <span class="text-emerald-400">Aktif</span>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                </div>
                
                <!-- Back to Dashboard -->
                <div class="mt-8 text-center">
                    <a href="dashboard.php" class="inline-flex items-center gap-2 text-krem-muted hover:text-amber-soft transition">
                        <i class="fas fa-arrow-left"></i>
                        <span>Kembali ke Dashboard</span>
                    </a>
                </div>
                
            </div>
        </div>
    </main>
</div>

<!-- Image Preview Script -->
<script>
    const imageInput = document.getElementById('profileImageInput');
    const profilePreview = document.getElementById('profilePreview');
    
    if (imageInput) {
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    profilePreview.src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
</script>

<?php include '../component/alert.php'; ?>
</body>
</html>