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
   HELPER FUNCTIONS
===================================================== */
function productTextLength(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text);
    }
    return strlen($text);
}
/* =====================================================
   PRODUCT IMAGE UPLOAD
===================================================== */
function saveProductImage(
    string $fieldName
): ?string {
    if (
        !isset($_FILES[$fieldName]) ||
        $_FILES[$fieldName]['error']
            === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }
if (
        $_FILES[$fieldName]['error']
        !== UPLOAD_ERR_OK
    ) {
        throw new RuntimeException(
            'The product image could not be uploaded.'
        );
    }
/* Maximum 5 MB */
    $maximumSize = 5 * 1024 * 1024;
if (
        $_FILES[$fieldName]['size']
        > $maximumSize
    ) {
        throw new RuntimeException(
            'The product image must be 5 MB or smaller.'
        );
    }
$temporaryFile =
        $_FILES[$fieldName]['tmp_name'];
/* Check actual file type */
    $fileInfo =
        new finfo(FILEINFO_MIME_TYPE);
$mimeType =
        $fileInfo->file($temporaryFile);
$allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
if (!isset($allowedTypes[$mimeType])) {
        throw new RuntimeException(
            'Only JPG, JPEG, PNG and WEBP images are supported.'
        );
    }
$extension =
        $allowedTypes[$mimeType];
/* Project root = htdocs/new */
    $projectRoot =
        realpath(__DIR__ . '/..');
if ($projectRoot === false) {
        throw new RuntimeException(
            'Project folder could not be found.'
        );
    }
$relativeFolder =
        'assets/images/products';
$absoluteFolder =
        $projectRoot
        .
        DIRECTORY_SEPARATOR
        .
        str_replace(
            '/',
            DIRECTORY_SEPARATOR,
            $relativeFolder
        );
/* Automatically create folder */
    if (!is_dir($absoluteFolder)) {
        if (
            !mkdir(
                $absoluteFolder,
                0775,
                true
            )
            &&
            !is_dir($absoluteFolder)
        ) {
            throw new RuntimeException(
                'The product upload folder could not be created.'
            );
        }
    }
$fileName =
        'product_'
        .
        $_SESSION['user_id']
        .
        '_'
        .
        bin2hex(
            random_bytes(8)
        )
        .
        '.'
        .
        $extension;
$absoluteFile =
        $absoluteFolder
        .
        DIRECTORY_SEPARATOR
        .
        $fileName;
if (
        !move_uploaded_file(
            $temporaryFile,
            $absoluteFile
        )
    ) {
        throw new RuntimeException(
            'The product image could not be saved.'
        );
    }
return
        $relativeFolder
        .
        '/'
        .
        $fileName;
}
/* =====================================================
   DELETE UPLOADED IMAGE IF DATABASE SAVE FAILS
===================================================== */
function deleteNewProductImage(
    ?string $relativePath
): void {
    if (empty($relativePath)) {
        return;
    }
$projectRoot =
        realpath(__DIR__ . '/..');
if ($projectRoot === false) {
        return;
    }
$absolutePath =
        $projectRoot
        .
        DIRECTORY_SEPARATOR
        .
        str_replace(
            '/',
            DIRECTORY_SEPARATOR,
            ltrim(
                $relativePath,
                '/'
            )
        );
if (is_file($absolutePath)) {
        unlink($absolutePath);
    }
}
/* =====================================================
   GET CATEGORIES
   This works whether categories.status exists or not.
===================================================== */
$categories = [];
if (tableExists($pdo, 'categories')) {
if (
        columnExists(
            $pdo,
            'categories',
            'status'
        )
    ) {
        $categoryStatement =
            $pdo->query(
                "
                SELECT
                    category_id,
                    category_name
                FROM categories
                WHERE status = 'active'
                ORDER BY category_name ASC
                "
            );
    }
    else {
        $categoryStatement =
            $pdo->query(
                "
                SELECT
                    category_id,
                    category_name
                FROM categories
                ORDER BY category_name ASC
                "
            );
    }
$categories =
        $categoryStatement->fetchAll();
}
/* =====================================================
   FORM DEFAULTS
===================================================== */
$form = [
    'item_type' =>
        'product',
    'product_name' =>
        '',
    'category_id' =>
        '',
    'description' =>
        '',
    'price_type' =>
        'fixed',
    'price' =>
        '',
    'track_stock' =>
        1,
    'stock_quantity' =>
        '',
];
$errors = [];
/* =====================================================
   HANDLE FORM SUBMISSION
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
/* -----------------------------------------
       CSRF VALIDATION
    ------------------------------------------ */
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {
        $errors[] =
            'Invalid form request. Please refresh the page and try again.';
    }
