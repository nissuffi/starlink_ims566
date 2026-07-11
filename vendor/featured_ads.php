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

$vendorStatement = $pdo->prepare(
    "
    SELECT

        v.vendor_id,
        v.business_name,
        v.business_address,
        v.business_state,
        v.business_description,
        v.business_logo,
        v.verification_status,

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
   FEATURED AD PACKAGES
===================================================== */

/*
 * These package names match the exact database ENUM:
 *
 * Basic
 * Standard
 * Premium
 */

$packages = [

    'Basic' => [

        'duration_days' => 3,

        'price' => 10.00

    ],


    'Standard' => [

        'duration_days' => 7,

        'price' => 20.00

    ],


    'Premium' => [

        'duration_days' => 14,

        'price' => 35.00

    ]

];


/* =====================================================
   AUTOMATICALLY EXPIRE FINISHED ADS
===================================================== */

$expireStatement = $pdo->prepare(
    "
    UPDATE featured_ads

    SET status = 'Expired'

    WHERE vendor_id = ?

    AND status = 'Active'

    AND end_date IS NOT NULL

    AND end_date < CURDATE()
    "
);


$expireStatement->execute([
    $vendorId
]);


/* =====================================================
   HANDLE FORM ACTIONS
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    /* -------------------------------------------------
       CSRF CHECK
    ------------------------------------------------- */

    $submittedToken =
        $_POST['csrf_token']
        ?? '';


    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $submittedToken
        )
    ) {

        $_SESSION['featured_ad_flash'] = [

            'type' =>
                'error',

            'message' =>
                'Invalid request. Please try again.'

        ];


        header(
            'Location: featured_ads.php'
        );

        exit();

    }


    $action =
        $_POST['action']
        ?? '';


    /* =================================================
       CREATE FEATURED AD
    ================================================= */

    if ($action === 'create_ad') {


        $packageType =
            $_POST['package_type']
            ?? '';


        if (
            !isset(
                $packages[$packageType]
            )
        ) {

            $_SESSION['featured_ad_flash'] = [

                'type' =>
                    'error',

                'message' =>
                    'Please select a valid advertising package.'

            ];


            header(
                'Location: featured_ads.php'
            );

            exit();

        }


        $selectedPackage =
            $packages[$packageType];


        $price =
            $selectedPackage['price'];


        $durationDays =
            $selectedPackage['duration_days'];


        /* ---------------------------------------------
           INSERT REQUEST
        --------------------------------------------- */

        $insertStatement = $pdo->prepare(
            "
            INSERT INTO featured_ads (

                vendor_id,

                package_type,

                price,

                duration_days,

                start_date,

                end_date,

                payment_status,

                bill_code,

                status

            )

            VALUES (

                :vendor_id,

                :package_type,

                :price,

                :duration_days,

                NULL,

                NULL,

                'Pending',

                NULL,

                'Pending'

            )
            "
        );


        $insertStatement->execute([

            ':vendor_id' =>
                $vendorId,

            ':package_type' =>
                $packageType,

            ':price' =>
                $price,

            ':duration_days' =>
                $durationDays

        ]);


        $_SESSION['featured_ad_flash'] = [

            'type' =>
                'success',

            'message' =>
                'Featured ad request created successfully.'

        ];


        header(
            'Location: featured_ads.php'
        );

        exit();

    }


    /* =================================================
       ACTIVATE PAID AD
    ================================================= */

    if ($action === 'activate_ad') {


        $adId =
            filter_var(
                $_POST['ad_id']
                ?? null,
                FILTER_VALIDATE_INT
            );


        if (!$adId) {

            $_SESSION['featured_ad_flash'] = [

                'type' =>
                    'error',

                'message' =>
                    'Invalid featured ad.'

            ];


            header(
                'Location: featured_ads.php'
            );

            exit();

        }


        /* ---------------------------------------------
           GET THE VENDOR'S AD
        --------------------------------------------- */

        $adStatement = $pdo->prepare(
            "
            SELECT

                ad_id,
                payment_status,
                status,
                duration_days

            FROM featured_ads

            WHERE ad_id = ?

            AND vendor_id = ?

            LIMIT 1
            "
        );


        $adStatement->execute([

            $adId,

            $vendorId

        ]);


        $ad =
            $adStatement->fetch();


        if (!$ad) {

            $_SESSION['featured_ad_flash'] = [

                'type' =>
                    'error',

                'message' =>
                    'Featured ad could not be found.'

            ];

        }


        elseif (
            $ad['payment_status']
            !== 'Paid'
        ) {

            $_SESSION['featured_ad_flash'] = [

                'type' =>
                    'error',

                'message' =>
                    'The advertisement must be paid before activation.'

            ];

        }


        elseif (
            $ad['status']
            !== 'Pending'
        ) {

            $_SESSION['featured_ad_flash'] = [

                'type' =>
                    'error',

                'message' =>
                    'Only pending advertisements can be activated.'

            ];

        }


        else {


            /* -----------------------------------------
               ACTIVATE AD

               start_date = today

               end_date =
               today + duration_days
            ----------------------------------------- */

            $activateStatement = $pdo->prepare(
                "
                UPDATE featured_ads

                SET

                    status = 'Active',

                    start_date = CURDATE(),

                    end_date = DATE_ADD(
                        CURDATE(),
                        INTERVAL duration_days DAY
                    )

                WHERE ad_id = ?

                AND vendor_id = ?

                AND payment_status = 'Paid'

                AND status = 'Pending'
                "
            );


            $activateStatement->execute([

                $adId,

                $vendorId

            ]);


            $_SESSION['featured_ad_flash'] = [

                'type' =>
                    'success',

                'message' =>
                    'Featured advertisement activated successfully.'

            ];

        }


        header(
            'Location: featured_ads.php'
        );

        exit();

    }

}


