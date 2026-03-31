<?php
// admin/tickets.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

// Handle Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $message = sanitize($_POST['message']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        $stmt = $db->prepare("INSERT INTO ticket_replies (ticket_id, user_id, message) VALUES (?, ?, ?)");
        if ($stmt->execute([$ticket_id, $_SESSION['user_id'], $message])) {
            // Update Ticket Status
            $stmt = $db->prepare("UPDATE tickets SET status = 'answered' WHERE id = ?");
            $stmt->execute([$ticket_id]);
            
            // Notify User
            $stmt = $db->prepare("SELECT user_id, subject FROM tickets WHERE id = ?");
            $stmt->execute([$ticket_id]);
            $ticket = $stmt->fetch();
            
            create_notification($db, $ticket['user_id'], 'Ticket Answered', "Admin replied to your ticket: '{$ticket['subject']}'", 'info');
            
            $success = 'Reply sent successfully!';
            log_activity($db, $_SESSION['user_id'], 'Reply Ticket', "Replied to ticket #$ticket_id");
        } else {
            $error = 'Failed to send reply.';
        }
    }
}

// Handle Close
if (isset($_GET['close'])) {
    $id = (int)$_GET['close'];
    $stmt = $db->prepare("UPDATE tickets SET status = 'closed' WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success = 'Ticket closed successfully!';
        log_activity($db, $_SESSION['user_id'], 'Close Ticket', "Closed ticket #$id");
    }
}

// Fetch Tickets
$stmt = $db->query("SELECT t.*, u.full_name as seller_name FROM tickets t JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC");
$tickets = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Tickets - <?php echo $settings['site_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #0f172a; color: white; }
        .glass-card { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; }
        .form-control { background: #0f172a; border: 1px solid #334155; color: white; }
        .form-control:focus { background: #0f172a; color: white; border-color: #4f46e5; box-shadow: none; }
        .reply-box { max-height: 400px; overflow-y: auto; background: #0f172a; border-radius: 0.5rem; padding: 1rem; }
        .reply-item { margin-bottom: 1rem; padding: 0.75rem; border-radius: 0.5rem; }
        .reply-admin { background: #4f46e520; border-left: 3px solid #4f46e5; }
        .reply-seller { background: #33415540; border-left: 3px solid #334155; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/admin_navbar.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="mb-4">
                    <h2 class="fw-bold">Support Tickets</h2>
                    <p class="text-secondary">Manage and respond to seller inquiries.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="glass-card p-4">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th class="border-secondary">ID</th>
                                    <th class="border-secondary">Seller</th>
                                    <th class="border-secondary">Subject</th>
                                    <th class="border-secondary">Priority</th>
                                    <th class="border-secondary">Status</th>
                                    <th class="border-secondary">Date</th>
                                    <th class="border-secondary">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tickets as $ticket): ?>
                                    <tr>
                                        <td>#<?php echo $ticket['id']; ?></td>
                                        <td><?php echo $ticket['seller_name']; ?></td>
                                        <td><?php echo $ticket['subject']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $ticket['priority'] === 'high' ? 'danger' : ($ticket['priority'] === 'medium' ? 'warning' : 'info'); ?> bg-opacity-10 text-<?php echo $ticket['priority'] === 'high' ? 'danger' : ($ticket['priority'] === 'medium' ? 'warning' : 'info'); ?>">
                                                <?php echo ucfirst($ticket['priority']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $ticket['status'] === 'open' ? 'danger' : ($ticket['status'] === 'answered' ? 'info' : 'secondary'); ?> bg-opacity-10 text-<?php echo $ticket['status'] === 'open' ? 'danger' : ($ticket['status'] === 'answered' ? 'info' : 'secondary'); ?>">
                                                <?php echo ucfirst($ticket['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-info me-1" onclick='viewTicket(<?php echo $ticket['id']; ?>, "<?php echo addslashes($ticket['subject']); ?>")'>
                                                <i class="fas fa-reply"></i>
                                            </button>
                                            <?php if ($ticket['status'] !== 'closed'): ?>
                                                <a href="?close=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-secondary" onclick="return confirm('Close this ticket?')">
                                                    <i class="fas fa-times"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View/Reply Ticket Modal -->
    <div class="modal fade" id="ticketModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-slate-900 text-white border-secondary">
                <form method="POST">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold" id="ticketSubject">Ticket Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="send_reply" value="1">
                        <input type="hidden" name="ticket_id" id="ticketId">
                        
                        <div class="reply-box mb-4" id="repliesContainer">
                            <!-- Replies will be loaded here via AJAX -->
                            <div class="text-center py-5">
                                <div class="spinner-border text-primary" role="status"></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-secondary">Your Reply</label>
                            <textarea name="message" class="form-control" rows="4" placeholder="Type your response here..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary px-4">Send Reply</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewTicket(id, subject) {
            document.getElementById('ticketId').value = id;
            document.getElementById('ticketSubject').innerText = 'Ticket: ' + subject;
            document.getElementById('repliesContainer').innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            
            new bootstrap.Modal(document.getElementById('ticketModal')).show();
            
            // Fetch replies via AJAX
            fetch('../api/get_ticket_replies.php?ticket_id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        let html = '';
                        data.replies.forEach(reply => {
                            const isAdmin = reply.user_role === 'admin';
                            html += `
                                <div class="reply-item ${isAdmin ? 'reply-admin' : 'reply-seller'}">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="fw-bold small ${isAdmin ? 'text-primary' : 'text-info'}">${reply.user_name} (${reply.user_role})</span>
                                        <span class="text-secondary smaller">${reply.time_ago}</span>
                                    </div>
                                    <p class="mb-0 small">${reply.message}</p>
                                </div>
                            `;
                        });
                        document.getElementById('repliesContainer').innerHTML = html;
                        // Scroll to bottom
                        const container = document.getElementById('repliesContainer');
                        container.scrollTop = container.scrollHeight;
                    } else {
                        document.getElementById('repliesContainer').innerHTML = '<p class="text-center text-danger py-3">' + data.message + '</p>';
                    }
                });
        }
    </script>
</body>
</html>
