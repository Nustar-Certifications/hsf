<?php
require_once dirname(__DIR__) . '/includes/config.php';

ensure_admin_recovery_schema();
if (admin_session_valid()) {
    admin_redirect('admin/index.php');
}
header('Cache-Control: no-store');

$expired = static function (): void {
    unset($_SESSION['admin_reset']);
    flash('recovery_err', 'Your reset session has expired. Please request a new OTP.');
    admin_redirect('admin/forgot-password.php');
};

$reset = admin_pending_reset();
if (!$reset) {
    $expired();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = admin_post('password');
    $confirm = admin_post('password_confirm');

    if (!admin_csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (strlen($password) < ADMIN_PASSWORD_MIN_LENGTH) {
        $error = 'Password must be at least ' . ADMIN_PASSWORD_MIN_LENGTH . ' characters long.';
    } elseif (strlen($password) > 72) {
        $error = 'Password is too long. Please use 72 characters or fewer.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } elseif (!admin_complete_reset($reset, $password)) {
        $expired();
    } else {
        unset($_SESSION['admin_reset'], $_SESSION['admin_csrf']);
        session_regenerate_id(true);
        flash('login_ok', 'Your password has been updated. Please sign in with your new password.');
        admin_redirect('admin/login.php');
    }
}

$pageTitle = 'Set new password';
$pageIntro = 'Choose a new password for username ' . $reset['username'] . '. Use at least ' . ADMIN_PASSWORD_MIN_LENGTH . ' characters.';

require __DIR__ . '/partials/recovery-header.php';
?>
        <form class="recovery-form" method="post">
            <?= admin_csrf_field() ?>
            <input type="hidden" name="username" value="<?= e($reset['username']) ?>" autocomplete="username">
            <label class="login-field">
                <span class="login-field-label">New password <?= required_mark() ?></span>
                <div class="login-input-wrap">
                    <input type="password" name="password" placeholder="New password" required autofocus
                           minlength="<?= ADMIN_PASSWORD_MIN_LENGTH ?>" maxlength="72" autocomplete="new-password">
                </div>
            </label>
            <label class="login-field">
                <span class="login-field-label">Confirm new password <?= required_mark() ?></span>
                <div class="login-input-wrap">
                    <input type="password" name="password_confirm" placeholder="Re-enter new password" required
                           minlength="<?= ADMIN_PASSWORD_MIN_LENGTH ?>" maxlength="72" autocomplete="new-password">
                </div>
            </label>
            <label class="recovery-show">
                <input type="checkbox" id="recovery-show-pw"> Show passwords
            </label>
            <button type="submit" class="login-submit">Update password</button>
        </form>
        <script>
            document.getElementById('recovery-show-pw').addEventListener('change', function () {
                var type = this.checked ? 'text' : 'password';
                this.form.querySelectorAll('input[autocomplete="new-password"]').forEach(function (input) {
                    input.type = type;
                });
            });
        </script>
<?php require __DIR__ . '/partials/recovery-footer.php'; ?>
