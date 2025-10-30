<?php
session_start();
require '../dbconnection.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Page/login.php");
    exit;
}

$popupMessage = $_SESSION['popupMessage'] ?? '';
$popupColor = $_SESSION['popupColor'] ?? '';
unset($_SESSION['popupMessage'], $_SESSION['popupColor']);

// Get all users
$users = $pdo->query("SELECT * FROM Users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LUXORA FURNITURE | User Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Same styles as admin_panel.php */
        :root {
            --wood-dark: #5a3921;
            --wood-light: #b38b6d;
            --gold-accent: #d4af37;
            --cream-bg: #f9f5f0;
            --dark-text: #333;
            --light-text: #fff;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f5f5;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar styles same as admin_panel.php */
        .sidebar {
            width: 250px;
            background: var(--wood-dark);
            color: var(--light-text);
            height: 100vh;
            position: fixed;
            transition: var(--transition);
            z-index: 100;
        }

        /* Main content styles same as admin_panel.php */
        .main-content {
            flex: 1;
            margin-left: 250px;
            transition: var(--transition);
        }

        /* Table styles */
        .content-area {
            padding: 25px;
        }

        .page-title {
            font-size: 1.8rem;
            color: var(--wood-dark);
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-title i {
            color: var(--gold-accent);
        }

        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .table-title {
            font-weight: 600;
            color: var(--wood-dark);
        }

        .add-user-btn {
            background: var(--wood-dark);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .add-user-btn:hover {
            background: var(--gold-accent);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 10px 0;
            color: #777;
            font-weight: 500;
            font-size: 0.8rem;
            text-transform: uppercase;
            border-bottom: 1px solid #eee;
        }

        td {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            font-size: 0.9rem;
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--gold-accent);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .role {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
        }

        .role.admin {
            background: rgba(212, 175, 55, 0.1);
            color: var(--gold-accent);
        }

        .role.user {
            background: rgba(33, 150, 243, 0.1);
            color: #2196F3;
        }

        .action-btn {
            padding: 5px 10px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.8rem;
        }

        .edit-btn {
            background: rgba(33, 150, 243, 0.1);
            color: #2196F3;
        }

        .delete-btn {
            background: rgba(244, 67, 54, 0.1);
            color: #F44336;
        }

        .action-btn:hover {
            opacity: 0.8;
        }

        /* Popup Notification same as admin_panel.php */
    </style>
</head>
<body>
    <!-- Sidebar same as admin_panel.php -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-couch"></i>
                <span>LUXORA</span>
            </div>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-title">Main</div>
            <a href="admin_panel.php" class="menu-item">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <div class="menu-title">Management</div>
            <a href="users.php" class="menu-item active">
                <i class="fas fa-users"></i>
                <span>Users</span>
            </a>
            <a href="products.php" class="menu-item">
                <i class="fas fa-couch"></i>
                <span>Products</span>
            </a>
            <a href="orders.php" class="menu-item">
                <i class="fas fa-shopping-cart"></i>
                <span>Orders</span>
            </a>
            <a href="categories.php" class="menu-item">
                <i class="fas fa-tags"></i>
                <span>Categories</span>
            </a>
            
            <div class="menu-title">Settings</div>
            <a href="settings.php" class="menu-item">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
            <a href="profile.php" class="menu-item">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation same as admin_panel.php -->
        <div class="top-nav">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search...">
            </div>
            
            <div class="user-info">
                <div class="user-name"><?php echo $_SESSION['username']; ?></div>
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
        
        <!-- Content Area -->
        <div class="content-area">
            <h1 class="page-title">
                <i class="fas fa-users"></i>
                User Management
            </h1>
            
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">All Users</div>
                    <button class="add-user-btn" onclick="openUserModal()">
                        <i class="fas fa-plus"></i> Add User
                    </button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <div class="user-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
                                    <div><?php echo $user['username']; ?></div>
                                </div>
                            </td>
                            <td><?php echo $user['email']; ?></td>
                            <td>
                                <span class="role <?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="action-btn edit-btn" onclick="editUser(<?php echo $user['user_id']; ?>)">Edit</button>
                                <button class="action-btn delete-btn" onclick="deleteUser(<?php echo $user['user_id']; ?>)">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- User Modal (hidden by default) -->
    <div id="userModal" class="modal" style="display: none;">
        <!-- Modal content would go here -->
    </div>

    <!-- Popup Notification same as admin_panel.php -->
    <div id="popup" class="popup">
        <i class="fas fa-info-circle"></i>
        <span id="popup-message"></span>
    </div>

    <script>
        // Popup Notification Handler same as admin_panel.php
        const message = <?= json_encode($popupMessage) ?>;
        const color = <?= json_encode($popupColor) ?>;
        const popup = document.getElementById('popup');
        const popupMessage = document.getElementById('popup-message');

        if (message && color) {
            popupMessage.textContent = message;
            popup.style.background = color;
            
            if (color === '#4CAF50') {
                popup.innerHTML = '<i class="fas fa-check-circle"></i> ' + popup.innerHTML;
            } else if (color === '#F44336') {
                popup.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + popup.innerHTML;
            }
            
            popup.classList.add('show');
            
            setTimeout(() => {
                popup.classList.remove('show');
                popup.classList.add('hide');
                
                setTimeout(() => {
                    popup.classList.remove('hide');
                }, 400);
            }, 3000);
        }

        function openUserModal() {
            // Implement modal opening logic
            alert('Add user functionality would go here');
        }

        function editUser(userId) {
            // Implement edit user logic
            alert('Edit user ' + userId + ' functionality would go here');
        }

        function deleteUser(userId) {
            if (confirm('Are you sure you want to delete this user?')) {
                // Implement delete user logic
                alert('Delete user ' + userId + ' functionality would go here');
            }
        }
    </script>
</body>
</html>