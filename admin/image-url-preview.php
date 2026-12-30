<?php
require_once __DIR__ . '/auth.php';
require_once ROOT_PATH . '/includes/remote_image.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function image_preview_reply(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    image_preview_reply(['ok' => false, 'error' => 'Invalid request.'], 405);
}
if (!admin_csrf_valid()) {
    image_preview_reply(['ok' => false, 'error' => 'Your session expired. Please reload the page.'], 403);
}

$link = trim(admin_post('image_url'));
if ($link === '') {
    image_preview_reply(['ok' => false, 'error' => 'Please paste a link first.'], 400);
}

// Release the session lock while the remote image downloads.
session_write_close();

$img = remote_image_get($link);
if ($img['error'] !== '') {
    image_preview_reply(['ok' => false, 'error' => $img['error']], 422);
}

image_preview_reply([
    'ok' => true,
    'src' => 'data:' . $img['mime'] . ';base64,' . base64_encode($img['bytes']),
    'width' => $img['width'],
    'height' => $img['height'],
]);
