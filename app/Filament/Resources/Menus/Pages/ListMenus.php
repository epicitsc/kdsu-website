<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Resources\Menus\MenuResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    public function getSubheading(): ?string
    {
        return 'Drag menus to change the order of the footer columns. Open a menu to add, remove or reorder its links.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New menu / footer column')->icon('heroicon-o-plus')];
    }
}
