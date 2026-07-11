<?php
$pdo = new PDO('mysql:host=localhost;dbname=starlink_db', 'root', '');
$stmt = $pdo->query('SELECT product_id, product_name, product_image FROM products');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($products as $p) {
    $file_exists = file_exists(__DIR__ . '/../uploads/products/' . $p['product_image']) ? 'YES' : 'NO';
    echo "ID: {$p['product_id']} | Name: {$p['product_name']} | DB Image: {$p['product_image']} | Exists: {$file_exists}\n";
}

echo "--- Files in uploads/products/ ---\n";
$files = scandir(__DIR__ . '/../uploads/products/');
foreach ($files as $f) {
    if ($f !== '.' && $f !== '..') {
        echo "$f\n";
    }
}
?>
