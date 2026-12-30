<?php
require_once __DIR__ . '/auth.php';
ensure_donation_receipt_requests_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('donation_receipt', $id)) {
    flash('ok', 'Donation receipt request moved to trash.');
}
header('Location: ' . url('admin/donation-receipts.php'));
exit;