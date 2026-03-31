<?php
// api/get_deposit_history.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM deposits WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$deposits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format currency and time for JS
foreach ($deposits as &$deposit) {
    $deposit['formatted_amount'] = format_currency($deposit['amount']);
    $deposit['time_ago'] = date('M d, H:i', strtotime($deposit['created_at']));
}

echo json_encode([
    'status' => 'success',
    'deposits' => $deposits
]);
