<!-- includes/admin_sidebar.php -->
<div class="sidebar bg-slate-900 border-end border-secondary">
    <div class="sidebar-header p-4 border-bottom border-secondary">
        <div class="logo fs-4 fw-bold text-white"><?php echo $settings['site_name']; ?></div>
        <p class="text-secondary small mb-0">Admin Control Panel</p>
    </div>
    
    <div class="sidebar-menu p-3">
        <ul class="nav flex-column">
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="dashboard.php">
                    <i class="fas fa-th-large me-3"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="products.php">
                    <i class="fas fa-box me-3"></i> Products
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="categories.php">
                    <i class="fas fa-tags me-3"></i> Categories
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="orders.php">
                    <i class="fas fa-shopping-cart me-3"></i> Orders
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'deposits.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="deposits.php">
                    <i class="fas fa-money-bill-wave me-3"></i> Deposits
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'tickets.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="tickets.php">
                    <i class="fas fa-headset me-3"></i> Tickets
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="users.php">
                    <i class="fas fa-users me-3"></i> Sellers
                </a>
            </li>
            <li class="nav-item mb-1">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active bg-primary bg-opacity-10 text-primary' : 'text-secondary'; ?> rounded p-3 d-flex align-items-center" href="settings.php">
                    <i class="fas fa-cog me-3"></i> Settings
                </a>
            </li>
        </ul>
    </div>
    
    <div class="sidebar-footer p-3 mt-auto border-top border-secondary">
        <a href="../logout.php" class="btn btn-danger w-100 py-2">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>
</div>
