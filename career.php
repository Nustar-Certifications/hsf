<?php
require_once __DIR__ . '/includes/config.php';

$openPositions = published_career_positions();
$positions = career_positions();
$errors = [];
$sent = isset($_GET['sent']);
$selectedJob = trim($_GET['job'] ?? '');
if (!isset($positions[$selectedJob])) {
    $selectedJob = '';
}
$form = [
    'name' => '',
    'phone' => '',
    'email' => '',
    'location' => '',
    'job_profile' => $selectedJob,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim($_POST['name'] ?? '');
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['location'] = trim($_POST['location'] ?? '');
    $form['job_profile'] = trim($_POST['job_profile'] ?? '');
    $honeypot = trim($_POST['website'] ?? '');

    if ($honeypot !== '') {
        header('Location: ' . url('career.php?sent=1'));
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
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if ($form['location'] === '') {
        $errors[] = 'Please enter your location.';
    }

    $selectedPosition = career_position_by_slug($form['job_profile']);
    if (!$selectedPosition) {
        $errors[] = 'Please select a job profile.';
    }

    $resumeFile = null;
    if (!$errors) {
        [$resumeFile, $uploadErrors] = store_career_resume($_FILES['resume'] ?? []);
        $errors = array_merge($errors, $uploadErrors);
    }

    if (!$errors) {
        ensure_career_applications_table();
        $stmt = db()->prepare('INSERT INTO career_applications (name, phone, email, location, job_profile, job_title, resume_file) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $form['name'],
            $form['phone'],
            $form['email'],
            $form['location'],
            $form['job_profile'],
            $selectedPosition['title'],
            $resumeFile,
        ]);
        try {
            notify_career_application([
                'name' => $form['name'],
                'phone' => $form['phone'],
                'email' => $form['email'],
                'location' => $form['location'],
                'job_profile' => $form['job_profile'],
                'job_title' => $selectedPosition['title'],
                'resume_file' => $resumeFile,
            ]);
        } catch (Throwable $e) {
            // Application is saved even if mail delivery fails.
        }
        header('Location: ' . url('career.php?sent=1'));
        exit;
    }
    $sent = false;
}

$page_title = 'Careers';
$page_title_full = 'Careers at Humara Shikshalya | Delhi';
$page_desc = 'Jobs and internships at Humara Shikshalya, a Section 8 NGO in New Delhi. Apply to support free education and community work.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Work with purpose</p>
        <h1>Careers at Humara Shikshalya</h1>
        <p class="aeo-answer">Open roles and internships at Humara Shikshalya, a Section 8 NGO in New Delhi. Use your skills to support free education and community care.</p>
    </div>
</section>

<section class="section career-apply" id="career-form">
    <div class="container career-apply-grid">
        <aside class="career-aside">
            <p class="eyebrow">Open positions</p>
            <h2>Current openings</h2>
            <?php if (!$openPositions): ?>
                <p class="career-lead">New roles will be posted here soon. You can still send your details using the form.</p>
            <?php else: ?>
                <p class="career-lead">Choose a role from the form and upload your resume. Our team will get back to you soon.</p>
                <div class="career-open-list">
                    <?php foreach ($openPositions as $position): ?>
                        <button class="career-open-item<?= $form['job_profile'] === $position['slug'] ? ' is-selected' : '' ?>" type="button" data-job="<?= e($position['slug']) ?>">
                            <span class="career-open-tag"><?= e($position['tag'] ?: 'Open role') ?></span>
                            <strong><?= e($position['title']) ?></strong>
                            <?php if (!empty($position['description'])): ?>
                                <span class="rich-text"><?= render_content($position['description']) ?></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <a class="info-card" href="mailto:<?= e(SITE_EMAIL) ?>">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4.24-8 5.33-8-5.33V6l8 5.33L20 6z"/></svg>
                </span>
                <div>
                    <h3>Questions?</h3>
                    <p><?= e(SITE_EMAIL) ?></p>
                </div>
            </a>
        </aside>

        <div class="career-form-wrap">
            <?php if ($errors): ?>
                <div class="alert error"><?= e(implode(' ', $errors)) ?></div>
            <?php endif; ?>
            <form method="post" class="career-form contact-form" enctype="multipart/form-data">
                <div class="contact-form-intro">
                    <p class="eyebrow">Apply today</p>
                    <h2>Career application form</h2>
                    <p>Fill in your details and choose a position. You may optionally attach your resume.</p>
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
                        <span class="field-caption">Phone number <?= required_mark() ?></span>
                        <input type="tel" name="phone" required maxlength="15" autocomplete="tel" inputmode="tel" placeholder="+91 98XXX XXXXX" value="<?= e($form['phone']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Email <?= required_mark() ?></span>
                        <input type="email" name="email" required maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e($form['email']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">Location <?= required_mark() ?></span>
                        <input type="text" name="location" required maxlength="180" autocomplete="address-level2" placeholder="City / area" value="<?= e($form['location']) ?>">
                    </label>
                </div>
                <label>
                    <span class="field-caption">Job profile <?= required_mark() ?></span>
                    <select name="job_profile" id="jobProfileSelect" required>
                        <option value="" disabled <?= $form['job_profile'] === '' ? 'selected' : '' ?>>Select a position</option>
                        <?php foreach ($openPositions as $position): ?>
                            <option value="<?= e($position['slug']) ?>" <?= $form['job_profile'] === $position['slug'] ? 'selected' : '' ?>><?= e($position['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="resume-card">
                    <div class="resume-head">
                        <strong>Upload resume (optional)</strong>
                        <button class="btn-add-file" type="button" id="resumeAddBtn">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M11 16V7.85l-2.6 2.6L7 9l5-5 5 5-1.4 1.45-2.6-2.6V16h-2zm-7 4v-5h2v3h12v-3h2v5H4z"/></svg>
                            Choose file
                        </button>
                    </div>
                    <p>PDF or Word document, max 5 MB.</p>
                    <input class="resume-input" id="resumeInput" type="file" name="resume" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                    <p class="resume-name" id="resumeName" hidden></p>
                </div>
                <button class="btn btn-red" type="submit">Submit application</button>
            </form>
        </div>
    </div>
</section>

<?php if ($sent): ?>
<div class="career-modal open" id="careerSuccessModal" role="dialog" aria-modal="true" aria-labelledby="careerModalTitle">
    <div class="career-modal-backdrop" data-close-modal></div>
    <div class="career-modal-card">
        <div class="career-modal-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm-1.2 14.2-3.5-3.5 1.4-1.4 2.1 2.1 5.3-5.3 1.4 1.4z"/></svg>
        </div>
        <h2 id="careerModalTitle">Thank you for applying!</h2>
        <p>Your application has been received successfully. Our team will review your profile and contact you soon.</p>
        <button class="btn btn-blue" type="button" data-close-modal>Close</button>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/cta-band.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
