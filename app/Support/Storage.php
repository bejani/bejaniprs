<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;
use Throwable;

final class Storage
{
    private const ALLOWED = [
        'apk' => ['application/vnd.android.package-archive', 'application/octet-stream', 'application/zip', 'application/x-zip-compressed', 'application/x-zip'],
        'ipa' => ['application/octet-stream', 'application/zip', 'application/x-zip-compressed', 'application/x-zip', 'application/x-itunes-ipa'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/x-zip', 'application/x-compressed', 'application/octet-stream'],
        'pdf' => ['application/pdf', 'application/octet-stream'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
        'txt' => ['text/plain', 'application/octet-stream'],
        'md' => ['text/plain', 'text/markdown', 'application/octet-stream'],
        'csv' => ['text/plain', 'text/csv', 'application/csv', 'application/octet-stream'],
        'json' => ['application/json', 'text/plain', 'application/octet-stream'],
    ];

    private const LOCAL_KEY_PATTERN = '/\A[a-f0-9]{48}\.[a-z0-9]{1,8}\z/';
    private const SUPABASE_PREFIX = 'supabase:';
    private const SUPABASE_KEY_PATTERN = '/\Asupabase:items\/[a-f0-9]{48}\.[a-z0-9]{1,8}\z/';

    private string $root;

    public function __construct()
    {
        $configured = trim(\app_env('APP_STORAGE_PATH'));
        $this->root = $configured === ''
            ? APP_ROOT . '/storage/uploads'
            : (str_starts_with($configured, '/') ? $configured : APP_ROOT . '/' . $configured);
    }

    public static function mimeMatchesExtension(string $extension, string $mime): bool
    {
        $extension = strtolower($extension);
        $mime = strtolower(trim($mime));
        return in_array($mime, self::ALLOWED[$extension] ?? [], true);
    }

    public static function isSupabaseKey(string $key): bool
    {
        return (bool) preg_match(self::SUPABASE_KEY_PATTERN, $key);
    }

    /** @param array<string, mixed> $file @return array{key:string,name:string,mime:string,size:int} */
    public function store(array $file): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('فایلی انتخاب نشده است.');
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('حجم فایل از محدودیت بارگذاری سرور بیشتر است.');
        }
        if ($error !== UPLOAD_ERR_OK || !isset($file['tmp_name'], $file['name'], $file['size'])) {
            throw new RuntimeException('بارگذاری فایل کامل نشد.');
        }
        $maxBytes = max(1, (int) (\app_env('APP_MAX_UPLOAD_MB', '20') ?: 20)) * 1024 * 1024;
        $size = (int) $file['size'];
        if ($size < 1 || $size > $maxBytes) {
            throw new RuntimeException('حجم فایل مجاز نیست.');
        }

        $original = str_replace('\\', '/', (string) $file['name']);
        $original = basename($original);
        $original = preg_replace('/[\x00-\x1F\x7F]/u', '', $original) ?? '';
        $original = trim(mb_substr($original, 0, 180));
        $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if ($original === '' || !isset(self::ALLOWED[$extension])) {
            throw new RuntimeException('پسوند فایل پشتیبانی نمی‌شود.');
        }
        $temporaryPath = (string) $file['tmp_name'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($temporaryPath) ?: 'application/octet-stream';
        if (!self::mimeMatchesExtension($extension, $mime)) {
            throw new RuntimeException(sprintf(
                'نوع فایل «%s» تشخیص داده شد و با پسوند .%s هم‌خوانی ندارد.',
                $mime,
                $extension
            ));
        }

        $key = bin2hex(random_bytes(24)) . '.' . $extension;
        if ($this->driver() === 'supabase') {
            $bytes = file_get_contents($temporaryPath);
            if (!is_string($bytes) || strlen($bytes) !== $size) {
                throw new RuntimeException('خواندن فایل بارگذاری‌شده کامل نشد.');
            }
            $objectKey = 'items/' . $key;
            $this->supabaseRequest(
                'POST',
                '/object/' . rawurlencode($this->bucket()) . '/' . $this->encodeObjectPath($objectKey),
                $bytes,
                ['Content-Type: ' . $mime, 'x-upsert: false', 'cache-control: max-age=3600']
            );
            return ['key' => self::SUPABASE_PREFIX . $objectKey, 'name' => $original, 'mime' => $mime, 'size' => $size];
        }

        $this->ensureRoot();
        $destination = $this->root . DIRECTORY_SEPARATOR . $key;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException('ذخیرهٔ فایل انجام نشد.');
        }
        @chmod($destination, 0640);
        return ['key' => $key, 'name' => $original, 'mime' => $mime, 'size' => $size];
    }

