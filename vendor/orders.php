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
   GET LOGGED-IN VENDOR
===================================================== */
$vendorStatement = $pdo->prepare(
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
$vendor = $vendorStatement->fetch();
if (!$vendor) {
    die('Vendor account could not be found.');
}
$vendorId =
    (int) $vendor['vendor_id'];

/* =====================================================
   DIRECT ORDER STATUS UPDATE POST HANDLER
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order_status') {
    $o_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    $allowed = ['Pending', 'Accepted', 'Preparing', 'Ready', 'On the Way', 'Completed', 'Cancelled'];
    
    if (in_array($new_status, $allowed)) {
        // If transitioning to Completed, handle commission logic and deposit net to wallet
        $stmt = $pdo->prepare("SELECT order_status, payment_status, total_amount, buyer_id FROM orders WHERE order_id = ? AND vendor_id = ?");
        $stmt->execute([$o_id, $vendorId]);
        $orderInfo = $stmt->fetch();
        
        if ($orderInfo) {
            $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ? AND vendor_id = ?");
            $stmt->execute([$new_status, $o_id, $vendorId]);
            
            // If the order is moved to Completed and was paid, deposit to wallet if not already done
            if ($new_status === 'Completed' && $orderInfo['payment_status'] === 'Paid' && $orderInfo['order_status'] !== 'Completed') {
                $total = (float)$orderInfo['total_amount'];
                $commission = $total * 0.05;
                $net = $total - $commission;
                
                // Update vendor wallet balance
                $chk_wallet = $pdo->prepare("SELECT balance FROM merchant_wallets WHERE vendor_id = ?");
                $chk_wallet->execute([$vendorId]);
                if ($chk_wallet->rowCount() === 0) {
                    $ins_wallet = $pdo->prepare("INSERT INTO merchant_wallets (vendor_id, balance) VALUES (?, ?)");
                    $ins_wallet->execute([$vendorId, $net]);
                } else {
                    $upd_wallet = $pdo->prepare("UPDATE merchant_wallets SET balance = balance + ? WHERE vendor_id = ?");
                    $upd_wallet->execute([$net, $vendorId]);
                }
                
                // Log transaction
                $log_tx = $pdo->prepare("INSERT INTO wallet_transactions (vendor_id, amount, type, status, description) VALUES (?, ?, 'Deposit', 'Approved', ?)");
                $log_tx->execute([$vendorId, $net, "Order earnings #ORD-" . $o_id]);
            }
            
            $_SESSION['order_flash'] = "Order #ORD-{$o_id} status updated to {$new_status}!";
        }
    }
    header("Location: orders.php");
    exit();
}
/* =====================================================
   FILTER VALUES
===================================================== */
$search =
    trim(
        $_GET['search']
        ?? ''
    );
$orderStatus =
    $_GET['order_status']
    ?? '';
$paymentStatus =
    $_GET['payment_status']
    ?? '';
$dateFilter =
    $_GET['date_filter']
    ?? '';
$sort =
    $_GET['sort']
    ?? 'newest';
/* =====================================================
   ALLOWED FILTER VALUES
===================================================== */
$allowedOrderStatuses = [
    'Pending',
    'Accepted',
    'Preparing',
    'Ready',
    'On the Way',
    'Completed',
    'Cancelled'
];
$allowedPaymentStatuses = [
    'Pending',
    'Paid',
    'Failed'
];
$allowedDateFilters = [
    'today',
    'week',
    'month'
];
$allowedSorts = [
    'newest',
    'oldest',
    'amount_high',
    'amount_low'
];
/* =====================================================
   BUILD WHERE CONDITIONS
===================================================== */
$where = [
    'o.vendor_id = :vendor_id'
];
$params = [
    ':vendor_id' => $vendorId
];
/* =====================================================
   SEARCH
===================================================== */
if ($search !== '') {
    $where[] = "
        (
            CAST(o.order_id AS CHAR)
                LIKE :search_order
            OR
            bu.full_name
                LIKE :search_name
            OR
            bu.email
                LIKE :search_email
            OR
            bu.phone
                LIKE :search_phone
            OR
            b.business_name
                LIKE :search_business
        )
    ";
$searchValue =
        '%' . $search . '%';
$params[':search_order'] =
        $searchValue;
$params[':search_name'] =
        $searchValue;
$params[':search_email'] =
        $searchValue;
$params[':search_phone'] =
        $searchValue;
$params[':search_business'] =
        $searchValue;
}
/* =====================================================
   ORDER STATUS FILTER
===================================================== */
if (
    in_array(
        $orderStatus,
        $allowedOrderStatuses,
        true
    )
) {
    $where[] =
        'o.order_status = :order_status';
$params[':order_status'] =
        $orderStatus;
}
/* =====================================================
   PAYMENT STATUS FILTER
===================================================== */
if (
    in_array(
        $paymentStatus,
        $allowedPaymentStatuses,
        true
    )
) {
    $where[] =
        'o.payment_status = :payment_status';
$params[':payment_status'] =
        $paymentStatus;
}
/* =====================================================
   DATE FILTER
===================================================== */
if (
    in_array(
        $dateFilter,
        $allowedDateFilters,
        true
    )
) {
if ($dateFilter === 'today') {
        $where[] =
            'DATE(o.order_date) = CURDATE()';
    }
elseif ($dateFilter === 'week') {
        $where[] = "
            YEARWEEK(
                o.order_date,
                1
            )
            =
            YEARWEEK(
                CURDATE(),
                1
            )
        ";
    }
elseif ($dateFilter === 'month') {
        $where[] = "
            YEAR(o.order_date)
                =
            YEAR(CURDATE())
            AND
            MONTH(o.order_date)
                =
            MONTH(CURDATE())
        ";
    }
}
/* =====================================================
   SORTING
===================================================== */
$sortOptions = [
    'newest' =>
        'o.order_date DESC, o.order_id DESC',
'oldest' =>
        'o.order_date ASC, o.order_id ASC',
'amount_high' =>
        'o.total_amount DESC, o.order_date DESC',
'amount_low' =>
        'o.total_amount ASC, o.order_date DESC'
];
if (
    !in_array(
        $sort,
        $allowedSorts,
        true
    )
) {
    $sort =
        'newest';
}
$orderBy =
    $sortOptions[$sort];
/* =====================================================
   GET ORDERS
===================================================== */
$orderQuery = "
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
        bu.user_id AS buyer_user_id,
        b.business_name AS buyer_business_name,
        COALESCE(
            item_summary.total_items,
            0
        ) AS total_items
    FROM orders o
INNER JOIN buyers b
        ON b.buyer_id = o.buyer_id
INNER JOIN users bu
        ON bu.user_id = b.user_id
LEFT JOIN (
        SELECT
            order_id,
            SUM(quantity) AS total_items
        FROM order_details
        GROUP BY order_id
    ) item_summary
        ON item_summary.order_id =
            o.order_id
WHERE
        " .
        implode(
            ' AND ',
            $where
        )
        . "
ORDER BY
        $orderBy
";
$orderStatement =
    $pdo->prepare(
        $orderQuery
    );
$orderStatement->execute(
    $params
);
$orders =
    $orderStatement->fetchAll();
/* =====================================================
   ANALYTICS
===================================================== */
$analyticsStatement =
    $pdo->prepare(
        "
        SELECT
            COUNT(*) AS total_orders,
SUM(
                CASE
                    WHEN order_status = 'Pending'
                    THEN 1
                    ELSE 0
                END
            ) AS pending_orders,
SUM(
                CASE
                    WHEN order_status = 'Completed'
                    THEN 1
                    ELSE 0
                END
            ) AS completed_orders,
COALESCE(
                SUM(
                    CASE
                        WHEN payment_status = 'Paid'
                        THEN vendor_amount
                        ELSE 0
                    END
                ),
                0
            ) AS paid_revenue
FROM orders
        WHERE vendor_id = ?
        "
    );
$analyticsStatement->execute([
    $vendorId
]);
$analytics =
    $analyticsStatement->fetch();
$totalOrders =
    (int) (
        $analytics['total_orders']
        ?? 0
    );
$pendingOrders =
    (int) (
        $analytics['pending_orders']
        ?? 0
    );
$completedOrders =
    (int) (
        $analytics['completed_orders']
        ?? 0
    );
$paidRevenue =
    (float) (
        $analytics['paid_revenue']
        ?? 0
    );
/* =====================================================
   PAGE SETTINGS
===================================================== */
$pageTitle =
    'Orders';
$pageSubtitle =
    'Track and manage customer orders';
$activePage =
    'orders';
include __DIR__ . '/includes/vendor_header.php';
?>
<?php if (isset($_SESSION['order_flash'])): ?>
    <div style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 12px 20px; border-radius: 12px; margin: 20px 20px 0 20px; font-size: 13px; font-weight: 750; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.05);">
        <i class="fa-solid fa-circle-check" style="font-size: 16px; color: #10b981;"></i>
        <span><?php echo htmlspecialchars($_SESSION['order_flash']); ?></span>
    </div>
    <?php unset($_SESSION['order_flash']); ?>
