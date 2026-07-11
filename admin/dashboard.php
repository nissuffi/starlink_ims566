<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';
require_role('admin');

// Handle Payout Approval POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve_withdrawal') {
    $txn_id = (int)($_POST['transaction_id'] ?? 0);
    if ($txn_id > 0) {
        $upd = $conn->prepare("UPDATE wallet_transactions SET status = 'Approved' WHERE transaction_id = ? AND type = 'Withdrawal' AND status = 'Pending'");
        $upd->bind_param("i", $txn_id);
        if ($upd->execute() && $upd->affected_rows > 0) {
            set_flash_message('success', "Withdrawal request #TXN-{$txn_id} has been approved successfully.");
        } else {
            set_flash_message('error', "Failed to approve withdrawal or it was already processed.");
        }
        header("Location: dashboard.php");
        exit;
    }
}

// Handle Payout CSV Export GET Action
if (isset($_GET['export_payouts']) && $_GET['export_payouts'] == 1) {
    if (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="starlink_pending_payouts_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Header
    fputcsv($output, ['Transaction ID', 'Vendor Shop', 'Bank Name', 'Bank Account Number', 'Account Holder Name', 'Amount (RM)', 'Requested Date']);
    
    // Fetch Pending Withdrawals with vendor bank account info
    $query = "
        SELECT 
            wt.transaction_id, 
            v.business_name, 
            v.bank_name, 
            v.bank_account_no, 
            v.bank_account_holder, 
            wt.amount, 
            wt.created_at 
        FROM wallet_transactions wt 
        JOIN vendors v ON wt.vendor_id = v.vendor_id 
        WHERE wt.type = 'Withdrawal' AND wt.status = 'Pending' 
        ORDER BY wt.created_at ASC";
        
    $res = $conn->query($query);
    while ($row = $res->fetch_assoc()) {
        fputcsv($output, [
            'TXN-' . $row['transaction_id'],
            $row['business_name'],
            $row['bank_name'] ?? 'N/A',
            $row['bank_account_no'] ?? 'N/A',
            $row['bank_account_holder'] ?? 'N/A',
            number_format((float)$row['amount'], 2),
            $row['created_at']
        ]);
    }
    
    fclose($output);
    exit;
}
// Compute admin stats
$stats = [
    'buyers' => 0,
    'vendors_approved' => 0,
    'vendors_pending' => 0,
    'products' => 0,
    'total_sales' => 0.00,
    'commissions' => 0.00,
    'active_ads' => 0
];
// Buyers count
$stats['buyers'] = $conn->query("SELECT COUNT(*) FROM buyers")->fetch_row()[0];
// Approved vendors
$stats['vendors_approved'] = $conn->query("SELECT COUNT(*) FROM vendors WHERE verification_status = 'Approved'")->fetch_row()[0];
// Pending vendors
$stats['vendors_pending'] = $conn->query("SELECT COUNT(*) FROM vendors WHERE verification_status = 'Pending'")->fetch_row()[0];
// Products count
$stats['products'] = $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0];
// Sales & Commissions
$financials = $conn->query("SELECT SUM(total_amount), SUM(commission_amount) FROM orders WHERE payment_status = 'Paid'")->fetch_row();
$stats['total_sales'] = (float)$financials[0];
$stats['commissions'] = (float)$financials[1];
// Active Advertisements
$stats['active_ads'] = $conn->query("SELECT COUNT(*) FROM featured_ads WHERE status = 'Active'")->fetch_row()[0];
// Monthly Sales & Platform Earnings Trend Query (All-Time matching the cards)
$monthly_query = "
    SELECT 
        DATE_FORMAT(order_date, '%Y-%m') AS sales_month,
        DATE_FORMAT(order_date, '%b %Y') AS sales_month_label,
        COALESCE(SUM(total_amount), 0) AS total_sales,
        COALESCE(SUM(commission_amount), 0) AS total_commission
    FROM orders
    WHERE payment_status = 'Paid'
    GROUP BY sales_month
    ORDER BY sales_month ASC";
