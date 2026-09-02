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
    <link rel="icon" href="<?= url('assets/img/logo.png') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="admin-body">
<aside class="sidebar">
    <img src="<?= url('assets/img/logo.png') ?>" alt="Logo">
    <nav>
        <a class="<?= $adminPage === 'dashboard' ? 'active' : '' ?>" href="<?= url('admin/index.php') ?>">Overview</a>
        <a class="<?= $adminPage === 'hero' ? 'active' : '' ?>" href="<?= url('admin/hero-form.php') ?>">Hero section</a>
        <a class="<?= $adminPage === 'posts' ? 'active' : '' ?>" href="<?= url('admin/posts.php') ?>">Blog posts</a>
        <a class="<?= $adminPage === 'new' ? 'active' : '' ?>" href="<?= url('admin/post-form.php') ?>">Add story</a>
        <a class="<?= $adminPage === 'testimonials' ? 'active' : '' ?>" href="<?= url('admin/testimonials.php') ?>">Testimonials</a>
        <a class="<?= $adminPage === 'team' ? 'active' : '' ?>" href="<?= url('admin/team.php') ?>">Our Team</a>
        <a class="<?= $adminPage === 'programs' ? 'active' : '' ?>" href="<?= url('admin/programs.php') ?>">Programs</a>
        <a class="<?= $adminPage === 'gallery' ? 'active' : '' ?>" href="<?= url('admin/gallery.php') ?>">Gallery</a>
        <a class="<?= $adminPage === 'partners' ? 'active' : '' ?>" href="<?= url('admin/partners.php') ?>">Partners</a>
        <a class="<?= $adminPage === 'messages' ? 'active' : '' ?>" href="<?= url('admin/messages.php') ?>">Messages</a>
        <a class="<?= $adminPage === 'members' ? 'active' : '' ?>" href="<?= url('admin/members.php') ?>">Members</a>
        <a class="<?= $adminPage === 'careers' ? 'active' : '' ?>" href="<?= url('admin/careers.php') ?>">Careers</a>
        <a class="<?= $adminPage === 'trash' ? 'active' : '' ?>" href="<?= url('admin/trash.php') ?>">
            Trash
            <?php $trashCount = trash_count(); if ($trashCount > 0): ?>
                <span class="nav-badge"><?= $trashCount ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= url('index.php') ?>" target="_blank">View website</a>
        <a href="<?= url('admin/logout.php') ?>">Logout</a>
    </nav>
</aside>
<main class="admin-main">
    <?php if ($msg = flash('ok')): ?><div class="flash success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($msg = flash('err')): ?><div class="flash error"><?= e($msg) ?></div><?php endif; ?>
