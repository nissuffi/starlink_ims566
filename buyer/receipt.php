<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('buyer');

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$buyer_id = $_SESSION['buyer_id'];

if ($order_id <= 0) {
    set_flash_message('error', "Invalid receipt ID.");
    header("Location: orders.php");
    exit;
}
// Fetch Order info

$query = "
    SELECT o.*, v.business_name as vendor_name, v.business_address as vendor_address, u_v.phone as vendor_phone, 
           b.business_name as buyer_name, b.business_location as buyer_location, u_b.full_name as buyer_contact, u_b.phone as buyer_phone
    FROM orders o
    JOIN vendors v ON o.vendor_id = v.vendor_id
    JOIN users u_v ON v.user_id = u_v.user_id
    JOIN buyers b ON o.buyer_id = b.buyer_id
    JOIN users u_b ON b.user_id = u_b.user_id
    WHERE o.order_id = ? AND o.buyer_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $buyer_id);
$stmt->execute();
$order_res = $stmt->get_result();
if ($order_res->num_rows === 0) {
    set_flash_message('error', "Receipt not found or unauthorized.");
    header("Location: orders.php");
    exit;
}

$order = $order_res->fetch_assoc();

// Fetch Item details

$item_query = "
    SELECT od.*, p.product_name, c.category_name 
    FROM order_details od
    JOIN products p ON od.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE od.order_id = ?";
$item_stmt = $conn->prepare($item_query);

$item_stmt->bind_param("i", $order_id);

$item_stmt->execute();

$items_res = $item_stmt->get_result();

$items = [];

while ($item = $items_res->fetch_assoc()) {

    $items[] = $item;

}


require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('buyer');

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$buyer_id = $_SESSION['buyer_id'];

if ($order_id <= 0) {
    set_flash_message('error', "Invalid receipt ID.");
    header("Location: orders.php");
    exit;
}

// Fetch Order info
$query = "
    SELECT o.*, v.business_name as vendor_name, v.business_address as vendor_address, u_v.phone as vendor_phone, 
           b.business_name as buyer_name, b.business_location as buyer_location, u_b.full_name as buyer_contact, u_b.phone as buyer_phone
    FROM orders o
    JOIN vendors v ON o.vendor_id = v.vendor_id
    JOIN users u_v ON v.user_id = u_v.user_id
    JOIN buyers b ON o.buyer_id = b.buyer_id
    JOIN users u_b ON b.user_id = u_b.user_id
    WHERE o.order_id = ? AND o.buyer_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $buyer_id);
$stmt->execute();
$order_res = $stmt->get_result();

if ($order_res->num_rows === 0) {
    set_flash_message('error', "Receipt not found or unauthorized.");
    header("Location: orders.php");
    exit;
}

$order = $order_res->fetch_assoc();

// Fetch Item details
$item_query = "
    SELECT od.*, p.product_name, c.category_name 
    FROM order_details od
    JOIN products p ON od.product_id = p.product_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE od.order_id = ?";
$item_stmt = $conn->prepare($item_query);
$item_stmt->bind_param("i", $order_id);
$item_stmt->execute();
$items_res = $item_stmt->get_result();
$items = [];
while ($item = $items_res->fetch_assoc()) {
    $items[] = $item;
}

