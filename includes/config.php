<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('ROOT_PATH', dirname(__DIR__));

// Load .env from project root
$envFile = ROOT_PATH . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

define('DB_HOST', $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: 'hsf_db');
define('DB_USER', $_ENV['DB_USER'] ?? getenv('DB_USER') ?: 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '');

/**
 * Detect app base path: '' at domain root (live), '/hsf' under XAMPP, etc.
 * Optional .env BASE_URL is used only when auto-detection is unavailable (CLI).
 */
function detect_base_url(): string
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (preg_match('/^(www\.)?humarashikshalya\.com$/i', $host)) {
        return '';
    }

    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(ROOT_PATH);
    if ($docRoot && $appRoot) {
        $docRoot = str_replace('\\', '/', $docRoot);
        $appRoot = str_replace('\\', '/', $appRoot);
        if (str_starts_with($appRoot, $docRoot)) {
            $rel = substr($appRoot, strlen($docRoot));
            $rel = trim(str_replace('\\', '/', $rel), '/');
            return $rel === '' ? '' : '/' . $rel;
        }
    }

    // CLI / unknown host: allow .env override, else local folder default
    if (array_key_exists('BASE_URL', $_ENV)) {
        $configured = trim((string) $_ENV['BASE_URL']);
        if ($configured === '' || $configured === '/') {
            return '';
        }
        return '/' . trim($configured, '/');
    }
    $envBase = getenv('BASE_URL');
    if ($envBase !== false) {
        $configured = trim((string) $envBase);
        if ($configured === '' || $configured === '/') {
            return '';
        }
        return '/' . trim($configured, '/');
    }

    return '/hsf';
}

define('BASE_URL', detect_base_url());
define('SITE_NAME', 'Humara Shikshalya');
define('SITE_TAGLINE', 'Education. Dignity. Opportunity.');
define('SITE_EMAIL', 'ngo.hsfoundation@gmail.com');
define('SITE_PHONE', '9818826507');
define('SITE_PHONE_DISPLAY', '+91 98188 26507');
define('SITE_PHONE_TEL', '+919818826507');
define('SITE_WHATSAPP', '919818826507');
define('SITE_WHATSAPP_TEXT', 'Hello Humara Shikshalya, I would like to know more.');
define('SITE_WHATSAPP_URL', 'https://wa.me/' . SITE_WHATSAPP . '?text=' . rawurlencode(SITE_WHATSAPP_TEXT));
define('SITE_WHATSAPP_CHANNEL_URL', 'https://whatsapp.com/channel/0029VaSc9C99WtC8NIWtls47');
// Linktree profile (QR image: assets/img/contact-linktree-qr.png)
define('SITE_LINKTREE_URL', trim((string) ($_ENV['SITE_LINKTREE_URL'] ?? getenv('SITE_LINKTREE_URL') ?: 'https://linktr.ee/shikshalya')));
define('SITE_ADDRESS', 'F-253, First Floor, F Block, Laxmi Nagar, New Delhi (East) 110031');
define('SITE_ADDRESS_NOIDA', 'Street No. 16, D-Block, Village Chhajarsi, Sector 63, Noida, Uttar Pradesh – 201301');
define('SITE_WEBSITE', 'https://www.humarashikshalya.com/');
// Public origin for canonical / Open Graph / sitemap (override in .env if needed)
define('SITE_URL', rtrim($_ENV['SITE_URL'] ?? getenv('SITE_URL') ?: 'https://www.humarashikshalya.com', '/'));
define('SITE_MAP_QUERY', 'F-253, First Floor, F Block, Laxmi Nagar, New Delhi 110031');
define('SITE_MAP_QUERY_NOIDA', 'Street No. 16, D-Block, Village Chhajarsi, Sector 63, Noida, Uttar Pradesh 201301');
define('SITE_MAPS_URL', 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(SITE_MAP_QUERY));
define('SITE_MAPS_URL_NOIDA', 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(SITE_MAP_QUERY_NOIDA));
define('SITE_MAPS_EMBED', 'https://maps.google.com/maps?q=' . rawurlencode(SITE_MAP_QUERY) . '&z=17&output=embed');
define('SITE_MAPS_EMBED_NOIDA', 'https://maps.google.com/maps?q=' . rawurlencode(SITE_MAP_QUERY_NOIDA) . '&z=17&output=embed');

