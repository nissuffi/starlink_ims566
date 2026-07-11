<?php
ob_start();
$pageTitle = "Vendor Analytics Dashboard";
$activePage = "dashboard";
$extraHead = '
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
';
include "includes/vendor_header.php";
date_default_timezone_set("Asia/Kuala_Lumpur");
?>
<?php
/* =========================
   HELPER FUNCTIONS
========================= */
function tableExists(PDO $pdo, string $table): bool
{
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE :table_name");
        $stmt->execute([
            ":table_name" => $table
        ]);
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}
function columnExists(PDO $pdo, string $table, string $column): bool
{
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return false;
    }
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE :column_name");
        $stmt->execute([
            ":column_name" => $column
        ]);
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}
function fetchValue(PDO $pdo, string $sql, array $params = [], $default = 0)
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value !== false && $value !== null ? $value : $default;
    } catch (Throwable $e) {
        return $default;
    }
}
function fetchRows(PDO $pdo, string $sql, array $params = []): array
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}
function moneyFormat($amount): string
{
    return "RM " . number_format((float) $amount, 2);
}
function badgeClass($status): string
{
    $status = strtolower((string) $status);
    if (in_array($status, ["paid", "completed", "success", "successful", "available"])) {
        return "completed";
    }
    if (in_array($status, ["pending", "unpaid", "waiting"])) {
        return "pending";
    }
    if (in_array($status, ["processing", "running", "approved"])) {
        return "processing";
    }
    if (in_array($status, ["cancelled", "canceled", "failed", "rejected", "out of stock"])) {
        return "cancelled";
    }
    return "processing";
}
/* =========================
   DATE FILTER
========================= */
$validRanges = ["today", "week", "month", "year", "custom"];
$range = $_GET['range'] ?? "month";
if (!in_array($range, $validRanges)) {
    $range = "month";
}
$customStart = $_GET['start_date'] ?? "";
$customEnd = $_GET['end_date'] ?? "";
$today = new DateTime("today");
switch ($range) {
    case "today":
        $startDate = new DateTime("today");
        $endDate = new DateTime("tomorrow");
        $dateLabel = $startDate->format("d M Y");
        break;
    case "week":
        $startDate = new DateTime("monday this week");
        $endDate = clone $startDate;
        $endDate->modify("+7 days");
        $dateLabel = $startDate->format("d M Y") . " - " . (clone $endDate)->modify("-1 day")->format("d M Y");
        break;
    case "year":
        $startDate = new DateTime("first day of january this year");
        $endDate = clone $startDate;
        $endDate->modify("+1 year");
        $dateLabel = $startDate->format("d M Y") . " - " . (clone $endDate)->modify("-1 day")->format("d M Y");
        break;
    case "custom":
        try {
            $startDate = new DateTime($customStart);
            $endDate = new DateTime($customEnd);
            $endDate->modify("+1 day");
            $dateLabel = $startDate->format("d M Y") . " - " . (clone $endDate)->modify("-1 day")->format("d M Y");
        } catch (Throwable $e) {
            $range = "month";
            $startDate = new DateTime("first day of this month");
            $endDate = new DateTime("first day of next month");
            $dateLabel = $startDate->format("d M Y") . " - " . (clone $endDate)->modify("-1 day")->format("d M Y");
        }
        break;
    case "month":
    default:
        $startDate = new DateTime("first day of this month");
        $endDate = new DateTime("first day of next month");
        $dateLabel = $startDate->format("d M Y") . " - " . (clone $endDate)->modify("-1 day")->format("d M Y");
        break;
}
$dateParams = [
    ":start_date" => $startDate->format("Y-m-d 00:00:00"),
    ":end_date" => $endDate->format("Y-m-d 00:00:00")
];
/* =========================
   TABLE CHECKS
========================= */
$hasVendors = tableExists($pdo, "vendors");
$hasProducts = tableExists($pdo, "products");
$hasOrders = tableExists($pdo, "orders");
$hasOrderDetails = tableExists($pdo, "order_details");
$hasPayments = tableExists($pdo, "payments");
$hasCategories = tableExists($pdo, "categories");
$hasBuyers = tableExists($pdo, "buyers");
$vendor = null;
$vendorId = 0;
if ($hasVendors) {
    $vendorRows = fetchRows(
        $pdo,
        "SELECT * FROM vendors WHERE user_id = :user_id LIMIT 1",
        [
            ":user_id" => $_SESSION['user_id']
        ]
    );
    $vendor = $vendorRows[0] ?? null;
    $vendorId = $vendor ? (int) $vendor['vendor_id'] : 0;
}
$hasVendorRecord = $vendorId > 0;
$walletBalance = 0.00;
$walletTransactions = [];
$withdrawalError = null;
$withdrawalSuccess = null;

