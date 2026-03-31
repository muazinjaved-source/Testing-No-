<?php
// admin/products.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

// Handle Product Addition/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        $category_id = (int)$_POST['category_id'];
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $price = (float)$_POST['price'];
        $stock = (int)$_POST['stock'];
        $status = $_POST['status'] ?? 'active';

        // Handle Image Upload
        $image_name = $_POST['current_image'] ?? '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $target_dir = "../uploads/products/";
            $file_ext = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $new_name = uniqid() . "." . $file_ext;
            $target_file = $target_dir . $new_name;

            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_name = $new_name;
            }
        }

        if ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO products (category_id, title, description, price, image, stock, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$category_id, $title, $description, $price, $image_name, $stock, $status])) {
                $success = 'Product added successfully!';
                log_activity($db, $_SESSION['user_id'], 'Add Product', "Added product: $title");
            } else {
                $error = 'Failed to add product.';
            }
        } elseif ($action === 'edit') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE products SET category_id = ?, title = ?, description = ?, price = ?, image = ?, stock = ?, status = ? WHERE id = ?");
            if ($stmt->execute([$category_id, $title, $description, $price, $image_name, $stock, $status, $id])) {
                $success = 'Product updated successfully!';
                log_activity($db, $_SESSION['user_id'], 'Edit Product', "Updated product ID: $id");
            } else {
                $error = 'Failed to update product.';
            }
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success = 'Product deleted successfully!';
        log_activity($db, $_SESSION['user_id'], 'Delete Product', "Deleted product ID: $id");
    }
}

// Fetch Products
$stmt = $db->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
$products = $stmt->fetchAll();

// Fetch Categories
$stmt = $db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - <?php echo $settings['site_name']; ?></title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold">Product Management</h2>
                        <p class="text-secondary">Add, edit, or remove products from the catalog.</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="fas fa-plus me-2"></i> Add New Product
                    </button>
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
                                    <th class="border-secondary">Image</th>
                                    <th class="border-secondary">Title</th>
                                    <th class="border-secondary">Category</th>
                                    <th class="border-secondary">Price</th>
                                    <th class="border-secondary">Stock</th>
                                    <th class="border-secondary">Status</th>
                                    <th class="border-secondary">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td>
                                            <img src="../uploads/products/<?php echo $product['image'] ?: 'default.png'; ?>" width="50" height="50" class="rounded object-fit-cover">
                                        </td>
                                        <td><?php echo $product['title']; ?></td>
                                        <td><?php echo $product['category_name']; ?></td>
                                        <td><?php echo format_currency($product['price']); ?></td>
                                        <td><?php echo $product['stock']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $product['status'] === 'active' ? 'success' : 'danger'; ?> bg-opacity-10 text-<?php echo $product['status'] === 'active' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($product['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-info me-1" onclick='editProduct(<?php echo json_encode($product); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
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

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-slate-900 text-white border-secondary">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold" id="modalTitle">Add New Product</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="productId">
                        <input type="hidden" name="current_image" id="currentImage">
                        
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label small text-secondary">Product Title</label>
                                <input type="text" name="title" id="productTitle" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-secondary">Category</label>
                                <select name="category_id" id="productCategory" class="form-select" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small text-secondary">Description</label>
                                <textarea name="description" id="productDescription" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-secondary">Price (<?php echo $settings['currency']; ?>)</label>
                                <input type="number" step="0.01" name="price" id="productPrice" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-secondary">Stock Quantity</label>
                                <input type="number" name="stock" id="productStock" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small text-secondary">Status</label>
                                <select name="status" id="productStatus" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small text-secondary">Product Image</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Save Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editProduct(product) {
            document.getElementById('modalTitle').innerText = 'Edit Product';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('productId').value = product.id;
            document.getElementById('productTitle').value = product.title;
            document.getElementById('productCategory').value = product.category_id;
            document.getElementById('productDescription').value = product.description;
            document.getElementById('productPrice').value = product.price;
            document.getElementById('productStock').value = product.stock;
            document.getElementById('productStatus').value = product.status;
            document.getElementById('currentImage').value = product.image;
            
            new bootstrap.Modal(document.getElementById('addProductModal')).show();
        }

        // Reset modal on close
        document.getElementById('addProductModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalTitle').innerText = 'Add New Product';
            document.getElementById('formAction').value = 'add';
            document.getElementById('productId').value = '';
            document.getElementById('productTitle').value = '';
            document.getElementById('productDescription').value = '';
            document.getElementById('productPrice').value = '';
            document.getElementById('productStock').value = '';
            document.getElementById('currentImage').value = '';
        });
    </script>
</body>
</html>
