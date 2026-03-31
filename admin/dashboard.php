<?php
// admin/dashboard.php
require_once '../config/config.php';
require_admin();

// Fetch admin stats
$stats = [];
$stats['total_users'] = $db->query("SELECT COUNT(*) FROM users WHERE role = 'seller'")->fetchColumn();
$stats['total_deposits'] = $db->query("SELECT SUM(amount) FROM deposits WHERE status = 'approved'")->fetchColumn() ?: 0;
$stats['total_orders'] = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$stats['pending_deposits'] = $db->query("SELECT COUNT(*) FROM deposits WHERE status = 'pending'")->fetchColumn();
$stats['pending_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$stats['open_tickets'] = $db->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn();

// Fetch recent orders
$stmt = $db->query("SELECT o.*, p.title as product_name, u.full_name as seller_name FROM orders o JOIN products p ON o.product_id = p.id JOIN users u ON o.seller_id = u.id ORDER BY o.created_at DESC LIMIT 5");
$recent_orders = $stmt->fetchAll();

// Fetch recent deposits
$stmt = $db->query("SELECT d.*, u.full_name as seller_name FROM deposits d JOIN users u ON d.user_id = u.id ORDER BY d.created_at DESC LIMIT 5");
$recent_deposits = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo $settings['site_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: #0f172a;
            color: white;
        }
        .stat-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 1rem;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .icon-box {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/admin_navbar.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="mb-4">
                    <h2 class="fw-bold">Admin Dashboard</h2>
                    <p class="text-secondary">Welcome back, <?php echo $_SESSION['full_name']; ?>. Here's what's happening today.</p>
                </div>
                
                <div class="row g-4 mb-4">
                    <div class="col-md-4 col-lg-2">
                        <div class="stat-card p-3">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-users"></i>
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success">+12%</span>
                            </div>
                            <h3 class="fw-bold mb-1"><?php echo $stats['total_users']; ?></h3>
                            <p class="text-secondary small mb-0">Total Sellers</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <div class="stat-card p-3">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-success bg-opacity-10 text-success">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                            </div>
                            <h3 class="fw-bold mb-1"><?php echo format_currency($stats['total_deposits']); ?></h3>
                            <p class="text-secondary small mb-0">Total Revenue</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <div class="stat-card p-3">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-warning bg-opacity-10 text-warning">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                            </div>
                            <h3 class="fw-bold mb-1"><?php echo $stats['total_orders']; ?></h3>
                            <p class="text-secondary small mb-0">Total Orders</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <div class="stat-card p-3">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-danger bg-opacity-10 text-danger">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <h3 class="fw-bold mb-1"><?php echo $stats['pending_deposits']; ?></h3>
                            <p class="text-secondary small mb-0">Pending Deposits</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <div class="stat-card p-3">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-info bg-opacity-10 text-info">
                                    <i class="fas fa-box-open"></i>
                                </div>
                            </div>
                            <h3 class="fw-bold mb-1"><?php echo $stats['pending_orders']; ?></h3>
                            <p class="text-secondary small mb-0">Pending Orders</p>
                        </div>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <div class="stat-card p-3">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="icon-box bg-accent bg-opacity-10 text-accent">
                                    <i class="fas fa-headset"></i>
                                </div>
                            </div>
                            <h3 class="fw-bold mb-1"><?php echo $stats['open_tickets']; ?></h3>
                            <p class="text-secondary small mb-0">Open Tickets</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8 mb-4">
                        <div class="stat-card p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold mb-0">Recent Orders</h5>
                                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="border-secondary">Order ID</th>
                                            <th class="border-secondary">Seller</th>
                                            <th class="border-secondary">Product</th>
                                            <th class="border-secondary">Price</th>
                                            <th class="border-secondary">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['id']; ?></td>
                                                <td><?php echo $order['seller_name']; ?></td>
                                                <td><?php echo $order['product_name']; ?></td>
                                                <td><?php echo format_currency($order['price']); ?></td>
                                                <td>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary"><?php echo ucfirst($order['status']); ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-4">
                        <div class="stat-card p-4">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="fw-bold mb-0">Pending Deposits</h5>
                                <a href="deposits.php" class="btn btn-sm btn-outline-primary">Manage</a>
                            </div>
                            <div class="list-group list-group-flush bg-transparent">
                                <?php foreach ($recent_deposits as $deposit): ?>
                                    <div class="list-group-item bg-transparent border-secondary px-0 py-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <p class="mb-0 fw-bold"><?php echo $deposit['seller_name']; ?></p>
                                                <p class="mb-0 text-secondary small"><?php echo $deposit['method']; ?> • <?php echo get_time_ago($deposit['created_at']); ?></p>
                                            </div>
                                            <h6 class="fw-bold text-success mb-0"><?php echo format_currency($deposit['amount']); ?></h6>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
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
