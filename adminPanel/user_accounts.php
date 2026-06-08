<?php
include '../component/conect.php';

if (isset($_COOKIE["seller_id"])) {
    $seller_id = $_COOKIE['seller_id'];
} else {
    header('location: login.php');
    exit();
}

// Ambil data profil seller yang login
$select_profile = $conn->prepare("SELECT * FROM `sellers` WHERE id = ?");
$select_profile->execute([$seller_id]);
$fetch_profile = $select_profile->fetch(PDO::FETCH_ASSOC);

// ============================================
// AMBIL DATA USER DARI DATABASE
// ============================================
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT * FROM `users`";
$params = [];

if (!empty($search)) {
    $query .= " WHERE name LIKE ? OR email LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY name ASC";

$select_users = $conn->prepare($query);
$select_users->execute($params);

// ============================================
// AMBIL DATA STATISTIK
// ============================================
$total_users = $conn->prepare("SELECT COUNT(*) FROM `users`");
$total_users->execute();
$total_users = $total_users->fetchColumn();

// PERBAIKAN: Hapus query yang menggunakan kolom created_at
// Karena kolom created_at tidak ada di tabel users
$new_users = 0; // Set default 0 karena tidak ada kolom created_at
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management | Coffee Corner</title>
    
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
                    <h2 class="text-lg font-semibold text-white">Manajemen Customer</h2>
                    <p class="text-xs text-krem-muted">View and manage registered coffee shop customers</p>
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
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8">
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-users text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $total_users ?></span>
                    </div>
                    <p class="text-krem-muted text-sm">Total Customers</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-12 h-12 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-user-check text-xl text-emerald-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $total_users ?></span>
                    </div>
                    <p class="text-krem-muted text-sm">Active Customers</p>
                </div>
            </div>
            
            <!-- Search Bar -->
            <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-5 mb-6">
                <form action="" method="get" class="flex flex-wrap gap-3">
                    <div class="flex-1 min-w-[200px]">
                        <input type="text" name="search" placeholder="Search customer by name or email..." 
                               value="<?= htmlspecialchars($search); ?>"
                               class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2.5 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft transition-colors">
                    </div>
                    
                    <button type="submit" class="bg-amber-soft text-coffee-900 font-semibold px-5 py-2.5 rounded-xl hover:bg-amber-hover transition">
                        <i class="fas fa-search mr-2"></i> Search
                    </button>
                    
                    <a href="user_accounts.php" class="bg-coffee-700 text-white font-semibold px-5 py-2.5 rounded-xl hover:bg-coffee-600 transition">
                        <i class="fas fa-sync-alt mr-2"></i> Reset
                    </a>
                </form>
            </div>
            
            <!-- Customers Content -->
            <?php if ($select_users->rowCount() > 0): ?>
                
                <!-- Users Table -->
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-coffee-700/50 border-b border-coffee-700">
                                <tr class="text-left text-xs text-krem-muted uppercase tracking-wider">
                                    <th class="px-4 py-4 font-medium">User ID</th>
                                    <th class="px-4 py-4 font-medium">Profile</th>
                                    <th class="px-4 py-4 font-medium">Name</th>
                                    <th class="px-4 py-4 font-medium">Email</th>
                                    <th class="px-4 py-4 font-medium">Password Status</th>
                                    <th class="px-4 py-4 font-medium">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-coffee-700">
                                <?php while($user = $select_users->fetch(PDO::FETCH_ASSOC)): ?>
                                <tr class="hover:bg-coffee-700/30 transition">
                                    <td class="px-4 py-4">
                                        <span class="text-white font-mono text-sm"><?= substr($user['user_id'], 0, 8); ?>...</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-amber-soft to-amber-hover p-0.5">
                                            <img src="../uploaded_files/<?= $user['image'] ?? 'default.png'; ?>" 
                                                 class="w-full h-full rounded-lg object-cover"
                                                 onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['name']); ?>&background=17110e&color=d48c46&size=40'">
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-white font-medium"><?= htmlspecialchars($user['name']); ?></p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-krem-muted text-sm"><?= htmlspecialchars($user['email']); ?></p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-500/10 text-emerald-400">
                                            <i class="fas fa-lock text-xs"></i>
                                            Protected
                                        </span>
                                     </td>
                                    <td class="px-4 py-4">
                                        <button onclick="openUserModal(<?= htmlspecialchars(json_encode($user)); ?>)" 
                                                class="text-blue-400 hover:text-blue-300 transition p-1">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                     </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            <?php else: ?>
                
                <!-- Empty State Premium -->
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-12 text-center">
                    <div class="flex flex-col items-center gap-4 max-w-md mx-auto">
                        <div class="w-24 h-24 bg-coffee-700 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-users-slash text-5xl text-coffee-600"></i>
                        </div>
                        <h3 class="text-xl font-bold text-white">No Registered Customers Yet</h3>
                        <p class="text-krem-muted text-center">
                            Customers who register on the platform will appear here.
                        </p>
                        <a href="user_accounts.php" class="mt-2 inline-flex items-center gap-2 bg-amber-soft text-coffee-900 font-semibold px-5 py-2.5 rounded-xl hover:bg-amber-hover transition">
                            <i class="fas fa-sync-alt"></i>
                            Refresh Data
                        </a>
                    </div>
                </div>
                
            <?php endif; ?>
            
        </div>
    </main>
