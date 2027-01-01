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

$postId = (int) ($post['id'] ?? 0);
$recentSidebar = recent_published_posts(5, $postId ?: null);

$page_title = trim((string) ($post['meta_title'] ?? '')) !== ''
    ? $post['meta_title']
    : $post['title'];
$page_desc = trim((string) ($post['meta_description'] ?? '')) !== ''
    ? $post['meta_description']
    : excerpt($post['excerpt'] ?: $post['content'], 150);
$page_image = !empty($post['image']) ? public_url($post['image']) : null;
if (!empty($post['meta_keywords'])) {
    $page_keywords = $post['meta_keywords'];
}
$page_og_type = 'article';
$page_schema = 'WebPage';
$page_canonical = absolute_url(blog_post_url($post['slug']));

$publishedSource = post_published_datetime($post) ?? ($post['created_at'] ?? null);
$published = $publishedSource ? date('c', strtotime($publishedSource)) : null;
$modifiedSource = $post['updated_at'] ?? $publishedSource ?? null;
$modified = $modifiedSource ? date('c', strtotime($modifiedSource)) : $published;

$authorProfile = post_author_profile($post);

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
    <meta itemprop="datePublished" content="<?= e($published ?? '') ?>">
    <meta itemprop="dateModified" content="<?= e($modified ?? '') ?>">
    <span itemprop="author" itemscope itemtype="https://schema.org/Person" class="visually-hidden">
        <meta itemprop="name" content="<?= e($authorProfile['name']) ?>">
    </span>

    <header class="page-hero page-hero--post has-shapes">
        <?php site_shapes('dark'); ?>
        <div class="container narrow">
            <?php render_post_breadcrumb($post); ?>
            <div class="eyebrow post-byline">
                <?php render_blog_meta($post); ?>
            </div>
            <h1 itemprop="headline"><?= e($post['title']) ?></h1>
            <?php if ($post['excerpt']): ?>
                <div class="post-excerpt rich-text" itemprop="description"><?= render_content($post['excerpt'], $post['title']) ?></div>
            <?php endif; ?>
        </div>
    </header>

    <section class="section post-detail">
        <div class="container">
            <div class="post-detail-layout">
                <div class="post-detail-main">
                    <?php if ($post['image']): ?>
                        <figure class="post-cover post-cover--inline">
                            <img src="<?= e(public_url($post['image'])) ?>" alt="<?= e(post_featured_alt($post)) ?>" itemprop="image" width="1200" height="628">
                        </figure>
                    <?php endif; ?>

                    <div class="post-content rich-text" itemprop="articleBody">
                        <?= render_content($post['content'], $post['title']) ?>
                    </div>

                    <?php render_blog_share($page_canonical, $post['title']); ?>
                    <?php render_post_author_card($post); ?>

                    <p class="post-back"><a class="text-link" href="<?= url('blog.php') ?>">← All stories</a></p>
                </div>

                <aside class="post-detail-aside" aria-label="Blog sidebar">
                    <?php render_blog_recent_widget($recentSidebar); ?>

                    <div class="post-widget post-widget--follow">
                        <h2 class="post-widget-title">Follow us</h2>
                        <p class="post-widget-lead">Stay connected for programmes, events and field updates.</p>
                        <?php render_social_icons('contact'); ?>
                    </div>

                    <div class="post-widget post-widget--cta">
                        <h2 class="post-widget-title">Support our work</h2>
                        <p class="post-widget-lead">Help us reach more children through free education and community care.</p>
                        <a class="btn btn-red btn-block" href="<?= url('donation.php') ?>">Donate now</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</article>

<script>
(() => {
    const btn = document.querySelector('.social-btn.copy-link');
    const hint = document.getElementById('post-share-hint');
    if (!btn) return;
    btn.addEventListener('click', async () => {
        const link = btn.getAttribute('data-share-url') || '';
        if (!link) return;
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(link);
            } else {
                const input = document.createElement('input');
                input.value = link;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                input.remove();
            }
            if (hint) hint.textContent = 'Link copied to clipboard.';
        } catch (e) {
            if (hint) hint.textContent = 'Could not copy. Please copy the URL from your browser.';
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>