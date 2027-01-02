<?php
require_once __DIR__ . '/includes/config.php';

$blogSlug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';
$blogSlug = preg_replace('/[^A-Za-z0-9\-]/', '', $blogSlug);
if ($blogSlug !== '') {
    $_GET['slug'] = $blogSlug;
    require __DIR__ . '/blog-single.php';
    exit;
}

$page_title = 'Blog';
$page_title_full = 'Blog | Humara Shikshalya NGO Delhi';
$page_desc = 'Stories and field updates from Humara Shikshalya, a Section 8 NGO running free education in Delhi and Noida.';
$page_schema = 'CollectionPage';
require_once __DIR__ . '/includes/header.php';
$posts = published_posts();
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Journal</p>
        <h1>Stories from the field.</h1>
        <p class="aeo-answer">Stories and field updates from Humara Shikshalya, a Section 8 NGO running free education in Delhi and Noida.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$posts): ?>
            <p class="empty-state">No stories published yet. New posts will appear here from the blog dashboard.</p>
        <?php else: ?>
            <div class="blog-grid">
                <?php foreach ($posts as $post): ?>
                    <article class="blog-card">
                        <a class="blog-thumb" href="<?= blog_post_url($post['slug']) ?>">
                            <?php $blogThumb = $post['image'] ? public_url($post['image']) : 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=900&q=80'; ?>
                            <img src="<?= e($blogThumb) ?>" alt="<?= e(trim((string) ($post['image_alt'] ?? '')) !== '' ? $post['image_alt'] : image_alt_for_page('blog', $post['title'])) ?>"<?= image_dimension_attrs($blogThumb, 900, 600) ?> loading="lazy" decoding="async">
                        </a>
                        <div class="blog-body">
                            <?php render_blog_meta($post); ?>
                            <h3><a href="<?= blog_post_url($post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                            <p><?= e(excerpt($post['excerpt'] ?: $post['content'])) ?></p>
                            <?php render_blog_read_more_link($post); ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
