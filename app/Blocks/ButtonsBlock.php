<?php

namespace App\Blocks;

use App\Filament\Forms\Buttons;
use Filament\Forms\Components\ToggleButtons;

class ButtonsBlock extends Block
{
    public static int $order = 120;

    public static function name(): string
    {
        return 'buttons';
    }

    public static function label(): string
    {
        return 'Buttons row';
    }

    public static function icon(): string
    {
        return 'heroicon-o-cursor-arrow-rays';
    }

    public static function fields(): array
    {
        return [
            Buttons::make('buttons', [], 6)->minItems(1)->columnSpanFull(),
            ToggleButtons::make('align')->label('Alignment')
                ->options(['left' => 'Left', 'center' => 'Centre'])->default('left')->inline(),
        ];
    }

    public static function summary(array $data): ?string
    {
        return collect(static::items($data['buttons'] ?? null))->pluck('label')->filter()->implode(', ') ?: null;
    }
}
