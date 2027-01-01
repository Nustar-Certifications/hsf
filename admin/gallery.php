<?php
$adminTitle = 'Gallery';
$adminPage = 'gallery';
require_once __DIR__ . '/header.php';
ensure_gallery_table();
$items = db()->query('SELECT * FROM gallery_images WHERE deleted_at IS NULL ORDER BY sort_order ASC, id ASC')->fetchAll();
media_repair_rows($items);
$homeIds = [];
foreach ($items as $row) {
    media_ensure($row['image'] ?? '', (string) ($row['image_source'] ?? ''));
    if ($row['status'] === 'published' && count($homeIds) < 4) {
        $homeIds[] = (int) $row['id'];
    }
}
?>

<div class="panel-head">
    <h1>Gallery</h1>
    <a class="btn" href="<?= url('admin/gallery-form.php') ?>">Add photo</a>
</div>
<p class="lead">Published photos appear on the Gallery page. The first 4 (by display order) also show on the homepage in one row.</p>

<div class="panel">
    <?php if (!$items): ?>
        <p>No photos yet. Add the first one.</p>
    <?php else: ?>
        <div class="admin-gallery-grid">
            <?php foreach ($items as $row): ?>
                <article class="admin-gallery-card">
                    <img src="<?= e($row['image']) ?>" alt="<?= e($row['alt']) ?>">
                    <div>
                        <strong><?= e($row['alt'] ?: 'Gallery photo') ?></strong>
                        <span>Order <?= (int) $row['sort_order'] ?></span>
                        <div class="admin-gallery-meta">
                            <span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span>
                            <?php if (in_array((int) $row['id'], $homeIds, true)): ?>
                                <span class="tag home">Homepage</span>
                            <?php endif; ?>
                        </div>
                        <div class="actions">
                            <a href="<?= url('admin/gallery-form.php?id=' . $row['id']) ?>">Edit</a>
                            <a class="danger" href="<?= url('admin/gallery-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this photo to trash?')">Delete</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
