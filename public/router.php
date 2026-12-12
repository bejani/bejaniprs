<?php

declare(strict_types=1);

$publicRoot = realpath(__DIR__);
$requested = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if ($publicRoot !== false && is_string($requested)) {
    $candidate = realpath($publicRoot . DIRECTORY_SEPARATOR . ltrim($requested, '/'));
    if ($candidate !== false && str_starts_with($candidate, $publicRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        return false;
    }
}
require __DIR__ . '/index.php';
