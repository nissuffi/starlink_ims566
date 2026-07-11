<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';
require_role('vendor');
$vendor_id = $_SESSION['vendor_id'];
// Retrieve order history (only Completed and Cancelled)
$orders_query = "
    SELECT o.*, b.business_name as buyer_name, u.full_name as buyer_contact 
    FROM orders o
    JOIN buyers b ON o.buyer_id = b.buyer_id
    JOIN users u ON b.user_id = u.user_id
    WHERE o.vendor_id = ? AND o.order_status IN ('Completed', 'Cancelled')
    ORDER BY o.order_date DESC";
$stmt = $conn->prepare($orders_query);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$history_res = $stmt->get_result();
$CUSTOM_PAGE_TITLE = "Order History";
include __DIR__ . '/../includes/header.php';
?>
<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-6 rounded-3xl border border-secondary-200 shadow-sm gap-4">
        <div>
            <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Order History</h1>
            <p class="text-secondary-500 text-sm mt-0.5">Audit log of completed deliveries and cancelled requests</p>
        </div>
        <a href="orders.php" class="text-primary-600 hover:text-primary-750 font-bold text-sm transition-colors">
            <i class="fa-solid fa-arrow-left mr-1.5"></i>Back to Active Orders
        </a>
    </div>
    <!-- History list -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        <?php if ($history_res->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">Order ID</th>
                            <th class="py-4 px-6">Buyer Outlet</th>
                            <th class="py-4 px-6">Order Date</th>
                            <th class="py-4 px-6">Gross Amount</th>
                            <th class="py-4 px-6">Commission (5%)</th>
                            <th class="py-4 px-6">Net Earnings</th>
                            <th class="py-4 px-6">Status</th>
                            <th class="py-4 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php while ($order = $history_res->fetch_assoc()): ?>
                            <tr class="hover:bg-secondary-50/50 transition-colors">
                                <td class="py-4 px-6 font-semibold">#ORD-<?php echo $order['order_id']; ?></td>
                                <td class="py-4 px-6">
                                    <span class="font-bold text-secondary-800"><?php echo htmlspecialchars($order['buyer_name']); ?></span>
                                    <span class="text-[10px] text-secondary-400 block">Attn: <?php echo htmlspecialchars($order['buyer_contact']); ?></span>
                                </td>
                                <td class="py-4 px-6"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></td>
                                <td class="py-4 px-6 font-semibold text-secondary-900"><?php echo format_price($order['total_amount']); ?></td>
                                <td class="py-4 px-6 font-semibold text-red-500"><?php echo format_price($order['commission_amount']); ?></td>
                                <td class="py-4 px-6 font-bold text-emerald-600"><?php echo format_price($order['vendor_amount']); ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider <?php 
                                        echo ($order['order_status'] === 'Completed') ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-red-50 text-red-700 border border-red-100';
                                    ?>">
                                        <?php echo $order['order_status']; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <a href="receipt.php?order_id=<?php echo $order['order_id']; ?>" class="inline-block border border-secondary-200 hover:bg-secondary-50 text-secondary-600 text-xs font-bold px-4 py-2 rounded-xl transition-all">
                                        <i class="fa-solid fa-file-invoice mr-1.5"></i>Receipt
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="w-16 h-16 bg-secondary-100 rounded-full flex items-center justify-center mx-auto mb-4 text-secondary-400">
                    <i class="fa-solid fa-clock-rotate-left text-2xl"></i>
                </div>
                <h3 class="font-bold text-secondary-800 text-lg mb-1">No history records</h3>
                <p class="text-secondary-500 text-sm">Completed deliveries or cancelled invoices will be archived here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
