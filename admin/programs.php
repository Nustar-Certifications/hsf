<?php
$adminTitle = 'Programs';
$adminPage = 'programs';
require_once __DIR__ . '/header.php';
ensure_programs_table();
$items = db()->query('SELECT * FROM programs WHERE deleted_at IS NULL ORDER BY sort_order ASC, id ASC')->fetchAll();
media_repair_rows($items);
foreach ($items as $row) {
    media_ensure($row['image'] ?? '', (string) ($row['image_source'] ?? ''));
}
$icons = program_icons();
?>

<div class="panel-head">
    <h1>Programs</h1>
    <a class="btn" href="<?= url('admin/program-form.php') ?>">Add program</a>
</div>
<p class="lead">The first 5 published programs appear on the homepage, plus a link card to the full Programs page.</p>

<div class="panel">
    <?php if (!$items): ?>
        <p>No programs yet. Add the first one.</p>
    <?php else: ?>
        <div class="admin-gallery-grid">
            <?php foreach ($items as $row): ?>
                <article class="admin-gallery-card">
                    <img src="<?= e($row['image']) ?>" alt="<?= e($row['title']) ?>">
                    <div>
                        <strong><?= e($row['title']) ?></strong>
                        <span><?= e($icons[$row['icon']] ?? ucfirst((string) $row['icon'])) ?> · Order <?= (int) $row['sort_order'] ?></span>
                        <div class="admin-gallery-meta">
                            <span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span>
                        </div>
                        <div class="actions">
                            <a href="<?= url('admin/program-form.php?id=' . $row['id']) ?>">Edit</a>
                            <a class="danger" href="<?= url('admin/program-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this program to trash?')">Delete</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
