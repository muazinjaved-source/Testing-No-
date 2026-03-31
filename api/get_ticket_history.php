<?php
// api/get_ticket_history.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time for JS
foreach ($tickets as &$ticket) {
    $ticket['time_ago'] = date('M d, H:i', strtotime($ticket['created_at']));
}

echo json_encode([
    'status' => 'success',
    'tickets' => $tickets
]);
