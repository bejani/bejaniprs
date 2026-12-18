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
        'ppt' => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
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

    /**
     * Normalize both the current database format and the legacy raw object path.
     * Older uploads may have stored `items/<key>` without the `supabase:` prefix.
     */
    public static function normalizeSupabaseKey(string $key): ?string
    {
        $key = trim($key);
        if (self::isSupabaseKey($key)) {
            return $key;
        }
        if (self::isSafeSupabaseObjectPath($key)) {
            return self::SUPABASE_PREFIX . $key;
        }
        return null;
    }

    public static function isLocalKey(string $key): bool
    {
        return (bool) preg_match(self::LOCAL_KEY_PATTERN, $key);
    }

    public static function isSafeSupabaseObjectPath(string $path): bool
    {
        return (bool) preg_match('/\Aitems\/[a-f0-9]{48}\.[a-z0-9]{1,8}\z/', $path);
    }

    public function driverName(): string
    {
        return $this->driver();
    }

    public function bucketName(): string
    {
        return $this->bucket();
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

    /** @return list<array{key:string,path:string,size:int,mime:string}> */
    public function listLocalFilesForBackup(): array
    {
        if ($this->driver() !== 'local') {
            throw new RuntimeException('فهرست فایل محلی فقط در حالت FILE_STORAGE=local در دسترس است.');
        }
        $this->ensureRoot();
        $files = [];
        foreach (scandir($this->root) ?: [] as $name) {
            if (!self::isLocalKey($name)) {
                continue;
            }
            $path = $this->root . DIRECTORY_SEPARATOR . $name;
            if (!is_file($path) || is_link($path)) {
                continue;
            }
            $files[] = [
                'key' => $name,
                'path' => $path,
                'size' => (int) (filesize($path) ?: 0),
                'mime' => (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream',
            ];
        }
        usort($files, static fn (array $left, array $right): int => strcmp($left['key'], $right['key']));
        return $files;
    }

    /** @return list<array{key:string,path:string,size:int,mime:string}> */
    public function listSupabaseFilesForBackup(): array
    {
        if ($this->driver() !== 'supabase') {
            throw new RuntimeException('فهرست فایل Supabase فقط در حالت FILE_STORAGE=supabase در دسترس است.');
        }

        $folders = ['items'];
        $visited = [];
        $files = [];
        while ($folders !== []) {
            $folder = array_shift($folders);
            if (isset($visited[$folder])) {
                continue;
            }
            $visited[$folder] = true;
            $offset = 0;
            do {
                $payload = json_encode([
                    'prefix' => $folder,
                    'limit' => 100,
                    'offset' => $offset,
                    'sortBy' => ['column' => 'name', 'order' => 'asc'],
                ], JSON_THROW_ON_ERROR);
                $response = $this->supabaseRequest(
                    'POST',
                    '/object/list/' . rawurlencode($this->bucket()),
                    $payload,
                    ['Content-Type: application/json']
                );
                $entries = json_decode($response, true);
                if (!is_array($entries) || !array_is_list($entries)) {
                    throw new RuntimeException('پاسخ فهرست فایل‌های Supabase معتبر نیست.');
                }
                foreach ($entries as $entry) {
                    if (!is_array($entry)) {
                        throw new RuntimeException('یکی از رکوردهای فهرست Supabase معتبر نیست.');
                    }
                    $name = (string) ($entry['name'] ?? '');
                    if ($name === '' || $name === '.' || $name === '..' || str_contains($name, '/') || str_contains($name, '\\')) {
                        throw new RuntimeException('نام یکی از فایل‌های Supabase امن نیست.');
                    }
                    $objectPath = $folder . '/' . $name;
                    if (($entry['id'] ?? '__file__') === null) {
                        if (preg_match('/\Aitems(?:\/[A-Za-z0-9._-]+)*\z/', $objectPath)) {
                            $folders[] = $objectPath;
                        } else {
                            throw new RuntimeException('مسیر یکی از پوشه‌های Supabase معتبر نیست.');
                        }
                        continue;
                    }
                    if (!self::isSafeSupabaseObjectPath($objectPath)) {
                        throw new RuntimeException('فایل خارج از الگوی ذخیره‌سازی برنامه در bucket پیدا شد: ' . $objectPath);
                    }
                    $metadata = is_array($entry['metadata'] ?? null) ? $entry['metadata'] : [];
                    $files[] = [
                        'key' => 'supabase:' . $objectPath,
                        'path' => $objectPath,
                        'size' => max(0, (int) ($metadata['size'] ?? 0)),
                        'mime' => (string) ($metadata['mimetype'] ?? $metadata['contentType'] ?? 'application/octet-stream'),
                    ];
                }
                $count = count($entries);
                $offset += $count;
            } while ($count === 100);
        }

        usort($files, static fn (array $left, array $right): int => strcmp($left['key'], $right['key']));
        return $files;
    }

    public function downloadSupabaseObject(string $objectPath, string $destination): int
    {
        if ($this->driver() !== 'supabase' || !self::isSafeSupabaseObjectPath($objectPath)) {
            throw new RuntimeException('مسیر فایل Supabase برای بکاپ معتبر نیست.');
        }
        $bytes = $this->supabaseRequest(
            'GET',
            '/object/' . rawurlencode($this->bucket()) . '/' . $this->encodeObjectPath($objectPath),
            ''
        );
        $written = file_put_contents($destination, $bytes, LOCK_EX);
        if ($written === false || $written !== strlen($bytes)) {
            throw new RuntimeException('نوشتن فایل دریافتی از Supabase کامل نشد.');
        }
        return $written;
    }

    /** Read a saved Supabase object even when new uploads use local storage. */
    public function readSupabaseObject(string $objectPath): string
    {
        if (!self::isSafeSupabaseObjectPath($objectPath)) {
            throw new RuntimeException('مسیر فایل Supabase برای نمایش معتبر نیست.');
        }
        return $this->supabaseRequest(
            'GET',
            '/object/' . rawurlencode($this->bucket()) . '/' . $this->encodeObjectPath($objectPath),
            ''
        );
    }

    public function restoreLocalFile(string $key, string $sourcePath, bool $overwrite = false): void
    {
        if ($this->driver() !== 'local' || !self::isLocalKey($key) || !is_file($sourcePath)) {
            throw new RuntimeException('فایل محلی برای بازیابی معتبر نیست.');
        }
        $this->ensureRoot();
        $destination = $this->root . DIRECTORY_SEPARATOR . $key;
        if (is_file($destination) && !$overwrite) {
            throw new RuntimeException('فایل مقصد از قبل وجود دارد؛ برای جایگزینی، گزینهٔ overwrite لازم است.');
        }
        if (!copy($sourcePath, $destination)) {
            throw new RuntimeException('بازیابی فایل محلی انجام نشد.');
        }
        @chmod($destination, 0640);
    }

    public function restoreSupabaseObject(string $objectPath, string $sourcePath, string $mime, bool $overwrite = false): void
    {
        if ($this->driver() !== 'supabase' || !self::isSafeSupabaseObjectPath($objectPath) || !is_file($sourcePath)) {
            throw new RuntimeException('فایل Supabase برای بازیابی معتبر نیست.');
        }
        $bytes = file_get_contents($sourcePath);
        if (!is_string($bytes)) {
            throw new RuntimeException('خواندن فایل آرشیو برای بازیابی انجام نشد.');
        }
        $this->supabaseRequest(
            'POST',
            '/object/' . rawurlencode($this->bucket()) . '/' . $this->encodeObjectPath($objectPath),
            $bytes,
            [
                'Content-Type: ' . (preg_match('/\A[a-z0-9.+-]+\/[a-z0-9.+-]+\z/i', $mime) ? $mime : 'application/octet-stream'),
                'x-upsert: ' . ($overwrite ? 'true' : 'false'),
                'cache-control: max-age=3600',
            ]
        );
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
