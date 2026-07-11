<?php
$pageTitle = "Edit Product";
$activePage = "products";
include "includes/vendor_header.php";
$productId = $_GET['id'] ?? "";
?>
<section class="panel">
    <div class="panel-header">
        <h2>Edit Product</h2>
        <a href="products.php" class="btn secondary-btn">
            <i class="fa-solid fa-arrow-left"></i>
            Back
        </a>
    </div>
    <div class="alert-box">
        You are editing product ID: 
        <strong><?php echo htmlspecialchars($productId); ?></strong>
    </div>
    <form class="form-grid">
        <div class="form-group">
            <label>Product Name</label>
            <input type="text" value="Nasi Lemak Special">
        </div>
        <div class="form-group">
            <label>Category</label>
            <select>
                <option selected>Rice Meal</option>
                <option>Beverage</option>
                <option>Dessert</option>
                <option>Fast Food</option>
                <option>Bakery</option>
            </select>
        </div>
        <div class="form-group">
            <label>Price RM</label>
            <input type="number" step="0.01" value="7.50">
        </div>
        <div class="form-group">
            <label>Stock Quantity</label>
            <input type="number" value="25">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select>
                <option selected>Available</option>
                <option>Unavailable</option>
                <option>Out of Stock</option>
            </select>
        </div>
        <div class="form-group">
            <label>Change Product Image</label>
            <input type="file">
        </div>
        <div class="form-group full-width">
            <label>Description</label>
            <textarea>Nasi lemak with sambal, egg, cucumber, and crispy anchovies.</textarea>
        </div>
        <div class="form-action full-width">
            <button type="button" class="btn primary-btn">
                <i class="fa-solid fa-floppy-disk"></i>
                Update Product
            </button>
        </div>
    </form>
</section>
<?php include "includes/vendor_footer.php"; ?>