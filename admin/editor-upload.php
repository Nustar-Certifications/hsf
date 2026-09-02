<?php
require_once __DIR__ . '/auth.php';

$file = $_FILES['upload'] ?? $_FILES['file'] ?? null;
$funcNum = $_GET['CKEditorFuncNum'] ?? '';
$url = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($file['name'])) {
    $message = 'No file uploaded.';
} elseif (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $message = 'Upload failed.';
} else {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowed, true) || $file['size'] > 8 * 1024 * 1024) {
        $message = 'Use JPG, PNG, WEBP or GIF under 8MB.';
    } else {
        $dir = ROOT_PATH . '/uploads/editor';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            $message = 'Could not save file.';
        } else {
            $name = 'editor-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            $dest = $dir . '/' . $name;
            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $url = url('uploads/editor/' . $name);
            } else {
                $message = 'Could not save file.';
            }
        }
    }
}

if ($funcNum !== '') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<script>window.parent.CKEDITOR.tools.callFunction('
        . (int) $funcNum . ', '
        . json_encode($url) . ', '
        . json_encode($message)
        . ');</script>';
    exit;
}

header('Content-Type: application/json; charset=utf-8');
if ($url === '') {
    http_response_code(400);
    echo json_encode(['uploaded' => 0, 'error' => ['message' => $message ?: 'Upload failed.']]);
    exit;
}

echo json_encode([
    'uploaded' => 1,
    'fileName' => basename($url),
    'url' => $url,
    'location' => $url,
]);
