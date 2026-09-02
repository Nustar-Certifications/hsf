<?php
$adminTitle = 'Members';
$adminPage = 'members';
require_once __DIR__ . '/header.php';
ensure_member_applications_table();
$members = db()->query('SELECT * FROM member_applications WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
?>

<div class="panel-head">
    <h1>Member applications</h1>
    <p class="lead" style="margin:0"><?= count($members) ?> application<?= count($members) === 1 ? '' : 's' ?> from the website form</p>
</div>
<p class="lead">Every Become a Member submission is stored here and emailed to <?= e(SITE_EMAIL) ?>.</p>

<div class="panel">
    <?php if (!$members): ?>
        <p>No applications yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Occupation</th>
                    <th>How they wish to help</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($members as $row): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <span class="thumb letter"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                            <div>
                                <strong><?= e($row['name']) ?></strong>
                                <span><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></span>
                                <span><a href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e($row['occupation']) ?></td>
                    <td><?= e($row['help_with']) ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions">
                        <a href="<?= url('admin/member-view.php?id=' . $row['id']) ?>">View</a>
                        <a class="danger" href="<?= url('admin/member-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this application to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
