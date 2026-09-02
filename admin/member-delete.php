<?php
require_once __DIR__ . '/auth.php';
ensure_member_applications_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('member', $id)) {
    flash('ok', 'Application moved to trash.');
}
header('Location: ' . url('admin/members.php'));
exit;
