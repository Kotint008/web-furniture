<?php
require_once '../dbconnection.php';

class OrderHistory {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // Get all orders for a user - UPDATED to match your structure
    public function getUserOrders($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT o.*, 
                COUNT(oi.order_item_id) AS item_count,
                SUM(oi.price * oi.quantity) AS total_amount,
                o.created_at AS order_date,
                o.status,
                MAX(o.created_at) AS last_update
                FROM orders o
                LEFT JOIN order_items oi ON o.order_id = oi.order_id
                WHERE o.user_id = ? 
                GROUP BY o.order_id
                ORDER BY o.created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching user orders: " . $e->getMessage());
            return [];
        }
    }
    
    // Get order details - UPDATED to match your structure
    public function getOrderDetails($orderId, $userId) {
        try {
            // Verify order belongs to user
            $stmt = $this->pdo->prepare("
                SELECT 1 FROM orders WHERE order_id = ? AND user_id = ?
            ");
            $stmt->execute([$orderId, $userId]);
            
            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Order not found'];
            }
            
            // Get order info
            $stmt = $this->pdo->prepare("
                SELECT o.*, a.*, 
                CONCAT(a.address_line1, ', ', a.city, ', ', a.state, ', ', a.country) as full_address
                FROM orders o
                JOIN addresses a ON o.shipping_address_id = a.address_id
                WHERE o.order_id = ?
            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get order items
            $stmt = $this->pdo->prepare("
                SELECT oi.*, p.name, p.image_url 
                FROM order_items oi
                JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$orderId]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Calculate totals
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }
            
            $shipping_fee = 3000; // As in your details page
            $tax_rate = 0.05;
            $tax_amount = $subtotal * $tax_rate;
            $total_price = $subtotal + $shipping_fee + $tax_amount;
            
            return [
                'success' => true,
                'order' => $order,
                'items' => $items,
                'totals' => [
                    'subtotal' => $subtotal,
                    'shipping' => $shipping_fee,
                    'tax' => $tax_amount,
                    'total' => $total_price
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Error fetching order details: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
    
    // Cancel an order - UPDATED to match your structure
    public function cancelOrder($orderId, $userId) {
        try {
            $this->pdo->beginTransaction();
            
            // Verify order belongs to user and can be cancelled
            $stmt = $this->pdo->prepare("
                SELECT status FROM orders 
                WHERE order_id = ? AND user_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$orderId, $userId]);
            
            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Order not found'];
            }
            
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order['status'] !== 'pending') {
                return ['success' => false, 'message' => 'Order cannot be cancelled at this stage'];
            }
            
            // Update order status
            $stmt = $this->pdo->prepare("
                UPDATE orders SET status = 'cancelled' 
                WHERE order_id = ?
            ");
            $stmt->execute([$orderId]);
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Order cancelled successfully'];
            
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error cancelling order: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error'];
        }
    }
}
?>