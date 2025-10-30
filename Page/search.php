 <?php
// THIS MUST BE THE VERY FIRST LINE IN YOUR FILE
session_start();

$user = null;
if (isset($_SESSION['user_id'])) {
    try {
        $host = 'localhost';
        $dbname = 'furniture_platform';
        $username = 'root';
        $password = '';

        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get search query
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

// If no query, redirect to homepage
if (empty($query)) {
    header("Location: index.php");
    exit();
}

// Prepare and execute search query
$searchTerm = "%$query%";

// Check if the 'tags' column exists before including it in the query
$stmt = $pdo->prepare("SHOW COLUMNS FROM products LIKE 'tags'");
$stmt->execute();
$tagsColumnExists = $stmt->fetch(PDO::FETCH_ASSOC);

if ($tagsColumnExists) {
    // If tags column exists, include it in the search
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            WHERE p.name LIKE :query 
            OR p.description LIKE :query 
            OR c.name LIKE :query 
            OR p.tags LIKE :query
            ORDER BY p.name";
} else {
    // If tags column doesn't exist, exclude it from the search
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.category_id 
            WHERE p.name LIKE :query 
            OR p.description LIKE :query 
            OR c.name LIKE :query 
            ORDER BY p.name";
}

$stmt = $pdo->prepare($sql);
$stmt->bindParam(':query', $searchTerm, PDO::PARAM_STR);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get result count
$resultCount = count($results);

// Get user info if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

// Get cart count
$cartCount = 0;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $cartData = $stmt->fetch(PDO::FETCH_ASSOC);
        $cartCount = $cartData['count'];
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
    }
}

?>

<!DOCTYPE html>
<html lang="en">



<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>IKEA Style Page</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css">
    <script src="../Js/cart.js"></script>
