<?php
// seller/products.php
require_once '../config/config.php';
require_seller();

$error = '';
$success = '';

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $product_id = (int)$_POST['product_id'];
    $customer_name = sanitize($_POST['customer_name']);
    $customer_phone = sanitize($_POST['customer_phone']);
    $customer_address = sanitize($_POST['customer_address']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        // Fetch product details
        $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if ($product) {
            if ($product['stock'] <= 0) {
                $error = 'Product is out of stock.';
            } else {
                // Check Seller Balance
                $user_id = $_SESSION['user_id'];
                $stmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $balance = $stmt->fetchColumn();

                if ($balance < $product['price']) {
                    $error = 'Insufficient balance. Please top up your account.';
                } else {
                    // Deduct Balance
                    $stmt = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
                    $stmt->execute([$product['price'], $user_id]);
                    
                    // Deduct Stock
                    $stmt = $db->prepare("UPDATE products SET stock = stock - 1 WHERE id = ?");
                    $stmt->execute([$product_id]);
                    
                    // Create Order
                    $stmt = $db->prepare("INSERT INTO orders (seller_id, product_id, customer_name, customer_address, customer_phone, price, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                    if ($stmt->execute([$user_id, $product_id, $customer_name, $customer_address, $customer_phone, $product['price']])) {
                        $success = 'Order placed successfully! We will process it shortly.';
                        log_activity($db, $user_id, 'Place Order', "Placed order for product: {$product['title']}");
                    } else {
                        $error = 'Failed to place order.';
                    }
                }
            }
        } else {
            $error = 'Product not found.';
        }
    }
}

// Fetch Categories
$stmt = $db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Fetch Products
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

$query = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.status = 'active'";
$params = [];

if ($category_id > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_id;
}

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Catalog - <?php echo $settings['site_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #0f172a; color: white; }
        .product-card { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; overflow: hidden; transition: transform 0.2s; }
        .product-card:hover { transform: translateY(-5px); }
        .product-img { height: 200px; object-fit: cover; width: 100%; }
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold">Product Catalog</h2>
                        <p class="text-secondary">Browse products and place dropshipping orders.</p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <form method="GET" class="d-flex gap-2">
                            <input type="text" name="search" class="form-control" placeholder="Search products..." value="<?php echo $search; ?>">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" onchange="window.location.href='?category='+this.value">
                            <option value="0">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>><?php echo $cat['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="row g-4">
                    <?php if ($products): foreach ($products as $product): ?>
                        <div class="col-md-6 col-lg-4 col-xl-3">
                            <div class="product-card">
                                <img src="../uploads/products/<?php echo $product['image'] ?: 'default.png'; ?>" class="product-img">
                                <div class="p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="fw-bold mb-0 text-truncate" style="max-width: 150px;"><?php echo $product['title']; ?></h5>
                                        <span class="badge bg-primary bg-opacity-10 text-primary small"><?php echo $product['category_name']; ?></span>
                                    </div>
                                    <p class="text-secondary small mb-3 text-truncate-2" style="height: 40px;"><?php echo $product['description']; ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h4 class="fw-bold text-success mb-0"><?php echo format_currency($product['price']); ?></h4>
                                        <button class="btn btn-sm btn-primary px-3" onclick='showOrderModal(<?php echo json_encode($product); ?>)'>
                                            Order Now
                                        </button>
                                    </div>
                                    <div class="mt-3 pt-3 border-top border-secondary d-flex justify-content-between align-items-center">
                                        <span class="small text-secondary"><i class="fas fa-cubes me-1"></i> Stock: <?php echo $product['stock']; ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="col-12 text-center py-5">
                            <div class="fs-1 text-secondary mb-3"><i class="fas fa-search"></i></div>
                            <h4 class="text-secondary">No products found.</h4>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Modal -->
    <div class="modal fade" id="orderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-slate-900 text-white border-secondary">
                <form method="POST">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold">Place Dropshipping Order</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="place_order" value="1">
                        <input type="hidden" name="product_id" id="orderProductId">
                        
                        <div class="bg-primary bg-opacity-10 p-3 rounded border border-primary border-opacity-20 mb-4 d-flex align-items-center">
                            <img id="orderProductImg" src="" width="60" height="60" class="rounded object-fit-cover me-3">
                            <div>
                                <h6 class="mb-1 fw-bold" id="orderProductTitle"></h6>
                                <p class="mb-0 text-success fw-bold" id="orderProductPrice"></p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small text-secondary">Customer Name</label>
                            <input type="text" name="customer_name" class="form-control" placeholder="Enter customer full name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Customer Phone</label>
                            <input type="text" name="customer_phone" class="form-control" placeholder="Enter customer phone number" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Shipping Address</label>
                            <textarea name="customer_address" class="form-control" rows="3" placeholder="Enter full shipping address" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Confirm Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showOrderModal(product) {
            document.getElementById('orderProductId').value = product.id;
            document.getElementById('orderProductTitle').innerText = product.title;
            document.getElementById('orderProductPrice').innerText = 'Price: ' + product.formatted_price;
            document.getElementById('orderProductImg').src = '../uploads/products/' + (product.image || 'default.png');
            
            new bootstrap.Modal(document.getElementById('orderModal')).show();
        }
    </script>
</body>
</html>
