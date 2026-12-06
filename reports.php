
<?php

// Database connection
require_once __DIR__ . '/config/database.php';

// Page title
$pageTitle = 'Reports';

// Fetch health report counts by category
$counts = $pdo->query("
    SELECT
        report_type,
        COUNT(*) total
    FROM health_reports
    GROUP BY report_type
    ORDER BY total DESC
")->fetchAll();

// Fetch inventory summary by category
$inventory = $pdo->query("
    SELECT
        category,
        COUNT(*) items,
        SUM(quantity) units
    FROM inventory
    GROUP BY category
")->fetchAll();

// Page header
require_once __DIR__ . '/includes/header.php';

?>

<!-- Welcome Section -->
<section class="welcome-row">
    <div>
        <div class="eyebrow">DOCUMENTATION & EXPORT</div>

        <h1>Health center reports</h1>

        <p>
            Printable summaries of recorded health concerns and inventory.
        </p>
    </div>

    <button class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-download"></i>
        Print / Save PDF
    </button>
</section>

<!-- Reports Dashboard -->
<div class="dashboard-grid">

    <!-- Health Reports Summary -->
    <article class="panel">
        <div class="panel-heading">
            <div>
                <h3>Health reports by category</h3>
                <p>Current database totals</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total reports</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($counts as $r): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($r['report_type']) ?>
                            </td>

                            <td>
                                <b><?= (int) $r['total'] ?></b>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>

    <!-- Inventory Summary -->
    <article class="panel">
        <div class="panel-heading">
            <div>
                <h3>Inventory summary</h3>
                <p>Current stock by category</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Items</th>
                        <th>Units</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($inventory as $r): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($r['category']) ?>
                            </td>

                            <td>
                                <?= (int) $r['items'] ?>
                            </td>

                            <td>
                                <?= (int) $r['units'] ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>

</div>

<?php

// Page footer
require_once __DIR__ . '/includes/footer.php';

?>
