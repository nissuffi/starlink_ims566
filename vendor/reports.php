<?php
$pageTitle = "Revenue Reports";
$activePage = "reports";
include "includes/vendor_header.php";

$userId = $_SESSION['user_id'] ?? 0;

// Fetch vendor info
$vendor_stmt = $pdo->prepare("SELECT vendor_id FROM vendors WHERE user_id = :uid LIMIT 1");
$vendor_stmt->execute([':uid' => $userId]);
$vendor = $vendor_stmt->fetch();
$vendorId = $vendor ? (int)$vendor['vendor_id'] : 0;

$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$period = isset($_GET['period']) ? $_GET['period'] : 'Monthly';

// Fetch summary metrics (All-Time)
$summary_stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(total_amount), 0) as total_sales,
        COALESCE(SUM(commission_amount), 0) as total_commission,
        COALESCE(SUM(vendor_amount), 0) as total_net,
        COUNT(*) as total_orders
    FROM orders 
    WHERE vendor_id = :vid AND payment_status = 'Paid'");
$summary_stmt->execute([':vid' => $vendorId]);
$summary = $summary_stmt->fetch();

$groups = [];
if ($period === 'Quarterly') {
    $stmt = $pdo->prepare("
        SELECT 
            QUARTER(order_date) as group_id,
            CONCAT('Q', QUARTER(order_date)) as group_name,
            COUNT(*) as order_count,
            SUM(total_amount) as total_sales,
            SUM(commission_amount) as total_commission,
            SUM(vendor_amount) as total_net
        FROM orders
        WHERE vendor_id = :vid AND payment_status = 'Paid' AND YEAR(order_date) = :year
        GROUP BY group_id, group_name
        ORDER BY group_id ASC");
    $stmt->execute([':vid' => $vendorId, ':year' => $currentYear]);
    $groups = [1 => 'Q1', 2 => 'Q2', 3 => 'Q3', 4 => 'Q4'];
} elseif ($period === 'Semi-Annual') {
    $stmt = $pdo->prepare("
        SELECT 
            CEIL(MONTH(order_date)/6) as group_id,
            CONCAT('H', CEIL(MONTH(order_date)/6)) as group_name,
            COUNT(*) as order_count,
            SUM(total_amount) as total_sales,
            SUM(commission_amount) as total_commission,
            SUM(vendor_amount) as total_net
        FROM orders
        WHERE vendor_id = :vid AND payment_status = 'Paid' AND YEAR(order_date) = :year
        GROUP BY group_id, group_name
        ORDER BY group_id ASC");
    $stmt->execute([':vid' => $vendorId, ':year' => $currentYear]);
    $groups = [1 => 'H1', 2 => 'H2'];
} elseif ($period === 'Annual') {
    $stmt = $pdo->prepare("
        SELECT 
            YEAR(order_date) as group_id,
            CAST(YEAR(order_date) AS CHAR) as group_name,
            COUNT(*) as order_count,
            SUM(total_amount) as total_sales,
            SUM(commission_amount) as total_commission,
            SUM(vendor_amount) as total_net
        FROM orders
        WHERE vendor_id = :vid AND payment_status = 'Paid'
        GROUP BY group_id, group_name
        ORDER BY group_id ASC");
    $stmt->execute([':vid' => $vendorId]);
    $currY = (int)date('Y');
    for($y = $currY-4; $y <= $currY; $y++){
        $groups[$y] = (string)$y;
    }
} else {
    // Monthly
    $stmt = $pdo->prepare("
        SELECT 
            CAST(DATE_FORMAT(order_date, '%m') AS UNSIGNED) as group_id,
            DATE_FORMAT(order_date, '%M') as group_name,
            COUNT(*) as order_count,
            SUM(total_amount) as total_sales,
            SUM(commission_amount) as total_commission,
            SUM(vendor_amount) as total_net
        FROM orders
        WHERE vendor_id = :vid AND payment_status = 'Paid' AND YEAR(order_date) = :year
        GROUP BY group_id, group_name
        ORDER BY group_id ASC");
    $stmt->execute([':vid' => $vendorId, ':year' => $currentYear]);
    $groups = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
    ];
}

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$data = [];
$maxNet = 0.01; 
foreach ($rows as $row) {
    $data[(int)$row['group_id']] = $row;
    if ($row['total_net'] > $maxNet) {
        $maxNet = (float)$row['total_net'];
    }
}

$finalMonthly = [];
$yearlySales = 0;
$yearlyNet = 0;
$yearlyOrders = 0;
foreach ($groups as $num => $name) {
    $sales = isset($data[$num]) ? (float)$data[$num]['total_sales'] : 0.00;
    $net = isset($data[$num]) ? (float)$data[$num]['total_net'] : 0.00;
    $commission = isset($data[$num]) ? (float)$data[$num]['total_commission'] : 0.00;
    $count = isset($data[$num]) ? (int)$data[$num]['order_count'] : 0;
    
    $finalMonthly[] = [
        'month_name' => $name,
        'order_count' => $count,
        'total_sales' => $sales,
        'total_commission' => $commission,
        'total_net' => $net
    ];
    $yearlySales += $sales;
    $yearlyNet += $net;
    $yearlyOrders += $count;
}
?>

<style>
    .report-container {
        max-width: 1200px;
        margin: 10px auto 30px;
        padding: 0 10px;
    }
    .report-header-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 16px;
    }
    .report-header-flex h2 {
        margin: 0;
        font-size: 20px;
        font-weight: 700;
        color: #1e293b;
    }
    .report-header-flex p {
        margin: 4px 0 0;
        font-size: 12px;
        color: #64748b;
    }
    .year-selector {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .year-selector label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
    }
    .year-select {
        border: 1px solid #cbd5e1;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        background: #ffffff;
        cursor: pointer;
    }
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 24px;
    }
    .metric-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .metric-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .metric-icon.blue { background: #eff6ff; color: #3b82f6; }
    .metric-icon.green { background: #ecfdf5; color: #10b981; }
    .metric-icon.purple { background: #f5f3ff; color: #8b5cf6; }
    .metric-icon.amber { background: #fffbeb; color: #f59e0b; }
    
    .metric-details span {
        font-size: 10px;
        font-weight: 700;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        display: block;
    }
    .metric-details h3 {
        margin: 4px 0 0;
        font-size: 18px;
        font-weight: 800;
        color: #1e293b;
    }
    .chart-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .chart-card h3 {
        margin: 0 0 20px;
        font-size: 14px;
        font-weight: 700;
        color: #1e293b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .chart-bar-container {
        height: 260px;
        display: flex;
        align-items: end;
        gap: 16px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 8px;
        overflow-x: auto;
    }
    .chart-column {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: 45px;
        cursor: pointer;
    }
    .chart-column:hover .chart-bar {
        background: #059669;
    }
    .chart-value {
        font-size: 9px;
        font-weight: 700;
        color: #10b981;
        margin-bottom: 4px;
        opacity: 0;
        transition: opacity 0.2s;
    }
    .chart-column:hover .chart-value {
        opacity: 1;
    }
    .chart-bar {
        width: 100%;
        background: #a7f3d0;
        border-radius: 6px 6px 0 0;
        transition: all 0.3s;
    }
    .chart-label {
        font-size: 10px;
        font-weight: 600;
        color: #64748b;
        margin-top: 8px;
        text-align: center;
    }
    .table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    .table-card-header {
        padding: 20px 24px;
        border-bottom: 1px solid #f1f5f9;
    }
    .table-card-header h3 {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        color: #1e293b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .report-table-wrapper {
        overflow-x: auto;
    }
    .report-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 13px;
        color: #475569;
    }
    .report-table th {
        background: #f8fafc;
        padding: 14px 20px;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        border-bottom: 1px solid #e2e8f0;
    }
    .report-table td {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
    }
    .report-table tr:hover {
        background: #f8fafc;
    }
    .report-table tr:last-child td {
        border-bottom: none;
    }
    .net-profit-val {
        font-weight: 700;
        color: #10b981;
    }
    .commission-val {
        color: #ef4444;
        font-weight: 600;
    }
</style>

<div class="report-container">
    <div class="report-header-flex">
        <div>
            <h2>Business Earnings & Profit Reports</h2>
            <p>Track your shop's gross revenue, platform settlements, and net take-home B2B profits.</p>
        </div>
        <form method="GET" class="year-selector">
            <label>Report Period:</label>
            <select name="period" onchange="this.form.submit()" class="year-select">
                <option value="Monthly" <?php echo $period === 'Monthly' ? 'selected' : ''; ?>>Monthly</option>
                <option value="Quarterly" <?php echo $period === 'Quarterly' ? 'selected' : ''; ?>>Quarterly</option>
                <option value="Semi-Annual" <?php echo $period === 'Semi-Annual' ? 'selected' : ''; ?>>Semi-Annual</option>
                <option value="Annual" <?php echo $period === 'Annual' ? 'selected' : ''; ?>>Annual</option>
            </select>
            <label>Year:</label>
            <select name="year" onchange="this.form.submit()" class="year-select" <?php echo $period === 'Annual' ? 'disabled' : ''; ?>>
                <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $currentYear === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>

    <!-- Metrics Summary -->
    <div class="metrics-grid">
        <div class="metric-box">
            <div class="metric-icon blue">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <div class="metric-details">
                <span>Gross Revenue (All-Time)</span>
                <h3>RM<?php echo number_format($summary['total_sales'], 2); ?></h3>
            </div>
        </div>
        
        <div class="metric-box">
            <div class="metric-icon green">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div class="metric-details">
                <span>Net Profit (All-Time)</span>
                <h3>RM<?php echo number_format($summary['total_net'], 2); ?></h3>
            </div>
        </div>

        <div class="metric-box">
            <div class="metric-icon purple">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="metric-details">
                <span>Net Profits (<?php echo $currentYear; ?>)</span>
                <h3 style="color: #8b5cf6;">RM<?php echo number_format($yearlyNet, 2); ?></h3>
            </div>
        </div>

        <div class="metric-box">
            <div class="metric-icon amber">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <div class="metric-details">
                <span>Paid Orders (<?php echo $currentYear; ?>)</span>
                <h3><?php echo number_format($yearlyOrders); ?> orders</h3>
            </div>
        </div>
    </div>

    <!-- Monthly Profits Chart -->
    <div class="chart-card">
        <h3><?php echo htmlspecialchars($period); ?> Take-Home Profit Trend <?php echo $period !== 'Annual' ? "($currentYear)" : ""; ?></h3>
        <div class="chart-bar-container">
            <?php foreach ($finalMonthly as $m): ?>
                <?php 
                $percentage = ($m['total_net'] / $maxNet) * 100;
                if ($m['order_count'] > 0 && $percentage < 5) { $percentage = 5; }
                ?>
                <div class="chart-column">
                    <span class="chart-value">RM<?php echo number_format($m['total_net'], 0); ?></span>
                    <div class="chart-bar" style="height: <?php echo $percentage; ?>px; min-height: <?php echo $m['order_count'] > 0 ? '4px' : '0px'; ?>;"></div>
                    <span class="chart-label"><?php echo substr($m['month_name'], 0, 3); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Monthly Revenue Table -->
    <div class="table-card">
        <div class="table-card-header">
            <h3>Detailed Financial Ledger <?php echo $period !== 'Annual' ? "($currentYear)" : ""; ?></h3>
        </div>
        <div class="report-table-wrapper">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Orders</th>
                        <th>Gross Revenue</th>
                        <th>Platform Fee (5%)</th>
                        <th>Net Profit</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($finalMonthly as $m): ?>
                        <tr>
                            <td style="font-weight: 700; color: #1e293b;"><?php echo $m['month_name']; ?></td>
                            <td><?php echo $m['order_count']; ?> orders</td>
                            <td style="font-weight: 600; color: #334155;">RM<?php echo number_format($m['total_sales'], 2); ?></td>
                            <td class="commission-val">-RM<?php echo number_format($m['total_commission'], 2); ?></td>
                            <td class="net-profit-val">RM<?php echo number_format($m['total_net'], 2); ?></td>
                            <td>
                                <?php if ($m['order_count'] > 0): ?>
                                    <span style="font-size: 10px; font-weight: 700; color: #047857; background: #d1fae5; padding: 3px 8px; border-radius: 6px; text-transform: uppercase;">Settled</span>
                                <?php else: ?>
                                    <span style="color: #94a3b8; font-size: 12px;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include "includes/vendor_footer.php"; ?>
