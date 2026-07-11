<?php
session_start();

require_once __DIR__ . '/config/config.php';

/* =====================================================
   REDIRECT ONLY A COMPLETE VALID SESSION
===================================================== */
if (
    isset($_SESSION['user_id']) &&
    isset($_SESSION['role'])
) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            exit();
        case 'vendor':
            header('Location: vendor/dashboard.php');
            exit();
        case 'buyer':
            header('Location: buyer/marketplace.php');
            exit();
    }
}

/* =====================================================
   REMOVE INCOMPLETE SESSION
===================================================== */
if (
    isset($_SESSION['user_id']) &&
    !isset($_SESSION['role'])
) {
    session_unset();
    session_destroy();
    session_start();
}

$error = '';

// If user already logged in, redirect based on role
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === "admin") {
        header("Location: admin/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === "vendor") {
        header("Location: vendor/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === "buyer") {
        header("Location: buyer/marketplace.php");
        exit();
    }
}

// When login form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";
    } else {
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ":email" => $email
        ]);
        $user = $stmt->fetch();

        if (
            $user &&
            (
                password_verify($password, $user['password']) ||
                $password === $user['password']
            )
        ) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['phone'] = $user['phone'];

            if ($user['role'] === "admin") {
                header("Location: admin/dashboard.php");
                exit();
            } elseif ($user['role'] === "vendor") {
                header("Location: vendor/dashboard.php");
                exit();
            } elseif ($user['role'] === "buyer") {
                header("Location: buyer/marketplace.php");
                exit();
            } else {
                $error = "Invalid user role.";
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | Starlink</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- CSS file -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h1>Starlink</h1>
            <p class="subtitle">Centralized Food Vendor Platform</p>

            <?php if (!empty($error)): ?>
                <div class="error-box">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input 
                        type="email" 
                        name="email" 
                        placeholder="Enter your email"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div style="position: relative;">
                        <input 
                            type="password" 
                            name="password" 
                            id="passwordInput"
                            placeholder="Enter your password"
                            required
                            style="width: 100%; padding-right: 40px;"
                        >
                        <button 
                            type="button" 
                            id="togglePassword" 
                            style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #64748b; font-size: 16px; display: flex; align-items: center; justify-content: center;"
                        >
                            <i class="fa-solid fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-btn">
                    Login
                </button>
            </form>

            <div class="login-note">
                <p>Don't have an account? <a href="register.php" style="color: #4f46e5; font-weight: 700; text-decoration: none;">Register here</a></p>
                <p style="margin-top: 6px; font-size: 12px; color: #94a3b8;">Login as admin, vendor, or user.</p>
            </div>
        </div>
    </div>
    <script>
    const passwordInput = document.getElementById('passwordInput');
    const togglePassword = document.getElementById('togglePassword');
    const eyeIcon = document.getElementById('eyeIcon');

    togglePassword.addEventListener('click', function () {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        if (type === 'password') {
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        } else {
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        }
    });
    </script>
</body>
</html>