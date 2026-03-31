<?php
// admin/notifications.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $user_id = $_POST['user_id']; // 'all' or specific ID
        $title = sanitize($_POST['title']);
        $message = sanitize($_POST['message']);
        $type = sanitize($_POST['type']);
        
        if ($user_id === 'all') {
            $stmt = $db->query("SELECT id FROM users WHERE role = 'seller'");
            $users = $stmt->fetchAll();
            foreach ($users as $user) {
                create_notification($db, $user['id'], $title, $message, $type);
            }
            $success = 'Notification sent to all sellers!';
        } else {
            if (create_notification($db, (int)$user_id, $title, $message, $type)) {
                $success = 'Notification sent successfully!';
            } else {
                $error = 'Failed to send notification.';
            }
        }
        
        if ($success) {
            log_activity($db, $_SESSION['user_id'], 'notification_sent', "Sent manual notification: $title");
        }
    }
}

// Fetch Sellers for dropdown
$stmt = $db->query("SELECT id, full_name, email FROM users WHERE role = 'seller' ORDER BY full_name ASC");
$sellers = $stmt->fetchAll();

// Fetch Recent Notifications sent by admin
$stmt = $db->query("SELECT n.*, u.full_name as seller_name FROM notifications n JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC LIMIT 50");
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Notifications - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            min-height: 100vh;
            color: white;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/admin_navbar.php'; ?>
            
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Send Notifications</h2>
                        <p class="text-secondary mb-0">Send manual notifications to individual sellers or all sellers.</p>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-lg-4 mb-4">
                        <div class="glass-card">
                            <h5 class="fw-bold mb-4">New Notification</h5>
                            <form action="notifications.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <div class="mb-3">
                                    <label class="form-label text-secondary">Recipient</label>
                                    <select name="user_id" class="form-select bg-transparent border-secondary text-white" required>
                                        <option value="all" class="bg-dark">All Sellers</option>
                                        <?php foreach ($sellers as $seller): ?>
                                            <option value="<?php echo $seller['id']; ?>" class="bg-dark"><?php echo $seller['full_name']; ?> (<?php echo $seller['email']; ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-secondary">Title</label>
                                    <input type="text" name="title" class="form-control bg-transparent border-secondary text-white" required placeholder="Notification Title">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-secondary">Message</label>
                                    <textarea name="message" class="form-control bg-transparent border-secondary text-white" rows="4" required placeholder="Notification Message"></textarea>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label text-secondary">Type</label>
                                    <select name="type" class="form-select bg-transparent border-secondary text-white">
                                        <option value="info" class="bg-dark">Info</option>
                                        <option value="warning" class="bg-dark">Warning</option>
                                        <option value="danger" class="bg-dark">Danger</option>
                                        <option value="success" class="bg-dark">Success</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary neon-btn w-100 py-3">Send Notification</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <div class="glass-card">
                            <h5 class="fw-bold mb-4">Recent Notifications</h5>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="border-secondary px-4 py-3">Recipient</th>
                                            <th class="border-secondary px-4 py-3">Title</th>
                                            <th class="border-secondary px-4 py-3">Status</th>
                                            <th class="border-secondary px-4 py-3">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($notifications): ?>
                                            <?php foreach ($notifications as $notif): ?>
                                                <tr>
                                                    <td class="px-4 py-3"><?php echo $notif['seller_name']; ?></td>
                                                    <td class="px-4 py-3 fw-bold"><?php echo $notif['title']; ?></td>
                                                    <td class="px-4 py-3">
                                                        <span class="badge <?php echo $notif['is_read'] ? 'bg-success' : 'bg-warning'; ?> bg-opacity-20 text-<?php echo $notif['is_read'] ? 'success' : 'warning'; ?>">
                                                            <?php echo $notif['is_read'] ? 'Read' : 'Unread'; ?>
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-secondary small"><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-5 text-secondary">
                                                    No notifications found
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
