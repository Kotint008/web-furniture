<?php
session_start();
require_once '../dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $productId = (int)$_POST['product_id'];

    try {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->beginTransaction();

        // Temporarily disable foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        // Delete from all related tables
        $tables = ['cart_items', 'wishlist_items', 'product_images', 'reviews', 'order_items'];
        
        foreach ($tables as $table) {
            try {
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE product_id = ?");
                $stmt->execute([$productId]);
            } catch (Exception $e) {
                // Table might not exist, continue
            }
        }

        // Delete the product
        $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->execute([$productId]);

        // Re-enable foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        $pdo->commit();
        $_SESSION['success_message'] = "Product deleted successfully!";

    } catch (PDOException $e) {
        $pdo->rollBack();
        // Ensure foreign key checks are re-enabled even on error
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        $_SESSION['error_message'] = "Error deleting product: " . $e->getMessage();
    }
    
    header("Location: admin_panel.php?page=products");
    exit();
}
?>