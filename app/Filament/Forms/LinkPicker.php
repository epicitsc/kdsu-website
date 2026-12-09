<?php

namespace App\Filament\Forms;

use App\Models\NewsPost;
use App\Models\Page;
use App\Rules\SafeUrl;
use App\Support\LinkResolver;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The one shared "Link picker" used everywhere (menus, buttons, cards).
 * Stores an array under $name: type + the field relevant for that type.
 */
class LinkPicker
{
    public static function make(string $name = 'link', string $label = 'Links to', bool $required = false): Fieldset
    {
        return Fieldset::make($label)
            ->statePath($name)
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                Select::make('type')
                    ->label('Link type')
                    ->options($required ? collect(LinkResolver::TYPES)->except('none')->all() : LinkResolver::TYPES)
                    ->default($required ? 'page' : 'none')
                    ->placeholder($required ? null : 'No link')
                    ->required($required)
                    ->native(false)
                    ->live(),

                Select::make('page_id')
                    ->label(fn (Get $get) => $get('type') === 'anchor' ? 'On page (leave empty for the current page)' : 'Page')
                    ->options(fn () => Page::query()->orderBy('title')->get()->mapWithKeys(
                        fn (Page $page) => [$page->id => $page->title.($page->isPublished() ? '' : ' (draft)')]
                    )->all())
                    ->searchable()
                    ->required(fn (Get $get) => $get('type') === 'page')
                    ->visible(fn (Get $get) => in_array($get('type'), ['page', 'anchor'], true)),

                Select::make('news_id')
                    ->label('News post')
                    ->options(fn () => NewsPost::query()->orderByDesc('published_on')->pluck('title', 'id')->all())
                    ->searchable()
                    ->required(fn (Get $get) => $get('type') === 'news')
                    ->visible(fn (Get $get) => $get('type') === 'news'),

                TextInput::make('anchor')
                    ->label('Section anchor')
                    ->helperText('The "Anchor ID" set in a block\'s Display options, e.g. register')
                    ->prefix('#')
                    ->maxLength(60)
                    ->regex(LinkResolver::ANCHOR_PATTERN)
                    ->validationMessages(['regex' => 'Use lowercase letters, numbers and dashes only.'])
                    ->required(fn (Get $get) => $get('type') === 'anchor')
                    ->visible(fn (Get $get) => $get('type') === 'anchor'),

                TextInput::make('url')
                    ->label('Web address')
                    ->placeholder('https://example.org/page')
                    ->helperText('Must start with https:// (or / for a path on this site).')
                    ->maxLength(500)
                    ->rules([new SafeUrl])
                    ->required(fn (Get $get) => $get('type') === 'url')
                    ->visible(fn (Get $get) => $get('type') === 'url'),

                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->maxLength(254)
                    ->required(fn (Get $get) => $get('type') === 'email')
                    ->visible(fn (Get $get) => $get('type') === 'email'),

                TextInput::make('phone')
                    ->label('Phone number')
                    ->tel()
                    ->regex('/^\+?[0-9 ()\-]{5,24}$/')
                    ->maxLength(24)
                    ->required(fn (Get $get) => $get('type') === 'phone')
                    ->visible(fn (Get $get) => $get('type') === 'phone'),

                Toggle::make('new_tab')
                    ->label('Open in a new tab')
                    ->inline(false)
                    ->visible(fn (Get $get) => in_array($get('type'), ['url', 'page', 'news'], true)),
            ]);
    }
}
