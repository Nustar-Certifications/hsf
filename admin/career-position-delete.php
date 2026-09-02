<?php
require_once __DIR__ . '/auth.php';
ensure_career_positions_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('career_position', $id)) {
    flash('ok', 'Position moved to trash.');
}
header('Location: ' . url('admin/careers.php'));
exit;
