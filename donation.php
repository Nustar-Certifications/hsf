<?php
require_once __DIR__ . '/includes/config.php';

$paymentModes = donation_payment_modes();
$receiptLimits = donation_receipt_limits();
$receiptErrors = [];
$receiptSent = isset($_GET['receipt_sent']);
$receiptFormOpen = $receiptSent || isset($_GET['receipt']);
$receiptForm = array_fill_keys(donation_receipt_fields(), '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'donation_receipt') {
    $receiptFormOpen = true;
    $receiptForm = donation_receipt_input($_POST);
    $honeypot = donation_receipt_clean($_POST['website'] ?? '');

    if ($honeypot !== '') {
        header('Location: ' . url('donation.php?receipt_sent=1#donation-receipt-request'));
        exit;
    }
    $receiptErrors = donation_receipt_validate($receiptForm);

    if (!$receiptErrors) {
        ensure_donation_receipt_requests_table();
        $values = donation_receipt_db_values($receiptForm);
        $stmt = db()->prepare('INSERT INTO donation_receipt_requests (' . implode(', ', array_keys($values)) . ') VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')');
        $stmt->execute(array_values($values));
        try {
            notify_donation_receipt_request(array_merge($receiptForm, [
                'donation_date' => format_date($receiptForm['donation_date']),
                'payment_mode_label' => $paymentModes[$receiptForm['payment_mode']],
            ]));
        } catch (Throwable $e) {
            // Saved even if mail fails.
        }
        header('Location: ' . url('donation.php?receipt_sent=' . ($receiptForm['email'] === '' ? 'noemail' : '1') . '#donation-receipt-request'));
        exit;
    }
    $receiptSent = false;
}

$page_title = 'Donate';
$page_title_full = 'Donate to Humara Shikshalya | 80G NGO';
$page_desc = 'Donate to Humara Shikshalya, a Section 8 NGO in Delhi registered under 12A and 80G. Your gift funds free education and community welfare.';
$page_schema = 'WebPage';
$page_image = 'https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?auto=format&fit=crop&w=1800&q=80';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Support with purpose</p>
        <h1>Save Tax &amp; Change Lives</h1>
        <p class="aeo-answer">Humara Shikshalya Foundation is a Section 8 NGO in New Delhi, registered under 12A and 80G. Your gift funds free education, women empowerment and community welfare.</p>
        <div class="contact-hero-actions">
            <a class="btn btn-red" href="<?= route('contact') ?>#contact-form">Donate or enquire</a>
            <a class="btn btn-ghost" href="tel:<?= e(SITE_PHONE_TEL) ?>">Call <?= e(SITE_PHONE_DISPLAY) ?></a>
            <a class="btn btn-ghost" href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
        </div>
    </div>
</section>

