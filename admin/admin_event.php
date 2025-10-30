<?php
// admin/event_packages.php
session_start();
require_once '../dbconnection.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle Add Package
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_package'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $eventType = $_POST['event_type'];
        $price = $_POST['price'];
        $rentalPrice = $_POST['rental_price'] ?? null;
        $itemsIncluded = $_POST['items_included'];
        
        $imagePath = null;
        if (isset($_FILES['package_image']) && $_FILES['package_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/event_packages/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = uniqid() . '_' . basename($_FILES['package_image']['name']);
            $targetPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['package_image']['tmp_name'], $targetPath)) {
                $imagePath = $fileName;
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO event_packages (name, description, event_type, price, rental_price, image_path, items_included) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $eventType, $price, $rentalPrice, $imagePath, $itemsIncluded]);
        
        $_SESSION['success'] = "Package added successfully!";
        header("Location: event_packages.php");
        exit();
    }
    
    // Handle Delete Package
    if (isset($_POST['delete_package'])) {
        $packageId = $_POST['package_id'];
        
        // Delete image file if exists
        $stmt = $pdo->prepare("SELECT image_path FROM event_packages WHERE id = ?");
        $stmt->execute([$packageId]);
        $package = $stmt->fetch();
        if ($package && $package['image_path']) {
            $filePath = '../uploads/event_packages/' . $package['image_path'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
        
        // Delete record
        $stmt = $pdo->prepare("DELETE FROM event_packages WHERE id = ?");
        $stmt->execute([$packageId]);
        
        $_SESSION['success'] = "Package deleted successfully!";
        header("Location: event_packages.php");
        exit();
    }
    
    // Handle Update Package
    if (isset($_POST['update_package'])) {
        $packageId = $_POST['package_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $eventType = $_POST['event_type'];
        $price = $_POST['price'];
        $rentalPrice = $_POST['rental_price'] ?? null;
        $itemsIncluded = $_POST['items_included'];
        
        // Get existing image
        $stmt = $pdo->prepare("SELECT image_path FROM event_packages WHERE id = ?");
        $stmt->execute([$packageId]);
        $package = $stmt->fetch();
        $currentImage = $package ? $package['image_path'] : null;

        $uploadDir = '../uploads/event_packages/';
        $newImagePath = $currentImage;  // default keep old image

        if (isset($_FILES['package_image']) && $_FILES['package_image']['error'] === UPLOAD_ERR_OK) {
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = uniqid() . '_' . basename($_FILES['package_image']['name']);
            $targetPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['package_image']['tmp_name'], $targetPath)) {
                // Delete old image if exists
                if ($currentImage && file_exists($uploadDir . $currentImage)) {
                    unlink($uploadDir . $currentImage);
                }
                $newImagePath = $fileName;
            }
        }

        $stmt = $pdo->prepare("UPDATE event_packages SET name=?, description=?, event_type=?, price=?, rental_price=?, image_path=?, items_included=? WHERE id=?");
        $stmt->execute([$name, $description, $eventType, $price, $rentalPrice, $newImagePath, $itemsIncluded, $packageId]);

        $_SESSION['success'] = "Package updated successfully!";
        header("Location: event_packages.php");
        exit();
    }
}

