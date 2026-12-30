<?php
require_once __DIR__ . '/auth.php';
header('Cache-Control: no-store');

$settings = mail_settings();
$configured = mail_smtp_configured($settings);
$form = ['host' => $settings['host'] ?: 'smtp.gmail.com', 'port' => $settings['port'], 'user' => $settings['user'] ?: SITE_EMAIL];
$error = '';

$confirmAdmin = static function (): bool {
    $stmt = db()->prepare('SELECT password FROM admins WHERE id = ?');
    $stmt->execute([(int) $_SESSION['admin_id']]);
    return password_verify(admin_post('admin_password'), (string) $stmt->fetchColumn());
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = admin_post('action');

    if (!admin_csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($action === 'test') {
        $to = trim(admin_post('test_to'));
        if (!$configured) {
            $error = 'Save your email settings before sending a test email.';
        } elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address for the test.';
        } elseif (send_site_mail($to, '[' . SITE_NAME . '] Test email', admin_recovery_mail_html('Test email', '<p style="margin:0">Email sending from your website is working.</p>'))) {
            flash('ok', 'Test email sent to ' . $to . '. Check the inbox and spam folder.');
            admin_redirect('admin/email-settings.php');
        } else {
            $error = mail_last_error();
        }
    } elseif ($action === 'clear') {
        if (!$confirmAdmin()) {
            $error = 'Your admin password is incorrect.';
        } elseif (mail_clear_settings()) {
            flash('ok', 'Saved email settings removed.');
            admin_redirect('admin/email-settings.php');
        } else {
            $error = 'Could not remove the settings file includes/mail-settings.local.php.';
        }
    } elseif ($action === 'save') {
        $form = [
            'host' => strtolower(trim(admin_post('host'))) ?: 'smtp.gmail.com',
            'port' => (int) admin_post('port'),
            'user' => trim(admin_post('user')),
        ];
        $pass = admin_post('pass');
        // Reuse the stored password only for the same server and account.
        if ($pass === '' && $configured && $form['host'] === $settings['host'] && strcasecmp($form['user'], $settings['user']) === 0) {
            $pass = $settings['pass'];
        }
        $new = mail_normalize_settings($form + ['pass' => $pass]);

        if (!filter_var($new['user'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid sender email address.';
        } elseif (!filter_var($new['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || !str_contains($new['host'], '.') || filter_var($new['host'], FILTER_VALIDATE_IP)) {
            $error = 'Enter a valid SMTP server, such as smtp.gmail.com.';
        } elseif (!in_array($new['port'], [465, 587], true)) {
            $error = 'Choose port 587 or 465.';
        } elseif ($new['pass'] === '') {
            $error = 'Enter the App Password.';
        } elseif (mail_is_gmail($new['host']) && !preg_match('/^[A-Za-z]{16}$/', $new['pass'])) {
            $error = 'A Google App Password has 16 letters. Your normal Gmail password will not work here.';
        } elseif (!$confirmAdmin()) {
            $error = 'Your admin password is incorrect.';
        } elseif (!smtp_check_login($new)) {
            $error = mail_last_error();
        } elseif (!mail_save_settings($new)) {
            $error = 'The login worked, but the settings could not be saved. Make the includes folder writable.';
        } else {
            flash('ok', 'Email settings saved. Emails will be sent from ' . $new['user'] . '.');
            admin_redirect('admin/email-settings.php');
        }
    }
}

$adminTitle = 'Email settings';
$adminPage = 'email-settings';
require_once __DIR__ . '/header.php';
?>

<h1>Email settings</h1>
<p class="lead">This account sends donation receipts, password reset OTPs and website form notifications.</p>

<?php if ($error !== ''): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($configured): ?>
    <div class="flash success">SMTP is set up. Emails are sent from <strong><?= e($settings['user']) ?></strong>.</div>
<?php else: ?>
    <div class="flash info">SMTP is not set up yet. Follow the steps below and save your App Password.</div>
<?php endif; ?>

<form class="admin-form email-settings-form" method="post">
    <?= admin_csrf_field() ?>
    <input type="hidden" name="action" value="save">

    <ol class="email-settings-steps">
        <li>Sign in to the sender Gmail account and turn on <a href="https://myaccount.google.com/signinoptions/twosv" target="_blank" rel="noopener noreferrer">2-Step Verification</a>.</li>
        <li>Open <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">Google App Passwords</a>, enter a name such as “Website” and click Create.</li>
        <li>Copy the 16-letter password and paste it below.</li>
    </ol>

    <label><span>Sender email <?= required_mark() ?></span>
        <input type="email" name="user" value="<?= e($form['user']) ?>" required autocomplete="off">
    </label>
    <label><span>App Password <?php if (!$configured): ?><?= required_mark() ?><?php endif; ?></span>
        <input type="password" name="pass" <?= $configured ? 'placeholder="Saved. Leave blank to keep it."' : 'required placeholder="16-letter App Password"' ?> autocomplete="new-password">
    </label>

    <details <?= mail_is_gmail($form['host']) ? '' : 'open' ?>>
        <summary>Advanced server settings</summary>
        <div class="form-row">
            <label>SMTP server
                <input type="text" name="host" value="<?= e($form['host']) ?>" autocapitalize="none" spellcheck="false">
            </label>
            <label>Port
                <select name="port">
                    <option value="587" <?= (int) $form['port'] !== 465 ? 'selected' : '' ?>>587 (TLS)</option>
                    <option value="465" <?= (int) $form['port'] === 465 ? 'selected' : '' ?>>465 (SSL)</option>
                </select>
            </label>
        </div>
    </details>

    <label><span>Your admin login password <?= required_mark() ?></span>
        <input type="password" name="admin_password" required autocomplete="current-password">
        <span class="field-caption">Needed to confirm changes to email settings.</span>
    </label>
    <div><button class="btn" type="submit">Verify and save</button></div>
</form>

<?php if ($configured): ?>
    <form class="admin-form email-settings-form" method="post">
        <?= admin_csrf_field() ?>
        <input type="hidden" name="action" value="test">
        <label>Send a test email to
            <input type="email" name="test_to" value="<?= e(SITE_EMAIL) ?>" required>
        </label>
        <div><button class="btn btn-muted" type="submit">Send test email</button></div>
    </form>
<?php endif; ?>

<?php if ($settings['source'] === 'dashboard'): ?>
    <details class="receipt-manual">
        <summary>Remove saved email settings</summary>
        <form class="admin-form email-settings-form" method="post">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="action" value="clear">
            <label>Your admin login password
                <input type="password" name="admin_password" required autocomplete="current-password">
            </label>
            <div><button class="btn" type="submit">Remove settings</button></div>
        </form>
    </details>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