/* =====================================================
   FLASH MESSAGE
===================================================== */

$flash =
    $_SESSION['featured_ad_flash']
    ?? null;


unset(
    $_SESSION['featured_ad_flash']
);


/* =====================================================
   GET ALL VENDOR ADS
===================================================== */

$adsStatement = $pdo->prepare(
    "
    SELECT

        ad_id,

        vendor_id,

        package_type,

        price,

        duration_days,

        start_date,

        end_date,

        payment_status,

        bill_code,

        status,

        created_at

    FROM featured_ads

    WHERE vendor_id = ?

    ORDER BY created_at DESC, ad_id DESC
    "
);


$adsStatement->execute([
    $vendorId
]);


$featuredAds =
    $adsStatement->fetchAll();


/* =====================================================
   ANALYTICS
===================================================== */

$analyticsStatement = $pdo->prepare(
    "
    SELECT

        COUNT(*) AS total_ads,


        SUM(

            CASE

                WHEN status = 'Active'

                THEN 1

                ELSE 0

            END

        ) AS active_ads,


        SUM(

            CASE

                WHEN status = 'Pending'

                THEN 1

                ELSE 0

            END

        ) AS pending_ads,


        COALESCE(

            SUM(

                CASE

                    WHEN payment_status = 'Paid'

                    THEN price

                    ELSE 0

                END

            ),

            0

        ) AS total_spending


    FROM featured_ads

    WHERE vendor_id = ?
    "
);


$analyticsStatement->execute([
    $vendorId
]);


$analytics =
    $analyticsStatement->fetch();


$totalAds =
    (int) (
        $analytics['total_ads']
        ?? 0
    );


$activeAds =
    (int) (
        $analytics['active_ads']
        ?? 0
    );


$pendingAds =
    (int) (
        $analytics['pending_ads']
        ?? 0
    );


$totalSpending =
    (float) (
        $analytics['total_spending']
        ?? 0
    );


/* =====================================================
   GET PAID AD RECEIPT
===================================================== */

$receiptAdId =
    filter_input(
        INPUT_GET,
        'receipt',
        FILTER_VALIDATE_INT
    );


$receiptAd =
    null;


if ($receiptAdId) {


    $receiptStatement = $pdo->prepare(
        "
        SELECT

            ad_id,

            package_type,

            price,

            duration_days,

            start_date,

            end_date,

            payment_status,

            bill_code,

            status,

            created_at

        FROM featured_ads

        WHERE ad_id = ?

        AND vendor_id = ?

        AND payment_status = 'Paid'

        LIMIT 1
        "
    );


    $receiptStatement->execute([

        $receiptAdId,

        $vendorId

    ]);


    $receiptAd =
        $receiptStatement->fetch();

}