if ($hasVendorRecord) {
    // Lazy initialize wallet
    $wallet_init = $pdo->prepare("INSERT IGNORE INTO merchant_wallets (vendor_id, balance) VALUES (:vendor_id, 0.00)");
    $wallet_init->execute([":vendor_id" => $vendorId]);
    
    // Fetch wallet balance
    $walletBalance = fetchValue(
        $pdo,
        "SELECT balance FROM merchant_wallets WHERE vendor_id = :vendor_id",
        [":vendor_id" => $vendorId],
        0.00
    );
    
    // Handle order status update from dashboard
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order_status') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';
        $allowedStatuses = ['Pending', 'Accepted', 'Preparing', 'Completed', 'Cancelled'];
        if ($orderId > 0 && in_array($newStatus, $allowedStatuses)) {
            $upd = $pdo->prepare("UPDATE orders SET order_status = :status WHERE order_id = :oid AND vendor_id = :vid");
            $upd->execute([":status" => $newStatus, ":oid" => $orderId, ":vid" => $vendorId]);
            // If completed, deposit earnings into vendor wallet
            if ($newStatus === 'Completed') {
                $orderRow = fetchRows($pdo, "SELECT vendor_amount, order_id FROM orders WHERE order_id = :oid", [":oid" => $orderId]);
                if (!empty($orderRow)) {
                    $earnAmt = (float)$orderRow[0]['vendor_amount'];
                    $pdo->prepare("INSERT IGNORE INTO merchant_wallets (vendor_id, balance) VALUES (:vid, 0.00)")->execute([":vid" => $vendorId]);
                    $pdo->prepare("UPDATE merchant_wallets SET balance = balance + :amt WHERE vendor_id = :vid")->execute([":amt" => $earnAmt, ":vid" => $vendorId]);
                    $invNum = 'INV/' . date('Y') . '/' . str_pad($orderId, 7, '0', STR_PAD_LEFT);
                    $pdo->prepare("INSERT INTO wallet_transactions (vendor_id, amount, type, status, description) VALUES (:vid, :amt, 'Deposit', 'Approved', :desc)")->execute([":vid" => $vendorId, ":amt" => $earnAmt, ":desc" => "Earnings from B2B Order $invNum"]);
                    // Refresh wallet balance
                    $walletBalance = (float)fetchValue($pdo, "SELECT balance FROM merchant_wallets WHERE vendor_id = :vid", [":vid" => $vendorId], 0.00);
                }
            }
        }
        header("Location: dashboard.php");
        exit();
    }

    // Handle withdrawal submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'withdraw') {
        $withdrawAmount = (float)($_POST['withdraw_amount'] ?? 0);
        
        // Fetch bank details
        $v_profile = fetchRows($pdo, "SELECT bank_name, bank_account_no FROM vendors WHERE vendor_id = :vendor_id", [":vendor_id" => $vendorId]);
        $has_bank = !empty($v_profile) && !empty($v_profile[0]['bank_name']) && !empty($v_profile[0]['bank_account_no']);
        
        if (!$has_bank) {
            $withdrawalError = "Please set up your Bank Payout Details in the <a href='edit_profile.php' style='text-decoration: underline; font-weight: bold;'>Business Profile</a> first.";
        } elseif ($withdrawAmount <= 0) {
            $withdrawalError = "Please enter a valid withdrawal amount greater than zero.";
        } elseif ($withdrawAmount > $walletBalance) {
            $withdrawalError = "Insufficient wallet balance. You can only withdraw up to " . moneyFormat($walletBalance);
        } else {
            $pdo->beginTransaction();
            try {
                // Deduct balance
                $deduct_stmt = $pdo->prepare("UPDATE merchant_wallets SET balance = balance - :amount WHERE vendor_id = :vendor_id");
                $deduct_stmt->execute([
                    ":amount" => $withdrawAmount,
                    ":vendor_id" => $vendorId
                ]);
                
                // Insert pending withdrawal transaction
                $desc = "Withdrawal request to " . $v_profile[0]['bank_name'] . " (" . $v_profile[0]['bank_account_no'] . ")";
                $ins_stmt = $pdo->prepare("INSERT INTO wallet_transactions (vendor_id, amount, type, status, description) VALUES (:vendor_id, :amount, 'Withdrawal', 'Pending', :description)");
                $ins_stmt->execute([
                    ":vendor_id" => $vendorId,
                    ":amount" => $withdrawAmount,
                    ":description" => $desc
                ]);
                
                $pdo->commit();
                $withdrawalSuccess = "Withdrawal request of " . moneyFormat($withdrawAmount) . " submitted successfully! Admin will process the transfer soon.";
                
                // Re-fetch balance
                $walletBalance -= $withdrawAmount;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $withdrawalError = "Database error: " . $e->getMessage();
            }
        }
    }
    
    // Fetch recent transactions
    $walletTransactions = fetchRows(
        $pdo,
        "SELECT * FROM wallet_transactions WHERE vendor_id = :vendor_id ORDER BY created_at DESC LIMIT 5",
        [":vendor_id" => $vendorId]
    );
}

