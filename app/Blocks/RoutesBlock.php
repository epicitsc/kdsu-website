<?php

namespace App\Blocks;

use App\Filament\Forms\LinkPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class RoutesBlock extends Block
{
    public static int $order = 60;

    public static function name(): string
    {
        return 'routes';
    }

    public static function label(): string
    {
        return 'Link list (large links with arrows)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-arrow-right-circle';
    }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(),
            Repeater::make('items')
                ->label('Links')
                ->schema([
                    TextInput::make('title')->required()->maxLength(80),
                    Textarea::make('text')->rows(2)->maxLength(250),
                    LinkPicker::make('link', 'Goes to')->columnSpanFull(),
                ])
                ->columns(2)
                ->minItems(1)
                ->maxItems(12)
                ->reorderableWithDragAndDrop()
                ->collapsible()
                ->cloneable()
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->addActionLabel('Add link')
                ->columnSpanFull(),
        ];
    }
}
