<?php
$page_title = 'Our Programs';
$page_desc = 'Explore Humara Shikshalya programmes for free education, women empowerment, health awareness and community development in Delhi.';
require_once __DIR__ . '/includes/header.php';
$programs = published_programs();
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">What we do</p>
        <h1>Our Programs</h1>
        <p>Every programme is built around dignity, learning and lasting change.</p>
    </div>
</section>

<section class="section programs has-shapes">
    <?php site_shapes(); ?>
    <div class="container">
        <?php if (!$programs): ?>
            <p class="muted-note">Programmes will appear here soon.</p>
        <?php else: ?>
        <div class="programs-grid">
            <?php foreach ($programs as $index => $item): ?>
                <?php render_program_card($item, $index); ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
