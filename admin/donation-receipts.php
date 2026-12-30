<?php
$adminTitle = 'Donation receipts';
$adminPage = 'donation-receipts';
require_once __DIR__ . '/header.php';
ensure_donation_receipt_requests_table();

$paymentModes = donation_payment_modes();
$allRows = db()->query('SELECT * FROM donation_receipt_requests WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
?>

<div class="celebrate-admin-head">
    <div>
        <p class="celebrate-admin-kicker">Donate page</p>
        <h1>80G donation receipts</h1>
        <p>Open a donor request or create a new one, then download the receipt as a PDF or image.</p>
    </div>
    <div class="receipt-head-side">
        <a class="btn" href="<?= url('admin/donation-receipt-view.php?new=1') ?>">+ Generate receipt</a>
        <div class="celebrate-admin-stat">
            <strong><?= count($allRows) ?></strong>
            <span><?= count($allRows) === 1 ? 'receipt' : 'receipts' ?></span>
        </div>
    </div>
</div>

<div class="panel celebrate-admin-table">
    <?php if (!$allRows): ?>
        <p class="celebrate-admin-empty">No donation receipt requests yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Donor</th>
                    <th>Receipt No.</th>
                    <th>Amount</th>
                    <th>Transaction date</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allRows as $row): ?>
                <?php
                $status = $row['receipt_status'] ?? 'pending';
                $statusLabel = $status === 'sent' ? 'Emailed' : ($status === 'issued' ? 'PDF ready' : 'Pending');
                ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <span class="thumb letter"><?= e(mb_strtoupper(mb_substr($row['name'], 0, 1))) ?></span>
                            <div>
                                <strong><?= e($row['name']) ?></strong>
                                <?php if ($row['email'] !== ''): ?><span><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></span><?php endif; ?>
                                <span><a href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a></span>
                            </div>
                        </div>
                    </td>
                    <td class="receipt-no-cell"><?= e($row['receipt_no'] ?: '—') ?></td>
                    <td>₹<?= e(number_format((float) $row['amount'], 2)) ?></td>
                    <td><?= e(format_date($row['donation_date'])) ?></td>
                    <td>
                        <?= e($paymentModes[$row['payment_mode']] ?? $row['payment_mode']) ?>
                        <span class="subtle"><?= e($row['transaction_ref']) ?></span>
                    </td>
                    <td><span class="tag <?= e($status === 'sent' ? 'published' : ($status === 'issued' ? 'draft' : 'pending')) ?>"><?= e($statusLabel) ?></span></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions inbox-admin-actions">
                        <a class="inbox-admin-view" href="<?= url('admin/donation-receipt-view.php?id=' . $row['id']) ?>"><?= $status === 'pending' ? 'Generate' : 'Manage' ?></a>
                        <a class="inbox-admin-delete" href="<?= url('admin/donation-receipt-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this request to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>