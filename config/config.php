<?php
// Prevent direct access
if (basename($_SERVER['PHP_SELF']) == 'config.php' || basename($_SERVER['PHP_SELF']) == 'db.php') {
    die('Direct access not permitted.');
}

// Session Start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
if (php_sapi_name() === 'cli' || (isset($_SERVER['SERVER_NAME']) && ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1'))) {
    // Local XAMPP Environment (or CLI script)
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'starlink_db');
} else {
    // InfinityFree Production Environment
    define('DB_HOST', 'sql200.infinityfree.com');
    define('DB_USER', 'if0_42388179');
    define('DB_PASS', 'HI9rRUMDfFcPC');
    define('DB_NAME', 'if0_42388179_starlink_db');
}

$host = DB_HOST;
$dbname = DB_NAME;
$username = DB_USER;
$password = DB_PASS;
 
// ToyyibPay Configuration
define('TOYYIBPAY_SIMULATOR', true);
define('TOYYIBPAY_SECRET_KEY', 'sec_key_starlink2_123456');
define('TOYYIBPAY_CATEGORY_CODE', 'cat_starlink2_999');
define('TOYYIBPAY_API_URL', 'https://dev.toyyibpay.com/index.php/api/');

// Application Settings
define('PLATFORM_COMMISSION_PCT', 5);

// Base URL for links
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'] ?? 'localhost';

if ($domainName === 'localhost' || $domainName === '127.0.0.1') {
    define('BASE_URL', $protocol . $domainName . '/starlink2/');
} else {
    define('BASE_URL', $protocol . $domainName . '/');
}

// Featured Advertisement Package details
$AD_PACKAGES = [
    'Starter' => [
        'name' => 'Starter Promotion',
        'price' => 39.00,
        'duration' => 7,
        'features' => ['Featured in category pages', 'Highlighted product card']
    ],
    'Growth' => [
        'name' => 'Growth Promotion',
        'price' => 79.00,
        'duration' => 14,
        'features' => ['Homepage exposure', 'Priority in search results', '"Featured Supplier" badge']
    ],
    'Enterprise' => [
        'name' => 'Enterprise Promotion',
        'price' => 129.00,
        'duration' => 30,
        'features' => ['Homepage banner', 'Top search placement', 'Priority product display', 'Featured supplier profile', 'Homepage recommendation section']
    ]
];

// Malaysian States
$MALAYSIAN_STATES = [
    'Kuala Lumpur', 'Selangor', 'Johor', 'Penang', 'Perak', 'Kedah', 
    'Kelantan', 'Terengganu', 'Pahang', 'Negeri Sembilan', 'Melaka', 
    'Perlis', 'Sabah', 'Sarawak', 'Putrajaya', 'Labuan'
];

// Establish MySQLi Connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("<div style='font-family:sans-serif; text-align:center; margin-top:50px;'>
            <h1 style='color:#ef4444;'>Database Connection Error</h1>
            <p>Please make sure MySQL is running in XAMPP and the database <strong>starlink_db</strong> is imported.</p>
            <p style='color:#6b7280; font-size:14px;'>Error detail: " . htmlspecialchars($e->getMessage()) . "</p>
         </div>");
}

// Establish PDO Connection
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    // Show database errors clearly
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Fetch data as associative array by default
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>