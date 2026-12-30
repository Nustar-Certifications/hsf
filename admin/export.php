<?php
require_once __DIR__ . '/auth.php';
require_once dirname(__DIR__) . '/includes/admin_exports.php';

$type = (string) ($_GET['type'] ?? '');
$format = strtolower((string) ($_GET['format'] ?? 'csv'));
$types = admin_inbox_types();

if (!isset($types[$type])) {
    http_response_code(400);
    exit('Invalid export type.');
}

$allowedFormats = ['csv', 'excel', 'json'];
if (!in_array($format, $allowedFormats, true)) {
    http_response_code(400);
    exit('Invalid export format.');
}

$filters = admin_inbox_parse_filters();
$meta = $types[$type];
[$headers, $rows] = admin_inbox_export_rows($type, $filters);
$baseName = $meta['filename'] . '-' . date('Y-m-d');

if ($format === 'json') {
    admin_send_json_export($headers, $rows, $meta['label']);
    exit;
}

if ($format === 'excel') {
    admin_send_excel_export($headers, $rows, $meta['label'], $baseName);
    exit;
}

admin_send_csv_export($headers, $rows, $baseName);