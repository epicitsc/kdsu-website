<?php

namespace App\Blocks;

use App\Models\NewsPost;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;

class LatestNewsBlock extends Block
{
    public static int $order = 70;

    public static function name(): string
    {
        return 'latest_news';
    }

    public static function label(): string
    {
        return 'News (latest or hand-picked posts)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-newspaper';
    }

    public static function fields(): array
    {
        return [
            static::headingField(),
            TextInput::make('all_label')->label('"All news" link text')->default('All news')->maxLength(60),
            ToggleButtons::make('mode')
                ->label('Show')
                ->options(['latest' => 'Latest posts', 'picked' => 'Hand-picked posts'])
                ->default('latest')
                ->inline()
                ->live()
                ->columnSpanFull(),
            Select::make('count')
                ->label('How many')
                ->options([2 => '2', 3 => '3', 4 => '4', 6 => '6'])
                ->default(2)
                ->native(false)
                ->visible(fn (Get $get) => $get('mode') !== 'picked'),
            Repeater::make('posts')
                ->label('Posts (drag to reorder)')
                ->simple(
                    Select::make('id')
                        ->options(fn () => NewsPost::query()->orderByDesc('published_on')->pluck('title', 'id')->all())
                        ->searchable()
                        ->required()
                )
                ->maxItems(6)
                ->reorderableWithDragAndDrop()
                ->addActionLabel('Add post')
                ->visible(fn (Get $get) => $get('mode') === 'picked')
                ->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        if (($data['mode'] ?? 'latest') === 'picked') {
            $ids = collect(is_array($data['posts'] ?? null) ? $data['posts'] : [])
                ->map(fn ($item) => (int) (is_array($item) ? ($item['id'] ?? 0) : $item))
                ->filter()->values();
            $posts = NewsPost::query()->published()->whereIn('id', $ids)->get()
                ->sortBy(fn (NewsPost $post) => $ids->search($post->id))->values();
        } else {
            $posts = NewsPost::query()->published()
                ->orderByDesc('published_on')->orderByDesc('id')
                ->limit(max(1, min(6, (int) ($data['count'] ?? 2))))->get();
        }

        $data['items'] = $posts;
        $data['cols'] = $posts->count() % 3 === 0 ? 3 : 2;

        return $data;
    }
}
