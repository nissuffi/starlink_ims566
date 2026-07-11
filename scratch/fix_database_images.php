<?php
require_once 'c:/xampp/htdocs/starlink2/config/config.php';

echo "Fixing database image paths and names...\n";

// First, fix any existing paths by stripping folders so they are just the raw filename
$stmt = $pdo->query("SELECT product_id, product_image FROM products WHERE product_image LIKE '%/%'");
$products_with_paths = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($products_with_paths as $p) {
    $raw_name = basename($p['product_image']);
    $upd = $pdo->prepare("UPDATE products SET product_image = :name WHERE product_id = :id");
    $upd->execute([':name' => $raw_name, ':id' => $p['product_id']]);
}
echo "Stripped folder paths from " . count($products_with_paths) . " products.\n";

// Define the mapping based on your actual files
$mapping = [
    'brownie' => ['brownies.jpg', 'brownies2.jpg', 'brownies3.jpg', 'brownies4.jpg', 'brownies5.jpg'],
    'croissant' => ['buttercroissant.jpg', 'buttercroissant2.jpg', 'buttercroissant3.jpg', 'buttercroissant4.jpg', 'buttercroissant5.jpg'],
    'coffee' => ['coffeebeans.jpg', 'coffeebeans2.jpg', 'coffeebeans3.jpg', 'coffeebeans4.jpg', 'coffeebeans5.jpg'],
    'curry puff' => ['currypuff.jpg', 'currypuff2.jpg', 'currypuff3.jpg', 'currypuff4.jpg', 'currypuff5.jpg'],
    'karipap' => ['karipappusing.jpg', 'karipappusing2.jpg', 'karipappusing3.jpg', 'karipappusing4.jpg', 'karipappusing5.jpg'],
    'donut' => ['donut.jpg', 'donut2.jpg', 'donut3.jpg', 'donut4.jpg', 'donut5.jpg'],
    'popia' => ['frozenpopia.jpg', 'frozenpopia2.jpg', 'frozenpopia3.jpg', 'frozenpopia4.jpg', 'frozenpopia5.jpg'],
    'tart' => ['fruittart.jpg', 'fruittart2.jpg', 'fruittart3.jpg', 'fruittart4.jpg', 'fruittart5.jpg'],
    'lapis' => ['kuihlapis.jpg', 'kuihlapis2.jpg', 'kuihlapis3.jpg', 'kuihlapis4.jpg', 'kuihlapis5.jpg', 'kuihlapis6.jpg', 'kuihlapis7.jpg'],
    'mee' => ['meegoreng.jpg', 'meegoreng2.jpg', 'meegoreng3.jpg', 'meegoreng4.jpg', 'meegoreng5.jpg'],
    'noodle' => ['meegoreng.jpg', 'meegoreng2.jpg', 'meegoreng3.jpg', 'meegoreng4.jpg', 'meegoreng5.jpg'],
    'cheesecake' => ['minicheesecake.jpg', 'minicheesecake2.jpg', 'minicheesecake3.jpg', 'minicheesecake4.jpg', 'minicheesecake5.jpg'],
    'nasi lemak' => ['nasilemak.jpg', 'nasilemak2.jpg', 'nasilemak3.jpg', 'nasilemak4.jpg'],
    'onde' => ['onde.jpg', 'onde2.jpg', 'onde3.jpg', 'onde4.jpg', 'onde5.jpg', 'onde6.jpg'],
    'roti' => ['rotibun.jpg', 'rotibun2.jpg', 'rotibun3.jpg', 'rotibun4.jpg', 'rotibun5.jpg'],
    'bun' => ['rotibun.jpg', 'rotibun2.jpg', 'rotibun3.jpg', 'rotibun4.jpg', 'rotibun5.jpg'],
    'samosa' => ['samosa.jpg', 'samosa2.jpg', 'samosa3.jpg', 'samosa4.jpg', 'samosa5.jpg'],
    'teh' => ['tehtarik.jpg', 'tehtarik2.jpg', 'tehtarik3.jpg', 'tehtarik4.jpg', 'tehtarik5.jpg'],
    'tea' => ['tehtarik.jpg', 'tehtarik2.jpg', 'tehtarik3.jpg', 'tehtarik4.jpg', 'tehtarik5.jpg'],
    'drink' => ['tehtarik.jpg', 'tehtarik2.jpg', 'tehtarik3.jpg', 'tehtarik4.jpg', 'tehtarik5.jpg']
];

$totalFixed = 0;

foreach ($mapping as $keyword => $images) {
    // Search for products containing this keyword
    $stmt = $pdo->prepare("SELECT product_id, product_name FROM products WHERE LOWER(product_name) LIKE :keyword OR product_image = 'chocolate_brownies.jpg'");
    // We also match chocolate_brownies.jpg just in case
    if ($keyword === 'brownie') {
        $stmt->execute([':keyword' => '%' . $keyword . '%']);
    } else {
        $stmt = $pdo->prepare("SELECT product_id, product_name FROM products WHERE LOWER(product_name) LIKE :keyword");
        $stmt->execute([':keyword' => '%' . $keyword . '%']);
    }
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $imageCount = count($images);
    foreach ($products as $index => $product) {
        $imgFile = $images[$index % $imageCount];
        
        $upd = $pdo->prepare("UPDATE products SET product_image = :img WHERE product_id = :pid");
        $upd->execute([':img' => $imgFile, ':pid' => $product['product_id']]);
        
        $totalFixed++;
    }
}

echo "Fixed image names for {$totalFixed} products directly to simple filenames (e.g. brownies3.jpg)!\n";
?>
