<?php

/**
 * Absolute public URL for SEO tags (canonical, Open Graph, sitemap).
 * Converts app paths like /hsf/about.php to SITE_URL/about.php.
 */
function absolute_url(string $path = ''): string
{
    if ($path !== '' && preg_match('#^https?://#i', $path)) {
        return $path;
    }

    $base = rtrim(BASE_URL, '/');
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = substr($path, strlen($base)) ?: '/';
    }

    if ($path === '' || $path === '/') {
        return rtrim(SITE_URL, '/') . '/';
    }

    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

function current_request_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH);
    return is_string($path) && $path !== '' ? $path : '/';
}

function current_canonical_url(?string $override = null): string
{
    if ($override) {
        return absolute_url($override);
    }

    $script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    $query = [];

    if ($script === 'blog-single.php' || $script === 'blog.php') {
        $slug = trim((string) ($_GET['slug'] ?? ''));
        if ($slug !== '') {
            return absolute_url(blog_post_url($slug));
        }
        if ($script === 'blog.php') {
            return absolute_url(url('blog.php'));
        }
    }

    if ($script === 'index.php') {
        return absolute_url('/');
    }

    return absolute_url(url($script));
}

function seo_defaults(): array
{
    $defaultDesc = 'Humara Shikshalya (Regd.) is a Section 8 NGO in New Delhi for free education, child support and community care.';
    $defaultImage = absolute_url(url('assets/img/favicon.png'));

    return [
        'title' => SITE_NAME . ' | ' . SITE_TAGLINE,
        'description' => $defaultDesc,
        'image' => $defaultImage,
        'type' => 'website',
        'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
        'canonical' => current_canonical_url(),
        'schema' => 'WebPage',
    ];
}

function seo_build_meta(array $overrides = []): array
{
    $defaults = seo_defaults();
    $title = $overrides['title'] ?? null;
    $description = $overrides['description'] ?? null;
    $image = $overrides['image'] ?? null;
    $type = $overrides['type'] ?? $defaults['type'];
    $robots = $overrides['robots'] ?? $defaults['robots'];
    $canonical = $overrides['canonical'] ?? $defaults['canonical'];
    $schema = $overrides['schema'] ?? $defaults['schema'];

    if (!$title) {
        $pageTitle = trim((string) ($overrides['page_title'] ?? ''));
        if ($pageTitle === '') {
            $title = $defaults['title'];
        } elseif (preg_match('/humara\s+shikshalya/i', $pageTitle)) {
            $title = $pageTitle;
        } else {
            $title = $pageTitle . ' | Humara Shikshalya';
        }
    }

    if (!$description) {
        $description = $overrides['page_desc'] ?? $defaults['description'];
    }

    $description = excerpt((string) $description, 160);

    if (!$image) {
        $image = $defaults['image'];
    } else {
        $image = absolute_url($image);
    }

    return [
        'title' => $title,
        'description' => $description,
        'image' => $image,
        'keywords' => $overrides['keywords'] ?? seo_keywords_for_page($overrides['page_title'] ?? ($overrides['title'] ?? '')),
        'type' => $type,
        'robots' => $robots,
        'canonical' => absolute_url($canonical),
        'schema' => $schema,
        'url' => absolute_url($canonical),
    ];
}

