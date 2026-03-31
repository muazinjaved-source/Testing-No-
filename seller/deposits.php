<?php
// seller/deposits.php
require_once '../config/config.php';
require_seller();

$error = '';
$success = '';

// Handle Deposit Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_deposit'])) {
    $amount = (float)$_POST['amount'];
    $method = sanitize($_POST['method']);
    $transaction_id = sanitize($_POST['transaction_id']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } elseif ($amount < $settings['min_deposit']) {
        $error = 'Minimum deposit amount is ' . format_currency($settings['min_deposit']);
    } else {
        // Handle Screenshot Upload
        $screenshot_name = '';
        if (isset($_FILES['screenshot']) && $_FILES['screenshot']['error'] === 0) {
            $target_dir = "../uploads/deposits/";
            $file_ext = strtolower(pathinfo($_FILES["screenshot"]["name"], PATHINFO_EXTENSION));
            $new_name = uniqid() . "." . $file_ext;
            $target_file = $target_dir . $new_name;

            if (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $target_file)) {
                $screenshot_name = $new_name;
            }
        }

        $stmt = $db->prepare("INSERT INTO deposits (user_id, amount, method, transaction_id, screenshot, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        if ($stmt->execute([$_SESSION['user_id'], $amount, $method, $transaction_id, $screenshot_name])) {
            $success = 'Deposit request submitted! We will verify it shortly.';
            log_activity($db, $_SESSION['user_id'], 'Submit Deposit', "Submitted deposit request of " . format_currency($amount));
        } else {
            $error = 'Failed to submit deposit request.';
        }
    }
}

// Fetch Deposit History
$stmt = $db->prepare("SELECT * FROM deposits WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$deposits = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Deposits - <?php echo $settings['site_name']; ?></title>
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
        <?php include '../includes/seller_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/seller_navbar.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="mb-4">
                    <h2 class="fw-bold">Manage Deposits</h2>
                    <p class="text-secondary">Top up your account balance to place orders.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="glass-card p-4">
                            <h5 class="fw-bold mb-4">Submit Deposit Request</h5>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="submit_deposit" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label small text-secondary">Deposit Amount (<?php echo $settings['currency']; ?>)</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" placeholder="Min. <?php echo $settings['min_deposit']; ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small text-secondary">Payment Method</label>
                                    <select name="method" class="form-select" required>
                                        <option value="bank">Bank Transfer</option>
                                        <option value="jazzcash">JazzCash</option>
                                        <option value="easypaisa">EasyPaisa</option>
                                        <option value="crypto">Cryptocurrency</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small text-secondary">Transaction ID</label>
                                    <input type="text" name="transaction_id" class="form-control" placeholder="Enter transaction reference" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label small text-secondary">Payment Screenshot</label>
                                    <input type="file" name="screenshot" class="form-control" accept="image/*" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-3">Submit Request</button>
                            </form>
                        </div>
                    </div>
                    <div class="col-lg-8">
                        <div class="glass-card p-4">
                            <h5 class="fw-bold mb-4">Deposit History</h5>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="border-secondary">Amount</th>
                                            <th class="border-secondary">Method</th>
                                            <th class="border-secondary">Status</th>
                                            <th class="border-secondary">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($deposits): foreach ($deposits as $deposit): ?>
                                            <tr>
                                                <td class="text-success fw-bold"><?php echo format_currency($deposit['amount']); ?></td>
                                                <td><?php echo ucfirst($deposit['method']); ?></td>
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
                                            </tr>
                                        <?php endforeach; else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-3 text-secondary">No deposit history found.</td>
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