/* -----------------------------------------
       GET FORM VALUES
    ------------------------------------------ */
    $form['item_type'] =
        trim(
            $_POST['item_type']
            ?? 'product'
        );
$form['product_name'] =
        trim(
            $_POST['product_name']
            ?? ''
        );
$form['category_id'] =
        trim(
            $_POST['category_id']
            ?? ''
        );
$form['description'] =
        trim(
            $_POST['description']
            ?? ''
        );
$form['price_type'] =
        trim(
            $_POST['price_type']
            ?? 'fixed'
        );
$form['price'] =
        trim(
            $_POST['price']
            ?? ''
        );
/*
     * Services do not track stock.
     */
    if ($form['item_type'] === 'service') {
        $form['track_stock'] = 0;
    }
    else {
        $form['track_stock'] =
            isset($_POST['track_stock'])
                ? 1
                : 0;
    }
$form['stock_quantity'] =
        trim(
            $_POST['stock_quantity']
            ?? ''
        );
$saveAction =
        $_POST['save_action']
        ?? 'unavailable';
/* -----------------------------------------
       ITEM TYPE VALIDATION
    ------------------------------------------ */
    if (
        !in_array(
            $form['item_type'],
            [
                'product',
                'service'
            ],
            true
        )
    ) {
        $errors[] =
            'Please select a valid item type.';
    }
/* -----------------------------------------
       NAME VALIDATION
    ------------------------------------------ */
    if ($form['product_name'] === '') {
        $errors[] =
            'Product or service name is required.';
    }
    elseif (
        productTextLength(
            $form['product_name']
        ) > 150
    ) {
        $errors[] =
            'The item name cannot exceed 150 characters.';
    }
/* -----------------------------------------
       CATEGORY VALIDATION
    ------------------------------------------ */
    $categoryId =
        filter_var(
            $form['category_id'],
            FILTER_VALIDATE_INT
        );
$validCategoryIds =
        array_map(
            function ($category) {
                return (int)
                    $category['category_id'];
            },
            $categories
        );
if (
        $categoryId === false ||
        !in_array(
            (int) $categoryId,
            $validCategoryIds,
            true
        )
    ) {
        $errors[] =
            'Please select a valid category.';
    }
/* -----------------------------------------
       DESCRIPTION VALIDATION
    ------------------------------------------ */
    if (
        productTextLength(
            $form['description']
        ) > 1000
    ) {
        $errors[] =
            'The description cannot exceed 1,000 characters.';
    }
/* -----------------------------------------
       PRICE TYPE VALIDATION
    ------------------------------------------ */
    if (
        !in_array(
            $form['price_type'],
            [
                'fixed',
                'from'
            ],
            true
        )
    ) {
        $errors[] =
            'Please select a valid price type.';
    }
/* -----------------------------------------
       PRICE VALIDATION
    ------------------------------------------ */
    if (
        $form['price'] === '' ||
        !is_numeric($form['price'])
    ) {
        $errors[] =
            'Please enter a valid price.';
    }
    elseif (
        (float) $form['price'] <= 0
    ) {
        $errors[] =
            'The price must be greater than RM 0.00.';
    }
    elseif (
        (float) $form['price'] > 99999999.99
    ) {
        $errors[] =
            'The price is too large.';
    }
/* -----------------------------------------
       STOCK VALIDATION
    ------------------------------------------ */
    $stockQuantity = null;
if (
        $form['item_type'] === 'product' &&
        $form['track_stock'] === 1
    ) {
        $stockQuantity =
            filter_var(
                $form['stock_quantity'],
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 0
                    ]
                ]
            );
if ($stockQuantity === false) {
            $errors[] =
                'Stock quantity must be a whole number of 0 or more.';
        }
    }
/* -----------------------------------------
       SAVE ACTION
    ------------------------------------------ */
    if ($saveAction === 'publish') {
        $status =
            'available';
    }
    else {
        $status =
            'unavailable';
    }
