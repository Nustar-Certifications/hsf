<?php
require_once __DIR__ . '/auth.php';
require_once dirname(__DIR__) . '/includes/admin_exports.php';

ensure_donation_receipt_requests_table();

$format = strtolower((string) ($_GET['format'] ?? 'excel'));
$allowedFormats = ['csv', 'excel', 'json', 'zip'];
if (!in_array($format, $allowedFormats, true)) {
    http_response_code(400);
    exit('Invalid export format.');
}

$filters = donation_receipt_parse_filters();
$rows = donation_receipt_fetch($filters);
$baseName = 'donation-receipts-' . date('Y-m-d');

if ($format === 'zip') {
    $files = donation_receipt_saved_pdfs($rows);
    if (!$files) {
        flash('err', 'No saved receipt PDFs match this filter. Generate the receipts first, then download.');
        $query = donation_receipt_export_query_string($filters);
        header('Location: ' . url('admin/donation-receipts.php' . ($query !== '' ? '?' . $query : '')));
        exit;
    }
    if (!class_exists('ZipArchive')) {
        flash('err', 'Bulk PDF download is not available on this server.');
        header('Location: ' . url('admin/donation-receipts.php'));
        exit;
    }

    $tmp = tempnam(sys_get_temp_dir(), 'hsfzip');
    if ($tmp === false) {
        flash('err', 'Could not prepare the receipt download. Please try again.');
        header('Location: ' . url('admin/donation-receipts.php'));
        exit;
    }

    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        @unlink($tmp);
        flash('err', 'Could not prepare the receipt download. Please try again.');
        header('Location: ' . url('admin/donation-receipts.php'));
        exit;
    }
    foreach ($files as $file) {
        $zip->addFile($file['path'], $file['name']);
    }
    $zip->close();

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $baseName . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    header('X-Content-Type-Options: nosniff');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

[$headers, $exportRows] = donation_receipt_export_rows($filters);
$title = '80G donation receipts';

if ($format === 'json') {
    admin_send_json_export($headers, $exportRows, $title);
    exit;
}

if ($format === 'excel') {
    admin_send_excel_export($headers, $exportRows, $title, $baseName);
    exit;
}

admin_send_csv_export($headers, $exportRows, $baseName);
