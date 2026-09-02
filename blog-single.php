<?php
require_once __DIR__ . '/includes/config.php';

$slug = trim($_GET['slug'] ?? '');
$post = $slug ? find_post_by_slug($slug) : null;

if (!$post) {
    http_response_code(404);
    $page_title = 'Story not found';
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><h1>Story not found</h1><p><a href="' . url('blog.php') . '">Back to blog</a></p></div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = $post['title'];
$page_desc = excerpt($post['excerpt'] ?: $post['content'], 160);
require_once __DIR__ . '/includes/header.php';
?>

<article class="post-page">
    <header class="page-hero has-shapes">
        <?php site_shapes('dark'); ?>
        <div class="container narrow">
            <p class="eyebrow"><?= format_date($post['created_at']) ?></p>
            <h1><?= e($post['title']) ?></h1>
            <?php if ($post['excerpt']): ?>
                <div class="post-excerpt rich-text"><?= render_content($post['excerpt']) ?></div>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($post['image']): ?>
        <div class="container post-cover">
            <img src="<?= e($post['image']) ?>" alt="<?= e($post['title']) ?>">
        </div>
    <?php endif; ?>
    <div class="container narrow post-content rich-text">
        <?= render_content($post['content']) ?>
        <p><a class="text-link" href="<?= url('blog.php') ?>">← All stories</a></p>
    </div>
</article>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
