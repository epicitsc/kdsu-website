<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\News\NewsPostResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Registrations\InterestRegistrationResource;
use App\Models\Page;
use Filament\Widgets\Widget;

class QuickActions extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.quick-actions';

    /** @return list<array{label: string, description: string, icon: string, url: string, external?: bool}> */
    public function getLinks(): array
    {
        $home = Page::query()->where('is_home', true)->first();

        return array_values(array_filter([
            $home ? [
                'label' => 'Edit the home page',
                'description' => 'Change text, photos, facts, fields and news on the front page',
                'icon' => 'heroicon-o-home',
                'url' => PageResource::getUrl('edit', ['record' => $home]),
            ] : null,
            [
                'label' => 'Add a news post',
                'description' => 'Publish progress updates with photos',
                'icon' => 'heroicon-o-newspaper',
                'url' => NewsPostResource::getUrl('create'),
            ],
            [
                'label' => 'Create a page',
                'description' => 'Build a new page from ready-made blocks',
                'icon' => 'heroicon-o-document-plus',
                'url' => PageResource::getUrl('create'),
            ],
            [
                'label' => 'Menus & links',
                'description' => 'Add, remove or reorder menu and footer links',
                'icon' => 'heroicon-o-bars-3',
                'url' => MenuResource::getUrl(),
            ],
            [
                'label' => 'Download the email list',
                'description' => 'Interest registrations as an Excel sheet',
                'icon' => 'heroicon-o-arrow-down-tray',
                'url' => InterestRegistrationResource::getUrl(),
            ],
            [
                'label' => 'View the website',
                'description' => 'Opens in a new tab',
                'icon' => 'heroicon-o-arrow-top-right-on-square',
                'url' => url('/'),
                'external' => true,
            ],
        ]));
    }
}
