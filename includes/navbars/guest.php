<?php
// Prevent direct access
if (basename($_SERVER['PHP_SELF']) == 'guest.php') {
    die('Direct access not permitted.');
}
?>
<nav class="bg-white border-b border-secondary-200 sticky top-0 z-50 shadow-sm no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <a href="<?php echo BASE_URL; ?>index.php" class="flex-shrink-0 flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-primary-600 flex items-center justify-center text-white font-bold text-xl font-outfit">S</div>
                    <span class="text-secondary-800 font-extrabold font-outfit text-xl tracking-tight">Starlink2</span>
                </a>
                <div class="hidden sm:ml-8 sm:flex sm:space-x-8">
                    <a href="<?php echo BASE_URL; ?>index.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Home</a>
                    <a href="<?php echo BASE_URL; ?>buyer/marketplace.php" class="border-transparent text-secondary-500 hover:border-primary-500 hover:text-primary-600 inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Marketplace</a>
                </div>
            </div>
            <div class="hidden sm:ml-6 sm:flex sm:items-center sm:space-x-4">
                <a href="<?php echo BASE_URL; ?>login.php" class="text-secondary-600 hover:text-primary-600 px-3 py-2 rounded-xl text-sm font-medium">Log In</a>
                <a href="<?php echo BASE_URL; ?>register.php" class="bg-primary-600 hover:bg-primary-750 text-white px-5 py-2.5 rounded-xl text-sm font-medium shadow-sm transition-all duration-200">Register</a>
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
        <a href="<?php echo BASE_URL; ?>index.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Home</a>
        <a href="<?php echo BASE_URL; ?>buyer/marketplace.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Marketplace</a>
        <hr class="border-secondary-100 my-2">
        <a href="<?php echo BASE_URL; ?>login.php" class="text-secondary-600 hover:bg-secondary-50 hover:text-primary-600 block px-3 py-2.5 rounded-xl text-base font-medium">Log In</a>
        <a href="<?php echo BASE_URL; ?>register.php" class="bg-primary-600 text-white text-center block px-3 py-2.5 rounded-xl text-base font-medium shadow-sm">Register</a>
    </div>
</nav>
