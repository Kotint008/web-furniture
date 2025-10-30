<?php
session_start();
require_once 'dbconnection.php';

// Admin check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Set default page if not specified
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Handle product deletion
if (isset($_GET['delete_product']) && isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->execute([$product_id]);
    header("Location: admin_pannel.php?page=products");
    exit();
}

// Handle order status update
if (isset($_POST['update_order_status']) && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->execute([$status, $order_id]);
    header("Location: admin_pannel.php?page=orders");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Luxora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .sidebar {
            min-height: 100vh;
            background-color: #3b2f2f;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 5px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        .main-content {
            padding: 20px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #fff8f0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-weight: 600;
        }
        .product-thumb {
            max-width: 60px;
            height: auto;
            border-radius: 4px;
        }
        .badge-status {
            font-size: 0.8rem;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .dashboard-card {
            transition: transform 0.3s;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'dashboard' ? 'active' : '' ?>" href="?page=dashboard">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'products' ? 'active' : '' ?>" href="?page=products">
                                <i class="fas fa-box-open"></i> Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'categories' ? 'active' : '' ?>" href="?page=categories">
                                <i class="fas fa-tags"></i> Categories
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'orders' ? 'active' : '' ?>" href="?page=orders">
                                <i class="fas fa-shopping-cart"></i> Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $page === 'users' ? 'active' : '' ?>" href="?page=users">
                                <i class="fas fa-users"></i> Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto main-content">
                <?php if ($page === 'dashboard'): ?>
                    <h2 class="mb-4">Dashboard Overview</h2>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card dashboard-card">
                                <div class="card-body">
                                    <h5 class="card-title">Total Products</h5>
                                    <?php
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
                                    $product_count = $stmt->fetchColumn();
                                    ?>
                                    <h2 class="card-text"><?= $product_count ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card dashboard-card">
                                <div class="card-body">
                                    <h5 class="card-title">Total Orders</h5>
                                    <?php
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
                                    $order_count = $stmt->fetchColumn();
                                    ?>
                                    <h2 class="card-text"><?= $order_count ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card dashboard-card">
                                <div class="card-body">
                                    <h5 class="card-title">Total Users</h5>
                                    <?php
                                    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
                                    $user_count = $stmt->fetchColumn();
                                    ?>
                                    <h2 class="card-text"><?= $user_count ?></h2>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-4">
                        <div class="card-header">
                            Recent Orders
                        </div>
                        <div class="card-body">
                            <?php
                            $stmt = $pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY order_date DESC LIMIT 5");
                            $recent_orders = $stmt->fetchAll();
                            ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Customer</th>
                                            <th>Date</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td><?= $order['order_id'] ?></td>
                                                <td><?= htmlspecialchars($order['username']) ?></td>
                                                <td><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                                                <td>$<?= number_format($order['total_amount'], 2) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $order['status'] === 'completed' ? 'success' : 
                                                        ($order['status'] === 'processing' ? 'primary' : 
                                                        ($order['status'] === 'cancelled' ? 'danger' : 'warning')) 
                                                    ?>">
                                                        <?= ucfirst($order['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($page === 'products'): ?>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Product Management</h2>
                        <a href="add_product.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add New Product
                        </a>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            Product List
                        </div>
                        <div class="card-body">
                            <?php
                            $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.category_id ORDER BY p.product_id DESC");
                            $products = $stmt->fetchAll();
                            ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Image</th>
                                            <th>Name</th>
                                            <th>Category</th>
                                            <th>Price</th>
                                            <th>Stock</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($products as $product): ?>
                                            <tr>
                                                <td><?= $product['product_id'] ?></td>
                                                <td>
                                                    <img src="../<?= htmlspecialchars($product['image_url']) ?>" alt="Product Image" class="product-thumb">
                                                </td>
                                                <td><?= htmlspecialchars($product['name']) ?></td>
                                                <td><?= htmlspecialchars($product['category_name']) ?></td>
                                                <td>$<?= number_format($product['price'], 2) ?></td>
                                                <td><?= $product['stock_quantity'] ?></td>
                                                <td>
                                                    <a href="edit_product.php?id=<?= $product['product_id'] ?>" class="btn btn-sm btn-warning">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?page=products&delete_product=1&id=<?= $product['product_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this product?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($page === 'categories'): ?>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>Category Management</h2>
                        <a href="add_category.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add New Category
                        </a>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            Category List
                        </div>
                        <div class="card-body">
                            <?php
                            $stmt = $pdo->query("SELECT * FROM categories ORDER BY category_id DESC");
                            $categories = $stmt->fetchAll();
                            ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td><?= $category['category_id'] ?></td>
                                                <td><?= htmlspecialchars($category['name']) ?></td>
                                                <td><?= htmlspecialchars($category['description']) ?></td>
                                                <td>
                                                    <a href="edit_category.php?id=<?= $category['category_id'] ?>" class="btn btn-sm btn-warning">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?page=categories&delete_category=1&id=<?= $category['category_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this category?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($page === 'orders'): ?>
                    <h2 class="mb-4">Order Management</h2>

                    <div class="card">
                        <div class="card-header">
                            All Orders
                        </div>
                        <div class="card-body">
                            <?php
                            $stmt = $pdo->query("SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY order_date DESC");
                            $orders = $stmt->fetchAll();
                            ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Customer</th>
                                            <th>Date</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td><?= $order['order_id'] ?></td>
                                                <td><?= htmlspecialchars($order['username']) ?></td>
                                                <td><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                                                <td>$<?= number_format($order['total_amount'], 2) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $order['status'] === 'completed' ? 'success' : 
                                                        ($order['status'] === 'processing' ? 'primary' : 
                                                        ($order['status'] === 'cancelled' ? 'danger' : 'warning')) 
                                                    ?>">
                                                        <?= ucfirst($order['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#orderModal<?= $order['order_id'] ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <form method="post" style="display:inline;">
                                                        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                                        <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                                            <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                                            <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                                            <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                        </select>
                                                        <input type="hidden" name="update_order_status" value="1">
                                                    </form>
                                                </td>
                                            </tr>

                                            <!-- Order Details Modal -->
                                            <div class="modal fade" id="orderModal<?= $order['order_id'] ?>" tabindex="-1" aria-labelledby="orderModalLabel" aria-hidden="true">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title" id="orderModalLabel">Order #<?= $order['order_id'] ?> Details</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row mb-3">
                                                                <div class="col-md-6">
                                                                    <h6>Customer Information</h6>
                                                                    <p>
                                                                        <strong>Name:</strong> <?= htmlspecialchars($order['username']) ?><br>
                                                                        <strong>Email:</strong> <?= htmlspecialchars($order['email']) ?><br>
                                                                        <strong>Phone:</strong> <?= htmlspecialchars($order['phone']) ?><br>
                                                                        <strong>Address:</strong> <?= htmlspecialchars($order['shipping_address']) ?>
                                                                    </p>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <h6>Order Summary</h6>
                                                                    <p>
                                                                        <strong>Order Date:</strong> <?= date('M d, Y H:i', strtotime($order['order_date'])) ?><br>
                                                                        <strong>Status:</strong> <?= ucfirst($order['status']) ?><br>
                                                                        <strong>Total Amount:</strong> $<?= number_format($order['total_amount'], 2) ?>
                                                                    </p>
                                                                </div>
                                                            </div>

                                                            <h6>Order Items</h6>
                                                            <?php
                                                            $stmt = $pdo->prepare("SELECT oi.*, p.name, p.image_url FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
                                                            $stmt->execute([$order['order_id']]);
                                                            $order_items = $stmt->fetchAll();
                                                            ?>
                                                            <table class="table table-sm">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Product</th>
                                                                        <th>Price</th>
                                                                        <th>Quantity</th>
                                                                        <th>Subtotal</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php foreach ($order_items as $item): ?>
                                                                        <tr>
                                                                            <td>
                                                                                <img src="../<?= htmlspecialchars($item['image_url']) ?>" alt="Product Image" class="product-thumb me-2">
                                                                                <?= htmlspecialchars($item['name']) ?>
                                                                            </td>
                                                                            <td>$<?= number_format($item['price'], 2) ?></td>
                                                                            <td><?= $item['quantity'] ?></td>
                                                                            <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php elseif ($page === 'users'): ?>
                    <h2 class="mb-4">User Management</h2>

                    <div class="card">
                        <div class="card-header">
                            User List
                        </div>
                        <div class="card-body">
                            <?php
                            $stmt = $pdo->query("SELECT * FROM users ORDER BY user_id DESC");
                            $users = $stmt->fetchAll();
                            ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Registered</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td><?= $user['user_id'] ?></td>
                                                <td><?= htmlspecialchars($user['username']) ?></td>
                                                <td><?= htmlspecialchars($user['email']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $user['role'] === 'admin' ? 'primary' : 'success' ?>">
                                                        <?= ucfirst($user['role']) ?>
                                                    </span>
                                                </td>
                                                <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                                <td>
                                                    <a href="edit_user.php?id=<?= $user['user_id'] ?>" class="btn btn-sm btn-warning">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                                        <a href="?page=users&delete_user=1&id=<?= $user['user_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this user?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple confirmation for delete actions
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (!confirm('Are you sure you want to delete this item?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>