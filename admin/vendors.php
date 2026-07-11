<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_role('admin');

// Handle approvals & rejections
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vendor_id']) && isset($_POST['action'])) {
    $vendor_id = (int)$_POST['vendor_id'];
    $action = sanitize_input($_POST['action']);
    
    $status = ($action === 'approve') ? 'Approved' : 'Rejected';
    
    if ($action === 'approve' || $action === 'reject') {
        $stmt = $conn->prepare("UPDATE vendors SET verification_status = ? WHERE vendor_id = ?");
        $stmt->bind_param("si", $status, $vendor_id);
        
        if ($stmt->execute()) {
            set_flash_message('success', "Vendor verification status updated to **{$status}** successfully.");
        } else {
            set_flash_message('error', "Failed to update vendor status.");
        }
    } else {
        set_flash_message('error', "Invalid action.");
    }
    header("Location: vendors.php");
    exit;
}

// Retrieve filter status
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';

// Build Query
$query = "
    SELECT v.*, u.full_name as contact_name, u.email as contact_email, u.phone as contact_phone 
    FROM vendors v
    JOIN users u ON v.user_id = u.user_id";

if (!empty($status_filter)) {
    $query .= " WHERE v.verification_status = ?";
}

$query .= " ORDER BY v.created_at DESC";

$stmt = $conn->prepare($query);

if (!empty($status_filter)) {
    $stmt->bind_param("s", $status_filter);
}
$stmt->execute();
$vendors_res = $stmt->get_result();

$CUSTOM_PAGE_TITLE = "Manage Vendors";
include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-6 rounded-3xl border border-secondary-200 shadow-sm gap-4">
        <div>
            <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Supplier Administration</h1>
            <p class="text-secondary-500 text-sm mt-0.5">Audit and verify merchant credentials and SSM registrations</p>
        </div>
        
        <!-- Status Filters -->
        <div class="flex flex-wrap gap-2">
            <a href="vendors.php" class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?php echo empty($status_filter) ? 'bg-primary-600 text-white shadow-sm' : 'bg-secondary-100 text-secondary-600 hover:bg-secondary-200'; ?>">
                All Vendors
            </a>
            <?php foreach (['Pending', 'Approved', 'Rejected'] as $st): ?>
                <a href="vendors.php?status=<?php echo $st; ?>" class="px-4 py-2 rounded-xl text-xs font-bold transition-all <?php echo $status_filter === $st ? 'bg-primary-600 text-white shadow-sm' : 'bg-secondary-100 text-secondary-600 hover:bg-secondary-200'; ?>">
                    <?php echo $st; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Vendor Records -->
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-sm overflow-hidden">
        <?php if ($vendors_res->num_rows > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm text-secondary-700">
                    <thead>
                        <tr class="bg-secondary-50 border-b border-secondary-100 text-xs font-bold uppercase text-secondary-500 tracking-wider">
                            <th class="py-4 px-6 w-20">Logo</th>
                            <th class="py-4 px-6">Business Details</th>
                            <th class="py-4 px-6">Account Contact</th>
                            <th class="py-4 px-6">Operational Address</th>
                            <th class="py-4 px-6">Status</th>
                            <th class="py-4 px-6 text-right">Verification Review</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-100">
                        <?php while ($v = $vendors_res->fetch_assoc()): ?>
                            <tr class="hover:bg-secondary-50/50 transition-colors">
                                <td class="py-4 px-6">
                                    <img src="<?php echo BASE_URL . htmlspecialchars($v['business_logo']); ?>" alt="Vendor Logo" class="w-12 h-12 rounded-xl object-cover border border-secondary-100 bg-secondary-50">
                                </td>
                                <td class="py-4 px-6">
                                    <h3 class="font-bold text-secondary-800 text-base leading-snug"><?php echo htmlspecialchars($v['business_name']); ?></h3>
                                    <span class="text-primary-600 text-xs font-semibold block mt-0.5"><i class="fa-solid fa-location-dot mr-1"></i>State: <?php echo htmlspecialchars($v['business_state']); ?></span>
                                    <span class="text-secondary-400 text-[10px] block mt-0.5">Joined: <?php echo date('d M Y', strtotime($v['created_at'])); ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="font-semibold text-secondary-800 block"><?php echo htmlspecialchars($v['contact_name']); ?></span>
                                    <span class="text-secondary-400 text-xs block"><?php echo htmlspecialchars($v['contact_email']); ?></span>
                                    <span class="text-secondary-400 text-xs block">Phone: <?php echo htmlspecialchars($v['contact_phone']); ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <p class="text-secondary-500 text-xs leading-relaxed max-w-xs line-clamp-2" title="<?php echo htmlspecialchars($v['business_address']); ?>">
                                        <?php echo htmlspecialchars($v['business_address']); ?>
                                    </p>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider <?php 
                                        echo ($v['verification_status'] === 'Approved') ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 
                                             (($v['verification_status'] === 'Rejected') ? 'bg-red-50 text-red-700 border border-red-100' : 'bg-amber-50 text-amber-700 border border-amber-100');
                                    ?>">
                                        <?php echo $v['verification_status']; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right space-x-2">
                                    <?php if ($v['verification_status'] === 'Pending'): ?>
                                        <form action="vendors.php" method="POST" class="inline">
                                            <input type="hidden" name="vendor_id" value="<?php echo $v['vendor_id']; ?>">
                                            <button type="submit" name="action" value="approve" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3.5 py-2 rounded-xl shadow-sm transition-all">
                                                Approve
                                            </button>
                                            <button type="submit" name="action" value="reject" onclick="return confirm('Are you sure you want to REJECT <?php echo htmlspecialchars($v['business_name']); ?>?')" class="bg-red-50 hover:bg-red-100 text-red-650 font-bold text-xs px-3.5 py-2 rounded-xl transition-all border border-red-200">
                                                Reject
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-secondary-400 text-xs font-semibold">Verification Complete</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="w-16 h-16 bg-secondary-50 rounded-full flex items-center justify-center mx-auto mb-4 text-secondary-400">
                    <i class="fa-solid fa-store-slash text-2xl"></i>
                </div>
                <h3 class="font-bold text-secondary-800 text-lg mb-1">No vendors found</h3>
                <p class="text-secondary-500 text-sm">There are no food vendors matching this filtering state.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
