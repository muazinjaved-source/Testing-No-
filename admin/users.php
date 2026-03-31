<?php
// admin/users.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

// Handle Status Update
if (isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $status = sanitize($_GET['status']);
    
    if ($id !== $_SESSION['user_id']) {
        $stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $id])) {
            $success = 'User status updated successfully!';
            log_activity($db, $_SESSION['user_id'], 'Update User Status', "Updated user ID: $id to $status");
        }
    }
}

// Handle Balance Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_balance'])) {
    $user_id = (int)$_POST['user_id'];
    $amount = (float)$_POST['amount'];
    $type = $_POST['type']; // add or subtract
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        $operator = ($type === 'add') ? '+' : '-';
        $stmt = $db->prepare("UPDATE users SET balance = balance $operator ? WHERE id = ?");
        if ($stmt->execute([$amount, $user_id])) {
            $success = 'User balance updated successfully!';
            log_activity($db, $_SESSION['user_id'], 'Update User Balance', "Updated balance for user ID: $user_id ($type $amount)");
            create_notification($db, $user_id, 'Balance Updated', "Your account balance has been updated by an administrator.", 'info');
        } else {
            $error = 'Failed to update balance.';
        }
    }
}

// Fetch Users
$stmt = $db->query("SELECT * FROM users WHERE role = 'seller' ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Management - <?php echo $settings['site_name']; ?></title>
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
                    <h2 class="fw-bold">Seller Management</h2>
                    <p class="text-secondary">Manage seller accounts, statuses, and balances.</p>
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
                                    <th class="border-secondary">Full Name</th>
                                    <th class="border-secondary">Email</th>
                                    <th class="border-secondary">Balance</th>
                                    <th class="border-secondary">Status</th>
                                    <th class="border-secondary">Joined</th>
                                    <th class="border-secondary">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>#<?php echo $user['id']; ?></td>
                                        <td><?php echo $user['full_name']; ?></td>
                                        <td><?php echo $user['email']; ?></td>
                                        <td class="text-success fw-bold"><?php echo format_currency($user['balance']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?> bg-opacity-10 text-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-success me-1" onclick='updateBalance(<?php echo $user['id']; ?>, "<?php echo $user['full_name']; ?>")'>
                                                <i class="fas fa-wallet"></i>
                                            </button>
                                            <?php if ($user['status'] === 'active'): ?>
                                                <a href="?status=suspended&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Suspend this user?')">
                                                    <i class="fas fa-user-slash"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="?status=active&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Activate this user?')">
                                                    <i class="fas fa-user-check"></i>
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

    <!-- Balance Update Modal -->
    <div class="modal fade" id="balanceModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-slate-900 text-white border-secondary">
                <form method="POST">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold">Update Seller Balance</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="update_balance" value="1">
                        <input type="hidden" name="user_id" id="userId">
                        
                        <p class="mb-4 small text-secondary">Updating balance for: <span class="text-white fw-bold" id="userName"></span></p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small text-secondary">Action Type</label>
                                <select name="type" class="form-select">
                                    <option value="add">Add Balance</option>
                                    <option value="subtract">Subtract Balance</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small text-secondary">Amount (<?php echo $settings['currency']; ?>)</label>
                                <input type="number" step="0.01" name="amount" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Update Balance</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateBalance(id, name) {
            document.getElementById('userId').value = id;
            document.getElementById('userName').innerText = name;
            new bootstrap.Modal(document.getElementById('balanceModal')).show();
        }
    </script>
</body>
</html>
