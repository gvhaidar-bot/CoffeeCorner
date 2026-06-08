<?php
// ============================================
// COURIER DASHBOARD - COFFEE CORNER
// Halaman dashboard untuk kurir
// ============================================

session_start();
include '../component/conect.php';

// Cek login kurir
if (!isset($_COOKIE['courier_id'])) {
    header('Location: login.php');
    exit();
}

$courier_id = $_COOKIE['courier_id'];

// Ambil data kurir
$get_courier = $conn->prepare("SELECT * FROM `couriers` WHERE id = ?");
$get_courier->execute([$courier_id]);
$courier = $get_courier->fetch(PDO::FETCH_ASSOC);

if (!$courier) {
    setcookie('courier_id', '', time() - 3600, '/');
    header('Location: login.php');
    exit();
}

// Update last active
$update_active = $conn->prepare("UPDATE `couriers` SET last_active_at = NOW() WHERE id = ?");
$update_active->execute([$courier_id]);

// ============================================
// PROSES UPDATE STATUS RESPON NOTIFIKASI
// ============================================
if (isset($_POST['update_response']) && isset($_POST['message_id'])) {
    $message_id = $_POST['message_id'];
    $status = $_POST['status'];
    
    $update = $conn->prepare("UPDATE `courier_messages` SET status = ? WHERE id = ? AND courier_id = ?");
    $update->execute([$status, $message_id, $courier_id]);
    
    header('Location: courier_dashboard.php?updated=1');
    exit();
}

