<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Activity\ActivityResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

/** Recent security events – Admins only. */
class SecurityEvents extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    protected static ?string $heading = 'Recent security events';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Activity::query()->where('log_name', 'security')->latest())
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('created_at')->label('When')->since(),
                TextColumn::make('description')->label('Event')
                    ->formatStateUsing(fn (string $state, Activity $record) => ActivityResource::describe($record)),
                TextColumn::make('causer.name')->label('User')->placeholder('—'),
            ])
            ->emptyStateHeading('No security events');
    }
}
