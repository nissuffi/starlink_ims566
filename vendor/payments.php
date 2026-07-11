<?php

session_start();

/* =====================================================
   DATABASE CONNECTION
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

    die(
        'Vendor account could not be found.'
    );

}

$vendorId =
    (int) $vendor['vendor_id'];

/* =====================================================
   FILTER VALUES
===================================================== */

$search =
    trim(
        $_GET['search']
        ?? ''
    );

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
   BUILD QUERY CONDITIONS
===================================================== */

$where = [

    'o.vendor_id = :vendor_id'

];

$params = [

    ':vendor_id' =>
        $vendorId

];

/* =====================================================
   SEARCH
===================================================== */

if ($search !== '') {

    $where[] = "

        (
            CAST(
                p.payment_id AS CHAR
            )
            LIKE :search_payment

            OR

            CAST(
                p.order_id AS CHAR
            )
            LIKE :search_order

            OR

            p.bill_code
            LIKE :search_bill

            OR

            bu.full_name
            LIKE :search_customer
        )

    ";

$searchValue =
        '%' . $search . '%';

$params[':search_payment'] =
        $searchValue;

$params[':search_order'] =
        $searchValue;

$params[':search_bill'] =
        $searchValue;

$params[':search_customer'] =
        $searchValue;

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
        'p.payment_status = :payment_status';

$params[':payment_status'] =
        $paymentStatus;

}

/* =====================================================
   DATE FILTER
===================================================== */

/*
 * Paid payments normally use payment_date.
 *
 * Pending or failed records may not have a payment_date,
 * so order_date is used as a fallback.
 */

$paymentDateExpression = "

    COALESCE(
        p.payment_date,
        o.order_date
    )

";

