<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsPostResource;
use App\Models\NewsPost;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsPost extends EditRecord
{
    protected static string $resource = NewsPostResource::class;

    protected function getHeaderActions(): array
    {
        /** @var NewsPost $post */
        $post = $this->getRecord();

        return [
            Action::make('view')
                ->label($post->isPublished() ? 'View on site' : 'Preview draft')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn () => $post->url())
                ->openUrlInNewTab(),
            DeleteAction::make()->label('Move to trash'),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
