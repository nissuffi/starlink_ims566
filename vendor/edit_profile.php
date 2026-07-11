<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/includes/profile_helpers.php';
/* =========================================
   SECURITY
========================================= */
requireVendorLogin();
/* =========================================
   CSRF TOKEN
========================================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}
/* =========================================
   GET USER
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
$errors = [];
/* =========================================
   SAVE PROFILE
========================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
/* CSRF Check */
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {
        $errors[] =
            'Invalid form request. Please refresh and try again.';
    }
/* Form Values */
    $fullName =
        trim($_POST['full_name'] ?? '');
    $businessName =
        trim($_POST['business_name'] ?? '');
    $businessCategory =
        trim($_POST['business_category'] ?? '');
    $businessPhone =
        trim($_POST['business_phone'] ?? '');
    $businessEmail =
        trim($_POST['business_email'] ?? '');
    $businessAddress =
        trim($_POST['business_address'] ?? '');
    $businessDescription =
        trim($_POST['business_description'] ?? '');
    $openingTime =
        trim($_POST['opening_time'] ?? '');
    $closingTime =
        trim($_POST['closing_time'] ?? '');
    $businessStatus =
        trim($_POST['business_status'] ?? 'active');
    $latitude =
        trim($_POST['latitude'] ?? '');
    $longitude =
        trim($_POST['longitude'] ?? '');
    $bankName =
        trim($_POST['bank_name'] ?? '');
    $bankAccountNo =
        trim($_POST['bank_account_no'] ?? '');
    $bankAccountHolder =
        trim($_POST['bank_account_holder'] ?? '');
/* Validation */
    if ($fullName === '') {
        $errors[] =
            'Vendor name is required.';
    }
    if ($businessName === '') {
        $errors[] =
            'Business name is required.';
    }
    if (
        $businessEmail !== '' &&
        !filter_var(
            $businessEmail,
            FILTER_VALIDATE_EMAIL
        )
    ) {
        $errors[] =
            'Please enter a valid business email.';
    }
    if (
        !in_array(
            $businessStatus,
            ['active', 'inactive'],
            true
        )
    ) {
        $businessStatus = 'active';
    }
/* Save */
    if (empty($errors)) {
        try {
            $newProfilePhoto =
                saveProfileImage(
                    'profile_photo',
                    'profile'
                );
            $newBusinessLogo =
                saveProfileImage(
                    'business_logo',
                    'logos'
                );
            $newCoverPhoto =
                saveProfileImage(
                    'business_cover_photo',
                    'covers',
                    8388608
                );
/*
             * IMPORTANT:
             * ?? prevents undefined array warnings.
             */
            $profilePhotoPath =
                $newProfilePhoto
                ??
                ($profile['profile_photo'] ?? null);
$businessLogoPath =
                $newBusinessLogo
                ??
                ($profile['business_logo'] ?? null);
$coverPhotoPath =
                $newCoverPhoto
                ??
                (
                    $profile['business_cover_photo']
                    ?? null
                );
$pdo->beginTransaction();
/* Update User */
            $stmt = $pdo->prepare(
                "
                UPDATE users
                SET full_name = :full_name
                WHERE user_id = :user_id
                "
            );
            $stmt->execute([
                ':full_name' =>
                    $fullName,
                ':user_id' =>
                    $_SESSION['user_id']
            ]);
/* Update Vendor */
            $stmt = $pdo->prepare(
                "
                UPDATE vendors
                SET
                    business_name =
                        :business_name,
                    business_category =
                        :business_category,
                    business_phone =
                        :business_phone,
                    business_email =
                        :business_email,
                    business_address =
                        :business_address,
                    business_description =
                        :business_description,
                    opening_time =
                        :opening_time,
                    closing_time =
                        :closing_time,
                    business_status =
                        :business_status,
                    business_logo =
                        :business_logo,
                    business_cover_photo =
                        :business_cover_photo,
                    profile_photo =
                        :profile_photo,
                    latitude =
                        :latitude,
                    longitude =
                        :longitude,
                    bank_name =
                        :bank_name,
                    bank_account_no =
                        :bank_account_no,
                    bank_account_holder =
                        :bank_account_holder
                WHERE user_id =
                    :user_id
                "
            );
$stmt->execute([
                ':business_name' =>
                    $businessName,
                ':business_category' =>
                    $businessCategory ?: null,
                ':business_phone' =>
                    $businessPhone ?: null,
                ':business_email' =>
                    $businessEmail ?: null,
                ':business_address' =>
                    $businessAddress ?: null,
                ':business_description' =>
                    $businessDescription ?: null,
                ':opening_time' =>
                    $openingTime ?: null,
                ':closing_time' =>
                    $closingTime ?: null,
                ':business_status' =>
                    $businessStatus,
                ':business_logo' =>
                    $businessLogoPath,
                ':business_cover_photo' =>
                    $coverPhotoPath,
                ':profile_photo' =>
                    $profilePhotoPath,
                ':latitude' =>
                    $latitude !== ''
                    ? $latitude
                    : null,
                ':longitude' =>
                    $longitude !== ''
                    ? $longitude
                    : null,
                ':bank_name' =>
                    $bankName ?: null,
                ':bank_account_no' =>
                    $bankAccountNo ?: null,
                ':bank_account_holder' =>
                    $bankAccountHolder ?: null,
                ':user_id' =>
                    $_SESSION['user_id']
            ]);
$pdo->commit();
$_SESSION['full_name'] =
                $fullName;
header(
                'Location: profile.php?updated=1'
            );
            exit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] =
                'Unable to update profile: ' .
                $error->getMessage();
        }
    }
}
/* =========================================
   REFRESH DATA
========================================= */
$profile = getVendorProfile(
    $pdo,
    (int) $_SESSION['user_id']
);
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
   PAGE SETTINGS
