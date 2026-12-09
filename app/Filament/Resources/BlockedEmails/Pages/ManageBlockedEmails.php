<?php

namespace App\Filament\Resources\BlockedEmails\Pages;

use App\Filament\Resources\BlockedEmails\BlockedEmailResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBlockedEmails extends ManageRecords
{
    protected static string $resource = BlockedEmailResource::class;

    public function getSubheading(): ?string
    {
        return 'Sign-ups from these addresses or domains are refused. Temporary/disposable email services are blocked automatically.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Block an address or domain')->icon('heroicon-o-plus')];
    }
}
