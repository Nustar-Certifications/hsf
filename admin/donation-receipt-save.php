<?php
require_once __DIR__ . '/auth.php';
ensure_donation_receipt_requests_table();

$respond = static function (array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload);
    exit;
};
$fail = static function (array $errors, int $status = 422) use ($respond): void {
    $respond(['ok' => false, 'errors' => $errors], $status);
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $fail(['Invalid request.'], 405);
}
$token = $_POST['token'] ?? '';
if (!is_string($token) || !hash_equals(donation_receipt_token(), $token)) {
    $fail(['Your session has expired. Reload the page and try again.'], 403);
}

$id = (int) ($_POST['id'] ?? 0);
$item = null;
if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM donation_receipt_requests WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        $fail(['This receipt request no longer exists.'], 404);
    }
}

$data = donation_receipt_input($_POST);
$errors = donation_receipt_validate($data);

$receiptNo = donation_receipt_normalize_no($_POST['receipt_no'] ?? '');
if ($receiptNo === '') {
    $receiptNo = !empty($item['receipt_no']) ? (string) $item['receipt_no'] : next_donation_receipt_no();
}
$receiptDate = donation_receipt_clean($_POST['receipt_date'] ?? '');
$exceptId = $item ? (int) $item['id'] : 0;

if (!donation_receipt_valid_date($receiptDate) || $receiptDate > '2099-12-31') {
    array_unshift($errors, 'Please select a valid receipt Date.');
}
$errors = array_merge(donation_receipt_validate_no($receiptNo, $exceptId), $errors);
if ($errors) {
    $fail($errors);
}

$values = donation_receipt_db_values($data) + ['receipt_no' => $receiptNo, 'receipt_date' => $receiptDate];
$normalized = array_map(static fn($value): string => (string) $value, $values);

if (($_POST['step'] ?? '') === 'check') {
    $respond(['ok' => true, 'data' => $normalized]);
}

// The PDF was rendered with the number returned by the check step.
if (donation_receipt_normalize_no($_POST['receipt_no'] ?? '') !== $receiptNo) {
    $fail(['Receipt No. changed while saving. Please try again.']);
}

$file = $_FILES['receipt_pdf'] ?? [];
$tmp = is_string($file['tmp_name'] ?? null) ? $file['tmp_name'] : '';
if (!is_uploaded_file($tmp) || file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') {
    $fail(['The generated PDF could not be uploaded. Please try again.']);
}
[$pdfUrl, $uploadErrors] = store_donation_receipt_pdf($file);
if ($uploadErrors || !$pdfUrl) {
    $fail($uploadErrors ?: ['Could not save the receipt PDF.']);
}

$changed = true;
if ($item) {
    $changed = false;
    foreach ($values as $column => $value) {
        $same = $column === 'amount'
            ? number_format((float) $item[$column], 2, '.', '') === $value
            : (string) $item[$column] === (string) $value;
        if (!$same) {
            $changed = true;
            break;
        }
    }
}

$status = ($item && !$changed && $item['receipt_status'] === 'sent') ? 'sent' : 'issued';
$values['receipt_pdf'] = $pdfUrl;
$values['receipt_status'] = $status;
if ($status !== 'sent') {
    $values['receipt_sent_at'] = null;
}

try {
    if ($item) {
        $sets = implode(', ', array_map(static fn($column): string => "$column = ?", array_keys($values)));
        $stmt = db()->prepare("UPDATE donation_receipt_requests SET $sets WHERE id = ?");
        $stmt->execute([...array_values($values), $id]);
    } else {
        $stmt = db()->prepare('INSERT INTO donation_receipt_requests (' . implode(', ', array_keys($values)) . ') VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')');
        $stmt->execute(array_values($values));
        $id = (int) db()->lastInsertId();
    }
} catch (PDOException $e) {
    delete_local_upload($pdfUrl);
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        $fail(['This Receipt No. is already used. Please enter a different number.']);
    }
    error_log('Donation receipt save failed: ' . $e->getMessage());
    $fail(['Could not save the receipt. Please try again.'], 500);
}

if ($item && !empty($item['receipt_pdf'])) {
    delete_local_upload($item['receipt_pdf']);
}

$respond([
    'ok' => true,
    'id' => $id,
    'data' => $normalized,
    'status' => $status,
    'pdfUrl' => $pdfUrl,
    'viewUrl' => url('admin/donation-receipt-view.php?id=' . $id),
    'deleteUrl' => url('admin/donation-receipt-delete.php?id=' . $id),
    'filename' => donation_receipt_filename($normalized),
]);
