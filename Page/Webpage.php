<?php
// FIRST LINE
session_start();
require_once '../dbconnection.php';

$user = null;
$products = [];

try {
    $pdo = new PDO("mysql:host=localhost;dbname=furniture_platform;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Fetch 3 latest products
    $stmt = $pdo->query("
        SELECT p.*, c.name AS category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.category_id 
        ORDER BY p.product_id DESC 
        LIMIT 3
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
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
        <a href="#promotion" class="tab" id="promo-tab">Offer & Promotion</a>
        <a href="ocassion_event.php" class="tab">Occasion Event</a>
        <a href="contact_us.php" class="tab">Contact Us</a>
    </div>


    <div id="rooms" class="section active gallery">
        <div class="gallery-item"><a href="../Page/show_product.php?room=Study Room"><img
                    src="../Image/Room/p4.avif"></a>
            <p>Study Room</p>
        </div>
        <div class="gallery-item"><a href="../Page/show_product.php?room=Garden & Balcony"><img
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
        <div class="gallery-item"><a href="../Page/show_product.php?room=Home Office"><img
                    src="../Image/Room/p5.avif"></a>
            <p>Home Office</p>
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


    <script src="../Js/style.js"></script>

    <!-- **Hero Section ** -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Crafting Timeless Furniture for Modern Homes</h1>
                <p>Discover handcrafted pieces that blend elegance with functionality</p>
                <a href="./show_product.php" class="btn">Shop Now</a>
            </div>
        </div>
    </section>


    <!-- **Categories Section ** -->
    <section class="container">
        <h2 class="section-title">Our Collections</h2>
        <div class="categories">
            <div class="category-card">
                <div class="category-img">
                    <img src="https://i.pinimg.com/1200x/c5/1b/18/c51b1879de9c5cec25455de00fd750fc.jpg">
                </div>
                <div class="category-info">
                    <h3>Living Room</h3>
                    <a href="#">Explore <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <div class="category-card">
                <div class="category-img">
                    <img src="https://images.unsplash.com/photo-1584622650111-993a426fbf0a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80"
                        alt="Bedroom">
                </div>
                <div class="category-info">
                    <h3>Bedroom</h3>
                    <a href="#">Explore <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <div class="category-card">
                <div class="category-img">
                    <img src="https://images.unsplash.com/photo-1600210492493-0946911123ea?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1374&q=80"
                        alt="Dining Room">
                </div>
                <div class="category-info">
                    <h3>Dining Room</h3>
                    <a href="#">Explore <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <div class="category-card">
                <div class="category-img">
                    <img src="https://i.pinimg.com/1200x/6d/d4/38/6dd438a865005a106d5b59ecde7544d2.jpg" alt="Office">
                </div>
                <div class="category-info">
                    <h3>Office</h3>
                    <a href="#">Explore <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>


    <!-- Promotion Section -->
    <section class="promo-section" id="promotion">
        <div class="promo-ornament ornament-1"></div>
        <div class="promo-ornament ornament-2"></div>
        <div class="promo-ornament ornament-3"></div>

        <div class="promo-container">
            <div id="promo-container">
                <div class="promo-content">
                    <span class="promo-badge">Limited Time Offer</span>
                    <h2 class="promo-title">Transform Your Space with <span class="promo-highlight">Premium
                            Furniture</span>
                    </h2>
                    <p class="promo-description">Revamp your home with our exclusive collection. For a limited time,
                        enjoy
                        special benefits when you shop with us.</p>

                    <div class="promo-features">
                        <div class="promo-feature">
                            <div class="promo-feature-icon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <div>
                                <div class="promo-feature-text">FREE Shipping Nationwide</div>
                                <div class="promo-feature-subtext">On orders over 1000000 MMk - Limited time</div>
                            </div>
                        </div>

                        <div class="promo-feature">
                            <div class="promo-feature-icon">
                                <i class="fas fa-palette"></i>
                            </div>
                            <div>
                                <div class="promo-feature-text">Complimentary Design Consultation</div>
                                <div class="promo-feature-subtext">Our experts will help you create the perfect space
                                </div>
                            </div>
                        </div>

                        <div class="promo-feature">
                            <div class="promo-feature-icon">
                                <i class="fas fa-gift"></i>
                            </div>
                            <div>
                                <div class="promo-feature-text">Free Assembly Kit</div>
                                <div class="promo-feature-subtext">$50 value with every furniture purchase</div>
                            </div>
                        </div>
                    </div>

                    <div class="promo-cta">
                        <a href="#" class="promo-btn-primary">Shop Now & Save</a>
                        <a href="#" class="promo-btn-secondary">Book Design Consultation</a>
                    </div>

                    <div class="promo-countdown">
                        <div class="countdown-text">Offer ends in:</div>
                        <div class="countdown-timer">
                            <div class="countdown-unit">
                                <div class="countdown-value">02</div>
                                <div class="countdown-label">Days</div>
                            </div>
                            <div class="countdown-unit">
                                <div class="countdown-value">12</div>
                                <div class="countdown-label">Hours</div>
                            </div>
                            <div class="countdown-unit">
                                <div class="countdown-value">45</div>
                                <div class="countdown-label">Mins</div>
                            </div>
                            <div class="countdown-unit">
                                <div class="countdown-value">30</div>
                                <div class="countdown-label">Secs</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="promo-image">
                    <img src="https://images.unsplash.com/photo-1556228453-efd6c1ff04f6?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=800&q=80"
                        alt="Modern Furniture" class="promo-main-image">
                    <div class="promo-discount-badge">
                        <div class="discount-percent">35%</div>
                        <div class="discount-text">OFF</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="container">
        <h2 class="section-title">Featured Products</h2>

        <?php if (!empty($products)): ?>
            <div class="products">
                <?php foreach ($products as $p): ?>
                    <div class="product-card">
                        <div class="product-img">
                            <?php
                            $imagePath = "../" . htmlspecialchars($p['image_url']);
                            if (!file_exists($imagePath) || empty($p['image_url'])) {
                                $imagePath = "../Image/placeholder.png";
                            }
                            ?>
                            <img src="<?php echo $imagePath; ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">

                            <!-- Badges -->
                            <?php if ($p['stock_quantity'] < 5): ?>
                                <span class="product-badge low-stock">Low Stock</span>
                            <?php elseif (!empty($p['badge'])): ?>
                                <span class="product-badge"><?php echo htmlspecialchars($p['badge']); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="product-info">
                            <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                            <div class="product-category">
                                <?php echo htmlspecialchars($p['category_name']); ?>
                            </div>
                            <div class="product-price">
                                <?php echo number_format($p['price']); ?> MMK
                                <?php if (!empty($p['old_price'])): ?>
                                    <span class="old-price"><?php echo number_format($p['old_price']); ?> MMK</span>
                                <?php endif; ?>
                            </div>

                            <div class="product-actions">
                                <!-- Add to Cart -->
                                <form class="add-to-cart-form" method="post" action="add_to_cart.php">
                                    <input type="hidden" name="product_id" value="<?php echo $p['product_id']; ?>">
                                    <button type="submit" class="btn-cart">
                                        <i class="fa fa-cart-plus"></i> Add to Cart
                                    </button>
                                </form>


                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center;">No products available right now.</p>
        <?php endif; ?>

        <!-- Toast notification -->
        <div id="toast">Product added to cart!</div>
    </section>


    <!-- **Testimonials ** -->
    <section class="testimonials">
        <div class="container">
            <h2 class="section-title">What Our Customers Say</h2>
            <div class="testimonial-grid">
                <div class="testimonial-card">
                    <div class="testimonial-text">
                        "The quality of Luxora furniture is exceptional. Our living room has never looked better!"
                    </div>
                    <div class="testimonial-author">
                        <div class="author-img">
                            <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="Sarah J.">
                        </div>
                        <div class="author-info">
                            <h4>Sarah J.</h4>
                            <p>Interior Designer</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-text">
                        "From ordering to delivery, everything was seamless. The craftsmanship is worth every penny."
                    </div>
                    <div class="testimonial-author">
                        <div class="author-img">
                            <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="Michael T.">
                        </div>
                        <div class="author-info">
                            <h4>Michael T.</h4>
                            <p>Homeowner</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-card">
                    <div class="testimonial-text">
                        "I've furnished my entire office with Luxora pieces. They combine beauty with functionality
                        perfectly."
                    </div>
                    <div class="testimonial-author">
                        <div class="author-img">
                            <img src="https://randomuser.me/api/portraits/women/68.jpg" alt="Priya K.">
                        </div>
                        <div class="author-info">
                            <h4>Priya K.</h4>
                            <p>CEO, Tech Startup</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- **Newsletter ** -->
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

        document.querySelectorAll('.add-to-cart-form').forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const productId = this.dataset.productId;

                fetch('add_to_cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'product_id=' + productId
                })
                    .then(response => response.json())
                    .then(data => {
                        showToast(data.message || 'Product added to cart!');
                        // Optional: Update cart count if returned
                        if (data.cart_count !== undefined) {
                            document.getElementById('cart-count').textContent = data.cart_count;
                        }
                    })
                    .catch(error => showToast('Error adding product!'));
            });
        });

        function showToast(message) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = "show";
            setTimeout(() => { toast.className = toast.className.replace("show", ""); }, 3000);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const promoTab = document.getElementById('promo-tab');
            promoTab.addEventListener('click', (e) => {
                e.preventDefault(); // Prevent default jump

                const promoSection = document.getElementById('promotion');
                if (promoSection) {
                    const topPos = promoSection.offsetTop;
                    window.scrollTo({
                        top: topPos - 70, // adjust if you have a fixed header
                        behavior: 'smooth'
                    });
                }
            });
        });
        document.addEventListener('DOMContentLoaded', () => {
            // Check if URL has a hash
            const hash = window.location.hash;
            if (hash) {
                const target = document.querySelector(hash);
                if (target) {
                    // Delay slightly to ensure layout is loaded
                    setTimeout(() => {
                        const topPos = target.offsetTop - 70; // adjust for fixed header
                        window.scrollTo({
                            top: topPos,
                            behavior: 'smooth'
                        });
                    }, 100);
                }
            }
        });
    </script>

</body>

</html>