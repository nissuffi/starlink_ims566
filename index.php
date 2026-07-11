<?php
$CUSTOM_PAGE_TITLE = "Malaysia's B2B Food & Ingredient Network";
include __DIR__ . '/includes/header.php';

// Fetch Premium Vendors (with active Premium Advertisements)
$premium_vendors_query = "
    SELECT v.*, u.full_name, u.phone 
    FROM vendors v 
    JOIN users u ON v.user_id = u.user_id 
    JOIN featured_ads fa ON v.vendor_id = fa.vendor_id
    WHERE v.verification_status = 'Approved' 
      AND fa.package_type = 'Enterprise' 
      AND fa.status = 'Active' 
      AND fa.payment_status = 'Paid'
    GROUP BY v.vendor_id 
    LIMIT 4";
$premium_vendors_res = $conn->query($premium_vendors_query);

// Fallback to regular approved vendors if none are premium advertised yet
if ($premium_vendors_res->num_rows == 0) {
    $premium_vendors_query = "
        SELECT v.*, u.full_name, u.phone 
        FROM vendors v 
        JOIN users u ON v.user_id = u.user_id 
        WHERE v.verification_status = 'Approved' 
        LIMIT 4";
    $premium_vendors_res = $conn->query($premium_vendors_query);
}

// Fetch some Standard/Premium advertised products for recommendation section
$featured_products_query = "
    SELECT p.*, v.business_name, v.business_state, c.category_name
    FROM products p
    JOIN vendors v ON p.vendor_id = v.vendor_id
    JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN featured_ads fa ON v.vendor_id = fa.vendor_id AND fa.status = 'Active'
    WHERE p.status = 'Available' AND v.verification_status = 'Approved'
    ORDER BY CASE WHEN fa.package_type = 'Enterprise' THEN 1 WHEN fa.package_type = 'Standard' THEN 2 ELSE 3 END, p.created_at DESC
    LIMIT 4";
$featured_products_res = $conn->query($featured_products_query);
?>

<!-- Hero Banner Section -->
<section class="relative bg-secondary-900 rounded-3xl overflow-hidden py-20 px-6 sm:px-12 mb-16 shadow-xl">
    <div class="absolute inset-0 bg-gradient-to-r from-primary-900/90 to-secondary-900/60 mix-blend-multiply z-0"></div>
    <div class="relative z-10 max-w-3xl text-white">
        <span class="bg-primary-500/20 text-primary-300 border border-primary-500/30 px-3.5 py-1.5 rounded-full text-xs font-semibold uppercase tracking-wider mb-6 inline-block">Connecting Suppliers & Businesses</span>
        <h1 class="text-4xl sm:text-6xl font-extrabold font-outfit leading-tight mb-6">
            Source Wholesale Food Items Across Malaysia
        </h1>
        <p class="text-lg text-secondary-200 mb-8 max-w-2xl leading-relaxed">
            Starlink2 is a B2B network designed for Cafe, Restaurant, and Food Stall owners to purchase fresh kuih-muih, ingredients, desserts, and bread directly from verified local suppliers.
        </p>
        <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
            <a href="<?php echo BASE_URL; ?>buyer/marketplace.php" class="bg-primary-600 hover:bg-primary-700 text-white font-semibold px-8 py-4 rounded-xl text-center shadow-lg hover:shadow-xl transition-all duration-300">
                Browse Marketplace
            </a>
            <a href="<?php echo BASE_URL; ?>register.php" class="bg-white/10 hover:bg-white/20 text-white border border-white/20 font-semibold px-8 py-4 rounded-xl text-center backdrop-blur-sm transition-all duration-300">
                Register as Vendor
            </a>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="mb-16">
    <div class="flex justify-between items-end mb-8">
        <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold font-outfit text-secondary-800">Shop by Category</h2>
            <p class="text-secondary-500 text-sm mt-1">Select a category to find specialized B2B products</p>
        </div>
    </div>
    
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-4">
        <?php
        $cats_query = "SELECT * FROM categories";
        $cats_res = $conn->query($cats_query);
        $cat_icons = [
            'Kuih Muih' => 'fa-cookie',
            'Cake' => 'fa-cake-candles',
            'Dessert' => 'fa-ice-cream',
            'Frozen Food' => 'fa-snowflake',
            'Bread' => 'fa-bread-slice',
            'Beverage' => 'fa-mug-hot',
            'Snacks' => 'fa-apple-whole'
        ];
        while ($cat = $cats_res->fetch_assoc()):
            $icon = isset($cat_icons[$cat['category_name']]) ? $cat_icons[$cat['category_name']] : 'fa-utensils';
        ?>
            <a href="<?php echo BASE_URL; ?>buyer/marketplace.php?category_id=<?php echo $cat['category_id']; ?>" class="bg-white border border-secondary-200 hover:border-primary-500 p-6 rounded-2xl text-center hover-lift group">
                <div class="w-12 h-12 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center mx-auto mb-4 group-hover:bg-primary-600 group-hover:text-white transition-all-300">
                    <i class="fa-solid <?php echo $icon; ?> text-xl"></i>
                </div>
                <h3 class="font-bold text-secondary-800 text-sm tracking-tight group-hover:text-primary-700"><?php echo htmlspecialchars($cat['category_name']); ?></h3>
            </a>
        <?php endwhile; ?>
    </div>
