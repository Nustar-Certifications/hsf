<?php
require_once __DIR__ . '/includes/config.php';

$occasions = celebration_occasions();
$timeSlots = celebration_time_slots();
$ways = celebration_ways();
$remoteChoices = celebration_remote_options();
$errors = [];
$sent = isset($_GET['sent']);
$form = [
    'name' => '',
    'phone' => '',
    'email' => '',
    'city' => '',
    'celebration_way' => '',
    'remote_options' => [],
    'occasions' => [],
    'occasion_dates' => [],
    'celebration_date' => '',
    'preferred_time' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim($_POST['name'] ?? '');
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['city'] = trim($_POST['city'] ?? '');
    $form['celebration_way'] = trim($_POST['celebration_way'] ?? '');
    $postedRemote = $_POST['remote_option'] ?? [];
    if (!is_array($postedRemote)) {
        $postedRemote = [];
    }
    $form['remote_options'] = array_values(array_filter(array_map('trim', $postedRemote)));
    $postedOccasions = $_POST['occasion'] ?? [];
    if (!is_array($postedOccasions)) {
        $postedOccasions = [];
    }
    $form['occasions'] = array_values(array_filter(array_map('trim', $postedOccasions)));
    $postedDates = $_POST['occasion_date'] ?? [];
    if (!is_array($postedDates)) {
        $postedDates = [];
    }
    $cleanDates = [];
    foreach ($occasions as $index => $option) {
        $cleanDates[$option] = trim((string) ($postedDates[$index] ?? ''));
    }
    $form['occasion_dates'] = $cleanDates;
    $form['preferred_time'] = trim($_POST['preferred_time'] ?? '');
    $form['message'] = trim($_POST['message'] ?? '');
    $honeypot = trim($_POST['website'] ?? '');

    if ($honeypot !== '') {
        header('Location: ' . url('celebrate-with-ngo-kids.php?sent=1'));
        exit;
    }
    if ($form['name'] === '') {
        $errors[] = 'Please enter your full name.';
    }

    $normalizePhone = static function (string $value): string {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
            $digits = substr($digits, 2);
        }
        return $digits;
    };

    $phoneDigits = $normalizePhone($form['phone']);
    if (!preg_match('/^[6-9]\d{9}$/', $phoneDigits)) {
        $errors[] = 'Please enter a valid 10-digit mobile number.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($form['city'] === '') {
        $errors[] = 'Please enter your city or location.';
    }
    if (!isset($ways[$form['celebration_way']])) {
        $errors[] = 'Please choose how you would like to celebrate.';
    }
    $selectedRemote = [];
    foreach ($form['remote_options'] as $item) {
        if (in_array($item, $remoteChoices, true)) {
            $selectedRemote[] = $item;
        }
    }
    $form['remote_options'] = $selectedRemote;
    if ($form['celebration_way'] === 'anywhere' && !$selectedRemote) {
        $errors[] = 'Please choose at least one Celebrate From Anywhere option.';
    }
    $wayLabel = $ways[$form['celebration_way']] ?? '';
    $remoteLabel = $form['celebration_way'] === 'anywhere' ? implode(', ', $selectedRemote) : '';
    $selectedLookup = [];
    foreach ($form['occasions'] as $item) {
        if (in_array($item, $occasions, true)) {
            $selectedLookup[$item] = true;
        }
    }
    foreach ($occasions as $item) {
        if (($form['occasion_dates'][$item] ?? '') !== '') {
            $selectedLookup[$item] = true;
        }
    }
    $selectedOccasions = [];
    foreach ($occasions as $item) {
        if (!empty($selectedLookup[$item])) {
            $selectedOccasions[] = $item;
        }
    }
    $form['occasions'] = $selectedOccasions;
    if (!$selectedOccasions) {
        $errors[] = 'Please choose at least one occasion you would like to celebrate.';
    }

    $today = new DateTime('today');
    $maxDate = (new DateTime('today'))->modify('+18 months');
    $occasionParts = [];
    $validIsoDates = [];
    $readableDates = [];
    foreach ($selectedOccasions as $item) {
        $raw = $form['occasion_dates'][$item] ?? '';
        $date = DateTime::createFromFormat('Y-m-d', $raw);
        $dateOk = $date && $date->format('Y-m-d') === $raw;
        if ($dateOk) {
            $date->setTime(0, 0, 0);
        }
        if (!$dateOk || $date < $today || $date > $maxDate) {
            $errors[] = 'Please choose a date for ' . $item . ' from today up to 18 months ahead.';
            continue;
        }
        $validIsoDates[] = $raw;
        $readableDates[] = $date->format('d M Y');
        $occasionParts[] = $item . ' — ' . $date->format('d M Y');
    }
    $occasionLabel = implode(', ', $occasionParts);
    $form['celebration_date'] = $validIsoDates ? min($validIsoDates) : '';
    if (!in_array($form['preferred_time'], $timeSlots, true)) {
        $errors[] = 'Please choose a preferred time.';
    }
    if (strlen($form['message']) > 4000) {
        $errors[] = 'Please keep your message under 4000 characters.';
    }

    if (!$errors) {
        ensure_celebration_requests_table();
        $stmt = db()->prepare('INSERT INTO celebration_requests (name, phone, whatsapp, email, city, celebration_way, remote_options, occasion, celebration_date, preferred_time, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $form['name'],
            $form['phone'],
            $form['phone'],
            $form['email'],
            $form['city'],
            $wayLabel,
            $remoteLabel !== '' ? $remoteLabel : null,
            $occasionLabel,
            $form['celebration_date'],
            $form['preferred_time'],
            $form['message'] !== '' ? $form['message'] : null,
        ]);
        try {
            notify_celebration_request([
                'name' => $form['name'],
                'phone' => $form['phone'],
                'whatsapp' => $form['phone'],
                'email' => $form['email'],
                'city' => $form['city'],
                'celebration_way' => $wayLabel,
                'remote_options' => $remoteLabel,
                'occasion' => $occasionLabel,
                'celebration_date' => $readableDates ? implode(', ', $readableDates) : $form['celebration_date'],
                'preferred_time' => $form['preferred_time'],
                'message' => $form['message'],
            ]);
        } catch (Throwable $e) {
            // Request is saved even if mail delivery fails.
        }
        header('Location: ' . url('celebrate-with-ngo-kids.php?sent=1#celebrate-form'));
        exit;
    }
    $sent = false;
}

