<?php
// ============================================
// NOTIFICATIONS PAGE - COFFEE CORNER
// Halaman manajemen notifikasi admin
// ============================================

include '../component/conect.php';

// Cek login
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
// PROSES AKSI NOTIFIKASI
// ============================================

// Tandai sebagai dibaca
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $notif_id = $_GET['id'];
    $update = $conn->prepare("UPDATE `notifications` SET is_read = 1 WHERE id = ? AND user_id = ?");
    $update->execute([$notif_id, $seller_id]);
    header('location: notifications.php');
    exit();
}

// Tandai semua sebagai dibaca
if (isset($_GET['mark_all_read'])) {
    $update = $conn->prepare("UPDATE `notifications` SET is_read = 1 WHERE user_id = ?");
    $update->execute([$seller_id]);
    header('location: notifications.php');
    exit();
}

// Hapus notifikasi
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $notif_id = $_GET['id'];
    $delete = $conn->prepare("DELETE FROM `notifications` WHERE id = ? AND user_id = ?");
    $delete->execute([$notif_id, $seller_id]);
    header('location: notifications.php');
    exit();
}

// Hapus banyak notifikasi
if (isset($_POST['delete_selected']) && isset($_POST['selected_ids'])) {
    $selected_ids = $_POST['selected_ids'];
    if (is_array($selected_ids) && count($selected_ids) > 0) {
        $placeholders = implode(',', array_fill(0, count($selected_ids), '?'));
        $delete = $conn->prepare("DELETE FROM `notifications` WHERE id IN ($placeholders) AND user_id = ?");
        $params = array_merge($selected_ids, [$seller_id]);
        $delete->execute($params);
    }
    header('location: notifications.php');
    exit();
}

