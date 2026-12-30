<?php
/** @var string $inboxType */
/** @var string $inboxKicker */
/** @var string $inboxTitle */
/** @var string $inboxSubtitle */
/** @var int $inboxShown */
/** @var int $inboxTotal */
/** @var array $filters */
/** @var string $inboxFormAction */

require_once dirname(__DIR__, 2) . '/includes/admin_exports.php';

$types = admin_inbox_types();
$meta = $types[$inboxType] ?? null;
if (!$meta) {
    return;
}

$queryForExport = admin_inbox_export_query_string($inboxType, $filters);
$periodLabel = admin_inbox_period_label($filters);
$filterActive = (bool) ($filters['filterActive'] ?? false);
$rangeInvalid = (bool) ($filters['rangeInvalid'] ?? false);
$exportBase = url('admin/export.php');
?>

<div class="inbox-admin-head">
    <div>
        <p class="inbox-admin-kicker"><?= e($inboxKicker) ?></p>
        <h1><?= e($inboxTitle) ?></h1>
        <p><?= e($inboxSubtitle) ?></p>
    </div>
    <div class="inbox-admin-stat">
        <strong><?= (int) $inboxShown ?></strong>
        <span><?= $filterActive ? 'matching' : ((int) $inboxTotal === 1 ? 'entry' : 'entries') ?></span>
    </div>
</div>

<section class="inbox-admin-card">
    <form class="inbox-admin-filters" method="get" action="<?= e($inboxFormAction) ?>">
        <div class="inbox-admin-filters-grid">
            <label>Search
                <input type="search" name="q" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="Name, email, phone…" autocomplete="off">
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
        <div class="inbox-admin-filters-actions">
            <button class="btn" type="submit">Apply</button>
            <?php if ($filterActive): ?>
                <a class="btn btn-muted" href="<?= e($inboxFormAction) ?>">Clear</a>
            <?php endif; ?>
            <div class="inbox-export-group" data-inbox-type="<?= e($inboxType) ?>" data-export-query="<?= e($queryForExport) ?>">
                <span class="inbox-export-label">Download</span>
                <a class="btn btn-muted btn-sm" href="<?= e($exportBase . '?' . $queryForExport . '&format=excel') ?>">Excel</a>
                <a class="btn btn-muted btn-sm" href="<?= e($exportBase . '?' . $queryForExport . '&format=csv') ?>">CSV</a>
                <button class="btn btn-muted btn-sm inbox-export-pdf" type="button">PDF</button>
            </div>
        </div>
    </form>
    <?php if ($filterActive): ?>
        <p class="inbox-admin-result">
            <?php if ($rangeInvalid): ?>
                Those dates do not overlap.
            <?php else: ?>
                Showing <?= (int) $inboxShown ?> of <?= (int) $inboxTotal ?>
                <?php if ($periodLabel !== ''): ?> · <?= e($periodLabel) ?><?php endif; ?>
                <?php if (($filters['q'] ?? '') !== ''): ?> · search “<?= e((string) $filters['q']) ?>”<?php endif; ?>.
            <?php endif; ?>
        </p>
    <?php endif; ?>
</section>