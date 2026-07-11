<?php
session_start();
/* =====================================================
   DATABASE
===================================================== */
require_once __DIR__ . '/../config/config.php';
/* =====================================================
   VENDOR AUTHENTICATION
===================================================== */
require_once __DIR__ . '/includes/profile_helpers.php';
requireVendorLogin();
/* =====================================================
   CSRF TOKEN
===================================================== */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}
/* =====================================================
   GET LOGGED-IN VENDOR
===================================================== */
$vendorStatement =
    $pdo->prepare(
        "
        SELECT
            v.vendor_id,
            v.business_name,
            u.full_name,
            u.email,
            u.phone
        FROM vendors v
        INNER JOIN users u
            ON u.user_id = v.user_id
        WHERE v.user_id = ?
        LIMIT 1
        "
    );
$vendorStatement->execute([
    (int) $_SESSION['user_id']
]);
$vendor =
    $vendorStatement->fetch();
if (!$vendor) {
    die(
        'Vendor account could not be found.'
    );
}
$vendorId =
    (int) $vendor['vendor_id'];
/* =====================================================
   GET ORDER ID
===================================================== */
$orderId =
    filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );
if (!$orderId) {
    header(
        'Location: orders.php'
    );
    exit();
}
/* =====================================================
   ALLOWED ORDER STATUSES
===================================================== */
$allowedOrderStatuses = [
    'Pending',
    'Accepted',
    'Preparing',
    'Completed',
    'Cancelled'
];
/* =====================================================
   UPDATE ORDER STATUS
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$csrfToken =
        $_POST['csrf_token']
        ?? '';
if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $csrfToken
        )
    ) {
        $_SESSION['order_detail_flash'] = [
            'type' =>
                'error',
            'message' =>
                'Invalid request. Please try again.'
        ];
header(
            'Location: order_details.php?id='
            .
            $orderId
        );
        exit();
    }
$action =
        $_POST['action']
        ?? '';
if ($action === 'update_status') {
$newStatus =
            $_POST['order_status']
            ?? '';
if (
            !in_array(
                $newStatus,
                $allowedOrderStatuses,
                true
            )
        ) {
            $_SESSION['order_detail_flash'] = [
                'type' =>
                    'error',
                'message' =>
                    'Invalid order status.'
            ];
        }
        else {
$updateStatement =
                $pdo->prepare(
                    "
                    UPDATE orders
                    SET order_status = :order_status
                    WHERE order_id = :order_id
                    AND vendor_id = :vendor_id
                    "
                );
$updateStatement->execute([
                ':order_status' =>
                    $newStatus,
                ':order_id' =>
                    $orderId,
                ':vendor_id' =>
                    $vendorId
            ]);
if (
                $updateStatement->rowCount()
                > 0
            ) {
                $_SESSION['order_detail_flash'] = [
                    'type' =>
                        'success',
                    'message' =>
                        'Order status updated successfully.'
                ];
            }
            else {
                $_SESSION['order_detail_flash'] = [
                    'type' =>
                        'success',
                    'message' =>
                        'Order status is already up to date.'
                ];
            }
        }
header(
            'Location: order_details.php?id='
            .
            $orderId
        );
        exit();
    }
}
/* =====================================================
   FLASH MESSAGE
===================================================== */
$flash =
    $_SESSION['order_detail_flash']
    ?? null;
unset(
    $_SESSION['order_detail_flash']
);
/* =====================================================
   GET ORDER
===================================================== */
$orderStatement =
    $pdo->prepare(
        "
        SELECT
            o.order_id,
            o.buyer_id,
            o.order_date,
            o.total_amount,
            o.commission_amount,
            o.vendor_amount,
            o.payment_status,
            o.order_status,
            bu.full_name AS customer_name,
            bu.email AS customer_email,
            bu.phone AS customer_phone,
            b.business_name AS buyer_business_name,
            b.business_type AS buyer_business_type,
            pay.payment_id,
            pay.bill_code,
            pay.payment_method,
            pay.payment_status
                AS transaction_payment_status,
            pay.payment_date
        FROM orders o
INNER JOIN buyers b
            ON b.buyer_id = o.buyer_id
INNER JOIN users bu
            ON bu.user_id = b.user_id
LEFT JOIN payments pay
            ON pay.order_id = o.order_id
WHERE o.order_id = :order_id
        AND o.vendor_id = :vendor_id
ORDER BY pay.payment_id DESC
        LIMIT 1
        "
    );
