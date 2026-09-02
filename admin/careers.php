<?php
$adminTitle = 'Careers';
$adminPage = 'careers';
require_once __DIR__ . '/header.php';
ensure_career_positions_table();
ensure_career_applications_table();
seed_career_positions();

$positions = db()->query('SELECT * FROM career_positions WHERE deleted_at IS NULL ORDER BY sort_order ASC, id ASC')->fetchAll();
$applications = db()->query('SELECT * FROM career_applications WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
?>

<div class="panel-head">
    <h1>Careers</h1>
    <a class="btn" href="<?= url('admin/career-position-form.php') ?>">Add position</a>
</div>
<p class="lead">Manage job profiles shown on the career page and review applications submitted from the website form.</p>

<div class="panel">
    <h2>Job profiles</h2>
    <?php if (!$positions): ?>
        <p>No positions yet. Add the first one.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Position</th>
                    <th>Tag</th>
                    <th>Status</th>
                    <th>Order</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($positions as $row): ?>
                <tr>
                    <td>
                        <strong><?= e($row['title']) ?></strong>
                        <span class="subtle"><?= e($row['slug']) ?></span>
                        <?php if (!empty($row['description'])): ?>
                            <span class="subtle"><?= e(excerpt($row['description'], 90)) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($row['tag'] ?: '—') ?></td>
                    <td><span class="tag <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                    <td><?= (int) $row['sort_order'] ?></td>
                    <td class="actions">
                        <a href="<?= url('admin/career-position-form.php?id=' . $row['id']) ?>">Edit</a>
                        <a class="danger" href="<?= url('admin/career-position-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this position to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="panel" style="margin-top:24px">
    <h2>Applications</h2>
    <p class="lead" style="margin-top:0"><?= count($applications) ?> application<?= count($applications) === 1 ? '' : 's' ?> received</p>
    <?php if (!$applications): ?>
        <p>No applications yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Position</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($applications as $row): ?>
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
                    <td><?= e($row['job_title'] ?: career_position_label($row['job_profile'])) ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions">
                        <a href="<?= url('admin/career-application-view.php?id=' . $row['id']) ?>">View</a>
                        <a class="danger" href="<?= url('admin/career-application-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this application to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
