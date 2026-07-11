<?php
$pageTitle = "Supplier Profile";
$activePage = "marketplace";
include "includes/buyer_header.php";

$vendorId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch vendor info
$query = "
    SELECT v.*, u.full_name, u.email, u.phone 
    FROM vendors v 
    JOIN users u ON v.user_id = u.user_id 
    WHERE v.vendor_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $vendorId);
$stmt->execute();
$vendor = $stmt->get_result()->fetch_assoc();

if (!$vendor) {
    echo "<div class='p-8 text-center'><h2 class='text-lg font-bold text-secondary-800'>Supplier not found.</h2><a href='marketplace.php' class='text-primary-600 hover:underline mt-2 inline-block'>Return to Marketplace</a></div>";
    include "includes/buyer_footer.php";
    exit;
}

// Fetch vendor products
$prod_query = "
    SELECT p.*, c.category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.category_id 
    WHERE p.vendor_id = ? AND p.status = 'Available'
    ORDER BY p.created_at DESC";
$prod_stmt = $conn->prepare($prod_query);
$prod_stmt->bind_param("i", $vendorId);
$prod_stmt->execute();
$products_res = $prod_stmt->get_result();
$products = [];
while ($row = $products_res->fetch_assoc()) {
    $products[] = $row;
}
?>

<div class="max-w-6xl mx-auto p-4 sm:p-6 lg:p-8 space-y-8">
    <!-- Back Navigation -->
    <div>
        <a href="marketplace.php" class="inline-flex items-center text-xs font-bold text-secondary-500 hover:text-primary-650 transition-colors">
            <i class="fa-solid fa-arrow-left mr-2"></i> Back to Marketplace
        </a>
    </div>

    <!-- Vendor Banner & Profile Card Header -->
    <div class="bg-white border border-secondary-200 rounded-3xl overflow-hidden shadow-sm">
        <!-- Cover Photo Banner -->
        <div class="h-48 sm:h-64 bg-cover bg-center relative" style="background-image: url('<?php echo get_product_image($vendor['business_cover_photo']); ?>');">
            <div class="absolute inset-0 bg-black/35 z-0"></div>
        </div>
        
        <!-- Vendor Profile Info Block -->
        <div class="p-6 sm:p-8 relative z-10 -mt-16 flex flex-col sm:flex-row items-center sm:items-start text-center sm:text-left gap-6">
            <!-- Logo -->
            <img 
                src="<?php echo get_vendor_logo($vendor['business_logo']); ?>" 
                alt="Logo" 
                class="w-32 h-32 rounded-2xl object-cover border-4 border-white shadow-md bg-secondary-50 flex-shrink-0"
            >
            
            <!-- Details -->
            <div class="flex-grow pt-16 sm:pt-4">
                <div class="flex flex-col sm:flex-row justify-between items-center sm:items-start gap-4">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black font-outfit text-secondary-800 leading-tight">
                            <?php echo htmlspecialchars($vendor['business_name']); ?>
                        </h1>
                        <span class="inline-flex items-center text-xs font-bold text-primary-600 bg-primary-50 px-2.5 py-1 rounded-full mt-2">
                            <i class="fa-solid fa-location-dot mr-1.5"></i> <?php echo htmlspecialchars($vendor['business_state']); ?> Supplier
                        </span>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex flex-wrap gap-3 mt-2">
                        <a href="chats.php?with=<?php echo $vendor['user_id']; ?>" class="bg-primary-600 hover:bg-primary-700 text-white font-bold px-5 py-2.5 rounded-xl text-xs flex items-center gap-2 shadow-sm transition-all">
                            <i class="fa-solid fa-comment-dots"></i> Chat Supplier
                        </a>
                        <a href="mailto:<?php echo htmlspecialchars($vendor['email']); ?>" class="bg-secondary-100 hover:bg-secondary-200 text-secondary-700 font-bold px-5 py-2.5 rounded-xl text-xs flex items-center gap-2 transition-all">
                            <i class="fa-solid fa-envelope"></i> Email Us
                        </a>
                    </div>
                </div>
                
                <p class="text-secondary-500 text-sm mt-6 max-w-2xl leading-relaxed">
                    <?php echo htmlspecialchars($vendor['business_description'] ?: 'No business description provided by this vendor.'); ?>
                </p>
                
                <!-- Metadata Details Row -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 mt-6 pt-6 border-t border-secondary-100 text-xs text-secondary-600">
                    <div>
                        <span class="block text-secondary-400 font-bold uppercase tracking-wider text-[10px]">Contact Person</span>
                        <span class="font-semibold text-secondary-850 mt-0.5 block"><?php echo htmlspecialchars($vendor['full_name']); ?></span>
                    </div>
                    <div>
                        <span class="block text-secondary-400 font-bold uppercase tracking-wider text-[10px]">Phone Number</span>
                        <span class="font-semibold text-secondary-850 mt-0.5 block"><?php echo htmlspecialchars($vendor['phone']); ?></span>
                    </div>
                    <div>
                        <span class="block text-secondary-400 font-bold uppercase tracking-wider text-[10px]">Warehouse Address</span>
                        <span class="font-semibold text-secondary-850 mt-0.5 block"><?php echo htmlspecialchars($vendor['business_address']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vendor's Products Catalog -->
    <div class="space-y-6">
        <div class="border-b border-secondary-200 pb-4">
            <h2 class="text-xl font-bold font-outfit text-secondary-800">Products Catalog</h2>
            <p class="text-xs text-secondary-500 mt-1">Browse all B2B wholesale listings supplied by <?php echo htmlspecialchars($vendor['business_name']); ?>.</p>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="bg-white border border-secondary-200 rounded-3xl p-12 text-center shadow-sm">
                <div class="w-16 h-16 bg-secondary-50 text-secondary-400 rounded-full flex items-center justify-center mx-auto mb-4 font-bold text-2xl">
                    <i class="fa-solid fa-box-open"></i>
                </div>
                <h3 class="font-bold text-secondary-850">No active listings</h3>
                <p class="text-xs text-secondary-500 mt-1">This vendor has not published any products yet.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($products as $p): ?>
                    <div class="bg-white border border-secondary-200 rounded-2xl overflow-hidden shadow-sm hover-lift flex flex-col">
                        <img 
                            src="<?php echo get_product_image($p['product_image']); ?>" 
                            alt="Product" 
                            class="w-full h-48 object-cover bg-secondary-50"
                        >
                        <div class="p-5 flex-grow flex flex-col">
                            <span class="text-secondary-400 text-[10px] font-bold uppercase tracking-wider mb-1">
                                <?php echo htmlspecialchars($p['category_name']); ?>
                            </span>
                            <h3 class="font-bold text-secondary-800 text-sm leading-snug line-clamp-2 mb-2 min-h-[40px]">
                                <?php echo htmlspecialchars($p['product_name']); ?>
                            </h3>
                            
                            <div class="flex justify-between items-center mb-4 mt-auto">
                                <span class="text-primary-600 font-extrabold text-sm"><?php echo format_price($p['price']); ?></span>
                                <span class="text-secondary-500 text-[10px]">Min: <?php echo $p['minimum_order']; ?> pcs</span>
                            </div>
                            
                            <a href="product_details.php?id=<?php echo $p['product_id']; ?>" class="block w-full text-center bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 rounded-xl text-xs transition-colors duration-200">
                                Order Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include "includes/buyer_footer.php"; ?>
