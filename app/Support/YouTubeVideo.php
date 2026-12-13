<?php

declare(strict_types=1);

namespace App\Support;

final class YouTubeVideo
{
    private const VIDEO_ID_PATTERN = '/\A[A-Za-z0-9_-]{11}\z/';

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
        $allowedHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'];
        if (!in_array($host, $allowedHosts, true)) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');
        if ($host === 'youtu.be' || $host === 'www.youtu.be') {
            $videoId = $path !== '' && !str_contains($path, '/') ? $path : '';
        } elseif ($path === 'watch') {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $videoId = is_string($query['v'] ?? null) ? $query['v'] : '';
        } elseif (preg_match('~\A(?:embed|shorts|live)/([^/]+)\z~', $path, $match)) {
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

        return 'https://www.youtube-nocookie.com/embed/' . $videoId;
    }

    public static function watchUrl(?string $videoId): ?string
    {
        if (!is_string($videoId) || !preg_match(self::VIDEO_ID_PATTERN, $videoId)) {
            return null;
        }

        return 'https://youtu.be/' . $videoId;
    }
}