function seo_keywords_for_page(string $pageTitle = ''): string
{
    $script = basename($_SERVER['PHP_SELF'] ?? '');
    $byScript = [
        'index.php' => 'Humara Shikshalya, NGO in Delhi, free education, Section 8 NGO, Laxmi Nagar, women empowerment, Noida',
        'about.php' => 'Humara Shikshalya about, Section 8 NGO Delhi, education NGO, Laxmi Nagar, founded 2022',
        'programs.php' => 'Humara Shikshalya programs, free education Delhi, women empowerment, child support, Noida',
        'team.php' => 'Humara Shikshalya team, NGO Delhi, educators, volunteers, organisers',
        'gallery.php' => 'Humara Shikshalya awards, NGO recognition Delhi, education NGO',
        'blog.php' => 'Humara Shikshalya blog, NGO stories Delhi, education updates, field notes',
        'blog-single.php' => 'Humara Shikshalya blog, NGO stories Delhi, education updates',
        'become-a-member.php' => 'volunteer Humara Shikshalya, become a member, NGO Delhi volunteer, support children',
        'donation.php' => 'donate Humara Shikshalya, 80G donation, 12A NGO Delhi, Section 8 NGO',
        'contact.php' => 'contact Humara Shikshalya, NGO Laxmi Nagar, Delhi NGO phone, volunteer, donate',
        'celebrate-with-ngo-kids.php' => 'celebrate birthday with NGO kids, HSF Birthday Experience, sponsored celebration, anniversary with children Delhi',
        'career.php' => 'Humara Shikshalya careers, NGO jobs Delhi, internship, work with NGO',
        'privacy-policy.php' => 'Humara Shikshalya privacy policy',
        'terms-of-service.php' => 'Humara Shikshalya terms of service',
    ];
    if (isset($byScript[$script])) {
        return $byScript[$script];
    }

    $pageTitle = strtolower($pageTitle);
    if (str_contains($pageTitle, 'contact')) {
        return $byScript['contact.php'];
    }
    if (str_contains($pageTitle, 'blog')) {
        return $byScript['blog.php'];
    }
    if (str_contains($pageTitle, 'about')) {
        return $byScript['about.php'];
    }
    if (str_contains($pageTitle, 'program')) {
        return $byScript['programs.php'];
    }
    if (str_contains($pageTitle, 'member') || str_contains($pageTitle, 'volunteer')) {
        return $byScript['become-a-member.php'];
    }
    if (str_contains($pageTitle, 'career') || str_contains($pageTitle, 'job')) {
        return $byScript['career.php'];
    }
    if (str_contains($pageTitle, 'donat')) {
        return $byScript['donation.php'];
    }

    return $byScript['index.php'];
}

function seo_date_modified(array $extra = []): string
{
    $fromArticle = $extra['article']['dateModified'] ?? null;
    if (is_string($fromArticle) && $fromArticle !== '') {
        return $fromArticle;
    }

    $script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    $file = ROOT_PATH . DIRECTORY_SEPARATOR . $script;
    $ts = is_file($file) ? (int) filemtime($file) : time();

    return date('c', $ts);
}

function seo_publisher_name(): string
{
    return SITE_NAME . ' Foundation (Regd.)';
}

function seo_publisher_facebook_url(): string
{
    foreach (social_channels() as $channel) {
        if (($channel['slug'] ?? '') === 'facebook' && !empty($channel['url'])) {
            return (string) $channel['url'];
        }
    }

    return absolute_url('/');
}

function seo_organization_schema(): array
{
    $sameAs = [];
    foreach (social_channels() as $channel) {
        if (!empty($channel['url'])) {
            $sameAs[] = $channel['url'];
        }
    }

    return [
        '@type' => ['NGO', 'EducationalOrganization'],
        '@id' => absolute_url('/') . '#organization',
        'name' => SITE_NAME . ' (Regd.)',
        'alternateName' => 'Humara Shikshalya Foundation',
        'url' => absolute_url('/'),
        'logo' => [
            '@type' => 'ImageObject',
            'url' => absolute_url(url('assets/img/logo.png')),
        ],
        'image' => absolute_url(url('assets/img/logo.png')),
        'description' => 'Registered Section 8 NGO in New Delhi working for education, child development, women empowerment and community health.',
        'email' => SITE_EMAIL,
        'telephone' => SITE_PHONE_TEL,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'F-253, First Floor, F Block, Laxmi Nagar',
            'addressLocality' => 'New Delhi',
            'addressRegion' => 'Delhi',
            'postalCode' => '110031',
            'addressCountry' => 'IN',
        ],
        'legalName' => 'Humara Shikshalya Foundation',
        'foundingDate' => '2022-01-26',
        'geo' => [
            '@type' => 'GeoCoordinates',
            'latitude' => 28.6365,
            'longitude' => 77.2772,
            'addressCountry' => 'IN',
        ],
        'hasMap' => SITE_MAPS_URL,
        'contactPoint' => [
            [
                '@type' => 'ContactPoint',
                'telephone' => SITE_PHONE_TEL,
                'email' => SITE_EMAIL,
                'contactType' => 'customer support',
                'areaServed' => 'IN',
                'availableLanguage' => ['en', 'hi'],
            ],
        ],
        'knowsAbout' => [
            'Free education',
            'Child development',
            'Women empowerment',
            'Community health awareness',
            'NGO work in Delhi NCR',
        ],
        'sameAs' => array_values(array_unique($sameAs)),
        'areaServed' => [
            [
                '@type' => 'AdministrativeArea',
                'name' => 'Delhi, India',
            ],
            [
                '@type' => 'AdministrativeArea',
                'name' => 'Noida, Uttar Pradesh, India',
            ],
        ],
        'slogan' => SITE_TAGLINE,
        'foundingLocation' => [
            '@type' => 'Place',
            'name' => 'New Delhi, India',
        ],
    ];
}

