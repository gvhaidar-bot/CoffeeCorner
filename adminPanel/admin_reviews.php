<?php
// ============================================
// ADMIN REVIEWS MANAGEMENT - COFFEE CORNER
// ============================================

include '../component/conect.php';

// Cek login seller
if (!isset($_COOKIE["seller_id"])) {
    header('location: login.php');
    exit();
}

$seller_id = $_COOKIE['seller_id'];

// Ambil data profil seller
$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

// ============================================
// PROSES UPDATE STATUS REVIEW
// ============================================
if (isset($_POST['update_status'])) {
    $review_id = $_POST['review_id'];
    $new_status = $_POST['status'];
    
    $update_review = $conn->prepare("UPDATE `reviews` SET status = ? WHERE id = ?");
    $update_review->execute([$new_status, $review_id]);
    
    $_SESSION['success_msg'] = "Status review berhasil diupdate!";
    header('location: admin_reviews.php');
    exit();
}

// ============================================
// PROSES HAPUS REVIEW
// ============================================
if (isset($_GET['delete'])) {
    $review_id = $_GET['delete'];
    
    $delete_review = $conn->prepare("DELETE FROM `reviews` WHERE id = ?");
    $delete_review->execute([$review_id]);
    
    $_SESSION['success_msg'] = "Review berhasil dihapus!";
    header('location: admin_reviews.php');
    exit();
}

// ============================================
// AMBIL DATA REVIEWS
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$rating_filter = isset($_GET['rating']) ? (int)$_GET['rating'] : '';

$query = "SELECT r.*, p.name as product_name, p.image as product_image, u.name as user_name, u.email as user_email
          FROM `reviews` r
          LEFT JOIN `products` p ON r.product_id = p.id
          LEFT JOIN `users` u ON r.user_id = u.user_id
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (r.comment LIKE ? OR u.name LIKE ? OR p.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND r.status = ?";
    $params[] = $status_filter;
}

if (!empty($rating_filter)) {
    $query .= " AND r.rating = ?";
    $params[] = $rating_filter;
}

$query .= " ORDER BY r.created_at DESC";

$select_reviews = $conn->prepare($query);
$select_reviews->execute($params);
$reviews = $select_reviews->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// DATA STATISTIK
// ============================================

// Total review
$total_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews`");
$total_reviews->execute();
$total_reviews = $total_reviews->fetchColumn();

// Review pending
$pending_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews` WHERE status = 'pending'");
$pending_reviews->execute();
$pending_reviews = $pending_reviews->fetchColumn();

