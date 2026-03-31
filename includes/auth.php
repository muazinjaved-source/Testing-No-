<?php
// includes/auth.php

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is seller
 */
function is_seller() {
    return is_logged_in() && $_SESSION['role'] === 'seller';
}

/**
 * Check if user is admin
 */
function is_admin() {
    return is_logged_in() && $_SESSION['role'] === 'admin';
}

/**
 * Require login
 */
function require_login() {
    if (!is_logged_in()) {
        redirect(SITE_URL . '/login.php');
    }
}

/**
 * Require seller role
 */
function require_seller() {
    require_login();
    if (!is_seller()) {
        redirect(SITE_URL . '/login.php');
    }
}

/**
 * Require admin role
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        redirect(SITE_URL . '/admin/index.php');
    }
}

/**
 * Brute force protection: Check login attempts
 */
function check_login_attempts($db, $email) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $db->prepare("SELECT COUNT(*) FROM login_attempts WHERE (email = ? OR ip_address = ?) AND attempt_time > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt->execute([$email, $ip]);
    return $stmt->fetchColumn();
}

/**
 * Log login attempt
 */
function log_login_attempt($db, $email) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $db->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)");
    $stmt->execute([$email, $ip]);
}

/**
 * Clear login attempts
 */
function clear_login_attempts($db, $email) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $db->prepare("DELETE FROM login_attempts WHERE email = ? OR ip_address = ?");
    $stmt->execute([$email, $ip]);
}

/**
 * Logout
 */
function logout() {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    redirect(SITE_URL . '/login.php');
}
?>