</section>

<!-- Premium / Featured Suppliers (Premium Ads) -->
<section class="mb-16 bg-gradient-to-b from-primary-50/50 to-transparent p-8 rounded-3xl border border-primary-100">
    <div class="flex justify-between items-end mb-8">
        <div>
            <span class="text-primary-600 font-bold text-xs uppercase tracking-widest">Premium Suppliers</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold font-outfit text-secondary-800 mt-1">Recommended Vendors</h2>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php while ($vendor = $premium_vendors_res->fetch_assoc()): ?>
            <div class="bg-white border border-secondary-200 p-6 rounded-2xl shadow-sm hover-lift relative overflow-hidden">
                <!-- Premium Badge (if active Premium ad exists) -->
                <div class="absolute top-4 right-4 bg-amber-500 text-white text-[10px] uppercase font-bold px-2 py-0.5 rounded-full shadow-sm">
                    <i class="fa-solid fa-crown mr-1"></i>Premium
                </div>
                
                <div class="flex items-center space-x-4 mb-4">
                    <img src="<?php echo get_vendor_logo($vendor['business_logo']); ?>" alt="Logo" class="w-16 h-16 rounded-xl object-cover border border-secondary-100 bg-secondary-50">
                    <div>
                        <h3 class="font-bold text-secondary-800 text-lg leading-snug line-clamp-1"><?php echo htmlspecialchars($vendor['business_name']); ?></h3>
                        <p class="text-primary-600 text-xs font-semibold"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($vendor['business_state']); ?></p>
                    </div>
                </div>
                <p class="text-secondary-500 text-sm mb-6 line-clamp-2 min-h-[40px]">
                    <?php echo htmlspecialchars($vendor['business_description'] ?: 'No description provided.'); ?>
                </p>
                <a href="<?php echo BASE_URL; ?>buyer/marketplace.php?vendor_id=<?php echo $vendor['vendor_id']; ?>" class="block w-full text-center bg-secondary-100 hover:bg-primary-600 hover:text-white text-secondary-800 font-semibold py-2.5 rounded-xl text-sm transition-all duration-200">
                    View Products
                </a>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- Featured Recommended Products (Standard/Premium Ads) -->
