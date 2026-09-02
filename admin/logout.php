<?php
require_once dirname(__DIR__) . '/includes/config.php';
$_SESSION = [];
session_destroy();
header('Location: ' . url('admin/login.php'));
exit;
