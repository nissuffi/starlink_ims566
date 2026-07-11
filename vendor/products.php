<?php

session_start();

require_once __DIR__ . '/../config/config.php';

require_once __DIR__ . '/includes/profile_helpers.php';

/* =====================================================
   SECURITY
===================================================== */

requireVendorLogin();

/* =====================================================
   CSRF TOKEN
===================================================== */

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));

}

/* =====================================================
   GET LOGGED-IN VENDOR
===================================================== */

$user = getVendorUser(
    $pdo,
    (int) $_SESSION['user_id']
);

if (!$user) {

    session_destroy();

    header('Location: ../login.php');

    exit();

}

ensureVendorProfile(
    $pdo,
    $user
);

$vendorProfile = getVendorProfile(
    $pdo,
    (int) $_SESSION['user_id']
);

$vendorId =
    (int) (
        $vendorProfile['vendor_id']
        ?? 0
    );

if ($vendorId <= 0) {

    die(
        'Vendor profile could not be found.'
    );

}

/* =====================================================
   SMALL HELPERS
===================================================== */

function productImageUrl(?string $path): string
{
    if (empty($path)) {
        return '';
    }

    return '../' . ltrim($path, '/');
}

function effectiveProductStatus(
    array $product
): string {

    $storedStatus =
        strtolower(
            $product['status']
            ?? 'unavailable'
        );

if ($storedStatus === 'archived') {
        return 'archived';
    }

$trackStock =
        (int) (
            $product['track_stock']
            ?? 0
        );

$stockQuantity =
        (int) (
            $product['stock_quantity']
            ?? 0
        );

if (
        $trackStock === 1 &&
        $stockQuantity <= 0
    ) {
        return 'out_of_stock';
    }

return $storedStatus;
}

function productStatusLabel(
    string $status
): string {

    return match ($status) {

        'available' =>
            'Available',

        'unavailable' =>
            'Unavailable',

        'out_of_stock' =>
            'Out of Stock',

        'archived' =>
            'Archived',

        default =>
            ucfirst(
                str_replace('_', ' ', $status)
            )

    };
}

function inventoryLabel(
    array $product
): string {

    $trackStock =
        (int) (
            $product['track_stock']
            ?? 0
        );

if ($trackStock === 0) {
        return 'Not Tracked';
    }

$quantity =
        (int) (
            $product['stock_quantity']
            ?? 0
        );

if ($quantity <= 0) {
        return 'Out of Stock';
    }

if ($quantity < 10) {
        return $quantity . ' left';
    }

return $quantity . ' in stock';
}

function inventoryClass(
    array $product
): string {

    $trackStock =
        (int) (
            $product['track_stock']
            ?? 0
        );

if ($trackStock === 0) {
        return 'not-tracked';
    }

$quantity =
        (int) (
            $product['stock_quantity']
            ?? 0
        );

if ($quantity <= 0) {
        return 'out-stock';
    }

if ($quantity < 10) {
        return 'low-stock';
    }

return 'in-stock';
}

function priceLabel(
    array $product
): string {

    $price =
        number_format(
            (float) (
                $product['price']
                ?? 0
            ),
            2
        );

$priceType =
        $product['price_type']
        ?? 'fixed';

if ($priceType === 'from') {

        return 'From RM ' . $price;

    }

return 'RM ' . $price;
}

function setProductFlash(
    string $type,
    string $message
): void {

    $_SESSION['product_flash'] = [

        'type' => $type,

        'message' => $message

    ];

}

/* =====================================================
   HANDLE PRODUCT ACTIONS
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

/* CSRF */

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        setProductFlash(
            'error',
            'Invalid request. Please try again.'
        );

header('Location: products.php');

        exit();

    }

$action =
        $_POST['action']
        ?? '';

$productId =
        filter_var(
            $_POST['product_id'] ?? null,
            FILTER_VALIDATE_INT
        );

if (!$productId) {

        setProductFlash(
            'error',
            'Invalid product selected.'
        );

header('Location: products.php');

        exit();

    }

/* Get vendor-owned product */

    $stmt = $pdo->prepare(
        "
        SELECT *

        FROM products

        WHERE product_id = ?

        AND vendor_id = ?

        LIMIT 1
        "
    );

$stmt->execute([
        $productId,
        $vendorId
    ]);

$ownedProduct =
        $stmt->fetch();

if (!$ownedProduct) {

        setProductFlash(
            'error',
            'Product not found.'
        );

header('Location: products.php');

        exit();

    }

/* -----------------------------------------
       ARCHIVE
    ------------------------------------------ */

    if ($action === 'archive') {

        $stmt = $pdo->prepare(
            "
            UPDATE products

            SET status = 'archived'

            WHERE product_id = ?

            AND vendor_id = ?
            "
        );

$stmt->execute([
            $productId,
            $vendorId
        ]);

setProductFlash(
            'success',
            'Item archived successfully.'
        );

    }

/* -----------------------------------------
       RESTORE
    ------------------------------------------ */

    elseif ($action === 'restore') {

        $stmt = $pdo->prepare(
            "
            UPDATE products

            SET status = 'available'

            WHERE product_id = ?

            AND vendor_id = ?
            "
        );

$stmt->execute([
            $productId,
            $vendorId
        ]);

setProductFlash(
            'success',
            'Item restored successfully.'
        );

    }

