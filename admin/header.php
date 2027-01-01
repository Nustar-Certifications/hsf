<?php
require_once __DIR__ . '/auth.php';
$adminPage = $adminPage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle ?? 'Dashboard') ?> | Humara Shikshalya</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="googlebot" content="noindex, nofollow">
    <link rel="icon" href="<?= url('assets/img/favicon.png') ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<aside class="sidebar">
    <img src="<?= url('assets/img/logo.png') ?>" alt="Humara Shikshalya Foundation (Regd.) — admin">
    <nav>
        <a class="<?= $adminPage === 'dashboard' ? 'active' : '' ?>" href="<?= url('admin/index.php') ?>">Overview</a>
        <a class="<?= $adminPage === 'hero' ? 'active' : '' ?>" href="<?= url('admin/hero-form.php') ?>">Hero section</a>
        <a class="<?= $adminPage === 'founder' ? 'active' : '' ?>" href="<?= url('admin/founder-form.php') ?>">Founder social</a>
        <a class="<?= $adminPage === 'posts' || $adminPage === 'new' ? 'active' : '' ?>" href="<?= url('admin/blog.php') ?>">Blog</a>
        <a class="<?= $adminPage === 'testimonials' ? 'active' : '' ?>" href="<?= url('admin/testimonials.php') ?>">Testimonials</a>
        <a class="<?= $adminPage === 'team' ? 'active' : '' ?>" href="<?= url('admin/team.php') ?>">Our Team</a>
        <a class="<?= $adminPage === 'programs' ? 'active' : '' ?>" href="<?= url('admin/programs.php') ?>">Programs</a>
        <a class="<?= $adminPage === 'gallery' ? 'active' : '' ?>" href="<?= url('admin/gallery.php') ?>">Gallery</a>
        <a class="<?= $adminPage === 'media-repair' ? 'active' : '' ?>" href="<?= url('admin/media-repair.php') ?>">Photo backup</a>
        <a class="<?= $adminPage === 'partners' ? 'active' : '' ?>" href="<?= url('admin/partners.php') ?>">Partners</a>
        <a class="<?= $adminPage === 'messages' ? 'active' : '' ?>" href="<?= url('admin/messages.php') ?>">Contact</a>
        <a class="<?= $adminPage === 'celebrations' ? 'active' : '' ?>" href="<?= url('admin/celebrations.php') ?>">Celebrations</a>
        <a class="<?= $adminPage === 'members' ? 'active' : '' ?>" href="<?= url('admin/members.php') ?>">Members</a>
        <a class="<?= $adminPage === 'donation-receipts' ? 'active' : '' ?>" href="<?= url('admin/donation-receipts.php') ?>">Donation receipts</a>
        <a class="<?= $adminPage === 'careers' ? 'active' : '' ?>" href="<?= url('admin/careers.php') ?>">Careers</a>
        <a class="<?= $adminPage === 'trash' ? 'active' : '' ?>" href="<?= url('admin/trash.php') ?>">
            Trash
            <?php $trashCount = trash_count(); if ($trashCount > 0): ?>
                <span class="nav-badge"><?= $trashCount ?></span>
            <?php endif; ?>
        </a>
        <a class="<?= $adminPage === 'email-settings' ? 'active' : '' ?>" href="<?= url('admin/email-settings.php') ?>">Email settings</a>
        <a href="<?= route('/') ?>" target="_blank">View website</a>
        <a href="<?= url('admin/logout.php') ?>">Logout</a>
    </nav>
</aside>
<script>
(function () {
    var sidebar = document.querySelector('.sidebar');
    var active = sidebar && sidebar.querySelector('a.active');
    if (!active) return;
    var overflow = active.getBoundingClientRect().bottom - sidebar.getBoundingClientRect().bottom;
    if (overflow > 0) sidebar.scrollTop += overflow + 28;
})();
</script>
<main class="admin-main">
    <?php if ($msg = flash('ok')): ?><div class="flash success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($msg = flash('err')): ?><div class="flash error"><?= e($msg) ?></div><?php endif; ?>
