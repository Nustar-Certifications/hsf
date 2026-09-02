<?php
require_once __DIR__ . '/auth.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('post', $id)) {
    flash('ok', 'Story moved to trash.');
}
header('Location: ' . url('admin/posts.php'));
exit;