/* -----------------------------------------
       CHANGE AVAILABILITY
    ------------------------------------------ */

    elseif ($action === 'toggle_status') {

        $currentStatus =
            strtolower(
                $ownedProduct['status']
                ?? 'unavailable'
            );

if ($currentStatus === 'archived') {

            setProductFlash(
                'error',
                'Restore the item before changing availability.'
            );

        }

        elseif ($currentStatus === 'available') {

            $stmt = $pdo->prepare(
                "
                UPDATE products

                SET status = 'unavailable'

                WHERE product_id = ?

                AND vendor_id = ?
                "
            );

$stmt->execute([
                $productId,
                $vendorId
            ]);

setProductFlash(
                'success',
                'Item marked as unavailable.'
            );

        }

        else {

            $trackStock =
                (int) (
                    $ownedProduct['track_stock']
                    ?? 0
                );

$stock =
                (int) (
                    $ownedProduct['stock_quantity']
                    ?? 0
                );

if (
                $trackStock === 1 &&
                $stock <= 0
            ) {

                setProductFlash(
                    'error',
                    'Add stock before marking this item as available.'
                );

            }

            else {

                $stmt = $pdo->prepare(
                    "
                    UPDATE products

                    SET status = 'available'

                    WHERE product_id = ?

                    AND vendor_id = ?
                    "
                );

$stmt->execute([
                    $productId,
                    $vendorId
                ]);

setProductFlash(
                    'success',
                    'Item marked as available.'
                );

            }

        }

    }

/* -----------------------------------------
       DUPLICATE
    ------------------------------------------ */

    elseif ($action === 'duplicate') {

$duplicatedName =
            mb_substr(
                (
                    $ownedProduct['product_name']
                    ?? 'Item'
                )
                .
                ' Copy',
                0,
                150
            );

$trackStock =
            (int) (
                $ownedProduct['track_stock']
                ?? 0
            );

$duplicateStock =

            $trackStock === 1

            ?

            0

            :

            null;

$stmt = $pdo->prepare(
            "
            INSERT INTO products (

                vendor_id,

                category_id,

                product_name,

                description,

                item_type,

                price,

                price_type,

                track_stock,

                stock_quantity,

                status,

                product_image

            )

            VALUES (

                :vendor_id,

                :category_id,

                :product_name,

                :description,

                :item_type,

                :price,

                :price_type,

                :track_stock,

                :stock_quantity,

                'unavailable',

                :product_image

            )
            "
        );

$stmt->execute([

            ':vendor_id' =>
                $vendorId,

            ':category_id' =>
                $ownedProduct['category_id']
                ?? null,

            ':product_name' =>
                $duplicatedName,

            ':description' =>
                $ownedProduct['description']
                ?? null,

            ':item_type' =>
                $ownedProduct['item_type']
                ?? 'product',

            ':price' =>
                $ownedProduct['price']
                ?? 0,

            ':price_type' =>
                $ownedProduct['price_type']
                ?? 'fixed',

            ':track_stock' =>
                $trackStock,

            ':stock_quantity' =>
                $duplicateStock,

            ':product_image' =>
                $ownedProduct['product_image']
                ?? null

        ]);

setProductFlash(
            'success',
            'Item duplicated. The new copy is unavailable until you edit it.'
        );

    }

header('Location: products.php');

    exit();

}

/* =====================================================
   FLASH MESSAGE
===================================================== */

$flash =
    $_SESSION['product_flash']
    ?? null;

unset(
    $_SESSION['product_flash']
);

/* =====================================================
   CHECK SALES DATA
===================================================== */

$hasSalesData =

    tableExists(
        $pdo,
        'order_details'
    )

    &&

    columnExists(
        $pdo,
        'order_details',
        'product_id'
    )

    &&

    columnExists(
        $pdo,
        'order_details',
        'quantity'
    );

$hasSubtotal =

    $hasSalesData

    &&

    columnExists(
        $pdo,
        'order_details',
        'subtotal'
    );

if ($hasSalesData) {

$revenueExpression =

        $hasSubtotal

        ?

        'SUM(COALESCE(subtotal, 0))'

        :

        '0';

$salesJoin = "
        LEFT JOIN (

            SELECT

                product_id,

                SUM(
                    COALESCE(quantity, 0)
                ) AS total_sold,

                $revenueExpression
                    AS total_revenue

            FROM order_details

            GROUP BY product_id

        ) sales

        ON sales.product_id =
            p.product_id
    ";

}

else {

    $salesJoin = '';

}

/* =====================================================
   CATEGORIES
===================================================== */

$categories = [];

if (tableExists($pdo, 'categories')) {

    $stmt = $pdo->query(
        "
        SELECT
            category_id,
            category_name

        FROM categories

        WHERE status = 'active'

        ORDER BY category_name ASC
        "
    );

$categories =
        $stmt->fetchAll();

}

/* =====================================================
   FILTER VALUES
===================================================== */

$search =
    trim(
        $_GET['search']
        ?? ''
    );

$categoryFilter =
    $_GET['category']
    ?? '';

$statusFilter =
    $_GET['status']
    ?? 'all';

$stockFilter =
    $_GET['stock']
    ?? 'all';

$sort =
    $_GET['sort']
    ?? 'newest';

/* =====================================================
   BUILD QUERY
===================================================== */

$where = [

    'p.vendor_id = :vendor_id'

];

$params = [

    ':vendor_id' =>
        $vendorId

];

/* Archived products hidden by default */

if ($statusFilter === 'archived') {

    $where[] =
        "p.status = 'archived'";

}

else {

    $where[] =
        "p.status <> 'archived'";

}

/* Search */

if ($search !== '') {

    $where[] = "
        (
            p.product_name
                LIKE :search

            OR

            p.description
                LIKE :search

            OR

            c.category_name
                LIKE :search
        )
    ";

$params[':search'] =
        '%' . $search . '%';

}

/* Category */

if (
    $categoryFilter !== '' &&
    ctype_digit(
        (string) $categoryFilter
    )
) {

    $where[] =
        'p.category_id = :category_id';

$params[':category_id'] =
        (int) $categoryFilter;

}

/* Status */

if ($statusFilter === 'available') {

    $where[] = "
        p.status = 'available'

        AND NOT (

            p.track_stock = 1

            AND

            COALESCE(
                p.stock_quantity,
                0
            ) <= 0

        )
    ";

}

