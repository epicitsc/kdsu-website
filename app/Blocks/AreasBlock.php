<?php

namespace App\Blocks;

use App\Filament\Forms\LinkPicker;
use App\Models\Page;
use App\Support\Html;
use App\Support\LinkResolver;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * "Five fields" cards – any number of boxes, each optionally linking to its own page.
 */
class AreasBlock extends Block
{
    public static int $order = 40;

    public static function name(): string
    {
        return 'areas';
    }

    public static function label(): string
    {
        return 'Cards grid (e.g. areas of study)';
    }

    public static function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public static function fields(): array
    {
        return [
            static::eyebrowField(),
            static::headingField(),
            Repeater::make('items')
                ->label('Boxes')
                ->schema([
                    TextInput::make('title')->required()->maxLength(80),
                    TextInput::make('tag')->label('Status tag')->placeholder('Planned')->maxLength(40),
                    Textarea::make('description')->rows(2)->maxLength(300)->columnSpanFull(),
                    Select::make('size')
                        ->options([
                            'auto' => 'Automatic (recommended)',
                            'normal' => 'Normal',
                            'wide' => 'Wide',
                            'full' => 'Full width',
                        ])
                        ->default('auto')
                        ->native(false),
                    LinkPicker::make('link', 'Box links to')->columnSpanFull(),
                    Actions::make([
                        Action::make('createPage')
                            ->label('Create a page for this box')
                            ->icon('heroicon-o-document-plus')
                            ->color('gray')
                            ->size('sm')
                            ->visible(fn (Get $get) => blank($get('link.page_id')) || $get('link.type') !== 'page')
                            ->requiresConfirmation()
                            ->modalDescription('A new draft page with this title will be created and this box will link to it. You can then add content to the page and publish it.')
                            ->action(function (Get $get, Set $set) {
                                $title = trim((string) $get('title')) ?: 'New page';
                                $page = Page::create([
                                    'title' => $title,
                                    'slug' => page_unique_slug($title),
                                    'status' => 'draft',
                                    'blocks' => [],
                                ]);
                                $set('link.type', 'page');
                                $set('link.page_id', $page->id);

                                Notification::make()
                                    ->title("Draft page \"{$title}\" created")
                                    ->body('Save this page, then open Pages to add content and publish it.')
                                    ->success()
                                    ->send();
                            }),
                    ])->columnSpanFull(),
                ])
                ->columns(2)
                ->minItems(1)
                ->maxItems(12)
                ->reorderableWithDragAndDrop()
                ->collapsible()
                ->cloneable()
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->addActionLabel('Add box')
                ->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $items = array_values($data['items'] ?? []);
        $count = count($items);
        $remainder = $count % 3;

        // Automatic layout on a 6-column grid: rows of 3 normal boxes, with wide
        // boxes (2 per row) used first so that every row is filled neatly.
        $autoWide = match (true) {
            $count === 1 => 0,
            $remainder === 2 => 2,
            $remainder === 1 => 4,
            default => 0,
        };

        foreach ($items as $i => &$item) {
            $size = $item['size'] ?? 'auto';
            if ($size === 'auto') {
                $size = $count === 1 ? 'full' : ($i < $autoWide ? 'wide' : 'normal');
            }
            $item['class'] = match ($size) {
                'wide' => 'wide',
                'full' => 'full',
                default => '',
            };
            $item['num'] = Html::roman($i + 1).'.';
            $item['href'] = LinkResolver::href($item['link'] ?? null);
            $item['new_tab'] = LinkResolver::opensNewTab($item['link'] ?? null);
        }
        unset($item);

        $data['items'] = $items;

        return $data;
    }
}
