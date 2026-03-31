<?php
// seller/profile.php
require_once '../config/config.php';
require_seller();

$error = '';
$success = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        $stmt = $db->prepare("UPDATE users SET full_name = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $_SESSION['user_id']])) {
            $_SESSION['full_name'] = $full_name;
            $success = 'Profile updated successfully!';
            log_activity($db, $_SESSION['user_id'], 'Update Profile', 'Updated full name');
        } else {
            $error = 'Failed to update profile.';
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } else {
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $hashed_password = $stmt->fetchColumn();

        if (password_verify($old_password, $hashed_password)) {
            $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$new_hashed_password, $_SESSION['user_id']])) {
                $success = 'Password changed successfully!';
                log_activity($db, $_SESSION['user_id'], 'Change Password', 'Updated account password');
            } else {
                $error = 'Failed to change password.';
            }
        } else {
            $error = 'Incorrect old password.';
        }
    }
}

// Fetch User Details
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Profile - <?php echo $settings['site_name']; ?></title>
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
        <?php include '../includes/seller_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/seller_navbar.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="mb-4">
                    <h2 class="fw-bold">Account Profile</h2>
                    <p class="text-secondary">Manage your personal information and security.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="glass-card p-4">
                            <h5 class="fw-bold mb-4">Personal Information</h5>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label small text-secondary">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" value="<?php echo $user['full_name']; ?>" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label small text-secondary">Email Address</label>
                                    <input type="email" class="form-control" value="<?php echo $user['email']; ?>" disabled>
                                    <p class="smaller text-secondary mt-1"><i class="fas fa-info-circle me-1"></i> Email cannot be changed.</p>
                                </div>
                                <button type="submit" class="btn btn-primary px-4">Update Profile</button>
                            </form>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="glass-card p-4">
                            <h5 class="fw-bold mb-4">Change Password</h5>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="change_password" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label small text-secondary">Old Password</label>
                                    <input type="password" name="old_password" class="form-control" placeholder="••••••••" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small text-secondary">New Password</label>
                                    <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label small text-secondary">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                                </div>
                                <button type="submit" class="btn btn-primary px-4">Change Password</button>
                            </form>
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