function seo_website_schema(): array
{
    return [
        '@type' => 'WebSite',
        '@id' => absolute_url('/') . '#website',
        'url' => absolute_url('/'),
        'name' => SITE_NAME,
        'description' => SITE_TAGLINE,
        'publisher' => ['@id' => absolute_url('/') . '#organization'],
        'inLanguage' => ['en-IN', 'hi-IN'],
        'about' => ['@id' => absolute_url('/') . '#organization'],
    ];
}

function seo_breadcrumb_schema(array $items): array
{
    $list = [];
    $position = 1;
    foreach ($items as $item) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => $item['name'],
            'item' => absolute_url($item['url']),
        ];
    }

    $lastUrl = absolute_url($items[count($items) - 1]['url'] ?? '/');

    return [
        '@type' => 'BreadcrumbList',
        '@id' => $lastUrl . '#breadcrumb',
        'itemListElement' => $list,
    ];
}

function seo_json_ld(array $meta, array $extra = []): array
{
    $graph = [
        seo_organization_schema(),
        seo_website_schema(),
    ];

    $pageType = $meta['schema'] ?? 'WebPage';
    $page = [
        '@type' => $pageType,
        '@id' => $meta['url'] . '#webpage',
        'url' => $meta['url'],
        'name' => $meta['title'],
        'description' => $meta['description'],
        'publisher' => ['@id' => absolute_url('/') . '#organization'],
        'isPartOf' => ['@id' => absolute_url('/') . '#website'],
        'about' => ['@id' => absolute_url('/') . '#organization'],
        'inLanguage' => 'en-IN',
        'isAccessibleForFree' => true,
        'dateModified' => seo_date_modified($extra),
    ];

    if (!empty($meta['image'])) {
        $page['primaryImageOfPage'] = [
            '@type' => 'ImageObject',
            'url' => $meta['image'],
        ];
    }

    $page['speakable'] = [
        '@type' => 'SpeakableSpecification',
        'cssSelector' => ['h1', '.hero-lead', '.aeo-answer', '.page-hero p', '.intro-copy p'],
    ];

    $isHome = rtrim((string) $meta['url'], '/') === rtrim(absolute_url('/'), '/');
    if ($pageType === 'ContactPage' || $isHome) {
        $page['mainEntity'] = ['@id' => absolute_url('/') . '#organization'];
    }

    $graph[] = $page;

    if (!empty($extra['breadcrumbs'])) {
        $graph[] = seo_breadcrumb_schema($extra['breadcrumbs']);
    }

    if (!empty($extra['article'])) {
        $article = $extra['article'];
        $blogPosting = [
            '@type' => 'BlogPosting',
            '@id' => $meta['url'] . '#article',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $meta['url'],
            ],
            'headline' => $article['headline'],
            'description' => $meta['description'],
            'image' => array_values(array_filter([$meta['image']])),
            'datePublished' => $article['datePublished'] ?? null,
            'dateModified' => $article['dateModified'] ?? ($article['datePublished'] ?? null),
            'author' => [
                '@type' => 'Organization',
                'name' => SITE_NAME,
                '@id' => absolute_url('/') . '#organization',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => SITE_NAME . ' (Regd.)',
                '@id' => absolute_url('/') . '#organization',
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => absolute_url(url('assets/img/logo.png')),
                ],
            ],
            'isPartOf' => ['@id' => absolute_url('/') . '#website'],
            'inLanguage' => 'en-IN',
        ];
        $graph[] = array_filter($blogPosting, static fn($v) => $v !== null && $v !== []);
    }

    return [
        '@context' => 'https://schema.org',
        '@graph' => array_values(array_filter($graph)),
    ];
}

