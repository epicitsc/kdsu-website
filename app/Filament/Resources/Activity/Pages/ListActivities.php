<?php

namespace App\Filament\Resources\Activity\Pages;

use App\Filament\Resources\Activity\ActivityResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    public function getSubheading(): ?string
    {
        return 'Who changed what and when, plus security events such as sign-ins, failed sign-ins and blocked bot submissions.';
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Everything'),
            'content' => Tab::make('Content changes')->modifyQueryUsing(fn (Builder $q) => $q->whereIn('log_name', ['content', 'registrations'])),
            'security' => Tab::make('Security events')->modifyQueryUsing(fn (Builder $q) => $q->where('log_name', 'security')),
        ];
    }
}
