<?php
require_once __DIR__ . '/config.php';

$seoMeta = seo_build_meta([
    'title' => $page_title_full ?? null,
    'page_title' => $page_title ?? null,
    'page_desc' => $page_desc ?? null,
    'description' => $page_desc ?? null,
    'keywords' => $page_keywords ?? null,
    'image' => $page_image ?? null,
    'type' => $page_og_type ?? 'website',
    'robots' => $page_robots ?? null,
    'canonical' => $page_canonical ?? current_canonical_url(),
    'schema' => $page_schema ?? 'WebPage',
]);

$seoExtra = $seo_extra ?? [];
if (strlen($seoMeta['description']) > 160) {
    $seoMeta['description'] = excerpt($seoMeta['description'], 155);
}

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
<!-- Website designed, developed and SEO by Akash Verma -->
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php render_seo_head($seoMeta, $seoExtra); ?>
    <meta name="keywords" content="<?= e($seoMeta['keywords']) ?>">
    <link rel="icon" href="<?= url('assets/img/favicon.png') ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= url('assets/img/favicon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@500;600&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
    <div class="topbar">
        <div class="container topbar-inner">
            <span class="topbar-motto" lang="hi">देने के लिए दान, लेने के लिए ज्ञान, त्यागने के लिए अभिमान</span>
            <div class="topbar-links">
                <?php render_social_icons('topbar'); ?>
            </div>
        </div>
    </div>
    <header class="site-header" id="siteHeader">
        <div class="container header-inner">
            <a class="brand" href="<?= route('/') ?>">
                <img src="<?= url('assets/img/logo.png') ?>" alt="Humara Shikshalya Foundation (Regd.)" width="600" height="230" decoding="async">
            </a>
            <div class="header-quick">
                <a class="header-quick-btn header-quick-btn--contact <?= is_active('contact.php') ?>" href="<?= route('contact') ?>" aria-label="Contact Us" title="Contact Us">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16.5v2.8a1.8 1.8 0 0 1-2 1.8A18 18 0 0 1 2.9 5a1.8 1.8 0 0 1 1.8-2h2.8a1.8 1.8 0 0 1 1.8 1.6c.1.9.4 1.8.7 2.6a1.8 1.8 0 0 1-.4 1.9L8.4 10.3a14.5 14.5 0 0 0 5.3 5.3l1.2-1.2a1.8 1.8 0 0 1 1.9-.4c.8.3 1.7.6 2.6.7a1.8 1.8 0 0 1 1.6 1.8Z"/>
                    </svg>
                </a>
                <a class="header-quick-btn header-quick-btn--donate <?= is_active('donation.php') ?>" href="<?= route('donation') ?>" aria-label="Donate Now" title="Donate Now">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 21s-7.5-4.9-9.7-9.2C.6 8.4 2.6 4.3 6.5 4c2.2-.2 4.3 1 5.5 2.9C13.2 5 15.3 3.8 17.5 4c3.9.3 5.9 4.4 4.2 7.8C19.5 16.1 12 21 12 21Z"/>
                    </svg>
                </a>
            </div>
            <button class="nav-toggle" id="navToggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="siteNav">
                <span></span><span></span><span></span>
            </button>
            <nav class="nav" id="siteNav" aria-label="Primary">
                <?php
                $navItems = [
                    ['Home', route('/'), is_active('index.php'), '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z"/>'],
                    ['About', route('about'), is_active('about.php'), '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4.5M12 8h.01"/>'],
                    ['Our Team', route('team'), is_active('team.php'), '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.7a3.5 3.5 0 0 1 0 6.6M18.5 14.3A6.5 6.5 0 0 1 21.5 20"/>'],
                    ['Programs', route('programs'), is_active('programs.php'), '<path d="m2 9 10-5 10 5-10 5Z"/><path d="M6 11.2V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.8M22 9v5.5"/>'],
                    ['Award & Recognition', route('gallery'), is_active('gallery.php'), '<circle cx="12" cy="9" r="6"/><path d="m8.5 14-1.5 7.5 5-3 5 3-1.5-7.5"/>'],
                    ['Blog', route('blog'), is_active('blog.php') || is_active('blog-single.php') ? 'active' : '', '<path d="M12 6.5C10 5 7 4.5 3 5v14c4-.5 7 0 9 1.5 2-1.5 5-2 9-1.5V5c-4-.5-7 0-9 1.5Zm0 0v14"/>'],
                    ['Join us', route('become-a-member'), is_active('become-a-member.php'), '<circle cx="9.5" cy="8" r="3.5"/><path d="M3 20a6.5 6.5 0 0 1 13 0M19 8v6M16 11h6"/>'],
                ];
                ?>
                <div class="nav-links">
                    <?php foreach ($navItems as [$navLabel, $navHref, $navActive, $navIcon]): ?>
                    <a class="<?= $navActive ?>" href="<?= $navHref ?>"<?= $navActive ? ' aria-current="page"' : '' ?>><span class="nav-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $navIcon ?></svg></span><?= e($navLabel) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="nav-actions">
                    <a class="btn nav-cta nav-cta--contact <?= is_active('contact.php') ?>" href="<?= route('contact') ?>"<?= is_active('contact.php') ? ' aria-current="page"' : '' ?>>
                        <svg class="nav-cta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9 9 0 0 1-3.9-.9L3 20.5l1.6-4.6A8.2 8.2 0 0 1 3 11.5 8.4 8.4 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5Z"/>
                            <path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/>
                        </svg>
                        Contact Us
                    </a>
                    <a class="btn btn-red nav-cta nav-cta--donate <?= is_active('donation.php') ?>" href="<?= route('donation') ?>"<?= is_active('donation.php') ? ' aria-current="page"' : '' ?>>
                        <svg class="nav-cta-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 21s-7.5-4.9-9.7-9.2C.6 8.4 2.6 4.3 6.5 4c2.2-.2 4.3 1 5.5 2.9C13.2 5 15.3 3.8 17.5 4c3.9.3 5.9 4.4 4.2 7.8C19.5 16.1 12 21 12 21Z"/>
                        </svg>
                        Donate Now
                    </a>
                </div>
            </nav>
        </div>
    </header>
    <div class="nav-backdrop" id="navBackdrop"></div>
    <main>