<?php endif; ?>
<!-- =====================================================
     PAGE HERO
===================================================== -->
<section class="new-orders-hero">
<div>
<span class="new-orders-eyebrow">
            <i class="fa-solid fa-bag-shopping"></i>
            Order Management
        </span>
<h2>
            Customer Orders
        </h2>
<p>
            Track incoming orders, payment status and completed sales.
        </p>
</div>
<div class="new-orders-hero-icon">
        <i class="fa-solid fa-clipboard-list"></i>
    </div>
</section>
<!-- =====================================================
     ANALYTICS
===================================================== -->
<section class="new-order-analytics">
<!-- Total Orders -->
    <article class="new-order-stat-card">
<span class="new-order-stat-icon total">
            <i class="fa-solid fa-bag-shopping"></i>
        </span>
<div>
            <small>
                Total Orders
            </small>
<strong>
                <?php
                echo number_format(
                    $totalOrders
                );
                ?>
            </strong>
<p>
                All customer orders
            </p>
        </div>
</article>
<!-- Pending -->
    <article class="new-order-stat-card">
<span class="new-order-stat-icon pending">
            <i class="fa-solid fa-clock"></i>
        </span>
<div>
            <small>
                Pending Orders
            </small>
<strong>
                <?php
                echo number_format(
                    $pendingOrders
                );
                ?>
            </strong>
