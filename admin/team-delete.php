<?php
require_once __DIR__ . '/auth.php';
ensure_team_members_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('team', $id)) {
    flash('ok', 'Team member moved to trash.');
}
header('Location: ' . url('admin/team.php'));
exit;
