<?php

namespace App\Support;

/**
 * Builds embed URLs from a parsed video ID only – the server never fetches the
 * user-supplied URL (no SSRF) and only YouTube/Vimeo players can be embedded.
 */
class VideoEmbed
{
    public static function embedUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || ! LinkResolver::isSafeUrl($url) || ! str_starts_with($url, 'http')) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^(www\.|m\.)/', '', $host);
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            $id = $query['v'] ?? null;
            if (! $id && preg_match('#^/(embed|shorts|live)/([A-Za-z0-9_-]{11})#', $path, $m)) {
                $id = $m[2];
            }
        } elseif ($host === 'youtu.be') {
            $id = ltrim($path, '/');
        } elseif (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            if (preg_match('#/(?:video/)?([0-9]{6,12})#', $path, $m)) {
                return 'https://player.vimeo.com/video/'.$m[1].'?dnt=1';
            }

            return null;
        } else {
            return null;
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)
            ? 'https://www.youtube-nocookie.com/embed/'.$id
            : null;
    }
}
