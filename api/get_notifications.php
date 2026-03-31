<?php
// api/get_notifications.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get unread count
$unread_count = get_unread_notifications_count($db, $user_id);

// Get latest 5 notifications
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time for JS
foreach ($notifications as &$notif) {
    $notif['time_ago'] = date('M d, H:i', strtotime($notif['created_at']));
}

echo json_encode([
    'status' => 'success',
    'unread_count' => $unread_count,
    'notifications' => $notifications
]);
