<?php
$adminTitle = 'Messages';
$adminPage = 'messages';
$adminInboxScript = true;
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/includes/admin_exports.php';

ensure_contact_messages_table();
$filters = admin_inbox_parse_filters();
$allMessages = db()->query('SELECT * FROM contact_messages WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
$messages = admin_inbox_fetch('messages', $filters);

$inboxType = 'messages';
$inboxKicker = 'Contact enquiries';
$inboxTitle = 'Contact messages';
$inboxSubtitle = 'Every contact form submission is stored here and emailed to ' . SITE_EMAIL . '.';
$inboxShown = count($messages);
$inboxTotal = count($allMessages);
$inboxFormAction = url('admin/messages.php');

require __DIR__ . '/partials/inbox-toolbar.php';
?>

<div class="panel inbox-admin-table">
    <?php if (!$allMessages): ?>
        <p class="inbox-admin-empty">No messages yet.</p>
    <?php elseif (!$messages): ?>
        <p class="inbox-admin-empty">No messages match this filter.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>From</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($messages as $row): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <span class="thumb letter"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                            <div>
                                <strong><?= e($row['name']) ?></strong>
                                <span><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></span>
                                <?php if (!empty($row['phone'])): ?>
                                    <span><a href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= e($row['subject'] ?: 'General query') ?></td>
                    <td class="message-preview"><?= e($row['message']) ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions inbox-admin-actions">
                        <a class="inbox-admin-delete" href="<?= url('admin/message-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this message to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>