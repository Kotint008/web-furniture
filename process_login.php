<?php
require 'dbconnection.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim($_POST['username']); // can be username or email
    $password = $_POST['password'];

    // Check with username or email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$input, $input]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        // ✅ Login successful
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // ✅ CHECK THE USER'S ROLE
        if ($_SESSION['role'] === 'admin') {
            // Redirect admin to admin panel
            header("Location: admin/admin_panel.php?page=dashboard");
        } else {
            // Redirect regular user to homepage
            header("Location: Page/Webpage.php");
        }
        exit;
    } else {
        // ❌ Wrong login
        $_SESSION['popupMessage'] = '❌ Invalid username/email or password.';
        $_SESSION['popupColor'] = 'red';
        header("Location: Page/login.php");
        exit;
    }
}
?>
