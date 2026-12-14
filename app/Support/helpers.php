<?php

declare(strict_types=1);

use App\Database;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = '/'): string
{
    $basePath = defined('APP_BASE_PATH') ? (string) APP_BASE_PATH : '';
    return $basePath . '/' . ltrim($path, '/');
}

function app_env(string $key, string $default = ''): string
{
    foreach ([$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)] as $value) {
        if ($value !== null && $value !== false && trim((string) $value) !== '') {
            return (string) $value;
        }
    }
    return $default;
}

function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function redirect_to(string $path): never
{
    header('Location: ' . app_url($path), true, 303);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function render_view(string $view, array $data = [], string $layout = 'public', int $status = 200): void
{
    http_response_code($status);
    $viewFile = APP_ROOT . '/app/Views/' . $view . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('قالب درخواست‌شده پیدا نشد.');
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $pageContent = (string) ob_get_clean();
    $layoutFile = APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
    require $layoutFile;
}

function app_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = require APP_ROOT . '/config/site.php';
    try {
        $rows = Database::connection()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) {
            if (array_key_exists($row['setting_key'], $settings)) {
                $settings[$row['setting_key']] = (string) $row['setting_value'];
            }
        }
    } catch (Throwable) {
        // The CLI migration command owns schema setup; public rendering stays safe before setup.
    }
    return $settings;
}

function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'arrow' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'grid' => '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',
        'download' => '<path d="M12 3v12m0 0 4-4m-4 4-4-4"/><path d="M5 17v3h14v-3"/>',
        'eye' => '<path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'chevron' => '<path d="m9 18 6-6-6-6"/>',
        'spark' => '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'logout' => '<path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
    ];
    $body = $paths[$name] ?? $paths['spark'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

function format_date(?string $value): string
{
    if (!$value) {
        return '';
    }
    $time = strtotime($value);
    return $time ? date('Y/m/d', $time) : '';
}