$orderStatement->execute([
    ':order_id' =>
        $orderId,
    ':vendor_id' =>
        $vendorId
]);
$order =
    $orderStatement->fetch();
if (!$order) {
    header(
        'Location: orders.php'
    );
    exit();
}
/* =====================================================
   GET ORDER ITEMS
===================================================== */
$itemStatement =
    $pdo->prepare(
        "
        SELECT
            od.detail_id,
            od.product_id,
            od.quantity,
            od.unit_price,
            od.subtotal,
            p.product_name
        FROM order_details od
LEFT JOIN products p
            ON p.product_id =
                od.product_id
WHERE od.order_id = ?
ORDER BY od.detail_id ASC
        "
    );
$itemStatement->execute([
    $orderId
]);
$orderItems =
    $itemStatement->fetchAll();
/* =====================================================
   ORDER DISPLAY VALUES
===================================================== */
$orderNumber =
    'ORD-'
    .
    str_pad(
        (string) $orderId,
        6,
        '0',
        STR_PAD_LEFT
    );
$receiptNumber =
    'RCP-'
    .
    str_pad(
        (string) $orderId,
        6,
        '0',
        STR_PAD_LEFT
    );
$isPaid =
    $order['payment_status']
    === 'Paid';
$orderStatusClass =
    strtolower(
        $order['order_status']
    );
$paymentStatusClass =
    strtolower(
        $order['payment_status']
    );
/* =====================================================
   PAGE SETTINGS
===================================================== */
$pageTitle =
    'Order Details';
$pageSubtitle =
    $orderNumber;
$activePage =
    'orders';
include __DIR__ . '/includes/vendor_header.php';
?>
<!-- =====================================================
     TOOLBAR
===================================================== -->
<div class="new-order-details-toolbar">
<a
        href="orders.php"
        class="new-order-details-back"
    >
        <i class="fa-solid fa-arrow-left"></i>
        Back to Orders
    </a>
<?php if ($isPaid): ?>
<a
            href="#receipt"
            class="new-order-jump-receipt"
        >
            <i class="fa-solid fa-receipt"></i>
            View Receipt
        </a>
<?php endif; ?>
</div>
<!-- =====================================================
     FLASH
