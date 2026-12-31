<?php
require_once __DIR__ . '/auth.php';
ensure_donation_receipt_requests_table();

$isNew = isset($_GET['new']);
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$today = donation_receipt_today();

if ($isNew) {
    $id = 0;
    $item = array_fill_keys(donation_receipt_fields(), '') + [
        'receipt_no' => '',
        'receipt_date' => '',
        'receipt_pdf' => null,
        'receipt_status' => 'pending',
        'receipt_sent_at' => null,
    ];
    $item['donation_date'] = $today;
} else {
    $stmt = db()->prepare('SELECT * FROM donation_receipt_requests WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        flash('err', 'Donation receipt request not found.');
        header('Location: ' . url('admin/donation-receipts.php'));
        exit;
    }
}

$paymentModes = donation_payment_modes();
$limits = donation_receipt_limits();
$token = donation_receipt_token();
$uploadErrors = [];

if (!$isNew && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $posted = $_POST['token'] ?? '';
    if (!is_string($posted) || !hash_equals($token, $posted)) {
        flash('err', 'Your session has expired. Please try again.');
        header('Location: ' . url('admin/donation-receipt-view.php?id=' . $id));
        exit;
    }

    if ($action === 'upload_receipt') {
        [$pdfUrl, $uploadErrors] = store_donation_receipt_pdf($_FILES['receipt_pdf'] ?? []);
        if (!$uploadErrors && $pdfUrl) {
            if (!empty($item['receipt_pdf'])) {
                delete_local_upload($item['receipt_pdf']);
            }
            $status = ($item['receipt_status'] ?? '') === 'sent' ? 'sent' : 'issued';
            $update = db()->prepare('UPDATE donation_receipt_requests SET receipt_pdf = ?, receipt_status = ? WHERE id = ?');
            $update->execute([$pdfUrl, $status, $id]);
            flash('ok', 'Receipt PDF uploaded.');
            header('Location: ' . url('admin/donation-receipt-view.php?id=' . $id));
            exit;
        }
    }

    if ($action === 'send_receipt' && !$uploadErrors) {
        $pdfPath = donation_receipt_local_path($item['receipt_pdf'] ?? null);
        if (!$pdfPath) {
            flash('err', 'Generate or upload a receipt PDF before emailing the donor.');
            header('Location: ' . url('admin/donation-receipt-view.php?id=' . $id));
            exit;
        }
        if (trim((string) $item['email']) === '') {
            flash('err', 'Add the donor’s Email ID and save the receipt before emailing it.');
            header('Location: ' . url('admin/donation-receipt-view.php?id=' . $id));
            exit;
        }
        $sent = send_donation_receipt_to_donor($item, $pdfPath);
        if ($sent) {
            $update = db()->prepare("UPDATE donation_receipt_requests SET receipt_status = 'sent', receipt_sent_at = NOW() WHERE id = ?");
            $update->execute([$id]);
            flash('ok', 'Receipt emailed to ' . $item['email'] . '.');
        } else {
            flash('err', 'Could not send email. ' . (mail_last_error() ?: 'Check Email settings and try again.'));
        }
        header('Location: ' . url('admin/donation-receipt-view.php?id=' . $id));
        exit;
    }
}

$adminTitle = $isNew ? 'Generate receipt' : 'Donation receipt';
$adminPage = 'donation-receipts';
$status = $item['receipt_status'] ?? 'pending';
$statusLabel = $status === 'sent' ? 'Emailed to donor' : ($status === 'issued' ? 'Receipt ready' : 'Awaiting receipt');
$hasPdf = !empty($item['receipt_pdf']);

$form = [];
foreach (donation_receipt_fields() as $field) {
    $form[$field] = (string) ($item[$field] ?? '');
}
if ($form['amount'] !== '') {
    $form['amount'] = preg_replace('/\.00$/', '', $form['amount']);
}
$form['receipt_no'] = (string) ($item['receipt_no'] ?: next_donation_receipt_no());
$form['receipt_date'] = (string) ($item['receipt_date'] ?: $today);

$asset = static fn(string $path): string => url($path) . '?v=' . filemtime(ROOT_PATH . '/' . $path);
$config = [
    'id' => $id,
    'hasPdf' => $hasPdf,
    'saveUrl' => url('admin/donation-receipt-save.php'),
    'templatePng' => url('admin/donation-receipt-template.php?type=png'),
    'templatePdf' => url('admin/donation-receipt-template.php?type=pdf'),
    'fonts' => [
        'regular' => $asset('assets/fonts/Lora-SemiBold.ttf'),
        'bold' => $asset('assets/fonts/Lora-Bold.ttf'),
        'rupee' => $asset('assets/fonts/NotoSerif-Rupee.ttf'),
    ],
    'libs' => [$asset('assets/js/vendor/pdf-lib.min.js'), $asset('assets/js/vendor/fontkit.umd.min.js')],
    'modes' => $paymentModes,
];

