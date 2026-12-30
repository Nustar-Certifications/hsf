<?php
$page_title = 'Terms of Service';
$page_title_full = 'Terms of Service | Humara Shikshalya';
$page_desc = 'Terms of Service for using the Humara Shikshalya website, a Section 8 NGO in New Delhi.';
$page_robots = 'index, follow';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Legal</p>
        <h1>Terms of Service</h1>
        <p>Please read these terms before using our website or participating in our programmes.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="narrow rich-text">
            <p><strong>Last updated:</strong> <?= date('F j, Y') ?></p>

            <h2>Acceptance of terms</h2>
            <p>By accessing or using the Humara Shikshalya website, you agree to these Terms of Service. If you do not agree, please do not use the site.</p>

            <h2>Use of our website</h2>
            <p>You agree to use this website only for lawful purposes and in a way that does not harm the organisation, its beneficiaries, volunteers or other users.</p>

            <h2>Programmes and donations</h2>
            <p>Information about our education and community programmes is provided in good faith. Donations and contributions, where accepted, support our registered non-profit activities as described on the website.</p>

            <h2>Intellectual property</h2>
            <p>Content on this website — including text, images, logos and materials — belongs to Humara Shikshalya (Regd.) unless otherwise stated. You may not copy or reuse it without prior written permission.</p>

            <h2>Limitation of liability</h2>
            <p>We aim to keep information accurate and up to date, but we do not guarantee that all content is complete or error-free. Humara Shikshalya is not liable for any loss arising from use of this website.</p>

            <h2>Changes to these terms</h2>
            <p>We may update these Terms of Service from time to time. Continued use of the website after changes are posted means you accept the revised terms.</p>

            <h2>Contact</h2>
            <p>For questions about these terms, contact us at <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a> or <a href="tel:<?= e(SITE_PHONE_TEL) ?>"><?= e(SITE_PHONE_DISPLAY) ?></a>.</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
