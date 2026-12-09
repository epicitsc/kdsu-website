<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Resources\News\NewsPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListNewsPosts extends ListRecords
{
    protected static string $resource = NewsPostResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New news post')->icon('heroicon-o-plus')];
    }
}
