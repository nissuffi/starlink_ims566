<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('buyer');

$vendor_id = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;
$cart = get_cart();

if ($vendor_id <= 0 || empty($cart)) {
    set_flash_message('error', "Your cart is empty or vendor session is invalid.");
    header("Location: cart.php");
    exit;
}

// Fetch products in cart belonging to this vendor
$pids = implode(',', array_keys($cart));
$query = "
    SELECT p.*, v.business_name, v.business_state, c.category_name 
    FROM products p 
    JOIN vendors v ON p.vendor_id = v.vendor_id 
    JOIN categories c ON p.category_id = c.category_id
    WHERE p.product_id IN ({$pids}) AND p.vendor_id = ? AND p.status = 'Available'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$checkout_items_res = $stmt->get_result();

if ($checkout_items_res->num_rows == 0) {
    set_flash_message('error', "No valid items found for checkout.");
    header("Location: cart.php");
    exit;
}

// Compile checkout data
$items = [];
$vendor_total = 0;
$vendor_name = '';

while ($item = $checkout_items_res->fetch_assoc()) {
    $pid = $item['product_id'];
    $qty = $cart[$pid];
    $subtotal = $item['price'] * $qty;
    
    $item['qty'] = $qty;
    $item['subtotal'] = $subtotal;
    
    $items[] = $item;
    $vendor_total += $subtotal;
    $vendor_name = $item['business_name'];
    $vendor_state = $item['business_state'];
}

$buyer_id = $_SESSION['buyer_id'];
$error = null;

// Handle order creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_address = sanitize_input($_POST['delivery_address'] ?? '');
    $delivery_phone = sanitize_input($_POST['delivery_phone'] ?? '');
    $delivery_method = sanitize_input($_POST['delivery_method'] ?? 'Pickup');
    $payment_channel = sanitize_input($_POST['payment_channel'] ?? 'fpx');
    
    if (empty($delivery_address) || empty($delivery_phone)) {
        $error = "Please provide a delivery address and contact phone number.";
    } else {
        // Begin Transaction
        $conn->begin_transaction();
        try {
            // Calculate commission
            $commission = $vendor_total * (PLATFORM_COMMISSION_PCT / 100);
            $vendor_amount = $vendor_total - $commission;
            
            // Insert Order
            $o_stmt = $conn->prepare("INSERT INTO orders (buyer_id, vendor_id, total_amount, commission_amount, vendor_amount, payment_status, order_status, delivery_method) VALUES (?, ?, ?, ?, ?, 'Pending', 'Pending', ?)");
            $o_stmt->bind_param("iiddds", $buyer_id, $vendor_id, $vendor_total, $commission, $vendor_amount, $delivery_method);
            $o_stmt->execute();
            $order_id = $conn->insert_id;
            
            // Insert Order Details and build statement
            $d_stmt = $conn->prepare("INSERT INTO order_details (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
            
            foreach ($items as $item) {
                $pid = $item['product_id'];
                $qty = $item['qty'];
                $price = $item['price'];
                $sub = $item['subtotal'];
                
                $d_stmt->bind_param("iiidd", $order_id, $pid, $qty, $price, $sub);
                $d_stmt->execute();
                
                // Remove this specific product from cart session
                unset($_SESSION['cart'][$pid]);
            }
            
            // Also store delivery instructions in session for payment redirection if needed
            $_SESSION['order_delivery'][$order_id] = [
                'address' => $delivery_address,
                'phone' => $delivery_phone,
                'payment_channel' => $payment_channel
            ];
            
            $conn->commit();
            
            header("Location: payment.php?order_id=" . $order_id . "&channel=" . $payment_channel);
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Order creation failed: " . $e->getMessage();
        }
    }
}

$pageTitle = "Order Checkout";
$activePage = "cart";
include __DIR__ . '/includes/buyer_header.php';
?>

