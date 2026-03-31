<?php
// api/get_order_history.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT o.*, p.title as product_name FROM orders o JOIN products p ON o.product_id = p.id WHERE o.seller_id = ? ORDER BY o.created_at DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format currency and time for JS
foreach ($orders as &$order) {
    $order['formatted_price'] = format_currency($order['price']);
    $order['time_ago'] = date('M d, H:i', strtotime($order['created_at']));
}

echo json_encode([
    'status' => 'success',
    'orders' => $orders
]);
