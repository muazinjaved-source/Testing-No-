<?php
// api/get_ticket_replies.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$ticket_id = (int)$_GET['ticket_id'];
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Check if user has access to this ticket
if ($role === 'admin') {
    $stmt = $db->prepare("SELECT * FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
} else {
    $stmt = $db->prepare("SELECT * FROM tickets WHERE id = ? AND user_id = ?");
    $stmt->execute([$ticket_id, $user_id]);
}

$ticket = $stmt->fetch();

if (!$ticket) {
    echo json_encode(['status' => 'error', 'message' => 'Ticket not found or access denied']);
    exit;
}

// Fetch replies
$stmt = $db->prepare("SELECT tr.*, u.full_name as user_name, u.role as user_role FROM ticket_replies tr JOIN users u ON tr.user_id = u.id WHERE tr.ticket_id = ? ORDER BY tr.created_at ASC");
$stmt->execute([$ticket_id]);
$replies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time for JS
foreach ($replies as &$reply) {
    $reply['time_ago'] = date('M d, H:i', strtotime($reply['created_at']));
}

echo json_encode([
    'status' => 'success',
    'ticket' => $ticket,
    'replies' => $replies
]);
