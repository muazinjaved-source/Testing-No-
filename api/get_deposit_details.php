<?php
// api/get_deposit_details.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$deposit_id = (int)$_GET['deposit_id'];
$role = $_SESSION['role'];

if ($role !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$stmt = $db->prepare("SELECT d.*, u.full_name as seller_name, u.email as seller_email FROM deposits d JOIN users u ON d.user_id = u.id WHERE d.id = ?");
$stmt->execute([$deposit_id]);
$deposit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$deposit) {
    echo json_encode(['status' => 'error', 'message' => 'Deposit not found']);
    exit;
}

// Format currency for JS
$deposit['formatted_amount'] = format_currency($deposit['amount']);
$deposit['time_ago'] = date('M d, Y H:i', strtotime($deposit['created_at']));

echo json_encode([
    'status' => 'success',
    'deposit' => $deposit
]);