$page_title = 'Celebrate with NGO kids';
$page_title_full = 'Celebrate with NGO Kids | Humara Shikshalya';
$page_desc = 'Three ways to make your special day meaningful at Humara Shikshalya Foundation: celebrate with our children, celebrate from anywhere, or book the full-day HSF Birthday Experience.';
$page_schema = 'WebPage';
$page_image = url('assets/img/celebrate-kids.jpg');
$today = date('Y-m-d');
$maxDate = date('Y-m-d', strtotime('+18 months'));
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-hero has-shapes">
    <?php site_shapes('dark'); ?>
    <div class="container">
        <p class="eyebrow">Birthdays &amp; joy</p>
        <h1>Three ways to make your special day meaningful</h1>
        <p class="aeo-answer">Every celebration is special. And there is more than one way to share your happiness. At Humara Shikshalya Foundation, you can choose the celebration experience that feels right for you — whether you want to be physically present with our children, celebrate from wherever you are, or experience a complete day of meaningful activities in the HSF way.</p>
        <blockquote class="celebrate-hero-quote">On your birthday, don’t just cut a cake. Help fill a plate too.</blockquote>
        <div class="contact-hero-actions">
            <a class="btn btn-celebrate" href="#ways">Explore the three ways</a>
            <a class="btn btn-ghost" href="#celebrate-form">Plan a celebration</a>
            <a class="btn btn-ghost" href="tel:<?= e(SITE_PHONE_TEL) ?>">Call <?= e(SITE_PHONE_DISPLAY) ?></a>
            <a class="btn btn-ghost" href="<?= e(SITE_WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
        </div>
    </div>
</section>

<section class="section celebrate-story">
    <div class="container about-story">
        <div class="about-copy">
            <p class="eyebrow">Share the joy</p>
            <h2>A special day is even better when it is shared</h2>
            <p>Instead of celebrating only for yourself, you can make the day special for others too. Whether it is your birthday, a wedding anniversary, your child’s birthday, or another milestone, spend it with the children of Humara Shikshalya Foundation and bring happiness into their day.</p>
            <p>Come to our centre, sit with the children, share a meal, cut a cake, sing, play and leave with something money cannot buy — their smiles and blessings.</p>
            <p>Happiness becomes more beautiful when it is shared.</p>
        </div>
        <div class="about-photo">
            <img
                src="<?= url('assets/img/celebrate-kids.jpg') ?>"
                alt="<?= e(image_alt_for_page('gallery', 'Children celebrating together at Humara Shikshalya')) ?>"
                width="960"
                height="637"
                decoding="async"
            >
        </div>
    </div>
