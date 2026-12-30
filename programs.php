<?php
$page_title = 'Programs';
$page_title_full = 'Free Education Programs | Humara Shikshalya';
$page_desc = 'Free education, women empowerment, health awareness and community programmes by Humara Shikshalya, a Section 8 NGO in Delhi and Noida.';
require_once __DIR__ . '/includes/header.php';
$programs = published_programs();
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">What we do</p>
        <h1>Our Programs</h1>
        <p class="aeo-answer">Humara Shikshalya runs free education, women empowerment, health awareness and community programmes in Delhi NCR, including free education centres in Noida.</p>
    </div>
</section>

<section class="section programs">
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
