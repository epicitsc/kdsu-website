<?php

namespace App\Blocks;

use App\Filament\Forms\LinkPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

class FactsBlock extends Block
{
    public static int $order = 20;

    public static function name(): string
    {
        return 'facts';
    }

    public static function label(): string
    {
        return 'Key facts (row of figures)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-queue-list';
    }

    public static function fields(): array
    {
        return [
            TextInput::make('aria_label')->label('Section name (for screen readers)')->maxLength(100)->columnSpanFull(),
            Repeater::make('items')
                ->label('Facts')
                ->schema([
                    TextInput::make('label')->label('Small label')->required()->maxLength(60),
                    TextInput::make('value')->label('Main figure / text')->required()->maxLength(80),
                    TextInput::make('note_link_label')->label('Note link text (optional)')->maxLength(60),
                    TextInput::make('note')->label('Note text')->maxLength(160),
                    LinkPicker::make('note_link', 'Note link goes to')->columnSpanFull(),
                ])
                ->columns(2)
                ->minItems(1)
                ->maxItems(8)
                ->reorderableWithDragAndDrop()
                ->collapsible()
                ->cloneable()
                ->itemLabel(fn (array $state): string => trim(($state['label'] ?? '').' – '.($state['value'] ?? ''), ' –'))
                ->addActionLabel('Add fact')
                ->columnSpanFull(),
        ];
    }

    public static function summary(array $data): ?string
    {
        return count($data['items'] ?? []).' facts';
    }
}
