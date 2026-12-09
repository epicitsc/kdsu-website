<?php

namespace App\Filament\Resources\Registrations;

use App\Filament\Resources\Registrations\Pages\ListInterestRegistrations;
use App\Models\BlockedEmail;
use App\Models\InterestRegistration;
use App\Services\RegistrationExporter;
use App\Support\Countries;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use UnitEnum;

class InterestRegistrationResource extends Resource
{
    protected static ?string $model = InterestRegistration::class;

    protected static ?string $modelLabel = 'registration';

    protected static ?string $navigationLabel = 'Interest registrations';

    protected static ?string $slug = 'registrations';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    protected static string|UnitEnum|null $navigationGroup = 'Registrations';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = InterestRegistration::query()->where('status', 'suspicious')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Suspicious entries to review';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->searchable()->sortable()->copyable()->weight('medium'),
                TextColumn::make('country')->searchable()->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => InterestRegistration::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'valid' => 'success',
                        'suspicious' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('flag_reason')->label('Why flagged')->wrap()->toggleable()->placeholder('—'),
                TextColumn::make('source')->label('Form on page')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Registered')->dateTime('j M Y, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('country')->options(Countries::options())->multiple()->searchable(),
                Filter::make('registered')
                    ->schema([
                        DatePicker::make('from')->label('Registered from')->native(false),
                        DatePicker::make('until')->label('Registered until')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['from'] ?? null) ? 'From '.$data['from'] : null,
                        ($data['until'] ?? null) ? 'Until '.$data['until'] : null,
                    ])),
            ])
            ->recordActions([
                Action::make('markValid')
                    ->label('Mark valid')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (InterestRegistration $record) => $record->status !== 'valid')
                    ->authorize('update')
                    ->action(fn (InterestRegistration $record) => $record->update(['status' => 'valid', 'flag_reason' => null])),
                ActionGroup::make([
                    static::blockAction(),
                    DeleteAction::make()->modalDescription('Permanently delete this registration (for example after an unsubscribe request).'),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('exportSelected')
                        ->label('Download selected (Excel)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(fn (Collection $records) => app(RegistrationExporter::class)->download(
                            InterestRegistration::query()->whereKey($records->modelKeys()), 'xlsx', true
                        ))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('markValid')
                        ->label('Mark valid')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (Collection $records): void {
                            // foreach, not each(): each() stops early if a callback returns false.
                            foreach ($records as $record) {
                                $record->update(['status' => 'valid', 'flag_reason' => null]);
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('block')
                        ->label('Mark blocked')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            foreach ($records as $record) {
                                $record->update(['status' => 'blocked']);
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function blockAction(): Action
    {
        return Action::make('block')
            ->label('Block')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->visible(fn (InterestRegistration $record) => $record->status !== 'blocked')
            ->authorize('update')
            ->schema([
                Toggle::make('add_email')->label('Also add this email to the blocklist')->default(true),
                Toggle::make('add_domain')->label('Block the whole email domain (everyone @ this domain)')
                    ->helperText('Only for spam domains. Never block common providers like gmail.com.'),
            ])
            ->modalDescription('Blocked entries are excluded from downloads, and future sign-ups from the blocklist are refused.')
            ->action(function (InterestRegistration $record, array $data) {
                $record->update(['status' => 'blocked']);
                if ($data['add_email'] ?? false) {
                    BlockedEmail::query()->firstOrCreate(['pattern' => Str::lower($record->email)], ['note' => 'Blocked from registrations']);
                }
                if ($data['add_domain'] ?? false) {
                    BlockedEmail::query()->firstOrCreate(['pattern' => '@'.Str::after(Str::lower($record->email), '@')], ['note' => 'Domain blocked from registrations']);
                }
                Notification::make()->title('Registration blocked')->success()->send();
            });
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInterestRegistrations::route('/'),
        ];
    }
}
