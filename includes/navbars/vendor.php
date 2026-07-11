<?php
// Prevent direct access
if (basename($_SERVER['PHP_SELF']) == 'vendor.php') {
    die('Direct access not permitted.');
}
$v_status = isset($_SESSION['verification_status']) ? $_SESSION['verification_status'] : 'Pending';
$is_approved = ($v_status === 'Approved');
?>
<nav class="bg-white border-b border-secondary-200 sticky top-0 z-50 shadow-sm no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <a href="<?php echo BASE_URL; ?>vendor/dashboard.php" class="flex-shrink-0 flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-primary-600 flex items-center justify-center text-white font-bold text-xl font-outfit">S</div>
                    <span class="text-secondary-800 font-extrabold font-outfit text-xl tracking-tight">Starlink2 <span class="text-xs font-semibold px-2 py-0.5 bg-secondary-100 text-secondary-600 rounded-md ml-1">Vendor</span></span>
                </a>
                <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                    <a href="<?php echo BASE_URL; ?>vendor/dashboard.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Dashboard</a>
                    
                    <?php if ($is_approved): ?>
                        <a href="<?php echo BASE_URL; ?>vendor/products.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">My Products</a>
                        <a href="<?php echo BASE_URL; ?>vendor/orders.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Incoming Orders</a>
                        <a href="<?php echo BASE_URL; ?>vendor/order_history.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Order History</a>
                    <?php else: ?>
                        <span class="text-secondary-400 inline-flex items-center px-1 pt-1 text-sm font-medium cursor-not-allowed" title="Account Pending Approval">
                            <i class="fa-solid fa-lock mr-1.5 text-xs"></i>My Products
                        </span>
                        <span class="text-secondary-400 inline-flex items-center px-1 pt-1 text-sm font-medium cursor-not-allowed" title="Account Pending Approval">
                            <i class="fa-solid fa-lock mr-1.5 text-xs"></i>Incoming Orders
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="hidden sm:ml-6 sm:flex sm:items-center sm:space-x-4">
                <!-- Status Badge -->
                <div class="px-3 py-1 rounded-xl text-xs font-semibold <?php 
                    echo ($v_status === 'Approved') ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 
                         (($v_status === 'Rejected') ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-amber-50 text-amber-700 border border-amber-200');
                ?>">
                    <i class="fa-solid <?php 
                        echo ($v_status === 'Approved') ? 'fa-circle-check' : (($v_status === 'Rejected') ? 'fa-circle-xmark' : 'fa-clock'); 
                    ?> mr-1"></i><?php echo $v_status; ?>
                </div>
                
                <!-- Profile -->
                <a href="<?php echo BASE_URL; ?>vendor/profile.php" class="text-secondary-600 hover:text-primary-600 px-3 py-2 rounded-xl text-sm font-medium">
                    <i class="fa-solid fa-store mr-1.5"></i>Shop Profile
                </a>
                
                <!-- Logout -->
                <a href="<?php echo BASE_URL; ?>logout.php" class="border border-secondary-200 text-secondary-600 hover:bg-secondary-50 px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200">
                    <i class="fa-solid fa-right-from-bracket mr-1.5"></i>Log Out
                </a>
            </div>
            
            <!-- Mobile menu button -->
            <div class="flex items-center sm:hidden">
                <button id="menu-btn" class="inline-flex items-center justify-center p-2 rounded-xl text-secondary-500 hover:text-secondary-700 hover:bg-secondary-100 focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Mobile Menu -->
    <div id="mobile-menu" class="hidden sm:hidden border-b border-secondary-200 bg-white flex-col px-4 pt-2 pb-4 space-y-1">
        <a href="<?php echo BASE_URL; ?>vendor/dashboard.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Dashboard</a>
        
        <?php if ($is_approved): ?>
            <a href="<?php echo BASE_URL; ?>vendor/products.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">My Products</a>
            <a href="<?php echo BASE_URL; ?>vendor/orders.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Incoming Orders</a>
            <a href="<?php echo BASE_URL; ?>vendor/order_history.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Order History</a>
        <?php endif; ?>
        
        <a href="<?php echo BASE_URL; ?>vendor/profile.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Shop Profile</a>
        <hr class="border-secondary-100 my-2">
        <div class="px-3 py-2 text-xs font-semibold text-secondary-500">
            Account Status: <span class="<?php echo ($v_status==='Approved') ? 'text-emerald-600' : (($v_status==='Rejected') ? 'text-red-600' : 'text-amber-600'); ?>"><?php echo $v_status; ?></span>
        </div>
        <a href="<?php echo BASE_URL; ?>logout.php" class="bg-red-50 text-red-600 text-center block px-3 py-2.5 rounded-xl text-base font-medium">Log Out</a>
    </div>
</nav>
