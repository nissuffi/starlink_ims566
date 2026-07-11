<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_login();

$ref_no = isset($_GET['ref_no']) ? sanitize_input($_GET['ref_no']) : '';
$is_ad = (strpos($ref_no, 'AD_') === 0);

$pageTitle = "Payment Failed";
$activePage = "orders";
include __DIR__ . '/includes/buyer_header.php';
?>

<div class="max-w-md mx-auto my-12 text-center">
    <div class="bg-white border border-secondary-200 p-8 rounded-3xl shadow-lg">
        <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="fa-solid fa-circle-xmark text-3xl"></i>
        </div>
        
        <h1 class="text-2xl font-extrabold font-outfit text-secondary-800 mb-2">Payment Failed / Cancelled</h1>
        <p class="text-secondary-500 text-sm mb-8 leading-relaxed">
            Your transaction was not completed. If money was deducted, ToyyibPay will automatically refund it within 24 hours. You can try the payment again.
        </p>
        
        <div class="space-y-3">
            <?php if ($is_ad): ?>
                <a href="<?php echo BASE_URL; ?>vendor/profile.php" class="block w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3.5 rounded-xl shadow-md transition-colors text-sm">
                    Return to Shop Profile
                </a>
            <?php else: ?>
                <a href="orders.php" class="block w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3.5 rounded-xl shadow-md transition-colors text-sm">
                    View My Orders
                </a>
            <?php endif; ?>
            
            <a href="marketplace.php" class="block w-full border border-secondary-200 text-secondary-650 hover:bg-secondary-50 font-semibold py-3.5 rounded-xl transition-colors text-sm">
                Return to Marketplace
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/buyer_footer.php'; ?>
