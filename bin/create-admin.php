<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);
    return trim($value === false ? '' : $value);
}

function prompt_secret(string $label): string
{
    fwrite(STDOUT, $label);
    $isTty = function_exists('posix_isatty') && @posix_isatty(STDIN);
    if ($isTty) {
        shell_exec('stty -echo');
    }
    $value = fgets(STDIN);
    if ($isTty) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
    return trim($value === false ? '' : $value);
}

try {
    $username = strtolower(prompt('Admin username (3-40 letters/numbers/._-): '));
    if (!preg_match('/\A[a-z0-9][a-z0-9._-]{2,39}\z/', $username)) {
        throw new RuntimeException('نام کاربری باید ۳ تا ۴۰ نویسهٔ انگلیسی، عدد، نقطه، خط تیره یا زیرخط باشد.');
    }
    $displayName = prompt('Display name: ');
    if ($displayName === '') {
        $displayName = $username;
    }
    if (mb_strlen($displayName) > 120) {
        throw new RuntimeException('نام نمایشی بیش از حد طولانی است.');
    }
    $password = prompt_secret('Password (at least 12 characters): ');
    $confirmation = prompt_secret('Repeat password: ');
    if (strlen($password) < 12 || strlen($password) > 200) {
        throw new RuntimeException('رمز باید دست‌کم ۱۲ نویسه و حداکثر ۲۰۰ نویسه باشد.');
    }
    if (!hash_equals($password, $confirmation)) {
        throw new RuntimeException('دو رمز یکسان نیستند.');
    }

    $pdo = Database::connection();
    $exists = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
    $exists->execute(['username' => $username]);
    if ($exists->fetchColumn()) {
        throw new RuntimeException('این نام کاربری از قبل وجود دارد.');
    }
    $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    $insert = $pdo->prepare('INSERT INTO users (username, display_name, password_hash, role, is_active) VALUES (:username, :display_name, :password_hash, \'admin\', 1)');
    $insert->execute([
        'username' => $username,
        'display_name' => $displayName,
        'password_hash' => password_hash($password, $algorithm),
    ]);
    fwrite(STDOUT, "Admin account created. Sign in at /login.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Admin creation failed: ' . $exception->getMessage() . "\n");
    exit(1);
} finally {
    if (isset($password)) {
        $password = '';
    }
    if (isset($confirmation)) {
        $confirmation = '';
    }
}
