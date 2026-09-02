<?php
$adminTitle = 'Messages';
$adminPage = 'messages';
require_once __DIR__ . '/header.php';
ensure_contact_messages_table();
$messages = db()->query('SELECT * FROM contact_messages WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
?>

<div class="panel-head">
    <h1>Contact messages</h1>
    <p class="lead" style="margin:0"><?= count($messages) ?> quer<?= count($messages) === 1 ? 'y' : 'ies' ?> from the website form</p>
</div>
<p class="lead">Every contact form submission is stored here and emailed to <?= e(SITE_EMAIL) ?>.</p>

<div class="panel">
    <?php if (!$messages): ?>
        <p>No messages yet.</p>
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
                    <td class="actions">
                        <a class="danger" href="<?= url('admin/message-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this message to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
