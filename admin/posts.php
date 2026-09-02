<?php
$adminTitle = 'Blog posts';
$adminPage = 'posts';
require_once __DIR__ . '/header.php';
$posts = db()->query('SELECT * FROM posts WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
?>

<div class="panel-head">
    <h1>Blog posts</h1>
    <a class="btn" href="<?= url('admin/post-form.php') ?>">Add story</a>
</div>

<div class="panel">
    <?php if (!$posts): ?>
        <p>No stories yet. Create the first one.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($posts as $row): ?>
                <tr>
                    <td><?= e($row['title']) ?></td>
                    <td><span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions">
                        <a href="<?= url('admin/post-form.php?id=' . $row['id']) ?>">Edit</a>
                        <a class="danger" href="<?= url('admin/post-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this story to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
