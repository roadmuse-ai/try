<?php
declare(strict_types=1);

// Bref sends every HTTP request here. Only these public pages can execute.
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$pages = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/product.php' => 'product.php',
    '/about.php' => 'about.php',
    '/contact.php' => 'contact.php',
    '/privacy.php' => 'privacy.php',
];
$page = $pages[$requestPath ?: '/'] ?? '404.php';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true) && !($method === 'POST' && $page === 'contact.php')) {
    http_response_code(405);
    header('Allow: ' . ($page === 'contact.php' ? 'GET, HEAD, POST' : 'GET, HEAD'));
    exit;
}
require __DIR__ . '/public/' . $page;