    public function path(string $key): ?string
    {
        if (!preg_match(self::LOCAL_KEY_PATTERN, $key)) {
            return null;
        }
        $this->ensureRoot();
        $path = $this->root . DIRECTORY_SEPARATOR . $key;
        return is_file($path) && !is_link($path) ? $path : null;
    }

    public function createSignedDownloadUrl(string $key, string $downloadName): ?string
    {
        if (!self::isSupabaseKey($key)) {
            return null;
        }

        [$baseUrl] = $this->supabaseConfiguration();
        $objectKey = substr($key, strlen(self::SUPABASE_PREFIX));
        $ttl = max(60, min(900, (int) (\app_env('SUPABASE_SIGNED_URL_TTL', '300') ?: 300)));
        $payload = json_encode(['expiresIn' => $ttl], JSON_THROW_ON_ERROR);
        $response = $this->supabaseRequest(
            'POST',
            '/object/sign/' . rawurlencode($this->bucket()) . '/' . $this->encodeObjectPath($objectKey),
            $payload,
            ['Content-Type: application/json']
        );
        $data = json_decode($response, true);
        $signed = is_array($data) ? (string) ($data['signedURL'] ?? $data['signedUrl'] ?? '') : '';
        if ($signed === '') {
            throw new RuntimeException('پاسخ فضای ابری شامل پیوند دانلود نبود.');
        }

        if (preg_match('~\Ahttps://~i', $signed)) {
            $url = $signed;
        } elseif (str_starts_with($signed, '/storage/v1/')) {
            $url = $baseUrl . $signed;
        } elseif (str_starts_with($signed, '/object/')) {
            $url = $baseUrl . '/storage/v1' . $signed;
        } elseif (str_starts_with($signed, 'object/')) {
            $url = $baseUrl . '/storage/v1/' . $signed;
        } else {
            throw new RuntimeException('قالب پیوند دانلود فضای ابری معتبر نیست.');
        }

        $baseHost = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
        $urlParts = parse_url($url);
        if (!is_array($urlParts)
            || strtolower((string) ($urlParts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($urlParts['host'] ?? '')) !== $baseHost) {
            throw new RuntimeException('مقصد پیوند دانلود فضای ابری معتبر نیست.');
        }

        $downloadName = basename(str_replace('\\', '/', $downloadName));
        $downloadName = preg_replace('/[\r\n\x00-\x1F\x7F]/', '', $downloadName) ?? 'download';
        $separator = str_contains($url, '?') ? '&' : '?';
        return $url . $separator . 'download=' . rawurlencode($downloadName !== '' ? $downloadName : 'download');
    }

    public function delete(?string $key): void
    {
        if (!$key) {
            return;
        }
        if (self::isSupabaseKey($key)) {
            try {
                $objectKey = substr($key, strlen(self::SUPABASE_PREFIX));
                $body = json_encode(['prefixes' => [$objectKey]], JSON_THROW_ON_ERROR);
                $this->supabaseRequest(
                    'DELETE',
                    '/object/' . rawurlencode($this->bucket()),
                    $body,
                    ['Content-Type: application/json']
                );
            } catch (Throwable $exception) {
                error_log('Supabase object cleanup failed: ' . $exception::class);
            }
            return;
        }
        if (!preg_match(self::LOCAL_KEY_PATTERN, $key)) {
            return;
        }
        try {
            $this->ensureRoot();
        } catch (Throwable) {
            return;
        }
        $path = $this->root . DIRECTORY_SEPARATOR . $key;
        if (is_file($path) && !is_link($path)) {
            @unlink($path);
        }
    }

    private function driver(): string
    {
        $driver = strtolower(trim(\app_env('FILE_STORAGE', 'local') ?: 'local'));
        if (!in_array($driver, ['local', 'supabase'], true)) {
            throw new RuntimeException('FILE_STORAGE باید local یا supabase باشد.');
        }
        return $driver;
    }

    private function bucket(): string
    {
        $bucket = trim(\app_env('SUPABASE_BUCKET', 'bejani-app-files') ?: 'bejani-app-files');
        if (!preg_match('/\A[a-z0-9][a-z0-9_-]{2,62}\z/', $bucket)) {
            throw new RuntimeException('نام bucket در تنظیمات Supabase معتبر نیست.');
        }
        return $bucket;
    }

    /** @return array{string,string} */
    private function supabaseConfiguration(): array
    {
        $baseUrl = rtrim(trim(\app_env('SUPABASE_URL')), '/');
        $secret = trim(\app_env('SUPABASE_SECRET_KEY'));
        $parts = $baseUrl !== '' ? parse_url($baseUrl) : false;
        if (!is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || !in_array((string) ($parts['path'] ?? ''), ['', '/'], true)) {
            throw new RuntimeException('SUPABASE_URL باید آدرس HTTPS پروژه باشد.');
        }
        if ($secret === '') {
            throw new RuntimeException('کلید محرمانهٔ سرور در SUPABASE_SECRET_KEY تنظیم نشده است.');
        }
        $this->bucket();
        return [$baseUrl, $secret];
    }

    /** @param list<string> $extraHeaders */
    private function supabaseRequest(string $method, string $path, string $body, array $extraHeaders = []): string
    {
        [$baseUrl, $secret] = $this->supabaseConfiguration();
        if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('ارتباط HTTPS خروجی PHP برای فضای ابری در دسترس نیست.');
        }
        $headers = ['apikey: ' . $secret];
        if (!str_starts_with($secret, 'sb_secret_')) {
            $headers[] = 'Authorization: Bearer ' . $secret;
        }
        $headers = [...$headers, 'Accept: application/json', ...$extraHeaders, 'Content-Length: ' . strlen($body)];
        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => 30,
                'ignore_errors' => true,
                'follow_location' => 0,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $url = $baseUrl . '/storage/v1' . $path;
        $response = @file_get_contents($url, false, $context);
        $status = 0;
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('/\AHTTP\/\S+\s+(\d{3})/', $header, $match)) {
                $status = (int) $match[1];
            }
        }
        if ($status < 200 || $status >= 300) {
            $detail = '';
            if (is_string($response) && $response !== '') {
                $data = json_decode($response, true);
                $message = is_array($data) ? (string) ($data['message'] ?? $data['error'] ?? '') : '';
                if ($message !== '') {
                    $detail = ': ' . mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($message)) ?? ''), 0, 180);
                }
            }
            $statusLabel = $status > 0 ? (string) $status : 'بدون پاسخ';
            throw new RuntimeException('ارتباط با فضای ابری موفق نبود (HTTP ' . $statusLabel . ')' . $detail . '.');
        }
        return is_string($response) ? $response : '';
    }

    private function encodeObjectPath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    private function ensureRoot(): void
    {
        if (!is_dir($this->root) && !mkdir($this->root, 0750, true) && !is_dir($this->root)) {
            throw new RuntimeException('پوشهٔ ذخیرهٔ فایل قابل ساخت نیست.');
        }
        $realRoot = realpath($this->root);
        $publicRoot = realpath(APP_ROOT . '/public');
        if ($realRoot === false || ($publicRoot !== false && str_starts_with($realRoot . DIRECTORY_SEPARATOR, $publicRoot . DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('پوشهٔ فایل باید بیرون از پوشهٔ عمومی وب باشد.');
        }
        if (!is_writable($realRoot)) {
            throw new RuntimeException('پوشهٔ فایل قابل نوشتن نیست.');
        }
    }
}
