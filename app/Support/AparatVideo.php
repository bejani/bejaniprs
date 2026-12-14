<?php

declare(strict_types=1);

namespace App\Support;

final class AparatVideo
{
    private const VIDEO_ID_PATTERN = '/\A[A-Za-z0-9_-]{1,64}\z/';

    public static function videoIdFromUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048) {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($host, ['aparat.com', 'www.aparat.com', 'm.aparat.com'], true)) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');
        if (preg_match('~\Av/([A-Za-z0-9_-]+)(?:/[^/]+)?\z~', $path, $match)) {
            $videoId = $match[1];
        } elseif (preg_match('~\Avideo/video/embed/videohash/([A-Za-z0-9_-]+)/vt/frame\z~', $path, $match)) {
            $videoId = $match[1];
        } else {
            return null;
        }

        return preg_match(self::VIDEO_ID_PATTERN, $videoId) ? $videoId : null;
    }

    public static function embedUrl(?string $videoId): ?string
    {
        if (!is_string($videoId) || !preg_match(self::VIDEO_ID_PATTERN, $videoId)) {
            return null;
        }

        return 'https://www.aparat.com/video/video/embed/videohash/' . $videoId . '/vt/frame';
    }

    public static function watchUrl(?string $videoId): ?string
    {
        if (!is_string($videoId) || !preg_match(self::VIDEO_ID_PATTERN, $videoId)) {
            return null;
        }

        return 'https://www.aparat.com/v/' . $videoId;
    }
}
