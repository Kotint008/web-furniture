<?php
session_start();
require_once '../dbconnection.php';

// Admin check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Check for product id in URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_panel.php?page=products");
    exit();
}

$product_id = (int)$_GET['id'];

// Fetch categories for dropdown
$categories = $pdo->query("SELECT category_id, name FROM categories")->fetchAll(PDO::FETCH_ASSOC);

// Fetch product data
$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize inputs
    $name = trim($_POST['name']);
    $category_id = (int)$_POST['category_id'];
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock_quantity = (int)$_POST['stock_quantity'];
    $room_types = trim($_POST['room_types']);

    // Image handling
    $image_url = $product['image_url']; // default old image path
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $fileName = $_FILES['image']['name'];
        $fileTmp = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $newFileName = 'uploads/' . uniqid() . '.' . $ext;
            move_uploaded_file($fileTmp, "../" . $newFileName);
            $image_url = $newFileName;
        } else {
            $error = "Invalid image file type.";
        }
    }

    if (!isset($error)) {
        // Update product in DB
        $update = $pdo->prepare("
            UPDATE products SET
            name = ?, category_id = ?, description = ?, price = ?, stock_quantity = ?, room_types = ?, image_url = ?
            WHERE product_id = ?
        ");
        $update->execute([
            $name, $category_id, $description, $price, $stock_quantity, $room_types, $image_url, $product_id
        ]);

        header("Location: admin_panel.php?page=products&msg=updated");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Edit Product - LUXORA Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
      body {
        font-family: 'Poppins', sans-serif;
        background-color: #f7f6f4;
        padding: 30px;
      }
      form {
        max-width: 700px;
        margin: 0 auto;
        background: #fff8f0;
        padding: 20px;
        border-radius: 8px;
        border-left: 5px solid gold;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      }
      .form-group {
        margin-bottom: 15px;
      }
      label {
        font-weight: bold;
      }
      img.product-img {
        max-height: 100px;
        margin-bottom: 10px;
        border-radius: 4px;
      }
      .btn-primary {
        background-color: #a57f5d;
        border: none;
      }
    </style>
</head>
<body>

<h2>Edit Product (ID: <?= htmlspecialchars($product_id) ?>)</h2>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="form-group">
        <label for="name">Product Name:</label>
        <input id="name" name="name" type="text" class="form-control" required value="<?= htmlspecialchars($product['name']) ?>" />
    </div>
    <div class="form-group">
        <label for="category_id">Category:</label>
        <select id="category_id" name="category_id" class="form-control" required>
            <option value="">-- Select Category --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['category_id'] ?>" <?= $cat['category_id'] == $product['category_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="description">Description:</label>
        <textarea id="description" name="description" class="form-control" rows="4"><?= htmlspecialchars($product['description']) ?></textarea>
    </div>
    <div class="form-group">
        <label for="price">Price ($):</label>
        <input id="price" name="price" type="number" step="0.01" min="0" class="form-control" required value="<?= htmlspecialchars($product['price']) ?>" />
    </div>
    <div class="form-group">
        <label for="stock_quantity">Stock Quantity:</label>
        <input id="stock_quantity" name="stock_quantity" type="number" min="0" class="form-control" required value="<?= htmlspecialchars($product['stock_quantity']) ?>" />
    </div>
    <div class="form-group">
        <label for="room_types">Room Types:</label>
        <input id="room_types" name="room_types" type="text" class="form-control" value="<?= htmlspecialchars($product['room_types']) ?>" />
    </div>
    <div class="form-group">
        <label>Current Image:</label><br />
        <img src="../<?= htmlspecialchars($product['image_url']) ?>" alt="Product Image" class="product-img" /><br />
        <label for="image">Change Image (optional):</label>
        <input id="image" name="image" type="file" accept="image/*" class="form-control" />
    </div>
    <button type="submit" class="btn btn-primary">Save Changes</button>
    <a href="admin_panel.php?page=products" class="btn btn-secondary" style="margin-left:10px;">Cancel</a>
</form>

</body>
</html>
