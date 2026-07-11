<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('vendor');

$vendor_id = $_SESSION['vendor_id'];
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id <= 0) {
    set_flash_message('error', "Invalid product ID.");
    header("Location: products.php");
    exit;
}

// Fetch product details
$query = "
    SELECT p.*, c.category_name 
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    WHERE p.product_id = ? AND p.vendor_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $product_id, $vendor_id);
$stmt->execute();
$prod_res = $stmt->get_result();

if ($prod_res->num_rows === 0) {
    set_flash_message('error', "Product not found or unauthorized.");
    header("Location: products.php");
    exit;
}

$product = $prod_res->fetch_assoc();

$CUSTOM_PAGE_TITLE = "Product: " . $product['product_name'];
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <!-- Breadcrumbs -->
    <nav class="text-xs font-semibold text-secondary-400 no-print">
        <a href="products.php" class="hover:text-primary-600 transition-colors">My Products</a> &gt; 
        <span class="text-secondary-600"><?php echo htmlspecialchars($product['category_name']); ?></span> &gt;
        <span class="text-secondary-800"><?php echo htmlspecialchars($product['product_name']); ?></span>
    </nav>

    <!-- Product Layout Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left: Image Preview -->
        <div class="lg:col-span-7 bg-white border border-secondary-200 rounded-3xl p-4 shadow-sm">
            <img src="<?php echo get_product_image($product['product_image']); ?>" alt="Product image" class="w-full h-[400px] object-cover rounded-2xl bg-secondary-50">
        </div>
        
        <!-- Right: Actions & Details -->
        <div class="lg:col-span-5 flex flex-col space-y-6">
            <div class="bg-white border border-secondary-200 p-8 rounded-3xl shadow-sm space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-primary-600"><?php echo htmlspecialchars($product['category_name']); ?></span>
                    <h1 class="text-3xl font-extrabold font-outfit text-secondary-800 mt-1 leading-tight"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                </div>
                
                <div class="flex justify-between items-baseline border-b border-secondary-100 pb-5">
                    <span class="text-3xl font-black text-primary-600"><?php echo format_price($product['price']); ?></span>
                    <span class="text-secondary-400 text-xs font-semibold">Price per unit</span>
                </div>
                
                <div class="space-y-4">
                    <div class="flex justify-between text-xs text-secondary-500 font-semibold bg-secondary-50 p-3.5 rounded-xl border border-secondary-200">
                        <span>Minimum Order Quantity:</span>
                        <span class="text-secondary-800 font-bold"><?php echo $product['minimum_order']; ?> units</span>
                    </div>
                    <div class="flex justify-between text-xs text-secondary-500 font-semibold bg-secondary-50 p-3.5 rounded-xl border border-secondary-200">
                        <span>Listing Status:</span>
                        <span class="px-2 py-0.5 rounded-md font-bold uppercase text-[10px] <?php echo ($product['status'] === 'Available') ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'; ?>">
                            <?php echo $product['status']; ?>
                        </span>
                    </div>
                </div>
                
                <p class="text-secondary-500 text-sm leading-relaxed">
                    <?php echo nl2br(htmlspecialchars($product['description'] ?: 'No product description available.')); ?>
                </p>
                
                <!-- Action Buttons -->
                <div class="grid grid-cols-2 gap-4 border-t border-secondary-100 pt-6">
                    <a href="edit_product.php?id=<?php echo $product['product_id']; ?>" class="w-full bg-secondary-800 hover:bg-secondary-900 text-white font-bold py-3.5 rounded-xl text-center text-sm shadow-sm transition-all">
                        <i class="fa-solid fa-pen mr-1.5"></i>Edit Details
                    </a>
                    
                    <form action="products.php" method="POST" class="w-full">
                        <input type="hidden" name="delete_product_id" value="<?php echo $product['product_id']; ?>">
                        <button type="submit" onclick="return confirm('Are you sure you want to delete this product?')" class="w-full bg-red-50 hover:bg-red-100 text-red-650 font-bold py-3.5 rounded-xl text-center text-sm transition-colors border border-red-200">
                            <i class="fa-solid fa-trash-can mr-1.5"></i>Delete Product
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
