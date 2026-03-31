<?php
// api/get_stats.php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$stats = [];

if ($role === 'admin') {
    // Admin Stats
    $stats['total_users'] = $db->query("SELECT COUNT(*) FROM users WHERE role = 'seller'")->fetchColumn();
    $stats['total_deposits'] = $db->query("SELECT SUM(amount) FROM deposits WHERE status = 'approved'")->fetchColumn() ?: 0;
    $stats['total_orders'] = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $stats['pending_deposits'] = $db->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn();
    $stats['pending_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $stats['open_tickets'] = $db->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn();
} else {
    // Seller Stats
    $stats['balance'] = $db->query("SELECT balance FROM users WHERE id = $user_id")->fetchColumn() ?: 0;
    $stats['total_deposits'] = $db->query("SELECT SUM(amount) FROM deposits WHERE user_id = $user_id AND status = 'approved'")->fetchColumn() ?: 0;
    $stats['total_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE seller_id = $user_id")->fetchColumn();
    $stats['today_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE seller_id = $user_id AND DATE(created_at) = CURDATE()")->fetchColumn();
    $stats['pending_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE seller_id = $user_id AND status = 'pending'")->fetchColumn();
}

// Format currency for JS
foreach ($stats as $key => $value) {
    if (strpos($key, 'balance') !== false || strpos($key, 'deposits') !== false) {
        $stats[$key . '_formatted'] = format_currency($value);
    }
}

echo json_encode([
    'status' => 'success',
    'stats' => $stats
]);
