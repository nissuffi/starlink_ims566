<?php
require_once __DIR__ . '/config.php';

// Sanitize user input
function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

// Format currency
function format_price($amount) {
    return 'RM ' . number_format((float)$amount, 2, '.', ',');
}

// Flash messages
function set_flash_message($type, $message) {
    $_SESSION['flash_type'] = $type; // 'success' or 'error' or 'info'
    $_SESSION['flash_message'] = $message;
}

function display_flash_message() {
    if (isset($_SESSION['flash_message']) && isset($_SESSION['flash_type'])) {
        $type = $_SESSION['flash_type'];
        $msg = $_SESSION['flash_message'];
        
        unset($_SESSION['flash_type']);
        unset($_SESSION['flash_message']);
        
        $bg = 'bg-blue-100 text-blue-800 border-blue-200';
        $icon = '<svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>';
        
        if ($type === 'success') {
            $bg = 'bg-emerald-50 text-emerald-800 border-emerald-200';
            $icon = '<svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>';
        } elseif ($type === 'error') {
            $bg = 'bg-red-50 text-red-800 border-red-200';
            $icon = '<svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>';
        }
        
        return "
        <div class='flex items-center p-4 mb-6 text-sm border rounded-xl {$bg}' role='alert'>
            {$icon}
            <div>
                {$msg}
            </div>
        </div>";
    }
    return '';
}

// Resolve product image path, fallback to placeholder if not exists
function get_product_image($image_path) {
    if (empty($image_path)) {
        return BASE_URL . 'assets/images/placeholder_food.png';
    }
    
    // Check if path exists directly
    $absolute_path = __DIR__ . '/../' . $image_path;
    if (file_exists($absolute_path) && is_file($absolute_path)) {
        return BASE_URL . $image_path;
    }
    
    // Check inside assets/images/products/
    $products_path = __DIR__ . '/../assets/images/products/' . basename($image_path);
    if (file_exists($products_path) && is_file($products_path)) {
        return BASE_URL . 'assets/images/products/' . basename($image_path);
    }
    
    // Check inside assets/uploads/
    $uploads_path = __DIR__ . '/../assets/uploads/' . $image_path;
    if (file_exists($uploads_path) && is_file($uploads_path)) {
        return BASE_URL . 'assets/uploads/' . $image_path;
    }
    
    // Check inside assets/images/
    $images_path = __DIR__ . '/../assets/images/' . $image_path;
    if (file_exists($images_path) && is_file($images_path)) {
        return BASE_URL . 'assets/images/' . $image_path;
    }
    
    return BASE_URL . 'assets/images/placeholder_food.png';
}

// Resolve vendor logo path, fallback to default logo if not exists
function get_vendor_logo($logo_path) {
    if (empty($logo_path)) {
        return BASE_URL . 'assets/images/logo.png';
    }
    
    $absolute_path = __DIR__ . '/../' . $logo_path;
    if (file_exists($absolute_path) && is_file($absolute_path)) {
        return BASE_URL . $logo_path;
    }
    
    // Check inside assets/images/vendors/
    $vendors_path = __DIR__ . '/../assets/images/vendors/' . basename($logo_path);
    if (file_exists($vendors_path) && is_file($vendors_path)) {
        return BASE_URL . 'assets/images/vendors/' . basename($logo_path);
    }
    
    $uploads_path = __DIR__ . '/../assets/uploads/' . $logo_path;
    if (file_exists($uploads_path) && is_file($uploads_path)) {
        return BASE_URL . 'assets/uploads/' . $logo_path;
    }
    
    $logo_path_images = __DIR__ . '/../assets/images/' . $logo_path;
    if (file_exists($logo_path_images) && is_file($logo_path_images)) {
        return BASE_URL . 'assets/images/' . $logo_path;
    }
    
    return BASE_URL . 'assets/images/logo.png';
}

// File uploader helper
function upload_image($file, $target_dir, $prefix = 'img_') {
    // Check if file is uploaded
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'message' => 'No file uploaded or error occurred.'];
    }

    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $file_type = $file['type'];
    
    if (!in_array($file_type, $allowed_types)) {
        return ['status' => false, 'message' => 'Only JPG, JPEG, PNG, and WEBP formats are allowed.'];
    }

    // Check size (max 5MB)
    $max_size = 5 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        return ['status' => false, 'message' => 'File size exceeds 5MB limit.'];
    }

    // Get extension and generate unique name
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $prefix . uniqid() . '.' . $ext;
    $absolute_dir = __DIR__ . '/../' . $target_dir;
    if (!is_dir($absolute_dir)) {
        mkdir($absolute_dir, 0777, true);
    }
    
    $destination = $absolute_dir . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['status' => true, 'filename' => $target_dir . '/' . $filename];
    } else {
        return ['status' => false, 'message' => 'Failed to move uploaded file. Check folder permissions.'];
    }
}

