<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Strict embed URL validator & converter (blocks javascript:, data:, and arbitrary iframe hosts).
 */
final class EmbedUrlService
{
    public function videoEmbedUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parsed = parse_url(trim($url));
        if (! is_array($parsed) || ! in_array(strtolower((string) ($parsed['scheme'] ?? '')), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = (string) ($parsed['path'] ?? '');
        $query = (string) ($parsed['query'] ?? '');

        // YouTube (standard, shorts, embed, youtu.be)
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'], true)) {
            $videoId = null;

            if ($host === 'youtu.be') {
                $videoId = trim($path, '/');
            } elseif (str_starts_with($path, '/shorts/')) {
                $videoId = trim(substr($path, 8), '/');
            } elseif (str_starts_with($path, '/embed/')) {
                $videoId = trim(substr($path, 7), '/');
            } else {
                parse_str($query, $qs);
                $videoId = is_string($qs['v'] ?? null) ? $qs['v'] : null;
            }

            if ($videoId !== null) {
                $videoId = explode('/', $videoId)[0];
                if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $videoId) === 1) {
                    return "https://www.youtube-nocookie.com/embed/{$videoId}?rel=0&modestbranding=1";
                }
            }

            return null;
        }

        // Vimeo
        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            if (preg_match('/(?:\/video)?\/(\d{6,12})/', $path, $matches) === 1) {
                return "https://player.vimeo.com/video/{$matches[1]}?dnt=1";
            }

            return null;
        }

        return null;
    }

    public function youtubeThumbnailUrl(?string $url): ?string
    {
        $embed = $this->videoEmbedUrl($url);
        if ($embed === null) {
            return null;
        }

        if (preg_match('#youtube-nocookie\.com/embed/([a-zA-Z0-9_-]{11})#', $embed, $matches) === 1) {
            return "https://i.ytimg.com/vi/{$matches[1]}/hqdefault.jpg";
        }

        return null;
    }

    public function googleMapEmbedUrl(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $value = trim($raw);

        // Allow pasting full <iframe src="..."> snippet from Google Maps safely by extracting only src
        if (str_contains($value, '<iframe')) {
            if (preg_match('/src=["\']([^"\']+)["\']/i', $value, $matches) === 1) {
                $value = $matches[1];
            } else {
                return null;
            }
        }

        $parsed = parse_url($value);
        if (! is_array($parsed) || strtolower((string) ($parsed['scheme'] ?? '')) !== 'https') {
            return null;
        }

        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = (string) ($parsed['path'] ?? '');

        $allowedHosts = ['www.google.com', 'maps.google.com', 'google.com'];
        if (! in_array($host, $allowedHosts, true)) {
            return null;
        }

        if (! str_starts_with($path, '/maps/embed') && ! str_starts_with($path, '/maps')) {
            return null;
        }

        return $value;
    }
}