$revenueColumn = "total_amount";
if ($hasOrders && columnExists($pdo, "orders", "vendor_amount")) {
    $revenueColumn = "vendor_amount";
}
$stockColumn = null;
if ($hasProducts && columnExists($pdo, "products", "stock_quantity")) {
    $stockColumn = "stock_quantity";
} elseif ($hasProducts && columnExists($pdo, "products", "stock")) {
    $stockColumn = "stock";
}
/* =========================
   SUMMARY ANALYTICS
========================= */
$baseParams = array_merge([
    ":vendor_id" => $vendorId
], $dateParams);
$totalProducts = 0;
$totalOrders = 0;
$pendingOrders = 0;
$totalRevenue = 0;
$paidAmount = 0;
$pendingAmount = 0;
$lowStockCount = 0;
if ($hasVendorRecord && $hasProducts) {
    $totalProducts = fetchValue(
        $pdo,
        "SELECT COUNT(*) 
         FROM products 
         WHERE vendor_id = :vendor_id",
        [
            ":vendor_id" => $vendorId
        ]
    );
}
if ($hasVendorRecord && $hasOrders) {
    $totalOrders = fetchValue(
        $pdo,
        "SELECT COUNT(*) 
         FROM orders o
         WHERE o.vendor_id = :vendor_id
         AND o.order_date >= :start_date
         AND o.order_date < :end_date",
        $baseParams
    );
    $pendingOrders = fetchValue(
        $pdo,
        "SELECT COUNT(*) 
         FROM orders o
         WHERE o.vendor_id = :vendor_id
         AND LOWER(o.order_status) = 'pending'
         AND o.order_date >= :start_date
         AND o.order_date < :end_date",
        $baseParams
    );
    $totalRevenue = fetchValue(
        $pdo,
        "SELECT COALESCE(SUM(o.$revenueColumn), 0)
         FROM orders o
         WHERE o.vendor_id = :vendor_id
         AND LOWER(o.payment_status) IN ('paid', 'completed', 'success', 'successful')
         AND o.order_date >= :start_date
         AND o.order_date < :end_date",
        $baseParams
    );
    $paidAmount = fetchValue(
        $pdo,
        "SELECT COALESCE(SUM(o.$revenueColumn), 0)
         FROM orders o
         WHERE o.vendor_id = :vendor_id
         AND LOWER(o.payment_status) IN ('paid', 'completed', 'success', 'successful')
         AND o.order_date >= :start_date
         AND o.order_date < :end_date",
        $baseParams
    );
    $pendingAmount = fetchValue(
        $pdo,
        "SELECT COALESCE(SUM(o.$revenueColumn), 0)
         FROM orders o
         WHERE o.vendor_id = :vendor_id
         AND LOWER(o.payment_status) IN ('pending', 'unpaid', 'waiting', 'processing')
         AND o.order_date >= :start_date
         AND o.order_date < :end_date",
        $baseParams
    );
}
if ($hasVendorRecord && $hasProducts && $stockColumn !== null) {
    $lowStockCount = fetchValue(
        $pdo,
        "SELECT COUNT(*)
         FROM products
         WHERE vendor_id = :vendor_id
         AND `$stockColumn` < 10",
        [
            ":vendor_id" => $vendorId
        ]
    );
}
/* =========================
   MONTHLY SALES CHART
========================= */
$monthlyLabels = [];
$monthlySales = [];
$monthMap = [];
if ($hasVendorRecord && $hasOrders) {
    $monthStart = new DateTime("first day of this month");
    $monthStart->modify("-11 months");
    $monthRows = fetchRows(
        $pdo,
        "SELECT 
            DATE_FORMAT(o.order_date, '%Y-%m') AS sales_month,
            COALESCE(SUM(o.$revenueColumn), 0) AS total_sales
         FROM orders o
         WHERE o.vendor_id = :vendor_id
         AND LOWER(o.payment_status) IN ('paid', 'completed', 'success', 'successful')
         AND o.order_date >= :month_start
         GROUP BY sales_month
         ORDER BY sales_month ASC",
        [
            ":vendor_id" => $vendorId,
            ":month_start" => $monthStart->format("Y-m-d 00:00:00")
        ]
    );
    foreach ($monthRows as $row) {
        $monthMap[$row['sales_month']] = (float) $row['total_sales'];
    }
}
for ($i = 11; $i >= 0; $i--) {
    $month = new DateTime("first day of this month");
    $month->modify("-$i months");
    $key = $month->format("Y-m");
    $monthlyLabels[] = $month->format("M Y");
    $monthlySales[] = $monthMap[$key] ?? 0;
}
/* =========================
   ORDERS BY STATUS
========================= */
$orderStatusLabels = [];
$orderStatusData = [];
if ($hasVendorRecord && $hasOrders) {
    $statusRows = fetchRows(
        $pdo,
        "SELECT 
            COALESCE(NULLIF(o.order_status, ''), 'Unknown') AS order_status,
            COUNT(*) AS total_status
         FROM orders o
         WHERE o.vendor_id = :vendor_id
         AND o.order_date >= :start_date
         AND o.order_date < :end_date
         GROUP BY o.order_status",
        $baseParams
    );
    foreach ($statusRows as $row) {
        $orderStatusLabels[] = ucfirst($row['order_status']);
        $orderStatusData[] = (int) $row['total_status'];
    }
}
/* =========================
   TOP SELLING PRODUCTS
========================= */
$topProducts = [];
if ($hasVendorRecord && $hasOrders && $hasOrderDetails && $hasProducts) {
    $topProducts = fetchRows(
        $pdo,
        "SELECT 
            p.product_name,
            COALESCE(SUM(od.quantity), 0) AS total_sold
         FROM order_details od
         INNER JOIN orders o ON od.order_id = o.order_id
         INNER JOIN products p ON od.product_id = p.product_id
         WHERE o.vendor_id = :vendor_id
         AND o.order_date >= :start_date
         AND o.order_date < :end_date
         GROUP BY p.product_id, p.product_name
         ORDER BY total_sold DESC
         LIMIT 5",
        $baseParams
    );
}
$topProductLabels = [];
$topProductData = [];
foreach ($topProducts as $product) {
    $topProductLabels[] = $product['product_name'];
    $topProductData[] = (int) $product['total_sold'];
}
/* =========================
   REVENUE BY CATEGORY
========================= */
$categoryLabels = [];
$categoryRevenue = [];
if ($hasVendorRecord && $hasOrders && $hasOrderDetails && $hasProducts && $hasCategories) {
    $categoryRows = fetchRows(
        $pdo,
        "SELECT 
            c.category_name,
            COALESCE(SUM(od.subtotal), 0) AS total_revenue
         FROM order_details od
         INNER JOIN orders o ON od.order_id = o.order_id
         INNER JOIN products p ON od.product_id = p.product_id
         INNER JOIN categories c ON p.category_id = c.category_id
         WHERE o.vendor_id = :vendor_id
         AND LOWER(o.payment_status) IN ('paid', 'completed', 'success', 'successful')
         AND o.order_date >= :start_date
         AND o.order_date < :end_date
         GROUP BY c.category_id, c.category_name
         ORDER BY total_revenue DESC",
        $baseParams
    );
    foreach ($categoryRows as $row) {
        $categoryLabels[] = $row['category_name'];
        $categoryRevenue[] = (float) $row['total_revenue'];
    }
}
/* =========================
   RECENT ORDERS
========================= */
$recentOrders = [];
if ($hasVendorRecord && $hasOrders) {
    if ($hasBuyers) {
        $recentOrders = fetchRows(
            $pdo,
            "SELECT 
                o.order_id,
                o.order_date,
                o.total_amount,
                o.$revenueColumn AS vendor_revenue,
                o.payment_status,
                o.order_status,
                COALESCE(u.full_name, b.business_name, 'Unknown Buyer') AS buyer_name
             FROM orders o
             LEFT JOIN buyers b ON o.buyer_id = b.buyer_id
             LEFT JOIN users u ON b.user_id = u.user_id
             WHERE o.vendor_id = :vendor_id
             ORDER BY o.order_date DESC
             LIMIT 5",
            [
                ":vendor_id" => $vendorId
            ]
        );
    } else {
        $recentOrders = fetchRows(
            $pdo,
            "SELECT 
                o.order_id,
                o.order_date,
                o.total_amount,
                o.$revenueColumn AS vendor_revenue,
                o.payment_status,
                o.order_status,
                'Unknown Buyer' AS buyer_name
             FROM orders o
             WHERE o.vendor_id = :vendor_id
             ORDER BY o.order_date DESC
             LIMIT 5",
            [
                ":vendor_id" => $vendorId
            ]
        );
    }
}
/* =========================
   LOW STOCK PRODUCTS
========================= */
$lowStockProducts = [];
if ($hasVendorRecord && $hasProducts && $stockColumn !== null) {
    $lowStockProducts = fetchRows(
        $pdo,
        "SELECT 
            product_name,
            `$stockColumn` AS stock_amount,
            status
         FROM products
         WHERE vendor_id = :vendor_id
         AND `$stockColumn` < 10
         ORDER BY `$stockColumn` ASC
         LIMIT 5",
        [
            ":vendor_id" => $vendorId
        ]
    );
}
/* =========================
   LOCATION DATA
========================= */
$businessName = $vendor['business_name'] ?? "Vendor Business";
$businessAddress = $vendor['business_address'] ?? "";
$businessState = $vendor['business_state'] ?? "";
$businessDescription = $vendor['business_description'] ?? "";
$fullLocation = trim($businessAddress . ", " . $businessState . ", Malaysia");
?>
<?php if (isset($withdrawalError) && $withdrawalError): ?>
    <div class="panel" style="background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; padding: 15px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; margin-left: 20px; margin-right: 20px;">
        <i class="fa-solid fa-circle-xmark mr-1.5"></i><?php echo $withdrawalError; ?>
    </div>
