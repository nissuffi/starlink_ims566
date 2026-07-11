<?php
$pageTitle = "My Orders";
$activePage = "orders";

include __DIR__ . '/includes/buyer_header.php';

$buyer_id = $_SESSION['buyer_id'];

// Handle order cancellation (only if status is Pending and unpaid)
if (isset($_POST['cancel_order_id'])) {
    $cancel_id = (int)$_POST['cancel_order_id'];
    $stmt = $conn->prepare("UPDATE orders SET order_status = 'Cancelled' WHERE order_id = ? AND buyer_id = ? AND order_status = 'Pending' AND payment_status != 'Paid'");
    $stmt->bind_param("ii", $cancel_id, $buyer_id);
    if ($stmt->execute()) {
        set_flash_message('success', "Order #ORD-{$cancel_id} has been cancelled.");
    } else {
        set_flash_message('error', "Failed to cancel order.");
    }
    header("Location: orders.php");
    exit;
}

// Retrieve filters
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';

// Build Query
$query = "
    SELECT o.*, v.business_name, v.business_state, v.user_id as vendor_user_id 
    FROM orders o 
    JOIN vendors v ON o.vendor_id = v.vendor_id 
    WHERE o.buyer_id = ?";

$bind_types = "i";
$bind_params = [$buyer_id];

if (!empty($status_filter)) {
    $query .= " AND o.order_status = ?";
    $bind_types .= "s";
    $bind_params[] = $status_filter;
}

$query .= " ORDER BY o.order_date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($bind_types, ...$bind_params);
$stmt->execute();
$orders_res = $stmt->get_result();

// Badge class helper
if (!function_exists('badgeClass')) {
    function badgeClass($status): string {
        $status = strtolower((string)$status);
        if (in_array($status, ["paid", "completed", "success", "successful", "approved"])) {
            return "completed";
        }
        if (in_array($status, ["pending", "unpaid", "waiting"])) {
            return "pending";
        }
        if (in_array($status, ["processing", "preparing", "accepted"])) {
            return "processing";
        }
        if (in_array($status, ["cancelled", "failed", "rejected"])) {
            return "cancelled";
        }
        return "processing";
    }
}
?>

