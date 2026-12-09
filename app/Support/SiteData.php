<?php

namespace App\Support;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Cached data the public layout needs on every request: settings, menus and
 * id→url maps for pages and news (used by the link picker). Flushed whenever
 * any content model is saved (see FlushesSiteCache).
 */
class SiteData
{
    private const KEY = 'site.data.v1';

    /** @var array<string, mixed>|null */
    private static ?array $memo = null;

    public static function flush(): void
    {
        self::$memo = null;
        Cache::forget(self::KEY);
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::$memo ??= Cache::rememberForever(self::KEY, fn () => self::build());
    }

    /** @return array<int, array{url: string, title: string}> */
    public static function pages(): array
    {
        return static::all()['pages'];
    }

    /** @return array<int, array{url: string, title: string}> */
    public static function news(): array
    {
        return static::all()['news'];
    }

    /** @return array<int, array<string, mixed>> */
    public static function menus(string $placement): array
    {
        return static::all()['menus'][$placement] ?? [];
    }

    public static function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }

    public static function logoUrl(): string
    {
        $logo = Setting::get('logo');

        return $logo ? Storage::disk('public')->url($logo) : asset('images/emblem.png');
    }

    /** @return array<string, mixed> */
    private static function build(): array
    {
        $pages = [];
        foreach (Page::query()->published()->get(['id', 'title', 'slug', 'is_home']) as $page) {
            $pages[$page->id] = ['url' => $page->url(), 'title' => $page->title];
        }

        $news = [];
        foreach (NewsPost::query()->published()->get(['id', 'title', 'slug']) as $post) {
            $news[$post->id] = ['url' => route('news.show', $post->slug), 'title' => $post->title];
        }

        // Pages/news maps must exist before links are resolved below.
        self::$memo = ['pages' => $pages, 'news' => $news, 'menus' => []];

        $menus = [];
        $all = Menu::query()->where('is_visible', true)->orderBy('sort')
            ->with(['items' => fn ($q) => $q->where('is_visible', true), 'items.children' => fn ($q) => $q->where('is_visible', true)])
            ->get();

        foreach ($all as $menu) {
            $menus[$menu->placement][] = [
                'name' => $menu->name,
                'heading' => $menu->heading,
                'items' => $menu->items->map(fn (MenuItem $item) => self::item($item))->filter()->values()->all(),
            ];
        }

        self::$memo = null;

        return ['pages' => $pages, 'news' => $news, 'menus' => $menus];
    }

    /** @return array<string, mixed>|null */
    private static function item(MenuItem $item): ?array
    {
        $children = $item->children->map(fn (MenuItem $child) => self::item($child))->filter()->values()->all();
        $href = LinkResolver::href($item->link);
        $type = $item->link['type'] ?? 'none';

        // A link to an unpublished page disappears instead of leading to a 404,
        // unless it is a dropdown parent that still has children.
        if ($href === null && $type !== 'none' && $children === []) {
            return null;
        }

        return [
            'label' => $item->label,
            'href' => $href,
            'new_tab' => LinkResolver::opensNewTab($item->link),
            'style' => $item->style,
            'children' => $children,
        ];
    }
}
