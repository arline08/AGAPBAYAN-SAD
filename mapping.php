
<?php

// Database connection
require_once __DIR__ . '/config/database.php';

// Page title
$pageTitle = 'Illness Mapping';

// Fetch recent health reports
$rows = $pdo->query("
    SELECT
        id,
        report_type,
        area,
        description,
        created_at
    FROM health_reports
    ORDER BY created_at DESC
    LIMIT 100
")->fetchAll();

// Page header
require_once __DIR__ . '/includes/header.php';

?>

<!-- Welcome Section -->
<section class="welcome-row">
    <div>
        <div class="eyebrow">GEOGRAPHIC MONITORING</div>

        <h1>Illness & community mapping</h1>

        <p>
            Explore report locations by barangay area.
            Exact household locations are intentionally not displayed.
        </p>
    </div>

    <span class="tiny-tag">Privacy-aware map</span>
</section>

<!-- Privacy Notice -->
<div class="notice-banner">
    <i class="fa-solid fa-location-dot"></i>

    <div>
        <b>Illustrative map data</b>

        <p>
            The pins below use sample coordinates for demonstration.
            Replace them with approved, generalized area coordinates;
            do not map identifiable patient addresses.
        </p>
    </div>
</div>

<!-- Community Health Map -->
<div class="panel">
    <div class="panel-heading">
        <div>
            <h3>Community health map</h3>

            <p>
                Sample area markers for Barangay San Francisco,
                Santo Tomas, Batangas
            </p>
        </div>
    </div>

    <div id="fullMap" class="map-box map-large"></div>

    <div class="map-foot">
        <span>
            <i class="map-dot dot-health"></i>
            Health concern
        </span>

        <span>
            <i class="map-dot dot-environment"></i>
            Environmental concern
        </span>
    </div>
</div>

<!-- Recent Mapped Reports -->
<div class="panel">
    <div class="panel-heading">
        <div>
            <h3>Recent mapped reports</h3>
            <p>Area-level records only</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Area</th>
                    <th>Recorded</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($r['report_type']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($r['area']) ?>
                        </td>

                        <td>
                            <?= date('M d, Y', strtotime($r['created_at'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php

// Page footer
require_once __DIR__ . '/includes/footer.php';

?>
