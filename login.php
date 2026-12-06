
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect users who are already logged in
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Find user by email
    $stmt = $pdo->prepare("
        SELECT id, name, email, password_hash, role
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);

    $u = $stmt->fetch();

    // Verify user credentials
    if ($u && password_verify($password, $u['password_hash'])) {

        // Regenerate session ID for security
        session_regenerate_id(true);

        // Store authenticated user information
        $_SESSION['user'] = [
            'id'    => $u['id'],
            'name'  => $u['name'],
            'email' => $u['email'],
            'role'  => $u['role']
        ];

        // Redirect to dashboard
        header('Location: index.php');
        exit;

    } else {

        $error = 'Invalid email or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign in | AGAPBAYAN</title>

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@700;800&display=swap"
        rel="stylesheet"
    >

    <!-- Main Stylesheet -->
    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

</head>

<body class="login-body">

    <div class="login-wrap">

        <!-- Login Brand -->
        <div class="login-brand">

            <span class="brand-mark">
                <i class="fa-solid fa-heart-pulse"></i>
            </span>

            <b>AGAPBAYAN</b>

        </div>

        <!-- Login Card -->
        <div class="login-card">

            <div class="eyebrow">
                BARANGAY SAN FRANCISCO HEALTH CENTER
            </div>

            <h1>Welcome back</h1>

            <p>
                Sign in to manage community health information.
            </p>

            <!-- Error Message -->
            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>

            <!-- Login Form -->
            <form method="post">

                <!-- Email Address -->
                <label>Email address</label>

                <input
                    type="email"
                    name="email"
                    placeholder="name@example.com"
                    autocomplete="username"
                    required
                >

                <!-- Password -->
                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >

                <!-- Submit Button -->
                <button
                    class="btn btn-primary btn-full"
                    type="submit"
                >
                    Sign in
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

            </form>


        </div>

        <!-- Login Footer -->
        <small class="login-foot">
            Secure access for authorized health personnel only.
        </small>

    </div>

</body>

</html>
