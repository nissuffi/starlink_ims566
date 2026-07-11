<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('admin');

// Handle Ad Manual Approval POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve_ad') {
    $ad_id = (int)$_POST['ad_id'];
    
    // Fetch the ad details to know duration
    $stmt = $conn->prepare("SELECT duration_days, vendor_id, package_type FROM featured_ads WHERE ad_id = ? AND payment_status = 'Pending'");
    $stmt->bind_param("i", $ad_id);
    $stmt->execute();
    $ad_info = $stmt->get_result()->fetch_assoc();
    
    if ($ad_info) {
        $duration = (int)$ad_info['duration_days'];
        
        // Update featured_ads
        $update_stmt = $conn->prepare("
            UPDATE featured_ads 
            SET payment_status = 'Paid', 
                status = 'Active', 
                start_date = CURRENT_DATE(), 
                end_date = DATE_ADD(CURRENT_DATE(), INTERVAL ? DAY) 
            WHERE ad_id = ?");
        $update_stmt->bind_param("ii", $duration, $ad_id);
        
        if ($update_stmt->execute()) {
            // Log notification for vendor
            $notify_msg = "Your B2B exposure booster package (" . $ad_info['package_type'] . ") has been approved and activated by the administrator.";
            $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES ((SELECT user_id FROM vendors WHERE vendor_id = ?), ?, 0)");
            $notify_stmt->bind_param("is", $ad_info['vendor_id'], $notify_msg);
            $notify_stmt->execute();
            
            set_flash_message('success', "Advertisement #AD-{$ad_id} has been successfully approved and activated.");
        } else {
            set_flash_message('error', "Failed to activate advertisement.");
        }
    } else {
        set_flash_message('error', "Advertisement not found or already processed.");
    }
    header("Location: payments.php?tab=ads");
    exit;
}

$active_tab = isset($_GET['tab']) && $_GET['tab'] === 'ads' ? 'ads' : 'orders';

// Fetch order checkout payments (ToyyibPay)
$order_payments_query = "
    SELECT p.*, o.total_amount, o.commission_amount, o.vendor_amount, v.business_name as vendor_name, b.business_name as buyer_name
    FROM payments p
    JOIN orders o ON p.order_id = o.order_id
    JOIN vendors v ON o.vendor_id = v.vendor_id
    JOIN buyers b ON o.buyer_id = b.buyer_id
    ORDER BY p.payment_date DESC";
$order_payments_res = $conn->query($order_payments_query);

// Fetch advertiser package payments (All, prioritizing Pending first)
$ad_payments_query = "
    SELECT fa.*, v.business_name as vendor_name
    FROM featured_ads fa
    JOIN vendors v ON fa.vendor_id = v.vendor_id
    ORDER BY CASE WHEN fa.payment_status = 'Pending' THEN 1 ELSE 2 END, fa.created_at DESC";
$ad_payments_res = $conn->query($ad_payments_query);