/* -----------------------------------------
       SAVE TO DATABASE
    ------------------------------------------ */
    if (empty($errors)) {
$uploadedImagePath = null;
try {
/* Upload image */
            $uploadedImagePath =
                saveProductImage(
                    'product_image'
                );
/* Begin transaction */
            $pdo->beginTransaction();
$insertStatement =
                $pdo->prepare(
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
                        :status,
                        :product_image
                    )
                    "
                );
$insertStatement->execute([
                ':vendor_id' =>
                    $vendorId,
                ':category_id' =>
                    (int) $categoryId,
                ':product_name' =>
                    $form['product_name'],
                ':description' =>
                    $form['description'] !== ''
                        ? $form['description']
                        : null,
                ':item_type' =>
                    $form['item_type'],
                ':price' =>
                    number_format(
                        (float) $form['price'],
                        2,
                        '.',
                        ''
                    ),
                ':price_type' =>
                    $form['price_type'],
                ':track_stock' =>
                    $form['item_type'] === 'service'
                        ? 0
                        : $form['track_stock'],
                ':stock_quantity' =>
                    $form['item_type'] === 'service'
                    ||
                    $form['track_stock'] === 0
                        ? null
                        : $stockQuantity,
                ':status' =>
                    $status,
                ':product_image' =>
                    $uploadedImagePath
            ]);
$pdo->commit();
/* Products page already reads this */
            $_SESSION['product_flash'] = [
                'type' =>
                    'success',
                'message' =>
                    $status === 'available'
                        ?
                        'Item published successfully.'
                        :
                        'Item saved as unavailable successfully.'
            ];
header(
                'Location: products.php'
            );
            exit();
} catch (Throwable $error) {
if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
/*
             * Prevent unused uploaded images
             * when database saving fails.
             */
            deleteNewProductImage(
                $uploadedImagePath
            );
$errors[] =
                'Unable to save the item: '
                .
                $error->getMessage();
        }
    }
}
/* =====================================================
   PAGE SETTINGS
===================================================== */
$pageTitle =
    'Add New Item';
$activePage =
    'add_product';
include 'includes/vendor_header.php';
?>
<!-- =====================================================
     ERROR MESSAGE
===================================================== -->
<?php if (!empty($errors)): ?>
    <div class="add-product-error-message">
        <i class="fa-solid fa-circle-exclamation"></i>
<div>
            <strong>
                Please fix the following:
            </strong>
<ul>
                <?php foreach ($errors as $error): ?>
                    <li>
                        <?php echo e($error); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>
<!-- =====================================================
     PAGE HERO
===================================================== -->
<section class="add-product-hero">
<div>
<a
            href="products.php"
            class="add-product-back"
        >
            <i class="fa-solid fa-arrow-left"></i>
            Back to Products
        </a>
<h2>
            Add a New Offering
        </h2>
<p>
            Create a new product or service for your business.
        </p>
    </div>
<div class="add-product-hero-icon">
        <i class="fa-solid fa-square-plus"></i>
    </div>
</section>
<!-- =====================================================
     MAIN FORM
===================================================== -->
<form
    method="POST"
    enctype="multipart/form-data"
    id="addProductForm"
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
<div class="add-product-layout">
<!-- =============================================
             LEFT FORM
        ============================================== -->
        <div class="add-product-form-column">
<!-- =========================================
                 ITEM TYPE
            ========================================== -->
            <section class="add-product-section">
<div class="add-product-section-heading">
<span class="add-product-section-icon type">
                        <i class="fa-solid fa-shapes"></i>
                    </span>
<div>
                        <h3>
                            What are you adding?
                        </h3>
                        <p>
                            Choose whether this is a product or service.
                        </p>
                    </div>
                </div>
<div class="item-type-selector">
<label
                        class="item-type-option"
                        id="productTypeOption"
                    >
<input
                            type="radio"
                            name="item_type"
                            value="product"
                            <?php
                            echo
                            $form['item_type']
                            === 'product'
                                ?
                                'checked'
                                :
                                '';
                            ?>
                        >
<span class="item-type-icon">
                            <i class="fa-solid fa-box-open"></i>
                        </span>
<span class="item-type-text">
                            <strong>
                                Product
                            </strong>
                            <small>
                                Food, drinks and physical items
                            </small>
                        </span>
