<?php
// config/config.php
session_start();

// Database connection
require_once 'database.php';
$db = Database::connect();

// Site Settings
$stmt = $db->query("SELECT setting_key, setting_value FROM settings");
$settings = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Helper Functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: /seller/dashboard.php');
        exit;
    }
}

function require_seller() {
    require_login();
    if ($_SESSION['role'] !== 'seller') {
        header('Location: /admin/dashboard.php');
        exit;
    }
}

function format_currency($amount) {
    global $settings;
    return $settings['currency_symbol'] . number_get_formatted($amount);
}

function number_get_formatted($number) {
    return number_format((float)$number, 2, '.', ',');
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function create_notification($db, $user_id, $title, $message, $type = 'info') {
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$user_id, $title, $message, $type]);
}

function log_activity($db, $user_id, $action, $details = null) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $db->prepare("INSERT INTO logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$user_id, $action, $details, $ip]);
}

function get_unread_notifications_count($db, $user_id) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function get_time_ago($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    $minutes      = round($seconds / 60);           // value 60 is seconds
    $hours           = round($seconds / 3600);           //value 3600 is 60 minutes * 60 sec
    $days          = round($seconds / 86400);          //86400 = 24 * 60 * 60;
    $weeks          = round($seconds / 604800);          // 7*24*60*60;
    $months          = round($seconds / 2629440);     //((365+365+365+365+366)/5/12)*24*60*60
    $years          = round($seconds / 31553280);     //(365+365+365+365+366)/5 * 24 * 60 * 60
    if($seconds <= 60) {
        return "Just Now";
    } else if($minutes <=60) {
        if($minutes==1) {
            return "one minute ago";
        } else {
            return "$minutes minutes ago";
        }
    } else if($hours <=24) {
        if($hours==1) {
            return "an hour ago";
        } else {
            return "$hours hrs ago";
        }
    } else if($days <= 7) {
        if($days==1) {
            return "yesterday";
        } else {
            return "$days days ago";
        }
    } else if($weeks <= 4.3) {
        if($weeks==1) {
            return "a week ago";
        } else {
            return "$weeks weeks ago";
        }
    } else if($months <=12) {
        if($months==1) {
            return "a month ago";
        } else {
            return "$months months ago";
        }
    } else {
        if($years==1) {
            return "one year ago";
        } else {
            return "$years years ago";
        }
    }
}
?>