elseif ($statusFilter === 'unavailable') {

    $where[] =
        "p.status = 'unavailable'";

}

elseif ($statusFilter === 'out_of_stock') {

    $where[] = "
        p.track_stock = 1

        AND

        COALESCE(
            p.stock_quantity,
            0
        ) <= 0
    ";

}

/* Stock */

if ($stockFilter === 'in_stock') {

    $where[] = "
        p.track_stock = 1

        AND

        COALESCE(
            p.stock_quantity,
            0
        ) >= 10
    ";

}

elseif ($stockFilter === 'low_stock') {

    $where[] = "
        p.track_stock = 1

        AND

        COALESCE(
            p.stock_quantity,
            0
        ) BETWEEN 1 AND 9
    ";

}

elseif ($stockFilter === 'out_of_stock') {

    $where[] = "
        p.track_stock = 1

        AND

        COALESCE(
            p.stock_quantity,
            0
        ) <= 0
    ";

}

elseif ($stockFilter === 'not_tracked') {

    $where[] =
        'p.track_stock = 0';

}

/* Sort */

$allowedSorts = [

    'newest' =>
        'p.created_at DESC, p.product_id DESC',

    'name_asc' =>
        'p.product_name ASC',

    'price_low' =>
        'p.price ASC',

    'price_high' =>
        'p.price DESC',

    'best_selling' =>
        'total_sold DESC, p.product_name ASC',

    'low_stock' => "
        CASE

            WHEN p.track_stock = 1

            THEN COALESCE(
                p.stock_quantity,
                0
            )

            ELSE 999999999

        END ASC
    "

];

$orderBy =

    $allowedSorts[$sort]

    ??

    $allowedSorts['newest'];

/* =====================================================
   GET PRODUCTS
===================================================== */

$totalSoldSelect =

    $hasSalesData

    ?

    'COALESCE(sales.total_sold, 0)'

    :

    '0';

$totalRevenueSelect =

    $hasSalesData

    ?

    'COALESCE(sales.total_revenue, 0)'

    :

    '0';

$sql = "
    SELECT

        p.*,

        c.category_name,

        $totalSoldSelect
            AS total_sold,

        $totalRevenueSelect
            AS total_revenue

    FROM products p

    LEFT JOIN categories c
        ON p.category_id =
            c.category_id

    $salesJoin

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

$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$products =
    $stmt->fetchAll();

/* =====================================================
   PRODUCT ANALYTICS
===================================================== */

$stmt = $pdo->prepare(
    "
    SELECT

        SUM(
            CASE

                WHEN status <> 'archived'

                THEN 1

                ELSE 0

            END
        ) AS total_items,

SUM(
            CASE

                WHEN
                    status = 'available'

                    AND

                    NOT (

                        track_stock = 1

                        AND

                        COALESCE(
                            stock_quantity,
                            0
                        ) <= 0

                    )

                THEN 1

                ELSE 0

            END
        ) AS available_items,

SUM(
            CASE

                WHEN
                    status <> 'archived'

                    AND

                    track_stock = 1

                    AND

                    COALESCE(
                        stock_quantity,
                        0
                    ) BETWEEN 1 AND 9

                THEN 1

                ELSE 0

            END
        ) AS low_stock_items,

SUM(
            CASE

                WHEN
                    status <> 'archived'

                    AND

                    track_stock = 1

                    AND

                    COALESCE(
                        stock_quantity,
                        0
                    ) <= 0

                THEN 1

                ELSE 0

            END
        ) AS out_of_stock_items

FROM products

    WHERE vendor_id = ?
    "
);

$stmt->execute([
    $vendorId
]);

$analytics =
    $stmt->fetch()
    ?: [];

$totalItems =
    (int) (
        $analytics['total_items']
        ?? 0
    );

$availableItems =
    (int) (
        $analytics['available_items']
        ?? 0
    );

$lowStockItems =
    (int) (
        $analytics['low_stock_items']
        ?? 0
    );

$outOfStockItems =
    (int) (
        $analytics['out_of_stock_items']
        ?? 0
    );

/* =====================================================
   BEST SELLING PRODUCT
===================================================== */

$bestSeller = null;

if ($hasSalesData) {

    $stmt = $pdo->prepare(
        "
        SELECT

            p.product_id,

            p.product_name,

            p.item_type,

            p.product_image,

            COALESCE(
                sales.total_sold,
                0
            ) AS total_sold,

            COALESCE(
                sales.total_revenue,
                0
            ) AS total_revenue

        FROM products p

LEFT JOIN (

            SELECT

                product_id,

                SUM(
                    COALESCE(quantity, 0)
                ) AS total_sold,

                $revenueExpression
                    AS total_revenue

            FROM order_details

            GROUP BY product_id

        ) sales

        ON sales.product_id =
            p.product_id

WHERE p.vendor_id = ?

        AND p.status <> 'archived'

ORDER BY

            total_sold DESC,

            p.product_name ASC

LIMIT 1
        "
    );

$stmt->execute([
        $vendorId
    ]);

$bestSeller =
        $stmt->fetch();

}

/* =====================================================
   PAGE SETTINGS
===================================================== */

$pageTitle =
    'Products';

$activePage =
    'products';

include 'includes/vendor_header.php';

?>

<!-- =====================================================
     FLASH MESSAGE
===================================================== -->

<?php if ($flash): ?>

    <div
        class="
            product-flash
            product-flash-<?php
            echo e($flash['type']);
            ?>
        "
    >

        <i
            class="<?php

            echo $flash['type'] === 'success'

                ?

                'fa-solid fa-circle-check'

                :

                'fa-solid fa-circle-exclamation';

            ?>"
        ></i>

<span>
            <?php
            echo e(
                $flash['message']
            );
            ?>
        </span>

    </div>

<?php endif; ?>

<!-- =====================================================
     PAGE HERO
===================================================== -->

