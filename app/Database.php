<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        [$dsn, $username, $password, $options] = self::configuration();
        try {
            self::$connection = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $exception) {
            error_log('Database connection failed. Check the server-side database configuration.');
            throw new RuntimeException('پایگاه‌داده در دسترس نیست. تنظیمات اتصال را بررسی کنید.', 0, $exception);
        }

        return self::$connection;
    }

    /** @return array{string, string, string, array<int|string, mixed>} */
    private static function configuration(): array
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ];

        $url = self::envValue('DATABASE_URL');
        if ($url !== '') {
            $parts = parse_url($url);
            if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['mysql', 'mysqls'], true)) {
                throw new RuntimeException('DATABASE_URL باید یک نشانی MySQL معتبر باشد.');
            }
            $host = (string) ($parts['host'] ?? '');
            $database = ltrim(rawurldecode((string) ($parts['path'] ?? '')), '/');
            if ($host === '' || $database === '') {
                throw new RuntimeException('نشانی پایگاه‌داده ناقص است.');
            }
            $query = [];
            parse_str((string) ($parts['query'] ?? ''), $query);
            self::addTlsOptions($options, $query, strtolower((string) ($parts['scheme'] ?? '')) === 'mysqls');
            $port = isset($parts['port']) ? (int) $parts['port'] : 3306;
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4;connect_timeout=5', $host, $port, $database);
            return [$dsn, rawurldecode((string) ($parts['user'] ?? '')), rawurldecode((string) ($parts['pass'] ?? '')), $options];
        }

        $host = self::envValue('DB_HOST');
        $database = self::envValue('DB_NAME');
        $username = self::envValue('DB_USER');
        $password = self::envValue('DB_PASSWORD');
        if ($host === '' || $database === '' || $username === '') {
            throw new RuntimeException('تنظیمات MySQL کامل نیستند؛ DATABASE_URL یا متغیرهای DB_* را تنظیم کنید.');
        }
        $ca = self::envValue('DB_SSL_CA');
        if ($ca !== '' && is_file($ca) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $options[\PDO::MYSQL_ATTR_SSL_CA] = $ca;
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[\PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }
        }
        $port = (int) (self::envValue('DB_PORT') ?: 3306);
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4;connect_timeout=5', $host, $port, $database);
        return [$dsn, $username, $password, $options];
    }

    private static function envValue(string $key): string
    {
        foreach ([$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)] as $value) {
            if ($value !== null && $value !== false && trim((string) $value) !== '') {
                return (string) $value;
            }
        }
        return '';
    }

    /** @param array<string, mixed> $query */
    private static function addTlsOptions(array &$options, array $query, bool $schemeRequiresTls = false): void
    {
        $mode = strtolower((string) ($query['ssl-mode'] ?? $query['ssl_mode'] ?? $query['ssl'] ?? ''));
        $disabled = in_array($mode, ['', '0', 'false', 'off', 'disable', 'disabled'], true);
        if ($disabled && !$schemeRequiresTls) {
            return;
        }

        $ca = (string) ($query['ssl-ca'] ?? $query['ssl_ca'] ?? (getenv('DB_SSL_CA') ?: ''));
        if ($ca === '' && is_file('/etc/ssl/certs/ca-certificates.crt')) {
            $ca = '/etc/ssl/certs/ca-certificates.crt';
        }
        $certificate = (string) ($query['ssl-cert'] ?? $query['ssl_cert'] ?? '');
        $key = (string) ($query['ssl-key'] ?? $query['ssl_key'] ?? '');
        if ($ca === '' || !is_file($ca)) {
            throw new RuntimeException('برای اتصال TLS دیتابیس، CA bundle معتبر در دسترس نیست.');
        }
        if (!defined('PDO::MYSQL_ATTR_SSL_CA')) {
            throw new RuntimeException('درایور PDO MySQL این نصب از TLS پشتیبانی نمی‌کند.');
        }
        $options[\PDO::MYSQL_ATTR_SSL_CA] = $ca;
        if ($certificate !== '' && defined('PDO::MYSQL_ATTR_SSL_CERT')) {
            $options[\PDO::MYSQL_ATTR_SSL_CERT] = $certificate;
        }
        if ($key !== '' && defined('PDO::MYSQL_ATTR_SSL_KEY')) {
            $options[\PDO::MYSQL_ATTR_SSL_KEY] = $key;
        }
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[\PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }

    public static function resetForTests(): void
    {
        self::$connection = null;
    }
}
