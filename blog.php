<?php
$page_title = 'Blog';
$page_desc = 'Stories, field notes and updates from Humara Shikshalya — education, volunteering and community impact in Delhi.';
$page_schema = 'CollectionPage';
require_once __DIR__ . '/includes/header.php';
$posts = published_posts();
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Journal</p>
        <h1>Stories from the field.</h1>
        <p>Updates, impact notes and voices from classrooms we serve.</p>
    </div>
</section>

<section class="section has-shapes">
    <?php site_shapes(); ?>
    <div class="container">
        <?php if (!$posts): ?>
            <p class="empty-state">No stories published yet. New posts will appear here from the blog dashboard.</p>
        <?php else: ?>
            <div class="blog-grid">
                <?php foreach ($posts as $post): ?>
                    <article class="blog-card">
                        <a class="blog-thumb" href="<?= url('blog-single.php?slug=' . urlencode($post['slug'])) ?>">
                            <img src="<?= e($post['image'] ?: 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=900&q=80') ?>" alt="<?= e($post['title']) ?>">
                        </a>
                        <div class="blog-body">
                            <time><?= format_date($post['created_at']) ?></time>
                            <h3><a href="<?= url('blog-single.php?slug=' . urlencode($post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
                            <p><?= e(excerpt($post['excerpt'] ?: $post['content'])) ?></p>
                            <a class="text-link" href="<?= url('blog-single.php?slug=' . urlencode($post['slug'])) ?>">Read More</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
