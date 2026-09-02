<?php
$page_title = 'Our Team';
$page_desc = 'Meet the Humara Shikshalya team — educators, organisers and volunteers building hope through education in Delhi.';
require_once __DIR__ . '/includes/header.php';
$members = published_team_members();
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">People behind the mission</p>
        <h1>Our Team</h1>
        <p>Teachers, organisers and volunteers working side by side so every child can learn with dignity.</p>
    </div>
</section>

<section class="section team-page has-shapes">
    <?php site_shapes(); ?>
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Meet us</p>
            <h2>Hands that teach. Hearts that care.</h2>
            <p>A small, committed team keeps classrooms warm, programmes running and communities connected.</p>
        </div>

        <?php if (!$members): ?>
            <p class="muted-note">Team profiles will appear here soon.</p>
        <?php else: ?>
            <div class="team-grid">
                <?php foreach ($members as $index => $member): ?>
                    <?php render_team_card($member, $index); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
