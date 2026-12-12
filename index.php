<?php

declare(strict_types=1);

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$scriptDirectory = str_replace('\\', '/', dirname($scriptName));
$basePath = ($scriptDirectory === '/' || $scriptDirectory === '.')
    ? ''
    : '/' . trim($scriptDirectory, '/');

if (!defined('APP_BASE_PATH')) {
    define('APP_BASE_PATH', $basePath);
}

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$requestPath = parse_url($requestUri, PHP_URL_PATH);
if ($basePath !== '' && is_string($requestPath)
    && ($requestPath === $basePath || str_starts_with($requestPath, $basePath . '/'))) {
    $relativePath = substr($requestPath, strlen($basePath));
    if ($relativePath === '' || $relativePath[0] !== '/') {
        $relativePath = '/' . $relativePath;
    }
    $query = parse_url($requestUri, PHP_URL_QUERY);
    $_SERVER['REQUEST_URI'] = $relativePath . (is_string($query) && $query !== '' ? '?' . $query : '');
}

require __DIR__ . '/public/index.php';
