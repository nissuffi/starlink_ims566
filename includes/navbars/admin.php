<?php
// Prevent direct access
if (basename($_SERVER['PHP_SELF']) == 'admin.php') {
    die('Direct access not permitted.');
}
?>
<nav class="bg-slate-900 border-b border-slate-800 sticky top-0 z-50 shadow-md no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="flex-shrink-0 flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-primary-600 flex items-center justify-center text-white font-bold text-xl font-outfit">S</div>
                    <span class="text-white font-extrabold font-outfit text-xl tracking-tight">Starlink2 <span class="text-xs font-semibold px-2 py-0.5 bg-slate-800 text-slate-300 rounded-md ml-1">Admin</span></span>
                </a>
                <div class="hidden sm:ml-8 sm:flex sm:space-x-6">
                    <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="border-transparent text-slate-300 hover:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Dashboard</a>
                    <a href="<?php echo BASE_URL; ?>admin/vendors.php" class="border-transparent text-slate-300 hover:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Vendors</a>
                    <a href="<?php echo BASE_URL; ?>admin/buyers.php" class="border-transparent text-slate-300 hover:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Buyers</a>
                    <a href="<?php echo BASE_URL; ?>admin/products.php" class="border-transparent text-slate-300 hover:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Products</a>
                    <a href="<?php echo BASE_URL; ?>admin/orders.php" class="border-transparent text-slate-300 hover:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Orders</a>
                    <a href="<?php echo BASE_URL; ?>admin/payments.php" class="border-transparent text-slate-300 hover:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Payments</a>
                    <a href="<?php echo BASE_URL; ?>admin/reports.php" class="border-transparent text-slate-300 hover:text-white inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium">Reports</a>
                </div>
            </div>
            <div class="hidden sm:ml-6 sm:flex sm:items-center sm:space-x-4">
                <a href="<?php echo BASE_URL; ?>logout.php" class="border border-slate-700 text-slate-300 hover:bg-slate-800 px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200">
                    <i class="fa-solid fa-right-from-bracket mr-1.5"></i>Log Out
                </a>
            </div>
            
            <!-- Mobile menu button -->
            <div class="flex items-center sm:hidden">
                <button id="menu-btn" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Mobile Menu -->
    <div id="mobile-menu" class="hidden sm:hidden border-b border-slate-800 bg-slate-900 flex-col px-4 pt-2 pb-4 space-y-1">
        <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="text-slate-300 hover:bg-slate-800 hover:text-white block px-3 py-2.5 rounded-xl text-base font-medium">Dashboard</a>
        <a href="<?php echo BASE_URL; ?>admin/vendors.php" class="text-slate-300 hover:bg-slate-800 hover:text-white block px-3 py-2.5 rounded-xl text-base font-medium">Vendors</a>
        <a href="<?php echo BASE_URL; ?>admin/buyers.php" class="text-slate-300 hover:bg-slate-800 hover:text-white block px-3 py-2.5 rounded-xl text-base font-medium">Buyers</a>
        <a href="<?php echo BASE_URL; ?>admin/products.php" class="text-slate-300 hover:bg-slate-800 hover:text-white block px-3 py-2.5 rounded-xl text-base font-medium">Products</a>
        <a href="<?php echo BASE_URL; ?>admin/orders.php" class="text-slate-300 hover:bg-slate-800 hover:text-white block px-3 py-2.5 rounded-xl text-base font-medium">Orders</a>
        <a href="<?php echo BASE_URL; ?>admin/payments.php" class="text-slate-300 hover:bg-slate-800 hover:text-white block px-3 py-2.5 rounded-xl text-base font-medium">Payments</a>
        <a href="<?php echo BASE_URL; ?>admin/reports.php" class="text-slate-300 hover:bg-slate-800 hover:text-white block px-3 py-2.5 rounded-xl text-base font-medium">Reports</a>
        <hr class="border-slate-800 my-2">
        <a href="<?php echo BASE_URL; ?>logout.php" class="bg-red-950 text-red-400 text-center block px-3 py-2.5 rounded-xl text-base font-medium">Log Out</a>
    </div>
</nav>