<section class="products-page-hero">

<div>

        <span class="products-eyebrow">

            <i class="fa-solid fa-box-open"></i>

            Product & Service Management

        </span>

<h2>
            Manage Your Offerings
        </h2>

<p>
            Manage products, services, inventory,
            availability and sales performance.
        </p>

    </div>

<a
        href="add_product.php"
        class="products-add-button"
    >

        <i class="fa-solid fa-plus"></i>

        Add New Item

    </a>

</section>

<!-- =====================================================
     ANALYTICS
===================================================== -->

<section class="products-analytics-grid">

<div class="product-analytic-card">

        <span class="product-analytic-icon total">

            <i class="fa-solid fa-boxes-stacked"></i>

        </span>

<div>

            <small>
                Total Items
            </small>

            <strong>
                <?php
                echo number_format(
                    $totalItems
                );
                ?>
            </strong>

            <p>
                Products and services
            </p>

        </div>

    </div>

<div class="product-analytic-card">

        <span class="product-analytic-icon available">

            <i class="fa-solid fa-circle-check"></i>

        </span>

<div>

            <small>
                Available
            </small>

            <strong>
                <?php
                echo number_format(
                    $availableItems
                );
                ?>
            </strong>

            <p>
                Visible to customers
            </p>

        </div>

    </div>

<div class="product-analytic-card">

        <span class="product-analytic-icon low">

            <i class="fa-solid fa-triangle-exclamation"></i>

        </span>

<div>

            <small>
                Low Stock
            </small>

            <strong>
                <?php
                echo number_format(
                    $lowStockItems
                );
                ?>
            </strong>

            <p>
                Less than 10 remaining
            </p>

        </div>

    </div>

<div class="product-analytic-card">

        <span class="product-analytic-icon empty">

            <i class="fa-solid fa-box"></i>

        </span>

<div>

            <small>
                Out of Stock
            </small>

            <strong>
                <?php
                echo number_format(
                    $outOfStockItems
                );
                ?>
            </strong>

            <p>
                Stock-tracked items only
            </p>

        </div>

    </div>

</section>

<!-- =====================================================
     BEST SELLER
===================================================== -->

<?php if (
    $bestSeller &&
    (int) $bestSeller['total_sold'] > 0
): ?>

    <section class="best-seller-card">

<div class="best-seller-trophy">

            <i class="fa-solid fa-trophy"></i>

        </div>

<div class="best-seller-main">

            <span>
                Best Selling Item
            </span>

<h3>
                <?php
                echo e(
                    $bestSeller['product_name']
                );
                ?>
            </h3>

<p>

                <?php
                echo number_format(
                    $bestSeller['total_sold']
                );
                ?>

<?php

                echo (
                    $bestSeller['item_type']
                    ?? 'product'
                ) === 'service'

                    ?

                    ' bookings'

                    :

                    ' sold';

                ?>

<?php if ($hasSubtotal): ?>

                    <span>•</span>

                    RM

                    <?php
                    echo number_format(
                        $bestSeller['total_revenue'],
                        2
                    );
                    ?>

                    revenue

                <?php endif; ?>

            </p>

        </div>

<button
            type="button"
            class="best-seller-view"
            onclick="
                openProductModalById(
                    <?php
                    echo (int)
                        $bestSeller['product_id'];
                    ?>
                )
            "
        >

            View Item

            <i class="fa-solid fa-arrow-right"></i>

        </button>

    </section>

<?php endif; ?>

<!-- =====================================================
     FILTERS
===================================================== -->

<section class="products-filter-panel">

<form
        method="GET"
        class="products-filter-form"
    >

<div class="product-search-field">

            <i class="fa-solid fa-magnifying-glass"></i>

<input
                type="search"
                name="search"
                value="<?php echo e($search); ?>"
                placeholder="Search products, services, categories..."
            >

        </div>

<select name="category">

            <option value="">
                All Categories
            </option>

<?php foreach ($categories as $category): ?>

                <option
                    value="<?php
                    echo (int)
                        $category['category_id'];
                    ?>"

                    <?php

                    echo
                    (
                        (string) $categoryFilter
                        ===
                        (string) $category['category_id']
                    )

                        ?

                        'selected'

                        :

                        '';

                    ?>
                >

                    <?php
                    echo e(
                        $category['category_name']
                    );
                    ?>

                </option>

            <?php endforeach; ?>

        </select>

<select name="status">

            <option
                value="all"
                <?php
                echo $statusFilter === 'all'
                    ? 'selected'
                    : '';
                ?>
            >
                All Statuses
            </option>

<option
                value="available"
                <?php
                echo $statusFilter === 'available'
                    ? 'selected'
                    : '';
                ?>
            >
                Available
            </option>

<option
                value="unavailable"
                <?php
                echo $statusFilter === 'unavailable'
                    ? 'selected'
                    : '';
                ?>
            >
                Unavailable
            </option>

<option
                value="out_of_stock"
                <?php
                echo $statusFilter === 'out_of_stock'
                    ? 'selected'
                    : '';
                ?>
            >
                Out of Stock
            </option>

<option
                value="archived"
                <?php
                echo $statusFilter === 'archived'
                    ? 'selected'
                    : '';
                ?>
            >
                Show Archived
            </option>

        </select>

<select name="stock">

            <option
                value="all"
                <?php
                echo $stockFilter === 'all'
                    ? 'selected'
                    : '';
                ?>
            >
                All Inventory
            </option>

<option
                value="in_stock"
                <?php
                echo $stockFilter === 'in_stock'
                    ? 'selected'
                    : '';
                ?>
            >
                In Stock
            </option>

<option
                value="low_stock"
                <?php
                echo $stockFilter === 'low_stock'
                    ? 'selected'
                    : '';
                ?>
            >
                Low Stock
            </option>

