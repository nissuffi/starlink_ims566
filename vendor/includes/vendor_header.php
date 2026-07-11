<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../config/config.php";

/* =========================
   PROTECT VENDOR PAGES
========================= */

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== "vendor"
) {
    header("Location: ../login.php");
    exit();
}

/* =========================
   PAGE VARIABLES
========================= */

$pageTitle = $pageTitle ?? "Vendor Dashboard";

$activePage = $activePage ?? "";

$hideTopHeader = $hideTopHeader ?? false;

$vendorName = $_SESSION['full_name'] ?? "Vendor";

$vendorEmail = $_SESSION['email'] ?? "";

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?php echo htmlspecialchars($pageTitle); ?>
        | Starlink Vendor
    </title>

<!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

<!-- Extra Page CSS -->
    <?php

    if (!empty($extraHead)) {
        echo $extraHead;
    }

    ?>

<!-- Main Vendor CSS -->
    <link
        rel="stylesheet"
        href="../assets/css/vendor.css"
    >

</head>

<body>

    <!-- Ambient background glow (vibrant smooth blended gradient) -->
    <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: -1; background: radial-gradient(circle at 100% 0%, rgba(251, 191, 36, 0.22) 0%, transparent 60%), radial-gradient(circle at 0% 100%, rgba(34, 197, 94, 0.18) 0%, transparent 65%), radial-gradient(circle at 85% 55%, rgba(37, 99, 235, 0.16) 0%, transparent 60%), radial-gradient(circle at 15% 25%, rgba(124, 58, 237, 0.15) 0%, transparent 55%), #fafbff;"></div>

<div class="vendor-layout">

<!-- Sidebar -->
    <?php
    include __DIR__ . "/vendor_sidebar.php";
    ?>

<!-- Main Content -->
    <main class="main-content">

<?php if (!$hideTopHeader): ?>

            <header class="top-header">

<!-- Mobile Menu -->
                <button
                    type="button"
                    class="menu-toggle"
                    id="menuToggle"
                    aria-label="Open menu"
                >
                    <i class="fa-solid fa-bars"></i>
                </button>

<!-- Page Title -->
                <div class="top-header-title">

                    <h1>
                        <?php echo htmlspecialchars($pageTitle); ?>
                    </h1>

                    <p>
                        Manage your vendor account and business activity
                    </p>

                </div>

<!-- Clickable Vendor Profile -->
                <a
                    href="profile.php"
                    class="vendor-user vendor-user-link"
                >

                    <div class="vendor-avatar">

                        <?php
                        echo strtoupper(
                            substr($vendorName, 0, 1)
                        );
                        ?>

                    </div>

<div class="vendor-user-info">

                        <strong>
                            <?php echo htmlspecialchars($vendorName); ?>
                        </strong>

                        <span>
                            <?php echo htmlspecialchars($vendorEmail); ?>
                        </span>

                    </div>

                </a>

            </header>

        <?php endif; ?>