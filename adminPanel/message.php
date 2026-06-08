<?php
// ============================================
// COURIER MESSAGES - COFFEE CORNER
// Halaman admin untuk mengirim pesan ke kurir
// DIPERBAIKI: Mengelompokkan pesanan berdasarkan order_group_id
// ============================================

include '../component/conect.php';
session_start();

// Cek login admin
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
// PROSES UPDATE STATUS PESANAN (AJAX)
// ============================================
if (isset($_POST['update_order_status']) && isset($_POST['order_id'])) {
    header('Content-Type: application/json');
    $order_group_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    
    $update = $conn->prepare("UPDATE orders SET shipping_status = ? WHERE order_group_id = ? AND seller_id = ?");
    $update->execute([$new_status, $order_group_id, $seller_id]);
    
    // Tambah history untuk semua order dalam group
    $get_orders = $conn->prepare("SELECT id FROM orders WHERE order_group_id = ?");
    $get_orders->execute([$order_group_id]);
    while ($order = $get_orders->fetch(PDO::FETCH_ASSOC)) {
        $history_id = unique_id();
        $insert_history = $conn->prepare("INSERT INTO order_status_history (id, order_id, status, note, created_at) VALUES (?, ?, ?, 'Status diupdate oleh admin', NOW())");
        $insert_history->execute([$history_id, $order['id'], $new_status]);
    }
    
    echo json_encode(['success' => true]);
    exit();
}

// ============================================
// PROSES HAPUS NOTIFIKASI
// ============================================
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $delete_id = $_GET['id'];
    $delete = $conn->prepare("DELETE FROM courier_messages WHERE id = ?");
    $delete->execute([$delete_id]);
    header('Location: message.php?deleted=1');
    exit();
}

// ============================================
// AMBIL DATA
// ============================================