<option
                value="out_of_stock"
                <?php
                echo $stockFilter === 'out_of_stock'
                    ? 'selected'
                    : '';
                ?>
            >
                Out of Stock
            </option>

<option
                value="not_tracked"
                <?php
                echo $stockFilter === 'not_tracked'
                    ? 'selected'
                    : '';
                ?>
            >
                Not Stock Tracked
            </option>

        </select>

<select name="sort">

            <option
                value="newest"
                <?php
                echo $sort === 'newest'
                    ? 'selected'
                    : '';
                ?>
            >
                Newest First
            </option>

<option
                value="name_asc"
                <?php
                echo $sort === 'name_asc'
                    ? 'selected'
                    : '';
                ?>
            >
                Name A–Z
            </option>

<option
                value="price_low"
                <?php
                echo $sort === 'price_low'
                    ? 'selected'
                    : '';
                ?>
            >
                Price Low–High
            </option>

<option
                value="price_high"
                <?php
                echo $sort === 'price_high'
                    ? 'selected'
                    : '';
                ?>
            >
                Price High–Low
            </option>

<option
                value="best_selling"
                <?php
                echo $sort === 'best_selling'
                    ? 'selected'
                    : '';
                ?>
            >
                Best Selling
            </option>

<option
                value="low_stock"
                <?php
                echo $sort === 'low_stock'
                    ? 'selected'
                    : '';
                ?>
            >
                Low Stock First
            </option>

        </select>

<button
            type="submit"
            class="products-filter-button"
        >

            <i class="fa-solid fa-filter"></i>

            Apply

        </button>

<a
            href="products.php"
            class="products-reset-button"
        >

            <i class="fa-solid fa-rotate-left"></i>

        </a>

    </form>

</section>

<!-- =====================================================
     PRODUCT LIST HEADER
===================================================== -->

<section class="products-list-panel">

<div class="products-list-heading">

<div>

            <h2>
                Your Items
            </h2>

<p>

                <?php
                echo number_format(
                    count($products)
                );
                ?>

                item<?php
                echo count($products) === 1
                    ? ''
                    : 's';
                ?>

                found

            </p>

        </div>

<div class="product-view-switch">

            <button
                type="button"
                id="tableViewButton"
                class="active"
                aria-label="Table view"
            >

                <i class="fa-solid fa-list"></i>

            </button>

<button
                type="button"
                id="gridViewButton"
                aria-label="Grid view"
            >

                <i class="fa-solid fa-grip"></i>

            </button>

        </div>

    </div>

<?php if (!empty($products)): ?>

<!-- =================================================
             DESKTOP TABLE
        ================================================== -->

        <div
            class="products-table-view"
            id="productsTableView"
        >

            <div class="products-table-wrapper">

                <table class="products-management-table">

                    <thead>

                        <tr>

                            <th>Item</th>

                            <th>Category</th>

                            <th>Price</th>

                            <th>Inventory</th>

                            <th>Sold</th>

                            <th>Status</th>

                            <th>Actions</th>

                        </tr>

                    </thead>

<tbody>

<?php foreach ($products as $product): ?>

<?php

                            $effectiveStatus =
                                effectiveProductStatus(
                                    $product
                                );

$imageUrl =
                                productImageUrl(
                                    $product['product_image']
                                    ?? null
                                );

$isService =
                                (
                                    $product['item_type']
                                    ?? 'product'
                                )
                                === 'service';

                            ?>

<tr>

<td>

                                    <div class="product-table-identity">

<div class="product-table-image">

                                            <?php if ($imageUrl): ?>

                                                <img
                                                    src="<?php
                                                    echo e($imageUrl);
                                                    ?>"
                                                    alt="<?php
                                                    echo e(
                                                        $product['product_name']
                                                        ?? 'Item'
                                                    );
                                                    ?>"
                                                >

                                            <?php else: ?>

                                                <i class="fa-solid <?php

                                                echo $isService

                                                    ?

                                                    'fa-handshake'

                                                    :

                                                    'fa-box-open';

                                                ?>"></i>

                                            <?php endif; ?>

                                        </div>

<div>

                                            <strong>

                                                <?php
                                                echo e(
                                                    $product['product_name']
                                                    ?? 'Unnamed Item'
                                                );
                                                ?>

                                            </strong>

<span>

                                                <?php

                                                echo $isService

                                                    ?

                                                    'Service'

                                                    :

                                                    'Product';

                                                ?>

                                            </span>

                                        </div>

                                    </div>

                                </td>

<td>

                                    <?php
                                    echo e(
                                        $product['category_name']
                                        ?? 'Uncategorised'
                                    );
                                    ?>

                                </td>

<td class="product-price-cell">

                                    <?php
                                    echo e(
                                        priceLabel($product)
                                    );
                                    ?>

                                </td>

<td>

                                    <span
                                        class="
                                            inventory-pill
                                            <?php
                                            echo inventoryClass(
                                                $product
                                            );
                                            ?>
                                        "
                                    >

                                        <?php
                                        echo e(
                                            inventoryLabel(
                                                $product
                                            )
                                        );
                                        ?>

                                    </span>

                                </td>

<td>

                                    <strong class="product-sold-count">

                                        <?php
                                        echo number_format(
                                            $product['total_sold']
                                            ?? 0
                                        );
                                        ?>

                                    </strong>

<span class="product-sold-label">

                                        <?php

                                        echo $isService

                                            ?

                                            ' bookings'

                                            :

                                            ' sold';

                                        ?>

                                    </span>

                                </td>

<td>

                                    <span
                                        class="
                                            product-status-badge
                                            status-<?php
                                            echo e($effectiveStatus);
                                            ?>
                                        "
                                    >

                                        <span></span>

                                        <?php
                                        echo e(
                                            productStatusLabel(
                                                $effectiveStatus
                                            )
                                        );
                                        ?>

                                    </span>

                                </td>

<td>

                                    <div class="product-actions">

