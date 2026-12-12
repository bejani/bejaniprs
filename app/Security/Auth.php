<?php

declare(strict_types=1);

namespace App\Security;

use App\Database;
use App\Support\Session;

final class Auth
{
    private static bool $loaded = false;
    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            return null;
        }
        $statement = Database::connection()->prepare('SELECT id, username, display_name, role, is_active, last_login FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        if (!$user || !(bool) $user['is_active']) {
            self::logout();
            return null;
        }
        $user['id'] = (int) $user['id'];
        $user['is_active'] = (bool) $user['is_active'];
        self::$user = $user;
        return self::$user;
    }

    /** @param array<string, mixed> $user */
    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION['user_id'] = (int) $user['id'];
        unset($_SESSION['_csrf']);
        Csrf::rotate();
        self::$loaded = true;
        self::$user = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'display_name' => (string) $user['display_name'],
            'role' => (string) $user['role'],
            'is_active' => true,
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => true,
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        self::$loaded = true;
        self::$user = null;
    }
}
