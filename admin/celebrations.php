<?php
$adminTitle = 'Celebrations';
$adminPage = 'celebrations';
require_once __DIR__ . '/header.php';
ensure_celebration_requests_table();

$basis = ($_GET['basis'] ?? '') === 'received' ? 'received' : 'celebration';
$month = trim((string) ($_GET['month'] ?? ''));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = '';
}
$validDay = static function (string $value): string {
    $value = trim($value);
    $dt = DateTime::createFromFormat('!Y-m-d', $value);
    return ($dt instanceof DateTime && $dt->format('Y-m-d') === $value) ? $value : '';
};
$from = $validDay((string) ($_GET['from'] ?? ''));
$to = $validDay((string) ($_GET['to'] ?? ''));

$rangeStart = '';
$rangeEnd = '';
if ($month !== '') {
    $rangeStart = $month . '-01';
    $rangeEnd = date('Y-m-t', strtotime($rangeStart));
}
if ($from !== '') {
    $rangeStart = $rangeStart === '' ? $from : max($rangeStart, $from);
}
if ($to !== '') {
    $rangeEnd = $rangeEnd === '' ? $to : min($rangeEnd, $to);
}
$filterActive = $month !== '' || $from !== '' || $to !== '';
$rangeInvalid = $rangeStart !== '' && $rangeEnd !== '' && $rangeStart > $rangeEnd;

$allRequests = db()->query('SELECT * FROM celebration_requests WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
$requests = $allRequests;
if ($filterActive) {
    $requests = $rangeInvalid ? [] : array_values(array_filter($allRequests, static function (array $row) use ($basis, $rangeStart, $rangeEnd): bool {
        return celebration_row_in_range($row, $basis, $rangeStart, $rangeEnd);
    }));
    if ($basis === 'celebration') {
        usort($requests, static function (array $a, array $b): int {
            return strcmp((string) $a['celebration_date'], (string) $b['celebration_date'])
                ?: strcmp((string) $b['created_at'], (string) $a['created_at']);
        });
    }
}

$periodLabel = '';
if ($filterActive && !$rangeInvalid) {
    if ($rangeStart !== '' && $rangeEnd !== '') {
        $periodLabel = format_date($rangeStart) . ' – ' . format_date($rangeEnd);
    } elseif ($rangeStart !== '') {
        $periodLabel = 'from ' . format_date($rangeStart);
    } else {
        $periodLabel = 'up to ' . format_date($rangeEnd);
    }
}
$basisLabel = $basis === 'received' ? 'date received' : 'celebration date';
?>

<div class="celebrate-admin-head">
    <div>
        <p class="celebrate-admin-kicker">Celebrate with NGO kids</p>
        <h1>Celebration requests</h1>
        <p>Each form is saved here and emailed to <?= e(SITE_EMAIL) ?>.</p>
    </div>
    <div class="celebrate-admin-stat">
        <strong><?= count($filterActive ? $requests : $allRequests) ?></strong>
        <span><?= $filterActive ? 'matching' : (count($allRequests) === 1 ? 'request' : 'requests') ?></span>
    </div>
</div>

<section class="celebrate-admin-card">
    <form class="celebrate-admin-filters" method="get" action="<?= url('admin/celebrations.php') ?>">
        <div class="celebrate-admin-filters-grid">
            <label>Filter by
                <select name="basis">
                    <option value="celebration" <?= $basis === 'celebration' ? 'selected' : '' ?>>Celebration date</option>
                    <option value="received" <?= $basis === 'received' ? 'selected' : '' ?>>Date received</option>
                </select>
            </label>
            <label>Month
                <input type="month" name="month" value="<?= e($month) ?>">
            </label>
            <label>From
                <input type="date" name="from" value="<?= e($from) ?>">
            </label>
            <label>To
                <input type="date" name="to" value="<?= e($to) ?>">
            </label>
        </div>
        <div class="celebrate-admin-filters-actions">
            <button class="btn" type="submit">Apply filter</button>
            <?php if ($filterActive): ?>
                <a class="btn btn-muted" href="<?= url('admin/celebrations.php') ?>">Clear</a>
            <?php endif; ?>
            <p class="filter-note">Pick a month, a from–to range, or both. A range narrows the month you choose.</p>
        </div>
    </form>
    <?php if ($filterActive): ?>
        <p class="celebrate-admin-result"><?php if ($rangeInvalid): ?>Those dates do not overlap.<?php else: ?>Showing <?= count($requests) ?> of <?= count($allRequests) ?> <?= e($periodLabel) ?> by <?= e($basisLabel) ?>.<?php endif; ?></p>
    <?php endif; ?>
</section>

<div class="panel celebrate-admin-table">
    <?php if (!$allRequests): ?>
        <p class="celebrate-admin-empty">No celebration requests yet.</p>
    <?php elseif (!$requests): ?>
        <p class="celebrate-admin-empty">No celebration requests match this filter.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>From</th>
                    <th>Way</th>
                    <th>Occasion</th>
                    <th>Date &amp; time</th>
                    <th>Message</th>
                    <th>Received</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $row): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <span class="thumb letter"><?= e(strtoupper(substr($row['name'], 0, 1))) ?></span>
                            <div>
                                <strong><?= e($row['name']) ?></strong>
                                <span><a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a></span>
                                <span><a href="tel:<?= e($row['phone']) ?>"><?= e($row['phone']) ?></a></span>
                                <?php if (!empty($row['whatsapp']) && $row['whatsapp'] !== $row['phone']): ?>
                                    <span>WhatsApp: <?= e($row['whatsapp']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($row['city'])): ?>
                                    <span><?= e($row['city']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?= e($row['celebration_way'] ?: '—') ?>
                        <?php if (!empty($row['remote_options'])): ?>
                            <span class="subtle"><?= e($row['remote_options']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($row['occasion']) ?></td>
                    <td>
                        <?= e($row['celebration_date'] ? format_date($row['celebration_date']) : '—') ?>
                        <span class="subtle"><?= e($row['preferred_time'] ?: '') ?></span>
                    </td>
                    <td class="message-preview"><?= e($row['message'] ?: '—') ?></td>
                    <td><?= format_date($row['created_at']) ?></td>
                    <td class="actions celebrate-admin-actions">
                        <a class="celebrate-admin-view" href="<?= url('admin/celebration-view.php?id=' . $row['id']) ?>">View</a>
                        <a class="celebrate-admin-delete" href="<?= url('admin/celebration-delete.php?id=' . $row['id']) ?>" onclick="return confirm('Move this request to trash?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