<?php endif; ?>
<?php if (isset($withdrawalSuccess) && $withdrawalSuccess): ?>
    <div class="panel" style="background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; padding: 15px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; margin-left: 20px; margin-right: 20px;">
        <i class="fa-solid fa-circle-check mr-1.5"></i><?php echo $withdrawalSuccess; ?>
    </div>
<?php endif; ?>
<?php if (!$hasVendorRecord): ?>
    <section class="alert-box dashboard-alert">
        Your vendor record was not found. Make sure this logged-in user exists in the <strong>vendors</strong> table.
    </section>
<?php endif; ?>
<section class="dashboard-hero">
    <div class="hero-content">
        <span class="hero-badge">
            <i class="fa-solid fa-chart-line"></i>
            Vendor Analytics
        </span>
        <h2>
            Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        </h2>
        <p>
            Track your sales, orders, products, payments, and business performance in one dashboard.
        </p>
        <div class="hero-actions">
            <a href="add_product.php" class="btn primary-btn">
                <i class="fa-solid fa-plus"></i>
                Add Product
            </a>
            <a href="orders.php" class="btn secondary-btn">
                <i class="fa-solid fa-receipt"></i>
                View Orders
            </a>
        </div>
    </div>
    <form method="GET" class="dashboard-filter-form">
        <label>Analytics Period</label>
        <select name="range" id="rangeSelect">
            <option value="today" <?php echo $range === "today" ? "selected" : ""; ?>>Today</option>
            <option value="week" <?php echo $range === "week" ? "selected" : ""; ?>>This Week</option>
            <option value="month" <?php echo $range === "month" ? "selected" : ""; ?>>This Month</option>
            <option value="year" <?php echo $range === "year" ? "selected" : ""; ?>>This Year</option>
            <option value="custom" <?php echo $range === "custom" ? "selected" : ""; ?>>Custom Date</option>
        </select>
        <div class="custom-date-fields" id="customDateFields">
            <input 
                type="date" 
                name="start_date" 
                value="<?php echo htmlspecialchars($customStart); ?>"
            >
            <input 
                type="date" 
                name="end_date" 
                value="<?php echo htmlspecialchars($customEnd); ?>"
            >
        </div>
        <button type="submit" class="btn primary-btn">
            <i class="fa-solid fa-filter"></i>
            Apply
        </button>
        <p class="date-label">
            Showing: <?php echo htmlspecialchars($dateLabel); ?>
        </p>
    </form>