/* =====================================================
   PAGE SETTINGS
===================================================== */

$pageTitle =
    'Featured Ads';


$pageSubtitle =
    'Promote your business with featured advertising';


$activePage =
    'featured_ads';


include __DIR__ . '/includes/vendor_header.php';

?>


<!-- =====================================================
     FLASH MESSAGE
===================================================== -->

<?php if ($flash): ?>


    <div
        class="
            featured-ads-flash
            featured-ads-flash-<?php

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
     HERO
===================================================== -->

<section class="featured-ads-hero">


    <div>


        <span class="featured-ads-eyebrow">

            <i class="fa-solid fa-bullhorn"></i>

            Business Promotion

        </span>


        <h2>
            Featured Ads
        </h2>


        <p>
            Promote your business and manage your advertising campaigns.
        </p>


    </div>


    <button
        type="button"
        class="featured-ads-create-button"
        id="openCreateAdModal"
    >

        <i class="fa-solid fa-plus"></i>

        Create Featured Ad

    </button>


</section>


<!-- =====================================================
     ANALYTICS
===================================================== -->

<section class="featured-ads-analytics">


    <!-- Total Ads -->

    <article class="featured-ad-stat-card">


        <span class="featured-ad-stat-icon total">

            <i class="fa-solid fa-bullhorn"></i>

        </span>


        <div>

            <small>
                Total Ads
            </small>


            <strong>

                <?php

                echo number_format(
                    $totalAds
                );

                ?>

            </strong>


            <p>
                All advertisement requests
            </p>

        </div>


    </article>


    <!-- Active Ads -->

    <article class="featured-ad-stat-card">


        <span class="featured-ad-stat-icon active">

            <i class="fa-solid fa-bolt"></i>

        </span>


        <div>

            <small>
                Active Ads
            </small>


            <strong>

                <?php

                echo number_format(
                    $activeAds
                );

                ?>

            </strong>


            <p>
                Currently being promoted
            </p>

        </div>


    </article>


    <!-- Pending -->

    <article class="featured-ad-stat-card">


        <span class="featured-ad-stat-icon pending">

            <i class="fa-solid fa-clock"></i>

        </span>


        <div>

            <small>
                Pending Ads
            </small>


            <strong>

                <?php

                echo number_format(
                    $pendingAds
                );

                ?>

            </strong>


            <p>
                Waiting for activation
            </p>

        </div>


    </article>


    <!-- Spending -->

    <article class="featured-ad-stat-card">


        <span class="featured-ad-stat-icon spending">

            <i class="fa-solid fa-wallet"></i>

        </span>


        <div>

            <small>
                Total Ad Spending
            </small>


            <strong>

                RM

                <?php

                echo number_format(
                    $totalSpending,
                    2
                );

                ?>

            </strong>


            <p>
                Paid advertisement fees
            </p>

        </div>


    </article>


</section>


<!-- =====================================================
     AD HISTORY
===================================================== -->

