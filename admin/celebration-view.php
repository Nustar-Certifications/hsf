<?php
require_once __DIR__ . '/auth.php';
ensure_celebration_requests_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$stmt = db()->prepare('SELECT * FROM celebration_requests WHERE id = ? AND deleted_at IS NULL');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) {
    flash('err', 'Celebration request not found.');
    header('Location: ' . url('admin/celebrations.php'));
    exit;
}

$adminTitle = 'Celebration request';
$adminPage = 'celebrations';
$whatsapp = trim((string) ($item['whatsapp'] ?? ''));
if ($whatsapp === '') {
    $whatsapp = (string) $item['phone'];
}
require_once __DIR__ . '/header.php';
?>

<div class="panel-head">
    <h1><?= e($item['name']) ?></h1>
    <a class="btn ghost" href="<?= url('admin/celebrations.php') ?>">Back to list</a>
</div>
<p class="lead">Submitted on <?= format_date($item['created_at']) ?> from the Celebrate with NGO kids form.</p>

<div class="panel">
    <dl class="detail-list">
        <div>
            <dt>Full name</dt>
            <dd><?= e($item['name']) ?></dd>
        </div>
        <div>
            <dt>City / location</dt>
            <dd><?= e($item['city'] ?: '—') ?></dd>
        </div>
        <div>
            <dt>Mobile</dt>
            <dd><a href="tel:<?= e($item['phone']) ?>"><?= e($item['phone']) ?></a></dd>
        </div>
        <div>
            <dt>WhatsApp</dt>
            <dd><a href="tel:<?= e($whatsapp) ?>"><?= e($whatsapp) ?></a></dd>
        </div>
        <div>
            <dt>Email</dt>
            <dd><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></dd>
        </div>
        <div>
            <dt>How they want to celebrate</dt>
            <dd><?= e($item['celebration_way'] ?: '—') ?></dd>
        </div>
        <div>
            <dt>From anywhere options</dt>
            <dd><?= e($item['remote_options'] ?: '—') ?></dd>
        </div>
        <div>
            <dt>Occasion</dt>
            <dd><?= e($item['occasion'] ?: '—') ?></dd>
        </div>
        <div>
            <dt>Date of celebration</dt>
            <dd><?= e($item['celebration_date'] ? format_date($item['celebration_date']) : '—') ?></dd>
        </div>
        <div>
            <dt>Preferred time</dt>
            <dd><?= e($item['preferred_time'] ?: '—') ?></dd>
        </div>
        <div class="detail-full">
            <dt>Special requirements / message</dt>
            <dd class="message-preview"><?= e($item['message'] ?: '—') ?></dd>
        </div>
    </dl>

    <p class="actions" style="margin-top:24px">
        <a class="danger" href="<?= url('admin/celebration-delete.php?id=' . $item['id']) ?>" onclick="return confirm('Move this request to trash?')">Delete</a>
    </p>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
