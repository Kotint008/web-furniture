<?php
// Start session at the top
session_start();

// Database connection configuration
$host = 'localhost';
$dbname = 'furniture_platform';
$username = 'root';
$password = '';

try {
    // Create PDO instance
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection error. Please try again later.");
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $userId = $_SESSION['user_id'];
    $uploadDir = '../uploads/avatars/';
    
    // Create upload directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $fileExtension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
    $fileName = 'avatar_' . $userId . '_' . time() . '.' . $fileExtension;
    $targetPath = $uploadDir . $fileName;
    
    // Validate file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($_FILES['avatar']['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, and GIF images are allowed.']);
        exit;
    }
    
    if ($_FILES['avatar']['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'Image size must be less than 2MB.']);
        exit;
    }
    
    // Move uploaded file
    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
        // Update database
        try {
            $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
            $stmt->execute([$fileName, $userId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Avatar updated successfully!',
                'newAvatar' => $targetPath
            ]);
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload image.']);
    }
    exit;
}

// Initialize user data and other variables
$user = null;
$order_count = 0;
$recent_orders = [];

try {
    // Get user data
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // If no user found, force logout
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit;
    }

    // Get order count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $order_count = $stmt->fetchColumn();

    // Get wishlist count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $wishlist_count = $stmt->fetchColumn();

    // Get recent orders (last 3)
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database query failed: " . $e->getMessage());
    // Don't die here - we'll show the error message in the UI
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account | Luxora Furniture</title>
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
            background-color: #adb521ff;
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

        /* Avatar Upload Styles */
.avatar-upload-container {
    position: relative;
}

.avatar-upload-form {
    display: none;
    position: absolute;
    bottom: -60px;
    left: 0;
    background: white;
    padding: 15px;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    z-index: 10;
    width: 250px;
}

.avatar-upload-form.active {
    display: block;
}

.avatar-upload-form .btn {
    margin-top: 10px;
    width: 100%;
}

.file-input-wrapper {
    position: relative;
    overflow: hidden;
    display: inline-block;
    width: 100%;
}

.file-input-wrapper input[type=file] {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

.file-input-label {
    display: block;
    padding: 10px;
    background: var(--light-gray);
    border-radius: 4px;
    text-align: center;
    cursor: pointer;
}

.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 25px;
    background: var(--success-color);
    color: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    transform: translateX(200%);
    transition: transform 0.3s ease;
    z-index: 10000;
}

.notification.show {
    transform: translateX(0);
}

.notification.error {
    background: var(--danger-color);
}
    </style>
</head>
<body>
    <!-- Header -->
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
                    <a href="../Page/account.php" class="user-account">
                        <i class="fa-solid fa-user"></i>
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        <i class="fa-solid fa-caret-down"></i>
                    </a>
                    <div class="dropdown-content">
                        <a href="../Page/account.php">My Account</a>
                        <a href="../Page/order_details.php">Order History</a>
                        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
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

    <!-- Profile Navigation -->
    <nav class="profile-nav">
