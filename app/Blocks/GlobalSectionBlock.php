<?php

namespace App\Blocks;

use App\Models\GlobalSection;
use Filament\Forms\Components\Select;

/**
 * Inserts a reusable "Global section". Edit it once (Global sections screen) and
 * every page that uses it updates.
 */
class GlobalSectionBlock extends Block
{
    public static int $order = 200;

    public static function name(): string
    {
        return 'global_section';
    }

    public static function label(): string
    {
        return 'Global section (reusable)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-globe-alt';
    }

    public static function fields(): array
    {
        return [
            Select::make('section_id')
                ->label('Global section')
                ->helperText('Edit global sections under Content → Global sections.')
                ->options(fn () => GlobalSection::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->required()
                ->columnSpanFull(),
        ];
    }

    public static function summary(array $data): ?string
    {
        $id = $data['section_id'] ?? null;

        return $id ? GlobalSection::query()->whereKey($id)->value('name') : null;
    }

    public static function prepare(array $data): array
    {
        $section = GlobalSection::query()->find($data['section_id'] ?? 0);
        // Nested global sections are never rendered (prevents loops).
        $data['blocks'] = collect(static::items($section?->blocks))
            ->reject(fn (array $block) => ($block['type'] ?? null) === 'global_section')
            ->values()->all();

        return $data;
    }
}
