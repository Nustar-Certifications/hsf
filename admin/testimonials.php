<?php
$adminTitle = 'Testimonials';
$adminPage = 'testimonials';
require_once __DIR__ . '/header.php';
ensure_testimonials_table();
$items = db()->query('SELECT * FROM testimonials WHERE deleted_at IS NULL ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<div class="panel-head">
    <h1>Testimonials</h1>
    <a class="btn" href="<?= url('admin/testimonial-form.php') ?>">Add testimonial</a>
</div>
<p class="lead">These stories appear on the homepage. Only published items are shown to visitors.</p>

<div class="panel">
    <?php if (!$items): ?>
        <p>No testimonials yet. Add the first one.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Person</th>
                    <th>Feedback</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $row): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <?php if (!empty($row['image'])): ?>
                                <img class="thumb" src="<?= e($row['image']) ?>" alt="<?= e(image_alt_for_page('team', $row['name'] ?? 'Testimonial')) ?>">
                            <?php else: ?>
                                <span class="thumb letter"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($row['name']) ?></strong>
                                <span><?= e($row['role']) ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e(excerpt($row['quote'], 90)) ?></td>
                    <td><?= (int) $row['sort_order'] ?></td>
                    <td><span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td class="actions">
                        <a href="<?= url('admin/testimonial-form.php?id=' . $row['id']) ?>">Edit</a>
                        <a class="danger" href="<?= url('admin/testimonial-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this testimonial to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