<section class="card">
    <div class="card-header" style="display: flex; flex-direction: column; gap: 16px; border-bottom: 1px solid #e2e8f0; padding-bottom: 16px;">
        <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
            <h3 class="card-title" style="margin: 0; font-size: 18px; font-weight: 700; color: #1e293b;">Purchase History</h3>
        </div>
        
        <!-- Status Filters -->
        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
            <a href="orders.php" class="btn <?php echo empty($status_filter) ? 'primary-btn' : 'secondary-btn'; ?>" style="padding: 6px 12px; font-size: 11px; text-decoration: none;">
                All
            </a>
            <?php foreach (['Pending', 'Accepted', 'Preparing', 'Completed', 'Cancelled'] as $st): ?>
                <a href="orders.php?status=<?php echo $st; ?>" class="btn <?php echo $status_filter === $st ? 'primary-btn' : 'secondary-btn'; ?>" style="padding: 6px 12px; font-size: 11px; text-decoration: none;">
                    <?php echo $st; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Orders List -->
    <?php if ($orders_res->num_rows > 0): ?>
        <div style="display: flex; flex-direction: column; gap: 16px; margin-top: 20px;">
            <?php while ($order = $orders_res->fetch_assoc()): ?>
                <div style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; display: flex; flex-direction: row; justify-content: space-between; align-items: center; gap: 16px; transition: all 0.2s;" onmouseover="this.style.borderColor='#cbd5e1'; this.style.boxShadow='0 4px 6px -1px rgb(0 0 0 / 0.05)';" onmouseout="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <span style="font-size: 16px; font-weight: 700; color: #0f172a;">#ORD-<?php echo $order['order_id']; ?></span>
                            <span style="font-size: 12px; color: #94a3b8;"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></span>
                        </div>
                        
                        <div>
                            <p style="margin: 0; font-size: 14px; font-weight: 700; color: #334155;">
                                <i class="fa-solid fa-store" style="color: #10b981; margin-right: 6px;"></i>
                                <?php echo htmlspecialchars($order['business_name']); ?>
                            </p>
                            <p style="margin: 4px 0 0; font-size: 12px; color: #64748b;">
                                <i class="fa-solid fa-location-dot" style="margin-right: 6px; color: #94a3b8;"></i>
                                State: <?php echo htmlspecialchars($order['business_state']); ?>
                            </p>
                        </div>
                        
                        <!-- Badges -->
                        <div style="display: flex; gap: 8px; margin-top: 4px;">
                            <span class="badge <?php echo badgeClass($order['payment_status']); ?>" style="font-size: 10px; padding: 2px 8px;">
                                Payment: <?php echo $order['payment_status']; ?>
                            </span>
                            <span class="badge <?php echo badgeClass($order['order_status']); ?>" style="font-size: 10px; padding: 2px 8px;">
                                Delivery: <?php echo $order['order_status']; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 12px;">
                        <div style="text-align: right;">
                            <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.05em; display: block;">Total Amount</span>
                            <span style="font-size: 20px; font-weight: 800; color: #10b981;"><?php echo format_price($order['total_amount']); ?></span>
                        </div>
                        
                        <div style="display: inline-flex; gap: 8px;">
                            <?php if ($order['payment_status'] === 'Pending' && $order['order_status'] !== 'Cancelled'): ?>
                                <a href="payment.php?order_id=<?php echo $order['order_id']; ?>" class="btn primary-btn" style="padding: 6px 12px; font-size: 11px; font-weight: 700; background-color: #f97316; border-color: #ea580c; text-decoration: none;">
                                    <i class="fa-solid fa-credit-card" style="margin-right: 4px;"></i> Pay Now
                                </a>
                            <?php endif; ?>
                            
                            <a href="chats.php?with=<?php echo $order['vendor_user_id']; ?>" class="btn primary-btn" style="padding: 6px 12px; font-size: 11px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; background-color: #4f46e5; border-color: #4338ca; color: #ffffff;">
                                <i class="fa-solid fa-comments"></i> Chat Supplier
                            </a>

                            <a href="receipt.php?order_id=<?php echo $order['order_id']; ?>" class="btn secondary-btn" style="padding: 6px 12px; font-size: 11px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="fa-solid fa-file-invoice"></i> View Receipt
                            </a>
                            
                            <a href="order_track.php?order_id=<?php echo $order['order_id']; ?>" class="btn primary-btn" style="padding: 6px 12px; font-size: 11px; font-weight: 700; background-color: #10b981; border-color: #059669; color: white; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="fa-solid fa-map-location-dot"></i> Track Order
                            </a>
                            
                            <?php if ($order['order_status'] === 'Pending' && $order['payment_status'] !== 'Paid'): ?>
                                <form action="orders.php" method="POST" style="margin: 0;">
                                    <input type="hidden" name="cancel_order_id" value="<?php echo $order['order_id']; ?>">
                                    <button type="submit" onclick="return confirm('Are you sure you want to cancel order #ORD-<?php echo $order['order_id']; ?>?')" class="btn secondary-btn" style="padding: 6px 12px; font-size: 11px; color: #ef4444; border-color: #fca5a5; background-color: #fef2f2;">
                                        Cancel
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 48px 16px;">
            <div style="width: 64px; height: 64px; background-color: #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #94a3b8;">
                <i class="fa-solid fa-receipt" style="font-size: 24px;"></i>
            </div>
            <h4 style="margin: 0 0 4px; font-size: 16px; font-weight: 700; color: #1e293b;">No orders found</h4>
            <p style="margin: 0 0 24px; font-size: 13px; color: #64748b;">You haven't placed any orders in this category yet.</p>
        </div>
    <?php endif; ?>
</section>

<?php
include __DIR__ . '/includes/buyer_footer.php';
?>
