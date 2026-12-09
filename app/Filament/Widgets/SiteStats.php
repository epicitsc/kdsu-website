<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\News\NewsPostResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Registrations\InterestRegistrationResource;
use App\Models\InterestRegistration;
use App\Models\NewsPost;
use App\Models\Page;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SiteStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $newThisWeek = InterestRegistration::query()->valid()->where('created_at', '>=', now()->subWeek())->count();
        $suspicious = InterestRegistration::query()->where('status', 'suspicious')->count();

        return [
            Stat::make('Published pages', Page::query()->published()->count())
                ->description(Page::query()->where('status', 'draft')->count().' drafts')
                ->icon('heroicon-o-document-text')
                ->url(PageResource::getUrl()),
            Stat::make('News posts', NewsPost::query()->published()->count())
                ->description('published')
                ->icon('heroicon-o-newspaper')
                ->url(NewsPostResource::getUrl()),
            Stat::make('Interest registrations', InterestRegistration::query()->valid()->count())
                ->description("+{$newThisWeek} this week")
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->icon('heroicon-o-envelope-open')
                ->url(InterestRegistrationResource::getUrl()),
            Stat::make('To review', $suspicious)
                ->description('suspicious registrations')
                ->color($suspicious > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-exclamation-triangle')
                ->url(InterestRegistrationResource::getUrl(parameters: ['activeTab' => 'suspicious'])),
        ];
    }
}
