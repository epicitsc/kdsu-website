<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\RequireAdminTwoFactor;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(config('kdsu.admin_path', 'admin'))
            ->login(Login::class)
            ->profile(isSimple: false)
            // 2FA: available to everyone, enforced for Admins by RequireAdminTwoFactor
            // (Filament evaluates "required" once at route registration, so the
            // per-role decision is made in that middleware instead).
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()->brandName('KDSU Website')],
                isRequired: true,
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireAdminTwoFactor::class)
            ->brandName('KDSU Website')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('images/emblem.png'))
            ->colors([
                'primary' => Color::hex('#1C2E4A'),
                'warning' => Color::hex('#A57A2C'),
                'gray' => Color::Slate,
            ])
            // Self-hosted fonts: no third-party font CDN (privacy + strict CSP).
            ->font('Instrument Sans', asset('css/fonts.css'), LocalFontProvider::class)
            ->monoFont('ui-monospace', null, LocalFontProvider::class)
            ->serifFont('Newsreader', asset('css/fonts.css'), LocalFontProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->navigationGroups([
                NavigationGroup::make('Content')->icon('heroicon-o-pencil-square'),
                NavigationGroup::make('Registrations')->icon('heroicon-o-envelope'),
                NavigationGroup::make('Administration')->icon('heroicon-o-cog-6-tooth'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                AdminIdleTimeout::class,
            ]);
    }
}