<button
                                            type="button"
                                            class="product-action-icon view"
                                            onclick="
                                                openProductModalById(
                                                    <?php
                                                    echo (int)
                                                        $product['product_id'];
                                                    ?>
                                                )
                                            "
                                            aria-label="View item"
                                        >

                                            <i class="fa-solid fa-eye"></i>

                                        </button>

<a
                                            href="edit_product.php?id=<?php
                                            echo (int)
                                                $product['product_id'];
                                            ?>"
                                            class="product-action-icon edit"
                                            aria-label="Edit item"
                                        >

                                            <i class="fa-solid fa-pen"></i>

                                        </a>

<div class="product-more-wrapper">

<button
                                                type="button"
                                                class="product-action-icon more product-more-button"
                                                aria-label="More actions"
                                            >

                                                <i class="fa-solid fa-ellipsis"></i>

                                            </button>

<div class="product-more-menu">

<?php if (
                                                    $effectiveStatus
                                                    !== 'archived'
                                                ): ?>

<form method="POST">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?php
                                                            echo e(
                                                                $_SESSION['csrf_token']
                                                            );
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="product_id"
                                                            value="<?php
                                                            echo (int)
                                                                $product['product_id'];
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="toggle_status"
                                                        >

<button type="submit">

                                                            <i class="fa-solid fa-toggle-on"></i>

                                                            <?php

                                                            echo
                                                            (
                                                                $product['status']
                                                                ?? ''
                                                            )
                                                            === 'available'

                                                                ?

                                                                'Mark Unavailable'

                                                                :

                                                                'Mark Available';

                                                            ?>

                                                        </button>

                                                    </form>

<form method="POST">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?php
                                                            echo e(
                                                                $_SESSION['csrf_token']
                                                            );
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="product_id"
                                                            value="<?php
                                                            echo (int)
                                                                $product['product_id'];
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="duplicate"
                                                        >

<button type="submit">

                                                            <i class="fa-solid fa-copy"></i>

                                                            Duplicate Item

                                                        </button>

                                                    </form>

<a
                                                        href="featured_ads.php?product_id=<?php
                                                        echo (int)
                                                            $product['product_id'];
                                                        ?>"
                                                    >

                                                        <i class="fa-solid fa-bullhorn"></i>

                                                        Create Featured Ad

                                                    </a>

<form
                                                        method="POST"
                                                        onsubmit="
                                                            return confirm(
                                                                'Archive this item? It can be restored later.'
                                                            );
                                                        "
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?php
                                                            echo e(
                                                                $_SESSION['csrf_token']
                                                            );
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="product_id"
                                                            value="<?php
                                                            echo (int)
                                                                $product['product_id'];
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="archive"
                                                        >

<button
                                                            type="submit"
                                                            class="danger"
                                                        >

                                                            <i class="fa-solid fa-box-archive"></i>

                                                            Archive Item

                                                        </button>

                                                    </form>

<?php else: ?>

<form method="POST">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?php
                                                            echo e(
                                                                $_SESSION['csrf_token']
                                                            );
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="product_id"
                                                            value="<?php
                                                            echo (int)
                                                                $product['product_id'];
                                                            ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="action"
                                                            value="restore"
                                                        >

<button type="submit">

                                                            <i class="fa-solid fa-rotate-left"></i>

                                                            Restore Item

                                                        </button>

                                                    </form>

<?php endif; ?>

</div>

                                        </div>

                                    </div>

                                </td>

                            </tr>

<?php endforeach; ?>

</tbody>

                </table>

            </div>

        </div>

<!-- =================================================
             CARD GRID
        ================================================== -->

        <div
            class="products-card-grid"
            id="productsGridView"
        >

<?php foreach ($products as $product): ?>

<?php

                $effectiveStatus =
                    effectiveProductStatus(
                        $product
                    );

$imageUrl =
                    productImageUrl(
                        $product['product_image']
                        ?? null
                    );

$isService =
                    (
                        $product['item_type']
                        ?? 'product'
                    )
                    === 'service';

                ?>

<article class="product-grid-card">

<div class="product-grid-image">

<?php if ($imageUrl): ?>

                            <img
                                src="<?php
                                echo e($imageUrl);
                                ?>"
                                alt="<?php
                                echo e(
                                    $product['product_name']
                                    ?? 'Item'
                                );
                                ?>"
                            >

                        <?php else: ?>

                            <div class="product-grid-placeholder">

                                <i class="fa-solid <?php

                                echo $isService

                                    ?

                                    'fa-handshake'

                                    :

                                    'fa-box-open';

                                ?>"></i>

                            </div>

                        <?php endif; ?>

<span
                            class="
                                product-status-badge
                                status-<?php
                                echo e($effectiveStatus);
                                ?>
                            "
                        >

                            <span></span>

                            <?php
                            echo e(
                                productStatusLabel(
                                    $effectiveStatus
                                )
                            );
                            ?>

                        </span>

                    </div>

<div class="product-grid-content">

<div class="product-grid-category">

                            <?php

                            echo e(

                                $product['category_name']

                                ??

                                'Uncategorised'

                            );

                            ?>

                        </div>

<h3>

                            <?php

                            echo e(

                                $product['product_name']

                                ??

                                'Unnamed Item'

                            );

                            ?>

                        </h3>

<strong class="product-grid-price">

                            <?php
                            echo e(
                                priceLabel($product)
                            );
                            ?>

                        </strong>

<div class="product-grid-meta">

<span
                                class="
                                    inventory-pill
                                    <?php
                                    echo inventoryClass(
                                        $product
                                    );
                                    ?>
                                "
                            >

                                <?php
                                echo e(
                                    inventoryLabel(
                                        $product
                                    )
                                );
                                ?>

                            </span>

