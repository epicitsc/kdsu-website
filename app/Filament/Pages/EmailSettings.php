<?php

namespace App\Filament\Pages;

use App\Filament\Support\SettingsPage;
use App\Models\Setting;
use App\Support\MailConfigurator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

/**
 * SMTP configuration for production. OFF by default â€“ the site collects and
 * exports registrations without any email setup.
 */
class EmailSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-at-symbol';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Email settings';

    protected function settingKeys(): array
    {
        return [
            'mail_enabled', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password',
            'mail_from_address', 'mail_from_name', 'mail_send_confirmation', 'mail_send_notification', 'mail_notify_address',
        ];
    }

    protected function defaults(): array
    {
        return ['mail_enabled' => false, 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'mail_from_name' => 'Kesang Do-ngak ShedrupLing'];
    }

    public function getSubheading(): ?string
    {
        return 'Not needed to collect or download registrations. Fill this in when the site moves to the production server, if you want automatic emails.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')
                ->label('Send test email')
                ->icon('heroicon-o-paper-airplane')
                ->color('gray')
                ->schema([TextInput::make('to')->label('Send to')->email()->required()->default(fn () => auth()->user()?->email)])
                ->action(function (array $data) {
                    if (! MailConfigurator::apply()) {
                        Notification::make()->title('Email is switched off')->body('Turn on "Enable email sending", fill in the SMTP details and save first.')->warning()->send();

                        return;
                    }
                    try {
                        Mail::raw('This is a test email from the KDSU website. Your email settings work.', fn ($m) => $m->to($data['to'])->subject('Test email â€“ KDSU website'));
                        Notification::make()->title('Test email sent')->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('Sending failed')->body(str($e->getMessage())->limit(300)->toString())->danger()->persistent()->send();
                    }
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make()->schema([
                    Toggle::make('mail_enabled')->label('Enable email sending')->helperText('Off: no emails are sent (the safe default).')->live(),
                ]),
                Section::make('SMTP server')
                    ->description('Your email provider gives you these details (e.g. Google Workspace, Microsoft 365, Mailgun, Amazon SES, Brevo).')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('smtp_host')->label('SMTP host')->placeholder('smtp.example.com')->maxLength(200)
                            ->regex('/^[a-z0-9.\-]+$/i')
                            ->required(fn (Get $get) => (bool) $get('mail_enabled')),
                        TextInput::make('smtp_port')->label('Port')->numeric()->minValue(1)->maxValue(65535),
                        Select::make('smtp_encryption')->label('Encryption')->options(['tls' => 'TLS / STARTTLS (port 587)', 'ssl' => 'SSL (port 465)'])->native(false),
                        TextInput::make('smtp_username')->label('Username')->maxLength(200),
                        TextInput::make('smtp_password')->label('Password')->password()->revealable()->maxLength(500)
                            ->placeholder(fn () => Setting::get('smtp_password') ? 'â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢ (saved â€“ leave empty to keep)' : null)
                            ->helperText('Stored encrypted.'),
                        TextInput::make('mail_from_address')->label('From address')->email()->maxLength(254)
                            ->required(fn (Get $get) => (bool) $get('mail_enabled')),
                        TextInput::make('mail_from_name')->label('From name')->maxLength(120),
                    ]),
                Section::make('Automatic emails')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Toggle::make('mail_send_confirmation')->label('Send a thank-you email to people who register')->columnSpanFull(),
                        Toggle::make('mail_send_notification')->label('Notify an admin of each new registration')->live(),
                        TextInput::make('mail_notify_address')->label('Admin address to notify')->email()->maxLength(254)
                            ->visible(fn (Get $get) => (bool) $get('mail_send_notification')),
                    ]),
            ]);
    }
}
