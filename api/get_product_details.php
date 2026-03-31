<?php
// api/get_product_details.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$product_id = (int)$_GET['product_id'];

$stmt = $db->prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found']);
    exit;
}

// Format currency for JS
$product['formatted_price'] = format_currency($product['price']);
$product['time_ago'] = date('M d, Y H:i', strtotime($product['created_at']));

echo json_encode([
    'status' => 'success',
    'product' => $product
]);
