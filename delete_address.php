<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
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
$address_id = $_GET['id'];

// Check if address belongs to user
$stmt = $pdo->prepare("SELECT * FROM addresses WHERE address_id = ? AND user_id = ?");
$stmt->execute([$address_id, $user_id]);
$address = $stmt->fetch();

if (!$address) {
    die("Address not found or you don't have permission to delete it.");
}

// Check if this address is being used in any orders
$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE shipping_address_id = ?");
$stmt->execute([$address_id]);
$order_count = $stmt->fetchColumn();

if ($order_count > 0) {
    // Address is used in orders, don't delete but inform user
    $_SESSION['error_message'] = "This address cannot be deleted because it's associated with existing orders.";
    header("Location: Page/checkout.php");
    exit();
}

// Delete address
$stmt = $pdo->prepare("DELETE FROM addresses WHERE address_id = ? AND user_id = ?");
$stmt->execute([$address_id, $user_id]);

header("Location: Page/checkout.php");
exit();
?>