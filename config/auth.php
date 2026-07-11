<?php
require_once __DIR__ . '/config.php';

// Authentication helper functions

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_logged_in_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id'   => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'email'     => $_SESSION['email'],
        'role'      => $_SESSION['role'],
        'phone'     => $_SESSION['phone']
    ];
}

// Redirect helpers
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: " . BASE_URL . "login.php");
        exit;
    }
}

function require_role($allowed_roles) {
    require_login();
    $user = get_logged_in_user();
    
    if (is_string($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    if (!in_array($user['role'], $allowed_roles)) {
        // Redirect unauthorized users to their respective dashboard or landing page
        if ($user['role'] === 'admin') {
            header("Location: " . BASE_URL . "admin/dashboard.php");
        } elseif ($user['role'] === 'vendor') {
            header("Location: " . BASE_URL . "vendor/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "buyer/dashboard.php");
        }
        exit;
    }
    
    // Additional check for vendors: they must be approved to access vendor pages (except profile/dashboard if they are pending)
    if ($user['role'] === 'vendor') {
        global $conn;
        $stmt = $conn->prepare("SELECT vendor_id, verification_status FROM vendors WHERE user_id = ?");
        $stmt->bind_param("i", $user['user_id']);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($vendor = $res->fetch_assoc()) {
            $_SESSION['vendor_id'] = $vendor['vendor_id'];
            $_SESSION['verification_status'] = $vendor['verification_status'];
            
            // If the vendor is pending/rejected, restrict access to upload/edit products, receipt and order management
            $current_page = basename($_SERVER['PHP_SELF']);
            $restricted_vendor_pages = ['products.php', 'add_product.php', 'edit_product.php', 'orders.php', 'order_history.php'];
            
            if ($vendor['verification_status'] !== 'Approved' && in_array($current_page, $restricted_vendor_pages)) {
                $_SESSION['error_message'] = "Your vendor account is currently " . $vendor['verification_status'] . ". You will gain access to product and order management once approved by an administrator.";
                header("Location: " . BASE_URL . "vendor/dashboard.php");
                exit;
            }
        } else {
            // Vendor row missing (highly unlikely but handles corruption)
            session_destroy();
            header("Location: " . BASE_URL . "login.php");
            exit;
        }
    }
    
    // Retrieve buyer_id for buyers
    if ($user['role'] === 'buyer') {
        global $conn;
        if (!isset($_SESSION['buyer_id'])) {
            $stmt = $conn->prepare("SELECT buyer_id FROM buyers WHERE user_id = ?");
            $stmt->bind_param("i", $user['user_id']);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($buyer = $res->fetch_assoc()) {
                $_SESSION['buyer_id'] = $buyer['buyer_id'];
            }
        }
    }
}

function redirect_if_logged_in() {
    if (is_logged_in()) {
        $user = get_logged_in_user();
        if ($user['role'] === 'admin') {
            header("Location: " . BASE_URL . "admin/dashboard.php");
        } elseif ($user['role'] === 'vendor') {
            header("Location: " . BASE_URL . "vendor/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "buyer/dashboard.php");
        }
        exit;
    }
}
?>
