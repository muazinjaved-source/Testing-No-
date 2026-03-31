<?php
// admin/settings.php
require_once '../config/config.php';
require_admin();

$error = '';
$success = '';

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        foreach ($_POST as $key => $value) {
            if ($key !== 'csrf_token' && $key !== 'update_settings') {
                $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
                $stmt->execute([sanitize($value), $key]);
            }
        }
        $success = 'Settings updated successfully!';
        log_activity($db, $_SESSION['user_id'], 'Update Settings', 'Updated system settings');
        
        // Refresh settings
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - <?php echo $settings['site_name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #0f172a; color: white; }
        .glass-card { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; }
        .form-control, .form-select { background: #0f172a; border: 1px solid #334155; color: white; }
        .form-control:focus, .form-select:focus { background: #0f172a; color: white; border-color: #4f46e5; box-shadow: none; }
        .nav-tabs .nav-link { color: #94a3b8; border: none; padding: 1rem 1.5rem; font-weight: 600; }
        .nav-tabs .nav-link.active { color: #4f46e5; background: transparent; border-bottom: 2px solid #4f46e5; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>
        
        <div class="main-content">
            <?php include '../includes/admin_navbar.php'; ?>
            
            <div class="container-fluid p-4">
                <div class="mb-4">
                    <h2 class="fw-bold">System Settings</h2>
                    <p class="text-secondary">Configure platform-wide settings and preferences.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="glass-card">
                    <ul class="nav nav-tabs border-secondary px-4" id="settingsTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button">General</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="financial-tab" data-bs-toggle="tab" data-bs-target="#financial" type="button">Financial</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="smtp-tab" data-bs-toggle="tab" data-bs-target="#smtp" type="button">SMTP Config</button>
                        </li>
                    </ul>
                    <div class="tab-content p-4" id="settingsTabsContent">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" name="update_settings" value="1">

                            <div class="tab-pane fade show active" id="general" role="tabpanel">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label small text-secondary">Site Name</label>
                                        <input type="text" name="site_name" class="form-control" value="<?php echo $settings['site_name']; ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-secondary">Site Email</label>
                                        <input type="email" name="site_email" class="form-control" value="<?php echo $settings['site_email']; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="financial" role="tabpanel">
                                <div class="row g-4">
                                    <div class="col-md-4">
                                        <label class="form-label small text-secondary">Currency Code</label>
                                        <input type="text" name="currency" class="form-control" value="<?php echo $settings['currency']; ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-secondary">Currency Symbol</label>
                                        <input type="text" name="currency_symbol" class="form-control" value="<?php echo $settings['currency_symbol']; ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-secondary">Min. Deposit Amount</label>
                                        <input type="number" step="0.01" name="min_deposit" class="form-control" value="<?php echo $settings['min_deposit']; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="smtp" role="tabpanel">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label small text-secondary">SMTP Host</label>
                                        <input type="text" name="smtp_host" class="form-control" value="<?php echo $settings['smtp_host']; ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small text-secondary">SMTP Port</label>
                                        <input type="number" name="smtp_port" class="form-control" value="<?php echo $settings['smtp_port']; ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-secondary">SMTP User</label>
                                        <input type="text" name="smtp_user" class="form-control" value="<?php echo $settings['smtp_user']; ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-secondary">SMTP Password</label>
                                        <input type="password" name="smtp_pass" class="form-control" value="<?php echo $settings['smtp_pass']; ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-4 border-top border-secondary text-end">
                                <button type="submit" class="btn btn-primary px-5 py-3">Save All Settings</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
