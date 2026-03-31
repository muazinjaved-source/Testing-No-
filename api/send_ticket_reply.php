<?php
// api/send_ticket_reply.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$ticket_id = (int)$_POST['ticket_id'];
$message = sanitize($_POST['message']);
$csrf_token = $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token']);
    exit;
}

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

// Insert reply
$stmt = $db->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message) VALUES (?, ?, ?)");
if ($stmt->execute([$ticket_id, $user_id, $message])) {
    // Update ticket status
    $new_status = ($role === 'admin') ? 'answered' : 'open';
    $stmt = $db->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $ticket_id]);
    
    // Create notification
    if ($role === 'admin') {
        create_notification($db, $ticket['user_id'], 'Ticket Answered', "Your ticket '{$ticket['subject']}' has been answered by an administrator.", 'info');
    } else {
        // Notify admins? (Optional)
    }
    
    echo json_encode(['status' => 'success', 'message' => 'Reply sent successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to send reply']);
}
