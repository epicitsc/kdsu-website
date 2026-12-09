<?php

namespace App\Filament\Resources\Menus;

use App\Filament\Forms\LinkPicker;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Models\Menu;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static ?string $navigationLabel = 'Menus & links';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    /** Placements that can only have one menu. */
    private const SINGLE = ['top', 'main', 'legal'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Menu')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')->label('Menu name (for admins)')->required()->maxLength(100),
                    Select::make('placement')
                        ->label('Shown in')
                        ->options(Menu::PLACEMENTS)
                        ->required()
                        ->native(false)
                        ->live()
                        ->rules([
                            fn (?Menu $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record) {
                                if (in_array($value, self::SINGLE, true) && Menu::query()->where('placement', $value)
                                    ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->exists()) {
                                    $fail('There is already a menu in this place. Edit that menu instead.');
                                }
                            },
                        ]),
                    TextInput::make('heading')
                        ->label('Column heading')
                        ->helperText('Shown above the links in the footer.')
                        ->maxLength(100)
                        ->visible(fn (Get $get) => $get('placement') === 'footer'),
                    Toggle::make('is_visible')->label('Visible on the site')->default(true)->inline(false),
                ]),

            Section::make('Menu items')
                ->description('Add, remove and drag items to reorder. Add "Dropdown items" under an item to create a sub-menu.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->relationship('items')
                        ->orderColumn('sort')
                        ->schema(self::itemSchema(withChildren: true))
                        ->columns(['default' => 1, 'md' => 3])
                        ->reorderableWithDragAndDrop()
                        ->collapsible()
                        ->collapsed(fn (string $operation) => $operation === 'edit')
                        ->cloneable()
                        ->itemLabel(fn (array $state): ?string => self::itemLabel($state))
                        ->addActionLabel('Add menu item')
                        ->defaultItems(0),
                ]),
        ]);
    }

    /** @return array<Component|Field> */
    private static function itemSchema(bool $withChildren): array
    {
        $schema = [
            TextInput::make('label')->required()->maxLength(100),
            ToggleButtons::make('style')
                ->options(['link' => 'Link', 'button' => 'Button'])
                ->default('link')
                ->inline()
                ->visible($withChildren),
            Toggle::make('is_visible')->label('Visible')->default(true)->inline(false),
            LinkPicker::make('link', 'Goes to')->columnSpanFull(),
        ];

        if ($withChildren) {
            $schema[] = Repeater::make('children')
                ->label('Dropdown items (optional)')
                ->relationship('children')
                ->orderColumn('sort')
                ->schema(self::itemSchema(withChildren: false))
                ->columns(['default' => 1, 'md' => 2])
                ->mutateRelationshipDataBeforeCreateUsing(function (array $data, CreateRecord|EditRecord $livewire): array {
                    // Dropdown items belong to the same menu as their parent item.
                    $data['menu_id'] = $livewire->getRecord()->getKey();

                    return $data;
                })
                ->reorderableWithDragAndDrop()
                ->collapsible()
                ->collapsed()
                ->itemLabel(fn (array $state): ?string => self::itemLabel($state))
                ->addActionLabel('Add dropdown item')
                ->defaultItems(0)
                ->columnSpanFull();
        }

        return $schema;
    }

    /** @param array<string, mixed> $state */
    private static function itemLabel(array $state): ?string
    {
        $label = $state['label'] ?? null;
        if (! $label) {
            return null;
        }

        return $label.(($state['is_visible'] ?? true) ? '' : ' (hidden)').(($state['style'] ?? '') === 'button' ? ' · button' : '');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->searchable()->weight('medium')
                    ->description(fn (Menu $record) => $record->heading),
                TextColumn::make('placement')->label('Shown in')->badge()
                    ->formatStateUsing(fn (string $state) => str(Menu::PLACEMENTS[$state] ?? $state)->before(' (')->toString()),
                TextColumn::make('all_items_count')->counts('allItems')->label('Items'),
                ToggleColumn::make('is_visible')->label('Visible'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('The menu and all its items will be deleted.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'create' => CreateMenu::route('/create'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
