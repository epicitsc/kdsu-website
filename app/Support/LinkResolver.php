<?php

namespace App\Support;

/**
 * Turns the shared "link picker" value into a safe href.
 *
 * Link shape: ['type' => none|page|news|anchor|url|email|phone, 'page_id', 'news_id',
 *              'anchor', 'url', 'email', 'phone', 'new_tab' => bool]
 *
 * Every type is re-validated here (defence in depth), so even if bad data reached
 * the database it can never produce a javascript:/data: link. Links to pages or
 * posts that are not published resolve to null and are rendered without a link.
 */
class LinkResolver
{
    public const TYPES = [
        'none' => 'No link',
        'page' => 'A page on this site',
        'news' => 'A news post',
        'anchor' => 'A section (anchor) on a page',
        'url' => 'Web address (URL)',
        'email' => 'Email address',
        'phone' => 'Phone number',
    ];

    public const ANCHOR_PATTERN = '/^[a-z0-9][a-z0-9-]{0,59}$/';

    /** @param array<string, mixed>|null $link */
    public static function href(?array $link): ?string
    {
        if (! $link) {
            return null;
        }

        $type = $link['type'] ?? 'none';

        return match ($type) {
            'page' => self::pageUrl($link['page_id'] ?? null),
            'news' => self::newsUrl($link['news_id'] ?? null),
            'anchor' => self::anchorUrl($link['anchor'] ?? null, $link['page_id'] ?? null),
            'url' => static::safeUrl($link['url'] ?? null),
            'email' => filter_var($link['email'] ?? '', FILTER_VALIDATE_EMAIL) ? 'mailto:'.$link['email'] : null,
            'phone' => self::phoneUrl($link['phone'] ?? null),
            default => null,
        };
    }

    /** @param array<string, mixed>|null $link */
    public static function opensNewTab(?array $link): bool
    {
        return (bool) ($link['new_tab'] ?? false) && in_array($link['type'] ?? null, ['url', 'page', 'news'], true);
    }

    /** @param array<string, mixed>|null $link */
    public static function attributes(?array $link): string
    {
        $href = static::href($link);
        if ($href === null) {
            return '';
        }

        $attrs = 'href="'.e($href).'"';
        if (static::opensNewTab($link)) {
            $attrs .= ' target="_blank" rel="noopener noreferrer"';
        }

        return $attrs;
    }

    public static function isSafeUrl(?string $url): bool
    {
        return static::safeUrl($url) !== null;
    }

    public static function safeUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        // Internal absolute path ("/about") – but never protocol-relative ("//evil.com").
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\')) {
            return preg_match('#^/[A-Za-z0-9\-._~/?=&%\#]*$#', $url) ? $url : null;
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

    private static function pageUrl(mixed $id): ?string
    {
        $page = SiteData::pages()[(int) $id] ?? null;

        return $page ? $page['url'] : null;
    }

    private static function newsUrl(mixed $id): ?string
    {
        $post = SiteData::news()[(int) $id] ?? null;

        return $post ? $post['url'] : null;
    }

    private static function anchorUrl(mixed $anchor, mixed $pageId): ?string
    {
        $anchor = (string) $anchor;
        if (! preg_match(self::ANCHOR_PATTERN, $anchor)) {
            return null;
        }

        if ($pageId) {
            $base = self::pageUrl($pageId);

            return $base ? $base.'#'.$anchor : null;
        }

        return '#'.$anchor;
    }

    private static function phoneUrl(mixed $phone): ?string
    {
        $phone = (string) $phone;
        if (! preg_match('/^\+?[0-9 ()\-]{5,24}$/', $phone)) {
            return null;
        }

        return 'tel:'.preg_replace('/[^0-9+]/', '', $phone);
    }
}
