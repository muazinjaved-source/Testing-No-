<?php
// api/mark_notifications_read.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
if ($stmt->execute([$user_id])) {
    echo json_encode(['status' => 'success', 'message' => 'Notifications marked as read']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to update notifications']);
}
