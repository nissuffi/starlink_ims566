<?php
/* =========================================
   SECURITY
========================================= */
function requireVendorLogin(): void
{
    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role']) ||
        $_SESSION['role'] !== 'vendor'
    ) {
        header('Location: ../login.php');
        exit();
    }
}
/* =========================================
   OUTPUT SECURITY
========================================= */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
/* =========================================
   DATABASE HELPERS
========================================= */
function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        "
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
        AND table_name = ?
        "
    );
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
}
function columnExists(
    PDO $pdo,
    string $table,
    string $column
): bool {
    $stmt = $pdo->prepare(
        "
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
        AND table_name = ?
        AND column_name = ?
        "
    );
    $stmt->execute([
        $table,
        $column
    ]);
    return (bool) $stmt->fetchColumn();
}
/* =========================================
   GET LOGGED-IN USER
========================================= */
function getVendorUser(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "
        SELECT
            user_id,
            full_name,
            email,
            phone,
            created_at
        FROM users
        WHERE user_id = ?
        AND role = 'vendor'
        LIMIT 1
        "
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: [];
}
/* =========================================
   CREATE VENDOR PROFILE IF MISSING
========================================= */
function ensureVendorProfile(
    PDO $pdo,
    array $user
): void {
    $stmt = $pdo->prepare(
        "
        SELECT vendor_id
        FROM vendors
        WHERE user_id = ?
        LIMIT 1
        "
    );
    $stmt->execute([
        $user['user_id']
    ]);
    if ($stmt->fetchColumn()) {
        return;
    }
    $stmt = $pdo->prepare(
        "
        INSERT INTO vendors (
            user_id,
            business_name,
            business_phone,
            business_email
        )
        VALUES (
            :user_id,
            :business_name,
            :business_phone,
            :business_email
        )
        "
    );
    $stmt->execute([
        ':user_id' =>
            $user['user_id'],
        ':business_name' =>
            $user['full_name'] . ' Business',
        ':business_phone' =>
            $user['phone'],
        ':business_email' =>
            $user['email']
    ]);
}
/* =========================================
   GET COMPLETE VENDOR PROFILE
========================================= */
function getVendorProfile(
    PDO $pdo,
    int $userId
): array {
    $stmt = $pdo->prepare(
        "
        SELECT
            v.*,
            u.full_name,
            u.email AS account_email,
            u.phone AS account_phone,
            u.created_at AS user_created_at
        FROM vendors v
        INNER JOIN users u
            ON v.user_id = u.user_id
        WHERE v.user_id = ?
        LIMIT 1
        "
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: [];
}
/* =========================================
   IMAGE URL
========================================= */
function profileImageUrl(?string $path): string
{
    if (empty($path)) {
        return '';
    }
    return '../' . ltrim($path, '/');
}
/* =========================================
   OPERATING HOURS
========================================= */
function formatOperatingHours(
    ?string $openingTime,
    ?string $closingTime
): string {
    if (
        empty($openingTime) ||
        empty($closingTime)
    ) {
        return 'Not provided';
    }
    return
        date('g:i A', strtotime($openingTime))
        .
        ' - '
        .
        date('g:i A', strtotime($closingTime));
}
/* =========================================
   ACTIVE DURATION
========================================= */
function getActiveDuration(?string $createdAt): string
{
    if (empty($createdAt)) {
        return 'New';
    }
    $created = new DateTime($createdAt);
    $today = new DateTime();
    $difference = $created->diff($today);
    if ($difference->y > 0) {
        return
            $difference->y .
            ($difference->y === 1
                ? ' Year'
                : ' Years');
    }
    if ($difference->m > 0) {
        return
            $difference->m .
            ($difference->m === 1
                ? ' Month'
                : ' Months');
    }
    return 'New';
}
/* =========================================
   PROFILE STATISTICS
========================================= */
function getVendorStatistics(
    PDO $pdo,
    int $vendorId
): array {
    $statistics = [
        'products' => 0,
        'orders' => 0,
        'rating' => 0,
        'reviews' => 0
    ];
/* Products */
    if (
        tableExists($pdo, 'products') &&
        columnExists($pdo, 'products', 'vendor_id')
    ) {
        $stmt = $pdo->prepare(
            "
            SELECT COUNT(*)
            FROM products
            WHERE vendor_id = ?
            "
        );
        $stmt->execute([$vendorId]);
        $statistics['products'] =
            (int) $stmt->fetchColumn();
    }
/* Orders */
    if (
        tableExists($pdo, 'orders') &&
        columnExists($pdo, 'orders', 'vendor_id')
    ) {
        $stmt = $pdo->prepare(
            "
            SELECT COUNT(*)
            FROM orders
            WHERE vendor_id = ?
            "
        );
        $stmt->execute([$vendorId]);
        $statistics['orders'] =
            (int) $stmt->fetchColumn();
    }
/* Rating */
    if (
        tableExists($pdo, 'reviews') &&
        columnExists($pdo, 'reviews', 'vendor_id')
    ) {
        $stmt = $pdo->prepare(
            "
            SELECT
                COALESCE(AVG(rating), 0) AS average_rating,
                COUNT(*) AS total_reviews
            FROM reviews
            WHERE vendor_id = ?
            "
        );
        $stmt->execute([$vendorId]);
        $ratingData = $stmt->fetch();
        $statistics['rating'] =
            (float) (
                $ratingData['average_rating']
                ?? 0
            );
        $statistics['reviews'] =
            (int) (
                $ratingData['total_reviews']
                ?? 0
            );
    }
    return $statistics;
}
/* =========================================
   PROFILE COMPLETION
========================================= */
function getProfileCompletion(array $profile): array
{
    $items = [
        'Business name' =>
            !empty($profile['business_name'] ?? null),
        'Business address' =>
            !empty($profile['business_address'] ?? null),
        'Business description' =>
            !empty($profile['business_description'] ?? null),
        'Business category' =>
            !empty($profile['business_category'] ?? null),
        'Business phone' =>
            !empty($profile['business_phone'] ?? null),
        'Business email' =>
            !empty($profile['business_email'] ?? null),
        'Operating hours' =>
            !empty($profile['opening_time'] ?? null) &&
            !empty($profile['closing_time'] ?? null),
        'Business logo' =>
            !empty($profile['business_logo'] ?? null),
        'Cover photo' =>
            !empty(
                $profile['business_cover_photo']
                ?? null
            ),
        'Profile photo' =>
            !empty($profile['profile_photo'] ?? null),
        'Map location' =>
            !empty($profile['latitude'] ?? null) &&
            !empty($profile['longitude'] ?? null)
    ];
    $completed = count(
        array_filter($items)
    );
    $percentage = (int) round(
        ($completed / count($items)) * 100
    );
    $missing = [];
    foreach ($items as $name => $complete) {
        if (!$complete) {
            $missing[] = $name;
        }
    }
    return [
        'percentage' => $percentage,
        'missing' => $missing
    ];
}
/* =========================================
   IMAGE UPLOAD
========================================= */
function saveProfileImage(
    string $fieldName,
    string $folder,
    int $maximumSize = 5242880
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
            'Image upload failed.'
        );
    }
    if (
        $_FILES[$fieldName]['size']
        > $maximumSize
    ) {
        throw new RuntimeException(
            'Image is too large.'
        );
    }
    $temporaryFile =
        $_FILES[$fieldName]['tmp_name'];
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
            'Only JPG, PNG and WEBP images are allowed.'
        );
    }
    $projectRoot =
        realpath(__DIR__ . '/../..');
    $relativeFolder =
        'assets/images/vendors/' . $folder;
    $absoluteFolder =
        $projectRoot .
        DIRECTORY_SEPARATOR .
        str_replace(
            '/',
            DIRECTORY_SEPARATOR,
            $relativeFolder
        );
    if (!is_dir($absoluteFolder)) {
        mkdir(
            $absoluteFolder,
            0775,
            true
        );
    }
    $filename =
        $fieldName .
        '_' .
        $_SESSION['user_id'] .
        '_' .
        bin2hex(random_bytes(5)) .
        '.' .
        $allowedTypes[$mimeType];
    $absoluteFile =
        $absoluteFolder .
        DIRECTORY_SEPARATOR .
        $filename;
    if (
        !move_uploaded_file(
            $temporaryFile,
            $absoluteFile
        )
    ) {
        throw new RuntimeException(
            'Unable to save image.'
        );
    }
    return
        $relativeFolder .
        '/' .
        $filename;
}