<span class="product-card-sold">

                                <i class="fa-solid fa-chart-line"></i>

                                <?php
                                echo number_format(
                                    $product['total_sold']
                                    ?? 0
                                );
                                ?>

                                <?php

                                echo $isService

                                    ?

                                    ' bookings'

                                    :

                                    ' sold';

                                ?>

                            </span>

                        </div>

<div class="product-grid-actions">

<button
                                type="button"
                                class="product-card-button view"
                                onclick="
                                    openProductModalById(
                                        <?php
                                        echo (int)
                                            $product['product_id'];
                                        ?>
                                    )
                                "
                            >

                                <i class="fa-solid fa-eye"></i>

                                View

                            </button>

<a
                                href="edit_product.php?id=<?php
                                echo (int)
                                    $product['product_id'];
                                ?>"
                                class="product-card-button edit"
                            >

                                <i class="fa-solid fa-pen"></i>

                                Edit

                            </a>

<div class="product-more-wrapper">

<button
                                    type="button"
                                    class="product-card-button more product-more-button"
                                >

                                    <i class="fa-solid fa-ellipsis"></i>

                                </button>

<div class="product-more-menu">

<?php if (
                                        $effectiveStatus
                                        !== 'archived'
                                    ): ?>

<form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php
                                                echo e(
                                                    $_SESSION['csrf_token']
                                                );
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?php
                                                echo (int)
                                                    $product['product_id'];
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="toggle_status"
                                            >

                                            <button type="submit">

                                                <i class="fa-solid fa-toggle-on"></i>

                                                Change Availability

                                            </button>

                                        </form>

<form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php
                                                echo e(
                                                    $_SESSION['csrf_token']
                                                );
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?php
                                                echo (int)
                                                    $product['product_id'];
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="duplicate"
                                            >

                                            <button type="submit">

                                                <i class="fa-solid fa-copy"></i>

                                                Duplicate

                                            </button>

                                        </form>

<form
                                            method="POST"
                                            onsubmit="
                                                return confirm(
                                                    'Archive this item?'
                                                );
                                            "
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php
                                                echo e(
                                                    $_SESSION['csrf_token']
                                                );
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?php
                                                echo (int)
                                                    $product['product_id'];
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="archive"
                                            >

                                            <button
                                                type="submit"
                                                class="danger"
                                            >

                                                <i class="fa-solid fa-box-archive"></i>

                                                Archive

                                            </button>

                                        </form>

<?php else: ?>

<form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php
                                                echo e(
                                                    $_SESSION['csrf_token']
                                                );
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?php
                                                echo (int)
                                                    $product['product_id'];
                                                ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="restore"
                                            >

                                            <button type="submit">

                                                <i class="fa-solid fa-rotate-left"></i>

                                                Restore Item

                                            </button>

                                        </form>

<?php endif; ?>

</div>

                            </div>

                        </div>

                    </div>

                </article>

<?php endforeach; ?>

</div>

<?php else: ?>

<!-- EMPTY STATE -->

        <div class="products-empty-state">

<div class="products-empty-icon">

                <i class="fa-solid fa-box-open"></i>

            </div>

<h3>
                No items found
            </h3>

<p>

                <?php if (
                    $search !== '' ||
                    $categoryFilter !== '' ||
                    $statusFilter !== 'all' ||
                    $stockFilter !== 'all'
                ): ?>

                    No products or services match your current filters.

                <?php else: ?>

                    Start by adding your first product or service.

                <?php endif; ?>

            </p>

<?php if (
                $search !== '' ||
                $categoryFilter !== '' ||
                $statusFilter !== 'all' ||
                $stockFilter !== 'all'
            ): ?>

                <a
                    href="products.php"
                    class="products-empty-button secondary"
                >

                    Clear Filters

                </a>

            <?php else: ?>

                <a
                    href="add_product.php"
                    class="products-empty-button"
                >

                    <i class="fa-solid fa-plus"></i>

                    Add First Item

                </a>

            <?php endif; ?>

</div>

<?php endif; ?>

</section>

<!-- =====================================================
     PRODUCT VIEW MODAL
===================================================== -->

<div
    class="product-modal-overlay"
    id="productModal"
>

<div class="product-view-modal">

<button
            type="button"
            class="product-modal-close"
            id="productModalClose"
        >

            <i class="fa-solid fa-xmark"></i>

        </button>

<div
            class="product-modal-image"
            id="modalProductImage"
        ></div>

<div class="product-modal-content">

<span
                class="product-modal-type"
                id="modalProductType"
            ></span>

<h2 id="modalProductName"></h2>

<p
                class="product-modal-category"
                id="modalProductCategory"
            ></p>

<strong
                class="product-modal-price"
                id="modalProductPrice"
            ></strong>

<div class="product-modal-details">

<div>

                    <small>
                        Inventory
                    </small>

                    <strong
                        id="modalProductInventory"
                    ></strong>

                </div>

<div>

                    <small>
                        Performance
                    </small>

                    <strong
                        id="modalProductSold"
                    ></strong>

                </div>

<div>

                    <small>
                        Status
                    </small>

                    <strong
                        id="modalProductStatus"
                    ></strong>

                </div>

            </div>

<div class="product-modal-description">

                <h3>
                    Description
                </h3>

<p
                    id="modalProductDescription"
                ></p>

            </div>

<div class="product-modal-actions">

<a
                    href="#"
                    id="modalEditLink"
                    class="product-modal-edit"
                >

                    <i class="fa-solid fa-pen"></i>

                    Edit Item

                </a>

<a
                    href="#"
                    id="modalAdLink"
                    class="product-modal-ad"
                >

                    <i class="fa-solid fa-bullhorn"></i>

                    Feature Item

                </a>

            </div>

        </div>

    </div>

</div>

<script>

/* =====================================================
   PRODUCT DATA FOR MODAL
===================================================== */

