<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('admin');

// Handle administrative product deletion
if (isset($_POST['admin_delete_product_id'])) {
    $delete_id = (int)$_POST['admin_delete_product_id'];
    
    // Fetch product details to remove photo
    $img_stmt = $conn->prepare("SELECT product_image FROM products WHERE product_id = ?");
    $img_stmt->bind_param("i", $delete_id);
    $img_stmt->execute();
    $prod_img = $img_stmt->get_result()->fetch_assoc();
    
    if ($prod_img) {
        $img_path = $prod_img['product_image'];
        if ($img_path !== 'assets/images/products/default.png') {
            @unlink(__DIR__ . '/../' . $img_path);
        }
        
        $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            set_flash_message('success', "Product ID #{$delete_id} administratively removed.");
        } else {
            set_flash_message('error', "Failed to remove product.");
        }
    }
    header("Location: products.php");
    exit;
}

// Fetch all products
$query = "
    SELECT p.*, v.business_name as supplier_name, v.business_state as supplier_state, c.category_name 
    FROM products p
    JOIN vendors v ON p.vendor_id = v.vendor_id
    JOIN categories c ON p.category_id = c.category_id
    ORDER BY p.created_at DESC";
$products_res = $conn->query($query);

$CUSTOM_PAGE_TITLE = "Monitor Products";
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="bg-white p-6 rounded-3xl border border-secondary-200 shadow-sm">
        <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Monitor Marketplace Products</h1>
        <p class="text-secondary-500 text-sm mt-0.5">Audit and manage active catalog uploads from all suppliers</p>
    </div>

    <!-- Products List -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        <?php if ($products_res && $products_res->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6 w-20">Image</th>
                            <th class="py-4 px-6">Product details</th>
                            <th class="py-4 px-6">Supplier Shop</th>
                            <th class="py-4 px-6">Category</th>
                            <th class="py-4 px-6">Price</th>
                            <th class="py-4 px-6">Min Order</th>
                            <th class="py-4 px-6">Status</th>
                            <th class="py-4 px-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php while ($p = $products_res->fetch_assoc()): ?>
                            <tr class="hover:bg-secondary-50/50 transition-colors">
                                <td class="py-4 px-6">
                                    <img src="<?php echo BASE_URL . htmlspecialchars($p['product_image']); ?>" alt="Product Preview" class="w-12 h-12 rounded-lg object-cover border border-secondary-100 bg-secondary-50">
                                </td>
                                <td class="py-4 px-6">
                                    <h3 class="font-bold text-secondary-800 text-sm leading-snug"><?php echo htmlspecialchars($p['product_name']); ?></h3>
                                    <span class="text-secondary-400 text-[10px] block mt-0.5">ID: #PRD-<?php echo $p['product_id']; ?> | Listed: <?php echo date('d M Y', strtotime($p['created_at'])); ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="font-bold text-secondary-800 block"><?php echo htmlspecialchars($p['supplier_name']); ?></span>
                                    <span class="text-secondary-400 text-xs mt-0.5 block"><i class="fa-solid fa-location-dot mr-1"></i>State: <?php echo htmlspecialchars($p['supplier_state']); ?></span>
                                </td>
                                <td class="py-4 px-6 font-medium text-secondary-650"><?php echo htmlspecialchars($p['category_name']); ?></td>
                                <td class="py-4 px-6 font-extrabold text-secondary-900"><?php echo format_price($p['price']); ?></td>
                                <td class="py-4 px-6 font-semibold text-secondary-550"><?php echo $p['minimum_order']; ?> units</td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-0.5 rounded-md font-bold uppercase text-[9px] <?php echo ($p['status'] === 'Available') ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'; ?>">
                                        <?php echo $p['status']; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <form action="products.php" method="POST" class="inline">
                                        <input type="hidden" name="admin_delete_product_id" value="<?php echo $p['product_id']; ?>">
                                        <button type="submit" onclick="return confirm('ADMIN WARNING: Are you sure you want to administratively REMOVE product #PRD-<?php echo $p['product_id']; ?>?')" class="bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold px-3 py-1.5 rounded-lg transition-colors border border-red-200">
                                            Remove Item
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="w-16 h-16 bg-secondary-50 rounded-full flex items-center justify-center mx-auto mb-4 text-secondary-400">
                    <i class="fa-solid fa-cubes text-2xl"></i>
                </div>
                <h3 class="font-bold text-secondary-800 text-lg mb-1">No products listed</h3>
                <p class="text-secondary-500 text-sm">There are no products listed in the system.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