$CUSTOM_PAGE_TITLE = "Monitor Payments & Revenue";
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <!-- Header tabs selector -->
    <div class="bg-white rounded-3xl border border-secondary-200 shadow-sm overflow-hidden flex flex-col md:flex-row justify-between items-stretch md:items-center">
        <div class="p-6">
            <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Financial Ledger</h1>
            <p class="text-secondary-500 text-sm mt-0.5">Track platform transaction payouts, commission gains, and advertiser revenue</p>
        </div>
        
        <div class="flex border-t md:border-t-0 border-secondary-100 bg-secondary-50">
            <a href="payments.php?tab=orders" class="px-6 py-6 text-sm font-bold font-outfit transition-all border-b-2 <?php echo $active_tab === 'orders' ? 'border-primary-600 text-primary-600 bg-white' : 'border-transparent text-secondary-500 hover:bg-secondary-100/50'; ?>">
                <i class="fa-solid fa-cart-flatbed mr-2"></i>Order Payments
            </a>
            <a href="payments.php?tab=ads" class="px-6 py-6 text-sm font-bold font-outfit transition-all border-b-2 <?php echo $active_tab === 'ads' ? 'border-primary-600 text-primary-600 bg-white' : 'border-transparent text-secondary-500 hover:bg-secondary-100/50'; ?>">
                <i class="fa-solid fa-rectangle-ad mr-2"></i>Advert Payments
            </a>
        </div>
    </div>

    <!-- Payments Ledger Table -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        
        <?php if ($active_tab === 'orders'): ?>
            <!-- Order Checkout Payments -->
            <?php if ($order_payments_res && $order_payments_res->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm text-secondary-700">
                        <thead>
                            <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                                <th class="py-4 px-6">Payment ID</th>
                                <th class="py-4 px-6">Order ID</th>
                                <th class="py-4 px-6">Bill Code</th>
                                <th class="py-4 px-6">Buyer Outlet</th>
                                <th class="py-4 px-6">Supplier Shop</th>
                                <th class="py-4 px-6">Gross Paid</th>
                                <th class="py-4 px-6">Commission (5%)</th>
                                <th class="py-4 px-6">Vendor Payout</th>
                                <th class="py-4 px-6">Payment Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-secondary-100">
                            <?php while ($p = $order_payments_res->fetch_assoc()): ?>
                                <tr class="hover:bg-secondary-50/50 transition-colors">
                                    <td class="py-4 px-6 font-semibold">#PAY-<?php echo $p['payment_id']; ?></td>
                                    <td class="py-4 px-6 font-medium">#ORD-<?php echo $p['order_id']; ?></td>
                                    <td class="py-4 px-6 font-mono text-xs text-secondary-500"><?php echo htmlspecialchars($p['bill_code']); ?></td>
                                    <td class="py-4 px-6"><?php echo htmlspecialchars($p['buyer_name']); ?></td>
                                    <td class="py-4 px-6 font-medium"><?php echo htmlspecialchars($p['vendor_name']); ?></td>
                                    <td class="py-4 px-6 font-bold text-secondary-900"><?php echo format_price($p['total_amount']); ?></td>
                                    <td class="py-4 px-6 font-extrabold text-red-500"><?php echo format_price($p['commission_amount']); ?></td>
                                    <td class="py-4 px-6 font-bold text-emerald-600"><?php echo format_price($p['vendor_amount']); ?></td>
                                    <td class="py-4 px-6 text-secondary-400 text-xs"><?php echo date('d M Y, h:i A', strtotime($p['payment_date'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-16">
                    <div class="w-16 h-16 bg-secondary-50 rounded-full flex items-center justify-center mx-auto mb-4 text-secondary-400">
                        <i class="fa-solid fa-file-circle-minus text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-secondary-800 text-lg mb-1">No payments recorded</h3>
                    <p class="text-secondary-500 text-sm">Completed order checkout payments will appear in this ledger.</p>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- Advert Subscription Payments -->
            <?php if ($ad_payments_res && $ad_payments_res->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm text-secondary-700">
                        <thead>
                            <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                                <th class="py-4 px-6">Ad ID</th>
                                <th class="py-4 px-6">Supplier Vendor</th>
                                <th class="py-4 px-6">Campaign Type</th>
                                <th class="py-4 px-6">Bill Code</th>
                                <th class="py-4 px-6">Price Paid</th>
                                <th class="py-4 px-6">Campaign Duration</th>
                                <th class="py-4 px-6">Campaign Timeline</th>
                                <th class="py-4 px-6">Status</th>
                                <th class="py-4 px-6 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-secondary-100">
                            <?php while ($ad = $ad_payments_res->fetch_assoc()): ?>
                                <tr class="hover:bg-secondary-50/50 transition-colors">
                                    <td class="py-4 px-6 font-semibold">#AD-<?php echo $ad['ad_id']; ?></td>
                                    <td class="py-4 px-6 font-bold text-secondary-850"><?php echo htmlspecialchars($ad['vendor_name']); ?></td>
                                    <td class="py-4 px-6">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-100">
                                            <?php echo htmlspecialchars($ad['package_type']); ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 font-mono text-xs text-secondary-500"><?php echo htmlspecialchars($ad['bill_code'] ?: 'PENDING MANUAL APPROVAL'); ?></td>
                                    <td class="py-4 px-6 font-black text-emerald-600"><?php echo format_price($ad['price']); ?></td>
                                    <td class="py-4 px-6 font-medium text-secondary-600"><?php echo $ad['duration_days']; ?> Days</td>
                                    <td class="py-4 px-6 text-secondary-400 text-xs">
                                        <?php if ($ad['status'] === 'Active'): ?>
                                            <span><?php echo date('d M Y', strtotime($ad['start_date'])); ?> &ndash; <?php echo date('d M Y', strtotime($ad['end_date'])); ?></span>
                                        <?php else: ?>
                                            <span class="text-secondary-400 font-semibold"><?php echo $ad['status']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider <?php
                                        echo ($ad['payment_status'] === 'Paid') ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-amber-50 text-amber-700 border border-amber-100';
                                        ?>">
                                            <?php echo $ad['payment_status']; ?>
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        <?php if ($ad['payment_status'] === 'Pending'): ?>
                                            <form method="POST" class="inline-block">
                                                <input type="hidden" name="action" value="approve_ad">
                                                <input type="hidden" name="ad_id" value="<?php echo $ad['ad_id']; ?>">
                                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3 py-1.5 rounded-xl text-xs transition-colors shadow-sm">
                                                    <i class="fa-solid fa-circle-check mr-1"></i> Approve
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-secondary-400 text-xs font-semibold"><i class="fa-solid fa-check-double mr-1 text-emerald-600"></i> Active</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-16">
                    <div class="w-16 h-16 bg-secondary-50 rounded-full flex items-center justify-center mx-auto mb-4 text-secondary-400">
                        <i class="fa-solid fa-rectangle-ad text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-secondary-800 text-lg mb-1">No ad payments</h3>
                    <p class="text-secondary-500 text-sm">Vendor exposure booster campaign payments will appear here.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
