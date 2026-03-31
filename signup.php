<?php
// signup.php
require_once 'config/config.php';

if (is_logged_in()) {
    redirect('seller/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $store_name = sanitize($_POST['store_name']);
    $phone = sanitize($_POST['phone']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request. Please try again.';
    } elseif (empty($full_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email address is already registered.';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $stmt = $db->prepare("INSERT INTO users (full_name, email, password, store_name, phone) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$full_name, $email, $hashed_password, $store_name, $phone])) {
                $user_id = $db->lastInsertId();
                
                // Log activity
                log_activity($db, $user_id, 'registration', 'User registered successfully');
                
                // Create welcome notification
                create_notification($db, $user_id, 'Welcome!', 'Welcome to ' . SITE_NAME . '. We are excited to have you on board!', 'success');
                
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'Something went wrong. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 0;
        }
        .signup-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
    </style>
</head>
<body>
    <div class="signup-card">
        <div class="text-center mb-4">
            <h2 class="text-white fw-bold">Create Account</h2>
            <p class="text-secondary">Join our dropshipping network</p>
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

        <form action="signup.php" method="POST" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label text-secondary">Full Name</label>
                    <input type="text" name="full_name" class="form-control bg-transparent border-secondary text-white" placeholder="John Doe" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label text-secondary">Email Address</label>
                    <input type="email" name="email" class="form-control bg-transparent border-secondary text-white" placeholder="john@example.com" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label text-secondary">Store Name</label>
                    <input type="text" name="store_name" class="form-control bg-transparent border-secondary text-white" placeholder="My Store">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label text-secondary">Phone Number</label>
                    <input type="text" name="phone" class="form-control bg-transparent border-secondary text-white" placeholder="+1 234 567 890">
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label text-secondary">Password</label>
                    <input type="password" name="password" class="form-control bg-transparent border-secondary text-white" placeholder="••••••••" required minlength="8">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label text-secondary">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control bg-transparent border-secondary text-white" placeholder="••••••••" required>
                </div>
            </div>
            <div class="mb-4">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="terms" required>
                    <label class="form-check-label text-secondary small" for="terms">
                        I agree to the <a href="#" class="text-primary text-decoration-none">Terms & Conditions</a>
                    </label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold neon-btn mb-3">
                Create Account <i class="fas fa-user-plus ms-2"></i>
            </button>
            <div class="text-center">
                <p class="text-secondary small mb-0">Already have an account? <a href="login.php" class="text-primary text-decoration-none fw-bold">Login</a></p>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (() => {
            'use strict'
            const forms = document.querySelectorAll('.needs-validation')
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
</body>
</html>
