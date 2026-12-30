<?php
require_once dirname(__DIR__) . '/includes/config.php';

if (!admin_session_valid()) {
    header('Location: ' . url('admin/login.php'));
    exit;
}

ensure_trash_schema();
ensure_posts_schema();
