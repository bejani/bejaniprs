<?php

declare(strict_types=1);

namespace App;

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DownloadController;
use App\Controllers\ProfileImageController;
use App\Controllers\SiteController;
use App\Security\Auth;
use App\Security\AccessPolicy;
use Throwable;

final class Application
{
    public function run(): void
    {
        try {
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            $path = is_string($path) ? rawurldecode($path) : '/';
            $user = Auth::user();

            if ($path === '/login') {
                (new AuthController($user))->login();
                return;
            }
            if ($path === '/logout') {
                (new AuthController($user))->logout();
                return;
            }
            if (preg_match('#\A/download/([0-9]+)\z#', $path, $match)) {
                if ($method !== 'GET') {
                    (new SiteController($user))->notFound();
                    return;
                }
                (new DownloadController($user))->download((int) $match[1]);
                return;
            }
            if ($path === '/profile-image') {
                (new ProfileImageController($user))->show($method);
                return;
            }
            if ($path === '/') {
                if ($method !== 'GET') {
                    (new SiteController($user))->methodNotAllowed();
                    return;
                }
                (new SiteController($user))->home();
                return;
            }
            if ($path === '/about' && $method === 'GET') {
                (new SiteController($user))->about();
                return;
            }
            if ($path === '/contact') {
                (new SiteController($user))->contact($method);
                return;
            }
            if ($path === '/ai-tools' && $method === 'GET') {
                (new SiteController($user))->aiTools();
                return;
            }
            if ($path === '/apps' && $method === 'GET') {
                (new SiteController($user))->apps();
                return;
            }
            if (preg_match('#\A/apps/([a-z0-9-]{1,110})/comments\z#', $path, $match)) {
                (new SiteController($user))->submitComment($match[1], $method);
                return;
            }
            if (preg_match('#\A/apps/([a-z0-9-]{1,110})\z#', $path, $match) && $method === 'GET') {
                (new SiteController($user))->item($match[1]);
                return;
            }
            if (str_starts_with($path, '/admin')) {
                if (!AccessPolicy::canManage($user)) {
                    if ($user === null) {
                        redirect_to('/login');
                    }
                    http_response_code(403);
                    (new SiteController($user))->notFound();
                    return;
                }
                $admin = new AdminController($user);
                if ($path === '/admin' && $method === 'GET') {
                    $admin->dashboard();
                    return;
                }
                if ($path === '/admin/ai-tools') {
                    $admin->aiTools($method);
                    return;
                }
                if ($path === '/admin/backup/database') {
                    $admin->databaseBackup($method);
                    return;
                }
                if ($path === '/admin/restore/database') {
                    $admin->databaseRestore($method);
                    return;
                }
                if ($path === '/admin/items') {
                    $admin->items($method);
                    return;
                }
                if ($path === '/admin/users') {
                    $admin->users($method);
                    return;
                }
                if ($path === '/admin/activity/export') {
                    $admin->activityExport($method);
                    return;
                }
                if ($path === '/admin/activity') {
                    $admin->activity($method);
                    return;
                }
                if ($path === '/admin/comments') {
                    $admin->comments($method);
                    return;
                }
                if ($path === '/admin/contact') {
                    $admin->contact($method);
                    return;
                }
                if ($path === '/admin/settings') {
                    $admin->settings($method);
                    return;
                }
            }

            (new SiteController($user))->notFound();
        } catch (Throwable $exception) {
            error_log('Application request failed: ' . $exception::class);
            $message = self::debugEnabled()
                ? $this->safeDiagnosticMessage($exception)
                : 'فعلاً امکان نمایش این صفحه نیست. اتصال MySQL و اجرای migrationها را بررسی کنید.';
            render_view('errors/unavailable', [
                'site' => app_settings(),
                'user' => null,
                'csrfToken' => '',
                'notice' => null,
                'problem' => null,
                'message' => $message,
            ], 'public', 503);
        }
    }

