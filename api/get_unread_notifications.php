<?php
// api/get_unread_notifications.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time for JS
foreach ($notifications as &$notif) {
    $notif['time_ago'] = date('M d, H:i', strtotime($notif['created_at']));
}

echo json_encode([
    'status' => 'success',
    'notifications' => $notifications
]);
