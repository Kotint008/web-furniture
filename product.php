<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Page/login.php");
    exit;
}

require './dbconnection.php';
$db = Database::getInstance();
$pdo = $db->getConnection();

// Handle form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate inputs
        $required = ['name', 'description', 'price', 'category', 'stock'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }

        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = floatval($_POST['price']);
        $category = trim($_POST['category']);
        $material = trim($_POST['material'] ?? '');
        $color = trim($_POST['color'] ?? '');
        $dimensions = trim($_POST['dimensions'] ?? '');
        $stock = intval($_POST['stock']);
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;

        // Handle file upload
        $imagePath = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/products/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Validate image
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            $fileType = mime_content_type($_FILES['image']['tmp_name']);
            
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception("Only JPG, PNG, and WEBP files are allowed.");
            }

            $fileName = uniqid() . '_' . str_replace(' ', '_', basename($_FILES['image']['name']));
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $imagePath = 'uploads/products/' . $fileName;
            } else {
                throw new Exception("Sorry, there was an error uploading your file.");
            }
        } else {
            throw new Exception("Product image is required.");
        }

        // Insert into database
        $stmt = $pdo->prepare("INSERT INTO Products (name, description, price, category, material, color, dimensions, stock_quantity, image_path, is_featured) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category, $material, $color, $dimensions, $stock, $imagePath, $is_featured]);

        $success = "Product added successfully!";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all products for listing
$products = [];
try {
    $stmt = $pdo->query("SELECT * FROM Products ORDER BY created_at DESC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Products Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUXORA FURNITURE | Manage Products</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --wood-dark: #5a3921;
            --wood-light: #b38b6d;
            --gold-accent: #d4af37;
            --cream-bg: #f9f5f0;
            --dark-text: #333;
            --light-text: #fff;
            --transition: all 0.3s ease;
        }

        /* ... [Keep all your existing dashboard styles] ... */

        /* Add Product Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1001;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal-content {
            background: white;
            border-radius: 8px;
            width: 90%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            transform: translateY(-20px);
            transition: var(--transition);
        }

        .modal-overlay.active .modal-content {
            transform: translateY(0);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .modal-title {
            font-size: 1.5rem;
            color: var(--wood-dark);
            font-weight: 600;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
            transition: var(--transition);
        }

        .close-modal:hover {
            color: var(--wood-dark);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--wood-dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: 'Poppins', sans-serif;
            transition: var(--transition);
            background: var(--cream-bg);
        }

        .form-control:focus {
            border-color: var(--wood-light);
            outline: none;
            box-shadow: 0 0 0 3px rgba(179, 139, 109, 0.2);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-upload-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-upload-label {
            display: block;
            padding: 30px;
            border: 2px dashed #ddd;
            border-radius: 6px;
            text-align: center;
            background: var(--cream-bg);
            transition: var(--transition);
            cursor: pointer;
        }

        .file-upload-label:hover {
            border-color: var(--wood-light);
        }

        .file-upload-icon {
            font-size: 2rem;
            color: var(--wood-light);
            margin-bottom: 10px;
        }

        .file-upload-text {
            color: #666;
        }

        .file-upload-preview {
            display: none;
            max-width: 100%;
            max-height: 200px;
            margin-top: 15px;
            border-radius: 4px;
        }

        .btn {
            padding: 12px 24px;
            background: var(--wood-dark);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            background: var(--wood-light);
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--gold-accent);
            color: var(--wood-dark);
        }

        .btn-primary:hover {
            background: #e0c060;
        }

        .btn-block {
            display: block;
            width: 100%;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-label {
            color: var(--wood-dark);
            cursor: pointer;
        }

        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .product-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            transition: var(--transition);
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .product-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--gold-accent);
            color: var(--wood-dark);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .product-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            background-color: var(--cream-bg);
        }

        .product-info {
            padding: 20px;
        }

        .product-name {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--wood-dark);
            font-size: 1.1rem;
        }

        .product-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: #666;
        }

        .product-price {
            font-weight: 700;
            color: var(--gold-accent);
            font-size: 1.2rem;
        }

        .product-stock {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .product-stock.low {
            background: #FFEBEE;
            color: #f44336;
        }

        .product-stock.medium {
            background: #FFF3E0;
            color: #FF9800;
        }

        .product-stock.high {
            background: #E8F5E9;
            color: #4CAF50;
        }

        .product-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-icon {
            padding: 8px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-edit {
            background: rgba(33, 150, 243, 0.1);
            color: #2196F3;
        }

        .btn-delete {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
        }

        .btn-add {
            margin-bottom: 20px;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .alert-success {
            background: #E8F5E9;
            color: #4CAF50;
            border-left: 4px solid #4CAF50;
        }

        .alert-error {
            background: #FFEBEE;
            color: #f44336;
            border-left: 4px solid #f44336;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .modal-content {
                width: 95%;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">LUXORA</div>
            <div class="admin-info">
                <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                <div>
                    <div class="admin-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                    <div class="admin-role">Administrator</div>
                </div>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li class="menu-item">
                <i class="fas fa-tachometer-alt"></i>
                <span class="menu-text">Dashboard</span>
            </li>
            <li class="menu-item active">
                <i class="fas fa-chair"></i>
                <span class="menu-text">Products</span>
            </li>
            <li class="menu-item">
                <i class="fas fa-shopping-bag"></i>
                <span class="menu-text">Orders</span>
            </li>
            <li class="menu-item">
                <i class="fas fa-users"></i>
                <span class="menu-text">Customers</span>
            </li>
            <li class="menu-item">
                <i class="fas fa-chart-line"></i>
                <span class="menu-text">Reports</span>
            </li>
            <li class="menu-item">
                <i class="fas fa-cog"></i>
                <span class="menu-text">Settings</span>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1 class="page-title">Manage Products</h1>
            <div class="user-actions">
                <i class="fas fa-bell notification-icon"></i>
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Display messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Add Product Button -->
        <button id="openModal" class="btn btn-primary btn-add">
            <i class="fas fa-plus"></i> Add New Product
        </button>

        <!-- Product Grid -->
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
            <div class="product-card">
                <?php if ($product['is_featured']): ?>
                    <div class="product-badge">Featured</div>
                <?php endif; ?>
                
                <div class="product-image" style="background-image: url('../<?php echo htmlspecialchars($product['image_path']); ?>')"></div>
                <div class="product-info">
                    <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                    <div class="product-meta">
                        <span><?php echo htmlspecialchars($product['category']); ?></span>
                        <span class="product-price">$<?php echo number_format($product['price'], 2); ?></span>
                    </div>
                    <div class="product-meta">
                        <span>Stock: 
                            <span class="product-stock <?php 
                                echo $product['stock_quantity'] < 5 ? 'low' : 
                                ($product['stock_quantity'] < 15 ? 'medium' : 'high'); 
                            ?>">
                                <?php echo $product['stock_quantity']; ?>
                            </span>
                        </span>
                        <span><?php echo htmlspecialchars($product['material']); ?></span>
                    </div>
                    <div class="product-actions">
                        <button class="btn-icon btn-edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-icon btn-delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Add Product Modal -->
        <div class="modal-overlay" id="productModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Add New Furniture Product</h3>
                    <button class="close-modal" id="closeModal">&times;</button>
                </div>
                
                <form action="products.php" method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="name" class="form-label">Product Name *</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description" class="form-label">Description *</label>
                            <textarea id="description" name="description" class="form-control" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="price" class="form-label">Price ($) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="stock" class="form-label">Stock Quantity *</label>
                            <input type="number" id="stock" name="stock" min="0" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category" class="form-label">Category *</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="Sofa">Sofa</option>
                                <option value="Chair">Chair</option>
                                <option value="Table">Table</option>
                                <option value="Bed">Bed</option>
                                <option value="Cabinet">Cabinet</option>
                                <option value="Shelving">Shelving</option>
                                <option value="Dining Set">Dining Set</option>
                                <option value="Office Furniture">Office Furniture</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="material" class="form-label">Material</label>
                            <input type="text" id="material" name="material" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="color" class="form-label">Color</label>
                            <input type="text" id="color" name="color" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="dimensions" class="form-label">Dimensions</label>
                            <input type="text" id="dimensions" name="dimensions" class="form-control" placeholder="W x H x D">
                        </div>
                        
                        <div class="form-group full-width">
                            <label class="form-label">Product Image *</label>
                            <div class="file-upload">
                                <input type="file" id="image" name="image" class="file-upload-input" accept="image/*" required>
                                <label for="image" class="file-upload-label">
                                    <div class="file-upload-icon">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                    </div>
                                    <div class="file-upload-text">Click to upload product image</div>
                                    <div class="file-upload-text small">(JPEG, PNG, or WEBP - Max 5MB)</div>
                                    <img id="imagePreview" class="file-upload-preview" src="" alt="Preview">
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="is_featured" name="is_featured">
                                <label for="is_featured" class="checkbox-label">Mark as featured product</label>
                            </div>
                        </div>
                        
                        <div class="form-group full-width">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-save"></i> Save Product
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Modal functionality
        const modal = document.getElementById('productModal');
        const openBtn = document.getElementById('openModal');
        const closeBtn = document.getElementById('closeModal');
        
        openBtn.addEventListener('click', () => {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
        
        closeBtn.addEventListener('click', () => {
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        });
        
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
        
        // Image preview
        const imageInput = document.getElementById('image');
        const imagePreview = document.getElementById('imagePreview');
        
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                
                reader.addEventListener('load', function() {
                    imagePreview.style.display = 'block';
                    imagePreview.src = this.result;
                });
                
                reader.readAsDataURL(file);
            }
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const price = parseFloat(document.getElementById('price').value);
            const stock = parseInt(document.getElementById('stock').value);
            const image = document.getElementById('image').files[0];
            
            if (price <= 0 || isNaN(price)) {
                alert('Please enter a valid price greater than 0');
                e.preventDefault();
                return false;
            }
            
            if (stock < 0 || isNaN(stock)) {
                alert('Stock quantity cannot be negative');
                e.preventDefault();
                return false;
            }
            
            if (!image) {
                alert('Please upload a product image');
                e.preventDefault();
                return false;
            }
            
            // Check file size (5MB max)
            if (image.size > 5 * 1024 * 1024) {
                alert('Image size must be less than 5MB');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
        
        // Sidebar menu active state
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelectorAll('.menu-item').forEach(i => {
                    i.classList.remove('active');
                });
                this.classList.add('active');
            });
        });
    </script>
</body>
</html>