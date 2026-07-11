<aside class="sidebar" id="sidebar">
    <!-- =========================
         BRAND
    ========================== -->
    <div class="sidebar-brand">
        <a href="dashboard.php" class="sidebar-logo-link">
            <div class="sidebar-logo-image">
                <img src="../assets/images/logo.png" alt="Starlink Logo">
            </div>
            <div class="sidebar-brand-text">
                <h2>Starlink</h2>
                <span>Vendor Centre</span>
            </div>
        </a>
        <!-- Mobile Close -->
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <!-- =========================
         MAIN MENU
    ========================== -->
    <div class="sidebar-section-title">
        <span>MAIN MENU</span>
    </div>

    <nav class="sidebar-menu">
        <a href="dashboard.php" class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-chart-pie"></i>
            </span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="profile.php" class="<?php echo $activePage === 'profile' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-store"></i>
            </span>
            <span class="menu-text">Business Profile</span>
        </a>

        <a href="products.php" class="<?php echo $activePage === 'products' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-box-open"></i>
            </span>
            <span class="menu-text">Products</span>
        </a>

        <a href="add_product.php" class="<?php echo $activePage === 'add_product' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-square-plus"></i>
            </span>
            <span class="menu-text">Add Product</span>
        </a>

        <a href="orders.php" class="<?php echo $activePage === 'orders' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-bag-shopping"></i>
            </span>
            <span class="menu-text">Orders</span>
        </a>

        <!-- Business Section -->
        <div class="sidebar-section-title second-title">
            <span>BUSINESS</span>
        </div>

        <a href="payments.php" class="<?php echo $activePage === 'payments' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-wallet"></i>
            </span>
            <span class="menu-text">Payments</span>
        </a>

        <a href="reports.php" class="<?php echo $activePage === 'reports' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-chart-simple"></i>
            </span>
            <span class="menu-text">Revenue Reports</span>
        </a>

        <a href="featured_ads.php" class="<?php echo $activePage === 'featured_ads' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-bullhorn"></i>
            </span>
            <span class="menu-text">Featured Ads</span>
        </a>

        <!-- Communication Section -->
        <div class="sidebar-section-title second-title">
            <span>COMMUNICATION</span>
        </div>

        <a href="chats.php" class="<?php echo $activePage === 'chats' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-comments"></i>
            </span>
            <span class="menu-text">Messages</span>
        </a>

        <a href="notifications.php" class="<?php echo $activePage === 'notifications' ? 'active' : ''; ?>">
            <span class="menu-icon">
                <i class="fa-solid fa-bell"></i>
            </span>
            <span class="menu-text">Notifications</span>
        </a>
    </nav>

    <!-- =========================
         SIDEBAR BOTTOM
    ========================== -->
    <div class="sidebar-bottom">
        <!-- Clickable Vendor Card -->
        <a href="profile.php" class="sidebar-vendor-card">
            <div class="sidebar-vendor-avatar">
                <?php echo strtoupper(substr($_SESSION['full_name'] ?? "V", 0, 1)); ?>
            </div>
            <div class="sidebar-vendor-details">
                <strong><?php echo htmlspecialchars($_SESSION['full_name'] ?? "Vendor"); ?></strong>
                <span>View Business Profile</span>
            </div>
            <div class="sidebar-profile-arrow">
                <i class="fa-solid fa-chevron-right"></i>
            </div>
        </a>

        <!-- Logout -->
        <a href="../logout.php" class="logout-link">
            <span class="menu-icon">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </span>
            <span>Logout</span>
        </a>
    </div>
</aside>

<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>