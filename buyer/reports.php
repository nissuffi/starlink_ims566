<?php
$pageTitle = "Expense Reports";
$activePage = "reports";
include "includes/buyer_header.php";

$buyerId = $_SESSION['buyer_id'] ?? 0;
$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Fetch summary metrics
$summary_query = "
    SELECT 
        COALESCE(SUM(total_amount), 0) as total_spent,
        COALESCE(AVG(total_amount), 0) as avg_spent,
        COUNT(*) as total_orders
    FROM orders 
    WHERE buyer_id = ? AND payment_status = 'Paid'";
$stmt = $conn->prepare($summary_query);
$stmt->bind_param("i", $buyerId);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

// Fetch monthly breakdown for selected year
$monthly_query = "
    SELECT 
        DATE_FORMAT(order_date, '%m') as month_num,
        DATE_FORMAT(order_date, '%M') as month_name,
        COUNT(*) as order_count,
        SUM(total_amount) as total_spent
    FROM orders
    WHERE buyer_id = ? AND payment_status = 'Paid' AND YEAR(order_date) = ?
    GROUP BY month_num, month_name
    ORDER BY month_num ASC";
$stmt = $conn->prepare($monthly_query);
$stmt->bind_param("ii", $buyerId, $currentYear);
$stmt->execute();
$res = $stmt->get_result();
$monthlyData = [];
$maxSpent = 0.01; // Avoid division by zero
while ($row = $res->fetch_assoc()) {
    $monthlyData[(int)$row['month_num']] = $row;
    if ($row['total_spent'] > $maxSpent) {
        $maxSpent = (float)$row['total_spent'];
    }
}

// Fill in missing months to ensure a complete calendar view
$months = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

$finalMonthly = [];
$yearlyTotal = 0;
$yearlyOrders = 0;
foreach ($months as $num => $name) {
    $spent = isset($monthlyData[$num]) ? (float)$monthlyData[$num]['total_spent'] : 0.00;
    $count = isset($monthlyData[$num]) ? (int)$monthlyData[$num]['order_count'] : 0;
    $finalMonthly[] = [
        'month_name' => $name,
        'order_count' => $count,
        'total_spent' => $spent
    ];
    $yearlyTotal += $spent;
    $yearlyOrders += $count;
}
?>

<div class="max-w-6xl mx-auto p-4 sm:p-6 lg:p-8 space-y-8">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h2 class="text-xl font-bold font-outfit text-secondary-800">Monthly Purchase & Expense Reports</h2>
            <p class="text-xs text-secondary-500 mt-1">Track your wholesale business expenditures, average invoice sizes, and monthly procurement trends.</p>
        </div>
        <form method="GET" class="flex items-center gap-2">
            <label class="text-xs font-bold text-secondary-650">Select Year:</label>
            <select name="year" onchange="this.form.submit()" class="border border-secondary-200 rounded-xl px-3 py-1.5 text-xs font-bold text-secondary-700 bg-white cursor-pointer">
                <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $currentYear === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>

    <!-- Summary Statistics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-primary-50 text-primary-600 rounded-2xl flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-wallet"></i></div>
            <div>
                <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block">Total Spent (All-Time)</span>
                <span class="text-lg font-black text-secondary-800 mt-0.5"><?php echo format_price($summary['total_spent']); ?></span>
            </div>
        </div>

        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block">Total Spent (<?php echo $currentYear; ?>)</span>
                <span class="text-lg font-black text-primary-600 mt-0.5"><?php echo format_price($yearlyTotal); ?></span>
            </div>
        </div>

        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-calculator"></i></div>
            <div>
                <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block">Average Ticket Size</span>
                <span class="text-lg font-black text-emerald-600 mt-0.5"><?php echo format_price($summary['avg_spent']); ?></span>
            </div>
        </div>

        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-2xl flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-receipt"></i></div>
            <div>
                <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block">Completed Orders</span>
                <span class="text-lg font-black text-secondary-800 mt-0.5"><?php echo number_format($yearlyOrders); ?> orders</span>
            </div>
        </div>
    </div>

    <!-- Monthly Expenses Visual Chart (CSS Bar Chart) -->
    <div class="bg-white border border-secondary-200 rounded-3xl p-6 shadow-sm">
        <h3 class="font-bold font-outfit text-secondary-800 text-sm mb-6">procurement Expenses Trend (<?php echo $currentYear; ?>)</h3>
        
        <div class="h-64 flex items-end gap-3 sm:gap-6 border-b border-secondary-200 pb-2 overflow-x-auto">
            <?php foreach ($finalMonthly as $m): ?>
                <?php 
                $percentage = ($m['total_spent'] / $maxSpent) * 100;
                // Minimum height for visualization if there are orders but amount is low
                if ($m['order_count'] > 0 && $percentage < 5) { $percentage = 5; }
                ?>
                <div class="flex-grow flex flex-col items-center group min-w-[40px]">
                    <span class="text-[9px] font-bold text-primary-600 mb-1 opacity-0 group-hover:opacity-100 transition-opacity">RM<?php echo number_format($m['total_spent'], 0); ?></span>
                    <div class="w-full sm:w-10 bg-primary-100 group-hover:bg-primary-600 rounded-t-lg transition-all duration-300" style="height: <?php echo $percentage; ?>px; min-height: <?php echo $m['order_count'] > 0 ? '4px' : '0px'; ?>;"></div>
                    <span class="text-[10px] font-semibold text-secondary-500 mt-2 truncate w-full text-center"><?php echo substr($m['month_name'], 0, 3); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Detailed Monthly Ledger Table -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 border-b border-secondary-100">
            <h3 class="font-bold font-outfit text-secondary-800 text-sm">procurement Expenses Ledger (<?php echo $currentYear; ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm text-secondary-700">
                <thead>
                    <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-550 tracking-wider">
                        <th class="py-4 px-6">Month</th>
                        <th class="py-4 px-6">Order Volume</th>
                        <th class="py-4 px-6">Gross Expenses</th>
                        <th class="py-4 px-6">Procurement Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-secondary-100">
                    <?php foreach ($finalMonthly as $m): ?>
                        <tr class="hover:bg-secondary-50/30 transition-all">
                            <td class="py-4 px-6 font-semibold text-secondary-800"><?php echo $m['month_name']; ?></td>
                            <td class="py-4 px-6 font-medium text-secondary-650"><?php echo $m['order_count']; ?> orders</td>
                            <td class="py-4 px-6 font-bold text-secondary-900"><?php echo format_price($m['total_spent']); ?></td>
                            <td class="py-4 px-6">
                                <?php if ($m['order_count'] > 0): ?>
                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 text-[10px] font-bold px-2 py-0.5 rounded-md uppercase">Active procurement</span>
                                <?php else: ?>
                                    <span class="text-secondary-300 text-xs">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include "includes/buyer_footer.php"; ?>
