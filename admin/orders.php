<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('admin');

// Retrieve filter status
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';

// Build Query
$query = "
    SELECT o.*, b.business_name as buyer_name, v.business_name as vendor_name, u_b.full_name as buyer_contact 
    FROM orders o
    JOIN buyers b ON o.buyer_id = b.buyer_id
    JOIN users u_b ON b.user_id = u_b.user_id
    JOIN vendors v ON o.vendor_id = v.vendor_id";

if (!empty($status_filter)) {
    $query .= " WHERE o.order_status = ?";
}

$query .= " ORDER BY o.order_date DESC";

$stmt = $conn->prepare($query);
if (!empty($status_filter)) {
    $stmt->bind_param("s", $status_filter);
}
$stmt->execute();
$orders_res = $stmt->get_result();

$CUSTOM_PAGE_TITLE = "Monitor Orders";
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-6 rounded-3xl border border-secondary-200 shadow-sm gap-4">
        <div>
            <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Monitor System Orders</h1>
            <p class="text-secondary-500 text-sm mt-0.5">Track shipping lifecycles and transactions across all suppliers</p>
        </div>
        
        <!-- Status Filters -->
        <div class="flex flex-wrap gap-2">
            <a href="orders.php" class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?php echo empty($status_filter) ? 'bg-primary-600 text-white shadow-sm' : 'bg-secondary-100 text-secondary-600 hover:bg-secondary-200'; ?>">
                All Orders
            </a>
            <?php foreach (['Pending', 'Accepted', 'Preparing', 'Completed', 'Cancelled'] as $st): ?>
                <a href="orders.php?status=<?php echo $st; ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?php echo $status_filter === $st ? 'bg-primary-600 text-white shadow-sm' : 'bg-secondary-100 text-secondary-600 hover:bg-secondary-200'; ?>">
                    <?php echo $st; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Orders List Table -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        <?php if ($orders_res && $orders_res->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">Order ID</th>
                            <th class="py-4 px-6">Buyer Outlet</th>
                            <th class="py-4 px-6">Vendor Supplier</th>
                            <th class="py-4 px-6">Order Date</th>
                            <th class="py-4 px-6">Total Amount</th>
                            <th class="py-4 px-6">Commission (5%)</th>
                            <th class="py-4 px-6">Vendor Payout</th>
                            <th class="py-4 px-6">Payment</th>
                            <th class="py-4 px-6">Delivery Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php while ($o = $orders_res->fetch_assoc()): ?>
                            <tr class="hover:bg-secondary-50/50 transition-colors">
                                <td class="py-4 px-6 font-semibold">#ORD-<?php echo $o['order_id']; ?></td>
                                <td class="py-4 px-6">
                                    <span class="font-bold text-secondary-800 block"><?php echo htmlspecialchars($o['buyer_name']); ?></span>
                                    <span class="text-secondary-400 text-xs block">Contact: <?php echo htmlspecialchars($o['buyer_contact']); ?></span>
                                </td>
                                <td class="py-4 px-6 font-bold text-secondary-800"><?php echo htmlspecialchars($o['vendor_name']); ?></td>
                                <td class="py-4 px-6 text-secondary-400 text-xs"><?php echo date('d M Y, h:i A', strtotime($o['order_date'])); ?></td>
                                <td class="py-4 px-6 font-semibold text-secondary-900"><?php echo format_price($o['total_amount']); ?></td>
                                <td class="py-4 px-6 font-semibold text-red-500"><?php echo format_price($o['commission_amount']); ?></td>
                                <td class="py-4 px-6 font-bold text-emerald-600"><?php echo format_price($o['vendor_amount']); ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?php 
                                        echo ($o['payment_status'] === 'Paid') ? 'bg-emerald-50 text-emerald-700' : 
                                             (($o['payment_status'] === 'Failed') ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700');
                                    ?>">
                                        <?php echo $o['payment_status']; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider <?php 
                                        echo ($o['order_status'] === 'Completed') ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 
                                             (($o['order_status'] === 'Cancelled') ? 'bg-red-50 text-red-700 border border-red-100' : 'bg-blue-50 text-blue-700 border border-blue-100');
                                    ?>">
                                        <?php echo $o['order_status']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="w-16 h-16 bg-secondary-50 rounded-full flex items-center justify-center mx-auto mb-4 text-secondary-400">
                    <i class="fa-solid fa-list-check text-2xl"></i>
                </div>
                <h3 class="font-bold text-secondary-800 text-lg mb-1">No orders found</h3>
                <p class="text-secondary-500 text-sm">There are no wholesale orders listed in the system matching this filter.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
