<?php
declare(strict_types=1);

$public = realpath(__DIR__ . '/public');

if ($public === false) {
    http_response_code(500);
    exit('Folderul public nu exista.');
}

$uri = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);

$uri = is_string($uri) ? $uri : '/';

$file = realpath($public . $uri);

if (
    $file !== false &&
    is_file($file) &&
    str_starts_with($file, $public . DIRECTORY_SEPARATOR)
) {
    return false;
}

require $public . '/index.php';
