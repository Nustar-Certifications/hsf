<?php
require_once __DIR__ . '/includes/config.php';

$slug = trim($_GET['slug'] ?? '');
$post = $slug ? find_post_by_slug($slug) : null;

if (!$post) {
    http_response_code(404);
    $page_title = 'Story not found';
    $page_desc = 'The story you are looking for is unavailable. Browse more updates from Humara Shikshalya.';
    $page_robots = 'noindex, follow';
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><h1>Story not found</h1><p><a href="' . url('blog.php') . '">Back to blog</a></p></div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = $post['title'];
$page_desc = excerpt($post['excerpt'] ?: $post['content'], 150);
$page_image = !empty($post['image']) ? $post['image'] : null;
$page_og_type = 'article';
$page_schema = 'WebPage';
$page_canonical = absolute_url(url('blog-single.php?slug=' . rawurlencode($post['slug'])));

$published = !empty($post['created_at']) ? date('c', strtotime($post['created_at'])) : null;
$modifiedSource = $post['updated_at'] ?? $post['created_at'] ?? null;
$modified = $modifiedSource ? date('c', strtotime($modifiedSource)) : $published;

$seo_extra = [
    'breadcrumbs' => [
        ['name' => 'Home', 'url' => absolute_url('/')],
        ['name' => 'Blog', 'url' => absolute_url(url('blog.php'))],
        ['name' => $post['title'], 'url' => $page_canonical],
    ],
    'article' => [
        'headline' => $post['title'],
        'datePublished' => $published,
        'dateModified' => $modified,
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<article class="post-page" itemscope itemtype="https://schema.org/BlogPosting">
    <header class="page-hero has-shapes">
        <?php site_shapes('dark'); ?>
        <div class="container narrow">
            <p class="eyebrow"><time datetime="<?= e($published ?: '') ?>" itemprop="datePublished"><?= format_date($post['created_at']) ?></time></p>
            <h1 itemprop="headline"><?= e($post['title']) ?></h1>
            <?php if ($post['excerpt']): ?>
                <div class="post-excerpt rich-text" itemprop="description"><?= render_content($post['excerpt']) ?></div>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($post['image']): ?>
        <div class="container post-cover">
            <img src="<?= e($post['image']) ?>" alt="<?= e(image_alt_for_page('blog', $post['title'])) ?>" itemprop="image">
        </div>
    <?php endif; ?>
    <div class="container narrow post-content rich-text" itemprop="articleBody">
        <?= render_content($post['content']) ?>
        <p><a class="text-link" href="<?= url('blog.php') ?>">← All stories</a></p>
    </div>
</article>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
