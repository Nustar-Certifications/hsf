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
define('SITE_ADDRESS', 'F-253, First Floor, F Block, Laxmi Nagar, New Delhi (East) 110031');
define('SITE_WEBSITE', 'https://www.humarashikshalya.com/');
// Public origin for canonical / Open Graph / sitemap (override in .env if needed)
define('SITE_URL', rtrim($_ENV['SITE_URL'] ?? getenv('SITE_URL') ?: 'https://www.humarashikshalya.com', '/'));
define('SITE_MAP_QUERY', 'F-253, First Floor, F Block, Laxmi Nagar, New Delhi 110031');
define('SITE_MAPS_URL', 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(SITE_MAP_QUERY));
define('SITE_MAPS_EMBED', 'https://maps.google.com/maps?q=' . rawurlencode(SITE_MAP_QUERY) . '&z=17&output=embed');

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

// Optional SMTP. Leave blank to use PHP mail(). For Gmail, use an App Password.
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_SECURE', 'tls');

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

    if (str_ends_with($path, '.php')) {
        $path = preg_replace('/\.php$/', '', $path) ?: $path;
    }

    if ($base === '') {
        return '/' . $path;
    }
    return $base . '/' . $path;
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

function is_active(string $file): string
{
    return basename($_SERVER['PHP_SELF']) === $file ? 'active' : '';
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/aeo.php';