<span class="item-type-check">
                            <i class="fa-solid fa-check"></i>
                        </span>
                    </label>
<label
                        class="item-type-option"
                        id="serviceTypeOption"
                    >
<input
                            type="radio"
                            name="item_type"
                            value="service"
                            <?php
                            echo
                            $form['item_type']
                            === 'service'
                                ?
                                'checked'
                                :
                                '';
                            ?>
                        >
<span class="item-type-icon service">
                            <i class="fa-solid fa-handshake"></i>
                        </span>
<span class="item-type-text">
                            <strong>
                                Service
                            </strong>
                            <small>
                                Catering, events and food services
                            </small>
                        </span>
<span class="item-type-check">
                            <i class="fa-solid fa-check"></i>
                        </span>
                    </label>
</div>
            </section>
<!-- =========================================
                 BASIC INFORMATION
            ========================================== -->
            <section class="add-product-section">
<div class="add-product-section-heading">
<span class="add-product-section-icon basic">
                        <i class="fa-solid fa-file-lines"></i>
                    </span>
<div>
                        <h3>
                            Basic Information
                        </h3>
                        <p>
                            Add the main details customers will see.
                        </p>
                    </div>
                </div>
<div class="add-product-field">
<label for="productName">
                        <span id="nameFieldLabel">
                            Product Name
                        </span>
                        <strong>*</strong>
                    </label>
<input
                        type="text"
                        id="productName"
                        name="product_name"
                        maxlength="150"
                        value="<?php
                        echo e(
                            $form['product_name']
                        );
                        ?>"
                        placeholder="Example: Nasi Lemak Special"
                        required
                    >
<small>
                        Maximum 150 characters
                    </small>
                </div>
<div class="add-product-field">
<label for="categorySelect">
                        Category
                        <strong>*</strong>
                    </label>
<select
                        id="categorySelect"
                        name="category_id"
                        required
                        <?php
                        echo empty($categories)
                            ?
                            'disabled'
                            :
                            '';
                        ?>
                    >
<option value="">
                            Select a category
                        </option>
<?php foreach ($categories as $category): ?>
<option
                                value="<?php
                                echo (int)
                                    $category['category_id'];
                                ?>"
                                <?php
                                echo
                                (string)
                                $form['category_id']
                                ===
                                (string)
                                $category['category_id']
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
<?php if (empty($categories)): ?>
                        <small class="field-warning">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            No categories are available.
                            Add categories to the database first.
                        </small>
                    <?php else: ?>
                        <small>
                            Categories are managed from the database.
                        </small>
                    <?php endif; ?>
</div>
<div class="add-product-field">
<div class="description-label-row">
<label for="productDescription">
                            Description
                        </label>
<span id="descriptionCounter">
                            <?php
                            echo productTextLength(
                                $form['description']
                            );
                            ?>
                            / 1000
                        </span>
</div>
<textarea
                        id="productDescription"
                        name="description"
                        maxlength="1000"
                        placeholder="Describe what makes this item special, ingredients, portion size, service details, coverage area or important customer information."
                    ><?php
                    echo e(
                        $form['description']
                    );
                    ?></textarea>
</div>
</section>
<!-- =========================================
                 PRICING
            ========================================== -->
            <section class="add-product-section">
<div class="add-product-section-heading">
<span class="add-product-section-icon price">
                        <i class="fa-solid fa-tags"></i>
                    </span>
<div>
                        <h3>
                            Pricing
                        </h3>
                        <p>
                            Choose how the price should be displayed.
                        </p>
                    </div>
                </div>
<div class="price-type-selector">
<label class="price-type-option">
<input
                            type="radio"
                            name="price_type"
                            value="fixed"
                            <?php
                            echo
                            $form['price_type']
                            === 'fixed'
                                ?
                                'checked'
                                :
                                '';
                            ?>
                        >
<span>
                            <strong>
                                Fixed Price
                            </strong>
                            <small>
                                RM 8.00
                            </small>
                        </span>
                    </label>
<label class="price-type-option">
<input
                            type="radio"
                            name="price_type"
                            value="from"
                            <?php
                            echo
                            $form['price_type']
                            === 'from'
                                ?
                                'checked'
                                :
                                '';
                            ?>
                        >
<span>
                            <strong>
                                Starting From
                            </strong>
                            <small>
                                From RM 500.00
                            </small>
                        </span>
                    </label>