===================================================== -->
<?php if ($flash): ?>
<div
        class="
            new-order-detail-flash
            new-order-detail-flash-<?php
            echo htmlspecialchars(
                $flash['type'],
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        "
    >
<i
            class="<?php
            echo
            $flash['type'] === 'success'
                ?
                'fa-solid fa-circle-check'
                :
                'fa-solid fa-circle-exclamation';
            ?>"
        ></i>
<span>
            <?php
            echo htmlspecialchars(
                $flash['message'],
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        </span>
</div>
<?php endif; ?>
<!-- =====================================================
     ORDER HERO
===================================================== -->
<section class="new-order-detail-hero">
<div>
<span class="new-order-detail-eyebrow">
            Customer Order
        </span>
<h2>
            <?php
            echo htmlspecialchars(
                $orderNumber,
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        </h2>
<p>
            Placed on
            <?php
            echo date(
                'd F Y, g:i A',
                strtotime(
                    $order['order_date']
                )
            );
            ?>
        </p>
</div>
<div class="new-order-detail-hero-statuses">
<div>
<small>
                Payment
            </small>
<span
                class="
                    new-payment-badge
                    new-payment-<?php
                    echo htmlspecialchars(
                        $paymentStatusClass,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                "
            >
                <span></span>
                <?php
                echo htmlspecialchars(
                    $order['payment_status'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </span>
</div>
<div>
<small>
                Order Status
            </small>
<span
                class="
                    new-order-badge
                    new-order-<?php
                    echo htmlspecialchars(
                        $orderStatusClass,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                "
            >
                <span></span>
                <?php
                echo htmlspecialchars(
                    $order['order_status'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </span>
</div>
</div>
</section>
<!-- =====================================================
     MAIN DETAILS LAYOUT
===================================================== -->
<div class="new-order-detail-layout">
<!-- =================================================
         LEFT COLUMN
    ================================================== -->
    <div class="new-order-detail-main">
<!-- =============================================
             CUSTOMER
        ============================================== -->
        <section class="new-order-detail-card">
<div class="new-order-detail-card-heading">
<span class="customer">
                    <i class="fa-solid fa-user"></i>
                </span>
<div>
                    <h3>
                        Customer Information
                    </h3>
                    <p>
                        Buyer information for this order
                    </p>
                </div>
</div>
<div class="new-order-customer-info">
<div class="new-order-large-avatar">
                    <?php
                    echo htmlspecialchars(
                        strtoupper(
                            substr(
                                $order['customer_name'],
                                0,
                                1
                            )
                        ),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </div>
<div class="new-order-customer-details">
<h4>
                        <?php
                        echo htmlspecialchars(
                            $order['customer_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </h4>
<span class="business">
                        <?php
                        echo htmlspecialchars(
                            $order['buyer_business_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </span>
<div>
<span>
                            <i class="fa-solid fa-envelope"></i>
                            <?php
                            echo htmlspecialchars(
                                $order['customer_email'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </span>
<span>
                            <i class="fa-solid fa-phone"></i>
                            <?php
                            echo htmlspecialchars(
                                $order['customer_phone'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </span>
</div>
</div>
</div>
</section>
<!-- =============================================
             ORDER ITEMS
        ============================================== -->
        <section class="new-order-detail-card">
<div class="new-order-detail-card-heading">
<span class="items">
                    <i class="fa-solid fa-box-open"></i>
                </span>
<div>
                    <h3>
                        Order Items
                    </h3>
                    <p>
                        Products purchased by the customer
                    </p>
                </div>
</div>
<?php if (!empty($orderItems)): ?>
<div class="new-order-items-table-wrapper">
<table class="new-order-items-table">
<thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
<tbody>
<?php foreach (
                                $orderItems
                                as $item
                            ): ?>
<tr>
<td>
<strong>
                                            <?php
                                            echo htmlspecialchars(
                                                $item['product_name']
                                                ?? 'Product unavailable',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>
                                        </strong>
</td>
<td>
                                        RM
                                        <?php
                                        echo number_format(
                                            (float)
                                            $item['unit_price'],
                                            2
                                        );
                                        ?>
                                    </td>
<td>
                                        ×
                                        <?php
                                        echo number_format(
                                            (int)
                                            $item['quantity']
                                        );
                                        ?>
                                    </td>
<td>
<strong>
                                            RM
                                            <?php
                                            echo number_format(
                                                (float)
                                                $item['subtotal'],
                                                2
                                            );
                                            ?>
                                        </strong>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php else: ?>
<div class="new-order-items-empty">
                    <i class="fa-solid fa-box-open"></i>
                    No items were found for this order.
                </div>
<?php endif; ?>
</section>
<!-- =============================================
             PAYMENT INFORMATION
        ============================================== -->
        <section class="new-order-detail-card">
<div class="new-order-detail-card-heading">
<span class="payment">
                    <i class="fa-solid fa-credit-card"></i>
                </span>
<div>
                    <h3>
                        Payment Information
                    </h3>
                    <p>
                        Real transaction information from the database
                    </p>
                </div>
</div>
<div class="new-payment-information-grid">
<div>
                    <small>
                        Payment Status
                    </small>
<strong>
                        <?php
                        echo htmlspecialchars(
                            $order['payment_status'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
                </div>
<div>
                    <small>
                        Payment Method
                    </small>
<strong>
                        <?php
                        echo htmlspecialchars(
                            $order['payment_method']
                            ?? 'Not recorded',
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
                </div>
<div>
                    <small>
                        Bill Code
                    </small>
<strong>
                        <?php
                        echo htmlspecialchars(
                            $order['bill_code']
                            ?? 'Not recorded',
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
                </div>
<div>
                    <small>
                        Payment Date
                    </small>
<strong>
                        <?php
                        echo
                        !empty(
                            $order['payment_date']
                        )
                            ?
                            date(
                                'd M Y, g:i A',
                                strtotime(
                                    $order['payment_date']
                                )
                            )
                            :
                            'Not recorded';
                        ?>
                    </strong>
                </div>
</div>
</section>
</div>
<!-- =================================================
         RIGHT COLUMN
    ================================================== -->
    <aside class="new-order-detail-sidebar">
<!-- =============================================
             UPDATE STATUS
        ============================================== -->
        <section class="new-order-side-card">
<div class="new-order-side-heading">
<span>
                    <i class="fa-solid fa-arrows-rotate"></i>
                </span>
<div>
                    <h3>
                        Update Status
                    </h3>
                    <p>
                        Manage this order
                    </p>
                </div>
</div>
<form method="POST">
<input
                    type="hidden"
                    name="csrf_token"
                    value="<?php
                    echo htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>"
                >
<input
                    type="hidden"
                    name="action"
                    value="update_status"
                >
<label for="orderStatus">
                    Order Status
                </label>
<select
                    name="order_status"
                    id="orderStatus"
                >
<?php foreach (
                        $allowedOrderStatuses
                        as $status
                    ): ?>
<option
                            value="<?php
                            echo htmlspecialchars(
                                $status,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>"
                            <?php
                            echo
                            $order['order_status']
                            === $status
                                ?
                                'selected'
                                :
                                '';
                            ?>
                        >
                            <?php
                            echo htmlspecialchars(
                                $status,
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </option>
<?php endforeach; ?>
</select>
<button
                    type="submit"
                    class="new-order-update-button"
                >
                    <i class="fa-solid fa-check"></i>
                    Update Status
                </button>
</form>
</section>
<!-- =============================================
             FINANCIAL SUMMARY
        ============================================== -->
        <section class="new-order-side-card">
<div class="new-order-side-heading">
<span>
                    <i class="fa-solid fa-chart-pie"></i>
                </span>
<div>
                    <h3>
                        Financial Summary
                    </h3>
                    <p>
                        Vendor order breakdown
                    </p>
                </div>
</div>
<div class="new-order-financial-row">
<span>
                    Customer Total
                </span>
<strong>
                    RM
                    <?php
                    echo number_format(
                        (float)
                        $order['total_amount'],
                        2
                    );
                    ?>
                </strong>
</div>
<div class="new-order-financial-row">
<span>
                    Commission
                </span>
<strong>
                    RM
                    <?php
                    echo number_format(
                        (float)
                        $order['commission_amount'],
                        2
                    );
                    ?>
                </strong>
</div>
<div class="new-order-financial-row final">
<span>
                    Your Earnings
                </span>
<strong>
                    RM
                    <?php
                    echo number_format(
                        (float)
                        $order['vendor_amount'],
                        2
                    );
                    ?>
                </strong>
</div>
</section>
<!-- =============================================
             RECEIPT AVAILABILITY
        ============================================== -->
        <section
            class="
                new-order-side-card
                new-receipt-availability
            "
        >
<?php if ($isPaid): ?>
<span class="available">
                    <i class="fa-solid fa-receipt"></i>
                </span>
<h3>
                    Receipt Available
                </h3>
<p>
                    This order is paid and its receipt can
                    be printed or saved as PDF.
                </p>
<a href="#receipt">
                    View Receipt
                </a>
<?php else: ?>
<span class="unavailable">
                    <i class="fa-solid fa-lock"></i>
                </span>
<h3>
                    Receipt Not Available
                </h3>
<p>
                    The receipt will become available after
                    the payment status becomes Paid.
                </p>
<?php endif; ?>
</section>
</aside>
</div>
<!-- =====================================================
     PAID RECEIPT
===================================================== -->
<?php if ($isPaid): ?>
<section
        class="new-receipt-section"
        id="receipt"
    >
<!-- Receipt Actions -->
        <div class="new-receipt-actions no-receipt-print">
<div>
<h2>
                    Payment Receipt
                </h2>
<p>
                    Print the receipt or save it as a PDF file.
                </p>
</div>
<div>
<button
                    type="button"
                    onclick="printOrderReceipt()"
                    class="new-receipt-print-button"
                >
                    <i class="fa-solid fa-print"></i>
                    Print Receipt
                </button>
<button
                    type="button"
                    onclick="saveOrderReceiptAsPdf()"
                    class="new-receipt-pdf-button"
                >
                    <i class="fa-solid fa-file-pdf"></i>
                    Save as PDF
                </button>
</div>
</div>
<p class="new-receipt-pdf-note no-receipt-print">
            <i class="fa-solid fa-circle-info"></i>
            For Save as PDF, choose
            <strong>Save as PDF</strong>
            as the destination in your browser's print window.
        </p>
<!-- =================================================
             RECEIPT PAPER
        ================================================== -->
        <article class="new-receipt-paper">
<!-- Business -->
            <header class="new-receipt-header">
<div class="new-receipt-brand">
<span class="new-receipt-logo">
                        <i class="fa-solid fa-store"></i>
                    </span>
<div>
<h1>
                            <?php
                            echo htmlspecialchars(
                                $vendor['business_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </h1>
<p>
                            <?php
                            echo htmlspecialchars(
                                $vendor['email'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </p>
<p>
                            <?php
                            echo htmlspecialchars(
                                $vendor['phone'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </p>
</div>
</div>
<div class="new-receipt-title">
<span>
                        PAYMENT RECEIPT
                    </span>
<strong>
                        <?php
                        echo htmlspecialchars(
                            $receiptNumber,
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
</div>
</header>
<!-- Receipt Information -->
            <div class="new-receipt-meta">
<div>
                    <small>
                        Order Number
                    </small>
<strong>
                        <?php
                        echo htmlspecialchars(
                            $orderNumber,
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
                </div>
<div>
                    <small>
                        Order Date
                    </small>
<strong>
                        <?php
                        echo date(
                            'd M Y, g:i A',
                            strtotime(
                                $order['order_date']
                            )
                        );
                        ?>
                    </strong>
                </div>
<div>
                    <small>
                        Payment Status
                    </small>
<strong class="paid">
                        PAID
                    </strong>
                </div>
</div>
<!-- Customer -->
            <div class="new-receipt-customer">
<span class="new-receipt-section-label">
                    CUSTOMER
                </span>
<h3>
                    <?php
                    echo htmlspecialchars(
                        $order['customer_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </h3>
<p>
                    <?php
                    echo htmlspecialchars(
                        $order['customer_email'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>
<p>
                    <?php
                    echo htmlspecialchars(
                        $order['customer_phone'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>
</div>
<!-- Receipt Items -->
            <div class="new-receipt-items">
<table>
<thead>
                        <tr>
                            <th>Item</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Total</th>
                        </tr>
                    </thead>
<tbody>
<?php foreach (
                            $orderItems
                            as $item
                        ): ?>
<tr>
<td>
                                    <?php
                                    echo htmlspecialchars(
                                        $item['product_name']
                                        ?? 'Product unavailable',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>
                                </td>
<td>
                                    RM
                                    <?php
                                    echo number_format(
                                        (float)
                                        $item['unit_price'],
                                        2
                                    );
                                    ?>
                                </td>
<td>
                                    <?php
                                    echo number_format(
                                        (int)
                                        $item['quantity']
                                    );
                                    ?>
                                </td>
<td>
                                    RM
                                    <?php
                                    echo number_format(
                                        (float)
                                        $item['subtotal'],
                                        2
                                    );
                                    ?>
                                </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<!-- Total -->
            <div class="new-receipt-total">
<span>
                    TOTAL PAID
                </span>
<strong>
                    RM
                    <?php
                    echo number_format(
                        (float)
                        $order['total_amount'],
                        2
                    );
                    ?>
                </strong>
</div>
<!-- Payment -->
            <div class="new-receipt-payment">
<span class="new-receipt-section-label">
                    PAYMENT INFORMATION
                </span>
<div>
<span>
                        Payment Method
                    </span>
<strong>
                        <?php
                        echo htmlspecialchars(
                            $order['payment_method']
                            ?? 'Not recorded',
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
</div>
<div>
<span>
                        Bill Code
                    </span>
<strong>
                        <?php
                        echo htmlspecialchars(
                            $order['bill_code']
                            ?? 'Not recorded',
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
</div>
<div>
<span>
                        Payment Date
                    </span>
<strong>
                        <?php
                        echo
                        !empty(
                            $order['payment_date']
                        )
                            ?
                            date(
                                'd M Y, g:i A',
                                strtotime(
                                    $order['payment_date']
                                )
                            )
                            :
                            'Not recorded';
                        ?>
                    </strong>
</div>
</div>
<!-- Footer -->
            <footer class="new-receipt-footer">
<span>
                    <i class="fa-solid fa-circle-check"></i>
                </span>
<div>
<strong>
                        Payment completed successfully
                    </strong>
<p>
                        Thank you for your order.
                    </p>
</div>
</footer>
</article>
</section>
<?php endif; ?>
<script>
/* =====================================================
   RECEIPT PRINT / PDF
===================================================== */
const originalPageTitle =
    document.title;
function prepareReceiptPrint()
{
    document.title =
        <?php
        echo json_encode(
            'Receipt-' . $orderNumber
        );
        ?>;
document.body.classList.add(
        'receipt-print-mode'
    );
}
function finishReceiptPrint()
{
    document.title =
        originalPageTitle;
document.body.classList.remove(
        'receipt-print-mode'
    );
}
function printOrderReceipt()
{
    prepareReceiptPrint();
    window.print();
}
function saveOrderReceiptAsPdf()
{
    /*
     * The browser print window opens.
     *
     * Select:
     *
     * Destination → Save as PDF
     */
    prepareReceiptPrint();
    window.print();
}
window.addEventListener(
    'afterprint',
    finishReceiptPrint
);
</script>
<?php
include __DIR__ . '/includes/vendor_footer.php';
?>