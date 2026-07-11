<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/functions.php';

redirect_if_logged_in();

$error = '';
$active_tab = isset($_GET['role']) && $_GET['role'] === 'vendor' ? 'vendor' : 'buyer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = sanitize_input($_POST['role']);
    $active_tab = $role; // Keep current tab on error
    
    $full_name = sanitize_input($_POST['full_name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate common inputs
    if (empty($full_name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Check if email already exists
        $chk_stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $chk_stmt->bind_param("s", $email);
        $chk_stmt->execute();
        $chk_res = $chk_stmt->get_result();
        
        if ($chk_res->num_rows > 0) {
            $error = "Email address is already registered.";
        } else {
            // Begin Transaction
            $conn->begin_transaction();
            try {
                // Hash Password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert User
                $u_stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, phone) VALUES (?, ?, ?, ?, ?)");
                $u_stmt->bind_param("sssss", $full_name, $email, $hashed_password, $role, $phone);
                $u_stmt->execute();
                $user_id = $conn->insert_id;
                
                if ($role === 'buyer') {
                    $b_name = sanitize_input($_POST['buyer_business_name']);
                    $b_type = sanitize_input($_POST['buyer_business_type']);
                    $b_loc = sanitize_input($_POST['buyer_business_location']);
                    
                    if (empty($b_name) || empty($b_type) || empty($b_loc)) {
                        throw new Exception("Buyer business details are required.");
                    }
                    
                    $b_stmt = $conn->prepare("INSERT INTO buyers (user_id, business_name, business_type, business_location) VALUES (?, ?, ?, ?)");
                    $b_stmt->bind_param("isss", $user_id, $b_name, $b_type, $b_loc);
                    $b_stmt->execute();
                    $buyer_id = $conn->insert_id;
                    
                    $conn->commit();
                    
                    // Auto Login for Buyer
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = $role;
                    $_SESSION['phone'] = $phone;
                    $_SESSION['buyer_id'] = $buyer_id;
                    
                    set_flash_message('success', "Registration successful! Welcome to Starlink2.");
                    header("Location: " . BASE_URL . "buyer/dashboard.php");
                    exit;
                    
                } elseif ($role === 'vendor') {
                    $v_name = sanitize_input($_POST['vendor_business_name']);
                    $v_address = sanitize_input($_POST['vendor_business_address']);
                    $v_state = sanitize_input($_POST['vendor_business_state']);
                    $v_desc = sanitize_input($_POST['vendor_business_description']);
                    
                    if (empty($v_name) || empty($v_address) || empty($v_state)) {
                        throw new Exception("Vendor business details are required.");
                    }
                    
                    // Handle logo upload
                    $logo_path = 'assets/images/vendors/default.png';
                    if (isset($_FILES['vendor_business_logo']) && $_FILES['vendor_business_logo']['error'] === UPLOAD_ERR_OK) {
                        $upload = upload_image($_FILES['vendor_business_logo'], 'assets/images/vendors', 'logo_');
                        if ($upload['status']) {
                            $logo_path = $upload['filename'];
                        } else {
                            throw new Exception("Logo upload failed: " . $upload['message']);
                        }
                    }
                    
                    $v_stmt = $conn->prepare("INSERT INTO vendors (user_id, business_name, business_address, business_state, business_description, business_logo, verification_status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
                    $v_stmt->bind_param("isssss", $user_id, $v_name, $v_address, $v_state, $v_desc, $logo_path);
                    $v_stmt->execute();
                    
                    $conn->commit();
                    
                    set_flash_message('success', "Registration successful! Your vendor profile is currently **Pending Admin Verification**. You can log in after the admin approves your business.");
                    header("Location: " . BASE_URL . "login.php");
                    exit;
                }
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}

$CUSTOM_PAGE_TITLE = "Create Account";
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto my-8">
    <div class="bg-white border border-secondary-200 rounded-3xl shadow-lg overflow-hidden">
        
        <!-- Registration Role Tab Selector -->
        <div class="flex border-b border-secondary-200 bg-secondary-50">
            <button onclick="switchTab('buyer')" id="tab-btn-buyer" class="w-1/2 py-5 text-center font-bold font-outfit text-sm transition-all duration-200 border-b-2 <?php echo $active_tab === 'buyer' ? 'border-primary-600 text-primary-600 bg-white' : 'border-transparent text-secondary-500 hover:bg-secondary-100/50'; ?>">
                <i class="fa-solid fa-cart-shopping mr-2"></i>Register as Business Buyer
            </button>
            <button onclick="switchTab('vendor')" id="tab-btn-vendor" class="w-1/2 py-5 text-center font-bold font-outfit text-sm transition-all duration-200 border-b-2 <?php echo $active_tab === 'vendor' ? 'border-primary-600 text-primary-600 bg-white' : 'border-transparent text-secondary-500 hover:bg-secondary-100/50'; ?>">
                <i class="fa-solid fa-store mr-2"></i>Register as Food Vendor
            </button>
        </div>
        
        <div class="p-8">
            <div class="text-center mb-6">
                <h1 class="text-2xl font-extrabold font-outfit text-secondary-800">Create Starlink2 Account</h1>
                <p id="role-subtitle" class="text-secondary-500 text-sm mt-1">
                    <?php echo $active_tab === 'buyer' ? 'Purchase stock, bread, and ingredients for your food business' : 'Sell Kuih-Muih, desserts, and ingredients to cafes and restaurants'; ?>
                </p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-50 text-red-700 border border-red-200 p-4 rounded-xl text-sm mb-6 flex items-center">
                    <i class="fa-solid fa-circle-exclamation mr-2 text-base"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form action="register.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Hidden Input to track role -->
                <input type="hidden" name="role" id="role-input" value="<?php echo $active_tab; ?>">
                
                <!-- Common User Fields -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="full_name" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Full Name</label>
                        <input type="text" name="full_name" id="full_name" required class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition-all" placeholder="e.g. John Doe">
                    </div>
                    <div>
                        <label for="email" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Email Address</label>
                        <input type="email" name="email" id="email" required class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition-all" placeholder="e.g. john@business.com">
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Contact Phone</label>
                        <input type="text" name="phone" id="phone" required class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition-all" placeholder="e.g. 0123456789">
                    </div>
                </div>
                
                <!-- Password Fields -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 border-t border-secondary-100 pt-5">
                    <div>
                        <label for="password" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Password (Min 6 chars)</label>
                        <input type="password" name="password" id="password" required class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition-all" placeholder="••••••••">
                    </div>
                    <div>
                        <label for="confirm_password" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition-all" placeholder="••••••••">
                    </div>
                </div>
                
                <!-- Buyer Business Fields -->
                <div id="buyer-fields" class="<?php echo $active_tab === 'buyer' ? '' : 'hidden'; ?> border-t border-secondary-100 pt-5 space-y-5">
                    <h3 class="text-sm font-bold text-secondary-700 uppercase tracking-wider mb-2"><i class="fa-solid fa-building mr-1.5 text-primary-500"></i>Buyer Shop Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="buyer_business_name" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business / Shop Name</label>
                            <input type="text" name="buyer_business_name" id="buyer_business_name" class="buyer-req w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all" placeholder="e.g. Kedai Kopi Pak Mat">
                        </div>
                        <div>
                            <label for="buyer_business_type" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business Type</label>
                            <select name="buyer_business_type" id="buyer_business_type" class="buyer-req w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all">
                                <option value="Warung">Warung</option>
                                <option value="Cafe">Cafe</option>
                                <option value="Restaurant">Restaurant</option>
                                <option value="Bakery">Bakery</option>
                                <option value="Food Truck">Food Truck</option>
                                <option value="Canteen">Canteen</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="buyer_business_location" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business Location (State or City)</label>
                        <select name="buyer_business_location" id="buyer_business_location" class="buyer-req w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all">
                            <?php foreach ($MALAYSIAN_STATES as $state): ?>
                                <option value="<?php echo $state; ?>"><?php echo $state; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Vendor Business Fields -->
                <div id="vendor-fields" class="<?php echo $active_tab === 'vendor' ? '' : 'hidden'; ?> border-t border-secondary-100 pt-5 space-y-5">
                    <h3 class="text-sm font-bold text-secondary-700 uppercase tracking-wider mb-2"><i class="fa-solid fa-store mr-1.5 text-primary-500"></i>Vendor Business Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="vendor_business_name" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business / Supplier Name</label>
                            <input type="text" name="vendor_business_name" id="vendor_business_name" class="vendor-req w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all" placeholder="e.g. Delima Kuih Supplier">
                        </div>
                        <div>
                            <label for="vendor_business_state" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business State</label>
                            <select name="vendor_business_state" id="vendor_business_state" class="vendor-req w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all">
                                <?php foreach ($MALAYSIAN_STATES as $state): ?>
                                    <option value="<?php echo $state; ?>"><?php echo $state; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="vendor_business_address" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business Address</label>
                        <textarea name="vendor_business_address" id="vendor_business_address" rows="2" class="vendor-req w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all" placeholder="Full operational address..."></textarea>
                    </div>
                    <div>
                        <label for="vendor_business_description" class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business Description</label>
                        <textarea name="vendor_business_description" id="vendor_business_description" rows="2" class="w-full bg-secondary-50 border border-secondary-200 rounded-xl px-4 py-3 text-secondary-800 focus:outline-none focus:border-primary-500 transition-all" placeholder="Briefly describe what you supply (e.g. Traditional Malay Kuih, Frozen Currypuff)..."></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-secondary-500 uppercase tracking-wider mb-2">Business Logo (Optional)</label>
                        <div class="mt-1 flex items-center">
                            <input type="file" name="vendor_business_logo" id="vendor_business_logo" accept="image/*" class="w-full text-sm text-secondary-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 transition-all">
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3.5 rounded-xl shadow-md hover:shadow-lg transition-all duration-200">
                    Register Account
                </button>
            </form>
            
            <div class="border-t border-secondary-100 pt-6 mt-8 text-center text-sm text-secondary-500">
                Already have an account? 
                <a href="login.php" class="text-primary-600 hover:text-primary-750 font-bold transition-all">Log In here</a>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(role) {
    const roleInput = document.getElementById('role-input');
    const buyerFields = document.getElementById('buyer-fields');
    const vendorFields = document.getElementById('vendor-fields');
    const tabBuyer = document.getElementById('tab-btn-buyer');
    const tabVendor = document.getElementById('tab-btn-vendor');
    const subtitle = document.getElementById('role-subtitle');
    
    // Set hidden role input
    roleInput.value = role;
    
    // Adjust fields visibility
    if (role === 'buyer') {
        buyerFields.classList.remove('hidden');
        vendorFields.classList.add('hidden');
        
        tabBuyer.className = "w-1/2 py-5 text-center font-bold font-outfit text-sm transition-all duration-200 border-b-2 border-primary-600 text-primary-600 bg-white";
        tabVendor.className = "w-1/2 py-5 text-center font-bold font-outfit text-sm transition-all duration-200 border-b-2 border-transparent text-secondary-500 hover:bg-secondary-100/50";
        
        subtitle.innerText = "Purchase stock, bread, and ingredients for your food business";
        
        // Toggle validation required fields
        document.querySelectorAll('.buyer-req').forEach(el => el.setAttribute('required', 'required'));
        document.querySelectorAll('.vendor-req').forEach(el => el.removeAttribute('required'));
    } else {
        buyerFields.classList.add('hidden');
        vendorFields.classList.remove('hidden');
        
        tabBuyer.className = "w-1/2 py-5 text-center font-bold font-outfit text-sm transition-all duration-200 border-b-2 border-transparent text-secondary-500 hover:bg-secondary-100/50";
        tabVendor.className = "w-1/2 py-5 text-center font-bold font-outfit text-sm transition-all duration-200 border-b-2 border-primary-600 text-primary-600 bg-white";
        
        subtitle.innerText = "Sell Kuih-Muih, desserts, and ingredients to cafes and restaurants";
        
        // Toggle validation required fields
        document.querySelectorAll('.vendor-req').forEach(el => el.setAttribute('required', 'required'));
        document.querySelectorAll('.buyer-req').forEach(el => el.removeAttribute('required'));
    }
}

// Run initial tab toggle
document.addEventListener('DOMContentLoaded', () => {
    switchTab('<?php echo $active_tab; ?>');
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
