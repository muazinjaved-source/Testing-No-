<?php
// includes/functions.php

/**
 * Sanitize input to prevent XSS
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a specific page
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Format currency
 */
function format_currency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

/**
 * Log activity
 */
function log_activity($db, $user_id, $action, $details = null) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $db->prepare("INSERT INTO logs (user_id, action, ip_address, details) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $action, $ip, $details]);
}

/**
 * Create notification
 */
function create_notification($db, $user_id, $title, $message, $type = 'info') {
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $title, $message, $type]);
}

/**
 * Get unread notifications count
 */
function get_unread_notifications_count($db, $user_id) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

/**
 * File upload validation and handling
 */
function upload_file($file, $target_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'webp', 'pdf'], $max_size = 5242880) { // 5MB limit
    $file_name = basename($file['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // Check if file type is allowed
    if (!in_array($file_ext, $allowed_types)) {
        return ['status' => false, 'message' => 'Invalid file type. Allowed types: ' . implode(', ', $allowed_types)];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        return ['status' => false, 'message' => 'File size exceeds the limit of 5MB.'];
    }
    
    // Check MIME type for extra security
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_mimes = [
        'image/jpeg', 'image/png', 'image/webp', 'application/pdf'
    ];
    
    if (!in_array($mime_type, $allowed_mimes)) {
        return ['status' => false, 'message' => 'Invalid file content.'];
    }
    
    // Generate unique file name
    $new_file_name = uniqid() . '.' . $file_ext;
    $target_path = $target_dir . '/' . $new_file_name;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['status' => true, 'file_name' => $new_file_name];
    } else {
        return ['status' => false, 'message' => 'Failed to upload file.'];
    }
}

/**
 * Get current theme
 */
function get_current_theme() {
    return APP_SETTINGS['current_theme'] ?? 'neon';
}

/**
 * Get site setting
 */
function get_setting($key, $default = '') {
    return APP_SETTINGS[$key] ?? $default;
}
?>