</head>
<style>
    /* Search Results Page Specific Styles */
    .search-header {
        text-align: center;
        margin: 2rem 0 3rem;
        padding: 2rem;
        background: linear-gradient(135deg, #f8f5f0 0%, #f0ebe3 100%);
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    }

    .search-header h1 {
        font-size: 2.5rem;
        color: #2c3e50;
        margin-bottom: 1rem;
        font-weight: 600;
    }

    .results-count {
        font-size: 1.2rem;
        color: #7f8c8d;
    }

    .search-query {
        color: #e67e22;
        font-weight: 600;
        font-style: italic;
    }

    /* Luxury Controls (Filters and Sorting) */
    .luxury-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding: 1.5rem;
        background-color: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }

    .view-sort {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .sort-select {
        padding: 0.8rem 1.2rem;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        background-color: #fff;
        color: #2c3e50;
        font-size: 0.95rem;
        cursor: pointer;
        transition: all 0.3s ease;
        appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232c3e50' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 1rem center;
        background-size: 1em;
        padding-right: 3rem;
    }

    .sort-select:focus {
        outline: none;
        border-color: #e67e22;
        box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.1);
    }

    /* Results Grid */
    .results-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 2rem;
        margin-bottom: 3rem;
    }

    .product-card {
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        position: relative;
        display: flex;
        flex-direction: column;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1);
    }

    .product-badge {
        position: absolute;
        top: 1rem;
        left: 1rem;
        background: #e74c3c;
        color: white;
        padding: 0.4rem 0.8rem;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 600;
        z-index: 2;
    }

    .product-media {
        position: relative;
        overflow: hidden;
        aspect-ratio: 4/3;
    }

    .product-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .product-card:hover .product-image {
        transform: scale(1.05);
    }

    .quick-view-btn-trigger {
        position: absolute;
        bottom: 1rem;
        right: 1rem;
        background: rgba(255, 255, 255, 0.9);
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        transform: translateY(10px);
        transition: all 0.3s ease;
        z-index: 3;
    }

    .product-card:hover .quick-view-btn-trigger {
        opacity: 1;
        transform: translateY(0);
    }

    .quick-view-btn-trigger:hover {
        background: #fff;
        color: #e67e22;
    }

    .product-info {
        padding: 1.5rem;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .product-category {
        font-size: 0.85rem;
        color: #95a5a6;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
    }

    .product-name {
        font-size: 1.25rem;
        color: #2c3e50;
        margin-bottom: 0.75rem;
        font-weight: 600;
        line-height: 1.3;
    }

    .product-price {
        font-size: 1.5rem;
        color: #e67e22;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .product-description {
        color: #7f8c8d;
        line-height: 1.5;
        margin-bottom: 1.5rem;
        flex-grow: 1;
    }

    .product-actions {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .wishlist-btn {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        width: 45px;
        height: 45px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .wishlist-btn:hover {
        background: #fff5f5;
        border-color: #f8d7da;
        color: #e67e22;
    }

    .add-to-cart-form {
        flex-grow: 1;
    }

    .btn-add-to-cart {
        background: #2c3e50;
        color: white;
        border: none;
        border-radius: 8px;
        padding: 0.75rem 1.25rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        width: 100%;
        height: 45px;
    }

    .btn-add-to-cart:hover {
        background: #e67e22;
        transform: translateY(-2px);
    }

    /* No Results State */
    .no-results {
        text-align: center;
        padding: 4rem 2rem;
        background: #f8f9fa;
        border-radius: 12px;
        margin: 3rem 0;
    }

    .no-results i {
        font-size: 4rem;
        color: #bdc3c7;
        margin-bottom: 1.5rem;
    }

    .no-results h2 {
        font-size: 1.8rem;
        color: #2c3e50;
        margin-bottom: 1rem;
    }

    .no-results p {
        font-size: 1.1rem;
        color: #7f8c8d;
        margin-bottom: 2rem;
    }

    .search-suggestions {
        max-width: 600px;
        margin: 0 auto;
    }

    .suggestion-title {
        font-size: 1.2rem;
        color: #2c3e50;
        margin-bottom: 1rem;
    }

    .suggestion-list {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 1rem;
        list-style: none;
        padding: 0;
    }

    .suggestion-list li a {
        background: #fff;
        padding: 0.75rem 1.5rem;
        border-radius: 25px;
        color: #e67e22;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        display: inline-block;
    }

    .suggestion-list li a:hover {
        background: #e67e22;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(230, 126, 34, 0.3);
    }

    /* Breadcrumbs */
    .luxury-breadcrumbs {
        display: flex;
        align-items: center;
        padding: 1.5rem 0;
        margin-bottom: 1rem;
        font-size: 0.9rem;
    }

    .luxury-breadcrumbs a {
        color: #7f8c8d;
        text-decoration: none;
        transition: color 0.3s ease;
        position: relative;
        padding-right: 1.5rem;
        margin-right: 1rem;
    }

    .luxury-breadcrumbs a:not(:last-child):after {
        content: "›";
        position: absolute;
        right: 0;
        color: #bdc3c7;
    }

    .luxury-breadcrumbs a:hover {
        color: #e67e22;
    }

    .luxury-breadcrumbs a:last-child {
        color: #e67e22;
        font-weight: 500;
    }

    /* Notification Styles */
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 1000;
        opacity: 0;
        transform: translateX(100px);
        transition: all 0.5s ease;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .notification.show {
        opacity: 1;
        transform: translateX(0);
    }

    .notification.success {
        background: #27ae60;
    }

    .notification.error {
        background: #e74c3c;
    }

    /* Responsive Design */
    @media (max-width: 992px) {
        .results-grid {
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }
    }

    @media (max-width: 768px) {
        .luxury-controls {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }

        .search-header h1 {
            font-size: 2rem;
        }

        .results-grid {
            grid-template-columns: repeat(auto-fill, minmax(100%, 1fr));
        }

        .product-actions {
            flex-direction: column;
        }

        .wishlist-btn {
            width: 100%;
        }
    }

    @media (max-width: 576px) {
        .search-header {
            padding: 1.5rem;
        }

        .search-header h1 {
            font-size: 1.75rem;
        }

        .no-results {
            padding: 2rem 1rem;
        }

        .no-results i {
            font-size: 3rem;
        }

        .suggestion-list {
            flex-direction: column;
            align-items: center;
        }

        .suggestion-list li {
            width: 100%;
            text-align: center;
        }

        .suggestion-list li a {
            display: block;
            width: 100%;
            box-sizing: border-box;
        }
    }

    /* Animation for cart count */
    .cart-count {
        transition: transform 0.3s ease;
    }

    /* Search suggestions dropdown */
    .search-container {
        position: relative;
    }

    .search-suggestions {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border-radius: 0 0 8px 8px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        z-index: 100;
        display: none;
        max-height: 300px;
        overflow-y: auto;
    }

    .search-suggestions ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .search-suggestions li {
        border-bottom: 1px solid #f1f2f6;
    }

    .search-suggestions li:last-child {
        border-bottom: none;
    }

    .search-suggestions a {
        display: block;
        padding: 0.75rem 1rem;
        color: #2c3e50;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .search-suggestions a:hover {
        background: #f8f9fa;
        color: #e67e22;
    }

    /* Quick View */
    /* Quick View Modal Styles */
    .quick-view-modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow-y: auto;
        background-color: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(2px);
    }

    .quick-view-content {
        background-color: #fff;
        margin: 5% auto;
        padding: 2rem;
        border-radius: 12px;
        max-width: 900px;
        display: flex;
        flex-wrap: wrap;
        gap: 2rem;
        position: relative;
    }

    .quick-view-close {
        position: absolute;
        top: 1rem;
        right: 1rem;
        font-size: 2rem;
        cursor: pointer;
    }

    .quick-view-body {
        display: flex;
        flex-wrap: wrap;
        gap: 2rem;
        width: 100%;
    }

    .quick-view-body img {
        max-width: 400px;
        width: 100%;
        object-fit: cover;
        border-radius: 12px;
    }

    .quick-view-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .quick-view-info h2 {
        margin: 0;
    }

    .quick-view-info p {
        margin: 0.5rem 0;
    }
</style>

<body>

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
        <a href="#Promotion" class="tab">Offer & Promotion</a>
        <a href="ocassion_event.php" class="tab">Occasion Event</a>
        <a href="contact_us.php" class="tab">Contact Us</a>
    </div>

    <div class="container">
        <!-- Breadcrumbs -->
        <div class="luxury-breadcrumbs">
            <a href="../Page/Webpage.php">Home</a>
            <a href="#">Search</a>
            <a href="#">"<?php echo htmlspecialchars($query); ?>"</a>
        </div>

        <!-- Search Results Header -->
        <div class="search-header">
            <h1>Search Results</h1>
            <p class="results-count">
                <?php
                if ($resultCount > 0) {
                    echo "Found $resultCount result" . ($resultCount !== 1 ? 's' : '') . " for: ";
                    echo "<span class='search-query'>" . htmlspecialchars($query) . "</span>";
                } else {
                    echo "No results found for: ";
                    echo "<span class='search-query'>" . htmlspecialchars($query) . "</span>";
                }
                ?>
            </p>
        </div>

        <?php if ($resultCount > 0): ?>
            <!-- Filters and Sorting -->
            <div class="luxury-controls">
                <div class="results-count">Showing <?php echo $resultCount; ?> products</div>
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

            <!-- Results Grid -->
            <div class="results-grid" id="productsContainer">
                <?php foreach ($results as $product): ?>
                    <div class="product-card" data-id="<?php echo $product['product_id']; ?>"
                        data-price="<?php echo $product['price']; ?>"
                        data-category="<?php echo htmlspecialchars(strtolower($product['category_name'])); ?>">
                        <?php if ($product['stock_quantity'] < 5): ?>
                            <div class="product-badge">Low Stock</div>
                        <?php endif; ?>
                        <div class="product-media">
                            <img src="../<?php echo isset($product['image_url']) ? htmlspecialchars($product['image_url']) : 'Image/placeholder.jpg'; ?>"
                                alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                            
                        </div>
                        <div class="product-info">
                            <div class="product-category">
                                <?php echo isset($product['category_name']) ? htmlspecialchars($product['category_name']) : 'Uncategorized'; ?>
                            </div>
                            <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="product-price">
                                MMk <?php echo isset($product['price']) ? number_format($product['price'], ) : '0.00'; ?></div>
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 100) . '...'); ?></p>
                            <div class="product-actions">
                                <button class="wishlist-btn" data-id="<?php echo $product['product_id']; ?>">
                                    <i class="far fa-heart"></i>
                                </button>
                                <form method="POST" action="../add_to_cart.php" class="add-to-cart-form">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn-add-to-cart">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h2>We couldn't find any matches for your search</h2>
                <p>Try adjusting your search terms or browse our categories:</p>

                <div class="search-suggestions">
                    <h3 class="suggestion-title">Popular Searches:</h3>
                    <ul class="suggestion-list">
                        <li><a href="show_product.php?category=Chairs">Chairs</a></li>
                        <li><a href="show_product.php?category=Sofas">Sofas</a></li>
                        <li><a href="show_product.php?category=Tables">Tables</a></li>
                        <li><a href="show_product.php?room=Living Room">Living Room Furniture</a></li>
                        <li><a href="show_product.php?room=Bedroom">Bedroom Furniture</a></li>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>

   


    <!-- **Footer ** -->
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
                        <li><a href="#">Living Room</a></li>
                        <li><a href="#">Bedroom</a></li>
                        <li><a href="#">Dining Room</a></li>
                        <li><a href="#">Office</a></li>
                        <li><a href="#">Outdoor</a></li>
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

    <script>
        // Simple cart counter functionality
        const addToCartButtons = document.querySelectorAll('.add-to-cart');
        const cartCount = document.querySelector('.cart-count');
        let count = 0;

        addToCartButtons.forEach(button => {
            button.addEventListener('click', () => {
                count++;
                cartCount.textContent = count;

                // Add animation
                cartCount.style.transform = 'scale(1.5)';
                setTimeout(() => {
                    cartCount.style.transform = 'scale(1)';
                }, 300);
            });
        });

        // Wishlist toggle
        const wishlistButtons = document.querySelectorAll('.wishlist');

        wishlistButtons.forEach(button => {
            button.addEventListener('click', () => {
                const icon = button.querySelector('i');
                if (icon.classList.contains('far')) {
                    icon.classList.remove('far');
                    icon.classList.add('fas');
                    icon.style.color = 'var(--gold-accent)';
                } else {
                    icon.classList.remove('fas');
                    icon.classList.add('far');
                    icon.style.color = 'var(--wood-dark)';
                }
            });
        });
        ///ADD TO CART INTO ORDER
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

        //Search // Live search functionality
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.querySelector('.search-container input[name="q"]');
            const searchForm = document.querySelector('.search-container form');

            // Create suggestions container
            const suggestionsContainer = document.createElement('div');
            suggestionsContainer.className = 'search-suggestions';
            searchForm.appendChild(suggestionsContainer);

            let timeoutId;

            searchInput.addEventListener('input', function () {
                clearTimeout(timeoutId);
                const query = this.value.trim();

                if (query.length < 2) {
                    suggestionsContainer.innerHTML = '';
                    suggestionsContainer.style.display = 'none';
                    return;
                }

                timeoutId = setTimeout(() => {
                    fetch(`search_suggestions.php?q=${encodeURIComponent(query)}`)
                        .then(response => response.json())
                        .then(suggestions => {
                            if (suggestions.length > 0) {
                                let html = '<ul>';
                                suggestions.forEach(suggestion => {
                                    html += `<li><a href="search.php?q=${encodeURIComponent(suggestion)}">${suggestion}</a></li>`;
                                });
                                html += '</ul>';
                                suggestionsContainer.innerHTML = html;
                                suggestionsContainer.style.display = 'block';
                            } else {
                                suggestionsContainer.innerHTML = '';
                                suggestionsContainer.style.display = 'none';
                            }
                        })
                        .catch(error => {
                            console.error('Error fetching suggestions:', error);
                        });
                }, 300);
            });

            // Hide suggestions when clicking outside
            document.addEventListener('click', function (e) {
                if (!searchForm.contains(e.target)) {
                    suggestionsContainer.style.display = 'none';
                }
            });

            // Hide suggestions when form is submitted
            searchForm.addEventListener('submit', function () {
                suggestionsContainer.style.display = 'none';
            });
        });

        // Countdown timer functionality
        function updateCountdown() {
            const countdownValues = document.querySelectorAll('.countdown-value');
            let days = parseInt(countdownValues[0].textContent);
            let hours = parseInt(countdownValues[1].textContent);
            let minutes = parseInt(countdownValues[2].textContent);
            let seconds = parseInt(countdownValues[3].textContent);

            seconds--;

            if (seconds < 0) {
                seconds = 59;
                minutes--;

                if (minutes < 0) {
                    minutes = 59;
                    hours--;

                    if (hours < 0) {
                        hours = 23;
                        days--;

                        if (days < 0) {
                            // Countdown finished
                            days = 0;
                            hours = 0;
                            minutes = 0;
                            seconds = 0;
                            clearInterval(countdownInterval);
                        }
                    }
                }
            }

            countdownValues[0].textContent = days.toString().padStart(2, '0');
            countdownValues[1].textContent = hours.toString().padStart(2, '0');
            countdownValues[2].textContent = minutes.toString().padStart(2, '0');
            countdownValues[3].textContent = seconds.toString().padStart(2, '0');
        }

        const countdownInterval = setInterval(updateCountdown, 1000);

       

    </script>

</body>

</html>