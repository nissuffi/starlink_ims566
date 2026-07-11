<aside class="sidebar" id="sidebar">
    <!-- Brand Header -->
    <div class="sidebar-brand">
        <a href="dashboard.php" class="sidebar-logo-link">
            <div class="sidebar-logo-image">
                <img src="../assets/images/logo.png" alt="Starlink Logo">
            </div>
            <div class="sidebar-brand-text">
                <h2>Starlink</h2>
                <span>Buyer Centre</span>
            </div>
        </a>
        <!-- Mobile Close Button -->
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <!-- Menu Section -->
    <div class="sidebar-section-title">
        <span>MAIN MENU</span>
    </div>

    <nav class="sidebar-menu">
        <a href="dashboard.php" class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-chart-pie"></i></span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="marketplace.php" class="<?php echo $activePage === 'marketplace' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-store"></i></span>
            <span class="menu-text">Marketplace</span>
        </a>

        <a href="vendors.php" class="<?php echo $activePage === 'vendors' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-building-user"></i></span>
            <span class="menu-text">Suppliers</span>
        </a>

        <a href="cart.php" class="<?php echo $activePage === 'cart' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-shopping-cart"></i></span>
            <span class="menu-text">My Cart</span>
        </a>

        <a href="orders.php" class="<?php echo $activePage === 'orders' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-receipt"></i></span>
            <span class="menu-text">My Orders</span>
        </a>

        <a href="reports.php" class="<?php echo $activePage === 'reports' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-chart-line"></i></span>
            <span class="menu-text">Expense Reports</span>
        </a>

        <a href="profile.php" class="<?php echo $activePage === 'profile' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-user"></i></span>
            <span class="menu-text">My Profile</span>
        </a>

        <!-- Communication Section -->
        <div class="sidebar-section-title second-title">
            <span>COMMUNICATION</span>
        </div>

        <a href="chats.php" class="<?php echo $activePage === 'chats' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-comments"></i></span>
            <span class="menu-text">Messages</span>
        </a>

        <a href="notifications.php" class="<?php echo $activePage === 'notifications' ? 'active' : ''; ?>">
            <span class="menu-icon"><i class="fa-solid fa-bell"></i></span>
            <span class="menu-text">Notifications</span>
        </a>
    </nav>

    <!-- Bottom Sidebar Section -->
    <div class="sidebar-footer">
        <!-- Platform Home -->
        <a href="../index.php" class="platform-home-link" style="display:flex; align-items:center; gap:12px; padding:12px 16px; color:#94a3b8; text-decoration:none; font-size:14px; margin-bottom:8px; border-radius:8px; transition:all 0.2s;" onmouseover="this.style.color='#f8fafc'; this.style.backgroundColor='#1e293b';" onmouseout="this.style.color='#94a3b8'; this.style.backgroundColor='transparent';">
            <span class="menu-icon"><i class="fa-solid fa-house"></i></span>
            <span>Platform Home</span>
        </a>

        <!-- Clickable Buyer profile card -->
        <a href="profile.php" class="sidebar-vendor-card">
            <div class="sidebar-vendor-avatar">
                <?php echo strtoupper(substr($_SESSION['full_name'] ?? "B", 0, 1)); ?>
            </div>
            <div class="sidebar-vendor-details">
                <strong><?php echo htmlspecialchars($_SESSION['full_name'] ?? "Buyer"); ?></strong>
                <span>View My Profile</span>
            </div>
            <div class="sidebar-profile-arrow">
                <i class="fa-solid fa-chevron-right"></i>
            </div>
        </a>

        <!-- Logout link -->
        <a href="../logout.php" class="logout-link">
            <span class="menu-icon"><i class="fa-solid fa-arrow-right-from-bracket"></i></span>
            <span>Logout</span>
        </a>
    </div>
</aside>

<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
