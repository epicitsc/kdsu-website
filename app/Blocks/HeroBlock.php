<?php

namespace App\Blocks;

use App\Filament\Forms\Buttons;
use App\Filament\Forms\ImageField;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class HeroBlock extends Block
{
    public static int $order = 10;

    public static function name(): string
    {
        return 'hero';
    }

    public static function label(): string
    {
        return 'Hero (big banner with photo)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-photo';
    }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(required: true),
            Textarea::make('lead')->label('Introduction text')->rows(3)->maxLength(500)->columnSpanFull(),
            Buttons::make('buttons', [
                'white' => 'White (solid)',
                'ghost' => 'Outline',
            ], 3)->columnSpanFull(),
            ImageField::make('image'),
            ImageField::alt('image_alt'),
            TextInput::make('caption')->label('Photo caption')->maxLength(200)->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $data['image_url'] = media_url($data['image'] ?? null);

        return $data;
    }
}
