<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Relative configuration loader
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/functions.php';

// Protect buyer pages
require_role('buyer');

$pageTitle = $pageTitle ?? "Buyer Center";
$activePage = $activePage ?? "";
$hideTopHeader = $hideTopHeader ?? false;

$buyerName = $_SESSION['full_name'] ?? "Buyer";
$buyerEmail = $_SESSION['email'] ?? "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> | Starlink Buyer</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <!-- Tailwind Play CDN with custom theme configs -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f5f3ff',
                            100: '#ede9fe',
                            200: '#ddd6fe',
                            300: '#c4b5fd',
                            400: '#a78bfa',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            850: '#312e81',
                            900: '#1e1b4b',
                        },
                        secondary: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        },
                        accent: {
                            orange: '#f97316',
                            gold: '#fbbf24',
                            red: '#ef4444',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <?php if (!empty($extraHead)) echo $extraHead; ?>
    <!-- Main Vendor CSS containing the dashboard layout -->
    <link rel="stylesheet" href="../assets/css/vendor.css">
    
    <!-- Override default vendor styling with indigo-themed buyer style -->
    <style>
        .sidebar {
            background: linear-gradient(180deg, #1e1b4b 0%, #0f172a 100%) !important;
            border-right: 1px solid #1e1b4b !important;
        }
        .sidebar-brand-text h2 {
            color: #ffffff !important;
        }
        .sidebar-brand-text span {
            color: #c4b5fd !important;
        }
        .sidebar-section-title span {
            color: #818cf8 !important;
        }
        .sidebar-menu a {
            color: #c7d2fe !important;
        }
        .sidebar-menu a:hover {
            background: rgba(255, 255, 255, 0.06) !important;
            color: #ffffff !important;
        }
        .sidebar-menu a.active {
            background: #4f46e5 !important;
            color: #ffffff !important;
            border-left: 4px solid #a78bfa !important;
        }
        .menu-icon i {
            color: #818cf8 !important;
        }
        .sidebar-menu a.active .menu-icon i {
            color: #ffffff !important;
        }
        .top-header {
            background: #ffffff !important;
            border-radius: 16px !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03) !important;
        }
        .top-header-title h1 {
            color: #1e1b4b !important;
        }
        .vendor-avatar {
            background: #ede9fe !important;
            color: #4f46e5 !important;
        }
    </style>
</head>
<body>
    <!-- Ambient background glow (vibrant smooth blended gradient) -->
    <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: -1; background: radial-gradient(circle at 100% 0%, rgba(251, 191, 36, 0.22) 0%, transparent 60%), radial-gradient(circle at 0% 100%, rgba(34, 197, 94, 0.18) 0%, transparent 65%), radial-gradient(circle at 85% 55%, rgba(37, 99, 235, 0.16) 0%, transparent 60%), radial-gradient(circle at 15% 25%, rgba(124, 58, 237, 0.15) 0%, transparent 55%), #fafbff;"></div>

    <div class="vendor-layout">
        <!-- Buyer Sidebar -->
        <?php include __DIR__ . "/buyer_sidebar.php"; ?>

        <!-- Main Content Panel -->
        <main class="main-content">
            <?php if (!$hideTopHeader): ?>
                <header class="top-header">
                    <!-- Mobile Toggle -->
                    <button type="button" class="menu-toggle" id="menuToggle" aria-label="Open menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>

                    <!-- Page Header Title -->
                    <div class="top-header-title">
                        <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
                        <p>Source wholesale ingredients and manage orders for your business</p>
                    </div>

                    <!-- Clickable Profile Avatar -->
                    <a href="profile.php" class="vendor-user vendor-user-link">
                        <div class="vendor-avatar">
                            <?php echo strtoupper(substr($buyerName, 0, 1)); ?>
                        </div>
                        <div class="vendor-user-info">
                            <strong><?php echo htmlspecialchars($buyerName); ?></strong>
                            <span><?php echo htmlspecialchars($buyerEmail); ?></span>
                        </div>
                    </a>
                </header>
            <?php endif; ?>
