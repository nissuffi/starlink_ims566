<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('buyer');

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? sanitize_input($_POST['action']) : '';
    $pid = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    
    // Fetch product info to verify minimum order
    if ($pid > 0) {
        $p_query = $conn->query("SELECT minimum_order, product_name FROM products WHERE product_id = $pid");
        if ($p_query->num_rows > 0) {
            $product_info = $p_query->fetch_assoc();
            $min_order = $product_info['minimum_order'];
        } else {
            $min_order = 1;
        }
    }
    
    if ($action === 'add') {
        $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : $min_order;
        add_to_cart($pid, $qty, $min_order);
        set_flash_message('success', "Added " . htmlspecialchars($product_info['product_name']) . " to your cart.");
        header("Location: cart.php");
        exit;
        
    } elseif ($action === 'update') {
        $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
        update_cart_qty($pid, $qty, $min_order);
        set_flash_message('success', "Updated quantity for " . htmlspecialchars($product_info['product_name']) . ".");
        header("Location: cart.php");
        exit;
        
    } elseif ($action === 'delete') {
        remove_from_cart($pid);
        set_flash_message('success', "Removed item from cart.");
        header("Location: cart.php");
        exit;
        
    } elseif ($action === 'clear') {
        clear_cart();
        set_flash_message('success', "Cleared your cart.");
        header("Location: cart.php");
        exit;
    }
}

$cart = get_cart();
$grouped_cart = [];
$cart_has_items = !empty($cart);

if ($cart_has_items) {
    // Fetch products in cart
    $pids = implode(',', array_keys($cart));
    $query = "
        SELECT p.*, v.vendor_id, v.business_name, c.category_name 
        FROM products p 
        JOIN vendors v ON p.vendor_id = v.vendor_id 
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id IN ({$pids}) AND p.status = 'Available'";
    $products_res = $conn->query($query);
    
    if ($products_res) {
        while ($prod = $products_res->fetch_assoc()) {
            $pid = $prod['product_id'];
            $vid = $prod['vendor_id'];
            $qty = $cart[$pid];
            $subtotal = $prod['price'] * $qty;
            
            $prod['qty'] = $qty;
            $prod['subtotal'] = $subtotal;
            
            $grouped_cart[$vid]['vendor_name'] = $prod['business_name'];
            $grouped_cart[$vid]['items'][] = $prod;
            
            if (!isset($grouped_cart[$vid]['total'])) {
                $grouped_cart[$vid]['total'] = 0;
            }
            $grouped_cart[$vid]['total'] += $subtotal;
        }
    }
}

$pageTitle = "Shopping Cart";
$activePage = "cart";
include __DIR__ . '/includes/buyer_header.php';
?>

<div class="space-y-8">
    <div class="flex justify-between items-center bg-white p-6 rounded-3xl border border-secondary-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Shopping Cart</h1>
            <p class="text-secondary-500 text-sm mt-0.5">Review and manage your wholesale selections</p>
        </div>
        <?php if ($cart_has_items): ?>
            <form action="cart.php" method="POST">
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="text-xs font-bold text-red-500 hover:text-red-700 hover:bg-red-50 border border-red-200 px-4 py-2 rounded-xl transition-all">
                    Clear Cart
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($cart_has_items && !empty($grouped_cart)): ?>
        <div class="space-y-8">
            <?php foreach ($grouped_cart as $vid => $vendor_group): ?>
                <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
                    <!-- Supplier Header -->
                    <div class="bg-secondary-50 px-6 py-4 border-b border-secondary-100 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
                        <span class="text-secondary-500 text-xs font-bold uppercase tracking-wider block">Supplier</span>
                        <h2 class="font-bold font-outfit text-secondary-800 text-base"><i class="fa-solid fa-store text-primary-500 mr-2"></i><?php echo htmlspecialchars($vendor_group['vendor_name']); ?></h2>
                    </div>
                    
                    <!-- Items List -->
                    <div class="divide-y divide-secondary-100">
                        <?php foreach ($vendor_group['items'] as $item): ?>
                            <div class="p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                                <div class="flex items-center space-x-4">
                                    <img src="<?php echo get_product_image($item['product_image']); ?>" alt="Product image" class="w-16 h-16 rounded-xl object-cover border border-secondary-100 bg-secondary-50">
                                    <div>
                                        <span class="text-[10px] bg-secondary-100 text-secondary-600 px-2 py-0.5 rounded-full font-bold uppercase"><?php echo htmlspecialchars($item['category_name']); ?></span>
                                        <h3 class="font-bold text-secondary-800 text-sm mt-1"><?php echo htmlspecialchars($item['product_name']); ?></h3>
                                        <p class="text-primary-600 font-semibold text-xs mt-0.5"><?php echo format_price($item['price']); ?> each</p>
                                    </div>
                                </div>
                                
                                <!-- Qty Update & Subtotal -->
                                <div class="flex flex-wrap items-center justify-between md:justify-end gap-6 w-full md:w-auto">
                                    <!-- Qty Control -->
                                    <form action="cart.php" method="POST" class="flex items-center space-x-2">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <label class="text-xs text-secondary-400 font-bold uppercase">Qty:</label>
                                        <input type="number" name="qty" min="<?php echo $item['minimum_order']; ?>" value="<?php echo $item['qty']; ?>" onchange="this.form.submit()" class="bg-secondary-50 border border-secondary-200 rounded-lg px-2 py-1 text-xs text-secondary-800 font-bold w-16 text-center">
                                    </form>
                                    
                                    <!-- Subtotal -->
                                    <div class="text-right">
                                        <span class="text-secondary-400 text-[10px] font-bold uppercase block">Subtotal</span>
                                        <span class="font-extrabold text-secondary-800 text-sm"><?php echo format_price($item['subtotal']); ?></span>
                                    </div>
                                    
                                    <!-- Remove -->
                                    <form action="cart.php" method="POST">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <button type="submit" class="text-secondary-400 hover:text-red-500 p-2 transition-colors">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Vendor Order Footer Checkout -->
                    <div class="bg-secondary-50/50 px-6 py-6 border-t border-secondary-100 flex flex-col sm:flex-row sm:justify-end sm:items-center gap-4">
                        <div class="text-right sm:mr-6">
                            <span class="text-secondary-500 text-xs font-semibold">Total for this supplier:</span>
                            <span class="font-black text-primary-600 text-xl block sm:inline-block sm:ml-2"><?php echo format_price($vendor_group['total']); ?></span>
                        </div>
                        <a href="checkout.php?vendor_id=<?php echo $vid; ?>" class="bg-primary-600 hover:bg-primary-700 text-white font-bold px-6 py-3 rounded-xl text-sm shadow-md text-center transition-all duration-200">
                            Proceed to Checkout
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="bg-white border border-secondary-200 rounded-3xl p-16 text-center max-w-xl mx-auto shadow-sm">
            <div class="w-20 h-20 bg-secondary-50 rounded-full flex items-center justify-center mx-auto mb-6 text-secondary-300">
                <i class="fa-solid fa-cart-shopping text-3xl"></i>
            </div>
            <h2 class="text-2xl font-extrabold font-outfit text-secondary-800 mb-2">Your cart is empty</h2>
            <p class="text-secondary-500 text-sm mb-8">Browse the B2B marketplace to select products for your food outlet.</p>
            <a href="marketplace.php" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-6 py-3 rounded-xl shadow-md transition-all duration-200">
                Visit Marketplace
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/buyer_footer.php'; ?>