<section class="section donation-give" aria-labelledby="donation-give-heading">
    <div class="container about-story donation-give-story">
        <div class="donation-give-copy">
            <p class="eyebrow">Your impact</p>
            <h2 id="donation-give-heading">Every contribution creates ripples of hope</h2>
            <p>Every child deserves education, every woman deserves respect, and every family deserves hope. Your contribution — however small — can become someone’s books, meals, learning support, awareness programmes, or a better future.</p>
            <p>By standing with Humara Shikshalya Foundation, you join a mission built on <strong>free education</strong>, social awareness, <strong>women empowerment</strong>, and community welfare.</p>
            <p>Donate, volunteer, or help us fundraise. Together we can create positive change — with dignity, care, and lasting impact.</p>
            <ul class="donation-give-list">
                <li>Books, kits and classroom learning</li>
                <li>Nutrition, care and everyday support</li>
                <li>Free education centres in the community</li>
                <li>Awareness drives and empowerment programmes</li>
            </ul>
            <blockquote class="donation-give-quote">
                <p>A small help from you can become a big hope for someone in need.</p>
            </blockquote>
        </div>
        <aside class="donation-give-aside">
            <div class="donation-tax-card">
                <p class="eyebrow">Tax benefit</p>
                <h3>12A &amp; 80G registered</h3>
                <p>Humara Shikshalya is registered under <strong>12A</strong> and <strong>80G</strong> of the Income Tax Act. Eligible donors can claim exemption benefits under <strong>Section 80G</strong> when they support our work.</p>
                <p class="donation-tax-note">After you donate, use <strong>Request donation receipt</strong> below to submit your details for your 80G certificate.</p>
            </div>
            <div class="donation-give-actions">
                <a class="btn btn-red" href="<?= route('contact') ?>#contact-form">Donate or enquire</a>
                <a class="btn btn-blue" href="<?= route('become-a-member') ?>">Become a member</a>
            </div>
        </aside>
        <?php
        $donationGiveCheckSvg = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2.01 13.5L7.5 13.01l1.41-1.41 2.59 2.59 6.59-6.59 1.41 1.41-8 8z"/></svg>';
        $donationGivePoints = [
            ['tone' => 'blue', 'label' => 'All Audit Reports Completed'],
            ['tone' => 'teal', 'label' => 'Statutory Documents Updated'],
            ['tone' => 'amber', 'label' => 'Income Tax Returns Filed'],
            ['tone' => 'violet', 'label' => 'Open for Big Funds'],
            ['tone' => 'rose', 'label' => 'Eligible for Govt. & CSR Grants'],
        ];
        ?>
        <div class="donation-give-cards" aria-label="Compliance and readiness">
            <?php foreach ($donationGivePoints as $point): ?>
            <article class="donation-give-mini-card donation-give-mini-card--tone-<?= e($point['tone']) ?>">
                <span class="donation-give-mini-icon" aria-hidden="true"><?= $donationGiveCheckSvg ?></span>
                <h3><?= e($point['label']) ?></h3>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section donation-bank" aria-labelledby="donation-bank-heading">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Bank transfer</p>
            <h2 id="donation-bank-heading">Bank details for donation</h2>
            <p>You can support us directly by NEFT, IMPS, RTGS or UPI using the account below. Share your payment details with us for an 80G receipt.</p>
        </div>
        <div class="donation-bank-layout">
            <div class="donation-bank-card">
                <div class="donation-bank-card-head">
                    <span class="donation-bank-badge" aria-hidden="true">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 10v10h16V10H4zm16-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zm-8 11H8v-6h4v6zm6 0h-4v-6h4v6zM12 2 2 7v2h20V7L12 2z"/></svg>
                    </span>
                    <div>
                        <h3>Official donation account</h3>
                        <p><?= e(DONATION_BANK_NAME) ?></p>
                    </div>
                </div>
                <dl class="donation-bank-dl">
                    <div class="donation-bank-row">
                        <dt>Account holder</dt>
                        <dd><?= e(DONATION_BANK_HOLDER) ?></dd>
                    </div>
                    <div class="donation-bank-row">
                        <dt>Bank &amp; branch</dt>
                        <dd><?= e(DONATION_BANK_NAME) ?><br><?= e(DONATION_BANK_BRANCH) ?></dd>
                    </div>
                    <div class="donation-bank-row">
                        <dt>Branch code</dt>
                        <dd><?= e(DONATION_BANK_BRANCH_CODE) ?></dd>
                    </div>
                    <div class="donation-bank-row donation-bank-row--copy">
                        <dt>Account number</dt>
                        <dd>
                            <span class="donation-bank-value" id="donation-account-number"><?= e(DONATION_BANK_ACCOUNT) ?></span>
                            <button type="button" class="donation-bank-copy" data-copy-target="donation-account-number" data-copy-label="Account number">Copy</button>
                        </dd>
                    </div>
                    <div class="donation-bank-row donation-bank-row--copy">
                        <dt>IFSC code</dt>
                        <dd>
                            <span class="donation-bank-value" id="donation-ifsc-code"><?= e(DONATION_BANK_IFSC) ?></span>
                            <button type="button" class="donation-bank-copy" data-copy-target="donation-ifsc-code" data-copy-label="IFSC">Copy</button>
                        </dd>
                    </div>
                    <div class="donation-bank-row donation-bank-row--copy">
                        <dt>UPI ID</dt>
                        <dd>
                            <span class="donation-bank-value" id="donation-upi-id"><?= e(DONATION_UPI_ID) ?></span>
                            <button type="button" class="donation-bank-copy" data-copy-target="donation-upi-id" data-copy-label="UPI ID">Copy</button>
                        </dd>
                    </div>
                </dl>
                <p class="donation-bank-hint" id="donation-bank-copy-hint" role="status" aria-live="polite"></p>
            </div>
            <aside class="donation-bank-aside">
                <figure class="donation-bank-qr">
                    <img src="<?= url('assets/img/donation-upi-qr.png') ?>" width="529" height="742" alt="SBI UPI QR code for Humara Shikshalya Foundation — scan to pay via BHIM or any UPI app" loading="lazy" decoding="async">
                    <figcaption>
                        <strong>Scan to pay via UPI</strong>
                        <span><?= e(DONATION_UPI_ID) ?> · <?= e(DONATION_BANK_NAME) ?></span>
                    </figcaption>
                </figure>
                <div class="donation-bank-actions">
                    <button type="button" class="btn btn-red" id="donation-receipt-open" aria-expanded="<?= $receiptFormOpen ? 'true' : 'false' ?>" aria-controls="donation-receipt-request">Request donation receipt</button>
                    <a class="btn btn-ghost" href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">Share proof on WhatsApp</a>
                </div>
            </aside>
        </div>
    </div>
