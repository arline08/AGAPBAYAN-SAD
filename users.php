
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

// Only admin can manage users
if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin only.');
}

$pageTitle = 'User Management';

$success = '';
$error = '';

// CSRF token
if (empty($_SESSION['users_csrf'])) {
    $_SESSION['users_csrf'] = bin2hex(random_bytes(32));
}

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['users_csrf'], $token)
    ) {
        $error = 'Invalid security token. Please refresh the page.';
    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            $error = 'Please complete all required fields.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';

        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';

        } elseif (!in_array($role, ['admin', 'health_worker', 'viewer'], true)) {
            $error = 'Invalid user role.';

        } else {

            try {

                $check = $pdo->prepare(
                    "SELECT id FROM users WHERE email = ? LIMIT 1"
                );
                $check->execute([$email]);

                if ($check->fetch()) {
                    $error = 'Email address is already registered.';

                } else {

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $pdo->prepare("
                        INSERT INTO users
                            (name, email, password_hash, role)
                        VALUES (?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $name,
                        $email,
                        $passwordHash,
                        $role
                    ]);

                    $success = 'User account created successfully.';

                    $_SESSION['users_csrf'] = bin2hex(random_bytes(32));
                }

            } catch (PDOException $e) {
                $error = 'Unable to create account. Please try again.';
            }
        }
    }
}

// Fetch system accounts
$rows = $pdo->query("
    SELECT id, name, email, role, created_at
    FROM users
    ORDER BY id
")->fetchAll();

require_once __DIR__ . '/includes/header.php';

?>

<section class="welcome-row">
    <div>
        <div class="eyebrow">ACCESS CONTROL</div>
        <h1>User management</h1>
        <p>Manage accounts authorized to access the administrative system.</p>
    </div>
</section>

<?php if ($success): ?>
    <div class="notice-banner">
        <i class="fa-solid fa-circle-check"></i>
        <div><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="notice-banner">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    </div>
<?php endif; ?>

<!-- ADD USER FORM -->
<div class="panel">

    <div class="panel-heading">
        <div>
            <h3>Add new user</h3>
            <p>Create an account with system access.</p>
        </div>
    </div>

    <form method="POST" action="users.php" class="form-grid">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['users_csrf'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="form-group">
            <label for="name">Full Name</label>
            <input
                type="text"
                id="name"
                name="name"
                maxlength="120"
                required
                placeholder="Enter full name"
            >
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="160"
                required
                placeholder="Enter email address"
            >
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                required
                placeholder="At least 8 characters"
            >
        </div>

        <div class="form-group">
            <label for="role">User Role</label>
            <select id="role" name="role" required>
                <option value="">Select role</option>
                <option value="admin">Admin</option>
                <option value="health_worker">Health Worker</option>
                <option value="viewer">Viewer</option>
            </select>
        </div>

        <div>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-user-plus"></i>
                Create User
            </button>
        </div>

    </form>

</div>

<!-- SYSTEM ACCOUNTS -->
<div class="panel">

    <div class="panel-heading">
        <div>
            <h3>System accounts</h3>
            <p>Authorized users</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">

            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Created</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="4">No user accounts found.</td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <b><?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?></b>
                            </td>

                            <td>
                                <?= htmlspecialchars($r['email'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <span class="status approved">
                                    <?= htmlspecialchars($r['role'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td>
                                <?= date('M d, Y', strtotime($r['created_at'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>

        </table>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
