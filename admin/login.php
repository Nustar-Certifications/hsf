<?php
require_once dirname(__DIR__) . '/includes/config.php';

ensure_admin_recovery_schema();

if (admin_session_valid()) {
    header('Location: ' . url('admin/index.php'));
    exit;
}

$error = '';
$success = flash('login_ok');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(admin_post('username'));
    $password = admin_post('password');
    if (!admin_csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['admin_recovery'], $_SESSION['admin_reset']);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['admin_session_version'] = (int) $admin['session_version'];
            header('Location: ' . url('admin/index.php'));
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Login | Humara Shikshalya</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="googlebot" content="noindex, nofollow">
    <link rel="icon" href="<?= url('assets/img/favicon.png') ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body class="login-body">
    <div class="login-bg" aria-hidden="true"></div>
    <div class="login-arc login-arc--1" aria-hidden="true"></div>
    <div class="login-arc login-arc--2" aria-hidden="true"></div>

    <form class="login-card" method="post" autocomplete="on">
        <?= admin_csrf_field() ?>
        <header class="login-card-header">
            <div class="login-card-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
            </div>
            <p class="login-site-name">Humara Shikshalya</p>
            <h1>Sign in to dashboard</h1>
        </header>
        <p class="login-sub">Welcome back. Sign in to publish stories and manage your blog.</p>
        <p class="form-fields-note"><?= required_mark() ?> Required fields</p>

        <?php if ($success): ?><div class="flash success" role="status"><?= e($success) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>

        <label class="login-field">
            <span class="login-field-label">Username <?= required_mark() ?></span>
            <div class="login-input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <input type="text" name="username" placeholder="Username" required autocomplete="username">
            </div>
        </label>

        <label class="login-field">
            <span class="login-field-label">Password <?= required_mark() ?></span>
            <div class="login-input-wrap">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <input type="password" name="password" id="login-password" placeholder="Password" required autocomplete="current-password">
                <button type="button" class="login-toggle-pw" id="login-toggle-pw" aria-label="Show password" aria-pressed="false">
                    <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" hidden>
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                        <line x1="1" y1="1" x2="23" y2="23"/>
                    </svg>
                </button>
            </div>
        </label>

        <a class="login-forgot" href="<?= url('admin/forgot-password.php') ?>">Forgot username or password?</a>

        <button type="submit" class="login-submit">Get Started</button>
        <a class="login-back" href="<?= url('index.php') ?>">← Back to website</a>
    </form>

    <style>
        .visually-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        #login-toggle-pw .icon-eye-off[hidden] { display: none; }
        #login-toggle-pw[aria-pressed="true"] .icon-eye { display: none; }
        #login-toggle-pw[aria-pressed="true"] .icon-eye-off { display: block; }
        #login-toggle-pw[aria-pressed="true"] .icon-eye-off[hidden] { display: block; }
    </style>
    <script>
        (function () {
            var input = document.getElementById('login-password');
            var btn = document.getElementById('login-toggle-pw');
            if (!input || !btn) return;
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        })();
    </script>
</body>
</html>