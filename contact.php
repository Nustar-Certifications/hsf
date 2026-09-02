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

$page_title = 'Contact Us';
$page_desc = 'Contact Humara Shikshalya in Laxmi Nagar, New Delhi for donations, volunteering, partnerships and general queries.';
$page_schema = 'ContactPage';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">We would love to hear from you</p>
        <h1>Let’s build something good together.</h1>
        <p>Reach out for donations, volunteering, school partnerships or a simple conversation. We usually reply within 1–2 working days.</p>
        <div class="contact-hero-actions">
            <a class="btn btn-red" href="#contact-form">Send a message</a>
            <a class="btn btn-ghost" href="tel:<?= e(SITE_PHONE_TEL) ?>">Call <?= e(SITE_PHONE_DISPLAY) ?></a>
            <a class="btn btn-ghost" href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp us</a>
        </div>
    </div>
</section>

<section class="section contact-section has-shapes">
    <?php site_shapes(); ?>
    <div class="container contact-grid">
        <aside class="contact-aside">
            <p class="eyebrow">Reach the team</p>
            <h2>Visit &amp; connect</h2>
            <p class="contact-lead">Write, call or drop by our Laxmi Nagar office. Every message is saved for our team and also sent to <?= e(SITE_EMAIL) ?>.</p>
            <a class="info-card" href="mailto:<?= e(SITE_EMAIL) ?>">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4.24-8 5.33-8-5.33V6l8 5.33L20 6z"/></svg>
                </span>
                <div>
                    <h3>Email</h3>
                    <p><?= e(SITE_EMAIL) ?></p>
                </div>
            </a>
            <a class="info-card" href="tel:<?= e(SITE_PHONE_TEL) ?>">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M6.62 10.79a15.15 15.15 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.56.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.56 1 1 0 0 1-.25 1.02z"/></svg>
                </span>
                <div>
                    <h3>Phone</h3>
                    <p><?= e(SITE_PHONE_DISPLAY) ?></p>
                </div>
            </a>
            <a class="info-card" href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12.04 2a9.94 9.94 0 0 0-8.58 15.05L2 22l5.08-1.33A9.94 9.94 0 1 0 12.04 2zm5.74 14.12c-.24.67-1.38 1.23-1.9 1.31-.49.07-1.12.1-1.8-.11a12.3 12.3 0 0 1-1.65-.61c-2.9-1.25-4.78-4.16-4.93-4.34-.14-.18-1.16-1.54-1.16-2.94s.73-2.1.99-2.39c.24-.28.52-.35.7-.35h.5c.16 0 .37-.06.58.45.24.53.79 1.95.86 2.09.07.14.11.3.02.49-.1.18-.14.3-.27.47-.14.16-.29.36-.41.49-.13.13-.27.28-.12.55.16.27.71 1.17 1.52 1.9 1.04.94 1.92 1.23 2.2 1.36.27.14.43.12.59-.07.16-.19.68-.8.87-1.07.18-.28.36-.23.61-.14.26.09 1.62.76 1.9.9.27.13.46.2.53.32.07.11.07.67-.16 1.34z"/></svg>
                </span>
                <div>
                    <h3>WhatsApp</h3>
                    <p><?= e(SITE_PHONE_DISPLAY) ?></p>
                </div>
            </a>
            <a class="info-card" href="<?= e(SITE_MAPS_URL) ?>" target="_blank" rel="noopener noreferrer">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5z"/></svg>
                </span>
                <div>
                    <h3>Office</h3>
                    <p><?= e(SITE_ADDRESS) ?></p>
                </div>
            </a>
            <div class="contact-social">
                <h3>Follow us</h3>
                <?php render_social_icons('contact'); ?>
            </div>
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
                </div>
                <label class="hp-field">Website
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </label>
                <div class="form-row">
                    <label>Name
                        <input type="text" name="name" required maxlength="120" autocomplete="name" placeholder="Your full name" value="<?= e($form['name']) ?>">
                    </label>
                    <label>Email
                        <input type="email" name="email" required maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e($form['email']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label>Phone
                        <input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="+91 98XXX XXXXX" value="<?= e($form['phone']) ?>">
                    </label>
                    <label>Subject
                        <input type="text" name="subject" maxlength="200" placeholder="How can we help?" value="<?= e($form['subject']) ?>">
                    </label>
                </div>
                <label>Message
                    <textarea name="message" rows="6" required maxlength="4000" placeholder="Share a few details and we will get back to you..."><?= e($form['message']) ?></textarea>
                </label>
                <button class="btn btn-red" type="submit">Send message</button>
            </form>
        </div>
    </div>
</section>

<section class="section contact-map-section has-shapes" aria-labelledby="map-heading">
    <?php site_shapes('light', 'flip'); ?>
    <div class="container">
        <div class="section-head split">
            <div>
                <p class="eyebrow">Find us</p>
                <h2 id="map-heading">Our office in Laxmi Nagar</h2>
            </div>
            <a class="btn btn-blue" href="<?= e(SITE_MAPS_URL) ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a>
        </div>
        <div class="contact-map">
            <iframe
                title="Humara Shikshalya office map"
                src="<?= e(SITE_MAPS_EMBED) ?>"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen></iframe>
            <div class="map-float-card">
                <h3>Humara Shikshalya</h3>
                <p><?= e(SITE_ADDRESS) ?></p>
                <a href="<?= e(SITE_MAPS_URL) ?>" target="_blank" rel="noopener noreferrer">Get directions</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
