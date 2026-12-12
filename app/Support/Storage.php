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

    private string $root;

    public function __construct()
    {
        $configured = trim((string) getenv('APP_STORAGE_PATH'));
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

    /** @param array<string, mixed> $file @return array{key:string,name:string,mime:string,size:int} */
    public function store(array $file): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('فایلی انتخاب نشده است.');
        }
        if ($error !== UPLOAD_ERR_OK || !isset($file['tmp_name'], $file['name'], $file['size'])) {
            throw new RuntimeException('بارگذاری فایل کامل نشد.');
        }
        $maxBytes = max(1, (int) (getenv('APP_MAX_UPLOAD_MB') ?: 50)) * 1024 * 1024;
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
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file((string) $file['tmp_name']) ?: 'application/octet-stream';
        if (!self::mimeMatchesExtension($extension, $mime)) {
            throw new RuntimeException(sprintf(
                'نوع فایل «%s» تشخیص داده شد و با پسوند .%s هم‌خوانی ندارد.',
                $mime,
                $extension
            ));
        }

        $this->ensureRoot();
        $key = bin2hex(random_bytes(24)) . '.' . $extension;
        $destination = $this->root . DIRECTORY_SEPARATOR . $key;
        if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
            throw new RuntimeException('ذخیرهٔ فایل انجام نشد.');
        }
        @chmod($destination, 0640);
        return ['key' => $key, 'name' => $original, 'mime' => $mime, 'size' => $size];
    }

    public function path(string $key): ?string
    {
        if (!preg_match('/\A[a-f0-9]{48}\.[a-z0-9]{1,8}\z/', $key)) {
            return null;
        }
        $this->ensureRoot();
        $path = $this->root . DIRECTORY_SEPARATOR . $key;
        return is_file($path) && !is_link($path) ? $path : null;
    }

    public function delete(?string $key): void
    {
        if (!$key || !preg_match('/\A[a-f0-9]{48}\.[a-z0-9]{1,8}\z/', $key)) {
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
