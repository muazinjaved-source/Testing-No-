<?php
// api/get_recent_activity.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$activity = [];

if ($role === 'admin') {
    // Admin Recent Activity
    $stmt = $db->query("SELECT l.*, u.full_name as user_name FROM logs l JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 10");
    $activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Seller Recent Activity
    $stmt = $db->prepare("SELECT l.* FROM logs l WHERE l.user_id = ? ORDER BY l.created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Format time for JS
foreach ($activity as &$act) {
    $act['time_ago'] = date('M d, H:i', strtotime($act['created_at']));
}

echo json_encode([
    'status' => 'success',
    'activity' => $activity
]);
