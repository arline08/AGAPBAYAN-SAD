
<?php

// Database connection
require_once __DIR__ . '/config/database.php';

// Page title
$pageTitle = 'Health Services';

// Fetch all health services
$rows = $pdo->query("
    SELECT *
    FROM health_services
    ORDER BY service_name
")->fetchAll();

// Page header
require_once __DIR__ . '/includes/header.php';

?>

<!-- Welcome Section -->
<section class="welcome-row">
    <div>
        <div class="eyebrow">PUBLIC HEALTH PROGRAMS</div>

        <h1>Health services</h1>

        <p>
        </p>
    </div>
</section>

<!-- Health Services Grid -->
<div class="service-grid">

    <?php foreach ($rows as $r): ?>

        <article class="panel service-card">

            <!-- Service Icon -->
            <span class="service-icon">
                <i class="fa-solid <?= htmlspecialchars($r['icon']) ?>"></i>
            </span>

            <!-- Service Details -->
            <h3>
                <?= htmlspecialchars($r['service_name']) ?>
            </h3>

            <p>
                <?= htmlspecialchars($r['description']) ?>
            </p>

            <!-- Service Schedule and Status -->
            <div class="service-meta">

                <span>
                    <i class="fa-regular fa-clock"></i>
                    <?= htmlspecialchars($r['schedule'] ?: 'Contact health center') ?>
                </span>

                <span class="status <?= strtolower($r['status']) ?>">
                    <?= htmlspecialchars($r['status']) ?>
                </span>

            </div>

        </article>

    <?php endforeach; ?>

</div>

<?php

// Page footer
require_once __DIR__ . '/includes/footer.php';

?>
