<?php
declare(strict_types=1);

const SITE_NAME = 'RoadMuse';
const SITE_TAGLINE = 'AI route planning for smarter road trips';
const APP_URL = 'https://www.roadmuse.ai/';
const PUBLIC_SITE_URL = 'https://roadmuse.io';
const BASE_URL = '';

// Optional. When this is an address, a copy of each inquiry is mailed there.
// The saved file in storage/ remains the record either way.
const CONTACT_TO = '';

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);
define('STORAGE_PATH', ROOT_PATH . '/storage');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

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
    return url('/assets/' . ltrim($path, '/'));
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
