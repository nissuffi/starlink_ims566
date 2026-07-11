<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('admin');

$report_type = isset($_GET['type']) ? sanitize_input($_GET['type']) : 'vendors';
$download = isset($_GET['download']) ? (int)$_GET['download'] : 0;

// PDF Export Logic
if ($download === 1) {
    require_once __DIR__ . '/../includes/fpdf/fpdf.php';
    
    class SystemReportPDF extends FPDF {
        public $titleName;
        
        function Header() {
            $this->SetFont('Arial', 'B', 15);
            $this->SetTextColor(22, 163, 74); // primary-600
            $this->Cell(0, 10, 'STARLINK2 B2B SYSTEM MANAGEMENT REPORT', 0, 1, 'L');
            
            $this->SetFont('Arial', 'B', 11);
            $this->SetTextColor(71, 85, 105);
            $this->Cell(100, 6, strtoupper($this->titleName) . ' STATEMENT', 0, 0, 'L');
            $this->SetFont('Arial', '', 9);
            $this->SetTextColor(148, 163, 184);
            $this->Cell(90, 6, 'Date: ' . date('d M Y, h:i A'), 0, 1, 'R');
            
            $this->Ln(4);
            $this->SetDrawColor(226, 232, 240);
            $this->SetLineWidth(0.5);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(6);
        }
        
        function Footer() {
            $this->SetY(-15);
            $this->SetDrawColor(226, 232, 240);
            $this->SetLineWidth(0.5);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(3);
            
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(148, 163, 184);
            $this->Cell(0, 5, 'Confidential. System generated report. Starlink2 Malaysia.', 0, 0, 'C');
        }
    }
    
    $pdf = new SystemReportPDF();
    $pdf->AliasNbPages();
    
    if ($report_type === 'vendors') {
        $pdf->titleName = 'Vendors Report';
        $pdf->AddPage();
        
        $pdf->SetFillColor(241, 245, 249);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(15, 8, 'ID', 1, 0, 'C', true);
        $pdf->Cell(65, 8, 'Supplier Business Name', 1, 0, 'L', true);
        $pdf->Cell(35, 8, 'State', 1, 0, 'L', true);
        $pdf->Cell(35, 8, 'Contact Phone', 1, 0, 'L', true);
        $pdf->Cell(40, 8, 'Status', 1, 1, 'C', true);
        
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(30, 41, 59);
        
        $query = "SELECT v.*, u.phone FROM vendors v JOIN users u ON v.user_id = u.user_id ORDER BY v.vendor_id ASC";
        $res = $conn->query($query);
        while ($v = $res->fetch_assoc()) {
            $pdf->Cell(15, 8, '#' . $v['vendor_id'], 1, 0, 'C');
            $pdf->Cell(65, 8, $v['business_name'], 1, 0, 'L');
            $pdf->Cell(35, 8, $v['business_state'], 1, 0, 'L');
            $pdf->Cell(35, 8, $v['phone'], 1, 0, 'L');
            $pdf->Cell(40, 8, $v['verification_status'], 1, 1, 'C');
        }
        
    } elseif ($report_type === 'buyers') {
        $pdf->titleName = 'Buyers Report';
        $pdf->AddPage();
        
        $pdf->SetFillColor(241, 245, 249);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(15, 8, 'ID', 1, 0, 'C', true);
        $pdf->Cell(65, 8, 'Buyer Outlet Name', 1, 0, 'L', true);
        $pdf->Cell(35, 8, 'Outlet Type', 1, 0, 'L', true);
        $pdf->Cell(40, 8, 'State Location', 1, 0, 'L', true);
        $pdf->Cell(35, 8, 'Contact Phone', 1, 1, 'C', true);
        
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(30, 41, 59);
        
        $query = "SELECT b.*, u.phone FROM buyers b JOIN users u ON b.user_id = u.user_id ORDER BY b.buyer_id ASC";
        $res = $conn->query($query);
        while ($b = $res->fetch_assoc()) {
            $pdf->Cell(15, 8, '#' . $b['buyer_id'], 1, 0, 'C');
            $pdf->Cell(65, 8, $b['business_name'], 1, 0, 'L');
            $pdf->Cell(35, 8, $b['business_type'], 1, 0, 'L');
            $pdf->Cell(40, 8, $b['business_location'], 1, 0, 'L');
            $pdf->Cell(35, 8, $b['phone'], 1, 1, 'C');
        }
        
    } elseif ($report_type === 'products') {
        $pdf->titleName = 'Products Report';
        $pdf->AddPage();
        
        $pdf->SetFillColor(241, 245, 249);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(15, 8, 'ID', 1, 0, 'C', true);
        $pdf->Cell(65, 8, 'Product Name', 1, 0, 'L', true);
        $pdf->Cell(50, 8, 'Supplier Vendor', 1, 0, 'L', true);
        $pdf->Cell(30, 8, 'Category', 1, 0, 'L', true);
        $pdf->Cell(30, 8, 'Unit Price', 1, 1, 'R', true);
        
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(30, 41, 59);
        
        $query = "
            SELECT p.*, v.business_name, c.category_name 
            FROM products p 
            JOIN vendors v ON p.vendor_id = v.vendor_id 
            JOIN categories c ON p.category_id = c.category_id 
            ORDER BY p.product_id ASC";
        $res = $conn->query($query);
        while ($p = $res->fetch_assoc()) {
            $pdf->Cell(15, 8, '#' . $p['product_id'], 1, 0, 'C');
            $pdf->Cell(65, 8, $p['product_name'], 1, 0, 'L');
            $pdf->Cell(50, 8, $p['business_name'], 1, 0, 'L');
            $pdf->Cell(30, 8, $p['category_name'], 1, 0, 'L');
            $pdf->Cell(30, 8, 'RM ' . number_format($p['price'], 2), 1, 1, 'R');
        }
        
    } elseif ($report_type === 'orders') {
        $pdf->titleName = 'Orders Report';
        $pdf->AddPage();
        
        $pdf->SetFillColor(241, 245, 249);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(15, 8, 'ID', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Buyer Outlet', 1, 0, 'L', true);
        $pdf->Cell(45, 8, 'Supplier Vendor', 1, 0, 'L', true);
        $pdf->Cell(28, 8, 'Total Sales', 1, 0, 'R', true);
        $pdf->Cell(28, 8, 'Starlink Comm.', 1, 0, 'R', true);
        $pdf->Cell(29, 8, 'Status', 1, 1, 'C', true);
        
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(30, 41, 59);
        
        $query = "
            SELECT o.*, b.business_name as buyer_name, v.business_name as vendor_name 
            FROM orders o
            JOIN buyers b ON o.buyer_id = b.buyer_id
            JOIN vendors v ON o.vendor_id = v.vendor_id
            ORDER BY o.order_id ASC";
        $res = $conn->query($query);
        while ($o = $res->fetch_assoc()) {
            $pdf->Cell(15, 8, '#' . $o['order_id'], 1, 0, 'C');
            $pdf->Cell(45, 8, $o['buyer_name'], 1, 0, 'L');
            $pdf->Cell(45, 8, $o['vendor_name'], 1, 0, 'L');
            $pdf->Cell(28, 8, 'RM ' . number_format($o['total_amount'], 2), 1, 0, 'R');
            $pdf->Cell(28, 8, 'RM ' . number_format($o['commission_amount'], 2), 1, 0, 'R');
            $pdf->Cell(29, 8, $o['order_status'], 1, 1, 'C');
        }
        
    } elseif ($report_type === 'payments') {
        $pdf->titleName = 'Payments Report';
        $pdf->AddPage();
        
        $pdf->SetFillColor(241, 245, 249);
        $pdf->SetTextColor(71, 85, 105);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(15, 8, 'ID', 1, 0, 'C', true);
        $pdf->Cell(45, 8, 'Bill Code', 1, 0, 'L', true);
        $pdf->Cell(45, 8, 'Transaction Type', 1, 0, 'L', true);
        $pdf->Cell(45, 8, 'Gross Amount', 1, 0, 'R', true);
        $pdf->Cell(40, 8, 'Payment Date', 1, 1, 'C', true);
        
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetTextColor(30, 41, 59);
        
        // Combine order payments and ad payments
        $query1 = "SELECT p.payment_id as id, p.bill_code, 'Order Checkout' as type, o.total_amount as amount, p.payment_date as dt FROM payments p JOIN orders o ON p.order_id = o.order_id WHERE p.payment_status = 'Paid'";
        $query2 = "SELECT fa.ad_id as id, fa.bill_code, CONCAT('Ad Promo: ', fa.package_type) as type, fa.price as amount, fa.created_at as dt FROM featured_ads fa WHERE fa.payment_status = 'Paid'";
        $combined = $conn->query("($query1) UNION ($query2) ORDER BY dt DESC");
        
        while ($c = $combined->fetch_assoc()) {
            $pdf->Cell(15, 8, '#' . $c['id'], 1, 0, 'C');
            $pdf->Cell(45, 8, $c['bill_code'], 1, 0, 'L');
            $pdf->Cell(45, 8, $c['type'], 1, 0, 'L');
            $pdf->Cell(45, 8, 'RM ' . number_format($c['amount'], 2), 1, 0, 'R');
            $pdf->Cell(40, 8, date('d M Y, h:i A', strtotime($c['dt'])), 1, 1, 'C');
        }
    }
    
    $pdf->Output('I', 'starlink2_report_' . $report_type . '.pdf');
    exit;
}

$CUSTOM_PAGE_TITLE = "Platform Reports";
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-6 rounded-3xl border border-secondary-200 shadow-sm gap-4">
        <div>
            <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">System Reports Center</h1>
            <p class="text-secondary-500 text-sm mt-0.5">Audit system data and download certified PDF summaries</p>
        </div>
        
        <!-- Tabs -->
        <div class="flex flex-wrap gap-2">
            <?php foreach (['vendors' => 'Vendors', 'buyers' => 'Buyers', 'products' => 'Products', 'orders' => 'Orders', 'payments' => 'Payments'] as $t_key => $t_val): ?>
                <a href="reports.php?type=<?php echo $t_key; ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?php echo $report_type === $t_key ? 'bg-primary-600 text-white shadow-sm' : 'bg-secondary-100 text-secondary-600 hover:bg-secondary-200'; ?>">
                    <?php echo $t_val; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Details View Table -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-6 border-b border-secondary-100 flex justify-between items-center bg-secondary-50/50">
            <h2 class="font-bold font-outfit text-secondary-800 text-base">
                <i class="fa-solid fa-file-invoice-dollar text-primary-500 mr-2"></i><?php echo ucfirst($report_type); ?> Summary
            </h2>
            <a href="reports.php?type=<?php echo $report_type; ?>&download=1" target="_blank" class="bg-primary-600 hover:bg-primary-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition-all shadow-sm flex items-center">
                <i class="fa-solid fa-file-pdf mr-1.5"></i>Export PDF
            </a>
        </div>
        
        <div class="overflow-x-auto">
            <?php if ($report_type === 'vendors'): ?>
                <!-- Vendors summary -->
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">ID</th>
                            <th class="py-4 px-6">Supplier Shop</th>
                            <th class="py-4 px-6">State Location</th>
                            <th class="py-4 px-6">Contact Manager</th>
                            <th class="py-4 px-6">Contact Phone</th>
                            <th class="py-4 px-6">Approval Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php
                        $res = $conn->query("SELECT v.*, u.full_name, u.phone FROM vendors v JOIN users u ON v.user_id = u.user_id");
                        while ($v = $res->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="py-4 px-6 font-semibold">#VND-<?php echo $v['vendor_id']; ?></td>
                                <td class="py-4 px-6 font-bold text-secondary-800"><?php echo htmlspecialchars($v['business_name']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($v['business_state']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($v['full_name']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($v['phone']); ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?php 
                                        echo ($v['verification_status'] === 'Approved') ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700';
                                    ?>"><?php echo $v['verification_status']; ?></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
            <?php elseif ($report_type === 'buyers'): ?>
                <!-- Buyers summary -->
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">ID</th>
                            <th class="py-4 px-6">Buyer Outlet</th>
                            <th class="py-4 px-6">Outlet Type</th>
                            <th class="py-4 px-6">Location State</th>
                            <th class="py-4 px-6">Contact Manager</th>
                            <th class="py-4 px-6">Phone</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php
                        $res = $conn->query("SELECT b.*, u.full_name, u.phone FROM buyers b JOIN users u ON b.user_id = u.user_id");
                        while ($b = $res->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="py-4 px-6 font-semibold">#BYR-<?php echo $b['buyer_id']; ?></td>
                                <td class="py-4 px-6 font-bold text-secondary-850"><?php echo htmlspecialchars($b['business_name']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($b['business_type']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($b['business_location']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($b['full_name']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($b['phone']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
            <?php elseif ($report_type === 'products'): ?>
                <!-- Products Summary -->
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">ID</th>
                            <th class="py-4 px-6">Product Details</th>
                            <th class="py-4 px-6">Category</th>
                            <th class="py-4 px-6">Supplier Shop</th>
                            <th class="py-4 px-6">Unit Price</th>
                            <th class="py-4 px-6">Min Order</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php
                        $res = $conn->query("SELECT p.*, v.business_name, c.category_name FROM products p JOIN vendors v ON p.vendor_id = v.vendor_id JOIN categories c ON p.category_id = c.category_id");
                        while ($p = $res->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="py-4 px-6 font-semibold">#PRD-<?php echo $p['product_id']; ?></td>
                                <td class="py-4 px-6 font-bold text-secondary-800"><?php echo htmlspecialchars($p['product_name']); ?></td>
                                <td class="py-4 px-6"><?php echo htmlspecialchars($p['category_name']); ?></td>
                                <td class="py-4 px-6 font-medium"><?php echo htmlspecialchars($p['business_name']); ?></td>
                                <td class="py-4 px-6 font-extrabold text-secondary-900"><?php echo format_price($p['price']); ?></td>
                                <td class="py-4 px-6 font-semibold text-secondary-500"><?php echo $p['minimum_order']; ?> units</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
            <?php elseif ($report_type === 'orders'): ?>
                <!-- Orders Summary -->
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">Order ID</th>
                            <th class="py-4 px-6">Buyer Outlet</th>
                            <th class="py-4 px-6">Supplier Vendor</th>
                            <th class="py-4 px-6">Gross Amount</th>
                            <th class="py-4 px-6">Commission</th>
                            <th class="py-4 px-6">Vendor Amount</th>
                            <th class="py-4 px-6">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php
                        $res = $conn->query("SELECT o.*, b.business_name as buyer_name, v.business_name as vendor_name FROM orders o JOIN buyers b ON o.buyer_id = b.buyer_id JOIN vendors v ON o.vendor_id = v.vendor_id");
                        while ($o = $res->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="py-4 px-6 font-semibold">#ORD-<?php echo $o['order_id']; ?></td>
                                <td class="py-4 px-6 font-bold text-secondary-800"><?php echo htmlspecialchars($o['buyer_name']); ?></td>
                                <td class="py-4 px-6 font-bold text-secondary-800"><?php echo htmlspecialchars($o['vendor_name']); ?></td>
                                <td class="py-4 px-6 font-extrabold text-secondary-900"><?php echo format_price($o['total_amount']); ?></td>
                                <td class="py-4 px-6 font-bold text-red-500"><?php echo format_price($o['commission_amount']); ?></td>
                                <td class="py-4 px-6 font-bold text-emerald-600"><?php echo format_price($o['vendor_amount']); ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?php 
                                        echo ($o['order_status'] === 'Completed') ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700';
                                    ?>"><?php echo $o['order_status']; ?></span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
            <?php else: ?>
                <!-- Payments summary -->
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">Payment ID</th>
                            <th class="py-4 px-6">Bill Code</th>
                            <th class="py-4 px-6">Transaction Type</th>
                            <th class="py-4 px-6">Total Paid</th>
                            <th class="py-4 px-6">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php
                        $query1 = "SELECT p.payment_id as id, p.bill_code, 'Order Checkout' as type, o.total_amount as amount, p.payment_date as dt FROM payments p JOIN orders o ON p.order_id = o.order_id WHERE p.payment_status = 'Paid'";
                        $query2 = "SELECT fa.ad_id as id, fa.bill_code, CONCAT('Ad Promo: ', fa.package_type) as type, fa.price as amount, fa.created_at as dt FROM featured_ads fa WHERE fa.payment_status = 'Paid'";
                        $combined = $conn->query("($query1) UNION ($query2) ORDER BY dt DESC");
                        
                        while ($c = $combined->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="py-4 px-6 font-semibold">#PAY-<?php echo $c['id']; ?></td>
                                <td class="py-4 px-6 font-mono text-xs text-secondary-500"><?php echo htmlspecialchars($c['bill_code']); ?></td>
                                <td class="py-4 px-6 font-medium"><?php echo htmlspecialchars($c['type']); ?></td>
                                <td class="py-4 px-6 font-black text-emerald-600"><?php echo format_price($c['amount']); ?></td>
                                <td class="py-4 px-6 text-secondary-400 text-xs"><?php echo date('d M Y, h:i A', strtotime($c['dt'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
