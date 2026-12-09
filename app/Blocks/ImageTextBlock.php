<?php

namespace App\Blocks;

use App\Filament\Forms\Buttons;
use App\Filament\Forms\ImageField;
use Filament\Forms\Components\ToggleButtons;

class ImageTextBlock extends Block
{
    public static int $order = 100;

    public static function name(): string
    {
        return 'image_text';
    }

    public static function label(): string
    {
        return 'Image + text side by side';
    }

    public static function icon(): string
    {
        return 'heroicon-o-view-columns';
    }

    public static function fields(): array
    {
        return [
            ImageField::make('image')->required(),
            ImageField::alt('image_alt'),
            ToggleButtons::make('image_position')->label('Image on the')
                ->options(['left' => 'Left', 'right' => 'Right'])->default('left')->inline(),
            static::eyebrowField(),
            static::headingField()->columnSpanFull(),
            RichTextBlock::editor('text_html', 'Text')->columnSpanFull(),
            Buttons::make()->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $data['image_url'] = media_url($data['image'] ?? null);

        return $data;
    }
}
