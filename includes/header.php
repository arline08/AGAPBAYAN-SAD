<?php

require_once __DIR__ . '/auth.php';
require_login();

$user = current_user();

if (empty($_SESSION['notifications_csrf'])) {
    $_SESSION['notifications_csrf'] = bin2hex(random_bytes(32));
}

$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = basename($_SERVER['PHP_SELF']);

$profileName = $user['name'] ?? 'User';
$profileRole = $user['role'] ?? 'User';
$profilePicture = $user['profile_picture'] ?? '';

$profileInitial = strtoupper(mb_substr($profileName, 0, 1, 'UTF-8'));

$profileNameSafe = htmlspecialchars($profileName, ENT_QUOTES, 'UTF-8');
$profileRoleSafe = htmlspecialchars(ucfirst($profileRole), ENT_QUOTES, 'UTF-8');
$profileInitialSafe = htmlspecialchars($profileInitial, ENT_QUOTES, 'UTF-8');
$pageTitleSafe = htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8');

$showProfilePicture = false;

if (!empty($profilePicture)) {
    $profilePicture = str_replace('\\', '/', $profilePicture);

    if (
        strpos($profilePicture, 'uploads/profile/') === 0 &&
        strpos($profilePicture, '..') === false
    ) {
        $profilePictureFile = dirname(__DIR__) . '/' . $profilePicture;
        $showProfilePicture = is_file($profilePictureFile);
    }
}

$workspaceLinks = [
    ['index.php', 'fa-grid-2', 'Dashboard'],
    ['health-reports.php', 'fa-notes-medical', 'Community Reports'],
    ['mapping.php', 'fa-map-location-dot', 'Illness Mapping'],
    ['inventory.php', 'fa-pills', 'Inventory'],
    ['services.php', 'fa-stethoscope', 'Health Services'],
    ['announcements.php', 'fa-bullhorn', 'Announcements'],
    ['reports.php', 'fa-chart-column', 'Reports'],
];

$adminLinks = [
    ['users.php', 'fa-users-gear', 'User Management'],
    ['settings.php', 'fa-gear', 'Settings'],
];

$csrfJson = json_encode(
    $_SESSION['notifications_csrf'],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= $pageTitleSafe ?> | AGAPBAYAN</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap"
        rel="stylesheet"
    >
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >
    <link rel="stylesheet" href="assets/css/style.css?v=20261206">

    <script>
        window.notificationCsrf = <?= $csrfJson ?>;
        window.APP_BASE_URL = '/AGAPBAYAN-SAD';
    </script>
    <script src="/AGAPBAYAN-SAD/assets/js/notifications.js" defer></script>
</head>

<body>
<a class="skip-link" href="#mainContent">Skip to content</a>

<div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Main sidebar">
        <a class="brand" href="index.php" aria-label="AGAPBAYAN home">
            <span class="brand-mark" aria-hidden="true">
                <i class="fa-solid fa-heart-pulse"></i>
            </span>

            <span class="brand-copy">
                <b>AGAPBAYAN</b>
                <small>COMMUNITY HEALTH</small>
            </span>
        </a>

        <p class="nav-label">Workspace</p>
        <nav class="side-nav" aria-label="Workspace">
            <?php foreach ($workspaceLinks as [$href, $icon, $label]): ?>
                <?php $isCurrent = $currentPage === $href; ?>
                <a
                    href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                    class="<?= $isCurrent ? 'active' : '' ?>"
                    <?= $isCurrent ? 'aria-current="page"' : '' ?>
                >
                    <i class="fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"
                       aria-hidden="true"></i>
                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <p class="nav-label nav-label-bottom">Administration</p>
        <nav class="side-nav" aria-label="Administration">
            <?php foreach ($adminLinks as [$href, $icon, $label]): ?>
                <?php $isCurrent = $currentPage === $href; ?>
                <a
                    href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                    class="<?= $isCurrent ? 'active' : '' ?>"
                    <?= $isCurrent ? 'aria-current="page"' : '' ?>
                >
                    <i class="fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"
                       aria-hidden="true"></i>
                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <a class="side-logout" href="logout.php">
            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
            <span>Sign out</span>
        </a>
    </aside>

    <main class="main-area" id="mainContent">
        <header class="topbar">
            <button
                class="icon-btn menu-toggle"
                id="menuToggle"
                type="button"
                aria-label="Toggle navigation"
                aria-controls="sidebar"
                aria-expanded="false"
            >
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>

            <nav class="breadcrumb" aria-label="Breadcrumb">
                <span>AGAPBAYAN</span>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <b aria-current="page"><?= $pageTitleSafe ?></b>
            </nav>

            <div class="top-actions">
                <div class="top-date">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <time id="todayDate"></time>
                </div>

                <div class="notification-wrapper" id="notificationWrapper">
                    <button
                        class="icon-btn notification-btn"
                        type="button"
                        id="notificationToggle"
                        aria-label="Open notifications"
                        aria-controls="notificationDropdown"
                        aria-expanded="false"
                    >
                        <i class="fa-regular fa-bell" aria-hidden="true"></i>
                        <span class="notification-badge" id="notificationBadge" hidden>0</span>
                    </button>

                    <section
                        class="notification-dropdown"
                        id="notificationDropdown"
                        aria-label="Notifications"
                        hidden
                    >
                        <div class="notification-header">
                            <div>
                                <h2>Notifications</h2>
                                <small id="notificationCount">Your latest updates</small>
                            </div>

                            <button
                                type="button"
                                id="markAllNotificationsRead"
                                class="notification-mark-all"
                            >
                                Mark all as read
                            </button>
                        </div>

                        <div
                            class="notification-list"
                            id="notificationList"
                            aria-live="polite"
                        >
                            <div class="notification-empty">
                                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                                <p>Loading notifications…</p>
                            </div>
                        </div>

                        <div class="notification-footer">
                            <a href="health-reports.php">View community reports</a>
                        </div>
                    </section>
                </div>

                <div class="profile">
                    <div class="avatar">
                        <?php if ($showProfilePicture): ?>
                            <img
                                src="<?= htmlspecialchars($profilePicture, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= $profileNameSafe ?>"
                                class="header-avatar-image"
                            >
                        <?php else: ?>
                            <span aria-label="<?= $profileNameSafe ?>">
                                <?= $profileInitialSafe ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="profile-info">
                        <b><?= $profileNameSafe ?></b>
                        <small><?= $profileRoleSafe ?></small>
                    </div>
                </div>
            </div>
        </header>

        <div class="page-content">