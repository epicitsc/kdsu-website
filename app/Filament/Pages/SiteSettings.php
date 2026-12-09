<?php

namespace App\Filament\Pages;

use App\Filament\Forms\ImageField;
use App\Filament\Forms\LinkPicker;
use App\Filament\Support\SettingsPage;
use App\Models\Setting;
use App\Support\SiteData;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use UnitEnum;

class SiteSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Site settings';

    protected function settingKeys(): array
    {
        return [
            'site_name', 'site_tagline', 'logo', 'show_top_bar', 'show_language_switch', 'language_alt_label', 'language_alt_link',
            'footer_address', 'copyright', 'privacy_link', 'default_meta_description', 'hide_from_search',
            'turnstile_enabled', 'turnstile_site_key', 'turnstile_secret_key',
        ];
    }

    protected function defaults(): array
    {
        return ['show_top_bar' => true, 'show_language_switch' => true, 'hide_from_search' => true];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Name and logo')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('site_name')->label('Site name')->required()->maxLength(120),
                        TextInput::make('site_tagline')->label('Tagline under the name')->maxLength(160),
                        ImageField::make('logo', 'Logo (leave empty to use the emblem)')->columnSpanFull(),
                    ]),

                Section::make('Header')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Toggle::make('show_top_bar')->label('Show the small top bar')->helperText('The links in it are managed in Menus & links â†’ "Header â€“ top bar".'),
                        Toggle::make('show_language_switch')->label('Show the language switch (EN | à½¢à¾«à½¼à½„à¼‹à½)')->live(),
                        TextInput::make('language_alt_label')->label('Second language label')->default('à½¢à¾«à½¼à½„à¼‹à½')->maxLength(40)
                            ->visible(fn (Get $get) => (bool) $get('show_language_switch')),
                        LinkPicker::make('language_alt_link', 'Second language link')->columnSpanFull()
                            ->visible(fn (Get $get) => (bool) $get('show_language_switch')),
                    ]),

                Section::make('Footer')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Textarea::make('footer_address')->label('Address')->rows(3)->maxLength(400),
                        TextInput::make('copyright')->label('Copyright line')->maxLength(200)
                            ->helperText('Use {year} for the current year.'),
                        LinkPicker::make('privacy_link', 'Privacy page (linked under the register form)')->columnSpanFull(),
                    ]),

                Section::make('Search engines')
                    ->schema([
                        Toggle::make('hide_from_search')
                            ->label('Hide the whole site from search engines (pre-launch)')
                            ->helperText('Switch OFF at launch so Google can list the site.'),
                        Textarea::make('default_meta_description')->label('Default description for search results')->rows(2)->maxLength(300),
                    ]),

                Section::make('Extra bot protection (optional)')
                    ->description('Cloudflare Turnstile is a free, privacy-friendly check shown on the register form. Only needed if bots get through the built-in protection. Get keys at dash.cloudflare.com â†’ Turnstile.')
                    ->collapsed()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Toggle::make('turnstile_enabled')->label('Enable Turnstile')->columnSpanFull()->live(),
                        TextInput::make('turnstile_site_key')->label('Site key')->maxLength(200)
                            ->required(fn (Get $get) => (bool) $get('turnstile_enabled')),
                        TextInput::make('turnstile_secret_key')->label('Secret key')->password()->revealable()->maxLength(200)
                            ->placeholder(fn () => Setting::get('turnstile_secret_key') ? 'â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢ (saved â€“ leave empty to keep)' : null)
                            ->required(fn (Get $get) => (bool) $get('turnstile_enabled') && ! Setting::get('turnstile_secret_key')),
                    ]),
            ]);
    }

    protected function afterSave(): void
    {
        SiteData::flush();
    }
}
