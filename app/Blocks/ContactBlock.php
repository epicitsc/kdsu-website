<?php

namespace App\Blocks;

use App\Filament\Forms\LinkPicker;
use App\Support\LinkResolver;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class ContactBlock extends Block
{
    public static int $order = 170;

    public static function name(): string
    {
        return 'contact';
    }

    public static function label(): string
    {
        return 'Contact details';
    }

    public static function icon(): string
    {
        return 'heroicon-o-phone';
    }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(),
            Textarea::make('intro')->rows(2)->maxLength(500)->columnSpanFull(),
            Repeater::make('items')
                ->label('Details')
                ->schema([
                    TextInput::make('label')->required()->maxLength(60)->placeholder('Email'),
                    TextInput::make('value')->required()->maxLength(200)->placeholder('info@example.org'),
                    LinkPicker::make('link', 'Make it a link')->columnSpanFull(),
                ])
                ->columns(2)
                ->minItems(1)
                ->maxItems(12)
                ->reorderableWithDragAndDrop()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                ->addActionLabel('Add detail')
                ->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $data['items'] = collect(static::items($data['items'] ?? null))->map(fn (array $item) => [
            ...$item,
            'href' => LinkResolver::href($item['link'] ?? null),
            'new_tab' => LinkResolver::opensNewTab($item['link'] ?? null),
        ])->all();

        return $data;
    }
}
