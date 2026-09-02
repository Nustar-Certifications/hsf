<?php
require_once __DIR__ . '/config.php';

$seoMeta = seo_build_meta([
    'title' => $page_title_full ?? null,
    'page_title' => $page_title ?? null,
    'page_desc' => $page_desc ?? null,
    'description' => $page_desc ?? null,
    'image' => $page_image ?? null,
    'type' => $page_og_type ?? 'website',
    'robots' => $page_robots ?? null,
    'canonical' => $page_canonical ?? current_canonical_url(),
    'schema' => $page_schema ?? 'WebPage',
]);

if (strlen($seoMeta['title']) > 60) {
    $seoMeta['title'] = preg_replace('/\s*\|\s*Humara Shikshalya(?: \(Regd\.\))?$/', '', $seoMeta['title']) ?: $seoMeta['title'];
}
if (strlen($seoMeta['description']) > 160) {
    $seoMeta['description'] = excerpt($seoMeta['description'], 155);
}

$seoExtra = $seo_extra ?? [];
if (empty($seoExtra['breadcrumbs'])) {
    $script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    $crumbs = [['name' => 'Home', 'url' => absolute_url('/')]];
    if ($script !== 'index.php') {
        $crumbs[] = [
            'name' => $page_title ?? $seoMeta['title'],
            'url' => $seoMeta['canonical'],
        ];
    }
    $seoExtra['breadcrumbs'] = $crumbs;
}

// Rewrite legacy "/hsf/..." asset paths when the site runs at domain root (live).
if (BASE_URL !== '/hsf') {
    ob_start(static function (string $html): string {
        return preg_replace('#([\"\'\\(=])/hsf/#', '$1/', $html) ?? $html;
    });
}
?>
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php render_seo_head($seoMeta, $seoExtra); ?>
    <meta name="keywords" content="<?= e($seoMeta['keywords']) ?>">
    <link rel="icon" href="<?= url('assets/img/logo.png') ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= url('assets/img/logo.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
    <div class="topbar">
        <div class="container topbar-inner">
            <span>Registered NGO · Education for every child</span>
            <div class="topbar-links">
                <?php render_social_icons('topbar'); ?>
                <a class="topbar-phone" href="tel:<?= e(SITE_PHONE_TEL) ?>"><?= e(SITE_PHONE_DISPLAY) ?></a>
            </div>
        </div>
    </div>
    <header class="site-header" id="siteHeader">
        <div class="container header-inner">
            <a class="brand" href="<?= route('/') ?>">
                <img src="<?= url('assets/img/logo.png') ?>" alt="Humara Shikshalya logo">
            </a>
            <button class="nav-toggle" id="navToggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="siteNav">
                <span></span><span></span><span></span>
            </button>
            <nav class="nav" id="siteNav" aria-label="Primary">
                <div class="nav-mobile-head">
                    <p class="eyebrow">Explore</p>
                    <p>Find your way around</p>
                </div>
                <div class="nav-links">
                    <a class="<?= is_active('index.php') ?>" href="<?= route('/') ?>">Home</a>
                    <a class="<?= is_active('about.php') ?>" href="<?= route('about') ?>">About</a>
                    <a class="<?= is_active('team.php') ?>" href="<?= route('team') ?>">Our Team</a>
                    <a class="<?= is_active('programs.php') ?>" href="<?= route('programs') ?>">Programs</a>
                    <a class="<?= is_active('partners.php') ?>" href="<?= route('partners') ?>">Partners</a>
                    <a class="<?= is_active('gallery.php') ?>" href="<?= route('gallery') ?>">Award & Recognition</a>
                    <a class="<?= is_active('blog.php') || is_active('blog-single.php') ? 'active' : '' ?>" href="<?= route('blog') ?>">Blog</a>
                    <a class="<?= is_active('member.php') ?>" href="<?= route('member') ?>">Join us</a>
                    <a class="<?= is_active('contact.php') ?>" href="<?= route('contact') ?>">Contact</a>
                </div>
                <div class="nav-mobile-foot">
                    <a class="btn btn-red nav-cta" href="<?= route('contact') ?>">Donate</a>
                    <div class="nav-mobile-meta">
                        <a class="nav-phone" href="tel:<?= e(SITE_PHONE_TEL) ?>">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6.6 4.8c.4-1 1.5-1.4 2.5-1l2 1c.9.4 1.2 1.5.8 2.4l-.8 1.7c-.2.4-.1.9.2 1.2 1.1 1.3 2.5 2.4 4.1 3.2.4.2.9.2 1.2-.1l1.6-1.1c.9-.6 2.1-.4 2.6.5l1.2 2c.6 1 .3 2.2-.7 2.7-1.5.8-3.3 1.2-5.2.5-3.4-1.3-6.4-3.8-8.4-7.2-1.2-2-.1-4.4 1-5.8Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                            <?= e(SITE_PHONE_DISPLAY) ?>
                        </a>
                        <?php render_social_icons('nav'); ?>
                    </div>
                </div>
            </nav>
        </div>
    </header>
    <div class="nav-backdrop" id="navBackdrop"></div>
    <main>
