<?php
session_start();

// Database connection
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

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['avatar'])) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 2 * 1024 * 1024; // 2MB
    
    if (!in_array($_FILES['avatar']['type'], $allowed_types)) {
        $response['message'] = 'Only JPG, PNG, and GIF files are allowed.';
    } elseif ($_FILES['avatar']['size'] > $max_size) {
        $response['message'] = 'File size must be less than 2MB.';
    } elseif ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        $response['message'] = 'File upload error.';
    } else {
        // Create uploads directory if it doesn't exist
        if (!file_exists('../uploads')) {
            mkdir('../uploads', 0755, true);
        }
        
        $file_ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $new_filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_ext;
        $upload_path = '../uploads/' . $new_filename;
        
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
            try {
                // Update database with new avatar path
                $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                $stmt->execute([$upload_path, $_SESSION['user_id']]);
                
                $response['success'] = true;
                $response['message'] = 'Avatar updated successfully!';
                $response['newAvatar'] = $upload_path;
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
                // Delete the uploaded file if database update failed
                unlink($upload_path);
            }
        } else {
            $response['message'] = 'Failed to move uploaded file.';
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>