</section>

<section class="section celebrate-ways" id="ways" aria-labelledby="celebrate-ways-heading">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Choose your celebration</p>
            <h2 id="celebrate-ways-heading">Three ways to share your happiness</h2>
            <p>Be present with our children, celebrate from a distance, or spend a full day the HSF way — from sunrise to sunset.</p>
        </div>
        <div class="celebrate-ways-grid">
            <article class="celebrate-way-card">
                <span class="celebrate-way-num" aria-hidden="true">01</span>
                <h3>Celebrate with our children</h3>
                <p>Be there. Share the joy. Create memories at our centre with games, a meal and cake cutting.</p>
                <a class="btn btn-blue" href="#visit">Plan your visit</a>
            </article>
            <article class="celebrate-way-card">
                <span class="celebrate-way-num" aria-hidden="true">02</span>
                <h3>Celebrate from anywhere</h3>
                <p>You don’t have to be here to make a child’s day special. Join by video, send a message, or sponsor a celebration.</p>
                <a class="btn btn-blue" href="#from-anywhere">Celebrate from anywhere</a>
            </article>
            <article class="celebrate-way-card">
                <span class="celebrate-way-num" aria-hidden="true">03</span>
                <h3>The HSF Birthday Experience</h3>
                <p>A curated 7 AM to 7 PM day of peace, nature, adventure, joy and giving — a birthday like no other.</p>
                <a class="btn btn-celebrate" href="#hsf-experience">Book the HSF Birthday Experience</a>
            </article>
        </div>
    </div>
</section>

<section class="section celebrate-detail" id="visit" aria-labelledby="celebrate-visit-heading">
    <div class="container">
        <div class="celebrate-detail-head">
            <p class="eyebrow">01 — In person</p>
            <h2 id="celebrate-visit-heading">Celebrate with our children</h2>
            <p class="celebrate-kicker">Be there. Share the joy. Create memories.</p>
            <p>Come to Humara Shikshalya Foundation and celebrate your birthday, anniversary or special occasion with our children. Spend time together, enjoy games and activities, share a meal, cut a cake and create moments that you will remember long after the celebration is over.</p>
            <p class="celebrate-emphasis">Your presence can make an ordinary day extraordinary for a child.</p>
        </div>
        <ul class="celebrate-moment-list">
            <li>
                <strong>Share a meal</strong>
                <span>Sit together for lunch or snacks and turn an ordinary hour into a feast of belonging.</span>
            </li>
            <li>
                <strong>Cut a cake</strong>
                <span>Blow out candles with children who rarely get a party of their own.</span>
            </li>
            <li>
                <strong>Play and create</strong>
                <span>Games, songs, drawing or a small gift — whatever feels true to your occasion.</span>
            </li>
            <li>
                <strong>Leave with blessings</strong>
                <span>You give time and care. You receive smiles, love and memories that last.</span>
            </li>
        </ul>
        <div class="celebrate-detail-actions">
            <a class="btn btn-celebrate" href="#celebrate-form" data-celebrate-way="visit">Plan your visit</a>
        </div>
    </div>
</section>

<section class="section celebrate-anywhere" id="from-anywhere" aria-labelledby="celebrate-anywhere-heading">
    <div class="container">
        <div class="celebrate-detail-head">
            <p class="eyebrow">02 — Sponsored celebration</p>
            <h2 id="celebrate-anywhere-heading">Celebrate from anywhere</h2>
            <p class="celebrate-kicker">You don’t have to be here to make a child’s day special.</p>
            <p>If you are unable to visit Humara Shikshalya Foundation personally, you can still celebrate your special day with our children through our Sponsored Celebration Program. Choose to sponsor a birthday celebration and join the children through a live video call, or send us a birthday video message that we can share with the children during their celebration.</p>
            <p>You can be miles away and still share your happiness, laughter and good wishes with them.</p>
            <p class="celebrate-emphasis">Your celebration can travel across the distance.</p>
        </div>
        <div class="celebrate-remote-grid">
            <article>
                <h3>Live video celebration</h3>
                <p>Join the children through a video call, interact with them, wish them, cut the cake virtually and be part of their celebration from wherever you are.</p>
            </article>
            <article>
                <h3>Video message celebration</h3>
                <p>Send us a personal birthday message or video. Our team will arrange the celebration with the children and share your wishes with them.</p>
            </article>
            <article>
                <h3>Sponsored birthday celebration</h3>
                <p>Sponsor a special birthday celebration for the children and make your own special day a reason for them to smile.</p>
            </article>
        </div>
        <div class="celebrate-detail-actions">
            <a class="btn btn-celebrate" href="#celebrate-form" data-celebrate-way="anywhere">Celebrate from anywhere</a>
        </div>
    </div>
