<?php

namespace App\Filament\Resources\GlobalSections\Pages;

use App\Filament\Resources\GlobalSections\GlobalSectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGlobalSection extends EditRecord
{
    protected static string $resource = GlobalSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->modalDescription('Pages that use this global section will simply stop showing it.')];
    }
}
