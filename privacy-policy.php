<?php
$page_title = 'Privacy Policy';
$page_title_full = 'Privacy Policy | Humara Shikshalya';
$page_desc = 'Privacy Policy for the Humara Shikshalya website. How this Delhi NGO collects, uses and protects personal information.';
$page_robots = 'index, follow';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Legal</p>
        <h1>Privacy Policy</h1>
        <p>Your privacy matters to us. This page explains what information we collect and how we use it.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="narrow rich-text">
        <p><strong>Last updated:</strong> <?= date('F j, Y') ?></p>

        <h2>Information we collect</h2>
        <p>When you contact us, become a member, donate or subscribe to updates, we may collect details such as your name, email address, phone number, address and any message you choose to share.</p>

        <h2>How we use your information</h2>
        <p>We use this information to respond to enquiries, process membership requests, share programme updates, improve our services and communicate about Humara Shikshalya initiatives.</p>

        <h2>Sharing of information</h2>
        <p>We do not sell your personal information. We may share limited details only when required by law or with trusted service providers who help us operate our website and programmes.</p>

        <h2>Data security</h2>
        <p>We take reasonable steps to protect the information you provide. However, no method of transmission over the internet is completely secure.</p>

        <h2>Your rights</h2>
        <p>You may request access to, correction of, or deletion of your personal information by contacting us at <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>.</p>

        <h2>Contact</h2>
        <p>For questions about this Privacy Policy, please reach us at <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a> or <a href="tel:<?= e(SITE_PHONE_TEL) ?>"><?= e(SITE_PHONE_DISPLAY) ?></a>.</p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
