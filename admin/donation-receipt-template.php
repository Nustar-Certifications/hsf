<?php
require_once __DIR__ . '/auth.php';
session_write_close();

$templates = [
    'pdf' => ['template.pdf', 'application/pdf'],
    'png' => ['template.png', 'image/png'],
];
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (!isset($templates[$type])) {
    http_response_code(404);
    exit;
}

[$file, $mime] = $templates[$type];
$path = ROOT_PATH . '/includes/receipt-template/' . $file;
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

$etag = '"' . md5($file . filemtime($path) . filesize($path)) . '"';
header_remove('Pragma');
header_remove('Expires');
header('Cache-Control: private, no-cache');
header('ETag: ' . $etag);
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
