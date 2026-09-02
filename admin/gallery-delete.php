<?php
require_once __DIR__ . '/auth.php';
ensure_gallery_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('gallery', $id)) {
    flash('ok', 'Photo moved to trash.');
}
header('Location: ' . url('admin/gallery.php'));
exit;
