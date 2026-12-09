<?php

namespace App\Blocks;

use App\Rules\VideoUrl;
use App\Support\VideoEmbed;
use Filament\Forms\Components\TextInput;

class VideoBlock extends Block
{
    public static int $order = 140;

    public static function name(): string
    {
        return 'video';
    }

    public static function label(): string
    {
        return 'Video (YouTube or Vimeo)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-play-circle';
    }

    public static function fields(): array
    {
        return [
            static::headingField(),
            TextInput::make('url')->label('Video link')
                ->placeholder('https://www.youtube.com/watch?v=…')
                ->helperText('Paste a YouTube or Vimeo link. Other sites are not allowed for security.')
                ->required()->maxLength(300)->rules([new VideoUrl]),
            TextInput::make('caption')->maxLength(200)->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $data['embed'] = VideoEmbed::embedUrl($data['url'] ?? null);

        return $data;
    }
}
