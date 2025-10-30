<?php
require_once '../dbconnection.php';
require_once 'order_functions.php';




// Start session and check authentication
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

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
// Initialize order history class
$orderHistory = new OrderHistory($pdo);

// Get user orders
$orders = $orderHistory->getUserOrders($_SESSION['user_id']);

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $orderId = $_POST['order_id'];
    $result = $orderHistory->cancelOrder($orderId, $_SESSION['user_id']);
    
    if ($result['success']) {
        $successMessage = $result['message'];
        // Refresh orders list
        $orders = $orderHistory->getUserOrders($_SESSION['user_id']);
    } else {
        $errorMessage = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History | Luxora Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <link rel="stylesheet" href="../style.css">
    <style>
        /* Global Styles */
        :root {
            --primary-color: #d4af37;
            --secondary-color: #f8f9fa;
            --dark-color: #d4af37;
            --light-color: #ffffff;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --gray-color: #6c757d;
            --light-gray: #e9ecef;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            text-align: center;
            transition: var(--transition);
            font-weight: 500;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: #3a5bef;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            color: var(--dark-color);
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background-color: #e9ecef;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.8rem;
        }

        /* Header Styles */
        .customer-header {
            background-color: var(--light-color);
            box-shadow: var(--box-shadow);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .customer-header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .search-bar {
            display: flex;
            flex-grow: 1;
            margin: 0 20px;
            max-width: 500px;
        }

        .search-bar input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius) 0 0 var(--border-radius);
            outline: none;
        }

        .search-bar button {
            padding: 10px 15px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
            cursor: pointer;
        }

        .header-icons {
            display: flex;
            gap: 20px;
        }

        .header-icons a {
            color: var(--dark-color);
            font-size: 1.2rem;
            position: relative;
            text-decoration: none;
        }

        .header-icons a.active {
            color: var(--primary-color);
        }

        .header-icons a .badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Profile Navigation */
        .profile-nav {
            background-color: var(--dark-color);
            color: white;
        }

        .profile-nav ul {
            display: flex;
            list-style: none;
            overflow-x: auto;
            padding: 10px 0;
        }

        .profile-nav li {
            margin-right: 20px;
        }

        .profile-nav a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 8px 15px;
            border-radius: var(--border-radius);
            transition: var(--transition);
            white-space: nowrap;
        }

        .profile-nav a i {
            margin-right: 8px;
        }

        .profile-nav a:hover,
        .profile-nav li.active a {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Profile Container */
        .profile-container {
            padding: 30px 0;
        }

        .profile-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            margin-bottom: 30px;
            background-color: white;
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .profile-avatar {
            position: relative;
            margin-right: 30px;
        }

        .profile-avatar img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--light-gray);
        }

        .edit-avatar {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background-color: var(--primary-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .profile-info h1 {
            font-size: 2rem;
            margin-bottom: 5px;
        }

        .member-since {
            color: var(--gray-color);
            margin-bottom: 15px;
        }

        .profile-stats {
            display: flex;
            gap: 20px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-item strong {
            font-size: 1.5rem;
            display: block;
            color: var(--primary-color);
        }

        .profile-actions {
            margin-left: auto;
            display: flex;
            gap: 10px;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .dashboard-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }

        .card-header h3 {
            font-size: 1.2rem;
        }

        .view-all {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
        }

        /* Order List */
        .order-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .order-item {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr auto;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid var(--light-gray);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-status {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
            text-align: center;
        }

        .order-status.completed {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }

        .order-status.shipped {
            background-color: rgba(13, 110, 253, 0.1);
            color: #0d6efd;
        }

        .order-status.processing {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }

        .order-details {
            background: none;
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            border-radius: 4px;
            padding: 5px 10px;
            cursor: pointer;
        }

        .order-details:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Account Summary */
        .summary-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .summary-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .summary-item i {
            font-size: 1.5rem;
            color: var(--primary-color);
            width: 50px;
            height: 50px;
            background-color: rgba(74, 107, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .summary-item h4 {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-bottom: 5px;
        }

        .summary-item p {
            font-size: 1.2rem;
            font-weight: 600;
        }

        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .product-item {
            text-align: center;
            padding: 15px;
            border: 1px solid var(--light-gray);
            border-radius: var(--border-radius);
        }

        .product-item img {
            max-width: 100%;
            height: auto;
            margin-bottom: 10px;
        }

        .product-item h4 {
            font-size: 1rem;
            margin-bottom: 5px;
        }

        .product-item p {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        /* Preferences */
        .preferences-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .tags {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .tag {
            background-color: var(--light-gray);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .switches {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .switch {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .switch input {
            display: none;
        }

        .slider {
            width: 40px;
            height: 20px;
            background-color: #ccc;
            border-radius: 20px;
            position: relative;
            transition: var(--transition);
        }

        .slider:before {
            content: "";
            position: absolute;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background-color: white;
            top: 2px;
            left: 2px;
            transition: var(--transition);
        }

        input:checked+.slider {
            background-color: var(--primary-color);
        }

        input:checked+.slider:before {
            transform: translateX(20px);
        }

        /* Footer */
        .customer-footer {
            background-color: var(--dark-color);
            color: white;
            padding: 40px 0 20px;
        }

        .footer-columns {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .footer-column h4 {
            margin-bottom: 20px;
            font-size: 1.1rem;
        }

        .footer-column ul {
            list-style: none;
        }

        .footer-column ul li {
            margin-bottom: 10px;
        }

        .footer-column ul li a {
            color: #adb5bd;
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-column ul li a:hover {
            color: white;
        }

        .social-icons {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .social-icons a {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .social-icons a:hover {
            background-color: var(--primary-color);
        }

        .newsletter input {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: none;
            border-radius: var(--border-radius);
        }

        .footer-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .payment-methods {
            display: flex;
            gap: 10px;
            font-size: 1.5rem;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .profile-avatar {
                margin-right: 0;
                margin-bottom: 20px;
            }

            .profile-actions {
                margin-left: 0;
                margin-top: 20px;
                justify-content: center;
            }

            .profile-stats {
                justify-content: center;
            }
        }

        @media (max-width: 768px) {
            .customer-header .container {
                flex-direction: column;
                gap: 15px;
            }

            .search-bar {
                width: 100%;
                margin: 0;
            }

            .order-item {
                grid-template-columns: 1fr 1fr;
                grid-template-rows: auto auto;
                gap: 5px;
            }

            .order-id {
                grid-column: 1;
                grid-row: 1;
            }

            .order-date {
                grid-column: 2;
                grid-row: 1;
                text-align: right;
            }

            .order-status {
                grid-column: 1;
                grid-row: 2;
            }

            .order-total {
                grid-column: 2;
                grid-row: 2;
                text-align: right;
            }

            .order-details {
                grid-column: 1 / -1;
                grid-row: 3;
                margin-top: 10px;
            }

            .summary-content {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .profile-actions {
                flex-direction: column;
                width: 100%;
            }

            .btn {
                width: 100%;
            }

            .product-grid {
                grid-template-columns: 1fr;
            }
        }
   
        .order-history-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .order-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
        }
        
        .order-id {
            font-weight: 600;
            color: #333;
        }
        
        .order-date {
            color: #666;
            font-size: 0.9em;
        }
        
        .order-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-processing {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .status-shipped {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-delivered {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .order-summary {
            display: flex;
            justify-content: space-between;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }
        
        .order-items {
            padding: 15px 20px;
        }
        
        .order-item {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #eee;
        }
        
        .order-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
            margin-right: 15px;
        }
        
        .item-details {
            flex-grow: 1;
        }
        
        .item-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .item-price {
            color: #d4af37;
            font-weight: 600;
        }
        
        .item-quantity {
            color: #666;
        }
        
        .order-actions {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8f9fa;
        }
        
        .order-total {
            font-weight: 600;
            font-size: 1.1em;
        }
        
        .btn {
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            border: none;
            font-weight: 500;
        }
        
        .btn-view {
            background: #d4af37;
            color: white;
        }
        
        .btn-cancel {
            background: #dc3545;
            color: white;
        }
        
        .empty-orders {
            text-align: center;
            padding: 50px 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .empty-orders i {
            font-size: 3em;
            color: #d4af37;
            margin-bottom: 15px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }
        
        .page-link {
            padding: 8px 15px;
            margin: 0 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            color: #333;
            text-decoration: none;
        }
        
        .page-link.active {
            background: #d4af37;
            color: white;
            border-color: #d4af37;
        }
        
        @media (max-width: 768px) {
            .order-header, .order-summary {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .order-id {
                margin-bottom: 5px;
            }
            
            .order-status {
                margin-top: 10px;
            }
            
            .order-summary > div {
                margin-bottom: 10px;
            }
            
            .order-summary > div:last-child {
                margin-bottom: 0;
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
                        <a href="../Profile_page.php">My Account</a>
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
    
    <div class="profile-nav">
        <div class="container">
            <ul>
                <li><a href="profile_page.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="active"><a href="order_history.php"><i class="fas fa-box-open"></i> My Orders</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </div>
    
    <main class="order-history-container">
        <h1>Order History</h1>
        
        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($successMessage); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($orders)): ?>
            <div class="empty-orders">
                <i class="fas fa-box-open"></i>
                <h3>No Orders Found</h3>
                <p>You haven't placed any orders yet.</p>
                <a href="../products.php" class="btn btn-primary">Start Shopping</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <span class="order-id">Order #<?php echo $order['order_id']; ?></span>
                            <span class="order-date">Placed on <?php echo date('M j, Y', strtotime($order['order_date'])); ?></span>
                        </div>
                        <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    
                    <div class="order-summary">
                        <div>
                            <strong><?php echo $order['item_count']; ?></strong> item<?php echo $order['item_count'] > 1 ? 's' : ''; ?>
                        </div>
                        <div>
                            <strong>Total: </strong><?php echo number_format($order['total_amount'], 2); ?> MMK
                        </div>
                        <div>
                            <strong>Last update:</strong> <?php echo date('M j, Y', strtotime($order['last_update'])); ?>
                        </div>
                    </div>
                    
                    <div class="order-actions">
                        <div>
                            <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-view">
                                View Details
                            </a>
                        </div>
                        <div class="order-total">
                            MMK <?php echo number_format($order['total_amount'], 2); ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="pagination">
                <a href="#" class="page-link">«</a>
                <a href="#" class="page-link active">1</a>
                <a href="#" class="page-link">2</a>
                <a href="#" class="page-link">3</a>
                <a href="#" class="page-link">»</a>
            </div>
        <?php endif; ?>
    </main>
    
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
        // Handle order cancellation confirmation
        document.addEventListener('DOMContentLoaded', function() {
            const cancelButtons = document.querySelectorAll('.btn-cancel');
            
            cancelButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to cancel this order?')) {
                        e.preventDefault();
                    }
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
    </script>
</body>
</html>