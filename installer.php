<?php
// installer.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 1) {
        // Step 1: Database Configuration
        $db_host = $_POST['db_host'];
        $db_name = $_POST['db_name'];
        $db_user = $_POST['db_user'];
        $db_pass = $_POST['db_pass'];

        try {
            $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$db_name`");

            // Import SQL
            $sql = file_get_contents('database.sql');
            $pdo->exec($sql);

            // Save config
            $config_content = "<?php\n";
            $config_content .= "// Database Configuration\n";
            $config_content .= "define('DB_HOST', '$db_host');\n";
            $config_content .= "define('DB_NAME', '$db_name');\n";
            $config_content .= "define('DB_USER', '$db_user');\n";
            $config_content .= "define('DB_PASS', '$db_pass');\n";
            
            file_put_contents('config/database.php', $config_content);
            
            header('Location: installer.php?step=2');
            exit;
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    } elseif ($step === 2) {
        // Step 2: Admin Account Creation
        require_once 'config/database.php';
        try {
            $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $full_name = $_POST['admin_name'];
            $email = $_POST['admin_email'];
            $password = password_hash($_POST['admin_pass'], PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, status) VALUES (?, ?, ?, 'admin', 'active')");
            $stmt->execute([$full_name, $email, $password]);

            $success = "Installation complete! Please delete installer.php and database.sql for security.";
            $step = 3;
        } catch (PDOException $e) {
            $error = "Error creating admin: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Platform Installer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0f172a; color: white; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .installer-card { background: #1e293b; border: 1px solid #334155; border-radius: 1rem; width: 100%; max-width: 500px; padding: 2.5rem; }
        .form-control { background: #0f172a; border: 1px solid #334155; color: white; }
        .form-control:focus { background: #0f172a; color: white; border-color: #4f46e5; box-shadow: none; }
    </style>
</head>
<body>
    <div class="installer-card">
        <h2 class="fw-bold mb-1">Platform Installer</h2>
        <p class="text-secondary mb-4">Step <?php echo $step; ?> of 2</p>

        <?php if ($error): ?>
            <div class="alert alert-danger mb-4"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small text-secondary">Database Host</label>
                    <input type="text" name="db_host" class="form-control" value="localhost" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-secondary">Database Name</label>
                    <input type="text" name="db_name" class="form-control" placeholder="e.g. dropshipping_db" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-secondary">Database User</label>
                    <input type="text" name="db_user" class="form-control" placeholder="e.g. root" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small text-secondary">Database Password</label>
                    <input type="password" name="db_pass" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3">Next: Admin Setup</button>
            </form>
        <?php elseif ($step === 2): ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small text-secondary">Admin Full Name</label>
                    <input type="text" name="admin_name" class="form-control" placeholder="e.g. Admin User" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-secondary">Admin Email</label>
                    <input type="email" name="admin_email" class="form-control" placeholder="e.g. admin@example.com" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small text-secondary">Admin Password</label>
                    <input type="password" name="admin_pass" class="form-control" placeholder="Min. 6 characters" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3">Complete Installation</button>
            </form>
        <?php elseif ($step === 3): ?>
            <div class="text-center">
                <div class="fs-1 text-success mb-3"><i class="fas fa-check-circle"></i></div>
                <h4 class="fw-bold mb-3">Installation Successful!</h4>
                <p class="text-secondary mb-4"><?php echo $success; ?></p>
                <a href="login.php" class="btn btn-primary w-100 py-3">Go to Login</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