</section>

<section class="section donation-receipt-panel<?= $receiptFormOpen ? ' is-open' : '' ?>" id="donation-receipt-request" aria-labelledby="donation-receipt-heading" <?= $receiptFormOpen ? '' : 'hidden' ?>>
    <div class="container">
        <div class="contact-form-wrap donation-receipt-wrap">
            <button type="button" class="donation-receipt-close" id="donation-receipt-close" aria-label="Close receipt form">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M18.3 5.71a1 1 0 0 0-1.41 0L12 10.59 7.11 5.7A1 1 0 0 0 5.7 7.11L10.59 12l-4.9 4.89a1 1 0 1 0 1.41 1.42L12 13.41l4.89 4.9a1 1 0 0 0 1.42-1.42L13.41 12l4.9-4.89a1 1 0 0 0-.01-1.4z"/></svg>
            </button>
            <?php if ($receiptSent): ?>
                <div class="alert success" role="status">Thank you. We have received your receipt request and will <?= $_GET['receipt_sent'] === 'noemail' ? 'contact you with' : 'email' ?> your 80G receipt after we verify the payment (usually within 3–5 working days).</div>
            <?php endif; ?>
            <?php if ($receiptErrors): ?>
                <div class="alert error"><?= e(implode(' ', $receiptErrors)) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= url('donation.php') ?>#donation-receipt-request" class="contact-form donation-receipt-form" id="donation-receipt-form">
                <input type="hidden" name="form" value="donation_receipt">
                <div class="contact-form-intro">
                    <p class="eyebrow">After you donate</p>
                    <h2 id="donation-receipt-heading">Request your 80G donation receipt</h2>
                    <p>Fill in the details below exactly as they should appear on your receipt.</p>
                    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
                </div>
                <label class="hp-field">Website
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </label>
                <label>
                    <span class="field-caption">Donor Name (full name) <?= required_mark() ?></span>
                    <input type="text" name="name" required maxlength="<?= $receiptLimits['name'] ?>" autocomplete="name" placeholder="Full name as on bank / PAN" value="<?= e($receiptForm['name']) ?>">
                </label>
                <div class="form-row">
                    <label>
                        <span class="field-caption">PAN Number</span>
                        <input type="text" name="pan" maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]" title="10-character PAN, e.g. ABCDE1234F" autocapitalize="characters" data-uppercase placeholder="ABCDE1234F" value="<?= e($receiptForm['pan']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">GST Number (if applicable)</span>
                        <input type="text" name="gst" maxlength="15" pattern="[0-9]{2}[A-Za-z0-9]{13}" title="15-character GST number" autocapitalize="characters" data-uppercase placeholder="07ABCDE1234F1Z5" value="<?= e($receiptForm['gst']) ?>">
                    </label>
                </div>
                <label>
                    <span class="field-caption">Address (with PIN) <?= required_mark() ?></span>
                    <textarea name="address" rows="3" required maxlength="<?= $receiptLimits['address'] ?>" autocomplete="street-address" placeholder="Enter your address"><?= e($receiptForm['address']) ?></textarea>
                </label>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Mobile Number <?= required_mark() ?></span>
                        <input type="tel" name="phone" required maxlength="<?= $receiptLimits['phone'] ?>" autocomplete="tel" inputmode="tel" placeholder="+91 98XXX XXXXX" value="<?= e($receiptForm['phone']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">Email ID</span>
                        <input type="email" name="email" maxlength="<?= $receiptLimits['email'] ?>" autocomplete="email" placeholder="Receipt will be sent here" value="<?= e($receiptForm['email']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Donation Amount (₹) <?= required_mark() ?></span>
                        <input type="text" name="amount" required inputmode="decimal" maxlength="15" placeholder="e.g. 5000" value="<?= e($receiptForm['amount']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">Payment Mode <?= required_mark() ?></span>
                        <select name="payment_mode" required>
                            <option value="">Choose one</option>
                            <?php foreach ($paymentModes as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $receiptForm['payment_mode'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Transaction ID / UTR</span>
                        <input type="text" name="transaction_ref" maxlength="<?= $receiptLimits['transaction_ref'] ?>" placeholder="UPI ref, bank UTR or cheque no." value="<?= e($receiptForm['transaction_ref']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">Transaction Date <?= required_mark() ?></span>
                        <input type="date" name="donation_date" required min="2000-01-01" max="<?= donation_receipt_today() ?>" value="<?= e($receiptForm['donation_date']) ?>">
                    </label>
                </div>
                <label>
                    <span class="field-caption">Donation Purpose (if any)</span>
                    <input type="text" name="purpose" maxlength="<?= $receiptLimits['purpose'] ?>" autocomplete="off" placeholder="e.g. Free Education" value="<?= e($receiptForm['purpose']) ?>">
                </label>
                <div class="donation-receipt-actions">
                    <button class="btn btn-red" type="submit">Submit receipt request</button>
                    <button class="btn btn-ghost" type="button" id="donation-receipt-close-bottom">Close</button>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
(() => {
    const panel = document.getElementById('donation-receipt-request');
    const openBtn = document.getElementById('donation-receipt-open');
    const closeBtn = document.getElementById('donation-receipt-close');
    const closeBottomBtn = document.getElementById('donation-receipt-close-bottom');
    const showReceiptPanel = () => {
        if (!panel) return;
        panel.hidden = false;
        panel.classList.add('is-open');
        openBtn?.setAttribute('aria-expanded', 'true');
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const first = panel.querySelector('input:not([type="hidden"]):not([name="website"])');
        if (first) window.setTimeout(() => first.focus(), 400);
    };
    const hideReceiptPanel = () => {
        if (!panel) return;
        panel.hidden = true;
        panel.classList.remove('is-open');
        openBtn?.setAttribute('aria-expanded', 'false');
        openBtn?.focus();
        if (window.location.hash === '#donation-receipt-request') {
            const base = window.location.pathname + window.location.search;
            history.replaceState(null, '', base);
        }
    };
    openBtn?.addEventListener('click', showReceiptPanel);
    closeBtn?.addEventListener('click', hideReceiptPanel);
    closeBottomBtn?.addEventListener('click', hideReceiptPanel);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel && !panel.hidden) {
            hideReceiptPanel();
        }
    });
    if (window.location.hash === '#donation-receipt-request') {
        showReceiptPanel();
    }

    const receiptForm = document.getElementById('donation-receipt-form');
    if (receiptForm) {
        receiptForm.querySelectorAll('[data-uppercase]').forEach((input) => {
            input.addEventListener('input', () => {
                const pos = input.selectionStart;
                input.value = input.value.toUpperCase();
                input.setSelectionRange(pos, pos);
            });
        });
    }

    const hint = document.getElementById('donation-bank-copy-hint');
    document.querySelectorAll('.donation-bank-copy').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-copy-target');
            const label = btn.getAttribute('data-copy-label') || 'Value';
            const node = id ? document.getElementById(id) : null;
            const text = node ? node.textContent.trim() : '';
            if (!text) return;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const input = document.createElement('input');
                    input.value = text;
                    document.body.appendChild(input);
                    input.select();
                    document.execCommand('copy');
                    input.remove();
                }
                if (hint) hint.textContent = label + ' copied.';
                btn.textContent = 'Copied';
                window.setTimeout(() => { btn.textContent = 'Copy'; }, 1600);
            } catch (e) {
                if (hint) hint.textContent = 'Could not copy. Please copy manually.';
            }
        });
    });
})();
</script>

<section class="section donation-connect">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Start today</p>
            <h2>Talk to our team about giving</h2>
            <p>Write to us for 80G receipts, volunteering, or corporate partnerships. We usually reply within 1–2 working days.</p>
        </div>
        <div class="donation-connect-grid">
            <a class="info-card" href="<?= route('contact') ?>#contact-form">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4.24-8 5.33-8-5.33V6l8 5.33L20 6z"/></svg>
                </span>
                <div>
                    <h3>Email &amp; message form</h3>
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
                    <p>Quick questions about donations</p>
                </div>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>