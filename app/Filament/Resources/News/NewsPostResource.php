<?php

namespace App\Filament\Resources\News;

use App\Blocks\RichTextBlock;
use App\Filament\Forms\ImageField;
use App\Filament\Resources\News\Pages\CreateNewsPost;
use App\Filament\Resources\News\Pages\EditNewsPost;
use App\Filament\Resources\News\Pages\ListNewsPosts;
use App\Models\NewsPost;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class NewsPostResource extends Resource
{
    protected static ?string $model = NewsPost::class;

    protected static ?string $modelLabel = 'news post';

    protected static ?string $navigationLabel = 'News';

    protected static ?string $slug = 'news';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Article')->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation) {
                                if ($operation === 'create') {
                                    $set('slug', static::uniqueSlug((string) $state));
                                }
                            }),
                        Textarea::make('excerpt')
                            ->label('Short summary')
                            ->helperText('Shown in news lists and when the link is shared.')
                            ->rows(2)
                            ->maxLength(400),
                        RichTextBlock::editor('body', 'Full article'),
                    ]),
                    Section::make('Photos in the article')
                        ->description('Optional gallery shown below the article text.')
                        ->collapsible()
                        ->schema([
                            Repeater::make('gallery')
                                ->hiddenLabel()
                                ->schema([
                                    ImageField::make('image')->required()->columnSpanFull(),
                                    ImageField::alt('alt'),
                                    TextInput::make('caption')->maxLength(200),
                                ])
                                ->columns(2)
                                ->grid(['default' => 1, 'lg' => 2])
                                ->maxItems(30)
                                ->defaultItems(0)
                                ->reorderableWithDragAndDrop()
                                ->collapsible()
                                ->addActionLabel('Add photo'),
                        ]),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                Group::make([
                    Section::make('Publishing')->schema([
                        ToggleButtons::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->colors(['draft' => 'gray', 'published' => 'success'])
                            ->default('draft')
                            ->inline()
                            ->required(),
                        DatePicker::make('published_on')
                            ->label('Date')
                            ->native(false)
                            ->displayFormat('j F Y')
                            ->default(now())
                            ->required(),
                        TextInput::make('date_label')
                            ->label('Show date as (optional)')
                            ->placeholder('e.g. May 2025')
                            ->helperText('Leave empty to show the full date.')
                            ->maxLength(60),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->prefix('/news/')
                            ->required()
                            ->maxLength(140)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->validationMessages(['regex' => 'Use lowercase letters, numbers and single dashes only.'])
                            ->unique(ignoreRecord: true),
                    ]),
                    Section::make('Cover photo')->schema([
                        ImageField::make('cover_image', 'Cover photo'),
                        ImageField::alt('cover_alt', required: false),
                    ]),
                ])->columnSpan(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_on', 'desc')
            ->columns([
                ImageColumn::make('cover_image')->label('')->disk('public')->imageHeight(48)->extraImgAttributes(['alt' => '']),
                TextColumn::make('title')->searchable()->sortable()->wrap()->weight('medium'),
                TextColumn::make('published_on')->label('Date')->date('j M Y')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => $state === 'published' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
                TrashedFilter::make()->label('Deleted posts'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (NewsPost $record) => $record->url())
                    ->openUrlInNewTab()
                    ->hidden(fn (NewsPost $record) => $record->trashed()),
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make()->label('Move to trash'),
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

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'news';
        $slug = $base;
        $i = 2;
        while (NewsPost::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsPosts::route('/'),
            'create' => CreateNewsPost::route('/create'),
            'edit' => EditNewsPost::route('/{record}/edit'),
        ];
    }
}
