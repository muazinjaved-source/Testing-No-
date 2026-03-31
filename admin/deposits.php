<?php
// admin/deposits.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

// Handle Deposit Approval/Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_deposit'])) {
    $deposit_id = (int)$_POST['deposit_id'];
    $status = sanitize($_POST['status']);
    $admin_note = sanitize($_POST['admin_note']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        // Fetch deposit details
        $stmt = $db->prepare("SELECT * FROM deposits WHERE id = ?");
        $stmt->execute([$deposit_id]);
        $deposit = $stmt->fetch();

        if ($deposit && $deposit['status'] === 'pending') {
            if ($status === 'approved') {
                // Update User Balance
                $stmt = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $stmt->execute([$deposit['amount'], $deposit['user_id']]);
                
                // Update Deposit Status
                $stmt = $db->prepare("UPDATE deposits SET status = 'approved', admin_note = ? WHERE id = ?");
                $stmt->execute([$admin_note, $deposit_id]);
                
                // Notify User
                create_notification($db, $deposit['user_id'], 'Deposit Approved', "Your deposit of " . format_currency($deposit['amount']) . " has been approved.", 'success');
                
                $success = 'Deposit approved and balance updated!';
                log_activity($db, $_SESSION['user_id'], 'Approve Deposit', "Approved deposit #$deposit_id for user ID: {$deposit['user_id']}");
            } elseif ($status === 'rejected') {
                // Update Deposit Status
                $stmt = $db->prepare("UPDATE deposits SET status = 'rejected', admin_note = ? WHERE id = ?");
                $stmt->execute([$admin_note, $deposit_id]);
                
                // Notify User
                create_notification($db, $deposit['user_id'], 'Deposit Rejected', "Your deposit of " . format_currency($deposit['amount']) . " has been rejected. Reason: $admin_note", 'danger');
                
                $success = 'Deposit rejected successfully.';
                log_activity($db, $_SESSION['user_id'], 'Reject Deposit', "Rejected deposit #$deposit_id for user ID: {$deposit['user_id']}");
            }
        } else {
            $error = 'Deposit not found or already processed.';
        }
    }
}

// Fetch Deposits
$stmt = $db->query("SELECT d.*, u.full_name as seller_name FROM deposits d JOIN users u ON d.user_id = u.id ORDER BY d.created_at DESC");
$deposits = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Management - <?php echo $settings['site_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #0f172a; color: white; }
        .glass-card { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; }
        .form-control, .form-select { background: #0f172a; border: 1px solid #334155; color: white; }
        .form-control:focus, .form-select:focus { background: #0f172a; color: white; border-color: #4f46e5; box-shadow: none; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/admin_navbar.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="mb-4">
                    <h2 class="fw-bold">Deposit Management</h2>
                    <p class="text-secondary">Review and approve seller balance top-ups.</p>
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
                                    <th class="border-secondary">Amount</th>
                                    <th class="border-secondary">Method</th>
                                    <th class="border-secondary">Transaction ID</th>
                                    <th class="border-secondary">Status</th>
                                    <th class="border-secondary">Date</th>
                                    <th class="border-secondary">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($deposits as $deposit): ?>
                                    <tr>
                                        <td>#<?php echo $deposit['id']; ?></td>
                                        <td><?php echo $deposit['seller_name']; ?></td>
                                        <td class="text-success fw-bold"><?php echo format_currency($deposit['amount']); ?></td>
                                        <td><?php echo ucfirst($deposit['method']); ?></td>
                                        <td><code class="text-info"><?php echo $deposit['transaction_id'] ?: 'N/A'; ?></code></td>
                                        <td>
                                            <?php
                                            $status_class = [
                                                'pending' => 'warning',
                                                'approved' => 'success',
                                                'rejected' => 'danger'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $status_class[$deposit['status']]; ?> bg-opacity-10 text-<?php echo $status_class[$deposit['status']]; ?>">
                                                <?php echo ucfirst($deposit['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($deposit['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-info" onclick='reviewDeposit(<?php echo json_encode($deposit); ?>)'>
                                                <i class="fas fa-eye"></i>
                                            </button>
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

    <!-- Review Deposit Modal -->
    <div class="modal fade" id="reviewDepositModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-slate-900 text-white border-secondary">
                <form method="POST">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold">Review Deposit Request</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="update_deposit" value="1">
                        <input type="hidden" name="deposit_id" id="depositId">
                        
                        <div class="mb-4 text-center" id="screenshotContainer">
                            <p class="small text-secondary mb-2">Payment Screenshot:</p>
                            <img id="depositScreenshot" src="" class="img-fluid rounded border border-secondary" style="max-height: 300px;">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small text-secondary">Action</label>
                                <select name="status" id="depositStatus" class="form-select">
                                    <option value="approved">Approve</option>
                                    <option value="rejected">Reject</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-secondary">Amount</label>
                                <input type="text" id="depositAmount" class="form-control" readonly>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Admin Note / Reason</label>
                            <textarea name="admin_note" class="form-control" rows="3" placeholder="Enter reason for rejection or approval note"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Process Deposit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function reviewDeposit(deposit) {
            document.getElementById('depositId').value = deposit.id;
            document.getElementById('depositAmount').value = deposit.amount;
            
            if (deposit.screenshot) {
                document.getElementById('screenshotContainer').style.display = 'block';
                document.getElementById('depositScreenshot').src = '../uploads/deposits/' + deposit.screenshot;
            } else {
                document.getElementById('screenshotContainer').style.display = 'none';
            }
            
            new bootstrap.Modal(document.getElementById('reviewDepositModal')).show();
        }
    </script>
</body>
</html>
