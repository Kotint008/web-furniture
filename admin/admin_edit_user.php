<?php
session_start();
require_once '../dbconnection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../login.php");
  exit();
}

if (!isset($_GET['id'])) {
  header("Location: admin_panel.php?page=users");
  exit();
}

$userId = $_GET['id'];
$user = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$user->execute([$userId]);
$user = $user->fetch();

if (!$user) {
  header("Location: admin_panel.php?page=users");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = $_POST['username'];
  $email = $_POST['email'];
  $role = $_POST['role'];
  
  $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, role=? WHERE user_id=?");
  $stmt->execute([$username, $email, $role, $userId]);
  
  $_SESSION['success'] = "User updated successfully!";
  header("Location: admin_panel.php?page=users");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit User</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <div class="container mt-5">
    <h1>Edit User</h1>
    <form method="POST" class="mt-4">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="role" class="form-select" required>
          <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
          <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">Update User</button>
      <a href="admin_panel.php?page=users" class="btn btn-secondary">Cancel</a>
    </form>
  </div>
</body>
</html>