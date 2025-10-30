<?php
require 'dbconnection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username']);
    $email      = trim($_POST['email']);
    $password   = $_POST['password'];
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);

    if (!empty($username) && !empty($email) && !empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO Users (username, email, password, first_name, last_name) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $email, $hashedPassword, $first_name, $last_name]);
            // ✅ Redirect with success message
            header("Location: Page/login.php?success=registered");
            exit;
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                // ❌ Duplicate error
                header("Location: Page/register.php?error=duplicate");
                exit;
            } else {
                // ❌ General DB error
                header("Location: Page/register.php?error=failed");
                exit;
            }
        }
    } else {
        // ❌ Missing required fields
        header("Location: Page/register.php?error=empty");
        exit;
    }
}
?>
