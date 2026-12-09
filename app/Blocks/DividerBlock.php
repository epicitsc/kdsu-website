<?php

namespace App\Blocks;

use Filament\Forms\Components\Select;

class DividerBlock extends Block
{
    public static int $order = 160;

    public static function name(): string
    {
        return 'divider';
    }

    public static function label(): string
    {
        return 'Divider / spacer';
    }

    public static function icon(): string
    {
        return 'heroicon-o-minus';
    }

    public static function fields(): array
    {
        return [
            Select::make('style')->options(['line' => 'Thin line', 'brass' => 'Short brass line', 'space' => 'Empty space'])
                ->default('line')->native(false)->required(),
            Select::make('size')->label('Height')->options(['s' => 'Small', 'm' => 'Medium', 'l' => 'Large'])
                ->default('m')->native(false)->required(),
        ];
    }

    public static function summary(array $data): ?string
    {
        return $data['style'] ?? null;
    }
}
