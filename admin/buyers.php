<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('admin');

// Fetch registered buyers
$query = "
    SELECT b.*, u.full_name as contact_name, u.email as contact_email, u.phone as contact_phone 
    FROM buyers b
    JOIN users u ON b.user_id = u.user_id
    ORDER BY b.created_at DESC";
$buyers_res = $conn->query($query);

$CUSTOM_PAGE_TITLE = "Registered Buyers";
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="bg-white p-6 rounded-3xl border border-secondary-200 shadow-sm">
        <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Business Buyers Registry</h1>
        <p class="text-secondary-500 text-sm mt-0.5">List of cafes, restaurants, and food stalls sourcing on Starlink2</p>
    </div>

    <!-- Buyers List Table -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        <?php if ($buyers_res && $buyers_res->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6">Buyer ID</th>
                            <th class="py-4 px-6">Outlet Name</th>
                            <th class="py-4 px-6">Outlet Type</th>
                            <th class="py-4 px-6">Contact Manager</th>
                            <th class="py-4 px-6">Contact Details</th>
                            <th class="py-4 px-6">Location State</th>
                            <th class="py-4 px-6">Joined Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php while ($b = $buyers_res->fetch_assoc()): ?>
                            <tr class="hover:bg-secondary-50/50 transition-colors">
                                <td class="py-4 px-6 font-semibold">#BYR-<?php echo $b['buyer_id']; ?></td>
                                <td class="py-4 px-6 font-bold text-secondary-850"><?php echo htmlspecialchars($b['business_name']); ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-secondary-100 text-secondary-700">
                                        <?php echo htmlspecialchars($b['business_type']); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 font-medium"><?php echo htmlspecialchars($b['contact_name']); ?></td>
                                <td class="py-4 px-6">
                                    <span class="block"><?php echo htmlspecialchars($b['contact_email']); ?></span>
                                    <span class="text-secondary-400 text-xs mt-0.5 block">Phone: <?php echo htmlspecialchars($b['contact_phone']); ?></span>
                                </td>
                                <td class="py-4 px-6 font-semibold text-primary-700"><?php echo htmlspecialchars($b['business_location']); ?></td>
                                <td class="py-4 px-6 text-secondary-400 text-xs"><?php echo date('d M Y', strtotime($b['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="w-16 h-16 bg-secondary-50 rounded-full flex items-center justify-center mx-auto mb-4 text-secondary-400">
                    <i class="fa-solid fa-users-slash text-2xl"></i>
                </div>
                <h3 class="font-bold text-secondary-800 text-lg mb-1">No buyers registered</h3>
                <p class="text-secondary-500 text-sm">When food businesses create buyer accounts, they will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
