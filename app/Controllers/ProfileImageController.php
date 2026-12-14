<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\ProfileImage;
use App\Support\Storage;
use Throwable;

final class ProfileImageController extends BaseController
{
    public function show(string $method): void
    {
        if ($method !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Method not allowed';
            return;
        }

        $key = (string) (app_settings()['profile_image'] ?? '');
        if (!ProfileImage::isSafeKey($key)) {
            http_response_code(404);
            return;
        }

        $storage = new Storage();
        if (Storage::isSupabaseKey($key)) {
            try {
                $bytes = $storage->readSupabaseObject(substr($key, strlen('supabase:')));
            } catch (Throwable $exception) {
                error_log('Profile image read failed: ' . $exception::class);
                http_response_code(503);
                return;
            }
            $mime = ProfileImage::mimeForKey($key);
            $image = @getimagesizefromstring($bytes);
            if (strlen($bytes) > ProfileImage::MAX_BYTES || $mime === null
                || (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== $mime
                || !is_array($image) || ($image['mime'] ?? '') !== $mime) {
                http_response_code(404);
                return;
            }
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . (string) strlen($bytes));
            header('Cache-Control: no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            header("Content-Security-Policy: default-src 'none'");
            echo $bytes;
            return;
        }

        $path = $storage->path($key);
        $expectedMime = ProfileImage::mimeForKey($key);
        $actualMime = $path !== null ? ((new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '') : '';
        $size = $path !== null ? filesize($path) : false;
        if ($path === null || $expectedMime === null || $actualMime !== $expectedMime
            || $size === false || $size > ProfileImage::MAX_BYTES || !is_array(@getimagesize($path))) {
            http_response_code(404);
            return;
        }

        header('Content-Type: ' . $expectedMime);
        header('Content-Length: ' . (string) $size);
        header('Cache-Control: no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'");
        readfile($path);
    }
}
