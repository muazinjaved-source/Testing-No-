<?php
// api/get_order_details.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role === 'admin') {
    $stmt = $db->prepare("SELECT o.*, p.title as product_name, u.full_name as seller_name, u.email as seller_email FROM orders o JOIN products p ON o.product_id = p.id JOIN users u ON o.seller_id = u.id WHERE o.id = ?");
    $stmt->execute([$order_id]);
} else {
    $stmt = $db->prepare("SELECT o.*, p.title as product_name FROM orders o JOIN products p ON o.product_id = p.id WHERE o.id = ? AND o.seller_id = ?");
    $stmt->execute([$order_id, $user_id]);
}

$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo json_encode(['status' => 'error', 'message' => 'Order not found or access denied']);
    exit;
}

// Format currency for JS
$order['formatted_price'] = format_currency($order['price']);
$order['time_ago'] = date('M d, Y H:i', strtotime($order['created_at']));

echo json_encode([
    'status' => 'success',
    'order' => $order
]);
