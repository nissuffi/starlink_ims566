<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/profile_helpers.php';
/* =========================================
   SECURITY
========================================= */
requireVendorLogin();
/* =========================================
   LOAD USER AND PROFILE
========================================= */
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
$profile = getVendorProfile(
    $pdo,
    (int) $_SESSION['user_id']
);
$vendorId =
    (int) ($profile['vendor_id'] ?? 0);
/* =========================================
   STATISTICS
========================================= */
$statistics = getVendorStatistics(
    $pdo,
    $vendorId
);
$activeDuration = getActiveDuration(
    $profile['created_at']
    ??
    $profile['user_created_at']
    ??
    null
);
/* =========================================
   COMPLETION
========================================= */
$completion =
    getProfileCompletion($profile);
/* =========================================
   SAFE IMAGE VALUES
========================================= */
$profilePhoto = profileImageUrl(
    $profile['profile_photo'] ?? null
);
$businessLogo = profileImageUrl(
    $profile['business_logo'] ?? null
);
$coverPhoto = profileImageUrl(
    $profile['business_cover_photo'] ?? null
);
/* =========================================
   OTHER VALUES
========================================= */
$fullName =
    $profile['full_name']
    ?? 'Vendor';
$vendorInitial =
    strtoupper(substr($fullName, 0, 1));
$businessName =
    $profile['business_name']
    ?? 'Unnamed Business';
$businessStatus =
    $profile['business_status']
    ?? 'active';
/* =========================================
   PAGE SETTINGS
========================================= */
$pageTitle = 'Business Profile';
$activePage = 'profile';
$hideTopHeader = true;
$extraHead = '
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>
';
include 'includes/vendor_header.php';
?>
<!-- =========================================
     UTILITY BAR
========================================= -->
<div class="profile-utility">
    <button
        type="button"
        class="menu-toggle profile-menu-toggle"
        id="menuToggle"
        aria-label="Open menu"
    >
        <i class="fa-solid fa-bars"></i>
    </button>
<a
        href="index.php"
        class="profile-back-link"
    >
        <i class="fa-solid fa-arrow-left"></i>
        <span>Dashboard</span>
    </a>
<span class="profile-utility-title">
        Business Profile
    </span>
</div>
<?php if (isset($_GET['updated'])): ?>
    <div class="profile-success-message">
        <i class="fa-solid fa-circle-check"></i>
        <span>
            Business profile updated successfully.
        </span>
    </div>
<?php endif; ?>
<!-- =========================================
     BUSINESS COVER
========================================= -->
<section
    class="
        business-cover
        <?php
        echo empty($coverPhoto)
            ? 'business-cover-fallback'
            : '';
        ?>
    "
    <?php if (!empty($coverPhoto)): ?>
        style="
            background-image:
            linear-gradient(
                180deg,
                rgba(15, 23, 42, 0.05),
                rgba(15, 23, 42, 0.50)
            ),
            url('<?php echo e($coverPhoto); ?>');
        "
    <?php endif; ?>
>
<?php if (empty($coverPhoto)): ?>
        <div class="cover-fallback-content">
            <i class="fa-solid fa-store"></i>
            <span>
                No business cover photo
            </span>
        </div>
    <?php endif; ?>
<div class="cover-top-actions">
        <a
            href="edit_profile.php"
            class="profile-edit-button"
        >
            <i class="fa-solid fa-pen"></i>
            Edit Profile
        </a>
    </div>
</section>
<!-- =========================================
     PROFILE IDENTITY
========================================= -->
<section class="profile-identity-card">
<!-- Vendor Photo -->
    <div class="profile-avatar-container">
        <div class="profile-main-avatar">
            <?php if (!empty($profilePhoto)): ?>
                <img
                    src="<?php echo e($profilePhoto); ?>"
                    alt="Vendor Profile Photo"
                >
            <?php else: ?>
                <span>
                    <?php echo e($vendorInitial); ?>
                </span>
            <?php endif; ?>
    </div>
<!-- Main Information -->
    <div class="profile-identity-info">
        <p class="profile-owner-name">
            <?php echo e($fullName); ?>
        </p>
        <h1>
            <?php echo e($businessName); ?>
        </h1>
<div class="profile-meta-list">
            <span>
                <i class="fa-solid fa-tag"></i>
                <?php
                echo e(
                    $profile['business_category']
                    ?? 'Category not provided'
                );
                ?>
            </span>
<span>
                <i class="fa-solid fa-location-dot"></i>
                <?php
                echo e(
                    $profile['business_address']
                    ?? 'Location not provided'
                );
                ?>
            </span>
        </div>
