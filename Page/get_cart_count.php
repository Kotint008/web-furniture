<?php
session_start();
require_once '../dbconnection.php';

header('Content-Type: application/json');

$count = 0;

if (isset($_SESSION['user_id'])) {
    try {
        $userId = $_SESSION['user_id'];
        
        $stmt = $pdo->prepare("
            SELECT SUM(ci.quantity) as total_items 
            FROM cart_items ci
            JOIN carts c ON ci.cart_id = c.cart_id
            WHERE c.user_id = ?
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $count = (int) ($result['total_items'] ?? 0);
    } catch (PDOException $e) {
        // Silent fail - just return 0 count
    }
}

echo json_encode([
    'success' => true,
    'count' => $count
]);
?>