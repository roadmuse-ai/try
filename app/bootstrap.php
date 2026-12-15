<?php
declare(strict_types=1);

const SITE_NAME = 'RoadMuse';
const SITE_TAGLINE = 'AI route planning for smarter road trips';
define('APP_URL', getenv('SITE_APP_URL') ?: 'https://www.roadmuse.ai/');
define('PUBLIC_SITE_URL', rtrim(getenv('SITE_PUBLIC_URL') ?: 'https://roadmuse.io', '/'));
const BASE_URL = '';

// Optional. When this is an address, a copy of each inquiry is mailed there.
// The saved inquiry remains the record even when notification fails.
define('CONTACT_TO', getenv('SITE_CONTACT_TO') ?: '');
define('CONTACT_FROM', getenv('SITE_CONTACT_FROM') ?: '');

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('STORAGE_PATH', getenv('SITE_STORAGE_PATH') ?: ROOT_PATH . '/storage');

if (is_file(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}
require_once APP_PATH . '/aws.php';

if (getenv('AWS_LAMBDA_FUNCTION_NAME') && (!getenv('SITE_INQUIRIES_TABLE') || !getenv('SITE_SESSIONS_TABLE'))) {
    throw new RuntimeException('Lambda requires persistent inquiry and session tables.');
}

function site_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if ($table = getenv('SITE_SESSIONS_TABLE')) {
        $handler = Aws\DynamoDb\SessionHandler::fromClient(site_dynamodb(), [
            'table_name' => $table,
            'session_lifetime' => 3600,
            'consistent_read' => true,
            'locking' => true,
            'max_lock_wait_time' => 5,
        ]);
        $handler->register();
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => getenv('SITE_SECURE_COOKIES') === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    if (!session_start()) {
        throw new RuntimeException('Cannot start contact session.');
    }
}

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
if (getenv('SITE_ENV') && getenv('SITE_ENV') !== 'production') {
    header('X-Robots-Tag: noindex, nofollow');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path): string
{
    return BASE_URL . $path;
}

function asset(string $path): string
{
    static $manifest;
    if ($manifest === null) {
        $file = ROOT_PATH . '/asset-manifest.json';
        $manifest = is_file($file) ? json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) : [];
    }
    return url('/assets/' . ($manifest[$path] ?? ltrim($path, '/')));
}

function wordmark(): string
{
    return '<span class="wordmark"><span class="wordmark__road">Road</span><span class="wordmark__muse">Muse</span></span>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

function clip_text(string $value, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }

    return substr($value, 0, $max);
}

function nav_items(): array
{
    return [
        'product' => ['Product', url('/product.php')],
        'about' => ['About', url('/about.php')],
        'contact' => ['Contact', url('/contact.php')],
    ];
}

require APP_PATH . '/content.php';
require APP_PATH . '/inquiries.php';
