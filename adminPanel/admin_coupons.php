<?php
// ============================================
// ADMIN COUPONS MANAGEMENT - COFFEE CORNER
// Halaman manajemen kupon & promo premium
// ============================================

include '../component/conect.php';
session_start();

// Cek login admin/seller
if (!isset($_COOKIE["seller_id"])) {
    header('location: login.php');
    exit();
}

$seller_id = $_COOKIE['seller_id'];

// Ambil profil seller
$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

// ============================================
// CSRF PROTECTION
// ============================================
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// ============================================
// AMBIL DATA PRODUK UNTUK KUPON KHUSUS PRODUK
// ============================================
$select_products = $conn->prepare("SELECT id, name FROM products WHERE seller_id = ? ORDER BY name");
$select_products->execute([$seller_id]);
$products = $select_products->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// PROSES TAMBAH KUPON
// ============================================
if (isset($_POST['add_coupon']) && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $id = unique_id();
    $code = strtoupper(trim($_POST['code']));
    $description = trim($_POST['description']);
    $discount_type = $_POST['discount_type'];
    $discount_value = $_POST['discount_value'];
    $min_purchase = $_POST['min_purchase'] ?: 0;
    $max_discount = $_POST['max_discount'] ?: null;
    $usage_limit = $_POST['usage_limit'] ?: null;
    $user_limit = $_POST['user_limit'] ?: 1;
    $start_date = $_POST['start_date'];
    $expired_at = $_POST['expired_at'];
    $status = $_POST['status'];
    $applicable_to = $_POST['applicable_to'];
    $product_id = ($applicable_to == 'specific_product' && !empty($_POST['product_id'])) ? $_POST['product_id'] : null;
    
    $errors = [];
    if (empty($code)) $errors[] = "Kode kupon wajib diisi";
    if (empty($discount_value) || $discount_value <= 0) $errors[] = "Nilai diskon wajib diisi";
    if (empty($start_date)) $errors[] = "Tanggal mulai wajib diisi";
    if (empty($expired_at)) $errors[] = "Tanggal berakhir wajib diisi";
    
    $check = $conn->prepare("SELECT id FROM coupons WHERE code = ?");
    $check->execute([$code]);
    if ($check->rowCount() > 0) {
        $errors[] = "Kode kupon sudah ada!";
    }
    
    if (empty($errors)) {
        $insert = $conn->prepare("INSERT INTO coupons (id, code, description, discount_type, discount_value, min_purchase, max_discount, usage_limit, user_limit, start_date, expired_at, status, applicable_to, product_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([$id, $code, $description, $discount_type, $discount_value, $min_purchase, $max_discount, $usage_limit, $user_limit, $start_date, $expired_at, $status, $applicable_to, $product_id]);
        $_SESSION['success_msg'] = "Kupon berhasil ditambahkan!";
    } else {
        $_SESSION['error_msg'] = implode(", ", $errors);
    }
    header('location: admin_coupons.php');
    exit();
}

// ============================================
// PROSES EDIT KUPON
// ============================================
if (isset($_POST['edit_coupon']) && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $coupon_id = $_POST['coupon_id'];
    $code = strtoupper(trim($_POST['code']));
    $description = trim($_POST['description']);
    $discount_type = $_POST['discount_type'];
    $discount_value = $_POST['discount_value'];
    $min_purchase = $_POST['min_purchase'] ?: 0;
    $max_discount = $_POST['max_discount'] ?: null;
    $usage_limit = $_POST['usage_limit'] ?: null;
    $user_limit = $_POST['user_limit'] ?: 1;
    $start_date = $_POST['start_date'];
    $expired_at = $_POST['expired_at'];
    $status = $_POST['status'];
    $applicable_to = $_POST['applicable_to'];
    $product_id = ($applicable_to == 'specific_product' && !empty($_POST['product_id'])) ? $_POST['product_id'] : null;
    
    $check = $conn->prepare("SELECT id FROM coupons WHERE code = ? AND id != ?");
    $check->execute([$code, $coupon_id]);
    if ($check->rowCount() > 0) {
        $_SESSION['error_msg'] = "Kode kupon sudah digunakan oleh kupon lain!";
    } else {
        $update = $conn->prepare("UPDATE coupons SET code = ?, description = ?, discount_type = ?, discount_value = ?, min_purchase = ?, max_discount = ?, usage_limit = ?, user_limit = ?, start_date = ?, expired_at = ?, status = ?, applicable_to = ?, product_id = ? WHERE id = ?");
        $update->execute([$code, $description, $discount_type, $discount_value, $min_purchase, $max_discount, $usage_limit, $user_limit, $start_date, $expired_at, $status, $applicable_to, $product_id, $coupon_id]);
        $_SESSION['success_msg'] = "Kupon berhasil diupdate!";
    }
    header('location: admin_coupons.php');
    exit();
}

// ============================================
// PROSES HAPUS KUPON
// ============================================
if (isset($_GET['delete']) && isset($_GET['csrf_token']) && $_GET['csrf_token'] === $_SESSION['csrf_token']) {
    $coupon_id = $_GET['delete'];
    $delete = $conn->prepare("DELETE FROM coupons WHERE id = ?");
    $delete->execute([$coupon_id]);
    
    if ($delete->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Kupon berhasil dihapus!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus kupon!']);
    }
    exit();
}

// ============================================
// PAGINATION SETUP
// ============================================
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// ============================================
// FILTER DAN SEARCH
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$discount_type_filter = isset($_GET['discount_type']) ? trim($_GET['discount_type']) : '';
$applicable_filter = isset($_GET['applicable']) ? trim($_GET['applicable']) : '';

$query = "SELECT c.*, p.name as product_name 
          FROM coupons c 
          LEFT JOIN products p ON c.product_id = p.id 
          WHERE 1=1";
$count_query = "SELECT COUNT(*) FROM coupons c WHERE 1=1";
$params = [];
$count_params = [];

if (!empty($search)) {
    $query .= " AND (c.code LIKE ? OR c.description LIKE ?)";
    $count_query .= " AND (code LIKE ? OR description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $count_params[] = $search_param;
    $count_params[] = $search_param;
}

if (!empty($status_filter)) {
    $query .= " AND c.status = ?";
    $count_query .= " AND status = ?";
    $params[] = $status_filter;
    $count_params[] = $status_filter;
}

if (!empty($discount_type_filter)) {
    $query .= " AND c.discount_type = ?";
    $count_query .= " AND discount_type = ?";
    $params[] = $discount_type_filter;
    $count_params[] = $discount_type_filter;
}

if (!empty($applicable_filter)) {
    $query .= " AND c.applicable_to = ?";
    $count_query .= " AND applicable_to = ?";
    $params[] = $applicable_filter;
    $count_params[] = $applicable_filter;
}

$query .= " ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset";

$count_stmt = $conn->prepare($count_query);
$count_stmt->execute($count_params);
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

$select_coupons = $conn->prepare($query);
$select_coupons->execute($params);
$coupons = $select_coupons->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// DATA STATISTIK
// ============================================
$total_coupons = $conn->query("SELECT COUNT(*) FROM coupons")->fetchColumn();
$active_coupons = $conn->query("SELECT COUNT(*) FROM coupons WHERE status = 'active' AND expired_at >= CURDATE() AND start_date <= CURDATE()")->fetchColumn();
$expired_coupons = $conn->query("SELECT COUNT(*) FROM coupons WHERE status = 'expired' OR expired_at < CURDATE()")->fetchColumn();
$total_used = $conn->query("SELECT COALESCE(SUM(used_count), 0) FROM coupons")->fetchColumn();
$product_specific = $conn->query("SELECT COUNT(*) FROM coupons WHERE applicable_to = 'specific_product'")->fetchColumn();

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
    <title>Manajemen Kupon | Coffee Corner</title>
    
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
                        amber: { soft: '#d48c46', hover: '#e69c55' }
                    }
                }
            }
        }
        
        function toggleProductSelect(applicableTo) {
            const productSelect = document.getElementById('productSelect');
            const productInput = document.getElementById('product_id');
            if (applicableTo === 'specific_product') {
                productSelect.classList.remove('hidden');
                productInput.required = true;
            } else {
                productSelect.classList.add('hidden');
                productInput.required = false;
                productInput.value = '';
            }
        }
        
        function toggleEditProductSelect(applicableTo) {
            const productSelect = document.getElementById('editProductSelect');
            const productInput = document.getElementById('edit_product_id');
            if (applicableTo === 'specific_product') {
                productSelect.classList.remove('hidden');
                productInput.required = true;
            } else {
                productSelect.classList.add('hidden');
                productInput.required = false;
                productInput.value = '';
            }
        }
        
        function toggleDiscountFields() {
            const discountType = document.getElementById('discount_type').value;
            const maxDiscountField = document.getElementById('maxDiscountField');
            if (discountType === 'percentage') {
                maxDiscountField.classList.remove('hidden');
            } else {
                maxDiscountField.classList.add('hidden');
            }
        }
        
        function toggleEditDiscountFields() {
            const discountType = document.getElementById('edit_discount_type').value;
            const maxDiscountField = document.getElementById('editMaxDiscountField');
            if (discountType === 'percentage') {
                maxDiscountField.classList.remove('hidden');
            } else {
                maxDiscountField.classList.add('hidden');
            }
        }
    </script>
    
    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0c0807; }
        ::-webkit-scrollbar-thumb { background: #2a1f1a; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #d48c46; }
        
        .stat-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.3);
        }
        .table-row-hover {
            transition: background-color 0.2s ease;
        }
        .table-row-hover:hover {
            background-color: rgba(212, 140, 70, 0.1);
        }
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #4a362e;
            border-top-color: #d48c46;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .badge-active {
            background: rgba(34, 197, 94, 0.15);
            color: #4ade80;
            border: 1px solid rgba(74, 222, 128, 0.3);
        }
        .badge-expired {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(248, 113, 113, 0.3);
        }
        .badge-scheduled {
            background: rgba(59, 130, 246, 0.15);
            color: #60a5fa;
            border: 1px solid rgba(96, 165, 250, 0.3);
        }
        .badge-inactive {
            background: rgba(107, 114, 128, 0.15);
            color: #9ca3af;
            border: 1px solid rgba(156, 163, 175, 0.3);
        }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="flex min-h-screen">
    
    <?php include '../component/admin_header.php'; ?>
    
    <main class="flex-1 lg:ml-72 overflow-y-auto">
        
        <header class="bg-coffee-800/80 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-sm text-krem-muted mb-1">
                        <a href="dashboard.php" class="hover:text-amber-soft transition">Dashboard</a>
                        <i class="fas fa-chevron-right text-xs"></i>
                        <span class="text-amber-soft">Manajemen Kupon</span>
                    </div>
                    <h1 class="text-2xl font-bold text-white">Manajemen Kupon</h1>
                    <p class="text-sm text-krem-muted mt-1">Kelola kupon diskon dan promo untuk pelanggan setia Anda</p>
                </div>
                
                <div class="flex items-center gap-4">
                    <form action="" method="get" class="relative">
                        <input type="text" name="search" placeholder="Cari kupon..." 
                               value="<?= htmlspecialchars($search); ?>"
                               class="w-64 bg-coffee-900 border border-coffee-700 rounded-xl py-2 pl-10 pr-4 text-white placeholder-krem-muted text-sm focus:outline-none focus:border-amber-soft transition">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-krem-muted text-sm"></i>
                    </form>
                    
                    <div class="flex items-center gap-3 cursor-pointer hover:bg-coffee-700 rounded-xl px-3 py-2 transition">
                        <img src="../uploaded_files/<?= $fetch_profile['image'] ?? 'default.png'; ?>" 
                             class="w-9 h-9 rounded-full object-cover border-2 border-amber-soft" 
                             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($fetch_profile['name'] ?? 'Admin'); ?>&background=d48c46&color=fff'">
                        <div class="hidden sm:block">
                            <p class="text-sm font-semibold text-white"><?= htmlspecialchars($fetch_profile['name'] ?? 'Admin'); ?></p>
                            <p class="text-xs text-krem-muted">Administrator</p>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <!-- STATISTICS CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5 mb-8">
                <div class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-ticket-alt text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $total_coupons ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Total Kupon</p>
                </div>
                
                <div class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-check-circle text-xl text-emerald-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $active_coupons ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Kupon Aktif</p>
                </div>
                
                <div class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-red-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-calendar-times text-xl text-red-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $expired_coupons ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Kupon Kadaluarsa</p>
                </div>
                
                <div class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-blue-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-chart-line text-xl text-blue-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $total_used ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Total Penggunaan</p>
                </div>
                
                <div class="stat-card bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-purple-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-box text-xl text-purple-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $product_specific ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Kupon Khusus Produk</p>
                </div>
            </div>
            
            <!-- FILTER BAR -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5 mb-6">
                <form action="" method="get" class="flex flex-wrap gap-3 items-end">
                    <div class="flex-1 min-w-[180px]">
                        <label class="block text-krem-muted text-xs mb-1">Cari Kupon</label>
                        <input type="text" name="search" placeholder="Cari kode atau deskripsi..." 
                               value="<?= htmlspecialchars($search); ?>"
                               class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft">
                    </div>
                    
                    <div class="w-36">
                        <label class="block text-krem-muted text-xs mb-1">Status</label>
                        <select name="status" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua Status</option>
                            <option value="active" <?= $status_filter == 'active' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="inactive" <?= $status_filter == 'inactive' ? 'selected' : ''; ?>>Nonaktif</option>
                            <option value="expired" <?= $status_filter == 'expired' ? 'selected' : ''; ?>>Kadaluarsa</option>
                        </select>
                    </div>
                    
                    <div class="w-40">
                        <label class="block text-krem-muted text-xs mb-1">Jenis Diskon</label>
                        <select name="discount_type" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua</option>
                            <option value="percentage" <?= $discount_type_filter == 'percentage' ? 'selected' : ''; ?>>Persentase (%)</option>
                            <option value="fixed" <?= $discount_type_filter == 'fixed' ? 'selected' : ''; ?>>Nominal (Rp)</option>
                        </select>
                    </div>
                    
                    <div class="w-40">
                        <label class="block text-krem-muted text-xs mb-1">Jenis Kupon</label>
                        <select name="applicable" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua</option>
                            <option value="all_products" <?= $applicable_filter == 'all_products' ? 'selected' : ''; ?>>Semua Produk</option>
                            <option value="specific_product" <?= $applicable_filter == 'specific_product' ? 'selected' : ''; ?>>Khusus Produk</option>
                        </select>
                    </div>
                    
                    <div class="flex gap-2">
                        <button type="submit" class="bg-amber-soft text-white font-semibold px-5 py-2.5 rounded-xl hover:bg-amber-hover transition">
                            <i class="fas fa-search mr-2"></i> Filter
                        </button>
                        <a href="admin_coupons.php" class="bg-coffee-700 text-krem-muted font-semibold px-5 py-2.5 rounded-xl hover:bg-coffee-600 transition">
                            <i class="fas fa-sync-alt mr-2"></i> Reset
                        </a>
                    </div>
                    
                    <div class="flex-1"></div>
                    
                    <button type="button" onclick="openAddModal()" 
                            class="bg-amber-soft text-white font-semibold px-6 py-2.5 rounded-xl hover:bg-amber-hover transition flex items-center gap-2">
                        <i class="fas fa-plus"></i> Tambah Kupon
                    </button>
                </form>
            </div>
            
            <!-- COUPONS TABLE -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-coffee-700/50 border-b border-coffee-700">
                            <tr class="text-left text-xs text-krem-muted uppercase tracking-wider">
                                <th class="px-4 py-4 font-medium">ID</th>
                                <th class="px-4 py-4 font-medium">Kode Kupon</th>
                                <th class="px-4 py-4 font-medium">Deskripsi</th>
                                <th class="px-4 py-4 font-medium">Jenis Diskon</th>
                                <th class="px-4 py-4 font-medium">Nilai Diskon</th>
                                <th class="px-4 py-4 font-medium">Min. Pembelian</th>
                                <th class="px-4 py-4 font-medium">Maks. Penggunaan</th>
                                <th class="px-4 py-4 font-medium">Digunakan</th>
                                <th class="px-4 py-4 font-medium">Kadaluarsa</th>
                                <th class="px-4 py-4 font-medium">Status</th>
                                <th class="px-4 py-4 font-medium text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-coffee-700">
                            <?php if (count($coupons) > 0): ?>
                                <?php foreach($coupons as $coupon): 
                                    $today = date('Y-m-d');
                                    $is_expired = $coupon['expired_at'] < $today;
                                    $is_scheduled = $coupon['start_date'] > $today;
                                    
                                    if ($coupon['status'] == 'inactive') {
                                        $badge_class = 'badge-inactive';
                                        $badge_text = 'Nonaktif';
                                        $badge_icon = 'fa-ban';
                                    } elseif ($is_expired || $coupon['status'] == 'expired') {
                                        $badge_class = 'badge-expired';
                                        $badge_text = 'Kadaluarsa';
                                        $badge_icon = 'fa-calendar-times';
                                    } elseif ($is_scheduled) {
                                        $badge_class = 'badge-scheduled';
                                        $badge_text = 'Terjadwal';
                                        $badge_icon = 'fa-clock';
                                    } else {
                                        $badge_class = 'badge-active';
                                        $badge_text = 'Aktif';
                                        $badge_icon = 'fa-check-circle';
                                    }
                                ?>
                                <tr class="table-row-hover">
                                    <td class="px-4 py-4">
                                        <span class="text-krem-muted text-xs font-mono">#<?= substr($coupon['id'], 0, 8); ?></span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="text-amber-soft font-mono font-bold text-sm"><?= htmlspecialchars($coupon['code']); ?></span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-white text-sm"><?= htmlspecialchars($coupon['description'] ?: '-'); ?></p>
                                        <?php if ($coupon['applicable_to'] == 'specific_product' && $coupon['product_name']): ?>
                                            <p class="text-purple-400 text-xs mt-1">
                                                <i class="fas fa-box"></i> Khusus: <?= htmlspecialchars($coupon['product_name']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="text-krem-muted text-xs">
                                            <?= $coupon['discount_type'] == 'percentage' ? 'Persentase (%)' : 'Nominal (Rp)'; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="text-white font-semibold text-sm">
                                            <?php if ($coupon['discount_type'] == 'percentage'): ?>
                                                <?= $coupon['discount_value']; ?>%
                                                <?php if ($coupon['max_discount']): ?>
                                                    <span class="text-krem-muted text-xs">(max Rp <?= number_format($coupon['max_discount'], 0, ',', '.'); ?>)</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                Rp <?= number_format($coupon['discount_value'], 0, ',', '.'); ?>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="text-krem-muted text-sm">
                                            <?= $coupon['min_purchase'] > 0 ? 'Rp ' . number_format($coupon['min_purchase'], 0, ',', '.') : 'Tanpa minimal'; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="text-krem-muted text-sm">
                                            <?= $coupon['usage_limit'] ? number_format($coupon['usage_limit']) : 'Tak terbatas'; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-2">
                                            <span class="text-white font-semibold"><?= number_format($coupon['used_count']); ?></span>
                                            <?php if ($coupon['usage_limit'] && $coupon['usage_limit'] > 0): ?>
                                                <span class="text-krem-muted text-xs">/ <?= number_format($coupon['usage_limit']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex flex-col">
                                            <span class="text-krem-muted text-xs"><?= date('d/m/Y', strtotime($coupon['expired_at'])); ?></span>
                                            <?php 
                                                $days_left = ceil((strtotime($coupon['expired_at']) - time()) / 86400);
                                                if (!$is_expired && $days_left >= 0 && $days_left <= 7 && $coupon['status'] == 'active'):
                                            ?>
                                                <span class="text-yellow-400 text-xs mt-1">⏰ <?= $days_left; ?> hari lagi</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-medium <?= $badge_class; ?>">
                                            <i class="fas <?= $badge_icon; ?> text-xs"></i>
                                            <?= $badge_text; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <button onclick="viewCouponDetail('<?= $coupon['id']; ?>')" 
                                                    class="text-blue-400 hover:text-blue-300 transition p-1.5 rounded-lg bg-blue-400/10" 
                                                    title="Detail">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button onclick="openEditModal('<?= $coupon['id']; ?>')" 
                                                    class="text-amber-soft hover:text-amber-hover transition p-1.5 rounded-lg bg-amber-soft/10" 
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="deleteCoupon('<?= $coupon['id']; ?>', '<?= addslashes($coupon['code']); ?>')" 
                                                    class="text-red-400 hover:text-red-300 transition p-1.5 rounded-lg bg-red-400/10" 
                                                    title="Hapus">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="11" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center gap-4">
                                            <div class="w-20 h-20 bg-coffee-700 rounded-full flex items-center justify-center">
                                                <i class="fas fa-ticket-alt text-4xl text-coffee-600"></i>
                                            </div>
                                            <div>
                                                <p class="text-white font-medium text-lg">Belum ada kupon</p>
                                                <p class="text-krem-muted text-sm mt-1">Mulai buat kupon diskon untuk pelanggan Anda</p>
                                            </div>
                                            <button onclick="openAddModal()" class="mt-2 bg-amber-soft text-white px-5 py-2 rounded-xl hover:bg-amber-hover transition">
                                                <i class="fas fa-plus mr-2"></i> Buat Kupon Pertama
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- PAGINATION -->
                <?php if ($total_pages > 1): ?>
                <div class="border-t border-coffee-700 px-6 py-4 flex justify-between items-center">
                    <p class="text-krem-muted text-sm">
                        Menampilkan <?= $offset + 1 ?> - <?= min($offset + $limit, $total_records) ?> dari <?= $total_records ?> data
                    </p>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1; ?>&search=<?= urlencode($search); ?>&status=<?= urlencode($status_filter); ?>&discount_type=<?= urlencode($discount_type_filter); ?>&applicable=<?= urlencode($applicable_filter); ?>" 
                               class="px-3 py-1.5 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">
                                <i class="fas fa-chevron-left mr-1"></i> Sebelumnya
                            </a>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="?page=<?= $i; ?>&search=<?= urlencode($search); ?>&status=<?= urlencode($status_filter); ?>&discount_type=<?= urlencode($discount_type_filter); ?>&applicable=<?= urlencode($applicable_filter); ?>" 
                               class="px-3 py-1.5 rounded-lg text-sm transition <?= $i == $page ? 'bg-amber-soft text-white' : 'bg-coffee-700 text-krem-muted hover:bg-coffee-600'; ?>">
                                <?= $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1; ?>&search=<?= urlencode($search); ?>&status=<?= urlencode($status_filter); ?>&discount_type=<?= urlencode($discount_type_filter); ?>&applicable=<?= urlencode($applicable_filter); ?>" 
                               class="px-3 py-1.5 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">
                                Selanjutnya <i class="fas fa-chevron-right ml-1"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
        </div>
    </main>
</div>

<!-- MODAL TAMBAH KUPON -->
<div id="addModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden items-center justify-center p-4" onclick="if(event.target===this)closeAddModal()">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="sticky top-0 bg-coffee-800 px-6 py-4 border-b border-coffee-700 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-plus-circle text-amber-soft"></i>
                Tambah Kupon Baru
            </h3>
            <button type="button" onclick="closeAddModal()" class="text-krem-muted hover:text-red-400 transition text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form action="" method="post" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
            <input type="hidden" name="add_coupon" value="1">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Kode Kupon <span class="text-red-400">*</span></label>
                    <input type="text" name="code" required placeholder="CONTOH20" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white uppercase focus:outline-none focus:border-amber-soft transition">
                    <p class="text-krem-muted text-xs mt-1">Hanya huruf, angka, dan underscore (_)</p>
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Deskripsi</label>
                    <input type="text" name="description" placeholder="Deskripsi promo..." 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Jenis Diskon <span class="text-red-400">*</span></label>
                    <select name="discount_type" onchange="toggleDiscountFields()" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                        <option value="percentage">Persentase (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Nilai Diskon <span class="text-red-400">*</span></label>
                    <input type="number" name="discount_value" required step="0.01" placeholder="20" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div id="maxDiscountField" class="hidden">
                <label class="block text-krem-muted text-sm mb-1">Maksimum Diskon (untuk persentase)</label>
                <input type="number" name="max_discount" step="0.01" placeholder="Maksimal diskon" 
                       class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Minimum Pembelian</label>
                    <input type="number" name="min_purchase" step="0.01" placeholder="0" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Batas Penggunaan</label>
                    <input type="number" name="usage_limit" placeholder="Tak terbatas" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Maks per User</label>
                    <input type="number" name="user_limit" value="1" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Jenis Kupon</label>
                    <select name="applicable_to" onchange="toggleProductSelect(this.value)" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                        <option value="all_products">Semua Produk</option>
                        <option value="specific_product">Khusus Produk Tertentu</option>
                    </select>
                </div>
            </div>
            
            <div id="productSelect" class="hidden">
                <label class="block text-krem-muted text-sm mb-1">Pilih Produk <span class="text-red-400">*</span></label>
                <select name="product_id" id="product_id" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                    <option value="">Pilih Produk</option>
                    <?php foreach($products as $product): ?>
                        <option value="<?= $product['id']; ?>"><?= htmlspecialchars($product['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Tanggal Mulai <span class="text-red-400">*</span></label>
                    <input type="date" name="start_date" required value="<?= date('Y-m-d'); ?>" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Tanggal Berakhir <span class="text-red-400">*</span></label>
                    <input type="date" name="expired_at" required value="<?= date('Y-m-d', strtotime('+30 days')); ?>" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div>
                <label class="block text-krem-muted text-sm mb-1">Status</label>
                <select name="status" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                    <option value="expired">Kadaluarsa</option>
                </select>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeAddModal()" class="flex-1 bg-coffee-700 text-white font-semibold py-2.5 rounded-xl hover:bg-coffee-600 transition">Batal</button>
                <button type="submit" class="flex-1 bg-amber-soft text-white font-semibold py-2.5 rounded-xl hover:bg-amber-hover transition">Simpan Kupon</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT KUPON -->
<div id="editModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden items-center justify-center p-4" onclick="if(event.target===this)closeEditModal()">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="sticky top-0 bg-coffee-800 px-6 py-4 border-b border-coffee-700 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-edit text-amber-soft"></i>
                Edit Kupon
            </h3>
            <button type="button" onclick="closeEditModal()" class="text-krem-muted hover:text-red-400 transition text-2xl">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form action="" method="post" class="p-6 space-y-5" id="editForm">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token; ?>">
            <input type="hidden" name="edit_coupon" value="1">
            <input type="hidden" name="coupon_id" id="edit_coupon_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Kode Kupon <span class="text-red-400">*</span></label>
                    <input type="text" name="code" id="edit_code" required placeholder="CONTOH20" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white uppercase focus:outline-none focus:border-amber-soft transition">
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Deskripsi</label>
                    <input type="text" name="description" id="edit_description" placeholder="Deskripsi promo..." 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Jenis Diskon <span class="text-red-400">*</span></label>
                    <select name="discount_type" id="edit_discount_type" onchange="toggleEditDiscountFields()" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                        <option value="percentage">Persentase (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Nilai Diskon <span class="text-red-400">*</span></label>
                    <input type="number" name="discount_value" id="edit_discount_value" required step="0.01" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div id="editMaxDiscountField" class="hidden">
                <label class="block text-krem-muted text-sm mb-1">Maksimum Diskon (untuk persentase)</label>
                <input type="number" name="max_discount" id="edit_max_discount" step="0.01" placeholder="Maksimal diskon" 
                       class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Minimum Pembelian</label>
                    <input type="number" name="min_purchase" id="edit_min_purchase" step="0.01" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Batas Penggunaan</label>
                    <input type="number" name="usage_limit" id="edit_usage_limit" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Maks per User</label>
                    <input type="number" name="user_limit" id="edit_user_limit" 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Jenis Kupon</label>
                    <select name="applicable_to" id="edit_applicable_to" onchange="toggleEditProductSelect(this.value)" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                        <option value="all_products">Semua Produk</option>
                        <option value="specific_product">Khusus Produk Tertentu</option>
                    </select>
                </div>
            </div>
            
            <div id="editProductSelect" class="hidden">
                <label class="block text-krem-muted text-sm mb-1">Pilih Produk <span class="text-red-400">*</span></label>
                <select name="product_id" id="edit_product_id" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                    <option value="">Pilih Produk</option>
                    <?php foreach($products as $product): ?>
                        <option value="<?= $product['id']; ?>"><?= htmlspecialchars($product['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Tanggal Mulai <span class="text-red-400">*</span></label>
                    <input type="date" name="start_date" id="edit_start_date" required 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
                <div>
                    <label class="block text-krem-muted text-sm mb-1">Tanggal Berakhir <span class="text-red-400">*</span></label>
                    <input type="date" name="expired_at" id="edit_expired_at" required 
                           class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white focus:outline-none focus:border-amber-soft transition">
                </div>
            </div>
            
            <div>
                <label class="block text-krem-muted text-sm mb-1">Status</label>
                <select name="status" id="edit_status" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-3 text-white focus:outline-none focus:border-amber-soft">
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                    <option value="expired">Kadaluarsa</option>
                </select>
            </div>
            
            <div class="flex gap-3 pt-4">
                <button type="button" onclick="closeEditModal()" class="flex-1 bg-coffee-700 text-white font-semibold py-2.5 rounded-xl hover:bg-coffee-600 transition">Batal</button>
                <button type="submit" class="flex-1 bg-amber-soft text-white font-semibold py-2.5 rounded-xl hover:bg-amber-hover transition">Update Kupon</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DETAIL KUPON -->
<div id="detailModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden items-center justify-center p-4" onclick="if(event.target===this)closeDetailModal()">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-coffee-700 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-info-circle text-amber-soft"></i>
                Detail Kupon
            </h3>
            <button onclick="closeDetailModal()" class="text-krem-muted hover:text-white text-2xl">&times;</button>
        </div>
        <div class="p-6" id="detailContent">
            <div class="flex justify-center py-8">
                <div class="loading-spinner"></div>
            </div>
        </div>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('addModal').classList.remove('hidden');
        document.getElementById('addModal').classList.add('flex');
        document.body.style.overflow = 'hidden';
        toggleDiscountFields();
        toggleProductSelect('all_products');
    }
    
    function closeAddModal() {
        document.getElementById('addModal').classList.add('hidden');
        document.getElementById('addModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }
    
    async function openEditModal(couponId) {
        try {
            const response = await fetch(`ajax_get_coupon.php?id=${couponId}`);
            const result = await response.json();
            
            if (result.success) {
                const c = result.data;
                document.getElementById('edit_coupon_id').value = c.id;
                document.getElementById('edit_code').value = c.code;
                document.getElementById('edit_description').value = c.description || '';
                document.getElementById('edit_discount_type').value = c.discount_type;
                document.getElementById('edit_discount_value').value = c.discount_value;
                document.getElementById('edit_min_purchase').value = c.min_purchase;
                document.getElementById('edit_max_discount').value = c.max_discount || '';
                document.getElementById('edit_usage_limit').value = c.usage_limit || '';
                document.getElementById('edit_user_limit').value = c.user_limit || 1;
                document.getElementById('edit_start_date').value = c.start_date;
                document.getElementById('edit_expired_at').value = c.expired_at;
                document.getElementById('edit_status').value = c.status;
                document.getElementById('edit_applicable_to').value = c.applicable_to;
                
                if (c.applicable_to === 'specific_product') {
                    document.getElementById('editProductSelect').classList.remove('hidden');
                    document.getElementById('edit_product_id').value = c.product_id || '';
                } else {
                    document.getElementById('editProductSelect').classList.add('hidden');
                }
                
                if (c.discount_type === 'percentage') {
                    document.getElementById('editMaxDiscountField').classList.remove('hidden');
                } else {
                    document.getElementById('editMaxDiscountField').classList.add('hidden');
                }
                
                document.getElementById('editModal').classList.remove('hidden');
                document.getElementById('editModal').classList.add('flex');
                document.body.style.overflow = 'hidden';
            } else {
                Swal.fire('Error', 'Gagal memuat data kupon', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire('Error', 'Terjadi kesalahan saat memuat data', 'error');
        }
    }
    
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
        document.getElementById('editModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }
    
    async function viewCouponDetail(couponId) {
        document.getElementById('detailModal').classList.remove('hidden');
        document.getElementById('detailModal').classList.add('flex');
        document.body.style.overflow = 'hidden';
        
        try {
            const response = await fetch(`ajax_get_coupon.php?id=${couponId}`);
            const result = await response.json();
            
            if (result.success) {
                const c = result.data;
                const today = new Date();
                const expiryDate = new Date(c.expired_at);
                const startDate = new Date(c.start_date);
                const isExpired = expiryDate < today;
                const isScheduled = startDate > today;
                
                let statusBadge = '';
                if (c.status === 'inactive') {
                    statusBadge = '<span class="badge-inline px-2 py-1 rounded-full text-xs font-medium bg-coffee-600 text-krem-muted"><i class="fas fa-ban mr-1"></i> Nonaktif</span>';
                } else if (isExpired || c.status === 'expired') {
                    statusBadge = '<span class="badge-inline px-2 py-1 rounded-full text-xs font-medium bg-red-500/20 text-red-400"><i class="fas fa-calendar-times mr-1"></i> Kadaluarsa</span>';
                } else if (isScheduled) {
                    statusBadge = '<span class="badge-inline px-2 py-1 rounded-full text-xs font-medium bg-blue-500/20 text-blue-400"><i class="fas fa-clock mr-1"></i> Terjadwal</span>';
                } else {
                    statusBadge = '<span class="badge-inline px-2 py-1 rounded-full text-xs font-medium bg-green-500/20 text-green-400"><i class="fas fa-check-circle mr-1"></i> Aktif</span>';
                }
                
                document.getElementById('detailContent').innerHTML = `
                    <div class="text-center border-b border-coffee-700 pb-4 mb-4">
                        <div class="w-16 h-16 bg-amber-soft/10 rounded-2xl flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-ticket-alt text-3xl text-amber-soft"></i>
                        </div>
                        <p class="text-amber-soft font-mono font-bold text-lg">${escapeHtml(c.code)}</p>
                        <div class="mt-2">${statusBadge}</div>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-krem-muted">ID</span>
                            <span class="text-white font-mono text-xs">${c.id}</span>
                        </div>
                        ${c.description ? `
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Deskripsi</span>
                            <span class="text-white text-sm text-right max-w-[60%]">${escapeHtml(c.description)}</span>
                        </div>
                        ` : ''}
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Jenis Diskon</span>
                            <span class="text-white">${c.discount_type === 'percentage' ? 'Persentase (%)' : 'Nominal (Rp)'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Nilai Diskon</span>
                            <span class="text-amber-soft font-bold">
                                ${c.discount_type === 'percentage' ? c.discount_value + '%' : 'Rp ' + parseInt(c.discount_value).toLocaleString('id-ID')}
                                ${c.max_discount ? '<span class="text-krem-muted text-xs"> (max Rp ' + parseInt(c.max_discount).toLocaleString('id-ID') + ')</span>' : ''}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Minimum Pembelian</span>
                            <span class="text-white">${c.min_purchase > 0 ? 'Rp ' + parseInt(c.min_purchase).toLocaleString('id-ID') : 'Tanpa minimal'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Penggunaan</span>
                            <span class="text-white">${parseInt(c.used_count).toLocaleString('id-ID')} / ${c.usage_limit ? parseInt(c.usage_limit).toLocaleString('id-ID') : '∞'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Maks per User</span>
                            <span class="text-white">${c.user_limit || 1} kali</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Jenis Kupon</span>
                            <span class="text-white">${c.applicable_to === 'specific_product' ? 'Khusus Produk' : 'Semua Produk'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Periode Berlaku</span>
                            <span class="text-white text-right">${formatDate(c.start_date)} - ${formatDate(c.expired_at)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-krem-muted">Dibuat Pada</span>
                            <span class="text-white">${formatDate(c.created_at, true)}</span>
                        </div>
                    </div>
                    
                    <div class="flex gap-3 pt-4 mt-4 border-t border-coffee-700">
                        <button onclick="closeDetailModal(); openEditModal('${c.id}')" 
                                class="flex-1 bg-amber-soft text-white font-semibold py-2 rounded-xl hover:bg-amber-hover transition">
                            <i class="fas fa-edit mr-1"></i> Edit
                        </button>
                        <button onclick="closeDetailModal()" 
                                class="flex-1 bg-coffee-700 text-white font-semibold py-2 rounded-xl hover:bg-coffee-600 transition">
                            Tutup
                        </button>
                    </div>
                `;
            } else {
                document.getElementById('detailContent').innerHTML = `
                    <div class="text-center py-8">
                        <i class="fas fa-exclamation-triangle text-4xl text-red-400 mb-3"></i>
                        <p class="text-krem-muted">Gagal memuat detail kupon</p>
                        <button onclick="closeDetailModal()" class="mt-4 bg-amber-soft text-white px-4 py-2 rounded-lg">Tutup</button>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error:', error);
            document.getElementById('detailContent').innerHTML = `
                <div class="text-center py-8">
                    <i class="fas fa-exclamation-triangle text-4xl text-red-400 mb-3"></i>
                    <p class="text-krem-muted">Terjadi kesalahan</p>
                    <button onclick="closeDetailModal()" class="mt-4 bg-amber-soft text-white px-4 py-2 rounded-lg">Tutup</button>
                </div>
            `;
        }
    }
    
    function closeDetailModal() {
        document.getElementById('detailModal').classList.add('hidden');
        document.getElementById('detailModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }
    
    function deleteCoupon(couponId, couponCode) {
        Swal.fire({
            title: 'Hapus Kupon?',
            html: `Apakah Anda yakin ingin menghapus kupon <strong>${escapeHtml(couponCode)}</strong>?<br><span class="text-sm text-krem-muted">Data yang dihapus tidak dapat dikembalikan.</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d48c46',
            cancelButtonColor: '#4a362e',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            background: '#17110e',
            color: '#f4ede4'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Menghapus...',
                    text: 'Mohon tunggu',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });
                
                fetch(`admin_coupons.php?delete=${couponId}&csrf_token=<?= $csrf_token; ?>`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message,
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000,
                            background: '#17110e',
                            color: '#f4ede4'
                        }).then(() => { window.location.reload(); });
                    } else {
                        Swal.fire('Gagal!', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error!', 'Terjadi kesalahan saat menghapus', 'error');
                });
            }
        });
    }
    
    function toggleDiscountFields() {
        const discountType = document.getElementById('discount_type').value;
        const maxField = document.getElementById('maxDiscountField');
        if (discountType === 'percentage') {
            maxField.classList.remove('hidden');
        } else {
            maxField.classList.add('hidden');
        }
    }
    
    function toggleEditDiscountFields() {
        const discountType = document.getElementById('edit_discount_type').value;
        const maxField = document.getElementById('editMaxDiscountField');
        if (discountType === 'percentage') {
            maxField.classList.remove('hidden');
        } else {
            maxField.classList.add('hidden');
        }
    }
    
    function toggleProductSelect(value) {
        const productSelect = document.getElementById('productSelect');
        const productInput = document.getElementById('product_id');
        if (value === 'specific_product') {
            productSelect.classList.remove('hidden');
            productInput.required = true;
        } else {
            productSelect.classList.add('hidden');
            productInput.required = false;
        }
    }
    
    function toggleEditProductSelect(value) {
        const productSelect = document.getElementById('editProductSelect');
        const productInput = document.getElementById('edit_product_id');
        if (value === 'specific_product') {
            productSelect.classList.remove('hidden');
            productInput.required = true;
        } else {
            productSelect.classList.add('hidden');
            productInput.required = false;
        }
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
    
    function formatDate(dateString, includeTime = false) {
        if (!dateString) return '-';
        const date = new Date(dateString);
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        if (includeTime) {
            const hours = date.getHours().toString().padStart(2, '0');
            const minutes = date.getMinutes().toString().padStart(2, '0');
            return `${day}/${month}/${year} ${hours}:${minutes}`;
        }
        return `${day}/${month}/${year}`;
    }
</script>

<?php include '../component/alert.php'; ?>
</body>
</html>