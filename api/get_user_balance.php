<?php
// api/get_user_balance.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$balance = $stmt->fetchColumn() ?: 0;

echo json_encode([
    'status' => 'success',
    'balance' => $balance,
    'formatted_balance' => format_currency($balance)
]);
