<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Users';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->maxLength(254)->unique(ignoreRecord: true),
                    ToggleButtons::make('role')
                        ->options(User::ROLES)
                        ->icons([User::ROLE_ADMIN => 'heroicon-o-shield-check', User::ROLE_EDITOR => 'heroicon-o-pencil-square'])
                        ->helperText('Editors manage pages, news, menus and registrations. Admins can also manage users, settings, email, backups and the activity log, and must use two-factor authentication.')
                        ->default(User::ROLE_EDITOR)
                        ->inline()
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->label(fn (string $operation) => $operation === 'create' ? 'Password' : 'New password (leave empty to keep)')
                        ->helperText('At least 12 characters with upper- and lowercase letters, a number and a symbol.')
                        ->required(fn (string $operation) => $operation === 'create')
                        ->rule(Password::defaults())
                        ->maxLength(255)
                        ->dehydrated(fn (?string $state) => filled($state)),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('medium'),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->badge()
                    ->formatStateUsing(fn (string $state) => User::ROLES[$state] ?? $state)
                    ->color(fn (string $state) => $state === User::ROLE_ADMIN ? 'primary' : 'gray'),
                IconColumn::make('two_factor')
                    ->label('2FA')
                    ->state(fn (User $record) => filled($record->app_authentication_secret))
                    ->boolean(),
                TextColumn::make('last_login_at')->label('Last sign-in')->since()->placeholder('Never'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reset2fa')
                    ->label('Reset 2FA')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Use this if the person lost their phone. They will set up two-factor authentication again at their next sign-in.')
                    ->visible(fn (User $record) => filled($record->app_authentication_secret))
                    ->authorize('update')
                    ->action(function (User $record) {
                        $record->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
                        Notification::make()->title('Two-factor authentication reset')->success()->send();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
