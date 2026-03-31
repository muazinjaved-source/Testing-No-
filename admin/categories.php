<?php
// admin/categories.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

// Handle Category Addition/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        $name = sanitize($_POST['name']);

        if ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO categories (name) VALUES (?)");
            if ($stmt->execute([$name])) {
                $success = 'Category added successfully!';
                log_activity($db, $_SESSION['user_id'], 'Add Category', "Added category: $name");
            } else {
                $error = 'Failed to add category.';
            }
        } elseif ($action === 'edit') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE categories SET name = ? WHERE id = ?");
            if ($stmt->execute([$name, $id])) {
                $success = 'Category updated successfully!';
                log_activity($db, $_SESSION['user_id'], 'Edit Category', "Updated category ID: $id");
            } else {
                $error = 'Failed to update category.';
            }
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Check if category has products
    $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        $error = 'Cannot delete category with active products.';
    } else {
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success = 'Category deleted successfully!';
            log_activity($db, $_SESSION['user_id'], 'Delete Category', "Deleted category ID: $id");
        }
    }
}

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
    <title>Category Management - <?php echo $settings['site_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #0f172a; color: white; }
        .glass-card { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; }
        .form-control { background: #0f172a; border: 1px solid #334155; color: white; }
        .form-control:focus { background: #0f172a; color: white; border-color: #4f46e5; box-shadow: none; }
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
                        <h2 class="fw-bold">Category Management</h2>
                        <p class="text-secondary">Organize your products into categories.</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="fas fa-plus me-2"></i> Add New Category
                    </button>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-lg-6">
                        <div class="glass-card p-4">
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="border-secondary">ID</th>
                                            <th class="border-secondary">Category Name</th>
                                            <th class="border-secondary">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $cat): ?>
                                            <tr>
                                                <td>#<?php echo $cat['id']; ?></td>
                                                <td><?php echo $cat['name']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-info me-1" onclick='editCategory(<?php echo json_encode($cat); ?>)'>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">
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
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-slate-900 text-white border-secondary">
                <form method="POST">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title fw-bold" id="modalTitle">Add New Category</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="categoryId">
                        
                        <div class="mb-3">
                            <label class="form-label small text-secondary">Category Name</label>
                            <input type="text" name="name" id="categoryName" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">Save Category</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editCategory(cat) {
            document.getElementById('modalTitle').innerText = 'Edit Category';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('categoryId').value = cat.id;
            document.getElementById('categoryName').value = cat.name;
            
            new bootstrap.Modal(document.getElementById('addCategoryModal')).show();
        }

        // Reset modal on close
        document.getElementById('addCategoryModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('modalTitle').innerText = 'Add New Category';
            document.getElementById('formAction').value = 'add';
            document.getElementById('categoryId').value = '';
            document.getElementById('categoryName').value = '';
        });
    </script>
</body>
</html>
