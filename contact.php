<?php
require_once __DIR__ . '/includes/config.php';

$errors = [];
$sent = isset($_GET['sent']);
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim($_POST['name'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['subject'] = trim($_POST['subject'] ?? '');
    $form['message'] = trim($_POST['message'] ?? '');
    $honeypot = trim($_POST['website'] ?? '');

    if ($honeypot !== '') {
        header('Location: ' . url('contact.php?sent=1'));
        exit;
    }
    if ($form['name'] === '') {
        $errors[] = 'Please enter your name.';
    }
    if ($form['phone'] === '') {
        $errors[] = 'Please enter your phone number.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if ($form['message'] === '') {
        $errors[] = 'Please write a message.';
    }

    if (!$errors) {
        ensure_contact_messages_table();
        $stmt = db()->prepare('INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $form['name'],
            $form['email'],
            $form['phone'],
            $form['subject'],
            $form['message'],
        ]);
        try {
            notify_contact_message($form);
        } catch (Throwable $e) {
            // Query is saved even if mail delivery fails.
        }
        header('Location: ' . url('contact.php?sent=1'));
        exit;
    }
    $sent = false;
}

$page_title = 'Contact';
$page_title_full = 'Contact Humara Shikshalya | Delhi NGO';
$page_desc = 'Contact Humara Shikshalya at F-253, Laxmi Nagar, New Delhi 110031. Call +91 98188 26507 or email ngo.hsfoundation@gmail.com.';
$page_schema = 'ContactPage';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">We would love to hear from you</p>
        <h1>Let’s build something good together.</h1>
        <p class="aeo-answer">Call, email or write to us — we usually reply within 1–2 working days.</p>
        <div class="contact-hero-actions">
            <a class="btn btn-red" href="#contact-form">Need Help?</a>
            <a class="btn btn-blue" href="tel:<?= e(SITE_PHONE_TEL) ?>" aria-label="Call <?= e(SITE_PHONE_DISPLAY) ?>">Call Now</a>
            <a class="btn btn-green" href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp Us</a>
        </div>
    </div>
</section>

