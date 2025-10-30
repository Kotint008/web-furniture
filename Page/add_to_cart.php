<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function jsonResponse($success, $message, $data = []) {
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $data));
    exit;
}

// Require login
if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, 'Please login to add items to your cart.');
}

$user_id = (int) $_SESSION['user_id'];

// Database connection
$host = 'localhost';
$dbname = 'furniture_platform';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log("DB connect error: " . $e->getMessage());
    jsonResponse(false, 'Database connection failed.');
}

// Validate inputs
$product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$quantity   = isset($_POST['quantity'])   ? (int) $_POST['quantity']   : 1;

if ($product_id <= 0 || $quantity <= 0) {
    jsonResponse(false, 'Invalid product or quantity.');
}

try {
    $pdo->beginTransaction();

    // Ensure product exists
    $stmt = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $pdo->rollBack();
        jsonResponse(false, 'Product not found.');
    }

    // Find or create a cart for this user
    $stmt = $pdo->prepare("SELECT cart_id FROM carts WHERE user_id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $cart = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cart) {
        $cart_id = (int) $cart['cart_id'];
    } else {
        $stmt = $pdo->prepare("INSERT INTO carts (user_id, created_at) VALUES (?, NOW())");
        $stmt->execute([$user_id]);
        $cart_id = (int) $pdo->lastInsertId();
    }

    /**
     * ✅ Insert new OR update existing quantity
     * Requires a UNIQUE KEY on (cart_id, product_id) in cart_items table:
     * ALTER TABLE cart_items ADD UNIQUE KEY cart_product_unique (cart_id, product_id);
     */
    $stmt = $pdo->prepare("
        INSERT INTO cart_items (cart_id, product_id, quantity, added_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity), added_at = NOW()
    ");
    $stmt->execute([$cart_id, $product_id, $quantity]);

    // Get updated cart count (sum of all quantities in cart)
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) AS total_items FROM cart_items WHERE cart_id = ?");
    $stmt->execute([$cart_id]);
    $cartCount = (int) $stmt->fetchColumn();

    $pdo->commit();

    jsonResponse(true, 'Product added to cart.', [
        'cart_count' => $cartCount
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("Add to cart error: " . $e->getMessage());
    jsonResponse(false, 'An error occurred while adding to cart.');
}
