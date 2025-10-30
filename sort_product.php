<?php
header('Content-Type: application/json');

$host = 'localhost';
$dbname = 'furniture_platform';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sortBy = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'featured';
    $roomType = isset($_GET['room']) ? $_GET['room'] : null;
    $categoryName = isset($_GET['category']) ? $_GET['category'] : null;

    $baseQuery = "SELECT p.*, c.name AS category_name 
                 FROM products p 
                 JOIN categories c ON p.category_id = c.category_id";
    
    $whereClause = '';
    $params = [];

    if ($roomType) {
        $whereClause = " WHERE p.room_types = :room";
        $params['room'] = $roomType;
    } elseif ($categoryName) {
        $whereClause = " WHERE c.name = :category";
        $params['category'] = $categoryName;
    }

    // Determine the ORDER BY clause based on the sort option
    $orderBy = '';
    switch ($sortBy) {
        case 'price-low':
            $orderBy = " ORDER BY p.price ASC";
            break;
        case 'price-high':
            $orderBy = " ORDER BY p.price DESC";
            break;
        case 'newest':
            $orderBy = " ORDER BY p.product_id DESC";
            break;
        case 'category':
            $orderBy = " ORDER BY c.name ASC, p.name ASC";
            break;
        case 'featured':
        default:
            // Featured could be based on a is_featured column or other criteria
            $orderBy = " ORDER BY p.is_featured DESC, p.product_id DESC";
            break;
    }

    $query = $baseQuery . $whereClause . $orderBy;

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($products);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
}
?>