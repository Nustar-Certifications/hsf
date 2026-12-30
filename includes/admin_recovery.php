<?php

const ADMIN_OTP_TTL_MINUTES = 10;
const ADMIN_OTP_MAX_ATTEMPTS = 5;
const ADMIN_OTP_RESEND_SECONDS = 60;
const ADMIN_OTP_HOURLY_LIMIT = 5;
const ADMIN_OTP_DAILY_LIMIT = 15;
const ADMIN_RESET_TTL_MINUTES = 10;
const ADMIN_PASSWORD_MIN_LENGTH = 8;

function ensure_admin_recovery_schema(): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $existing = db()->query('SHOW COLUMNS FROM admins')->fetchAll(PDO::FETCH_COLUMN);
    $columns = [
        'email' => 'VARCHAR(150) NULL DEFAULT NULL UNIQUE AFTER username',
        'session_version' => 'INT NOT NULL DEFAULT 0 AFTER password',
    ];
    foreach ($columns as $column => $definition) {
        if (!in_array($column, $existing, true)) {
            try {
                db()->exec("ALTER TABLE admins ADD COLUMN `$column` $definition");
            } catch (PDOException $ex) {
                // Another request may have added the column at the same time.
                if (($ex->errorInfo[1] ?? 0) != 1060) {
                    throw $ex;
                }
            }
        }
    }

    // Give the primary admin the default recovery email when none is set.
    $hasEmail = db()->query("SELECT COUNT(*) FROM admins WHERE email IS NOT NULL AND email <> ''")->fetchColumn();
    if (!(int) $hasEmail && filter_var(ADMIN_RECOVERY_EMAIL, FILTER_VALIDATE_EMAIL)) {
        $stmt = db()->prepare('UPDATE admins SET email = ? ORDER BY id ASC LIMIT 1');
        $stmt->execute([ADMIN_RECOVERY_EMAIL]);
    }

    // No foreign key: sql/install.sql drops and recreates the admins table.
    db()->exec("CREATE TABLE IF NOT EXISTS admin_password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL,
        otp_hash VARCHAR(255) NOT NULL,
        attempts INT NOT NULL DEFAULT 0,
        delivered TINYINT(1) NOT NULL DEFAULT 0,
        expires_at DATETIME NOT NULL,
        verified_at DATETIME NULL DEFAULT NULL,
        used_at DATETIME NULL DEFAULT NULL,
        created_at DATETIME NOT NULL,
        KEY idx_admin_created (admin_id, created_at)
    ) ENGINE=InnoDB");

    $ready = true;
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['admin_csrf'];
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(admin_csrf_token()) . '">';
}

function admin_csrf_valid(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && !empty($_SESSION['admin_csrf']) && hash_equals($_SESSION['admin_csrf'], $token);
}

function admin_post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function admin_redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** True while the session matches the admin's current session version. */
function admin_session_valid(): bool
{
    if (empty($_SESSION['admin_id'])) {
        return false;
    }
    ensure_admin_recovery_schema();
    $stmt = db()->prepare('SELECT session_version FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['admin_id']]);
    $version = $stmt->fetchColumn();
    if ($version === false || (int) $version !== (int) ($_SESSION['admin_session_version'] ?? 0)) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_session_version']);
        return false;
    }
    return true;
}

