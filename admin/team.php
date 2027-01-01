<?php
$adminTitle = 'Our Team';
$adminPage = 'team';
require_once __DIR__ . '/header.php';
ensure_team_members_table();
$items = db()->query('SELECT * FROM team_members WHERE deleted_at IS NULL ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<div class="panel-head">
    <h1>Our Team</h1>
    <a class="btn" href="<?= url('admin/team-form.php') ?>">Add member</a>
</div>
<p class="lead">These people appear on the public Our Team page. Leadership cards (Founder / Co-founder) show first in a wider layout. Only published members are shown to visitors.</p>

<div class="panel">
    <?php if (!$items): ?>
        <p>No team members yet. Add the first one.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Bio</th>
                    <th>Layout</th>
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
                                <img class="thumb" src="<?= e($row['image']) ?>" alt="<?= e(image_alt_for_page('team', $row['name'] ?? 'Team member')) ?>">
                            <?php else: ?>
                                <span class="thumb letter"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e($row['name']) ?></strong>
                                <span><?= e($row['role']) ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e(excerpt((string) ($row['bio'] ?? ''), 90)) ?></td>
                    <td><?= !empty($row['is_leadership']) ? 'Leadership' : 'Team' ?></td>
                    <td><?= (int) $row['sort_order'] ?></td>
                    <td><span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td class="actions">
                        <a href="<?= url('admin/team-form.php?id=' . $row['id']) ?>">Edit</a>
                        <a class="danger" href="<?= url('admin/team-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this team member to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
