<?php
// api/get_announcements.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$stmt = $db->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time for JS
foreach ($announcements as &$announcement) {
    $announcement['time_ago'] = date('M d, H:i', strtotime($announcement['created_at']));
}

echo json_encode([
    'status' => 'success',
    'announcements' => $announcements
]);
