<?php
require_once __DIR__ . '/auth.php';
ensure_contact_messages_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('message', $id)) {
    flash('ok', 'Message moved to trash.');
}
header('Location: ' . url('admin/messages.php'));
exit;