</section>
<section class="summary-grid analytics-summary-grid">
    <div class="summary-card analytics-card">
        <div class="summary-icon blue">
            <i class="fa-solid fa-box-open"></i>
        </div>
        <div>
            <p>Total Products</p>
            <h3><?php echo number_format($totalProducts); ?></h3>
            <span class="metric-note">All products under your business</span>
        </div>
    </div>
    <div class="summary-card analytics-card">
        <div class="summary-icon green">
            <i class="fa-solid fa-receipt"></i>
        </div>
        <div>
            <p>Total Orders</p>
            <h3><?php echo number_format($totalOrders); ?></h3>
            <span class="metric-note">Based on selected period</span>
        </div>
    </div>
    <div class="summary-card analytics-card">
        <div class="summary-icon orange">
            <i class="fa-solid fa-clock"></i>
        </div>
        <div>
            <p>Pending Orders</p>
            <h3><?php echo number_format($pendingOrders); ?></h3>
            <span class="metric-note">Orders waiting for action</span>
        </div>
    </div>
    <div class="summary-card analytics-card">
        <div class="summary-icon emerald" style="background: #ecfdf5; color: #059669;">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <div>
            <p>Wallet Balance</p>
            <h3><?php echo moneyFormat($walletBalance); ?></h3>
            <button onclick="openWithdrawModal()" class="btn primary-btn" style="background: #059669; color: #ffffff; border: none; font-size: 11px; padding: 6px 12px; border-radius: 8px; font-weight: 700; margin-top: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">
                <i class="fa-solid fa-money-bill-transfer"></i>Withdraw Funds
            </button>
        </div>
    </div>
    <div class="summary-card analytics-card">
        <div class="summary-icon purple">
            <i class="fa-solid fa-money-bill-wave"></i>
        </div>
        <div>
            <p>Total Revenue</p>
            <h3><?php echo moneyFormat($totalRevenue); ?></h3>
            <span class="metric-note">Paid revenue only</span>
        </div>
    </div>