</div>
<div class="add-product-field">
<label for="productPrice">
                        Price
                        <strong>*</strong>
                    </label>
<div class="product-price-input">
<span>
                            RM
                        </span>
<input
                            type="number"
                            id="productPrice"
                            name="price"
                            min="0.01"
                            step="0.01"
                            value="<?php
                            echo e(
                                $form['price']
                            );
                            ?>"
                            placeholder="0.00"
                            required
                        >
</div>
</div>
</section>
<!-- =========================================
                 INVENTORY
            ========================================== -->
            <section
                class="add-product-section"
                id="inventorySection"
            >
<div class="add-product-section-heading">
<span class="add-product-section-icon inventory">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </span>
<div>
                        <h3>
                            Inventory
                        </h3>
                        <p id="inventorySectionDescription">
                            Choose whether this product uses stock tracking.
                        </p>
                    </div>
                </div>
<!-- Product Inventory Options -->
                <div
                    id="productInventoryOptions"
                    class="product-inventory-options"
                >
<div class="stock-toggle-card">
<div>
<strong>
                                Track Inventory
                            </strong>
<span>
                                Automatically monitor remaining stock.
                            </span>
</div>
<label class="modern-switch">
<input
                                type="checkbox"
                                id="trackStock"
                                name="track_stock"
                                value="1"
                                <?php
                                echo
                                (int)
                                $form['track_stock']
                                === 1
                                    ?
                                    'checked'
                                    :
                                    '';
                                ?>
                            >
<span></span>
</label>
</div>
<div
                        class="add-product-field"
                        id="stockQuantityField"
                    >
<label for="stockQuantity">
                            Stock Quantity
                            <strong>*</strong>
                        </label>
<input
                            type="number"
                            id="stockQuantity"
                            name="stock_quantity"
                            min="0"
                            step="1"
                            value="<?php
                            echo e(
                                $form['stock_quantity']
                            );
                            ?>"
                            placeholder="Example: 25"
                        >
<small>
                            Stock below 10 will display a low-stock warning.
                        </small>
</div>
</div>
<!-- Service Notice -->
                <div
                    class="service-inventory-notice"
                    id="serviceInventoryNotice"
                >
<span>
                        <i class="fa-solid fa-infinity"></i>
                    </span>
<div>
                        <strong>
                            Stock tracking is not required
                        </strong>
                        <p>
                            Services are managed through availability,
                            not stock quantity.
                        </p>
                    </div>
</div>
</section>
<!-- =========================================
                 IMAGE UPLOAD
            ========================================== -->
            <section class="add-product-section">
<div class="add-product-section-heading">
<span class="add-product-section-icon image">
                        <i class="fa-solid fa-image"></i>
                    </span>
<div>
                        <h3>
                            Main Image
                        </h3>
                        <p>
                            Upload one image for this product or service.
                        </p>
                    </div>
                </div>
<label
                    class="product-image-dropzone"
                    id="productImageDropzone"
                    for="productImageInput"
                >
<input
                        type="file"
                        id="productImageInput"
                        name="product_image"
                        accept="
                            image/jpeg,
                            image/png,
                            image/webp,
                            .jpg,
                            .jpeg,
                            .png,
                            .webp
                        "
                    >
<div
                        class="dropzone-preview"
                        id="dropzonePreview"
                    >
<span class="dropzone-icon">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </span>
<strong>
                            Drag and drop an image here
                        </strong>
<p>
                            or click to browse your device
                        </p>
<small>
                            JPG, JPEG, PNG or WEBP • Maximum 5 MB
                        </small>
</div>
<div
                        class="selected-image-preview"
                        id="selectedImagePreview"
                    >
<img
                            src=""
                            alt="Selected image preview"
                            id="selectedImage"
                        >
<div>
<strong id="selectedImageName">
                                Image selected
                            </strong>
<span>
                                Click or drop another image to replace it
                            </span>
</div>
</div>
</label>
</section>
</div>
<!-- =============================================
             LIVE PREVIEW
        ============================================== -->
        <aside class="add-product-preview-column">
<div class="add-product-preview-sticky">
<div class="preview-heading">
<span>
                        <i class="fa-solid fa-eye"></i>
                        Live Preview
                    </span>
<small>
                        Customer view
                    </small>
