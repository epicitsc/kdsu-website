<?php

namespace App\Blocks;

use App\Support\LinkResolver;
use Filament\Forms\Components\Builder\Block as BuilderBlock;
use Illuminate\Support\Facades\File;
use ReflectionClass;

/**
 * Discovers every Block subclass in app/Blocks automatically.
 */
class BlockRegistry
{
    /** @var array<string, class-string<Block>>|null */
    private static ?array $blocks = null;

    /** @return array<string, class-string<Block>> */
    public static function all(): array
    {
        if (self::$blocks !== null) {
            return self::$blocks;
        }

        $found = [];
        foreach (File::files(app_path('Blocks')) as $file) {
            $class = 'App\\Blocks\\'.$file->getFilenameWithoutExtension();
            if (! class_exists($class) || ! is_subclass_of($class, Block::class)) {
                continue;
            }
            if ((new ReflectionClass($class))->isAbstract()) {
                continue;
            }
            $found[$class::name()] = $class;
        }

        uasort($found, fn (string $a, string $b) => $a::$order <=> $b::$order);

        return self::$blocks = $found;
    }

    /** @return class-string<Block>|null */
    public static function get(string $name): ?string
    {
        return static::all()[$name] ?? null;
    }

    /** Blocks that keep the original landing-page look (their own spacing). */
    public const DESIGN_BLOCKS = ['hero', 'facts', 'intro', 'areas', 'place', 'routes', 'latest_news', 'cta'];

    /**
     * Prepare stored blocks for rendering. Display options are whitelisted here,
     * so nothing user-entered ever reaches a class or id attribute unchecked.
     *
     * @param  array<int, mixed>  $blocks
     * @return list<array{type: string, view: string, data: array<string, mixed>, classes: string, anchor: ?string, uid: string}>
     */
    public static function renderables(array $blocks, string $prefix = 'b'): array
    {
        $out = [];
        $heroSeen = false;

        foreach (array_values($blocks) as $i => $block) {
            if (! is_array($block)) {
                continue;
            }
            $type = (string) ($block['type'] ?? '');
            $class = static::get($type);
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            if (! $class || ($data['visible'] ?? true) === false) {
                continue;
            }

            $data = $class::prepare($data);

            if ($type === 'hero') {
                $data['_h1'] = ! $heroSeen;
                $heroSeen = true;
            }

            $bg = in_array($data['background'] ?? 'default', ['light', 'soft', 'sand', 'deep'], true) ? $data['background'] : 'default';
            $spacing = in_array($data['spacing'] ?? 'normal', ['compact', 'spacious'], true) ? $data['spacing'] : 'normal';
            $textSize = in_array($data['text_size'] ?? 'normal', ['s', 'l', 'xl'], true) ? $data['text_size'] : null;
            $anchor = isset($data['anchor']) && preg_match(LinkResolver::ANCHOR_PATTERN, (string) $data['anchor'])
                ? (string) $data['anchor'] : null;

            $classes = implode(' ', array_filter([
                'blk',
                'blk-'.str_replace('_', '-', $type),
                'bg-'.$bg,
                'sp-'.$spacing,
                $textSize ? 'ts-'.$textSize : null,
                in_array($type, self::DESIGN_BLOCKS, true) ? null : 'generic',
                ($data['hide_on_mobile'] ?? false) ? 'hide-sm' : null,
            ]));

            $out[] = [
                'type' => $type,
                'view' => $class::view(),
                'data' => $data,
                'classes' => $classes,
                'anchor' => $anchor,
                'uid' => $prefix.$i,
            ];
        }

        return $out;
    }

    /** @param array<int, mixed> $blocks */
    public static function hasHero(array $blocks): bool
    {
        foreach ($blocks as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'hero' && (($block['data']['visible'] ?? true) !== false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $except
     * @return list<BuilderBlock>
     */
    public static function builderBlocks(array $except = []): array
    {
        $blocks = [];
        foreach (static::all() as $name => $class) {
            if (! in_array($name, $except, true)) {
                $blocks[] = $class::builderBlock();
            }
        }

        return $blocks;
    }
}
