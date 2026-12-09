<?php

namespace App\Filament\Widgets;

use App\Models\InterestRegistration;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RegistrationsByCountry extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected static ?string $heading = 'Registrations by country';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => InterestRegistration::query()
                ->valid()
                ->selectRaw('country, COUNT(*) as total, MIN(id) as id')
                ->groupBy('country'))
            ->defaultSort('total', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('country'),
                TextColumn::make('total')->label('Registrations')->numeric()->sortable(),
            ])
            ->emptyStateHeading('No registrations yet');
    }

    public function getTableRecordKey(Model|array $record): string
    {
        return (string) (is_array($record) ? $record['country'] : $record->getAttribute('country'));
    }
}
