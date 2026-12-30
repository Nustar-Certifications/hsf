<?php
$adminTitle = 'Careers';
$adminPage = 'careers';
$adminInboxScript = true;
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/includes/admin_exports.php';

ensure_career_positions_table();
ensure_career_applications_table();
seed_career_positions();

$positions = db()->query('SELECT * FROM career_positions WHERE deleted_at IS NULL ORDER BY sort_order ASC, id ASC')->fetchAll();

$filters = admin_inbox_parse_filters();
$allApplications = db()->query('SELECT * FROM career_applications WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
$applications = admin_inbox_fetch('careers', $filters);
?>

<div class="panel-head careers-admin-top">
    <div>
        <p class="inbox-admin-kicker">Careers</p>
        <h1 style="margin:0 0 6px">Job profiles &amp; applications</h1>
        <p class="lead" style="margin:0">Manage roles on the career page and review applications from the website form.</p>
    </div>
    <a class="btn" href="<?= url('admin/career-position-form.php') ?>">Add position</a>
</div>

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

<?php
$inboxType = 'careers';
$inboxKicker = 'Career applications';
$inboxTitle = 'Received applications';
$inboxSubtitle = 'Filter, search, and download applications submitted from the career form.';
$inboxShown = count($applications);
$inboxTotal = count($allApplications);
$inboxFormAction = url('admin/careers.php#applications');
?>
<section class="inbox-section" id="applications">
<?php require __DIR__ . '/partials/inbox-toolbar.php'; ?>

<div class="panel inbox-admin-table">
    <?php if (!$allApplications): ?>
        <p class="inbox-admin-empty">No applications yet.</p>
    <?php elseif (!$applications): ?>
        <p class="inbox-admin-empty">No applications match this filter.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Applicant</th>
                    <th>Position</th>
                    <th>Location</th>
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
                    <td><?= e($row['location'] ?: '—') ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions inbox-admin-actions">
                        <a class="inbox-admin-view" href="<?= url('admin/career-application-view.php?id=' . $row['id']) ?>">View</a>
                        <a class="inbox-admin-delete" href="<?= url('admin/career-application-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this application to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>