<section class="mb-16">
    <div class="flex justify-between items-end mb-8">
        <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold font-outfit text-secondary-800">Featured Products</h2>
            <p class="text-secondary-500 text-sm mt-1">Quality supplies and materials from our leading vendors</p>
        </div>
        <a href="<?php echo BASE_URL; ?>buyer/marketplace.php" class="text-primary-600 hover:text-primary-700 font-semibold text-sm">
            View All Marketplace <i class="fa-solid fa-arrow-right ml-1 text-xs"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php while ($prod = $featured_products_res->fetch_assoc()): ?>
            <div class="bg-white border border-secondary-200 rounded-2xl overflow-hidden shadow-sm hover-lift relative flex flex-col">
                <img src="<?php echo get_product_image($prod['product_image']); ?>" alt="Product" class="w-full h-48 object-cover bg-secondary-50">
                <div class="p-6 flex-grow flex flex-col">
                    <span class="text-secondary-400 text-xs font-semibold uppercase mb-1"><?php echo htmlspecialchars($prod['category_name']); ?></span>
                    <h3 class="font-bold text-secondary-800 text-lg leading-snug mb-2 line-clamp-1"><?php echo htmlspecialchars($prod['product_name']); ?></h3>
                    
                    <div class="flex justify-between items-center mb-4">
                        <span class="text-primary-600 font-extrabold text-lg"><?php echo format_price($prod['price']); ?></span>
                        <span class="text-secondary-500 text-xs">Min Order: <?php echo $prod['minimum_order']; ?> pcs</span>
                    </div>
                    
                    <div class="border-t border-secondary-100 pt-3 mt-auto">
                        <p class="text-secondary-500 text-xs font-medium"><i class="fa-solid fa-store mr-1 text-secondary-400"></i><?php echo htmlspecialchars($prod['business_name']); ?></p>
                        <p class="text-secondary-400 text-[10px] mt-0.5"><i class="fa-solid fa-location-dot mr-1"></i><?php echo htmlspecialchars($prod['business_state']); ?></p>
                    </div>
                </div>
                <div class="px-6 pb-6 pt-0">
                    <a href="<?php echo BASE_URL; ?>buyer/product_details.php?id=<?php echo $prod['product_id']; ?>" class="block w-full text-center bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-xl text-sm transition-all duration-200">
                        Order Details
                    </a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- Pricing Model & Revenue Structures (Assignment Requirement) -->
<section class="mb-16 bg-secondary-900 rounded-3xl overflow-hidden py-16 px-6 sm:px-12 text-white shadow-xl">
    <div class="max-w-3xl mx-auto text-center mb-12">
        <span class="bg-primary-500/20 text-primary-300 border border-primary-500/30 px-3.5 py-1.5 rounded-full text-xs font-semibold uppercase tracking-wider mb-4 inline-block">Platform Value Model</span>
        <h2 class="text-3xl sm:text-4xl font-extrabold font-outfit mb-4">Transparent Pricing For Vendors</h2>
        <p class="text-secondary-300 text-sm max-w-xl mx-auto">
            Starlink2 operates on a zero-barrier startup model. Vendors only pay commission on completed sales, with optional exposure booster packages.
        </p>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        <!-- Commission Model Card -->
        <div class="bg-white/5 border border-white/10 p-8 rounded-2xl backdrop-blur-sm flex flex-col justify-between hover-lift">
            <div>
                <div class="w-12 h-12 rounded-xl bg-primary-500/20 text-primary-400 flex items-center justify-center mb-6">
                    <i class="fa-solid fa-percent text-xl"></i>
                </div>
                <h3 class="text-xl font-bold font-outfit mb-2">5% Sales Commission</h3>
                <p class="text-secondary-300 text-xs leading-relaxed mb-6">
                    Join free and list unlimited products. We deduct a flat 5% commission only on completed order checkouts. You keep 95% of your earnings.
                </p>
            </div>
            <div class="border-t border-white/10 pt-4 mt-auto">
                <span class="text-xs text-secondary-400">Example: RM500 sale ➔ RM475 to Vendor / RM25 to Starlink</span>
            </div>
        </div>
        
        <!-- Ad Plan Basic -->
        <div class="bg-white/5 border border-white/10 p-8 rounded-2xl backdrop-blur-sm flex flex-col justify-between hover-lift">
            <div>
                <div class="flex justify-between items-start mb-6">
                    <div class="w-12 h-12 rounded-xl bg-accent-orange/20 text-accent-orange flex items-center justify-center">
                        <i class="fa-solid fa-bullhorn text-xl"></i>
                    </div>
                    <span class="text-[10px] bg-secondary-800 text-secondary-300 font-bold px-2 py-0.5 rounded-full">7 Days</span>
                </div>
                <h3 class="text-xl font-bold font-outfit mb-1">Basic Promo</h3>
                <span class="text-2xl font-extrabold text-white block mb-4">RM 25.00</span>
                <ul class="text-secondary-300 text-xs space-y-2 mb-6">
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Featured in categories</li>
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Highlighted product card</li>
                </ul>
            </div>
            <div class="border-t border-white/10 pt-4 mt-auto">
                <a href="<?php echo BASE_URL; ?>register.php" class="block w-full text-center bg-white/10 hover:bg-white/20 text-white font-semibold py-2 rounded-xl text-xs transition-all duration-200">Get Started</a>
            </div>
        </div>
        
        <!-- Ad Plan Standard -->
        <div class="bg-primary-950/40 border border-primary-500/30 p-8 rounded-2xl relative flex flex-col justify-between hover-lift">
            <div class="absolute -top-3 left-1/2 transform -translate-x-1/2 bg-primary-600 text-white text-[9px] uppercase font-bold px-3 py-1 rounded-full tracking-wider shadow-sm">
                Most Popular
            </div>
            <div>
                <div class="flex justify-between items-start mb-6">
                    <div class="w-12 h-12 rounded-xl bg-primary-500/20 text-primary-400 flex items-center justify-center">
                        <i class="fa-solid fa-ranking-star text-xl"></i>
                    </div>
                    <span class="text-[10px] bg-primary-900 text-primary-300 font-bold px-2 py-0.5 rounded-full">14 Days</span>
                </div>
                <h3 class="text-xl font-bold font-outfit mb-1">Standard Promo</h3>
                <span class="text-2xl font-extrabold text-white block mb-4">RM 70.00</span>
                <ul class="text-secondary-300 text-xs space-y-2 mb-6">
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Homepage Exposure</li>
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Priority Search Rankings</li>
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>"Featured Supplier" Badge</li>
                </ul>
            </div>
            <div class="border-t border-white/10 pt-4 mt-auto">
                <a href="<?php echo BASE_URL; ?>register.php" class="block w-full text-center bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 rounded-xl text-xs transition-all duration-200 shadow-md">Get Started</a>
            </div>
        </div>

        <!-- Ad Plan Premium -->
        <div class="bg-white/5 border border-white/10 p-8 rounded-2xl backdrop-blur-sm flex flex-col justify-between hover-lift">
            <div>
                <div class="flex justify-between items-start mb-6">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center">
                        <i class="fa-solid fa-crown text-xl"></i>
                    </div>
                    <span class="text-[10px] bg-secondary-800 text-secondary-300 font-bold px-2 py-0.5 rounded-full">30 Days</span>
                </div>
                <h3 class="text-xl font-bold font-outfit mb-1">Premium Promo</h3>
                <span class="text-2xl font-extrabold text-white block mb-4">RM 129.00</span>
                <ul class="text-secondary-300 text-xs space-y-2 mb-6 text-left">
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Premium Hero Banner</li>
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Top Search Placements</li>
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Featured Store Profile</li>
                    <li><i class="fa-solid fa-check text-primary-400 mr-2"></i>Recommendation Section</li>
                </ul>
            </div>
            <div class="border-t border-white/10 pt-4 mt-auto">
                <a href="<?php echo BASE_URL; ?>register.php" class="block w-full text-center bg-white/10 hover:bg-white/20 text-white font-semibold py-2 rounded-xl text-xs transition-all duration-200">Get Started</a>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action B2B -->
