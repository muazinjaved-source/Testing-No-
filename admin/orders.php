<?php
// admin/orders.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = sanitize($_POST['status']);
    $tracking_number = sanitize($_POST['tracking_number']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        $stmt = $db->prepare("UPDATE orders SET status = ?, tracking_number = ? WHERE id = ?");
        if ($stmt->execute([$status, $tracking_number, $order_id])) {
            // Notify Seller
            $stmt = $db->prepare("SELECT seller_id, product_id FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();
            
            $stmt = $db->prepare("SELECT title FROM products WHERE id = ?");
            $stmt->execute([$order['product_id']]);
            $product_name = $stmt->fetchColumn();

            create_notification($db, $order['seller_id'], 'Order Updated', "Your order #$order_id for '$product_name' is now " . ucfirst($status), 'info');
            
            $success = 'Order updated successfully!';
            log_activity($db, $_SESSION['user_id'], 'Update Order', "Updated order #$order_id to $status");
        } else {
            $error = 'Failed to update order.';
        }
    }
}

// Fetch Orders
$stmt = $db->query("SELECT o.*, p.title as product_name, u.full_name as seller_name FROM orders o JOIN products p ON o.product_id = p.id JOIN users u ON o.seller_id = u.id ORDER BY o.created_at DESC");
$orders = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - <?php echo $settings['site_name']; ?></title>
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
                    <h2 class="fw-bold">Order Management</h2>
                    <p class="text-secondary">Track and process all dropshipping orders.</p>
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
                                    <th class="border-secondary">Product</th>
                                    <th class="border-secondary">Customer</th>
                                    <th class="border-secondary">Price</th>
                                    <th class="border-secondary">Status</th>
                                    <th class="border-secondary">Date</th>
                                    <th class="border-secondary">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo $order['seller_name']; ?></td>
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
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-info" onclick='updateOrder(<?php echo json_encode($order); ?>)'>
                                                <i class="fas fa-cog"></i>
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

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateOrderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-slate-900 text-white border-secondary">
                <form method="POST">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold">Update Order Status</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="order_id" id="orderId">
                        
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Status</label>
                            <select name="status" id="orderStatus" class="form-select">
                                <option value="pending">Pending</option>
                                <option value="processing">Processing</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Tracking Number</label>
                            <input type="text" name="tracking_number" id="orderTracking" class="form-control" placeholder="Enter tracking number">
                        </div>
                        <div class="bg-primary bg-opacity-10 p-3 rounded border border-primary border-opacity-20 mb-3">
                            <p class="mb-1 small fw-bold">Customer Details:</p>
                            <p class="mb-0 smaller text-secondary" id="customerDetails"></p>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Update Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateOrder(order) {
            document.getElementById('orderId').value = order.id;
            document.getElementById('orderStatus').value = order.status;
            document.getElementById('orderTracking').value = order.tracking_number || '';
            document.getElementById('customerDetails').innerText = `${order.customer_name}\n${order.customer_phone}\n${order.customer_address}`;
            
            new bootstrap.Modal(document.getElementById('updateOrderModal')).show();
        }
    </script>
</body>
</html>
