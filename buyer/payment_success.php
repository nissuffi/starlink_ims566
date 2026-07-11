<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

require_login();

$status_id = isset($_GET['status_id']) ? (int)$_GET['status_id'] : 0;
$billcode = isset($_GET['billcode']) ? sanitize_input($_GET['billcode']) : '';
$order_id_param = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$ref_no = isset($_GET['ref_no']) ? sanitize_input($_GET['ref_no']) : '';

// Validation checks
if ($status_id != 1 || empty($billcode) || empty($ref_no)) {
    set_flash_message('error', "Payment failed or was cancelled by the user.");
    header("Location: payment_failed.php?ref_no=" . urlencode($ref_no));
    exit;
}

$is_ad = (strpos($ref_no, 'AD_') === 0);
$id = (int)str_replace(['ORD_', 'AD_'], '', $ref_no);
if ($id <= 0) {
    $id = $order_id_param;
}

$conn->begin_transaction();
try {
    if (!$is_ad) {
        // --- Process Order Payment ---
        $stmt = $conn->prepare("SELECT * FROM orders WHERE order_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $order_res = $stmt->get_result();
        
        if ($order_res->num_rows === 0) {
            throw new Exception("Order #{$id} not found.");
        }
        
        $order = $order_res->fetch_assoc();
        
        if ($order['payment_status'] !== 'Paid') {
            // Update order payment status
            $upd_stmt = $conn->prepare("UPDATE orders SET payment_status = 'Paid', order_status = 'Pending' WHERE order_id = ?");
            $upd_stmt->bind_param("i", $id);
            $upd_stmt->execute();
            
            // Insert Payment record with custom payment method channel
            $pay_method = 'ToyyibPay - FPX';
            $channel_param = isset($_GET['channel']) ? $_GET['channel'] : 'fpx';
            if ($channel_param === 'qr') {
                $pay_method = 'ToyyibPay - QR Code';
            } elseif ($channel_param === 'card') {
                $pay_method = 'ToyyibPay - Credit/Debit Card';
            }
            
            $pay_stmt = $conn->prepare("INSERT INTO payments (order_id, bill_code, payment_method, payment_status, payment_date) VALUES (?, ?, ?, 'Paid', CURRENT_TIMESTAMP)");
            $pay_stmt->bind_param("iss", $id, $billcode, $pay_method);
            $pay_stmt->execute();
            
            // --- Deposit Net Payout into Merchant Wallet ---
            $v_id = (int)$order['vendor_id'];
            $v_amt = (float)$order['vendor_amount'];
            
            // Auto-init wallet if not exists (lazy initialization)
            $wallet_chk = $conn->prepare("INSERT INTO merchant_wallets (vendor_id, balance) VALUES (?, 0.00) ON DUPLICATE KEY UPDATE vendor_id=vendor_id");
            $wallet_chk->bind_param("i", $v_id);
            $wallet_chk->execute();
            
            // Add balance
            $wallet_upd = $conn->prepare("UPDATE merchant_wallets SET balance = balance + ? WHERE vendor_id = ?");
            $wallet_upd->bind_param("di", $v_amt, $v_id);
            $wallet_upd->execute();
            
            // Log transaction
            $desc = "Earnings from B2B Order INV/2026/000" . $id;
            $type = 'Deposit';
            $status = 'Approved';
            $tx_stmt = $conn->prepare("INSERT INTO wallet_transactions (vendor_id, amount, type, status, description) VALUES (?, ?, ?, ?, ?)");
            $tx_stmt->bind_param("idsss", $v_id, $v_amt, $type, $status, $desc);
            $tx_stmt->execute();
        }
        
        $conn->commit();
        set_flash_message('success', "Payment successful! Your wholesale order #INV/2026/000{$id} has been successfully submitted to the vendor.");
        header("Location: orders.php");
        exit;
        
    } else {
        // --- Process Ad Package Payment ---
        $stmt = $conn->prepare("SELECT * FROM featured_ads WHERE ad_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $ad_res = $stmt->get_result();
        
        if ($ad_res->num_rows === 0) {
            throw new Exception("Advertisement Package record #{$id} not found.");
        }
        
        $ad = $ad_res->fetch_assoc();
        
        if ($ad['payment_status'] !== 'Paid') {
            // Calculate end date
            $duration = (int)$ad['duration_days'];
            
            $upd_stmt = $conn->prepare("
                UPDATE featured_ads 
                SET payment_status = 'Paid', 
                    status = 'Active', 
                    bill_code = ?, 
                    start_date = CURRENT_DATE(), 
                    end_date = DATE_ADD(CURRENT_DATE(), INTERVAL ? DAY) 
                WHERE ad_id = ?");
            $upd_stmt->bind_param("sii", $billcode, $duration, $id);
            $upd_stmt->execute();
        }
        
        $conn->commit();
        set_flash_message('success', "Payment successful! Your " . $ad['package_type'] . " Package is now Active. Your shop will receive boosted priority placement immediately.");
        header("Location: " . BASE_URL . "vendor/profile.php");
        exit;
    }
} catch (Exception $e) {
    $conn->rollback();
    set_flash_message('error', "Database error resolving payment: " . $e->getMessage());
    header("Location: " . ($is_ad ? '../vendor/profile.php' : 'orders.php'));
    exit;
}
?>
