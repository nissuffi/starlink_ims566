<?php
$pageTitle = "Buyer Dashboard";
$activePage = "dashboard";

include __DIR__ . '/includes/buyer_header.php';

$buyer_id = $_SESSION['buyer_id'];

// Get counts
$stats = [
    'total_orders' => 0,
    'pending_payment' => 0,
    'completed' => 0
];

// Total Orders
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM orders WHERE buyer_id = ?");
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$stats['total_orders'] = $stmt->get_result()->fetch_assoc()['cnt'];

// Pending Payment
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM orders WHERE buyer_id = ? AND payment_status = 'Pending'");
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$stats['pending_payment'] = $stmt->get_result()->fetch_assoc()['cnt'];

// Completed
$stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM orders WHERE buyer_id = ? AND order_status = 'Completed'");
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$stats['completed'] = $stmt->get_result()->fetch_assoc()['cnt'];

// Fetch recent orders
$orders_query = "
    SELECT o.*, v.business_name 
    FROM orders o 
    JOIN vendors v ON o.vendor_id = v.vendor_id 
    WHERE o.buyer_id = ? 
    ORDER BY o.order_date DESC 
    LIMIT 5";
$stmt = $conn->prepare($orders_query);
$stmt->bind_param("i", $buyer_id);
$stmt->execute();
$orders_res = $stmt->get_result();

// Badge class helper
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
?>

<!-- Hero Section -->
<section class="dashboard-hero">
    <div class="hero-content">
        <span class="hero-badge">
            <i class="fa-solid fa-cart-shopping"></i>
            Buyer Centre
        </span>
        <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
        <p>Source wholesale ingredients, track active orders, and view billing details for your business.</p>
        <div class="hero-actions">
            <a href="marketplace.php" class="btn primary-btn">
                <i class="fa-solid fa-store"></i>
                Browse Marketplace
            </a>
            <a href="orders.php" class="btn secondary-btn">
                <i class="fa-solid fa-receipt"></i>
                View My Orders
            </a>
        </div>
    </div>
</section>

<!-- Statistics Grid -->
<section class="summary-grid" style="margin-top: 24px;">
    <div class="summary-card">
        <div class="summary-icon blue">
            <i class="fa-solid fa-box"></i>
        </div>
        <div>
            <p>Total Orders Placed</p>
            <h3><?php echo number_format($stats['total_orders']); ?></h3>
            <span class="metric-note">Orders placed to date</span>
        </div>
    </div>

    <div class="summary-card">
        <div class="summary-icon orange">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div>
            <p>Pending Payments</p>
            <h3><?php echo number_format($stats['pending_payment']); ?></h3>
            <span class="metric-note">Awaiting FPX checkouts</span>
        </div>
    </div>

    <div class="summary-card">
        <div class="summary-icon green">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
            <p>Completed Deliveries</p>
            <h3><?php echo number_format($stats['completed']); ?></h3>
            <span class="metric-note">Successfully completed</span>
        </div>
    </div>
</section>

<!-- Recent Orders Table Card -->
<section class="card" style="margin-top: 24px;">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 16px;">
        <h3 class="card-title" style="margin: 0; font-size: 18px; font-weight: 700; color: #1e293b;">Recent Purchases</h3>
        <a href="orders.php" class="btn secondary-btn" style="padding: 6px 12px; font-size: 12px;">View All Orders</a>
    </div>

    <?php if ($orders_res->num_rows > 0): ?>
        <div class="table-container" style="margin-top: 16px; overflow-x: auto;">
            <table class="data-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b;">
                        <th style="padding: 12px 16px;">Order ID</th>
                        <th style="padding: 12px 16px;">Supplier</th>
                        <th style="padding: 12px 16px;">Order Date</th>
                        <th style="padding: 12px 16px;">Total Amount</th>
                        <th style="padding: 12px 16px;">Payment Status</th>
                        <th style="padding: 12px 16px;">Delivery Status</th>
                        <th style="padding: 12px 16px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody style="font-size: 13px; color: #334155;">
                    <?php while ($order = $orders_res->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f8fafc';" onmouseout="this.style.backgroundColor='transparent';">
                            <td style="padding: 16px; font-weight: 600;">#ORD-<?php echo $order['order_id']; ?></td>
                            <td style="padding: 16px; font-weight: 500; color: #1e293b;"><?php echo htmlspecialchars($order['business_name']); ?></td>
                            <td style="padding: 16px; color: #64748b;"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></td>
                            <td style="padding: 16px; font-weight: 700; color: #0f172a;"><?php echo format_price($order['total_amount']); ?></td>
                            <td style="padding: 16px;">
                                <span class="badge <?php echo badgeClass($order['payment_status']); ?>">
                                    <?php echo htmlspecialchars($order['payment_status']); ?>
                                </span>
                            </td>
                            <td style="padding: 16px;">
                                <span class="badge <?php echo badgeClass($order['order_status']); ?>">
                                    <?php echo htmlspecialchars($order['order_status']); ?>
                                </span>
                            </td>
                            <td style="padding: 16px; text-align: right;">
                                <div style="display: inline-flex; gap: 8px;">
                                    <?php if ($order['payment_status'] === 'Pending'): ?>
                                        <a href="payment.php?order_id=<?php echo $order['order_id']; ?>" class="btn primary-btn" style="padding: 6px 12px; font-size: 11px; font-weight: 700; background-color: #f97316; border-color: #ea580c;">
                                            Pay Now
                                        </a>
                                    <?php endif; ?>
                                    <a href="receipt.php?order_id=<?php echo $order['order_id']; ?>" class="btn secondary-btn" style="padding: 6px 12px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                        <i class="fa-solid fa-file-invoice"></i> Receipt
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 48px 16px;">
            <div style="width: 64px; height: 64px; background-color: #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #94a3b8;">
                <i class="fa-solid fa-basket-shopping" style="font-size: 24px;"></i>
            </div>
            <h4 style="margin: 0 0 4px; font-size: 16px; font-weight: 700; color: #1e293b;">No orders placed yet</h4>
            <p style="margin: 0 0 24px; font-size: 13px; color: #64748b;">Start sourcing fresh food items from local suppliers.</p>
            <a href="marketplace.php" class="btn primary-btn">Browse Marketplace</a>
        </div>
    <?php endif; ?>
</section>

<?php
include __DIR__ . '/includes/buyer_footer.php';
?>
