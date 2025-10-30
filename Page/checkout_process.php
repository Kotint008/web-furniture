<?php
session_start();
require '../dbconnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to complete your order";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error'] = "Security error: Invalid form submission";
    header("Location: checkout.php");
    exit();
}

// Validate required fields
$required_fields = ['shipping_address', 'payment_method', 'name', 'email', 'phone'];
$missing_fields = [];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields)) {
    $_SESSION['error'] = "Please fill in all required fields: " . implode(', ', $missing_fields);
    header("Location: checkout.php");
    exit();
}

// Sanitize inputs
$shipping_address_id = (int)$_POST['shipping_address'];
$payment_method = htmlspecialchars(trim($_POST['payment_method']));
$name = htmlspecialchars(trim($_POST['name']));
$email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
$phone = htmlspecialchars(trim($_POST['phone']));

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Invalid email address format";
    header("Location: checkout.php");
    exit();
}

if (!preg_match('/^[0-9]{7,15}$/', $phone)) {
    $_SESSION['error'] = "Please enter a valid phone number (7-15 digits)";
    header("Location: checkout.php");
    exit();
}

// Update user's phone number if different
if (empty($user_info['phone']) || $user_info['phone'] !== $phone) {
    $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE user_id = ?");
    $stmt->execute([$phone, $user_id]);
}

// Start database transaction
$pdo->beginTransaction();

try {
    // 1. Verify shipping address belongs to user
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE address_id = ? AND user_id = ?");
    $stmt->execute([$shipping_address_id, $user_id]);
    $shipping_address = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$shipping_address) {
        throw new Exception("Invalid shipping address selected");
    }

    // 2. Get cart items with current prices and stock
    $stmt = $pdo->prepare("SELECT p.product_id, p.name, p.price, p.image_url, ci.quantity, p.stock_quantity
                          FROM cart_items ci
                          JOIN products p ON ci.product_id = p.product_id
                          JOIN carts c ON ci.cart_id = c.cart_id
                          WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cart_items)) {
        throw new Exception("Your cart is empty");
    }

    // 3. Calculate order total and validate stock
    $subtotal = 0;
    $items_with_insufficient_stock = [];
    
    foreach ($cart_items as $item) {
        if ($item['quantity'] > $item['stock_quantity']) {
            $items_with_insufficient_stock[] = $item['name'] . " (Available: {$item['stock_quantity']})";
        }
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    if (!empty($items_with_insufficient_stock)) {
        throw new Exception("Insufficient stock for: " . implode(", ", $items_with_insufficient_stock));
    }

    $shipping_fee = 3000; // MMK
    $tax_rate = 0.05; // 5%
    $tax_amount = $subtotal * $tax_rate;
    $total_price = $subtotal + $shipping_fee + $tax_amount;

    // 4. Create the order record - UPDATED TO MATCH YOUR SCHEMA
    $stmt = $pdo->prepare("INSERT INTO orders 
                          (user_id, shipping_address_id, total_price, payment_method, created_at)
                          VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([
        $user_id, 
        $shipping_address_id, 
        $total_price,
        $payment_method
    ]);
    $order_id = $pdo->lastInsertId();

    // 5. Add order items and update stock
    $stmt_order_item = $pdo->prepare("INSERT INTO order_items 
                                     (order_id, product_id, quantity, price)
                                     VALUES (?, ?, ?, ?)");
    
    $stmt_update_stock = $pdo->prepare("UPDATE products 
                                      SET stock_quantity = stock_quantity - ? 
                                      WHERE product_id = ? AND stock_quantity >= ?");

    foreach ($cart_items as $item) {
        // Insert order item
        $stmt_order_item->execute([
            $order_id, 
            $item['product_id'], 
            $item['quantity'], 
            $item['price']
        ]);
        
        // Update stock with additional check to prevent negative stock
        $stmt_update_stock->execute([
            $item['quantity'], 
            $item['product_id'], 
            $item['quantity']
        ]);
        
        if ($stmt_update_stock->rowCount() === 0) {
            throw new Exception("Failed to update stock for product: {$item['name']}");
        }
    }

    // 6. Clear the cart
    $stmt = $pdo->prepare("DELETE ci FROM cart_items ci
                          JOIN carts c ON ci.cart_id = c.cart_id
                          WHERE c.user_id = ?");
    $stmt->execute([$user_id]);

    // Commit transaction
    $pdo->commit();

    // Store order data in session for confirmation page
    $_SESSION['order_confirmation'] = [
        'order_id' => $order_id,
        'order_date' => date('Y-m-d H:i:s'),
        'payment_method' => $payment_method,
        'subtotal' => $subtotal,
        'shipping' => $shipping_fee,
        'tax' => $tax_amount,
        'total' => $total_price,
        'shipping_address' => $shipping_address,
        'items' => $cart_items,
        'user_info' => [
            'name' => $name,
            'email' => $email,
            'phone' => $phone
        ]
    ];
    
    // Clear CSRF token after successful submission
    unset($_SESSION['csrf_token']);

    // Redirect to confirmation page
    header("Location: order_confirmation.php");
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = "Order processing failed: " . $e->getMessage();
    header("Location: checkout.php");
    exit();
}