<?php
session_start();

// ADMIN AUTH CHECK
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// DB CONFIG
$host = 'localhost';
$dbname = 'furniture_platform';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // GET CATEGORIES
    $categoryStmt = $pdo->query("SELECT category_id, name, product_type FROM categories ORDER BY product_type, name");
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

    $groupedCategories = [];
    foreach ($categories as $cat) {
        $groupedCategories[$cat['product_type']][] = $cat;
    }

    // GET OCCASION EVENTS
    $occasionStmt = $pdo->query("SELECT id, name FROM occasion_events ORDER BY name");
    $occasionEvents = $occasionStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("DB Connection Failed: " . $e->getMessage());
}

// Define all possible room types
$allRoomTypes = [
    'Study Room',
    'Bedroom',
    'Living Room',
    'Office Room',
    'Kitchen',
    'Dinning',
    'Garden Balcony',
    'Kid Room',
    'Bath Room',
    'Main Entrance'
];

// FORM DEFAULTS
$formData = [
    'category_id' => '',
    'name' => '',
    'description' => '',
    'price' => '',
    'stock_quantity' => '',
    'room_types' => [], // Now an array for multiple selection
    'occasion_events' => []
];

$message = '';
$error = '';

// FORM SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $formData['name'] = trim($_POST['name'] ?? '');
    $formData['description'] = trim($_POST['description'] ?? '');
    $formData['price'] = (float) ($_POST['price'] ?? 0);
    $formData['stock_quantity'] = (int) ($_POST['stock_quantity'] ?? 0);
    $formData['room_types'] = $_POST['room_types'] ?? []; // Now gets array of selected room types
    $formData['occasion_events'] = $_POST['occasion_events'] ?? [];

    $errors = [];

    if ($formData['category_id'] <= 0) $errors[] = "Category required.";
    if (empty($formData['name'])) $errors[] = "Name is required.";
    if ($formData['price'] <= 0) $errors[] = "Price must be > 0.";
    if ($formData['stock_quantity'] < 0) $errors[] = "Stock can't be negative.";
    if (empty($formData['room_types'])) $errors[] = "At least one room type is required.";

    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Valid image required.";
    }

    $fileExt = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($fileExt, $allowedExts)) {
        $errors[] = "Only JPG, PNG, GIF allowed.";
    }

    $uploadDir = __DIR__ . '/../uploads/products/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (empty($errors)) {
        $newFileName = 'prod_' . uniqid() . '.' . $fileExt;
        $destPath = $uploadDir . $newFileName;
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
            $errors[] = "Upload failed.";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Convert room_types array to comma-separated string for database
            $roomTypesString = implode(',', $formData['room_types']);
            
            // Insert product (keeping original database structure)
            $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock_quantity, image_url, room_types) 
                                   VALUES (:category_id, :name, :description, :price, :stock_quantity, :image_url, :room_types)");
            $stmt->execute([
                ':category_id' => $formData['category_id'],
                ':name' => $formData['name'],
                ':description' => $formData['description'],
                ':price' => $formData['price'],
                ':stock_quantity' => $formData['stock_quantity'],
                ':image_url' => 'uploads/products/' . $newFileName,
                ':room_types' => $roomTypesString
            ]);
            $productId = $pdo->lastInsertId();

            // Insert occasion event relationships
            if (!empty($formData['occasion_events'])) {
                $eventStmt = $pdo->prepare("INSERT INTO product_occasion_events (product_id, occasion_event_id) VALUES (:product_id, :occasion_event_id)");
                
                foreach ($formData['occasion_events'] as $eventId) {
                    $eventStmt->execute([
                        ':product_id' => $productId,
                        ':occasion_event_id' => $eventId
                    ]);
                }
            }

            $pdo->commit();
            $message = "Product uploaded successfully!";
            $formData = [
                'category_id' => '', 
                'name' => '', 
                'description' => '', 
                'price' => '', 
                'stock_quantity' => '', 
                'room_types' => [],
                'occasion_events' => []
            ];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
            if (file_exists($destPath)) unlink($destPath);
        }
    }

    if (!empty($errors)) {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Upload Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body { background-color: #f8f9fa; padding-top: 30px; }
        .form-container { max-width: 800px; margin: auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); }
        .form-title { color: #5a3921; border-bottom: 1px solid #ddd; margin-bottom: 20px; }
        .preview-image { max-width: 200px; max-height: 200px; display: none; border: 1px solid #ddd; border-radius: 5px; margin-top: 10px; }
        .btn-primary { background-color: #5a3921; border-color: #5a3921; }
        .btn-primary:hover { background-color: #3a2414; border-color: #3a2414; }
        optgroup { font-weight: bold; color: #5a3921; }
        .occasion-checkboxes, .room-checkboxes { border: 1px solid #ddd; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .occasion-checkboxes h6, .room-checkboxes h6 { color: #5a3921; margin-bottom: 15px; }
        .form-check-label { cursor: pointer; }
        .room-checkbox-container { display: flex; flex-wrap: wrap; gap: 10px; }
        .room-checkbox-item { flex: 1 0 30%; min-width: 120px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <h2 class="form-title">Supplier Stock Product</h2>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="productForm" novalidate>
                <div class="mb-3">
                    <label class="form-label">Category <span class="text-danger">*</span></label>
                    <select class="form-select" name="category_id" required>
                        <option value="">-- Select Category --</option>
                        <?php foreach ($groupedCategories as $type => $cats): ?>
                            <optgroup label="<?= htmlspecialchars(strtoupper($type)) ?>">
                                <?php foreach ($cats as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" <?= ($formData['category_id'] == $cat['category_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Product Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($formData['name']) ?>">
                </div>

                <div class="mb-3 room-checkboxes">
                    <h6>Room Type <span class="text-danger">*</span></h6>
                    <div class="room-checkbox-container">
                        <?php foreach ($allRoomTypes as $roomType): ?>
                            <div class="room-checkbox-item form-check">
                                <input class="form-check-input" type="checkbox" name="room_types[]" 
                                       id="room_<?= htmlspecialchars(str_replace(' ', '_', $roomType)) ?>" 
                                       value="<?= htmlspecialchars($roomType) ?>"
                                       <?= in_array($roomType, $formData['room_types']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="room_<?= htmlspecialchars(str_replace(' ', '_', $roomType)) ?>">
                                    <?= htmlspecialchars($roomType) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($formData['description']) ?></textarea>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Price (MMk) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="price" class="form-control" required value="<?= htmlspecialchars($formData['price']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Stock Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="stock_quantity" class="form-control" required value="<?= htmlspecialchars($formData['stock_quantity']) ?>">
                    </div>
                </div>

                <div class="mb-3 occasion-checkboxes">
                    <h6>Related Occasion Events</h6>
                    <div class="row">
                        <?php foreach ($occasionEvents as $event): ?>
                            <div class="col-md-4 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="occasion_events[]" 
                                           id="event_<?= $event['id'] ?>" value="<?= $event['id'] ?>"
                                           <?= in_array($event['id'], $formData['occasion_events']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="event_<?= $event['id'] ?>">
                                        <?= htmlspecialchars($event['name']) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Product Image <span class="text-danger">*</span></label>
                    <input type="file" name="image" class="form-control" id="imageInput" accept="image/*" required>
                    <img id="imagePreview" class="preview-image" alt="Preview" />
                </div>

                <button type="submit" class="btn btn-primary w-100">Upload Product</button>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('imageInput').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    const img = document.getElementById('imagePreview');
                    img.src = event.target.result;
                    img.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>