<section class="featured-ads-list-panel">


    <div class="featured-ads-list-heading">


        <div>

            <h2>
                Advertisement History
            </h2>


            <p>

                <?php

                echo number_format(
                    count($featuredAds)
                );

                ?>

                advertisement<?php

                echo
                count($featuredAds) === 1

                    ?

                    ''

                    :

                    's';

                ?>

            </p>

        </div>


    </div>


    <?php if (!empty($featuredAds)): ?>


        <!-- =================================================
             DESKTOP TABLE
        ================================================== -->

        <div class="featured-ads-table-wrapper">


            <table class="featured-ads-table">


                <thead>

                    <tr>

                        <th>Advertisement</th>

                        <th>Package</th>

                        <th>Fee</th>

                        <th>Ad Status</th>

                        <th>Payment</th>

                        <th>Period</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>


                    <?php foreach (
                        $featuredAds
                        as $ad
                    ): ?>


                        <?php

                        $displayAdNumber =

                            'AD-'
                            .
                            str_pad(
                                (string)
                                $ad['ad_id'],
                                6,
                                '0',
                                STR_PAD_LEFT
                            );


                        $statusClass =
                            strtolower(
                                $ad['status']
                            );


                        $paymentClass =
                            strtolower(
                                $ad['payment_status']
                            );


                        $canActivate =

                            $ad['status'] === 'Pending'

                            &&

                            $ad['payment_status'] === 'Paid';

                        ?>


                        <tr>


                            <!-- Ad -->

                            <td>


                                <div class="featured-ad-identity">


                                    <strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $displayAdNumber,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );

                                        ?>

                                    </strong>


                                    <span>

                                        Created

                                        <?php

                                        echo date(
                                            'd M Y',
                                            strtotime(
                                                $ad['created_at']
                                            )
                                        );

                                        ?>

                                    </span>


                                    <?php if (
                                        !empty(
                                            $ad['bill_code']
                                        )
                                    ): ?>


                                        <small>

                                            Bill:

                                            <?php

                                            echo htmlspecialchars(
                                                $ad['bill_code'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );

                                            ?>

                                        </small>


                                    <?php endif; ?>


                                </div>


                            </td>


                            <!-- Package -->

                            <td>


                                <div class="featured-ad-package">


                                    <strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $ad['package_type'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );

                                        ?>

                                    </strong>


                                    <span>

                                        <?php

                                        echo number_format(
                                            (int)
                                            $ad['duration_days']
                                        );

                                        ?>

                                        Days

                                    </span>


                                </div>


                            </td>


                            <!-- Fee -->

                            <td>


                                <strong class="featured-ad-fee">

                                    RM

                                    <?php

                                    echo number_format(
                                        (float)
                                        $ad['price'],
                                        2
                                    );

                                    ?>

                                </strong>


                            </td>


                            <!-- Ad Status -->

                            <td>


                                <span
                                    class="
                                        featured-ad-status-badge
                                        featured-ad-status-<?php

                                        echo htmlspecialchars(
                                            $statusClass,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );

                                        ?>
                                    "
                                >

                                    <span></span>

                                    <?php

                                    echo htmlspecialchars(
                                        $ad['status'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );

                                    ?>

                                </span>


                            </td>


                            <!-- Payment -->

                            <td>


                                <span
                                    class="
                                        featured-ad-payment-badge
                                        featured-ad-payment-<?php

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
                                        $ad['payment_status'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );

                                    ?>

                                </span>


                            </td>


                            <!-- Period -->

                            <td>


                                <div class="featured-ad-period">


                                    <?php if (
                                        !empty(
                                            $ad['start_date']
                                        )
                                        &&
                                        !empty(
                                            $ad['end_date']
                                        )
                                    ): ?>


                                        <strong>

                                            <?php

                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $ad['start_date']
                                                )
                                            );

                                            ?>

                                        </strong>


                                        <span>

                                            to

                                            <?php

                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $ad['end_date']
                                                )
                                            );

                                            ?>

                                        </span>


                                    <?php else: ?>


                                        <span>
                                            Not started
                                        </span>


                                    <?php endif; ?>


                                </div>


                            </td>


                            <!-- Actions -->

                            <td>


                                <div class="featured-ad-actions">


                                    <?php if ($canActivate): ?>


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
                                                value="activate_ad"
                                            >


                                            <input
                                                type="hidden"
                                                name="ad_id"
                                                value="<?php
                                                echo (int)
                                                    $ad['ad_id'];
                                                ?>"
                                            >


                                            <button
                                                type="submit"
                                                class="featured-ad-activate-button"
                                            >

                                                <i class="fa-solid fa-bolt"></i>

                                                Activate

                                            </button>


                                        </form>


                                    <?php endif; ?>


                                    <?php if (
                                        $ad['payment_status']
                                        === 'Paid'
                                    ): ?>


                                        <a
                                            href="featured_ads.php?receipt=<?php
                                            echo (int)
                                                $ad['ad_id'];
                                            ?>#featuredAdReceipt"
                                            class="featured-ad-receipt-button"
                                        >

                                            <i class="fa-solid fa-receipt"></i>

                                            Receipt

                                        </a>


                                    <?php endif; ?>


                                    <?php if (
                                        !$canActivate
                                        &&
                                        $ad['payment_status']
                                        !== 'Paid'
                                    ): ?>

                                        <a href="../buyer/payment.php?ad_id=<?php echo $ad['ad_id']; ?>" class="featured-ad-activate-button" style="background-color: #6366f1; border-color: #6366f1; color: white;">
                                            <i class="fa-solid fa-credit-card mr-1"></i> Pay Now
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

        <div class="featured-ads-mobile-list">


            <?php foreach (
                $featuredAds
                as $ad
            ): ?>


                <?php

                $displayAdNumber =

                    'AD-'
                    .
                    str_pad(
                        (string)
                        $ad['ad_id'],
                        6,
                        '0',
                        STR_PAD_LEFT
                    );


                $statusClass =
                    strtolower(
                        $ad['status']
                    );


                $paymentClass =
                    strtolower(
                        $ad['payment_status']
                    );


                $canActivate =

                    $ad['status'] === 'Pending'

                    &&

                    $ad['payment_status'] === 'Paid';

                ?>


                <article class="featured-ad-mobile-card">


                    <div class="featured-ad-mobile-header">


                        <div>

                            <strong>

                                <?php

                                echo htmlspecialchars(
                                    $displayAdNumber,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                            </strong>


                            <span>

                                Created

                                <?php

                                echo date(
                                    'd M Y',
                                    strtotime(
                                        $ad['created_at']
                                    )
                                );

                                ?>

                            </span>

                        </div>


                        <span
                            class="
                                featured-ad-status-badge
                                featured-ad-status-<?php

                                echo htmlspecialchars(
                                    $statusClass,
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>
                            "
                        >

                            <span></span>

                            <?php

                            echo htmlspecialchars(
                                $ad['status'],
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            ?>

                        </span>


                    </div>


                    <div class="featured-ad-mobile-package">


                        <span class="featured-ad-mobile-package-icon">

                            <i class="fa-solid fa-bullhorn"></i>

                        </span>


                        <div>

                            <strong>

                                <?php

                                echo htmlspecialchars(
                                    $ad['package_type'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                                Package

                            </strong>


                            <span>

                                <?php

                                echo number_format(
                                    (int)
                                    $ad['duration_days']
                                );

                                ?>

                                Days

                            </span>

                        </div>


                    </div>


                    <div class="featured-ad-mobile-summary">


                        <div>

                            <small>
                                Fee
                            </small>


                            <strong>

                                RM

                                <?php

                                echo number_format(
                                    (float)
                                    $ad['price'],
                                    2
                                );

                                ?>

                            </strong>

                        </div>


                        <div>

                            <small>
                                Payment
                            </small>


                            <span
                                class="
                                    featured-ad-payment-badge
                                    featured-ad-payment-<?php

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
                                    $ad['payment_status'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );

                                ?>

                            </span>

                        </div>


                    </div>


                    <div class="featured-ad-mobile-period">


                        <i class="fa-regular fa-calendar"></i>


                        <?php if (
                            !empty(
                                $ad['start_date']
                            )
                            &&
                            !empty(
                                $ad['end_date']
                            )
                        ): ?>


                            <span>

                                <?php

                                echo date(
                                    'd M Y',
                                    strtotime(
                                        $ad['start_date']
                                    )
                                );

                                ?>

                                →

                                <?php

                                echo date(
                                    'd M Y',
                                    strtotime(
                                        $ad['end_date']
                                    )
                                );

                                ?>

                            </span>


                        <?php else: ?>


                            <span>
                                Advertisement has not started
                            </span>


                        <?php endif; ?>


                    </div>


                    <div class="featured-ad-mobile-actions">


                        <?php if ($canActivate): ?>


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
                                    value="activate_ad"
                                >


                                <input
                                    type="hidden"
                                    name="ad_id"
                                    value="<?php
                                    echo (int)
                                        $ad['ad_id'];
                                    ?>"
                                >


                                <button
                                    type="submit"
                                    class="activate"
                                >

                                    <i class="fa-solid fa-bolt"></i>

                                    Activate Ad

                                </button>


                            </form>


                        <?php endif; ?>

                        <?php if (!$canActivate && $ad['payment_status'] !== 'Paid'): ?>
                            <a href="../buyer/payment.php?ad_id=<?php echo $ad['ad_id']; ?>" class="activate" style="background-color: #6366f1; border-color: #6366f1; color: white; display: inline-flex; align-items: center; justify-content: center; width: 100%;">
                                <i class="fa-solid fa-credit-card mr-1"></i> Pay Now
                            </a>
                        <?php endif; ?>

                        <?php if (
                            $ad['payment_status']
                            === 'Paid'
                        ): ?>


                            <a
                                href="featured_ads.php?receipt=<?php
                                echo (int)
                                    $ad['ad_id'];
                                ?>#featuredAdReceipt"
                                class="receipt"
                            >

                                <i class="fa-solid fa-receipt"></i>

                                Ad Receipt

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

        <div class="featured-ads-empty">


            <span>

                <i class="fa-solid fa-bullhorn"></i>

            </span>


            <h3>
                No featured advertisements yet
            </h3>


            <p>
                Create your first advertising request to start
                promoting your business.
            </p>


            <button
                type="button"
                id="openEmptyCreateAdModal"
            >

                <i class="fa-solid fa-plus"></i>

                Create Featured Ad

            </button>


        </div>


    <?php endif; ?>


</section>


<!-- =====================================================
     PAID AD RECEIPT
===================================================== -->

<?php if ($receiptAd): ?>


    <?php

    $receiptAdNumber =

        'AD-'
        .
        str_pad(
            (string)
            $receiptAd['ad_id'],
            6,
            '0',
            STR_PAD_LEFT
        );


    $receiptNumber =

        'ADR-'
        .
        str_pad(
            (string)
            $receiptAd['ad_id'],
            6,
            '0',
            STR_PAD_LEFT
        );

    ?>


    <section
        class="featured-ad-receipt-section"
        id="featuredAdReceipt"
    >


        <!-- Receipt Actions -->

        <div class="featured-ad-receipt-actions no-featured-ad-print">


            <div>

                <h2>
                    Featured Ad Receipt
                </h2>


                <p>
                    Print this receipt or save it as a PDF.
                </p>

            </div>


            <div>


                <button
                    type="button"
                    onclick="printFeaturedAdReceipt()"
                    class="featured-ad-print-button"
                >

                    <i class="fa-solid fa-print"></i>

                    Print Receipt

                </button>


                <button
                    type="button"
                    onclick="saveFeaturedAdReceiptAsPdf()"
                    class="featured-ad-pdf-button"
                >

                    <i class="fa-solid fa-file-pdf"></i>

                    Save as PDF

                </button>


            </div>


        </div>


        <p class="featured-ad-pdf-note no-featured-ad-print">

            <i class="fa-solid fa-circle-info"></i>

            Choose
            <strong>Save as PDF</strong>
            as the destination in your browser's print window.

        </p>


        <!-- Receipt Paper -->

        <article class="featured-ad-receipt-paper">


            <header class="featured-ad-receipt-header">


                <div class="featured-ad-receipt-brand">


                    <span>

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


                <div class="featured-ad-receipt-title">

                    <span>
                        FEATURED AD PAYMENT RECEIPT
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


            <div class="featured-ad-receipt-meta">


                <div>

                    <small>
                        Advertisement
                    </small>


                    <strong>

                        <?php

                        echo htmlspecialchars(
                            $receiptAdNumber,
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        ?>

                    </strong>

                </div>


                <div>

                    <small>
                        Request Date
                    </small>


                    <strong>

                        <?php

                        echo date(
                            'd M Y',
                            strtotime(
                                $receiptAd['created_at']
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


            <!-- Package Details -->

            <div class="featured-ad-receipt-details">


                <span class="featured-ad-receipt-label">
                    ADVERTISEMENT DETAILS
                </span>


                <div>

                    <span>
                        Package
                    </span>


                    <strong>

                        <?php

                        echo htmlspecialchars(
                            $receiptAd['package_type'],
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        ?>

                    </strong>

                </div>


                <div>

                    <span>
                        Duration
                    </span>


                    <strong>

                        <?php

                        echo number_format(
                            (int)
                            $receiptAd['duration_days']
                        );

                        ?>

                        Days

                    </strong>

                </div>


                <div>

                    <span>
                        Ad Status
                    </span>


                    <strong>

                        <?php

                        echo htmlspecialchars(
                            $receiptAd['status'],
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        ?>

                    </strong>

                </div>


                <div>

                    <span>
                        Start Date
                    </span>


                    <strong>

                        <?php

                        echo
                        !empty(
                            $receiptAd['start_date']
                        )

                            ?

                            date(
                                'd M Y',
                                strtotime(
                                    $receiptAd['start_date']
                                )
                            )

                            :

                            'Not started';

                        ?>

                    </strong>

                </div>


                <div>

                    <span>
                        End Date
                    </span>


                    <strong>

                        <?php

                        echo
                        !empty(
                            $receiptAd['end_date']
                        )

                            ?

                            date(
                                'd M Y',
                                strtotime(
                                    $receiptAd['end_date']
                                )
                            )

                            :

                            'Not started';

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
                            $receiptAd['bill_code']
                            ?? 'Not recorded',
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        ?>

                    </strong>

                </div>


            </div>


            <!-- Total -->

            <div class="featured-ad-receipt-total">

                <span>
                    TOTAL PAID
                </span>


                <strong>

                    RM

                    <?php

                    echo number_format(
                        (float)
                        $receiptAd['price'],
                        2
                    );

                    ?>

                </strong>

            </div>


            <footer class="featured-ad-receipt-footer">


                <span>

                    <i class="fa-solid fa-circle-check"></i>

                </span>


                <div>

                    <strong>
                        Featured advertisement payment completed
                    </strong>


                    <p>
                        Thank you for promoting your business with Starlink.
                    </p>

                </div>


            </footer>


        </article>


    </section>


<?php endif; ?>


<!-- =====================================================
     CREATE FEATURED AD MODAL
===================================================== -->

<div
    class="featured-ad-modal-overlay"
    id="createAdModal"
>


    <div
        class="featured-ad-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="createAdModalTitle"
    >


        <div class="featured-ad-modal-header">


            <div>

                <span>

                    <i class="fa-solid fa-bullhorn"></i>

                </span>


                <div>

                    <h2 id="createAdModalTitle">
                        Create Featured Ad
                    </h2>


                    <p>
                        Choose an advertising package for your business.
                    </p>

                </div>

            </div>


            <button
                type="button"
                id="closeCreateAdModal"
                aria-label="Close modal"
            >

                <i class="fa-solid fa-xmark"></i>

            </button>


        </div>


        <form
            method="POST"
            class="featured-ad-create-form"
        >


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
                value="create_ad"
            >


            <div class="featured-ad-package-selector">


                <!-- Basic -->

                <label class="featured-ad-package-option">


                    <input
                        type="radio"
                        name="package_type"
                        value="Basic"
                    >


                    <span class="featured-ad-package-check">

                        <i class="fa-solid fa-check"></i>

                    </span>


                    <span class="featured-ad-package-icon basic">

                        <i class="fa-solid fa-bullhorn"></i>

                    </span>


                    <strong>
                        Basic
                    </strong>


                    <small>
                        3 Days
                    </small>


                    <b>
                        RM 10.00
                    </b>


                </label>


                <!-- Standard -->

                <label class="featured-ad-package-option selected">


                    <input
                        type="radio"
                        name="package_type"
                        value="Standard"
                        checked
                    >


                    <span class="featured-ad-package-check">

                        <i class="fa-solid fa-check"></i>

                    </span>


                    <span class="featured-ad-package-icon standard">

                        <i class="fa-solid fa-star"></i>

                    </span>


                    <strong>
                        Standard
                    </strong>


                    <small>
                        7 Days
                    </small>


                    <b>
                        RM 20.00
                    </b>


                    <em>
                        Recommended
                    </em>


                </label>


                <!-- Premium -->

                <label class="featured-ad-package-option">


                    <input
                        type="radio"
                        name="package_type"
                        value="Premium"
                    >


                    <span class="featured-ad-package-check">

                        <i class="fa-solid fa-check"></i>

                    </span>


                    <span class="featured-ad-package-icon premium">

                        <i class="fa-solid fa-crown"></i>

                    </span>


                    <strong>
                        Premium
                    </strong>


                    <small>
                        14 Days
                    </small>


                    <b>
                        RM 35.00
                    </b>


                </label>


            </div>


            <div class="featured-ad-create-notice">


                <i class="fa-solid fa-circle-info"></i>


                <p>
                    The advertisement will be created with
                    <strong>Pending</strong>
                    payment and ad status. A paid pending advertisement
                    can be manually activated from this page.
                </p>


            </div>


            <div class="featured-ad-modal-actions">


                <button
                    type="button"
                    class="featured-ad-modal-cancel"
                    id="cancelCreateAdModal"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    class="featured-ad-modal-submit"
                >

                    <i class="fa-solid fa-paper-plane"></i>

                    Create Ad Request

                </button>


            </div>


        </form>


    </div>


</div>


<script>

/* =====================================================
   CREATE AD MODAL
===================================================== */

const createAdModal =
    document.getElementById(
        'createAdModal'
    );


const openCreateAdModal =
    document.getElementById(
        'openCreateAdModal'
    );


const openEmptyCreateAdModal =
    document.getElementById(
        'openEmptyCreateAdModal'
    );


const closeCreateAdModal =
    document.getElementById(
        'closeCreateAdModal'
    );


const cancelCreateAdModal =
    document.getElementById(
        'cancelCreateAdModal'
    );


function showCreateAdModal()
{

    createAdModal.classList.add(
        'show'
    );


    document.body.classList.add(
        'featured-ad-modal-open'
    );

}


function hideCreateAdModal()
{

    createAdModal.classList.remove(
        'show'
    );


    document.body.classList.remove(
        'featured-ad-modal-open'
    );

}


if (openCreateAdModal) {

    openCreateAdModal.addEventListener(
        'click',
        showCreateAdModal
    );

}


if (openEmptyCreateAdModal) {

    openEmptyCreateAdModal.addEventListener(
        'click',
        showCreateAdModal
    );

}


closeCreateAdModal.addEventListener(
    'click',
    hideCreateAdModal
);


cancelCreateAdModal.addEventListener(
    'click',
    hideCreateAdModal
);


createAdModal.addEventListener(
    'click',
    function (event) {

        if (
            event.target
            === createAdModal
        ) {

            hideCreateAdModal();

        }

    }
);


document.addEventListener(
    'keydown',
    function (event) {

        if (
            event.key === 'Escape'
            &&
            createAdModal.classList.contains(
                'show'
            )
        ) {

            hideCreateAdModal();

        }

    }
);


/* =====================================================
   PACKAGE SELECTION
===================================================== */

const packageOptions =
    document.querySelectorAll(
        '.featured-ad-package-option'
    );


const packageInputs =
    document.querySelectorAll(
        'input[name="package_type"]'
    );


function updateSelectedPackage()
{

    packageOptions.forEach(
        function (option) {

            option.classList.remove(
                'selected'
            );

        }
    );


    const selectedInput =
        document.querySelector(
            'input[name="package_type"]:checked'
        );


    if (selectedInput) {

        selectedInput
            .closest(
                '.featured-ad-package-option'
            )
            .classList
            .add(
                'selected'
            );

    }

}


packageInputs.forEach(
    function (input) {

        input.addEventListener(
            'change',
            updateSelectedPackage
        );

    }
);


updateSelectedPackage();


/* =====================================================
   FEATURED AD RECEIPT PRINT / PDF
===================================================== */

const originalFeaturedAdPageTitle =
    document.title;


function prepareFeaturedAdReceiptPrint()
{

    document.title =
        <?php

        echo json_encode(

            $receiptAd

                ?

                'Featured-Ad-Receipt-AD-'
                .
                str_pad(
                    (string)
                    $receiptAd['ad_id'],
                    6,
                    '0',
                    STR_PAD_LEFT
                )

                :

                'Featured-Ad-Receipt'

        );

        ?>;


    document.body.classList.add(
        'featured-ad-print-mode'
    );

}


function finishFeaturedAdReceiptPrint()
{

    document.title =
        originalFeaturedAdPageTitle;


    document.body.classList.remove(
        'featured-ad-print-mode'
    );

}


function printFeaturedAdReceipt()
{

    prepareFeaturedAdReceiptPrint();

    window.print();

}


function saveFeaturedAdReceiptAsPdf()
{

    prepareFeaturedAdReceiptPrint();

    window.print();

}


window.addEventListener(
    'afterprint',
    finishFeaturedAdReceiptPrint
);

</script>


<?php

include __DIR__ . '/includes/vendor_footer.php';

?>