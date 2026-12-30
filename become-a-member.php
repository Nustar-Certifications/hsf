<?php
require_once __DIR__ . '/includes/config.php';

$occupations = member_occupations();
$helpOptions = member_help_options();
$errors = [];
$sent = isset($_GET['sent']);
$occupationSelect = '';
$form = [
    'name' => '',
    'phone' => '',
    'email' => '',
    'location' => '',
    'date_of_birth' => '',
    'occupation' => '',
    'occupation_other' => '',
    'help_with' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim($_POST['name'] ?? '');
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['location'] = trim($_POST['location'] ?? '');
    $form['date_of_birth'] = trim($_POST['date_of_birth'] ?? '');
    $occupationSelect = trim($_POST['occupation'] ?? '');
    $form['occupation_other'] = trim($_POST['occupation_other'] ?? '');
    $form['help_with'] = trim($_POST['help_with'] ?? '');
    $honeypot = trim($_POST['website'] ?? '');

    if ($honeypot !== '') {
        header('Location: ' . url('become-a-member.php?sent=1'));
        exit;
    }
    if ($form['name'] === '') {
        $errors[] = 'Please enter your name.';
    }
    $phoneDigits = preg_replace('/\D+/', '', $form['phone']) ?? '';
    if (strlen($phoneDigits) === 12 && strpos($phoneDigits, '91') === 0) {
        $phoneDigits = substr($phoneDigits, 2);
    }
    if (!preg_match('/^[6-9]\d{9}$/', $phoneDigits)) {
        $errors[] = 'Please enter a valid 10-digit mobile number.';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if ($form['location'] === '') {
        $errors[] = 'Please enter your location.';
    }
    $dob = DateTime::createFromFormat('Y-m-d', $form['date_of_birth']);
    $dobOk = $dob && $dob->format('Y-m-d') === $form['date_of_birth'];
    if (!$dobOk || $dob > new DateTime('today')) {
        $errors[] = 'Please enter a valid date of birth.';
    }
    if ($occupationSelect === 'Other') {
        if ($form['occupation_other'] === '') {
            $errors[] = 'Please enter your occupation.';
        } elseif (strlen($form['occupation_other']) > 80) {
            $errors[] = 'Occupation must be 80 characters or fewer.';
        } else {
            $form['occupation'] = $form['occupation_other'];
        }
    } elseif (!in_array($occupationSelect, $occupations, true)) {
        $errors[] = 'Please choose one occupation.';
    } else {
        $form['occupation'] = $occupationSelect;
        $form['occupation_other'] = '';
    }
    if (!in_array($form['help_with'], $helpOptions, true)) {
        $errors[] = 'Please tell us how you wish to help.';
    }

    $aadharFiles = [];
    if (!$errors) {
        [$aadharFiles, $uploadErrors] = store_member_aadhar_files($_FILES['aadhar'] ?? []);
        $errors = array_merge($errors, $uploadErrors);
    }

    if (!$errors) {
        ensure_member_applications_table();
        $aadharJson = json_encode($aadharFiles, JSON_UNESCAPED_SLASHES);
        $stmt = db()->prepare('INSERT INTO member_applications (name, phone, email, location, date_of_birth, occupation, help_with, aadhar_files) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $form['name'],
            $form['phone'],
            $form['email'],
            $form['location'],
            $form['date_of_birth'],
            $form['occupation'],
            $form['help_with'],
            $aadharJson,
        ]);
        try {
            notify_member_application([
                'name' => $form['name'],
                'phone' => $form['phone'],
                'email' => $form['email'],
                'location' => $form['location'],
                'date_of_birth' => $form['date_of_birth'],
                'occupation' => $form['occupation'],
                'help_with' => $form['help_with'],
                'aadhar_files' => $aadharJson,
            ]);
        } catch (Throwable $e) {
            // Application is saved even if mail delivery fails.
        }
        header('Location: ' . url('become-a-member.php?sent=1'));
        exit;
    }
    $sent = false;
}

$page_title = 'Become a Member';
$page_title_full = 'Volunteer with Humara Shikshalya | Delhi';
$page_desc = 'Join Humara Shikshalya as a member or volunteer. Help teach, mentor and support children through a registered NGO in Delhi.';
$page_image = 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=1800&q=80';
require_once __DIR__ . '/includes/header.php';
$today = date('Y-m-d');
?>

