<?php
session_start();
require_once '../dbconnection.php';

// Admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle user management actions
if (isset($_POST['delete_user'])) {
    $userId = (int)$_POST['user_id'];
    if ($userId != $_SESSION['user_id']) { // Prevent self-deletion
        try {
            $pdo->beginTransaction();
            
            // Get user email for contact_inquiries deletion
            $userEmail = $pdo->prepare("SELECT email FROM users WHERE user_id = ?");
            $userEmail->execute([$userId]);
            $email = $userEmail->fetchColumn();
            
            // Delete related records in correct order
            // 1. First delete order_items (child of orders)
            try {
                $stmt = $pdo->prepare("DELETE oi FROM order_items oi INNER JOIN orders o ON oi.order_id = o.order_id WHERE o.user_id = ?");
                $stmt->execute([$userId]);
            } catch (Exception $e) {
                // Table might not exist, continue
            }
            
            // 2. Delete orders
            try {
                $stmt = $pdo->prepare("DELETE FROM orders WHERE user_id = ?");
                $stmt->execute([$userId]);
            } catch (Exception $e) {
                // Table might not exist, continue
            }
            
            // 3. Delete cart_items
            try {
                $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?");
                $stmt->execute([$userId]);
            } catch (Exception $e) {
                // Table might not exist, continue
            }
            
            // 4. Delete addresses
            try {
                $stmt = $pdo->prepare("DELETE FROM addresses WHERE user_id = ?");
                $stmt->execute([$userId]);
            } catch (Exception $e) {
                // Table might not exist, continue
            }
            
            // 5. Delete contact_inquiries by email (since it might not have user_id)
            if ($email) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM contact_inquiries WHERE email = ?");
                    $stmt->execute([$email]);
                } catch (Exception $e) {
                    // Table might not exist, continue
                }
            }
            
            // Finally delete the user
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            $pdo->commit();
            $_SESSION['message'] = "User deleted successfully";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error deleting user: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "You cannot delete your own account";
    }
    header("Location: ?page=users");
    exit();
}

// Handle user update (phone number)
if (isset($_POST['update_user'])) {
    $userId = (int)$_POST['user_id'];
    $phone = $_POST['phone'] ?? '';
    
    try {
        // Check if phone column exists in users table, if not add it
        $checkColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'phone'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
        }
        
        $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE user_id = ?");
        $stmt->execute([$phone, $userId]);
        $_SESSION['message'] = "User information updated successfully";
    } catch (Exception $e) {
        $_SESSION['error'] = "Error updating user: " . $e->getMessage();
    }
    header("Location: ?page=users");
    exit();
}