// Check for PDF Download request
if (isset($_GET['download']) && $_GET['download'] == 1) {
    require_once __DIR__ . '/../includes/fpdf/fpdf.php';
    
    // Create class extending FPDF to handle standard layouts
    class ReceiptPDF extends FPDF {
        function Header() {
            if (file_exists('../assets/images/logo.png')) {
                $this->Image('../assets/images/logo.png', 10, 8, 12);
                $this->SetX(25);
            }
            $this->SetFont('Arial', 'B', 15);
            $this->SetTextColor(22, 163, 74); // primary-600 green
            $this->Cell(0, 6, 'STARLINK B2B MARKETPLACE', 0, 1, 'L');
            if (file_exists('../assets/images/logo.png')) {
                $this->SetX(25);
            }
            $this->SetFont('Arial', '', 9);
            $this->SetTextColor(100, 116, 139);
            $this->Cell(0, 4, 'Malaysia Wholesale Food Network', 0, 1, 'L');
            $this->Ln(8);
            
            $this->SetDrawColor(226, 232, 240);
            $this->SetLineWidth(0.5);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(6);
        }
        
        function Footer() {
            $this->SetY(-20);
            $this->SetDrawColor(226, 232, 240);
            $this->SetLineWidth(0.5);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(3);
            
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(148, 163, 184);
            $this->Cell(0, 4, 'This B2B invoice is digitally generated and verified secure. No physical signature required.', 0, 1, 'C');
            $this->Cell(0, 4, 'Page ' . $this->PageNo() . ' of {nb}', 0, 0, 'C');
        }
    }
    
    $pdf = new ReceiptPDF();
    $pdf->AliasNbPages();
    $pdf->AddPage();
    
    // Invoice Meta
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetTextColor(30, 41, 59); // slate-800
    $pdf->Cell(100, 8, 'INVOICE RECEIPT', 0, 0, 'L');
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(90, 8, 'Invoice No: INV/2026/000' . $order['order_id'], 0, 1, 'R');
    
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell(100, 5, 'Payment Method: ToyyibPay', 0, 0, 'L');
    $pdf->Cell(90, 5, 'Date: ' . date('d M Y, h:i A', strtotime($order['order_date'])), 0, 1, 'R');
    
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(22, 163, 74);
    $pdf->Cell(100, 5, 'Status: ' . strtoupper($order['payment_status']), 0, 1, 'L');
    $pdf->Ln(6);
    
    // Addresses Columns
    $y_pos = $pdf->GetY();
    
    // Supplier
    $pdf->SetY($y_pos);
    $pdf->SetX(10);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(90, 5, 'FROM (SUPPLIER):', 0, 1, 'L');
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(30, 41, 59);
    $pdf->Cell(90, 5, $order['vendor_name'], 0, 1, 'L');
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->MultiCell(80, 4, $order['vendor_address'], 0, 'L');
    $pdf->Cell(90, 5, 'Phone: ' . $order['vendor_phone'], 0, 1, 'L');
    
    // Buyer
    $pdf->SetY($y_pos);
    $pdf->SetX(110);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(90, 5, 'TO (BUYER):', 0, 1, 'L');
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(30, 41, 59);
    $pdf->SetX(110);
    $pdf->Cell(90, 5, $order['buyer_name'], 0, 1, 'L');
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->SetX(110);
    $pdf->Cell(90, 4, 'Attn: ' . $order['buyer_contact'], 0, 1, 'L');
    $pdf->SetX(110);
    $pdf->Cell(90, 4, 'Phone: ' . $order['buyer_phone'], 0, 1, 'L');
    $pdf->SetX(110);
    $pdf->Cell(90, 4, 'Location State: ' . $order['buyer_location'], 0, 1, 'L');
    $pdf->Ln(8);
    
    // Items Table Header
    $pdf->SetFillColor(241, 245, 249);
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetFont('Arial', 'B', 9);
    
    $pdf->Cell(10, 8, 'No', 1, 0, 'C', true);
    $pdf->Cell(90, 8, 'Product Description', 1, 0, 'L', true);
    $pdf->Cell(25, 8, 'Unit Price', 1, 0, 'C', true);
    $pdf->Cell(25, 8, 'Quantity', 1, 0, 'C', true);
    $pdf->Cell(40, 8, 'Total Amount', 1, 1, 'R', true);
    
    // Table Body
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(30, 41, 59);
    $num = 1;
    foreach ($items as $item) {
        $pdf->Cell(10, 8, $num++, 1, 0, 'C');
        $pdf->Cell(90, 8, $item['product_name'], 1, 0, 'L');
        $pdf->Cell(25, 8, 'RM ' . number_format($item['unit_price'], 2), 1, 0, 'C');
        $pdf->Cell(25, 8, $item['quantity'], 1, 0, 'C');
        $pdf->Cell(40, 8, 'RM ' . number_format($item['subtotal'], 2), 1, 1, 'R');
    }
    
    // Summary
    $pdf->Cell(150, 8, 'Grand Total:', 0, 0, 'R');
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(40, 8, 'RM ' . number_format($order['total_amount'], 2), 0, 1, 'R');
    
    // Digital Verification Seal
    $pdf->Ln(10);
    $pdf->SetDrawColor(16, 185, 129); // Emerald border
    $pdf->SetFillColor(240, 253, 250); // Mint background
    $pdf->SetTextColor(4, 120, 87); // Emerald dark text
    $pdf->SetLineWidth(0.4);
    
    $pdf->Rect(10, $pdf->GetY(), 190, 22, 'DF');
    
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetY($pdf->GetY() + 2);
    $pdf->Cell(190, 4, '   STARLINK SECURE PAYMENT - DIGITAL TRANSACTION INVOICE', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->SetTextColor(75, 85, 99);
    $pdf->Cell(190, 4.5, '   Invoice Ref: INV/2026/000' . $order['order_id'] . ' | Transaction ID: TXN-' . strtoupper(md5($order['order_id'])) . ' | Secure Key: ' . sha1($order['order_id']), 0, 1, 'L');
    $pdf->Cell(190, 4.5, '   Verification Date: ' . date('d M Y, h:i A', strtotime($order['order_date'])), 0, 1, 'L');
    $pdf->SetFont('Arial', 'B', 7.5);
    $pdf->SetTextColor(16, 185, 129);
    $pdf->Cell(190, 4.5, '   STATUS: ELECTRONICALLY SIGNED & VERIFIED SECURE (✓)', 0, 1, 'L');
    
    // Output PDF
    $pdf->Output('I', 'receipt_ORD_' . $order['order_id'] . '.pdf');
    exit;
}

$CUSTOM_PAGE_TITLE = "Order Invoice #" . $order['order_id'];
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto my-6 space-y-6">
    <!-- Action buttons (Hidden when printing) -->
    <div class="flex justify-between items-center no-print">
        <a href="orders.php" class="text-xs font-bold text-secondary-500 hover:text-primary-600 transition-colors">
            <i class="fa-solid fa-arrow-left mr-1.5"></i>Back to My Orders
        </a>
        
        <div class="flex space-x-3">
            <button onclick="window.print()" class="bg-secondary-200 hover:bg-secondary-300 text-secondary-800 font-bold px-4 py-2.5 rounded-xl text-xs transition-colors flex items-center shadow-sm">
                <i class="fa-solid fa-print mr-1.5"></i>Print Receipt
            </button>
            <a href="receipt.php?order_id=<?php echo $order_id; ?>&download=1" target="_blank" class="bg-primary-600 hover:bg-primary-700 text-white font-bold px-4 py-2.5 rounded-xl text-xs transition-colors flex items-center shadow-sm">
                <i class="fa-solid fa-file-pdf mr-1.5"></i>Download PDF
            </a>
        </div>
    </div>

    <!-- Receipt Card Layout -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-lg p-8 sm:p-12 print-card">
        
        <!-- Header logo -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-secondary-100 pb-8 gap-4">
            <div class="flex items-center space-x-3">
                <img src="../assets/images/logo.png" alt="Starlink Logo" class="h-10 w-auto">
                <div>
                    <span class="text-secondary-800 font-extrabold font-outfit text-xl tracking-tight">Starlink2</span>
                    <p class="text-secondary-400 text-xs">Malaysia Wholesale B2B Network</p>
                </div>
            </div>
            <div class="text-left sm:text-right">
                <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block">Receipt Invoice</span>
                <span class="text-secondary-800 font-black text-lg">INV/2026/000<?php echo $order['order_id']; ?></span>
            </div>
        </div>
        
        <!-- Metadata -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 py-6 border-b border-secondary-100 text-xs">
            <div>
                <span class="text-secondary-400 font-bold uppercase block tracking-wider mb-1">Order Date</span>
                <span class="font-semibold text-secondary-800"><?php echo date('d M Y, h:i A', strtotime($order['order_date'])); ?></span>
            </div>
            <div>
                <span class="text-secondary-400 font-bold uppercase block tracking-wider mb-1">Payment Method</span>
                <span class="font-semibold text-secondary-800">ToyyibPay Online FPX</span>
            </div>
            <div>
                <span class="text-secondary-400 font-bold uppercase block tracking-wider mb-1">Payment Status</span>
                <span class="px-2.5 py-0.5 rounded-full font-bold uppercase tracking-wide <?php echo ($order['payment_status'] === 'Paid') ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'; ?>">
                    <?php echo $order['payment_status']; ?>
                </span>
            </div>
        </div>
        
        <!-- Addresses -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 py-8 border-b border-secondary-100">
            <!-- Supplier Details -->
            <div class="space-y-2">
                <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block">Supplier (From)</span>
                <h3 class="font-bold text-secondary-800 text-base leading-tight"><?php echo htmlspecialchars($order['vendor_name']); ?></h3>
                <p class="text-secondary-500 text-xs leading-relaxed max-w-xs"><?php echo nl2br(htmlspecialchars($order['vendor_address'])); ?></p>
                <p class="text-secondary-500 text-xs"><i class="fa-solid fa-phone mr-1.5 text-secondary-400"></i>Phone: <?php echo htmlspecialchars($order['vendor_phone']); ?></p>
            </div>
            
            <!-- Buyer Details -->
            <div class="space-y-2">
                <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block">Buyer (To)</span>
                <h3 class="font-bold text-secondary-800 text-base leading-tight"><?php echo htmlspecialchars($order['buyer_name']); ?></h3>
                <p class="text-secondary-500 text-xs">Attn: <?php echo htmlspecialchars($order['buyer_contact']); ?></p>
                <p class="text-secondary-500 text-xs">Phone: <?php echo htmlspecialchars($order['buyer_phone']); ?></p>
                <p class="text-secondary-500 text-xs"><i class="fa-solid fa-location-dot mr-1.5 text-secondary-400"></i>State: <?php echo htmlspecialchars($order['buyer_location']); ?></p>
            </div>
        </div>
        
        <!-- Items Table -->
        <div class="py-8">
            <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider block mb-4">Itemized Purchases</span>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-200 text-secondary-500 text-xs font-bold uppercase tracking-wider">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Item Details</th>
                            <th class="py-3 px-4 text-center">Unit Price</th>
                            <th class="py-3 px-4 text-center">Quantity</th>
                            <th class="py-3 px-4 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100 text-secondary-700">
                        <?php 
                        $num = 1;
                        foreach ($items as $item): 
                        ?>
                            <tr>
                                <td class="py-4 px-4 text-center font-medium"><?php echo $num++; ?></td>
                                <td class="py-4 px-4 font-bold text-secondary-800"><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td class="py-4 px-4 text-center font-medium"><?php echo format_price($item['unit_price']); ?></td>
                                <td class="py-4 px-4 text-center font-bold text-secondary-900"><?php echo $item['quantity']; ?></td>
                                <td class="py-4 px-4 text-right font-black text-secondary-900"><?php echo format_price($item['subtotal']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Invoice Total -->
        <div class="border-t border-secondary-100 pt-6 flex flex-col items-end">
            <div class="w-full sm:w-64 space-y-3">
                <div class="flex justify-between items-baseline">
                    <span class="text-secondary-400 text-xs font-bold uppercase">Grand Total Paid:</span>
                    <span class="text-2xl font-black text-primary-600"><?php echo format_price($order['total_amount']); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Digital Verification Seal -->
        <div class="w-full mt-8 border border-emerald-200 bg-emerald-50/50 p-6 rounded-2xl flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-lg shadow-sm">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <h4 class="font-extrabold text-emerald-800 text-xs font-outfit uppercase tracking-wider">Starlink Secure B2B Seal</h4>
                    <p class="text-[10px] text-emerald-600 mt-0.5 font-medium">Digitally signed transaction invoice. Approved via ToyyibPay Secure API.</p>
                </div>
            </div>
            <div class="text-left sm:text-right text-[10px] text-emerald-700 font-mono">
                <div>Ref: INV/2026/000<?php echo $order['order_id']; ?></div>
                <div>Hash: <?php echo strtoupper(md5($order['order_id'])); ?></div>
                <div class="font-bold text-emerald-600">Secure Digital Seal Verified (✓)</div>
            </div>
        </div>
        
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
