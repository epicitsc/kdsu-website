<?php

namespace App\Filament\Resources\GlobalSections\Pages;

use App\Filament\Resources\GlobalSections\GlobalSectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGlobalSections extends ListRecords
{
    protected static string $resource = GlobalSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New global section')->icon('heroicon-o-plus')];
    }
}
