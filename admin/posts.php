<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$target = url('admin/blog.php' . ($id ? '?edit=' . $id : ''));
header('Location: ' . $target);
exit;