// Ambil semua kurir
$get_couriers = $conn->prepare("SELECT * FROM couriers ORDER BY name ASC");
$get_couriers->execute();
$couriers = $get_couriers->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// AMBIL PESANAN (GROUP BY order_group_id)
// ============================================
$get_orders = $conn->prepare("
    SELECT 
        o.order_group_id,
        MIN(o.id) as sample_order_id,
        MIN(o.date) as order_date,
        o.user_id,
        o.name as customer_name,
        o.number as customer_phone,
        o.email as customer_email,
        o.address,
        o.shipping_status,
        o.coupon_code,
        o.discount_amount,
        o.total_amount,
        pay.payment_method,
        pay.payment_status,
        SUM(o.qty) as total_items,
        SUM(o.price * o.qty) as total_price
    FROM orders o 
    LEFT JOIN payments pay ON o.order_group_id = pay.order_group_id
    WHERE o.seller_id = ? 
    AND o.shipping_status != 'delivered'
    AND o.order_group_id IS NOT NULL
    GROUP BY o.order_group_id
    ORDER BY o.date DESC
");
$get_orders->execute([$seller_id]);
$order_groups = $get_orders->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// AMBIL PRODUK UNTUK SETIAP GROUP - DIPERBAIKI
// ============================================
foreach ($order_groups as &$group) {
    // Gunakan query yang lebih spesifik dengan GROUP BY yang tepat
    $get_products = $conn->prepare("
        SELECT 
            o.product_id,
            o.price,
            SUM(o.qty) as qty,
            p.name as product_name,
            p.image as product_image
        FROM orders o
        LEFT JOIN products p ON o.product_id = p.id
        WHERE o.order_group_id = ? AND o.seller_id = ?
        GROUP BY o.product_id, o.price, p.name, p.image
    ");
    $get_products->execute([$group['order_group_id'], $seller_id]);
    $products = $get_products->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: cek apakah ada duplikasi
    // Jika masih ada masalah, kita bisa melakukan agregasi ulang di PHP
    $unique_products = [];
    foreach ($products as $product) {
        $prod_key = $product['product_id'];
        if (isset($unique_products[$prod_key])) {
            // Jika sudah ada, tambahkan quantity-nya
            $unique_products[$prod_key]['qty'] += $product['qty'];
        } else {
            $unique_products[$prod_key] = $product;
        }
    }
    
    // Konversi kembali ke array
    $group['products'] = array_values($unique_products);
    
    // Hitung ulang total items dari produk yang sudah di-unique
    $recalculated_total = 0;
    foreach ($group['products'] as $prod) {
        $recalculated_total += $prod['qty'];
    }
    
    // Jika ada perbedaan, update total_items
    if ($recalculated_total != $group['total_items']) {
        $group['total_items'] = $recalculated_total;
    }
}

$pending_orders = $order_groups;
$pending_orders_count = count($order_groups);

// ============================================
// AMBIL RIWAYAT NOTIFIKASI KE KURIR
// ============================================
$get_notifications = $conn->prepare("
    SELECT cm.*, 
           o.order_group_id,
           o.name as customer_name, 
           o.shipping_status as order_status,
           c.name as courier_name,
           c.phone as courier_phone
    FROM courier_messages cm
    LEFT JOIN orders o ON cm.order_id = o.order_group_id
    LEFT JOIN couriers c ON cm.courier_id = c.id
    WHERE cm.admin_id = ?
    GROUP BY cm.id
    ORDER BY cm.created_at DESC
    LIMIT 50
");
$get_notifications->execute([$seller_id]);
$notifications = $get_notifications->fetchAll(PDO::FETCH_ASSOC);

// Statistik
$total_couriers = count($couriers);
$sent_notifications = $conn->prepare("SELECT COUNT(*) FROM courier_messages WHERE admin_id = ?");
$sent_notifications->execute([$seller_id]);
$sent_count = $sent_notifications->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Kurir | Coffee Corner Admin</title>
    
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
    </script>
    
    <style>
        .message-card {
            transition: all 0.3s ease;
        }
        .message-card:hover {
            transform: translateY(-2px);
        }
        .notification-badge {
            animation: pulse 1.5s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>
<body class="bg-coffee-900 font-sans antialiased">

<div class="flex min-h-screen">
    
    <?php include '../component/admin_header.php'; ?>
    
    <main class="flex-1 lg:ml-72 overflow-y-auto">
        
        <header class="bg-coffee-800/80 backdrop-blur-md sticky top-0 z-20 border-b border-coffee-700 px-4 sm:px-6 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-white">Pesan & Notifikasi Kurir</h2>
                    <p class="text-xs text-krem-muted">Kirim instruksi pengiriman ke kurir (per transaksi)</p>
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

        <div class="px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
            
            <!-- Statistik Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-truck text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $total_couriers ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Total Kurir</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-yellow-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-clock text-xl text-yellow-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $pending_orders_count ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Transaksi Menunggu Kirim</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-green-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-paper-plane text-xl text-emerald-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= $sent_count ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Total Notifikasi</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 bg-blue-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-users text-xl text-blue-400"></i>
                        </div>
                        <span class="text-3xl font-bold text-white"><?= count($couriers) ?></span>
                    </div>
                    <p class="text-krem-muted text-sm mt-3">Kurir Aktif</p>
                </div>
            </div>
            
            <!-- Form Kirim Pesan -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden mb-8">
                <div class="px-6 py-4 border-b border-coffee-700 bg-coffee-800/50">
                    <h3 class="font-semibold text-white flex items-center gap-2">
                        <i class="fas fa-paper-plane text-amber-soft"></i>
                        Kirim Notifikasi ke Kurir
                    </h3>
                    <p class="text-krem-muted text-xs mt-0.5">Pilih transaksi dan kurir untuk mengirim instruksi pengiriman</p>
                </div>
                
                <div class="p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Pilih Transaksi -->
                        <div>
                            <label class="block text-krem-muted text-sm mb-2">Pilih Transaksi</label>
                            <select id="orderSelect" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white focus:outline-none focus:border-amber-soft">
                                <option value="">-- Pilih Transaksi --</option>
                                <?php foreach($order_groups as $group): 
                                    // Buat daftar produk dengan quantity yang benar
                                    $product_list = [];
                                    $total_items_check = 0;
                                    foreach($group['products'] as $prod) {
                                        $qty = (int)$prod['qty'];
                                        $product_list[] = $prod['product_name'] . ' (' . $qty . 'x)';
                                        $total_items_check += $qty;
                                    }
                                    $product_display = implode(', ', array_slice($product_list, 0, 2));
                                    if (count($product_list) > 2) {
                                        $product_display .= ' +' . (count($product_list) - 2) . ' lainnya';
                                    }
                                    
                                    // Pastikan total_items benar
                                    $display_total_items = ($total_items_check > 0) ? $total_items_check : $group['total_items'];
                                ?>
                                    <option value="<?= $group['order_group_id']; ?>" 
                                            data-address="<?= htmlspecialchars($group['address']); ?>"
                                            data-products="<?= htmlspecialchars($product_display); ?>"
                                            data-product-list='<?= json_encode($product_list); ?>'
                                            data-qty="<?= $display_total_items; ?>"
                                            data-customer="<?= htmlspecialchars($group['customer_name']); ?>"
                                            data-phone="<?= $group['customer_phone']; ?>"
                                            data-total="<?= $group['total_price']; ?>">
                                        #<?= substr($group['order_group_id'], 0, 8); ?> - <?= $group['customer_name']; ?> (<?= $display_total_items; ?> item) - Rp <?= number_format($group['total_price'], 0, ',', '.'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Pilih Kurir -->
                        <div>
                            <label class="block text-krem-muted text-sm mb-2">Pilih Kurir</label>
                            <select id="courierSelect" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white focus:outline-none focus:border-amber-soft">
                                <option value="">-- Pilih Kurir --</option>
                                <?php foreach($couriers as $courier): ?>
                                    <option value="<?= $courier['id']; ?>" data-name="<?= htmlspecialchars($courier['name']); ?>" data-phone="<?= $courier['phone']; ?>">
                                        <?= htmlspecialchars($courier['name']); ?> (<?= $courier['phone']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Detail Transaksi -->
                    <div id="orderDetail" class="mt-4 p-4 bg-coffee-900 rounded-xl border border-coffee-700 hidden">
                        <h4 class="text-amber-soft text-sm font-semibold mb-2">📋 Detail Transaksi:</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                            <div><span class="text-krem-muted">Customer:</span> <span id="orderCustomer" class="text-white"></span></div>
                            <div><span class="text-krem-muted">Telepon:</span> <span id="orderPhone" class="text-white"></span></div>
                            <div class="md:col-span-2"><span class="text-krem-muted">Produk:</span> <span id="orderProducts" class="text-white"></span></div>
                            <div><span class="text-krem-muted">Jumlah Item:</span> <span id="orderQty" class="text-white"></span></div>
                            <div><span class="text-krem-muted">Total Belanja:</span> <span id="orderTotal" class="text-amber-soft font-semibold"></span></div>
                            <div class="md:col-span-2"><span class="text-krem-muted">Alamat:</span> <span id="orderAddress" class="text-white"></span></div>
                        </div>
                    </div>
                    
                    <!-- Jenis Pesan -->
                    <div class="mt-6">
                        <label class="block text-krem-muted text-sm mb-2">Jenis Notifikasi</label>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <button type="button" onclick="selectMessageType('pickup')" class="message-type-btn py-2.5 px-3 rounded-xl bg-coffee-700 text-krem-muted hover:bg-amber-soft/20 transition-all text-sm" data-type="pickup">
                                <i class="fas fa-box-open mr-1"></i> Siap Diambil
                            </button>
                            <button type="button" onclick="selectMessageType('delivery')" class="message-type-btn py-2.5 px-3 rounded-xl bg-coffee-700 text-krem-muted hover:bg-amber-soft/20 transition-all text-sm" data-type="delivery">
                                <i class="fas fa-truck mr-1"></i> Segera Kirim
                            </button>
                            <button type="button" onclick="selectMessageType('urgent')" class="message-type-btn py-2.5 px-3 rounded-xl bg-coffee-700 text-krem-muted hover:bg-amber-soft/20 transition-all text-sm" data-type="urgent">
                                <i class="fas fa-exclamation-triangle mr-1"></i> Prioritas
                            </button>
                            <button type="button" onclick="selectMessageType('custom')" class="message-type-btn py-2.5 px-3 rounded-xl bg-coffee-700 text-krem-muted hover:bg-amber-soft/20 transition-all text-sm" data-type="custom">
                                <i class="fas fa-edit mr-1"></i> Custom
                            </button>
                        </div>
                    </div>
                    
                    <!-- Pesan Custom -->
                    <div id="customMessageDiv" class="mt-4 hidden">
                        <label class="block text-krem-muted text-sm mb-2">Tulis Pesan</label>
                        <textarea id="customMessage" rows="4" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white focus:outline-none focus:border-amber-soft placeholder-coffee-600" placeholder="Tulis pesan Anda di sini..."></textarea>
                    </div>
                    
                    <!-- Preview Pesan -->
                    <div id="messagePreview" class="mt-4 p-4 bg-coffee-900 rounded-xl border border-coffee-700 hidden">
                        <h4 class="text-amber-soft text-sm font-semibold mb-2">📝 Preview Notifikasi:</h4>
                        <div id="previewText" class="text-white text-sm whitespace-pre-wrap font-mono"></div>
                    </div>
                    
                    <!-- Tombol Kirim -->
                    <div class="mt-6">
                        <button id="sendBtn" onclick="sendNotification()" disabled class="w-full bg-coffee-700 text-krem-muted font-semibold py-3 rounded-xl transition-all duration-300 cursor-not-allowed">
                            <i class="fas fa-paper-plane mr-2"></i>
                            Kirim Notifikasi
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Riwayat Notifikasi -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-coffee-700 bg-coffee-800/50 flex justify-between items-center">
                    <h3 class="font-semibold text-white flex items-center gap-2">
                        <i class="fas fa-history text-amber-soft"></i>
                        Riwayat Notifikasi
                    </h3>
                    <span class="text-xs text-krem-muted">Total <?= count($notifications) ?> notifikasi</span>
                </div>
                
                <div class="divide-y divide-coffee-700">
                    <?php if (count($notifications) > 0): ?>
                        <?php foreach($notifications as $notif): 
                            $type_icon = '';
                            $type_color = '';
                            switch($notif['message_type']) {
                                case 'pickup': $type_icon = 'fa-box-open'; $type_color = 'text-blue-400'; break;
                                case 'delivery': $type_icon = 'fa-truck'; $type_color = 'text-green-400'; break;
                                case 'urgent': $type_icon = 'fa-exclamation-triangle'; $type_color = 'text-red-400'; break;
                                default: $type_icon = 'fa-info-circle'; $type_color = 'text-amber-400';
                            }
                            
                            $status_color = '';
                            $status_text = '';
                            switch($notif['status']) {
                                case 'accepted': $status_color = 'bg-green-500/20 text-green-400'; $status_text = 'Diterima'; break;
                                case 'rejected': $status_color = 'bg-red-500/20 text-red-400'; $status_text = 'Ditolak'; break;
                                case 'completed': $status_color = 'bg-blue-500/20 text-blue-400'; $status_text = 'Selesai'; break;
                                default: $status_color = 'bg-yellow-500/20 text-yellow-400'; $status_text = 'Menunggu';
                            }
                        ?>
                        <div class="p-5 hover:bg-coffee-700/20 transition message-card">
                            <div class="flex flex-wrap gap-4">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 bg-coffee-700 rounded-xl flex items-center justify-center">
                                        <i class="fas <?= $type_icon; ?> <?= $type_color; ?> text-xl"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <div class="flex flex-wrap justify-between items-start gap-2 mb-2">
                                        <div>
                                            <h4 class="text-white font-semibold"><?= htmlspecialchars($notif['title']); ?></h4>
                                            <div class="flex flex-wrap gap-3 text-xs text-krem-muted mt-1">
                                                <span><i class="fas fa-receipt mr-1"></i> #<?= substr($notif['order_group_id'], 0, 8); ?></span>
                                                <span><i class="fas fa-user mr-1"></i> <?= htmlspecialchars($notif['courier_name']); ?></span>
                                                <span><i class="fas fa-clock mr-1"></i> <?= date('d/m/Y H:i', strtotime($notif['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        <div class="flex gap-2">
                                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium <?= $status_color; ?>">
                                                <?= $status_text; ?>
                                            </span>
                                            <?php if ($notif['is_read'] == 0): ?>
                                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-blue-500/20 text-blue-400">
                                                    <i class="fas fa-eye-slash mr-1"></i> Belum Dibaca
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-green-500/20 text-green-400">
                                                    <i class="fas fa-check-circle mr-1"></i> Sudah Dibaca
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <p class="text-krem-muted text-sm mt-2 line-clamp-2"><?= nl2br(htmlspecialchars($notif['message'])); ?></p>
                                    <div class="flex gap-3 mt-3 pt-2 border-t border-coffee-700">
                                        <button onclick="viewDetail('<?= $notif['id']; ?>', `<?= addslashes($notif['title']); ?>`, `<?= addslashes($notif['message']); ?>`, '<?= $notif['courier_name']; ?>', '<?= date('d/m/Y H:i', strtotime($notif['created_at'])); ?>', '<?= $status_text; ?>')" 
                                                class="text-amber-soft hover:text-amber-hover text-sm">
                                            <i class="fas fa-eye mr-1"></i> Lihat Detail
                                        </button>
                                        <a href="?delete=1&id=<?= $notif['id']; ?>" 
                                           onclick="return confirm('Yakin ingin menghapus notifikasi ini?')" 
                                           class="text-red-400 hover:text-red-300 text-sm">
                                            <i class="fas fa-trash mr-1"></i> Hapus
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-12 text-center">
                            <i class="fas fa-inbox text-5xl text-coffee-600 mb-3"></i>
                            <p class="text-krem-muted">Belum ada notifikasi yang dikirim</p>
                            <p class="text-krem-muted text-sm mt-1">Pilih transaksi dan kurir untuk mulai mengirim notifikasi</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
    </main>
</div>

<!-- Modal Detail Notifikasi -->
<div id="detailModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl max-w-lg w-full max-h-[80vh] overflow-y-auto">
        <div class="sticky top-0 bg-coffee-800 px-6 py-4 border-b border-coffee-700 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-envelope text-amber-soft"></i>
                Detail Notifikasi
            </h3>
            <button onclick="closeDetailModal()" class="text-krem-muted hover:text-white text-2xl">&times;</button>
        </div>
        <div class="p-6" id="detailContent"></div>
    </div>
</div>

<script>
    let selectedOrderId = null;
    let selectedCourierId = null;
    let selectedMessageType = null;
    
    // Order selection
    document.getElementById('orderSelect').addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        if (this.value) {
            selectedOrderId = this.value;
            document.getElementById('orderDetail').classList.remove('hidden');
            document.getElementById('orderCustomer').innerHTML = selected.dataset.customer || '-';
            document.getElementById('orderPhone').innerHTML = selected.dataset.phone || '-';
            
            // Tampilkan daftar produk
            let productsHtml = '';
            try {
                const productList = JSON.parse(selected.dataset.productList || '[]');
                productList.forEach((product, idx) => {
                    if (idx > 0) productsHtml += '<br>';
                    productsHtml += '• ' + product;
                });
            } catch(e) {
                productsHtml = selected.dataset.products || '-';
            }
            document.getElementById('orderProducts').innerHTML = productsHtml;
            
            document.getElementById('orderQty').innerHTML = selected.dataset.qty || '0';
            document.getElementById('orderTotal').innerHTML = 'Rp ' + (parseInt(selected.dataset.total || 0)).toLocaleString('id-ID');
            document.getElementById('orderAddress').innerHTML = selected.dataset.address || '-';
        } else {
            selectedOrderId = null;
            document.getElementById('orderDetail').classList.add('hidden');
        }
        updateSendButton();
        updatePreview();
    });
    
    // Courier selection
    document.getElementById('courierSelect').addEventListener('change', function() {
        selectedCourierId = this.value || null;
        updateSendButton();
        updatePreview();
    });
    
    // Message type selection
    function selectMessageType(type) {
        selectedMessageType = type;
        
        document.querySelectorAll('.message-type-btn').forEach(btn => {
            btn.classList.remove('bg-amber-soft/20', 'text-amber-soft', 'border', 'border-amber-soft/30');
            btn.classList.add('bg-coffee-700', 'text-krem-muted');
        });
        
        const activeBtn = document.querySelector(`.message-type-btn[data-type="${type}"]`);
        if (activeBtn) {
            activeBtn.classList.remove('bg-coffee-700', 'text-krem-muted');
            activeBtn.classList.add('bg-amber-soft/20', 'text-amber-soft', 'border', 'border-amber-soft/30');
        }
        
        const customDiv = document.getElementById('customMessageDiv');
        if (customDiv) {
            customDiv.classList.toggle('hidden', type !== 'custom');
        }
        
        updatePreview();
        updateSendButton();
    }
    
    function updatePreview() {
        const orderSelect = document.getElementById('orderSelect');
        const courierSelect = document.getElementById('courierSelect');
        const previewDiv = document.getElementById('messagePreview');
        const previewText = document.getElementById('previewText');
        
        if (!selectedOrderId || !selectedCourierId || !selectedMessageType) {
            if (previewDiv) previewDiv.classList.add('hidden');
            return;
        }
        
        const orderOption = orderSelect.options[orderSelect.selectedIndex];
        const courierOption = courierSelect.options[courierSelect.selectedIndex];
        const orderId = (selectedOrderId || '').substring(0, 8);
        const courierName = (courierOption?.dataset?.name) || 'Kurir';
        
        let productListHtml = '';
        let productNames = [];
        try {
            const productList = JSON.parse(orderOption.dataset.productList || '[]');
            productList.forEach(product => {
                productNames.push(product);
            });
            productListHtml = productNames.join('\n• ');
        } catch(e) {
            productListHtml = orderOption.dataset.products || 'Produk';
        }
        
        const address = orderOption.dataset.address || 'Alamat tidak tersedia';
        const qty = orderOption.dataset.qty || '1';
        const customerName = orderOption.dataset.customer || 'Customer';
        const customerPhone = orderOption.dataset.phone || '-';
        
        let message = '';
        switch(selectedMessageType) {
            case 'pickup':
                message = `📦 *PESANAN SIAP DIAMBIL*\n\nHalo ${courierName},\n\nTransaksi #${orderId} sudah siap untuk diambil.\n\n📦 Detail Pesanan:\n• ${productListHtml.replace(/\n/g, '\n• ')}\n\n📍 Alamat: ${address}\n📱 Customer: ${customerName} - ${customerPhone}\nTotal Item: ${qty}\n\nSilakan segera ambil pesanan untuk dikirim ke pelanggan.\n\nTerima kasih.`;
                break;
            case 'delivery':
                message = `🚚 *PERINTAH PENGIRIMAN*\n\nHalo ${courierName},\n\nSegera lakukan pengiriman untuk transaksi #${orderId}.\n\n📦 Detail Pesanan:\n${productListHtml.replace(/\n/g, '\n')}\n📍 Alamat: ${address}\n👤 Customer: ${customerName} - ${customerPhone}\nTotal Item: ${qty}\n\nMohon segera proses pengiriman.`;
                break;
            case 'urgent':
                message = `⚠️ *PENGIRIMAN PRIORITAS* ⚠️\n\nHalo ${courierName},\n\nTransaksi #${orderId} harus segera dikirim! Ini adalah pesanan PRIORITAS.\n\n📦 Detail:\n${productListHtml.replace(/\n/g, '\n')}\n📍 Alamat: ${address}\n👤 Customer: ${customerName} - ${customerPhone}\n\nHarap segera proses pengiriman SEKARANG!`;
                break;
            case 'custom':
                const customMsg = document.getElementById('customMessage')?.value || '';
                message = customMsg || 'Tulis pesan Anda di atas...';
                break;
        }
        
        if (previewText) {
            previewText.innerHTML = message.replace(/\n/g, '<br>').replace(/\*/g, '<strong>').replace(/\*\*/g, '</strong>');
        }
        if (previewDiv) {
            previewDiv.classList.remove('hidden');
        }
    }
    
    function updateSendButton() {
        const sendBtn = document.getElementById('sendBtn');
        if (!sendBtn) return;
        
        if (selectedOrderId && selectedCourierId && selectedMessageType) {
            sendBtn.disabled = false;
            sendBtn.classList.remove('bg-coffee-700', 'text-krem-muted', 'cursor-not-allowed');
            sendBtn.classList.add('bg-amber-soft', 'text-white', 'hover:bg-amber-hover', 'cursor-pointer');
            sendBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> Kirim Notifikasi ke Kurir';
        } else {
            sendBtn.disabled = true;
            sendBtn.classList.remove('bg-amber-soft', 'text-white', 'hover:bg-amber-hover', 'cursor-pointer');
            sendBtn.classList.add('bg-coffee-700', 'text-krem-muted', 'cursor-not-allowed');
            
            if (!selectedOrderId && !selectedCourierId) {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> Pilih Transaksi dan Kurir';
            } else if (!selectedOrderId) {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> Pilih Transaksi';
            } else if (!selectedCourierId) {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> Pilih Kurir';
            } else if (!selectedMessageType) {
                sendBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> Pilih Jenis Notifikasi';
            }
        }
    }
    
    document.getElementById('customMessage')?.addEventListener('input', function() {
        if (selectedMessageType === 'custom') {
            updatePreview();
        }
    });
    
    async function sendNotification() {
        if (!selectedOrderId || !selectedCourierId || !selectedMessageType) {
            Swal.fire('Peringatan', 'Silakan lengkapi semua data terlebih dahulu', 'warning');
            return;
        }
        
        const sendBtn = document.getElementById('sendBtn');
        const originalHtml = sendBtn.innerHTML;
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Mengirim...';
        sendBtn.disabled = true;
        
        let customMessage = '';
        if (selectedMessageType === 'custom') {
            const customMsg = document.getElementById('customMessage')?.value || '';
            if (!customMsg.trim()) {
                Swal.fire('Peringatan', 'Silakan tulis pesan terlebih dahulu', 'warning');
                sendBtn.innerHTML = originalHtml;
                sendBtn.disabled = false;
                return;
            }
            customMessage = customMsg;
        }
        
        try {
            const response = await fetch('admin_send_courier_notification.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    order_id: selectedOrderId,
                    courier_id: selectedCourierId,
                    message_type: selectedMessageType,
                    custom_message: customMessage
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    html: `Notifikasi berhasil dikirim ke kurir <strong>${data.courier_name}</strong><br>Nomor: ${data.courier_phone}`,
                    timer: 3000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire('Gagal!', data.message, 'error');
                sendBtn.innerHTML = originalHtml;
                sendBtn.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire('Error!', 'Terjadi kesalahan saat mengirim notifikasi', 'error');
            sendBtn.innerHTML = originalHtml;
            sendBtn.disabled = false;
        }
    }
    
    function viewDetail(id, title, message, courierName, date, status) {
        const modalContent = document.getElementById('detailContent');
        if (!modalContent) return;
        
        modalContent.innerHTML = `
            <div class="space-y-4">
                <div class="bg-coffee-900 rounded-xl p-4">
                    <div class="flex justify-between items-center mb-3">
                        <span class="text-krem-muted text-xs">Dikirim ke</span>
                        <span class="text-amber-soft font-semibold">${courierName}</span>
                    </div>
                    <div class="flex justify-between items-center mb-3">
                        <span class="text-krem-muted text-xs">Waktu</span>
                        <span class="text-white">${date}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-krem-muted text-xs">Status</span>
                        <span class="text-green-400">${status}</span>
                    </div>
                </div>
                <div class="bg-coffee-900 rounded-xl p-4">
                    <h4 class="text-amber-soft text-sm font-semibold mb-2">Judul</h4>
                    <p class="text-white text-sm">${title.replace(/\*/g, '')}</p>
                </div>
                <div class="bg-coffee-900 rounded-xl p-4">
                    <h4 class="text-amber-soft text-sm font-semibold mb-2">Isi Pesan</h4>
                    <div class="text-krem-muted text-sm whitespace-pre-wrap">${message.replace(/\n/g, '<br>')}</div>
                </div>
                <button onclick="closeDetailModal()" class="w-full bg-amber-soft text-coffee-900 font-semibold py-2.5 rounded-xl hover:bg-amber-hover transition">
                    Tutup
                </button>
            </div>
        `;
        const modal = document.getElementById('detailModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }
    
    function closeDetailModal() {
        const modal = document.getElementById('detailModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('detailModal');
        if (event.target === modal) {
            closeDetailModal();
        }
    }
</script>

<?php include '../component/alert.php'; ?>
</body>
</html>