// Handle inquiry actions
if (isset($_POST['update_inquiry_status'])) {
    $inquiryId = (int)$_POST['inquiry_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE contact_inquiries SET status = ? WHERE id = ?");
    $stmt->execute([$status, $inquiryId]);
    $_SESSION['message'] = "Inquiry status updated successfully";
    header("Location: ?page=inquiries");
    exit();
}

if (isset($_POST['delete_inquiry'])) {
    $inquiryId = (int)$_POST['inquiry_id'];
    $stmt = $pdo->prepare("DELETE FROM contact_inquiries WHERE id = ?");
    $stmt->execute([$inquiryId]);
    $_SESSION['message'] = "Inquiry deleted successfully";
    header("Location: ?page=inquiries");
    exit();
}

// Handle order status updates
if (isset($_POST['update_order_status'])) {
    $orderId = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->execute([$status, $orderId]);
    $_SESSION['message'] = "Order status updated successfully";
    header("Location: ?page=orders");
    exit();
}

// Dashboard counts
$userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$productCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$orderCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$recentOrders = $pdo->query("SELECT o.order_id, u.username, o.total_price, o.status 
                             FROM orders o JOIN users u ON o.user_id = u.user_id 
                             ORDER BY o.created_at DESC LIMIT 5")->fetchAll();

// Contact inquiries counts
$inquiryCount = $pdo->query("SELECT COUNT(*) FROM contact_inquiries")->fetchColumn();
$newInquiryCount = $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'")->fetchColumn();

// Get order details if viewing a specific order
$orderDetails = null;
$orderItems = [];
$shippingAddress = [];

if (isset($_GET['view_order'])) {
    $orderId = (int)$_GET['view_order'];
    
    try {
        // Get basic order details
        $stmt = $pdo->prepare("
            SELECT o.*, u.username, u.email, u.phone 
            FROM orders o 
            JOIN users u ON o.user_id = u.user_id 
            WHERE o.order_id = ?
        ");
        $stmt->execute([$orderId]);
        $orderDetails = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($orderDetails) {
            // Get order items
            $stmt = $pdo->prepare("
                SELECT oi.*, p.name, p.image_url, p.description
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.product_id 
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$orderId]);
            $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate subtotal from order items
            $subtotal = 0;
            foreach ($orderItems as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }
            
            // Apply shipping promotion: Free shipping for orders over 1,000,000 MMK
            $shipping_fee = $subtotal > 1000000 ? 0 : 8000;
            $tax_rate = 0.05; // 5%
            $tax_amount = $subtotal * $tax_rate;
            $total_calculated = $subtotal + $shipping_fee + $tax_amount;
            
            // Set values for display
            $orderDetails['subtotal'] = $subtotal;
            $orderDetails['shipping_cost'] = $shipping_fee;
            $orderDetails['tax_amount'] = $tax_amount;
            $orderDetails['total_calculated'] = $total_calculated;
            $orderDetails['payment_method'] = $orderDetails['payment_method'] ?? 'Unknown';
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $orderDetails = null;
    }
}

$page = $_GET['page'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>LUXORA Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6d4c41;
            --primary-light: #9c786c;
            --primary-dark: #40241a;
            --secondary-color: #d7ccc8;
            --accent-color: #ffab91;
            --text-dark: #333;
            --text-light: #f5f5f5;
            --success-color: #4caf50;
            --warning-color: #ff9800;
            --danger-color: #f44336;
            --info-color: #2196f3;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f9f9f9;
            color: var(--text-dark);
        }

        /* Sidebar Styles */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
            color: var(--text-light);
            position: fixed;
            top: 0;
            left: 0;
            padding-top: 20px;
            width: 280px;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            transition: all 0.3s;
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }

        .sidebar-header img {
            height: 40px;
            transition: all 0.3s;
        }

        .sidebar-header .brand-text {
            font-weight: 600;
            font-size: 1.2rem;
            margin-left: 10px;
            color: white;
        }

        .sidebar-menu {
            padding: 0 15px;
        }

        .sidebar-menu a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            padding: 12px 15px;
            display: flex;
            align-items: center;
            border-radius: 6px;
            margin-bottom: 5px;
            transition: all 0.3s;
        }

        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar-menu a.active {
            background-color: var(--accent-color);
            color: var(--primary-dark);
            font-weight: 500;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 280px;
            padding: 30px;
            transition: all 0.3s;
        }

        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .header-title h2 {
            font-weight: 600;
            color: var(--primary-dark);
            margin: 0;
        }

        .header-title p {
            color: #777;
            margin: 5px 0 0;
            font-size: 0.9rem;
        }

        .user-profile {
            display: flex;
            align-items: center;
        }

        .user-profile img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
        }

        .user-profile .user-info small {
            display: block;
            color: #777;
            font-size: 0.8rem;
        }

        /* Dashboard Cards */
        .stats-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .stats-card .card-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 2.5rem;
            opacity: 0.2;
        }

        .stats-card h6 {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #777;
            margin-bottom: 10px;
        }

        .stats-card h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0;
        }

        .stats-card .card-footer {
            background: transparent;
            border: none;
            padding: 10px 0 0;
            font-size: 0.8rem;
        }

        .card-users {
            border-left: 4px solid var(--info-color);
        }

        .card-products {
            border-left: 4px solid var(--success-color);
        }

        .card-orders {
            border-left: 4px solid var(--warning-color);
        }

        .card-inquiries {
            border-left: 4px solid var(--info-color);
        }

        /* Tables */
        .data-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .data-table .table-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .data-table .table-title {
            font-weight: 600;
            margin: 0;
            color: var(--primary-dark);
        }

        .data-table .table {
            margin: 0;
        }

        .data-table .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #555;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        .data-table .table td {
            vertical-align: middle;
            border-top: 1px solid #f1f1f1;
        }

        .table-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
        }

        /* Enhanced Status Badges */
        .status-badge {
            padding: 8px 16px;
            font-weight: 600;
            font-size: 0.75rem;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            color: #856404;
            border: 2px solid #ffeaa7;
        }

        .status-processing {
            background: linear-gradient(135deg, #cce7ff, #99ceff);
            color: #004085;
            border: 2px solid #99ceff;
        }

        .status-shipped {
            background: linear-gradient(135deg, #d1ecf1, #a6e1ec);
            color: #0c5460;
            border: 2px solid #a6e1ec;
        }

        .status-delivered {
            background: linear-gradient(135deg, #d4edda, #a3e4b0);
            color: #155724;
            border: 2px solid #a3e4b0;
        }

        .status-cancelled {
            background: linear-gradient(135deg, #f8d7da, #f1aeb5);
            color: #721c24;
            border: 2px solid #f1aeb5;
        }

        .status-new {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            color: #856404;
            border: 2px solid #ffeaa7;
        }

        .status-responded {
            background: linear-gradient(135deg, #d4edda, #a3e4b0);
            color: #155724;
            border: 2px solid #a3e4b0;
        }

        /* Buttons */
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        /* Order Details Styles */
        .order-detail-card {
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            overflow: hidden;
            background: white;
        }

        .order-detail-header {
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
        }

        .order-detail-body {
            padding: 20px;
        }

        .order-item {
            
            padding: 35px;
            border-bottom: 1px solid #eee;
            align-items: center;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item-img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }

        .order-item-details {
            flex: 1;
        }

        .order-item-price {
            font-weight: 600;
            color: var(--primary-color);
            min-width: 100px;
            text-align: right;
        }

        .customer-info-card,
        .order-summary-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .summary-row:last-child {
            border-bottom: none;
            font-weight: 600;
            font-size: 1.1rem;
            color: var(--primary-color);
        }

        .free-shipping-badge {
            background: linear-gradient(135deg, #d4edda, #a3e4b0);
            color: #155724;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 8px;
        }

        .promotion-info {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border: 1px solid #90caf9;
            border-radius: 8px;
            padding: 10px 15px;
            margin: 10px 0;
            font-size: 0.85rem;
        }

        .promotion-info i {
            color: #1976d2;
            margin-right: 8px;
        }

        /* User Edit Modal */
        .user-edit-modal .modal-content {
            border-radius: 15px;
        }

        .user-edit-modal .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-bottom: none;
        }

        .user-edit-modal .modal-body {
            padding: 2rem;
        }

        /* Phone Number Styles */
        .phone-number {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 4px;
            border: 1px solid #e9ecef;
            font-size: 0.85rem;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 260px;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .menu-toggle {
                display: block !important;
            }
        }

        /* Menu Toggle Button */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-dark);
            cursor: pointer;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 20px;
            margin-top: 40px;
            color: #777;
            font-size: 0.9rem;
        }

        /* Alert Messages */
        .alert {
            border-radius: 10px;
            border: none;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header d-flex align-items-center">
            <img src="../Image/Logo.png" alt="Logo" class="logo">
            <span class="brand-text">LUXORA ADMIN</span>
        </div>
        <div class="sidebar-menu">
            <a href="?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="?page=users" class="<?= $page === 'users' ? 'active' : '' ?>">
                <i class="bi bi-people"></i> Users
            </a>
            <a href="?page=products" class="<?= $page === 'products' ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i> Products
            </a>
            <a href="?page=orders" class="<?= $page === 'orders' ? 'active' : '' ?>">
                <i class="bi bi-cart-check"></i> Orders
            </a>
            <a href="?page=inquiries" class="<?= $page === 'inquiries' ? 'active' : '' ?>">
                <i class="bi bi-envelope"></i> Inquiries
            </a>
            <a href="../logout.php">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header-bar">
            <div>
                <button class="menu-toggle d-lg-none">
                    <i class="bi bi-list"></i>
                </button>
                <div class="header-title">
                    <h2><?= ucfirst($page) ?></h2>
                    <p>Admin Panel Dashboard</p>
                </div>
            </div>
            <div class="user-profile">
                <div class="user-info">
                    <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
                    <small>Administrator</small>
                </div>
            </div>
        </div>

        <!-- Display Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?= $_SESSION['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if ($page === 'dashboard' && !isset($_GET['view_order'])): ?>
            <!-- Dashboard Content -->
            <div class="row">
                <div class="col-md-3">
                    <div class="stats-card card-users">
                        <i class="bi bi-people card-icon"></i>
                        <h6>Total Users</h6>
                        <h3><?= $userCount ?></h3>
                        <div class="card-footer">
                            <i class="bi bi-arrow-up text-success"></i> Active users
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card card-products">
                        <i class="bi bi-box-seam card-icon"></i>
                        <h6>Total Products</h6>
                        <h3><?= $productCount ?></h3>
                        <div class="card-footer">
                            <i class="bi bi-arrow-up text-success"></i> Available products
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card card-orders">
                        <i class="bi bi-cart-check card-icon"></i>
                        <h6>Total Orders</h6>
                        <h3><?= $orderCount ?></h3>
                        <div class="card-footer">
                            <i class="bi bi-arrow-up text-success"></i> All-time orders
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card card-inquiries">
                        <i class="bi bi-envelope card-icon"></i>
                        <h6>New Inquiries</h6>
                        <h3><?= $newInquiryCount ?></h3>
                        <div class="card-footer">
                            <i class="bi bi-envelope-exclamation text-warning"></i> Need response
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-lg-8">
                    <div class="data-table">
                        <div class="table-header">
                            <h4 class="table-title">Recent Orders</h4>
                            <a href="?page=orders" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td>#<?= $order['order_id'] ?></td>
                                            <td><?= htmlspecialchars($order['username']) ?></td>
                                            <td>MMk <?= number_format($order['total_price']) ?></td>
                                            <td>
                                                <?php
                                                $statusClass = 'status-' . strtolower($order['status']);
                                                $statusIcon = '';
                                                switch (strtolower($order['status'])) {
                                                    case 'pending':
                                                        $statusIcon = 'bi-clock';
                                                        break;
                                                    case 'processing':
                                                        $statusIcon = 'bi-gear';
                                                        break;
                                                    case 'shipped':
                                                        $statusIcon = 'bi-truck';
                                                        break;
                                                    case 'delivered':
                                                        $statusIcon = 'bi-check-circle';
                                                        break;
                                                    case 'cancelled':
                                                        $statusIcon = 'bi-x-circle';
                                                        break;
                                                    default:
                                                        $statusIcon = 'bi-question-circle';
                                                }
                                                ?>
                                                <span class="status-badge <?= $statusClass ?>">
                                                    <i class="bi <?= $statusIcon ?>"></i>
                                                    <?= ucfirst($order['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="?page=dashboard&view_order=<?= $order['order_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="recent-orders">
                        <h5 class="mb-4">Quick Stats</h5>
                        <div class="order-item">
                            <div class="order-info">
                                <div class="order-icon">
                                    <i class="bi bi-currency-dollar"></i>
                                </div>
                                <div class="order-details">
                                    <h6>Today's Revenue</h6>
                                    <small>Total income for today</small>
                                </div>
                            </div>
                            <div class="order-amount">
                                <strong>MMk 1,245,000</strong>
                            </div>
                        </div>
                        <div class="order-item">
                            <div class="order-info">
                                <div class="order-icon">
                                    <i class="bi bi-cart"></i>
                                </div>
                                <div class="order-details">
                                    <h6>Today's Orders</h6>
                                    <small>Total orders placed today</small>
                                </div>
                            </div>
                            <div class="order-amount">
                                <strong>24</strong>
                            </div>
                        </div>
                        <div class="order-item">
                            <div class="order-info">
                                <div class="order-icon">
                                    <i class="bi bi-person-plus"></i>
                                </div>
                                <div class="order-details">
                                    <h6>New Customers</h6>
                                    <small>Registered today</small>
                                </div>
                            </div>
                            <div class="order-amount">
                                <strong>5</strong>
                            </div>
                        </div>
                        <div class="order-item">
                            <div class="order-info">
                                <div class="order-icon">
                                    <i class="bi bi-star"></i>
                                </div>
                                <div class="order-details">
                                    <h6>Product Reviews</h6>
                                    <small>New reviews today</small>
                                </div>
                            </div>
                            <div class="order-amount">
                                <strong>3</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($page === 'dashboard' && isset($_GET['view_order'])): ?>
            <!-- Order Details View -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Order Details #<?= htmlspecialchars($orderDetails['order_id'] ?? 'N/A') ?></h3>
                <a href="?page=dashboard" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if ($orderDetails): ?>
                <div class="row">
                    <div class="col-lg-8">
                        <div class="order-detail-card">
                            <div class="order-detail-header">
                                <h4 class="mb-0">Order Items</h4>
                            </div>
                            <div class="order-detail-body">
                                <?php if (!empty($orderItems)): ?>
                                    <?php foreach ($orderItems as $item): ?>
                                        <div class="order-item">
                                            <img src="../<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="order-item-img" onerror="this.src='../assets/placeholder.jpg'">
                                            <div class="order-item-details">
                                                <h5><?= htmlspecialchars($item['name']) ?></h5>
                                                <p class="mb-1 text-muted"><?= htmlspecialchars(substr($item['description'] ?? '', 0, 100)) ?>...</p>
                                                <p class="mb-0">Quantity: <?= $item['quantity'] ?></p>
                                            </div>
                                            <div class="order-item-price">
                                                MMk <?= number_format($item['price']) ?> × <?= $item['quantity'] ?><br>
                                                <strong>MMk <?= number_format($item['price'] * $item['quantity']) ?></strong>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-cart-x display-4 text-muted"></i>
                                        <p class="text-muted mt-2">No items found for this order.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="customer-info-card">
                            <h5 class="mb-3">Customer Information</h5>
                            <p><strong>Name:</strong> <?= htmlspecialchars($orderDetails['username']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($orderDetails['email']) ?></p>
                            <?php if (!empty($orderDetails['phone'])): ?>
                                <p><strong>Phone:</strong> <span class="phone-number"><?= htmlspecialchars($orderDetails['phone']) ?></span></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="order-summary-card">
                            <h5 class="mb-3">Order Summary</h5>
                            
                            <!-- Promotion Information -->
                            <?php if ($orderDetails['subtotal'] > 1000000): ?>
                                <div class="promotion-info">
                                    <i class="bi bi-truck"></i>
                                    <strong>Free Shipping Applied!</strong> Orders over MMk 1,000,000 qualify for free shipping.
                                </div>
                            <?php endif; ?>
                            
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span>MMk <?= number_format($orderDetails['subtotal']) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Shipping:
                                    <?php if ($orderDetails['shipping_cost'] == 0): ?>
                                        <span class="free-shipping-badge">FREE</span>
                                    <?php endif; ?>
                                </span>
                                <span>
                                    <?php if ($orderDetails['shipping_cost'] == 0): ?>
                                        <span class="text-success">MMk 0</span>
                                    <?php else: ?>
                                        MMk <?= number_format($orderDetails['shipping_cost']) ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="summary-row">
                                <span>Tax (5%):</span>
                                <span>MMk <?= number_format($orderDetails['tax_amount']) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Total:</span>
                                <span>MMk <?= number_format($orderDetails['total_calculated']) ?></span>
                            </div>
                            
                            <div class="mt-4">
                                <p><strong>Payment Method:</strong> <?= ucfirst($orderDetails['payment_method']) ?></p>
                                <p><strong>Order Status:</strong> 
                                    <?php
                                    $statusClass = 'status-' . strtolower($orderDetails['status']);
                                    $statusIcon = '';
                                    switch (strtolower($orderDetails['status'])) {
                                        case 'pending':
                                            $statusIcon = 'bi-clock';
                                            break;
                                        case 'processing':
                                            $statusIcon = 'bi-gear';
                                            break;
                                        case 'shipped':
                                            $statusIcon = 'bi-truck';
                                            break;
                                        case 'delivered':
                                            $statusIcon = 'bi-check-circle';
                                            break;
                                        case 'cancelled':
                                            $statusIcon = 'bi-x-circle';
                                            break;
                                        default:
                                            $statusIcon = 'bi-question-circle';
                                    }
                                    ?>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <i class="bi <?= $statusIcon ?>"></i>
                                        <?= ucfirst($orderDetails['status']) ?>
                                    </span>
                                </p>
                                <p><strong>Order Date:</strong> <?= date('F j, Y g:i A', strtotime($orderDetails['created_at'])) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i> Order not found or you don't have permission to view this order.
                </div>
            <?php endif; ?>

        <?php elseif ($page === 'users'):
            // Check if phone column exists, if not add it
            try {
                $checkColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'phone'");
                if ($checkColumn->rowCount() == 0) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) DEFAULT NULL");
                }
            } catch (Exception $e) {
                // Column might already exist, ignore error
            }
            
            $users = $pdo->query("SELECT * FROM users ORDER BY user_id DESC")->fetchAll(); ?>
            <!-- Users Content -->
            <div class="data-table">
                <div class="table-header">
                    <h4 class="table-title">Users Management</h4>
                    <div>
                        <button class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-filter"></i> Filter
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= $user['user_id'] ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                                                <span class="text-white fw-bold"><?= strtoupper(substr($user['username'], 0, 1)) ?></span>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($user['username']) ?></strong><br>
                                                <small class="text-muted">Member since <?= date('M Y', strtotime($user['created_at'])) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <?php if (!empty($user['phone'])): ?>
                                            <span class="phone-number"><?= htmlspecialchars($user['phone']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not set</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $user['role'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>">
                                            <?= ucfirst($user['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">Active</span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-outline-primary edit-user" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#userEditModal"
                                                    data-userid="<?= $user['user_id'] ?>"
                                                    data-username="<?= htmlspecialchars($user['username']) ?>"
                                                    data-email="<?= htmlspecialchars($user['email']) ?>"
                                                    data-phone="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                                <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user? This will also delete all their orders, addresses, and cart items.');">
                                                    <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                                    <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- User Edit Modal -->
            <div class="modal fade user-edit-modal" id="userEditModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit User Information</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" action="">
                            <div class="modal-body">
                                <input type="hidden" name="user_id" id="editUserId">
                                <div class="mb-3">
                                    <label for="editUsername" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="editUsername" readonly>
                                </div>
                                <div class="mb-3">
                                    <label for="editEmail" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="editEmail" readonly>
                                </div>
                                <div class="mb-3">
                                    <label for="editPhone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="editPhone" name="phone" placeholder="Enter phone number">
                                    <div class="form-text">Format: +959123456789 or 09123456789</div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="update_user" class="btn btn-primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        <?php elseif ($page === 'products'):
            $products = $pdo->query("
                SELECT p.*, c.name AS category_name
                FROM products p
                JOIN categories c ON p.category_id = c.category_id
                ORDER BY p.product_id DESC
            ")->fetchAll(); ?>
            <!-- Products Content -->
            <div class="data-table">
                <div class="table-header">
                    <h4 class="table-title">Products Management</h4>
                    <div>
                        <a href="admin_add_product.php" class="btn btn-sm btn-primary me-2">
                            <i class="bi bi-plus"></i> Add Product
                        </a>
                        <button class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-filter"></i> Filter
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= $product['product_id'] ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="../<?= $product['image_url'] ?>" class="table-img me-2" onerror="this.src='../assets/placeholder.jpg'">
                                            <div>
                                                <strong><?= htmlspecialchars($product['name']) ?></strong><br>
                                                <small class="text-muted"><?= substr(htmlspecialchars($product['description']), 0, 50) ?>...</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($product['category_name']) ?></td>
                                    <td>MMk <?= number_format($product['price']) ?></td>
                                    <td><?= $product['stock_quantity'] ?></td>
                                    <td>
                                        <span class="badge <?= $product['stock_quantity'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $product['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="admin_edit_product.php?id=<?= $product['product_id'] ?>"
                                          class="btn btn-sm btn-outline-primary me-1">
                                          <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="admin_delete_product.php" method="POST" onsubmit="return confirm('Delete this product?');"
                                          style="display:inline;">
                                          <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                          <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                          </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($page === 'orders'):
            $orders = $pdo->query("
                SELECT o.*, u.username, u.phone
                FROM orders o
                JOIN users u ON o.user_id = u.user_id
                ORDER BY o.created_at DESC
            ")->fetchAll(); ?>
            <!-- Orders Content -->
            <div class="data-table">
                <div class="table-header">
                    <h4 class="table-title">Orders Management</h4>
                    <div>
                        <button class="btn btn-sm btn-outline-secondary me-2">
                            <i class="bi bi-download"></i> Export
                        </button>
                        <button class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-filter"></i> Filter
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?= $order['order_id'] ?></td>
                                    <td><?= htmlspecialchars($order['username']) ?></td>
                                    <td>
                                        <?php if (!empty($order['phone'])): ?>
                                            <small class="phone-number"><?= htmlspecialchars($order['phone']) ?></small>
                                        <?php else: ?>
                                            <small class="text-muted">No phone</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                                    <td>MMk <?= number_format($order['total_price']) ?></td>
                                    <td><?= ucfirst($order['payment_method']) ?></td>
                                    <td>
                                        <form action="" method="POST" class="d-inline">
                                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                                <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                                <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                                <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_order_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <a href="?page=dashboard&view_order=<?= $order['order_id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($page === 'inquiries'):
            $inquiries = $pdo->query("SELECT * FROM contact_inquiries ORDER BY created_at DESC")->fetchAll();
            $totalInquiries = $pdo->query("SELECT COUNT(*) FROM contact_inquiries")->fetchColumn();
            $newInquiries = $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'")->fetchColumn();
            $respondedInquiries = $pdo->query("SELECT COUNT(*) FROM contact_inquiries WHERE status = 'responded'")->fetchColumn();
            ?>
            <!-- Inquiries Content -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stats-card card-inquiries">
                        <i class="bi bi-envelope card-icon"></i>
                        <h6>Total Inquiries</h6>
                        <h3><?= $totalInquiries ?></h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <i class="bi bi-envelope-exclamation card-icon" style="color: var(--warning-color);"></i>
                        <h6>New Inquiries</h6>
                        <h3><?= $newInquiries ?></h3>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <i class="bi bi-envelope-check card-icon" style="color: var(--success-color);"></i>
                        <h6>Responded Inquiries</h6>
                        <h3><?= $respondedInquiries ?></h3>
                    </div>
                </div>
            </div>

            <div class="data-table">
                <div class="table-header">
                    <h4 class="table-title">Contact Inquiries</h4>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inquiries as $inquiry): ?>
                                <tr>
                                    <td><?= $inquiry['id'] ?></td>
                                    <td><?= htmlspecialchars($inquiry['name']) ?></td>
                                    <td><?= htmlspecialchars($inquiry['email']) ?></td>
                                    <td>
                                        <?php if (!empty($inquiry['phone'])): ?>
                                            <span class="phone-number"><?= htmlspecialchars($inquiry['phone']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($inquiry['subject']) ?></td>
                                    <td><?= htmlspecialchars(substr($inquiry['message'], 0, 50)) ?>...</td>
                                    <td><?= date('M j, Y g:i A', strtotime($inquiry['created_at'])) ?></td>
                                    <td>
                                        <form action="" method="POST" class="d-inline">
                                            <input type="hidden" name="inquiry_id" value="<?= $inquiry['id'] ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="new" <?= $inquiry['status'] === 'new' ? 'selected' : '' ?>>New</option>
                                                <option value="responded" <?= $inquiry['status'] === 'responded' ? 'selected' : '' ?>>Responded</option>
                                            </select>
                                            <input type="hidden" name="update_inquiry_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary view-inquiry" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#inquiryModal"
                                                data-name="<?= htmlspecialchars($inquiry['name']) ?>"
                                                data-email="<?= htmlspecialchars($inquiry['email']) ?>"
                                                data-phone="<?= htmlspecialchars($inquiry['phone'] ?? '') ?>"
                                                data-subject="<?= htmlspecialchars($inquiry['subject']) ?>"
                                                data-message="<?= htmlspecialchars($inquiry['message']) ?>"
                                                data-date="<?= date('M j, Y g:i A', strtotime($inquiry['created_at'])) ?>">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                        <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this inquiry?');">
                                            <input type="hidden" name="inquiry_id" value="<?= $inquiry['id'] ?>">
                                            <button type="submit" name="delete_inquiry" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Inquiry Modal -->
            <div class="modal fade" id="inquiryModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Inquiry Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> <span id="modalName"></span></p>
                                    <p><strong>Email:</strong> <span id="modalEmail"></span></p>
                                    <p><strong>Phone:</strong> <span id="modalPhone"></span></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Date:</strong> <span id="modalDate"></span></p>
                                    <p><strong>Subject:</strong> <span id="modalSubject"></span></p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <strong>Message:</strong>
                                <div class="border p-3 mt-2 rounded">
                                    <p id="modalMessage" class="mb-0"></p>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <a href="#" id="modalReplyLink" class="btn btn-primary">
                                <i class="bi bi-reply"></i> Reply via Email
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> Page not found.
            </div>
        <?php endif; ?>

        <div class="footer">
            <p>© 2025 LUXORA Furniture. All rights reserved.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar on mobile
        document.querySelector('.menu-toggle')?.addEventListener('click', function () {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function (event) {
            const sidebar = document.querySelector('.sidebar');
            const menuToggle = document.querySelector('.menu-toggle');

            if (window.innerWidth < 992 &&
                !sidebar.contains(event.target) &&
                !menuToggle.contains(event.target) &&
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });

        // Handle image errors
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('img').forEach(img => {
                img.addEventListener('error', function() {
                    this.src = '../assets/placeholder.jpg';
                });
            });

            // Handle user edit modal
            const userEditModal = document.getElementById('userEditModal');
            if (userEditModal) {
                userEditModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const userId = button.getAttribute('data-userid');
                    const username = button.getAttribute('data-username');
                    const email = button.getAttribute('data-email');
                    const phone = button.getAttribute('data-phone');

                    document.getElementById('editUserId').value = userId;
                    document.getElementById('editUsername').value = username;
                    document.getElementById('editEmail').value = email;
                    document.getElementById('editPhone').value = phone || '';
                });
            }

            // Handle inquiry modal
            const inquiryModal = document.getElementById('inquiryModal');
            if (inquiryModal) {
                inquiryModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const name = button.getAttribute('data-name');
                    const email = button.getAttribute('data-email');
                    const phone = button.getAttribute('data-phone');
                    const subject = button.getAttribute('data-subject');
                    const message = button.getAttribute('data-message');
                    const date = button.getAttribute('data-date');

                    document.getElementById('modalName').textContent = name;
                    document.getElementById('modalEmail').textContent = email;
                    document.getElementById('modalPhone').textContent = phone || 'Not provided';
                    document.getElementById('modalSubject').textContent = subject;
                    document.getElementById('modalMessage').textContent = message;
                    document.getElementById('modalDate').textContent = date;
                    
                    // Set up reply link
                    document.getElementById('modalReplyLink').href = `mailto:${email}?subject=Re: ${encodeURIComponent(subject)}`;
                });
            }
        });
    </script>
</body>
</html>