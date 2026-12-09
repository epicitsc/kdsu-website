<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Support\SecurityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Strong passwords: 12+ chars, mixed case, numbers, symbols, and not found in
        // known data breaches (k-anonymity check – the password never leaves the server).
        Password::defaults(function () {
            $rule = Password::min(12)->letters()->mixedCase()->numbers()->symbols();

            return $this->app->runningUnitTests() ? $rule : $rule->uncompromised();
        });

        // Public "Register interest" form: 5 per minute and 20 per day per IP.
        RateLimiter::for('register-interest', fn (Request $request) => [
            Limit::perMinute(5)->by('ri-m|'.$request->ip()),
            Limit::perDay(20)->by('ri-d|'.$request->ip()),
        ]);

        // Spatie's Activity model lives outside App\Models, so register its policy explicitly.
        Gate::policy(Activity::class, ActivityPolicy::class);

        $this->registerSecurityListeners();
    }

    private function registerSecurityListeners(): void
    {
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
            SecurityLog::record('auth.login', ['user_id' => $event->user->getAuthIdentifier()]);
        });

        Event::listen(Failed::class, function (Failed $event) {
            SecurityLog::record('auth.failed', [
                'email_domain' => SecurityLog::emailDomain($event->credentials['email'] ?? null),
            ]);
        });

        Event::listen(Lockout::class, fn () => SecurityLog::record('auth.lockout'));

        Event::listen(Logout::class, fn (Logout $event) => SecurityLog::record('auth.logout', [
            'user_id' => $event->user?->getAuthIdentifier(),
        ]));
    }
}