$textField = static function (string $name, string $label, bool $required, string $attrs = '', string $type = 'text') use ($form): void {
    ?>
    <label>
        <span class="field-label"><?= e($label) ?><?php if ($required): ?> <?= required_mark() ?><?php endif; ?></span>
        <input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($form[$name]) ?>"<?= $required ? ' required' : '' ?> <?= $attrs ?>>
    </label>
    <?php
};

require_once __DIR__ . '/header.php';
?>

<div class="panel-head">
    <h1 id="receipt-title"><?= $isNew ? 'Generate receipt' : e($item['name']) ?></h1>
    <a class="btn ghost" href="<?= url('admin/donation-receipts.php') ?>">Back to list</a>
</div>
<p class="lead">
    <?php if (!$isNew): ?>Created <?= format_date($item['created_at']) ?> · <?php endif; ?>
    <strong id="receipt-state"><?= $isNew ? 'New receipt' : e($statusLabel) ?></strong><span id="receipt-sent-at"><?php if (!empty($item['receipt_sent_at'])): ?> · Sent <?= format_date($item['receipt_sent_at']) ?><?php endif; ?></span>
</p>

<?php if ($uploadErrors): ?>
    <div class="flash error"><?= e(implode(' ', $uploadErrors)) ?></div>
<?php endif; ?>

<?php if (!empty($item['message']) || !empty($item['payment_proof'])): ?>
<div class="panel receipt-extra">
    <dl class="detail-list">
        <?php if (!empty($item['message'])): ?>
        <div>
            <dt>Donor note</dt>
            <dd class="message-preview"><?= e($item['message']) ?></dd>
        </div>
        <?php endif; ?>
        <?php if (!empty($item['payment_proof'])): ?>
        <div>
            <dt>Payment proof</dt>
            <dd><a href="<?= e(public_url($item['payment_proof'])) ?>" target="_blank" rel="noopener noreferrer">View uploaded file</a></dd>
        </div>
        <?php endif; ?>
    </dl>
</div>
<?php endif; ?>

