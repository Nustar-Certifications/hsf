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

define('BASE_URL', '/hsf');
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
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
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
