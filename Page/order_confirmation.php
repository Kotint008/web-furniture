<?php
session_start();
require '../dbconnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to view your order confirmation";
    header("Location: login.php");
    exit();
}

// Function to calculate shipping fee based on the subtotal
function calculateShippingFee($subtotal)
{
    // Check if the subtotal is over the 1,000,000 MMK threshold
    if ($subtotal > 1000000) {
        return 0; // Free shipping
    } else {
        return 8000; // Flat shipping fee of 8,000 MMK
    }
}

// Assuming these values are set in your checkout process
// If you are missing these, you will need to add the code that calculates them first.
if (!isset($_SESSION['order_confirmation'])) {
    $_SESSION['error'] = "No order confirmation found. Please complete your checkout first.";
    header("Location: cart.php");
    exit();
}

$order = $_SESSION['order_confirmation'];
$user_id = $_SESSION['user_id'];

// Here's where you would recalculate the totals for added security
// This recalculation prevents tampering with the order totals
$subtotal = 0;
foreach ($order['items'] as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$shipping_fee = calculateShippingFee($subtotal);
$tax_rate = 0.05;
$tax_amount = $subtotal * $tax_rate;
$total_price = $subtotal + $shipping_fee + $tax_amount;

// Update the session data with the correctly calculated totals
$order['subtotal'] = $subtotal;
$order['shipping'] = $shipping_fee;
$order['tax'] = $tax_amount;
$order['total'] = $total_price;

// Verify the order belongs to the current user (additional security check)
try {
    $stmt = $pdo->prepare("SELECT order_id FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt->execute([$order['order_id'], $user_id]);
    $valid_order = $stmt->fetch();

    if (!$valid_order) {
        throw new Exception("Order verification failed");
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Order verification error: " . $e->getMessage();
    header("Location: cart.php");
    exit();
}

// Function to ensure correct image path
function getProductImage($imagePath)
{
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

// Format currency values
function formatCurrency($amount)
{
    return number_format($amount, 0, '.', ',') . ' MMK';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - <?php echo htmlspecialchars($order['order_id']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
          :root {
            --primary-color: #28a745;
            --secondary-color: #6c757d;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }

        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
        }

        .confirmation-card {
            border-radius: 15px;
            box-shadow: 0 6px 30px rgba(0, 0, 0, 0.1);
            border: none;
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .hero {
            height: 75vh;
            background: linear-gradient(rgba(128, 78, 42, 0.7), rgba(87, 50, 23, 0.7)),
                url('../img/p2.jpg');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            color: var(--light-text);
        }

        .confirmation-card:hover {
            transform: translateY(-5px);
        }

        .confirmation-header {
            background: linear-gradient(135deg, var(--primary-color), #218838);
            color: white;
            padding: 30px 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .confirmation-header::before {
            content: "";
            position: absolute;
            top: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .confirmation-header::after {
            content: "";
            position: absolute;
            bottom: -80px;
            left: -80px;
            width: 200px;
            height: 200px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .order-item {
            border-bottom: 1px solid #eee;
            padding: 15px 0;
            transition: background-color 0.2s;
        }

        .order-item:hover {
            background-color: rgba(40, 167, 69, 0.05);
        }

        .product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
            transition: transform 0.3s;
        }

        .product-img:hover {
            transform: scale(1.05);
        }

        .summary-row {
            padding: 12px 0;
            border-bottom: 1px dashed #ddd;
        }

        .summary-row:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 1.1em;
            color: var(--primary-color);
        }

        .thank-you-icon {
            font-size: 5rem;
            color: white;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
            animation: bounce 1s ease infinite alternate;
        }

        @keyframes bounce {
            from {
                transform: translateY(0);
            }

            to {
                transform: translateY(-10px);
            }
        }

        .timeline {
            position: relative;
            padding-left: 50px;
            margin-bottom: 30px;
        }

        .timeline::before {
            content: "";
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background-color: #e9ecef;
        }

        .timeline-step {
            position: relative;
            margin-bottom: 25px;
        }

        .timeline-icon {
            position: absolute;
            left: -40px;
            top: 0;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
            box-shadow: 0 2px 10px rgba(40, 167, 69, 0.3);
        }

        .timeline-content {
            padding: 15px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            border-left: 3px solid var(--primary-color);
        }

        .timeline-step.active .timeline-icon {
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(40, 167, 69, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(40, 167, 69, 0);
            }
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-weight: 600;
        }

        @media print {
            body * {
                visibility: hidden;
            }

            .confirmation-card,
            .confirmation-card * {
                visibility: visible;
            }

            .confirmation-card {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="confirmation-card mb-4">
                    <div class="confirmation-header">
                        <div class="thank-you-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h2>Thank You for Your Order!</h2>
                        <p class="mb-0">Your order #<?php echo htmlspecialchars($order['order_id']); ?> has been placed
                            successfully.</p>
                    </div>

                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6">
                                <h4 class="mb-3">Order Summary</h4>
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
                                            <?php foreach ($order['items'] as $item): ?>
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
                                                <td><?php echo formatCurrency($item['price'] * $item['quantity']); ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="bg-light p-3 rounded mt-3">
                                    <div class="summary-row d-flex justify-content-between">
                                        <span>Subtotal:</span>
                                        <span><?php echo formatCurrency($order['subtotal']); ?></span>
                                    </div>
                                    <div class="summary-row d-flex justify-content-between">
                                        <span>Shipping Fee:</span>
                                        <span><?php echo formatCurrency($order['shipping']); ?></span>
                                    </div>
                                    <div class="summary-row d-flex justify-content-between">
                                        <span>Tax (5%):</span>
                                        <span><?php echo formatCurrency($order['tax']); ?></span>
                                    </div>
                                    <div class="summary-row d-flex justify-content-between">
                                        <span>Total:</span>
                                        <span><?php echo formatCurrency($order['total']); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="timeline">
                                    <div class="timeline-step active">
                                        <div class="timeline-icon">
                                            <i class="fas fa-shopping-cart"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <h5>Order Placed</h5>
                                            <p class="mb-0">Your order has been received and is being processed.</p>
                                            <small
                                                class="text-muted"><?php echo date('F j, Y g:i A', strtotime($order['order_date'])); ?></small>
                                        </div>
                                    </div>

                                    <div class="timeline-step inactive">
                                        <div class="timeline-icon">
                                            <i class="fas fa-box"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <h5>Processing</h5>
                                            <p class="mb-0">We're preparing your items for shipment.</p>
                                        </div>
                                    </div>

                                    <div class="timeline-step inactive">
                                        <div class="timeline-icon">
                                            <i class="fas fa-truck"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <h5>Shipped</h5>
                                            <p class="mb-0">Your order is on its way to you.</p>
                                        </div>
                                    </div>

                                    <div class="timeline-step inactive">
                                        <div class="timeline-icon">
                                            <i class="fas fa-home"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <h5>Delivered</h5>
                                            <p class="mb-0">Your order has been delivered.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h5 class="mb-0">Customer Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Name:</strong>
                                            <?php echo htmlspecialchars($order['user_info']['name']); ?></p>
                                        <p class="mb-1"><strong>Email:</strong>
                                            <?php echo htmlspecialchars($order['user_info']['email']); ?></p>
                                        <p class="mb-0"><strong>Phone:</strong>
                                            <?php if (!empty($order['user_info']['phone'])): ?>
                                            <?php echo htmlspecialchars($order['user_info']['phone']); ?>
                                            <?php else: ?>
                                            <span class="text-muted">Not provided</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Shipping Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Address:</strong>
                                            <?php echo htmlspecialchars($order['shipping_address']['address_line1']); ?><br>
                                            <?php if (!empty($order['shipping_address']['address_line2'])): ?>
                                            <?php echo htmlspecialchars($order['shipping_address']['address_line2']); ?><br>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($order['shipping_address']['city']); ?>,
                                            <?php echo htmlspecialchars($order['shipping_address']['state']); ?><br>
                                            <?php echo htmlspecialchars($order['shipping_address']['postal_code']); ?><br>
                                            <?php echo htmlspecialchars($order['shipping_address']['country']); ?>
                                        </p>
                                        <p class="mb-0"><strong>Payment Method:</strong>
                                            <?php echo htmlspecialchars($order['payment_method']); ?></p>
                                    </div>
                                </div>

                                <?php if ($order['payment_method'] === 'Credit Card'): ?>
                                <div class="alert alert-info mt-3">
                                    <i class="fas fa-credit-card me-2"></i>
                                    Your credit card has been charged <?php echo formatCurrency($order['total']); ?>.
                                    You will receive a payment confirmation email shortly.
                                </div>
                                <?php elseif ($order['payment_method'] === 'Cash on Delivery'): ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-money-bill-wave me-2"></i>
                                    Please prepare <?php echo formatCurrency($order['total']); ?> in cash for when your
                                    order arrives.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="show_product.php" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left me-2"></i> Continue Shopping
                            </a>
                            <div>
                                <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>"
                                    class="btn btn-primary me-2">
                                    <i class="fas fa-file-invoice me-2"></i> View Order Details
                                </a>
                                <button class="btn btn-success" onclick="window.print()">
                                    <i class="fas fa-print me-2"></i> Print Confirmation
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 no-print">
                    <div class="card-header">
                        <h5 class="mb-0">What Happens Next?</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="d-flex">
                                    <div class="me-3 text-primary">
                                        <i class="fas fa-envelope fa-2x"></i>
                                    </div>
                                    <div>
                                        <h6>Order Confirmation</h6>
                                        <p class="mb-0 text-muted">We've sent a confirmation email to
                                            <?php echo htmlspecialchars($order['user_info']['email']); ?> with all the
                                            details.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0">
                                <div class="d-flex">
                                    <div class="me-3 text-primary">
                                        <i class="fas fa-truck fa-2x"></i>
                                    </div>
                                    <div>
                                        <h6>Shipping Updates</h6>
                                        <p class="mb-0 text-muted">You'll receive email notifications when your order
                                            ships and when it's out for delivery.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex">
                                    <div class="me-3 text-primary">
                                        <i class="fas fa-headset fa-2x"></i>
                                    </div>
                                    <div>
                                        <h6>Need Help?</h6>
                                        <p class="mb-0 text-muted">Contact our customer support if you have any
                                            questions about your order.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-center no-print">
                    <p class="text-muted">A copy of your order confirmation has been sent to your email address.</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Clear the order confirmation from session after displaying
        window.addEventListener('load', function () {
            // You might want to keep it for the order details page
            // sessionStorage.setItem('orderPrinted', 'true');
        });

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