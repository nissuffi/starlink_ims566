<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    set_flash_message('error', 'Invalid product ID.');
    header("Location: marketplace.php");
    exit;
}

// Fetch product details with explicit v.user_id
$query = "
    SELECT p.*, v.business_name, v.business_state, v.business_address, v.business_description, v.business_logo, v.user_id, c.category_name, u.phone as vendor_phone
    FROM products p
    JOIN vendors v ON p.vendor_id = v.vendor_id
    JOIN categories c ON p.category_id = c.category_id
    JOIN users u ON v.user_id = u.user_id
    WHERE p.product_id = ? AND p.status = 'Available' AND v.verification_status = 'Approved'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_res = $stmt->get_result();

if ($product_res->num_rows == 0) {
    set_flash_message('error', 'Product not found or unavailable.');
    header("Location: marketplace.php");
    exit;
}

$product = $product_res->fetch_assoc();

// Determine access constraints
$logged_in = is_logged_in();
$user_role = $logged_in ? $_SESSION['role'] : 'guest';
$can_buy = ($user_role === 'buyer' || $user_role === 'guest');

$pageTitle = $product['product_name'];
$activePage = "marketplace";
include __DIR__ . '/includes/buyer_header.php';
?>

<div class="space-y-8">
    <!-- Breadcrumbs -->
    <nav class="text-xs font-semibold text-secondary-400 no-print">
        <a href="marketplace.php" class="hover:text-primary-600 transition-colors">Marketplace</a> &gt; 
        <span class="text-secondary-600"><?php echo htmlspecialchars($product['category_name']); ?></span> &gt;
        <span class="text-secondary-800"><?php echo htmlspecialchars($product['product_name']); ?></span>
    </nav>

    <!-- Product Layout Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left Column: Product Image -->
        <div class="lg:col-span-7 bg-white border border-secondary-200 rounded-3xl overflow-hidden shadow-sm p-4">
            <img src="<?php echo get_product_image($product['product_image']); ?>" alt="Product image" class="w-full h-[450px] object-cover rounded-2xl bg-secondary-50">
        </div>
        
        <!-- Right Column: Product Order Panel -->
        <div class="lg:col-span-5 flex flex-col space-y-6">
            <div class="bg-white border border-secondary-200 p-8 rounded-3xl shadow-sm space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-primary-600"><?php echo htmlspecialchars($product['category_name']); ?></span>
                    <h1 class="text-3xl font-extrabold font-outfit text-secondary-800 mt-1 leading-snug"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                </div>
                
                <div class="flex justify-between items-baseline border-b border-secondary-100 pb-5">
                    <span class="text-3xl font-black text-primary-600"><?php echo format_price($product['price']); ?></span>
                    <span class="text-secondary-400 text-xs font-semibold">Price per unit</span>
                </div>
                
                <p class="text-secondary-500 text-sm leading-relaxed">
                    <?php echo nl2br(htmlspecialchars($product['description'] ?: 'No product description available.')); ?>
                </p>
                
                <div class="bg-secondary-50 border border-secondary-200 rounded-2xl p-4 flex items-center justify-between text-xs text-secondary-600 font-semibold">
                    <span>Minimum Order Quantity:</span>
                    <span class="bg-primary-50 text-primary-700 px-2.5 py-1 rounded-lg border border-primary-200"><?php echo $product['minimum_order']; ?> units</span>
                </div>
                
                <!-- Order Action Panel -->
                <?php if ($can_buy): ?>
                    <form action="cart.php" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                        
                        <div>
                            <label for="qty" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Quantity</label>
                            <div class="flex items-center space-x-3">
                                <input type="number" name="qty" id="qty" min="<?php echo $product['minimum_order']; ?>" value="<?php echo $product['minimum_order']; ?>" class="bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-sm text-secondary-800 font-bold focus:outline-none focus:border-primary-500 w-32">
                                <span class="text-secondary-400 text-xs">units</span>
                            </div>
                        </div>
                        
                        <?php if ($logged_in): ?>
                            <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-bold py-4 rounded-xl shadow-md hover:shadow-lg transition-all duration-200 flex items-center justify-center space-x-2">
                                <i class="fa-solid fa-cart-plus"></i>
                                <span>Add to Cart</span>
                            </button>
                        <?php else: ?>
                            <a href="<?php echo BASE_URL; ?>register.php" class="block w-full text-center bg-primary-600 hover:bg-primary-700 text-white font-bold py-4 rounded-xl shadow-md hover:shadow-lg transition-all duration-200">
                                Register to Purchase
                            </a>
                            <p class="text-secondary-400 text-[10px] text-center">You must have a Buyer account to checkout orders.</p>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <div class="bg-red-50 border border-red-200 p-4 rounded-2xl text-xs text-red-700 flex items-start space-x-2">
                        <i class="fa-solid fa-circle-info mt-0.5 text-base"></i>
                        <div>
                            <p class="font-bold">Ordering Restricted</p>
                            <p class="mt-0.5">Your logged-in role (<?php echo ucfirst($user_role); ?>) is restricted from purchasing products. Only Business Buyers can complete orders.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Vendor Info Card -->
            <div class="bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm space-y-4">
                <h3 class="text-xs font-bold text-secondary-500 uppercase tracking-wider">Supplier Information</h3>
                
                <div class="flex items-center space-x-4">
                    <a href="vendor_profile.php?id=<?php echo $product['vendor_id']; ?>" class="block flex-shrink-0">
                        <img src="<?php echo get_vendor_logo($product['business_logo']); ?>" alt="Logo" class="w-12 h-12 rounded-xl object-cover border border-secondary-100 bg-secondary-50 hover:opacity-85 transition-opacity">
                    </a>
                    <div>
                        <h4 class="font-bold text-secondary-800 text-base leading-tight">
                            <a href="vendor_profile.php?id=<?php echo $product['vendor_id']; ?>" class="hover:text-primary-650 transition-colors">
                                <?php echo htmlspecialchars($product['business_name']); ?>
                            </a>
                        </h4>
                        <span class="text-primary-600 text-xs font-semibold"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($product['business_state']); ?></span>
                    </div>
                </div>
                
                <p class="text-secondary-500 text-xs leading-relaxed line-clamp-3">
                    <?php echo htmlspecialchars($product['business_description'] ?: 'No business description provided.'); ?>
                </p>
                
                <div class="border-t border-secondary-100 pt-3 text-[11px] text-secondary-400 space-y-2">
                    <p><i class="fa-solid fa-phone mr-1.5 w-4"></i><?php echo htmlspecialchars($product['vendor_phone']); ?></p>
                    <p class="truncate"><i class="fa-solid fa-map-location-dot mr-1.5 w-4"></i><?php echo htmlspecialchars($product['business_address']); ?></p>
                    
                    <?php if ($logged_in && $user_role === 'buyer'): ?>
                        <div class="pt-2">
                            <a href="chats.php?with=<?php echo $product['user_id']; ?>" class="w-full bg-secondary-100 hover:bg-secondary-200 text-secondary-700 font-bold py-2.5 rounded-xl text-xs transition-all flex items-center justify-center space-x-1.5 border border-secondary-200 text-center no-print">
                                <i class="fa-solid fa-comments"></i>
                                <span>Chat with Supplier</span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/buyer_footer.php'; ?>
