<?php
// api/get_user_details.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = (int)$_GET['user_id'];
$role = $_SESSION['role'];

if ($role !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'User not found']);
    exit;
}

// Remove sensitive data
unset($user['password']);

// Format currency for JS
$user['formatted_balance'] = format_currency($user['balance']);
$user['time_ago'] = date('M d, Y H:i', strtotime($user['created_at']));

echo json_encode([
    'status' => 'success',
    'user' => $user
]);
