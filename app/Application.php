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
            if ($path === '/__support-db-diagnostic') {
                $this->databaseDiagnostic($method);
                return;
            }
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

    private function databaseDiagnostic(string $method): void
    {
        header('Cache-Control: no-store, max-age=0');
        $expectedToken = trim((string) getenv('APP_DIAGNOSTIC_TOKEN'));

        if ($method === 'GET') {
            if ($expectedToken === '') {
                http_response_code(404);
                return;
            }
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>بررسی موقت اتصال</title><form method="post" action="/__support-db-diagnostic"><label>کد تشخیص موقت <input type="password" name="token" required autocomplete="off"></label> <button type="submit">بررسی</button></form></html>';
            return;
        }

        $providedToken = $_POST['token'] ?? '';
        if ($method !== 'POST' || $expectedToken === '' || !is_string($providedToken)
            || !hash_equals($expectedToken, $providedToken)) {
            http_response_code(404);
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        $result = [
            'php_version' => PHP_VERSION,
            'extensions' => [
                'pdo' => extension_loaded('pdo'),
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring' => extension_loaded('mbstring'),
            ],
            'env_file_readable' => is_readable(APP_ROOT . '/.env'),
            'configuration_present' => [
                'DATABASE_URL' => self::environmentValuePresent('DATABASE_URL'),
                'DB_HOST' => self::environmentValuePresent('DB_HOST'),
                'DB_PORT' => self::environmentValuePresent('DB_PORT'),
                'DB_NAME' => self::environmentValuePresent('DB_NAME'),
                'DB_USER' => self::environmentValuePresent('DB_USER'),
                'DB_PASSWORD' => self::environmentValuePresent('DB_PASSWORD'),
            ],
            'mysql_connection' => 'not_checked',
            'apps_query' => 'not_checked',
        ];

        $pdo = null;
        try {
            $pdo = Database::connection();
            $result['mysql_connection'] = 'ok';
            $statement = $pdo->prepare("SELECT DISTINCT i.*, (a.item_id IS NOT NULL) AS is_assigned
                FROM items i
                LEFT JOIN user_item_access a ON a.item_id = i.id AND a.user_id = :user_id
                WHERE i.status = 'published'
                  AND (i.visibility = 'public' OR a.item_id IS NOT NULL)
                ORDER BY i.featured DESC, i.created_at DESC");
            $statement->execute(['user_id' => 0]);
            $statement->fetch();
            $result['apps_query'] = 'ok';
            $result['status'] = 'ok';
        } catch (Throwable $exception) {
            $cause = $exception;
            while ($cause->getPrevious() instanceof Throwable) {
                $cause = $cause->getPrevious();
            }
            $errorInfo = $cause instanceof \PDOException ? ($cause->errorInfo ?? []) : [];
            $sqlState = $errorInfo[0] ?? $cause->getCode();
            $result['status'] = 'error';
            $result['failure_stage'] = $pdo instanceof \PDO ? 'apps_query' : 'mysql_connection';
            $result['error'] = [
                'exception' => $cause::class,
                'sqlstate' => is_string($sqlState) && preg_match('/\A[A-Z0-9]{5}\z/', $sqlState) ? $sqlState : null,
                'driver_code' => isset($errorInfo[1]) && is_numeric($errorInfo[1]) ? (int) $errorInfo[1] : null,
                'source' => basename($cause->getFile()) . ':' . $cause->getLine(),
            ];
        }

        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function environmentValuePresent(string $key): bool
    {
        return trim((string) getenv($key)) !== '';
    }
}
