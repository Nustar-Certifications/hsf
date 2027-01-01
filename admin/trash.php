<?php
require_once __DIR__ . '/auth.php';
ensure_trash_schema();
ensure_testimonials_table();
ensure_programs_table();
ensure_gallery_table();
ensure_partners_table();
ensure_contact_messages_table();
ensure_member_applications_table();

$action = $_GET['action'] ?? '';
$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($action === 'restore' && $id && trash_type_meta($type)) {
    if (restore_from_trash($type, $id)) {
        flash('ok', trash_type_meta($type)['label'] . ' restored.');
    } else {
        flash('err', 'Could not restore this item.');
    }
    $redirect = $_GET['filter'] ?? '';
    header('Location: ' . url('admin/trash.php' . ($redirect !== '' ? '?filter=' . urlencode($redirect) : '')));
    exit;
}

if ($action === 'purge' && $id && trash_type_meta($type)) {
    if (purge_from_trash($type, $id)) {
        flash('ok', trash_type_meta($type)['label'] . ' permanently deleted.');
    } else {
        flash('err', 'Could not delete this item.');
    }
    $redirect = $_GET['filter'] ?? '';
    header('Location: ' . url('admin/trash.php' . ($redirect !== '' ? '?filter=' . urlencode($redirect) : '')));
    exit;
}

if ($action === 'empty') {
    $removed = empty_trash();
    flash('ok', $removed === 0 ? 'Trash is already empty.' : ($removed === 1 ? '1 item permanently deleted.' : $removed . ' items permanently deleted.'));
    header('Location: ' . url('admin/trash.php'));
    exit;
}

$filter = $_GET['filter'] ?? '';
if ($filter !== '' && !trash_type_meta($filter)) {
    $filter = '';
}

$allItems = trash_items();
$allCount = count($allItems);
$typeCounts = array_fill_keys(array_keys(trashable_types()), 0);
foreach ($allItems as $item) {
    $typeCounts[$item['type']]++;
}
$items = $filter === '' ? $allItems : array_values(array_filter($allItems, static function ($row) use ($filter) {
    return $row['type'] === $filter;
}));

$adminTitle = 'Trash';
$adminPage = 'trash';
require_once __DIR__ . '/header.php';
?>

<div class="panel-head">
    <h1>Trash</h1>
    <?php if ($allCount > 0): ?>
        <a class="btn ghost" href="<?= url('admin/trash.php?action=empty') ?>" onclick="return confirm('Permanently delete everything in the trash? This cannot be undone.')">Empty trash</a>
    <?php endif; ?>
</div>
<p class="lead">Items deleted from the dashboard land here first. Restore them, or delete them forever.</p>

<div class="trash-filters">
    <a class="<?= $filter === '' ? 'active' : '' ?>" href="<?= url('admin/trash.php') ?>">All (<?= $allCount ?>)</a>
    <?php foreach (trashable_types() as $key => $meta): ?>
        <?php $count = $typeCounts[$key]; ?>
        <a class="<?= $filter === $key ? 'active' : '' ?>" href="<?= url('admin/trash.php?filter=' . $key) ?>"><?= e($meta['plural']) ?> (<?= $count ?>)</a>
    <?php endforeach; ?>
</div>

<div class="panel">
    <?php if (!$items): ?>
        <p><?= $filter === '' ? 'Trash is empty.' : 'No items in this category.' ?></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Type</th>
                    <th>Deleted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $row): ?>
                <tr>
                    <td>
                        <div class="trash-item">
                            <?php if (!empty($row['image'])): ?>
                                <img src="<?= e($row['image']) ?>" alt="<?= e(image_alt_for_page('gallery', $row['title'] ?? 'Deleted item')) ?>">
                            <?php else: ?>
                                <span class="thumb letter"><?= e(strtoupper(substr($row['title'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($row['title']) ?></strong>
                                <?php if ($row['preview'] !== ''): ?>
                                    <span><?= e($row['preview']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span class="tag type-<?= e($row['type']) ?>"><?= e($row['label']) ?></span></td>
                    <td><?= format_date($row['deleted_at']) ?></td>
                    <td class="actions">
                        <a class="restore" href="<?= url('admin/trash.php?action=restore&type=' . urlencode($row['type']) . '&id=' . $row['id'] . ($filter ? '&filter=' . urlencode($filter) : '')) ?>">Restore</a>
                        <a class="danger" href="<?= url('admin/trash.php?action=purge&type=' . urlencode($row['type']) . '&id=' . $row['id'] . ($filter ? '&filter=' . urlencode($filter) : '')) ?>" onclick="return confirm('Permanently delete this <?= e(strtolower($row['label'])) ?>? This cannot be undone.')">Delete forever</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