const productData = {

<?php foreach ($products as $product): ?>

<?php

    $effectiveStatus =
        effectiveProductStatus(
            $product
        );

$modalImage =
        productImageUrl(
            $product['product_image']
            ?? null
        );

$isService =
        (
            $product['item_type']
            ?? 'product'
        )
        === 'service';

    ?>

<?php
    echo (int)
        $product['product_id'];
    ?>:

    {

        id:
            <?php
            echo (int)
                $product['product_id'];
            ?>,

        name:
            <?php
            echo json_encode(
                $product['product_name']
                ?? 'Unnamed Item'
            );
            ?>,

        category:
            <?php
            echo json_encode(
                $product['category_name']
                ?? 'Uncategorised'
            );
            ?>,

        type:
            <?php
            echo json_encode(
                $isService
                ? 'Service'
                : 'Product'
            );
            ?>,

        price:
            <?php
            echo json_encode(
                priceLabel($product)
            );
            ?>,

        inventory:
            <?php
            echo json_encode(
                inventoryLabel(
                    $product
                )
            );
            ?>,

        sold:
            <?php
            echo json_encode(

                number_format(
                    $product['total_sold']
                    ?? 0
                )

                .

                (
                    $isService

                    ?

                    ' bookings'

                    :

                    ' sold'
                )

            );
            ?>,

        status:
            <?php
            echo json_encode(
                productStatusLabel(
                    $effectiveStatus
                )
            );
            ?>,

        description:
            <?php
            echo json_encode(
                $product['description']
                ?: 'No description has been added.'
            );
            ?>,

        image:
            <?php
            echo json_encode(
                $modalImage
            );
            ?>

    },

<?php endforeach; ?>

};

/* =====================================================
   VIEW SWITCHER
===================================================== */

const tableButton =
    document.getElementById(
        'tableViewButton'
    );

const gridButton =
    document.getElementById(
        'gridViewButton'
    );

const tableView =
    document.getElementById(
        'productsTableView'
    );

const gridView =
    document.getElementById(
        'productsGridView'
    );

function setProductView(view) {

    if (!tableView || !gridView) {
        return;
    }

if (view === 'grid') {

        tableView.classList.add('hidden-view');

        gridView.classList.add('active-grid-view');

        tableButton.classList.remove('active');

        gridButton.classList.add('active');

    }

    else {

        tableView.classList.remove('hidden-view');

        gridView.classList.remove('active-grid-view');

        gridButton.classList.remove('active');

        tableButton.classList.add('active');

    }

localStorage.setItem(
        'starlinkProductView',
        view
    );

}

if (tableButton) {

    tableButton.addEventListener(
        'click',
        function () {

            setProductView('table');

        }
    );

}

if (gridButton) {

    gridButton.addEventListener(
        'click',
        function () {

            setProductView('grid');

        }
    );

}

const savedView =
    localStorage.getItem(
        'starlinkProductView'
    );

if (savedView === 'grid') {

    setProductView('grid');

}

/* =====================================================
   MORE MENUS
===================================================== */

document
    .querySelectorAll(
        '.product-more-button'
    )
    .forEach(button => {

        button.addEventListener(
            'click',
            function (event) {

                event.stopPropagation();

const menu =
                    this
                        .closest(
                            '.product-more-wrapper'
                        )
                        .querySelector(
                            '.product-more-menu'
                        );

document
                    .querySelectorAll(
                        '.product-more-menu.show'
                    )
                    .forEach(openMenu => {

                        if (openMenu !== menu) {

                            openMenu.classList.remove(
                                'show'
                            );

                        }

                    });

menu.classList.toggle(
                    'show'
                );

            }
        );

    });

document.addEventListener(
    'click',
    function () {

        document
            .querySelectorAll(
                '.product-more-menu.show'
            )
            .forEach(menu => {

                menu.classList.remove(
                    'show'
                );

            });

    }
);

/* =====================================================
   PRODUCT MODAL
===================================================== */

const productModal =
    document.getElementById(
        'productModal'
    );

const productModalClose =
    document.getElementById(
        'productModalClose'
    );

function openProductModalById(productId) {

    const product =
        productData[productId];

if (!product) {
        return;
    }

document.getElementById(
        'modalProductName'
    ).textContent =
        product.name;

document.getElementById(
        'modalProductCategory'
    ).textContent =
        product.category;

document.getElementById(
        'modalProductType'
    ).textContent =
        product.type;

document.getElementById(
        'modalProductPrice'
    ).textContent =
        product.price;

document.getElementById(
        'modalProductInventory'
    ).textContent =
        product.inventory;

document.getElementById(
        'modalProductSold'
    ).textContent =
        product.sold;

document.getElementById(
        'modalProductStatus'
    ).textContent =
        product.status;

document.getElementById(
        'modalProductDescription'
    ).textContent =
        product.description;

document.getElementById(
        'modalEditLink'
    ).href =
        'edit_product.php?id='
        +
        product.id;

document.getElementById(
        'modalAdLink'
    ).href =
        'featured_ads.php?product_id='
        +
        product.id;

const imageContainer =
        document.getElementById(
            'modalProductImage'
        );

if (product.image) {

        imageContainer.innerHTML =

            '<img src="'
            +
            product.image
            +
            '" alt="">';

    }

    else {

        imageContainer.innerHTML =

            '<i class="fa-solid fa-box-open"></i>';

    }

productModal.classList.add(
        'show'
    );

document.body.style.overflow =
        'hidden';

}

function closeProductModal() {

    productModal.classList.remove(
        'show'
    );

document.body.style.overflow =
        '';

}

productModalClose.addEventListener(
    'click',
    closeProductModal
);

productModal.addEventListener(
    'click',
    function (event) {

        if (event.target === productModal) {

            closeProductModal();

        }

    }
);

document.addEventListener(
    'keydown',
    function (event) {

        if (event.key === 'Escape') {

            closeProductModal();

        }

    }
);

</script>

<?php

include 'includes/vendor_footer.php';

?>