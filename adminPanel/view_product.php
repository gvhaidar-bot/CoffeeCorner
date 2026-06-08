<?php
include '../component/conect.php';

if (isset($_COOKIE["seller_id"])) {
    $seller_id = $_COOKIE['seller_id'];
} else {
    header('location: login.php');
    exit();
}

// Proses hapus produk
if (isset($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    $select_image = $conn->prepare("SELECT image FROM `products` WHERE id = ? AND seller_id = ?");
    $select_image->execute([$product_id, $seller_id]);
    
    if ($select_image->rowCount() > 0) {
        $fetch_image = $select_image->fetch(PDO::FETCH_ASSOC);
        $image_file = '../uploaded_files/' . $fetch_image['image'];
        
        $delete_product = $conn->prepare("DELETE FROM `products` WHERE id = ? AND seller_id = ?");
        $delete_product->execute([$product_id, $seller_id]);
        
        if (file_exists($image_file)) {
            unlink($image_file);
        }
        
        echo "<script>alert('Produk berhasil dihapus!'); window.location.href='view_product.php';</script>";
        exit();
    }
}

// Proses update status (admin bisa override)
if (isset($_POST['update_status'])) {
    $product_id = $_POST['product_id'];
    $new_status = $_POST['status'];
    
    $update_status = $conn->prepare("UPDATE `products` SET status = ? WHERE id = ? AND seller_id = ?");
    $update_status->execute([$new_status, $product_id, $seller_id]);
    echo "<script>alert('Status produk berhasil diupdate!'); window.location.href='view_product.php';</script>";
    exit();
}

// Proses edit produk
if (isset($_POST['edit_product'])) {
    $product_id = $_POST['product_id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $product_detail = $_POST['product_detail'];
    
    $update_product = $conn->prepare("UPDATE `products` SET name = ?, price = ?, stock = ?, product_detail = ? WHERE id = ? AND seller_id = ?");
    $update_product->execute([$name, $price, $stock, $product_detail, $product_id, $seller_id]);
    
    // Jika stok diubah menjadi >0 dan status sebelumnya deactive, bisa aktifkan kembali
    if ($stock > 0) {
        $check_status = $conn->prepare("SELECT status FROM `products` WHERE id = ?");
        $check_status->execute([$product_id]);
        $current_status = $check_status->fetchColumn();
        if ($current_status == 'deactive') {
            $activate = $conn->prepare("UPDATE `products` SET status = 'active' WHERE id = ?");
            $activate->execute([$product_id]);
        }
    }
    
    if (!empty($_FILES['image']['name'])) {
        $image = $_FILES['image']['name'];
        $image_tmp_name = $_FILES['image']['tmp_name'];
        $image_ext = pathinfo($image, PATHINFO_EXTENSION);
        $image_name = unique_id() . '.' . $image_ext;
        $image_folder = '../uploaded_files/' . $image_name;
        
        $select_old_image = $conn->prepare("SELECT image FROM `products` WHERE id = ?");
        $select_old_image->execute([$product_id]);
        $old_image = $select_old_image->fetch(PDO::FETCH_ASSOC);
        if (file_exists('../uploaded_files/' . $old_image['image'])) {
            unlink('../uploaded_files/' . $old_image['image']);
        }
        
        move_uploaded_file($image_tmp_name, $image_folder);
        $update_image = $conn->prepare("UPDATE `products` SET image = ? WHERE id = ?");
        $update_image->execute([$image_name, $product_id]);
    }
    
    echo "<script>alert('Produk berhasil diupdate!'); window.location.href='view_product.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk | Coffee Corner Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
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
        
        .stock-low {
            animation: pulse 1.5s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
    </style>
</head>
<body class="bg-coffee-900 text-krem font-sans antialiased overflow-hidden selection:bg-amber-soft selection:text-coffee-900">

    <div class="flex h-screen w-full">
        
        <?php include '../component/admin_header.php'; ?>
        
        <main class="flex-1 overflow-y-auto pt-24 px-6 pb-6 lg:pt-28 lg:px-10 lg:pb-10 scroll-smooth relative z-10 w-full">
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8 border-b border-coffee-700 pb-6">
                <div>
                    <div class="flex items-center gap-3 text-amber-soft mb-2">
                        <i class="fas fa-mug-hot"></i>
                        <span class="text-sm font-semibold tracking-wider uppercase">Katalog Toko</span>
                    </div>
                    <h1 class="text-3xl font-bold text-white">Kelola Produk Kopi</h1>
                    <p class="text-krem-muted mt-2 text-sm">Atur menu, perbarui stok, dan pantau status ketersediaan produk Anda.</p>
                </div>
                
                <a href="add_product.php" class="inline-flex items-center justify-center gap-2 bg-amber-soft text-coffee-900 font-bold rounded-xl px-6 py-3 hover:bg-amber-hover hover:-translate-y-0.5 transition-all duration-300 shadow-lg shadow-amber-soft/20 hover:shadow-amber-soft/40 whitespace-nowrap">
                    <i class="fas fa-plus-circle text-lg"></i>
                    <span>Tambah Produk</span>
                </a>
            </div>
            
            <!-- Statistik Stok -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <?php
                // Hitung total produk
                $total_products = $conn->prepare("SELECT COUNT(*) FROM `products` WHERE seller_id = ?");
                $total_products->execute([$seller_id]);
                $total_products = $total_products->fetchColumn();
                
                // Hitung stok habis
                $out_of_stock = $conn->prepare("SELECT COUNT(*) FROM `products` WHERE seller_id = ? AND stock <= 0");
                $out_of_stock->execute([$seller_id]);
                $out_of_stock = $out_of_stock->fetchColumn();
                
                // Hitung stok menipis (<=5)
                $low_stock = $conn->prepare("SELECT COUNT(*) FROM `products` WHERE seller_id = ? AND stock > 0 AND stock <= 5");
                $low_stock->execute([$seller_id]);
                $low_stock = $low_stock->fetchColumn();
                
                // Hitung total stok keseluruhan
                $total_stock = $conn->prepare("SELECT SUM(stock) FROM `products` WHERE seller_id = ?");
                $total_stock->execute([$seller_id]);
                $total_stock = $total_stock->fetchColumn() ?? 0;
                ?>
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-amber-soft/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-boxes text-xl text-amber-soft"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $total_products ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Total Produk</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-red-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-times-circle text-xl text-red-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $out_of_stock ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Stok Habis</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-yellow-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-xl text-yellow-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= $low_stock ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Stok Menipis (≤5)</p>
                </div>
                
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="w-10 h-10 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                            <i class="fas fa-chart-line text-xl text-emerald-400"></i>
                        </div>
                        <span class="text-2xl font-bold text-white"><?= number_format($total_stock) ?></span>
                    </div>
                    <p class="text-krem-muted text-xs">Total Stok</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php
                $select_products = $conn->prepare("SELECT * FROM `products` WHERE seller_id = ? ORDER BY status DESC, stock ASC, name ASC");
                $select_products->execute([$seller_id]);
                
                if ($select_products->rowCount() > 0) {
                    while ($fetch_products = $select_products->fetch(PDO::FETCH_ASSOC)) {
                        $isActive = $fetch_products['status'] == 'active';
                        $stock = $fetch_products['stock'];
                        $isLowStock = ($stock > 0 && $stock <= 5);
                        $isOutOfStock = ($stock <= 0);
                ?>
                <div class="bg-coffee-800 border border-coffee-700 rounded-2xl overflow-hidden hover:-translate-y-1 hover:border-amber-soft/30 hover:shadow-[0_10px_30px_rgb(0,0,0,0.4)] transition-all duration-300 flex flex-col group <?= $isOutOfStock ? 'opacity-75' : ''; ?>">
                    
                    <div class="relative w-full h-48 bg-coffee-900 overflow-hidden">
                        <img src="../uploaded_files/<?= $fetch_products['image']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" alt="<?= $fetch_products['name']; ?>">
                        
                        <!-- Badge Status -->
                        <div class="absolute top-3 right-3 px-3 py-1.5 rounded-lg text-xs font-bold backdrop-blur-md border <?= $isActive && !$isOutOfStock ? 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30' : 'bg-red-500/20 text-red-400 border-red-500/30' ?>">
                            <i class="fas <?= $isActive && !$isOutOfStock ? 'fa-check-circle' : 'fa-times-circle'; ?> mr-1"></i>
                            <?= $isActive && !$isOutOfStock ? 'Tersedia' : 'Habis'; ?>
                        </div>
                        
                        <!-- Badge Stok Menipis -->
                        <?php if ($isLowStock && $isActive): ?>
                        <div class="absolute bottom-3 left-3 px-2 py-1 rounded-lg text-xs font-bold bg-yellow-500/80 text-black stock-low">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Stok: <?= $stock ?>
                        </div>
                        <?php elseif ($isOutOfStock): ?>
                        <div class="absolute inset-0 bg-black/60 flex items-center justify-center">
                            <span class="text-white font-bold text-lg px-4 py-2 bg-red-500/80 rounded-full">HABIS</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex justify-between items-start mb-2 gap-2">
                            <h3 class="text-lg font-bold text-white line-clamp-1" title="<?= htmlspecialchars($fetch_products['name']); ?>">
                                <?= htmlspecialchars($fetch_products['name']); ?>
                            </h3>
                        </div>
                        
                        <div class="text-2xl font-black text-amber-soft mb-3">
                            Rp <?= number_format($fetch_products['price'], 0, ',', '.'); ?>
                        </div>
                        
                        <!-- Stok Display dengan Indikator -->
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center text-krem-muted text-sm font-medium bg-coffee-900 px-3 py-2 rounded-lg border border-coffee-700">
                                <i class="fas fa-box text-amber-soft mr-2"></i> 
                                Stok: <span class="text-white ml-1 font-bold <?= $isLowStock ? 'text-yellow-400' : ($isOutOfStock ? 'text-red-400' : ''); ?>"><?= number_format($stock); ?></span>
                            </div>
                            
                            <?php if ($isLowStock && $isActive): ?>
                                <div class="text-xs bg-yellow-500/20 text-yellow-400 px-2 py-1 rounded-full">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> Segera Restok!
                                </div>
                            <?php elseif ($isOutOfStock): ?>
                                <div class="text-xs bg-red-500/20 text-red-400 px-2 py-1 rounded-full">
                                    <i class="fas fa-times-circle mr-1"></i> Perlu Restok
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Progress Bar Stok -->
                        <?php if (!$isOutOfStock && $stock > 0): ?>
                        <div class="mb-3">
                            <div class="w-full bg-coffee-700 rounded-full h-1.5">
                                <?php 
                                $max_stock_display = 100;
                                $percentage = min(($stock / $max_stock_display) * 100, 100);
                                $bar_color = $isLowStock ? 'bg-yellow-500' : 'bg-emerald-500';
                                ?>
                                <div class="<?= $bar_color; ?> h-1.5 rounded-full" style="width: <?= $percentage; ?>%"></div>
                            </div>
                            <p class="text-krem-muted text-xs mt-1 text-right">
                                <?php if ($stock > 80): ?>
                                    Stok Melimpah
                                <?php elseif ($stock > 30): ?>
                                    Stok Tersedia
                                <?php elseif ($stock > 5): ?>
                                    Stok Terbatas
                                <?php else: ?>
                                    Hampir Habis
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php endif; ?>
                        
                        <p class="text-krem-muted text-sm line-clamp-2 mb-4 flex-1">
                            <?= htmlspecialchars($fetch_products['product_detail']); ?>
                        </p>
                        
                        <div class="flex gap-3 mb-4 mt-auto">
                            <button onclick="openEditModal(
                                '<?= $fetch_products['id']; ?>',
                                '<?= htmlspecialchars(addslashes($fetch_products['name'])); ?>',
                                '<?= $fetch_products['price']; ?>',
                                '<?= $fetch_products['stock']; ?>',
                                '<?= htmlspecialchars(addslashes($fetch_products['product_detail'])); ?>',
                                '../uploaded_files/<?= $fetch_products['image']; ?>'
                            )" class="flex-1 bg-amber-soft/10 text-amber-soft border border-amber-soft/20 hover:bg-amber-soft hover:text-coffee-900 py-2.5 rounded-xl font-semibold text-sm transition-colors flex justify-center items-center gap-2">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            
                            <a href="?delete=<?= $fetch_products['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')" class="flex-1 bg-red-500/10 text-red-400 border border-red-500/20 hover:bg-red-500 hover:text-white py-2.5 rounded-xl font-semibold text-sm transition-colors flex justify-center items-center gap-2">
                                <i class="fas fa-trash-alt"></i> Hapus
                            </a>
                        </div>
                        
                        <form action="" method="post" class="flex gap-2 w-full pt-4 border-t border-coffee-700">
                            <input type="hidden" name="product_id" value="<?= $fetch_products['id']; ?>">
                            <select name="status" class="flex-1 bg-coffee-900 border border-coffee-600 text-krem-muted text-sm rounded-xl px-3 py-2 focus:border-amber-soft focus:ring-1 focus:ring-amber-soft outline-none transition-colors" <?= $isOutOfStock ? 'disabled' : ''; ?>>
                                <option value="active" <?= $isActive ? 'selected' : ''; ?>>Aktif (Tersedia)</option>
                                <option value="deactive" <?= !$isActive ? 'selected' : ''; ?>>Nonaktif (Habis)</option>
                            </select>
                            <button type="submit" name="update_status" class="bg-coffee-700 hover:bg-coffee-600 text-white px-4 py-2 rounded-xl text-sm font-semibold transition-colors border border-coffee-600 hover:border-amber-soft/50" <?= $isOutOfStock ? 'disabled' : ''; ?>>
                                Update
                            </button>
                        </form>
                        
                        <?php if ($isOutOfStock): ?>
                            <div class="mt-3 text-center">
                                <span class="text-xs text-red-400">⚠️ Produk tidak dapat diaktifkan karena stok habis. Silakan tambah stok terlebih dahulu.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                    }
                } else {
                ?>
                <div class="col-span-full bg-coffee-800 border border-coffee-700 border-dashed rounded-2xl p-12 text-center">
                    <div class="w-20 h-20 bg-amber-soft/10 rounded-full flex items-center justify-center mx-auto mb-4 border border-amber-soft/20">
                        <i class="fas fa-box-open text-3xl text-amber-soft"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Belum Ada Produk</h3>
                    <p class="text-krem-muted mb-6 max-w-md mx-auto">Katalog produk Anda masih kosong. Silakan tambahkan produk kopi atau menu andalan Anda terlebih dahulu.</p>
                    <a href="add_product.php" class="inline-flex items-center justify-center gap-2 bg-amber-soft text-coffee-900 font-bold rounded-xl px-6 py-3 hover:bg-amber-hover transition-colors">
                        <i class="fas fa-plus"></i> Tambah Produk Sekarang
                    </a>
                </div>
                <?php
                }
                ?>
            </div>
        </main>
    </div>
    
    <!-- Modal Edit Produk -->
    <div id="editModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/80 backdrop-blur-sm p-4 transition-opacity opacity-0 duration-300">
        <div class="bg-coffee-800 border border-coffee-700 rounded-2xl w-full max-w-lg shadow-2xl transform scale-95 transition-transform duration-300 flex flex-col max-h-[90vh]" id="modalContent">
            <div class="flex justify-between items-center px-6 py-5 border-b border-coffee-700">
                <h3 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fas fa-pen-square text-amber-soft"></i> Edit Informasi Produk
                </h3>
                <button type="button" onclick="closeEditModal()" class="text-krem-muted hover:text-red-400 focus:outline-none transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form action="" method="post" enctype="multipart/form-data" class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                <input type="hidden" name="product_id" id="edit_id">
                
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-krem-muted">Nama Produk</label>
                    <input type="text" name="name" id="edit_name" required class="w-full bg-coffee-900 border border-coffee-600 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-krem-muted">Harga (Rp)</label>
                        <input type="number" name="price" id="edit_price" step="1000" required class="w-full bg-coffee-900 border border-coffee-600 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-krem-muted">Stok</label>
                        <input type="number" name="stock" id="edit_stock" required class="w-full bg-coffee-900 border border-coffee-600 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors">
                    </div>
                </div>
                
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-krem-muted">Deskripsi Produk</label>
                    <textarea name="product_detail" id="edit_detail" rows="3" required class="w-full bg-coffee-900 border border-coffee-600 rounded-xl px-4 py-2.5 text-white focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors resize-none"></textarea>
                </div>
                
                <div class="border-t border-coffee-700 pt-4">
                    <label class="block text-sm font-medium text-krem-muted mb-3">Gambar Produk</label>
                    <div class="flex items-center gap-4">
                        <img id="edit_image" class="w-20 h-20 object-cover rounded-xl border border-coffee-600 bg-coffee-900" src="" alt="Current">
                        <div class="flex-1">
                            <input type="file" name="image" accept="image/*" class="block w-full text-xs text-krem-muted file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-coffee-700 file:text-white hover:file:bg-coffee-600 file:cursor-pointer file:transition-colors bg-coffee-900 border border-coffee-600 rounded-lg cursor-pointer">
                            <p class="mt-1.5 text-[11px] text-coffee-600">Kosongkan jika tidak ingin mengubah gambar.</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-3 pt-5 border-t border-coffee-700 mt-2">
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-coffee-900 border border-coffee-600 text-white hover:bg-coffee-700 py-3 rounded-xl font-medium transition-colors">
                        Batal
                    </button>
                    <button type="submit" name="edit_product" class="flex-1 bg-amber-soft text-coffee-900 hover:bg-amber-hover font-bold py-3 rounded-xl transition-colors shadow-lg shadow-amber-soft/20">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        const modal = document.getElementById('editModal');
        const modalContent = document.getElementById('modalContent');
        
        function openEditModal(id, name, price, stock, detail, imageUrl) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_stock').value = stock;
            document.getElementById('edit_detail').value = detail;
            document.getElementById('edit_image').src = imageUrl;
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');
                modalContent.classList.add('scale-100');
            }, 10);
            
            document.body.style.overflow = 'hidden';
        }
        
        function closeEditModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.remove('scale-100');
            modalContent.classList.add('scale-95');
            
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = 'auto';
            }, 300);
        }
        
        window.onclick = function(event) {
            if (event.target === modal) {
                closeEditModal();
            }
        }
    </script>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
    <?php include '../component/alert.php'; ?>
</body>
</html>