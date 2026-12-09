<?php

use App\Models\InterestRegistration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks. In production add ONE cron entry:
|   * * * * * cd /path/to/kdsu-cms && php artisan schedule:run >> /dev/null 2>&1
*/

// Daily encrypted backup (database + uploaded images) and clean-up of old backups.
Schedule::command('backup:clean')->daily()->at('01:30');
Schedule::command('backup:run')->daily()->at('02:00');

// Keep the disposable-email domain list fresh.
Schedule::command('disposable:update')->weekly();

// Trim the activity / security log after a year.
Schedule::command('activitylog:clean --days=365')->weekly();

// Privacy: purge old "suspicious" registrations.
Artisan::command('registrations:purge-suspicious', function () {
    $days = (int) config('kdsu.purge_suspicious_after_days');
    if ($days <= 0) {
        $this->info('Purging is disabled.');

        return;
    }
    $count = InterestRegistration::query()->where('status', 'suspicious')
        ->where('created_at', '<', now()->subDays($days))->delete();
    $this->info("Deleted {$count} suspicious registrations older than {$days} days.");
})->purpose('Delete old suspicious interest registrations');

Schedule::command('registrations:purge-suspicious')->daily()->at('03:00');
