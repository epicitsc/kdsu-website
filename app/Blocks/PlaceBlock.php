<?php

namespace App\Blocks;

use App\Filament\Forms\ImageField;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class PlaceBlock extends Block
{
    public static int $order = 50;

    public static function name(): string
    {
        return 'place';
    }

    public static function label(): string
    {
        return 'Photo with info card';
    }

    public static function icon(): string
    {
        return 'heroicon-o-map-pin';
    }

    public static function fields(): array
    {
        return [
            ImageField::make('image'),
            ImageField::alt('image_alt'),
            TextInput::make('caption')->label('Photo caption')->maxLength(200)->columnSpanFull(),
            static::eyebrowField(),
            static::headingField(),
            Textarea::make('text')->rows(3)->maxLength(800)->columnSpanFull(),
            Repeater::make('rows')
                ->label('Detail rows')
                ->schema([
                    TextInput::make('label')->required()->maxLength(60),
                    TextInput::make('value')->required()->maxLength(120),
                ])
                ->columns(2)
                ->maxItems(10)
                ->defaultItems(0)
                ->reorderableWithDragAndDrop()
                ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                ->addActionLabel('Add row')
                ->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $data['image_url'] = media_url($data['image'] ?? null);

        return $data;
    }
}
