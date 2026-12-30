<?php
$page_title = 'Awards';
$page_title_full = 'Awards & Recognition | Humara Shikshalya';
$page_desc = 'Awards and recognition for Humara Shikshalya’s education and community work in Delhi NCR.';
require_once __DIR__ . '/includes/header.php';
$images = gallery_images();
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Honours & milestones</p>
        <h1>Award & Recognition</h1>
        <p class="aeo-answer">Awards and recognition for Humara Shikshalya’s education and community work as a Section 8 NGO in Delhi NCR.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (!$images): ?>
            <p class="muted-note">Photos will appear here soon.</p>
        <?php else: ?>
        <div class="gallery-grid">
            <?php foreach ($images as $item): ?>
                <a class="gallery-item" href="<?= e($item['src']) ?>" data-lightbox>
                    <img src="<?= e($item['src']) ?>" alt="<?= e(image_alt_for_page('gallery', $item['alt'] ?: 'Gallery photo')) ?>">
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<div class="lightbox" id="lightbox">
    <button class="lightbox-close" id="lightboxClose">&times;</button>
    <img alt="">
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