<div class="receipt-builder">
    <form class="admin-form receipt-form" id="receipt-form" autocomplete="off">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <p class="form-fields-note"><?= required_mark() ?> Required fields. Empty optional fields print as “N/A”.</p>
        <div class="form-row">
            <label>
                <span class="field-label">Receipt No. <?= required_mark() ?> <span class="label-hint">(auto-suggested, editable)</span></span>
                <input type="text" name="receipt_no" class="receipt-no-auto" value="<?= e($form['receipt_no']) ?>" maxlength="30" required data-uppercase autocomplete="off" spellcheck="false">
            </label>
            <div class="receipt-date-field">
                <label class="field-label" id="receipt-date-label" for="receipt-date">Date <?= required_mark() ?></label>
                <div class="receipt-date">
                    <input type="date" id="receipt-date" name="receipt_date" value="<?= e($form['receipt_date']) ?>" min="2000-01-01" max="2099-12-31" data-today="<?= $today ?>" required>
                    <button type="button" class="receipt-date-btn" id="receipt-date-btn" aria-haspopup="dialog" aria-labelledby="receipt-date-label receipt-date-text">
                        <span id="receipt-date-text"><?= e(date('d/m/Y', strtotime($form['receipt_date']))) ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
                    </button>
                    <div class="receipt-cal" id="receipt-cal" role="dialog" aria-label="Choose receipt date" hidden></div>
                </div>
            </div>
        </div>
        <?php $textField('name', 'Donor Name (full name)', true, 'maxlength="' . $limits['name'] . '"'); ?>
        <div class="form-row">
            <?php $textField('pan', 'PAN Number', false, 'maxlength="10" placeholder="ABCDE1234F" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" title="10-character PAN, e.g. ABCDE1234F" data-uppercase'); ?>
            <?php $textField('gst', 'GST Number (if applicable)', false, 'maxlength="15" placeholder="07ABCDE1234F1Z5" pattern="[0-9]{2}[A-Za-z0-9]{13}" title="15-character GST number" data-uppercase'); ?>
        </div>
        <label>
            <span class="field-label">Address (with PIN) <?= required_mark() ?></span>
            <textarea name="address" rows="3" required maxlength="<?= $limits['address'] ?>"><?= e($form['address']) ?></textarea>
        </label>
        <div class="form-row">
            <?php $textField('phone', 'Mobile Number', true, 'maxlength="' . $limits['phone'] . '"', 'tel'); ?>
            <?php $textField('email', 'Email ID', false, 'maxlength="' . $limits['email'] . '"', 'email'); ?>
        </div>
        <div class="form-row">
            <?php $textField('amount', 'Donation Amount (₹)', true, 'inputmode="decimal" maxlength="15"'); ?>
            <label>
                <span class="field-label">Payment Mode <?= required_mark() ?></span>
                <select name="payment_mode" required>
                    <option value="">Choose one</option>
                    <?php foreach ($paymentModes as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $form['payment_mode'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="form-row">
            <?php $textField('transaction_ref', 'Transaction ID / UTR', false, 'maxlength="' . $limits['transaction_ref'] . '"'); ?>
            <?php $textField('donation_date', 'Transaction Date', true, 'min="2000-01-01" max="' . $today . '" data-date-picker', 'date'); ?>
        </div>
        <?php $textField('purpose', 'Donation Purpose (if any)', false, 'maxlength="' . $limits['purpose'] . '"'); ?>
    </form>

    <section class="panel receipt-preview" aria-label="Receipt preview">
        <div class="receipt-actions">
            <button class="btn" type="button" data-receipt-action="pdf" disabled>Download PDF</button>
            <button class="btn receipt-btn-image" type="button" data-receipt-action="png" disabled>Download Image (PNG)</button>
            <button class="btn btn-muted" type="button" data-receipt-action="save" disabled>Save receipt</button>
        </div>
        <p class="receipt-note">Downloading also saves the receipt. The image is a 300 DPI PNG (2480 × 3508 px).</p>
        <div class="flash" id="receipt-message" role="status" aria-live="polite" hidden></div>
        <div class="receipt-canvas-wrap">
            <canvas id="receipt-canvas" width="2480" height="3508" role="img" aria-label="Donation receipt preview"></canvas>
            <p class="receipt-loading" id="receipt-loading">Loading preview…</p>
        </div>
    </section>
</div>

<div class="panel receipt-saved" id="receipt-saved" <?= $isNew ? 'hidden' : '' ?>>
    <h2 class="detail-heading">Saved receipt PDF</h2>
    <p id="receipt-saved-empty" <?= $hasPdf ? 'hidden' : '' ?>>No receipt PDF saved yet.</p>
    <p id="receipt-saved-link" <?= $hasPdf ? '' : 'hidden' ?>><a class="btn btn-muted" href="<?= $hasPdf ? e(public_url($item['receipt_pdf'])) : '#' ?>" target="_blank" rel="noopener noreferrer">Open saved PDF</a></p>

    <form class="admin-form" method="post" id="receipt-send-form" action="<?= $isNew ? '' : e(url('admin/donation-receipt-view.php?id=' . $id)) ?>">
        <input type="hidden" name="action" value="send_receipt">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <?php $hasEmail = trim((string) $item['email']) !== ''; ?>
        <p id="receipt-send-note" <?= $hasEmail ? '' : 'hidden' ?>>Email the saved PDF to <strong id="receipt-send-email"><?= e($item['email']) ?></strong>. The donor receives the receipt as an attachment.</p>
        <p id="receipt-send-missing" <?= $hasEmail ? 'hidden' : '' ?>>To email this receipt, add the donor’s Email ID above and save.</p>
        <?php if (!mail_smtp_configured()): ?>
            <p class="flash info">SMTP is not set up, so emails may fail or go to spam. <a href="<?= url('admin/email-settings.php') ?>" target="_blank" rel="noopener">Open Email settings</a> and add your Gmail App Password.</p>
        <?php endif; ?>
        <div><button class="btn" type="submit" <?= $hasPdf && $hasEmail ? '' : 'disabled' ?>>Send receipt by email</button></div>
    </form>

    <details class="receipt-manual">
        <summary>Upload a different PDF manually</summary>
        <form class="admin-form" method="post" enctype="multipart/form-data" action="<?= $isNew ? '' : e(url('admin/donation-receipt-view.php?id=' . $id)) ?>">
            <input type="hidden" name="action" value="upload_receipt">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label>Upload or replace receipt PDF
                <input type="file" name="receipt_pdf" accept="application/pdf,.pdf" required>
            </label>
            <div><button class="btn btn-muted" type="submit">Save uploaded PDF</button></div>
        </form>
    </details>

    <p class="actions">
        <a class="danger" id="receipt-delete" href="<?= $isNew ? '#' : e(url('admin/donation-receipt-delete.php?id=' . $id)) ?>" onclick="return confirm('Move this receipt to trash?')">Delete</a>
    </p>
</div>

<script>window.HSF_RECEIPT = <?= json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e($asset('assets/js/donation-receipt.js')) ?>"></script>

<?php require_once __DIR__ . '/footer.php'; ?>