// Review approved
$approved_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews` WHERE status = 'approved'");
$approved_reviews->execute();
$approved_reviews = $approved_reviews->fetchColumn();

// Review rejected
$rejected_reviews = $conn->prepare("SELECT COUNT(*) FROM `reviews` WHERE status = 'rejected'");
$rejected_reviews->execute();
$rejected_reviews = $rejected_reviews->fetchColumn();

// Rata-rata rating
$avg_rating = $conn->prepare("SELECT AVG(rating) FROM `reviews` WHERE status = 'approved'");
$avg_rating->execute();
$avg_rating = round($avg_rating->fetchColumn() ?? 0, 1);

// Ambil pesan session
$success_msg = isset($_SESSION['success_msg']) ? [$_SESSION['success_msg']] : [];
$error_msg = isset($_SESSION['error_msg']) ? [$_SESSION['error_msg']] : [];
unset($_SESSION['success_msg']);
unset($_SESSION['error_msg']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Review | Coffee Corner</title>
    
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
        .rating-star {
            color: #fbbf24;
        }
        .review-card {
            transition: all 0.2s ease;
        }
        .review-card:hover {
            transform: translateY(-2px);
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
                    <h2 class="text-lg font-semibold text-white">Manajemen Review</h2>
                    <p class="text-xs text-krem-muted">Kelola semua rating dan komentar dari pelanggan</p>
                </div>
                
                <div class="flex items-center gap-4">
                    <a href="dashboard.php" class="text-krem-muted hover:text-amber-soft transition">
                        <i class="fas fa-home text-xl"></i>
                    </a>
                    
                    <div class="flex items-center gap-3 cursor-pointer hover:bg-coffee-700 rounded-xl px-3 py-2 transition">
                        <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" class="w-9 h-9 rounded-full object-cover border-2 border-amber-soft" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Admin'); ?>&background=d48c46&color=fff'">
                        <div class="hidden sm:block">
                            <p class="text-sm font-semibold text-white"><?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?></p>
                            <p class="text-xs text-krem-muted">Penjual</p>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Konten Utama -->
        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <!-- Alert Pesan -->
            <?php if (!empty($success_msg)): ?>
                <?php foreach($success_msg as $msg): ?>
                    <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-4 py-3 rounded-xl flex items-center gap-3">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($msg); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <!-- Kartu Statistik -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-star text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $total_reviews ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Total Review</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-yellow-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-xl text-yellow-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $pending_reviews ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Menunggu</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-green-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-check-circle text-xl text-green-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $approved_reviews ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Disetujui</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-red-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-times-circle text-xl text-red-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $rejected_reviews ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Ditolak</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-chart-line text-xl text-emerald-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $avg_rating ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Rata-rata Rating</p>
                </div>
            </div>
            
            <!-- Filter Bar -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5 mb-6">
                <form action="" method="get" class="flex flex-wrap gap-3 items-end">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-krem-muted text-xs mb-1">Cari</label>
                        <input type="text" name="search" placeholder="Cari komentar, produk, atau pelanggan..." 
                               value="<?= htmlspecialchars($search); ?>"
                               class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft transition-colors">
                    </div>
                    
                    <div class="w-36">
                        <label class="block text-krem-muted text-xs mb-1">Status</label>
                        <select name="status" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua Status</option>
                            <option value="pending" <?= $status_filter == 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                            <option value="approved" <?= $status_filter == 'approved' ? 'selected' : ''; ?>>Disetujui</option>
                            <option value="rejected" <?= $status_filter == 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
                        </select>
                    </div>
                    
                    <div class="w-32">
                        <label class="block text-krem-muted text-xs mb-1">Rating</label>
                        <select name="rating" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua</option>
                            <option value="5" <?= $rating_filter == 5 ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ (5)</option>
                            <option value="4" <?= $rating_filter == 4 ? 'selected' : ''; ?>>⭐⭐⭐⭐ (4)</option>
                            <option value="3" <?= $rating_filter == 3 ? 'selected' : ''; ?>>⭐⭐⭐ (3)</option>
                            <option value="2" <?= $rating_filter == 2 ? 'selected' : ''; ?>>⭐⭐ (2)</option>
                            <option value="1" <?= $rating_filter == 1 ? 'selected' : ''; ?>>⭐ (1)</option>
                        </select>
                    </div>
                    
                    <div class="flex gap-2">
                        <button type="submit" class="bg-amber-soft text-coffee-900 font-semibold px-5 py-2.5 rounded-xl hover:bg-amber-hover transition">
                            <i class="fas fa-search mr-2"></i> Filter
                        </button>
                        <a href="admin_reviews.php" class="bg-coffee-700 text-white font-semibold px-5 py-2.5 rounded-xl hover:bg-coffee-600 transition">
                            <i class="fas fa-sync-alt mr-2"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Daftar Review -->
            <div class="space-y-4">
                <?php if (count($reviews) > 0): ?>
                    <?php foreach($reviews as $review): 
                        $status_class = '';
                        $status_text = '';
                        $status_badge = '';
                        switch($review['status']) {
                            case 'pending':
                                $status_class = 'bg-yellow-500/20 text-yellow-400';
                                $status_text = 'Menunggu';
                                $status_badge = 'bg-yellow-100 text-yellow-700';
                                break;
                            case 'approved':
                                $status_class = 'bg-green-500/20 text-green-400';
                                $status_text = 'Disetujui';
                                $status_badge = 'bg-green-100 text-green-700';
                                break;
                            case 'rejected':
                                $status_class = 'bg-red-500/20 text-red-400';
                                $status_text = 'Ditolak';
                                $status_badge = 'bg-red-100 text-red-700';
                                break;
                            default:
                                $status_class = 'bg-coffee-600 text-krem-muted';
                                $status_text = $review['status'];
                        }
                    ?>
                    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden review-card">
                        <div class="p-5">
                            <div class="flex flex-wrap gap-4">
                                <!-- Product Image -->
                                <div class="flex-shrink-0">
                                    <div class="w-20 h-20 rounded-xl overflow-hidden bg-stone-100">
                                        <img src="../uploaded_files/<?= htmlspecialchars($review['product_image'] ?? 'default.png'); ?>" 
                                             alt="<?= htmlspecialchars($review['product_name']); ?>"
                                             class="w-full h-full object-cover"
                                             onerror="this.src='https://placehold.co/400x400?text=Product'">
                                    </div>
                                </div>
                                
                                <!-- Review Content -->
                                <div class="flex-1">
                                    <div class="flex flex-wrap justify-between items-start gap-2">
                                        <div>
                                            <h3 class="text-white font-semibold text-lg"><?= htmlspecialchars($review['product_name']); ?></h3>
                                            <div class="flex items-center gap-2 mt-1">
                                                <div class="flex items-center gap-0.5">
                                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fas fa-star <?= $i <= $review['rating'] ? 'text-amber-400' : 'text-coffee-600'; ?> text-sm"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <span class="text-krem-muted text-xs">(<?= $review['rating']; ?>/5)</span>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium <?= $status_badge; ?>">
                                                <?= $status_text; ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <p class="text-krem-muted text-sm mt-3"><?= nl2br(htmlspecialchars($review['comment'])); ?></p>
                                    
                                    <div class="flex flex-wrap justify-between items-center mt-4 pt-3 border-t border-coffee-700">
                                        <div class="flex items-center gap-3">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-user-circle text-krem-muted"></i>
                                                <span class="text-krem-muted text-sm"><?= htmlspecialchars($review['user_name']); ?></span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-envelope text-krem-muted"></i>
                                                <span class="text-krem-muted text-sm"><?= htmlspecialchars($review['user_email']); ?></span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-calendar text-krem-muted"></i>
                                                <span class="text-krem-muted text-sm"><?= date('d/m/Y H:i', strtotime($review['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="flex gap-2">
                                            <form action="" method="post" class="inline-flex gap-2">
                                                <input type="hidden" name="review_id" value="<?= $review['id']; ?>">
                                                <select name="status" class="bg-coffee-900 border border-coffee-600 rounded-lg text-xs px-2 py-1 text-white">
                                                    <option value="pending" <?= $review['status'] == 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                                                    <option value="approved" <?= $review['status'] == 'approved' ? 'selected' : ''; ?>>Setujui</option>
                                                    <option value="rejected" <?= $review['status'] == 'rejected' ? 'selected' : ''; ?>>Tolak</option>
                                                </select>
                                                <button type="submit" name="update_status" class="text-emerald-400 hover:text-emerald-300 transition px-2 py-1 rounded bg-emerald-400/10 text-xs">
                                                    <i class="fas fa-save"></i> Update
                                                </button>
                                            </form>
                                            
                                            <a href="?delete=<?= $review['id']; ?>" onclick="return confirm('Yakin ingin menghapus review ini?')" 
                                               class="text-red-400 hover:text-red-300 transition px-2 py-1 rounded bg-red-400/10 text-xs">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-12 text-center">
                        <i class="fas fa-star text-5xl text-coffee-600 mb-3"></i>
                        <p class="text-krem-muted">Belum ada review dari pelanggan</p>
                        <p class="text-krem-muted text-sm mt-1">Review akan muncul setelah pelanggan memberikan rating dan komentar</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination (placeholder) -->
            <?php if (count($reviews) > 0): ?>
            <div class="flex justify-center mt-6">
                <div class="flex gap-2">
                    <button class="px-3 py-1 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">Previous</button>
                    <button class="px-3 py-1 bg-amber-soft text-coffee-900 rounded-lg text-sm font-semibold">1</button>
                    <button class="px-3 py-1 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">2</button>
                    <button class="px-3 py-1 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">Next</button>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </main>
</div>

<?php include '../component/alert.php'; ?>
</body>
</html>