<section class="section contact-section band-white">
    <div class="container contact-grid">
        <aside class="contact-aside">
            <p class="eyebrow">Reach the team</p>
            <h2>Visit &amp; connect</h2>
            <p class="contact-lead">Have questions or need assistance? Feel free to connect with us. Our team is always happy to help.</p>
            <a class="info-card" href="mailto:<?= e(SITE_EMAIL) ?>">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4.24-8 5.33-8-5.33V6l8 5.33L20 6z"/></svg>
                </span>
                <div>
                    <h3>Email</h3>
                    <p><?= e(SITE_EMAIL) ?></p>
                </div>
            </a>
            <div class="info-card">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M6.62 10.79a15.15 15.15 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.56.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.56 1 1 0 0 1-.25 1.02z"/></svg>
                </span>
                <div>
                    <h3>Phone &amp; WhatsApp</h3>
                    <p><?= e(SITE_PHONE_DISPLAY) ?></p>
                    <p class="info-card-links">
                        <a href="tel:<?= e(SITE_PHONE_TEL) ?>">Call</a>
                        <a href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                    </p>
                </div>
            </div>
            <a class="info-card" href="<?= e(SITE_MAPS_URL) ?>" target="_blank" rel="noopener noreferrer">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5z"/></svg>
                </span>
                <div>
                    <h3> Delhi Office</h3>
                    <p><?= e(SITE_ADDRESS) ?></p>
                </div>
            </a>
            <a class="info-card" href="<?= e(SITE_MAPS_URL_NOIDA) ?>" target="_blank" rel="noopener noreferrer">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5z"/></svg>
                </span>
                <div>
                    <h3>Noida Office </h3>
                    <p><?= e(SITE_ADDRESS_NOIDA) ?></p>
                </div>
            </a>
        </aside>
        <div class="contact-form-wrap" id="contact-form">
            <?php if ($sent): ?>
                <div class="alert success">Thank you. Your message has been received. We will get back to you soon.</div>
            <?php endif; ?>
            <?php if ($errors): ?>
                <div class="alert error"><?= e(implode(' ', $errors)) ?></div>
            <?php endif; ?>
            <form method="post" class="contact-form">
                <div class="contact-form-intro">
                    <p class="eyebrow">Write to us</p>
                    <h2>Send a message</h2>
                    <p>Share your message and we will get back to you soon.</p>
                    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
                </div>
                <label class="hp-field">Website
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </label>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Name <?= required_mark() ?></span>
                        <input type="text" name="name" required maxlength="120" autocomplete="name" placeholder="Your full name" value="<?= e($form['name']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">Email <?= required_mark() ?></span>
                        <input type="email" name="email" required maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e($form['email']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Phone <?= required_mark() ?></span>
                        <input type="tel" name="phone" required maxlength="30" autocomplete="tel" inputmode="tel" placeholder="+91 98XXX XXXXX" value="<?= e($form['phone']) ?>">
                    </label>
                    <label>Subject
                        <input type="text" name="subject" maxlength="200" placeholder="How can we help?" value="<?= e($form['subject']) ?>">
                    </label>
                </div>
                <label>
                    <span class="field-caption">Message <?= required_mark() ?></span>
                    <textarea name="message" rows="6" required maxlength="4000" placeholder="Share a few details and we will get back to you..."><?= e($form['message']) ?></textarea>
                </label>
                <button class="btn btn-red" type="submit">Submit</button>
            </form>
        </div>
    </div>
</section>

<section class="section contact-map-section" aria-labelledby="map-heading">
    <div class="container">
        <div class="section-head split">
            <div>
                <p class="eyebrow">Find us</p>
                <h2 id="map-heading">Our Education centre in Noida</h2>
            </div>
            <a class="btn btn-blue" href="<?= e(SITE_MAPS_URL_NOIDA) ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a>
        </div>
        <div class="contact-map">
            <iframe
                title="Humara Shikshalya Noida centre map"
                src="<?= e(SITE_MAPS_EMBED_NOIDA) ?>"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen></iframe>
            <div class="map-float-card">
                <h3>Humara Shikshalya</h3>
                <p><?= e(SITE_ADDRESS_NOIDA) ?></p>
                <a href="<?= e(SITE_MAPS_URL_NOIDA) ?>" target="_blank" rel="noopener noreferrer">Get directions</a>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight contact-connect-strip band-white" aria-labelledby="connect-qr-heading">
    <div class="container">
        <div class="connect-strip">
            <div class="connect-strip-copy">
                <h2 id="connect-qr-heading">Quick connect</h2>
                <p>Find all our links on Linktree and follow updates on our WhatsApp channel. Scan the codes or use the buttons below.</p>
                <div class="connect-strip-actions">
                    <?php if (SITE_LINKTREE_URL !== ''): ?>
                        <a class="btn btn-blue" href="<?= e(SITE_LINKTREE_URL) ?>" target="_blank" rel="noopener noreferrer">Open Linktree</a>
                    <?php endif; ?>
                    <a class="btn btn-green" href="<?= e(SITE_WHATSAPP_CHANNEL_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp channel</a>
                </div>
            </div>
            <div class="connect-strip-qr-row">
                <figure class="connect-strip-qr connect-strip-qr--linktree">
                    <?php if (SITE_LINKTREE_URL !== ''): ?>
                        <a href="<?= e(SITE_LINKTREE_URL) ?>" target="_blank" rel="noopener noreferrer" class="connect-strip-qr-link">
                    <?php endif; ?>
                    <img
                        src="<?= url('assets/img/contact-linktree-qr.png') ?>?v=<?= filemtime(__DIR__ . '/assets/img/contact-linktree-qr.png') ?>"
                        width="640"
                        height="640"
                        alt="Linktree QR — Humara Shikshalya Foundation links and WhatsApp groups"
                        loading="lazy"
                        decoding="async">
                    <?php if (SITE_LINKTREE_URL !== ''): ?>
                        </a>
                    <?php endif; ?>
                    <figcaption>Linktree</figcaption>
                </figure>
                <figure class="connect-strip-qr connect-strip-qr--channel">
                    <a href="<?= e(SITE_WHATSAPP_CHANNEL_URL) ?>" target="_blank" rel="noopener noreferrer" class="connect-strip-qr-link">
                        <img
                            src="<?= url('assets/img/contact-whatsapp-channel-qr.png') ?>?v=<?= filemtime(__DIR__ . '/assets/img/contact-whatsapp-channel-qr.png') ?>"
                            width="640"
                            height="640"
                            alt="WhatsApp channel QR — Humara Shikshalya Foundation"
                            loading="lazy"
                            decoding="async">
                    </a>
                    <figcaption>WhatsApp channel</figcaption>
                </figure>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
