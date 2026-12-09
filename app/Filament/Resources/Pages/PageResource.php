<?php

namespace App\Filament\Resources\Pages;

use App\Blocks\BlockRegistry;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page details')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(160)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Set $set, ?string $state, string $operation) {
                            if ($operation === 'create') {
                                $set('slug', page_unique_slug((string) $state));
                            }
                        }),
                    TextInput::make('slug')
                        ->label('Web address')
                        ->prefix(url('/').'/')
                        ->helperText('Lowercase letters, numbers and dashes.')
                        ->required()
                        ->maxLength(120)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->validationMessages(['regex' => 'Use lowercase letters, numbers and single dashes only.'])
                        ->notIn(Page::RESERVED_SLUGS)
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(fn (?string $state) => Str::lower((string) $state)),
                    ToggleButtons::make('status')
                        ->options(Page::STATUSES)
                        ->colors(['draft' => 'gray', 'published' => 'success'])
                        ->icons(['draft' => 'heroicon-o-pencil', 'published' => 'heroicon-o-globe-alt'])
                        ->default('draft')
                        ->inline()
                        ->required(),
                    Toggle::make('is_home')
                        ->label('This is the home page')
                        ->helperText('Only one page can be the home page.')
                        ->inline(false),
                ]),

            Section::make('Page content')
                ->description('Build the page from blocks. Use "Add block" to insert, drag the handle to reorder, and the icons on each block to duplicate, collapse or delete it.')
                ->columnSpanFull()
                ->schema([
                    Builder::make('blocks')
                        ->hiddenLabel()
                        ->blocks(BlockRegistry::builderBlocks())
                        ->collapsible()
                        ->collapsed(fn (string $operation) => $operation === 'edit')
                        ->cloneable()
                        ->reorderableWithDragAndDrop()
                        ->blockNumbers(false)
                        ->blockPickerColumns(['default' => 1, 'md' => 2])
                        ->blockPickerWidth('3xl')
                        ->addActionLabel('Add block')
                        ->addBetweenActionLabel('Insert block here')
                        ->default([]),
                ]),

            Section::make('Search engines')
                ->description('Optional: how this page appears in Google and when shared.')
                ->collapsed()
                ->columnSpanFull()
                ->schema([
                    Textarea::make('meta_description')
                        ->label('Short description')
                        ->rows(2)
                        ->maxLength(300),
                    Toggle::make('noindex')->label('Hide this page from search engines'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Page $record) => $record->is_home ? 'Home page' : '/'.$record->slug),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Page::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'published' ? 'success' : 'gray'),
                IconColumn::make('is_home')->label('Home')->boolean()->trueIcon('heroicon-s-home')->falseIcon(''),
                TextColumn::make('updated_at')->label('Last edited')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Page::STATUSES),
                TrashedFilter::make()->label('Deleted pages'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Page $record) => $record->url())
                    ->openUrlInNewTab()
                    ->hidden(fn (Page $record) => $record->trashed()),
                EditAction::make(),
                ActionGroup::make([
                    ReplicateAction::make()
                        ->label('Duplicate')
                        ->excludeAttributes(['is_home'])
                        ->beforeReplicaSaved(function (Page $replica) {
                            $replica->title = $replica->title.' (copy)';
                            $replica->slug = page_unique_slug($replica->title);
                            $replica->status = 'draft';
                            $replica->is_home = false;
                        })
                        ->successNotificationTitle('Page duplicated as a draft'),
                    DeleteAction::make()->label('Move to trash')
                        ->modalDescription('The page will be moved to the trash. You can restore it later from "Deleted pages".'),
                    RestoreAction::make(),
                    ForceDeleteAction::make()->label('Delete permanently'),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Move to trash'),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make()->label('Delete permanently'),
                ]),
            ]);
    }

    public static function getRecordRouteBindingEloquentQuery(): EloquentBuilder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
