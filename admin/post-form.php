<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
header('Location: ' . url('admin/blog.php' . ($id ? '?edit=' . $id : '')));
exit;