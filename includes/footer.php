    </main>
    <footer class="site-footer has-shapes">
        <?php site_shapes('dark', 'flip'); ?>
        <div class="container footer-grid">
            <div class="footer-brand">
                <img src="<?= url('assets/img/logo.png') ?>" alt="Humara Shikshalya">
                <p>Humara Shikshalya (Regd.) is committed to quality education, child development and community empowerment. Together we build classrooms of hope.</p>
                <?php render_social_icons('footer'); ?>
            </div>
            <div>
                <h4>Explore</h4>
                <a href="<?= route('/') ?>">Home</a>
                <a href="<?= route('about') ?>">About Us</a>
                <a href="<?= route('blog') ?>">Blog</a>
                <a href="<?= route('member') ?>">Become a Member</a>
                <a href="<?= route('career') ?>">Careers</a>
                <a href="<?= route('faq') ?>">FAQ</a>
                <a href="<?= route('contact') ?>">Contact</a>
            </div>
            <div>
                <h4>Get Involved</h4>
                <a href="<?= route('contact') ?>">Donate</a>
                <a href="<?= route('member') ?>">Volunteer</a>
                <a href="<?= route('career') ?>">Careers</a>
                <a href="<?= route('member') ?>">Become a Member</a>
                <a href="<?= route('contact') ?>">Partner with us</a>
                <a href="<?= route('admin/login.php') ?>">Blog Dashboard</a>
            </div>
            <div class="footer-contact">
                <h4>Contact</h4>
                <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
                <a href="tel:<?= e(SITE_PHONE_TEL) ?>"><?= e(SITE_PHONE_DISPLAY) ?></a>
                <a href="<?= e(SITE_MAPS_URL) ?>" target="_blank" rel="noopener noreferrer"><?= e(SITE_ADDRESS) ?></a>
                <a href="<?= e(SITE_WEBSITE) ?>" target="_blank" rel="noopener noreferrer">www.humarashikshalya.com</a>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <p>&copy; <?= date('Y') ?> Humara Shikshalya (Regd.). All rights reserved.</p>
                <nav class="footer-legal" aria-label="Legal">
                    <a href="<?= route('privacy-policy') ?>">Privacy Policy</a>
                    <span aria-hidden="true">·</span>
                    <a href="<?= route('terms-of-service') ?>">Terms of Service</a>
                    <span aria-hidden="true">·</span>
                    <a href="<?= route('faq') ?>">FAQ</a>
                </nav>
            </div>
        </div>
    </footer>
    <a class="whatsapp-float" href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp <?= e(SITE_PHONE_DISPLAY) ?>">
        <span class="whatsapp-float-pulse" aria-hidden="true"></span>
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path fill="currentColor" d="M12.04 2a9.94 9.94 0 0 0-8.58 15.05L2 22l5.08-1.33A9.94 9.94 0 1 0 12.04 2zm5.74 14.12c-.24.67-1.38 1.23-1.9 1.31-.49.07-1.12.1-1.8-.11a12.3 12.3 0 0 1-1.65-.61c-2.9-1.25-4.78-4.16-4.93-4.34-.14-.18-1.16-1.54-1.16-2.94s.73-2.1.99-2.39c.24-.28.52-.35.7-.35h.5c.16 0 .37-.06.58.45.24.53.79 1.95.86 2.09.07.14.11.3.02.49-.1.18-.14.3-.27.47-.14.16-.29.36-.41.49-.13.13-.27.28-.12.55.16.27.71 1.17 1.52 1.9 1.04.94 1.92 1.23 2.2 1.36.27.14.43.12.59-.07.16-.19.68-.8.87-1.07.18-.28.36-.23.61-.14.26.09 1.62.76 1.9.9.27.13.46.2.53.32.07.11.07.67-.16 1.34z"/>
        </svg>
        <span class="whatsapp-float-label">Chat with us</span>
    </a>
    <button class="back-to-top" id="backToTop" type="button" aria-label="Back to top">
        <svg class="back-to-top-ring" viewBox="0 0 48 48" aria-hidden="true">
            <circle class="back-to-top-track" cx="24" cy="24" r="20"></circle>
            <circle class="back-to-top-fill" cx="24" cy="24" r="20"></circle>
        </svg>
        <span class="back-to-top-icon">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 18V7M6.5 12.5 12 7l5.5 5.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
    </button>
    <div class="site-cursor" id="siteCursor" aria-hidden="true">
        <div class="site-cursor-ring"><span></span></div>
        <div class="site-cursor-dot"><span></span></div>
    </div>
    <script src="<?= url('assets/js/main.js') ?>?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
<?php
if (BASE_URL !== '/hsf' && ob_get_level() > 0) {
    ob_end_flush();
}