<div class="profile-nav">
        <div class="container">
            <ul>
                <li><a href="profile_page.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="active"><a href="order_history.php"><i class="fas fa-box-open"></i> My Orders</a></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </div>
    </nav>

    

    <div class=" container luxury-breadcrumbs">
            <a href="../Page/Webpage.php">Home</a>
            <a href="#">Collections</a>
            <a href="../Page/show_product.php">All Products</a>
            
        </div>

    <!-- Main Profile Content -->
    <main class="profile-container">
        
        <div class="container">
            <?php if (isset($e)): ?>
                
            <?php endif; ?>

            <!-- Profile Header -->
            <section class="profile-header">
               <div class="profile-avatar avatar-upload-container">
        <img src="<?php echo htmlspecialchars($user['profile_image'] ?? 'https://via.placeholder.com/150'); ?>" 
             alt="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>">
        <button class="edit-avatar"><i class="fas fa-camera"></i></button>
        
        <form id="avatarUploadForm" class="avatar-upload-form" enctype="multipart/form-data">
            <input type="file" name="avatar" id="avatarInput" accept="image/*" required>
            <button type="submit" class="btn btn-primary">Upload</button>
            <button type="button" class="btn btn-secondary cancel-upload">Cancel</button>
        </form>
    </div>
                
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
                    <p class="member-since">Member since <?php echo date('F Y', strtotime($user['created_at'] ?? 'now')); ?></p>
                    <div class="profile-stats">
                        <div class="stat-item">
                            <strong><?php echo $order_count; ?></strong>
                            <span>Orders</span>
                        </div>
                        <div class="stat-item">
                            <strong><?php echo $user['loyalty_points'] ?? 0; ?></strong>
                            <span>Loyalty Points</span>
                        </div>
                       
                    </div>
                </div>
                <div class="profile-actions">
                    <a href="edit_profile.php" class="btn btn-primary"><i class="fas fa-pencil-alt"></i> Edit Profile</a>
                    <a href="" class="btn btn-secondary"><i class="fas fa-bell"></i> Notifications</a>
                </div>
            </section>

            <!-- Dashboard Content -->
            <section id="dashboard" class="profile-section active">
                <div class="dashboard-grid">
                    <!-- Recent Orders -->
                    <div class="dashboard-card recent-orders">
                        <div class="card-header">
                            <h3>Recent Orders</h3>
                            <a href="order_history.php" class="view-all">View All</a>
                        </div>
                        <div class="order-list">
                            <?php if (!empty($recent_orders)): ?>
                                <?php foreach ($recent_orders as $order): ?>
                                    <div class="order-item">
                                        <div class="order-id">#<?php echo $order['order_id']; ?></div>
                                        <div class="order-date"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></div>
                                        <div class="order-status <?php echo strtolower($order['status']); ?>">
                                            <?php echo $order['status']; ?>
                                        </div>
                                        <div class="order-total">$<?php echo number_format($order['total_amount'], 2); ?></div>
                                        <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="order-details">Details</a>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>Orders has been recently added to order
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Account Summary -->
                    <div class="dashboard-card account-summary">
                        <div class="card-header">
                            <h3>Account Summary</h3>
                        </div>
                        <div class="summary-content">
                            <div class="summary-item">
                                <i class="fas fa-wallet"></i>
                                <div>
                                    <h4>Store Credit</h4>
                                    <p>$<?php echo number_format($user['store_credit'] ?? 0, 2); ?></p>
                                </div>
                            </div>
                            <div class="summary-item">
                                <i class="fas fa-tag"></i>
                                <div>
                                    <h4>Available Coupons</h4>
                                    <p><?php echo $user['available_coupons'] ?? 0; ?></p>
                                </div>
                            </div>
                            <div class="summary-item">
                                <i class="fas fa-star"></i>
                                <div>
                                    <h4>Loyalty Points</h4>
                                    <p><?php echo $user['loyalty_points'] ?? 0; ?> pts</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recommended Products -->
                    <div class="dashboard-card recommended-products">
                        <div class="card-header">
                            <h3>Recommended For You</h3>
                        </div>
                        <div class="product-grid">
                            <?php
                            $recommended_products = [];
                            if (isset($_SESSION['user_id'])) {
                                try {
                                    $stmt = $pdo->prepare("SELECT p.product_id, p.name, p.price, p.image_url 
                                                          FROM products p
                                                          JOIN product_categories pc ON p.category_id = pc.category_id
                                                          WHERE pc.category_id IN (
                                                              SELECT DISTINCT pc.category_id 
                                                              FROM orders o
                                                              JOIN order_items oi ON o.order_id = oi.order_id
                                                              JOIN products p ON oi.product_id = p.product_id
                                                              JOIN product_categories pc ON p.category_id = pc.category_id
                                                              WHERE o.user_id = ?
                                                          )
                                                          ORDER BY RAND() LIMIT 2");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    $recommended_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                } catch (PDOException $e) {
                                    error_log("Error fetching recommended products: " . $e->getMessage());
                                }
                            }
                            ?>
                            
                            <?php if (!empty($recommended_products)): ?>
                                <?php foreach ($recommended_products as $product): ?>
                                    <div class="product-item">
                                        <img src="../<?php echo htmlspecialchars($product['image_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                                        <p>$<?php echo number_format($product['price'], 2); ?></p>
                                        <a href="../Page/show_product.php?product_id=<?php echo $product['product_id']; ?>" 
                                           class="btn-sm">View Product</a>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>No recommendations available yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Shopping Preferences -->
                    <div class="dashboard-card preferences">
                        <div class="card-header">
                            <h3>Your Preferences</h3>
                        </div>
                        <div class="preferences-content">
                            <div class="preference-item">
                                <h4>Favorite Categories</h4>
                                <div class="tags">
                                    <?php
                                    $favorite_categories = [];
                                    if (isset($_SESSION['user_id'])) {
                                        try {
                                            $stmt = $pdo->prepare("SELECT pc.name 
                                                                  FROM user_preferences up
                                                                  JOIN product_categories pc ON up.category_id = pc.category_id
                                                                  WHERE up.user_id = ? AND up.is_favorite = 1
                                                                  LIMIT 3");
                                            $stmt->execute([$_SESSION['user_id']]);
                                            $favorite_categories = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
                                        } catch (PDOException $e) {
                                            error_log("Error fetching favorite categories: " . $e->getMessage());
                                        }
                                    }
                                    
                                    if (!empty($favorite_categories)) {
                                        foreach ($favorite_categories as $category) {
                                            echo '<span class="tag">' . htmlspecialchars($category) . '</span>';
                                        }
                                    } else {
                                        echo '<p>No favorite categories selected yet.</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="preference-item">
                                <h4>Notification Preferences</h4>
                                <div class="switches">
                                    <label class="switch">
                                        <input type="checkbox" name="email_notifications" 
                                            <?php echo ($user['email_notifications'] ?? 1) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                        <span>Email Notifications</span>
                                    </label>
                                    <label class="switch">
                                        <input type="checkbox" name="sms_notifications"
                                            <?php echo ($user['sms_notifications'] ?? 0) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                        <span>SMS Notifications</span>
                                    </label>
                                    <label class="switch">
                                        <input type="checkbox" name="push_notifications"
                                            <?php echo ($user['push_notifications'] ?? 0) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                        <span>Push Notifications</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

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
        // Include the JavaScript from the ShopEase example
        document.addEventListener('DOMContentLoaded', function () {
            // Profile navigation tabs
            const profileSections = document.querySelectorAll('.profile-section');
            const profileNavLinks = document.querySelectorAll('.profile-nav a');

            // Show dashboard by default, hide others
            profileSections.forEach(section => {
                if (!section.classList.contains('active')) {
                    section.style.display = 'none';
                }
            });

            // Handle navigation clicks
            profileNavLinks.forEach(link => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();

                    // Get target section ID
                    const targetId = this.getAttribute('href');
                    const targetSection = document.querySelector(targetId);

                    // Update active states
                    profileNavLinks.forEach(navLink => {
                        navLink.parentElement.classList.remove('active');
                    });
                    this.parentElement.classList.add('active');

                    // Hide all sections
                    profileSections.forEach(section => {
                        section.style.display = 'none';
                        section.classList.remove('active');
                    });

                    // Show target section if it exists on this page
                    if (targetSection) {
                        targetSection.style.display = 'block';
                        targetSection.classList.add('active');
                    } else {
                        // Navigate to the linked page
                        window.location.href = this.getAttribute('href');
                    }
                });
            });

            // Edit avatar functionality
          

            // Switch toggle functionality
            const switches = document.querySelectorAll('.switch input');
            switches.forEach(switchInput => {
                switchInput.addEventListener('change', function () {
                    const settingName = this.name;
                    const isChecked = this.checked ? 1 : 0;
                    
                    fetch('update_preferences.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            preference: settingName,
                            value: isChecked
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) {
                            // Revert if update failed
                            this.checked = !this.checked;
                            alert('Failed to update preference: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        this.checked = !this.checked;
                        alert('An error occurred while updating your preference.');
                    });
                });
            });

            // Responsive navigation for smaller screens
            if (window.innerWidth < 768) {
                const profileNav = document.querySelector('.profile-nav .container');
                const hamburger = document.createElement('div');
                hamburger.className = 'hamburger';
                hamburger.innerHTML = '<span></span><span></span><span></span>';

                profileNav.prepend(hamburger);

                const navList = profileNav.querySelector('ul');
                navList.style.display = 'none';

                hamburger.addEventListener('click', function () {
                    if (navList.style.display === 'none') {
                        navList.style.display = 'flex';
                        navList.style.flexDirection = 'column';
                        navList.style.position = 'absolute';
                        navList.style.top = '100%';
                        navList.style.left = '0';
                        navList.style.right = '0';
                        navList.style.backgroundColor = 'var(--dark-color)';
                        navList.style.padding = '15px';
                        navList.style.zIndex = '1000';
                    } else {
                        navList.style.display = 'none';
                    }
                });
            }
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

        document.addEventListener('DOMContentLoaded', function () {
    // Avatar upload functionality
    const editAvatarBtn = document.querySelector('.edit-avatar');
    const avatarUploadForm = document.getElementById('avatarUploadForm');
    const avatarInput = document.getElementById('avatarInput');
    const cancelUploadBtn = document.querySelector('.cancel-upload');
    const profileAvatarImg = document.querySelector('.profile-avatar img');
    
    if (editAvatarBtn) {
        editAvatarBtn.addEventListener('click', function() {
            avatarUploadForm.style.display = 'block';
        });
    }
    
    if (cancelUploadBtn) {
        cancelUploadBtn.addEventListener('click', function() {
            avatarUploadForm.style.display = 'none';
            avatarInput.value = '';
        });
    }
    
    if (avatarUploadForm) {
        avatarUploadForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!avatarInput.files || avatarInput.files.length === 0) {
                showNotification('Please select an image file.', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('avatar', avatarInput.files[0]);
            
            fetch('upload_avatar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message);
                    profileAvatarImg.src = data.newAvatar + '?' + new Date().getTime(); // Add cache buster
                    avatarUploadForm.style.display = 'none';
                    avatarInput.value = '';
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('An error occurred while uploading your avatar.', 'error');
            });
        });
    }
    
    // Notification function
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.classList.add('show');
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 500);
            }, 3000);
        }, 10);
    }
});
    </script>
</body>
</html>