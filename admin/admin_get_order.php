<?php
require_once '../dbconnection.php';

$orderId = $_GET['id'] ?? 0;
$order = $pdo->prepare("SELECT o.*, u.username, u.email 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.user_id 
                        WHERE o.order_id = ?");
$order->execute([$orderId]);
$order = $order->fetch();

if (!$order) {
    echo '<div class="alert alert-danger">Order not found.</div>';
    exit;
}

// Display order details
?>
<div class="inquiry-details">
  <p><strong>Order ID:</strong> #<?= $order['order_id'] ?></p>
  <p><strong>Customer:</strong> <?= htmlspecialchars($order['username']) ?> (<?= htmlspecialchars($order['email']) ?>)</p>
  <p><strong>Total Price:</strong> $<?= number_format($order['total_price'], 2) ?></p>
  <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
  <p><strong>Payment Method:</strong> <?= ucfirst($order['payment_method']) ?></p>
  <p><strong>Created At:</strong> <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></p>
</div>
