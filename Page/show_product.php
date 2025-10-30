<?php
// START SESSION FIRST
session_start();
require_once '../dbconnection.php';

$roomType = isset($_GET['room']) ? trim($_GET['room']) : null;
$categoryName = isset($_GET['category']) ? trim($_GET['category']) : null;

$user = null;
try {
    $host = 'localhost';
    $dbname = 'furniture_platform';
    $username = 'root';
    $password = '';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if ($roomType) {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.category_id 
            WHERE FIND_IN_SET(:room, p.room_types) > 0
            ORDER BY p.product_id DESC
        ");
        $stmt->execute(['room' => $roomType]);
    } elseif ($categoryName) {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.category_id 
            WHERE c.name LIKE :category
            ORDER BY p.product_id DESC
        ");
        $stmt->execute(['category' => '%' . $categoryName . '%']);
    } else {
        $stmt = $pdo->query("
            SELECT p.*, c.name AS category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.category_id 
            ORDER BY p.product_id DESC
        ");
    }

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUXORA FURNITURE |
        <?php echo $roomType ? htmlspecialchars($roomType) : ($categoryName ? htmlspecialchars($categoryName) : 'Premium Collection'); ?>
    </title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Montserrat:wght@300;500;700&display=swap"
        rel="stylesheet">
    <style>
        /* Quick View Modal Styles */
        .quick-view-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.85);
            z-index: 1000;
            overflow-y: auto;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .quick-view-modal.active {
            display: flex;
            opacity: 1;
            justify-content: center;
            align-items: center;
        }
        
        .quick-view-content {
            background-color: #fff;
            width: 90%;
            max-width: 1000px;
            border-radius: 8px;
            overflow: hidden;
            position: relative;
            transform: translateY(50px);
            transition: transform 0.3s ease;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .quick-view-modal.active .quick-view-content {
            transform: translateY(0);
        }
        
        .close-quick-view {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #fff;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .quick-view-body {
            display: flex;
            flex-direction: column;
        }
        
        @media (min-width: 768px) {
            .quick-view-body {
                flex-direction: row;
            }
        }
        
        .quick-view-image {
            flex: 1;
            position: relative;
        }
        
        .quick-view-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            min-height: 300px;
        }
        
        .quick-view-details {
            flex: 1;
            padding: 25px;
        }
        
        .quick-view-title {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            margin-bottom: 10px;
            color: #2C2C2C;
        }
        
        .quick-view-category {
            color: #7a7a7a;
            font-size: 14px;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .quick-view-price {
            font-size: 22px;
            font-weight: bold;
            color: #2C2C2C;
            margin-bottom: 20px;
        }
        
        .quick-view-description {
            margin-bottom: 20px;
            line-height: 1.6;
            color: #555;
        }
        
        .quick-view-meta {
            margin-bottom: 20px;
        }
        
        .quick-view-meta div {
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .quick-view-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 25px;
        }
        
        .quick-view-btn {
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .view-details-btn {
            background-color: #2C2C2C;
            color: white;
        }
        
        .view-details-btn:hover {
            background-color: #1a1a1a;
        }
        
        .quick-view-color-selector {
            margin: 20px 0;
        }
        
        .color-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #2C2C2C;
        }
        
        .quick-view-color-options {
            display: flex;
            gap: 10px;
        }
        
        .quick-view-color-option {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            position: relative;
            border: 2px solid transparent;
            transition: all 0.2s ease;
        }
        
        .quick-view-color-option.selected {
            border-color: #2C2C2C;
            transform: scale(1.1);
        }
        
        .quick-view-color-option .color-tooltip {
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #2C2C2C;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s ease;
            margin-bottom: 5px;
        }
        
        .quick-view-color-option:hover .color-tooltip {
            opacity: 1;
            visibility: visible;
        }
        
        .quick-view-loading {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 400px;
        }
        
        .quick-view-loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #2C2C2C;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Quick view button on product cards */
        .quick-view-btn-trigger {
            position: absolute;
            top: 15px;
            right: 15px;
            background: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 2;
        }
        
        .product-card:hover .quick-view-btn-trigger {
            opacity: 1;
        }
        
        /* Responsive adjustments */
        @media (max-width: 767px) {
            .quick-view-content {
                width: 95%;
                margin: 20px auto;
            }
            
            .quick-view-details {
                padding: 15px;
            }
            
            .quick-view-title {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>
    <!-- Header Section -->
    <header>
       <div class="header-left">
            <img src="../Image/Logo.png" alt="Logo" class="logo">
            <div class="search-container">
                <form action="search.php" method="get">
                    <input type="text" name="q" placeholder="What are you looking for?">
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>
        </div>
        <div class="header-right">
            <?php if (isset($_SESSION['user_id']) && !empty($user)): ?>
                <div class="user-dropdown">
                    <a href="../Page/Profile_page.php" class="user-account">
                        <i class="fa-solid fa-user"></i>
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        <i class="fa-solid fa-caret-down"></i>
                    </a>
                    <div class="dropdown-content">
                        <a href="../Page/Profile_page.php">My Account</a>
                        <a href="../Page/order_details.php">Order History</a>
                        <a href="../logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="../Page/login.php">
                    <i class="fa-solid fa-user"></i>Log in / Sign up
                </a>
            <?php endif; ?>
            <a href="cart.php" class="cart-link">
                <i class="fa-solid fa-cart-shopping"></i> Cart
                <span id="cart-count" class="cart-count">
                    <?php echo isset($cartItems) && count($cartItems) > 0 ? count($cartItems) : ''; ?>
                </span>
            </a>
        </div>
    </header>

     <div class="nav">
        <button class="tab active" data-target="rooms">Rooms</button>
        <button class="tab" data-target="products">Products</button>
        <a href="Webpage.php#promotion" class="tab" id="promo-tab">Offer & Promotion</a>
        <a href="ocassion_event.php" class="tab">OccasionEvent</a>
        <a href="contact_us.php" class="tab">Contact Us</a>
    </div>

    <div id="rooms" class="section active gallery">
        <div class="gallery-item"><a href="../Page/show_product.php?room=Study Room"><img
                    src="../Image/Room/p4.avif"></a>
            <p>Study Room</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Garden Balcony"><img
                    src="../Image/Room/p10.avif"></a>
            <p>Garden & Balcony</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Office Room"><img
                    src="../Image/Room/p1.avif"></a>
            <p>Office Room</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Bedroom"><img src="../Image/Room/p2.avif"></a>
            <p>Bedroom</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Kid Room"><img src="../Image/Room/p4.avif"></a>
            <p>Kid Room</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Kitchen"><img src="../Image/Room/p7.avif"></a>
            <p>Kitchen</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Dining"><img src="../Image/Room/p8.avif"></a>
            <p>Dining</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Main Entrance"><img
                    src="../Image/Room/p9.webp"></a>
            <p>Main Entrance</p>
        </div>
    </div>

    <!-- Products Gallery -->
    <div id="products" class="section gallery">
        <div class="gallery-item"><a href="show_product.php?category=Chairs"><img src="../Image/Product/p1.png">
                <p>Chairs</p>
            </a></div>
        <div class="gallery-item"><a href="show_product.php?category=Beds"><img src="../Image/Product/p2.png">
                <p>Beds</p>
            </a></div>
        <div class="gallery-item"><a href="show_product.php?category=Sofas"><img src="../Image/Product/p3.png">
                <p>Sofas</p>
            </a></div>
        <div class="gallery-item"><a href="show_product.php?category=Lamps"><img src="../Image/Product/i1.png">
                <p>Lamps</p>
            </a></div>
        <div class="gallery-item"><a href="show_product.php?category=Cabinets"><img src="../Image/Product/p10.png">
                <p>Cabinets</p>
            </a></div>
        <div class="gallery-item"><a href="show_product.php?category=Tables"><img src="../Image/Product/p4.png">
                <p>Tables</p>
            </a></div>
        <div class="gallery-item"><a href="show_product.php?category=Storages"><img src="../Image/Product/p11.png">
                <p>Storages</p>
            </a></div>
        <div class="gallery-item"><a href="show_product.php?category=Benches"><img src="../Image/Product/p14.png">
                <p>Benches</p>
            </a></div>
    </div>

    <div class="scroll-down">
        <i class="fas fa-chevron-down"></i>
    </div>

    <!-- Quick View Modal -->
    <div class="quick-view-modal" id="quickViewModal">
        <div class="quick-view-content">
            <div class="close-quick-view" id="closeQuickView">
                <i class="fas fa-times"></i>
            </div>
            <div class="quick-view-body" id="quickViewContent">
                <div class="quick-view-loading">
                    <div class="quick-view-loading-spinner"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Container -->
    <div class="container">
        <!-- Breadcrumbs -->
        <div class="luxury-breadcrumbs">
            <a href="../Page/Webpage.php">Home</a>
            <a href="#">Collections</a>
            <a href="../Page/show_product.php">All Products</a>
            <?php if ($roomType || $categoryName): ?>
                <a href="../Page/show_product.php">
                    <?php echo $roomType ? htmlspecialchars($roomType) : htmlspecialchars($categoryName); ?>
                </a>
            <?php endif; ?>
        </div>

        <!-- Page Title -->
        <h1 class="collection-title">
            <?php
            if ($roomType) {
                echo htmlspecialchars($roomType) . " Collection";
            } elseif ($categoryName) {
                echo htmlspecialchars($categoryName) . " Furniture";
            } else {
                echo "All Products";
            }
            ?>
        </h1>

        <!-- Product Controls -->
        <div class="luxury-controls">
            <div class="results-count">Showing <?php echo count($products); ?> products</div>
            <div class="view-sort">
                <select class="sort-select" id="sortProducts">
                    <option value="featured">Sort by: Featured</option>
                    <option value="price-low">Price: Low to High</option>
                    <option value="price-high">Price: High to Low</option>
                    <option value="newest">Newest Arrivals</option>
                    <option value="category">By Category</option>
                </select>
            </div>
        </div>

        <!-- Product Grid -->
        <?php if (!empty($products)): ?>
            <div class="luxury-products" id="productsContainer">
                <?php foreach ($products as $product): ?>
                    <div class="product-card" data-id="<?php echo $product['product_id']; ?>"
                        data-price="<?php echo $product['price']; ?>"
                        data-category="<?php echo htmlspecialchars(strtolower($product['category_name'])); ?>">
                        <?php if ($product['stock_quantity'] < 5): ?>
                            <div class="product-badge">Low Stock</div>
                        <?php endif; ?>
                        <div class="product-media">
                            <img src="<?php echo htmlspecialchars('../' . $product['image_url']); ?>"
                                alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                            <div class="quick-view-btn-trigger" data-product-id="<?php echo $product['product_id']; ?>">
                                <i class="fas fa-eye"></i>
                            </div>
                        </div>
                        <div class="product-info">
                            <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="product-price">
                                <span class="current-price"><?php echo number_format($product['price'], ); ?> MMK</span>
                            </div>
                            <div class="luxora-color-selector">
                                <span class="color-label">Select finish:</span>
                                <div class="color-options">
                                    <div class="color-option" data-color="walnut" style="background-color: #773F1A">
                                        <span class="color-name">Walnut</span>
                                    </div>
                                    <div class="color-option" data-color="ebony" style="background-color: #2C2C2C">
                                        <span class="color-name">Ebony</span>
                                    </div>
                                    <div class="color-option" data-color="oak" style="background-color: #C19A6B">
                                        <span class="color-name">Oak</span>
                                    </div>
                                    <div class="color-option" data-color="white" style="background-color: #F5F5F5">
                                        <span class="color-name">White</span>
                                    </div>
                                </div>
                            </div>
                            <div class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 100) . '...'); ?>
                            </div>
                            <div class="product-details">
                                <strong>Room:</strong> <?php echo htmlspecialchars($product['room_types']); ?><br>
                                <strong>Stock:</strong> <?php echo htmlspecialchars($product['stock_quantity']); ?>
                            </div>
                            <div class="product-actions">
                                <button class="wishlist-btn" data-id="<?php echo $product['product_id']; ?>">
                                    <i class="far fa-heart"></i>
                                </button>
                                <form method="POST" action="add_to_cart.php" class="add-to-cart-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <div class="quantity-group">
                                        <button type="button" class="qty-btn minus">−</button>
                                        <input type="number" name="quantity" value="1" min="1" class="qty-input" readonly>
                                        <button type="button" class="qty-btn plus">+</button>
                                    </div>
                                    <button type="submit" class="btn-add-to-cart">
                                        <i class="fa fa-cart-plus"></i> Add to Cart
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="icon"><i class="fa-regular fa-face-frown-open"></i></div>
                <p>No products found for
                    <?php echo $roomType ? htmlspecialchars($roomType) : htmlspecialchars($categoryName); ?>.
                </p>
                <p class="subtext">Please check back later or browse our other collections.</p>
                <a href="../Page/Webpage.php" class="btn">Return to Collections</a>
            </div>
        <?php endif; ?>

        <!-- Pagination -->
        <div class="luxury-pagination">
            <button class="page-btn"><i class="fas fa-chevron-left"></i></button>
            <button class="page-btn active">1</button>
            <button class="page-btn">2</button>
            <button class="page-btn">3</button>
            <button class="page-btn"><i class="fas fa-chevron-right"></i></button>
        </div>
    </div>

    <!-- Newsletter Section -->
    <section class="newsletter">
        <div class="container">
            <div class="newsletter-content">
                <h2 class="section-title">Stay Updated</h2>
                <p>Subscribe to our newsletter for exclusive offers, new arrivals, and design inspiration.</p>
                <form class="newsletter-form">
                    <input type="email" placeholder="Your email address">
                    <button type="submit">Subscribe</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3>LUXORA</h3>
                    <p>Crafting timeless furniture for modern homes since 2010.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-pinterest-p"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h3>Shop</h3>
                    <ul class="footer-links">
                        <li><a href="show_product.php?room=Living Room">Living Room</a></li>
                        <li><a href="show_product.php?room=Bedroom">Bedroom</a></li>
                        <li><a href="show_product.php?room=Dining Room">Dining Room</a></li>
                        <li><a href="show_product.php?room=Office">Office</a></li>
                        <li><a href="show_product.php?room=Outdoor">Outdoor</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Company</h3>
                    <ul class="footer-links">
                        <li><a href="#">About Us</a></li>
                        <li><a href="#">Our Story</a></li>
                        <li><a href="#">Sustainability</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Press</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">FAQs</a></li>
                        <li><a href="#">Shipping</a></li>
                        <li><a href="#">Returns</a></li>
                        <li><a href="#">Care Guide</a></li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                &copy; 2023 LUXORA Furniture. All rights reserved.
            </div>
        </div>
    </footer>

    <script src="../Js/style.js"></script>
    <script>
        // Quick View Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const quickViewModal = document.getElementById('quickViewModal');
            const quickViewContent = document.getElementById('quickViewContent');
            const closeQuickView = document.getElementById('closeQuickView');
            
            // Open quick view modal
            document.querySelectorAll('.quick-view-btn-trigger').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const productId = this.getAttribute('data-product-id');
                    openQuickView(productId);
                });
            });
            
            // Close quick view modal
            closeQuickView.addEventListener('click', function() {
                closeQuickViewModal();
            });
            
            // Close modal when clicking outside content
            quickViewModal.addEventListener('click', function(e) {
                if (e.target === quickViewModal) {
                    closeQuickViewModal();
                }
            });
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && quickViewModal.classList.contains('active')) {
                    closeQuickViewModal();
                }
            });
            
            function openQuickView(productId) {
                // Show loading state
                quickViewContent.innerHTML = `
                    <div class="quick-view-loading">
                        <div class="quick-view-loading-spinner"></div>
                    </div>
                `;
                
                // Show modal
                quickViewModal.classList.add('active');
                document.body.style.overflow = 'hidden';
                
                // Fetch product data
                fetch(`get_product_details.php?id=${productId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(product => {
                        if (product.success) {
                            renderQuickView(product.data);
                        } else {
                            showQuickViewError('Product not found');
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching product details:', error);
                        showQuickViewError('Error loading product details');
                    });
            }
            
            function closeQuickViewModal() {
                quickViewModal.classList.remove('active');
                document.body.style.overflow = 'auto';
                
                // Clear content after animation completes
                setTimeout(() => {
                    quickViewContent.innerHTML = `
                        <div class="quick-view-loading">
                            <div class="quick-view-loading-spinner"></div>
                        </div>
                    `;
                }, 300);
            }
            
            function renderQuickView(product) {
                quickViewContent.innerHTML = `
                    <div class="quick-view-image">
                        <img src="../${product.image_url}" alt="${product.name}">
                    </div>
                    <div class="quick-view-details">
                        <div class="quick-view-category">${product.category_name}</div>
                        <h2 class="quick-view-title">${product.name}</h2>
                        <div class="quick-view-price">${formatPrice(product.price)} MMK</div>
                        
                        <div class="quick-view-description">
                            ${product.description}
                        </div>
                        
                        <div class="quick-view-meta">
                            <div><strong>Room Types:</strong> ${product.room_types}</div>
                            <div><strong>Stock:</strong> ${product.stock_quantity} available</div>
                            <div><strong>Dimensions:</strong> ${product.dimensions || 'N/A'}</div>
                            <div><strong>Weight:</strong> ${product.weight || 'N/A'}</div>
                            <div><strong>Material:</strong> ${product.material || 'N/A'}</div>
                        </div>
                        
                        <div class="quick-view-color-selector">
                            <span class="color-label">Select finish:</span>
                            <div class="quick-view-color-options">
                                <div class="quick-view-color-option selected" data-color="walnut" style="background-color: #773F1A">
                                    <div class="color-tooltip">Walnut</div>
                                </div>
                                <div class="quick-view-color-option" data-color="ebony" style="background-color: #2C2C2C">
                                    <div class="color-tooltip">Ebony</div>
                                </div>
                                <div class="quick-view-color-option" data-color="oak" style="background-color: #C19A6B">
                                    <div class="color-tooltip">Oak</div>
                                </div>
                                <div class="quick-view-color-option" data-color="white" style="background-color: #F5F5F5">
                                    <div class="color-tooltip">White</div>
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST" action="add_to_cart.php" class="add-to-cart-form">
                            <input type="hidden" name="product_id" value="${product.product_id}">
                            <div class="quantity-group">
                                <button type="button" class="qty-btn minus">−</button>
                                <input type="number" name="quantity" value="1" min="1" class="qty-input" readonly>
                                <button type="button" class="qty-btn plus">+</button>
                            </div>
                            
                            <div class="quick-view-actions">
                                <button type="submit" class="quick-view-btn btn-add-to-cart">
                                    <i class="fa fa-cart-plus"></i> Add to Cart
                                </button>
                                <a href="product_detail.php?id=${product.product_id}" class="quick-view-btn view-details-btn">
                                    <i class="fa fa-info-circle"></i> View Full Details
                                </a>
                            </div>
                        </form>
                    </div>
                `;
                
                // Initialize color selection
                initQuickViewColorSelection();
                
                // Initialize quantity controls
                initQuickViewQuantityControls();
                
                // Initialize add to cart form
                initQuickViewAddToCart();
            }
            
            function showQuickViewError(message) {
                quickViewContent.innerHTML = `
                    <div class="quick-view-details" style="width: 100%; text-align: center; padding: 40px;">
                        <i class="fas fa-exclamation-circle" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                        <h3>${message}</h3>
                        <p>Please try again later.</p>
                        <button class="quick-view-btn" onclick="closeQuickViewModal()" style="margin-top: 20px;">
                            Close
                        </button>
                    </div>
                `;
            }
            
            function formatPrice(price) {
                return new Intl.NumberFormat().format(price);
            }
            
            function initQuickViewColorSelection() {
                const colorOptions = quickViewContent.querySelectorAll('.quick-view-color-option');
                
                colorOptions.forEach(option => {
                    option.addEventListener('click', function() {
                        colorOptions.forEach(el => el.classList.remove('selected'));
                        this.classList.add('selected');
                    });
                });
            }
            
            function initQuickViewQuantityControls() {
                const minusBtn = quickViewContent.querySelector('.qty-btn.minus');
                const plusBtn = quickViewContent.querySelector('.qty-btn.plus');
                const qtyInput = quickViewContent.querySelector('.qty-input');
                
                if (minusBtn && plusBtn && qtyInput) {
                    minusBtn.addEventListener('click', () => {
                        let currentValue = parseInt(qtyInput.value);
                        if (currentValue > 1) {
                            qtyInput.value = currentValue - 1;
                        }
                    });
                    
                    plusBtn.addEventListener('click', () => {
                        let currentValue = parseInt(qtyInput.value);
                        qtyInput.value = currentValue + 1;
                    });
                }
            }
            
            function initQuickViewAddToCart() {
                const form = quickViewContent.querySelector('.add-to-cart-form');
                
                if (form) {
                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        
                        const formData = new FormData(this);
                        const submitBtn = this.querySelector('button[type="submit"]');
                        const originalText = submitBtn.innerHTML;
                        
                        // Show loading state
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
                        submitBtn.disabled = true;
                        
                        fetch('add_to_cart.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                submitBtn.innerHTML = '<i class="fas fa-check"></i> Added';
                                updateCartCount();
                                showNotification('Product added to cart', 'success');
                                
                                // Close quick view after a short delay
                                setTimeout(() => {
                                    closeQuickViewModal();
                                }, 1500);
                            } else {
                                submitBtn.innerHTML = originalText;
                                showNotification(data.message || 'Error adding to cart', 'error');
                                
                                if (data.message.includes('login')) {
                                    window.location.href = '../Page/login.php?redirect=' + encodeURIComponent(window.location.href);
                                }
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            submitBtn.innerHTML = originalText;
                            showNotification('An error occurred', 'error');
                        })
                        .finally(() => {
                            setTimeout(() => {
                                if (submitBtn.innerHTML.includes('Added')) return;
                                submitBtn.innerHTML = originalText;
                                submitBtn.disabled = false;
                            }, 2000);
                        });
                    });
                }
            }
        });

        // The rest of your existing JavaScript code (quantity controls, add to cart, etc.)
        // Quantity increment/decrement functionality
        document.querySelectorAll('.quantity-group').forEach(group => {
            const minusBtn = group.querySelector('.minus');
            const plusBtn = group.querySelector('.plus');
            const qtyInput = group.querySelector('.qty-input');

            minusBtn.addEventListener('click', () => {
                let currentValue = parseInt(qtyInput.value);
                if (currentValue > 1) {
                    qtyInput.value = currentValue - 1;
                }
            });

            plusBtn.addEventListener('click', () => {
                let currentValue = parseInt(qtyInput.value);
                qtyInput.value = currentValue + 1;
            });
        });

        // Add to cart form submission
        document.querySelectorAll('.add-to-cart-form').forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;

                // Show loading state
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
                submitBtn.disabled = true;

                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            submitBtn.innerHTML = '<i class="fas fa-check"></i> Added';
                            updateCartCount();
                            showNotification('Product added to cart', 'success');
                        } else {
                            submitBtn.innerHTML = originalText;
                            showNotification(data.message || 'Error adding to cart', 'error');

                            if (data.message.includes('login')) {
                                window.location.href = '../Page/login.php?redirect=' + encodeURIComponent(window.location.href);
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        submitBtn.innerHTML = originalText;
                        showNotification('An error occurred', 'error');
                    })
                    .finally(() => {
                        setTimeout(() => {
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        }, 2000);
                    });
            });
        });

        // Function to update cart count display
        async function updateCartCount() {
            try {
                const response = await fetch('get_cart_count.php');
                const data = await response.json();

                if (data.success) {
                    const cartCountElements = document.querySelectorAll('.cart-count');
                    cartCountElements.forEach(el => {
                        if (data.count > 0) {
                            el.textContent = data.count;
                            el.style.display = 'inline';
                        } else {
                            el.textContent = '';
                            el.style.display = 'none';
                        }
                    });
                }
            } catch (error) {
                console.error('Error updating cart count:', error);
            }
        }

        // Initialize cart count on page load
        document.addEventListener('DOMContentLoaded', updateCartCount);

        // Notification function
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.classList.add('show');
                setTimeout(() => {
                    notification.classList.remove('show');
                    setTimeout(() => notification.remove(), 500);
                }, 3000);
            }, 10);
        }

        // Sorting functionality
        document.getElementById('sortProducts').addEventListener('change', function () {
            const sortValue = this.value;
            const productsContainer = document.getElementById('productsContainer');
            const productCards = Array.from(productsContainer.querySelectorAll('.product-card'));

            productCards.sort((a, b) => {
                const priceA = parseFloat(a.dataset.price);
                const priceB = parseFloat(b.dataset.price);
                const categoryA = a.dataset.category;
                const categoryB = b.dataset.category;
                const idA = parseInt(a.dataset.id);
                const idB = parseInt(b.dataset.id);

                switch (sortValue) {
                    case 'price-low':
                        return priceA - priceB;
                    case 'price-high':
                        return priceB - priceA;
                    case 'newest':
                        return idB - idA; // Assuming higher IDs are newer
                    case 'category':
                        return categoryA.localeCompare(categoryB);
                    default: // 'featured' or default
                        return 0; // Keep original order
                }
            });

            // Clear container
            while (productsContainer.firstChild) {
                productsContainer.removeChild(productsContainer.firstChild);
            }

            // Append sorted products
            productCards.forEach(card => {
                productsContainer.appendChild(card);
            });
        });

        // Tab switching functionality
        document.addEventListener('DOMContentLoaded', function () {
            const tabs = document.querySelectorAll('.tab');
            const sections = document.querySelectorAll('.section');

            tabs.forEach(tab => {
                tab.addEventListener('click', function () {
                    const target = this.dataset.target;

                    // Remove active class from all tabs and sections
                    tabs.forEach(t => t.classList.remove('active'));
                    sections.forEach(s => s.classList.remove('active'));

                    // Add active class to clicked tab and corresponding section
                    this.classList.add('active');
                    if (target) {
                        document.getElementById(target).classList.add('active');
                    }
                });
            });

            // Scroll down button functionality
            document.querySelector('.scroll-down').addEventListener('click', function () {
                window.scrollBy({
                    top: window.innerHeight - 100,
                    behavior: 'smooth'
                });
            });
        });

        // Color Selection Logic
        document.querySelectorAll('.color-option').forEach(option => {
            option.addEventListener('click', function () {
                // Remove selected class from siblings
                this.parentNode.querySelectorAll('.color-option').forEach(el => {
                    el.classList.remove('selected');
                });

                // Add selected class to clicked option
                this.classList.add('selected');

                // You could store the selected color in a data attribute
                this.closest('.product-card').dataset.selectedColor = this.dataset.color;

                // Optional: Show selected color name
                const colorName = this.querySelector('.color-name').textContent;
                console.log(`Selected color: ${colorName}`);
            });
        });

        // Initialize first color as selected by default
        document.querySelectorAll('.color-options').forEach(container => {
            container.querySelector('.color-option').classList.add('selected');
        });
    </script>
</body>

</html>