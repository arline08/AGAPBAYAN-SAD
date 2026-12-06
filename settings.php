
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$pageTitle = 'Settings';
$userId = (int) current_user()['id'];

$success = '';
$error = '';

/* ==========================================
   HELPER FUNCTIONS
========================================== */

function agap_settings_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function agap_settings_delete_photo(?string $path): void
{
    if (
        !$path ||
        strpos($path, 'uploads/profile/') !== 0 ||
        strpos($path, '..') !== false
    ) {
        return;
    }

    $file = __DIR__ . DIRECTORY_SEPARATOR .
        str_replace('/', DIRECTORY_SEPARATOR, $path);

    if (is_file($file)) {
        @unlink($file);
    }
}

/* ==========================================
   CSRF TOKEN
========================================== */

if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

/* ==========================================
   FETCH USER DATA
========================================== */

$stmt = $pdo->prepare("
    SELECT id, name, email, role, password_hash, profile_picture
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

/* ==========================================
   HANDLE FORM SUBMISSIONS
========================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['settings_csrf'], $token)
    ) {

        $error = 'Your session request has expired. Please refresh the page.';

    } else {

        $action = $_POST['action'] ?? '';

        /* ======================================
           UPDATE PROFILE
        ====================================== */

        if ($action === 'update_profile') {

            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');

            $oldPhotoPath = $user['profile_picture'] ?? null;
            $newPhotoPath = null;

            if ($name === '' || $email === '') {

                $error = 'Please complete all required fields.';

            } elseif (
                mb_strlen($name, 'UTF-8') > 120 ||
                strlen($email) > 160
            ) {

                $error = 'Name or email exceeds the allowed length.';

            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

                $error = 'Please enter a valid email address.';
            }

            /* PROFILE PICTURE UPLOAD */

            if (
                !$error &&
                isset($_FILES['profile_picture']) &&
                $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $file = $_FILES['profile_picture'];

                if ($file['error'] !== UPLOAD_ERR_OK) {

                    $error = 'Image upload failed. Please try again.';

                } elseif ($file['size'] > 2 * 1024 * 1024) {

                    $error = 'Profile picture must not exceed 2 MB.';

                } elseif (!is_uploaded_file($file['tmp_name'])) {

                    $error = 'Invalid uploaded file.';

                } else {

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->file($file['tmp_name']);
                    $imageInfo = @getimagesize($file['tmp_name']);

                    if (
                        !isset($allowedTypes[$mimeType]) ||
                        !$imageInfo ||
                        $imageInfo['mime'] !== $mimeType
                    ) {

                        $error = 'Only JPG, PNG, and WEBP images are allowed.';

                    } else {

                        $uploadDir = __DIR__
                            . DIRECTORY_SEPARATOR . 'uploads'
                            . DIRECTORY_SEPARATOR . 'profile';

                        if (!is_dir($uploadDir)) {

                            if (
                                !mkdir($uploadDir, 0755, true) &&
                                !is_dir($uploadDir)
                            ) {
                                $error = 'Unable to create the profile folder.';
                            }
                        }

                        if (!$error && !is_writable($uploadDir)) {

                            $error = 'The profile folder is not writable. Check folder permissions.';
                        }

                        if (!$error) {

                            $extension = $allowedTypes[$mimeType];

                            $fileName = bin2hex(random_bytes(16))
                                . '.' . $extension;

                            $destination = $uploadDir
                                . DIRECTORY_SEPARATOR . $fileName;

                            if (move_uploaded_file($file['tmp_name'], $destination)) {

                                $newPhotoPath = 'uploads/profile/' . $fileName;

                            } else {

                                $error = 'Unable to save the profile picture.';
                            }
                        }
                    }
                }
            }

            /* SAVE PROFILE INFORMATION */

            if (!$error) {

                try {

                    $photoPath = $newPhotoPath ?: $oldPhotoPath;

                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET name = ?, email = ?, profile_picture = ?
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $name,
                        $email,
                        $photoPath,
                        $userId
                    ]);

                    $_SESSION['user']['name'] = $name;
                    $_SESSION['user']['email'] = $email;
                    $_SESSION['user']['profile_picture'] = $photoPath;

                    if (
                        $newPhotoPath &&
                        $oldPhotoPath &&
                        $oldPhotoPath !== $newPhotoPath
                    ) {
                        agap_settings_delete_photo($oldPhotoPath);
                    }

                    $success = 'Your profile details have been saved successfully.';

                } catch (PDOException $e) {

                    if ($newPhotoPath) {
                        agap_settings_delete_photo($newPhotoPath);
                    }

                    error_log($e->getMessage());

                    if ($e->getCode() === '23000') {

                        $error = 'This email address is already being used.';

                    } else {

                        $error = 'Unable to update your profile. Please try again.';
                    }
                }
            }

        }

        /* ======================================
           CHANGE PASSWORD
        ====================================== */

        elseif ($action === 'change_password') {

            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (
                !is_string($currentPassword) ||
                !is_string($newPassword) ||
                !is_string($confirmPassword)
            ) {

                $error = 'Invalid password input.';

            } elseif (
                $currentPassword === '' ||
                $newPassword === '' ||
                $confirmPassword === ''
            ) {

                $error = 'Please complete all password fields.';

            } elseif (strlen($newPassword) < 8) {

                $error = 'Your new password must be at least 8 characters.';

            } elseif ($newPassword !== $confirmPassword) {

                $error = 'The new password confirmation does not match.';

            } else {

                try {

                    /* GET LATEST PASSWORD HASH */

                    $checkStmt = $pdo->prepare("
                        SELECT password_hash
                        FROM users
                        WHERE id = ?
                        LIMIT 1
                    ");

                    $checkStmt->execute([$userId]);

                    $passwordData = $checkStmt->fetch(PDO::FETCH_ASSOC);

                    if (
                        !$passwordData ||
                        empty($passwordData['password_hash'])
                    ) {

                        $error = 'Unable to verify your current password.';

                    } elseif (
                        !password_verify(
                            $currentPassword,
                            $passwordData['password_hash']
                        )
                    ) {

                        $error = 'Your current password is incorrect.';

                    } elseif (
                        password_verify(
                            $newPassword,
                            $passwordData['password_hash']
                        )
                    ) {

                        $error = 'Your new password must be different from your current password.';

                    } else {

                        /* CREATE NEW PASSWORD HASH */

                        $newHash = password_hash(
                            $newPassword,
                            PASSWORD_DEFAULT
                        );

                        if ($newHash === false) {
                            throw new RuntimeException('Password hashing failed.');
                        }

                        /* UPDATE DATABASE */

                        $updateStmt = $pdo->prepare("
                            UPDATE users
                            SET password_hash = ?
                            WHERE id = ?
                        ");

                        $updateStmt->execute([
                            $newHash,
                            $userId
                        ]);

                        if ($updateStmt->rowCount() !== 1) {
                            throw new RuntimeException(
                                'Password update was not completed.'
                            );
                        }

                        $success = 'Your password has been changed successfully.';
                    }

                } catch (Throwable $e) {

                    error_log($e->getMessage());

                    $error = 'Unable to change your password. Please try again.';
                }
            }

        }

        /* ======================================
           INVALID ACTION
        ====================================== */

        else {

            $error = 'Invalid settings action.';
        }
    }

    /* REGENERATE CSRF TOKEN */

    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

/* ==========================================
   REFRESH USER DATA
========================================== */

$stmt = $pdo->prepare("
    SELECT id, name, email, role, profile_picture
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

/* UPDATE SESSION */

$_SESSION['user']['name'] = $user['name'];
$_SESSION['user']['email'] = $user['email'];
$_SESSION['user']['profile_picture'] = $user['profile_picture'];

$roleName = ucwords(str_replace('_', ' ', $user['role']));
$initial = strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'));

/* ==========================================
   PROFILE IMAGE
========================================== */

$profileImageExists = false;
$profileImageUrl = '';

if (
    !empty($user['profile_picture']) &&
    strpos($user['profile_picture'], 'uploads/profile/') === 0 &&
    strpos($user['profile_picture'], '..') === false
) {

    $imageFile = __DIR__ . DIRECTORY_SEPARATOR .
        str_replace('/', DIRECTORY_SEPARATOR, $user['profile_picture']);

    if (is_file($imageFile)) {

        $profileImageExists = true;

        $profileImageUrl = $user['profile_picture']
            . '?v=' . filemtime($imageFile);
    }
}

/* ==========================================
   HEADER
========================================== */

require_once __DIR__ . '/includes/header.php';
?>

<!-- ==========================================
     SETTINGS PAGE
========================================== -->

<div class="settings-page">

    <!-- STATUS MESSAGES -->

    <?php if ($success): ?>
        <div class="settings-alert settings-alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <span><?= agap_settings_escape($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="settings-alert settings-alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?= agap_settings_escape($error) ?></span>
        </div>
    <?php endif; ?>


    <!-- SETTINGS NAVIGATION -->

    <nav class="settings-tabs" aria-label="Settings sections">

        <a href="#details" class="settings-tab active" id="detailsTab">
            <i class="fa-regular fa-id-card"></i>
            <span>Details</span>
        </a>

        <button
            type="button"
            class="settings-tab"
            id="openSecurityModal"
        >
            <i class="fa-solid fa-shield-halved"></i>
            <span>Security</span>
        </button>

    </nav>


    <!-- PROFILE DETAILS -->

    <section class="settings-panel" id="details">

        <div class="settings-panel-heading">
            <div>
                <h2>Profile Details</h2>
                <p>You can change your profile details here seamlessly.</p>
            </div>
        </div>

        <form
            method="POST"
            enctype="multipart/form-data"
            id="profileForm"
            class="settings-main-form"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= agap_settings_escape($_SESSION['settings_csrf']) ?>"
            >

            <input type="hidden" name="action" value="update_profile">

            <!-- FULL NAME -->

            <div class="settings-field-row" id="personal">

                <div class="settings-field-description">
                    <label for="settingsName">Full Name</label>
                    <p>This is the name displayed on your AGAPBAYAN account.</p>
                </div>

                <div class="settings-field-control">

                    <input
                        type="text"
                        class="settings-input"
                        id="settingsName"
                        name="name"
                        value="<?= agap_settings_escape($user['name']) ?>"
                        maxlength="120"
                        autocomplete="name"
                        required
                    >

                </div>

            </div>

            <!-- EMAIL ADDRESS -->

            <div class="settings-field-row">

                <div class="settings-field-description">
                    <label for="settingsEmail">Email Address</label>
                    <p>Your registered email address for your account.</p>
                </div>

                <div class="settings-field-control">

                    <input
                        type="email"
                        class="settings-input"
                        id="settingsEmail"
                        name="email"
                        value="<?= agap_settings_escape($user['email']) ?>"
                        maxlength="160"
                        autocomplete="email"
                        required
                    >

                </div>

            </div>

            <!-- ACCOUNT ROLE -->

            <div class="settings-field-row">

                <div class="settings-field-description">
                    <label>Account Role</label>
                    <p>Your assigned role in the AGAPBAYAN system.</p>
                </div>

                <div class="settings-field-control">

                    <div class="settings-readonly-field">
                        <i class="fa-solid fa-user-shield"></i>

                        <?= agap_settings_escape($roleName) ?>

                        <span class="settings-role-tag">
                            Assigned role
                        </span>
                    </div>

                </div>

            </div>

            <!-- PROFILE PICTURE -->

            <div class="settings-field-row" id="profile">

                <div class="settings-field-description">
                    <label>Profile Picture</label>
                    <p>This is where people will see your actual face in the system.</p>

                    <span class="settings-field-hint">
                        JPG, PNG or WEBP · Maximum 2 MB
                    </span>
                </div>

                <div class="settings-field-control">

                    <div class="settings-photo-upload-layout">

                        <div class="settings-photo-current">

                            <?php if ($profileImageExists): ?>

                                <img
                                    src="<?= agap_settings_escape($profileImageUrl) ?>"
                                    alt="Current profile picture"
                                    id="settingsPhotoPreview"
                                >

                            <?php else: ?>

                                <div
                                    class="settings-photo-initial"
                                    id="settingsPhotoInitial"
                                >
                                    <?= agap_settings_escape($initial) ?>
                                </div>

                                <img
                                    src=""
                                    alt="Profile picture preview"
                                    id="settingsPhotoPreview"
                                    class="settings-photo-preview-hidden"
                                >

                            <?php endif; ?>

                        </div>

                        <label
                            for="profilePicture"
                            class="settings-upload-dropzone"
                            id="settingsDropzone"
                        >

                            <span class="settings-upload-icon">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </span>

                            <strong>
                                Click here to upload your file or drag and drop
                            </strong>

                            <span>
                                Supported formats: JPG, PNG, WEBP (2 MB max)
                            </span>

                            <span
                                class="settings-upload-selected"
                                id="selectedFileName"
                            >
                                No file selected
                            </span>

                        </label>

                        <input
                            type="file"
                            name="profile_picture"
                            id="profilePicture"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            hidden
                        >

                    </div>

                </div>

            </div>

            <!-- SAVE PROFILE -->

            <div class="settings-form-footer">

                <span class="settings-save-note">
                    <i class="fa-solid fa-lock"></i>
                    Your account information is kept private.
                </span>

                <button type="submit" class="settings-save-button">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Save Changes
                </button>

            </div>

        </form>

    </section>


    <!-- SECURITY MODAL -->

    <div
        class="settings-modal-overlay"
        id="securityModal"
        aria-hidden="true"
    >

        <div
            class="settings-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="securityModalTitle"
        >

            <!-- MODAL HEADER -->

            <div class="settings-modal-header">

                <div>
                    <h2 id="securityModalTitle">
                        Password &amp; Security
                    </h2>

                    <p>
                        Update your account password securely.
                    </p>
                </div>

                <button
                    type="button"
                    class="settings-modal-close"
                    id="closeSecurityModal"
                    aria-label="Close"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>

            </div>

            <!-- PASSWORD FORM -->

            <form method="POST" class="settings-main-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= agap_settings_escape($_SESSION['settings_csrf']) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="change_password"
                >

                <div class="settings-modal-body">

                    <!-- CURRENT PASSWORD -->

                    <div class="settings-password-field">

                        <label for="currentPassword">
                            Current Password
                        </label>

                        <input
                            type="password"
                            class="settings-input"
                            id="currentPassword"
                            name="current_password"
                            autocomplete="current-password"
                            required
                        >

                    </div>

                    <!-- NEW PASSWORD -->

                    <div class="settings-password-field">

                        <label for="newPassword">
                            New Password
                        </label>

                        <input
                            type="password"
                            class="settings-input"
                            id="newPassword"
                            name="new_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <small>Use at least 8 characters.</small>

                    </div>

                    <!-- CONFIRM PASSWORD -->

                    <div class="settings-password-field">

                        <label for="confirmPassword">
                            Confirm New Password
                        </label>

                        <input
                            type="password"
                            class="settings-input"
                            id="confirmPassword"
                            name="confirm_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                    </div>

                </div>

                <!-- MODAL FOOTER -->

                <div class="settings-modal-footer">

                    <button
                        type="button"
                        class="settings-cancel-button"
                        id="cancelSecurityModal"
                    >
                        Cancel
                    </button>

                    <button type="submit" class="settings-save-button">
                        <i class="fa-solid fa-lock"></i>
                        Update Password
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- ==========================================
     SETTINGS JAVASCRIPT
========================================== -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    /* PROFILE IMAGE PREVIEW */

    const input = document.getElementById('profilePicture');
    const preview = document.getElementById('settingsPhotoPreview');
    const initial = document.getElementById('settingsPhotoInitial');
    const dropzone = document.getElementById('settingsDropzone');
    const fileName = document.getElementById('selectedFileName');

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    function previewFile(file) {

        if (!file || !input || !preview || !fileName) {
            return;
        }

        if (!allowedTypes.includes(file.type)) {
            alert('Please select a JPG, PNG, or WEBP image.');
            input.value = '';
            fileName.textContent = 'No file selected';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert('Profile picture must not exceed 2 MB.');
            input.value = '';
            fileName.textContent = 'No file selected';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {

            preview.src = event.target.result;

            preview.classList.remove('settings-photo-preview-hidden');

            if (initial) {
                initial.style.display = 'none';
            }
        };

        reader.readAsDataURL(file);

        fileName.textContent = file.name;
    }

    if (input && preview) {

        input.addEventListener('change', function () {
            previewFile(this.files[0]);
        });

    }

    /* DRAG AND DROP UPLOAD */

    if (dropzone && input) {

        ['dragenter', 'dragover'].forEach(function (eventName) {

            dropzone.addEventListener(eventName, function (event) {

                event.preventDefault();

                dropzone.classList.add('settings-dropzone-active');

            });

        });

        ['dragleave', 'drop'].forEach(function (eventName) {

            dropzone.addEventListener(eventName, function (event) {

                event.preventDefault();

                dropzone.classList.remove('settings-dropzone-active');

            });

        });

        dropzone.addEventListener('drop', function (event) {

            const files = event.dataTransfer.files;

            if (files.length > 0) {

                input.files = files;

                previewFile(files[0]);

            }

        });

    }

    /* SETTINGS TAB ACTIVE STATE */

    const tabs = document.querySelectorAll('.settings-tabs .settings-tab');

    tabs.forEach(function (tab) {

        tab.addEventListener('click', function () {

            tabs.forEach(function (item) {
                item.classList.remove('active');
            });

            this.classList.add('active');

        });

    });

    /* SECURITY MODAL */

    const securityModal = document.getElementById('securityModal');
    const openSecurity = document.getElementById('openSecurityModal');
    const closeSecurity = document.getElementById('closeSecurityModal');
    const cancelSecurity = document.getElementById('cancelSecurityModal');

    function openSecurityPopup() {

        if (!securityModal) {
            return;
        }

        securityModal.classList.add('show');
        securityModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

    }

    function closeSecurityPopup() {

        if (!securityModal) {
            return;
        }

        securityModal.classList.remove('show');
        securityModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';

    }

    if (openSecurity) {
        openSecurity.addEventListener('click', openSecurityPopup);
    }

    if (closeSecurity) {
        closeSecurity.addEventListener('click', closeSecurityPopup);
    }

    if (cancelSecurity) {
        cancelSecurity.addEventListener('click', closeSecurityPopup);
    }

    if (securityModal) {

        securityModal.addEventListener('click', function (event) {

            if (event.target === securityModal) {
                closeSecurityPopup();
            }

        });

    }

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closeSecurityPopup();
        }

    });

});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