</div>
<article class="live-product-preview-card">
<div
                        class="live-preview-image"
                        id="livePreviewImage"
                    >
<i
                            class="fa-solid fa-box-open"
                            id="previewFallbackIcon"
                        ></i>
</div>
<div class="live-preview-content">
<div class="live-preview-top-row">
<span
                                class="live-preview-type"
                                id="previewItemType"
                            >
                                Product
                            </span>
<span class="live-preview-status">
                                <i class="fa-solid fa-circle"></i>
                                Preview
                            </span>
</div>
<span
                            class="live-preview-category"
                            id="previewCategory"
                        >
                            Select a category
                        </span>
<h3 id="previewProductName">
                            Your Product Name
                        </h3>
<p
                            class="live-preview-description"
                            id="previewDescription"
                        >
                            Your description will appear here.
                        </p>
<strong
                            class="live-preview-price"
                            id="previewPrice"
                        >
                            RM 0.00
                        </strong>
<div
                            class="live-preview-inventory"
                            id="previewInventory"
                        >
<i class="fa-solid fa-box"></i>
<span>
                                Stock not set
                            </span>
</div>
</div>
</article>
<div class="preview-information-box">
<i class="fa-solid fa-wand-magic-sparkles"></i>
<p>
                        The preview updates automatically as you fill in
                        the form.
                    </p>
</div>
</div>
</aside>
</div>
<!-- =================================================
         SAVE BAR
    ================================================== -->
    <div class="add-product-save-bar">
<div class="add-product-save-info">
<strong>
                Ready to save your item?
            </strong>
<span>
                You can save it privately or publish it immediately.
            </span>
</div>
<div class="add-product-save-actions">
<a
                href="products.php"
                class="add-product-cancel-button"
            >
                Cancel
            </a>
<button
                type="submit"
                name="save_action"
                value="unavailable"
                class="save-unavailable-button"
                <?php
                echo empty($categories)
                    ?
                    'disabled'
                    :
                    '';
                ?>
            >
                <i class="fa-solid fa-floppy-disk"></i>
                Save as Unavailable
            </button>
<button
                type="submit"
                name="save_action"
                value="publish"
                class="publish-product-button"
                <?php
                echo empty($categories)
                    ?
                    'disabled'
                    :
                    '';
                ?>
            >
                <i class="fa-solid fa-paper-plane"></i>
                Publish Item
            </button>
</div>
</div>
</form>
<script>
/* =====================================================
   ELEMENTS
===================================================== */
const itemTypeInputs =
    document.querySelectorAll(
        'input[name="item_type"]'
    );
const productTypeOption =
    document.getElementById(
        'productTypeOption'
    );
const serviceTypeOption =
    document.getElementById(
        'serviceTypeOption'
    );
const productName =
    document.getElementById(
        'productName'
    );
const nameFieldLabel =
    document.getElementById(
        'nameFieldLabel'
    );
const categorySelect =
    document.getElementById(
        'categorySelect'
    );
const productDescription =
    document.getElementById(
        'productDescription'
    );
const descriptionCounter =
    document.getElementById(
        'descriptionCounter'
    );
const priceTypeInputs =
    document.querySelectorAll(
        'input[name="price_type"]'
    );
const productPrice =
    document.getElementById(
        'productPrice'
    );
const trackStock =
    document.getElementById(
        'trackStock'
    );
const stockQuantity =
    document.getElementById(
        'stockQuantity'
    );
const stockQuantityField =
    document.getElementById(
        'stockQuantityField'
    );
const productInventoryOptions =
    document.getElementById(
        'productInventoryOptions'
    );
const serviceInventoryNotice =
    document.getElementById(
        'serviceInventoryNotice'
    );
const inventorySectionDescription =
    document.getElementById(
        'inventorySectionDescription'
    );
const imageInput =
    document.getElementById(
        'productImageInput'
    );
const imageDropzone =
    document.getElementById(
        'productImageDropzone'
    );
const dropzonePreview =
    document.getElementById(
        'dropzonePreview'
    );
const selectedImagePreview =
    document.getElementById(
        'selectedImagePreview'
    );
const selectedImage =
    document.getElementById(
        'selectedImage'
    );
const selectedImageName =
    document.getElementById(
        'selectedImageName'
    );
/* Preview elements */
const previewItemType =
    document.getElementById(
        'previewItemType'
    );
