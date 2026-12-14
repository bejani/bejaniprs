<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class ProfileImage
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    private const MIME_BY_EXTENSION = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /** @param array<string, mixed> $upload */
    public static function validateUpload(array $upload): void
    {
        $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('حجم عکس از محدودیت بارگذاری سرور بیشتر است.');
        }
        if ($error !== UPLOAD_ERR_OK || !isset($upload['tmp_name'], $upload['name'], $upload['size'])) {
            throw new RuntimeException('بارگذاری عکس کامل نشد؛ دوباره تلاش کنید.');
        }

        $temporaryPath = (string) $upload['tmp_name'];
        $actualSize = is_file($temporaryPath) ? filesize($temporaryPath) : false;
        $declaredSize = (int) $upload['size'];
        if ($actualSize === false || $declaredSize < 1 || $declaredSize > self::MAX_BYTES || $actualSize !== $declaredSize) {
            throw new RuntimeException('حجم عکس باید بیشتر از صفر و حداکثر ۵ مگابایت باشد.');
        }

        $name = basename(str_replace('\\', '/', (string) $upload['name']));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $expectedMime = self::MIME_BY_EXTENSION[$extension] ?? null;
        if ($expectedMime === null) {
            throw new RuntimeException('فرمت عکس باید JPG، PNG یا WebP باشد.');
        }

        $actualMime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) ?: '';
        $image = @getimagesize($temporaryPath);
        if ($actualMime !== $expectedMime || !is_array($image) || ($image['mime'] ?? '') !== $expectedMime) {
            throw new RuntimeException('محتوای فایل با فرمت عکس انتخاب‌شده هم‌خوانی ندارد.');
        }
        $width = (int) ($image[0] ?? 0);
        $height = (int) ($image[1] ?? 0);
        if ($width < 1 || $height < 1 || $width > 7000 || $height > 7000 || $width * $height > 25000000) {
            throw new RuntimeException('ابعاد عکس بیش از حد بزرگ است؛ لطفاً تصویر کوچک‌تری انتخاب کنید.');
        }
    }

    public static function isSafeKey(string $key): bool
    {
        if (Storage::isSupabaseKey($key)) {
            $filename = substr($key, strlen('supabase:items/'));
        } elseif (Storage::isLocalKey($key)) {
            $filename = $key;
        } else {
            return false;
        }

        return isset(self::MIME_BY_EXTENSION[strtolower(pathinfo($filename, PATHINFO_EXTENSION))]);
    }

    public static function mimeForKey(string $key): ?string
    {
        if (!self::isSafeKey($key)) {
            return null;
        }

        $filename = Storage::isSupabaseKey($key) ? substr($key, strlen('supabase:items/')) : $key;
        return self::MIME_BY_EXTENSION[strtolower(pathinfo($filename, PATHINFO_EXTENSION))] ?? null;
    }
}
