<?php

namespace App\Filament\Resources\Activity;

use App\Filament\Resources\Activity\Pages\ListActivities;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $modelLabel = 'activity';

    protected static ?string $pluralModelLabel = 'activity log';

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?string $slug = 'activity-log';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, H:i:s')->sortable(),
                TextColumn::make('log_name')->label('Type')->badge()
                    ->color(fn (?string $state) => $state === 'security' ? 'warning' : 'gray'),
                TextColumn::make('description')->label('What')->searchable()->wrap()
                    ->formatStateUsing(fn (string $state, Activity $record) => static::describe($record)),
                TextColumn::make('causer.name')->label('By')->placeholder('Visitor / system'),
                TextColumn::make('changes_summary')
                    ->label('Details')
                    ->state(fn (Activity $record) => static::details($record))
                    ->wrap()
                    ->limit(160),
            ])
            ->filters([
                SelectFilter::make('log_name')->label('Type')->options([
                    'content' => 'Content',
                    'registrations' => 'Registrations',
                    'security' => 'Security',
                ]),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function describe(Activity $activity): string
    {
        if ($activity->log_name === 'security') {
            return Str::headline(str_replace('.', ' ', $activity->description));
        }

        $subject = class_basename((string) $activity->subject_type);

        return Str::headline($subject).' '.$activity->description;
    }

    public static function details(Activity $activity): string
    {
        $props = $activity->properties?->toArray() ?? [];
        if ($activity->log_name === 'security') {
            unset($props['event'], $props['ip']);

            return collect($props)->map(fn ($v, $k) => $k.': '.(is_array($v) ? implode(', ', $v) : $v))->implode(' · ');
        }

        $new = is_array($props['attributes'] ?? null) ? $props['attributes'] : [];

        return collect($new)->map(fn ($v, $k) => $k.': '.(is_scalar($v) ? Str::limit((string) $v, 40) : '…'))->implode(' · ');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListActivities::route('/')];
    }
}
