<?php

namespace App\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

class FaqBlock extends Block
{
    public static int $order = 150;

    public static function name(): string
    {
        return 'faq';
    }

    public static function label(): string
    {
        return 'Questions & answers (accordion)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-question-mark-circle';
    }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(),
            Repeater::make('items')
                ->label('Questions')
                ->schema([
                    TextInput::make('question')->required()->maxLength(200)->columnSpanFull(),
                    RichTextBlock::editor('answer_html', 'Answer')->required()->columnSpanFull(),
                ])
                ->minItems(1)
                ->maxItems(40)
                ->reorderableWithDragAndDrop()
                ->collapsible()
                ->cloneable()
                ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                ->addActionLabel('Add question')
                ->columnSpanFull(),
        ];
    }
}
