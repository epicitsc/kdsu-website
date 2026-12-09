<?php

namespace App\Blocks;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;

class RichTextBlock extends Block
{
    public static int $order = 90;

    public static function name(): string
    {
        return 'rich_text';
    }

    public static function label(): string
    {
        return 'Text (formatted paragraphs)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-document-text';
    }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(),
            static::editor('content_html', 'Text')->required()->columnSpanFull(),
            Select::make('width')->label('Text width')
                ->options(['narrow' => 'Narrow (easy reading)', 'wide' => 'Wide'])
                ->default('narrow')->native(false),
        ];
    }

    /** Rich-text editor without file attachments; content is purified on save and render. */
    public static function editor(string $name, string $label): RichEditor
    {
        return RichEditor::make($name)
            ->label($label)
            ->toolbarButtons([
                'bold', 'italic', 'underline', 'strike', 'link',
                'h2', 'h3', 'blockquote', 'bulletList', 'orderedList',
                'undo', 'redo',
            ])
            ->maxLength(20000);
    }
}
