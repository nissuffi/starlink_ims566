<?php
$pageTitle = "Delete Product";
$activePage = "products";
include "includes/vendor_header.php";

$productId = $_GET['id'] ?? "";
?>

<section class="delete-container">

    <div class="delete-card">
        <div class="delete-icon">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>

        <h2>Delete Product?</h2>

        <p>
            Are you sure you want to delete product ID 
            <strong><?php echo htmlspecialchars($productId); ?></strong>?
        </p>

        <p class="delete-warning">
            This is only a template page. You can add database delete function later.
        </p>

        <div class="delete-actions">
            <a href="products.php" class="btn secondary-btn">
                Cancel
            </a>

            <a href="products.php" class="btn danger-btn">
                Yes, Delete
            </a>
        </div>
    </div>

</section>

<?php include "includes/vendor_footer.php"; ?>