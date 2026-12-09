<?php

namespace App\Filament\Resources\GlobalSections;

use App\Blocks\BlockRegistry;
use App\Filament\Resources\GlobalSections\Pages\CreateGlobalSection;
use App\Filament\Resources\GlobalSections\Pages\EditGlobalSection;
use App\Filament\Resources\GlobalSections\Pages\ListGlobalSections;
use App\Models\GlobalSection;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class GlobalSectionResource extends Resource
{
    protected static ?string $model = GlobalSection::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->description('A global section is edited once here and can be inserted on any page with the "Global section" block.')
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    Builder::make('blocks')
                        ->label('Blocks in this section')
                        ->blocks(BlockRegistry::builderBlocks(except: ['global_section']))
                        ->minItems(1)
                        ->maxItems(5)
                        ->collapsible()
                        ->cloneable()
                        ->reorderableWithDragAndDrop()
                        ->blockNumbers(false)
                        ->blockPickerColumns(['default' => 1, 'md' => 2])
                        ->blockPickerWidth('3xl')
                        ->addActionLabel('Add block'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('medium'),
                TextColumn::make('used_on')
                    ->label('Used on')
                    ->state(fn (GlobalSection $record) => static::usedOn($record) ?: '—'),
                TextColumn::make('updated_at')->label('Last edited')->since(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function usedOn(GlobalSection $section): string
    {
        return Page::query()->get(['title', 'blocks'])
            ->filter(fn (Page $page) => collect($page->blocks ?? [])->contains(
                fn ($b) => ($b['type'] ?? null) === 'global_section' && (int) ($b['data']['section_id'] ?? 0) === $section->id
            ))
            ->pluck('title')->implode(', ');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGlobalSections::route('/'),
            'create' => CreateGlobalSection::route('/create'),
            'edit' => EditGlobalSection::route('/{record}/edit'),
        ];
    }
}
