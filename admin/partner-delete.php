<?php
require_once __DIR__ . '/auth.php';
ensure_partners_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('partner', $id)) {
    flash('ok', 'Partner moved to trash.');
}
header('Location: ' . url('admin/partners.php'));
exit;