function render_seo_head(array $meta, array $extra = []): void
{
    $jsonLd = seo_json_ld($meta, $extra);
    ?>
    <title><?= e($meta['title']) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>">
    <meta name="robots" content="<?= e($meta['robots']) ?>">
    <meta name="googlebot" content="<?= e($meta['robots']) ?>">
    <meta name="author" content="<?= e(SITE_NAME) ?>">
    <meta name="publisher" content="<?= e(seo_publisher_name()) ?>">
    <meta property="article:publisher" content="<?= e(seo_publisher_facebook_url()) ?>">
    <meta name="geo.region" content="IN-DL">
    <meta name="geo.placename" content="New Delhi">
    <meta name="geo.position" content="28.6365;77.2772">
    <meta name="ICBM" content="28.6365, 77.2772">
    <meta name="theme-color" content="#b91c1c">
    <link rel="canonical" href="<?= e($meta['canonical']) ?>">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="<?= e(aeo_discovery_url('sitemap.xml')) ?>">
    <link rel="author" type="text/plain" href="<?= e(aeo_discovery_url('humans.txt')) ?>">
    <link rel="alternate" type="text/plain" title="LLM" href="<?= e(aeo_discovery_url('llms.txt')) ?>">
    <link rel="alternate" type="text/plain" title="LLM full" href="<?= e(aeo_discovery_url('llms-full.txt')) ?>">
    <link rel="describedby" type="text/plain" href="<?= e(aeo_discovery_url('ai.txt')) ?>">

    <meta property="og:locale" content="en_IN">
    <meta property="og:type" content="<?= e($meta['type']) ?>">
    <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
    <meta property="og:title" content="<?= e($meta['title']) ?>">
    <meta property="og:description" content="<?= e($meta['description']) ?>">
    <meta property="og:url" content="<?= e($meta['canonical']) ?>">
    <meta property="og:updated_time" content="<?= e(seo_date_modified($extra)) ?>">
    <?php if (($meta['type'] ?? '') === 'article'): ?>
    <meta property="article:published_time" content="<?= e((string) ($extra['article']['datePublished'] ?? seo_date_modified($extra))) ?>">
    <meta property="article:modified_time" content="<?= e((string) ($extra['article']['dateModified'] ?? seo_date_modified($extra))) ?>">
    <meta property="article:author" content="<?= e(SITE_NAME) ?>">
    <?php endif; ?>
    <meta property="og:image" content="<?= e($meta['image']) ?>">
    <meta property="og:image:alt" content="<?= e($meta['title']) ?>">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($meta['title']) ?>">
    <meta name="twitter:description" content="<?= e($meta['description']) ?>">
    <meta name="twitter:image" content="<?= e($meta['image']) ?>">
    <meta name="twitter:image:alt" content="<?= e($meta['title']) ?>">

    <link rel="alternate" hreflang="en-IN" href="<?= e($meta['canonical']) ?>">
    <link rel="alternate" hreflang="x-default" href="<?= e($meta['canonical']) ?>">

    <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php
}

function sitemap_file_lastmod(string $phpFile): string
{
    $path = ROOT_PATH . '/' . ltrim($phpFile, '/');
    if (is_file($path)) {
        return date('Y-m-d', (int) filemtime($path));
    }
    return date('Y-m-d');
}

function sitemap_public_pages(): array
{
    $pages = [
        ['file' => 'index.php', 'loc' => absolute_url('/'), 'priority' => '1.0', 'changefreq' => 'weekly'],
        ['file' => 'about.php', 'loc' => absolute_url(url('about.php')), 'priority' => '0.9', 'changefreq' => 'monthly'],
        ['file' => 'programs.php', 'loc' => absolute_url(url('programs.php')), 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['file' => 'team.php', 'loc' => absolute_url(url('team.php')), 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['file' => 'gallery.php', 'loc' => absolute_url(url('gallery.php')), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['file' => 'blog.php', 'loc' => absolute_url(url('blog.php')), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ['file' => 'become-a-member.php', 'loc' => absolute_url(url('become-a-member.php')), 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['file' => 'donation.php', 'loc' => absolute_url(url('donation.php')), 'priority' => '0.9', 'changefreq' => 'monthly'],
        ['file' => 'contact.php', 'loc' => absolute_url(url('contact.php')), 'priority' => '0.9', 'changefreq' => 'monthly'],
        ['file' => 'celebrate-with-ngo-kids.php', 'loc' => absolute_url(url('celebrate-with-ngo-kids.php')), 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['file' => 'career.php', 'loc' => absolute_url(url('career.php')), 'priority' => '0.7', 'changefreq' => 'weekly'],
        ['file' => 'privacy-policy.php', 'loc' => absolute_url(url('privacy-policy.php')), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ['file' => 'terms-of-service.php', 'loc' => absolute_url(url('terms-of-service.php')), 'priority' => '0.3', 'changefreq' => 'yearly'],
    ];

    foreach ($pages as &$page) {
        $page['lastmod'] = sitemap_file_lastmod($page['file']);
        unset($page['file']);
    }
    unset($page);

    return $pages;
}
