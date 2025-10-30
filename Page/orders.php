<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['order_id'])) {
    header("Location: checkout.php");
    exit();
}

$host = 'localhost';
$dbname = 'furniture_platform';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['order_id'];

// Fetch order details
$stmt = $pdo->prepare("SELECT o.*, a.*, u.username, u.email, u.phone
                      FROM orders o
                      JOIN addresses a ON o.shipping_address_id = a.address_id
                      JOIN users u ON o.user_id = u.user_id
                      WHERE o.order_id = ? AND o.user_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found or you don't have permission to view it.");
}

// Fetch order items
$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation | Furniture Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #3a5a40;
            --primary-light: #588157;
            --secondary: #dad7cd;
            --accent: #a3b18a;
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

        .confirmation-header {
            text-align: center;
            margin-bottom: 40px;
            padding: 20px;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .confirmation-header i {
            font-size: 4rem;
            color: var(--success);
            margin-bottom: 20px;
        }

        .confirmation-header h1 {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .confirmation-header p {
            color: var(--text-light);
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .order-number {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            background-color: var(--secondary);
            padding: 10px 20px;
            border-radius: var(--border-radius);
            display: inline-block;
        }

        .confirmation-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .confirmation-grid {
                grid-template-columns: 1fr;
            }
        }

        .confirmation-section {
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

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .info-item {
            margin-bottom: 15px;
        }

        .info-label {
            font-weight: 500;
            color: var(--dark);
            margin-bottom: 5px;
            display: block;
        }

        .info-value {
            color: var(--text);
        }

        .order-items {
            margin-top: 20px;
        }

        .order-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--secondary);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--border-radius);
        }

        .order-item-details {
            flex-grow: 1;
        }

        .order-item-name {
            font-weight: 500;
            margin-bottom: 5px;
        }

        .order-item-price {
            color: var(--primary);
            font-weight: 600;
        }

        .order-item-quantity {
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

        .btn {
            padding: 10px 20px;
            border-radius: var(--border-radius);
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 1rem;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-light);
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

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .confirmation-section {
            animation: fadeIn 0.5s ease forwards;
        }

        .confirmation-section:nth-child(2) {
            animation-delay: 0.1s;
        }

        .confirmation-section:nth-child(3) {
            animation-delay: 0.2s;
        }

        /* Responsive adjustments */
        @media (max-width: 576px) {
            .confirmation-header h1 {
                font-size: 2rem;
            }
            
            .confirmation-section {
                padding: 15px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .order-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .order-item-img {
                width: 100%;
                height: auto;
                max-height: 150px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="confirmation-header">
            <i class="fas fa-check-circle"></i>
            <h1>Thank You for Your Order!</h1>
            <p>Your order has been placed successfully and is being processed.</p>
            <div class="order-number">Order #<?php echo htmlspecialchars($order['order_id']); ?></div>
        </div>

        <div class="confirmation-grid">
            <div class="confirmation-column">
                <div class="confirmation-section">
                    <h2 class="section-title"><i class="fas fa-user"></i> Customer Information</h2>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Name</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['username']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Email</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Phone</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Order Date</span>
                            <span class="info-value"><?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Payment Method</span>
                            <span class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Order Status</span>
                            <span class="info-value" style="color: var(--primary); font-weight: 500;"><?php echo htmlspecialchars($order['status']); ?></span>
                        </div>
                    </div>
                </div>

                <div class="confirmation-section">
                    <h2 class="section-title"><i class="fas fa-truck"></i> Shipping Information</h2>
                    
                    <div class="info-item">
                        <span class="info-label">Address</span>
                        <span class="info-value">
                            <?php echo htmlspecialchars($order['address_line1']); ?><br>
                            <?php if (!empty($order['address_line2'])) echo htmlspecialchars($order['address_line2']) . '<br>'; ?>
                            <?php echo htmlspecialchars($order['city']) . ', ' . 
                                  (empty($order['state']) ? '' : htmlspecialchars($order['state']) . ', ') . 
                                  htmlspecialchars($order['country']) . ' ' . 
                                  htmlspecialchars($order['postal_code']); ?>
                        </span>
                    </div>
                    
                    <?php if (!empty($order['customer_notes'])): ?>
                    <div class="info-item">
                        <span class="info-label">Delivery Notes</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['customer_notes']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="confirmation-column">
                <div class="confirmation-section">
                    <h2 class="section-title"><i class="fas fa-shopping-bag"></i> Order Summary</h2>
                    
                    <div class="order-items">
                        <?php foreach ($order_items as $item): ?>
                            <div class="order-item">
                                <div class="order-item-details">
                                    <div class="order-item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                    <div class="order-item-price"><?php echo number_format($item['unit_price'], 2); ?> MMK</div>
                                    <div class="order-item-quantity">Qty: <?php echo $item['quantity']; ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Subtotal</span>
                        <span class="summary-value"><?php echo number_format($order['subtotal'], 2); ?> MMK</span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Shipping</span>
                        <span class="summary-value"><?php echo number_format($order['shipping_cost'], 2); ?> MMK</span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Tax (5%)</span>
                        <span class="summary-value"><?php echo number_format($order['tax'], 2); ?> MMK</span>
                    </div>
                    
                    <div class="summary-row total-row">
                        <span class="summary-label">Total</span>
                        <span class="summary-value"><?php echo number_format($order['total'], 2); ?> MMK</span>
                    </div>
                </div>
                
                <div class="confirmation-section">
                    <h2 class="section-title"><i class="fas fa-info-circle"></i> What's Next?</h2>
                    <p>You will receive an order confirmation email shortly with all the details of your purchase.</p>
                    <p>For cash on delivery orders, please have the exact amount ready when our delivery team arrives.</p>
                    <p>If you have any questions about your order, please contact our customer support.</p>
                </div>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Back to Home
            </a>
            <a href="orders.php" class="btn btn-outline">
                <i class="fas fa-clipboard-list"></i> View My Orders
            </a>
        </div>
    </div>
</body>
</html>