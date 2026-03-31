<?php
// seller/orders.php
require_once '../config/config.php';
require_seller();

$error = '';
$success = '';

// Fetch Order History
$stmt = $db->prepare("SELECT o.*, p.title as product_name FROM orders o JOIN products p ON o.product_id = p.id WHERE o.seller_id = ? ORDER BY o.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History - <?php echo $settings['site_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #0f172a; color: white; }
        .glass-card { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/seller_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/seller_navbar.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="mb-4">
                    <h2 class="fw-bold">Order History</h2>
                    <p class="text-secondary">Track all your dropshipping orders and their statuses.</p>
                </div>

                <div class="glass-card p-4">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th class="border-secondary">Order ID</th>
                                    <th class="border-secondary">Product</th>
                                    <th class="border-secondary">Customer</th>
                                    <th class="border-secondary">Price</th>
                                    <th class="border-secondary">Status</th>
                                    <th class="border-secondary">Tracking</th>
                                    <th class="border-secondary">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($orders): foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo $order['product_name']; ?></td>
                                        <td>
                                            <div class="small">
                                                <strong><?php echo $order['customer_name']; ?></strong><br>
                                                <?php echo $order['customer_phone']; ?>
                                            </div>
                                        </td>
                                        <td><?php echo format_currency($order['price']); ?></td>
                                        <td>
                                            <?php
                                            $status_class = [
                                                'pending' => 'warning',
                                                'processing' => 'info',
                                                'shipped' => 'primary',
                                                'delivered' => 'success',
                                                'cancelled' => 'danger'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $status_class[$order['status']]; ?> bg-opacity-10 text-<?php echo $status_class[$order['status']]; ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><code class="text-info"><?php echo $order['tracking_number'] ?: 'N/A'; ?></code></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-3 text-secondary">No orders found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
