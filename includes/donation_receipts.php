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

function donation_receipt_parse_filters(): array
{
    require_once __DIR__ . '/admin_exports.php';
    $filters = admin_inbox_parse_filters();
    $filters['basis'] = (($_GET['basis'] ?? '') === 'created') ? 'created' : 'transaction';
    return $filters;
}

function donation_receipt_row_day(array $row, string $basis): ?string
{
    if ($basis === 'created') {
        require_once __DIR__ . '/admin_exports.php';
        return admin_row_received_day($row);
    }
    $day = (string) ($row['donation_date'] ?? '');
    return donation_receipt_valid_date($day) ? $day : null;
}

function donation_receipt_row_in_range(array $row, string $basis, string $rangeStart, string $rangeEnd): bool
{
    $day = donation_receipt_row_day($row, $basis);
    if ($day === null) {
        return false;
    }
    if ($rangeStart !== '' && $day < $rangeStart) {
        return false;
    }
    if ($rangeEnd !== '' && $day > $rangeEnd) {
        return false;
    }
    return true;
}

function donation_receipt_fetch(?array $filters = null): array
{
    require_once __DIR__ . '/admin_exports.php';
    ensure_donation_receipt_requests_table();

    $filters = $filters ?? donation_receipt_parse_filters();
    if (!empty($filters['rangeInvalid'])) {
        return [];
    }

    $rows = db()->query('SELECT * FROM donation_receipt_requests WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
    $basis = (string) ($filters['basis'] ?? 'transaction');
    $rangeStart = (string) ($filters['rangeStart'] ?? '');
    $rangeEnd = (string) ($filters['rangeEnd'] ?? '');
    $q = (string) ($filters['q'] ?? '');

    if ($rangeStart !== '' || $rangeEnd !== '') {
        $rows = array_values(array_filter($rows, static function (array $row) use ($basis, $rangeStart, $rangeEnd): bool {
            return donation_receipt_row_in_range($row, $basis, $rangeStart, $rangeEnd);
        }));
    }
    if ($q !== '') {
        $searchFields = ['name', 'phone', 'email', 'pan', 'gst', 'receipt_no', 'transaction_ref', 'address', 'purpose'];
        $rows = array_values(array_filter($rows, static function (array $row) use ($q, $searchFields): bool {
            return admin_inbox_matches_query($row, $q, $searchFields);
        }));
    }

    return $rows;
}

function donation_receipt_status_label(array $row): string
{
    $status = (string) ($row['receipt_status'] ?? 'pending');
    if ($status === 'sent') {
        return 'Emailed';
    }
    if ($status === 'issued') {
        return 'PDF ready';
    }
    return 'Pending';
}

function donation_receipt_export_definition(): array
{
    $modes = donation_payment_modes();
    return [
        'headers' => [
            'Receipt No.',
            'Receipt Date',
            'Donor Name',
            'Mobile Number',
            'Email',
            'PAN',
            'GST',
            'Address',
            'Amount',
            'Payment Mode',
            'Transaction ID / UTR',
            'Transaction Date',
            'Purpose',
            'Status',
            'Created',
        ],
        'map' => static function (array $row) use ($modes): array {
            $orDash = static fn($value): string => trim((string) $value) !== '' ? (string) $value : 'N/A';
            return [
                $orDash($row['receipt_no'] ?? ''),
                !empty($row['receipt_date']) ? format_date((string) $row['receipt_date']) : '—',
                (string) $row['name'],
                (string) $row['phone'],
                $orDash($row['email'] ?? ''),
                $orDash($row['pan'] ?? ''),
                $orDash($row['gst'] ?? ''),
                (string) $row['address'],
                number_format((float) $row['amount'], 2, '.', ''),
                (string) ($modes[$row['payment_mode']] ?? $row['payment_mode']),
                $orDash($row['transaction_ref'] ?? ''),
                format_date((string) $row['donation_date']),
                $orDash($row['purpose'] ?? ''),
                donation_receipt_status_label($row),
                format_date((string) $row['created_at']),
            ];
        },
    ];
}

function donation_receipt_export_rows(array $filters): array
{
    $definition = donation_receipt_export_definition();
    $rows = [];
    $map = $definition['map'];
    foreach (donation_receipt_fetch($filters) as $item) {
        $rows[] = $map($item);
    }
    return [$definition['headers'], $rows];
}

function donation_receipt_export_query_string(array $filters): string
{
    $params = [];
    foreach (['q', 'month', 'from', 'to'] as $key) {
        $value = trim((string) ($filters[$key] ?? ''));
        if ($value !== '') {
            $params[$key] = $value;
        }
    }
    if (($filters['basis'] ?? 'transaction') === 'created') {
        $params['basis'] = 'created';
    }
    return http_build_query($params);
}

function donation_receipt_filter_total(array $rows): float
{
    $total = 0.0;
    foreach ($rows as $row) {
        $total += (float) ($row['amount'] ?? 0);
    }
    return $total;
}

function donation_receipt_saved_pdfs(array $rows): array
{
    $files = [];
    $used = [];
    foreach ($rows as $row) {
        $path = donation_receipt_local_path($row['receipt_pdf'] ?? null);
        if (!$path) {
            continue;
        }
        $name = donation_receipt_filename($row) . '.pdf';
        $base = $name;
        $n = 2;
        while (isset($used[$name])) {
            $name = preg_replace('/\.pdf$/', '', $base) . '-' . $n . '.pdf';
            $n++;
        }
        $used[$name] = true;
        $files[] = ['path' => $path, 'name' => $name];
    }
    return $files;
}
