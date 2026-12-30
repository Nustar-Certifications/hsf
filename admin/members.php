<?php
$adminTitle = 'Members';
$adminPage = 'members';
$adminInboxScript = true;
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/includes/admin_exports.php';

ensure_member_applications_table();
$filters = admin_inbox_parse_filters();
$allMembers = db()->query('SELECT * FROM member_applications WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
$members = admin_inbox_fetch('members', $filters);

$inboxType = 'members';
$inboxKicker = 'Become a member';
$inboxTitle = 'Member applications';
$inboxSubtitle = 'Every membership form submission is stored here and emailed to ' . SITE_EMAIL . '.';
$inboxShown = count($members);
$inboxTotal = count($allMembers);
$inboxFormAction = url('admin/members.php');

require __DIR__ . '/partials/inbox-toolbar.php';
?>

<div class="panel inbox-admin-table">
    <?php if (!$allMembers): ?>
        <p class="inbox-admin-empty">No applications yet.</p>
    <?php elseif (!$members): ?>
        <p class="inbox-admin-empty">No applications match this filter.</p>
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
                                <span class="subtle"><?= e($row['location']) ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?= e($row['occupation']) ?></td>
                    <td class="message-preview"><?= e($row['help_with']) ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions inbox-admin-actions">
                        <a class="inbox-admin-view" href="<?= url('admin/member-view.php?id=' . $row['id']) ?>">View</a>
                        <a class="inbox-admin-delete" href="<?= url('admin/member-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this application to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>