</section>

<section class="section celebrate-experience" id="hsf-experience" aria-labelledby="celebrate-experience-heading">
    <div class="container">
        <div class="celebrate-detail-head">
            <p class="eyebrow">03 — A birthday like no other</p>
            <h2 id="celebrate-experience-heading">The HSF Birthday Experience</h2>
            <p class="celebrate-kicker">From sunrise to sunset.</p>
            <p>What if your birthday could be more than just a celebration? What if it could become a day of peace, spirituality, nature, adventure, joy and giving?</p>
            <p>The HSF Birthday Experience is a specially curated 7 AM to 7 PM full-day celebration designed for those who want to experience their special day in a truly meaningful way. Spend your birthday connecting with yourself, nature, spirituality and our children — while creating memories that stay with you for years.</p>
        </div>
        <h3 class="celebrate-journey-title">Your HSF birthday journey</h3>
        <ol class="celebrate-journey">
            <li>
                <span class="celebrate-journey-time">7:00 AM</span>
                <strong>Begin with peace</strong>
                <span>Start your special day with a peaceful Yagya, creating a calm and positive beginning to your birthday.</span>
            </li>
            <li>
                <strong>Tree plantation drive</strong>
                <span>Give something back to nature by planting a tree and leaving behind a living symbol of your special day.</span>
            </li>
            <li>
                <strong>Gaushala visit</strong>
                <span>Spend a peaceful and meaningful time at a Gaushala and experience a different side of compassion and care.</span>
            </li>
            <li>
                <strong>Visit to two temples</strong>
                <span>Take a moment for prayer, gratitude and blessings with visits to two beautiful temples.</span>
            </li>
            <li>
                <strong>Adventure park visit</strong>
                <span>Add some excitement to your special day with an adventure-filled experience at the park.</span>
            </li>
            <li>
                <strong>Special movie experience</strong>
                <span>Relax and enjoy a specially planned movie experience with your loved ones.</span>
            </li>
            <li>
                <strong>Delicious lunch</strong>
                <span>Enjoy a wholesome and delicious lunch as part of your day-long celebration.</span>
            </li>
            <li>
                <strong>Games &amp; fun with NGO children</strong>
                <span>Spend joyful time with the children of Humara Shikshalya Foundation through games, laughter and shared moments.</span>
            </li>
            <li>
                <strong>The birthday celebration</strong>
                <span>End your special day on the sweetest note — with cake cutting and a celebration with our NGO children.</span>
            </li>
        </ol>
        <div class="celebrate-experience-close">
            <p class="celebrate-emphasis">From 7 AM to 7 PM, make every hour meaningful.</p>
            <p>This isn’t just a birthday itinerary. It is a journey — from prayer to nature, from adventure to togetherness, and finally to the smiles of children.</p>
            <p>Celebrate your birthday the HSF way. Celebrate with purpose. Experience more. Give more. Receive countless blessings in return.</p>
            <a class="btn btn-celebrate" href="#celebrate-form" data-celebrate-way="experience">Book the HSF Birthday Experience</a>
        </div>
    </div>
</section>