========================================= */
$pageTitle = 'Edit Business Profile';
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
<div class="profile-utility">
    <button
        type="button"
        class="menu-toggle profile-menu-toggle"
        id="menuToggle"
    >
        <i class="fa-solid fa-bars"></i>
    </button>
<a
        href="profile.php"
        class="profile-back-link"
    >
        <i class="fa-solid fa-arrow-left"></i>
        <span>
            Profile
        </span>
    </a>
<span class="profile-utility-title">
        Edit Business Profile
    </span>
</div>
<?php if (!empty($errors)): ?>
    <div class="profile-error-message">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div>
            <strong>
                Please fix the following:
            </strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li>
                        <?php echo e($error); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>
<form
    method="POST"
    enctype="multipart/form-data"
>
<input
        type="hidden"
        name="csrf_token"
        value="<?php
        echo e($_SESSION['csrf_token']);
        ?>"
    >
<!-- Images -->
    <section class="profile-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon warm">
                    <i class="fa-solid fa-images"></i>
                </span>
                <div>
                    <h2>Profile Images</h2>
                    <p>
                        Cover photo and owner profile photo
                    </p>
                </div>
            </div>
        </div>
<div class="business-edit-grid">
<div class="profile-edit-field">
                <label>
                    Business Cover Photo
                </label>
                <?php if ($coverPhoto): ?>
                    <img
                        src="<?php echo e($coverPhoto); ?>"
                        alt="Cover"
                        style="
                            width: 100%;
                            height: 180px;
                            object-fit: cover;
                            border-radius: 15px;
                            margin-bottom: 10px;
                        "
                    >
                <?php endif; ?>
                <input
                    type="file"
                    name="business_cover_photo"
                    accept=".jpg,.jpeg,.png,.webp"
                >
            </div>
<div class="profile-edit-field">
                <label>
                    Vendor Profile Photo
                </label>
                <?php if ($profilePhoto): ?>
                    <img
                        src="<?php echo e($profilePhoto); ?>"
                        alt="Profile"
                        style="
                            width: 110px;
                            height: 110px;
                            object-fit: cover;
                            border-radius: 50%;
                            margin-bottom: 10px;
                        "
                    >
                <?php endif; ?>
                <input
                    type="file"
                    name="profile_photo"
                    accept=".jpg,.jpeg,.png,.webp"
                >
            </div>

            <div class="profile-edit-field">
                <label>
                    Business Brand Logo (Shown to Buyers)
                </label>
                <?php if ($businessLogo): ?>
                    <img
                        src="<?php echo e($businessLogo); ?>"
                        alt="Business Logo"
                        style="
                            width: 110px;
                            height: 110px;
                            object-fit: cover;
                            border-radius: 15px;
                            margin-bottom: 10px;
                        "
                    >
                <?php endif; ?>
                <input
                    type="file"
                    name="business_logo"
                    accept=".jpg,.jpeg,.png,.webp"
                >
            </div>
        </div>
    </section>
<!-- Identity -->
    <section class="profile-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon">
                    <i class="fa-solid fa-id-card"></i>
                </span>
                <div>
                    <h2>Business Identity</h2>
                    <p>
                        Vendor and business information
                    </p>
                </div>
            </div>
        </div>
<div class="business-edit-grid">
<div class="profile-edit-field">
                <label>
                    Vendor Full Name
                </label>
                <input
                    type="text"
                    name="full_name"
                    value="<?php
                    echo e(
                        $profile['full_name']
                        ?? ''
                    );
                    ?>"
                    required
                >
            </div>
