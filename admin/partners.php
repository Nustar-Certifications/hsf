<?php
$adminTitle = 'Partners';
$adminPage = 'partners';
require_once __DIR__ . '/header.php';
ensure_partners_table();
$items = db()->query('SELECT * FROM partners WHERE deleted_at IS NULL ORDER BY sort_order ASC, id ASC')->fetchAll();
?>

<div class="panel-head">
    <h1>Partners</h1>
    <a class="btn" href="<?= url('admin/partner-form.php') ?>">Add partner</a>
</div>
<p class="lead">Published partner logos appear in the “Partners who walk with us” strip on the homepage.</p>

<div class="panel">
    <?php if (!$items): ?>
        <p>No partners yet. Add the first logo.</p>
    <?php else: ?>
        <div class="admin-gallery-grid">
            <?php foreach ($items as $row): ?>
                <article class="admin-gallery-card admin-partner-card">
                    <div class="admin-partner-logo">
                        <img src="<?= e($row['image']) ?>" alt="<?= e($row['name']) ?>">
                    </div>
                    <div>
                        <strong><?= e($row['name']) ?></strong>
                        <span>Order <?= (int) $row['sort_order'] ?></span>
                        <?php if (!empty($row['website'])): ?>
                            <span><?= e($row['website']) ?></span>
                        <?php endif; ?>
                        <div class="admin-gallery-meta">
                            <span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span>
                        </div>
                        <div class="actions">
                            <a href="<?= url('admin/partner-form.php?id=' . $row['id']) ?>">Edit</a>
                            <a class="danger" href="<?= url('admin/partner-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this partner logo to trash?')">Delete</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
