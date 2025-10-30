<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require '../dbconnection.php';

$user_id = $_SESSION['user_id'];

// Fetch cart items with proper image paths
$stmt = $pdo->prepare("SELECT p.product_id, p.name, p.price, p.image_url, ci.quantity, p.stock_quantity
                      FROM cart_items ci
                      JOIN products p ON ci.product_id = p.product_id
                      JOIN carts c ON ci.cart_id = c.cart_id
                      WHERE c.user_id = ?");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($cart_items)) {
    header("Location: cart.php");
    exit();
}

// Calculate totals
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = $subtotal > 1000000 ? 0 : 8000; // Free shipping for orders over $500
    $tax = $subtotal * 0.05; // 8% tax
    $total = $subtotal + $shipping + $tax;

// Fetch user addresses
$stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ?");
$stmt->execute([$user_id]);
$addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user info
$stmt = $pdo->prepare("SELECT username, email, phone FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch(PDO::FETCH_ASSOC);

// Generate CSRF token
$csrf_token = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Display any errors from previous submission
$error = isset($_SESSION['error']) ? $_SESSION['error'] : null;
unset($_SESSION['error']);

// Function to ensure proper image paths
function getImagePath($image_url) {
    // Check if path already has ../ prefix
    if (strpos($image_url, '../') === 0) {
        return $image_url;
    }
    // Add ../ prefix if needed
    return '../' . ltrim($image_url, '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Furniture Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #9f9744ff;
            --primary-light: #d4af37;
            --secondary: #dad7cd;
            --accent: #f1d417ff;
            --light: #f8f9fa;
            --dark: #344e41;
            --text: #2b2d42;
            --text-light: #8d99ae;
            --success: #4caf50;
            --warning: #ff9800;
            --danger: #f44336;
            --border-radius: 8px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

 


        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            color: var(--text);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .checkout-header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px 0;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .checkout-header h1 {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .checkout-header p {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 768px) {
            .checkout-grid {
                grid-template-columns: 1fr;
            }
        }

        .checkout-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 1.3rem;
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--secondary);
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 10px;
            color: var(--accent);
        }

        .address-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .address-card {
            border: 1px solid var(--secondary);
            border-radius: var(--border-radius);
            padding: 15px;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }

        .address-card:hover {
            border-color: var(--accent);
        }

        .address-card.selected {
            border-color: var(--primary);
            background-color: rgba(58, 90, 64, 0.05);
        }

        .address-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        .address-card .address-content {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .address-card .address-name {
            font-weight: 500;
            color: var(--dark);
        }

        .address-card .address-details {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .address-card .address-actions {
            margin-top: 10px;
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 15px;
            border-radius: var(--border-radius);
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 0.9rem;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-light);
        }

        .add-address-btn {
            width: 100%;
            margin-top: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--secondary);
            border-radius: var(--border-radius);
            font-family: inherit;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(163, 177, 138, 0.2);
        }

        .payment-methods {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .payment-method {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid var(--secondary);
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
        }

        .payment-method:hover {
            border-color: var(--accent);
        }

        .payment-method.selected {
            border-color: var(--primary);
            background-color: rgba(58, 90, 64, 0.05);
        }

        .payment-method input[type="radio"] {
            margin-right: 15px;
        }

        .payment-method .payment-icon {
            margin-right: 15px;
            font-size: 1.5rem;
            color: var(--primary);
        }

        .payment-method .payment-details {
            flex-grow: 1;
        }

        .payment-method .payment-title {
            font-weight: 500;
            margin-bottom: 3px;
        }

        .payment-method .payment-description {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .order-summary {
            position: sticky;
            top: 20px;
        }

        .cart-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 20px;
            scrollbar-width: thin;
            scrollbar-color: var(--accent) var(--light);
        }

        .cart-items::-webkit-scrollbar {
            width: 6px;
        }

        .cart-items::-webkit-scrollbar-track {
            background: var(--light);
        }

        .cart-items::-webkit-scrollbar-thumb {
            background-color: var(--accent);
            border-radius: 6px;
        }

        .cart-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--secondary);
            align-items: center;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--border-radius);
            border: 1px solid var(--secondary);
        }

        .cart-item-details {
            flex-grow: 1;
        }

        .cart-item-name {
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .cart-item-price {
            color: var(--primary);
            font-weight: 600;
        }

        .cart-item-quantity {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--secondary);
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-label {
            color: var(--text-light);
        }

        .summary-value {
            font-weight: 500;
        }

        .total-row {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary);
            margin-top: 10px;
        }

        .place-order-btn {
            width: 100%;
            padding: 15px;
            font-size: 1.1rem;
            margin-top: 20px;
            background-color: var(--primary);
            border: none;
            transition: var(--transition);
        }

        .place-order-btn:hover {
            background-color: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        /* Error message styling */
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Responsive adjustments */
        @media (max-width: 576px) {
            .checkout-header h1 {
                font-size: 2rem;
            }
            
            .checkout-section {
                padding: 15px;
            }
            
            .cart-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .cart-item-img {
                width: 100%;
                height: auto;
                max-height: 150px;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .checkout-section {
            animation: fadeIn 0.5s ease forwards;
        }

        .checkout-section:nth-child(2) {
            animation-delay: 0.1s;
        }

        .checkout-section:nth-child(3) {
            animation-delay: 0.2s;
        }

        .order-summary {
            animation-delay: 0.3s;
        }

        /* Loading animation for place order button */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="checkout-header">
            <h1>Complete Your Order</h1>
            <p>Review your items and enter your shipping details</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="checkout-grid">
            <div class="checkout-column">
                <form id="checkout-form" action="checkout_process.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="checkout-section">
                        <h2 class="section-title"><i class="fas fa-truck"></i> Shipping Information</h2>
                        
                        <div class="address-list">
                            <?php if (empty($addresses)): ?>
                                <p>No addresses found. Please add a shipping address.</p>
                            <?php else: ?>
                                <?php foreach ($addresses as $index => $address): ?>
                                    <label class="address-card <?php echo $address['is_default'] ? 'selected' : ''; ?>">
                                        <input type="radio" name="shipping_address" value="<?php echo $address['address_id']; ?>" 
                                            <?php echo $address['is_default'] ? 'checked' : ''; ?> required>
                                        <div class="address-content">
                                            <span class="address-name">Address #<?php echo $index + 1; ?></span>
                                            <span class="address-details">
                                                <?php echo htmlspecialchars($address['address_line1']); ?>
                                                <?php if (!empty($address['address_line2'])) echo ', ' . htmlspecialchars($address['address_line2']); ?><br>
                                                <?php echo htmlspecialchars($address['city']) . ', ' . 
                                                      (empty($address['state']) ? '' : htmlspecialchars($address['state']) . ', ') . 
                                                      htmlspecialchars($address['country']) . ' ' . 
                                                      htmlspecialchars($address['postal_code']); ?>
                                            </span>
                                            <div class="address-actions">
                                                <a href="../edit_address.php?id=<?php echo $address['address_id']; ?>" class="btn btn-outline btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                            </div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <a href="../add_address.php" class="btn btn-outline add-address-btn">
                            <i class="fas fa-plus"></i> Add New Address
                        </a>
                    </div>

                    <div class="checkout-section">
                        <h2 class="section-title"><i class="fas fa-user"></i> Contact Information</h2>
                        
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?php echo htmlspecialchars($user_info['username'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>" required>
                        </div>
                        
                       <div class="form-group">
    <label for="phone" class="form-label">Phone Number</label>
    <input 
        type="tel" 
        id="phone" 
        name="phone" 
        class="form-control" 
        placeholder="09XXXXXXXX" 
        required
        pattern="[0-9]{7,15}"
        title="Please enter a valid Myanmar phone number"
        value="<?php echo htmlspecialchars($user_info['phone'] ?? ''); ?>"
    >
</div>
                    </div>

                    <div class="checkout-section">
                        <h2 class="section-title"><i class="fas fa-credit-card"></i> Payment Method</h2>
                        
                        <div class="payment-methods">
                            <label class="payment-method selected">
                                <input type="radio" name="payment_method" value="Cash on Delivery" checked required>
                                <div class="payment-icon"><i class="fas fa-money-bill-wave"></i></div>
                                <div class="payment-details">
                                    <div class="payment-title">Cash on Delivery</div>
                                    <div class="payment-description">Pay with cash when your order is delivered</div>
                                </div>
                            </label>
                            
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="Credit Card">
                                <div class="payment-icon"><i class="far fa-credit-card"></i></div>
                                <div class="payment-details">
                                    <div class="payment-title">Credit/Debit Card</div>
                                    <div class="payment-description">Pay securely with your card</div>
                                </div>
                            </label>
                            
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="Mobile Payment">
                                <div class="payment-icon"><i class="fas fa-mobile-alt"></i></div>
                                <div class="payment-details">
                                    <div class="payment-title">Mobile Payment</div>
                                    <div class="payment-description">Pay with WavePay, KBZ Pay, etc.</div>
                                </div>
                            </label>
                        </div>
                    </div>
                </form>
            </div>

            <div class="checkout-column">
                <div class="checkout-section order-summary">
                    <h2 class="section-title"><i class="fas fa-shopping-bag"></i> Order Summary</h2>
                    
                    <div class="cart-items">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item">
                                <img src="<?php echo getImagePath($item['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     class="cart-item-img"
                                     onerror="this.src='../Image/placeholder.jpg'">
                                <div class="cart-item-details">
                                    <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div class="cart-item-price"><?php echo number_format($item['price'], ); ?> MMK</div>
                                    <div class="cart-item-quantity">Qty: <?php echo $item['quantity']; ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Subtotal</span>
                        <span class="summary-value"><?php echo number_format($subtotal, ); ?> MMK</span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Shipping</span>
                        <span class="summary-value"><?php echo number_format($shipping, ); ?> MMK</span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Tax (5%)</span>
                        <span class="summary-value"><?php echo number_format($tax, ); ?> MMK</span>
                    </div>
                    
                    <div class="summary-row total-row">
                        <span class="summary-label">Total</span>
                        <span class="summary-value"><?php echo number_format($total, ); ?> MMK</span>
                    </div>
                    
                    <button type="submit" form="checkout-form" class="btn btn-primary place-order-btn" id="place-order-btn">
                        <i class="fas fa-lock"></i> Place Order Securely
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Address card selection
            const addressCards = document.querySelectorAll('.address-card');
            addressCards.forEach(card => {
                card.addEventListener('click', function() {
                    addressCards.forEach(c => c.classList.remove('selected'));
                    this.classList.add('selected');
                    this.querySelector('input[type="radio"]').checked = true;
                });
            });

            // Payment method selection
            const paymentMethods = document.querySelectorAll('.payment-method');
            paymentMethods.forEach(method => {
                method.addEventListener('click', function() {
                    paymentMethods.forEach(m => m.classList.remove('selected'));
                    this.classList.add('selected');
                });
            });

            // Form submission loading state
            const checkoutForm = document.getElementById('checkout-form');
            const placeOrderBtn = document.getElementById('place-order-btn');
            
            if (checkoutForm) {
                checkoutForm.addEventListener('submit', function() {
                    placeOrderBtn.disabled = true;
                    placeOrderBtn.innerHTML = '<span class="loading-spinner"></span> Processing Order...';
                });
            }
        });
    </script>
</body>
</html>