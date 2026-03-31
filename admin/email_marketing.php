<?php
// admin/email_marketing.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        $subject = sanitize($_POST['subject']);
        $message = $_POST['message']; // Allow HTML content
        
        // Fetch all sellers
        $stmt = $db->query("SELECT id, full_name, email FROM users WHERE role = 'seller' AND status = 'active'");
        $sellers = $stmt->fetchAll();
        
        if ($sellers) {
            $sent_count = 0;
            foreach ($sellers as $seller) {
                // In a real app, you'd use PHPMailer here
                // For now, we'll just log it
                $stmt = $db->prepare("INSERT INTO email_logs (user_id, subject, message, status) VALUES (?, ?, ?, 'sent')");
                if ($stmt->execute([$seller['id'], $subject, $message])) {
                    $sent_count++;
                }
            }
            $success = "Email sent to $sent_count active sellers!";
            log_activity($db, $_SESSION['user_id'], 'bulk_email_sent', "Sent bulk email: $subject");
        } else {
            $error = 'No active sellers found.';
        }
    }
}

// Fetch Email Logs
$stmt = $db->query("SELECT el.*, u.full_name as seller_name FROM email_logs el JOIN users u ON el.user_id = u.id ORDER BY el.created_at DESC LIMIT 50");
$email_logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Marketing - <?php echo SITE_NAME; ?></title>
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
                        <h2 class="fw-bold mb-1">Email Marketing</h2>
                        <p class="text-secondary mb-0">Send bulk emails to all active sellers on the platform.</p>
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
                    <div class="col-lg-5 mb-4">
                        <div class="glass-card">
                            <h5 class="fw-bold mb-4">Compose Bulk Email</h5>
                            <form action="email_marketing.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                <div class="mb-3">
                                    <label class="form-label text-secondary">Subject</label>
                                    <input type="text" name="subject" class="form-control bg-transparent border-secondary text-white" required placeholder="Email Subject">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label text-secondary">Message (HTML allowed)</label>
                                    <textarea name="message" class="form-control bg-transparent border-secondary text-white" rows="10" required placeholder="Type your email content here..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary neon-btn w-100 py-3">Send Bulk Email</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-lg-7">
                        <div class="glass-card">
                            <h5 class="fw-bold mb-4">Recent Email Logs</h5>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="border-secondary px-4 py-3">Recipient</th>
                                            <th class="border-secondary px-4 py-3">Subject</th>
                                            <th class="border-secondary px-4 py-3">Status</th>
                                            <th class="border-secondary px-4 py-3">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($email_logs): ?>
                                            <?php foreach ($email_logs as $log): ?>
                                                <tr>
                                                    <td class="px-4 py-3"><?php echo $log['seller_name']; ?></td>
                                                    <td class="px-4 py-3 fw-bold"><?php echo $log['subject']; ?></td>
                                                    <td class="px-4 py-3">
                                                        <span class="badge bg-success bg-opacity-20 text-success">
                                                            <?php echo ucfirst($log['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-secondary small"><?php echo date('M d, H:i', strtotime($log['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-5 text-secondary">
                                                    No email logs found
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
