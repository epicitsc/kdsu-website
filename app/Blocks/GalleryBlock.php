<?php

namespace App\Blocks;

use App\Filament\Forms\ImageField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class GalleryBlock extends Block
{
    public static int $order = 110;

    public static function name(): string
    {
        return 'gallery';
    }

    public static function label(): string
    {
        return 'Photo gallery';
    }

    public static function icon(): string
    {
        return 'heroicon-o-rectangle-group';
    }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(),
            Select::make('columns')->label('Photos per row (desktop)')
                ->options([2 => '2', 3 => '3', 4 => '4'])->default(3)->native(false),
            Repeater::make('images')
                ->label('Photos')
                ->schema([
                    ImageField::make('image')->required()->columnSpanFull(),
                    ImageField::alt('alt'),
                    TextInput::make('caption')->maxLength(200),
                ])
                ->columns(2)
                ->minItems(1)
                ->maxItems(40)
                ->grid(['default' => 1, 'lg' => 2])
                ->reorderableWithDragAndDrop()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['caption'] ?? $state['alt'] ?? null)
                ->addActionLabel('Add photo')
                ->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $data['images'] = collect(static::items($data['images'] ?? null))
            ->map(fn (array $img) => [...$img, 'url' => media_url($img['image'] ?? null)])
            ->filter(fn (array $img) => $img['url'] !== null)
            ->values()->all();

        return $data;
    }
}
