<?php
// Prevent direct access
if (basename($_SERVER['PHP_SELF']) == 'buyer.php') {
    die('Direct access not permitted.');
}
$cart_count = get_cart_count();
?>
<nav class="bg-white border-b border-secondary-200 sticky top-0 z-50 shadow-sm no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <a href="<?php echo BASE_URL; ?>buyer/dashboard.php" class="flex-shrink-0 flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-primary-600 flex items-center justify-center text-white font-bold text-xl font-outfit">S</div>
                    <span class="text-secondary-800 font-extrabold font-outfit text-xl tracking-tight">Starlink2</span>
                </a>
                <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                    <a href="<?php echo BASE_URL; ?>buyer/dashboard.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Dashboard</a>
                    <a href="<?php echo BASE_URL; ?>buyer/marketplace.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Marketplace</a>
                    <a href="<?php echo BASE_URL; ?>buyer/orders.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">My Orders</a>
                </div>
            </div>
            <div class="hidden sm:ml-6 sm:flex sm:items-center sm:space-x-4">
                <!-- Cart Link with Badge -->
                <a href="<?php echo BASE_URL; ?>buyer/cart.php" class="relative text-secondary-600 hover:text-primary-600 p-2 rounded-xl">
                    <i class="fa-solid fa-cart-shopping text-lg"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-accent-orange rounded-full">
                            <?php echo $cart_count; ?>
                        </span>
                    <?php endif; ?>
                </a>
                
                <!-- Profile -->
                <a href="<?php echo BASE_URL; ?>buyer/profile.php" class="text-secondary-600 hover:text-primary-600 px-3 py-2 rounded-xl text-sm font-medium">
                    <i class="fa-solid fa-user mr-1.5"></i>Profile
                </a>
                
                <!-- Logout -->
                <a href="<?php echo BASE_URL; ?>logout.php" class="border border-secondary-200 text-secondary-600 hover:bg-secondary-50 px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200">
                    <i class="fa-solid fa-right-from-bracket mr-1.5"></i>Log Out
                </a>
            </div>
            
            <!-- Mobile menu button -->
            <div class="flex items-center sm:hidden">
                <a href="<?php echo BASE_URL; ?>buyer/cart.php" class="relative text-secondary-600 hover:text-primary-600 p-2 rounded-xl mr-2">
                    <i class="fa-solid fa-cart-shopping text-lg"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="absolute top-0 right-0 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-accent-orange rounded-full">
                            <?php echo $cart_count; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <button id="menu-btn" class="inline-flex items-center justify-center p-2 rounded-xl text-secondary-500 hover:text-secondary-700 hover:bg-secondary-100 focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Mobile Menu -->
    <div id="mobile-menu" class="hidden sm:hidden border-b border-secondary-200 bg-white flex-col px-4 pt-2 pb-4 space-y-1">
        <a href="<?php echo BASE_URL; ?>buyer/dashboard.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>buyer/marketplace.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Marketplace</a>
        <a href="<?php echo BASE_URL; ?>buyer/orders.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">My Orders</a>
        <a href="<?php echo BASE_URL; ?>buyer/profile.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Profile</a>
        <hr class="border-secondary-100 my-2">
        <a href="<?php echo BASE_URL; ?>logout.php" class="bg-red-50 text-red-600 text-center block px-3 py-2.5 rounded-xl text-base font-medium">Log Out</a>
    </div>
</nav>
