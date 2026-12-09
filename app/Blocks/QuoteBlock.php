<?php

namespace App\Blocks;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Str;

class QuoteBlock extends Block
{
    public static int $order = 130;

    public static function name(): string
    {
        return 'quote';
    }

    public static function label(): string
    {
        return 'Quote';
    }

    public static function icon(): string
    {
        return 'heroicon-o-chat-bubble-bottom-center-text';
    }

    public static function fields(): array
    {
        return [
            Textarea::make('quote')->required()->rows(3)->maxLength(800)->columnSpanFull(),
            TextInput::make('attribution')->label('Who said it')->maxLength(120),
            TextInput::make('role')->label('Their role / source')->maxLength(160),
        ];
    }

    public static function summary(array $data): ?string
    {
        return isset($data['quote']) ? Str::limit((string) $data['quote'], 50) : null;
    }
}
