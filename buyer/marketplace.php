<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

// Retrieve filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$vendor_id = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;
$state = isset($_GET['state']) ? sanitize_input($_GET['state']) : '';
$min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;

// Construct Query
$where_clauses = ["p.status = 'Available'", "v.verification_status = 'Approved'"];
$bind_types = "";
$bind_params = [];

if (!empty($search)) {
    $where_clauses[] = "(p.product_name LIKE ? OR p.description LIKE ?)";
    $bind_types .= "ss";
    $search_like = "%" . $search . "%";
    $bind_params[] = $search_like;
    $bind_params[] = $search_like;
}

if ($category_id > 0) {
    $where_clauses[] = "p.category_id = ?";
    $bind_types .= "i";
    $bind_params[] = $category_id;
}

if ($vendor_id > 0) {
    $where_clauses[] = "p.vendor_id = ?";
    $bind_types .= "i";
    $bind_params[] = $vendor_id;
}

if (!empty($state)) {
    $where_clauses[] = "v.business_state = ?";
    $bind_types .= "s";
    $bind_params[] = $state;
}

if ($min_price !== null) {
    $where_clauses[] = "p.price >= ?";
    $bind_types .= "d";
    $bind_params[] = $min_price;
}

if ($max_price !== null) {
    $where_clauses[] = "p.price <= ?";
    $bind_types .= "d";
    $bind_params[] = $max_price;
}

$where_sql = implode(" AND ", $where_clauses);

// Core Query - Order by Ad Package (Enterprise first, then Growth, then Starter, then none) and then product date
$query = "
    SELECT p.*, v.business_name, v.business_state, v.business_logo, c.category_name,
           (SELECT package_type FROM featured_ads fa WHERE fa.vendor_id = p.vendor_id AND fa.status = 'Active' AND fa.payment_status = 'Paid' LIMIT 1) as active_ad
    FROM products p
    JOIN vendors v ON p.vendor_id = v.vendor_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE {$where_sql}
    ORDER BY 
        CASE 
            WHEN active_ad = 'Enterprise' THEN 1 
            WHEN active_ad = 'Growth' THEN 2 
            WHEN active_ad = 'Starter' THEN 3 
            ELSE 4 
        END ASC, 
        p.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($bind_types)) {
    $stmt->bind_param($bind_types, ...$bind_params);
}
$stmt->execute();
$products_res = $stmt->get_result();

$pageTitle = "B2B Marketplace";
$activePage = "marketplace";
include __DIR__ . '/includes/buyer_header.php';
?>

