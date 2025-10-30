<?php
session_start();
require '../dbconnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to view order details";
    header("Location: ../auth/login.php");
    exit();
}

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    $_SESSION['error'] = "No order specified";
    header("Location: orders.php");
    exit();
}

$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Function to ensure correct image path
function getProductImage($imagePath) {
    // If image path is already a full URL, return as is
    if (filter_var($imagePath, FILTER_VALIDATE_URL)) {
        return $imagePath;
    }
    
    // Check if image exists in the local path
    $localPath = '../' . ltrim($imagePath, '/');
    if (file_exists($localPath)) {
        return $localPath;
    }
    
    // Default placeholder image if no image found
    return 'https://via.placeholder.com/150?text=No+Image';
}

try {
    // Get order header information
    $stmt = $pdo->prepare("SELECT o.*, a.*, 
                          CONCAT(a.address_line1, ', ', a.city, ', ', a.state, ', ', a.country) as full_address
                          FROM orders o
                          JOIN addresses a ON o.shipping_address_id = a.address_id
                          WHERE o.order_id = ? AND o.user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception("Order not found or access denied");
    }
    
    // Calculate subtotal, shipping, and tax from order items since they're not stored in orders table
    $stmt = $pdo->prepare("SELECT 
                          SUM(oi.price * oi.quantity) as subtotal,
                          COUNT(oi.order_item_id) as item_count
                          FROM order_items oi
                          WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    $totals = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $subtotal = $totals['subtotal'] ?? 0;
    $shipping_fee = $subtotal > 1000000 ? 0 : 8000; // Free shipping for orders over $500
    $tax_rate = 0.05; // 5%
    $tax_amount = $subtotal * $tax_rate;
    $total_price = $subtotal + $shipping_fee + $tax_amount;
    
    // Get order items
    $stmt = $pdo->prepare("SELECT oi.*, p.name, p.image_url 
                          FROM order_items oi
                          JOIN products p ON oi.product_id = p.product_id
                          WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user information
    $stmt = $pdo->prepare("SELECT username, email, phone FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $_SESSION['error'] = "Error retrieving order: " . $e->getMessage();
    header("Location: orders.php");
    exit();
}

// Format currency values
function formatCurrency($amount) {
    return number_format($amount, 0, '.', ',') . ' MMK';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo htmlspecialchars($order_id); ?> | Furniture Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #cfcc2eff;
            --primary-light: #d4de48ff;
            --secondary: #dad7cd;
            --accent: #a3b18a;
            --light: #f8f9fa;
            --dark: #adb810ff;
            --text: #b0a100ff;
            --text-light: #c2a827ff;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Poppins', sans-serif;
            color: var(--text);
        }
        
        .order-card {
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border: none;
            overflow: hidden;
        }
        
        .order-header {
            background-color: var(--dark);
            color: white;
            padding: 20px;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
        
        .order-item {
            border-bottom: 1px solid var(--secondary);
            padding: 15px 0;
            transition: background-color 0.2s;
        }
        
        .order-item:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }
        
        .product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #eee;
            transition: transform 0.3s;
        }
        
        .product-img:hover {
            transform: scale(1.05);
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-processing {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-shipped {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .status-delivered {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .summary-card {
            background-color: var(--light);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline-step {
            position: relative;
            padding-bottom: 20px;
        }
        
        .timeline-step:last-child {
            padding-bottom: 0;
        }
        
        .timeline-step::before {
            content: '';
            position: absolute;
            left: -20px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: var(--primary);
            z-index: 2;
        }
        
        .timeline-step::after {
            content: '';
            position: absolute;
            left: -15px;
            top: 5px;
            width: 2px;
            height: 100%;
            background-color: var(--secondary);
        }
        
        .timeline-step:last-child::after {
            display: none;
        }
        
        .timeline-date {
            font-size: 0.8rem;
            color: var(--text-light);
        }
        
        .btn-print {
            background-color: var(--primary);
            color: white;
            border: none;
        }
        
        .btn-print:hover {
            background-color: var(--dark);
            color: white;
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            
            body {
                background-color: white;
                font-size: 12pt;
                padding: 0;
            }
            
            .container {
                padding: 0;
                max-width: 100%;
            }
            
            .order-card {
                box-shadow: none;
                border: none;
            }
            
            .order-header {
                background-color: #333 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .product-img {
                border: 1px solid #ddd !important;
            }
        }
        
        @media (max-width: 768px) {
            .order-item td {
                padding: 8px 4px;
            }
            
            .product-img {
                width: 60px;
                height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">Order Details</h1>
                    <div>
                        <button onclick="window.print()" class="btn btn-print me-2 no-print">
                            <i class="fas fa-print me-1"></i> Print Invoice
                        </button>
                        <a href="orders.php" class="btn btn-outline-primary no-print">
                            <i class="fas fa-arrow-left me-1"></i> Back to Orders
                        </a>
                    </div>
                </div>
                
                <div class="order-card mb-4">
                    <div class="order-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h2 class="h5 mb-1">Order #<?php echo htmlspecialchars($order_id); ?></h2>
                                <p class="mb-0 small">Placed on <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                            </div>
                            <span class="status-badge status-<?php echo strtolower($order['status'] ?? 'processing'); ?>">
                                <?php echo htmlspecialchars($order['status'] ?? 'Processing'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-4">
                                    <h5 class="mb-3">Order Items</h5>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Price</th>
                                                    <th>Qty</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($items as $item): ?>
                                                <tr class="order-item">
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <img src="<?php echo getProductImage($item['image_url']); ?>" 
                                                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                                 class="product-img me-3">
                                                            <span><?php echo htmlspecialchars($item['name']); ?></span>
                                                        </div>
                                                    </td>
                                                    <td><?php echo formatCurrency($item['price']); ?></td>
                                                    <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                                    <td><?php echo formatCurrency($item['price'] * $item['quantity']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                
                                <div class="summary-card mb-4">
                                    <h5 class="mb-3">Order Summary</h5>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <span><?php echo formatCurrency($subtotal); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Shipping Fee:</span>
                                        <span><?php echo formatCurrency($shipping_fee); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax (5%):</span>
                                        <span><?php echo formatCurrency($tax_amount); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between fw-bold">
                                        <span>Total:</span>
                                        <span><?php echo formatCurrency($total_price); ?></span>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <h5 class="mb-3">Order Notes</h5>
                                    <div class="alert alert-light">
                                        <i class="fas fa-info-circle me-2 text-primary"></i>
                                        <?php if ($order['payment_method'] === 'Cash on Delivery'): ?>
                                            Please prepare exact amount for delivery. Our staff will contact you before delivery.
                                        <?php else: ?>
                                            Payment already received. Your order is being processed.
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h5 class="mb-0">Customer Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                                        <p class="mb-0"><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h5 class="mb-0">Shipping Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Address:</strong></p>
                                        <p class="mb-3"><?php echo nl2br(htmlspecialchars($order['full_address'])); ?></p>
                                        <p class="mb-1"><strong>Payment Method:</strong></p>
                                        <p class="mb-0"><?php echo htmlspecialchars($order['payment_method']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h5 class="mb-0">Order Status</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="timeline">
                                            <div class="timeline-step">
                                                <div class="timeline-content">
                                                    <h6 class="mb-1">Order Placed</h6>
                                                    <p class="mb-0 small">Your order has been received</p>
                                                    <div class="timeline-date"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></div>
                                                </div>
                                            </div>
                                            
                                            <div class="timeline-step">
                                                <div class="timeline-content">
                                                    <h6 class="mb-1">Processing</h6>
                                                    <p class="mb-0 small">Preparing your items for shipment</p>
                                                    <?php if ($order['status'] !== 'Processing'): ?>
                                                    <div class="timeline-date"><?php echo date('M j, Y', strtotime($order['created_at'] . ' + 1 day')); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="timeline-step">
                                                <div class="timeline-content">
                                                    <h6 class="mb-1">Shipped</h6>
                                                    <p class="mb-0 small">On its way to you</p>
                                                    <?php if ($order['status'] === 'Delivered'): ?>
                                                    <div class="timeline-date"><?php echo date('M j, Y', strtotime($order['created_at'] . ' + 3 days')); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="timeline-step">
                                                <div class="timeline-content">
                                                    <h6 class="mb-1">Delivered</h6>
                                                    <p class="mb-0 small">Order has been delivered</p>
                                                    <?php if ($order['status'] === 'Delivered'): ?>
                                                    <div class="timeline-date"><?php echo date('M j, Y', strtotime($order['created_at'] . ' + 5 days')); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center no-print">
                    <p class="text-muted">Need help with your order? <a href="../contact.php">Contact our support team</a></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhance print functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Update print button to show loading state
            const printBtn = document.querySelector('.btn-print');
            if (printBtn) {
                printBtn.addEventListener('click', function() {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Preparing...';
                    setTimeout(() => {
                        window.print();
                        this.innerHTML = '<i class="fas fa-print me-1"></i> Print Invoice';
                    }, 500);
                });
            }
            
            // Add animation to order items
            const orderItems = document.querySelectorAll('.order-item');
            orderItems.forEach((item, index) => {
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>