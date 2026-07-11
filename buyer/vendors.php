<?php
$pageTitle = "Suppliers";
$activePage = "vendors";
include "includes/buyer_header.php";

// Retrieve filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$state = isset($_GET['state']) ? sanitize_input($_GET['state']) : '';

// Construct Query
$where_clauses = ["v.verification_status = 'Approved'"];
$bind_types = "";
$bind_params = [];

if (!empty($search)) {
    $where_clauses[] = "(v.business_name LIKE ? OR v.business_description LIKE ?)";
    $bind_types .= "ss";
    $search_like = "%" . $search . "%";
    $bind_params[] = $search_like;
    $bind_params[] = $search_like;
}

if (!empty($state)) {
    $where_clauses[] = "v.business_state = ?";
    $bind_types .= "s";
    $bind_params[] = $state;
}

$where_sql = implode(" AND ", $where_clauses);

$query = "
    SELECT v.*, u.full_name, u.email, u.phone 
    FROM vendors v 
    JOIN users u ON v.user_id = u.user_id 
    WHERE {$where_sql} 
    ORDER BY v.business_name ASC";

$stmt = $conn->prepare($query);
if (!empty($bind_types)) {
    $stmt->bind_param($bind_types, ...$bind_params);
}
$stmt->execute();
$vendors_res = $stmt->get_result();
?>

<div class="flex flex-col lg:flex-row gap-8 max-w-6xl mx-auto p-4 sm:p-6 lg:p-8">
    <!-- Filters Sidebar -->
    <aside class="w-full lg:w-64 bg-white border border-secondary-200 p-6 rounded-3xl shadow-sm h-fit">
        <div class="flex justify-between items-center mb-6">
            <h2 class="font-bold font-outfit text-secondary-800 text-lg">Filters</h2>
            <a href="vendors.php" class="text-xs font-semibold text-secondary-400 hover:text-primary-650 transition-colors">Clear All</a>
        </div>
        
        <form action="vendors.php" method="GET" class="space-y-6">
            <!-- Keyword search -->
            <div>
                <label for="search" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Search Supplier</label>
                <div class="relative">
                    <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl pl-10 pr-4 py-2.5 text-xs text-secondary-800 placeholder-secondary-400 focus:outline-none focus:border-primary-500" placeholder="e.g. Nur Dessert">
                    <div class="absolute left-3 top-3 text-secondary-400 text-xs">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                </div>
            </div>
            
            <!-- Malaysian State -->
            <div>
                <label for="state" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Supplier State</label>
                <select name="state" id="state" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-3 py-2.5 text-xs text-secondary-800 focus:outline-none focus:border-primary-500">
                    <option value="">All States</option>
                    <?php foreach ($MALAYSIAN_STATES as $st_opt): ?>
                        <option value="<?php echo $st_opt; ?>" <?php echo ($state === $st_opt) ? 'selected' : ''; ?>><?php echo $st_opt; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Apply button -->
            <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2.5 rounded-xl text-xs transition-colors">
                Apply Filters
            </button>
        </form>
    </aside>

    <!-- Suppliers Grid -->
    <div class="flex-grow">
        <!-- Header -->
        <div class="mb-6">
            <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Verified Suppliers</h1>
            <p class="text-secondary-500 text-sm mt-0.5">Showing <?php echo $vendors_res->num_rows; ?> active partners</p>
        </div>

        <?php if ($vendors_res->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php while ($v = $vendors_res->fetch_assoc()): ?>
                    <div class="bg-white border border-secondary-200 rounded-2xl overflow-hidden shadow-sm hover-lift flex flex-col">
                        <!-- Cover Banner Photo -->
                        <div class="h-28 bg-cover bg-center relative" style="background-image: url('<?php echo get_product_image($v['business_cover_photo']); ?>');">
                            <div class="absolute inset-0 bg-black/25"></div>
                        </div>
                        
                        <!-- Content details -->
                        <div class="p-5 relative flex-grow flex flex-col">
                            <!-- Logo Overlay -->
                            <img 
                                src="<?php echo get_vendor_logo($v['business_logo']); ?>" 
                                alt="Logo" 
                                class="w-14 h-14 rounded-xl object-cover border-2 border-white shadow-sm bg-secondary-50 absolute -top-8 left-5"
                            >
                            
                            <div class="pt-8">
                                <h3 class="font-bold text-secondary-800 text-base leading-snug line-clamp-1">
                                    <?php echo htmlspecialchars($v['business_name']); ?>
                                </h3>
                                <span class="inline-flex items-center text-[10px] font-bold text-primary-600 bg-primary-50 px-2 py-0.5 rounded-full mt-1.5">
                                    <i class="fa-solid fa-location-dot mr-1"></i> <?php echo htmlspecialchars($v['business_state']); ?>
                                </span>
                                
                                <p class="text-secondary-500 text-xs mt-3 line-clamp-2 min-h-[32px]">
                                    <?php echo htmlspecialchars($v['business_description'] ?: 'No business description provided.'); ?>
                                </p>
                            </div>
                            
                            <!-- Actions row -->
                            <div class="grid grid-cols-2 gap-3 mt-5 border-t border-secondary-100 pt-4 mt-auto">
                                <a href="vendor_profile.php?id=<?php echo $v['vendor_id']; ?>" class="bg-primary-600 hover:bg-primary-700 text-white font-bold py-2 rounded-xl text-xs text-center transition-colors">
                                    <i class="fa-solid fa-store mr-1.5"></i> Visit Shop
                                </a>
                                <a href="chats.php?with=<?php echo $v['user_id']; ?>" class="bg-secondary-100 hover:bg-secondary-200 text-secondary-700 font-bold py-2 rounded-xl text-xs text-center transition-colors">
                                    <i class="fa-solid fa-comments mr-1.5"></i> Chat
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="bg-white border border-secondary-200 rounded-3xl p-12 text-center shadow-sm">
                <div class="w-16 h-16 bg-secondary-50 text-secondary-400 rounded-full flex items-center justify-center mx-auto mb-4 font-bold text-2xl">
                    <i class="fa-solid fa-building-circle-exclamation"></i>
                </div>
                <h3 class="font-bold text-secondary-850">No suppliers found</h3>
                <p class="text-xs text-secondary-500 mt-1">Try relaxing your search terms or clearing active filter settings.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include "includes/buyer_footer.php"; ?>
