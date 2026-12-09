<?php

namespace App\Filament\Resources\BlockedEmails;

use App\Filament\Resources\BlockedEmails\Pages\ManageBlockedEmails;
use App\Models\BlockedEmail;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BlockedEmailResource extends Resource
{
    protected static ?string $model = BlockedEmail::class;

    protected static ?string $modelLabel = 'blocked address';

    protected static ?string $navigationLabel = 'Blocklist';

    protected static ?string $slug = 'blocklist';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    protected static string|UnitEnum|null $navigationGroup = 'Registrations';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('pattern')
                ->label('Email address or domain')
                ->placeholder('spammer@example.com  or  @spam-domain.com')
                ->helperText('Enter a full email address, or @domain.com to block everyone at that domain.')
                ->required()
                ->maxLength(254)
                ->regex('/^([a-z0-9._%+\-]+)?@?[a-z0-9.\-]+\.[a-z]{2,}$/i')
                ->validationMessages(['regex' => 'Enter an email address or a domain such as @example.com.'])
                ->unique(ignoreRecord: true),
            TextInput::make('note')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('pattern')->label('Blocked')->searchable()->weight('medium'),
                TextColumn::make('note')->placeholder('—')->wrap(),
                TextColumn::make('created_at')->label('Added')->since(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->label('Unblock')])
            ->toolbarActions([DeleteBulkAction::make()->label('Unblock selected')]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBlockedEmails::route('/')];
    }
}