<div
            class="
                business-status-badge
                status-<?php echo e($businessStatus); ?>
            "
        >
            <span></span>
            <?php
            echo e(ucfirst($businessStatus));
            ?>
            Vendor
        </div>
    </div>
</section>
<!-- =========================================
     STATISTICS
========================================= -->
<section class="profile-statistics">
<div class="profile-stat-card">
        <div class="profile-stat-icon products">
            <i class="fa-solid fa-box-open"></i>
        </div>
        <div>
            <strong>
                <?php
                echo number_format(
                    $statistics['products']
                );
                ?>
            </strong>
            <span>Products</span>
        </div>
    </div>
<div class="profile-stat-card">
        <div class="profile-stat-icon orders">
            <i class="fa-solid fa-bag-shopping"></i>
        </div>
        <div>
            <strong>
                <?php
                echo number_format(
                    $statistics['orders']
                );
                ?>
            </strong>
            <span>Orders</span>
        </div>
    </div>
<div class="profile-stat-card">
        <div class="profile-stat-icon rating">
            <i class="fa-solid fa-star"></i>
        </div>
        <div>
            <strong>
                <?php
                if ($statistics['reviews'] > 0) {
                    echo number_format(
                        $statistics['rating'],
                        1
                    );
                } else {
                    echo '—';
                }
                ?>
            </strong>
            <span>
                Rating
                <?php if ($statistics['reviews'] > 0): ?>
                    ·
                    <?php
                    echo number_format(
                        $statistics['reviews']
                    );
                    ?>
                    reviews
                <?php endif; ?>
            </span>
        </div>
    </div>
<div class="profile-stat-card">
        <div class="profile-stat-icon years">
            <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div>
            <strong>
                <?php echo e($activeDuration); ?>
            </strong>
            <span>Active</span>
        </div>
    </div>
</section>
<!-- =========================================
     CONTENT
========================================= -->
<section class="profile-content-grid">
<!-- About -->
    <div class="profile-card profile-about-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon">
                    <i class="fa-solid fa-circle-info"></i>
                </span>
                <div>
                    <h2>About the Business</h2>
                    <p>
                        Business description and background
                    </p>
                </div>
            </div>
        </div>
<p class="business-description">
            <?php
            echo nl2br(
                e(
                    $profile['business_description']
                    ??
                    'No business description has been added yet.'
                )
            );
            ?>
        </p>
    </div>
<!-- Completion -->
    <div class="profile-card completion-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon warm">
                    <i class="fa-solid fa-list-check"></i>
                </span>
                <div>
                    <h2>Profile Completion</h2>
                    <p>
                        Complete your public business profile
                    </p>
                </div>
            </div>
        </div>
<div class="completion-percentage">
            <strong>
                <?php
                echo $completion['percentage'];
                ?>%
            </strong>
            <span>Complete</span>
        </div>
<div class="completion-progress">
            <div
                style="
                    width:
                    <?php
                    echo $completion['percentage'];
                    ?>%;
                "
            ></div>
        </div>
<?php if (!empty($completion['missing'])): ?>
            <div class="missing-profile-items">
                <p>
                    Complete your profile by adding:
                </p>
                <?php
                foreach (
                    array_slice(
                        $completion['missing'],
                        0,
                        4
                    )
                    as $missingItem
                ):
                ?>
                    <span>
                        <i class="fa-solid fa-plus"></i>
                        <?php echo e($missingItem); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="profile-complete-message">
                <i class="fa-solid fa-circle-check"></i>
                Your profile is complete.
            </div>
        <?php endif; ?>
    </div>
<!-- Business Information -->
    <div class="profile-card profile-information-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon green">
                    <i class="fa-solid fa-building"></i>
                </span>
                <div>
                    <h2>Business Information</h2>
                    <p>
                        Public contact and operating information
                    </p>
                </div>
            </div>
        </div>
<div class="business-information-list">
<div>
                <span class="information-icon">
                    <i class="fa-solid fa-phone"></i>
                </span>
                <div>
                    <small>Business Phone</small>
                    <strong>
                        <?php
                        echo e(
                            $profile['business_phone']
                            ?? 'Not provided'
                        );
                        ?>
                    </strong>
                </div>
            </div>
<div>
                <span class="information-icon">
                    <i class="fa-solid fa-envelope"></i>
                </span>
                <div>
                    <small>Business Email</small>
                    <strong>
                        <?php
                        echo e(
                            $profile['business_email']
                            ?? 'Not provided'
                        );
                        ?>
                    </strong>
                </div>
            </div>
