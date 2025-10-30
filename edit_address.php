<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: ../Page/checkout.php");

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

// Fetch address details
$stmt = $pdo->prepare("SELECT * FROM addresses WHERE address_id = ? AND user_id = ?");
$stmt->execute([$address_id, $user_id]);
$address = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$address) {
    die("Address not found or you don't have permission to edit it.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address_line1 = $_POST['address_line1'];
    $address_line2 = $_POST['address_line2'] ?? '';
    $city = $_POST['city'];
    $state = $_POST['state'] ?? '';
    $country = $_POST['country'];
    $postal_code = $_POST['postal_code'];
    $is_default = isset($_POST['is_default']) ? 1 : 0;

    // If setting as default, first unset any existing default
    if ($is_default) {
        $stmt = $pdo->prepare("UPDATE addresses SET is_default = 0 WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }

    $stmt = $pdo->prepare("UPDATE addresses SET 
                          address_line1 = ?, 
                          address_line2 = ?, 
                          city = ?, 
                          state = ?, 
                          country = ?, 
                          postal_code = ?, 
                          is_default = ?
                          WHERE address_id = ? AND user_id = ?");
    $stmt->execute([$address_line1, $address_line2, $city, $state, $country, $postal_code, $is_default, $address_id, $user_id]);

    header("Location: Page/checkout.php");

    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Address</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .address-form-container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"], select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .checkbox-group {
            margin: 15px 0;
        }
        .checkbox-group input {
            margin-right: 10px;
        }
        .btn {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn:hover {
            background-color: #0056b3;
        }
        .btn-cancel {
            background-color: #6c757d;
            margin-left: 10px;
        }
        .btn-cancel:hover {
            background-color: #5a6268;
        }
        .btn-delete {
            background-color: #dc3545;
            margin-left: 10px;
        }
        .btn-delete:hover {
            background-color: #c82333;
        }
    </style>
</head>
<body>
    <div class="address-form-container">
        <h1>Edit Address</h1>
        <form action="edit_address.php?id=<?php echo $address_id; ?>" method="post">
            <div class="form-group">
                <label for="address_line1">Address Line 1</label>
                <input type="text" id="address_line1" name="address_line1" value="<?php echo htmlspecialchars($address['address_line1']); ?>" required>
            </div>
            <div class="form-group">
                <label for="address_line2">Address Line 2 (Optional)</label>
                <input type="text" id="address_line2" name="address_line2" value="<?php echo htmlspecialchars($address['address_line2']); ?>">
            </div>
            <div class="form-group">
                <label for="city">City</label>
                <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($address['city']); ?>" required>
            </div>
            <div class="form-group">
                <label for="state">State/Province/Region (Optional)</label>
                <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($address['state']); ?>">
            </div>
            <div class="form-group">
                <label for="country">Country</label>
                <select id="country" name="country" required>
                    <option value="">Select Country</option>
                    <option value="Myanmar" <?php echo $address['country'] === 'Myanmar' ? 'selected' : ''; ?>>Myanmar</option>
                    <option value="USA" <?php echo $address['country'] === 'USA' ? 'selected' : ''; ?>>United States</option>
                    <option value="UK" <?php echo $address['country'] === 'UK' ? 'selected' : ''; ?>>United Kingdom</option>
                    <option value="Canada" <?php echo $address['country'] === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                    <option value="Australia" <?php echo $address['country'] === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                    <!-- Add more countries as needed -->
                </select>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" id="is_default" name="is_default" <?php echo $address['is_default'] ? 'checked' : ''; ?>>
                <label for="is_default">Set as default shipping address</label>
            </div>
            <button type="submit" class="btn">Save Changes</button>
            <a href="./Page/checkout.php" class="btn btn-cancel">Cancel</a>
            <a href="delete_address.php?id=<?php echo $address_id; ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this address?');">Delete Address</a>
        </form>
    </div>
</body>
</html>