<?php

function mail_settings_file(): string
{
    return __DIR__ . '/mail-settings.local.php';
}

function mail_is_gmail(string $host): bool
{
    return in_array(strtolower($host), ['smtp.gmail.com', 'smtp.googlemail.com'], true);
}

function mail_normalize_settings(array $s): array
{
    $host = strtolower(trim((string) ($s['host'] ?? '')));
    $port = (int) ($s['port'] ?? 587) ?: 587;
    $user = trim((string) ($s['user'] ?? ''));
    $pass = (string) ($s['pass'] ?? '');
    $secure = strtolower(trim((string) ($s['secure'] ?? 'tls')));
    if ($port === 465) {
        $secure = 'ssl';
    } elseif ($port === 587) {
        $secure = 'tls';
    }
    if (mail_is_gmail($host)) {
        // Google shows App Passwords in groups separated by spaces.
        $pass = preg_replace('/[\s\x{00A0}]+/u', '', $pass) ?? $pass;
    }
    return ['host' => $host, 'port' => $port, 'user' => $user, 'pass' => $pass, 'secure' => $secure];
}

/** SMTP settings saved from the dashboard, falling back to includes/config.php. */
function mail_settings(bool $reload = false): array
{
    static $settings = null;
    if ($settings !== null && !$reload) {
        return $settings;
    }

    $saved = is_file(mail_settings_file()) ? (include mail_settings_file()) : null;
    if (is_array($saved) && !empty($saved['pass'])) {
        return $settings = mail_normalize_settings($saved) + ['source' => 'dashboard'];
    }
    return $settings = mail_normalize_settings([
        'host' => SMTP_HOST,
        'port' => SMTP_PORT,
        'user' => SMTP_USER,
        'pass' => SMTP_PASS,
        'secure' => SMTP_SECURE,
    ]) + ['source' => 'config'];
}

function mail_smtp_configured(?array $s = null): bool
{
    $s = $s ?? mail_settings();
    return $s['host'] !== '' && $s['user'] !== '' && $s['pass'] !== '';
}

function mail_save_settings(array $s): bool
{
    $s = mail_normalize_settings($s);
    $file = mail_settings_file();
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.php';
    $content = "<?php\n// Saved from the admin dashboard. Do not commit this file.\nreturn " . var_export($s, true) . ";\n";
    if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
        return false;
    }
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($file, true);
    }
    mail_settings(true);
    return true;
}

function mail_clear_settings(): bool
{
    $file = mail_settings_file();
    $ok = !is_file($file) || @unlink($file);
    mail_settings(true);
    return $ok;
}

/** Last mail error, safe to show to an admin. */
function mail_last_error(?string $set = null): string
{
    static $error = '';
    if ($set !== null) {
        $error = $set;
    }
    return $error;
}

function send_site_mail(string $to, string $subject, string $html, string $replyTo = '', ?string $attachmentPath = null, string $attachmentName = 'attachment.pdf'): bool
{
    mail_last_error('');
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        mail_last_error('The recipient email address is not valid.');
        return false;
    }

    $fromName = SITE_NAME;
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $settings = mail_settings();
    if (mail_smtp_configured($settings)) {
        // No fallback to PHP mail() here: it can report success for mail that is never delivered.
        $fromEmail = filter_var($settings['user'], FILTER_VALIDATE_EMAIL) ? $settings['user'] : SITE_EMAIL;
        return smtp_send($to, $encodedSubject, $html, $fromEmail, $fromName, $replyTo, $attachmentPath, $attachmentName, $settings);
    }

    $boundary = 'hsf_' . bin2hex(random_bytes(12));
    $headers = [
        'MIME-Version: 1.0',
        'From: ' . sprintf('"%s" <%s>', addcslashes($fromName, '"\\'), SITE_EMAIL),
        'X-Mailer: PHP/' . PHP_VERSION,
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    if ($attachmentPath !== null && is_file($attachmentPath)) {
        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';
        $body = mail_build_multipart_body($html, $boundary, $attachmentPath, $attachmentName);
    } else {
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $body = $html;
    }

    $prev = error_reporting(0);
    $sent = @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
    error_reporting($prev);
    if (!$sent) {
        mail_last_error('Email sending is not set up yet. Add your Gmail App Password in Email settings.');
    }
    return (bool) $sent;
}

function mail_build_multipart_body(string $html, string $boundary, string $attachmentPath, string $attachmentName, string $mime = 'application/pdf'): string
{
    $name = str_replace(['"', "\r", "\n"], '', $attachmentName);
    $body = '--' . $boundary . "\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($html)) . "\r\n";
    $fileData = @file_get_contents($attachmentPath);
    if ($fileData !== false) {
        $body .= '--' . $boundary . "\r\n";
        $body .= 'Content-Type: ' . $mime . '; name="' . $name . "\"\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n";
        $body .= 'Content-Disposition: attachment; filename="' . $name . "\"\r\n\r\n";
        $body .= chunk_split(base64_encode($fileData)) . "\r\n";
    }
    $body .= '--' . $boundary . "--\r\n";
    return $body;
}

function smtp_read($fp): array
{
    $response = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $response .= $line;
        if (strlen(rtrim($line)) <= 3 || $line[3] === ' ') {
            break;
        }
    }
    return [(int) substr($response, 0, 3), trim(preg_replace('/\s+/', ' ', $response) ?? '')];
}

function smtp_write($fp, string $data): bool
{
    $length = strlen($data);
    $offset = 0;
    while ($offset < $length) {
        $written = @fwrite($fp, substr($data, $offset, 65536));
        if (!$written) {
            return false;
        }
        $offset += $written;
    }
    return true;
}