<div class="max-w-4xl mx-auto my-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left: Delivery & Payment Form -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white border border-secondary-200 p-8 rounded-3xl shadow-sm">
                <h2 class="text-xl font-extrabold font-outfit text-secondary-800 mb-6">Delivery Details</h2>
                
                <?php if ($error): ?>
                    <div class="bg-red-50 text-red-700 border border-red-200 p-4 rounded-xl text-sm mb-6">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form action="checkout.php?vendor_id=<?php echo $vendor_id; ?>" method="POST" class="space-y-6">
                    <div>
                        <label for="delivery_phone" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Contact Phone</label>
                        <input type="text" name="delivery_phone" id="delivery_phone" value="<?php echo htmlspecialchars($_SESSION['phone'] ?? ''); ?>" required class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all">
                    </div>

                    <!-- Delivery Method Selection -->
                    <div class="space-y-3">
                        <label class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Delivery Method</label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <label class="border border-secondary-200 rounded-2xl p-4 flex flex-col items-center justify-center text-center cursor-pointer hover:border-primary-500 transition-all bg-secondary-50 [&:has(input:checked)]:border-primary-600 [&:has(input:checked)]:bg-primary-50/10">
                                <input type="radio" name="delivery_method" value="Pickup" checked class="sr-only" onchange="toggleAddress(this)">
                                <i class="fa-solid fa-person-walking-luggage text-2xl text-primary-600 mb-2"></i>
                                <span class="text-xs font-extrabold text-secondary-800">Self-Pickup</span>
                            </label>
                            
                            <label class="border border-secondary-200 rounded-2xl p-4 flex flex-col items-center justify-center text-center cursor-pointer hover:border-primary-500 transition-all bg-secondary-50 [&:has(input:checked)]:border-primary-600 [&:has(input:checked)]:bg-primary-50/10">
                                <input type="radio" name="delivery_method" value="Lalamove" class="sr-only" onchange="toggleAddress(this)">
                                <i class="fa-solid fa-truck-fast text-2xl text-primary-600 mb-2"></i>
                                <span class="text-xs font-extrabold text-secondary-800">Delivery by Lalamove</span>
                            </label>
                        </div>
                    </div>
                    
                    <div id="address_container" style="display: none;">
                        <label for="delivery_address" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Delivery Address</label>
                        <textarea name="delivery_address" id="delivery_address" rows="4" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all" placeholder="Enter complete shipping address..."></textarea>
                    </div>

                    <script>
                    function toggleAddress(radio) {
                        const addrContainer = document.getElementById('address_container');
                        const addrInput = document.getElementById('delivery_address');
                        if (radio.value === 'Lalamove') {
                            addrContainer.style.display = 'block';
                            addrInput.required = true;
                        } else {
                            addrContainer.style.display = 'none';
                            addrInput.required = false;
                            addrInput.value = 'Self-Pickup';
                        }
                    }
                    // Initialize
                    document.addEventListener('DOMContentLoaded', () => {
                        const defaultRadio = document.querySelector('input[name="delivery_method"]:checked');
                        if (defaultRadio) toggleAddress(defaultRadio);
                    });
                    </script>

                    <!-- Payment Method Selection -->
                    <div class="space-y-3">
                        <label class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Select Payment Method</label>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- FPX -->
                            <label class="border border-secondary-200 rounded-2xl p-4 flex flex-col items-center justify-center text-center cursor-pointer hover:border-primary-500 transition-all bg-secondary-50 [&:has(input:checked)]:border-primary-600 [&:has(input:checked)]:bg-primary-50/10">
                                <input type="radio" name="payment_channel" value="fpx" checked class="sr-only">
                                <i class="fa-solid fa-building-columns text-2xl text-primary-600 mb-2"></i>
                                <span class="text-xs font-extrabold text-secondary-800">Online Banking (FPX)</span>
                            </label>
                            
                            <!-- DuitNow QR -->
                            <label class="border border-secondary-200 rounded-2xl p-4 flex flex-col items-center justify-center text-center cursor-pointer hover:border-primary-500 transition-all bg-secondary-50 [&:has(input:checked)]:border-primary-600 [&:has(input:checked)]:bg-primary-50/10">
                                <input type="radio" name="payment_channel" value="qr" class="sr-only">
                                <i class="fa-solid fa-qrcode text-2xl text-primary-600 mb-2"></i>
                                <span class="text-xs font-extrabold text-secondary-800">DuitNow QR Code</span>
                            </label>
                            
                            <!-- Credit/Debit Card -->
                            <label class="border border-secondary-200 rounded-2xl p-4 flex flex-col items-center justify-center text-center cursor-pointer hover:border-primary-500 transition-all bg-secondary-50 [&:has(input:checked)]:border-primary-600 [&:has(input:checked)]:bg-primary-50/10">
                                <input type="radio" name="payment_channel" value="card" class="sr-only">
                                <i class="fa-solid fa-credit-card text-2xl text-primary-600 mb-2"></i>
                                <span class="text-xs font-extrabold text-secondary-800">Credit/Debit Card</span>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-4 rounded-xl shadow-md hover:shadow-lg transition-all duration-200 flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Proceed to Pay</span>
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Right: Order Summary -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white border border-secondary-200 p-8 rounded-3xl shadow-sm">
                <h3 class="text-xs font-bold text-secondary-500 uppercase tracking-wider mb-4">Order Summary</h3>
                <div class="border-b border-secondary-100 pb-4 mb-4">
                    <p class="text-xs text-secondary-400">Supplier</p>
                    <p class="font-extrabold text-secondary-800 text-base leading-snug"><i class="fa-solid fa-store text-primary-500 mr-1.5"></i><?php echo htmlspecialchars($vendor_name); ?></p>
                </div>
                
                <!-- Items list -->
                <div class="divide-y divide-secondary-100 max-h-60 overflow-y-auto mb-6">
                    <?php foreach ($items as $item): ?>
                        <div class="py-3 flex justify-between items-center text-sm gap-2">
                            <div class="truncate">
                                <p class="font-bold text-secondary-800 truncate"><?php echo htmlspecialchars($item['product_name']); ?></p>
                                <span class="text-secondary-400 text-xs"><?php echo $item['qty']; ?> units &times; <?php echo format_price($item['price']); ?></span>
                            </div>
                            <span class="font-semibold text-secondary-800 text-right whitespace-nowrap"><?php echo format_price($item['subtotal']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Financial details -->
                <div class="border-t border-secondary-100 pt-4 space-y-3">
                    <div class="flex justify-between items-center text-xs text-secondary-500 font-semibold">
                        <span>Items Subtotal:</span>
                        <span><?php echo format_price($vendor_total); ?></span>
                    </div>
                    <div class="flex justify-between items-center text-xs text-secondary-500 font-semibold">
                        <span>Shipping/Delivery:</span>
                        <span class="text-emerald-600 font-bold">FREE</span>
                    </div>
                    <div class="border-t border-secondary-100 pt-3 flex justify-between items-baseline">
                        <span class="font-bold text-secondary-800 text-sm">Grand Total:</span>
                        <span class="font-black text-primary-600 text-2xl"><?php echo format_price($vendor_total); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const vendorState = "<?php echo addslashes($vendor_state); ?>".toLowerCase().trim();
    
    // Fetch buyer's state using IP API
    fetch('http://ip-api.com/json/')
        .then(response => response.json())
        .then(data => {
            if (data && data.regionName) {
                const buyerState = data.regionName.toLowerCase().trim();
                console.log("Buyer State: " + buyerState + ", Vendor State: " + vendorState);
                
                // Compare states. Simple include check to handle slight variations (e.g. "Kuala Lumpur" vs "Federal Territory of Kuala Lumpur")
                let statesMatch = buyerState.includes(vendorState) || vendorState.includes(buyerState);
                
                if (!statesMatch && vendorState !== '') {
                    Swal.fire({
                        title: 'Different State Detected!',
                        html: `You appear to be in <b>${data.regionName}</b>, but this vendor is located in <b><?php echo htmlspecialchars($vendor_state); ?></b>.<br><br>Are you sure you want to proceed with this order?`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, proceed',
                        cancelButtonText: 'No, cancel order',
                        confirmButtonColor: '#059669',
                        cancelButtonColor: '#dc2626'
                    }).then((result) => {
                        if (!result.isConfirmed) {
                            window.location.href = 'cart.php';
                        }
                    });
                }
            }
        })
        .catch(err => console.error('IP Geolocation failed:', err));
});
</script>

<?php include __DIR__ . '/includes/buyer_footer.php'; ?>
