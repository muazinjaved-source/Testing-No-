<!-- includes/seller_navbar.php -->
<nav class="navbar navbar-expand-lg border-bottom border-secondary bg-slate-900 px-4 py-3">
    <div class="container-fluid">
        <button class="btn btn-outline-secondary me-3" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="ms-auto d-flex align-items-center">
            <div class="me-4 d-none d-md-block">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-success bg-opacity-10 text-success rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-wallet small"></i>
                    </div>
                    <div>
                        <p class="mb-0 smaller text-secondary">Balance</p>
                        <p class="mb-0 small fw-bold text-success" id="userBalance"><?php echo format_currency($balance); ?></p>
                    </div>
                </div>
            </div>

            <div class="dropdown me-3">
                <button class="btn btn-outline-secondary rounded-circle p-2 position-relative" type="button" id="notificationDropdown" data-bs-toggle="dropdown">
                    <i class="fas fa-bell"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-white border-opacity-20" id="notificationBadge" style="display: none;">0</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end bg-slate-900 border-secondary p-0" style="width: 300px;" id="notificationList">
                    <li><p class="dropdown-item text-center py-3 text-secondary mb-0">No notifications</p></li>
                </ul>
            </div>
            
            <div class="dropdown">
                <button class="btn btn-outline-secondary d-flex align-items-center gap-2 p-1 pe-3 rounded-pill" type="button" data-bs-toggle="dropdown">
                    <div class="bg-primary bg-opacity-20 text-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                        <i class="fas fa-user small"></i>
                    </div>
                    <span class="text-white small fw-bold"><?php echo $_SESSION['full_name']; ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end bg-slate-900 border-secondary">
                    <li><a class="dropdown-item text-white small py-2" href="profile.php"><i class="fas fa-user-circle me-2 text-secondary"></i> My Profile</a></li>
                    <li><hr class="dropdown-divider border-secondary"></li>
                    <li><a class="dropdown-item text-danger small py-2" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>