    private static function debugEnabled(): bool
    {
        $setting = getenv('APP_DEBUG');
        $environmentFile = APP_ROOT . '/.env';
        if (is_readable($environmentFile)) {
            foreach (file($environmentFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                $line = ltrim(trim($line), "\xEF\xBB\xBF");
                if (!preg_match('/\AAPP_DEBUG\s*=\s*(.*)\z/', $line, $match)) {
                    continue;
                }
                $setting = trim($match[1]);
                if (strlen($setting) >= 2 && (($setting[0] === '"' && str_ends_with($setting, '"'))
                    || ($setting[0] === "'" && str_ends_with($setting, "'")))) {
                    $setting = substr($setting, 1, -1);
                }
                break;
            }
        }

        return filter_var($setting ?: 'false', FILTER_VALIDATE_BOOLEAN);
    }

    private function safeDiagnosticMessage(Throwable $exception): string
    {
        $cause = $exception;
        while ($cause->getPrevious() instanceof Throwable) {
            $cause = $cause->getPrevious();
        }

        $errorInfo = $cause instanceof \PDOException ? ($cause->errorInfo ?? []) : [];
        $sqlState = $errorInfo[0] ?? $cause->getCode();
        $driverCode = isset($errorInfo[1]) && is_numeric($errorInfo[1]) ? (int) $errorInfo[1] : null;
        $reason = match ($driverCode) {
            1044 => 'کاربر MySQL اجازهٔ دسترسی به پایگاه‌داده را ندارد',
            1045 => 'MySQL نام کاربری یا رمز را نپذیرفت',
            1049 => 'نام پایگاه‌داده در سرور MySQL پیدا نشد',
            2002 => 'اتصال به میزبان MySQL برقرار نشد یا میزبان در دسترس نیست',
            2005 => 'نام میزبان MySQL توسط DNS پیدا نشد',
            default => match ($sqlState) {
                '42S02' => 'جدول موردنیاز پیدا نشد',
                '42S22' => 'ستون موردنیاز پیدا نشد',
                default => 'خطای برنامه یا دیتابیس؛ کد پایین را بررسی کنید',
            },
        };
        $stateText = is_string($sqlState) && preg_match('/\A[A-Z0-9]{5}\z/', $sqlState)
            ? $sqlState
            : 'ناموجود';
        $driverText = $driverCode === null ? 'ناموجود' : (string) $driverCode;
        $environment = sprintf(
            ' .env=%s; DB_HOST=%s; DB_NAME=%s; DB_USER=%s; DB_PASSWORD=%s; DATABASE_URL=%s; pdo_mysql=%s',
            is_readable(APP_ROOT . '/.env') ? 'خوانا' : 'نیست/خوانا نیست',
            self::environmentValuePresent('DB_HOST') ? 'تنظیم' : 'خالی',
            self::environmentValuePresent('DB_NAME') ? 'تنظیم' : 'خالی',
            self::environmentValuePresent('DB_USER') ? 'تنظیم' : 'خالی',
            self::environmentValuePresent('DB_PASSWORD') ? 'تنظیم' : 'خالی',
            self::environmentValuePresent('DATABASE_URL') ? 'تنظیم' : 'خالی',
            extension_loaded('pdo_mysql') ? 'فعال' : 'غیرفعال',
        );

        return sprintf(
            'تشخیص موقت: %s؛ SQLSTATE=%s؛ driver=%s؛ %s؛ فایل=%s:%d%s',
            $reason,
            $stateText,
            $driverText,
            $cause::class,
            basename($cause->getFile()),
            $cause->getLine(),
            $environment,
        );
    }

    private static function environmentValuePresent(string $key): bool
    {
        foreach ([$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)] as $value) {
            if ($value !== null && $value !== false && trim((string) $value) !== '') {
                return true;
            }
        }
        return false;
    }
}
