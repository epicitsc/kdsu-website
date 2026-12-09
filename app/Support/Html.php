<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Mews\Purifier\Facades\Purifier;

/**
 * Output-safety helpers.
 *
 * - Plain text is always escaped (Blade {{ }}).
 * - Headings may use *asterisks* for the italic/brass emphasis in the design; the
 *   text is escaped FIRST and only then are the asterisks turned into <em>, so no
 *   user markup can ever get through.
 * - Rich text (fields whose key ends in "_html") is sanitised with a strict HTML
 *   Purifier allow-list on save AND again on render.
 */
class Html
{
    public static function heading(?string $text): HtmlString
    {
        $escaped = e((string) $text);
        $withEm = preg_replace('/\*(.+?)\*/u', '<em>$1</em>', $escaped) ?? $escaped;

        return new HtmlString($withEm);
    }

    /** Strip the emphasis markers for places where only plain text makes sense (titles, labels). */
    public static function plain(?string $text): string
    {
        return str_replace('*', '', (string) $text);
    }

    public static function purify(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        return (string) Purifier::clean($html, 'kdsu');
    }

    public static function rich(?string $html): HtmlString
    {
        return new HtmlString((string) static::purify($html));
    }

    /**
     * Recursively sanitise every "*_html" value inside a block array.
     *
     * @param  array<mixed>  $blocks
     * @return array<mixed>
     */
    public static function sanitizeBlocks(array $blocks): array
    {
        array_walk_recursive($blocks, function (&$value, $key) {
            if (is_string($key) && str_ends_with($key, '_html') && is_string($value)) {
                $value = static::purify($value);
            }
        });

        return $blocks;
    }

    public static function roman(int $number): string
    {
        $map = ['m' => 1000, 'cm' => 900, 'd' => 500, 'cd' => 400, 'c' => 100, 'xc' => 90,
            'l' => 50, 'xl' => 40, 'x' => 10, 'ix' => 9, 'v' => 5, 'iv' => 4, 'i' => 1];
        $out = '';
        foreach ($map as $roman => $value) {
            while ($number >= $value) {
                $out .= $roman;
                $number -= $value;
            }
        }

        return $out;
    }
}
