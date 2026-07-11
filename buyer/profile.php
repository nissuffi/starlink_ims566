<?php
$pageTitle = "My Profile";
$activePage = "profile";

include __DIR__ . '/includes/buyer_header.php';

$user_id = $_SESSION['user_id'];
$buyer_id = $_SESSION['buyer_id'];

$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
    $b_name = sanitize_input($_POST['business_name']);
    $b_type = sanitize_input($_POST['business_type']);
    $b_loc = sanitize_input($_POST['business_location']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($full_name) || empty($phone) || empty($b_name) || empty($b_type) || empty($b_loc)) {
        $error = "All mandatory fields are required.";
    } else {
        $conn->begin_transaction();
        try {
            // Update users table
            if (!empty($new_password)) {
                if ($new_password !== $confirm_password) {
                    throw new Exception("Passwords do not match.");
                }
                if (strlen($new_password) < 6) {
                    throw new Exception("Password must be at least 6 characters long.");
                }
                $hashed_pw = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ?, password = ? WHERE user_id = ?");
                $stmt->bind_param("sssi", $full_name, $phone, $hashed_pw, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?");
                $stmt->bind_param("ssi", $full_name, $phone, $user_id);
            }
            $stmt->execute();
            
            // Update buyers table
            $b_stmt = $conn->prepare("UPDATE buyers SET business_name = ?, business_type = ?, business_location = ? WHERE buyer_id = ?");
            $b_stmt->bind_param("sssi", $b_name, $b_type, $b_loc, $buyer_id);
            $b_stmt->execute();
            
            $conn->commit();
            
            // Update session vars
            $_SESSION['full_name'] = $full_name;
            $_SESSION['phone'] = $phone;
            
            set_flash_message('success', "Profile updated successfully!");
            header("Location: profile.php");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Fetch current info
$stmt = $conn->prepare("
    SELECT u.full_name, u.email, u.phone, b.business_name, b.business_type, b.business_location 
    FROM users u 
    JOIN buyers b ON u.user_id = b.user_id 
    WHERE u.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_info = $stmt->get_result()->fetch_assoc();
?>

<section class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header" style="border-bottom: 1px solid #e2e8f0; padding-bottom: 16px; margin-bottom: 24px;">
        <h3 class="card-title" style="margin: 0; font-size: 18px; font-weight: 700; color: #1e293b;">Account & Business Settings</h3>
    </div>

    <?php if (!empty($error)): ?>
        <div style="background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <form action="profile.php" method="POST" style="display: flex; flex-direction: column; gap: 24px;">
        
        <!-- Account Credentials Section -->
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-circle-user" style="color: #10b981;"></i> Account Credentials
            </h4>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Full Name</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_info['full_name']); ?>" required style="width: 100%; box-sizing: border-box;">
                </div>
                <div class="form-group">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Email Address (Read-only)</label>
                    <input type="email" disabled value="<?php echo htmlspecialchars($user_info['email']); ?>" style="width: 100%; box-sizing: border-box; background-color: #f1f5f9; color: #94a3b8; cursor: not-allowed;">
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Contact Phone</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($user_info['phone']); ?>" required style="width: 100%; box-sizing: border-box;">
                </div>
            </div>
        </div>

        <!-- Business Information Section -->
        <div style="display: flex; flex-direction: column; gap: 16px; border-top: 1px solid #f1f5f9; padding-top: 24px;">
            <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-building" style="color: #10b981;"></i> Business Information
            </h4>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Business / Outlet Name</label>
                    <input type="text" name="business_name" value="<?php echo htmlspecialchars($user_info['business_name']); ?>" required style="width: 100%; box-sizing: border-box;">
                </div>
                <div class="form-group">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Business Type</label>
                    <select name="business_type" style="width: 100%; box-sizing: border-box; height: 38px; padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                        <?php foreach (['Warung', 'Cafe', 'Restaurant', 'Bakery', 'Food Truck', 'Canteen'] as $type): ?>
                            <option value="<?php echo $type; ?>" <?php echo $user_info['business_type'] === $type ? 'selected' : ''; ?>><?php echo $type; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Business Location (State)</label>
                <select name="business_location" style="width: 100%; box-sizing: border-box; height: 38px; padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <?php foreach ($MALAYSIAN_STATES as $state): ?>
                        <option value="<?php echo $state; ?>" <?php echo $user_info['business_location'] === $state ? 'selected' : ''; ?>><?php echo $state; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Password Updates Section -->
        <div style="display: flex; flex-direction: column; gap: 16px; border-top: 1px solid #f1f5f9; padding-top: 24px;">
            <h4 style="margin: 0; font-size: 13px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-lock" style="color: #10b981;"></i> Change Password (Optional)
            </h4>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">New Password</label>
                    <input type="password" name="new_password" placeholder="••••••••" style="width: 100%; box-sizing: border-box;">
                </div>
                <div class="form-group">
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 8px;">Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="••••••••" style="width: 100%; box-sizing: border-box;">
                </div>
            </div>
        </div>
        
        <button type="submit" class="btn primary-btn" style="width: 100%; padding: 12px; font-size: 14px; font-weight: 700; margin-top: 12px;">
            Save Profile Changes
        </button>

    </form>
</section>

<?php
include __DIR__ . '/includes/buyer_footer.php';
?>