<p>
                Waiting for action
            </p>
        </div>
</article>
<!-- Completed -->
    <article class="new-order-stat-card">
<span class="new-order-stat-icon completed">
            <i class="fa-solid fa-circle-check"></i>
        </span>
<div>
            <small>
                Completed Orders
            </small>
<strong>
                <?php
                echo number_format(
                    $completedOrders
                );
                ?>
            </strong>
<p>
                Successfully completed
            </p>
        </div>
</article>
<!-- Revenue -->
    <article class="new-order-stat-card">
<span class="new-order-stat-icon revenue">
            <i class="fa-solid fa-wallet"></i>
        </span>
<div>
            <small>
                Paid Revenue
            </small>
<strong>
                RM
                <?php
                echo number_format(
                    $paidRevenue,
                    2
                );
                ?>
            </strong>
<p>
                Vendor earnings from paid orders
            </p>
        </div>
</article>
</section>
<!-- =====================================================
     FILTERS
===================================================== -->
<section class="new-orders-filter-panel">
<form
        method="GET"
        action="orders.php"
        class="new-orders-filter-form"
    >
<!-- Search -->
        <div class="new-orders-search">
<i class="fa-solid fa-magnifying-glass"></i>
<input
                type="search"
                name="search"
                value="<?php
                echo htmlspecialchars(
                    $search,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>"
                placeholder="Search order or customer..."
            >
</div>
<!-- Order Status -->
        <select name="order_status">
<option value="">
                All Order Statuses
            </option>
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
                    $orderStatus === $status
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
<!-- Payment -->
        <select name="payment_status">
<option value="">
                All Payment Statuses
            </option>
<?php foreach (
                $allowedPaymentStatuses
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
                    $paymentStatus === $status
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
<!-- Date -->
        <select name="date_filter">
<option value="">
                All Dates
            </option>
<option
                value="today"
                <?php
                echo
                $dateFilter === 'today'
                    ?
                    'selected'
                    :
                    '';
                ?>
            >
                Today
            </option>
<option
                value="week"
                <?php
                echo
                $dateFilter === 'week'
                    ?
                    'selected'
                    :
                    '';
                ?>
            >
                This Week
            </option>
<option
                value="month"
                <?php
                echo
                $dateFilter === 'month'
                    ?
                    'selected'
                    :
                    '';
                ?>
            >
                This Month
            </option>
</select>
<!-- Sort -->
        <select name="sort">
<option
                value="newest"
                <?php
                echo
                $sort === 'newest'
                    ?
                    'selected'
                    :
                    '';
                ?>
            >
                Newest First
            </option>
<option
                value="oldest"
                <?php
                echo
                $sort === 'oldest'
                    ?
                    'selected'
                    :
                    '';
                ?>
            >
                Oldest First
            </option>
<option
                value="amount_high"
                <?php
                echo
                $sort === 'amount_high'
                    ?
                    'selected'
                    :
                    '';
                ?>
            >
                Highest Amount
            </option>
<option
                value="amount_low"
                <?php
                echo
                $sort === 'amount_low'
                    ?
                    'selected'
                    :
                    '';
                ?>
            >
                Lowest Amount
            </option>
</select>
<!-- Apply -->
        <button
            type="submit"
            class="new-orders-filter-button"
        >
            <i class="fa-solid fa-filter"></i>
            Apply
        </button>
<!-- Reset -->
        <a
            href="orders.php"
            class="new-orders-reset-button"
            title="Reset filters"
        >
            <i class="fa-solid fa-rotate-left"></i>
        </a>
</form>
</section>
<!-- =====================================================
     ORDERS LIST
===================================================== -->
<section class="new-orders-list-panel">
<div class="new-orders-list-heading">
<div>
            <h2>
                Order History
            </h2>
<p>
                <?php
                echo number_format(
                    count($orders)
                );
                ?>
                order<?php
                echo
                count($orders) === 1
                    ?
                    ''
                    :
                    's';
                ?>
                found
            </p>
        </div>
</div>
<?php if (!empty($orders)): ?>
<!-- =================================================
             DESKTOP TABLE
        ================================================== -->
        <div class="new-orders-table-wrapper">
<table class="new-orders-table">
<thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
<tbody>
<?php foreach (
                        $orders
                        as $order
                    ): ?>
<?php
                        $displayOrderNumber =
                            'ORD-'
                            .
                            str_pad(
                                (string)
                                $order['order_id'],
                                6,
                                '0',
                                STR_PAD_LEFT
                            );
$paymentClass =
                            strtolower(
                                $order['payment_status']
                            );
$orderClass =
                            strtolower(
                                $order['order_status']
                            );
                        ?>
<tr>
<!-- Order -->
                            <td>
<div class="new-order-number">
<strong>
                                        <?php
                                        echo htmlspecialchars(
                                            $displayOrderNumber,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </strong>
<span>
                                        <?php
                                        echo date(
                                            'd M Y, g:i A',
                                            strtotime(
                                                $order['order_date']
                                            )
                                        );
                                        ?>
                                    </span>
</div>
</td>
<!-- Customer -->
                            <td>
<div class="new-order-customer">
<span class="new-order-customer-avatar">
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
                                    </span>
<div>
<strong>
                                            <?php
                                            echo htmlspecialchars(
                                                $order['customer_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>
                                        </strong>
<span>
                                            <?php
                                            echo htmlspecialchars(
                                                $order['buyer_business_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                            ?>
                                        </span>
</div>
</div>
</td>
<!-- Items -->
                            <td>
<span class="new-order-item-count">
                                    <?php
                                    echo number_format(
                                        (int)
                                        $order['total_items']
                                    );
                                    ?>
                                    item<?php
                                    echo
                                    (int)
                                    $order['total_items']
                                    === 1
                                        ?
                                        ''
                                        :
                                        's';
                                    ?>
                                </span>
</td>
<!-- Total -->
                            <td>
<strong class="new-order-total">
                                    RM
                                    <?php
                                    echo number_format(
                                        (float)
                                        $order['total_amount'],
                                        2
                                    );
                                    ?>
                                </strong>
</td>
<!-- Payment -->
                            <td>
<span
                                    class="
                                        new-payment-badge
                                        new-payment-<?php
                                        echo htmlspecialchars(
                                            $paymentClass,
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
</td>
<!-- Order Status -->
                            <td>
                                <form method="POST" action="orders.php" style="display: inline-block;">
                                    <input type="hidden" name="action" value="update_order_status">
                                    <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
                                    <select name="new_status" onchange="this.form.submit()" class="new-order-badge new-order-<?php echo htmlspecialchars($orderClass, ENT_QUOTES, 'UTF-8'); ?>" style="border: 1px solid #cbd5e1; padding: 4px 8px; border-radius: 8px; font-weight: 700; cursor: pointer; outline: none; font-size: 11px;">
                                        <option value="Pending" <?php echo ($order['order_status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="Accepted" <?php echo ($order['order_status'] === 'Accepted') ? 'selected' : ''; ?>>Accepted</option>
                                        <option value="Preparing" <?php echo ($order['order_status'] === 'Preparing') ? 'selected' : ''; ?>>Preparing</option>
                                        <option value="Ready" <?php echo ($order['order_status'] === 'Ready') ? 'selected' : ''; ?>>Ready</option>
                                        <option value="On the Way" <?php echo ($order['order_status'] === 'On the Way') ? 'selected' : ''; ?>>On the Way</option>
                                        <option value="Completed" <?php echo ($order['order_status'] === 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                        <option value="Cancelled" <?php echo ($order['order_status'] === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                </form>
                            </td>
<!-- Actions -->
                            <td>
<div class="new-order-actions">
<a
                                        href="order_details.php?id=<?php
                                        echo (int)
                                            $order['order_id'];
                                        ?>"
                                        class="new-order-view-button"
                                    >
                                        <i class="fa-solid fa-eye"></i>
                                        View
                                    </a>
<?php if (
                                        $order['payment_status']
                                        === 'Paid'
                                    ): ?>
<a
                                            href="order_details.php?id=<?php
                                            echo (int)
                                                $order['order_id'];
                                            ?>&receipt=1#receipt"
                                            class="new-order-receipt-button"
                                        >
                                            <i class="fa-solid fa-receipt"></i>
                                            Receipt
                                        </a>
<?php endif; ?>
</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<!-- =================================================
             MOBILE CARDS
        ================================================== -->
        <div class="new-orders-mobile-list">
<?php foreach (
                $orders
                as $order
            ): ?>
<?php
                $displayOrderNumber =
                    'ORD-'
                    .
                    str_pad(
                        (string)
                        $order['order_id'],
                        6,
                        '0',
                        STR_PAD_LEFT
                    );
$paymentClass =
                    strtolower(
                        $order['payment_status']
                    );
$orderClass =
                    strtolower(
                        $order['order_status']
                    );
                ?>
<article class="new-order-mobile-card">
<div class="new-order-mobile-header">
<div>
                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $displayOrderNumber,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </strong>
<span>
                                <?php
                                echo date(
                                    'd M Y, g:i A',
                                    strtotime(
                                        $order['order_date']
                                    )
                                );
                                ?>
                            </span>
                        </div>
<span
                            class="
                                new-payment-badge
                                new-payment-<?php
                                echo htmlspecialchars(
                                    $paymentClass,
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
<div class="new-order-mobile-customer">
<span class="new-order-customer-avatar">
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
                        </span>
<div>
<strong>
                                <?php
                                echo htmlspecialchars(
                                    $order['customer_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </strong>
<span>
                                <?php
                                echo htmlspecialchars(
                                    $order['buyer_business_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </span>
</div>
</div>
<div class="new-order-mobile-details">
<div>
                            <small>
                                Items
                            </small>
<strong>
                                <?php
                                echo number_format(
                                    (int)
                                    $order['total_items']
                                );
                                ?>
                            </strong>
                        </div>
<div>
                            <small>
                                Total
                            </small>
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
<div>
                            <small>
                                Status
                            </small>
                            <form method="POST" action="orders.php" style="display: inline-block;">
                                <input type="hidden" name="action" value="update_order_status">
                                <input type="hidden" name="order_id" value="<?php echo (int)$order['order_id']; ?>">
                                <select name="new_status" onchange="this.form.submit()" class="new-order-badge new-order-<?php echo htmlspecialchars($orderClass, ENT_QUOTES, 'UTF-8'); ?>" style="border: 1px solid #cbd5e1; padding: 4px 8px; border-radius: 8px; font-weight: 700; cursor: pointer; outline: none; font-size: 11px;">
                                    <option value="Pending" <?php echo ($order['order_status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Accepted" <?php echo ($order['order_status'] === 'Accepted') ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="Preparing" <?php echo ($order['order_status'] === 'Preparing') ? 'selected' : ''; ?>>Preparing</option>
                                    <option value="Ready" <?php echo ($order['order_status'] === 'Ready') ? 'selected' : ''; ?>>Ready</option>
                                    <option value="On the Way" <?php echo ($order['order_status'] === 'On the Way') ? 'selected' : ''; ?>>On the Way</option>
                                    <option value="Completed" <?php echo ($order['order_status'] === 'Completed') ? 'selected' : ''; ?>>Completed</option>
                                    <option value="Cancelled" <?php echo ($order['order_status'] === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </form>
                        </div>
</div>
<div class="new-order-mobile-actions">
<a
                            href="order_details.php?id=<?php
                            echo (int)
                                $order['order_id'];
                            ?>"
                            class="view"
                        >
                            <i class="fa-solid fa-eye"></i>
                            View Order
                        </a>
<a
                            href="chats.php?with=<?php
                            echo (int)
                                $order['buyer_user_id'];
                            ?>"
                            class="receipt"
                            style="background-color: #4f46e5; border-color: #4338ca; color: white;"
                        >
                            <i class="fa-solid fa-comments"></i>
                            Chat Buyer
                        </a>
<?php if (
                            $order['payment_status']
                            === 'Paid'
                        ): ?>
<a
                                href="order_details.php?id=<?php
                                echo (int)
                                    $order['order_id'];
                                ?>&receipt=1#receipt"
                                class="receipt"
                            >
                                <i class="fa-solid fa-receipt"></i>
                                Receipt
                            </a>
<?php endif; ?>
</div>
</article>
<?php endforeach; ?>
</div>
<?php else: ?>
<!-- =================================================
             EMPTY STATE
        ================================================== -->
        <div class="new-orders-empty">
<span>
                <i class="fa-solid fa-bag-shopping"></i>
            </span>
<h3>
                No orders found
            </h3>
<p>
                <?php if (
                    $search !== ''
                    ||
                    $orderStatus !== ''
                    ||
                    $paymentStatus !== ''
                    ||
                    $dateFilter !== ''
                ): ?>
                    No orders match your current search or filters.
                <?php else: ?>
                    Customer orders will appear here after
                    buyers place orders with your business.
                <?php endif; ?>
            </p>
<?php if (
                $search !== ''
                ||
                $orderStatus !== ''
                ||
                $paymentStatus !== ''
                ||
                $dateFilter !== ''
            ): ?>
<a href="orders.php">
                    Clear Filters
                </a>
<?php endif; ?>
</div>
<?php endif; ?>
</section>
<?php
include __DIR__ . '/includes/vendor_footer.php';
?>