define('DONATION_BANK_HOLDER', 'HUMARA SHIKSHALYA FOUNDATION');
define('DONATION_BANK_NAME', 'State Bank of India (SBI)');
define('DONATION_BANK_BRANCH', 'D-211/1, Sector 61, GB Nagar, UP 201301');
define('DONATION_BANK_BRANCH_CODE', '5222');
define('DONATION_BANK_ACCOUNT', '43046985348');
define('DONATION_BANK_IFSC', 'SBIN0005222');
define('DONATION_UPI_ID', 'shikshalya2024@sbi');

// Always open live site on https://www...
(static function (): void {
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || in_array($host, ['localhost', '127.0.0.1'], true) || str_ends_with($host, '.local')) {
        return;
    }
    if (!preg_match('/^(www\.)?humarashikshalya\.com$/i', $host)) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

    $needsWww = !str_starts_with($host, 'www.');
    if (!$needsWww && $https) {
        return;
    }

    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: https://www.humarashikshalya.com' . $uri, true, 301);
    exit;
})();

// Default recovery email for the primary admin (saved to admins.email when none is set).
define('ADMIN_RECOVERY_EMAIL', 'ngo.hsfoundation@gmail.com');

// SMTP fallback. Settings saved on the dashboard's Email settings page take priority.
// Without any SMTP password, PHP mail() is used.
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', (int) ($_ENV['SMTP_PORT'] ?? getenv('SMTP_PORT') ?: 587));
define('SMTP_USER', $_ENV['SMTP_USER'] ?? getenv('SMTP_USER') ?: SITE_EMAIL);
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? getenv('SMTP_PASS') ?: '');
define('SMTP_SECURE', $_ENV['SMTP_SECURE'] ?? getenv('SMTP_SECURE') ?: 'tls');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }
    return $pdo;
}

function url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($path, '/');

    if ($path === '' || $path === 'index.php') {
        return $base === '' ? '/' : $base . '/';
    }

    $query = '';
    $qpos = strpos($path, '?');
    if ($qpos !== false) {
        $query = substr($path, $qpos);
        $path = substr($path, 0, $qpos);
    }

    if (str_ends_with($path, '.php')) {
        $path = preg_replace('/\.php$/', '', $path) ?: $path;
    }

    if ($path === 'index') {
        return $base === '' ? '/' : $base . '/';
    }

    if ($base === '') {
        return '/' . $path . $query;
    }
    return $base . '/' . $path . $query;
}

function route(string $path = ''): string
{
    return url($path);
}

/**
 * Normalize stored media/links (e.g. legacy /hsf/uploads/...) for the current BASE_URL.
 */
function public_url(string $path): string
{
    $path = trim($path);
    if ($path === '' || preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
        return $path;
    }

    if (preg_match('#^/hsf(/|$)#', $path)) {
        $path = substr($path, strlen('/hsf')) ?: '/';
    }

    if (str_starts_with($path, '/')) {
        $base = rtrim(BASE_URL, '/');
        if ($base !== '' && (str_starts_with($path, $base . '/') || $path === $base)) {
            return $path;
        }
        return $base . ($path === '/' ? '/' : $path);
    }

    return url($path);
}

function e(?string $str): string
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

function required_mark(): string
{
    return '<span class="req" aria-hidden="true">*</span>';
}

function is_active(string $file): string
{
    return basename($_SERVER['PHP_SELF']) === $file ? 'active' : '';
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/media_store.php';
require_once __DIR__ . '/admin_recovery.php';
require_once __DIR__ . '/blog_helpers.php';
remove_legacy_faq_tables();
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/aeo.php';
