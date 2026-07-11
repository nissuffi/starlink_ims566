<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

// Secure page (both buyers and vendors need access since vendors buy Ads, buyers pay for orders)
require_login();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$ad_id = isset($_GET['ad_id']) ? (int)$_GET['ad_id'] : 0;

if ($order_id <= 0 && $ad_id <= 0) {
    set_flash_message('error', "Invalid transaction request.");
    header("Location: " . BASE_URL . "index.php");
    exit;
}

$payment_url = '';

if ($order_id > 0) {
    // Process Buyer Order Payment
    $buyer_id = isset($_SESSION['buyer_id']) ? $_SESSION['buyer_id'] : 0;
    
    $stmt = $conn->prepare("
        SELECT o.*, u.full_name, u.email, u.phone 
        FROM orders o 
        JOIN buyers b ON o.buyer_id = b.buyer_id 
        JOIN users u ON b.user_id = u.user_id 
        WHERE o.order_id = ? AND o.buyer_id = ? AND o.payment_status = 'Pending'");
    $stmt->bind_param("ii", $order_id, $buyer_id);
    $stmt->execute();
    $order_res = $stmt->get_result();
    
    if ($order_res->num_rows === 0) {
        set_flash_message('error', "Order not found, already paid, or unauthorized.");
        header("Location: orders.php");
        exit;
    }
    
    $order = $order_res->fetch_assoc();
    
    // Get payment channel selection
    $channel = isset($_GET['channel']) ? sanitize_input($_GET['channel']) : (isset($_SESSION['order_delivery'][$order_id]['payment_channel']) ? $_SESSION['order_delivery'][$order_id]['payment_channel'] : 'fpx');
    
    // Create ToyyibPay Bill
    $bill_desc = "Payment for wholesale food order #ORD-" . $order['order_id'];
    $payment_url = toyyibpay_create_bill(
        $order['order_id'], 
        $order['total_amount'], 
        $order['full_name'], 
        $order['email'], 
        $order['phone'], 
        $bill_desc,
        false,
        $channel
    );
    
} elseif ($ad_id > 0) {
    // Process Vendor Ad Promotion Payment
    $vendor_id = isset($_SESSION['vendor_id']) ? $_SESSION['vendor_id'] : 0;
    
    $stmt = $conn->prepare("
        SELECT fa.*, u.full_name, u.email, u.phone 
        FROM featured_ads fa 
        JOIN vendors v ON fa.vendor_id = v.vendor_id 
        JOIN users u ON v.user_id = u.user_id 
        WHERE fa.ad_id = ? AND fa.vendor_id = ? AND fa.payment_status = 'Pending'");
    $stmt->bind_param("ii", $ad_id, $vendor_id);
    $stmt->execute();
    $ad_res = $stmt->get_result();
    
    if ($ad_res->num_rows === 0) {
        set_flash_message('error', "Ad request not found, already paid, or unauthorized.");
        header("Location: " . BASE_URL . "vendor/profile.php");
        exit;
    }
    
    $ad = $ad_res->fetch_assoc();
    
    // Create ToyyibPay Bill for Ad
    $bill_desc = "Payment for Advertisement Package: " . $ad['package_type'];
    $payment_url = toyyibpay_create_bill(
        $ad['ad_id'], 
        $ad['price'], 
        $ad['full_name'], 
        $ad['email'], 
        $ad['phone'], 
        $bill_desc,
        true,
        'fpx'
    );
}

// Redirect to ToyyibPay Gateway or Simulator
if (!empty($payment_url)) {
    header("Location: " . $payment_url);
    exit;
} else {
    set_flash_message('error', "Failed to initiate payment gateway connection.");
    header("Location: " . ($_SESSION['role'] === 'vendor' ? '../vendor/profile.php' : 'orders.php'));
    exit;
}
?>
