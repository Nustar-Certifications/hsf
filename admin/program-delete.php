<?php
require_once __DIR__ . '/auth.php';
ensure_programs_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('program', $id)) {
    flash('ok', 'Program moved to trash.');
}
header('Location: ' . url('admin/programs.php'));
exit;
