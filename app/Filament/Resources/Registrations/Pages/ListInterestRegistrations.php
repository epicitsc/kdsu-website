<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Filament\Resources\Registrations\InterestRegistrationResource;
use App\Models\InterestRegistration;
use App\Services\RegistrationExporter;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class ListInterestRegistrations extends ListRecords
{
    protected static string $resource = InterestRegistrationResource::class;

    public function getSubheading(): ?string
    {
        return 'Everyone who used the "Register interest" form. Review suspicious entries, then download the list as an Excel sheet.';
    }

    public function getTabs(): array
    {
        $count = fn (string $status) => InterestRegistration::query()->where('status', $status)->count();

        return [
            'valid' => Tab::make('Valid')
                ->icon('heroicon-o-check-circle')
                ->badge($count('valid'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'valid')),
            'suspicious' => Tab::make('Suspicious')
                ->icon('heroicon-o-exclamation-triangle')
                ->badge($count('suspicious'))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'suspicious')),
            'blocked' => Tab::make('Blocked')
                ->icon('heroicon-o-no-symbol')
                ->badge($count('blocked'))
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'blocked')),
            'all' => Tab::make('All'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Download Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->visible(fn () => Gate::allows('export', InterestRegistration::class))
                ->modalHeading('Download the email list')
                ->modalDescription('The file opens in Excel, Google Sheets or Numbers.')
                ->modalSubmitActionLabel('Download')
                ->schema([
                    Radio::make('scope')
                        ->label('Which entries?')
                        ->options([
                            'valid' => 'Valid entries only (recommended)',
                            'valid_suspicious' => 'Valid and suspicious entries',
                            'current' => 'Exactly what is shown now (current tab, search and filters)',
                        ])
                        ->default('valid')
                        ->required(),
                    ToggleButtons::make('format')
                        ->options(['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV'])
                        ->default('xlsx')
                        ->inline()
                        ->required(),
                ])
                ->action(function (array $data) {
                    Gate::authorize('export', InterestRegistration::class);

                    $query = match ($data['scope']) {
                        'valid_suspicious' => InterestRegistration::query()->whereIn('status', ['valid', 'suspicious']),
                        'current' => $this->getFilteredSortedTableQuery() ?? InterestRegistration::query()->valid(),
                        default => InterestRegistration::query()->valid(),
                    };

                    return app(RegistrationExporter::class)->download(
                        $query,
                        $data['format'],
                        includeStatus: $data['scope'] !== 'valid',
                    );
                }),
        ];
    }
}
