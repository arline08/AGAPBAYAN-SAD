
<?php
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Announcements';

// Handle announcement submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $s = $pdo->prepare("
        INSERT INTO announcements (
            title,
            body,
            publish_date,
            status
        )
        VALUES (?, ?, ?, 'Published')
    ");

    $s->execute([
        trim($_POST['title']),
        trim($_POST['body']),
        $_POST['publish_date'] ?: date('Y-m-d')
    ]);

    header('Location: announcements.php?saved=1');
    exit;
}

// Fetch all announcements
$rows = $pdo->query("
    SELECT *
    FROM announcements
    ORDER BY publish_date DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome Section -->
<section class="welcome-row">

    <div>
        <div class="eyebrow">COMMUNITY COMMUNICATION</div>

        <h1>Announcements</h1>

        <p>
            Publish verified health center schedules, programs, and advisories.
        </p>
    </div>

    <button
        class="btn btn-primary"
        onclick="document.getElementById('announcementForm').classList.toggle('hidden')"
    >
        <i class="fa-solid fa-plus"></i>
        New announcement
    </button>

</section>

<!-- Success Message -->
<?php if (isset($_GET['saved'])): ?>

    <div class="alert alert-success">
        Announcement published.
    </div>

<?php endif; ?>

<!-- Create Announcement Form -->
<div class="panel form-panel hidden" id="announcementForm">

    <h3>Create announcement</h3>

    <form method="post" class="form-grid">

        <div>
            <label>Title</label>
            <input
                type="text"
                name="title"
                required
            >
        </div>

        <div>
            <label>Publish date</label>
            <input
                type="date"
                name="publish_date"
                value="<?= date('Y-m-d') ?>"
            >
        </div>

        <div class="full-field">
            <label>Announcement details</label>

            <textarea
                name="body"
                rows="4"
                required
            ></textarea>
        </div>

        <div class="full-field">
            <button type="submit" class="btn btn-primary">
                Publish
            </button>
        </div>

    </form>

</div>

<!-- Announcements List -->
<div class="announcement-grid">

    <?php foreach ($rows as $r): ?>

        <article class="panel announcement-card">

            <span class="announcement-icon">
                <i class="fa-solid fa-bullhorn"></i>
            </span>

            <small>
                <?= date('F d, Y', strtotime($r['publish_date'])) ?>
            </small>

            <h3>
                <?= htmlspecialchars($r['title']) ?>
            </h3>

            <p>
                <?= nl2br(htmlspecialchars($r['body'])) ?>
            </p>

            <span class="status approved">
                <?= htmlspecialchars($r['status']) ?>
            </span>

        </article>

    <?php endforeach; ?>

    <!-- Empty State -->
    <?php if (!$rows): ?>

        <div class="panel empty-state">
            No announcements yet.
        </div>

    <?php endif; ?>

</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
