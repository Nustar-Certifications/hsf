<?php
require_once dirname(__DIR__) . '/includes/config.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: ' . url('admin/login.php'));
    exit;
}

ensure_trash_schema();