<section class="member-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="hero-media">
        <img src="https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=1800&q=80" alt="<?= e(image_alt_for_page('member', 'Children learning together')) ?>">
    </div>
    <div class="hero-overlay member-hero-overlay"></div>
    <div class="container member-hero-grid">
        <div class="member-hero-copy">
            <p class="eyebrow light">Walk with us</p>
            <h1>Become a Member</h1>
            <p class="hero-lead aeo-answer">Join Humara Shikshalya, a registered Section 8 NGO in New Delhi, as a volunteer, mentor, fundraiser or member. Your time and care help a child stay in school.</p>
            <ul class="member-hero-points">
                <li>Teach, train or mentor children and youth</li>
                <li>Support events, campaigns and fundraising</li>
                <li>Stand with a registered Section 8 organisation</li>
            </ul>
            <div class="member-hero-meta">
                <a href="tel:<?= e(SITE_PHONE_TEL) ?>"><?= e(SITE_PHONE_DISPLAY) ?></a>
                <a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a>
            </div>
        </div>

        <div class="member-form-card" id="member-form">
            <?php if ($errors): ?>
                <div class="alert error"><?= e(implode(' ', $errors)) ?></div>
            <?php endif; ?>
            <form method="post" class="member-form" enctype="multipart/form-data">
                <div class="member-form-intro">
                    <p class="eyebrow">Join the family</p>
                    <h2>Membership form</h2>
                    <p>Fill in your details and tell us how you would like to help.</p>
                    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
                </div>
                <label class="hp-field">Website
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </label>
                <div class="form-row">
                    <label class="field-stack">
                        <span class="field-caption">Name <?= required_mark() ?></span>
                        <input type="text" name="name" required maxlength="120" autocomplete="name" placeholder="Your full name" value="<?= e($form['name']) ?>">
                    </label>
                    <label class="field-stack">
                        <span class="field-caption">Mobile No. <?= required_mark() ?></span>
                        <input type="tel" name="phone" required maxlength="15" autocomplete="tel" inputmode="tel" placeholder="+91 98XXX XXXXX" value="<?= e($form['phone']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label class="field-stack">
                        <span class="field-caption">Email</span>
                        <input type="email" name="email" maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e($form['email']) ?>">
                    </label>
                    <label class="field-stack">
                        <span class="field-caption">Location <?= required_mark() ?></span>
                        <input type="text" name="location" required maxlength="180" autocomplete="address-level2" placeholder="City / area" value="<?= e($form['location']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label class="field-stack">
                        <span class="field-caption">Date of Birth <?= required_mark() ?></span>
                        <input type="date" name="date_of_birth" required max="<?= e($today) ?>" autocomplete="bday" value="<?= e($form['date_of_birth']) ?>">
                    </label>
                    <label class="field-stack">
                        <span class="field-caption">I am a <?= required_mark() ?></span>
                        <select name="occupation" id="occupationSelect" required>
                            <option value="" disabled hidden <?= $occupationSelect === '' ? 'selected' : '' ?>>Select occupation</option>
                            <?php foreach ($occupations as $option): ?>
                                <option value="<?= e($option) ?>" <?= $occupationSelect === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <label class="field-stack" id="occupationOtherWrap"<?= $occupationSelect === 'Other' ? '' : ' hidden' ?>>
                    <span class="field-caption">Please specify <?= required_mark() ?></span>
                    <input type="text" name="occupation_other" id="occupationOther" maxlength="80" autocomplete="organization-title" placeholder="Enter your occupation or profile" value="<?= e($form['occupation_other']) ?>"<?= $occupationSelect === 'Other' ? ' required' : '' ?>>
                </label>

                <label class="field-stack">
                    <span class="field-caption">How would you like to help? <?= required_mark() ?></span>
                    <select name="help_with" required>
                        <option value="" disabled hidden <?= $form['help_with'] === '' ? 'selected' : '' ?>>Select an option</option>
                        <?php foreach ($helpOptions as $option): ?>
                            <option value="<?= e($option) ?>" <?= $form['help_with'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="aadhar-card">
                    <div class="aadhar-head">
                        <strong>Aadhar Card</strong>
                        <button class="btn-add-file" type="button" id="aadharAddBtn">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M11 16V7.85l-2.6 2.6L7 9l5-5 5 5-1.4 1.45-2.6-2.6V16h-2zm-7 4v-5h2v3h12v-3h2v5H4z"/></svg>
                            Add file
                        </button>
                    </div>
                    <p>Upload a picture of your Aadhar card from both sides. Up to 5 images, max 8 MB each.</p>
                    <input class="aadhar-input" id="aadharInput" type="file" name="aadhar[]" accept="image/*" multiple>
                    <ul class="aadhar-list" id="aadharList" hidden></ul>
                </div>

                <button class="btn btn-blue" type="submit">Submit application</button>
            </form>
        </div>
    </div>
</section>

<section class="section member-why">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Why join</p>
            <h2>Membership that turns care into classrooms.</h2>
            <p>Members keep our free education centres running — from teaching hours to community campaigns.</p>
        </div>
        <div class="member-why-grid">
            <article>
                <span>01</span>
                <h3>Give time that matters</h3>
                <p>Volunteer at events, teach a session, or spend a day with our Shikshalya Superstars. Every hour is felt in the classroom.</p>
            </article>
            <article>
                <span>02</span>
                <h3>Stand with a child</h3>
                <p>Your support funds books, learning kits and the everyday care that helps a child stay in school.</p>
            </article>
            <article>
                <span>03</span>
                <h3>Grow with the mission</h3>
                <p>Full members help shape programmes, raise funds and represent Humara Shikshalya in the community.</p>
            </article>
        </div>
    </div>
</section>

<section class="section member-ways">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Ways you can help</p>
            <h2>Choose the role that fits you best.</h2>
        </div>
        <div class="member-ways-grid">
            <article>
                <h3>Events &amp; campaigns</h3>
                <p>Help us run awareness drives, celebrations and community programmes on the ground.</p>
            </article>
            <article>
                <h3>Teaching &amp; training</h3>
                <p>Share a subject, a skill or a story. Educational support is at the heart of our work.</p>
            </article>
            <article>
                <h3>Fundraising</h3>
                <p>Assist with donations, sponsorships and drives that keep our centres open and warm.</p>
            </article>
            <article>
                <h3>Youth empowerment</h3>
                <p>Mentor young people, build confidence and open pathways beyond the classroom.</p>
            </article>
            <article>
                <h3>Social media</h3>
                <p>Spread our stories so more families, volunteers and partners can find us.</p>
            </article>
            <article>
                <h3>Partner or sponsor</h3>
                <p>Organisations can walk with us as collaborators — funding, expertise or in-kind support.</p>
            </article>
        </div>
    </div>
</section>

<section class="section member-steps">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">How it works</p>
            <h2>Three simple steps to join.</h2>
        </div>
        <ol class="member-steps-list">
            <li>
                <strong>Apply</strong>
                <span>Share your details, occupation and how you wish to help. Upload both sides of your Aadhar card.</span>
            </li>
            <li>
                <strong>We connect</strong>
                <span>Our team reviews your form and gets in touch, usually within a few working days.</span>
            </li>
            <li>
                <strong>Start serving</strong>
                <span>Join an event, a classroom or a campaign — and become part of the Shikshalya family.</span>
            </li>
        </ol>
    </div>
</section>

<?php if ($sent): ?>
<div class="member-success-modal open" id="memberSuccessModal" role="dialog" aria-modal="true" aria-labelledby="memberSuccessTitle">
    <div class="member-success-backdrop" data-close-member-modal tabindex="-1"></div>
    <div class="member-success-confetti" aria-hidden="true">
        <?php for ($i = 0; $i < 18; $i++): ?><span></span><?php endfor; ?>
    </div>
    <div class="member-success-card">
        <div class="member-success-badge" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.4 4.3H18l-3.6 2.6 1.4 4.3L12 11.6 8.2 14.2l1.4-4.3L6 7.3h4.6L12 3z"/><path d="M5 19h14"/><path d="M8 22h8"/></svg>
        </div>
        <p class="member-success-kicker">Hurray! You've Taken a Step Towards Humanity! <span aria-hidden="true">❤️</span></p>
        <h2 id="memberSuccessTitle">Welcome to Team HSF!</h2>
        <div class="member-success-body">
            <p>Your membership application has been submitted successfully, and you are now a part of the <strong>Humara Shikshalya Foundation family!</strong></p>
            <p>We are happy to have you with us. People like you make our mission stronger and help us bring positive change to society.</p>
            <p>From now on, you'll receive updates about our upcoming events, festival celebrations, social campaigns, activities, and volunteering opportunities.</p>
            <p>Stay connected with us through our social media pages and your personalised WhatsApp group so you don't miss any updates.</p>
        </div>
        <p class="member-success-cheer"><strong>Thank you for joining us. Together, let's spread kindness, share knowledge, and create a better future!</strong></p>
        <button class="btn btn-blue member-success-btn" type="button" data-close-member-modal autofocus>I'm Excited – Let's Go!</button>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
