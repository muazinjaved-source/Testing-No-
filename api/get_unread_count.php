<?php
// api/get_unread_count.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$unread_count = get_unread_notifications_count($db, $user_id);

echo json_encode([
    'status' => 'success',
    'unread_count' => $unread_count
]);
