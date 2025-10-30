<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Database connection details
$host = 'localhost';
$dbname = 'furniture_platform';
$username = 'root';
$password = '';

// Initialize variables
$user = null;
$cartItems = [];
$subtotal = 0;
$shipping = 0;
$tax = 0;
$total = 0;
$order_id = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get user details
    $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // User not found, redirect to login
        header("Location: login.php");
        exit;
    }

    $user_id = $_SESSION['user_id'];

    // Get cart items with product and category details
    $stmt = $pdo->prepare("
        SELECT p.product_id, p.name, p.price, p.image_url, ci.quantity, 
               (p.price * ci.quantity) AS subtotal, p.description, 
               cat.name AS category_name, p.room_types
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.cart_id
        JOIN products p ON ci.product_id = p.product_id
        LEFT JOIN categories cat ON p.category_id = cat.category_id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate totals
    $subtotal = array_sum(array_column($cartItems, 'subtotal'));
    $shipping = $subtotal > 1000000 ? 0 : 8000; // Free shipping for orders over $500
    $tax = $subtotal * 0.05; // 8% tax
    $total = $subtotal + $shipping + $tax;

    // Get the most recent order ID for this user
    $orderStmt = $pdo->prepare("SELECT order_id FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $orderStmt->execute([$_SESSION['user_id']]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
    $order_id = $order['order_id'] ?? null;

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    // You might want to handle this error more gracefully
    die("A database error occurred. Please try again later.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Your Luxora Order | Cart Receipt</title>
    <link rel="stylesheet" href="../style.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Montserrat:wght@300;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #5a3921;
            --secondary-color: #b89b72;
            --light-color: #f8f5f2;
            --dark-color: #1a252f;
            --success-color: #27ae60;
            --error-color: #e74c3c;
        }


        .receipt-container {
            max-width: 1200px;
            margin: 40px auto;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        }

        .receipt-header {
            background: var(--primary-color);
            color: white;
            padding: 30px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }

        .receipt-title {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            margin: 0;
            color: white;
        }

        .receipt-meta {
            display: flex;
            justify-content: space-between;
            padding: 25px 40px;
            background: rgba(184, 155, 114, 0.1);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .meta-item {
            flex: 1;
        }

        .meta-label {
            font-size: 14px;
            color: #777;
            margin-bottom: 5px;
        }

        .meta-value {
            font-weight: 600;
            font-size: 16px;
        }

        .receipt-content {
            padding: 40px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            margin-bottom: 25px;
            color: var(--primary-color);
            border-bottom: 2px solid var(--secondary-color);
            padding-bottom: 10px;
            display: inline-block;
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }

        .cart-table thead th {
            text-align: left;
            padding: 15px 10px;
            border-bottom: 2px solid var(--secondary-color);
            font-weight: 600;
            color: var(--primary-color);
        }

        .cart-table tbody td {
            padding: 20px 10px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            vertical-align: middle;
        }

        .product-cell {
            display: flex;
            align-items: center;
        }

        .product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .product-info {
            flex: 1;
        }

        .product-name {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--dark-color);
        }

        .product-category {
            font-size: 14px;
            color: #777;
            margin-bottom: 5px;
        }

        .product-room {
            font-size: 13px;
            color: var(--secondary-color);
            font-weight: 500;
        }

        .quantity-control {
            display: flex;
            align-items: center;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            background: var(--light-color);
            border: 1px solid #ddd;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .quantity-btn:hover {
            background: #eee;
        }

        .quantity-input {
            width: 50px;
            height: 30px;
            text-align: center;
            border: 1px solid #ddd;
            margin: 0 5px;
        }

        .remove-btn {
            color: var(--error-color);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            margin-top: 10px;
            display: inline-flex;
            align-items: center;
        }

        .remove-btn i {
            margin-right: 5px;
        }

        .price-cell {
            font-weight: 600;
            color: var(--primary-color);
        }

        .receipt-summary {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 40px;
        }

        .summary-card {
            background: #fff;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .summary-title {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            margin-bottom: 20px;
            color: var(--primary-color);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .summary-label {
            color: #777;
        }

        .summary-value {
            font-weight: 600;
        }

        .total-row {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary-color);
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid var(--secondary-color);
        }

        .action-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
        }

        .btn {
            padding: 14px 28px;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn i {
            margin-right: 8px;
        }

        .btn-outline {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
        }

        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
            border: 2px solid var(--primary-color);
        }

        .btn-primary:hover {
            background: var(--dark-color);
            border-color: var(--dark-color);
        }

        .empty-cart {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            font-size: 60px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-title {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            margin-bottom: 15px;
            color: var(--primary-color);
        }

        .empty-text {
            color: #777;
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .receipt-footer {
            background: var(--primary-color);
            color: white;
            padding: 30px 40px;
            text-align: center;
            font-size: 14px;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }

        .footer-links a {
            color: white;
            margin: 0 15px;
            text-decoration: none;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        .copyright {
            color: rgba(255, 255, 255, 0.7);
        }

        @media (max-width: 768px) {
            .receipt-meta {
                flex-direction: column;
                gap: 15px;
            }

            .receipt-summary {
                grid-template-columns: 1fr;
            }

            .cart-table thead {
                display: none;
            }

            .cart-table tbody tr {
                display: block;
                margin-bottom: 20px;
                border-bottom: 2px solid rgba(0, 0, 0, 0.1);
            }

            .cart-table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px 5px;
                border-bottom: none;
            }

            .cart-table tbody td::before {
                content: attr(data-label);
                font-weight: 600;
                margin-right: 20px;
                color: var(--primary-color);
            }

            .product-cell {
                flex-direction: column;
                align-items: flex-start;
            }

            .product-img {
                margin-right: 0;
                margin-bottom: 15px;
            }

            .action-buttons {
                flex-direction: column;
                gap: 15px;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <header>
        <div class="header-left">
            <img src="../Image/Logo.png" alt="Logo" class="logo">
            <div class="search-container">
                <form action="/search" method="get">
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
       <a href="../Page/show_product.php" class="tab">Rooms</a>
        <a href="../Page/show_product.php" class="tab">Products</a>
        <a href="#Promotion" class="tab">Offer & Promotion</a>
        <a href="#Promotion" class="tab">Ocassion Event</a>
        <a href="contact_us.php" class="tab">Contact Us</a>
    </div>

    <div class="receipt-container">
        <div class="receipt-header">
            <a href="../Page/Webpage.php" class="logo">LUXORA</a>
            <h1 class="receipt-title">Order Summary</h1>
            <div>
                <div class="meta-label">Order Status</div>
                <div class="meta-value" style="color: #fff;">In Cart</div>
            </div>
        </div>

        <div class="receipt-meta">
            <div class="meta-item">
                <div class="meta-label">Customer</div>
                <div class="meta-value"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                </div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Email</div>
                <div class="meta-value"><?php echo htmlspecialchars($user['email']); ?></div>
            </div>
            <div class="meta-item">
                <div class="meta-label">Date</div>
                <div class="meta-value"><?php echo date('F j, Y'); ?></div>
            </div>
            <!-- Replace your existing meta-item div with this -->
            <div class="meta-item">
                <div class="meta-label">Order Details</div>
                <?php if (isset($order_id)): ?>
                    <a href="order_details.php?order_id=<?php echo $order_id; ?>" class="meta-value-link">
                        <span class="meta-value">View Details</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                <?php else: ?>
                    <div class="meta-value">No active order</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="receipt-content">
            <?php if (count($cartItems) === 0): ?>
                <div class="empty-cart">
                    <div class="empty-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <h2 class="empty-title">Your Cart is Empty</h2>
                    <p class="empty-text">Looks like you haven't added any items to your cart yet. Start shopping to
                        discover our premium furniture collection.</p>
                    <a href="show_product.php" class="btn btn-primary">
                        Continue Shopping
                    </a>
                </div>
            <?php else: ?>

                 <div class=" luxury-breadcrumbs">
            <a href="../Page/Webpage.php">Home</a>
            <a href="../Page/show_product.php">Collections</a>
            
        </div>
                <h2 class="section-title">Your Selection</h2>

                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <tr>
                                <td data-label="Product">
                                    <div class="product-cell">
                                        <img src="<?php echo htmlspecialchars('../' . $item['image_url']); ?>"
                                            class="product-img">
                                        <div class="product-info">
                                            <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                            <div class="product-category">
                                                <?php echo htmlspecialchars($item['category_name']); ?>
                                            </div>
                                            <div class="product-room"><?php echo htmlspecialchars($item['room_types']); ?></div>
                                            <button class="remove-btn" data-id="<?php echo $item['product_id']; ?>">
                                                <i class="fas fa-trash"></i> Remove
                                            </button>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Price" class="price-cell"><?php echo number_format($item['price'], ); ?> MMK</td>
                                <td data-label="Quantity">
                                    <div class="quantity-control">
                                        <button class="quantity-btn minus"
                                            data-id="<?php echo $item['product_id']; ?>">-</button>
                                        <input type="text" class="quantity-input" value="<?php echo $item['quantity']; ?>"
                                            data-id="<?php echo $item['product_id']; ?>">
                                        <button class="quantity-btn plus"
                                            data-id="<?php echo $item['product_id']; ?>">+</button>
                                    </div>
                                </td>
                                <td data-label="Subtotal" class="price-cell"><?php echo number_format($item['subtotal'], ); ?> MMK
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="receipt-summary">
                    <div class="summary-card">
                        <h3 class="summary-title">Order Summary</h3>
                        <div class="summary-row">
                            <span class="summary-label">Subtotal</span>
                            <span class="summary-value"><?php echo number_format($subtotal, ); ?> MMK</span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Shipping</span>
                            <span class="summary-value"><?php echo number_format($shipping, ); ?> MMK</span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Tax (8%)</span>
                            <span class="summary-value"><?php echo number_format($tax, ); ?> MMK</span>
                        </div>
                        <div class="summary-row total-row">
                            <span class="summary-label">Total</span>
                            <span class="summary-value"><?php echo number_format($total, ); ?> MMK</span>
                        </div>
                    </div>

                    <div class="summary-card">
                        <h3 class="summary-title">Shipping Information</h3>
                        <p style="margin-bottom: 20px; color: #777;">Free shipping on orders over $500. Standard delivery
                            takes 3-5 business days.</p>
                        <div class="summary-row">
                            <span class="summary-label">Delivery Method</span>
                            <span class="summary-value">Standard Shipping</span>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Estimated Delivery</span>
                            <span class="summary-value"><?php echo date('F j, Y', strtotime('+5 weekdays')); ?></span>
                        </div>
                    </div>
                </div>

                <div class="action-buttons">
                    <a href="../Page/Webpage.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                    <a href="checkout.php" class="btn btn-primary">
                        <i class="fas fa-lock"></i> Proceed to Checkout
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="receipt-footer">
            <div class="footer-links">
                <a href="#">Contact Us</a>
                <a href="#">Returns Policy</a>
                <a href="#">Shipping Info</a>
                <a href="#">Privacy Policy</a>
            </div>
            <div class="copyright">
                &copy; <?php echo date('Y'); ?> Luxora Furniture. All rights reserved.
            </div>
        </div>
    </div>

    <script>
        // Quantity adjustment functionality
        document.querySelectorAll('.quantity-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const productId = this.getAttribute('data-id');
                const input = document.querySelector(`.quantity-input[data-id="${productId}"]`);
                let quantity = parseInt(input.value);

                if (this.classList.contains('minus')) {
                    if (quantity > 1) {
                        quantity--;
                    }
                } else if (this.classList.contains('plus')) {
                    quantity++;
                }

                input.value = quantity;
                updateCartItem(productId, quantity);
            });
        });

        // Remove item functionality
        document.querySelectorAll('.remove-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const productId = this.getAttribute('data-id');
                if (confirm('Are you sure you want to remove this item from your cart?')) {
                    removeCartItem(productId);
                }
            });
        });

        // Input change handler
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function () {
                const productId = this.getAttribute('data-id');
                const quantity = parseInt(this.value);

                if (quantity > 0) {
                    updateCartItem(productId, quantity);
                } else {
                    this.value = 1;
                }
            });
        });

        // AJAX functions
        function updateCartItem(productId, quantity) {
            fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&quantity=${quantity}&action=update`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert(data.message || 'Error updating cart');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while updating your cart.');
                });
        }

        function removeCartItem(productId) {
            fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&action=remove`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert(data.message || 'Error removing item from cart');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while removing the item.');
                });
        }
    </script>
</body>

</html>