<section class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
    <div class="bg-white border border-secondary-200 rounded-3xl p-8 sm:p-12 flex flex-col justify-between hover-lift">
        <div>
            <h2 class="text-3xl font-bold font-outfit text-secondary-800 mb-4">Are You a Supplier?</h2>
            <p class="text-secondary-500 text-sm leading-relaxed mb-8">
                Sell your ingredients, frozen goods, baked items, and bulk food supplies to warungs, cafes, and restaurants all over Malaysia. Gain visibility and streamline your deliveries.
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>register.php?role=vendor" class="inline-flex items-center text-primary-600 hover:text-primary-750 font-bold text-base mt-auto">
            Register as Vendor <i class="fa-solid fa-arrow-right ml-2"></i>
        </a>
    </div>
    <div class="bg-white border border-secondary-200 rounded-3xl p-8 sm:p-12 flex flex-col justify-between hover-lift">
        <div>
            <h2 class="text-3xl font-bold font-outfit text-secondary-800 mb-4">Are You a Food Business?</h2>
            <p class="text-secondary-500 text-sm leading-relaxed mb-8">
                Find stable, verified local vendors supplying dessert, snack, raw meats, and materials. Place bulk orders, schedule deliveries, and handle simple payments via ToyyibPay.
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>register.php?role=buyer" class="inline-flex items-center text-primary-600 hover:text-primary-750 font-bold text-base mt-auto">
            Register as Buyer <i class="fa-solid fa-arrow-right ml-2"></i>
        </a>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
