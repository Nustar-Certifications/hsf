<?php
require_once __DIR__ . '/auth.php';
ensure_career_applications_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM career_applications WHERE id = ? AND deleted_at IS NULL');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) {
    flash('err', 'Application not found.');
    header('Location: ' . url('admin/careers.php'));
    exit;
}

$adminTitle = 'Career application';
$adminPage = 'careers';
require_once __DIR__ . '/header.php';
?>

<div class="panel-head">
    <h1><?= e($item['name']) ?></h1>
    <a class="btn ghost" href="<?= url('admin/careers.php') ?>">Back to careers</a>
</div>
<p class="lead">Submitted on <?= format_date($item['created_at']) ?>.</p>

<div class="panel">
    <dl class="detail-list">
        <div>
            <dt>Mobile</dt>
            <dd><a href="tel:<?= e($item['phone']) ?>"><?= e($item['phone']) ?></a></dd>
        </div>
        <div>
            <dt>Email</dt>
            <dd><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></dd>
        </div>
        <div>
            <dt>Location</dt>
            <dd><?= e($item['location'] ?? '') ?: '—' ?></dd>
        </div>
        <div>
            <dt>Position</dt>
            <dd><?= e($item['job_title'] ?: career_position_label($item['job_profile'])) ?></dd>
        </div>
        <div>
            <dt>Profile slug</dt>
            <dd><?= e($item['job_profile']) ?></dd>
        </div>
    </dl>

    <h2 class="detail-heading">Resume</h2>
    <?php if (empty($item['resume_file'])): ?>
        <p>No resume attached.</p>
    <?php else: ?>
        <p><a class="btn ghost" href="<?= e($item['resume_file']) ?>" target="_blank" rel="noopener noreferrer">Download resume</a></p>
    <?php endif; ?>

    <p class="actions" style="margin-top:24px">
        <a class="danger" href="<?= url('admin/career-application-delete.php?id=' . $item['id']) ?>" onclick="return confirm('Move this application to trash?')">Delete</a>
    </p>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
