<?php
$adminTitle = 'Donation receipts';
$adminPage = 'donation-receipts';
$adminInboxScript = true;
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/includes/admin_exports.php';
ensure_donation_receipt_requests_table();

$adminExportBase = url('admin/donation-receipt-export.php');
$paymentModes = donation_payment_modes();
$filters = donation_receipt_parse_filters();
$allRows = db()->query('SELECT * FROM donation_receipt_requests WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
$rows = donation_receipt_fetch($filters);
$filterActive = (bool) ($filters['filterActive'] ?? false);
$rangeInvalid = (bool) ($filters['rangeInvalid'] ?? false);
$periodLabel = admin_inbox_period_label($filters);
$queryForExport = donation_receipt_export_query_string($filters);
$exportBase = url('admin/donation-receipt-export.php');
$listUrl = url('admin/donation-receipts.php');
$shownTotal = donation_receipt_filter_total($filterActive ? $rows : $allRows);
$basis = (string) ($filters['basis'] ?? 'transaction');
$basisLabel = $basis === 'created' ? 'date created' : 'transaction date';
$pdfCount = count(donation_receipt_saved_pdfs($rows));
?>

<div class="celebrate-admin-head">
    <div>
        <p class="celebrate-admin-kicker">Donate page</p>
        <h1>80G donation receipts</h1>
        <p>Filter by month or date, then download the list as Excel or PDF, or download the saved receipt PDFs in bulk.</p>
    </div>
    <div class="receipt-head-side">
        <a class="btn" href="<?= url('admin/donation-receipt-view.php?new=1') ?>">+ Generate receipt</a>
        <div class="celebrate-admin-stat">
            <strong><?= count($filterActive ? $rows : $allRows) ?></strong>
            <span><?= $filterActive ? 'matching' : (count($allRows) === 1 ? 'receipt' : 'receipts') ?></span>
        </div>
    </div>
</div>

<section class="celebrate-admin-card">
    <form class="celebrate-admin-filters" method="get" action="<?= e($listUrl) ?>">
        <div class="celebrate-admin-filters-grid receipt-admin-filters-grid">
            <label>Search
                <input type="search" name="q" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="Name, phone, receipt no…" autocomplete="off">
            </label>
            <label>Filter by
                <select name="basis">
                    <option value="transaction" <?= $basis === 'transaction' ? 'selected' : '' ?>>Transaction date</option>
                    <option value="created" <?= $basis === 'created' ? 'selected' : '' ?>>Date created</option>
                </select>
            </label>
            <label>Month
                <input type="month" name="month" value="<?= e((string) ($filters['month'] ?? '')) ?>">
            </label>
            <label>From
                <input type="date" name="from" value="<?= e((string) ($filters['from'] ?? '')) ?>">
            </label>
            <label>To
                <input type="date" name="to" value="<?= e((string) ($filters['to'] ?? '')) ?>">
            </label>
        </div>
        <div class="celebrate-admin-filters-actions">
            <button class="btn" type="submit">Apply filter</button>
            <?php if ($filterActive): ?>
                <a class="btn btn-muted" href="<?= e($listUrl) ?>">Clear</a>
            <?php endif; ?>
            <div class="inbox-export-group" data-inbox-type="donation-receipts" data-export-query="<?= e($queryForExport) ?>">
                <span class="inbox-export-label">Download</span>
                <a class="btn btn-muted btn-sm" href="<?= e($exportBase . ($queryForExport !== '' ? '?' . $queryForExport . '&' : '?') . 'format=excel') ?>">Excel</a>
                <button class="btn btn-muted btn-sm inbox-export-pdf" type="button">PDF</button>
                <a class="btn btn-muted btn-sm" href="<?= e($exportBase . ($queryForExport !== '' ? '?' . $queryForExport . '&' : '?') . 'format=zip') ?>">Receipt PDFs</a>
            </div>
        </div>
        <p class="filter-note">Pick a month, a from–to range, or both. Downloads use the same filter and include donor name, mobile number, and the other receipt details.</p>
    </form>
    <?php if ($filterActive): ?>
        <p class="celebrate-admin-result">
            <?php if ($rangeInvalid): ?>
                Those dates do not overlap.
            <?php else: ?>
                Showing <?= count($rows) ?> of <?= count($allRows) ?>
                <?php if ($periodLabel !== ''): ?> · <?= e($periodLabel) ?><?php endif; ?>
                · by <?= e($basisLabel) ?>
                <?php if (($filters['q'] ?? '') !== ''): ?> · search “<?= e((string) $filters['q']) ?>”<?php endif; ?>
                · Total ₹<?= e(number_format($shownTotal, 2)) ?>
                · <?= (int) $pdfCount ?> saved PDF<?= $pdfCount === 1 ? '' : 's' ?>.
            <?php endif; ?>
        </p>
    <?php elseif ($allRows): ?>
        <p class="celebrate-admin-result">Total ₹<?= e(number_format($shownTotal, 2)) ?> · <?= (int) $pdfCount ?> saved PDF<?= $pdfCount === 1 ? '' : 's' ?> ready to download.</p>
    <?php endif; ?>
</section>

<div class="panel celebrate-admin-table">
    <?php if (!$allRows): ?>
        <p class="celebrate-admin-empty">No donation receipt requests yet.</p>
    <?php elseif (!$rows): ?>
        <p class="celebrate-admin-empty">No donation receipts match this filter.</p>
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
            <?php foreach ($rows as $row): ?>
                <?php
                $status = $row['receipt_status'] ?? 'pending';
                $statusLabel = donation_receipt_status_label($row);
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