$monthly_res = $conn->query($monthly_query);
$monthlyLabels = [];
$monthlySales = [];
$monthlyCommission = [];
while ($row = $monthly_res->fetch_assoc()) {
    $monthlyLabels[] = $row['sales_month_label'];
    $monthlySales[] = (float)$row['total_sales'];
    $monthlyCommission[] = (float)$row['total_commission'];
}
// Order Status Distribution Query
$status_query = "SELECT order_status, COUNT(*) as cnt FROM orders GROUP BY order_status";
$status_res = $conn->query($status_query);
$statusMap = [];
while ($row = $status_res->fetch_assoc()) {
    $statusMap[$row['order_status']] = (int)$row['cnt'];
}
$statusLabels = ['Pending', 'Accepted', 'Preparing', 'Completed', 'Cancelled'];
$statusData = [];
foreach ($statusLabels as $sl) {
    $statusData[] = isset($statusMap[$sl]) ? $statusMap[$sl] : 0;
}
// Fetch pending vendors for verification
$pending_vendors = $conn->query("
    SELECT v.*, u.full_name, u.email, u.phone 
    FROM vendors v 
    JOIN users u ON v.user_id = u.user_id 
    WHERE v.verification_status = 'Pending' 
    ORDER BY v.created_at DESC 
    LIMIT 5");
// Fetch pending withdrawal requests for queue
$pending_withdrawals = $conn->query("
    SELECT wt.*, v.business_name, v.bank_name, v.bank_account_no, v.bank_account_holder 
    FROM wallet_transactions wt 
    JOIN vendors v ON wt.vendor_id = v.vendor_id 
    WHERE wt.type = 'Withdrawal' AND wt.status = 'Pending' 
    ORDER BY wt.created_at ASC");

// Fetch recent system orders
$recent_orders = $conn->query("
    SELECT o.*, b.business_name as buyer_name, v.business_name as vendor_name 
    FROM orders o 
    JOIN buyers b ON o.buyer_id = b.buyer_id 
    JOIN vendors v ON o.vendor_id = v.vendor_id 
    ORDER BY o.order_date DESC 
    LIMIT 5");
$CUSTOM_PAGE_TITLE = "Admin Dashboard";
include __DIR__ . '/../includes/header.php';
?>
<div class="space-y-8">
    <!-- Header -->
    <div class="bg-white p-8 rounded-3xl border border-secondary-200 shadow-sm">
        <h1 class="text-3xl font-extrabold font-outfit text-secondary-800">System Admin Portal</h1>
        <p class="text-secondary-500 text-sm mt-1">Monitor registrations, marketplace sales, platform commissions, and ads</p>
    </div>
    <!-- Alert for Pending Vendors -->
    <?php if ($stats['vendors_pending'] > 0): ?>
        <div class="bg-amber-50 border border-amber-200 p-6 rounded-3xl flex justify-between items-center shadow-sm text-amber-800">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-amber-500/20 text-amber-600 rounded-xl flex items-center justify-center text-lg">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div>
                    <h3 class="font-bold font-outfit text-sm">Vendor Verifications Awaiting Review</h3>
                    <p class="text-xs text-amber-700 mt-0.5">There are <?php echo $stats['vendors_pending']; ?> vendors requiring SSM and credentials checks.</p>
                </div>
            </div>
            <a href="vendors.php" class="bg-amber-600 hover:bg-amber-700 text-white font-bold px-4 py-2 rounded-xl text-xs transition-colors shadow-sm">Review Now</a>
        </div>
    <?php endif; ?>
    <!-- Stats grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Buyers -->
        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center justify-between hover-lift">
            <div>
                <span class="text-secondary-400 text-xs font-bold uppercase tracking-wider block mb-1">Registered Buyers</span>
                <span class="text-3xl font-extrabold font-outfit text-secondary-800"><?php echo $stats['buyers']; ?></span>
            </div>
            <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center text-lg">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
        <!-- Vendors Approved -->
        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center justify-between hover-lift">
            <div>
                <span class="text-secondary-400 text-xs font-bold uppercase tracking-wider block mb-1">Active Vendors</span>
                <span class="text-3xl font-extrabold font-outfit text-secondary-800"><?php echo $stats['vendors_approved']; ?></span>
            </div>
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center text-lg">
                <i class="fa-solid fa-store"></i>
            </div>
        </div>
        <!-- Total Sales Gross -->
        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center justify-between hover-lift">
            <div>
                <span class="text-secondary-400 text-xs font-bold uppercase tracking-wider block mb-1">Gross Marketplace Sales</span>
                <span class="text-3xl font-extrabold font-outfit text-emerald-600"><?php echo format_price($stats['total_sales']); ?></span>
            </div>
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center text-lg">
                <i class="fa-solid fa-circle-dollar-to-slot"></i>
            </div>
        </div>
        <!-- Commissions (5%) -->
        <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex items-center justify-between hover-lift">
            <div>
                <span class="text-secondary-400 text-xs font-bold uppercase tracking-wider block mb-1">Platform Earnings (5%)</span>
                <span class="text-3xl font-extrabold font-outfit text-primary-600"><?php echo format_price($stats['commissions']); ?></span>
            </div>
            <div class="w-12 h-12 bg-primary-50 text-primary-600 rounded-2xl flex items-center justify-center text-lg">
                <i class="fa-solid fa-percent"></i>
            </div>
        </div>
    </div>
    <!-- Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Sales and Earnings Chart -->
        <div class="lg:col-span-8 bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex flex-col">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-base font-bold font-outfit text-secondary-800">Sales & Platform Earnings Trend</h2>
                    <p class="text-secondary-450 text-xs mt-0.5">Monthly B2B marketplace gross sales vs 5% platform commission earnings</p>
                </div>
            </div>
            <div class="relative h-72 w-full">
                <canvas id="salesEarningsChart"></canvas>
            </div>
        </div>
        <!-- Order Status Distribution -->
        <div class="lg:col-span-4 bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm flex flex-col">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-base font-bold font-outfit text-secondary-800">Order Status Breakdown</h2>
                    <p class="text-secondary-450 text-xs mt-0.5">Overall status distribution of orders</p>
                </div>
            </div>
            <div class="relative h-72 w-full flex items-center justify-center">
                <canvas id="orderStatusChart"></canvas>
            </div>
        </div>
    </div>
    <!-- Details Grid splits -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Pending Vendors Verification -->
        <div class="lg:col-span-5 bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden flex flex-col h-fit">
            <div class="p-6 border-b border-secondary-100 flex justify-between items-center">
                <h2 class="text-base font-bold font-outfit text-secondary-800">Pending Vendor Approvals</h2>
                <a href="vendors.php" class="text-primary-600 text-xs font-bold hover:text-primary-700">All Vendors</a>
            </div>
            <div class="divide-y divide-secondary-100 p-2">
                <?php if ($pending_vendors->num_rows > 0): ?>
                    <?php while ($v = $pending_vendors->fetch_assoc()): ?>
                        <div class="p-4 flex items-center justify-between text-xs gap-3">
                            <div class="truncate">
                                <p class="font-bold text-secondary-800 truncate"><?php echo htmlspecialchars($v['business_name']); ?></p>
                                <span class="text-secondary-400 block mt-0.5"><?php echo htmlspecialchars($v['full_name']); ?> | <?php echo htmlspecialchars($v['business_state']); ?></span>
                            </div>
                            <a href="vendors.php" class="bg-secondary-100 hover:bg-primary-600 hover:text-white text-secondary-800 font-bold px-3 py-1.5 rounded-lg transition-all">Review</a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-secondary-450 text-xs py-8">No vendors awaiting approval.</p>
                <?php endif; ?>
            </div>
        </div>
        <!-- Recent system transactions -->
        <div class="lg:col-span-7 bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden flex flex-col h-fit">
            <div class="p-6 border-b border-secondary-100 flex justify-between items-center">
                <h2 class="text-base font-bold font-outfit text-secondary-800">Recent Marketplace Transactions</h2>
                <a href="orders.php" class="text-primary-600 text-xs font-bold hover:text-primary-700">All Transactions</a>
            </div>
            <div class="divide-y divide-secondary-100 text-xs">
                <?php if ($recent_orders->num_rows > 0): ?>
                    <?php while ($o = $recent_orders->fetch_assoc()): ?>
                        <div class="p-4 flex items-center justify-between gap-4">
                            <div class="truncate">
                                <p class="font-bold text-secondary-800">Order #ORD-<?php echo $o['order_id']; ?></p>
                                <span class="text-secondary-400 block mt-0.5"><?php echo htmlspecialchars($o['buyer_name']); ?> Buy From: <?php echo htmlspecialchars($o['vendor_name']); ?></span>
                            </div>
                            <div class="text-right">
                                <span class="font-extrabold text-secondary-900 block"><?php echo format_price($o['total_amount']); ?></span>
                                <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase <?php 
                                    echo ($o['payment_status'] === 'Paid') ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600';
                                ?>"><?php echo $o['payment_status']; ?></span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-center text-secondary-450 text-xs py-8">No transactions found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Merchant Payout Queue -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden flex flex-col h-fit mt-8">
        <div class="p-6 border-b border-secondary-100 flex justify-between items-center flex-wrap gap-4">
            <div>
                <h2 class="text-base font-bold font-outfit text-secondary-800">Pending Merchant Payout Requests</h2>
                <p class="text-xs text-secondary-400 mt-0.5">Approve and verify manual bank settlement payouts for sellers.</p>
            </div>
            <a href="dashboard.php?export_payouts=1" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 rounded-xl text-xs transition-all flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-file-excel"></i>
                <span>Export Payout File (CSV)</span>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-secondary-50 text-secondary-500 font-bold border-b border-secondary-100">
                        <th class="p-4">Txn ID</th>
                        <th class="p-4">Vendor Shop</th>
                        <th class="p-4">Bank Name</th>
                        <th class="p-4">Bank Account Details</th>
                        <th class="p-4">Amount</th>
                        <th class="p-4">Date</th>
                        <th class="p-4 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-secondary-100">
                    <?php if ($pending_withdrawals->num_rows > 0): ?>
                        <?php while ($w = $pending_withdrawals->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50/50">
                                <td class="p-4 font-mono font-bold text-secondary-600">#TXN-<?php echo $w['transaction_id']; ?></td>
                                <td class="p-4 font-bold text-secondary-800"><?php echo htmlspecialchars($w['business_name']); ?></td>
                                <td class="p-4 font-semibold text-secondary-700"><?php echo htmlspecialchars($w['bank_name'] ?? 'N/A'); ?></td>
                                <td class="p-4">
                                    <div class="text-secondary-800 font-semibold"><?php echo htmlspecialchars($w['bank_account_no'] ?? 'N/A'); ?></div>
                                    <div class="text-secondary-450 text-[10px] mt-0.5">Holder: <?php echo htmlspecialchars($w['bank_account_holder'] ?? 'N/A'); ?></div>
                                </td>
                                <td class="p-4 font-extrabold text-primary-600"><?php echo format_price($w['amount']); ?></td>
                                <td class="p-4 text-secondary-450"><?php echo date("d M Y, h:i A", strtotime($w['created_at'])); ?></td>
                                <td class="p-4 text-center">
                                    <form method="POST" action="dashboard.php" onsubmit="return confirm('Mark this withdrawal request as fully approved and transferred?');">
                                        <input type="hidden" name="action" value="approve_withdrawal">
                                        <input type="hidden" name="transaction_id" value="<?php echo $w['transaction_id']; ?>">
                                        <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-bold px-3 py-1.5 rounded-lg transition-all shadow-sm">
                                            Approve Payout
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="p-8 text-center text-secondary-450">No pending withdrawal requests.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- Load Chart.js and Initialize Admin Charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // 1. Sales & Earnings Trend Chart
    const ctx1 = document.getElementById('salesEarningsChart').getContext('2d');
    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($monthlyLabels); ?>,
            datasets: [
                {
                    label: 'Gross Sales (RM)',
                    data: <?php echo json_encode($monthlySales); ?>,
                    borderColor: '#10b981', // Emerald Green
                    backgroundColor: 'rgba(16, 185, 129, 0.04)',
                    borderWidth: 3,
                    tension: 0.3,
                    fill: true,
                    yAxisID: 'y'
                },
                {
                    label: 'Platform Earnings (RM)',
                    data: <?php echo json_encode($monthlyCommission); ?>,
                    borderColor: '#2563eb', // Royal Blue
                    backgroundColor: 'rgba(37, 99, 235, 0.02)',
                    borderWidth: 3,
                    tension: 0.3,
                    fill: false,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 15,
                        font: {
                            family: 'Outfit, sans-serif',
                            size: 11,
                            weight: 'bold'
                        },
                        color: '#4b5563'
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                label += new Intl.NumberFormat('en-US', { style: 'currency', currency: 'MYR' }).format(context.parsed.y);
                            }
                            return label;
                        }
                    }
                }
            },
            interaction: {
                mode: 'nearest',
                axis: 'x',
                intersect: false
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#6b7280',
                        font: {
                            family: 'Outfit, sans-serif',
                            size: 11
                        }
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    grid: {
                        color: '#f3f4f6'
                    },
                    ticks: {
                        color: '#10b981',
                        font: {
                            family: 'Outfit, sans-serif',
                            size: 11
                        },
                        callback: function(value) {
                            return 'RM ' + value;
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    },
                    ticks: {
                        color: '#2563eb',
                        font: {
                            family: 'Outfit, sans-serif',
                            size: 11
                        },
                        callback: function(value) {
                            return 'RM ' + value;
                        }
                    }
                }
            }
        }
    });
    // 2. Order Status Doughnut Chart
    const ctx2 = document.getElementById('orderStatusChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($statusLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($statusData); ?>,
                backgroundColor: [
                    '#f59e0b', // Pending (Amber)
                    '#3b82f6', // Accepted (Blue)
                    '#8b5cf6', // Preparing (Purple)
                    '#10b981', // Completed (Emerald)
                    '#ef4444'  // Cancelled (Red)
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        padding: 15,
                        font: {
                            family: 'Outfit, sans-serif',
                            size: 11
                        },
                        color: '#4b5563'
                    }
                }
            },
            cutout: '72%'
        }
    });
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
