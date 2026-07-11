<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/functions.php';

// Dynamic page titles
$page_title = "Starlink2 - B2B Food Vendor Platform";
if (isset($CUSTOM_PAGE_TITLE)) {
    $page_title = htmlspecialchars($CUSTOM_PAGE_TITLE) . " | Starlink2";
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    
    <!-- Tailwind Play CDN with custom theme configs -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            850: '#1e3a8a',
                            900: '#172554',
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
    
    <!-- Custom CSS styles -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
    <!-- FontAwesome 6 icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-secondary-50 text-secondary-800 min-h-screen flex flex-col antialiased">
    <!-- Ambient background glow (vibrant smooth blended gradient) -->
    <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: -1; background: radial-gradient(circle at 100% 0%, rgba(251, 191, 36, 0.22) 0%, transparent 60%), radial-gradient(circle at 0% 100%, rgba(34, 197, 94, 0.18) 0%, transparent 65%), radial-gradient(circle at 85% 55%, rgba(37, 99, 235, 0.16) 0%, transparent 60%), radial-gradient(circle at 15% 25%, rgba(124, 58, 237, 0.15) 0%, transparent 55%), #fafbff;"></div>

    <!-- Role-Based Navigation -->
    <?php
    if (is_logged_in()) {
        $user = get_logged_in_user();
        if ($user['role'] === 'admin') {
            include __DIR__ . '/navbars/admin.php';
        } elseif ($user['role'] === 'vendor') {
            include __DIR__ . '/navbars/vendor.php';
        } else {
            include __DIR__ . '/navbars/buyer.php';
        }
    } else {
        include __DIR__ . '/navbars/guest.php';
    }
    ?>

    <!-- Main Container -->
    <main class="flex-grow container mx-auto px-4 py-8 max-w-7xl">
        <!-- Notification Display -->
        <?php echo display_flash_message(); ?>