// ============================================
// AMBIL NOTIFIKASI UNTUK KURIR
// ============================================
$get_notifications = $conn->prepare("
    SELECT cm.*, 
           o.name as customer_name,
           o.address as customer_address,
           o.number as customer_phone,
           o.product_id,
           p.name as product_name,
           o.qty as product_qty,
           o.price as product_price
    FROM courier_messages cm
    LEFT JOIN orders o ON cm.order_id = o.id
    LEFT JOIN products p ON o.product_id = p.id
    WHERE cm.courier_id = ? 
    AND cm.status != 'completed'
    ORDER BY cm.created_at DESC
");
$get_notifications->execute([$courier_id]);
$notifications = $get_notifications->fetchAll(PDO::FETCH_ASSOC);

// Notifikasi belum dibaca
$unread_count = $conn->prepare("SELECT COUNT(*) FROM courier_messages WHERE courier_id = ? AND is_read = 0");
$unread_count->execute([$courier_id]);
$unread_count = $unread_count->fetchColumn();

// Riwayat notifikasi selesai
$get_history = $conn->prepare("
    SELECT cm.*, o.name as customer_name, p.name as product_name
    FROM courier_messages cm
    LEFT JOIN orders o ON cm.order_id = o.id
    LEFT JOIN products p ON o.product_id = p.id
    WHERE cm.courier_id = ? AND cm.status = 'completed'
    ORDER BY cm.created_at DESC
    LIMIT 20
");
$get_history->execute([$courier_id]);
$history = $get_history->fetchAll(PDO::FETCH_ASSOC);

// Statistik
$total_notifications = count($notifications);
$pending_count = $conn->prepare("SELECT COUNT(*) FROM courier_messages WHERE courier_id = ? AND status = 'pending'");
$pending_count->execute([$courier_id]);
$pending_count = $pending_count->fetchColumn();

$completed_count = $conn->prepare("SELECT COUNT(*) FROM courier_messages WHERE courier_id = ? AND status = 'completed'");
$completed_count->execute([$courier_id]);
$completed_count = $completed_count->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kurir | Coffee Corner</title>
    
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
                        amber: { soft: '#d48c46', hover: '#e69c55' },
                        emerald: { 500: '#10b981', 600: '#059669' }
                    }
                }
            }
        }
    </script>
    <style>
        .notification-card {
            transition: all 0.3s ease;
        }
        .notification-card:hover {
            transform: translateY(-2px);
        }
        .badge-pending {
            animation: pulse 1.5s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="min-h-screen">
    
    <!-- Header -->
    <header class="bg-coffee-800/90 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-amber-soft to-emerald-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-truck-fast text-white text-xl"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-white">Coffee Corner Kurir</h1>
                    <p class="text-xs text-krem-muted">Dashboard Pengiriman</p>
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <div class="relative">
                    <i class="fas fa-bell text-amber-soft text-xl"></i>
                    <?php if ($unread_count > 0): ?>
                    <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 rounded-full text-[10px] text-white flex items-center justify-center"><?= $unread_count ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center gap-3 cursor-pointer hover:bg-coffee-700 rounded-xl px-3 py-2 transition" onclick="toggleProfileMenu()">
                    <div class="w-8 h-8 bg-gradient-to-br from-amber-soft to-emerald-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-white text-sm"></i>
                    </div>
                    <div class="hidden sm:block">
                        <p class="text-sm font-semibold text-white"><?= htmlspecialchars($courier['name']); ?></p>
                        <p class="text-xs text-krem-muted">Kurir</p>
                    </div>
                    <i class="fas fa-chevron-down text-krem-muted text-xs"></i>
                </div>
            </div>
        </div>
        
        <!-- Profile Dropdown Menu -->
        <div id="profileMenu" class="hidden absolute right-4 mt-2 w-48 bg-coffee-800 border border-coffee-700 rounded-xl shadow-lg z-30">
            <a href="profile.php" class="flex items-center gap-3 px-4 py-3 hover:bg-coffee-700 transition text-krem-muted">
                <i class="fas fa-user-circle w-5"></i> Profil Saya
            </a>
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 hover:bg-coffee-700 transition text-red-400 border-t border-coffee-700">
                <i class="fas fa-sign-out-alt w-5"></i> Logout
            </a>
        </div>
    </header>
    
    <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
        
        <!-- Welcome Banner -->
        <div class="bg-gradient-to-r from-coffee-800 to-coffee-900 border border-coffee-700 rounded-2xl p-6 mb-8 relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center gap-2 mb-2">
                    <i class="fas fa-waveform text-amber-soft"></i>
                    <span class="text-amber-soft text-xs font-semibold">ONLINE</span>
                </div>
                <h2 class="text-2xl font-bold text-white">Halo, <?= htmlspecialchars($courier['name']); ?>! 👋</h2>
                <p class="text-krem-muted text-sm mt-1">Selamat datang di dashboard kurir. Semua pesanan akan muncul di sini.</p>
            </div>
            <div class="absolute -right-10 -bottom-10 opacity-10">
                <i class="fas fa-truck-fast text-9xl text-white"></i>
            </div>
        </div>
        
        <!-- Statistik Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-8">
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-bell text-xl text-amber-soft"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $total_notifications ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3">Notifikasi Masuk</p>
            </div>
            
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-yellow-500/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-clock text-xl text-yellow-400"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $pending_count ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3">Menunggu Respon</p>
            </div>
            
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div class="w-12 h-12 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                        <i class="fas fa-check-circle text-xl text-emerald-400"></i>
                    </div>
                    <span class="text-3xl font-bold text-white"><?= $completed_count ?></span>
                </div>
                <p class="text-krem-muted text-sm mt-3">Pengiriman Selesai</p>
            </div>
        </div>
        
        <!-- Notifikasi Aktif -->
        <div class="mb-8">
            <h3 class="text-white font-semibold text-lg mb-4 flex items-center gap-2">
                <i class="fas fa-bell text-amber-soft"></i>
                Notifikasi Pengiriman
                <?php if ($pending_count > 0): ?>
                <span class="text-xs bg-red-500 text-white px-2 py-0.5 rounded-full"><?= $pending_count ?> baru</span>
                <?php endif; ?>
            </h3>
            
            <?php if (count($notifications) > 0): ?>
            <div class="space-y-4">
                <?php foreach($notifications as $notif): 
                    $status_color = '';
                    $status_text = '';
                    switch($notif['status']) {
                        case 'accepted': $status_color = 'bg-green-500/20 text-green-400'; $status_text = 'Diterima'; break;
                        case 'rejected': $status_color = 'bg-red-500/20 text-red-400'; $status_text = 'Ditolak'; break;
                        case 'completed': $status_color = 'bg-blue-500/20 text-blue-400'; $status_text = 'Selesai'; break;
                        default: $status_color = 'bg-yellow-500/20 text-yellow-400'; $status_text = 'Menunggu';
                    }
                ?>
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden notification-card">
                    <div class="p-5">
                        <div class="flex flex-wrap justify-between items-start gap-3 mb-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-truck text-amber-soft"></i>
                                    <span class="text-white font-semibold"><?= htmlspecialchars($notif['title']); ?></span>
                                </div>
                                <p class="text-krem-muted text-xs mt-1">
                                    <i class="fas fa-clock mr-1"></i> <?= date('d/m/Y H:i', strtotime($notif['created_at'])); ?>
                                </p>
                            </div>
                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium <?= $status_color; ?> badge-pending">
                                <?= $status_text; ?>
                            </span>
                        </div>
                        
                        <div class="bg-coffee-900 rounded-xl p-3 mb-3">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">
                                <div><span class="text-krem-muted">Customer:</span> <span class="text-white"><?= htmlspecialchars($notif['customer_name']); ?></span></div>
                                <div><span class="text-krem-muted">Telepon:</span> <span class="text-white"><?= htmlspecialchars($notif['customer_phone']); ?></span></div>
                                <div class="md:col-span-2"><span class="text-krem-muted">Alamat:</span> <span class="text-white"><?= htmlspecialchars($notif['customer_address']); ?></span></div>
                                <div><span class="text-krem-muted">Produk:</span> <span class="text-white"><?= htmlspecialchars($notif['product_name']); ?></span></div>
                                <div><span class="text-krem-muted">Jumlah:</span> <span class="text-white"><?= $notif['product_qty']; ?> item</span></div>
                            </div>
                        </div>
                        
                        <p class="text-krem-muted text-sm mb-4 whitespace-pre-wrap"><?= nl2br(htmlspecialchars($notif['message'])); ?></p>
                        
                        <?php if ($notif['status'] == 'pending'): ?>
                        <div class="flex gap-3">
                            <form action="" method="post" class="flex-1">
                                <input type="hidden" name="message_id" value="<?= $notif['id']; ?>">
                                <input type="hidden" name="status" value="accepted">
                                <button type="submit" name="update_response" 
                                        class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold py-2 rounded-xl transition">
                                    <i class="fas fa-check-circle mr-1"></i> Terima & Proses
                                </button>
                            </form>
                            <form action="" method="post" class="flex-1">
                                <input type="hidden" name="message_id" value="<?= $notif['id']; ?>">
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" name="update_response" 
                                        class="w-full bg-red-600 hover:bg-red-500 text-white font-semibold py-2 rounded-xl transition">
                                    <i class="fas fa-times-circle mr-1"></i> Tolak
                                </button>
                            </form>
                        </div>
                        <?php elseif ($notif['status'] == 'accepted'): ?>
                        <div class="flex gap-3">
                            <form action="" method="post" class="flex-1">
                                <input type="hidden" name="message_id" value="<?= $notif['id']; ?>">
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" name="update_response" 
                                        class="w-full bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 rounded-xl transition">
                                    <i class="fas fa-check-double mr-1"></i> Tandai Selesai
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-8 text-center">
                <i class="fas fa-inbox text-5xl text-coffee-600 mb-3"></i>
                <p class="text-krem-muted">Tidak ada notifikasi</p>
                <p class="text-krem-muted text-sm mt-1">Semua pesanan sudah diproses</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Riwayat Pengiriman -->
        <?php if (count($history) > 0): ?>
        <div>
            <h3 class="text-white font-semibold text-lg mb-4 flex items-center gap-2">
                <i class="fas fa-history text-amber-soft"></i>
                Riwayat Pengiriman
            </h3>
            
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-coffee-700/30">
                            <tr class="text-left text-xs text-krem-muted uppercase tracking-wider">
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Pesanan</th>
                                <th class="px-4 py-3">Customer</th>
                                <th class="px-4 py-3">Produk</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-coffee-700">
                            <?php foreach($history as $item): ?>
                            <tr class="hover:bg-coffee-700/30 transition">
                                <td class="px-4 py-3">
                                    <span class="text-krem-muted text-xs"><?= date('d/m/Y H:i', strtotime($item['created_at'])); ?></span>
                                 </td>
                                <td class="px-4 py-3">
                                    <span class="text-white font-mono text-xs">#<?= substr($item['order_id'], 0, 8); ?></span>
                                 </td>
                                <td class="px-4 py-3">
                                    <span class="text-white text-sm"><?= htmlspecialchars($item['customer_name']); ?></span>
                                 </td>
                                <td class="px-4 py-3">
                                    <span class="text-krem-muted text-sm"><?= htmlspecialchars($item['product_name']); ?></span>
                                 </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-green-500/20 text-green-400">
                                        <i class="fas fa-check-circle mr-1"></i> Selesai
                                    </span>
                                 </td>
                             </tr>
                            <?php endforeach; ?>
                        </tbody>
                     </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
    </div>
</div>

<script>
    function toggleProfileMenu() {
        const menu = document.getElementById('profileMenu');
        menu.classList.toggle('hidden');
    }
    
    // Close menu when clicking outside
    document.addEventListener('click', function(event) {
        const menu = document.getElementById('profileMenu');
        const isClickInside = event.target.closest('.cursor-pointer') || event.target.closest('#profileMenu');
        if (!isClickInside && !menu.classList.contains('hidden')) {
            menu.classList.add('hidden');
        }
    });
    
    <?php if (isset($_GET['updated'])): ?>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: 'Status berhasil diupdate',
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2000,
        background: '#17110e',
        color: '#f4ede4'
    });
    <?php endif; ?>
</script>

</body>
</html>