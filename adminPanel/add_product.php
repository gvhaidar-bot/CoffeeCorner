<?php
include '../component/conect.php';

if (isset($_COOKIE["seller_id"])) {
    $seller_id = $_COOKIE['seller_id'];
} else {
    header('location: login.php');
    exit();
}

// Ambil semua kategori dari database
$categories = [];
try {
    $select_categories = $conn->prepare("SELECT * FROM `categories` WHERE status = 'active' ORDER BY name ASC");
    $select_categories->execute();
    $categories = $select_categories->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// PERBAIKAN: Proses tambah produk (publish)
if (isset($_POST['publish'])) {
    $id = unique_id();
    $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    $price = filter_var($_POST['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $product_detail = filter_var($_POST['product_detail'], FILTER_SANITIZE_STRING);
    $stock = filter_var($_POST['stock'], FILTER_SANITIZE_NUMBER_INT);
    $category_id = !empty($_POST['category_id']) ? filter_var($_POST['category_id'], FILTER_SANITIZE_STRING) : null;
    $status = 'active';

    // Upload gambar
    $image = $_FILES['image']['name'];
    $image_tmp_name = $_FILES['image']['tmp_name'];
    $image_size = $_FILES['image']['size'];
    $image_folder = '../uploaded_files/';
    
    // Buat nama file unik
    $image_ext = pathinfo($image, PATHINFO_EXTENSION);
    $image_name = unique_id() . '.' . $image_ext;
    
    // Cek apakah ada file gambar yang diupload
    if (!empty($image)) {
        if ($image_size > 2000000) {
            $warning_msg[] = 'Ukuran gambar terlalu besar (maks 2MB)';
        } else {
            move_uploaded_file($image_tmp_name, $image_folder . $image_name);
            
            // Insert ke database dengan category_id
            $insert_product = $conn->prepare("INSERT INTO `products` (id, seller_id, name, price, stock, product_detail, image, status, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert_product->execute([$id, $seller_id, $name, $price, $stock, $product_detail, $image_name, $status, $category_id]);
            $success_msg[] = 'Produk berhasil ditambahkan!';
        }
    } else {
        $warning_msg[] = 'Silakan pilih gambar produk';
    }
}

// PERBAIKAN: Proses simpan draft
if (isset($_POST['draft'])) {
    $id = unique_id();
    $name = filter_var($_POST['name'], FILTER_SANITIZE_STRING);
    $price = filter_var($_POST['price'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $product_detail = filter_var($_POST['product_detail'], FILTER_SANITIZE_STRING);
    $stock = filter_var($_POST['stock'], FILTER_SANITIZE_NUMBER_INT);
    $category_id = !empty($_POST['category_id']) ? filter_var($_POST['category_id'], FILTER_SANITIZE_STRING) : null;
    $status = 'deactive';

    // Upload gambar
    $image = $_FILES['image']['name'];
    $image_tmp_name = $_FILES['image']['tmp_name'];
    $image_size = $_FILES['image']['size'];
    $image_folder = '../uploaded_files/';
    
    // Buat nama file unik
    $image_ext = pathinfo($image, PATHINFO_EXTENSION);
    $image_name = unique_id() . '.' . $image_ext;
    
    if (!empty($image)) {
        if ($image_size > 2000000) {
            $warning_msg[] = 'Ukuran gambar terlalu besar (maks 2MB)';
        } else {
            move_uploaded_file($image_tmp_name, $image_folder . $image_name);
            
            $insert_product = $conn->prepare("INSERT INTO `products` (id, seller_id, name, price, stock, product_detail, image, status, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert_product->execute([$id, $seller_id, $name, $price, $stock, $product_detail, $image_name, $status, $category_id]);
            $success_msg[] = 'Produk disimpan sebagai draft!';
        }
    } else {
        $warning_msg[] = 'Silakan pilih gambar produk';
    }
}

// Proses tambah kategori baru (AJAX atau form submit)
if (isset($_POST['add_category'])) {
    $category_id = 'CT' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
    $name = filter_var($_POST['new_category_name'], FILTER_SANITIZE_STRING);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $description = filter_var($_POST['category_description'], FILTER_SANITIZE_STRING);
    $icon = !empty($_POST['category_icon']) ? filter_var($_POST['category_icon'], FILTER_SANITIZE_STRING) : 'bx-coffee-togo';
    
    try {
        $insert_category = $conn->prepare("INSERT INTO `categories` (category_id, name, slug, description, icon, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $insert_category->execute([$category_id, $name, $slug, $description, $icon]);
        $success_msg[] = 'Kategori baru berhasil ditambahkan!';
        
        // Refresh daftar kategori
        $select_categories = $conn->prepare("SELECT * FROM `categories` WHERE status = 'active' ORDER BY name ASC");
        $select_categories->execute();
        $categories = $select_categories->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $warning_msg[] = 'Gagal menambah kategori: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk | Coffee Corner</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    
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
        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            animation: modalFadeIn 0.3s ease;
        }
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="bg-coffee-900 text-krem font-sans antialiased selection:bg-amber-soft selection:text-coffee-900">

    <div class="main-container flex min-h-screen w-full">
        
        <?php include '../component/admin_header.php'; ?>
        
        <div class="content-page flex-1 overflow-y-auto p-6 lg:p-10">
            
            <div class="mb-8 border-b border-coffee-700 pb-6">
                <div class="flex items-center gap-3 text-amber-soft mb-2">
                    <i class="fas fa-box-open"></i>
                    <span class="text-sm font-semibold tracking-wider uppercase">Manajemen Inventori</span>
                </div>
                <h1 class="text-3xl font-bold text-white">Tambah Produk Kopi</h1>
                <p class="text-krem-muted mt-2 text-sm">Tambahkan menu kopi terbaru atau biji kopi pilihan ke dalam etalase toko Anda.</p>
            </div>
            
            <div class="max-w-4xl mx-auto bg-coffee-800 border border-coffee-700 rounded-2xl shadow-xl overflow-hidden relative">
                
                <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-amber-hover"></div>

                <div class="p-8 lg:p-10">
                    <form action="" method="post" enctype="multipart/form-data" class="space-y-6">
                        
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-krem-muted">Nama Produk <span class="text-amber-soft">*</span></label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i class="fas fa-tag text-coffee-600"></i>
                                </div>
                                <input type="text" name="name" maxlength="100" placeholder="Misal: V60 Arabica Gayo" required 
                                    class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 pl-11 pr-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors">
                            </div>
                        </div>

                        <!-- KATEGORI PRODUK -->
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-krem-muted">Kategori Produk</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none z-10">
                                    <i class="fas fa-folder text-coffee-600"></i>
                                </div>
                                <select name="category_id" class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 pl-11 pr-12 text-white focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors appearance-none cursor-pointer">
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= htmlspecialchars($category['category_id']); ?>">
                                            <?= htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                    <i class="fas fa-chevron-down text-coffee-600"></i>
                                </div>
                            </div>
                            <div class="flex justify-end mt-1">
                                <button type="button" onclick="openCategoryModal()" class="text-xs text-amber-soft hover:text-amber-hover transition flex items-center gap-1">
                                    <i class="fas fa-plus-circle"></i>
                                    Tambah Kategori Baru
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-krem-muted">Harga Produk (Rp) <span class="text-amber-soft">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                        <span class="text-coffee-600 font-medium font-sans">Rp</span>
                                    </div>
                                    <input type="number" name="price" step="1000" min="0" placeholder="0" required 
                                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 pl-12 pr-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors">
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-krem-muted">Stok Tersedia <span class="text-amber-soft">*</span></label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                        <i class="fas fa-cubes text-coffee-600"></i>
                                    </div>
                                    <input type="number" name="stock" min="0" max="999999999" placeholder="0" required 
                                        class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 pl-11 pr-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors">
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-krem-muted">Deskripsi Produk <span class="text-amber-soft">*</span></label>
                            <textarea name="product_detail" required maxlength="1000" rows="5" placeholder="Ceritakan detail rasa, notes, dan profil roasting dari kopi ini..." 
                                class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-3 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft transition-colors resize-none"></textarea>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-krem-muted">Gambar Produk <span class="text-amber-soft">*</span></label>
                            
                            <div class="flex items-center gap-6">
                                <div class="flex-1">
                                    <input type="file" name="image" id="imageInput" accept="image/*" required 
                                        class="block w-full text-sm text-krem-muted
                                        file:mr-4 file:py-3 file:px-6
                                        file:rounded-xl file:border-0
                                        file:text-sm file:font-semibold
                                        file:bg-amber-soft/10 file:text-amber-soft
                                        hover:file:bg-amber-soft/20 file:cursor-pointer
                                        file:transition-colors bg-coffee-900 border border-coffee-700 rounded-xl cursor-pointer focus:outline-none focus:border-amber-soft">
                                    <p class="mt-2 text-xs text-coffee-600">Format yang didukung: JPG, PNG, WEBP (Max 2MB).</p>
                                </div>

                                <div id="previewContainer" class="hidden shrink-0">
                                    <div class="w-24 h-24 rounded-xl border-2 border-dashed border-amber-soft/50 p-1 flex items-center justify-center bg-coffee-900">
                                        <img id="previewImage" src="" alt="Preview" class="w-full h-full object-cover rounded-lg">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-coffee-700 my-8"></div>

                        <div class="flex flex-col sm:flex-row justify-end gap-4 pt-2">
                            <button type="submit" name="draft" class="group flex items-center justify-center gap-2 bg-coffee-900 border border-coffee-700 text-krem hover:text-white hover:bg-coffee-700 font-semibold rounded-xl py-3 px-6 transition-all duration-200">
                                <i class="fas fa-save text-coffee-600 group-hover:text-krem-muted transition-colors"></i>
                                Simpan Draft
                            </button>
                            
                            <button type="submit" name="publish" class="flex items-center justify-center gap-2 bg-amber-soft text-coffee-900 hover:bg-amber-hover font-bold rounded-xl py-3 px-8 transition-all duration-200 shadow-lg shadow-amber-soft/20 hover:shadow-amber-soft/40 hover:-translate-y-0.5">
                                <i class="fas fa-paper-plane"></i>
                                Tambah & Publikasikan
                            </button>
                        </div>

                    </form>
                </div>
            </div>
            
        </div>
    </div>

    <!-- MODAL TAMBAH KATEGORI -->
    <div id="categoryModal" class="modal">
        <div class="modal-content bg-coffee-800 border border-coffee-700 rounded-2xl w-full max-w-md mx-4 shadow-2xl">
            <div class="relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-amber-soft to-amber-hover"></div>
                
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-bold text-white flex items-center gap-2">
                            <i class="fas fa-folder-plus text-amber-soft"></i>
                            Tambah Kategori Baru
                        </h3>
                        <button type="button" onclick="closeCategoryModal()" class="text-krem-muted hover:text-white transition">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <form action="" method="post" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-krem-muted mb-1">Nama Kategori <span class="text-amber-soft">*</span></label>
                            <input type="text" name="new_category_name" required 
                                class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft"
                                placeholder="Contoh: Espresso, Latte, Cold Brew">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-krem-muted mb-1">Deskripsi Kategori</label>
                            <textarea name="category_description" rows="3" 
                                class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 px-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft resize-none"
                                placeholder="Deskripsi singkat tentang kategori ini..."></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-krem-muted mb-1">Icon Kategori</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i class="bx bx-coffee-togo text-coffee-600"></i>
                                </div>
                                <input type="text" name="category_icon" 
                                    class="w-full bg-coffee-900 border border-coffee-700 rounded-xl py-2 pl-11 pr-4 text-white placeholder-coffee-600 focus:outline-none focus:border-amber-soft focus:ring-1 focus:ring-amber-soft"
                                    placeholder="bx-coffee-togo" value="bx-coffee-togo">
                            </div>
                            <p class="text-xs text-coffee-600 mt-1">Gunakan icon dari <a href="https://boxicons.com" target="_blank" class="text-amber-soft">Boxicons</a> (contoh: bx-coffee-togo, bx-meteor, bx-milk)</p>
                        </div>
                        
                        <div class="flex gap-3 pt-4">
                            <button type="button" onclick="closeCategoryModal()" 
                                class="flex-1 bg-coffee-900 border border-coffee-700 text-krem hover:text-white hover:bg-coffee-700 font-medium rounded-xl py-2 px-4 transition">
                                Batal
                            </button>
                            <button type="submit" name="add_category" 
                                class="flex-1 bg-amber-soft text-coffee-900 hover:bg-amber-hover font-bold rounded-xl py-2 px-4 transition">
                                Simpan Kategori
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        const modal = document.getElementById('categoryModal');
        
        function openCategoryModal() {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeCategoryModal() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Close modal when clicking outside
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeCategoryModal();
            }
        });
        
        // Preview image
        const imageInput = document.getElementById('imageInput');
        const previewContainer = document.getElementById('previewContainer');
        const previewImage = document.getElementById('previewImage');

        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    previewContainer.classList.remove('hidden');
                }
                reader.readAsDataURL(file);
            } else {
                previewContainer.classList.add('hidden');
                previewImage.src = '';
            }
        });
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>
    <?php include '../component/alert.php'; ?>
</body>
</html>