function admin_find_for_recovery(string $identifier): ?array
{
    $identifier = trim($identifier);
    if ($identifier === '') {
        return null;
    }
    $stmt = db()->prepare("SELECT id, username, email FROM admins
        WHERE (email = ? OR username = ?) AND email IS NOT NULL AND email <> ''
        ORDER BY (email = ?) DESC LIMIT 1");
    $stmt->execute([$identifier, $identifier, $identifier]);
    $admin = $stmt->fetch();
    return $admin ?: null;
}

function admin_mask_email(string $email): string
{
    [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
    return substr($local, 0, 2) . str_repeat('*', max(3, min(6, strlen($local) - 2))) . '@' . $domain;
}

function admin_recovery_mail_html(string $heading, string $body): string
{
    return '<div style="font-family:Outfit,Arial,sans-serif;background:#f3f7fb;padding:24px">'
        . '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #dce4ec">'
        . '<div style="background:#0e4a7a;color:#fff;padding:20px 24px"><strong>' . e(SITE_NAME) . '</strong><br><span style="opacity:.85">' . e($heading) . '</span></div>'
        . '<div style="padding:24px;color:#222121">' . $body . '</div></div></div>';
}

function admin_send_recovery_mail(string $to, string $subject, string $html): bool
{
    return send_site_mail($to, '[' . SITE_NAME . '] ' . $subject, $html);
}

/**
 * Create and email a one-time code.
 * Returns [resetId, ''] on success or [null, errorMessage] on failure.
 */
function admin_issue_otp(array $admin, int $previousResetId = 0): array
{
    $pdo = db();
    $adminId = (int) $admin['id'];
    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($otp, PASSWORD_DEFAULT);

    $pdo->exec('DELETE FROM admin_password_resets WHERE created_at < NOW() - INTERVAL 2 DAY');

    $pdo->beginTransaction();
    try {
        // Lock the admin row so parallel requests cannot skip the limits.
        $pdo->prepare('SELECT id FROM admins WHERE id = ? FOR UPDATE')->execute([$adminId]);

        $stmt = $pdo->prepare('SELECT
                TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) AS since_last,
                COALESCE(SUM(delivered = 1 AND created_at > NOW() - INTERVAL 1 HOUR), 0) AS last_hour,
                COALESCE(SUM(delivered = 1 AND created_at > NOW() - INTERVAL 1 DAY), 0) AS last_day,
                COALESCE(SUM(delivered = 0 AND created_at > NOW() - INTERVAL 10 MINUTE), 0) AS recent_failed
            FROM admin_password_resets WHERE admin_id = ?');
        $stmt->execute([$adminId]);
        $stats = $stmt->fetch();

        $error = '';
        if ((int) $stats['last_hour'] >= ADMIN_OTP_HOURLY_LIMIT || (int) $stats['last_day'] >= ADMIN_OTP_DAILY_LIMIT) {
            $error = 'Too many OTP requests. Please try again later.';
        } elseif ((int) $stats['recent_failed'] >= 5) {
            $error = 'Too many attempts to send an OTP. Please try again in a few minutes.';
        } elseif ($stats['since_last'] !== null && (int) $stats['since_last'] < ADMIN_OTP_RESEND_SECONDS) {
            $wait = ADMIN_OTP_RESEND_SECONDS - (int) $stats['since_last'];
            $error = 'Please wait ' . $wait . ' seconds before requesting another OTP.';
        }
        if ($error !== '') {
            $pdo->rollBack();
            return [null, $error];
        }

        $pdo->prepare('INSERT INTO admin_password_resets (admin_id, otp_hash, expires_at, created_at)
            VALUES (?, ?, NOW() + INTERVAL ' . ADMIN_OTP_TTL_MINUTES . ' MINUTE, NOW())')->execute([$adminId, $hash]);
        $resetId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    $body = '<p style="margin:0 0 12px">We received a request to reset the password for your admin dashboard.</p>'
        . '<p style="margin:0 0 12px"><strong style="color:#4e5560">Username:</strong> ' . e($admin['username']) . '</p>'
        . '<p style="margin:0 0 8px;color:#4e5560">Your one-time password (OTP):</p>'
        . '<p style="margin:0 0 16px;padding:14px;background:#f3f7fb;border-radius:12px;text-align:center;font-size:30px;font-weight:700;letter-spacing:8px;color:#0e4a7a">' . $otp . '</p>'
        . '<p style="margin:0 0 12px">This OTP is valid for ' . ADMIN_OTP_TTL_MINUTES . ' minutes and can be used once. Do not share it with anyone.</p>'
        . '<p style="margin:0;color:#4e5560;font-size:13px">If you did not request this, you can ignore this email. Your password will stay the same.</p>';

    if (!admin_send_recovery_mail($admin['email'], 'Admin password reset OTP', admin_recovery_mail_html('Password reset', $body))) {
        $pdo->prepare('UPDATE admin_password_resets SET used_at = NOW() WHERE id = ?')->execute([$resetId]);
        error_log('Admin password reset OTP could not be emailed. Check SMTP settings.');
        return [null, 'We could not send the OTP email right now. Please try again later.'];
    }

    $pdo->prepare('UPDATE admin_password_resets SET delivered = 1 WHERE id = ?')->execute([$resetId]);
    if ($previousResetId > 0) {
        $pdo->prepare('UPDATE admin_password_resets SET used_at = NOW() WHERE id = ? AND admin_id = ? AND used_at IS NULL')
            ->execute([$previousResetId, $adminId]);
    }
    return [$resetId, ''];
}

/** Returns '' when the OTP is correct, otherwise an error message. */
function admin_verify_otp(int $resetId, int $adminId, string $otp): string
{
    $otp = preg_replace('/\s+/', '', $otp) ?? '';
    if (!preg_match('/^\d{6}$/', $otp)) {
        return 'Please enter the 6-digit OTP.';
    }

    // Count the attempt before checking, so parallel guesses share the same limit.
    $stmt = db()->prepare('UPDATE admin_password_resets SET attempts = attempts + 1
        WHERE id = ? AND admin_id = ? AND delivered = 1 AND used_at IS NULL AND verified_at IS NULL
        AND expires_at > NOW() AND attempts < ' . ADMIN_OTP_MAX_ATTEMPTS);
    $stmt->execute([$resetId, $adminId]);
    if ($stmt->rowCount() !== 1) {
        return 'This OTP has expired or is no longer valid. Please request a new one.';
    }

    $stmt = db()->prepare('SELECT otp_hash, attempts FROM admin_password_resets WHERE id = ?');
    $stmt->execute([$resetId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($otp, $row['otp_hash'])) {
        $left = ADMIN_OTP_MAX_ATTEMPTS - (int) ($row['attempts'] ?? ADMIN_OTP_MAX_ATTEMPTS);
        return $left > 0
            ? 'Incorrect OTP. ' . $left . ' ' . ($left === 1 ? 'attempt' : 'attempts') . ' left.'
            : 'Too many incorrect attempts. Please request a new OTP.';
    }

    $stmt = db()->prepare('UPDATE admin_password_resets SET verified_at = NOW()
        WHERE id = ? AND verified_at IS NULL AND used_at IS NULL');
    $stmt->execute([$resetId]);
    return $stmt->rowCount() === 1 ? '' : 'This OTP has already been used. Please request a new one.';
}

/** The admin allowed to set a new password in this session, if any. */
function admin_pending_reset(): ?array
{
    $state = $_SESSION['admin_reset'] ?? null;
    if (!is_array($state)) {
        return null;
    }
    $stmt = db()->prepare('SELECT a.id, a.username, a.email, r.id AS reset_id
        FROM admin_password_resets r JOIN admins a ON a.id = r.admin_id
        WHERE r.id = ? AND r.admin_id = ? AND r.used_at IS NULL
        AND r.verified_at > NOW() - INTERVAL ' . ADMIN_RESET_TTL_MINUTES . ' MINUTE');
    $stmt->execute([(int) ($state['reset_id'] ?? 0), (int) ($state['admin_id'] ?? 0)]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['admin_reset']);
        return null;
    }
    return $row;
}

function admin_complete_reset(array $reset, string $password): bool
{
    $pdo = db();
    $adminId = (int) $reset['id'];
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM admins WHERE id = ? FOR UPDATE')->execute([$adminId]);
        $stmt = $pdo->prepare('UPDATE admin_password_resets SET used_at = NOW()
            WHERE id = ? AND admin_id = ? AND used_at IS NULL
            AND verified_at > NOW() - INTERVAL ' . ADMIN_RESET_TTL_MINUTES . ' MINUTE');
        $stmt->execute([(int) $reset['reset_id'], $adminId]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('UPDATE admins SET password = ?, session_version = session_version + 1 WHERE id = ?')
            ->execute([$hash, $adminId]);
        $pdo->prepare('UPDATE admin_password_resets SET used_at = NOW() WHERE admin_id = ? AND used_at IS NULL')
            ->execute([$adminId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }

    $body = '<p style="margin:0 0 12px">The password for admin account <strong>' . e($reset['username']) . '</strong> was changed, and all active sessions were signed out.</p>'
        . '<p style="margin:0;color:#4e5560;font-size:13px">If you did not make this change, reset your password again right away and secure this email account.</p>';
    admin_send_recovery_mail((string) $reset['email'], 'Admin password changed', admin_recovery_mail_html('Password changed', $body));

    return true;
}
