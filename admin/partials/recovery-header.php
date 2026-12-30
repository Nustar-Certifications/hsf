<?php
if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Humara Shikshalya</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="googlebot" content="noindex, nofollow">
    <link rel="icon" href="<?= url('assets/img/favicon.png') ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>?v=<?= filemtime(__DIR__ . '/../../assets/css/admin.css') ?>">
</head>
<body class="login-body">
    <div class="login-bg" aria-hidden="true"></div>
    <div class="login-arc login-arc--1" aria-hidden="true"></div>
    <div class="login-arc login-arc--2" aria-hidden="true"></div>

    <main class="login-card recovery-card">
        <header class="login-card-header">
            <div class="login-card-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
            </div>
            <p class="login-site-name">Humara Shikshalya</p>
            <h1><?= e($pageTitle) ?></h1>
        </header>
        <p class="login-sub"><?= e($pageIntro) ?></p>

        <?php if (!empty($notice)): ?><div class="flash success" role="status"><?= e($notice) ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