<div class="flex flex-col lg:flex-row gap-8">
    <!-- Filters Sidebar -->
    <aside class="w-full lg:w-64 bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm h-fit">
        <div class="flex justify-between items-center mb-6">
            <h2 class="font-bold font-outfit text-secondary-800 text-lg">Filters</h2>
            <a href="marketplace.php" class="text-xs font-semibold text-secondary-400 hover:text-primary-600 transition-colors">Clear All</a>
        </div>
        
        <form action="marketplace.php" method="GET" class="space-y-6">
            <!-- Keyword search -->
            <div>
                <label for="search" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Search Product</label>
                <div class="relative">
                    <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl pl-10 pr-4 py-2.5 text-xs text-secondary-800 placeholder-secondary-400 focus:outline-none focus:border-primary-500" placeholder="e.g. Karipap">
                    <div class="absolute left-3 top-3 text-secondary-400 text-xs">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                </div>
            </div>
            
            <!-- Category -->
            <div>
                <label for="category_id" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Category</label>
                <select name="category_id" id="category_id" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-3 py-2.5 text-xs text-secondary-800 focus:outline-none focus:border-primary-500">
                    <option value="0">All Categories</option>
                    <?php
                    $cat_opts = $conn->query("SELECT * FROM categories");
                    while ($cat_opt = $cat_opts->fetch_assoc()) {
                        $sel = ($category_id == $cat_opt['category_id']) ? 'selected' : '';
                        echo "<option value='{$cat_opt['category_id']}' {$sel}>" . htmlspecialchars($cat_opt['category_name']) . "</option>";
                    }
                    ?>
                </select>
            </div>
            
            <!-- Malaysian State -->
            <div>
                <label for="state" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Vendor State</label>
                <select name="state" id="state" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-3 py-2.5 text-xs text-secondary-800 focus:outline-none focus:border-primary-500">
                    <option value="">All States</option>
                    <?php foreach ($MALAYSIAN_STATES as $st_opt): ?>
                        <option value="<?php echo $st_opt; ?>" <?php echo ($state === $st_opt) ? 'selected' : ''; ?>><?php echo $st_opt; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Price Range -->
            <div>
                <label class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Price Range (RM)</label>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" step="0.01" name="min_price" value="<?php echo $min_price !== null ? $min_price : ''; ?>" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-3 py-2.5 text-xs text-secondary-800 placeholder-secondary-400 focus:outline-none focus:border-primary-500" placeholder="Min">
                    <input type="number" step="0.01" name="max_price" value="<?php echo $max_price !== null ? $max_price : ''; ?>" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-3 py-2.5 text-xs text-secondary-800 placeholder-secondary-400 focus:outline-none focus:border-primary-500" placeholder="Max">
                </div>
            </div>
            
            <!-- Apply button -->
            <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-xl text-xs transition-colors">
                Apply Filters
            </button>
        </form>
    </aside>

    <!-- Products Grid -->
    <div class="flex-grow">
        <!-- Marketplace Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Available Products</h1>
                <p class="text-secondary-500 text-sm mt-0.5">Showing <?php echo $products_res->num_rows; ?> wholesale listings</p>
            </div>
        </div>

        <?php if ($products_res->num_rows > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                <?php 
                while ($prod = $products_res->fetch_assoc()): 
                    $ad = $prod['active_ad'];
                    $border_class = 'border-secondary-200';
                    $bg_class = 'bg-white';
                    
                    if ($ad === 'Enterprise') {
                        $border_class = 'border-amber-400 ring-2 ring-amber-400/20';
                        $bg_class = 'bg-gradient-to-b from-amber-50/20 to-white';
                    } elseif ($ad === 'Growth') {
                        $border_class = 'border-primary-400';
                    } elseif ($ad === 'Starter') {
                        $border_class = 'border-secondary-300';
                    }
                ?>
                    <div class="<?php echo $bg_class . ' ' . $border_class; ?> border rounded-2xl overflow-hidden shadow-sm hover-lift relative flex flex-col">
                        <!-- Ad Badging -->
                        <?php if ($ad === 'Enterprise'): ?>
                            <div class="absolute top-3 right-3 bg-amber-500 text-white text-[9px] uppercase font-bold px-2 py-0.5 rounded-full shadow-sm z-10">
                                <i class="fa-solid fa-crown mr-1"></i>Enterprise
                            </div>
                        <?php elseif ($ad === 'Growth'): ?>
                            <div class="absolute top-3 right-3 bg-primary-600 text-white text-[9px] uppercase font-bold px-2 py-0.5 rounded-full shadow-sm z-10">
                                <i class="fa-solid fa-ranking-star mr-1"></i>Featured
                            </div>
                        <?php elseif ($ad === 'Starter'): ?>
                            <div class="absolute top-3 right-3 bg-slate-100 text-slate-600 border border-slate-200 text-[9px] uppercase font-bold px-2 py-0.5 rounded-full z-10">
                                Promoted
                            </div>
                        <?php endif; ?>

                    <!-- Product Image -->
                    <img src="<?php echo get_product_image($prod['product_image']); ?>" alt="Product" class="w-full h-48 object-cover bg-secondary-50">

                    <!-- Content -->
                    <div class="p-5 flex-grow flex flex-col">
                        <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider mb-1">
                            <?php echo htmlspecialchars($prod['category_name']); ?>
                        </span>
                        <h3 class="font-bold text-secondary-800 text-sm leading-snug line-clamp-2 mb-2 min-h-[40px]">
                            <?php echo htmlspecialchars($prod['product_name']); ?>
                        </h3>
                        
                        <div class="flex justify-between items-center mb-4 mt-auto">
                            <span class="text-primary-600 font-extrabold text-sm"><?php echo format_price($prod['price']); ?></span>
                            <span class="text-secondary-500 text-[10px]">Min: <?php echo $prod['minimum_order']; ?> pcs</span>
                        </div>
                        
                        <!-- Vendor details -->
                        <div class="border-t border-secondary-100 pt-3 mt-4 flex items-center space-x-2.5">
                            <a href="vendor_profile.php?id=<?php echo $prod['vendor_id']; ?>" class="block flex-shrink-0">
                                <img src="<?php echo get_vendor_logo($prod['business_logo']); ?>" alt="Vendor Logo" class="w-8 h-8 rounded-full object-cover bg-secondary-50 border border-secondary-100 hover:opacity-85 transition-opacity">
                            </a>
                            <div class="truncate">
                                <p class="text-secondary-800 text-xs font-bold truncate leading-tight">
                                    <a href="vendor_profile.php?id=<?php echo $prod['vendor_id']; ?>" class="hover:text-primary-650 transition-colors">
                                        <?php echo htmlspecialchars($prod['business_name']); ?>
                                    </a>
                                </p>
                                <span class="text-secondary-400 text-[10px]"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($prod['business_state']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="px-5 pb-5 pt-0">
                        <a href="product_details.php?id=<?php echo $prod['product_id']; ?>" class="block w-full text-center bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 rounded-xl text-xs transition-colors duration-200">
                            View Details
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="bg-white border border-secondary-200 rounded-3xl p-12 text-center shadow-sm">
            <div class="w-16 h-16 bg-secondary-50 text-secondary-400 rounded-full flex items-center justify-center mx-auto mb-4 font-bold text-2xl">
                <i class="fa-solid fa-cubes"></i>
            </div>
            <h3 class="font-bold text-secondary-850">No products found</h3>
            <p class="text-xs text-secondary-500 mt-1">Try relaxing your search terms or clearing active filter settings.</p>
        </div>
    <?php endif; ?>
</div>
</div>

<?php include __DIR__ . '/includes/buyer_footer.php'; ?>