// Cart Helper Functions
function get_cart() {
    return isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function add_to_cart($product_id, $qty, $minimum_order) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $qty = (int)$qty;
    if ($qty < $minimum_order) {
        $qty = $minimum_order;
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $qty;
    } else {
        $_SESSION['cart'][$product_id] = $qty;
    }
}

function update_cart_qty($product_id, $qty, $minimum_order) {
    if (isset($_SESSION['cart'][$product_id])) {
        $qty = (int)$qty;
        if ($qty < $minimum_order) {
            $qty = $minimum_order;
        }
        if ($qty <= 0) {
            unset($_SESSION['cart'][$product_id]);
        } else {
            $_SESSION['cart'][$product_id] = $qty;
        }
    }
}

function remove_from_cart($product_id) {
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
}

// Empty cart
function clear_cart() {
    $_SESSION['cart'] = [];
}

function get_cart_count() {
    $cart = get_cart();
    $count = 0;
    foreach ($cart as $pid => $qty) {
        $count += $qty;
    }
    return $count;
}

// ToyyibPay Bill Creation
function toyyibpay_create_bill($order_id, $amount, $buyer_name, $buyer_email, $buyer_phone, $bill_desc, $is_featured_ad = false, $channel = 'fpx') {
    $amount_in_cents = (int)round($amount * 100);
    $ref_no = $is_featured_ad ? 'AD_' . $order_id : 'ORD_' . $order_id;
    
    if (TOYYIBPAY_SIMULATOR) {
        // Return simulator link
        return BASE_URL . 'buyer/payment_simulator.php?bill_code=MOCK_' . uniqid() . '&order_id=' . $order_id . '&amount=' . $amount . '&ref_no=' . $ref_no . '&channel=' . $channel;
    }
    
    // Real ToyyibPay Staging API Call
    $callback_url = BASE_URL . 'buyer/payment_callback.php';
    $return_url = BASE_URL . ($is_featured_ad ? 'vendor/profile.php?payment=completed' : 'buyer/payment_success.php');
    
    // Set appropriate API channel
    // '0': FPX and Card, '1': FPX only, '2': Card only
    $pay_channel = '0';
    if ($channel === 'fpx') {
        $pay_channel = '1';
    } elseif ($channel === 'card') {
        $pay_channel = '2';
    }
    
    $some_data = array(
        'userSecretKey' => TOYYIBPAY_SECRET_KEY,
        'categoryCode' => TOYYIBPAY_CATEGORY_CODE,
        'billName' => $is_featured_ad ? 'Starlink Advert Promotion' : 'Starlink Order #' . $order_id,
        'billDescription' => $bill_desc,
        'billPriceSetting' => 1,
        'billPayorInfo' => 1,
        'billAmount' => $amount_in_cents,
        'billReturnUrl' => $return_url,
        'billCallbackUrl' => $callback_url,
        'billExternalReferenceNo' => $ref_no,
        'billTo' => $buyer_name,
        'billEmail' => $buyer_email,
        'billPhone' => $buyer_phone,
        'billPaymentChannel' => $pay_channel,
        'billDisplayMerchant' => 1
    );

    $curl = curl_init();
    curl_setopt($curl, CURLOPT_POST, 1);
    curl_setopt($curl, CURLOPT_URL, TOYYIBPAY_API_URL . 'createBill');  
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $some_data);

    $result = curl_exec($curl);
    $info = curl_getinfo($curl);  
    curl_close($curl);
    
    $response = json_decode($result, true);
    
    // Check if billCode returned
    if (isset($response[0]['BillCode'])) {
        return 'https://dev.toyyibpay.com/' . $response[0]['BillCode'];
    }
    
    // Log error and fallback to Simulator if API fails
    error_log("ToyyibPay API error: " . print_r($result, true));
    return BASE_URL . 'buyer/payment_simulator.php?bill_code=MOCK_API_FAIL_' . uniqid() . '&order_id=' . $order_id . '&amount=' . $amount . '&ref_no=' . $ref_no . '&channel=' . $channel;
}
?>
