<?php
include '../component/conect.php';

if (isset($_COOKIE["seller_id"])) {
    $seller_id = $_COOKIE['seller_id'];
} else {
    header('location: login.php');
    exit();
}

// Ambil data profil admin yang login
$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

// ============================================
// PROSES DELETE SELLER
// ============================================
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    
    // PERBAIKAN: Cek apakah yang dihapus adalah akun sendiri
    if ($delete_id == $seller_id) {
        // Hapus cookie seller_id
        setcookie('seller_id', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        // Ambil gambar seller
        $select_image = $conn->prepare("SELECT image FROM `sellers` WHERE id = ?");
        $select_image->execute([$delete_id]);
        $fetch_image = $select_image->fetch(PDO::FETCH_ASSOC);
        
        if ($fetch_image && !empty($fetch_image['image'])) {
            $image_file = '../uploaded_files/' . $fetch_image['image'];
            if (file_exists($image_file)) {
                unlink($image_file);
            }
        }
        
        // Hapus akun dari database
        $delete_seller = $conn->prepare("DELETE FROM `sellers` WHERE id = ?");
        $delete_seller->execute([$delete_id]);
        
        // Redirect ke halaman login
        header('location: login.php');
        exit();
    } else {
        // Hapus seller lain (bukan akun sendiri)
        $select_image = $conn->prepare("SELECT image FROM `sellers` WHERE id = ?");
        $select_image->execute([$delete_id]);
        $fetch_image = $select_image->fetch(PDO::FETCH_ASSOC);
        
        if ($fetch_image && !empty($fetch_image['image'])) {
            $image_file = '../uploaded_files/' . $fetch_image['image'];
            if (file_exists($image_file)) {
                unlink($image_file);
            }
        }
        
        $delete_seller = $conn->prepare("DELETE FROM `sellers` WHERE id = ?");
        $delete_seller->execute([$delete_id]);
        $success_msg[] = "Seller berhasil dihapus!";
    }
}

// ============================================
// SEARCH & FILTER
// ============================================
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'latest';

$query = "SELECT * FROM `sellers`";
$params = [];

if (!empty($search)) {
    $query .= " WHERE name LIKE ? OR email LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($sort == 'latest') {
    $query .= " ORDER BY created_at DESC";
} else {
    $query .= " ORDER BY name ASC";
}

$select_sellers = $conn->prepare($query);
$select_sellers->execute($params);

// ============================================
// AMBIL DATA STATISTIK
// ============================================
$total_sellers = $conn->prepare("SELECT COUNT(*) FROM `sellers`");
$total_sellers->execute();
$total_sellers = $total_sellers->fetchColumn();

// Hitung seller yang memiliki produk
$sellers_with_products = $conn->prepare("SELECT COUNT(DISTINCT seller_id) FROM `products`");
$sellers_with_products->execute();
$sellers_with_products = $sellers_with_products->fetchColumn();