<div>
                <span class="information-icon">
                    <i class="fa-solid fa-clock"></i>
                </span>
                <div>
                    <small>Operating Hours</small>
                    <strong>
                        <?php
                        echo e(
                            formatOperatingHours(
                                $profile['opening_time']
                                ?? null,
                                $profile['closing_time']
                                ?? null
                            )
                        );
                        ?>
                    </strong>
                </div>
            </div>
<div>
                <span class="information-icon">
                    <i class="fa-solid fa-store"></i>
                </span>
                <div>
                    <small>Business Status</small>
                    <strong>
                        <?php
                        echo e(
                            ucfirst($businessStatus)
                        );
                        ?>
                    </strong>
                </div>
            </div>
        </div>
    </div>
<!-- Location -->
    <div class="profile-card location-profile-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon location">
                    <i class="fa-solid fa-location-dot"></i>
                </span>
                <div>
                    <h2>Business Location</h2>
                    <p>
                        Public business address and map
                    </p>
                </div>
            </div>
        </div>
<div class="profile-address-display">
            <i class="fa-solid fa-location-dot"></i>
            <p>
                <?php
                echo e(
                    $profile['business_address']
                    ??
                    'No business address has been added yet.'
                );
                ?>
            </p>
        </div>
<div
            id="businessMap"
            class="business-profile-map"
        ></div>
    </div>
</section>

<!-- Bank Settlement Details Card -->
<div class="profile-card profile-information-card">
    <div class="profile-card-heading">
        <div>
            <span class="profile-card-icon warm">
                <i class="fa-solid fa-credit-card"></i>
            </span>
            <div>
                <h2>Bank Payout Details</h2>
                <p>Saved merchant bank account credentials for withdrawals</p>
            </div>
        </div>
    </div>
    <div class="business-information-list">
        <div>
            <span class="information-icon">
                <i class="fa-solid fa-building-columns text-primary-500"></i>
            </span>
            <div>
                <small>Bank Name</small>
                <strong><?php echo htmlspecialchars($profile['bank_name'] ?? 'Not Set'); ?></strong>
            </div>
        </div>
        
        <div>
            <span class="information-icon">
                <i class="fa-solid fa-money-check text-primary-500"></i>
            </span>
            <div>
                <small>Bank Account Number</small>
                <strong><?php echo htmlspecialchars($profile['bank_account_no'] ?? 'Not Set'); ?></strong>
            </div>
        </div>
        
        <div>
            <span class="information-icon">
                <i class="fa-solid fa-user-tie text-primary-500"></i>
            </span>
            <div>
                <small>Account Holder Name</small>
                <strong><?php echo htmlspecialchars($profile['bank_account_holder'] ?? 'Not Set'); ?></strong>
            </div>
        </div>
    </div>
</div>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
></script>
<script>
const latitude =
    <?php
    echo !empty($profile['latitude'] ?? null)
        ? json_encode(
            (float) $profile['latitude']
        )
        : 'null';
    ?>;
const longitude =
    <?php
    echo !empty($profile['longitude'] ?? null)
        ? json_encode(
            (float) $profile['longitude']
        )
        : 'null';
    ?>;
const address =
    <?php
    echo json_encode(
        $profile['business_address']
        ?? ''
    );
    ?>;
const businessName =
    <?php
    echo json_encode($businessName);
    ?>;
const defaultLatitude = 4.2105;
const defaultLongitude = 101.9758;
const map = L.map('businessMap').setView(
    [
        latitude ?? defaultLatitude,
        longitude ?? defaultLongitude
    ],
    latitude !== null ? 15 : 6
);
L.tileLayer(
    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    {
        maxZoom: 19
    }
).addTo(map);
function addMarker(lat, lng) {
    L.marker([lat, lng])
        .addTo(map)
        .bindPopup(
            '<strong>' +
            businessName +
            '</strong><br>' +
            address
        )
        .openPopup();
    map.setView([lat, lng], 15);
}
if (
    latitude !== null &&
    longitude !== null
) {
    addMarker(
        latitude,
        longitude
    );
} else if (address.trim() !== '') {
    fetch(
        'https://nominatim.openstreetmap.org/search' +
        '?format=json' +
        '&limit=1' +
        '&countrycodes=my' +
        '&q=' +
        encodeURIComponent(address)
    )
    .then(response => response.json())
    .then(data => {
        if (data.length > 0) {
            addMarker(
                parseFloat(data[0].lat),
                parseFloat(data[0].lon)
            );
        }
    });
}
</script>
<?php
include 'includes/vendor_footer.php';
?>