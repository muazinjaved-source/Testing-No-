<?php
// admin/announcements.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'];

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        if ($action === 'add') {
            $title = sanitize($_POST['title']);
            $message = sanitize($_POST['message']);
            $type = sanitize($_POST['type']);
            
            $stmt = $db->prepare("INSERT INTO announcements (title, message, type) VALUES (?, ?, ?)");
            if ($stmt->execute([$title, $message, $type])) {
                $success = 'Announcement added successfully!';
                log_activity($db, $_SESSION['user_id'], 'announcement_added', "Added announcement: $title");
            } else {
                $error = 'Failed to add announcement.';
            }
        } elseif ($action === 'edit') {
            $id = (int)$_POST['id'];
            $title = sanitize($_POST['title']);
            $message = sanitize($_POST['message']);
            $type = sanitize($_POST['type']);
            
            $stmt = $db->prepare("UPDATE announcements SET title = ?, message = ?, type = ? WHERE id = ?");
            if ($stmt->execute([$title, $message, $type, $id])) {
                $success = 'Announcement updated successfully!';
                log_activity($db, $_SESSION['user_id'], 'announcement_updated', "Updated announcement ID: $id");
            } else {
                $error = 'Failed to update announcement.';
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = 'Announcement deleted successfully!';
                log_activity($db, $_SESSION['user_id'], 'announcement_deleted', "Deleted announcement ID: $id");
            } else {
                $error = 'Failed to delete announcement.';
            }
        }
    }
}

// Fetch Announcements
$stmt = $db->query("SELECT * FROM announcements ORDER BY created_at DESC");
$announcements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements - <?php echo SITE_NAME; ?></title>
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
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/admin_navbar.php'; ?>
            
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Manage Announcements</h2>
                        <p class="text-secondary mb-0">Create and manage announcements for all sellers.</p>
                    </div>
                    <button class="btn btn-primary neon-btn" data-bs-toggle="modal" data-bs-target="#announcementModal" onclick="resetModal()">
                        <i class="fas fa-plus me-2"></i> Add Announcement
                    </button>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <div class="glass-card">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th class="border-secondary px-4 py-3">ID</th>
                                    <th class="border-secondary px-4 py-3">Title</th>
                                    <th class="border-secondary px-4 py-3">Type</th>
                                    <th class="border-secondary px-4 py-3">Date</th>
                                    <th class="border-secondary px-4 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($announcements): ?>
                                    <?php foreach ($announcements as $announcement): ?>
                                        <tr>
                                            <td class="px-4 py-3 text-secondary">#<?php echo $announcement['id']; ?></td>
                                            <td class="px-4 py-3 fw-bold"><?php echo $announcement['title']; ?></td>
                                            <td class="px-4 py-3">
                                                <?php
                                                $type_class = [
                                                    'info' => 'bg-info',
                                                    'warning' => 'bg-warning',
                                                    'danger' => 'bg-danger',
                                                    'success' => 'bg-success'
                                                ];
                                                ?>
                                                <span class="badge <?php echo $type_class[$announcement['type']]; ?> bg-opacity-20 text-<?php echo str_replace('bg-', '', $type_class[$announcement['type']]); ?>">
                                                    <?php echo ucfirst($announcement['type']); ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-secondary small"><?php echo date('M d, Y', strtotime($announcement['created_at'])); ?></td>
                                            <td class="px-4 py-3">
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-sm btn-outline-info edit-announcement" data-id="<?php echo $announcement['id']; ?>" data-title="<?php echo $announcement['title']; ?>" data-message="<?php echo $announcement['message']; ?>" data-type="<?php echo $announcement['type']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form action="announcements.php" method="POST" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                                                        <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this announcement?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-secondary">
                                            No announcements found
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Announcement Modal -->
    <div class="modal fade" id="announcementModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title text-white fw-bold" id="modalTitle">Add Announcement</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="announcements.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                        <input type="hidden" name="action" id="modalAction" value="add">
                        <input type="hidden" name="id" id="modalId">
                        <div class="mb-3">
                            <label class="form-label text-secondary">Title</label>
                            <input type="text" name="title" id="modalTitleInput" class="form-control bg-transparent border-secondary text-white" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-secondary">Message</label>
                            <textarea name="message" id="modalMessage" class="form-control bg-transparent border-secondary text-white" rows="4" required></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label text-secondary">Type</label>
                            <select name="type" id="modalType" class="form-select bg-transparent border-secondary text-white">
                                <option value="info" class="bg-dark">Info</option>
                                <option value="warning" class="bg-dark">Warning</option>
                                <option value="danger" class="bg-dark">Danger</option>
                                <option value="success" class="bg-dark">Success</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary neon-btn">Save Announcement</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        const announcementModal = new bootstrap.Modal(document.getElementById('announcementModal'));
        
        function resetModal() {
            document.getElementById('modalTitle').innerText = 'Add Announcement';
            document.getElementById('modalAction').value = 'add';
            document.getElementById('modalId').value = '';
            document.getElementById('modalTitleInput').value = '';
            document.getElementById('modalMessage').value = '';
            document.getElementById('modalType').value = 'info';
        }

        document.querySelectorAll('.edit-announcement').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('modalTitle').innerText = 'Edit Announcement';
                document.getElementById('modalAction').value = 'edit';
                document.getElementById('modalId').value = this.dataset.id;
                document.getElementById('modalTitleInput').value = this.dataset.title;
                document.getElementById('modalMessage').value = this.dataset.message;
                document.getElementById('modalType').value = this.dataset.type;
                announcementModal.show();
            });
        });
    </script>
</body>
</html>