if (
    in_array(
        $dateFilter,
        $allowedDateFilters,
        true
    )
) {

if ($dateFilter === 'today') {

        $where[] = "

            DATE(
                $paymentDateExpression
            )
            =
            CURDATE()

        ";

    }

elseif ($dateFilter === 'week') {

        $where[] = "

            YEARWEEK(
                $paymentDateExpression,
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

            YEAR(
                $paymentDateExpression
            )
            =
            YEAR(
                CURDATE()
            )

            AND

            MONTH(
                $paymentDateExpression
            )
            =
            MONTH(
                CURDATE()
            )

        ";

    }

}

/* =====================================================
   SORTING
===================================================== */

$sortOptions = [

    'newest' => "

        $paymentDateExpression DESC,

        p.payment_id DESC

    ",

'oldest' => "

        $paymentDateExpression ASC,

        p.payment_id ASC

    ",

'amount_high' => "

        o.total_amount DESC,

        $paymentDateExpression DESC

    ",

'amount_low' => "

        o.total_amount ASC,

        $paymentDateExpression DESC

    "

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
   GET PAYMENT RECORDS
===================================================== */

$paymentQuery = "

    SELECT

        p.payment_id,
        p.order_id,
        p.bill_code,
        p.payment_status,
        p.payment_date,

        o.order_date,
        o.total_amount,
        o.order_status,

        bu.full_name
            AS customer_name,

        bu.email
            AS customer_email,

        bu.phone
            AS customer_phone,

        b.business_name
            AS buyer_business_name

    FROM payments p

INNER JOIN orders o
        ON o.order_id =
            p.order_id

INNER JOIN buyers b
        ON b.buyer_id =
            o.buyer_id

INNER JOIN users bu
        ON bu.user_id =
            b.user_id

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

$paymentStatement =
    $pdo->prepare(
        $paymentQuery
    );

$paymentStatement->execute(
    $params
);

$payments =
    $paymentStatement->fetchAll();

/* =====================================================
   PAYMENT ANALYTICS
===================================================== */

$analyticsStatement =
    $pdo->prepare(
        "
        SELECT

            COUNT(
                p.payment_id
            ) AS total_payments,

COALESCE(

                SUM(

                    CASE

                        WHEN
                            p.payment_status = 'Paid'

                        THEN
                            o.total_amount

                        ELSE
                            0

                    END

                ),

                0

            ) AS paid_amount,

COALESCE(

                SUM(

                    CASE

                        WHEN
                            p.payment_status = 'Pending'

                        THEN
                            o.total_amount

                        ELSE
                            0

                    END

                ),

                0

            ) AS pending_amount,

SUM(

                CASE

                    WHEN
                        p.payment_status = 'Failed'

                    THEN
                        1

                    ELSE
                        0

                END

            ) AS failed_payments

FROM payments p

INNER JOIN orders o
            ON o.order_id =
                p.order_id

WHERE
            o.vendor_id = ?
        "
    );

$analyticsStatement->execute([
    $vendorId
]);

$analytics =
    $analyticsStatement->fetch();

$totalPayments =
    (int) (
        $analytics['total_payments']
        ?? 0
    );

$paidAmount =
    (float) (
        $analytics['paid_amount']
        ?? 0
    );

$pendingAmount =
    (float) (
        $analytics['pending_amount']
        ?? 0
    );

$failedPayments =
    (int) (
        $analytics['failed_payments']
        ?? 0
    );

/* =====================================================
   PAGE SETTINGS
===================================================== */

$pageTitle =
    'Payments';

$pageSubtitle =
    'Track payment transactions and order payments';

$activePage =
    'payments';

include __DIR__ . '/includes/vendor_header.php';

?>

<!-- =====================================================
     PAGE HERO
===================================================== -->

<section class="simple-payments-hero">

<div>

<span class="simple-payments-eyebrow">

            <i class="fa-solid fa-credit-card"></i>

            Payment Records

        </span>

<h2>
            Payments
        </h2>

<p>
            Review customer payments and track transaction status.
        </p>

</div>

<div class="simple-payments-hero-icon">

        <i class="fa-solid fa-wallet"></i>

    </div>

</section>

<!-- =====================================================
     ANALYTICS
===================================================== -->

<section class="simple-payment-analytics">

<!-- Total Payments -->

    <article class="simple-payment-stat-card">

<span class="simple-payment-stat-icon total">

            <i class="fa-solid fa-receipt"></i>

        </span>

<div>

            <small>
                Total Payments
            </small>

<strong>

                <?php

                echo number_format(
                    $totalPayments
                );

                ?>

            </strong>

<p>
                All payment records
            </p>

        </div>

</article>

<!-- Paid Amount -->

    <article class="simple-payment-stat-card">

<span class="simple-payment-stat-icon paid">

            <i class="fa-solid fa-circle-check"></i>

        </span>

<div>

            <small>
                Paid Amount
            </small>

<strong>

                RM

                <?php

                echo number_format(
                    $paidAmount,
                    2
                );

                ?>

            </strong>

<p>
                Successfully paid
            </p>

        </div>

</article>

<!-- Pending Amount -->

    <article class="simple-payment-stat-card">

<span class="simple-payment-stat-icon pending">

            <i class="fa-solid fa-clock"></i>

        </span>

<div>

            <small>
                Pending Amount
            </small>

<strong>

                RM

                <?php

                echo number_format(
                    $pendingAmount,
                    2
                );

                ?>

            </strong>

<p>
                Waiting for payment
            </p>

        </div>

</article>

<!-- Failed Payments -->

    <article class="simple-payment-stat-card">

<span class="simple-payment-stat-icon failed">

            <i class="fa-solid fa-circle-xmark"></i>

        </span>

<div>

            <small>
                Failed Payments
            </small>

<strong>

                <?php

                echo number_format(
                    $failedPayments
                );

                ?>

            </strong>

<p>
                Unsuccessful payments
            </p>

        </div>

</article>

</section>

<!-- =====================================================
     FILTERS
===================================================== -->

<section class="simple-payments-filter-panel">

<form
        method="GET"
        action="payments.php"
        class="simple-payments-filter-form"
    >

<!-- Search -->

        <div class="simple-payments-search">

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
                placeholder="Search payment, order, bill code..."
            >

</div>

<!-- Payment Status -->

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
            class="simple-payments-filter-button"
        >

            <i class="fa-solid fa-filter"></i>

            Apply

        </button>

<!-- Reset -->

        <a
            href="payments.php"
            class="simple-payments-reset-button"
            title="Reset filters"
        >

            <i class="fa-solid fa-rotate-left"></i>

        </a>

</form>

</section>

<!-- =====================================================
     PAYMENT LIST
===================================================== -->

<section class="simple-payments-list-panel">

<div class="simple-payments-list-heading">

<div>

            <h2>
                Payment History
            </h2>

<p>

                <?php

                echo number_format(
                    count($payments)
                );

                ?>

                payment record<?php

                echo
                count($payments) === 1

                    ?

                    ''

                    :

                    's';

                ?>

                found

            </p>

        </div>

</div>

<?php if (!empty($payments)): ?>

<!-- =================================================
             DESKTOP TABLE
        ================================================== -->

        <div class="simple-payments-table-wrapper">

<table class="simple-payments-table">

<thead>

                    <tr>

                        <th>Payment</th>

                        <th>Order</th>

                        <th>Customer</th>

                        <th>Amount</th>

                        <th>Status</th>

                        <th>Payment Date</th>

                        <th>Actions</th>

                    </tr>

                </thead>

<tbody>

<?php foreach (
                        $payments
                        as $payment
                    ): ?>

<?php

                        $displayPaymentNumber =

                            'PAY-'
                            .
                            str_pad(
                                (string)
                                $payment['payment_id'],
                                6,
                                '0',
                                STR_PAD_LEFT
                            );

$displayOrderNumber =

                            'ORD-'
                            .
                            str_pad(
                                (string)
                                $payment['order_id'],
                                6,
                                '0',
                                STR_PAD_LEFT
                            );

$paymentClass =

                            strtolower(
                                $payment['payment_status']
                            );

$paymentDate =

                            !empty(
                                $payment['payment_date']
                            )

                                ?

                                date(
                                    'd M Y, g:i A',
                                    strtotime(
                                        $payment['payment_date']
                                    )
                                )

                                :

                                'Not recorded';

                        ?>

<tr>

<!-- Payment -->

                            <td>

<div class="simple-payment-identity">

<strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $displayPaymentNumber,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );

                                        ?>

                                    </strong>

<span>

                                        <?php

                                        echo htmlspecialchars(
                                            $payment['bill_code']
                                            ?? 'No bill code',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );

                                        ?>

                                    </span>

</div>

</td>

<!-- Order -->

                            <td>

<a
                                    href="order_details.php?id=<?php
                                    echo (int)
                                        $payment['order_id'];
                                    ?>"
                                    class="simple-payment-order-link"
                                >

                                    <?php

                                    echo htmlspecialchars(
                                        $displayOrderNumber,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );

                                    ?>

                                </a>

</td>

<!-- Customer -->

                            <td>

<div class="simple-payment-customer">

<span class="simple-payment-customer-avatar">

                                        <?php

                                        echo htmlspecialchars(

                                            strtoupper(

                                                substr(
                                                    $payment['customer_name'],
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
                                                $payment['customer_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );

                                            ?>

                                        </strong>

<span>

                                            <?php

                                            echo htmlspecialchars(
                                                $payment['buyer_business_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );

                                            ?>

                                        </span>

</div>

</div>

</td>

<!-- Amount -->

                            <td>

<strong class="simple-payment-amount">

                                    RM

                                    <?php

                                    echo number_format(
                                        (float)
                                        $payment['total_amount'],
                                        2
                                    );

                                    ?>

                                </strong>

</td>

<!-- Status -->

                            <td>

<span
                                    class="
                                        simple-payment-badge
                                        simple-payment-<?php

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
                                        $payment['payment_status'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );

                                    ?>

</span>

</td>

<!-- Payment Date -->

                            <td>

<div class="simple-payment-date">

<?php if (
                                        !empty(
                                            $payment['payment_date']
                                        )
                                    ): ?>

<i class="fa-regular fa-calendar"></i>

<?php else: ?>

<i class="fa-regular fa-clock"></i>

<?php endif; ?>

<span>

                                        <?php

                                        echo htmlspecialchars(
                                            $paymentDate,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );

                                        ?>

                                    </span>

</div>

</td>

<!-- Actions -->

                            <td>

<div class="simple-payment-actions">

<a
                                        href="order_details.php?id=<?php
                                        echo (int)
                                            $payment['order_id'];
                                        ?>"
                                        class="simple-payment-view-button"
                                    >

                                        <i class="fa-solid fa-eye"></i>

                                        View Order

                                    </a>

<?php if (
                                        $payment['payment_status']
                                        === 'Paid'
                                    ): ?>

<a
                                            href="order_details.php?id=<?php
                                            echo (int)
                                                $payment['order_id'];
                                            ?>&receipt=1#receipt"
                                            class="simple-payment-receipt-button"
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

        <div class="simple-payments-mobile-list">

<?php foreach (
                $payments
                as $payment
            ): ?>

<?php

                $displayPaymentNumber =

                    'PAY-'
                    .
                    str_pad(
                        (string)
                        $payment['payment_id'],
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

$displayOrderNumber =

                    'ORD-'
                    .
                    str_pad(
                        (string)
                        $payment['order_id'],
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

$paymentClass =

                    strtolower(
                        $payment['payment_status']
                    );

$paymentDate =

                    !empty(
                        $payment['payment_date']
                    )

                        ?

                        date(
                            'd M Y, g:i A',
                            strtotime(
                                $payment['payment_date']
                            )
                        )

                        :

                        'Not recorded';

                ?>

<article class="simple-payment-mobile-card">

<!-- Card Header -->

                    <div class="simple-payment-mobile-header">

<div>

<strong>

                                <?php

                                echo htmlspecialchars(
                                    $displayPaymentNumber,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                            </strong>

<span>

                                Bill:

                                <?php

                                echo htmlspecialchars(
                                    $payment['bill_code']
                                    ?? 'Not recorded',
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                            </span>

</div>

<span
                            class="
                                simple-payment-badge
                                simple-payment-<?php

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
                                $payment['payment_status'],
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                        </span>

</div>

<!-- Customer -->

                    <div class="simple-payment-mobile-customer">

<span class="simple-payment-customer-avatar">

                            <?php

                            echo htmlspecialchars(

                                strtoupper(

                                    substr(
                                        $payment['customer_name'],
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
                                    $payment['customer_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                            </strong>

<span>

                                <?php

                                echo htmlspecialchars(
                                    $payment['buyer_business_name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                            </span>

</div>

</div>

<!-- Details -->

                    <div class="simple-payment-mobile-details">

<div>

                            <small>
                                Order
                            </small>

<strong>

                                <?php

                                echo htmlspecialchars(
                                    $displayOrderNumber,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                            </strong>

                        </div>

<div>

                            <small>
                                Amount
                            </small>

<strong>

                                RM

                                <?php

                                echo number_format(
                                    (float)
                                    $payment['total_amount'],
                                    2
                                );

                                ?>

                            </strong>

                        </div>

</div>

<!-- Date -->

                    <div class="simple-payment-mobile-date">

<i class="fa-regular fa-calendar"></i>

<span>

                            <?php

                            echo htmlspecialchars(
                                $paymentDate,
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                        </span>

</div>

<!-- Actions -->

                    <div class="simple-payment-mobile-actions">

<a
                            href="order_details.php?id=<?php
                            echo (int)
                                $payment['order_id'];
                            ?>"
                            class="view"
                        >

                            <i class="fa-solid fa-eye"></i>

                            View Order

                        </a>

<?php if (
                            $payment['payment_status']
                            === 'Paid'
                        ): ?>

<a
                                href="order_details.php?id=<?php
                                echo (int)
                                    $payment['order_id'];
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

        <div class="simple-payments-empty">

<span>

                <i class="fa-solid fa-credit-card"></i>

            </span>

<h3>
                No payment records found
            </h3>

<p>

                <?php if (
                    $search !== ''
                    ||
                    $paymentStatus !== ''
                    ||
                    $dateFilter !== ''
                ): ?>

                    No payment records match your current search or filters.

                <?php else: ?>

                    Payment records will appear here when customers
                    place orders with your business.

                <?php endif; ?>

            </p>

<?php if (
                $search !== ''
                ||
                $paymentStatus !== ''
                ||
                $dateFilter !== ''
            ): ?>

<a href="payments.php">

                    Clear Filters

                </a>

<?php endif; ?>

</div>

<?php endif; ?>

</section>

<?php

include __DIR__ . '/includes/vendor_footer.php';

?>