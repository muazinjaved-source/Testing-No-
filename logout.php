<?php
// logout.php
require_once 'config/config.php';

if (is_logged_in()) {
    log_activity($db, $_SESSION['user_id'], 'Logout', 'User logged out');
}

session_destroy();
header('Location: login.php');
exit;
?>