const previewCategory =
    document.getElementById(
        'previewCategory'
    );
const previewProductName =
    document.getElementById(
        'previewProductName'
    );
const previewDescription =
    document.getElementById(
        'previewDescription'
    );
const previewPrice =
    document.getElementById(
        'previewPrice'
    );
const previewInventory =
    document.getElementById(
        'previewInventory'
    );
const livePreviewImage =
    document.getElementById(
        'livePreviewImage'
    );
const previewFallbackIcon =
    document.getElementById(
        'previewFallbackIcon'
    );
/* =====================================================
   CURRENT VALUES
===================================================== */
function getSelectedItemType() {
    return document.querySelector(
        'input[name="item_type"]:checked'
    )?.value ?? 'product';
}
function getSelectedPriceType() {
    return document.querySelector(
        'input[name="price_type"]:checked'
    )?.value ?? 'fixed';
}
/* =====================================================
   ITEM TYPE
===================================================== */
function updateItemType() {
    const itemType =
        getSelectedItemType();
const isService =
        itemType === 'service';
productTypeOption.classList.toggle(
        'selected',
        !isService
    );
serviceTypeOption.classList.toggle(
        'selected',
        isService
    );
previewItemType.textContent =
        isService
            ? 'Service'
            : 'Product';
nameFieldLabel.textContent =
        isService
            ? 'Service Name'
            : 'Product Name';
productName.placeholder =
        isService
            ?
            'Example: Wedding Catering Package'
            :
            'Example: Nasi Lemak Special';
previewFallbackIcon.className =
        isService
            ?
            'fa-solid fa-handshake'
            :
            'fa-solid fa-box-open';
if (isService) {
productInventoryOptions.style.display =
            'none';
serviceInventoryNotice.style.display =
            'flex';
inventorySectionDescription.textContent =
            'Services are controlled through availability.';
trackStock.checked =
            false;
stockQuantity.required =
            false;
}
    else {
productInventoryOptions.style.display =
            'block';
serviceInventoryNotice.style.display =
            'none';
inventorySectionDescription.textContent =
            'Choose whether this product uses stock tracking.';
updateStockTracking();
    }
updateInventoryPreview();
}
itemTypeInputs.forEach(input => {
    input.addEventListener(
        'change',
        updateItemType
    );
});
/* =====================================================
   STOCK TRACKING
===================================================== */
function updateStockTracking() {
    const itemType =
        getSelectedItemType();
if (itemType === 'service') {
        stockQuantityField.style.display =
            'none';
stockQuantity.required =
            false;
return;
    }
if (trackStock.checked) {
stockQuantityField.style.display =
            'flex';
stockQuantity.required =
            true;
}
    else {
stockQuantityField.style.display =
            'none';
stockQuantity.required =
            false;
    }
updateInventoryPreview();
}
trackStock.addEventListener(
    'change',
    updateStockTracking
);
stockQuantity.addEventListener(
    'input',
    updateInventoryPreview
);
/* =====================================================
   INVENTORY PREVIEW
===================================================== */
function updateInventoryPreview() {
    const itemType =
        getSelectedItemType();
if (itemType === 'service') {
previewInventory.innerHTML =
            '<i class="fa-solid fa-infinity"></i>' +
            '<span>Stock not tracked</span>';
previewInventory.className =
            'live-preview-inventory not-tracked';
return;
    }
if (!trackStock.checked) {
previewInventory.innerHTML =
            '<i class="fa-solid fa-infinity"></i>' +
            '<span>Stock not tracked</span>';
previewInventory.className =
            'live-preview-inventory not-tracked';
return;
    }
const stock =
        parseInt(
            stockQuantity.value || '0',
            10
        );
if (stock <= 0) {
previewInventory.innerHTML =
            '<i class="fa-solid fa-circle-exclamation"></i>' +
            '<span>Out of stock</span>';
previewInventory.className =
            'live-preview-inventory out-stock';
}
    else if (stock < 10) {
previewInventory.innerHTML =
            '<i class="fa-solid fa-triangle-exclamation"></i>' +
            '<span>' + stock + ' left · Low stock</span>';
previewInventory.className =
            'live-preview-inventory low-stock';
}
    else {
previewInventory.innerHTML =
            '<i class="fa-solid fa-box"></i>' +
            '<span>' + stock + ' in stock</span>';
previewInventory.className =
            'live-preview-inventory in-stock';
    }
}
/* =====================================================
   NAME PREVIEW
===================================================== */
function updateNamePreview() {
    const value =
        productName.value.trim();
previewProductName.textContent =
        value
        ||
        (
            getSelectedItemType() === 'service'
                ?
                'Your Service Name'
                :
                'Your Product Name'
        );
}
productName.addEventListener(
    'input',
    updateNamePreview
);
/* =====================================================
   CATEGORY PREVIEW
===================================================== */
function updateCategoryPreview() {
    if (
        !categorySelect ||
        categorySelect.selectedIndex < 0
    ) {
        return;
    }
const selectedOption =
        categorySelect.options[
            categorySelect.selectedIndex
        ];
previewCategory.textContent =
        selectedOption.value
            ?
            selectedOption.textContent
            :
            'Select a category';
}
if (categorySelect) {
    categorySelect.addEventListener(
        'change',
        updateCategoryPreview
    );
}
/* =====================================================
   DESCRIPTION
===================================================== */
function updateDescription() {
    const value =
        productDescription.value;
descriptionCounter.textContent =
        value.length
        +
        ' / 1000';
previewDescription.textContent =
        value.trim()
        ||
        'Your description will appear here.';
}
productDescription.addEventListener(
    'input',
    updateDescription
);
/* =====================================================
   PRICE PREVIEW
===================================================== */
function updatePricePreview() {
    const priceType =
        getSelectedPriceType();
const price =
        parseFloat(
            productPrice.value
            || '0'
        );
const formattedPrice =
        price.toLocaleString(
            'en-MY',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
previewPrice.textContent =
        priceType === 'from'
            ?
            'From RM ' + formattedPrice
            :
            'RM ' + formattedPrice;
}
priceTypeInputs.forEach(input => {
    input.addEventListener(
        'change',
        updatePricePreview
    );
});
productPrice.addEventListener(
    'input',
    updatePricePreview
);
/* =====================================================
   IMAGE VALIDATION
===================================================== */
const allowedImageTypes = [
    'image/jpeg',
    'image/png',
    'image/webp'
];
const maximumImageSize =
    5 * 1024 * 1024;
function validateAndPreviewImage(file) {
if (!file) {
        return;
    }
if (
        !allowedImageTypes.includes(
            file.type
        )
    ) {
alert(
            'Only JPG, JPEG, PNG and WEBP images are supported.'
        );
imageInput.value = '';
return;
    }
if (file.size > maximumImageSize) {
alert(
            'The image must be 5 MB or smaller.'
        );
imageInput.value = '';
return;
    }
const reader =
        new FileReader();
reader.onload = function (event) {
const imageUrl =
            event.target.result;
selectedImage.src =
            imageUrl;
selectedImageName.textContent =
            file.name;
dropzonePreview.style.display =
            'none';
selectedImagePreview.style.display =
            'flex';
livePreviewImage.innerHTML =
            '<img src="'
            +
            imageUrl
            +
            '" alt="Item preview">';
    };
reader.readAsDataURL(file);
}
/* Normal file selection */
imageInput.addEventListener(
    'change',
    function () {
        validateAndPreviewImage(
            this.files[0]
        );
    }
);
/* Drag over */
imageDropzone.addEventListener(
    'dragover',
    function (event) {
        event.preventDefault();
        this.classList.add(
            'dragging'
        );
    }
);
/* Leave */
imageDropzone.addEventListener(
    'dragleave',
    function () {
        this.classList.remove(
            'dragging'
        );
    }
);
/* Drop */
imageDropzone.addEventListener(
    'drop',
    function (event) {
        event.preventDefault();
this.classList.remove(
            'dragging'
        );
const file =
            event.dataTransfer.files[0];
if (!file) {
            return;
        }
const transfer =
            new DataTransfer();
transfer.items.add(file);
imageInput.files =
            transfer.files;
validateAndPreviewImage(file);
    }
);
/* =====================================================
   INITIAL PAGE STATE
===================================================== */
updateItemType();
updateStockTracking();
updateNamePreview();
updateCategoryPreview();
updateDescription();
updatePricePreview();
updateInventoryPreview();
</script>
<?php
include 'includes/vendor_footer.php';
?>