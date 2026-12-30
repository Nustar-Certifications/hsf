<?php
require_once dirname(__DIR__) . '/includes/config.php';

ensure_admin_recovery_schema();
if (admin_session_valid()) {
    admin_redirect('admin/index.php');
}
header('Cache-Control: no-store');

$error = flash('recovery_err') ?? '';
$notice = flash('recovery_ok') ?? '';
$identifier = '';
$state = $_SESSION['admin_recovery'] ?? null;
$admin = null;

if (is_array($state)) {
    $stmt = db()->prepare("SELECT id, username, email FROM admins WHERE id = ? AND email IS NOT NULL AND email <> ''");
    $stmt->execute([(int) $state['admin_id']]);
    $admin = $stmt->fetch() ?: null;
}
if (!$admin) {
    unset($_SESSION['admin_recovery']);
    $state = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = admin_post('action');
    $notice = '';

    if (!admin_csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($action === 'restart') {
        unset($_SESSION['admin_recovery']);
        admin_redirect('admin/forgot-password.php');
    } elseif ($action === 'send' || ($action === 'resend' && $admin)) {
        $target = $admin;
        if ($action === 'send') {
            $identifier = trim(admin_post('identifier'));
            $target = admin_find_for_recovery($identifier);
        }
        if (!$target) {
            $error = $identifier === ''
                ? 'Please enter your registered email or username.'
                : 'No admin account was found for that email or username.';
        } else {
            [$resetId, $error] = admin_issue_otp($target, (int) ($state['reset_id'] ?? 0));
            if ($resetId) {
                unset($_SESSION['admin_reset']);
                $_SESSION['admin_recovery'] = ['reset_id' => $resetId, 'admin_id' => (int) $target['id']];
                flash('recovery_ok', 'OTP sent to ' . admin_mask_email($target['email']) . '. Check your spam folder if you do not see it.');
                admin_redirect('admin/forgot-password.php');
            }
        }
    } elseif ($action === 'verify' && $admin) {
        $error = admin_verify_otp((int) $state['reset_id'], (int) $admin['id'], admin_post('otp'));
        if ($error === '') {
            session_regenerate_id(true);
            unset($_SESSION['admin_recovery']);
            $_SESSION['admin_reset'] = $state;
            admin_redirect('admin/reset-password.php');
        }
    }
}

if ($admin) {
    $pageTitle = 'Enter OTP';
    $pageIntro = 'Enter the 6-digit OTP sent to ' . admin_mask_email($admin['email']) . '. It is valid for ' . ADMIN_OTP_TTL_MINUTES . ' minutes. The email also includes your username.';
} else {
    $pageTitle = 'Forgot password';
    $pageIntro = 'Enter your registered email or username. We will send an OTP and your username to your registered email.';
}

require __DIR__ . '/partials/recovery-header.php';
?>
        <?php if ($admin): ?>
            <form class="recovery-form" method="post">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="action" value="verify">
                <label class="login-field">
                    <span class="login-field-label">OTP <?= required_mark() ?></span>
                    <div class="login-input-wrap">
                        <input class="recovery-otp" type="text" name="otp" placeholder="6-digit OTP" required autofocus
                               inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code">
                    </div>
                </label>
                <button type="submit" class="login-submit">Verify OTP</button>
            </form>
            <form class="recovery-links" method="post">
                <?= admin_csrf_field() ?>
                <button type="submit" name="action" value="resend" class="recovery-link">Resend OTP</button>
                <button type="submit" name="action" value="restart" class="recovery-link">Start over</button>
            </form>
        <?php else: ?>
            <form class="recovery-form" method="post">
                <?= admin_csrf_field() ?>
                <input type="hidden" name="action" value="send">
                <label class="login-field">
                    <span class="login-field-label">Registered email or username <?= required_mark() ?></span>
                    <div class="login-input-wrap">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="2" y="4" width="20" height="16" rx="2"/>
                            <path d="m22 7-10 6L2 7"/>
                        </svg>
                        <input type="text" name="identifier" value="<?= e($identifier) ?>" placeholder="Email or username"
                               required autofocus maxlength="150" autocomplete="username" autocapitalize="none" spellcheck="false">
                    </div>
                </label>
                <button type="submit" class="login-submit">Send OTP</button>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/partials/recovery-footer.php'; ?>
