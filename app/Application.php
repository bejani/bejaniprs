<?php

declare(strict_types=1);

namespace App;

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DownloadController;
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
            if ($path === '/apps' && $method === 'GET') {
                (new SiteController($user))->apps();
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
                if ($path === '/admin/items') {
                    $admin->items($method);
                    return;
                }
                if ($path === '/admin/users') {
                    $admin->users($method);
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
            $message = 'فعلاً امکان نمایش این صفحه نیست. اتصال MySQL و اجرای migrationها را بررسی کنید.';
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
}
