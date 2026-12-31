<?php
/**
 * Donation receipt validation and numbering.
 * Field order and limits follow the printed receipt template.
 */

const DONATION_RECEIPT_PREFIX = 'HSF/RC/';

function donation_receipt_limits(): array
{
    return [
        'name' => 100,
        'address' => 500,
        'phone' => 20,
        'email' => 80,
        'transaction_ref' => 60,
        'purpose' => 120,
    ];
}

function donation_receipt_today(): string
{
    return (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
}

function donation_receipt_fields(): array
{
    return ['name', 'pan', 'gst', 'address', 'phone', 'email', 'amount', 'payment_mode', 'transaction_ref', 'donation_date', 'purpose'];
}

function donation_receipt_clean($value): string
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    return trim(preg_replace('/[\s\p{Z}\p{Cc}]+/u', ' ', $value) ?? '');
}

function donation_receipt_input(array $source): array
{
    $data = [];
    foreach (donation_receipt_fields() as $field) {
        $data[$field] = donation_receipt_clean($source[$field] ?? '');
    }
    foreach (['pan', 'gst'] as $field) {
        $data[$field] = strtoupper(str_replace(' ', '', $data[$field]));
    }
    $data['amount'] = str_replace([',', '₹', ' '], '', $data['amount']);
    return $data;
}

function donation_receipt_valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && $value >= '2000-01-01';
}

function donation_receipt_validate(array $data): array
{
    $errors = [];
    $labels = [
        'name' => 'Donor Name',
        'address' => 'Address',
        'phone' => 'Mobile Number',
        'email' => 'Email ID',
        'transaction_ref' => 'Transaction ID / UTR',
        'purpose' => 'Donation Purpose',
    ];
    $limits = donation_receipt_limits();
    foreach ($labels as $field => $label) {
        if (mb_strlen($data[$field]) > $limits[$field]) {
            $errors[] = $label . ' must be ' . $limits[$field] . ' characters or fewer.';
        }
    }

    if ($data['name'] === '') {
        $errors[] = 'Please enter the Donor Name.';
    }
    if ($data['pan'] !== '' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $data['pan'])) {
        $errors[] = 'Please enter a valid PAN Number (e.g. ABCDE1234F) or leave it blank.';
    }
    if ($data['gst'] !== '' && !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $data['gst'])) {
        $errors[] = 'Please enter a valid 15-character GST Number or leave it blank.';
    }
    if ($data['address'] === '') {
        $errors[] = 'Please enter the Address.';
    }

    $digits = preg_replace('/\D+/', '', $data['phone']) ?? '';
    if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
        $digits = substr($digits, 2);
    }
    if (!preg_match('/^[6-9]\d{9}$/', $digits) || !preg_match('/^[0-9+\-\s()]+$/', $data['phone'])) {
        $errors[] = 'Please enter a valid 10-digit Mobile Number.';
    }
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid Email ID or leave it blank.';
    }
    if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $data['amount']) || (float) $data['amount'] <= 0) {
        $errors[] = 'Please enter a valid Donation Amount.';
    }
    if (!isset(donation_payment_modes()[$data['payment_mode']])) {
        $errors[] = 'Please choose a Payment Mode.';
    }
    if (!donation_receipt_valid_date($data['donation_date']) || $data['donation_date'] > donation_receipt_today()) {
        $errors[] = 'Please enter a valid Transaction Date (today or earlier).';
    }

    return $errors;
}

/** Column => value map ready for INSERT / UPDATE. */
function donation_receipt_db_values(array $data): array
{
    $values = [];
    foreach (donation_receipt_fields() as $field) {
        $values[$field] = $data[$field];
    }
    foreach (['pan', 'gst', 'purpose'] as $field) {
        $values[$field] = $data[$field] !== '' ? $data[$field] : null;
    }
    $values['amount'] = number_format((float) $data['amount'], 2, '.', '');
    return $values;
}

function next_donation_receipt_no(): string
{
    $max = 0;
    $stmt = db()->prepare('SELECT receipt_no FROM donation_receipt_requests WHERE receipt_no LIKE ?');
    $stmt->execute([DONATION_RECEIPT_PREFIX . '%']);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $no) {
        $suffix = substr((string) $no, strlen(DONATION_RECEIPT_PREFIX));
        if (preg_match('/^\d{1,9}$/', $suffix)) {
            $max = max($max, (int) $suffix);
        }
    }
    return DONATION_RECEIPT_PREFIX . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
}

function donation_receipt_normalize_no($value): string
{
    return strtoupper(str_replace(' ', '', donation_receipt_clean($value)));
}

function donation_receipt_no_in_use(string $receiptNo, int $exceptId = 0): bool
{
    $stmt = db()->prepare('SELECT id FROM donation_receipt_requests WHERE receipt_no = ? AND id <> ? LIMIT 1');
    $stmt->execute([$receiptNo, $exceptId]);
    return (bool) $stmt->fetch();
}

function donation_receipt_validate_no(string $receiptNo, int $exceptId = 0): array
{
    if ($receiptNo === '') {
        return ['Please enter the Receipt No.'];
    }
    if (mb_strlen($receiptNo) > 30) {
        return ['Receipt No. must be 30 characters or fewer.'];
    }
    if (!preg_match('/^[A-Z0-9][A-Z0-9\/\-_.]{0,29}$/', $receiptNo)) {
        return ['Receipt No. can use letters, numbers, /, -, _ and . only.'];
    }
    if (donation_receipt_no_in_use($receiptNo, $exceptId)) {
        return ['This Receipt No. is already used. Please enter a different number.'];
    }
    return [];
}

function donation_receipt_filename(array $row): string
{
    $parts = array_filter([(string) ($row['receipt_no'] ?? ''), (string) ($row['name'] ?? '')]);
    $slug = trim(substr(trim(preg_replace('/[^A-Za-z0-9]+/', '-', implode('-', $parts)) ?? '', '-'), 0, 60), '-');
    return 'Donation-Receipt' . ($slug !== '' ? '-' . $slug : '');
}

function donation_receipt_token(): string
{
    if (empty($_SESSION['donation_receipt_token'])) {
        $_SESSION['donation_receipt_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['donation_receipt_token'];
}