</section>
<section class="analytics-grid">
    <div class="panel chart-panel wide-chart">
        <div class="panel-header">
            <div>
                <h2>Sales by Month</h2>
                <p class="panel-subtitle">Revenue trend for the last 12 months</p>
            </div>
        </div>
        <div class="chart-box">
            <canvas id="monthlySalesChart"></canvas>
        </div>
    </div>
    <div class="panel chart-panel">
        <div class="panel-header">
            <div>
                <h2>Orders by Status</h2>
                <p class="panel-subtitle">Order status breakdown</p>
            </div>
        </div>
        <div class="chart-box small-chart-box">
            <canvas id="orderStatusChart"></canvas>
        </div>
    </div>
    <div class="panel chart-panel">
        <div class="panel-header">
            <div>
                <h2>Top Selling Products</h2>
                <p class="panel-subtitle">Top 5 products by quantity sold</p>
            </div>
        </div>
        <div class="chart-box">
            <canvas id="topProductsChart"></canvas>
        </div>
    </div>
    <div class="panel chart-panel">
        <div class="panel-header">
            <div>
                <h2>Revenue by Category</h2>
                <p class="panel-subtitle">Sales grouped by product category</p>
            </div>
        </div>
        <div class="chart-box">
            <canvas id="categoryRevenueChart"></canvas>
        </div>
    </div>
