<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/** Repeater of buttons (label + style + link) used by several blocks. */
class Buttons
{
    /** @param array<string, string> $styles */
    public static function make(string $name = 'buttons', array $styles = [], int $max = 4): Repeater
    {
        $styles = $styles ?: [
            'deep' => 'Navy (solid)',
            'white' => 'White (for dark backgrounds)',
            'ghost' => 'Outline (for dark backgrounds)',
            'arrow' => 'Text link with arrow',
        ];

        return Repeater::make($name)
            ->label('Buttons')
            ->schema([
                TextInput::make('label')->required()->maxLength(60),
                Select::make('style')->options($styles)->default(array_key_first($styles))->required()->native(false),
                LinkPicker::make('link', 'Button links to', required: true)->columnSpanFull(),
            ])
            ->columns(2)
            ->maxItems($max)
            ->defaultItems(0)
            ->reorderableWithDragAndDrop()
            ->collapsible()
            ->cloneable()
            ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
            ->addActionLabel('Add button');
    }
}
