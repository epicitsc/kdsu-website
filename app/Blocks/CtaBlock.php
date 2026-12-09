<?php

namespace App\Blocks;

use App\Models\Setting;
use App\Support\Countries;
use App\Support\LinkResolver;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Crypt;

/**
 * "Hear first when applications open" – the register-interest form.
 */
class CtaBlock extends Block
{
    public static int $order = 80;

    public static function name(): string
    {
        return 'cta';
    }

    public static function label(): string
    {
        return 'Register interest form';
    }

    public static function icon(): string
    {
        return 'heroicon-o-envelope';
    }

    public static function defaultAnchor(): ?string
    {
        return 'register';
    }

    public static function fields(): array
    {
        return [
            static::headingField(required: true)->columnSpanFull(),
            Textarea::make('text')->rows(2)->maxLength(400)->columnSpanFull(),
            TextInput::make('email_label')->label('Email field label')->default('Email address')->required()->maxLength(60),
            TextInput::make('country_label')->label('Country field label')->default('Country')->required()->maxLength(60),
            TextInput::make('button_label')->label('Button text')->default('Register interest')->required()->maxLength(40),
            TextInput::make('consent')->label('Privacy note under the form')
                ->default('We will only use your email to write about admissions and important news.')
                ->maxLength(250),
            TextInput::make('success_message')->label('Thank-you message')
                ->default('Thank you. We will write when applications open.')
                ->required()->maxLength(200)->columnSpanFull(),
        ];
    }

    public static function prepare(array $data): array
    {
        $data['countries'] = Countries::all();
        // Signed render time for the bot "time trap" (see InterestRegistrationService).
        $data['form_token'] = Crypt::encryptString((string) time());
        $data['turnstile_site_key'] = Setting::get('turnstile_enabled') ? Setting::get('turnstile_site_key') : null;
        $data['privacy_href'] = LinkResolver::href(Setting::get('privacy_link'));

        return $data;
    }
}
