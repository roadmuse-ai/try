<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';

$public = __DIR__ . '/public';

if ($path === '/' || ($path !== '' && !str_contains($path, '..') && is_file($public . $path))) {
    return false;
}

http_response_code(404);
require $public . '/404.php';
