<?php
// THIS MUST BE THE VERY FIRST LINE IN YOUR FILE
session_start();

$user = null;
$pdo = null; // Initialize pdo variable

// Database connection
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
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    // Don't set $pdo if connection fails
    $pdo = null;
}

// Fetch all occasion events
$allEvents = [];
$occasionProducts = [];
$error = null;

if ($pdo) {
    try {
        $eventsStmt = $pdo->query("SELECT * FROM occasion_events ORDER BY name");
        $allEvents = $eventsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch products linked to events
        $productsStmt = $pdo->query("
            SELECT p.*, 
                   GROUP_CONCAT(DISTINCT oe.name ORDER BY oe.name SEPARATOR ', ') as event_names,
                   GROUP_CONCAT(DISTINCT oe.id ORDER BY oe.id SEPARATOR ',') as event_ids
            FROM products p
            JOIN product_occasion_events poe ON p.product_id = poe.product_id
            JOIN occasion_events oe ON poe.occasion_event_id = oe.id
            GROUP BY p.product_id
            ORDER BY p.name
        ");
        $occasionProducts = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($occasionProducts)) {
            $checkJunction = $pdo->query("SELECT COUNT(*) as count FROM product_occasion_events");
            $junctionCount = $checkJunction->fetch(PDO::FETCH_ASSOC)['count'];

            if ($junctionCount == 0) {
                $error = "No products have been assigned to occasion events yet.";
            } else {
                $checkProducts = $pdo->query("SELECT COUNT(*) as count FROM products");
                $productsCount = $checkProducts->fetch(PDO::FETCH_ASSOC)['count'];

                if ($productsCount == 0) {
                    $error = "No products found in the system.";
                } else {
                    $error = "Products exist but none are marked for occasions.";
                }
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
} else {
    $error = "Unable to connect to database. Please try again later.";
}

// Initialize cart count
$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = count($_SESSION['cart']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Discover premium furniture for weddings, parties, and special events at LUXORA.">
    <title>Occasion Collections - LUXORA Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="../style.css">

    <style>
        /* Notification styling */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 5px;
            color: white;
            z-index: 1000;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.5s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .notification.show {
            opacity: 1;
            transform: translateX(0);
        }

        .notification.success {
            background-color: #4CAF50;
        }

        .notification.error {
            background-color: #f44336;
        }

        /* Quick view modal styling */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-overlay.active {
            display: flex;
        }

        .quick-view-modal {
            background: white;
            border-radius: 8px;
            width: 90%;
            max-width: 800px;
            max-height: 20vh;
            overflow-y: auto;
            position: relative;
        }

        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            cursor: pointer;
            font-size: 1.5rem;
            z-index: 10;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 1);
        }

        .modal-content {
            display: flex;
            flex-direction: column;
        }

        @media (min-width: 768px) {
            .modal-content {
                flex-direction: row;
            }
        }

        .modal-image {
            flex: 1;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-image img {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 5px;
        }

        .modal-details {
            flex: 1;
            padding: 20px;
        }

        .modal-title {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: #c8ca53ff;
        }

        .modal-price-container {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .modal-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: #c8ca53ff;
        }

        .original-price {
            text-decoration: line-through;
            color: #95a5a6;
            font-size: 1.2rem;
        }

        .discount-percentage {
            background-color: #e74c3c;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .modal-events {
            margin-bottom: 15px;
            color: #7f8c8d;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal-description {
            margin-bottom: 20px;
            line-height: 1.6;
            color: #b8a241ff;
        }

        .modal-actions {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 36px;
            height: 36px;
            border: 1px solid #ddd;
            background: #f8f9fa;
            cursor: pointer;
            border-radius: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .quantity-btn:hover {
            background: #e9ecef;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 1rem;
        }

        .add-to-cart-btn {
            background-color: #c8ca53ff;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.3s;
            font-size: 1rem;
        }

        .add-to-cart-btn:hover {
            background-color: #c3c60bff;
        }

        .add-to-cart-btn:disabled {
            background-color: #95a5a6;
            cursor: not-allowed;
        }

        /* Event filters */
        .event-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-bottom: 30px;
            padding: 0 15px;
        }

        .event-filter {
            padding: 10px 18px;
            background-color: #d9d930ff;
            border: 1px solid #dfbf31ff;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .event-filter:hover,
        .event-filter.active {
            background-color: #d4de23ff;
            color: white;
            border-color: #b4b444ff;
        }

        /* Products grid */
        .occasion-products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            padding: 40px 145px;
        }

        .occasion-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            background: white;
        }

        .occasion-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .badge-container {
            position: relative;
        }

        .discount-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background-color: #e74c3c;
            color: white;
            padding: 5px 10px;
            border-radius: 3px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 2;
        }

        .occasion-img-container {
            position: relative;
            overflow: hidden;
            height: 220px;
        }

        .occasion-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }

        .occasion-card:hover .occasion-img {
            transform: scale(1.05);
        }

        .quick-view-btn {
            position: absolute;
            bottom: -50px;
            left: 0;
            width: 100%;
            background-color: rgba(44, 62, 80, 0.9);
            color: white;
            border: none;
            padding: 12px;
            cursor: pointer;
            transition: bottom 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 0.9rem;
            z-index: 3;
        }

        .occasion-card:hover .quick-view-btn {
            bottom: 0;
        }

        .occasion-details {
            padding: 20px;
        }

        .occasion-title {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: #2c3e50;
            height: 52px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-amp: 2;
            -webkit-box-orient: vertical;
        }

        .occasion-events {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .price-container {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .occasion-price {
            font-weight: bold;
            font-size: 1.2rem;
            color: #2c3e50;
        }

        .card-original-price {
            text-decoration: line-through;
            color: #95a5a6;
            font-size: 1rem;
        }

        .card-discount {
            background-color: #e74c3c;
            color: white;
            padding: 3px 7px;
            border-radius: 3px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        /* Hero section */
        .occasion-hero {
            background: linear-gradient(135deg, rgba(26, 26, 26, 0.8), rgba(42, 42, 42, 0.9)), url('https://images.unsplash.com/photo-1616486029423-aaa4789e8c9a?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1632&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 8rem 2rem;
            margin-bottom: 4rem;
            position: relative;
            overflow: hidden;
        }

        .occasion-hero h1 {
            font-size: 2.8rem;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .occasion-hero p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
        }


        /* Enhanced Quick View Modal Styling */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.85);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            padding: 20px;
            backdrop-filter: blur(5px);
        }

        .modal-overlay.active {
            display: flex;
            animation: fadeIn 0.3s ease;
        }

        .quick-view-modal {
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 1000px;
            max-height: 50vh;
            overflow: hidden;
            position: relative;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            display: flex;
            flex-direction: column;
        }

        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            cursor: pointer;
            font-size: 1.5rem;
            z-index: 10;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            color: #2c3e50;
            border: none;
        }

        .modal-close:hover {
            background: white;
            transform: rotate(90deg);
        }

        .modal-content {
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        @media (min-width: 992px) {
            .modal-content {
                flex-direction: row;
                height: 100%;
            }
        }

        .modal-image-section {
            flex: 1;
            position: relative;
            min-height: 300px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-image {
            width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 5px;
            transition: transform 0.3s;
        }

        .modal-details-section {
            flex: 1;
            padding: 25px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .modal-header {
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }

        .modal-title {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: #2c3e50;
            line-height: 1.3;
        }

        .modal-category {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .modal-price-container {
            margin: 15px 0;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .modal-price {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e50;
        }

        .original-price {
            text-decoration: line-through;
            color: #95a5a6;
            font-size: 1.2rem;
        }

        .discount-percentage {
            background-color: #e74c3c;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .modal-events {
            margin: 10px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .event-tag {
            background-color: #e8f4fc;
            color: #2c3e50;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .modal-description {
            margin: 20px 0;
            line-height: 1.7;
            color: #34495e;
            font-size: 1rem;
        }

        .product-specs {
            margin: 15px 0;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }

        .specs-title {
            font-weight: bold;
            margin-bottom: 10px;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .specs-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
        }

        .spec-item {
            display: flex;
            flex-direction: column;
        }

        .spec-label {
            font-size: 0.8rem;
            color: #7f8c8d;
        }

        .spec-value {
            font-weight: 500;
            color: #2c3e50;
        }

        .modal-actions {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            position: sticky;
            bottom: 0;
            background: white;
            padding: 15px 0;
            border-top: 1px solid #e9ecef;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 36px;
            height: 36px;
            border: 1px solid #ddd;
            background: #f8f9fa;
            cursor: pointer;
            border-radius: 3px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            font-weight: bold;
        }

        .quantity-btn:hover {
            background: #e9ecef;
            border-color: #2c3e50;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 1rem;
            font-weight: 500;
        }

        .add-to-cart-btn {
            background-color: #afa62bff;
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
            font-size: 1rem;
            font-weight: 600;
        }

        .add-to-cart-btn:hover {
            background-color: #cdc83cff;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .add-to-cart-btn:disabled {
            background-color: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .stock-status {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 5px;
            font-size: 0.9rem;
        }

        .in-stock {
            color: #27ae60;
        }

        .low-stock {
            color: #f39c12;
        }

        .out-of-stock {
            color: #e74c3c;
        }

        .modal-footer-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .wishlist-btn {
            background: none;
            border: 1px solid #ddd;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }

        .wishlist-btn:hover {
            border-color: #e74c3c;
            color: #e74c3c;
        }

        /* Animation for modal */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        /* Loading animation for quick view */
        .quick-view-loading {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 300px;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #2c3e50;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Responsive adjustments for modal */
        @media (max-width: 991px) {
            .modal-content {
                flex-direction: column;
                max-height: 85vh;
            }

            .modal-image-section {
                min-height: 250px;
            }

            .modal-details-section {
                overflow-y: auto;
            }

            .modal-title {
                font-size: 1.5rem;
            }

            .modal-price {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .modal-overlay {
                padding: 10px;
            }

            .quick-view-modal {
                width: 95%;
                border-radius: 8px;
            }

            .modal-details-section {
                padding: 15px;
            }

            .specs-list {
                grid-template-columns: 1fr;
            }

            .modal-actions {
                flex-direction: column;
            }

            .modal-footer-actions {
                flex-direction: column;
            }
        }

        /* Error message */
        .error-message {
            text-align: center;
            padding: 40px;
            background-color: #f8d7da;
            color: #721c24;
            border-radius: 5px;
            margin: 20px 15px;
            grid-column: 1 / -1;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, .3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .occasion-hero h1 {
                font-size: 2.2rem;
            }

            .occasion-hero p {
                font-size: 1.1rem;
            }

            .event-filters {
                gap: 8px;
            }

            .event-filter {
                padding: 8px 14px;
                font-size: 0.85rem;
            }

            .occasion-products {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }

            .modal-content {
                flex-direction: column;
            }

            .modal-title {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .occasion-hero {
                padding: 60px 15px;
            }

            .occasion-hero h1 {
                font-size: 1.8rem;
            }

            .occasion-products {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .event-filters {
                overflow-x: auto;
                justify-content: flex-start;
                padding-bottom: 10px;
            }
        }

        /* No products message */
        .no-products {
            text-align: center;
            padding: 40px;
            grid-column: 1 / -1;
            color: #7f8c8d;
        }

        /* Database error message */
        .db-error {
            text-align: center;
            padding: 40px 20px;
            margin: 20px 15px;
            background-color: #fff3cd;
            color: #856404;
            border-radius: 5px;
            border: 1px solid #ffeaa7;
        }

        .db-error h3 {
            margin-bottom: 15px;
            color: #856404;
        }

        .db-error p {
            margin-bottom: 20px;
        }

        .retry-button {
            background-color: #2c3e50;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .retry-button:hover {
            background-color: #1a252f;
        }
    </style>
</head>

<body>

    <header>
        <div class="header-left">
            <img src="../Image/Logo.png" alt="LUXORA Furniture Logo" class="logo">
            <div class="search-container">
                <form action="search.php" method="get">
                    <input type="text" name="q" placeholder="What are you looking for?">
                    <button type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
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
            <a href="cart.php" class="cart-link" aria-label="Shopping cart">
                <i class="fa-solid fa-cart-shopping"></i> Cart
                <span id="cart-count" class="cart-count" <?php echo $cartCount > 0 ? '' : 'style="display: none;"'; ?>>
                    <?php echo $cartCount; ?>
                </span>
            </a>
        </div>
    </header>

    <!-- Hero -->
    <div class="occasion-hero">
        <h1>Occasion Collections</h1>
        <p>Celebrate with our premium furniture for weddings, parties, and special events</p>
    </div>

    <section class="contact-section container">
     <div class="  luxury-breadcrumbs">
            <a href="../Page/Webpage.php">Home</a>
            <a href="../Page/show_product.php">Collections</a>
             <a href="contact_us.php">Contact Us</a>
     </div>
    <!-- Database connection error -->
    <?php if (!$pdo): ?>
        <div class="db-error">
            <h3>Connection Issue</h3>
            <p><?php echo htmlspecialchars($error); ?></p>
            <button class="retry-button" onclick="window.location.reload()">Retry Connection</button>
        </div>
    <?php else: ?>
        <!-- Filters -->
        <div class="event-filters-container">
            <?php if (!empty($allEvents)): ?>
                <div class="event-filters">
                    <div class="event-filter active" data-event="all">All Events</div>
                    <?php foreach ($allEvents as $event): ?>
                        <div class="event-filter" data-event="<?= $event['id'] ?>">
                            <?= htmlspecialchars($event['name']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Products -->
        <div class="occasion-products-container">
            <div class="occasion-products">
                <?php if (isset($error)): ?>
                    <div class="error-message">
                        <p><?= htmlspecialchars($error) ?></p>
                    </div>
                <?php elseif (!empty($occasionProducts)): ?>
                    <?php foreach ($occasionProducts as $product):
                        // Use actual discount from database if available
                        $discount = 0; // No discount column in database
                        $originalPrice = (float) $product['price'];
                        $discountedPrice = $originalPrice;
                        ?>
                        <div class="occasion-card" data-events="<?= htmlspecialchars($product['event_ids']) ?>">
                            <div class="occasion-img-container">
                                <img src="../<?= htmlspecialchars($product['image_url']) ?>"
                                    alt="<?= htmlspecialchars($product['name']) ?>" class="occasion-img"
                                    onerror="this.src='../Image/placeholder-product.jpg'">
                                <button class="quick-view-btn" data-product-id="<?= $product['product_id'] ?>">
                                    <i class="fas fa-eye"></i> Quick View
                                </button>
                            </div>
                            <div class="occasion-details">
                                <h3 class="occasion-title"><?= htmlspecialchars($product['name']) ?></h3>
                                <div class="occasion-events">
                                    <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                                    <?= htmlspecialchars($product['event_names']) ?>
                                </div>
                                <div class="price-container">
                                    <span class="occasion-price">MMK <?= number_format($discountedPrice, ) ?></span>
                                </div>
                                <form class="add-to-cart-form" method="post">
                                    <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="add-to-cart-btn">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">
                        <p>No occasion products available at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick View Modal -->
    <div class="modal-overlay" id="quickViewModal">
        <div class="quick-view-modal">
            <button class="modal-close" id="closeModal" aria-label="Close modal">
                <i class="fas fa-times"></i>
            </button>
            <div class="modal-content">
                <div class="modal-image">
                    <img id="modalImage" src="" alt="Product Image">
                </div>
                <div class="modal-details">
                    <h2 class="modal-title" id="modalTitle"></h2>
                    <div class="modal-price-container">
                        <span class="modal-price" id="modalPrice"></span>
                    </div>
                    <div class="modal-events" id="modalEvents">
                        <i class="fas fa-calendar-alt" aria-hidden="true"></i> <span id="eventsList"></span>
                    </div>
                    <p class="modal-description" id="modalDescription">
                        This premium furniture piece is expertly crafted for special occasions.
                        Featuring elegant design and superior comfort, it will enhance any event space.
                    </p>
                    <form class="modal-add-to-cart-form" method="post">
                        <input type="hidden" name="product_id" id="modalProductId" value="">
                        <div class="modal-actions">
                            <div class="quantity-selector">
                                <button type="button" class="quantity-btn" id="decreaseQty"
                                    aria-label="Decrease quantity">-</button>
                                <input type="number" name="quantity" class="quantity-input" id="modalQuantity" value="1"
                                    min="1" aria-label="Quantity">
                                <button type="button" class="quantity-btn" id="increaseQty"
                                    aria-label="Increase quantity">+</button>
                            </div>
                            <button type="submit" class="add-to-cart-btn">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Quick View Modal -->
    <div class="modal-overlay container" id="quickViewModal">
        <div class="quick-view-modal">
            <button class="modal-close" id="closeModal" aria-label="Close modal">
                <i class="fas fa-times"></i>
            </button>

            <div class="quick-view-loading" id="modalLoading" style="display: none;">
                <div class="loading-spinner"></div>
            </div>

            <div class="modal-content" id="modalContent">
                <div class="modal-image-section">
                    <img id="modalImage" src="" alt="Product Image" class="modal-image">
                </div>

                <div class="modal-details-section">
                    <div class="modal-header">
                        <div class="modal-category">
                            <i class="fas fa-tag"></i>
                            <span id="modalCategory">Occasion Furniture</span>
                        </div>
                        <h2 class="modal-title" id="modalTitle"></h2>

                        <div class="modal-price-container">
                            <span class="modal-price" id="modalPrice"></span>
                            <span class="original-price" id="modalOriginalPrice" style="display: none;"></span>
                            <span class="discount-percentage" id="modalDiscount" style="display: none;"></span>
                        </div>

                        <div class="stock-status" id="stockStatus">
                            <i class="fas fa-box" id="stockIcon"></i>
                            <span id="stockText">Checking availability...</span>
                        </div>

                        <div class="modal-events" id="modalEvents">
                            <!-- Event tags will be inserted here -->
                        </div>
                    </div>

                    <div class="modal-body">
                        <p class="modal-description" id="modalDescription">
                            Loading product description...
                        </p>

                        <div class="product-specs" id="productSpecs">
                            <div class="specs-title">
                                <i class="fas fa-info-circle"></i>
                                Product Specifications
                            </div>
                            <div class="specs-list" id="specsList">
                                <!-- Specifications will be inserted here -->
                            </div>
                        </div>
                    </div>

                    <div class="modal-actions">
                        <form class="modal-add-to-cart-form" method="post">
                            <input type="hidden" name="product_id" id="modalProductId" value="">

                            <div class="quantity-selector">
                                <label for="modalQuantity">Quantity:</label>
                                <button type="button" class="quantity-btn" id="decreaseQty"
                                    aria-label="Decrease quantity">-</button>
                                <input type="number" name="quantity" class="quantity-input" id="modalQuantity" value="1"
                                    min="1" max="10" aria-label="Quantity">
                                <button type="button" class="quantity-btn" id="increaseQty"
                                    aria-label="Increase quantity">+</button>
                            </div>

                            <button type="submit" class="add-to-cart-btn" id="addToCartBtn">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>

                            <div class="modal-footer-actions">
                                <button type="button" class="wishlist-btn" id="wishlistBtn">
                                    <i class="far fa-heart"></i> Add to Wishlist
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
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
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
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
        // Event filtering functionality
        document.addEventListener('DOMContentLoaded', function () {
            const filters = document.querySelectorAll('.event-filter');
            const products = document.querySelectorAll('.occasion-card');

            filters.forEach(filter => {
                filter.addEventListener('click', function () {
                    // Update active state
                    filters.forEach(f => f.classList.remove('active'));
                    this.classList.add('active');

                    const eventId = this.getAttribute('data-event');

                    // Filter products
                    let visibleCount = 0;
                    products.forEach(product => {
                        if (eventId === 'all') {
                            product.style.display = 'block';
                            visibleCount++;
                        } else {
                            const productEvents = product.getAttribute('data-events').split(',');
                            if (productEvents.includes(eventId)) {
                                product.style.display = 'block';
                                visibleCount++;
                            } else {
                                product.style.display = 'none';
                            }
                        }
                    });

                    // Show message if no products for this filter
                    const noProductsElement = document.querySelector('.no-products');
                    if (visibleCount === 0 && !noProductsElement) {
                        const productsContainer = document.querySelector('.occasion-products');
                        const message = document.createElement('div');
                        message.className = 'no-products';
                        message.innerHTML = '<p>No products found for this category.</p>';
                        productsContainer.appendChild(message);
                    } else if (noProductsElement && visibleCount > 0) {
                        noProductsElement.remove();
                    }
                });
            });

            // Initialize cart count
            updateCartCount();
        });

        // Quick View Functionality
        document.querySelectorAll('.quick-view-btn').forEach(button => {
            button.addEventListener('click', function () {
                const productId = this.getAttribute('data-product-id');
                const productCard = this.closest('.occasion-card');

                // Get product details
                const productName = productCard.querySelector('.occasion-title').textContent;
                const productEvents = productCard.querySelector('.occasion-events').textContent;
                const productPrice = productCard.querySelector('.occasion-price').textContent;
                const productImage = productCard.querySelector('.occasion-img').src;

                // Populate modal
                document.getElementById('modalTitle').textContent = productName;
                document.getElementById('eventsList').textContent = productEvents.replace(' ', '');
                document.getElementById('modalPrice').textContent = productPrice;
                document.getElementById('modalImage').src = productImage;
                document.getElementById('modalProductId').value = productId;

                // Show modal
                document.getElementById('quickViewModal').classList.add('active');
                document.body.style.overflow = 'hidden'; // Prevent background scrolling
            });
        });

        // Close modal
        document.getElementById('closeModal').addEventListener('click', function () {
            document.getElementById('quickViewModal').classList.remove('active');
            document.body.style.overflow = ''; // Re-enable scrolling
        });

        // Close modal when clicking outside
        document.getElementById('quickViewModal').addEventListener('click', function (e) {
            if (e.target === this) {
                this.classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && document.getElementById('quickViewModal').classList.contains('active')) {
                document.getElementById('quickViewModal').classList.remove('active');
                document.body.style.overflow = '';
            }
        });

        // Quantity controls in modal
        document.getElementById('increaseQty').addEventListener('click', function () {
            const qtyInput = document.getElementById('modalQuantity');
            qtyInput.value = parseInt(qtyInput.value) + 1;
        });

        document.getElementById('decreaseQty').addEventListener('click', function () {
            const qtyInput = document.getElementById('modalQuantity');
            if (parseInt(qtyInput.value) > 1) {
                qtyInput.value = parseInt(qtyInput.value) - 1;
            }
        });

        // Add to cart functionality for both forms
        document.querySelectorAll('.add-to-cart-form, .modal-add-to-cart-form').forEach(form => {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;

                // Show loading state
                submitBtn.innerHTML = '<span class="loading-spinner"></span> Adding...';
                submitBtn.disabled = true;

                fetch('../Page/add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            submitBtn.innerHTML = '<i class="fas fa-check"></i> Added';
                            updateCartCount();
                            showNotification('Product added to cart', 'success');

                            // Close modal if it's open
                            document.getElementById('quickViewModal').classList.remove('active');
                            document.body.style.overflow = '';
                        } else {
                            submitBtn.innerHTML = originalText;
                            showNotification(data.message || 'Error adding to cart', 'error');

                            if (data.message && data.message.includes('login')) {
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
                const response = await fetch('../Page/get_cart_count.php');
                const data = await response.json();

                if (data.success) {
                    const cartCountElement = document.getElementById('cart-count');
                    if (data.count > 0) {
                        cartCountElement.textContent = data.count;
                        cartCountElement.style.display = 'inline';
                    } else {
                        cartCountElement.textContent = '';
                        cartCountElement.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Error updating cart count:', error);
            }
        }

        // Notification function
        function showNotification(message, type = 'success') {
            // Remove any existing notifications
            const existingNotifications = document.querySelectorAll('.notification');
            existingNotifications.forEach(notification => notification.remove());

            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.setAttribute('role', 'alert');
            notification.setAttribute('aria-live', 'assertive');
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                ${message}
            `;

            document.body.appendChild(notification);

            // Trigger reflow for transition
            void notification.offsetWidth;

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