// Hitung seller baru (7 hari terakhir)
$new_sellers = $conn->prepare("SELECT COUNT(*) FROM `sellers` WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$new_sellers->execute();
$new_sellers = $new_sellers->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Management | Coffee Corner</title>
    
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
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="flex min-h-screen">
    
    <?php include '../component/admin_header.php'; ?>
    
    <main class="flex-1 lg:ml-72 overflow-y-auto">
        
        <!-- Top Navbar -->
        <header class="bg-coffee-800/80 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-white">Manajemen Seller</h2>
                    <p class="text-xs text-krem-muted">Kelola semua penjual yang terdaftar di Coffee Corner</p>
                </div>
                
                <div class="flex items-center gap-4">
                    <a href="dashboard.php" class="text-krem-muted hover:text-amber-soft transition">
                        <i class="fas fa-home text-xl"></i>
                    </a>
                    
                    <div class="flex items-center gap-3 cursor-pointer hover:bg-coffee-700 rounded-xl px-3 py-2 transition">
                        <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" class="w-9 h-9 rounded-full object-cover border-2 border-amber-soft" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Admin'); ?>&background=d48c46&color=fff'">
                        <div class="hidden sm:block">
                            <p class="text-sm font-semibold text-white"><?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?></p>
                            <p class="text-xs text-krem-muted">Administrator</p>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <!-- Alert Messages -->
            <?php if (!empty($success_msg)): ?>
                <?php foreach($success_msg as $msg): ?>
                    <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-4 py-3 rounded-xl flex items-center gap-3">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($msg); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-8">
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-store text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $total_sellers ?></span>
                    </div>
                    <p class="text-krem-muted text-sm">Total Seller</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-chart-line text-xl text-emerald-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $sellers_with_products ?></span>
                    </div>
                    <p class="text-krem-muted text-sm">Seller dengan Produk</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 bg-blue-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-user-plus text-xl text-blue-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $new_sellers ?></span>
                    </div>
                    <p class="text-krem-muted text-sm">Seller Baru (7 hari)</p>
                </div>
            </div>
            
            <!-- Search & Filter Bar -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5 mb-6">
                <form action="" method="get" class="flex flex-wrap gap-3">
                    <div class="flex-1 min-w-[200px]">
                        <input type="text" name="search" placeholder="Cari nama atau email seller..." 
                               value="<?= htmlspecialchars($search); ?>"
                               class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft transition-colors">
                    </div>
                    
                    <div class="w-40">
                        <select name="sort" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="latest" <?= $sort == 'latest' ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="name" <?= $sort == 'name' ? 'selected' : ''; ?>>Nama A-Z</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="bg-amber-soft text-coffee-900 font-semibold px-5 py-2.5 rounded-xl hover:bg-amber-hover transition">
                        <i class="fas fa-search mr-2"></i> Filter
                    </button>
                    
                    <a href="view_sellers.php" class="bg-coffee-700 text-white font-semibold px-5 py-2.5 rounded-xl hover:bg-coffee-600 transition">
                        <i class="fas fa-sync-alt mr-2"></i> Reset
                    </a>
                </form>
            </div>
            
            <!-- Sellers Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if ($select_sellers->rowCount() > 0): ?>
                    <?php while($seller = $select_sellers->fetch(PDO::FETCH_ASSOC)): 
                        // Hitung jumlah produk seller ini
                        $count_products = $conn->prepare("SELECT COUNT(*) FROM `products` WHERE seller_id = ?");
                        $count_products->execute([$seller['id']]);
                        $total_products_seller = $count_products->fetchColumn();
                        
                        // PERBAIKAN: Cek apakah ini akun sendiri
                        $is_self = ($seller['id'] == $seller_id);
                    ?>
                    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden hover:-translate-y-1 transition-all duration-300 group">
                        <div class="p-6">
                            <div class="flex items-center gap-4 mb-4">
                                <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-amber-soft to-amber-hover p-0.5">
                                    <img src="../uploaded_files/<?= $seller['image'] ?? 'default.png'; ?>" 
                                         class="w-full h-full rounded-xl object-cover" 
                                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($seller['name']); ?>&background=17110e&color=d48c46&size=64'">
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-white font-bold text-lg"><?= htmlspecialchars($seller['name']); ?></h3>
                                    <p class="text-krem-muted text-sm truncate"><?= htmlspecialchars($seller['email']); ?></p>
                                    <?php if ($is_self): ?>
                                        <span class="inline-block mt-1 text-xs bg-amber-soft/20 text-amber-soft px-2 py-0.5 rounded-full">Akun Anda</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="space-y-2 mb-4">
                                <div class="flex justify-between text-sm">
                                    <span class="text-krem-muted">Seller ID</span>
                                    <span class="text-white font-mono text-xs"><?= substr($seller['id'], 0, 8); ?>...</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-krem-muted">Total Produk</span>
                                    <span class="text-amber-soft font-semibold"><?= $total_products_seller ?> produk</span>
                                </div>
                            </div>
                            
                            <div class="flex gap-2 pt-4 border-t border-coffee-700">
                                <button onclick="openDetailModal(<?= htmlspecialchars(json_encode($seller)); ?>, <?= $total_products_seller; ?>)" 
                                        class="flex-1 bg-blue-500/10 text-blue-400 font-semibold py-2 rounded-xl hover:bg-blue-500/20 transition">
                                    <i class="fas fa-eye mr-1"></i> Detail
                                </button>
                                
                                <!-- PERBAIKAN: Konfirmasi khusus untuk hapus akun sendiri -->
                                <?php if ($is_self): ?>
                                    <a href="?delete=<?= $seller['id']; ?>" 
                                       onclick="return confirm('⚠️ PERINGATAN: Anda akan menghapus akun Anda sendiri!\n\nSetelah dihapus, Anda tidak akan bisa login kembali.\nData Anda akan hilang secara permanen.\n\nApakah Anda yakin ingin melanjutkan?')" 
                                       class="flex-1 bg-red-500/10 text-red-400 font-semibold py-2 rounded-xl hover:bg-red-500/20 transition text-center">
                                        <i class="fas fa-user-slash mr-1"></i> Hapus Akun
                                    </a>
                                <?php else: ?>
                                    <a href="?delete=<?= $seller['id']; ?>" 
                                       onclick="return confirm('Yakin ingin menghapus seller <?= addslashes($seller['name']); ?>?')" 
                                       class="flex-1 bg-red-500/10 text-red-400 font-semibold py-2 rounded-xl hover:bg-red-500/20 transition text-center">
                                        <i class="fas fa-trash mr-1"></i> Hapus
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full">
                        <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-12 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <i class="fas fa-store-slash text-5xl text-coffee-600"></i>
                                <p class="text-krem-muted">Belum ada seller terdaftar</p>
                                <p class="text-xs text-coffee-600">Seller akan muncul setelah melakukan registrasi</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>
    </main>
</div>

<!-- Modal Detail Seller -->
<div id="sellerModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl max-w-md w-full">
        <div class="border-b border-coffee-700 px-6 py-4 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-user-circle text-amber-soft"></i>
                Detail Seller
            </h3>
            <button onclick="closeDetailModal()" class="text-krem-muted hover:text-white text-2xl">&times;</button>
        </div>
        <div class="p-6 space-y-4" id="modalContent">
            <!-- Content diisi via JavaScript -->
        </div>
    </div>
</div>

<script>
    function openDetailModal(seller, totalProducts) {
        const modalContent = document.getElementById('modalContent');
        
        modalContent.innerHTML = `
            <div class="flex flex-col items-center text-center">
                <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-amber-soft to-amber-hover p-0.5 mb-4">
                    <img src="../uploaded_files/${seller.image || 'default.png'}" 
                         class="w-full h-full rounded-xl object-cover"
                         onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(seller.name)}&background=17110e&color=d48c46&size=96'">
                </div>
                <h3 class="text-white text-xl font-bold">${seller.name}</h3>
                <p class="text-krem-muted">${seller.email}</p>
            </div>
            
            <div class="bg-coffee-900 rounded-xl p-4 space-y-3">
                <div class="flex justify-between">
                    <span class="text-krem-muted">Seller ID</span>
                    <span class="text-white font-mono text-sm">${seller.id}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-krem-muted">Total Produk</span>
                    <span class="text-amber-soft font-semibold">${totalProducts} produk</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-krem-muted">Status</span>
                    <span class="inline-flex items-center gap-1.5 text-emerald-400">
                        <i class="fas fa-check-circle"></i> Aktif
                    </span>
                </div>
                ${seller.created_at ? `
                <div class="flex justify-between">
                    <span class="text-krem-muted">Bergabung</span>
                    <span class="text-white">${new Date(seller.created_at).toLocaleDateString('id-ID')}</span>
                </div>
                ` : ''}
            </div>
            
            <div class="flex gap-3 pt-2">
                <a href="mailto:${seller.email}" class="flex-1 bg-amber-soft text-coffee-900 font-semibold py-2.5 rounded-xl text-center hover:bg-amber-hover transition">
                    <i class="fas fa-envelope mr-1"></i> Email
                </a>
                <button onclick="closeDetailModal()" class="flex-1 bg-coffee-700 text-white font-semibold py-2.5 rounded-xl hover:bg-coffee-600 transition">
                    Tutup
                </button>
            </div>
        `;
        
        document.getElementById('sellerModal').classList.remove('hidden');
        document.getElementById('sellerModal').classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
    
    function closeDetailModal() {
        document.getElementById('sellerModal').classList.add('hidden');
        document.getElementById('sellerModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('sellerModal');
        if (event.target === modal) {
            closeDetailModal();
        }
    }
</script>

<?php include '../component/alert.php'; ?>
</body>
</html>