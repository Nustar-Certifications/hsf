<?php
require_once __DIR__ . '/auth.php';
ensure_member_applications_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM member_applications WHERE id = ? AND deleted_at IS NULL');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) {
    flash('err', 'Application not found.');
    header('Location: ' . url('admin/members.php'));
    exit;
}

$files = member_aadhar_files($item['aadhar_files'] ?? null);
$adminTitle = 'Member application';
$adminPage = 'members';
require_once __DIR__ . '/header.php';
?>

<div class="panel-head">
    <h1><?= e($item['name']) ?></h1>
    <a class="btn ghost" href="<?= url('admin/members.php') ?>">Back to list</a>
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
            <dd><?= e($item['location']) ?></dd>
        </div>
        <div>
            <dt>Date of birth</dt>
            <dd><?= e(format_date($item['date_of_birth'])) ?></dd>
        </div>
        <div>
            <dt>Occupation</dt>
            <dd><?= e($item['occupation']) ?></dd>
        </div>
        <div>
            <dt>How they wish to help</dt>
            <dd><?= e($item['help_with']) ?></dd>
        </div>
    </dl>

    <h2 class="detail-heading">Aadhar uploads</h2>
    <?php if (!$files): ?>
        <p>No files attached.</p>
    <?php else: ?>
        <div class="member-files">
            <?php foreach ($files as $index => $fileUrl): ?>
                <a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <img src="<?= e($fileUrl) ?>" alt="Aadhar file <?= $index + 1 ?>">
                    <span>File <?= $index + 1 ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p class="actions" style="margin-top:24px">
        <a class="danger" href="<?= url('admin/member-delete.php?id=' . $item['id']) ?>" onclick="return confirm('Move this application to trash?')">Delete</a>
    </p>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