<div class="profile-edit-field">
                <label>
                    Business Name
                </label>
                <input
                    type="text"
                    name="business_name"
                    value="<?php
                    echo e(
                        $profile['business_name']
                        ?? ''
                    );
                    ?>"
                    required
                >
            </div>
<div class="profile-edit-field">
                <label>
                    Business Category
                </label>
                <input
                    type="text"
                    name="business_category"
                    value="<?php
                    echo e(
                        $profile['business_category']
                        ?? ''
                    );
                    ?>"
                    placeholder="Example: Bakery & Desserts"
                >
            </div>
<div class="profile-edit-field">
                <label>
                    Business Status
                </label>
                <select name="business_status">
                    <option
                        value="active"
                        <?php
                        echo (
                            ($profile['business_status']
                            ?? 'active')
                            === 'active'
                        )
                            ? 'selected'
                            : '';
                        ?>
                    >
                        Active
                    </option>
                    <option
                        value="inactive"
                        <?php
                        echo (
                            ($profile['business_status']
                            ?? '')
                            === 'inactive'
                        )
                            ? 'selected'
                            : '';
                        ?>
                    >
                        Inactive
                    </option>
                </select>
            </div>
        </div>
    </section>
<!-- Contact and Hours -->
    <section class="profile-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon green">
                    <i class="fa-solid fa-address-book"></i>
                </span>
                <div>
                    <h2>Contact & Operating Hours</h2>
                    <p>
                        Information visible to customers
                    </p>
                </div>
            </div>
        </div>
<div class="business-edit-grid">
<div class="profile-edit-field">
                <label>
                    Business Phone
                </label>
                <input
                    type="text"
                    name="business_phone"
                    value="<?php
                    echo e(
                        $profile['business_phone']
                        ?? ''
                    );
                    ?>"
                >
            </div>
<div class="profile-edit-field">
                <label>
                    Business Email
                </label>
                <input
                    type="email"
                    name="business_email"
                    value="<?php
                    echo e(
                        $profile['business_email']
                        ?? ''
                    );
                    ?>"
                >
            </div>
<div class="profile-edit-field">
                <label>
                    Opening Time
                </label>
                <input
                    type="time"
                    name="opening_time"
                    value="<?php
                    echo e(
                        !empty(
                            $profile['opening_time']
                            ?? null
                        )
                            ? substr(
                                $profile['opening_time'],
                                0,
                                5
                            )
                            : ''
                    );
                    ?>"
                >
            </div>
<div class="profile-edit-field">
                <label>
                    Closing Time
                </label>
                <input
                    type="time"
                    name="closing_time"
                    value="<?php
                    echo e(
                        !empty(
                            $profile['closing_time']
                            ?? null
                        )
                            ? substr(
                                $profile['closing_time'],
                                0,
                                5
                            )
                            : ''
                    );
                    ?>"
                >
            </div>
        </div>
    </section>
<!-- Description -->
    <section class="profile-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon warm">
                    <i class="fa-solid fa-file-lines"></i>
                </span>
                <div>
                    <h2>About the Business</h2>
                    <p>
                        Describe your food business
                    </p>
                </div>
            </div>
        </div>
<div class="profile-edit-field">
            <label>
                Business Description
            </label>
            <textarea
                name="business_description"
                placeholder="Tell customers about your business..."
            ><?php
            echo e(
                $profile['business_description']
                ?? ''
            );
            ?></textarea>
        </div>
    </section>
<!-- Location -->
    <section class="profile-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon location">
                    <i class="fa-solid fa-location-dot"></i>
                </span>
                <div>
                    <h2>Business Location</h2>
                    <p>
                        Address and exact map position
                    </p>
                </div>
            </div>
        </div>
<div class="profile-edit-field">
            <label>
                Business Address
            </label>
            <textarea
                name="business_address"
                id="businessAddress"
                placeholder="Enter complete business address"
            ><?php
            echo e(
                $profile['business_address']
                ?? ''
            );
            ?></textarea>
        </div>
<button
            type="button"
            class="map-search-button"
            id="searchAddressButton"
        >
            <i class="fa-solid fa-magnifying-glass-location"></i>
            Find Address on Map
        </button>
<p class="map-edit-help">
            Search the address, click anywhere on the map,
            or drag the marker to choose the exact location.
        </p>
<input
            type="hidden"
            name="latitude"
            id="latitude"
            value="<?php
            echo e(
                $profile['latitude']
                ?? ''
            );
            ?>"
        >
<input
            type="hidden"
            name="longitude"
            id="longitude"
            value="<?php
            echo e(
                $profile['longitude']
                ?? ''
            );
            ?>"
        >