<section class="section contact-section" aria-labelledby="celebrate-form-heading">
    <div class="container contact-grid">
        <aside class="contact-aside">
            <p class="eyebrow">We will plan it with you</p>
            <h2 id="celebrate-form-heading">Tell us about your occasion</h2>
            <p class="contact-lead">Fill in this form and our team will reach you with a simple celebration plan — whether you visit in person, celebrate from anywhere, or book the full-day HSF Birthday Experience.</p>
            <div class="info-card">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14zm0-12H5V6h14z"/></svg>
                </span>
                <div>
                    <h3>Birthdays &amp; anniversaries</h3>
                    <p>Your day, your child’s birthday, a wedding anniversary, or any milestone you wish to share.</p>
                </div>
            </div>
            <div class="info-card">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 15h-2v-2h2zm0-4h-2V7h2z"/></svg>
                </span>
                <div>
                    <h3>We handle the details</h3>
                    <p>Once we receive your form, we will confirm the centre, timing and what would make the children happiest.</p>
                </div>
            </div>
            <a class="info-card" href="tel:<?= e(SITE_PHONE_TEL) ?>">
                <span class="info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M6.62 10.79a15.15 15.15 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.02-.24 11.36 11.36 0 0 0 3.56.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.36 11.36 0 0 0 .57 3.56 1 1 0 0 1-.25 1.02z"/></svg>
                </span>
                <div>
                    <h3>Prefer to talk first?</h3>
                    <p><?= e(SITE_PHONE_DISPLAY) ?></p>
                </div>
            </a>
        </aside>
        <div class="contact-form-wrap" id="celebrate-form">
            <?php if ($errors): ?>
                <div class="alert error"><?= e(implode(' ', $errors)) ?></div>
            <?php endif; ?>
            <form method="post" class="contact-form celebrate-form">
                <div class="contact-form-intro">
                    <p class="eyebrow">Celebration form</p>
                    <h2>Plan your special day</h2>
                    <p>Share a few details. We will reach you with a celebration plan.</p>
                    <p class="form-fields-note"><?= required_mark() ?> Required fields</p>
                </div>
                <label class="hp-field">Website
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </label>
                <p class="celebrate-form-group">Your details</p>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Full name <?= required_mark() ?></span>
                        <input type="text" name="name" required maxlength="120" autocomplete="name" placeholder="Your full name" value="<?= e($form['name']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">Mobile number <?= required_mark() ?></span>
                        <input type="tel" name="phone" required maxlength="15" autocomplete="tel" inputmode="tel" placeholder="+91 98XXX XXXXX" value="<?= e($form['phone']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label>
                        <span class="field-caption">Email address <?= required_mark() ?></span>
                        <input type="email" name="email" required maxlength="150" autocomplete="email" placeholder="you@example.com" value="<?= e($form['email']) ?>">
                    </label>
                    <label>
                        <span class="field-caption">City / Location <?= required_mark() ?></span>
                        <input type="text" name="city" required maxlength="180" autocomplete="address-level2" placeholder="Delhi, Noida…" value="<?= e($form['city']) ?>">
                    </label>
                </div>
                <p class="celebrate-form-group">How you would like to celebrate</p>
                <fieldset class="occasion-fieldset">
                    <legend>Choose one way <?= required_mark() ?></legend>
                    <div class="occasion-choices occasion-choices-ways">
                        <?php foreach ($ways as $wayKey => $wayLabel): ?>
                            <label class="occasion-choice">
                                <input type="radio" name="celebration_way" value="<?= e($wayKey) ?>" <?= $form['celebration_way'] === $wayKey ? 'checked' : '' ?> required>
                                <span><?= e($wayLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset class="occasion-fieldset celebrate-remote-fields" id="celebrate-remote-fields" <?= $form['celebration_way'] === 'anywhere' ? '' : 'hidden' ?>>
                    <legend>If celebrating from anywhere <?= required_mark() ?> <span class="field-optional">(when “Celebrate from anywhere” is chosen)</span></legend>
                    <div class="occasion-choices">
                        <?php foreach ($remoteChoices as $option): ?>
                            <label class="occasion-choice">
                                <input type="checkbox" name="remote_option[]" value="<?= e($option) ?>" <?= in_array($option, $form['remote_options'], true) ? 'checked' : '' ?>>
                                <span><?= e($option) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <p class="celebrate-form-group">Your special occasion</p>
                <fieldset class="occasion-fieldset">
                    <legend>What would you like to celebrate? <?= required_mark() ?> <span class="field-optional">(select at least one)</span></legend>
                    <div class="celebrate-occasion-dropdown" data-occasion-dropdown>
                        <button type="button" class="celebrate-occasion-trigger" aria-expanded="false" aria-haspopup="listbox">
                            <?php
                            $occasionSummary = [];
                            foreach ($form['occasions'] as $pickedOccasion) {
                                $pickedRaw = $form['occasion_dates'][$pickedOccasion] ?? '';
                                $pickedDate = DateTime::createFromFormat('Y-m-d', $pickedRaw);
                                $occasionSummary[] = ($pickedDate && $pickedDate->format('Y-m-d') === $pickedRaw)
                                    ? $pickedOccasion . ' (' . $pickedDate->format('d M Y') . ')'
                                    : $pickedOccasion;
                            }
                            ?>
                            <span data-occasion-label><?= $occasionSummary ? e(implode(', ', $occasionSummary)) : 'Choose occasions' ?></span>
                        </button>
                        <div class="celebrate-occasion-menu" hidden>
                            <?php foreach ($occasions as $index => $option): ?>
                                <?php
                                $pickedRaw = $form['occasion_dates'][$option] ?? '';
                                $pickedDate = DateTime::createFromFormat('Y-m-d', $pickedRaw);
                                $pickedLabel = ($pickedDate && $pickedDate->format('Y-m-d') === $pickedRaw) ? $pickedDate->format('d M Y') : '';
                                ?>
                                <div class="occasion-choice occasion-choice-dated">
                                    <label>
                                        <input type="checkbox" name="occasion[]" value="<?= e($option) ?>" <?= in_array($option, $form['occasions'], true) ? 'checked' : '' ?>>
                                        <span><?= e($option) ?></span>
                                    </label>
                                    <div class="occasion-date-pick">
                                        <span class="occasion-date-value" data-occasion-date-label><?= e($pickedLabel) ?></span>
                                        <label class="occasion-date-btn">
                                            <input type="date" name="occasion_date[<?= (int) $index ?>]" min="<?= e($today) ?>" max="<?= e($maxDate) ?>" value="<?= e($pickedRaw) ?>" aria-label="Date for <?= e($option) ?>" data-occasion-date>
                                            <span class="occasion-date-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </fieldset>
                <label>
                    <span class="field-caption">Preferred time <?= required_mark() ?></span>
                    <select name="preferred_time" required>
                        <option value="" disabled <?= $form['preferred_time'] === '' ? 'selected' : '' ?>>Choose a time</option>
                        <?php foreach ($timeSlots as $slot): ?>
                            <option value="<?= e($slot) ?>" <?= $form['preferred_time'] === $slot ? 'selected' : '' ?>><?= e($slot) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Any special requirements / message <span class="field-optional">(optional)</span>
                    <textarea name="message" rows="4" maxlength="4000" placeholder="Cake, meal, games, number of guests, or anything we should know…"><?= e($form['message']) ?></textarea>
                </label>
                <button class="btn btn-celebrate" type="submit">Send celebration request</button>
            </form>
        </div>
    </div>
</section>

<?php if ($sent): ?>
<div class="celebrate-success" data-celebrate-success role="dialog" aria-modal="true" aria-labelledby="celebrate-success-title">
    <div class="celebrate-success-card">
        <div class="celebrate-success-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12.5 10.8 15.2 16.2 9"/></svg>
        </div>
        <p class="celebrate-success-kicker">Request received</p>
        <h2 id="celebrate-success-title">Thank you</h2>
        <p>We have received your celebration request. Our team will get in touch with a plan soon.</p>
        <button type="button" class="celebrate-success-btn" data-celebrate-success-close>Okay</button>
    </div>
</div>
<?php endif; ?>

<script>
(() => {
    const success = document.querySelector('[data-celebrate-success]');
    if (success) {
        const closeSuccess = () => {
            success.remove();
            document.body.classList.remove('celebrate-success-open');
            const url = new URL(window.location.href);
            url.searchParams.delete('sent');
            const next = url.pathname + url.search + url.hash;
            history.replaceState({}, '', next);
        };
        document.body.classList.add('celebrate-success-open');
        success.addEventListener('click', (event) => {
            if (event.target === success) closeSuccess();
        });
        success.querySelectorAll('[data-celebrate-success-close]').forEach((button) => {
            button.addEventListener('click', closeSuccess);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.querySelector('[data-celebrate-success]')) closeSuccess();
        });
        const closeButton = success.querySelector('[data-celebrate-success-close]');
        if (closeButton) closeButton.focus();
    }

    const fullDay = 'Full day — HSF Birthday Experience (7:00 AM – 7:00 PM)';
    const wayInputs = document.querySelectorAll('input[name="celebration_way"]');
    const remoteFields = document.getElementById('celebrate-remote-fields');
    const timeSelect = document.querySelector('select[name="preferred_time"]');

    const syncWay = (way) => {
        if (remoteFields) {
            const showRemote = way === 'anywhere';
            remoteFields.hidden = !showRemote;
            remoteFields.querySelectorAll('input[type="checkbox"]').forEach((box) => {
                box.disabled = !showRemote;
                if (!showRemote) box.checked = false;
            });
        }
        if (way === 'experience' && timeSelect) {
            const option = Array.from(timeSelect.options).find((item) => item.value === fullDay);
            if (option) timeSelect.value = fullDay;
        }
    };

    wayInputs.forEach((input) => {
        input.addEventListener('change', () => {
            if (input.checked) syncWay(input.value);
        });
    });

    const checked = document.querySelector('input[name="celebration_way"]:checked');
    if (checked) {
        syncWay(checked.value);
    } else if (remoteFields) {
        syncWay('');
    }

    document.querySelectorAll('[data-celebrate-way]').forEach((link) => {
        link.addEventListener('click', () => {
            const way = link.getAttribute('data-celebrate-way');
            const input = document.querySelector('input[name="celebration_way"][value="' + way + '"]');
            if (input) {
                input.checked = true;
                syncWay(way);
            }
        });
    });

    document.querySelectorAll('[data-occasion-dropdown]').forEach((wrap) => {
        const trigger = wrap.querySelector('.celebrate-occasion-trigger');
        const menu = wrap.querySelector('.celebrate-occasion-menu');
        const label = wrap.querySelector('[data-occasion-label]');
        const boxes = wrap.querySelectorAll('input[name="occasion[]"]');
        if (!trigger || !menu || !label) return;

        const formatIso = (iso) => {
            const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
            if (!match) return '';
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            return String(Number(match[3])) + ' ' + months[Number(match[2]) - 1] + ' ' + match[1];
        };

        const rowOf = (box) => box.closest('.occasion-choice-dated');

        const paintDate = (row) => {
            if (!row) return;
            const dateInput = row.querySelector('[data-occasion-date]');
            const valueEl = row.querySelector('[data-occasion-date-label]');
            if (!dateInput || !valueEl) return;
            valueEl.textContent = formatIso(dateInput.value);
        };

        const selectedText = () => {
            const picked = Array.from(boxes).filter((box) => box.checked).map((box) => {
                const row = rowOf(box);
                const dateInput = row ? row.querySelector('[data-occasion-date]') : null;
                const pretty = dateInput ? formatIso(dateInput.value) : '';
                return pretty ? box.value + ' (' + pretty + ')' : box.value;
            });
            return picked.length ? picked.join(', ') : 'Choose occasions';
        };

        const openPicker = (dateInput) => {
            if (!dateInput) return;
            if (typeof dateInput.showPicker === 'function') {
                try {
                    dateInput.showPicker();
                    return;
                } catch (err) {
                    dateInput.focus();
                    return;
                }
            }
            dateInput.focus();
        };

        const setOpen = (open) => {
            menu.hidden = !open;
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        trigger.addEventListener('click', () => setOpen(menu.hidden));
        boxes.forEach((box) => {
            const row = rowOf(box);
            const dateInput = row ? row.querySelector('[data-occasion-date]') : null;
            let openedFromDate = false;
            if (dateInput) {
                dateInput.addEventListener('pointerdown', () => {
                    openedFromDate = true;
                });
                dateInput.addEventListener('click', (event) => {
                    event.stopPropagation();
                    if (!box.checked) box.checked = true;
                    paintDate(row);
                    label.textContent = selectedText();
                    openedFromDate = false;
                });
                dateInput.addEventListener('change', () => {
                    if (dateInput.value) box.checked = true;
                    paintDate(row);
                    label.textContent = selectedText();
                });
            }
            box.addEventListener('change', () => {
                if (!box.checked && dateInput) {
                    dateInput.value = '';
                    paintDate(row);
                } else if (box.checked && dateInput && !openedFromDate) {
                    openPicker(dateInput);
                }
                openedFromDate = false;
                label.textContent = selectedText();
            });
            paintDate(row);
        });
        label.textContent = selectedText();
        document.addEventListener('click', (event) => {
            if (!wrap.contains(event.target)) setOpen(false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setOpen(false);
        });
    });
})();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
