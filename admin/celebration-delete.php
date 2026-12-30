<?php
require_once __DIR__ . '/auth.php';
ensure_celebration_requests_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('celebration', $id)) {
    flash('ok', 'Celebration request moved to trash.');
}
header('Location: ' . url('admin/celebrations.php'));
exit;
