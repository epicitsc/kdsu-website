<?php

namespace App\Blocks;

use App\Filament\Forms\LinkPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class IntroBlock extends Block
{
    public static int $order = 30;

    public static function name(): string
    {
        return 'intro';
    }

    public static function label(): string
    {
        return 'Intro (large heading + text)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-bars-3-bottom-left';
    }

    public static function fields(): array
    {
        return [
            static::headingField(required: true)->columnSpanFull(),
            Textarea::make('text')->rows(4)->maxLength(1500)->columnSpanFull(),
            TextInput::make('link_label')->label('Link text')->maxLength(80),
            LinkPicker::make('link')->columnSpanFull(),
        ];
    }
}
