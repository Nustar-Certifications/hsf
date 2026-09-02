<?php
require_once __DIR__ . '/includes/config.php';

$page_title = 'FAQ | Humara Shikshalya';
$page_desc = 'Answers about Humara Shikshalya, a registered Section 8 NGO in Delhi: who we are, how to donate, volunteer, visit and contact the team.';
$page_schema = 'FAQPage';
$page_canonical = absolute_url(url('faq.php'));
$seo_extra = [
    'faq' => aeo_faqs(),
    'breadcrumbs' => [
        ['name' => 'Home', 'url' => absolute_url('/')],
        ['name' => 'FAQ', 'url' => $page_canonical],
    ],
];
require_once __DIR__ . '/includes/header.php';
$faqs = aeo_faqs();
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Questions people ask</p>
        <h1>Frequently asked questions</h1>
        <p>Clear answers about Humara Shikshalya — who we are, where we work, and how you can help.</p>
    </div>
</section>

<section class="section faq-section has-shapes" aria-labelledby="faq-heading">
    <?php site_shapes(); ?>
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Know before you reach out</p>
            <h2 id="faq-heading">Everything in one place</h2>
            <p>If you still need us, write through the contact page — we usually reply within 1–2 working days.</p>
        </div>
        <?php render_faq_list($faqs); ?>
        <div class="faq-cta">
            <a class="btn btn-red" href="<?= url('contact.php') ?>">Contact the team</a>
            <a class="btn btn-blue" href="<?= url('member.php') ?>">Become a member</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