function smtp_cmd($fp, string $line): array
{
    return smtp_write($fp, $line . "\r\n") ? smtp_read($fp) : [0, ''];
}

function smtp_fail($fp, string $message, string $detail = ''): bool
{
    if (is_resource($fp)) {
        fclose($fp);
    }
    mail_last_error($message);
    error_log('SMTP error: ' . $message . ($detail !== '' ? ' [' . $detail . ']' : ''));
    return false;
}

/** Open an encrypted connection and return the socket, or null on failure. */
function smtp_connect(string $host, int $port, string $secure)
{
    $timeout = 15;
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$fp) {
        smtp_fail(null, "Could not connect to the mail server $host on port $port. Check the internet connection or whether the hosting blocks this port.", (string) $errstr);
        return null;
    }
    stream_set_timeout($fp, 30);

    [$code, $reply] = smtp_read($fp);
    if ($code !== 220) {
        smtp_fail($fp, "The mail server $host did not respond correctly.", $reply);
        return null;
    }
    $ehlo = 'EHLO ' . (parse_url(SITE_URL, PHP_URL_HOST) ?: 'localhost');
    [$code, $reply] = smtp_cmd($fp, $ehlo);
    if ($code !== 250) {
        smtp_fail($fp, "The mail server $host rejected the connection.", $reply);
        return null;
    }
    if ($secure === 'tls') {
        [$code, $reply] = smtp_cmd($fp, 'STARTTLS');
        if ($code !== 220 || !@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            smtp_fail($fp, "Could not open a secure connection to $host.", $reply);
            return null;
        }
        [$code, $reply] = smtp_cmd($fp, $ehlo);
        if ($code !== 250) {
            smtp_fail($fp, "The mail server $host rejected the connection.", $reply);
            return null;
        }
    }
    return $fp;
}

/** Connect and log in. Returns the socket, or null with mail_last_error() set. */
function smtp_open(array $s)
{
    if (!extension_loaded('openssl')) {
        smtp_fail(null, 'The PHP OpenSSL extension is disabled on this server.');
        return null;
    }
    @set_time_limit(120);
    $fp = smtp_connect($s['host'], $s['port'], $s['secure']);
    if (!$fp && mail_is_gmail($s['host'])) {
        // Some networks and hosts block one of Gmail's two ports.
        $fp = $s['port'] === 465
            ? smtp_connect($s['host'], 587, 'tls')
            : smtp_connect($s['host'], 465, 'ssl');
    }
    if (!$fp) {
        return null;
    }
    mail_last_error('');

    [$code, $reply] = smtp_cmd($fp, 'AUTH LOGIN');
    if ($code === 334) {
        [$code, $reply] = smtp_cmd($fp, base64_encode($s['user']));
    }
    if ($code === 334) {
        [$code, $reply] = smtp_cmd($fp, base64_encode($s['pass']));
    }
    if ($code !== 235) {
        $message = mail_is_gmail($s['host'])
            ? 'Gmail rejected the login. Check the Gmail address and use a 16-character Google App Password (your normal Gmail password will not work).'
            : 'The mail server rejected the username or password.';
        smtp_fail($fp, $message, $reply);
        return null;
    }
    return $fp;
}

function smtp_check_login(array $s): bool
{
    $fp = smtp_open(mail_normalize_settings($s));
    if (!$fp) {
        return false;
    }
    smtp_cmd($fp, 'QUIT');
    fclose($fp);
    return true;
}

function smtp_send(string $to, string $subject, string $html, string $fromEmail, string $fromName, string $replyTo = '', ?string $attachmentPath = null, string $attachmentName = 'attachment.pdf', ?array $settings = null): bool
{
    $hasAttachment = $attachmentPath !== null;
    if ($hasAttachment && !is_readable($attachmentPath)) {
        return smtp_fail(null, 'The attachment file could not be read.');
    }

    $fp = smtp_open($settings ?? mail_settings());
    if (!$fp) {
        return false;
    }

    [$code, $reply] = smtp_cmd($fp, 'MAIL FROM:<' . $fromEmail . '>');
    if ($code !== 250) {
        return smtp_fail($fp, 'The mail server refused the sender address.', $reply);
    }
    [$code, $reply] = smtp_cmd($fp, 'RCPT TO:<' . $to . '>');
    if (!in_array($code, [250, 251], true)) {
        return smtp_fail($fp, 'The mail server refused the recipient address ' . $to . '.', $reply);
    }
    [$code, $reply] = smtp_cmd($fp, 'DATA');
    if ($code !== 354) {
        return smtp_fail($fp, 'The mail server did not accept the message. The daily sending limit may have been reached.', $reply);
    }

    $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
    $headers = [
        'Date: ' . date('r'),
        'From: "' . addcslashes($fromName, '"\\') . '" <' . $fromEmail . '>',
        'To: <' . $to . '>',
        'Subject: ' . $subject,
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    if ($hasAttachment) {
        $boundary = 'hsf_' . bin2hex(random_bytes(12));
        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';
        $body = rtrim(mail_build_multipart_body($html, $boundary, $attachmentPath, $attachmentName));
    } else {
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $body = trim(chunk_split(base64_encode($html)));
    }

    [$code, $reply] = smtp_cmd($fp, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.");
    if ($code !== 250) {
        return smtp_fail($fp, 'The mail server did not accept the message. Please try again later.', $reply);
    }

    smtp_cmd($fp, 'QUIT');
    fclose($fp);
    return true;
}