<div
            id="businessMap"
            class="business-profile-map"
        ></div>
    </section>
    
    <!-- Bank Settlement Details Card -->
    <section class="profile-card">
        <div class="profile-card-heading">
            <div>
                <span class="profile-card-icon warm">
                    <i class="fa-solid fa-credit-card"></i>
                </span>
                <div>
                    <h2>Bank Payout Details</h2>
                    <p>Enter bank credentials where your wallet withdrawals will be processed.</p>
                </div>
            </div>
        </div>
        <div class="business-edit-grid">
            <div class="profile-edit-field">
                <label>Bank Name</label>
                <input type="text" name="bank_name" placeholder="e.g. Maybank, CIMB Clicks, Public Bank" value="<?php echo htmlspecialchars($profile['bank_name'] ?? ''); ?>">
            </div>
            <div class="profile-edit-field">
                <label>Bank Account Number</label>
                <input type="text" name="bank_account_no" placeholder="e.g. 164012345678" value="<?php echo htmlspecialchars($profile['bank_account_no'] ?? ''); ?>">
            </div>
            <div class="profile-edit-field">
                <label>Account Holder Name</label>
                <input type="text" name="bank_account_holder" placeholder="e.g. Ali Bin Abu" value="<?php echo htmlspecialchars($profile['bank_account_holder'] ?? ''); ?>">
            </div>
        </div>
    </section>
    
    <!-- Save Bar -->
    <div class="profile-save-bar">
        <div>
            <strong>
                Save your profile changes
            </strong>
            <span>
                Changes will update your public business profile.
            </span>
        </div>
<div class="profile-save-actions">
            <a
                href="profile.php"
                class="profile-cancel-button"
            >
                Cancel
            </a>
<button
                type="submit"
                class="profile-save-button"
            >
                <i class="fa-solid fa-floppy-disk"></i>
                Save Changes
            </button>
        </div>
    </div>
</form>
<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
></script>
<script>
const savedLatitude =
    <?php
    echo !empty($profile['latitude'] ?? null)
        ? json_encode(
            (float) $profile['latitude']
        )
        : 'null';
    ?>;
const savedLongitude =
    <?php
    echo !empty($profile['longitude'] ?? null)
        ? json_encode(
            (float) $profile['longitude']
        )
        : 'null';
    ?>;
const defaultLatitude = 4.2105;
const defaultLongitude = 101.9758;
const map = L.map('businessMap').setView(
    [
        savedLatitude ?? defaultLatitude,
        savedLongitude ?? defaultLongitude
    ],
    savedLatitude !== null ? 15 : 6
);
L.tileLayer(
    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    {
        maxZoom: 19
    }
).addTo(map);
let marker = null;
function updateCoordinates(lat, lng) {
    document.getElementById('latitude').value =
        lat.toFixed(7);
    document.getElementById('longitude').value =
        lng.toFixed(7);
}
function setMarker(
    lat,
    lng,
    zoom = 16
) {
    if (marker) {
        marker.setLatLng([lat, lng]);
    } else {
        marker = L.marker(
            [lat, lng],
            {
                draggable: true
            }
        ).addTo(map);
marker.on('dragend', function () {
            const position =
                marker.getLatLng();
            updateCoordinates(
                position.lat,
                position.lng
            );
        });
    }
map.setView([lat, lng], zoom);
    updateCoordinates(lat, lng);
}
if (
    savedLatitude !== null &&
    savedLongitude !== null
) {
    setMarker(
        savedLatitude,
        savedLongitude,
        16
    );
}
map.on('click', function (event) {
    setMarker(
        event.latlng.lat,
        event.latlng.lng,
        map.getZoom()
    );
});
document
    .getElementById('searchAddressButton')
    .addEventListener(
        'click',
        async function () {
            const address =
                document
                    .getElementById('businessAddress')
                    .value
                    .trim();
if (!address) {
                alert(
                    'Please enter a business address first.'
                );
                return;
            }
try {
                const response = await fetch(
                    'https://nominatim.openstreetmap.org/search' +
                    '?format=json' +
                    '&limit=1' +
                    '&countrycodes=my' +
                    '&q=' +
                    encodeURIComponent(address)
                );
const data =
                    await response.json();
if (data.length === 0) {
                    alert(
                        'Address not found. Try a more complete address.'
                    );
                    return;
                }
setMarker(
                    parseFloat(data[0].lat),
                    parseFloat(data[0].lon),
                    16
                );
} catch (error) {
                alert(
                    'Unable to search the address right now.'
                );
            }
        }
    );
</script>
<?php
include 'includes/vendor_footer.php';
?>