<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\LoginThrottle;

final class AuthController extends BaseController
{
    public function login(): void
    {
        if ($this->user !== null) {
            redirect_to(($this->user['role'] ?? '') === 'admin' ? '/admin' : '/apps');
        }
        if (!is_post()) {
            $this->page('pages/login');
            return;
        }
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'نشست فرم منقضی شده است؛ دوباره تلاش کنید.');
            redirect_to('/login');
        }

        $pdo = Database::connection();
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $throttle = new LoginThrottle($pdo, $username);

        $statement = $pdo->prepare('SELECT id, username, display_name, password_hash, role, is_active FROM users WHERE username = :username LIMIT 1');
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();
        $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $verified = password_verify($password, $user ? (string) $user['password_hash'] : $dummyHash);

        if (!$user || !$verified || !(bool) $user['is_active']) {
            if (!$throttle->blocked()) {
                $throttle->fail();
            }
            flash('error', 'نام کاربری یا رمز عبور درست نیست.');
            redirect_to('/login');
        }

        $throttle->clear();
        if (password_needs_rehash((string) $user['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) {
            $hash = password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
            $rehash = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $rehash->execute(['hash' => $hash, 'id' => (int) $user['id']]);
        }
        $lastLogin = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
        $lastLogin->execute(['id' => (int) $user['id']]);
        Auth::login($user);
        flash('success', 'خوش آمدید، ' . (string) $user['display_name'] . '.');
        redirect_to(($user['role'] ?? '') === 'admin' ? '/admin' : '/apps');
    }

    public function logout(): void
    {
        if (!is_post()) {
            $this->methodNotAllowed();
            return;
        }
        if (!Csrf::valid($_POST['_csrf'] ?? null)) {
            flash('error', 'درخواست خروج معتبر نیست.');
            redirect_to('/');
        }
        Auth::logout();
        redirect_to('/');
    }
}