// ============================================
// FILTER DAN PENCARIAN
// ============================================
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$type_filter = isset($_GET['type']) ? trim($_GET['type']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$priority_filter = isset($_GET['priority']) ? trim($_GET['priority']) : '';
$date_filter = isset($_GET['date']) ? trim($_GET['date']) : '';

$query = "SELECT * FROM `notifications` WHERE user_id = ?";
$params = [$seller_id];

if (!empty($search)) {
    $query .= " AND (title LIKE ? OR message LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($type_filter)) {
    $query .= " AND type = ?";
    $params[] = $type_filter;
}

if (!empty($status_filter) && $status_filter == 'read') {
    $query .= " AND is_read = 1";
} elseif (!empty($status_filter) && $status_filter == 'unread') {
    $query .= " AND is_read = 0";
}

if (!empty($priority_filter)) {
    $query .= " AND priority = ?";
    $params[] = $priority_filter;
}

if (!empty($date_filter)) {
    $query .= " AND DATE(created_at) = ?";
    $params[] = $date_filter;
}

$query .= " ORDER BY created_at DESC, priority DESC";

$select_notifications = $conn->prepare($query);
$select_notifications->execute($params);
$notifications = $select_notifications->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// STATISTIK
// ============================================

// Total notifikasi
$total = $conn->prepare("SELECT COUNT(*) FROM `notifications` WHERE user_id = ?");
$total->execute([$seller_id]);
$total_notifications = $total->fetchColumn();

// Belum dibaca
$unread = $conn->prepare("SELECT COUNT(*) FROM `notifications` WHERE user_id = ? AND is_read = 0");
$unread->execute([$seller_id]);
$unread_notifications = $unread->fetchColumn();

// Notifikasi hari ini
$today = $conn->prepare("SELECT COUNT(*) FROM `notifications` WHERE user_id = ? AND DATE(created_at) = CURDATE()");
$today->execute([$seller_id]);
$today_notifications = $today->fetchColumn();

// Notifikasi penting (important + urgent)
$important = $conn->prepare("SELECT COUNT(*) FROM `notifications` WHERE user_id = ? AND priority IN ('important', 'urgent') AND is_read = 0");
$important->execute([$seller_id]);
$important_notifications = $important->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi | Coffee Corner Admin</title>
    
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
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #0c0807; }
        ::-webkit-scrollbar-thumb { background: #2a1f1a; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #d48c46; }
        
        .notification-item {
            transition: all 0.2s ease;
        }
        .notification-item:hover {
            background: rgba(255, 255, 255, 0.03);
        }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="flex min-h-screen">
    
    <!-- SIDEBAR -->
    <?php include '../component/admin_header.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="flex-1 lg:ml-72 overflow-y-auto">
        
        <!-- Top Navbar -->
        <header class="bg-coffee-800/80 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-white">Notifikasi</h2>
                    <p class="text-xs text-krem-muted">Kelola semua notifikasi sistem Anda</p>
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

        <!-- Main Content -->
        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <!-- Statistik Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-bell text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $total_notifications ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-2">Total Notifikasi</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-yellow-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-envelope text-xl text-yellow-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $unread_notifications ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-2">Belum Dibaca</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-green-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-calendar-day text-xl text-green-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $today_notifications ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-2">Notifikasi Hari Ini</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-red-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-xl text-red-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $important_notifications ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-2">Notifikasi Penting</p>
                </div>
            </div>
            
            <!-- Filter Bar -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5 mb-6">
                <form action="" method="get" class="flex flex-wrap gap-3 items-end">
                    <div class="flex-1 min-w-[180px]">
                        <label class="block text-krem-muted text-xs mb-1">Cari</label>
                        <input type="text" name="search" placeholder="Cari judul atau isi..." 
                               value="<?= htmlspecialchars($search); ?>"
                               class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft transition-colors">
                    </div>
                    
                    <div class="w-36">
                        <label class="block text-krem-muted text-xs mb-1">Kategori</label>
                        <select name="type" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua</option>
                            <option value="new_order" <?= $type_filter == 'new_order' ? 'selected' : ''; ?>>Pesanan Baru</option>
                            <option value="payment_success" <?= $type_filter == 'payment_success' ? 'selected' : ''; ?>>Pembayaran Berhasil</option>
                            <option value="payment_failed" <?= $type_filter == 'payment_failed' ? 'selected' : ''; ?>>Pembayaran Gagal</option>
                            <option value="low_stock" <?= $type_filter == 'low_stock' ? 'selected' : ''; ?>>Stok Menipis</option>
                            <option value="out_of_stock" <?= $type_filter == 'out_of_stock' ? 'selected' : ''; ?>>Stok Habis</option>
                            <option value="new_user" <?= $type_filter == 'new_user' ? 'selected' : ''; ?>>Pelanggan Baru</option>
                            <option value="new_review" <?= $type_filter == 'new_review' ? 'selected' : ''; ?>>Review Baru</option>
                            <option value="new_message" <?= $type_filter == 'new_message' ? 'selected' : ''; ?>>Pesan Kontak</option>
                        </select>
                    </div>
                    
                    <div class="w-32">
                        <label class="block text-krem-muted text-xs mb-1">Status</label>
                        <select name="status" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua</option>
                            <option value="unread" <?= $status_filter == 'unread' ? 'selected' : ''; ?>>Belum Dibaca</option>
                            <option value="read" <?= $status_filter == 'read' ? 'selected' : ''; ?>>Sudah Dibaca</option>
                        </select>
                    </div>
                    
                    <div class="w-32">
                        <label class="block text-krem-muted text-xs mb-1">Prioritas</label>
                        <select name="priority" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 px-3 text-white focus:outline-none focus:border-amber-soft">
                            <option value="">Semua</option>
                            <option value="normal" <?= $priority_filter == 'normal' ? 'selected' : ''; ?>>Normal</option>
                            <option value="important" <?= $priority_filter == 'important' ? 'selected' : ''; ?>>Penting</option>
                            <option value="urgent" <?= $priority_filter == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>
                    
                    <div class="w-36">
                        <label class="block text-krem-muted text-xs mb-1">Tanggal</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($date_filter); ?>"
                               class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 px-3 text-white focus:outline-none focus:border-amber-soft">
                    </div>
                    
                    <div class="flex gap-2">
                        <button type="submit" class="bg-amber-soft text-coffee-900 font-semibold px-4 py-2 rounded-xl hover:bg-amber-hover transition">
                            <i class="fas fa-search mr-2"></i> Filter
                        </button>
                        <a href="notifications.php" class="bg-coffee-700 text-white font-semibold px-4 py-2 rounded-xl hover:bg-coffee-600 transition">
                            <i class="fas fa-sync-alt mr-2"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
                <div class="flex gap-2">
                    <button onclick="markAllRead()" class="bg-green-600/20 text-green-400 font-semibold px-4 py-2 rounded-xl hover:bg-green-600/30 transition text-sm">
                        <i class="fas fa-check-double mr-2"></i> Tandai Semua Dibaca
                    </button>
                    <button onclick="confirmDeleteSelected()" class="bg-red-600/20 text-red-400 font-semibold px-4 py-2 rounded-xl hover:bg-red-600/30 transition text-sm">
                        <i class="fas fa-trash mr-2"></i> Hapus yang Dipilih
                    </button>
                </div>
            </div>
            
            <!-- Notifications List -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                <form id="notificationsForm" method="post">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-coffee-700/50 border-b border-coffee-700">
                                <tr class="text-left text-xs text-krem-muted uppercase tracking-wider">
                                    <th class="px-4 py-4 w-10">
                                        <input type="checkbox" id="selectAll" onclick="toggleSelectAll()" class="w-4 h-4 rounded bg-coffee-900 border-coffee-600">
                                    </th>
                                    <th class="px-4 py-4 font-medium">Notifikasi</th>
                                    <th class="px-4 py-4 font-medium">Kategori</th>
                                    <th class="px-4 py-4 font-medium">Prioritas</th>
                                    <th class="px-4 py-4 font-medium">Tanggal</th>
                                    <th class="px-4 py-4 font-medium">Status</th>
                                    <th class="px-4 py-4 font-medium">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-coffee-700">
                                <?php if (count($notifications) > 0): ?>
                                    <?php foreach($notifications as $notif):
                                        $icon_class = '';
                                        $color_class = '';
                                        $badge_class = '';
                                        
                                        switch($notif['type']) {
                                            case 'new_order':
                                                $icon_class = 'fa-shopping-cart';
                                                $color_class = 'text-green-400';
                                                $badge_class = 'bg-green-500/20 text-green-400';
                                                break;
                                            case 'payment_success':
                                                $icon_class = 'fa-check-circle';
                                                $color_class = 'text-green-400';
                                                $badge_class = 'bg-green-500/20 text-green-400';
                                                break;
                                            case 'payment_failed':
                                                $icon_class = 'fa-times-circle';
                                                $color_class = 'text-red-400';
                                                $badge_class = 'bg-red-500/20 text-red-400';
                                                break;
                                            case 'low_stock':
                                                $icon_class = 'fa-exclamation-triangle';
                                                $color_class = 'text-yellow-400';
                                                $badge_class = 'bg-yellow-500/20 text-yellow-400';
                                                break;
                                            case 'out_of_stock':
                                                $icon_class = 'fa-ban';
                                                $color_class = 'text-red-400';
                                                $badge_class = 'bg-red-500/20 text-red-400';
                                                break;
                                            case 'new_user':
                                                $icon_class = 'fa-user-plus';
                                                $color_class = 'text-blue-400';
                                                $badge_class = 'bg-blue-500/20 text-blue-400';
                                                break;
                                            case 'new_review':
                                                $icon_class = 'fa-star';
                                                $color_class = 'text-purple-400';
                                                $badge_class = 'bg-purple-500/20 text-purple-400';
                                                break;
                                            case 'new_message':
                                                $icon_class = 'fa-envelope';
                                                $color_class = 'text-amber-400';
                                                $badge_class = 'bg-amber-500/20 text-amber-400';
                                                break;
                                            default:
                                                $icon_class = 'fa-bell';
                                                $color_class = 'text-krem-muted';
                                                $badge_class = 'bg-coffee-700 text-krem-muted';
                                        }
                                        
                                        $priority_color = '';
                                        $priority_text = '';
                                        switch($notif['priority']) {
                                            case 'urgent':
                                                $priority_color = 'bg-red-500/20 text-red-400';
                                                $priority_text = 'Urgent';
                                                break;
                                            case 'important':
                                                $priority_color = 'bg-amber-500/20 text-amber-400';
                                                $priority_text = 'Penting';
                                                break;
                                            default:
                                                $priority_color = 'bg-coffee-700 text-krem-muted';
                                                $priority_text = 'Normal';
                                        }
                                    ?>
                                    <tr class="notification-item <?= $notif['is_read'] ? 'opacity-60' : ''; ?>">
                                        <td class="px-4 py-4">
                                            <input type="checkbox" name="selected_ids[]" value="<?= $notif['id']; ?>" class="notification-checkbox w-4 h-4 rounded bg-coffee-900 border-coffee-600">
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-coffee-700 flex items-center justify-center">
                                                    <i class="fas <?= $icon_class; ?> <?= $color_class; ?> text-lg"></i>
                                                </div>
                                                <div>
                                                    <p class="text-white font-medium text-sm"><?= htmlspecialchars($notif['title']); ?></p>
                                                    <p class="text-krem-muted text-xs mt-1 max-w-md"><?= htmlspecialchars(substr($notif['message'], 0, 80)); ?>...</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium <?= $badge_class; ?>">
                                                <?php
                                                    $type_labels = [
                                                        'new_order' => 'Pesanan Baru',
                                                        'payment_success' => 'Pembayaran Berhasil',
                                                        'payment_failed' => 'Pembayaran Gagal',
                                                        'low_stock' => 'Stok Menipis',
                                                        'out_of_stock' => 'Stok Habis',
                                                        'new_user' => 'Pelanggan Baru',
                                                        'new_review' => 'Review Baru',
                                                        'new_message' => 'Pesan Kontak',
                                                    ];
                                                    echo $type_labels[$notif['type']] ?? ucfirst($notif['type']);
                                                ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium <?= $priority_color; ?>">
                                                <?= $priority_text; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-4">
                                            <p class="text-krem-muted text-xs"><?= date('d/m/Y H:i', strtotime($notif['created_at'])); ?></p>
                                        </td>
                                        <td class="px-4 py-4">
                                            <?php if (!$notif['is_read']): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-yellow-500/20 text-yellow-400">
                                                    <i class="fas fa-circle text-[6px]"></i>
                                                    Belum Dibaca
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium bg-coffee-700 text-krem-muted">
                                                    <i class="fas fa-check-circle text-xs"></i>
                                                    Sudah Dibaca
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="flex gap-2">
                                                <button onclick="showDetail('<?= $notif['id']; ?>', '<?= addslashes($notif['title']); ?>', '<?= addslashes($notif['message']); ?>', '<?= $notif['created_at']; ?>')" 
                                                        class="text-blue-400 hover:text-blue-300 transition text-sm">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if (!$notif['is_read']): ?>
                                                <a href="?mark_read=1&id=<?= $notif['id']; ?>" class="text-green-400 hover:text-green-300 transition text-sm" title="Tandai Dibaca">
                                                    <i class="fas fa-check-double"></i>
                                                </a>
                                                <?php endif; ?>
                                                <a href="?delete=1&id=<?= $notif['id']; ?>" onclick="return confirm('Yakin ingin menghapus notifikasi ini?')" class="text-red-400 hover:text-red-300 transition text-sm">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-12 text-center">
                                            <i class="fas fa-bell-slash text-5xl text-coffee-600 mb-3"></i>
                                            <p class="text-krem-muted">Tidak ada notifikasi</p>
                                            <p class="text-krem-muted text-sm mt-1">Belum ada notifikasi yang masuk</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
            
            <!-- Pagination (placeholder) -->
            <?php if (count($notifications) > 0): ?>
            <div class="flex justify-center mt-6">
                <div class="flex gap-2">
                    <button class="px-3 py-1 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">Previous</button>
                    <button class="px-3 py-1 bg-amber-soft text-coffee-900 rounded-lg text-sm font-semibold">1</button>
                    <button class="px-3 py-1 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">2</button>
                    <button class="px-3 py-1 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">3</button>
                    <button class="px-3 py-1 bg-coffee-700 rounded-lg text-krem-muted text-sm hover:bg-coffee-600 transition">Next</button>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </main>
</div>

<!-- Modal Detail Notifikasi -->
<div id="notificationModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl max-w-lg w-full">
        <div class="border-b border-coffee-700 px-6 py-4 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-bell text-amber-soft"></i>
                Detail Notifikasi
            </h3>
            <button onclick="closeModal()" class="text-krem-muted hover:text-white text-2xl">&times;</button>
        </div>
        <div class="p-6 space-y-4" id="modalContent">
            <!-- Content akan diisi via JavaScript -->
        </div>
        <div class="border-t border-coffee-700 px-6 py-4 flex justify-end gap-3">
            <button onclick="closeModal()" class="px-4 py-2 bg-coffee-700 text-white rounded-xl hover:bg-coffee-600 transition">Tutup</button>
            <button id="modalMarkReadBtn" class="px-4 py-2 bg-amber-soft text-coffee-900 rounded-xl hover:bg-amber-hover transition">Tandai Dibaca</button>
        </div>
    </div>
</div>

<script>
    // Select All Checkbox
    function toggleSelectAll() {
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.notification-checkbox');
        checkboxes.forEach(cb => cb.checked = selectAll.checked);
    }
    
    // Confirm Delete Selected
    function confirmDeleteSelected() {
        const checked = document.querySelectorAll('.notification-checkbox:checked');
        if (checked.length === 0) {
            alert('Pilih notifikasi yang akan dihapus!');
            return;
        }
        if (confirm(`Hapus ${checked.length} notifikasi yang dipilih?`)) {
            document.getElementById('notificationsForm').submit();
        }
    }
    
    // Mark All Read
    function markAllRead() {
        if (confirm('Tandai semua notifikasi sebagai sudah dibaca?')) {
            window.location.href = '?mark_all_read=1';
        }
    }
    
    // Show Modal Detail
    let currentNotifId = null;
    
    function showDetail(id, title, message, date) {
        currentNotifId = id;
        const modalContent = document.getElementById('modalContent');
        modalContent.innerHTML = `
            <div class="space-y-3">
                <div class="flex items-center gap-2">
                    <i class="fas fa-tag text-amber-soft text-sm"></i>
                    <span class="text-krem-muted text-xs">ID: ${id}</span>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-lg">${title}</h4>
                </div>
                <div class="bg-coffee-900 rounded-xl p-4">
                    <p class="text-krem-muted text-sm leading-relaxed">${message}</p>
                </div>
                <div class="flex items-center gap-2 text-krem-muted text-xs">
                    <i class="fas fa-calendar"></i>
                    <span>${date}</span>
                </div>
            </div>
        `;
        document.getElementById('notificationModal').classList.remove('hidden');
        document.getElementById('notificationModal').classList.add('flex');
        document.body.style.overflow = 'hidden';
        
        // Set mark read button
        const markReadBtn = document.getElementById('modalMarkReadBtn');
        markReadBtn.onclick = function() {
            window.location.href = `?mark_read=1&id=${id}`;
        };
    }
    
    function closeModal() {
        document.getElementById('notificationModal').classList.add('hidden');
        document.getElementById('notificationModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('notificationModal');
        if (event.target === modal) {
            closeModal();
        }
    }
</script>

<?php include '../component/alert.php'; ?>
</body>
</html>