</div>

<!-- Modal Detail User -->
<div id="userModal" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-coffee-800 border border-coffee-700 rounded-2xl max-w-md w-full">
        <div class="border-b border-coffee-700 px-6 py-4 flex justify-between items-center">
            <h3 class="text-xl font-bold text-white flex items-center gap-2">
                <i class="fas fa-user-circle text-amber-soft"></i>
                Customer Details
            </h3>
            <button onclick="closeUserModal()" class="text-krem-muted hover:text-white text-2xl">&times;</button>
        </div>
        <div class="p-6 space-y-4" id="userModalContent">
            <!-- Content diisi via JavaScript -->
        </div>
    </div>
</div>

<script>
    function openUserModal(user) {
        const modalContent = document.getElementById('userModalContent');
        
        modalContent.innerHTML = `
            <div class="flex flex-col items-center text-center">
                <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-amber-soft to-amber-hover p-0.5 mb-4">
                    <img src="../uploaded_files/${user.image || 'default.png'}" 
                         class="w-full h-full rounded-xl object-cover"
                         onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(user.name)}&background=17110e&color=d48c46&size=96'">
                </div>
                <h3 class="text-white text-xl font-bold">${user.name}</h3>
                <p class="text-krem-muted">${user.email}</p>
            </div>
            
            <div class="bg-coffee-900 rounded-xl p-4 space-y-3">
                <div class="flex justify-between">
                    <span class="text-krem-muted">User ID</span>
                    <span class="text-white font-mono text-sm">${user.user_id}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-krem-muted">Password Status</span>
                    <span class="inline-flex items-center gap-1.5 text-emerald-400">
                        <i class="fas fa-lock"></i> Protected
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-krem-muted">Status</span>
                    <span class="inline-flex items-center gap-1.5 text-emerald-400">
                        <i class="fas fa-check-circle"></i> Active
                    </span>
                </div>
            </div>
            
            <div class="flex gap-3 pt-2">
                <a href="mailto:${user.email}" class="flex-1 bg-amber-soft text-coffee-900 font-semibold py-2.5 rounded-xl text-center hover:bg-amber-hover transition">
                    <i class="fas fa-envelope mr-1"></i> Send Email
                </a>
                <button onclick="closeUserModal()" class="flex-1 bg-coffee-700 text-white font-semibold py-2.5 rounded-xl hover:bg-coffee-600 transition">
                    Close
                </button>
            </div>
        `;
        
        document.getElementById('userModal').classList.remove('hidden');
        document.getElementById('userModal').classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
    
    function closeUserModal() {
        document.getElementById('userModal').classList.add('hidden');
        document.getElementById('userModal').classList.remove('flex');
        document.body.style.overflow = 'auto';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('userModal');
        if (event.target === modal) {
            closeUserModal();
        }
    }
</script>

<?php include '../component/alert.php'; ?>
</body>
</html>