// Fetch all packages for display
$stmt = $pdo->query("SELECT * FROM event_packages ORDER BY created_at DESC");
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Manage Event Packages - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        .package-card {
            transition: transform 0.3s ease;
            height: 100%;
        }
        .package-card:hover {
            transform: translateY(-5px);
        }
        .package-image {
            height: 200px;
            object-fit: cover;
        }
        .wedding-badge {
            background: linear-gradient(135deg, #ff9a9e 0%, #fad0c4 100%);
        }
        .birthday-badge {
            background: linear-gradient(135deg, #a1c4fd 0%, #c2e9fb 100%);
        }
        .corporate-badge {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
        }
        .festival-badge {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
        }
        .conference-badge {
            background: linear-gradient(135deg, #a6c1ee 0%, #fbc2eb 100%);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Admin Panel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="event_packages.php">Event Packages</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Event Packages</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPackageModal">
                <i class="fas fa-plus me-2"></i> Add New Package
            </button>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($packages)): ?>
            <div class="alert alert-info">
                No event packages found. Add your first package using the button above.
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php foreach ($packages as $package): ?>
                    <div class="col">
                        <div class="card package-card shadow-sm">
                            <?php if ($package['image_path']): ?>
                                <img src="../uploads/event_packages/<?php echo htmlspecialchars($package['image_path']); ?>" class="card-img-top package-image" alt="<?php echo htmlspecialchars($package['name']); ?>" />
                            <?php else: ?>
                                <div class="package-image bg-light d-flex align-items-center justify-content-center">
                                    <i class="fas fa-couch fa-4x text-muted"></i>
                                </div>
                            <?php endif; ?>

                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?php echo htmlspecialchars($package['name']); ?></h5>
                                    <span class="badge 
                                        <?php echo $package['event_type'] === 'wedding' ? 'wedding-badge' : 
                                              ($package['event_type'] === 'birthday' ? 'birthday-badge' : 
                                              ($package['event_type'] === 'corporate' ? 'corporate-badge' :
                                              ($package['event_type'] === 'festival' ? 'festival-badge' : 'conference-badge'))); ?>">
                                        <?php echo ucfirst($package['event_type']); ?>
                                    </span>
                                </div>

                                <p class="card-text text-muted small mb-2"><?php echo nl2br(htmlspecialchars(substr($package['description'], 0, 100) . (strlen($package['description']) > 100 ? '...' : ''))); ?></p>

                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <strong>Purchase:</strong> $<?php echo number_format($package['price'], 2); ?>
                                    </div>
                                    <?php if ($package['rental_price']): ?>
                                        <div>
                                            <strong>Rent:</strong> $<?php echo number_format($package['rental_price'], 2); ?>/day
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex justify-content-between">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPackageModal<?php echo $package['id']; ?>">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to delete this package?');">
                                        <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>" />
                                        <button type="submit" name="delete_package" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Package Modal -->
                    <div class="modal fade" id="editPackageModal<?php echo $package['id']; ?>" tabindex="-1" aria-labelledby="editPackageModalLabel<?php echo $package['id']; ?>" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="editPackageModalLabel<?php echo $package['id']; ?>">Edit Package: <?php echo htmlspecialchars($package['name']); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="editName<?php echo $package['id']; ?>" class="form-label">Package Name</label>
                                                <input type="text" class="form-control" id="editName<?php echo $package['id']; ?>" name="name" value="<?php echo htmlspecialchars($package['name']); ?>" required />
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="editEventType<?php echo $package['id']; ?>" class="form-label">Event Type</label>
                                                <select class="form-select" id="editEventType<?php echo $package['id']; ?>" name="event_type" required>
                                                    <option value="wedding" <?php echo $package['event_type'] === 'wedding' ? 'selected' : ''; ?>>Wedding</option>
                                                    <option value="birthday" <?php echo $package['event_type'] === 'birthday' ? 'selected' : ''; ?>>Birthday</option>
                                                    <option value="corporate" <?php echo $package['event_type'] === 'corporate' ? 'selected' : ''; ?>>Corporate</option>
                                                    <option value="festival" <?php echo $package['event_type'] === 'festival' ? 'selected' : ''; ?>>Festival</option>
                                                    <option value="conference" <?php echo $package['event_type'] === 'conference' ? 'selected' : ''; ?>>Conference</option>
                                                    <option value="other" <?php echo $package['event_type'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="editDescription<?php echo $package['id']; ?>" class="form-label">Description</label>
                                            <textarea class="form-control" id="editDescription<?php echo $package['id']; ?>" name="description" rows="3"><?php echo htmlspecialchars($package['description']); ?></textarea>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-4 mb-3">
                                                <label for="editPrice<?php echo $package['id']; ?>" class="form-label">Purchase Price</label>
                                                <input type="number" step="0.01" class="form-control" id="editPrice<?php echo $package['id']; ?>" name="price" value="<?php echo htmlspecialchars($package['price']); ?>" required />
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label for="editRentalPrice<?php echo $package['id']; ?>" class="form-label">Rental Price (per day)</label>
                                                <input type="number" step="0.01" class="form-control" id="editRentalPrice<?php echo $package['id']; ?>" name="rental_price" value="<?php echo htmlspecialchars($package['rental_price']); ?>" />
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label for="editImage<?php echo $package['id']; ?>" class="form-label">Package Image</label>
                                                <input type="file" class="form-control" id="editImage<?php echo $package['id']; ?>" name="package_image" accept="image/*" />
                                                <?php if ($package['image_path']): ?>
                                                    <small class="text-muted">Current: <?php echo htmlspecialchars($package['image_path']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="editItemsIncluded<?php echo $package['id']; ?>" class="form-label">Items Included (one per line)</label>
                                            <textarea class="form-control" id="editItemsIncluded<?php echo $package['id']; ?>" name="items_included" rows="4"><?php echo htmlspecialchars($package['items_included']); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>" />
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="update_package" class="btn btn-primary">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Package Modal -->
    <div class="modal fade" id="addPackageModal" tabindex="-1" aria-labelledby="addPackageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPackageModalLabel">Add New Event Package</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="packageName" class="form-label">Package Name</label>
                                <input type="text" class="form-control" id="packageName" name="name" required />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="eventType" class="form-label">Event Type</label>
                                <select class="form-select" id="eventType" name="event_type" required>
                                    <option value="">Select event type</option>
                                    <option value="wedding">Wedding</option>
                                    <option value="birthday">Birthday</option>
                                    <option value="corporate">Corporate</option>
                                    <option value="festival">Festival</option>
                                    <option value="conference">Conference</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="packageDescription" class="form-label">Description</label>
                            <textarea class="form-control" id="packageDescription" name="description" rows="3"></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="packagePrice" class="form-label">Purchase Price</label>
                                <input type="number" step="0.01" class="form-control" id="packagePrice" name="price" required />
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="rentalPrice" class="form-label">Rental Price (per day)</label>
                                <input type="number" step="0.01" class="form-control" id="rentalPrice" name="rental_price" />
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="packageImage" class="form-label">Package Image</label>
                                <input type="file" class="form-control" id="packageImage" name="package_image" accept="image/*" required />
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="itemsIncluded" class="form-label">Items Included (one per line)</label>
                            <textarea class="form-control" id="itemsIncluded" name="items_included" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_package" class="btn btn-primary">Add Package</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>