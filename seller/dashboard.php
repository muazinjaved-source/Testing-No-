<?php
// seller/dashboard.php
require_once '../config/config.php';
require_seller();

$user_id = $_SESSION['user_id'];

// Fetch Stats
$stmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_balance = $stmt->fetchColumn();

// Today's Deposits
$stmt = $db->prepare("SELECT SUM(amount) FROM deposits WHERE seller_id = ? AND status = 'approved' AND DATE(created_at) = CURDATE()");
$stmt->execute([$user_id]);
$today_deposits = $stmt->fetchColumn() ?: 0;

// Total Deposits
$stmt = $db->prepare("SELECT SUM(amount) FROM deposits WHERE seller_id = ? AND status = 'approved'");
$stmt->execute([$user_id]);
$total_deposits = $stmt->fetchColumn() ?: 0;

// Total Orders
$stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ?");
$stmt->execute([$user_id]);
$total_orders = $stmt->fetchColumn();

// Today's Orders
$stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE seller_id = ? AND DATE(created_at) = CURDATE()");
$stmt->execute([$user_id]);
$today_orders = $stmt->fetchColumn();

// Recent Orders
$stmt = $db->prepare("SELECT o.*, p.title as product_name FROM orders o JOIN products p ON o.product_id = p.id WHERE o.seller_id = ? ORDER BY o.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_orders = $stmt->fetchAll();

// Recent Deposits
$stmt = $db->prepare("SELECT * FROM deposits WHERE seller_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_deposits = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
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
        <?php include '../includes/seller_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/seller_navbar.php'; ?>
            
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Welcome back, <?php echo $_SESSION['full_name']; ?>!</h2>
                        <p class="text-secondary mb-0">Here's what's happening with your store today.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="deposits.php" class="btn btn-primary neon-btn">
                            <i class="fas fa-plus me-2"></i> New Deposit
                        </a>
                        <a href="products.php" class="btn btn-outline-secondary text-white">
                            <i class="fas fa-shopping-cart me-2"></i> Place Order
                        </a>
                    </div>
                </div>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="glass-card p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-primary bg-opacity-20 text-primary rounded-circle p-3">
                                    <i class="fas fa-wallet fs-4"></i>
                                </div>
                                <span class="text-success small"><i class="fas fa-arrow-up me-1"></i> Today</span>
                            </div>
                            <h6 class="text-secondary mb-1">Today's Deposits</h6>
                            <h3 class="fw-bold mb-0"><?php echo format_currency($today_deposits); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="glass-card p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-cyan bg-opacity-20 text-cyan rounded-circle p-3">
                                    <i class="fas fa-coins fs-4"></i>
                                </div>
                                <span class="text-secondary small">Total</span>
                            </div>
                            <h6 class="text-secondary mb-1">Total Deposits</h6>
                            <h3 class="fw-bold mb-0"><?php echo format_currency($total_deposits); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="glass-card p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-accent bg-opacity-20 text-accent rounded-circle p-3">
                                    <i class="fas fa-shopping-bag fs-4"></i>
                                </div>
                                <span class="text-secondary small">Total</span>
                            </div>
                            <h6 class="text-secondary mb-1">Total Orders</h6>
                            <h3 class="fw-bold mb-0"><?php echo $total_orders; ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="glass-card p-4 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="bg-warning bg-opacity-20 text-warning rounded-circle p-3">
                                    <i class="fas fa-clock fs-4"></i>
                                </div>
                                <span class="text-warning small"><i class="fas fa-arrow-up me-1"></i> Today</span>
                            </div>
                            <h6 class="text-secondary mb-1">Today's Orders</h6>
                            <h3 class="fw-bold mb-0"><?php echo $today_orders; ?></h3>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Recent Orders -->
                    <div class="col-lg-8 mb-4">
                        <div class="glass-card h-100">
                            <div class="p-4 border-bottom border-secondary d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold mb-0">Recent Orders</h5>
                                <a href="orders.php" class="text-primary text-decoration-none small">View All</a>
                            </div>
                            <div class="p-0">
                                <div class="table-responsive">
                                    <table class="table table-dark table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th class="border-secondary px-4 py-3">Order ID</th>
                                                <th class="border-secondary px-4 py-3">Product</th>
                                                <th class="border-secondary px-4 py-3">Price</th>
                                                <th class="border-secondary px-4 py-3">Status</th>
                                                <th class="border-secondary px-4 py-3">Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($recent_orders): ?>
                                                <?php foreach ($recent_orders as $order): ?>
                                                    <tr>
                                                        <td class="px-4 py-3 fw-bold text-primary">#<?php echo $order['order_number']; ?></td>
                                                        <td class="px-4 py-3"><?php echo $order['product_name']; ?></td>
                                                        <td class="px-4 py-3"><?php echo format_currency($order['price']); ?></td>
                                                        <td class="px-4 py-3">
                                                            <?php
                                                            $status_class = [
                                                                'pending' => 'bg-warning',
                                                                'shipped' => 'bg-info',
                                                                'completed' => 'bg-success',
                                                                'cancelled' => 'bg-danger'
                                                            ];
                                                            ?>
                                                            <span class="badge <?php echo $status_class[$order['status']]; ?> bg-opacity-20 text-<?php echo str_replace('bg-', '', $status_class[$order['status']]); ?>">
                                                                <?php echo ucfirst($order['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td class="px-4 py-3 text-secondary small"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center py-5 text-secondary">
                                                        <i class="fas fa-shopping-cart fs-1 mb-3 d-block opacity-25"></i>
                                                        No orders found
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Deposits -->
                    <div class="col-lg-4 mb-4">
                        <div class="glass-card h-100">
                            <div class="p-4 border-bottom border-secondary d-flex justify-content-between align-items-center">
                                <h5 class="fw-bold mb-0">Recent Deposits</h5>
                                <a href="deposits.php" class="text-primary text-decoration-none small">View All</a>
                            </div>
                            <div class="p-4">
                                <div class="deposit-list">
                                    <?php if ($recent_deposits): ?>
                                        <?php foreach ($recent_deposits as $deposit): ?>
                                            <div class="d-flex align-items-center mb-4">
                                                <div class="bg-secondary bg-opacity-20 text-white rounded-circle p-3 me-3">
                                                    <i class="fas fa-university"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <h6 class="fw-bold mb-0"><?php echo format_currency($deposit['amount']); ?></h6>
                                                        <span class="text-secondary small"><?php echo date('M d', strtotime($deposit['created_at'])); ?></span>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="text-secondary small"><?php echo $deposit['payment_method']; ?></span>
                                                        <?php
                                                        $status_class = [
                                                            'pending' => 'text-warning',
                                                            'approved' => 'text-success',
                                                            'rejected' => 'text-danger'
                                                        ];
                                                        ?>
                                                        <span class="<?php echo $status_class[$deposit['status']]; ?> small fw-bold"><?php echo ucfirst($deposit['status']); ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center py-5 text-secondary">
                                            <i class="fas fa-wallet fs-1 mb-3 d-block opacity-25"></i>
                                            No deposits found
                                        </div>
                                    <?php endif; ?>
                                </div>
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