</section>
<section class="content-grid">
    <div class="panel large-panel">
        <div class="panel-header">
            <div>
                <h2>Recent Orders</h2>
                <p class="panel-subtitle">Latest 5 orders from customers</p>
            </div>
            <a href="orders.php" class="small-link">View All</a>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Buyer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Vendor Revenue</th>
                        <th>Payment</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentOrders)): ?>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>#ORD-<?php echo htmlspecialchars($order['order_id']); ?></td>
                                <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                                <td><?php echo date("d M Y", strtotime($order['order_date'])); ?></td>
                                <td><?php echo moneyFormat($order['total_amount']); ?></td>
                                <td><?php echo moneyFormat($order['vendor_revenue']); ?></td>
                                <td>
                                    <span class="badge <?php echo badgeClass($order['payment_status']); ?>">
                                        <?php echo htmlspecialchars(ucfirst($order['payment_status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="dashboard.php" style="margin:0;">
                                        <input type="hidden" name="action" value="update_order_status">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <select name="new_status" onchange="this.form.submit()" style="padding:4px 8px; border-radius:8px; border:1px solid #cbd5e1; font-size:12px; font-weight:700; cursor:pointer; background:#fff; color:#334155;">
                                            <?php foreach(['Pending','Accepted','Preparing','Completed','Cancelled'] as $st): ?>
                                                <option value="<?php echo $st; ?>" <?php echo ($order['order_status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-table">
                                    No recent orders found yet.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel map-panel">
        <div class="panel-header">
            <div>
                <h2>Vendor Location</h2>
                <p class="panel-subtitle">Location based on your business address</p>
            </div>
        </div>
        <div class="location-info">
            <h3><?php echo htmlspecialchars($businessName); ?></h3>
            <?php if (!empty($fullLocation)): ?>
                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    <?php echo htmlspecialchars($fullLocation); ?>
                </p>
            <?php else: ?>
                <p>
                    <i class="fa-solid fa-location-dot"></i>
                    No business address found.
                </p>
            <?php endif; ?>
        </div>
        <div id="vendorMap" class="vendor-map"></div>
        <p class="map-note">
            Map requires internet connection because it uses online map services.
        </p>
    </div>
</section>
<section class="analytics-bottom-grid">
    <div class="panel">
        <div class="panel-header">
            <div>
                <h2>Top 5 Products</h2>
                <p class="panel-subtitle">Best-selling products by quantity</p>
            </div>
        </div>
        <div class="ranking-list">
            <?php if (!empty($topProducts)): ?>
                <?php foreach ($topProducts as $index => $product): ?>
                    <div class="ranking-item">
                        <div class="ranking-number">
                            <?php echo $index + 1; ?>
                        </div>
                        <div>
                            <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                            <span><?php echo number_format($product['total_sold']); ?> sold</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    No product sales data available yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="panel">
        <div class="panel-header">
            <div>
                <h2>Low Stock Alert</h2>
                <p class="panel-subtitle">Products with stock less than 10</p>
            </div>
            <?php if ($stockColumn !== null): ?>
                <span class="badge pending">
                    <?php echo number_format($lowStockCount); ?> items
                </span>
            <?php endif; ?>
        </div>
        <?php if ($stockColumn === null): ?>
            <div class="empty-state warning-empty">
                Your current products table does not have a stock column.  
                Add <strong>stock_quantity</strong> or <strong>stock</strong> to enable low-stock analytics.
            </div>
        <?php elseif (!empty($lowStockProducts)): ?>
            <div class="stock-list">
                <?php foreach ($lowStockProducts as $product): ?>
                    <div class="stock-item">
                        <div>
                            <strong><?php echo htmlspecialchars($product['product_name']); ?></strong>
                            <span>Status: <?php echo htmlspecialchars($product['status']); ?></span>
                        </div>
                        <span class="stock-count">
                            <?php echo number_format($product['stock_amount']); ?> left
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                No low stock products. Your inventory looks good.
            </div>
        <?php endif; ?>
    </div>
    <div class="panel">
        <div class="panel-header">
            <div>
                <h2>Payment Summary</h2>
                <p class="panel-subtitle">Paid and pending amount</p>
            </div>
        </div>
        <div class="payment-summary">
            <div class="payment-card paid">
                <i class="fa-solid fa-circle-check"></i>
                <div>
                    <span>Paid Amount</span>
                    <strong><?php echo moneyFormat($paidAmount); ?></strong>
                </div>
            </div>
            <div class="payment-card pending-pay">
                <i class="fa-solid fa-hourglass-half"></i>
                <div>
                    <span>Pending Amount</span>
                    <strong><?php echo moneyFormat($pendingAmount); ?></strong>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="content-grid" style="margin-top: 24px;">
    <div class="panel large-panel" style="grid-column: span 12;">
        <div class="panel-header">
            <div>
                <h2>Wallet Transaction History</h2>
                <p class="panel-subtitle">Latest deposits and withdrawal requests</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($walletTransactions)): ?>
                        <?php foreach ($walletTransactions as $tx): ?>
                            <tr>
                                <td>#TXN-<?php echo htmlspecialchars($tx['transaction_id']); ?></td>
                                <td><?php echo date("d M Y, h:i A", strtotime($tx['created_at'])); ?></td>
                                <td>
                                    <span class="badge <?php echo ($tx['type'] === 'Deposit') ? 'completed' : 'pending'; ?>">
                                        <?php echo htmlspecialchars($tx['type']); ?>
                                    </span>
                                </td>
                                <td style="font-weight: 700; color: <?php echo ($tx['type'] === 'Deposit') ? '#10b981' : '#ef4444'; ?>;">
                                    <?php echo ($tx['type'] === 'Deposit') ? '+' : '-'; ?><?php echo moneyFormat($tx['amount']); ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo badgeClass($tx['status']); ?>">
                                        <?php echo htmlspecialchars(ucfirst($tx['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($tx['description']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-table">
                                    No transactions found yet.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const rangeSelect = document.getElementById("rangeSelect");
    const customDateFields = document.getElementById("customDateFields");
    function toggleCustomDateFields() {
        if (rangeSelect.value === "custom") {
            customDateFields.style.display = "grid";
        } else {
            customDateFields.style.display = "none";
        }
    }
    rangeSelect.addEventListener("change", toggleCustomDateFields);
    toggleCustomDateFields();
    const chartTheme = {
        blue: "#2563eb",
        sky: "#0ea5e9",
        green: "#16a34a",
        orange: "#f59e0b",
        purple: "#7c3aed",
        red: "#ef4444",
        gray: "#64748b"
    };
    const monthlyLabels = <?php echo json_encode($monthlyLabels); ?>;
    const monthlySales = <?php echo json_encode($monthlySales); ?>;
    const orderStatusLabels = <?php echo json_encode($orderStatusLabels); ?>;
    const orderStatusData = <?php echo json_encode($orderStatusData); ?>;
    const topProductLabels = <?php echo json_encode($topProductLabels); ?>;
    const topProductData = <?php echo json_encode($topProductData); ?>;
    const categoryLabels = <?php echo json_encode($categoryLabels); ?>;
    const categoryRevenue = <?php echo json_encode($categoryRevenue); ?>;
    new Chart(document.getElementById("monthlySalesChart"), {
        type: "line",
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: "Revenue RM",
                data: monthlySales,
                borderColor: chartTheme.blue,
                backgroundColor: "rgba(37, 99, 235, 0.12)",
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    new Chart(document.getElementById("orderStatusChart"), {
        type: "doughnut",
        data: {
            labels: orderStatusLabels,
            datasets: [{
                data: orderStatusData,
                backgroundColor: [
                    chartTheme.orange,
                    chartTheme.green,
                    chartTheme.sky,
                    chartTheme.red,
                    chartTheme.purple
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: "bottom"
                }
            }
        }
    });
    new Chart(document.getElementById("topProductsChart"), {
        type: "bar",
        data: {
            labels: topProductLabels,
            datasets: [{
                label: "Quantity Sold",
                data: topProductData,
                backgroundColor: "rgba(14, 165, 233, 0.75)",
                borderRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: "y",
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });
    new Chart(document.getElementById("categoryRevenueChart"), {
        type: "bar",
        data: {
            labels: categoryLabels,
            datasets: [{
                label: "Revenue RM",
                data: categoryRevenue,
                backgroundColor: "rgba(124, 58, 237, 0.75)",
                borderRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    const vendorAddress = <?php echo json_encode($fullLocation); ?>;
    const vendorBusinessName = <?php echo json_encode($businessName); ?>;
    const defaultLat = 4.2105;
    const defaultLng = 101.9758;
    const map = L.map("vendorMap").setView([defaultLat, defaultLng], 6);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19
    }).addTo(map);
    function addMarker(lat, lng, popupText) {
        L.marker([lat, lng])
            .addTo(map)
            .bindPopup(popupText)
            .openPopup();
        map.setView([lat, lng], 14);
    }
    if (vendorAddress && vendorAddress.trim() !== "") {
        fetch("https://nominatim.openstreetmap.org/search?format=json&limit=1&q=" + encodeURIComponent(vendorAddress))
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    const lat = parseFloat(data[0].lat);
                    const lng = parseFloat(data[0].lon);
                    addMarker(lat, lng, vendorBusinessName + "<br>" + vendorAddress);
                } else {
                    addMarker(defaultLat, defaultLng, "Location not found. Showing Malaysia.");
                }
            })
            .catch(() => {
                addMarker(defaultLat, defaultLng, "Unable to load location. Showing Malaysia.");
            });
    } else {
        addMarker(defaultLat, defaultLng, "No business address found. Showing Malaysia.");
    }
</script>
<!-- Request Withdrawal Modal -->
<div id="withdrawModal" class="modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; backdrop-filter:blur(4px);">
    <div class="panel" style="max-width: 400px; width: 100%; padding: 30px; border-radius: 24px; position:relative; background:#fff; border: 1px solid #e2e8f0; box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1);">
        <button type="button" onclick="closeWithdrawModal()" style="position:absolute; top:20px; right:20px; background:none; border:none; cursor:pointer; font-size:16px; color:#64748b;">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div style="text-align: center; margin-bottom: 20px;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background:#ecfdf5; color:#059669; display:flex; align-items:center; justify-content:center; margin:0 auto 10px; font-size:20px;">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <h2 style="font-size:18px; font-weight:800; color:#1e293b; font-family:'Outfit',sans-serif;">Request Payout</h2>
            <p style="font-size:12px; color:#64748b; margin-top:4px;">Transfer funds from merchant wallet to bank account.</p>
        </div>
        <form method="POST" action="dashboard.php" class="space-y-4">
            <input type="hidden" name="action" value="withdraw">
            <div>
                <label style="display:block; font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:6px;">Available Balance</label>
                <div style="font-size:22px; font-weight:900; color:#10b981;"><?php echo moneyFormat($walletBalance); ?></div>
            </div>
            <div>
                <label for="withdraw_amount" style="display:block; font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:6px;">Amount to Withdraw (RM)</label>
                <input type="number" step="0.01" min="0.01" max="<?php echo $walletBalance; ?>" name="withdraw_amount" id="withdraw_amount" required style="width:100%; border:1px solid #cbd5e1; border-radius:12px; padding:10px 14px; font-size:14px; color:#1e293b;" placeholder="e.g. 50.00">
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; padding-top: 8px;">
                <button type="button" onclick="closeWithdrawModal()" class="btn secondary-btn" style="padding:12px; font-weight:700; text-align:center; border-radius:12px; font-size:12px;">Cancel</button>
                <button type="submit" class="btn primary-btn" style="padding:12px; font-weight:700; text-align:center; border-radius:12px; font-size:12px;">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<script>
function openWithdrawModal() {
    const modal = document.getElementById('withdrawModal');
    modal.style.display = 'flex';
}
function closeWithdrawModal() {
    const modal = document.getElementById('withdrawModal');
    modal.style.display = 'none';
}
</script>
<?php include "includes/vendor_footer.php"; ?>