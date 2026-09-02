<?php
require_once __DIR__ . '/auth.php';
ensure_testimonials_table();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id && move_to_trash('testimonial', $id)) {
    flash('ok', 'Testimonial moved to trash.');
}
header('Location: ' . url('admin/testimonials.php'));
exit;
